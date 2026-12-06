-- =============================================================================
-- PARTES CON EL FORMATO IMPRESO DEL ÁREA OPERATIVA Y PELOTÓN DE GUARDIA DESDE EL DISTRIBUTIVO - re-ejecutable, no borra datos
-- 1. Datos de las unidades (lugar, si atiende partes) y jornada 48/96 de las estaciones lejanas.
-- 2. Tipos y causas de auxilio del formato impreso (listas planas); el catálogo del modelo Excel queda inactivo.
-- 3. Campos del formato que faltaban en el parte.
-- =============================================================================

-- 1. UNIDADES Y JORNADAS -------------------------------------------------------
-- Tipo de unidad: ESTACION | GRUPO (horario operativo: canes, drones) | ESCUELA | UNIDAD (voluntarios) | APOYO (áreas
-- administrativas que reciben apoyo de personal operativo). Solo las que atienden emergencias registran partes.
ALTER TABLE operaciones.tb_estaciones ADD COLUMN IF NOT EXISTS estacion_descripcion text;
ALTER TABLE operaciones.tb_estaciones ADD COLUMN IF NOT EXISTS estacion_atiende_partes boolean;
COMMENT ON COLUMN operaciones.tb_estaciones.estacion_descripcion IS 'Nombre del lugar que se imprime con el código (p. ej. X-1 Santa Martha)';
COMMENT ON COLUMN operaciones.tb_estaciones.fk_jornada_id IS
    'Jornada (tthh.tb_jornadas_trabajo): de 24 horas o más = guardia rotativa entre los pelotones del distributivo; administrativa = sin rotación';

-- Jornada de las estaciones lejanas: 48 horas de guardia y 96 de descanso
INSERT INTO tthh.tb_jornadas_trabajo (jornada_nombre, jornada_rancho, jornada_diasminimo, jornada_diasmaximo, jornada_dias_semana,
                                      jornada_horas_dia, jornada_entrada, jornada_salida, jornada_break)
SELECT 'OPERATIVOS 48H/96H', 6.00, 10, 10, '["1","2","3","4","5","6","0"]', 48, '08:00', '08:00', 'NO'
 WHERE NOT EXISTS (SELECT 1 FROM tthh.tb_jornadas_trabajo WHERE upper(jornada_nombre) = 'OPERATIVOS 48H/96H');

-- Las unidades que faltaban (escuela, grupos de canes y drones, voluntarios y áreas de apoyo) van en la carga inicial
-- (migrations/base/02-catalogos.sql, solo base vacía): este script nunca modifica ni agrega filas de estaciones existentes.
-- En una base existente se registran en Operaciones > Estaciones (tipo, lugar, jornada y si atiende partes).
-- Sin valor definido: atiende partes = ESTACION o GRUPO; jornada = 24 horas para ESTACION y GRUPO, 8 horas para las demás.

-- 2. TIPOS Y CAUSAS DE AUXILIO DEL FORMATO IMPRESO ---------------------------------
-- En el orden del formato (5 columnas, fila por fila). Se guardan como clasificación sin subclasificación ni uso.
INSERT INTO operaciones.tb_partes_catalogo_tipos_auxilio (tipo_auxilio_clave, tipo_auxilio_clasificacion, tipo_auxilio_subclasificacion, tipo_auxilio_uso_tipo, tipo_auxilio_orden)
SELECT '', v.nombre, '', '', v.orden
  FROM (VALUES ('Rescate / salvamento', 1001), ('Inundación', 1002), ('Traslado en ambulancia', 1003), ('Deslizamiento de tierra', 1004), ('Reparto de agua', 1005),
               ('Rescate / apoyo', 1006), ('Inundación (apoyo)', 1007), ('Traslado de paciente', 1008), ('Desfile / manifestación', 1009), ('Tala de árboles', 1010),
               ('Baldeo', 1011), ('Accidente de tránsito', 1012), ('Soporte vital', 1013), ('Abrir departamento', 1014), ('Simulacro', 1015),
               ('Falsa alarma', 1016), ('Evacuación', 1017), ('Auxilio general', 1018), ('Inspección sirena – baliza', 1019), ('Inspección sin sirena – baliza', 1020)) AS v(nombre, orden)
