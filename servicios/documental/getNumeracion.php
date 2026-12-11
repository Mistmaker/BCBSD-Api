<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/gestionDocumental.php';
// GET ?anio=2026 -> { tipos (todos), secuencias: [{ unidad, tipo, ultimo, maximo_emitido, siguiente (número de ejemplo) }],
//                    siglas_institucion, digitos }. Privilegio: DOC_TIPOS.
apiMetodo(['GET']);
try {
    $db = new Database();
    requirePermiso($db, 'DOC_TIPOS');
    $siglas = (string) parametro($db, 'DOC_SIGLAS_INSTITUCION', institucion($db)['sistema_siglas']);
    $digitos = (int) parametro($db, 'DOC_NUMERO_DIGITOS', 3);
    $anio = (int) ($_GET['anio'] ?? date('Y'));
    $db->query('SELECT * FROM documental.tb_tipos ORDER BY tipo_orden, tipo_nombre');
    $tipos = $db->resultset();
    $db->query('SELECT s.fk_direccion_id, s.fk_tipo_id, s.secuencia_anio, s.secuencia_ultimo, d.direccion_nombre, d.direccion_siglas,
                       t.tipo_nombre, t.tipo_sufijo, t.tipo_iniciales_firmante,
                       (SELECT max(x.documento_serie) FROM documental.tb_documentos x WHERE x.fk_direccion_id = s.fk_direccion_id
                           AND x.fk_tipo_id = s.fk_tipo_id AND x.documento_anio = s.secuencia_anio)::int AS maximo_emitido
                  FROM documental.tb_secuencias s
                  JOIN tthh.tb_direcciones d ON d.direccion_id = s.fk_direccion_id
                  JOIN documental.tb_tipos t ON t.tipo_id = s.fk_tipo_id
                 WHERE s.secuencia_anio = :a ORDER BY d.direccion_nombre, t.tipo_orden');
    $db->bind(':a', $anio);
    $secuencias = array_map(function ($s) use ($siglas, $digitos) {
        $s['siguiente'] = $s['direccion_siglas']
            ? gdNumero($siglas, $s['direccion_siglas'], (int) $s['secuencia_anio'], (int) $s['secuencia_ultimo'] + 1, $digitos, $s['tipo_sufijo'],
                $s['tipo_iniciales_firmante'] ? 'INICIALES' : null)
            : null;
        return $s;
    }, $db->resultset());
    jsonResponse(['tipos' => $tipos, 'secuencias' => $secuencias, 'siglas_institucion' => $siglas, 'digitos' => $digitos, 'anio' => $anio]);
} catch (Throwable $e) {
    apiError($e, 'No se pudo cargar la numeración');
}
