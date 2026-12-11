<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/gestionDocumental.php';
// GET ?id=N -> { documento, destinatarios, recorrido, acciones } y marca como leídas las filas pendientes del usuario.
// Ver: quien lo creó o firma, quien está en la hoja de ruta o es destinatario, y ventanilla (externos no reservados).
apiMetodo(['GET']);
try {
    $usuario = authUsuarioId();
    if ($usuario === null) {
        jsonResponse(['error' => 'No autorizado'], 403);
    }
    $db = new Database();
    requirePermiso($db, 'DOC_BANDEJA', 'DOC_VENTANILLA');
    $permisos = permisosUsuario($db);
    $id = apiParamId();
    $doc = $id ? gdDocumento($db, $id) : null;
    if (!$doc) {
        jsonResponse(['error' => 'Documento no encontrado'], 404);
    }
    if (!gdPuedeVer($db, $doc, $usuario, $permisos)) {
        jsonResponse(['error' => 'Sin permiso', 'msg' => 'Este documento no está dirigido a usted'], 403);
    }
    $db->query("UPDATE documental.tb_recorrido SET recorrido_leido = now()
                 WHERE fk_documento_id = :id AND fk_usuario_destino = :u AND recorrido_estado = 'PENDIENTE' AND recorrido_leido IS NULL");
    $db->bind(':id', $id);
    $db->bind(':u', $usuario);
    $db->execute();
    $pendiente = gdPendienteDe($db, $id, $usuario);
    $acciones = gdAcciones([
        'estado' => $doc['documento_estado'],
        'es_creador' => (int) $doc['fk_usuario_crea'] === $usuario,
        'es_firmante' => (int) ($doc['fk_usuario_firmante'] ?? 0) === $usuario,
        'pendiente' => $pendiente,
        'puede_redactar' => in_array('DOC_REDACTAR', $permisos, true),
        'puede_anular' => in_array('DOC_ANULAR', $permisos, true),
    ]);
    $doc['tiene_escaneado'] = (bool) $doc['documento_archivo'];
    unset($doc['documento_archivo']); // ruta interna: el escaneado se descarga con getDocumentoPdf.php?escaneado=1
    jsonResponse([
        'documento' => $doc,
        'destinatarios' => gdDestinatarios($db, $id),
        'recorrido' => gdHojaDeRuta($db, $id),
        'pendiente' => $pendiente,
        'acciones' => $acciones,
    ]);
} catch (Throwable $e) {
    apiError($e, 'No se pudo cargar el documento');
}
