<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/tthh.php';
// Talento Humano > Panel: contratos y cambios de puesto (migrations/tthh/02-historial-contratos-puestos.sql).
// GET       -> un funcionario por fila: persona, puesto vigente (vw_personal_en_funciones; null si no está EN FUNCIONES) y
//              situación de su contrato actual (vw_personal_contrato_actual: VIGENTE, POR VENCER, VENCIDO, SIN PLAZO,
//              POR INICIAR, SIN CONTRATO). La situación es informativa: no cambia quién aparece en los selects.
// GET ?id=N -> historial del funcionario (personal_id): ficha, asignaciones de puesto, contratos y movimientos.
apiMetodo(['GET']);
try {
    $db = new Database();
    requirePermiso($db, 'TTHH_PERSONAL');
    $id = apiParamId();
    if ($id === null) {
        $db->query("SELECT p.personal_id, pe.persona_doc_identidad, pe.persona_apellidos, pe.persona_nombres,
                           COALESCE(p.personal_estado, 'EN FUNCIONES') AS personal_estado,
                           v.ppersonal_id, v.puesto_nombre, v.puesto_modalidad, v.ppersonal_id IS NOT NULL AS en_funciones,
                           (SELECT count(*) FROM tthh.vw_personal_puestos_vigentes x WHERE x.personal_id = p.personal_id)::int AS asignaciones_vigentes,
                           c.contrato_id, c.contrato_tipo, c.contrato_fecha_inicio, c.contrato_fecha_fin, c.contrato_situacion, c.contrato_tiene_pdf,
                           c.contrato_origen, c.dias_aviso
                      FROM tthh.tb_personal p
                      JOIN resources.tb_personas pe ON pe.persona_id = p.fk_persona_id
                      LEFT JOIN tthh.vw_personal_en_funciones v ON v.personal_id = p.personal_id
                      LEFT JOIN tthh.vw_personal_contrato_actual c ON c.personal_id = p.personal_id
                     WHERE EXISTS (SELECT 1 FROM tthh.tb_personal_puestos pp WHERE pp.fk_personal_id = p.personal_id)
                     ORDER BY pe.persona_apellidos, pe.persona_nombres, p.personal_id");
        jsonResponse($db->resultset());
    }

    $db->query("SELECT p.personal_id, COALESCE(p.personal_estado, 'EN FUNCIONES') AS personal_estado, pe.persona_doc_identidad,
                       pe.persona_apellidos, pe.persona_nombres, c.contrato_id AS contrato_actual_id, c.contrato_situacion, c.dias_aviso
                  FROM tthh.tb_personal p JOIN resources.tb_personas pe ON pe.persona_id = p.fk_persona_id
                  LEFT JOIN tthh.vw_personal_contrato_actual c ON c.personal_id = p.personal_id
                 WHERE p.personal_id = :id");
    $db->bind(':id', $id);
    $ficha = $db->single();
    if (!$ficha) {
        jsonResponse(['error' => 'Funcionario no encontrado'], 404);
    }
    // Asignaciones: las columnas heredadas (fecha de salida = fin del contrato en el sistema anterior) se muestran tal cual
    $db->query("SELECT pp.ppersonal_id, pp.fk_puesto_id, pu.puesto_nombre, pu.puesto_modalidad, pp.ppersonal_estado, pp.personal_definicion,
                       pp.personal_fecha_ingreso, pp.personal_fecha_salida, pp.personal_motivo_salida,
                       EXISTS (SELECT 1 FROM tthh.vw_personal_puestos_vigentes v WHERE v.ppersonal_id = pp.ppersonal_id) AS vigente
                  FROM tthh.tb_personal_puestos pp JOIN tthh.tb_puestos pu ON pu.puesto_id = pp.fk_puesto_id
                 WHERE pp.fk_personal_id = :id
                 ORDER BY pp.personal_fecha_ingreso DESC NULLS LAST, pp.ppersonal_id DESC");
    $db->bind(':id', $id);
    $asignaciones = $db->resultset();
    $db->query("SELECT c.contrato_id, c.fk_ppersonal_id, pu.puesto_nombre, c.contrato_tipo, c.contrato_regimen, c.contrato_numero,
                       c.contrato_fecha_inicio, c.contrato_fecha_fin, c.fk_contrato_anterior, c.contrato_baselegal, c.contrato_observacion,
                       c.contrato_pdf IS NOT NULL AS tiene_pdf, c.contrato_origen, c.contrato_estado, c.contrato_motivo_anulacion,
                       c.contrato_registro, c.contrato_actualizado,
                       COALESCE(NULLIF(trim(concat_ws(' ', ur.persona_nombres, ur.persona_apellidos)), ''), u.usuario_login) AS registrado_por,
                       EXISTS (SELECT 1 FROM tthh.tb_personal_contratos s WHERE s.fk_contrato_anterior = c.contrato_id
                                  AND s.contrato_estado = 'ACTIVO') AS renovado
                  FROM tthh.tb_personal_contratos c
                  JOIN tthh.tb_personal_puestos pp ON pp.ppersonal_id = c.fk_ppersonal_id
                  JOIN tthh.tb_puestos pu ON pu.puesto_id = pp.fk_puesto_id
                  LEFT JOIN admin.tb_usuarios u ON u.usuario_id = c.fk_usuario_id
                  LEFT JOIN resources.tb_personas ur ON ur.persona_id = u.fk_persona_id
                 WHERE c.fk_personal_id = :id
                 ORDER BY c.contrato_fecha_inicio DESC, c.contrato_id DESC");
    $db->bind(':id', $id);
    $contratos = $db->resultset();
    $db->query("SELECT m.movimiento_id, m.movimiento_tipo, m.movimiento_fecha, m.movimiento_motivo, m.movimiento_documento, m.movimiento_origen,
                       m.fk_ppersonal_anterior, pa.puesto_nombre AS puesto_anterior, m.fk_ppersonal_nuevo, pn.puesto_nombre AS puesto_nuevo,
                       m.movimiento_registro,
                       COALESCE(NULLIF(trim(concat_ws(' ', ur.persona_nombres, ur.persona_apellidos)), ''), u.usuario_login) AS registrado_por
                  FROM tthh.tb_personal_movimientos m
                  JOIN tthh.tb_personal_puestos ppn ON ppn.ppersonal_id = m.fk_ppersonal_nuevo
                  JOIN tthh.tb_puestos pn ON pn.puesto_id = ppn.fk_puesto_id
                  LEFT JOIN tthh.tb_personal_puestos ppa ON ppa.ppersonal_id = m.fk_ppersonal_anterior
                  LEFT JOIN tthh.tb_puestos pa ON pa.puesto_id = ppa.fk_puesto_id
                  LEFT JOIN admin.tb_usuarios u ON u.usuario_id = m.fk_usuario_id
                  LEFT JOIN resources.tb_personas ur ON ur.persona_id = u.fk_persona_id
                 WHERE m.fk_personal_id = :id
                 ORDER BY m.movimiento_fecha DESC, m.movimiento_id DESC");
    $db->bind(':id', $id);
    jsonResponse(['personal' => $ficha, 'asignaciones' => $asignaciones, 'contratos' => $contratos, 'movimientos' => $db->resultset()]);
} catch (Throwable $e) {
    apiError($e, 'Error al obtener el historial del personal');
}
