-- =============================================================================
-- GESTIÓN DOCUMENTAL - FASE 1a - re-ejecutable, no borra datos
-- 1. Organigrama: jerarquía de unidades (dirección > subdirección / unidad / grupo) y siglas para la numeración.
-- 2. Tipos de documento con sufijo y numeración por unidad, tipo y año:
--      {SIGLAS}-{UNIDAD}-{AAAA}-{NNN}-{SUFIJO}            (memorando, oficio, informe, circulares)
--      {SIGLAS}-{UNIDAD}-{INICIALES}-{AAAA}-{NNN}-{SUFIJO} (resolución RA y orden general OG: iniciales de quien firma)
--    El número se asigna al emitir (no al guardar el borrador): no quedan números saltados.
-- 3. Documentos, destinatarios (por cargo: titular de la unidad) y recorrido (hoja de ruta y bandejas).
-- 4. Ventanilla: registro de la correspondencia que ingresa (Reglamento de Archivo, art. 26) con su escaneado.
-- 5. Parámetros y privilegios (módulo Gestión documental).
-- =============================================================================

CREATE SCHEMA IF NOT EXISTS documental;

-- 1. ORGANIGRAMA -----------------------------------------------------------------
-- Columnas fk_direccion_id (unidad superior) y direccion_siglas: migrations/base/01-estructura.sql (la importación las usa)
COMMENT ON COLUMN tthh.tb_direcciones.fk_direccion_id IS 'Unidad superior en el organigrama (NULL: depende de la máxima autoridad)';
COMMENT ON COLUMN tthh.tb_direcciones.direccion_siglas IS 'Siglas de la unidad en la numeración de documentos (JB, DA, DJ, DPCE...)';
-- Siglas por defecto: el código de la unidad cuando ya tiene forma de siglas (no se pisa lo escrito)
UPDATE tthh.tb_direcciones SET direccion_siglas = upper(trim(direccion_codigo))
 WHERE direccion_siglas IS NULL AND upper(trim(direccion_codigo)) ~ '^[A-Z][A-Z0-9]{0,9}$';

-- Titular designado (encargo o subrogación). Si está vacío, el titular es quien está EN FUNCIONES en el puesto de
-- dirección (tthh.tb_puestos.puesto_direccion = 'SI') de la unidad.
ALTER TABLE tthh.tb_direcciones ADD COLUMN IF NOT EXISTS fk_usuario_titular integer REFERENCES admin.tb_usuarios(usuario_id);
COMMENT ON COLUMN tthh.tb_direcciones.fk_usuario_titular IS 'Gestión documental: usuario que recibe y firma por la unidad (encargo); NULL = jefe en funciones';

-- Usuario -> persona, puesto EN FUNCIONES y unidad (si tiene varios puestos, prima el de dirección y el más reciente)
CREATE OR REPLACE VIEW documental.vw_usuarios AS
SELECT DISTINCT ON (u.usuario_id)
       u.usuario_id, u.usuario_login, COALESCE(u.usuario_estado, 'ACTIVO') AS usuario_estado,
       pe.persona_nombres, pe.persona_apellidos,
       COALESCE(NULLIF(trim(concat_ws(' ', pe.persona_nombres, pe.persona_apellidos)), ''), u.usuario_login) AS usuario_nombre,
       pu.puesto_nombre, pu.fk_direccion_id AS direccion_id, COALESCE(upper(pu.puesto_direccion) = 'SI', false) AS es_jefe
  FROM admin.tb_usuarios u
  LEFT JOIN resources.tb_personas pe ON pe.persona_id = u.fk_persona_id
  LEFT JOIN tthh.tb_personal p ON p.fk_persona_id = u.fk_persona_id AND p.personal_estado = 'EN FUNCIONES'
  LEFT JOIN tthh.tb_personal_puestos pp ON pp.fk_personal_id = p.personal_id AND pp.ppersonal_estado = 'EN FUNCIONES'
  LEFT JOIN tthh.tb_puestos pu ON pu.puesto_id = pp.fk_puesto_id
 ORDER BY u.usuario_id, COALESCE(upper(pu.puesto_direccion) = 'SI', false) DESC, pp.ppersonal_id DESC NULLS LAST;

