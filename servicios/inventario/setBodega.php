<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/inventario.php';
// POST crea / PUT edita (con bodega_id). PUT { bodega_id, producto_id, minimo } fija el mínimo de un producto en la bodega.
// Privilegio: INV_BODEGA_GESTIONAR.
$metodo = apiMetodo(['POST', 'PUT']);
$b = apiCuerpoJson();
try {
    $db = new Database();
    requirePermiso($db, 'INV_BODEGA_GESTIONAR');
    $id = $metodo === 'PUT' ? (invId(prop($b, 'bodega_id'), 'la bodega') ?? throw new ValidacionException('Indique la bodega')) : null;
    if ($id && property_exists($b, 'minimo')) {
        $producto = invId(prop($b, 'producto_id'), 'el producto') ?? throw new ValidacionException('Indique el producto');
        if (!is_numeric($b->minimo) || $b->minimo < 0) {
            throw new ValidacionException('El mínimo debe ser 0 o mayor');
        }
        invEjecutar($db, 'INSERT INTO inventario.tb_saldos (fk_bodega_id, fk_producto_id, saldo_minimo) VALUES (:b, :p, :m)
                          ON CONFLICT (fk_bodega_id, fk_producto_id) DO UPDATE SET saldo_minimo = excluded.saldo_minimo', [':b' => $id, ':p' => $producto, ':m' => $b->minimo]);
        jsonResponse(['msg' => 'Mínimo actualizado']);
    }
    $f = invBodegaValidar($b);
    if ($id && $f['bodega_estado'] === 'INACTIVO' && invFilas($db, 'SELECT 1 FROM inventario.tb_saldos WHERE fk_bodega_id = :b AND saldo_cantidad > 0 LIMIT 1', [':b' => $id])) {
        throw new ValidacionException('La bodega aún tiene existencias: transfiéralas antes de desactivarla');
    }
    $id = invGuardarFila($db, 'tb_bodegas', 'bodega_id', $id, $f + ($id ? [] : ['fk_usuario_id' => authUsuarioId()]));
    $id ? jsonResponse(['msg' => 'Bodega guardada', 'id' => $id], $metodo === 'PUT' ? 200 : 201) : jsonResponse(['error' => 'Bodega no encontrada'], 404);
} catch (PDOException $e) {
    if (($e->errorInfo[0] ?? '') === '23505') {
        jsonResponse(['error' => 'Bodega repetida', 'msg' => 'Ya existe una bodega con ese nombre o para esa unidad'], 409);
    }
    apiError($e, 'Error al guardar la bodega');
} catch (Throwable $e) {
    apiError($e, 'Error al guardar la bodega');
}
