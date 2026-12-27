<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/inventario.php';
// GET -> bodegas con su estación, unidad, responsable y número de productos con existencias. Privilegio: INV_BODEGAS.
apiMetodo(['GET']);
try {
    $db = new Database();
    requirePermiso($db, 'INV_BODEGAS', 'INV_BODEGA_GESTIONAR');
    jsonResponse(invFilas($db, "SELECT b.*, e.estacion_nombre, COALESCE(NULLIF(v.vehiculo_sigla, ''), v.vehiculo_placa) AS vehiculo, p.bodega_nombre AS padre_nombre,
               (SELECT concat_ws(' ', pe.persona_apellidos, pe.persona_nombres) FROM tthh.tb_personal t JOIN resources.tb_personas pe ON pe.persona_id = t.fk_persona_id WHERE t.personal_id = b.fk_responsable_id) AS responsable,
               (SELECT count(*) FROM inventario.tb_saldos s WHERE s.fk_bodega_id = b.bodega_id AND s.saldo_cantidad > 0)::int AS productos
          FROM inventario.tb_bodegas b LEFT JOIN operaciones.tb_estaciones e ON e.estacion_id = b.fk_estacion_id
          LEFT JOIN administrativo.tb_vehiculos v ON v.vehiculo_id = b.fk_vehiculo_id LEFT JOIN inventario.tb_bodegas p ON p.bodega_id = b.fk_bodega_padre_id
         ORDER BY CASE b.bodega_tipo WHEN 'GENERAL' THEN 1 WHEN 'ESTACION' THEN 2 ELSE 3 END, b.bodega_nombre"));
} catch (Throwable $e) {
    apiError($e, 'Error al consultar las bodegas');
}
