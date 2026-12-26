-- INVENTARIO (esquema inventario): productos, bodegas, lotes, movimientos con motivo, existencias y kardex.
-- Niveles: bodega general -> bodega de estación -> unidad (ambulancia). Si la bodega general se lleva en otro sistema, no se crea
-- aquí: su egreso entra como INGRESO con el número de comprobante. Re-ejecutable; no borra datos.
CREATE SCHEMA IF NOT EXISTS inventario;

CREATE TABLE IF NOT EXISTS inventario.tb_productos (
    producto_id SERIAL PRIMARY KEY,
    producto_registro timestamp without time zone NOT NULL DEFAULT now()::timestamp(0),
    producto_estado text NOT NULL DEFAULT 'ACTIVO' CHECK (producto_estado IN ('ACTIVO', 'INACTIVO')),
    producto_codigo text NOT NULL,
    producto_nombre text NOT NULL,
    producto_presentacion text,
    producto_concentracion text,
    producto_categoria text,
    producto_unidad text NOT NULL DEFAULT 'UNIDAD',   -- unidad en que se cuenta y se consume
    producto_tipo text NOT NULL DEFAULT 'MATERIAL' CHECK (producto_tipo IN ('MEDICAMENTO', 'DISPOSITIVO MÉDICO', 'MATERIAL', 'OTRO')),
    producto_controla_lote boolean NOT NULL DEFAULT false,  -- exige lote y fecha de caducidad en cada ingreso
    fk_usuario_id integer REFERENCES admin.tb_usuarios(usuario_id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_productos_codigo ON inventario.tb_productos (upper(producto_codigo));

CREATE TABLE IF NOT EXISTS inventario.tb_bodegas (
    bodega_id SERIAL PRIMARY KEY,
    bodega_registro timestamp without time zone NOT NULL DEFAULT now()::timestamp(0),
    bodega_estado text NOT NULL DEFAULT 'ACTIVO' CHECK (bodega_estado IN ('ACTIVO', 'INACTIVO')),
    bodega_nombre text NOT NULL,
    bodega_tipo text NOT NULL CHECK (bodega_tipo IN ('GENERAL', 'ESTACION', 'UNIDAD')),
    fk_bodega_padre_id integer REFERENCES inventario.tb_bodegas(bodega_id),  -- de dónde se abastece
    fk_estacion_id integer REFERENCES operaciones.tb_estaciones(estacion_id),
    fk_vehiculo_id integer REFERENCES administrativo.tb_vehiculos(vehiculo_id),
    fk_responsable_id integer REFERENCES tthh.tb_personal(personal_id),
    fk_usuario_id integer REFERENCES admin.tb_usuarios(usuario_id)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_bodegas_nombre ON inventario.tb_bodegas (upper(bodega_nombre));
CREATE UNIQUE INDEX IF NOT EXISTS ux_bodegas_vehiculo ON inventario.tb_bodegas (fk_vehiculo_id) WHERE fk_vehiculo_id IS NOT NULL;

CREATE TABLE IF NOT EXISTS inventario.tb_lotes (
    lote_id SERIAL PRIMARY KEY,
    fk_producto_id integer NOT NULL REFERENCES inventario.tb_productos(producto_id),
    lote_codigo text NOT NULL,
    lote_caducidad date NOT NULL
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_lotes ON inventario.tb_lotes (fk_producto_id, upper(lote_codigo), lote_caducidad);

CREATE TABLE IF NOT EXISTS inventario.tb_motivos (
    motivo_id SERIAL PRIMARY KEY,
    motivo_tipo text NOT NULL CHECK (motivo_tipo IN ('INGRESO', 'EGRESO')),
    motivo_nombre text NOT NULL,
    motivo_pide_referencia boolean NOT NULL DEFAULT false,  -- exige número de comprobante; no se acepta dos veces en la misma bodega
    motivo_permite_caducado boolean NOT NULL DEFAULT false, -- sacar lotes caducados (bajas y devoluciones)
    motivo_estado text NOT NULL DEFAULT 'ACTIVO' CHECK (motivo_estado IN ('ACTIVO', 'INACTIVO'))
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_motivos ON inventario.tb_motivos (motivo_tipo, upper(motivo_nombre));
INSERT INTO inventario.tb_motivos (motivo_tipo, motivo_nombre, motivo_pide_referencia, motivo_permite_caducado) VALUES
    ('INGRESO', 'EGRESO DE LA BODEGA GENERAL', true, false), ('INGRESO', 'COMPRA', true, false), ('INGRESO', 'DONACIÓN', false, false),
    ('INGRESO', 'DEVOLUCIÓN', false, false), ('INGRESO', 'SALDO INICIAL', false, false),
    ('EGRESO', 'CONSUMO', false, false), ('EGRESO', 'CAPACITACIÓN', false, false), ('EGRESO', 'CADUCADO', false, true), ('EGRESO', 'DAÑADO', false, true),
    ('EGRESO', 'PÉRDIDA O ROBO', false, true), ('EGRESO', 'DEVOLUCIÓN A LA BODEGA GENERAL', false, true), ('EGRESO', 'DONACIÓN', false, false)
ON CONFLICT DO NOTHING;

CREATE TABLE IF NOT EXISTS inventario.tb_documentos (
    documento_id SERIAL PRIMARY KEY,
    documento_tipo text NOT NULL CHECK (documento_tipo IN ('INGRESO', 'EGRESO', 'TRANSFERENCIA', 'AJUSTE')),
    documento_codigo text NOT NULL UNIQUE,
    documento_anio integer NOT NULL,
    documento_serie integer NOT NULL,
    documento_estado text NOT NULL DEFAULT 'BORRADOR' CHECK (documento_estado IN ('BORRADOR', 'CONFIRMADO', 'ANULADO')),
    documento_fecha date NOT NULL,
    fk_motivo_id integer REFERENCES inventario.tb_motivos(motivo_id),
    documento_referencia text,                -- comprobante del otro sistema, factura, acta...
    fk_bodega_origen_id integer REFERENCES inventario.tb_bodegas(bodega_id),   -- de donde sale
    fk_bodega_destino_id integer REFERENCES inventario.tb_bodegas(bodega_id),  -- a donde entra (y la que se cuenta en un ajuste)
    entrega_nombre text, entrega_cargo text, recibe_nombre text, recibe_cargo text,
    documento_observaciones text,
    fk_usuario_id integer NOT NULL REFERENCES admin.tb_usuarios(usuario_id),
    documento_registro timestamp without time zone NOT NULL DEFAULT now()::timestamp(0),
    fk_usuario_confirma integer REFERENCES admin.tb_usuarios(usuario_id), documento_confirmado timestamp without time zone,
    fk_usuario_anula integer REFERENCES admin.tb_usuarios(usuario_id), documento_anulado timestamp without time zone, documento_anulado_motivo text,
    UNIQUE (documento_tipo, documento_anio, documento_serie)
);
CREATE INDEX IF NOT EXISTS ix_documentos_fecha ON inventario.tb_documentos (documento_fecha DESC);

CREATE TABLE IF NOT EXISTS inventario.tb_documentos_detalle (
    detalle_id SERIAL PRIMARY KEY,
    fk_documento_id integer NOT NULL REFERENCES inventario.tb_documentos(documento_id) ON DELETE CASCADE,
    fk_producto_id integer NOT NULL REFERENCES inventario.tb_productos(producto_id),
    fk_lote_id integer REFERENCES inventario.tb_lotes(lote_id),
    detalle_cantidad numeric(14,3) NOT NULL CHECK (detalle_cantidad >= 0),  -- en un ajuste: lo contado
    detalle_costo numeric(14,6)                                             -- costo unitario (solo ingresos)
);
CREATE INDEX IF NOT EXISTS ix_documentos_detalle ON inventario.tb_documentos_detalle (fk_documento_id);

-- Saldo y costo promedio por bodega y producto; mínimo para el semáforo
CREATE TABLE IF NOT EXISTS inventario.tb_saldos (
    fk_bodega_id integer NOT NULL REFERENCES inventario.tb_bodegas(bodega_id),
    fk_producto_id integer NOT NULL REFERENCES inventario.tb_productos(producto_id),
    saldo_cantidad numeric(14,3) NOT NULL DEFAULT 0 CHECK (saldo_cantidad >= 0),
    saldo_costo_promedio numeric(14,6) NOT NULL DEFAULT 0,
    saldo_minimo numeric(14,3) NOT NULL DEFAULT 0 CHECK (saldo_minimo >= 0),
    PRIMARY KEY (fk_bodega_id, fk_producto_id)
);
-- Existencias por lote (0 = producto sin lote)
CREATE TABLE IF NOT EXISTS inventario.tb_existencias (
    fk_bodega_id integer NOT NULL REFERENCES inventario.tb_bodegas(bodega_id),
    fk_producto_id integer NOT NULL REFERENCES inventario.tb_productos(producto_id),
    lote_id integer NOT NULL DEFAULT 0,
    existencia_cantidad numeric(14,3) NOT NULL DEFAULT 0 CHECK (existencia_cantidad >= 0),
    PRIMARY KEY (fk_bodega_id, fk_producto_id, lote_id)
);
-- Kardex: solo se agregan filas; un error se corrige con el movimiento contrario
CREATE TABLE IF NOT EXISTS inventario.tb_kardex (
    kardex_id BIGSERIAL PRIMARY KEY,
    kardex_registro timestamp without time zone NOT NULL DEFAULT now()::timestamp(0),
    kardex_fecha date NOT NULL,
    fk_bodega_id integer NOT NULL REFERENCES inventario.tb_bodegas(bodega_id),
    fk_producto_id integer NOT NULL REFERENCES inventario.tb_productos(producto_id),
    fk_lote_id integer REFERENCES inventario.tb_lotes(lote_id),
    fk_documento_id integer NOT NULL REFERENCES inventario.tb_documentos(documento_id),
    kardex_concepto text NOT NULL,
    kardex_entrada numeric(14,3) NOT NULL DEFAULT 0,
    kardex_salida numeric(14,3) NOT NULL DEFAULT 0,
    kardex_costo numeric(14,6) NOT NULL,
    kardex_saldo numeric(14,3) NOT NULL,
    kardex_promedio numeric(14,6) NOT NULL
);
CREATE INDEX IF NOT EXISTS ix_kardex ON inventario.tb_kardex (fk_bodega_id, fk_producto_id, kardex_id);
CREATE INDEX IF NOT EXISTS ix_kardex_documento ON inventario.tb_kardex (fk_documento_id);
CREATE OR REPLACE FUNCTION inventario.fn_kardex_inmutable() RETURNS trigger LANGUAGE plpgsql AS $f$
BEGIN
    RAISE EXCEPTION 'El kardex no se edita ni se borra: registre el movimiento contrario';
END $f$;
DROP TRIGGER IF EXISTS tg_kardex_inmutable ON inventario.tb_kardex;
CREATE TRIGGER tg_kardex_inmutable BEFORE UPDATE OR DELETE ON inventario.tb_kardex FOR EACH ROW EXECUTE FUNCTION inventario.fn_kardex_inmutable();

INSERT INTO admin.tb_params (param_key, param_value, param_type, param_name, param_modulo) VALUES
    ('INV_DIAS_CADUCIDAD', '90', 'NUMERO', 'Inventario: días antes de la caducidad para avisar', 'INVENTARIO')
ON CONFLICT (param_key) DO NOTHING;

-- MENÚ Y PRIVILEGIOS
INSERT INTO admin.tb_modulos (modulo_nombre) SELECT 'Inventario' WHERE NOT EXISTS (SELECT 1 FROM admin.tb_modulos WHERE modulo_nombre = 'Inventario');
INSERT INTO admin.tb_submodulos (fk_modulo_id, submodulo_nombre)
SELECT m.modulo_id, v.nombre FROM admin.tb_modulos m, (VALUES ('Panel'), ('Movimientos'), ('Parámetros')) AS v(nombre)
 WHERE m.modulo_nombre = 'Inventario' AND NOT EXISTS (SELECT 1 FROM admin.tb_submodulos s WHERE s.fk_modulo_id = m.modulo_id AND s.submodulo_nombre = v.nombre);
INSERT INTO admin.tb_roles (rol_nombre, rol_descripcion, fk_submodulo_id, rol_path, rol_codigo)
SELECT v.nombre, v.descripcion, s.submodulo_id, v.ruta, v.codigo
  FROM (VALUES
        ('Existencias', 'Existencias por bodega, mínimos y caducidades', 'Panel', '/inventario/existencias', 'INV_EXISTENCIAS'),
        ('Movimientos de inventario', 'Consultar ingresos, egresos, transferencias y ajustes', 'Movimientos', '/inventario/movimientos', 'INV_MOVIMIENTOS'),
        ('Registrar movimientos', 'Registrar y confirmar ingresos, egresos y transferencias', 'Movimientos', NULL, 'INV_MOVIMIENTO_REGISTRAR'),
        ('Ajustar inventario', 'Ajustes por conteo físico y anulación de movimientos confirmados', 'Movimientos', NULL, 'INV_AJUSTAR'),
        ('Kardex', 'Kardex por bodega y producto', 'Movimientos', '/inventario/kardex', 'INV_KARDEX'),
        ('Productos', 'Consultar el catálogo de productos', 'Parámetros', '/inventario/productos', 'INV_PRODUCTOS'),
        ('Gestionar productos', 'Crear y editar productos', 'Parámetros', NULL, 'INV_PRODUCTO_GESTIONAR'),
        ('Bodegas', 'Consultar bodegas', 'Parámetros', '/inventario/bodegas', 'INV_BODEGAS'),
        ('Gestionar bodegas', 'Crear y editar bodegas, mínimos y motivos', 'Parámetros', NULL, 'INV_BODEGA_GESTIONAR')
       ) AS v(nombre, descripcion, grupo, ruta, codigo)
  JOIN admin.tb_modulos m ON m.modulo_nombre = 'Inventario'
  JOIN admin.tb_submodulos s ON s.fk_modulo_id = m.modulo_id AND s.submodulo_nombre = v.grupo
 WHERE NOT EXISTS (SELECT 1 FROM admin.tb_roles r WHERE r.rol_codigo = v.codigo OR (v.ruta IS NOT NULL AND r.rol_path = v.ruta));
INSERT INTO admin.tb_usuario_rol (fk_usuario_id, fk_rol_id)
SELECT u.usuario_id, r.rol_id FROM admin.tb_usuarios u JOIN admin.tb_roles r ON r.rol_codigo LIKE 'INV\_%'
 WHERE admin.fn_es_administrador(u.usuario_id) AND NOT EXISTS (SELECT 1 FROM admin.tb_usuario_rol x WHERE x.fk_usuario_id = u.usuario_id AND x.fk_rol_id = r.rol_id);
INSERT INTO admin.tb_perfil_rol (fk_perfil_id, fk_rol_id)
SELECT p.perfil_id, r.rol_id FROM admin.tb_perfiles p JOIN admin.tb_roles r ON r.rol_codigo LIKE 'INV\_%'
 WHERE admin.fn_perfil_es_administrador(p.perfil_id)
ON CONFLICT DO NOTHING;
