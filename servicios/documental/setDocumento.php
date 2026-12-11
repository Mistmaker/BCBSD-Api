<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/gestionDocumental.php';
// POST -> crea un borrador; PUT (documento_id) -> lo edita mientras sea BORRADOR y sea de quien lo creó.
// { fk_tipo_id, fk_direccion_id (unidad que emite; por defecto la del usuario), documento_asunto, documento_contenido,
//   fk_usuario_firmante (por defecto el titular de la unidad), fk_documento_respuesta_id, documento_anexos,
//   destinatarios: [{ destinatario_tipo PARA|COPIA, fk_direccion_id | fk_usuario_id | destinatario_nombre, destinatario_cargo,
//                     destinatario_entidad }] } -> { id }
// Privilegio: DOC_REDACTAR.
$metodo = apiMetodo(['POST', 'PUT']);
$p = apiCuerpoJson();
$db = null;
try {
    $usuario = authUsuarioId();
    if ($usuario === null) {
        jsonResponse(['error' => 'No autorizado'], 403);
    }
    $db = new Database();
    requirePermiso($db, 'DOC_REDACTAR');
    $permisos = permisosUsuario($db);
    $datos = gdValidarBorrador($p);
    $yo = gdUsuario($db, $usuario);
    $datos['direccion_id'] ??= $yo['direccion_id'] ?? null;

    $db->query("SELECT tipo_id FROM documental.tb_tipos WHERE tipo_id = :t AND tipo_estado = 'ACTIVO'");
    $db->bind(':t', $datos['tipo_id']);
    if (!$db->single()) {
        throw new ValidacionException('El tipo de documento no existe o está inactivo');
    }
    if ($datos['direccion_id']) {
        $db->query('SELECT 1 FROM tthh.tb_direcciones WHERE direccion_id = :d');
        $db->bind(':d', $datos['direccion_id']);
        if (!$db->single()) {
            throw new ValidacionException('La unidad que emite no existe');
        }
        $datos['firmante_id'] ??= gdTitular($db, $datos['direccion_id']);
    }
    if ($datos['firmante_id']) {
        gdUsuarioActivo($db, $datos['firmante_id'], 'quién firma');
    }
    if ($datos['respuesta_id']) {
        $original = gdDocumento($db, $datos['respuesta_id']);
        if (!$original || !gdPuedeVer($db, $original, $usuario, $permisos)) {
            throw new ValidacionException('El documento al que responde no existe o no está dirigido a usted');
        }
    }

    $db->beginTransaction();
    if ($metodo === 'PUT') {
        $id = (int) prop($p, 'documento_id', 0);
        $actual = $id ? gdDocumento($db, $id, true) : null;
        if (!$actual || (int) $actual['fk_usuario_crea'] !== $usuario) {
            $db->cancelTransaction();
            jsonResponse(['error' => 'Documento no encontrado', 'msg' => 'El borrador no existe o no es suyo'], 404);
        }
        if ($actual['documento_estado'] !== 'BORRADOR') {
            throw new ValidacionException('Solo se pueden editar borradores (el documento está ' . $actual['documento_estado'] . ')');
        }
        $db->query('UPDATE documental.tb_documentos SET fk_tipo_id = :t, fk_direccion_id = :d, documento_asunto = :a, documento_contenido = :c,
                           fk_usuario_firmante = :f, fk_documento_respuesta_id = :r, documento_anexos = :x, documento_actualizado = now()
                     WHERE documento_id = :id');
        $db->bind(':id', $id);
    } else {
        $db->query('INSERT INTO documental.tb_documentos (fk_tipo_id, fk_direccion_id, documento_asunto, documento_contenido, fk_usuario_firmante,
                           fk_documento_respuesta_id, documento_anexos, fk_usuario_crea)
                    VALUES (:t, :d, :a, :c, :f, :r, :x, :u) RETURNING documento_id');
        $db->bind(':u', $usuario);
    }
    $db->bind(':t', $datos['tipo_id']);
    $db->bind(':d', $datos['direccion_id']);
    $db->bind(':a', $datos['asunto']);
    $db->bind(':c', $datos['contenido']);
    $db->bind(':f', $datos['firmante_id']);
    $db->bind(':r', $datos['respuesta_id']);
    $db->bind(':x', $datos['anexos']);
    if ($metodo === 'POST') {
        $id = (int) $db->single()['documento_id'];
        gdRecorrido($db, $id, 'CREADO', $usuario);
    } else {
        $db->execute();
    }
    gdGuardarDestinatarios($db, $id, $datos['destinatarios']);
    $db->endTransaction();
    jsonResponse(['msg' => 'Borrador guardado', 'id' => $id]);
} catch (Throwable $e) {
    if ($db) {
        try { $db->cancelTransaction(); } catch (Throwable $x) {}
    }
    apiError($e, 'No se pudo guardar el documento');
}
