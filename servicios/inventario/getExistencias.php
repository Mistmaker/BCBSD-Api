<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/inventario.php';
// GET [?bodega=N] -> existencias por bodega y producto con nivel (AGOTADO, BAJO, SUFICIENTE), costo promedio y lotes por caducar.
// Privilegio: INV_EXISTENCIAS (o registrar movimientos, para elegir el lote que sale).
apiMetodo(['GET']);
try {
    $db = new Database();
    requirePermiso($db, 'INV_EXISTENCIAS', 'INV_MOVIMIENTO_REGISTRAR', 'INV_AJUSTAR');
    $dias = max(0, (int) parametro($db, 'INV_DIAS_CADUCIDAD', 90));
    jsonResponse(['dias_caducidad' => $dias, 'existencias' => invExistencias($db, $dias, apiParamId('bodega'))]);
} catch (Throwable $e) {
    apiError($e, 'Error al consultar las existencias');
}