-- Titular de cada unidad: el designado o el jefe en funciones con usuario activo
CREATE OR REPLACE VIEW documental.vw_titulares AS
SELECT d.direccion_id,
       COALESCE(d.fk_usuario_titular,
                (SELECT v.usuario_id FROM documental.vw_usuarios v
                  WHERE v.direccion_id = d.direccion_id AND v.es_jefe AND v.usuario_estado = 'ACTIVO'
                  ORDER BY v.usuario_id DESC LIMIT 1)) AS usuario_id,
       d.fk_usuario_titular IS NOT NULL AS designado
  FROM tthh.tb_direcciones d;

-- 2. TIPOS DE DOCUMENTO Y NUMERACIÓN ------------------------------------------------
CREATE TABLE IF NOT EXISTS documental.tb_tipos (
    tipo_id serial PRIMARY KEY,
    tipo_nombre text NOT NULL UNIQUE,
    tipo_sufijo text NOT NULL UNIQUE,
    tipo_iniciales_firmante boolean NOT NULL DEFAULT false,
    tipo_externo boolean NOT NULL DEFAULT false,
    tipo_orden integer NOT NULL DEFAULT 100,
    tipo_estado text NOT NULL DEFAULT 'ACTIVO' CHECK (tipo_estado IN ('ACTIVO', 'INACTIVO'))
);
COMMENT ON TABLE documental.tb_tipos IS 'Tipos de documento: sufijo del número; iniciales del firmante (RA, OG); externo = se dirige fuera de la institución';

INSERT INTO documental.tb_tipos (tipo_nombre, tipo_sufijo, tipo_iniciales_firmante, tipo_externo, tipo_orden)
SELECT v.nombre, v.sufijo, v.iniciales, v.externo, v.orden
  FROM (VALUES ('Memorando', 'M', false, false, 10), ('Memorando circular', 'MC', false, false, 20),
               ('Oficio', 'O', false, true, 30), ('Oficio circular', 'OC', false, true, 40),
               ('Informe', 'I', false, false, 50),
               ('Resolución administrativa', 'RA', true, false, 60), ('Orden general', 'OG', true, false, 70)) AS v(nombre, sufijo, iniciales, externo, orden)
 WHERE NOT EXISTS (SELECT 1 FROM documental.tb_tipos t WHERE t.tipo_sufijo = v.sufijo OR t.tipo_nombre = v.nombre);

-- Último número usado por unidad, tipo y año. La institución puede fijar el punto de partida (p. ej. memo 4800 de 2026).
CREATE TABLE IF NOT EXISTS documental.tb_secuencias (
    fk_direccion_id integer NOT NULL REFERENCES tthh.tb_direcciones(direccion_id),
    fk_tipo_id integer NOT NULL REFERENCES documental.tb_tipos(tipo_id),
    secuencia_anio integer NOT NULL,
    secuencia_ultimo integer NOT NULL DEFAULT 0 CHECK (secuencia_ultimo >= 0),
    PRIMARY KEY (fk_direccion_id, fk_tipo_id, secuencia_anio)
);

-- Número de registro de ventanilla por año ({SIGLAS}-RE-2026-001)
CREATE TABLE IF NOT EXISTS documental.tb_secuencias_registro (
    registro_anio integer PRIMARY KEY,
    registro_ultimo integer NOT NULL DEFAULT 0 CHECK (registro_ultimo >= 0)
);

