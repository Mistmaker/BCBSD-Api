<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/atencionAph.php';
// POST -> crea un borrador desde un parte (fk_parte_id) -> { id }
// PUT  -> actualiza un borrador (atencion_id); reemplaza todo el detalle
// Devuelve además los avisos y lo que falta para cerrar. Privilegio: APH_ATENCION_REGISTRAR (el propio) o APH_ATENCION_SUPERVISAR.
$metodo = apiMetodo(['POST', 'PUT']);
$p = apiCuerpoJson();
$db = null;
try {
    $usuario = authUsuarioId();
    if ($usuario === null) {
        jsonResponse(['error' => 'No autorizado'], 403);
    }
    $db = new Database();
    requirePermiso($db, 'APH_ATENCION_REGISTRAR', 'APH_ATENCION_SUPERVISAR');
    $permisos = permisosUsuario($db, $usuario);
    $entidad = trim((string) parametro($db, 'APH_ENTIDAD_SISTEMA', '')) ?: (string) institucion($db)['sistema_nombre'];
    $d = aphValidar($p);
    $db->beginTransaction();
    $id = null;
    $parte = invId(prop($p, 'fk_parte_id'), 'el parte');
    if ($metodo === 'PUT') {
        $id = invId(prop($p, 'atencion_id'), 'la hoja');
        invFilas($db, 'SELECT 1 FROM aph.tb_atenciones WHERE atencion_id = :id FOR UPDATE', [':id' => $id]);
        $actual = $id ? aphObtener($db, $id) : null;
        if (!$actual || (!aphPuedeEditar($actual, $permisos, $usuario) && $actual['atencion_estado'] === 'BORRADOR')) {
            $db->cancelTransaction();
            jsonResponse(['error' => 'Hoja no encontrada', 'msg' => 'La hoja no existe o la transcribe otra persona'], 404);
        }
        if ($actual['atencion_estado'] !== 'BORRADOR') {
            throw new ValidacionException('La hoja está ' . mb_strtolower($actual['atencion_estado']) . ': solo se aclara con una nota');
        }
        $parte = (int) $actual['fk_parte_id']; // el parte de origen no cambia
    } elseif (!$parte) {
        throw new ValidacionException('Seleccione el parte del que nace la hoja');
    }
    $id = aphGuardar($db, $id, $parte, $d, $usuario, $entidad);
    aphAcceso($db, $id, $usuario, $metodo === 'POST' ? 'CREACIÓN' : 'EDICIÓN');
    $db->endTransaction();
    jsonResponse(['msg' => 'Borrador guardado', 'id' => $id] + aphRevision($db, aphObtener($db, $id)), $metodo === 'POST' ? 201 : 200);
} catch (Throwable $e) {
    $db?->cancelTransaction();
    apiError($e, 'Error al guardar la hoja 002');
}
