-- =============================================================================
-- HISTORIAL DE CONTRATOS Y CAMBIOS DE PUESTO (Talento Humano) - re-ejecutable, no borra datos
--
-- Antes: cada asignación de puesto (tthh.tb_personal_puestos) guardaba UN contrato en sus columnas
-- (personal_contrato, personal_fecha_ingreso, personal_fecha_salida, personal_baselegal, personal_regimen_laboral). Al
-- renovar, el sistema anterior sobrescribía la fecha de salida (fin del contrato) y la historia se perdía.
--
-- Ahora:
--   * tthh.tb_personal_contratos: un registro por contrato (tipo, régimen, inicio, fin, renovación de cuál, base legal,
--     número y PDF). Pertenece al funcionario (fk_personal_id) y se firma para una asignación de puesto (fk_ppersonal_id).
--   * tthh.tb_personal_movimientos: ingreso y cambios de puesto (asignación anterior -> nueva, fecha y motivo).
--
-- ppersonal_id NO cambia nunca: los documentos (órdenes de movilización, partes, mantenimiento...) lo referencian y
-- muestran el puesto que la persona tenía al firmarlos. Un cambio de puesto NO edita la asignación: la cierra
-- (ppersonal_estado = 'CAMBIO DE PUESTO') y crea una asignación nueva (otro ppersonal_id) EN FUNCIONES.
--
-- Las columnas heredadas de tb_personal_puestos no se modifican ni se borran: quedan como registro del sistema anterior.
-- Los contratos se generan a partir de ellas en migrations/tthh/03-contratos-desde-asignaciones.sql (después de la
-- importación). La regla EN FUNCIONES de las vistas de selección (01-personal-en-funciones.sql) NO cambia: la situación
-- del contrato se informa (tthh.vw_personal_contrato_actual) para que Talento Humano la regularice.
-- =============================================================================

-- 1. CONTRATOS ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tthh.tb_personal_contratos (
    contrato_id serial PRIMARY KEY,
    fk_personal_id integer NOT NULL REFERENCES tthh.tb_personal (personal_id),
    fk_ppersonal_id integer NOT NULL REFERENCES tthh.tb_personal_puestos (ppersonal_id),
    contrato_tipo text NOT NULL,
    contrato_regimen text,
    contrato_numero text,
    contrato_fecha_inicio date NOT NULL,
    contrato_fecha_fin date,
    fk_contrato_anterior integer REFERENCES tthh.tb_personal_contratos (contrato_id),
    contrato_baselegal text,
    contrato_observacion text,
    contrato_pdf text,
    contrato_origen text NOT NULL DEFAULT 'SISTEMA' CHECK (contrato_origen IN ('SISTEMA', 'IMPORTADO')),
    contrato_estado text NOT NULL DEFAULT 'ACTIVO' CHECK (contrato_estado IN ('ACTIVO', 'ANULADO')),
    contrato_motivo_anulacion text,
    fk_usuario_id integer REFERENCES admin.tb_usuarios (usuario_id),
    contrato_registro timestamp without time zone NOT NULL DEFAULT now(),
    fk_usuario_actualiza integer REFERENCES admin.tb_usuarios (usuario_id),
    contrato_actualizado timestamp without time zone,
    CONSTRAINT ck_contrato_fechas CHECK (contrato_fecha_fin IS NULL OR contrato_fecha_fin >= contrato_fecha_inicio),
    CONSTRAINT ck_contrato_anulacion CHECK (contrato_estado <> 'ANULADO' OR NULLIF(trim(contrato_motivo_anulacion), '') IS NOT NULL),
    CONSTRAINT ck_contrato_no_se_renueva_a_si_mismo CHECK (fk_contrato_anterior IS DISTINCT FROM contrato_id)
);
CREATE INDEX IF NOT EXISTS ix_personal_contratos_personal ON tthh.tb_personal_contratos (fk_personal_id, contrato_fecha_inicio DESC);
CREATE INDEX IF NOT EXISTS ix_personal_contratos_asignacion ON tthh.tb_personal_contratos (fk_ppersonal_id);
-- Un contrato solo se renueva una vez (la renovación de la renovación cuelga de la nueva)
CREATE UNIQUE INDEX IF NOT EXISTS ux_personal_contratos_renovacion ON tthh.tb_personal_contratos (fk_contrato_anterior)
 WHERE fk_contrato_anterior IS NOT NULL AND contrato_estado = 'ACTIVO';