-- 3. DOCUMENTOS ----------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS documental.tb_documentos (
    documento_id serial PRIMARY KEY,
    documento_registro timestamp without time zone NOT NULL DEFAULT now(),
    documento_actualizado timestamp without time zone,
    documento_origen text NOT NULL DEFAULT 'INTERNO' CHECK (documento_origen IN ('INTERNO', 'EXTERNO')),
    documento_estado text NOT NULL DEFAULT 'BORRADOR'
        CHECK (documento_estado IN ('BORRADOR', 'EN_REVISION', 'POR_FIRMAR', 'EMITIDO', 'RECIBIDO', 'ANULADO')),
    fk_tipo_id integer REFERENCES documental.tb_tipos(tipo_id),
    fk_direccion_id integer REFERENCES tthh.tb_direcciones(direccion_id),
    documento_numero text UNIQUE,
    documento_anio integer,
    documento_serie integer,
    documento_fecha date,
    documento_asunto text NOT NULL,
    documento_contenido text,
    fk_usuario_crea integer NOT NULL REFERENCES admin.tb_usuarios(usuario_id),
    fk_usuario_firmante integer REFERENCES admin.tb_usuarios(usuario_id),
    documento_firmante_nombre text,
    documento_firmante_cargo text,
    documento_firmante_iniciales text,
    fk_documento_respuesta_id integer REFERENCES documental.tb_documentos(documento_id),
    documento_archivo text,
    documento_anexos text,
    documento_fojas integer CHECK (documento_fojas IS NULL OR documento_fojas >= 0),
    -- Ventanilla (art. 26.4): datos de quien remite un documento externo
    documento_remitente text,
    documento_remitente_cargo text,
    documento_remitente_entidad text,
    documento_numero_externo text,
    documento_fecha_recepcion timestamp without time zone,
    documento_remitente_direccion text,
    documento_remitente_correo text,
    documento_reservado boolean NOT NULL DEFAULT false,
    documento_registro_numero text UNIQUE,
    documento_anulado_motivo text
);
CREATE INDEX IF NOT EXISTS ix_documentos_estado ON documental.tb_documentos (documento_estado, documento_registro DESC);
CREATE INDEX IF NOT EXISTS ix_documentos_crea ON documental.tb_documentos (fk_usuario_crea);
CREATE INDEX IF NOT EXISTS ix_documentos_firmante ON documental.tb_documentos (fk_usuario_firmante);
COMMENT ON COLUMN documental.tb_documentos.documento_reservado IS
    'Correspondencia "personal", "confidencial" o "reservado" (art. 26.3): se registra sin abrir y va directo al destinatario';

CREATE TABLE IF NOT EXISTS documental.tb_destinatarios (
    destinatario_id serial PRIMARY KEY,
    fk_documento_id integer NOT NULL REFERENCES documental.tb_documentos(documento_id) ON DELETE CASCADE,
    destinatario_tipo text NOT NULL DEFAULT 'PARA' CHECK (destinatario_tipo IN ('PARA', 'COPIA')),
    fk_direccion_id integer REFERENCES tthh.tb_direcciones(direccion_id),
    fk_usuario_id integer REFERENCES admin.tb_usuarios(usuario_id),
    destinatario_nombre text,
    destinatario_cargo text,
    destinatario_entidad text,
    destinatario_orden integer NOT NULL DEFAULT 1
);
CREATE INDEX IF NOT EXISTS ix_destinatarios_documento ON documental.tb_destinatarios (fk_documento_id);

