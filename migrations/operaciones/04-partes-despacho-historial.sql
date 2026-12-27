-- Partes: encabezado creado por el despachador (estado PENDIENTE) e historial de quién interviene en cada paso.
-- Re-ejecutable: no borra ni cambia partes existentes.
-- Un parte PENDIENTE aún no tiene la descripción de las operaciones (la escribe quien atendió la emergencia)
ALTER TABLE operaciones.tb_partes ALTER COLUMN parte_descripcion_operaciones DROP NOT NULL;

CREATE TABLE IF NOT EXISTS operaciones.tb_partes_historial (
    historial_id SERIAL PRIMARY KEY,
    fk_parte_id integer NOT NULL REFERENCES operaciones.tb_partes(parte_id) ON DELETE CASCADE,
    historial_fecha timestamp without time zone NOT NULL DEFAULT now()::timestamp(0),
    historial_accion text NOT NULL,          -- ENCABEZADO, REGISTRADO, COMPLETADO, EDITADO, FINALIZADO, CORREGIDO, ANULADO, HOJA DE RUTA APH...
    historial_estado_anterior text,
    historial_estado_nuevo text,
    historial_detalle text,                  -- qué cambió (sin datos de pacientes ni víctimas)
    fk_usuario_id integer REFERENCES admin.tb_usuarios(usuario_id),
    -- Nombre y cargo de ese momento: no cambian aunque la persona cambie de puesto
    usuario_nombre text,
    usuario_cargo text
);
CREATE INDEX IF NOT EXISTS ix_partes_historial_parte ON operaciones.tb_partes_historial (fk_parte_id, historial_id);
COMMENT ON TABLE operaciones.tb_partes_historial IS 'Quién intervino en cada paso del parte. Solo se agregan filas; no se editan';

-- Partes anteriores: se registra lo que ya constaba (quién lo creó y quién lo editó por última vez)
INSERT INTO operaciones.tb_partes_historial (fk_parte_id, historial_fecha, historial_accion, historial_estado_nuevo, historial_detalle, fk_usuario_id, usuario_nombre)
SELECT x.parte_id, x.fecha, x.accion, x.estado, x.detalle, u.usuario_id, COALESCE(NULLIF(concat_ws(' ', pe.persona_apellidos, pe.persona_nombres), ''), u.usuario_login)
  FROM (SELECT p.parte_id, COALESCE(p.parte_registro, p.parte_fecha::timestamp) AS fecha, 'REGISTRADO' AS accion, NULL::text AS estado,
               'Anterior al historial' AS detalle, p.fk_usuario_id AS usuario, 1 AS orden FROM operaciones.tb_partes p
         UNION ALL
        SELECT p.parte_id, p.parte_actualizado, CASE WHEN p.parte_estado = 'ANULADO' THEN 'ANULADO' ELSE 'EDITADO' END, p.parte_estado,
               'Última modificación anterior al historial', p.fk_usuario_actualiza, 2 FROM operaciones.tb_partes p WHERE p.parte_actualizado IS NOT NULL) x
  LEFT JOIN admin.tb_usuarios u ON u.usuario_id = x.usuario
  LEFT JOIN resources.tb_personas pe ON pe.persona_id = u.fk_persona_id
 WHERE NOT EXISTS (SELECT 1 FROM operaciones.tb_partes_historial h WHERE h.fk_parte_id = x.parte_id)
 ORDER BY x.parte_id, x.orden;

-- Privilegio: pantalla propia del despachador. Quien solo tiene este privilegio crea encabezados y no ve el resto del parte.
INSERT INTO admin.tb_roles (rol_nombre, rol_descripcion, fk_submodulo_id, rol_path, rol_codigo)
SELECT 'Despacho de emergencias', 'Crear el encabezado del parte al despachar una emergencia (lo completa el personal que la atiende)', s.submodulo_id,
       '/operaciones/despacho', 'OPE_DESPACHO'
  FROM admin.tb_submodulos s JOIN admin.tb_modulos m ON m.modulo_id = s.fk_modulo_id
 WHERE m.modulo_nombre = 'Operaciones' AND s.submodulo_nombre = 'Partes de servicio'
   AND NOT EXISTS (SELECT 1 FROM admin.tb_roles r WHERE r.rol_codigo = 'OPE_DESPACHO' OR r.rol_path = '/operaciones/despacho')
 LIMIT 1;
INSERT INTO admin.tb_usuario_rol (fk_usuario_id, fk_rol_id)
SELECT u.usuario_id, r.rol_id FROM admin.tb_usuarios u JOIN admin.tb_roles r ON r.rol_codigo = 'OPE_DESPACHO'
 WHERE admin.fn_es_administrador(u.usuario_id)
   AND NOT EXISTS (SELECT 1 FROM admin.tb_usuario_rol x WHERE x.fk_usuario_id = u.usuario_id AND x.fk_rol_id = r.rol_id);
INSERT INTO admin.tb_perfil_rol (fk_perfil_id, fk_rol_id)
SELECT p.perfil_id, r.rol_id FROM admin.tb_perfiles p JOIN admin.tb_roles r ON r.rol_codigo = 'OPE_DESPACHO'
 WHERE admin.fn_perfil_es_administrador(p.perfil_id)
ON CONFLICT DO NOTHING;