ON CONFLICT ON CONSTRAINT tb_partes_catalogo_tipos_auxilio_uk DO NOTHING;
-- Los que ya existían con el mismo nombre (p. ej. "Falsa alarma" del modelo Excel) toman el orden del formato y quedan activos
UPDATE operaciones.tb_partes_catalogo_tipos_auxilio c SET tipo_auxilio_orden = v.orden, tipo_auxilio_estado = 'ACTIVO'
  FROM (VALUES ('Rescate / salvamento', 1001), ('Inundación', 1002), ('Traslado en ambulancia', 1003), ('Deslizamiento de tierra', 1004), ('Reparto de agua', 1005),
               ('Rescate / apoyo', 1006), ('Inundación (apoyo)', 1007), ('Traslado de paciente', 1008), ('Desfile / manifestación', 1009), ('Tala de árboles', 1010),
               ('Baldeo', 1011), ('Accidente de tránsito', 1012), ('Soporte vital', 1013), ('Abrir departamento', 1014), ('Simulacro', 1015),
               ('Falsa alarma', 1016), ('Evacuación', 1017), ('Auxilio general', 1018), ('Inspección sirena – baliza', 1019), ('Inspección sin sirena – baliza', 1020)) AS v(nombre, orden)
 WHERE c.tipo_auxilio_clave = '' AND c.tipo_auxilio_clasificacion = v.nombre AND c.tipo_auxilio_subclasificacion = '' AND c.tipo_auxilio_uso_tipo = ''
   AND c.tipo_auxilio_orden < 1000;

INSERT INTO operaciones.tb_partes_catalogo_causas (causa_clasificacion, causa_descripcion, causa_orden)
SELECT 'Auxilio', v.descripcion, v.orden
  FROM (VALUES ('Caída', 1001), ('Combustible derramado', 1002), ('Choque', 1003), ('Parto', 1004), ('Evaluación primaria', 1005),
               ('Daño de tubería', 1006), ('Escasez de agua', 1007), ('Atropellamiento', 1008), ('Intoxicación', 1009), ('Apuñalamiento', 1010),
               ('Acumulación de agua', 1011), ('Caída a pozo de agua', 1012), ('Volcamiento', 1013), ('Quemaduras', 1014), ('Traslado de animales', 1015),
               ('Estado etílico', 1016), ('Mordedura de animales', 1017), ('Traumatismo', 1018), ('Enfermedad', 1019), ('Olvido de llaves', 1020),
               ('Picadura de animales', 1021), ('Material sólido derramado', 1022), ('Acto cívico', 1023), ('Otros', 1024)) AS v(descripcion, orden)
 WHERE NOT EXISTS (SELECT 1 FROM operaciones.tb_partes_catalogo_causas c WHERE c.causa_clasificacion = 'Auxilio' AND lower(c.causa_descripcion) = lower(v.descripcion));
-- Las causas de auxilio que ya existían y están en el formato toman su orden
UPDATE operaciones.tb_partes_catalogo_causas c SET causa_orden = v.orden
  FROM (VALUES ('Caída', 1001), ('Daño de tubería', 1006), ('Escasez de agua', 1007), ('Material sólido derramado', 1022)) AS v(descripcion, orden)
 WHERE c.causa_clasificacion = 'Auxilio' AND c.causa_descripcion = v.descripcion AND c.causa_orden < 1000;

