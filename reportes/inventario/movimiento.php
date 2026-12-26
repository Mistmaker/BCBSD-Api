<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/inventario.php';
require_once __DIR__ . '/../../classes/reporte.php';
require_once __DIR__ . '/../../vendor/autoload.php';
// GET ?id=N -> acta del movimiento para firmar (quien entrega y quien recibe). Formato: reportes/formatos/inventario/movimiento.html
apiMetodo(['GET']);
try {
    $db = new Database();
    requirePermiso($db, 'INV_MOVIMIENTOS', 'INV_MOVIMIENTO_REGISTRAR');
    $id = apiParamId();
    $d = $id ? invDocumento($db, $id) : null;
    if (!$d) {
        jsonResponse(['error' => 'Movimiento no encontrado'], 404);
    }
    $inst = reporteInstitucion($db);
    $filas = '';
    $total = 0.0;
    foreach ($d['detalle'] as $i => $f) {
        $sub = round($f['detalle_cantidad'] * (float) $f['detalle_costo'], 2);
        $total += $sub;
        $filas .= '<tr><td style="width:5%;text-align:center;">' . ($i + 1) . '</td><td style="width:12%;">' . e($f['producto_codigo']) . '</td><td style="width:33%;">'
            . e(implode(' - ', array_filter([$f['producto_nombre'], $f['producto_concentracion'], $f['producto_presentacion']]))) . '</td><td style="width:20%;">'
            . e($f['lote_codigo'] ? $f['lote_codigo'] . ' / ' . $f['lote_caducidad'] : '') . '</td><td style="width:10%;text-align:right;">' . e(invCantidad($f['detalle_cantidad'])) . '</td><td style="width:10%;text-align:right;">'
            . ($f['detalle_costo'] === null ? '' : e(number_format($f['detalle_costo'], 4))) . '</td><td style="width:10%;text-align:right;">' . ($f['detalle_costo'] === null ? '' : e(number_format($sub, 2))) . '</td></tr>';
    }
    $cuerpo = reportePlantilla('inventario/movimiento.html', [
        'anulado_html' => $d['documento_estado'] === 'ANULADO'
            ? '<div style="text-align:center;color:#bf0411;font-size:14px;font-weight:bold;">ANULADO: ' . e($d['documento_anulado_motivo']) . '</div>' : '',
        'institucion' => e(mb_strtoupper($inst['sistema_nombre'])), 'tipo' => e($d['documento_tipo'] === 'AJUSTE' ? 'AJUSTE DE INVENTARIO' : $d['documento_tipo']), 'codigo' => e($d['documento_codigo']),
        'fecha' => e($d['documento_fecha']), 'estado' => e($d['documento_estado']), 'origen' => e($d['origen_nombre'] ?? '—'), 'destino' => e($d['destino_nombre'] ?? '—'),
        'motivo' => e($d['motivo_nombre'] ?? '—'), 'referencia' => e($d['documento_referencia'] ?? '—'), 'filas_html' => $filas, 'total' => e(number_format($total, 2)),
        'observaciones_html' => $d['documento_observaciones'] ? '<div style="font-size:9px;margin-top:3mm;"><b>Observaciones:</b> ' . e($d['documento_observaciones']) . '</div>' : '',
        'entrega_nombre' => e($d['entrega_nombre'] ?? ''), 'entrega_cargo' => e($d['entrega_cargo'] ?? ''), 'recibe_nombre' => e($d['recibe_nombre'] ?? ''), 'recibe_cargo' => e($d['recibe_cargo'] ?? ''),
    ]);
    $titulo = 'Acta ' . $d['documento_codigo'];
    reporteSalida(reporteHtml($inst, ['INVENTARIO', 'ACTA DE ' . $d['documento_tipo'], $d['documento_codigo']], $cuerpo), $titulo, str_replace(' ', '_', $titulo) . '.pdf');
} catch (Throwable $e) {
    apiError($e, 'No se pudo generar el acta');
}
