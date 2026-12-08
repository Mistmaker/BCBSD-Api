<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/tthh.php';
// Talento Humano > Panel: cambio de puesto. Privilegio TTHH_MOVIMIENTO_REGISTRAR.
// POST { fk_ppersonal_anterior, fk_puesto_nuevo, movimiento_fecha, movimiento_motivo, movimiento_documento }
// La asignación anterior NO se edita (los documentos que la referencian siguen mostrando el puesto de ese momento):
// se cierra (ppersonal_estado = 'CAMBIO DE PUESTO', motivo de salida) y se crea otra asignación EN FUNCIONES con el puesto
// nuevo (otro ppersonal_id). Los contratos son del funcionario: siguen vigentes con el puesto nuevo.
apiMetodo(['POST']);
$o = apiCuerpoJson();
$db = null;
try {
    $usuario = authUsuarioId();
    $db = new Database();
    requirePermiso($db, 'TTHH_MOVIMIENTO_REGISTRAR');
    $db->beginTransaction();
    $db->query("SELECT pp.ppersonal_id, pp.fk_personal_id, pp.fk_puesto_id, pp.ppersonal_estado, pp.personal_fecha_ingreso::text AS personal_fecha_ingreso,
                       pp.personal_definicion, pp.personal_regimen_laboral
                  FROM tthh.tb_personal_puestos pp WHERE pp.ppersonal_id = :a FOR UPDATE");
    $db->bind(':a', (int) prop($o, 'fk_ppersonal_anterior', 0));
    $asignacion = $db->single();
    if (!$asignacion) {
        throw new ValidacionException('Seleccione el puesto actual del funcionario');
    }
    [$fecha, $motivo, $documento] = tthhValidarMovimiento($o, $asignacion, date('Y-m-d'));
    $db->query("SELECT puesto_nombre FROM tthh.tb_puestos WHERE puesto_id = :p AND COALESCE(puesto_estado, 'ACTIVO') NOT IN ('INACTIVO', 'ELIMINADO')");
    $db->bind(':p', (int) $o->fk_puesto_nuevo);
    $puesto = $db->single();
    if (!$puesto) {
        throw new ValidacionException('El puesto nuevo no existe o está inactivo');
    }

    $db->query("UPDATE tthh.tb_personal_puestos SET ppersonal_estado = 'CAMBIO DE PUESTO', personal_motivo_salida = :m WHERE ppersonal_id = :a");
    $db->bind(':m', 'Cambio de puesto a ' . $puesto['puesto_nombre'] . ' desde el ' . date('d/m/Y', strtotime($fecha)) . ': ' . $motivo);
    $db->bind(':a', (int) $asignacion['ppersonal_id']);
    $db->execute();
    $db->query("INSERT INTO tthh.tb_personal_puestos (fk_personal_id, fk_puesto_id, fk_usuario_id, ppersonal_estado, personal_definicion,
                       personal_regimen_laboral, personal_fecha_ingreso, personal_fecha_registro, personal_baselegal, personal_observacion)
                VALUES (:p, :pu, :u, 'EN FUNCIONES', :d, :r, :f, CURRENT_DATE, :doc, :obs) RETURNING ppersonal_id");
    $db->bind(':p', (int) $asignacion['fk_personal_id']);
    $db->bind(':pu', (int) $o->fk_puesto_nuevo);
    $db->bind(':u', $usuario);
    $db->bind(':d', $asignacion['personal_definicion'] ?? 'TITULAR');
    $db->bind(':r', $asignacion['personal_regimen_laboral']);
    $db->bind(':f', $fecha);
    $db->bind(':doc', $documento);
    $db->bind(':obs', 'Cambio de puesto registrado en Talento Humano');
    $nueva = (int) $db->single()['ppersonal_id'];
    $db->query("INSERT INTO tthh.tb_personal_movimientos (fk_personal_id, movimiento_tipo, fk_ppersonal_anterior, fk_ppersonal_nuevo, movimiento_fecha,
                       movimiento_motivo, movimiento_documento, fk_usuario_id)
                VALUES (:p, 'CAMBIO DE PUESTO', :a, :n, :f, :m, :doc, :u) RETURNING movimiento_id");
    $db->bind(':p', (int) $asignacion['fk_personal_id']);
    $db->bind(':a', (int) $asignacion['ppersonal_id']);
    $db->bind(':n', $nueva);
    $db->bind(':f', $fecha);
    $db->bind(':m', $motivo);
    $db->bind(':doc', $documento);
    $db->bind(':u', $usuario);
    $movimiento = (int) $db->single()['movimiento_id'];
    $db->endTransaction();
    jsonResponse(['msg' => 'Cambio de puesto registrado', 'id' => $movimiento, 'ppersonal_id' => $nueva], 201);
} catch (Throwable $e) {
    $db?->cancelTransaction();
    apiError($e, 'Error al registrar el cambio de puesto');
}
