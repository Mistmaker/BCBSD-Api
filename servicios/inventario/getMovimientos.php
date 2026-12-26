<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/inventario.php';
// GET ?anio=AAAA[&tipo=][&estado=][&bodega=N] -> movimientos; ?id=N -> uno con su detalle. Privilegio: INV_MOVIMIENTOS.
apiMetodo(['GET']);
try {
    $db = new Database();
    requirePermiso($db, 'INV_MOVIMIENTOS', 'INV_MOVIMIENTO_REGISTRAR');
    $id = apiParamId();
    if ($id !== null) {
        $d = invDocumento($db, $id);
        $d ? jsonResponse($d) : jsonResponse(['error' => 'Movimiento no encontrado'], 404);
    }
    $donde = ' AND d.documento_anio = :a';
    $params = [':a' => apiParamId('anio') ?? (int) date('Y')];
    foreach (['tipo' => 'documento_tipo', 'estado' => 'documento_estado'] as $k => $c) {
        if (!empty($_GET[$k])) {
            $donde .= " AND d.$c = :$k";
            $params[":$k"] = strtoupper((string) $_GET[$k]);
        }
    }
    if ($b = apiParamId('bodega')) {
        $donde .= ' AND :b IN (d.fk_bodega_origen_id, d.fk_bodega_destino_id)';
        $params[':b'] = $b;
    }
    jsonResponse(invDocumentos($db, $donde, $params));
} catch (Throwable $e) {
    apiError($e, 'Error al consultar los movimientos');
}
