<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/sppat.php';
require_once __DIR__ . '/../../classes/reporte.php';
require_once __DIR__ . '/../../vendor/autoload.php';
// GET ?id=N -> planilla individual del SPPAT (PDF). Formato: reportes/formatos/aph/planilla.html. Privilegio: APH_SPPAT.
apiMetodo(['GET']);
try {
    $usuario = authUsuarioId();
    $id = apiParamId();
    if ($usuario === null || $id === null) {
        jsonResponse(['error' => 'Solicitud inválida'], 400);
    }
    $db = new Database();
    requirePermiso($db, 'APH_SPPAT', 'APH_SPPAT_GESTIONAR');
    $i = sppatInstitucion($db);
    $p = sppatPlanilla($db, $id);
    if (!$p) {
        jsonResponse(['error' => 'Planilla no encontrada'], 404);
    }
    aphAcceso($db, (int) $p['fk_atencion_id'], $usuario, 'PLANILLA SPPAT: IMPRESIÓN');
    $fecha = fn(?string $f) => $f ? date('d/m/Y', strtotime($f)) : '';
    $filas = '';
    foreach ($p['detalle'] as $n => $d) {
        $filas .= '<tr><td style="width:5%;text-align:center;">' . ($n + 1) . '</td><td style="width:13%;">' . e($d['detalle_codigo']) . '</td><td style="width:40%;">' . e($d['detalle_descripcion']) . '</td><td style="width:12%;text-align:center;">' . e($fecha($p['evento_fecha']))
            . '</td><td style="width:9%;text-align:right;">' . e(invCantidad($d['detalle_cantidad'])) . '</td><td style="width:10%;text-align:right;">' . ($d['detalle_valor'] === null ? '' : e(number_format($d['detalle_valor'], 2))) . '</td><td style="width:11%;text-align:right;">'
            . e(number_format($d['detalle_cantidad'] * (float) $d['detalle_valor'], 2)) . '</td></tr>';
    }
    $html = '<page backtop="12mm" backbottom="12mm" backleft="14mm" backright="14mm">' . reportePlantilla('aph/planilla.html', array_map('e', $i) + [
        'escudo' => marcaArchivo('encabezado'), 'estado' => $p['planilla_estado'] === 'PRESENTADA' ? '' : e($p['planilla_estado']), 'reclamo' => e($p['planilla_reclamo']), 'mes' => e(REPORTE_MESES[$p['planilla_mes'] - 1] . ' ' . $p['planilla_anio']),
        'paciente' => e($p['paciente']), 'edad' => e($p['edad']), 'documento' => e($p['paciente_documento']), 'filas_html' => $filas, 'total' => e(number_format($p['total'], 2)), 'observaciones' => nl2br(e($p['planilla_observaciones'])),
        'formulario' => e($p['planilla_formulario']), 'fecha_evento' => e($fecha($p['evento_fecha'])), 'cie' => e(trim("{$p['planilla_cie1']}    {$p['planilla_cie2']}")),
    ]) . '</page>';
    reporteSalida($html, 'Planilla SPPAT ' . $p['planilla_formulario'], 'Planilla_SPPAT_' . preg_replace('/[^A-Za-z0-9-]/', '_', $p['planilla_formulario'] ?? 'reclamo-' . $p['planilla_reclamo']) . '.pdf');
} catch (Throwable $e) {
    apiError($e, 'No se pudo generar la planilla');
}
