-- Usuario de SOLO LECTURA para que el inventario consulte los egresos de la bodega general.
-- Ejecutar UNA vez en la base del sistema administrativo financiero, con un usuario administrador. No cambia sus tablas ni sus datos.
-- 1) Cambie la clave. 2) Escriba los mismos datos en classes/config.local.php del API (FIN_DB_*). No suba la clave al repositorio.
CREATE ROLE bcbsd_lectura LOGIN PASSWORD 'CAMBIAR' NOSUPERUSER NOCREATEDB NOCREATEROLE CONNECTION LIMIT 10;
ALTER ROLE bcbsd_lectura SET default_transaction_read_only = on;
GRANT USAGE ON SCHEMA public TO bcbsd_lectura;
GRANT SELECT ON public.inv_movimiento, public.inv_movimiento_det, public.web_producto, public.nom_departamento TO bcbsd_lectura;

-- Comprobación: últimos egresos aprobados
SELECT id_movimiento, fecha, comprobante, estado, detalle FROM public.inv_movimiento
 WHERE trim(tipo) = 'E' AND trim(estado) = 'aprobado' ORDER BY id_movimiento DESC LIMIT 5;
