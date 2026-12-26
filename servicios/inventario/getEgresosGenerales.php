<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/inventarioExterno.php';
// Egresos aprobados de la bodega general (sistema financiero, solo lectura). Privilegio: INV_EGRESO_IMPORTAR.
// GET ?desde=&hasta=&buscar= -> { egresos: [... documento_id y documento_codigo si ya ingresó], cambios: [ingresos cuyo egreso cambió allá] }
// GET ?id=N -> el egreso con sus productos y la relación guardada con el catálogo (producto_id, factor)
apiMetodo(['GET']);
try {
    $db = new Database();
    requirePermiso($db, 'INV_EGRESO_IMPORTAR');
    $fin = extConexion();
    if ($id = apiParamId()) {
        $e = extEgresosPorId($fin, [$id])[$id] ?? null;
        if (!$e) {
            jsonResponse(['error' => 'Egreso no encontrado'], 404);
        }
        $ids = implode(',', array_map('intval', array_column($e['lineas'], 'externo_id'))) ?: '0';
        $rel = array_column(invNumeros(invFilas($db, "SELECT x.externo_id, x.fk_producto_id, x.externo_factor FROM inventario.tb_productos_externos x
              JOIN inventario.tb_productos p ON p.producto_id = x.fk_producto_id AND p.producto_estado = 'ACTIVO' WHERE x.externo_id IN ($ids)"), 'externo_factor'), null, 'externo_id');
        foreach ($e['lineas'] as &$l) {
            $l['producto_id'] = $rel[$l['externo_id']]['fk_producto_id'] ?? null;
            $l['factor'] = $rel[$l['externo_id']]['externo_factor'] ?? 1;
        }
        unset($l);
        $ya = extImportados($db, [$id])[$id] ?? null;
        jsonResponse($e + ['documento_id' => $ya['documento_id'] ?? null, 'documento_codigo' => $ya['documento_codigo'] ?? null]);
    }
    $hasta = invFecha($_GET['hasta'] ?? null, 'la fecha final') ?? date('Y-m-d');
    $desde = invFecha($_GET['desde'] ?? null, 'la fecha inicial') ?? date('Y-m-d', strtotime("$hasta -60 days"));
    $egresos = extEgresos($fin, $desde, $hasta, invTexto($_GET['buscar'] ?? null));
    $ya = extImportados($db, array_column($egresos, 'egreso_id'));
    foreach ($egresos as &$e) {
        $e += ['documento_id' => $ya[$e['egreso_id']]['documento_id'] ?? null, 'documento_codigo' => $ya[$e['egreso_id']]['documento_codigo'] ?? null];
    }
    unset($e);
    // Los ingresados en el último año se comparan con su egreso actual
    $importados = extImportados($db);
    $hoy = extEgresosPorId($fin, array_keys($importados));
    $cambios = [];
    foreach ($importados as $k => $d) {
        if ($c = extCambios(json_decode($d['documento_externo'], true), $hoy[$k] ?? null)) {
            $cambios[] = ['documento_id' => $d['documento_id'], 'documento_codigo' => $d['documento_codigo'], 'cambios' => $c];
        }
    }
    jsonResponse(['egresos' => $egresos, 'cambios' => $cambios]);
} catch (Throwable $e) {
    apiError($e, 'Error al consultar los egresos de la bodega general');
}