-- Una sola vez (marca en admin.tb_params): se inactiva el catálogo del modelo Excel y se convierten los partes de auxilio
-- ya registrados. Si después la institución reactiva un elemento, volver a ejecutar el script no lo inactiva de nuevo.
DO $formato$
BEGIN
    IF EXISTS (SELECT 1 FROM admin.tb_params WHERE param_key = 'OPE_PARTE_CATALOGO_FORMATO') THEN
        RETURN;
    END IF;
    UPDATE operaciones.tb_partes_catalogo_tipos_auxilio SET tipo_auxilio_estado = 'INACTIVO'
     WHERE tipo_auxilio_orden < 1000 AND tipo_auxilio_estado = 'ACTIVO';
    UPDATE operaciones.tb_partes_catalogo_causas SET causa_estado = 'INACTIVO'
     WHERE causa_clasificacion <> 'Incendio' AND causa_orden < 1000 AND causa_estado = 'ACTIVO';

    -- Tipos de auxilio de partes ya registrados: al elemento equivalente del formato; el detalle anterior queda en "especifique"
    UPDATE operaciones.tb_partes_tipos_auxilio t
       SET parte_auxilio_especifique = concat_ws(' ', NULLIF(trim(t.parte_auxilio_especifique), ''),
               '(antes: ' || concat_ws(' / ', t.parte_auxilio_clasificacion, NULLIF(t.parte_auxilio_subclasificacion, ''), NULLIF(t.parte_auxilio_uso_tipo, '')) || ')'),
           parte_auxilio_clasificacion = COALESCE(m.nuevo, CASE t.parte_auxilio_clasificacion
                   WHEN 'Rescate' THEN 'Rescate / salvamento' WHEN 'Soporte vital' THEN 'Soporte vital' WHEN 'Falsa alarma' THEN 'Falsa alarma'
                   ELSE 'Auxilio general' END),
           parte_auxilio_subclasificacion = '', parte_auxilio_uso_tipo = ''
      FROM operaciones.tb_partes p
      LEFT JOIN (VALUES ('Tala de árboles', 'Tala de árboles'), ('Evacuación', 'Evacuación'), ('Baldeo', 'Baldeo'), ('General', 'Auxilio general'),
                        ('Abastecimiento de agua', 'Reparto de agua'), ('Entrada forzada', 'Abrir departamento'), ('Deslizamientos', 'Deslizamiento de tierra'),
                        ('Inundaciones', 'Inundación'), ('Simulacro', 'Simulacro'), ('Desfile', 'Desfile / manifestación'), ('Con traslado', 'Traslado de paciente'))
             AS m(sub, nuevo) ON true
     WHERE p.parte_id = t.fk_parte_id AND p.parte_tipo = 'AUXILIO' AND COALESCE(t.parte_auxilio_subclasificacion, '') <> ''
       AND m.sub = t.parte_auxilio_subclasificacion;
    UPDATE operaciones.tb_partes_tipos_auxilio t
       SET parte_auxilio_especifique = concat_ws(' ', NULLIF(trim(t.parte_auxilio_especifique), ''),
               '(antes: ' || concat_ws(' / ', t.parte_auxilio_clasificacion, NULLIF(t.parte_auxilio_subclasificacion, ''), NULLIF(t.parte_auxilio_uso_tipo, '')) || ')'),
           parte_auxilio_clasificacion = CASE t.parte_auxilio_clasificacion
                   WHEN 'Rescate' THEN 'Rescate / salvamento' WHEN 'Soporte vital' THEN 'Soporte vital' WHEN 'Falsa alarma' THEN 'Falsa alarma'
                   WHEN 'Inundación y deslizamientos' THEN 'Inundación' ELSE 'Auxilio general' END,
           parte_auxilio_subclasificacion = '', parte_auxilio_uso_tipo = ''
      FROM operaciones.tb_partes p
     WHERE p.parte_id = t.fk_parte_id AND p.parte_tipo = 'AUXILIO'
       AND NOT EXISTS (SELECT 1 FROM operaciones.tb_partes_catalogo_tipos_auxilio c
                        WHERE c.tipo_auxilio_orden >= 1000 AND c.tipo_auxilio_clasificacion = t.parte_auxilio_clasificacion
                          AND c.tipo_auxilio_subclasificacion = '' AND COALESCE(t.parte_auxilio_subclasificacion, '') = '');
    UPDATE operaciones.tb_partes_tipos_auxilio t SET fk_tipo_auxilio_id = c.tipo_auxilio_id
      FROM operaciones.tb_partes_catalogo_tipos_auxilio c
     WHERE c.tipo_auxilio_clave = '' AND c.tipo_auxilio_clasificacion = t.parte_auxilio_clasificacion
       AND c.tipo_auxilio_subclasificacion = '' AND c.tipo_auxilio_uso_tipo = '' AND c.tipo_auxilio_orden >= 1000;

    -- Causas de partes de auxilio ya registrados: a la causa del formato con el mismo nombre (o equivalente); si no hay, "Otros"
    UPDATE operaciones.tb_partes_causas pc
       SET parte_causa_especifique = concat_ws(' ', NULLIF(trim(pc.parte_causa_especifique), ''),
               '(antes: ' || concat_ws(' / ', pc.parte_causa_clasificacion, pc.parte_causa_descripcion) || ')'),
           parte_causa_descripcion = COALESCE(
               (SELECT c.causa_descripcion FROM operaciones.tb_partes_catalogo_causas c
                 WHERE c.causa_clasificacion = 'Auxilio' AND c.causa_orden >= 1000
                   AND lower(c.causa_descripcion) = lower(CASE pc.parte_causa_descripcion WHEN 'Derrame de combustible' THEN 'Combustible derramado'
                                                                                          WHEN 'Derrame' THEN 'Combustible derramado' ELSE pc.parte_causa_descripcion END)),
               'Otros'),
           parte_causa_clasificacion = 'Auxilio'
      FROM operaciones.tb_partes p
     WHERE p.parte_id = pc.fk_parte_id AND p.parte_tipo = 'AUXILIO'
       AND NOT EXISTS (SELECT 1 FROM operaciones.tb_partes_catalogo_causas c
                        WHERE c.causa_clasificacion = 'Auxilio' AND c.causa_orden >= 1000
                          AND pc.parte_causa_clasificacion = 'Auxilio' AND c.causa_descripcion = pc.parte_causa_descripcion);
    UPDATE operaciones.tb_partes_causas pc SET fk_causa_id = c.causa_id
      FROM operaciones.tb_partes_catalogo_causas c
     WHERE c.causa_clasificacion = pc.parte_causa_clasificacion AND c.causa_descripcion = pc.parte_causa_descripcion
       AND pc.fk_causa_id IS DISTINCT FROM c.causa_id;

    INSERT INTO admin.tb_params (param_key, param_value, param_type, param_name, param_modulo)
    VALUES ('OPE_PARTE_CATALOGO_FORMATO', 'SI', 'SI_NO',
            'Partes: catálogos de auxilio del formato impreso aplicados (el modelo Excel quedó inactivo). Informativo: no cambiar', 'OPERACIONES');
