<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/inventario.php';
// GET -> listas de los formularios: productos y bodegas activos, motivos, personal en funciones, categorías, unidades y listas para crear bodegas.
// Privilegio: cualquiera de lectura del módulo.
apiMetodo(['GET']);
try {
    $db = new Database();
    requirePermiso($db, ...INV_LECTURA);
    jsonResponse([
        'productos' => invFilas($db, "SELECT producto_id, producto_codigo, producto_nombre, producto_presentacion, producto_concentracion, producto_unidad, producto_controla_lote
                                        FROM inventario.tb_productos WHERE producto_estado = 'ACTIVO' ORDER BY producto_nombre, producto_codigo"),
        'bodegas' => invFilas($db, "SELECT bodega_id, bodega_nombre, bodega_tipo, fk_bodega_padre_id FROM inventario.tb_bodegas WHERE bodega_estado = 'ACTIVO'
                                     ORDER BY CASE bodega_tipo WHEN 'GENERAL' THEN 1 WHEN 'ESTACION' THEN 2 ELSE 3 END, bodega_nombre"),
        'motivos' => invFilas($db, "SELECT motivo_id, motivo_tipo, motivo_nombre, motivo_pide_referencia, motivo_permite_caducado FROM inventario.tb_motivos WHERE motivo_estado = 'ACTIVO' ORDER BY motivo_id"),
        'personal' => invFilas($db, "SELECT personal_id, concat_ws(' ', persona_apellidos, persona_nombres) AS nombre, puesto_nombre AS cargo FROM tthh.vw_personal_en_funciones ORDER BY 2"),
        'categorias' => array_column(invFilas($db, 'SELECT DISTINCT producto_categoria AS v FROM inventario.tb_productos WHERE producto_categoria IS NOT NULL ORDER BY 1'), 'v'),
        'unidades' => array_column(invFilas($db, 'SELECT DISTINCT producto_unidad AS v FROM inventario.tb_productos ORDER BY 1'), 'v'),
        'tipos_producto' => INV_TIPOS_PRODUCTO,
        'estaciones' => invFilas($db, "SELECT estacion_id, estacion_nombre FROM operaciones.tb_estaciones WHERE COALESCE(estacion_estado, 'ACTIVO') = 'ACTIVO' ORDER BY estacion_nombre"),
        'vehiculos' => invFilas($db, "SELECT vehiculo_id, vehiculo_sigla, vehiculo_placa, vehiculo_tipo FROM administrativo.tb_vehiculos WHERE COALESCE(vehiculo_estado, 'ACTIVO') NOT IN ('INACTIVO', 'BAJA', 'ELIMINADO')
                                       ORDER BY (vehiculo_tipo ILIKE '%AMBULANCIA%') DESC NULLS LAST, vehiculo_sigla, vehiculo_placa"),
    ]);
} catch (Throwable $e) {
    apiError($e, 'Error al consultar las listas de inventario');
}
