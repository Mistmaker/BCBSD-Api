<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/inventario.php';
// POST crea / PUT edita (con producto_id). El control de lote no se cambia si el producto ya tuvo movimientos. Privilegio: INV_PRODUCTO_GESTIONAR.
$metodo = apiMetodo(['POST', 'PUT']);
$p = apiCuerpoJson();
try {
    $db = new Database();
    requirePermiso($db, 'INV_PRODUCTO_GESTIONAR');
    $f = invProductoValidar($p);
    $id = $metodo === 'PUT' ? (invId(prop($p, 'producto_id'), 'el producto') ?? throw new ValidacionException('Indique el producto')) : null;
    if ($id) {
        $a = invFilas($db, 'SELECT p.producto_controla_lote, EXISTS (SELECT 1 FROM inventario.tb_kardex k WHERE k.fk_producto_id = p.producto_id) AS movido,
                                   (SELECT COALESCE(sum(saldo_cantidad), 0) FROM inventario.tb_saldos s WHERE s.fk_producto_id = p.producto_id)::float AS existencia
                              FROM inventario.tb_productos p WHERE p.producto_id = :id', [':id' => $id])[0] ?? null;
        if (!$a) {
            jsonResponse(['error' => 'Producto no encontrado'], 404);
        }
        if ($a['movido'] && $a['producto_controla_lote'] !== $f['producto_controla_lote']) {
            throw new ValidacionException('El producto ya tiene movimientos: no se puede cambiar el control de lote y caducidad');
        }
        if ($f['producto_estado'] === 'INACTIVO' && $a['existencia'] > 0) {
            throw new ValidacionException('El producto aún tiene existencias: no se puede desactivar');
        }
    }
    $id = invGuardarFila($db, 'tb_productos', 'producto_id', $id, $f + ($id ? [] : ['fk_usuario_id' => authUsuarioId()]));
    jsonResponse(['msg' => 'Producto guardado', 'id' => $id], $metodo === 'PUT' ? 200 : 201);
} catch (PDOException $e) {
    if (($e->errorInfo[0] ?? '') === '23505') {
        jsonResponse(['error' => 'Código repetido', 'msg' => 'Ya existe un producto con ese código'], 409);
    }
    apiError($e, 'Error al guardar el producto');
} catch (Throwable $e) {
    apiError($e, 'Error al guardar el producto');
}
