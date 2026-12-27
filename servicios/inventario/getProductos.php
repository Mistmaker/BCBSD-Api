<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/inventario.php';
// GET -> todos los productos con su existencia total. Privilegio: INV_PRODUCTOS.
apiMetodo(['GET']);
try {
    $db = new Database();
    requirePermiso($db, 'INV_PRODUCTOS', 'INV_PRODUCTO_GESTIONAR');
    jsonResponse(invNumeros(invFilas($db, 'SELECT p.*, COALESCE((SELECT sum(s.saldo_cantidad) FROM inventario.tb_saldos s WHERE s.fk_producto_id = p.producto_id), 0)::float AS existencia
                                  FROM inventario.tb_productos p ORDER BY p.producto_nombre, p.producto_codigo'), 'existencia'));
} catch (Throwable $e) {
    apiError($e, 'Error al consultar los productos');
}
