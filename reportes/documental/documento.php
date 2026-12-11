<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/gestionDocumental.php';
require_once __DIR__ . '/../../classes/reporte.php';
require_once __DIR__ . '/../../vendor/autoload.php';
// GET ?id=N -> PDF del documento (formato reportes/formatos/documental/documento.html).
// GET ?id=N&escaneado=1 -> escaneado de ventanilla. Solo quien puede ver el documento (gdPuedeVer).
apiMetodo(['GET']);
try {
    $usuario = authUsuarioId();
    if ($usuario === null) {
        jsonResponse(['error' => 'No autorizado'], 403);
    }
    $db = new Database();
    requirePermiso($db, 'DOC_BANDEJA', 'DOC_VENTANILLA');
    $permisos = permisosUsuario($db);
    $inst = reporteInstitucion($db);
    $id = apiParamId();
    $doc = $id ? gdDocumento($db, $id) : null;
    if (!$doc) {
        jsonResponse(['error' => 'Documento no encontrado'], 404);
    }
    if (!gdPuedeVer($db, $doc, $usuario, $permisos)) {
        jsonResponse(['error' => 'Sin permiso', 'msg' => 'Este documento no está dirigido a usted'], 403);
    }
    if (!empty($_GET['escaneado']) || $doc['documento_origen'] === 'EXTERNO') {
        if (!$doc['documento_archivo']) {
            jsonResponse(['error' => 'Sin escaneado', 'msg' => 'El documento no tiene archivo escaneado'], 404);
        }
        docEnviarPdf($doc['documento_archivo'], ($doc['documento_registro_numero'] ?: $doc['documento_numero'] ?: "documento-$id") . '.pdf');
    }

    $destinatarios = gdDestinatarios($db, $id);
    $db->query('SELECT tipo_externo FROM documental.tb_tipos WHERE tipo_id = :t');
    $db->bind(':t', (int) $doc['fk_tipo_id']);
    $externo = (bool) ($db->single()['tipo_externo'] ?? false);
    $nombre = fn($d) => $d['nombre_mostrar'] ?: ($d['direccion_nombre'] ?? '');
    $persona = function ($d) use ($nombre) {
        $lineas = array_filter([$nombre($d), $d['cargo_mostrar'], $d['destinatario_entidad']]);
        return implode('<br>', array_map('e', $lineas));
    };
    $para = array_values(array_filter($destinatarios, fn($d) => $d['destinatario_tipo'] === 'PARA'));
    $copias = array_values(array_filter($destinatarios, fn($d) => $d['destinatario_tipo'] === 'COPIA'));
    $emitido = in_array($doc['documento_estado'], ['EMITIDO', 'ANULADO'], true) && $doc['documento_numero'];
    $firmanteNombre = $doc['documento_firmante_nombre'] ?: $doc['firmante_actual_nombre'];
    $firmanteCargo = $doc['documento_firmante_cargo'] ?: $doc['firmante_actual_cargo'];

    if ($externo) {
        $encabezado = '<div style="font-size:11px;">' . implode('<br><br>', array_map($persona, $para)) . '<br>Presente.-</div>'
            . '<div style="font-size:11px;margin-top:4mm;"><span class="n">Asunto:</span> ' . e($doc['documento_asunto']) . '</div>';
    } else {
        $fila = fn($etiqueta, $valor) => '<tr><td style="width:22mm;vertical-align:top;"><span class="n">' . $etiqueta . '</span></td><td style="width:148mm;">' . $valor . '</td></tr>';
        $encabezado = '<table style="font-size:11px;">'
            . $fila('PARA:', implode('<br>', array_map($persona, $para)))
            . $fila('DE:', e($firmanteNombre) . ($firmanteCargo ? '<br>' . e($firmanteCargo) : ''))
            . $fila('ASUNTO:', e($doc['documento_asunto']))
            . ($doc['respuesta_a_numero'] ? $fila('REF.:', e($doc['respuesta_a_numero'])) : '')
            . '</table><div style="border-bottom:1px solid #222d32;margin-top:2mm;"></div>';
    }
    $parrafos = preg_split("/\n\s*\n/", trim((string) $doc['documento_contenido']));
    $contenido = implode('', array_map(fn($p) => '<p style="margin:0 0 3mm 0;">' . nl2br(e(trim($p))) . '</p>', array_filter($parrafos, fn($p) => trim($p) !== '')));
    $pie = '';
    if ($doc['documento_anexos']) {
        $pie .= '<div style="font-size:9px;margin-top:6mm;"><span class="n">Anexos:</span> ' . nl2br(e($doc['documento_anexos'])) . '</div>';
    }
    if ($copias) {
        $pie .= '<div style="font-size:9px;margin-top:3mm;"><span class="n">Copia:</span><br>'
            . implode('<br>', array_map(fn($d) => e(trim($nombre($d) . ($d['cargo_mostrar'] ? ', ' . $d['cargo_mostrar'] : ''))), $copias)) . '</div>';
    }
    if ($doc['creador_nombre'] && (int) $doc['fk_usuario_crea'] !== (int) $doc['fk_usuario_firmante']) {
        $pie .= '<div style="font-size:8px;margin-top:4mm;">Elaborado por: ' . e($doc['creador_nombre']) . '</div>';
    }
    $marca = match (true) {
        $doc['documento_estado'] === 'ANULADO' => '<div style="text-align:center;color:#bf0411;font-size:14px;font-weight:bold;margin-bottom:3mm;">ANULADO: '
            . e($doc['documento_anulado_motivo'] ?? '') . '</div>',
        !$emitido => '<div style="text-align:center;color:#bf0411;font-size:14px;font-weight:bold;margin-bottom:3mm;">BORRADOR - SIN VALIDEZ</div>',
        default => '',
    };
    $cuerpo = reportePlantilla('documental/documento.html', [
        'marca_html' => $marca,
        'tipo' => e(mb_strtoupper($doc['tipo_nombre'] ?? 'DOCUMENTO')),
        'numero' => e($emitido ? $doc['documento_numero'] : 'S/N'),
        'lugar_fecha' => e((trim($inst['sistema_ciudad'] ?? '') !== '' ? trim($inst['sistema_ciudad']) . ', ' : '')
            . gdFechaLarga($doc['documento_fecha'] ?: date('Y-m-d'))),
        'encabezado_html' => $encabezado,
        'contenido_html' => $contenido,
        'firmante_nombre' => e($firmanteNombre ?? ''),
        'firmante_cargo' => e($firmanteCargo ?? ''),
        'pie_html' => $pie,
    ]);
    $titulo = ($doc['tipo_nombre'] ?? 'Documento') . ' ' . ($emitido ? $doc['documento_numero'] : 'borrador');
    reporteSalida(reporteHtml($inst, array_values(array_filter([$doc['direccion_nombre'] ?: 'GESTIÓN DOCUMENTAL', mb_strtoupper($doc['tipo_nombre'] ?? ''),
        $emitido ? $doc['documento_numero'] : 'BORRADOR'])), $cuerpo), $titulo, preg_replace('/[^A-Za-z0-9._-]+/', '_', $titulo) . '.pdf');
} catch (Throwable $e) {
    apiError($e, 'No se pudo generar el documento');
}