COMMENT ON TABLE tthh.tb_personal_contratos IS
    'Historial de contratos y nombramientos del funcionario. IMPORTADO = generado de tb_personal_puestos (sistema anterior)';
COMMENT ON COLUMN tthh.tb_personal_contratos.fk_ppersonal_id IS 'Asignación de puesto para la que se firmó el contrato';
COMMENT ON COLUMN tthh.tb_personal_contratos.contrato_fecha_fin IS 'Fin del contrato; NULL = sin plazo (nombramiento definitivo)';
COMMENT ON COLUMN tthh.tb_personal_contratos.fk_contrato_anterior IS 'Contrato que esta renovación continúa';
COMMENT ON COLUMN tthh.tb_personal_contratos.contrato_pdf IS 'Ruta relativa en DOCS_DIR: contratos/CTR-{CÉDULA}-{ID}.pdf';
COMMENT ON COLUMN tthh.tb_personal_contratos.contrato_actualizado IS
    'Última edición en el sistema; un contrato IMPORTADO editado ya no se sincroniza con el sistema anterior';

-- 2. MOVIMIENTOS (ingreso y cambios de puesto) ----------------------------------------
CREATE TABLE IF NOT EXISTS tthh.tb_personal_movimientos (
    movimiento_id serial PRIMARY KEY,
    fk_personal_id integer NOT NULL REFERENCES tthh.tb_personal (personal_id),
    movimiento_tipo text NOT NULL CHECK (movimiento_tipo IN ('INGRESO', 'CAMBIO DE PUESTO')),
    fk_ppersonal_anterior integer REFERENCES tthh.tb_personal_puestos (ppersonal_id),
    fk_ppersonal_nuevo integer NOT NULL REFERENCES tthh.tb_personal_puestos (ppersonal_id),
    movimiento_fecha date NOT NULL,
    movimiento_motivo text,
    movimiento_documento text,
    movimiento_origen text NOT NULL DEFAULT 'SISTEMA' CHECK (movimiento_origen IN ('SISTEMA', 'IMPORTADO')),
    fk_usuario_id integer REFERENCES admin.tb_usuarios (usuario_id),
    movimiento_registro timestamp without time zone NOT NULL DEFAULT now(),
    CONSTRAINT ck_movimiento_anterior CHECK ((movimiento_tipo = 'INGRESO') = (fk_ppersonal_anterior IS NULL)),
    CONSTRAINT ck_movimiento_distinto CHECK (fk_ppersonal_anterior IS DISTINCT FROM fk_ppersonal_nuevo)
);
-- Cada asignación llega por un único movimiento (también evita duplicar lo importado al re-ejecutar)
CREATE UNIQUE INDEX IF NOT EXISTS ux_personal_movimientos_nuevo ON tthh.tb_personal_movimientos (fk_ppersonal_nuevo);
CREATE INDEX IF NOT EXISTS ix_personal_movimientos_personal ON tthh.tb_personal_movimientos (fk_personal_id, movimiento_fecha DESC);
COMMENT ON TABLE tthh.tb_personal_movimientos IS
    'Ingreso y cambios de puesto: la asignación anterior se cierra y se crea otra (los ppersonal_id existentes no cambian)';
COMMENT ON COLUMN tthh.tb_personal_movimientos.movimiento_documento IS 'Acción de personal, resolución o memorando que lo sustenta';

