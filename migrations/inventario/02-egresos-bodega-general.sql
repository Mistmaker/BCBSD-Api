-- Ingresos desde los egresos aprobados de la bodega general, que se lleva en el sistema administrativo financiero (otra base,
-- conexión de solo lectura: FIN_DB_* en classes/config.local.php). Re-ejecutable; no borra datos.
-- El comprobante se reinicia cada año y puede repetirse: el egreso se identifica por su id en el otro sistema.
ALTER TABLE inventario.tb_documentos ADD COLUMN IF NOT EXISTS documento_externo_id bigint;
ALTER TABLE inventario.tb_documentos ADD COLUMN IF NOT EXISTS documento_externo jsonb;   -- copia del egreso al importarlo, para avisar si allá cambia
CREATE UNIQUE INDEX IF NOT EXISTS ux_documentos_externo ON inventario.tb_documentos (documento_externo_id)
    WHERE documento_externo_id IS NOT NULL AND documento_estado <> 'ANULADO';

-- Relación entre el producto del otro sistema y el del catálogo: se hace una vez
CREATE TABLE IF NOT EXISTS inventario.tb_productos_externos (
    externo_id bigint PRIMARY KEY,                        -- idproducto en el otro sistema
    externo_nombre text NOT NULL,
    fk_producto_id integer NOT NULL REFERENCES inventario.tb_productos(producto_id),
    externo_factor numeric(14,3) NOT NULL DEFAULT 1 CHECK (externo_factor > 0),  -- unidades del catálogo por cada unidad del otro sistema (caja de 100 = 100)
    fk_usuario_id integer REFERENCES admin.tb_usuarios(usuario_id),
    externo_registro timestamp without time zone NOT NULL DEFAULT now()::timestamp(0)
);

INSERT INTO admin.tb_roles (rol_nombre, rol_descripcion, fk_submodulo_id, rol_path, rol_codigo)
SELECT 'Egresos de la bodega general', 'Consultar los egresos aprobados de la bodega general y registrarlos como ingreso', s.submodulo_id, '/inventario/egresos-generales', 'INV_EGRESO_IMPORTAR'
  FROM admin.tb_submodulos s JOIN admin.tb_modulos m ON m.modulo_id = s.fk_modulo_id
 WHERE m.modulo_nombre = 'Inventario' AND s.submodulo_nombre = 'Movimientos'
   AND NOT EXISTS (SELECT 1 FROM admin.tb_roles r WHERE r.rol_codigo = 'INV_EGRESO_IMPORTAR' OR r.rol_path = '/inventario/egresos-generales');
INSERT INTO admin.tb_usuario_rol (fk_usuario_id, fk_rol_id)
SELECT u.usuario_id, r.rol_id FROM admin.tb_usuarios u JOIN admin.tb_roles r ON r.rol_codigo = 'INV_EGRESO_IMPORTAR'
 WHERE admin.fn_es_administrador(u.usuario_id) AND NOT EXISTS (SELECT 1 FROM admin.tb_usuario_rol x WHERE x.fk_usuario_id = u.usuario_id AND x.fk_rol_id = r.rol_id);
INSERT INTO admin.tb_perfil_rol (fk_perfil_id, fk_rol_id)
SELECT p.perfil_id, r.rol_id FROM admin.tb_perfiles p JOIN admin.tb_roles r ON r.rol_codigo = 'INV_EGRESO_IMPORTAR'
 WHERE admin.fn_perfil_es_administrador(p.perfil_id)
ON CONFLICT DO NOTHING;