-- Recorrido del documento (hoja de ruta). Las filas con fk_usuario_destino y estado PENDIENTE son la bandeja de entrada.
CREATE TABLE IF NOT EXISTS documental.tb_recorrido (
    recorrido_id serial PRIMARY KEY,
    fk_documento_id integer NOT NULL REFERENCES documental.tb_documentos(documento_id) ON DELETE CASCADE,
    recorrido_fecha timestamp without time zone NOT NULL DEFAULT now(),
    recorrido_accion text NOT NULL CHECK (recorrido_accion IN ('CREADO', 'REVISION', 'DEVUELTO', 'APROBADO', 'EMITIDO', 'RECIBIDO',
                                                               'ENVIADO', 'COPIA', 'REASIGNADO', 'INFORMADO', 'RESPONDIDO',
                                                               'ARCHIVADO', 'ANULADO', 'COMENTARIO')),
    fk_usuario_origen integer REFERENCES admin.tb_usuarios(usuario_id),
    fk_usuario_destino integer REFERENCES admin.tb_usuarios(usuario_id),
    fk_direccion_destino integer REFERENCES tthh.tb_direcciones(direccion_id),
    recorrido_comentario text,
    recorrido_estado text NOT NULL DEFAULT 'INFORMATIVO' CHECK (recorrido_estado IN ('PENDIENTE', 'ATENDIDO', 'ARCHIVADO', 'INFORMATIVO')),
    recorrido_leido timestamp without time zone,
    recorrido_atendido timestamp without time zone
);
CREATE INDEX IF NOT EXISTS ix_recorrido_bandeja ON documental.tb_recorrido (fk_usuario_destino, recorrido_estado, recorrido_fecha DESC);
CREATE INDEX IF NOT EXISTS ix_recorrido_documento ON documental.tb_recorrido (fk_documento_id, recorrido_fecha);

-- 4. PARÁMETROS ------------------------------------------------------------------------
INSERT INTO admin.tb_params (param_key, param_value, param_type, param_name, param_modulo)
SELECT v.k, v.v, v.t, v.n, 'GESTIÓN DOCUMENTAL'
  FROM (VALUES
        ('DOC_SIGLAS_INSTITUCION', COALESCE((SELECT NULLIF(trim(sistema_siglas), '') FROM admin.tb_sistema ORDER BY 1 LIMIT 1), 'CB'), 'TEXTO',
         'Gestión documental: siglas de la institución al inicio del número (BCBSD-DA-2026-001-M)'),
        ('DOC_NUMERO_DIGITOS', '3', 'NUMERO', 'Gestión documental: dígitos mínimos del número (001); al pasar de 999 sigue 1000'),
        ('DOC_UNIDAD_VENTANILLA', 'JB', 'TEXTO',
         'Gestión documental: siglas de la unidad que recibe y reasigna la correspondencia de ventanilla (Jefatura, art. 26.5)'),
        ('DOC_SIGLAS_REGISTRO', 'RE', 'TEXTO', 'Gestión documental: siglas del número de registro de ventanilla (BCBSD-RE-2026-001)'),
        ('DOC_ESCANEO_MAX_MB', '20', 'NUMERO', 'Gestión documental: tamaño máximo del escaneado de ventanilla (MB)')
       ) AS v(k, v, t, n)
ON CONFLICT (param_key) DO NOTHING;

-- 5. MÓDULO, MENÚ Y PRIVILEGIOS ---------------------------------------------------------
ALTER TABLE admin.tb_roles ADD COLUMN IF NOT EXISTS rol_codigo text;
INSERT INTO admin.tb_modulos (modulo_nombre)
SELECT 'Gestión documental' WHERE NOT EXISTS (SELECT 1 FROM admin.tb_modulos WHERE modulo_nombre = 'Gestión documental');

INSERT INTO admin.tb_submodulos (fk_modulo_id, submodulo_nombre, submodulo_descripcion)
SELECT m.modulo_id, v.nombre, v.descripcion
  FROM (VALUES ('Panel', 'Bandejas de documentos'),
               ('Documentos', 'Redacción y ventanilla'),
               ('Parámetros', 'Tipos de documento, numeración y organigrama')) AS v(nombre, descripcion)
  JOIN admin.tb_modulos m ON m.modulo_nombre = 'Gestión documental'
 WHERE NOT EXISTS (SELECT 1 FROM admin.tb_submodulos s WHERE s.fk_modulo_id = m.modulo_id AND s.submodulo_nombre = v.nombre);

