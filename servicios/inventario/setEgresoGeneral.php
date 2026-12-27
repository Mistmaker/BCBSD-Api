<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/inventarioExterno.php';
// POST { egreso_id, fk_bodega_destino_id, documento_fecha, entrega_*, recibe_*, documento_observaciones,
//        lineas: [{ linea_id, producto_id | nuevo: {producto...}, factor, recibido: [{ cantidad, lote_codigo, lote_caducidad }] }] }
// Registra y confirma el ingreso del egreso. Privilegio: INV_EGRESO_IMPORTAR (crear productos nuevos exige además INV_PRODUCTO_GESTIONAR).
apiMetodo(['POST']);
$p = apiCuerpoJson();
$db = null;
try {
    $usuario = authUsuarioId();
    if ($usuario === null) {
        jsonResponse(['error' => 'No autorizado'], 403);
    }
    $db = new Database();
    requirePermiso($db, 'INV_EGRESO_IMPORTAR');
    $crea = in_array('INV_PRODUCTO_GESTIONAR', permisosUsuario($db), true);
    $siglas = institucion($db)['sistema_siglas'];
    $fin = extConexion();
    $db->beginTransaction();
    [$id, $codigo] = extImportar($db, $fin, $siglas, $p, $usuario, $crea);
    $db->endTransaction();
    jsonResponse(['msg' => "Ingreso $codigo registrado", 'id' => $id, 'codigo' => $codigo], 201);
} catch (Throwable $e) {
    $db?->cancelTransaction();
    apiError($e, 'Error al registrar el egreso');
}
