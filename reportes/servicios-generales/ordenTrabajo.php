<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/ordenesTrabajo.php';
require_once __DIR__ . '/../../classes/reporte.php';
require_once __DIR__ . '/../../vendor/autoload.php';
// GET ?id=N    -> PDF de una orden de trabajo
// GET ?lote=X  -> PDF con todas las órdenes emitidas juntas (una página por unidad)
// Formato editable: reportes/formatos/servicios-generales/orden_trabajo.html
apiMetodo(['GET']);
try {
    $db = new Database();
    requirePermiso($db, 'ADM_ORDENES_TRABAJO', 'ADM_ORDEN_TRABAJO_GESTIONAR');
    $inst = reporteInstitucion($db);
    $id = apiParamId();
    if ($id !== null) {
        $ordenes = odtListar($db, 'AND o.orden_id = :id', [':id' => $id]);
    } elseif (isset($_GET['lote']) && $_GET['lote'] !== '') {
        $ordenes = array_reverse(odtListar($db, 'AND o.orden_lote = :l', [':l' => (string) $_GET['lote']]));
    } else {
        $ordenes = [];
    }
    if (!$ordenes) {
        jsonResponse(['error' => 'Orden de trabajo no encontrada'], 404);
    }
    $fecha = fn(?string $f) => $f ? date('d/m/Y', strtotime($f)) . (strlen($f) > 10 ? ' ' . substr($f, 11, 5) : '') : '';
    $html = '';
    foreach ($ordenes as $o) {
        $anulada = $o['orden_estado'] === 'ANULADA'
            ? '<div style="text-align:center;color:#bf0411;font-size:14px;font-weight:bold;margin-bottom:3mm;">ANULADA: ' . e($o['orden_motivo_anulacion']) . '</div>' : '';
        $cuerpo = reportePlantilla('servicios-generales/orden_trabajo.html', [
            'anulada_html' => $anulada,
            'institucion' => e(mb_strtoupper($inst['sistema_nombre'])),
            'numero' => e($o['orden_serie']),
            'codigo' => e($o['orden_codigo']),
            'sigla' => e($o['vehiculo_sigla']),
            'placa' => e($o['vehiculo_placa']),
            'marca_modelo' => e(trim(($o['vehiculo_marca'] ?? '') . ' / ' . ($o['vehiculo_modelo'] ?? ''), ' /')),
            'tipo_vehiculo' => e($o['vehiculo_tipo']),
            'motor' => e($o['vehiculo_motor']),
            'chasis' => e($o['vehiculo_chasis']),
            'unidad' => e($o['vehiculo_unidad']),
            'tipo_trabajo' => e($o['orden_tipo_trabajo']),
            'destino' => e($o['orden_destino']),
            'fecha_emision' => e($fecha($o['orden_fecha_emision'])),
            'valido_hasta' => e($fecha($o['orden_valido_hasta'])),
            'observaciones_html' => $o['orden_observaciones']
                ? '<div style="font-size:9px;margin-top:3mm;"><b>Observaciones:</b> ' . nl2br(e($o['orden_observaciones'])) . '</div>' : '',
            'responsable_nombre' => e($o['responsable_nombre']),
            'responsable_cargo' => e($o['responsable_cargo'] ?: $o['responsable_puesto']),
            'director_nombre' => e($o['director_nombre'] ?? ''),
            'director_cargo' => e($o['director_cargo'] ?: ($o['director_puesto'] ?? '')),
        ]);
        $html .= reporteHtml($inst, ['DIRECCIÓN ADMINISTRATIVA', 'SERVICIOS GENERALES', 'ORDEN DE TRABAJO', $o['orden_codigo']], $cuerpo);
    }
    $titulo = count($ordenes) === 1 ? 'Orden de trabajo ' . $ordenes[0]['orden_codigo'] : 'Ordenes de trabajo ' . $ordenes[0]['orden_codigo'] . ' a ' . end($ordenes)['orden_codigo'];
    reporteSalida($html, $titulo, str_replace(' ', '_', $titulo) . '.pdf');
} catch (Throwable $e) {
    apiError($e, 'No se pudo generar la orden de trabajo');
}
