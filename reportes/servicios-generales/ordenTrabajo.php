<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/ordenesTrabajo.php';
require_once __DIR__ . '/../../classes/reporte.php';
require_once __DIR__ . '/../../vendor/autoload.php';
// GET ?id=N    -> PDF de una orden de trabajo
// GET ?lote=X  -> PDF con todas las órdenes emitidas juntas (una hoja por unidad)
// Formato del sistema anterior: A4 horizontal con dos copias iguales (original y copia) separadas por una línea de corte.
// Plantilla editable: reportes/formatos/servicios-generales/orden_trabajo.html
apiMetodo(['GET']);
try {
    $db = new Database();
    requirePermiso($db, 'ADM_ORDENES_TRABAJO', 'ADM_ORDEN_TRABAJO_GESTIONAR');
    $complemento = (string) parametro($db, 'ODT_DIRECTOR_CARGO_COMPLEMENTO', '');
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

    $recursos = realpath(__DIR__ . '/../recursos');
    $estilos = str_replace(['{{margin_left}}', '{{margin_right}}'], ['10', '10'], file_get_contents($recursos . '/style.css'));
    $html = '';
    foreach ($ordenes as $o) {
        $operador = $o['operador_nombre']
            ? '<b>C.C.:</b> ' . e($o['operador_cc']) . '<br><b>NOMBRE:</b> ' . e($o['operador_nombre']) . '<br><b>CARGO:</b> ' . e($o['operador_puesto'])
            : '<br><b>C.C.:</b> ____________________<br><br><b>NOMBRE:</b> ________________________________________<br><br><b>CARGO:</b> ________________________________________<br>';
        $anulada = $o['orden_estado'] === 'ANULADA'
            ? '<div style="text-align:center;color:#bf0411;font-size:13px;font-weight:bold;margin-bottom:2mm;">ANULADA: ' . e($o['orden_motivo_anulacion']) . '</div>' : '';
        $copia = reportePlantilla('servicios-generales/orden_trabajo.html', [
            'slogan' => e($inst['sistema_slogan'] ?? ''),
            'anulada_html' => $anulada,
            'numero' => e($o['orden_serie']),
            'codigo' => e($o['orden_codigo']),
            'institucion' => e(mb_strtoupper($inst['sistema_nombre'])),
            'ruc' => e($inst['sistema_ruc'] ?? ''),
            'estacion' => e($o['vehiculo_unidad']),
            'sigla' => e($o['vehiculo_sigla']),
            'placa' => e($o['vehiculo_placa']),
            'motor' => e($o['vehiculo_motor']),
            'chasis' => e($o['vehiculo_chasis']),
            'tipo_trabajo' => e($o['orden_tipo_trabajo']),
            'destino' => e($o['orden_destino']),
            'operador_html' => $operador,
            'fecha_emision' => e(odtFechaLarga($o['orden_fecha_emision_completa'])),
            'valido_hasta' => e(odtFechaLarga($o['orden_valido_hasta'])),
            'fecha_utilizacion' => e(odtFechaLarga($o['orden_fecha_utilizacion'])),
            'tecnico_nombre' => e($o['responsable_nombre']),
            'tecnico_cc' => e($o['responsable_cc']),
            'tecnico_cargo' => e($o['responsable_cargo'] ?: $o['responsable_puesto']),
            'director_nombre' => e($o['director_nombre'] ?? ''),
            'director_cc' => e($o['director_cc'] ?? ''),
            'director_cargo' => e($o['director_cargo'] ?: odtCargoDirector($o['director_puesto'] ?? '', $complemento)),
            'observaciones' => nl2br(e($o['orden_observaciones'] ?? '')),
            'usuario' => e($o['usuario']),
            'sistema_direccion' => e($inst['sistema_direccion']),
            'sistema_telefono' => e($inst['sistema_telefono']),
            'sistema_correo' => e($inst['sistema_correo']),
            'sistema_sitioweb' => e($inst['sistema_sitioweb']),
            'SYSTEM_FACEBOOK_URI' => e($inst['sistema_facebook']),
            'SYSTEM_TWITTER_URI' => e($inst['sistema_twitter']),
        ]);
        $html .= '<page backtop="4mm" backbottom="4mm" backleft="4mm" backright="4mm">
            <table style="width:100%;">
                <col style="width:50%;padding:0 10mm 0 8mm;border-right:1px dashed #555;" />
                <col style="width:50%;padding:0 8mm 0 10mm;" />
                <tr><td style="vertical-align:top;">' . $copia . '</td><td style="vertical-align:top;">' . $copia . '</td></tr>
            </table></page>';
    }
    $html = '<style>' . $estilos . 'table tbody th{background:none;color:black}table td,table th{border-color:#222d32;}.table-orden{font-size:7.5px;}</style>' . $html;
    $titulo = count($ordenes) === 1 ? 'Orden de trabajo ' . $ordenes[0]['orden_codigo'] : 'Ordenes de trabajo ' . $ordenes[0]['orden_codigo'] . ' a ' . end($ordenes)['orden_codigo'];
    reporteSalida($html, $titulo, str_replace(' ', '_', $titulo) . '.pdf', 'L');
} catch (Throwable $e) {
    apiError($e, 'No se pudo generar la orden de trabajo');
}
