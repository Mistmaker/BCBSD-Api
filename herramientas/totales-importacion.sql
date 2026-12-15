-- =============================================================================
-- TOTALES: ¿cuántos registros hay en el sistema anterior (db_cbsd) y cuántos en esta base?
-- Solo lee (no cambia nada). Ejecutar en pgAdmin sobre la base nueva, con la extensión dblink.
-- 1) Edite la línea de conexión (misma que la variable "conexion" de script-3.sql).
-- 2) Ejecute todo. Columnas:
--    anterior / nueva     cantidad de registros en cada base;
--    diferencia           nueva - anterior (lo creado en el sistema nuevo suma; negativo = falta importar);
--    ultimo_anterior / ultimo_nuevo   código de la última orden registrada (para ver que la numeración continúa);
--    nota                 cómo se pasa ese dato al sistema nuevo.
-- =============================================================================
CREATE EXTENSION IF NOT EXISTS dblink;
SELECT dblink_connect('totales', 'dbname=db_cbsd host=localhost port=5432 user=postgres password=CAMBIAR');  -- <<< EDITE

CREATE TEMP TABLE tot_anterior AS
SELECT * FROM dblink('totales', $$
    SELECT 'personas', count(*), NULL::text FROM resources.tb_personas
    UNION ALL SELECT 'personal', count(*), NULL FROM tthh.tb_personal
    UNION ALL SELECT 'personal_puestos', count(*), NULL FROM tthh.tb_personal_puestos
    UNION ALL SELECT 'usuarios', count(*), NULL FROM admin.tb_usuarios
    UNION ALL SELECT 'vehiculos', count(*), NULL FROM resources.tb_vehiculos v
               WHERE EXISTS (SELECT 1 FROM logistica.tb_unidades u WHERE u.fk_vehiculo_id = v.vehiculo_id)
    UNION ALL SELECT 'conductores', count(*), NULL FROM tthh.tb_conductores
    UNION ALL SELECT 'ordenes_movilizacion', count(*), (SELECT orden_codigo FROM logistica.tb_ordenesmovilizacion ORDER BY orden_registro DESC NULLS LAST, orden_id DESC LIMIT 1) FROM logistica.tb_ordenesmovilizacion
    UNION ALL SELECT 'ordenes_combustible', count(*), (SELECT orden_codigo FROM logistica.tb_ordenescombustible ORDER BY orden_registro DESC NULLS LAST, orden_id DESC LIMIT 1) FROM logistica.tb_ordenescombustible
    UNION ALL SELECT 'ordenes_mantenimiento', count(*), (SELECT orden_codigo FROM logistica.tb_ordenesmantenimiento ORDER BY orden_registro DESC NULLS LAST, orden_id DESC LIMIT 1) FROM logistica.tb_ordenesmantenimiento
    UNION ALL SELECT 'informes_mantenimiento', count(*), NULL FROM logistica.tb_informemantenimiento
    UNION ALL SELECT 'planes_mantenimiento', count(*), NULL FROM logistica.tb_planesmantenimiento
    UNION ALL SELECT 'ordenes_trabajo', count(*), (SELECT orden_codigo FROM logistica.tb_ordenestrabajo ORDER BY orden_registro DESC NULLS LAST, orden_id DESC LIMIT 1) FROM logistica.tb_ordenestrabajo
$$) AS t (clave text, total bigint, ultimo text);
SELECT dblink_disconnect('totales');

WITH nueva (n, clave, revision, total, ultimo, nota) AS (VALUES
    (1,  'personas', 'Personas', (SELECT count(*) FROM resources.tb_personas), NULL::text, 'Importadas'),
    (2,  'personal', 'Personal (fichas)', (SELECT count(*) FROM tthh.tb_personal), NULL, 'Importado'),
    (3,  'personal_puestos', 'Puestos asignados al personal', (SELECT count(*) FROM tthh.tb_personal_puestos), NULL, 'Importados'),
    (4,  'usuarios', 'Usuarios', (SELECT count(*) FROM admin.tb_usuarios), NULL, 'Importados'),
    (5,  'vehiculos', 'Vehículos (unidades)', (SELECT count(*) FROM administrativo.tb_vehiculos), NULL, 'Importados'),
    (6,  'conductores', 'Conductores', (SELECT count(*) FROM tthh.tb_conductores), NULL, 'Importados'),
    (7,  'ordenes_movilizacion', 'Órdenes de movilización', (SELECT count(*) FROM logistica.tb_ordenesmovilizacion),
         (SELECT orden_codigo FROM logistica.tb_ordenesmovilizacion ORDER BY orden_registro DESC NULLS LAST, orden_id DESC LIMIT 1), 'No se importan de db_cbsd: comparar los últimos códigos'),
    (8,  'ordenes_combustible', 'Órdenes de combustible', (SELECT count(*) FROM logistica.tb_ordenesabastecimiento),
         (SELECT orden_codigo FROM logistica.tb_ordenesabastecimiento ORDER BY orden_registro DESC NULLS LAST, orden_id DESC LIMIT 1), 'No se importan de db_cbsd: comparar los últimos códigos (antes ABAS)'),
    (9,  'ordenes_mantenimiento', 'Órdenes de mantenimiento', (SELECT count(*) FROM logistica.tb_ordenesmantenimiento),
         (SELECT orden_codigo FROM logistica.tb_ordenesmantenimiento ORDER BY orden_registro DESC NULLS LAST, orden_id DESC LIMIT 1), 'Importadas'),
    (10, 'informes_mantenimiento', 'Informes de mantenimiento', (SELECT count(*) FROM logistica.tb_informemantenimiento), NULL, 'Importados'),
    (11, 'planes_mantenimiento', 'Planes de mantenimiento', (SELECT count(*) FROM logistica.tb_planesmantenimiento), NULL, 'Importados'),
    (12, 'ordenes_trabajo', 'Órdenes de trabajo', (SELECT count(*) FROM logistica.tb_ordenestrabajo),
         (SELECT orden_codigo FROM logistica.tb_ordenestrabajo ORDER BY orden_registro DESC NULLS LAST, orden_id DESC LIMIT 1), 'Importadas con su número')
)
SELECT n, revision, a.total AS anterior, nv.total AS nueva, nv.total - a.total AS diferencia,
       a.ultimo AS ultimo_anterior, nv.ultimo AS ultimo_nuevo, nota
  FROM nueva nv LEFT JOIN tot_anterior a USING (clave)
 ORDER BY n;