END
$formato$;

-- 3. CAMPOS DEL FORMATO -------------------------------------------------------------
ALTER TABLE operaciones.tb_partes ADD COLUMN IF NOT EXISTS parte_tipo_especifique text;
ALTER TABLE operaciones.tb_partes ADD COLUMN IF NOT EXISTS parte_causa_especifique text;
ALTER TABLE operaciones.tb_partes ADD COLUMN IF NOT EXISTS parte_lugar_inicio_especifique text;
ALTER TABLE operaciones.tb_partes ADD COLUMN IF NOT EXISTS parte_traslado_especifique text;
ALTER TABLE operaciones.tb_partes ADD COLUMN IF NOT EXISTS parte_elaborado_cargo text;
ALTER TABLE operaciones.tb_partes ADD COLUMN IF NOT EXISTS parte_revisado_cargo text;
ALTER TABLE operaciones.tb_partes ADD COLUMN IF NOT EXISTS parte_aprobado_cargo text;
ALTER TABLE operaciones.tb_partes ADD COLUMN IF NOT EXISTS parte_observaciones text;
COMMENT ON COLUMN operaciones.tb_partes.parte_observaciones IS 'Sección 13 del formato impreso: observaciones';
ALTER TABLE operaciones.tb_partes ADD COLUMN IF NOT EXISTS fk_peloton_id integer;
COMMENT ON COLUMN operaciones.tb_partes.parte_grupo_asiste IS 'Grupo / pelotón de guardia (se propone desde el distributivo activo según la hora del aviso)';
COMMENT ON COLUMN operaciones.tb_partes.fk_peloton_id IS 'Pelotón del distributivo que estaba de guardia (operaciones.tb_pelotones)';
COMMENT ON COLUMN operaciones.tb_partes.parte_lugar_posible_inicio IS 'Incendio: lugares de posible inicio marcados (lista OPE_PARTE_LUGARES_INICIO), separados por coma';

-- Lugares de posible inicio del incendio (orden del formato)
INSERT INTO admin.tb_params (param_key, param_value, param_type, param_name, param_modulo)
SELECT 'OPE_PARTE_LUGARES_INICIO',
       'Cocina|Comedor|Motor|Afluencia pública|Cabina|Sala|Oficina|Horno|Medidor eléctrico|Tanque|Bodega|Calderas|Carretera|Secadora de ropa|Otros|Dormitorio|Cuarto de máquina|Casas',
       'LISTA', 'Partes de incendio: lugares de posible inicio (en el orden del formato impreso, 5 por fila)', 'OPERACIONES'
 WHERE NOT EXISTS (SELECT 1 FROM admin.tb_params WHERE param_key = 'OPE_PARTE_LUGARES_INICIO');