-- 3. PARÁMETROS -----------------------------------------------------------------------------
INSERT INTO admin.tb_params (param_key, param_value, param_type, param_name, param_modulo)
SELECT v.k, v.v, v.t, v.n, 'TALENTO HUMANO'
  FROM (VALUES
        ('TTHH_TIPOS_CONTRATO', 'CONTRATO OCASIONAL|NOMBRAMIENTO PROVISIONAL|NOMBRAMIENTO DEFINITIVO|CÓDIGO DEL TRABAJO|SERVICIOS PROFESIONALES',
         'LISTA', 'Talento Humano: tipos de contrato o nombramiento que se ofrecen al registrar un contrato'),
        ('TTHH_REGIMENES_LABORALES', 'LOSEP|CÓDIGO DEL TRABAJO', 'LISTA', 'Talento Humano: regímenes laborales'),
        ('TTHH_CONTRATO_DIAS_AVISO', '30', 'NUMERO', 'Talento Humano: días antes del fin del contrato para mostrarlo como POR VENCER'),
        ('TTHH_CONTRATO_PDF_MAX_MB', '10', 'NUMERO', 'Talento Humano: tamaño máximo del PDF del contrato (MB)')
       ) AS v(k, v, t, n)
ON CONFLICT (param_key) DO NOTHING;

-- 4. SITUACIÓN DEL CONTRATO ACTUAL (informativa: NO filtra los selects de personal) -----------------
-- Contrato actual: el ACTIVO más reciente que ya empezó (si ninguno empezó, el próximo). Situación:
--   SIN CONTRATO | POR INICIAR | SIN PLAZO (fin NULL) | VENCIDO | POR VENCER (TTHH_CONTRATO_DIAS_AVISO) | VIGENTE.
--   Si ya tiene registrada la renovación (contrato que empieza después), no se avisa POR VENCER.
CREATE OR REPLACE FUNCTION tthh.fn_situacion_contrato(fin date, inicio date, renovado boolean, dias_aviso integer, hoy date DEFAULT CURRENT_DATE)
RETURNS text LANGUAGE sql IMMUTABLE AS $$
    SELECT CASE
        WHEN inicio IS NULL THEN 'SIN CONTRATO'
        WHEN inicio > hoy THEN 'POR INICIAR'
        WHEN fin IS NULL THEN 'SIN PLAZO'
        WHEN fin < hoy THEN 'VENCIDO'
        WHEN fin <= hoy + COALESCE(dias_aviso, 30) AND NOT renovado THEN 'POR VENCER'
        ELSE 'VIGENTE'
    END
$$;

CREATE OR REPLACE VIEW tthh.vw_personal_contrato_actual AS
WITH aviso AS (
    SELECT COALESCE((SELECT CASE WHEN trim(param_value) ~ '^\d{1,4}$' THEN trim(param_value)::int END
                       FROM admin.tb_params WHERE param_key = 'TTHH_CONTRATO_DIAS_AVISO'), 30) AS dias
), actual AS (
    SELECT DISTINCT ON (c.fk_personal_id) c.*
      FROM tthh.tb_personal_contratos c
     WHERE c.contrato_estado = 'ACTIVO'
     ORDER BY c.fk_personal_id, (c.contrato_fecha_inicio <= CURRENT_DATE) DESC,
              CASE WHEN c.contrato_fecha_inicio <= CURRENT_DATE THEN c.contrato_fecha_inicio END DESC NULLS LAST,
              c.contrato_fecha_inicio, c.contrato_id DESC
)
SELECT p.personal_id, a.contrato_id, a.fk_ppersonal_id, a.contrato_tipo, a.contrato_regimen, a.contrato_fecha_inicio, a.contrato_fecha_fin,
       a.contrato_origen, a.contrato_pdf IS NOT NULL AS contrato_tiene_pdf, r.renovado,
       tthh.fn_situacion_contrato(a.contrato_fecha_fin, a.contrato_fecha_inicio, COALESCE(r.renovado, false), aviso.dias) AS contrato_situacion,
       aviso.dias AS dias_aviso
  FROM tthh.tb_personal p
  CROSS JOIN aviso
  LEFT JOIN actual a ON a.fk_personal_id = p.personal_id
  LEFT JOIN LATERAL (
        SELECT EXISTS (SELECT 1 FROM tthh.tb_personal_contratos s
                        WHERE s.fk_personal_id = p.personal_id AND s.contrato_estado = 'ACTIVO'
                          AND s.contrato_fecha_inicio > a.contrato_fecha_inicio) AS renovado
  ) r ON a.contrato_id IS NOT NULL;
