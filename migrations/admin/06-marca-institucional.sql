-- =============================================================================
-- MARCA INSTITUCIONAL - re-ejecutable, no cambia datos de la institución
-- Pantalla Administración > Institución (/adm/institucion): datos de admin.tb_sistema, escudo (DOCS_DIR/institucion/) y
-- colores de la interfaz. Cada cuerpo de bomberos pone su nombre, siglas, escudo y colores sin tocar el código.
-- Sin escudo propio, la interfaz y los reportes usan un emblema genérico (classes/marca.php).
-- =============================================================================

-- 1. Colores de la interfaz y pie de los reportes
INSERT INTO admin.tb_params (param_key, param_value, param_type, param_name, param_modulo) VALUES
    ('INST_COLOR_PRIMARIO', '#BF0411', 'COLOR',
     'Institución: color principal (encabezados de las pantallas, botones destacados e inicio de sesión)', 'INSTITUCION'),
    ('INST_COLOR_MENU', '#212631', 'COLOR', 'Institución: color de fondo del menú lateral', 'INSTITUCION'),
    ('INST_REPORTE_PIE_DECORATIVO', 'NO', 'SI_NO',
     'Institución: mostrar las imágenes decorativas del pie de página en los reportes PDF (las del formato original)', 'INSTITUCION')
ON CONFLICT (param_key) DO NOTHING;

-- Siglas por defecto genéricas para una base nueva (no cambia el registro existente)
ALTER TABLE admin.tb_sistema ALTER COLUMN sistema_siglas SET DEFAULT 'CB';

-- 2. Privilegios: Administración > Parámetros
INSERT INTO admin.tb_submodulos (fk_modulo_id, submodulo_nombre, submodulo_descripcion)
SELECT m.modulo_id, 'Parámetros', 'Parámetros y configuración del sistema'
  FROM admin.tb_modulos m
 WHERE m.modulo_nombre = 'Administración'
   AND NOT EXISTS (SELECT 1 FROM admin.tb_submodulos s WHERE s.fk_modulo_id = m.modulo_id AND s.submodulo_nombre = 'Parámetros');

INSERT INTO admin.tb_roles (rol_nombre, rol_descripcion, fk_submodulo_id, rol_path, rol_codigo)
SELECT v.nombre, v.descripcion, s.submodulo_id, v.ruta, v.codigo
  FROM (VALUES
        ('Institución', 'Consultar los datos, el escudo y los colores de la institución', '/adm/institucion', 'SIS_INSTITUCION'),
        ('Editar institución', 'Cambiar los datos, el escudo y los colores de la institución', NULL, 'SIS_INSTITUCION_EDITAR')
       ) AS v(nombre, descripcion, ruta, codigo)
  JOIN admin.tb_modulos m ON m.modulo_nombre = 'Administración'
  JOIN admin.tb_submodulos s ON s.fk_modulo_id = m.modulo_id AND s.submodulo_nombre = 'Parámetros'
 WHERE NOT EXISTS (SELECT 1 FROM admin.tb_roles r WHERE r.rol_codigo = v.codigo)
   AND NOT EXISTS (SELECT 1 FROM admin.tb_roles r WHERE v.ruta IS NOT NULL AND r.rol_path = v.ruta);

-- 3. Asignación inicial: administradores, perfil de administrador y quienes ya editan parámetros
INSERT INTO admin.tb_usuario_rol (fk_usuario_id, fk_rol_id)
SELECT DISTINCT u.usuario_id, r.rol_id
  FROM admin.tb_usuarios u JOIN admin.tb_roles r ON r.rol_codigo IN ('SIS_INSTITUCION', 'SIS_INSTITUCION_EDITAR')
 WHERE (admin.fn_es_administrador(u.usuario_id)
        OR EXISTS (SELECT 1 FROM admin.tb_usuario_rol ur JOIN admin.tb_roles x ON x.rol_id = ur.fk_rol_id
                    WHERE ur.fk_usuario_id = u.usuario_id AND x.rol_codigo = 'SIS_PARAMETRO_EDITAR'))
   AND NOT EXISTS (SELECT 1 FROM admin.tb_usuario_rol x WHERE x.fk_usuario_id = u.usuario_id AND x.fk_rol_id = r.rol_id);
INSERT INTO admin.tb_perfil_rol (fk_perfil_id, fk_rol_id)
SELECT p.perfil_id, r.rol_id
  FROM admin.tb_perfiles p JOIN admin.tb_roles r ON r.rol_codigo IN ('SIS_INSTITUCION', 'SIS_INSTITUCION_EDITAR')
 WHERE admin.fn_perfil_es_administrador(p.perfil_id)
ON CONFLICT DO NOTHING;
