<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/sppat.php';
// GET ?anio=AAAA&mes=M -> planillas del mes y hojas con SPPAT sin planilla
// GET ?id=N            -> una planilla con su detalle (queda registrada la consulta en la hoja 002)
// GET ?tarifas=1       -> tarifas y productos del inventario
// Privilegio: APH_SPPAT o APH_SPPAT_GESTIONAR (datos de salud).
apiMetodo(['GET']);
try {
    $usuario = authUsuarioId();
    if ($usuario === null) {
        jsonResponse(['error' => 'No autorizado'], 403);
    }
    $db = new Database();
    requirePermiso($db, 'APH_SPPAT', 'APH_SPPAT_GESTIONAR');
    if (!empty($_GET['tarifas'])) {
        jsonResponse(['tarifas' => sppatTarifas($db), 'productos' => invFilas($db, "SELECT producto_id, concat_ws(' ', producto_codigo, '-', producto_nombre, producto_concentracion) AS nombre FROM inventario.tb_productos WHERE producto_estado = 'ACTIVO' ORDER BY producto_nombre")]);
    }
    if (($id = apiParamId()) !== null) {
        $p = sppatPlanilla($db, $id);
        if (!$p) {
            jsonResponse(['error' => 'Planilla no encontrada'], 404);
        }
        aphAcceso($db, (int) $p['fk_atencion_id'], $usuario, 'PLANILLA SPPAT: CONSULTA');
        jsonResponse($p);
    }
    $anio = apiParamId('anio') ?? (int) date('Y');
    $mes = apiParamId('mes') ?? (int) date('n');
    if ($anio < 2000 || $anio > 2100 || $mes > 12) {
        jsonResponse(['error' => 'Período inválido'], 400);
    }
    jsonResponse(sppatMes($db, $anio, $mes));
} catch (Throwable $e) {
    apiError($e, 'Error al obtener las planillas del SPPAT');
}
