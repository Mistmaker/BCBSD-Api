<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/atencionAph.php';
// GET -> ambulancias (con los vehículos que se pueden agregar) y establecimientos de salud. Privilegio: APH_CATALOGOS.
apiMetodo(['GET']);
try {
    $db = new Database();
    requirePermiso($db, 'APH_CATALOGOS');
    jsonResponse(array_intersect_key(aphCatalogos($db), ['ambulancias' => 1, 'establecimientos' => 1])
        + ['vehiculos' => invFilas($db, "SELECT vehiculo_id, concat_ws(' - ', NULLIF(vehiculo_sigla, ''), vehiculo_placa) AS nombre, vehiculo_tipo FROM administrativo.tb_vehiculos v
              WHERE COALESCE(vehiculo_estado, 'ACTIVO') NOT IN ('INACTIVO', 'BAJA', 'ELIMINADO') AND NOT EXISTS (SELECT 1 FROM aph.tb_ambulancias m WHERE m.fk_vehiculo_id = v.vehiculo_id) ORDER BY 2")]);
} catch (Throwable $e) {
    apiError($e, 'Error al obtener los catálogos de APH');
}
