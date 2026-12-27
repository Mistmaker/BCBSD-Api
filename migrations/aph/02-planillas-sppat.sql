-- COBRO AL SPPAT: tarifas, planilla por hoja 002 cerrada y matriz mensual. La planilla copia los datos de la tarifa: cambiar una tarifa
-- no altera las planillas ya hechas. Re-ejecutable; no borra datos.
CREATE TABLE IF NOT EXISTS aph.tb_tarifas (
    tarifa_id SERIAL PRIMARY KEY,
    tarifa_codigo text NOT NULL,                           -- anexo 6 de la matriz
    tarifa_descripcion text NOT NULL,
    tarifa_tipo text NOT NULL CHECK (tarifa_tipo IN ('P', 'I', 'M')),  -- procedimiento (ambulancia), insumo, medicamento
    tarifa_valor numeric(12,4) NOT NULL CHECK (tarifa_valor >= 0),
    tarifa_automatica boolean NOT NULL DEFAULT false,      -- va en todas las planillas (p. ej. el arranque de la ambulancia)
    tarifa_estado text NOT NULL DEFAULT 'ACTIVO' CHECK (tarifa_estado IN ('ACTIVO', 'INACTIVO'))
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_tarifas ON aph.tb_tarifas (upper(tarifa_codigo));
-- Con qué tarifa se cobra cada producto del inventario
CREATE TABLE IF NOT EXISTS aph.tb_tarifa_productos (
    fk_producto_id integer PRIMARY KEY REFERENCES inventario.tb_productos(producto_id),
    fk_tarifa_id integer NOT NULL REFERENCES aph.tb_tarifas(tarifa_id)
);
CREATE TABLE IF NOT EXISTS aph.tb_planillas (
    planilla_id SERIAL PRIMARY KEY,
    fk_atencion_id integer NOT NULL REFERENCES aph.tb_atenciones(atencion_id),
    planilla_anio integer NOT NULL, planilla_mes integer NOT NULL CHECK (planilla_mes BETWEEN 1 AND 12),
    planilla_reclamo integer NOT NULL,                     -- número de reclamo dentro del mes
    planilla_formulario text,                              -- número impreso en la hoja 002: es el N.º de planilla de la matriz (vacío: falta, no se puede presentar)
    planilla_estado text NOT NULL DEFAULT 'BORRADOR' CHECK (planilla_estado IN ('BORRADOR', 'PRESENTADA', 'ANULADA')),
    evento_fecha date, evento_hora time without time zone, evento_ciudad text,
    planilla_nacimiento date, planilla_cie1 text, planilla_cie2 text,  -- copiados de la hoja; se completan aquí porque la hoja ya está cerrada
    planilla_observaciones text,
    fk_usuario_id integer NOT NULL REFERENCES admin.tb_usuarios(usuario_id),
    planilla_registro timestamp without time zone NOT NULL DEFAULT now()::timestamp(0),
    fk_usuario_actualiza integer REFERENCES admin.tb_usuarios(usuario_id), planilla_actualizado timestamp without time zone, planilla_anulado_motivo text
);
ALTER TABLE aph.tb_planillas ALTER COLUMN planilla_formulario DROP NOT NULL;
CREATE UNIQUE INDEX IF NOT EXISTS ux_planillas_atencion ON aph.tb_planillas (fk_atencion_id) WHERE planilla_estado <> 'ANULADA';
CREATE UNIQUE INDEX IF NOT EXISTS ux_planillas_reclamo ON aph.tb_planillas (planilla_anio, planilla_mes, planilla_reclamo) WHERE planilla_estado <> 'ANULADA';
CREATE UNIQUE INDEX IF NOT EXISTS ux_planillas_formulario ON aph.tb_planillas (upper(planilla_formulario)) WHERE planilla_estado <> 'ANULADA';
CREATE TABLE IF NOT EXISTS aph.tb_planillas_detalle (
    detalle_id SERIAL PRIMARY KEY,
    fk_planilla_id integer NOT NULL REFERENCES aph.tb_planillas(planilla_id) ON DELETE CASCADE,
    detalle_codigo text, detalle_descripcion text NOT NULL, detalle_tipo text CHECK (detalle_tipo IN ('P', 'I', 'M')),
    detalle_cantidad numeric(14,3) NOT NULL CHECK (detalle_cantidad > 0), detalle_valor numeric(12,4)  -- vacío: falta la tarifa
);
CREATE INDEX IF NOT EXISTS ix_planillas_detalle ON aph.tb_planillas_detalle (fk_planilla_id);

INSERT INTO admin.tb_params (param_key, param_value, param_type, param_name, param_modulo) VALUES
    ('SPPAT_CLIENTE_NOMBRE', 'SERVICIO PUBLICO PARA PAGO DE ACCIDENTES DE TRANSITO SPPAT', 'TEXTO', 'SPPAT: nombre del cliente en la planilla', 'APH'),
    ('SPPAT_CLIENTE_RUC', '1768185730001', 'TEXTO', 'SPPAT: RUC del cliente', 'APH'),
    ('SPPAT_CLIENTE_DIRECCION', 'Juan León Mera N26-220 y Av. Orellana, Ed. del MTOP, piso 5', 'TEXTO', 'SPPAT: dirección del cliente', 'APH'),
    ('SPPAT_TIPO_ATENCION', 'PREHOSPITALARIO', 'TEXTO', 'SPPAT: tipo de atención (anexo 7)', 'APH'),
    ('SPPAT_NIVEL_ATENCION', 'III', 'TEXTO', 'SPPAT: nivel de atención de la institución (anexo 4)', 'APH'),
    ('SPPAT_PROVINCIA', '', 'TEXTO', 'SPPAT: provincia de la institución (anexo 5)', 'APH')
ON CONFLICT (param_key) DO NOTHING;

INSERT INTO admin.tb_roles (rol_nombre, rol_descripcion, fk_submodulo_id, rol_path, rol_codigo)
SELECT v.nombre, v.descripcion, s.submodulo_id, v.ruta, v.codigo
  FROM (VALUES
        ('Matriz SPPAT', 'Ver las planillas del SPPAT, imprimirlas y descargar la matriz mensual (datos de salud)', '/aph/sppat', 'APH_SPPAT'),
        ('Gestionar planillas SPPAT', 'Generar, corregir y anular planillas; tarifas del SPPAT', NULL, 'APH_SPPAT_GESTIONAR')
       ) AS v(nombre, descripcion, ruta, codigo)
  JOIN admin.tb_modulos m ON m.modulo_nombre = 'Subjefatura'
  JOIN admin.tb_submodulos s ON s.fk_modulo_id = m.modulo_id AND s.submodulo_nombre = 'Atención prehospitalaria'
 WHERE NOT EXISTS (SELECT 1 FROM admin.tb_roles r WHERE r.rol_codigo = v.codigo OR (v.ruta IS NOT NULL AND r.rol_path = v.ruta));
INSERT INTO admin.tb_usuario_rol (fk_usuario_id, fk_rol_id)
SELECT u.usuario_id, r.rol_id FROM admin.tb_usuarios u JOIN admin.tb_roles r ON r.rol_codigo LIKE 'APH\_SPPAT%'
 WHERE admin.fn_es_administrador(u.usuario_id) AND NOT EXISTS (SELECT 1 FROM admin.tb_usuario_rol x WHERE x.fk_usuario_id = u.usuario_id AND x.fk_rol_id = r.rol_id);
INSERT INTO admin.tb_perfil_rol (fk_perfil_id, fk_rol_id)
SELECT p.perfil_id, r.rol_id FROM admin.tb_perfiles p JOIN admin.tb_roles r ON r.rol_codigo LIKE 'APH\_SPPAT%'
 WHERE admin.fn_perfil_es_administrador(p.perfil_id)
ON CONFLICT DO NOTHING;