INSERT INTO admin.tb_roles (rol_nombre, rol_descripcion, fk_submodulo_id, rol_path, rol_codigo)
SELECT v.nombre, v.descripcion, s.submodulo_id, v.ruta, v.codigo
  FROM (VALUES
        ('Panel', 'Bandejas de documentos', 'Bandejas de documentos: recibidos, borradores, por firmar, enviados y archivados',
         '/documental/bandeja', 'DOC_BANDEJA'),
        ('Documentos', 'Redactar documentos', 'Crear y editar borradores, enviar a revisión y emitir', NULL, 'DOC_REDACTAR'),
        ('Documentos', 'Ventanilla', 'Registro de la correspondencia que ingresa a la institución', '/documental/ventanilla', 'DOC_VENTANILLA'),
        ('Documentos', 'Registrar en ventanilla', 'Registrar documentos externos con su escaneado', NULL, 'DOC_VENTANILLA_REGISTRAR'),
        ('Documentos', 'Anular documentos', 'Anular documentos emitidos o registrados (con motivo)', NULL, 'DOC_ANULAR'),
        ('Parámetros', 'Tipos y numeración', 'Tipos de documento, sufijos y números iniciales por unidad', '/documental/tipos', 'DOC_TIPOS'),
        ('Parámetros', 'Organigrama', 'Unidades, jerarquía, siglas y titulares', '/documental/organigrama', 'DOC_ORGANIGRAMA'),
        ('Parámetros', 'Configurar gestión documental', 'Editar tipos, numeración, siglas y jerarquía de unidades', NULL, 'DOC_CONFIGURAR')
       ) AS v(grupo, nombre, descripcion, ruta, codigo)
  JOIN admin.tb_modulos m ON m.modulo_nombre = 'Gestión documental'
  JOIN admin.tb_submodulos s ON s.fk_modulo_id = m.modulo_id AND s.submodulo_nombre = v.grupo
 WHERE NOT EXISTS (SELECT 1 FROM admin.tb_roles r WHERE r.rol_codigo = v.codigo)
   AND NOT EXISTS (SELECT 1 FROM admin.tb_roles r WHERE v.ruta IS NOT NULL AND r.rol_path = v.ruta);

-- Asignación inicial: administradores (todos) y, a todos los usuarios activos, la bandeja y la redacción
INSERT INTO admin.tb_usuario_rol (fk_usuario_id, fk_rol_id)
SELECT DISTINCT u.usuario_id, r.rol_id
  FROM admin.tb_usuarios u
  JOIN admin.tb_roles r ON r.rol_codigo IN ('DOC_BANDEJA', 'DOC_REDACTAR', 'DOC_VENTANILLA', 'DOC_VENTANILLA_REGISTRAR', 'DOC_ANULAR',
                                            'DOC_TIPOS', 'DOC_ORGANIGRAMA', 'DOC_CONFIGURAR')
 WHERE (admin.fn_es_administrador(u.usuario_id)
        OR (r.rol_codigo IN ('DOC_BANDEJA', 'DOC_REDACTAR') AND COALESCE(u.usuario_estado, 'ACTIVO') = 'ACTIVO'))
   AND NOT EXISTS (SELECT 1 FROM admin.tb_usuario_rol x WHERE x.fk_usuario_id = u.usuario_id AND x.fk_rol_id = r.rol_id);
INSERT INTO admin.tb_perfil_rol (fk_perfil_id, fk_rol_id)
SELECT pf.perfil_id, r.rol_id FROM admin.tb_perfiles pf
  JOIN admin.tb_roles r ON r.rol_codigo IN ('DOC_BANDEJA', 'DOC_REDACTAR', 'DOC_VENTANILLA', 'DOC_VENTANILLA_REGISTRAR', 'DOC_ANULAR',
                                            'DOC_TIPOS', 'DOC_ORGANIGRAMA', 'DOC_CONFIGURAR')
 WHERE admin.fn_perfil_es_administrador(pf.perfil_id)
ON CONFLICT DO NOTHING;
