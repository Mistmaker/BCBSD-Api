<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/inventario.php';
// GET ?bodega=N&producto=N[&desde=&hasta=] -> saldo anterior y movimientos. Privilegio: INV_KARDEX.
apiMetodo(['GET']);
try {
    $db = new Database();
    requirePermiso($db, 'INV_KARDEX');
    $b = apiParamId('bodega') ?? throw new ValidacionException('Seleccione la bodega');
    $p = apiParamId('producto') ?? throw new ValidacionException('Seleccione el producto');
    jsonResponse(invKardex($db, $b, $p, invFecha($_GET['desde'] ?? null, 'desde'), invFecha($_GET['hasta'] ?? null, 'hasta')));
} catch (Throwable $e) {
    apiError($e, 'Error al consultar el kardex');
}
