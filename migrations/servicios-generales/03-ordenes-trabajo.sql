-- =============================================================================
-- ÓRDENES DE TRABAJO (Servicios generales) - re-ejecutable, no borra datos
-- Autorizan un trabajo externo sobre una unidad, normalmente el lavado (LAVADA COMPLETA) en una lavadora (destino).
-- Se emiten varias a la vez: una orden por cada unidad seleccionada, con números consecutivos.
-- Código {SIGLAS}{AA}ODT{NNNNN} (p. ej. CBSD26ODT00341); la secuencia reinicia cada año.
-- Misma estructura que logistica.tb_ordenestrabajo del sistema anterior (la importación la copia con su número), salvo:
--   fk_unidad_id (logistica.tb_unidades) -> fk_vehiculo_id; fk_estacion_id -> orden_estacion (nombre a la fecha de emisión).
-- Formato impreso: reportes/formatos/servicios-generales/orden_trabajo.html (dos copias por hoja, como el anterior).
-- =============================================================================

CREATE TABLE IF NOT EXISTS logistica.tb_ordenestrabajo (
    orden_id SERIAL NOT NULL PRIMARY KEY,
    orden_registro timestamp without time zone DEFAULT ('now'::text)::timestamp(0) with time zone,
    orden_estado text NOT NULL DEFAULT 'EMITIDA',             -- EMITIDA | ANULADA
    fk_usuario_id integer NOT NULL REFERENCES admin.tb_usuarios(usuario_id),
    fk_vehiculo_id integer NOT NULL REFERENCES administrativo.tb_vehiculos(vehiculo_id),
    orden_estacion text,                                       -- estación o área de la unidad al emitir
    operador_id integer REFERENCES tthh.tb_conductores(conductor_id),   -- opcional; si falta se llena a mano en el impreso
    director_administrativo integer REFERENCES tthh.tb_personal_puestos(ppersonal_id),  -- RECIBIDO POR
    director_cargo text,
    tecnico_servicios integer NOT NULL REFERENCES tthh.tb_personal_puestos(ppersonal_id),  -- EMITIDO POR (responsable)
    tecnico_puesto text,
    orden_codigo text NOT NULL UNIQUE,
    orden_serie integer NOT NULL DEFAULT 0,                    -- "ÓRDENES DE TRABAJO NO. 340"
    orden_anio integer NOT NULL,
    orden_lote text,                                           -- órdenes emitidas juntas (se imprimen de una vez)
    orden_tipo text NOT NULL,                                  -- LAVADA COMPLETA... (parámetro ODT_TIPOS_TRABAJO)
    orden_destino text NOT NULL,                               -- lavadora o taller
    orden_fecha_emision timestamp without time zone NOT NULL DEFAULT ('now'::text)::timestamp(0) with time zone,
    orden_fecha_validez date NOT NULL,                         -- VÁLIDO HASTA
    orden_fecha_utilizacion date,                              -- F. DE INGRESO A LAVADORA
    orden_observaciones text,
    orden_motivo_anulacion text,
    orden_fecha_anulacion timestamp without time zone,
    fk_usuario_anula integer REFERENCES admin.tb_usuarios(usuario_id)
);
CREATE INDEX IF NOT EXISTS ix_ordenestrabajo_anio_serie ON logistica.tb_ordenestrabajo (orden_anio, orden_serie);
CREATE INDEX IF NOT EXISTS ix_ordenestrabajo_vehiculo ON logistica.tb_ordenestrabajo (fk_vehiculo_id, orden_fecha_emision DESC);
CREATE INDEX IF NOT EXISTS ix_ordenestrabajo_lote ON logistica.tb_ordenestrabajo (orden_lote);
COMMENT ON TABLE logistica.tb_ordenestrabajo IS 'Órdenes de trabajo (lavado de vehículos y trabajos externos): una por unidad';

