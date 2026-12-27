<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/atencionAph.php';
// GET ?anio=AAAA&mes=M  -> hojas 002 que el usuario puede ver (sin diagnóstico)
// GET ?id=N             -> hoja completa con sus avisos y faltantes (queda registrada la consulta)
// GET ?accesos=N        -> quién vio o cambió la hoja (APH_ATENCION_SUPERVISAR)
// GET ?config=1         -> listas del formulario
// GET ?partes=1&buscar= -> partes de los que puede nacer una hoja
// GET ?parte=N          -> datos del parte que se proponen en una hoja nueva
// GET ?lotes=N&vehiculo=V -> lotes del producto en la bodega de la ambulancia
// Son datos de salud: APH_ATENCIONES ve las propias; APH_ATENCION_VER_TODAS o SUPERVISAR, todas.
apiMetodo(['GET']);
try {
    $usuario = authUsuarioId();
    if ($usuario === null) {
        jsonResponse(['error' => 'No autorizado'], 403);
    }
    $db = new Database();
    requirePermiso($db, ...APH_LECTURA);
    $permisos = permisosUsuario($db, $usuario);
    if (!empty($_GET['config'])) {
        jsonResponse(aphCatalogos($db));
    }
    if (!empty($_GET['partes'])) {
        requirePermiso($db, 'APH_ATENCION_REGISTRAR');
        jsonResponse(aphPartes($db, trim((string) ($_GET['buscar'] ?? ''))));
    }
    if (($parte = apiParamId('parte')) !== null) {
        requirePermiso($db, 'APH_ATENCION_REGISTRAR');
        jsonResponse(aphDesdeParte($db, $parte));
    }
    if (($producto = apiParamId('lotes')) !== null) {
        jsonResponse(invNumeros(invFilas($db, 'SELECT l.lote_id, l.lote_codigo, l.lote_caducidad::text AS lote_caducidad, x.existencia_cantidad FROM inventario.tb_existencias x JOIN inventario.tb_lotes l ON l.lote_id = x.lote_id
              JOIN inventario.tb_bodegas b ON b.bodega_id = x.fk_bodega_id WHERE x.fk_producto_id = :p AND b.fk_vehiculo_id = :v AND x.existencia_cantidad > 0 ORDER BY l.lote_caducidad', [':p' => $producto, ':v' => apiParamId('vehiculo')]), 'existencia_cantidad'));
    }
    if (($id = apiParamId('accesos')) !== null) {
        requirePermiso($db, 'APH_ATENCION_SUPERVISAR');
        jsonResponse(aphAccesos($db, $id));
    }
    $personal = partePersonalDeUsuario($db, $usuario);
    if (($id = apiParamId()) !== null) {
        $a = aphObtener($db, $id);
        if (!$a || !aphPuedeVer($a, $permisos, $usuario, $personal)) {
            jsonResponse(['error' => 'Hoja no encontrada', 'msg' => 'La hoja no existe o no tiene acceso a ella'], 404);
        }
        aphAcceso($db, $id, $usuario, 'CONSULTA');
        jsonResponse($a + ['puede_editar' => aphPuedeEditar($a, $permisos, $usuario), 'escaneado_max_mb' => min((int) parametro($db, 'APH_ESCANEO_MAX_MB', 10), docLimiteSubidaMb())]
            + ($a['atencion_estado'] === 'BORRADOR' ? aphRevision($db, $a) : ['avisos' => [], 'faltantes' => []]));
    }
    $anio = apiParamId('anio') ?? (int) date('Y');
    $mes = apiParamId('mes');
    if ($anio < 2000 || $anio > 2100 || ($mes !== null && $mes > 12)) {
        jsonResponse(['error' => 'Período inválido'], 400);
    }
    jsonResponse(aphListar($db, $anio, $mes, $permisos, $usuario, $personal, apiParamId('departe')));
} catch (Throwable $e) {
    apiError($e, 'Error al obtener las hojas 002');
}