COMMENT ON VIEW tthh.vw_personal_contrato_actual IS
    'Contrato actual y su situación por funcionario (informativa; la regla EN FUNCIONES de los selects no la usa)';

-- 5. MÓDULO TALENTO HUMANO: MENÚ Y PRIVILEGIOS -------------------------------------------------
ALTER TABLE admin.tb_roles ADD COLUMN IF NOT EXISTS rol_codigo text;
INSERT INTO admin.tb_modulos (modulo_nombre)
SELECT 'Talento Humano' WHERE NOT EXISTS (SELECT 1 FROM admin.tb_modulos WHERE modulo_nombre = 'Talento Humano');

INSERT INTO admin.tb_submodulos (fk_modulo_id, submodulo_nombre, submodulo_descripcion)
SELECT m.modulo_id, 'Panel', 'Personal: contratos y cambios de puesto'
  FROM admin.tb_modulos m
 WHERE m.modulo_nombre = 'Talento Humano'
   AND NOT EXISTS (SELECT 1 FROM admin.tb_submodulos s WHERE s.fk_modulo_id = m.modulo_id AND s.submodulo_nombre = 'Panel');

INSERT INTO admin.tb_roles (rol_nombre, rol_descripcion, fk_submodulo_id, rol_path, rol_codigo)
SELECT v.nombre, v.descripcion, s.submodulo_id, v.ruta, v.codigo
  FROM (VALUES
        ('Contratos y puestos del personal', 'Consultar el historial de contratos y cambios de puesto de cada funcionario', '/tthh/personal',
         'TTHH_PERSONAL'),
        ('Registrar contratos', 'Registrar, renovar, corregir y anular contratos y subir su PDF', NULL, 'TTHH_CONTRATO_GESTIONAR'),
        ('Registrar cambios de puesto', 'Cambiar el puesto de un funcionario (cierra la asignación anterior y crea la nueva)', NULL,
         'TTHH_MOVIMIENTO_REGISTRAR')
       ) AS v(nombre, descripcion, ruta, codigo)
  JOIN admin.tb_modulos m ON m.modulo_nombre = 'Talento Humano'
  JOIN admin.tb_submodulos s ON s.fk_modulo_id = m.modulo_id AND s.submodulo_nombre = 'Panel'
 WHERE NOT EXISTS (SELECT 1 FROM admin.tb_roles r WHERE r.rol_codigo = v.codigo)
   AND NOT EXISTS (SELECT 1 FROM admin.tb_roles r WHERE v.ruta IS NOT NULL AND r.rol_path = v.ruta);

-- Asignación inicial: administradores (parámetro SIS_ADMINISTRADORES) y perfiles de administrador
INSERT INTO admin.tb_usuario_rol (fk_usuario_id, fk_rol_id)
SELECT u.usuario_id, r.rol_id
  FROM admin.tb_usuarios u
  JOIN admin.tb_roles r ON r.rol_codigo IN ('TTHH_PERSONAL', 'TTHH_CONTRATO_GESTIONAR', 'TTHH_MOVIMIENTO_REGISTRAR')
 WHERE admin.fn_es_administrador(u.usuario_id)
   AND NOT EXISTS (SELECT 1 FROM admin.tb_usuario_rol x WHERE x.fk_usuario_id = u.usuario_id AND x.fk_rol_id = r.rol_id);
INSERT INTO admin.tb_perfil_rol (fk_perfil_id, fk_rol_id)
SELECT pf.perfil_id, r.rol_id FROM admin.tb_perfiles pf
  JOIN admin.tb_roles r ON r.rol_codigo IN ('TTHH_PERSONAL', 'TTHH_CONTRATO_GESTIONAR', 'TTHH_MOVIMIENTO_REGISTRAR')
 WHERE admin.fn_perfil_es_administrador(pf.perfil_id)
ON CONFLICT DO NOTHING;