-- Parámetros
INSERT INTO admin.tb_params (param_key, param_value, param_type, param_name, param_modulo) VALUES
    ('ODT_TIPOS_TRABAJO', 'LAVADA COMPLETA|LAVADA SENCILLA|LAVADA DE MOTOR|LAVADA DE CHASIS|ENGRASADO|PULVERIZADO',
     'LISTA', 'Órdenes de trabajo: tipos de trabajo que se pueden elegir', 'SERVICIOS GENERALES'),
    ('ODT_CARGOS_RESPONSABLE', 'PROFESIONAL TÉCNICO EN SERVICIOS GENERALES|ANALISTA DE MANTENIMIENTO VEHICULAR', 'LISTA',
     'Órdenes de trabajo: cargos sugeridos para el responsable (además del puesto que tiene en Talento Humano)', 'SERVICIOS GENERALES'),
    ('ODT_DIRECTOR_CARGO_COMPLEMENTO', 'ADMINISTRADOR DE LA ORDEN DE COMPRA', 'TEXTO',
     'Órdenes de trabajo: texto que se agrega al cargo de quien recibe (director administrativo) en el impreso; vacío = solo su puesto',
     'SERVICIOS GENERALES'),
    ('ODT_VALIDEZ_DIAS', '0', 'NUMERO',
     'Órdenes de trabajo: días de validez por defecto desde la emisión (0 = hasta el fin del mes de emisión)', 'SERVICIOS GENERALES'),
    ('ODT_CONTINUAR_NUMERACION', '', 'TEXTO',
     'Órdenes de trabajo: solo si NO se importaron las del sistema anterior: último número emitido allá, como AAAA:NÚMERO (p. ej. 2026:340); vacío = sigue lo registrado',
     'SERVICIOS GENERALES')
ON CONFLICT (param_key) DO NOTHING;

-- Menú y privilegios: Dir. Administrativa > Servicios generales (03-menu.sql los ubica en Gestión)
ALTER TABLE admin.tb_roles ADD COLUMN IF NOT EXISTS rol_codigo text;
INSERT INTO admin.tb_submodulos (fk_modulo_id, submodulo_nombre)
SELECT m.modulo_id, 'Servicios generales' FROM admin.tb_modulos m
 WHERE m.modulo_nombre = 'Dir. Administrativa'
   AND NOT EXISTS (SELECT 1 FROM admin.tb_submodulos x WHERE x.fk_modulo_id = m.modulo_id AND x.submodulo_nombre = 'Servicios generales');

INSERT INTO admin.tb_roles (rol_nombre, rol_descripcion, fk_submodulo_id, rol_path, rol_codigo)
SELECT v.nombre, v.descripcion, s.submodulo_id, v.ruta, v.codigo
  FROM (VALUES
        ('Órdenes de trabajo', 'Acceso a las órdenes de trabajo (lavado de vehículos) y su impresión', '/admin/ordenes-trabajo', 'ADM_ORDENES_TRABAJO'),
        ('Registrar órdenes de trabajo', 'Emitir, editar y anular órdenes de trabajo', NULL, 'ADM_ORDEN_TRABAJO_GESTIONAR')
       ) AS v(nombre, descripcion, ruta, codigo)
  JOIN admin.tb_modulos m ON m.modulo_nombre = 'Dir. Administrativa'
  JOIN admin.tb_submodulos s ON s.fk_modulo_id = m.modulo_id AND s.submodulo_nombre = 'Servicios generales'
 WHERE NOT EXISTS (SELECT 1 FROM admin.tb_roles r WHERE r.rol_codigo = v.codigo)
   AND NOT EXISTS (SELECT 1 FROM admin.tb_roles r WHERE v.ruta IS NOT NULL AND r.rol_path = v.ruta);

-- Asignación inicial: administradores (parámetro SIS_ADMINISTRADORES) y quienes ya emiten órdenes de movilización
INSERT INTO admin.tb_usuario_rol (fk_usuario_id, fk_rol_id)
SELECT DISTINCT u.usuario_id, p.rol_id
  FROM admin.tb_usuarios u
  JOIN admin.tb_roles p ON p.rol_codigo IN ('ADM_ORDENES_TRABAJO', 'ADM_ORDEN_TRABAJO_GESTIONAR')
 WHERE (admin.fn_es_administrador(u.usuario_id)
        OR EXISTS (SELECT 1 FROM admin.tb_usuario_rol ur JOIN admin.tb_roles r ON r.rol_id = ur.fk_rol_id
                    WHERE ur.fk_usuario_id = u.usuario_id AND r.rol_codigo = 'ADM_MOVILIZACION_CREAR'))
   AND NOT EXISTS (SELECT 1 FROM admin.tb_usuario_rol x WHERE x.fk_usuario_id = u.usuario_id AND x.fk_rol_id = p.rol_id);
-- y el perfil de administrador
INSERT INTO admin.tb_perfil_rol (fk_perfil_id, fk_rol_id)
SELECT pf.perfil_id, r.rol_id FROM admin.tb_perfiles pf JOIN admin.tb_roles r ON r.rol_codigo IN ('ADM_ORDENES_TRABAJO', 'ADM_ORDEN_TRABAJO_GESTIONAR')
 WHERE admin.fn_perfil_es_administrador(pf.perfil_id)
ON CONFLICT DO NOTHING;
