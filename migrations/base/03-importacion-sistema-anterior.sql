-- =============================================================================
-- IMPORTACIÓN DE DATOS DEL SISTEMA ANTERIOR (db_cbsd): personas, personal, puestos, usuarios, perfiles, vehículos,
-- licencias, conductores, ubicaciones y CIE-10. Antes en script.sql y script-2.sql (con la clave escrita).
-- Se ejecuta dentro del bloque de importación de script-3 (conexión "legacy"); lo que ya existe no se repite.
-- =============================================================================

INSERT INTO resources.tb_personas (
    persona_id,
    persona_tipo_doc,
    persona_doc_identidad,
    persona_nombres,
    persona_apellidos,
    persona_sexo,
    persona_imagen,
    persona_direccion,
    persona_telefono,
    persona_correo,
    persona_fingreso,
    fk_usuario_id,
    persona_fnacimiento,
    persona_nacionalidad,
    persona_celular,
    persona_estadocivil,
    persona_tiposangre,
    fk_parroquia_id,
    persona_estatura,
    persona_peso,
    persona_acerca,
    persona_destrezas,
    persona_alergias,
    persona_discapacidad,
    persona_lugarnacimiento,
    persona_etnia,
    persona_senialesparticulares,
    fk_conyugeue_id,
    persona_principal,
    persona_secundaria,
    persona_no_casa,
    persona_referencia,
    persona_barrio_ciudadela,
    persona_barrio_sector,
    persona_titulo,
    persona_anexo_cedula,
    persona_anexo_votacion,
    persona_cemergencia_nombre,
    persona_cemergencia_parentesco,
    persona_cemergencia_direccion,
    persona_cemergencia_telefono,
    persona_discapacidad_tiene,
    persona_discapacidad_tipo,
    persona_discapacidad_porcentaje,
    persona_discapacidad_conadis,
    persona_discapacidad_conadis_numero,
    persona_enfermedad_cronica,
    persona_enfermedad_cronica_describa
)
SELECT 
    persona_id,
    persona_tipo_doc,
    persona_doc_identidad,
    persona_nombres,
    persona_apellidos,
    persona_sexo,
    persona_imagen,
    persona_direccion,
    persona_telefono,
    persona_correo,
    persona_fingreso,
    fk_usuario_id,
    persona_fnacimiento,
    persona_nacionalidad,
    persona_celular,
    persona_estadocivil,
    persona_tiposangre,
    fk_parroquia_id,
    persona_estatura,
    persona_peso,
    persona_acerca,
    persona_destrezas,
    persona_alergias,
    persona_discapacidad,
    persona_lugarnacimiento,
    persona_etnia,
    persona_senialesparticulares,
    fk_conyugeue_id,
    persona_principal,
    persona_secundaria,
    persona_no_casa,
    persona_referencia,
    persona_barrio_ciudadela,
    persona_barrio_sector,
    persona_titulo,
    persona_anexo_cedula,
    persona_anexo_votacion,
    persona_cemergencia_nombre,
    persona_cemergencia_parentesco,
    persona_cemergencia_direccion,
    persona_cemergencia_telefono,
    persona_discapacidad_tiene,
    persona_discapacidad_tipo,
    persona_discapacidad_porcentaje,
    persona_discapacidad_conadis,
    persona_discapacidad_conadis_numero,
    persona_enfermedad_cronica,
    persona_enfermedad_cronica_describa
FROM dblink('legacy',
    $$
    SELECT 
        persona_id,
        persona_tipo_doc,
        persona_doc_identidad,
        persona_nombres,
        persona_apellidos,
        persona_sexo,
        persona_imagen,
        persona_direccion,
        persona_telefono,
        persona_correo,
        persona_fingreso,
        fk_usuario_id,
        persona_fnacimiento,
        persona_nacionalidad,
        persona_celular,
        persona_estadocivil,
        persona_tiposangre,
        fk_parroquia_id,
        persona_estatura,
        persona_peso,
        persona_acerca,
        persona_destrezas,
        persona_alergias,
        persona_discapacidad,
        persona_lugarnacimiento,
        persona_etnia,
        persona_senialesparticulares,
        fk_conyugeue_id,
        persona_principal,
        persona_secundaria,
        persona_no_casa,
        persona_referencia,
        persona_barrio_ciudadela,
        persona_barrio_sector,
        persona_titulo,
        persona_anexo_cedula,
        persona_anexo_votacion,
        persona_cemergencia_nombre,
        persona_cemergencia_parentesco,
        persona_cemergencia_direccion,
        persona_cemergencia_telefono,
        persona_discapacidad_tiene,
        persona_discapacidad_tipo,
        persona_discapacidad_porcentaje,
        persona_discapacidad_conadis,
        persona_discapacidad_conadis_numero,
        persona_enfermedad_cronica,
        persona_enfermedad_cronica_describa
    FROM resources.tb_personas
    $$
) AS t (
    persona_id integer,
    persona_tipo_doc text,
    persona_doc_identidad text,
    persona_nombres text,
    persona_apellidos text,
    persona_sexo text,
    persona_imagen text,
    persona_direccion text,
    persona_telefono text,
    persona_correo text,
    persona_fingreso timestamp,
    fk_usuario_id integer,
    persona_fnacimiento date,
    persona_nacionalidad text,
    persona_celular text,
    persona_estadocivil text,
    persona_tiposangre text,
    fk_parroquia_id integer,
    persona_estatura text,
    persona_peso text,
    persona_acerca text,
    persona_destrezas text,
    persona_alergias text,
    persona_discapacidad text,
    persona_lugarnacimiento text,
    persona_etnia text,
    persona_senialesparticulares text,
    fk_conyugeue_id integer,
    persona_principal text,
    persona_secundaria text,
    persona_no_casa text,
    persona_referencia text,
    persona_barrio_ciudadela text,
    persona_barrio_sector text,
    persona_titulo text,
    persona_anexo_cedula text,
    persona_anexo_votacion text,
    persona_cemergencia_nombre text,
    persona_cemergencia_parentesco text,
    persona_cemergencia_direccion text,
    persona_cemergencia_telefono text,
    persona_discapacidad_tiene text,
    persona_discapacidad_tipo text,
    persona_discapacidad_porcentaje text,
    persona_discapacidad_conadis text,
    persona_discapacidad_conadis_numero text,
    persona_enfermedad_cronica text,
    persona_enfermedad_cronica_describa text
)
ON CONFLICT DO NOTHING;

PERFORM setval(pg_get_serial_sequence('resources.tb_personas', 'persona_id'), (SELECT MAX(persona_id) FROM resources.tb_personas));

INSERT INTO resources.tb_licenciasdeconducir (
    licencia_id,
    licencia_estado,
    licencia_registro,
    fk_usuario_id,
    licencia_tipo,
    licencia_categoria,
    licencia_descripcion
)
SELECT 
    licencia_id,
    licencia_estado,
    licencia_registro,
    fk_usuario_id,
    licencia_tipo,
    licencia_categoria,
    licencia_descripcion
FROM dblink('legacy',
    $$
    SELECT 
        licencia_id,
        licencia_estado,
        licencia_registro,
        fk_usuario_id,
        licencia_tipo,
        licencia_categoria,
        licencia_descripcion
    FROM resources.tb_licenciasdeconducir
    $$
) AS t (
    licencia_id integer,
    licencia_estado text,
    licencia_registro timestamp,
    fk_usuario_id integer,
    licencia_tipo text,
    licencia_categoria text,
    licencia_descripcion text
)
ON CONFLICT DO NOTHING;

PERFORM setval(pg_get_serial_sequence('resources.tb_licenciasdeconducir', 'licencia_id'), (SELECT MAX(licencia_id) FROM resources.tb_licenciasdeconducir));

INSERT INTO admin.tb_perfiles (
    perfil_id,
    perfil_nombre,
    perfil_descripcion,
    perfil_estado
)
SELECT 
    perfil_id,
    perfil_nombre,
    perfil_descripcion,
    perfil_estado
FROM dblink('legacy',
    $$
    SELECT 
        perfil_id,
        perfil_nombre,
        perfil_descripcion,
        perfil_estado
    FROM admin.tb_perfiles
    $$
) AS t (
    perfil_id integer,
    perfil_nombre text,
    perfil_descripcion text,
    perfil_estado text
)
ON CONFLICT DO NOTHING;

PERFORM setval(pg_get_serial_sequence('admin.tb_perfiles', 'perfil_id'), (SELECT MAX(perfil_id) FROM admin.tb_perfiles));

INSERT INTO admin.tb_usuarios (
    usuario_id,
    fk_persona_id,
    fk_perfil_id,
    usuario_login,
    usuario_pass,
    usuario_estado,
    usuario_acceso_correcto,
    usuario_acceso_fallido,
    usuario_cambio_perfil,
    fk_usuario_id,
    usuario_cambiar_pass,
    usuario_idioma,
    usuario_webmail_user,
    usuario_webmail_pass,
    usuario_registro,
    usuario_fingreso
)
SELECT 
    usuario_id,
    fk_persona_id,
    -- Perfil: el de igual nombre en la base nueva (los ids o nombres repetidos pueden diferir del sistema anterior);
    -- si no hay, el mismo id; si tampoco, SIN PERFIL (se informa al final para revisarlos).
    COALESCE(
        (SELECT np.perfil_id FROM admin.tb_perfiles np
          WHERE upper(trim(np.perfil_nombre)) = upper(trim(t.perfil_nombre))
          ORDER BY (np.perfil_id = t.fk_perfil_id) DESC, np.perfil_id LIMIT 1),
        (SELECT np.perfil_id FROM admin.tb_perfiles np WHERE np.perfil_id = t.fk_perfil_id),
        (SELECT np.perfil_id FROM admin.tb_perfiles np WHERE upper(trim(np.perfil_nombre)) = 'SIN PERFIL' ORDER BY np.perfil_id LIMIT 1)),
    usuario_login,
    usuario_pass,
    usuario_estado,
    usuario_acceso_correcto,
    usuario_acceso_fallido,
    usuario_cambio_perfil,
    fk_usuario_id,
    usuario_cambiar_pass,
    usuario_idioma,
    usuario_webmail_user,
    usuario_webmail_pass,
    usuario_registro,
    usuario_fingreso
FROM dblink('legacy',
    $$
    SELECT 
        usuario_id,
        fk_persona_id,
        fk_perfil_id,
        usuario_login,
        usuario_pass,
        usuario_estado,
        usuario_acceso_correcto,
        usuario_acceso_fallido,
        usuario_cambio_perfil,
        fk_usuario_id,
        usuario_cambiar_pass,
        usuario_idioma,
        usuario_webmail_user,
        usuario_webmail_pass,
        usuario_registro,
        usuario_fingreso,
        (SELECT p.perfil_nombre FROM admin.tb_perfiles p WHERE p.perfil_id = u.fk_perfil_id) AS perfil_nombre
    FROM admin.tb_usuarios u
    $$
) AS t (
    usuario_id integer,
    fk_persona_id integer,
    fk_perfil_id integer,
    usuario_login text,
    usuario_pass text,
    usuario_estado text,
    usuario_acceso_correcto boolean,
    usuario_acceso_fallido boolean,
    usuario_cambio_perfil boolean,
    fk_usuario_id integer,
    usuario_cambiar_pass boolean,
    usuario_idioma text,
    usuario_webmail_user text,
    usuario_webmail_pass text,
    usuario_registro timestamp,
    usuario_fingreso timestamp,
    perfil_nombre text
)
ON CONFLICT DO NOTHING;

-- Usuarios que quedaron SIN PERFIL por no encontrar su perfil (asignarles uno en Administración > Usuarios)
RAISE NOTICE 'Usuarios importados sin perfil (revisar en Administración > Usuarios): %',
    (SELECT count(*) FROM admin.tb_usuarios u JOIN admin.tb_perfiles p ON p.perfil_id = u.fk_perfil_id
      WHERE upper(trim(p.perfil_nombre)) = 'SIN PERFIL');

PERFORM setval(pg_get_serial_sequence('admin.tb_usuarios', 'usuario_id'), (SELECT MAX(usuario_id) FROM admin.tb_usuarios));

INSERT INTO tthh.tb_direcciones (
    direccion_id,
    direccion_registro,
    direccion_estado,
    fk_usuario_id,
    direccion_codigo,
    direccion_nombre,
    direccion_competencias,
    direccion_fecha_creacion,
    direccion_baselegal,
    direccion_tipo
)
SELECT 
    direccion_id,
    direccion_registro,
    direccion_estado,
    fk_usuario_id,
    direccion_codigo,
    direccion_nombre,
    direccion_competencias,
    direccion_fecha_creacion,
    direccion_baselegal,
    direccion_tipo
FROM dblink('legacy',
    $$
    SELECT 
        direccion_id,
        direccion_registro,
        direccion_estado,
        fk_usuario_id,
        direccion_codigo,
        direccion_nombre,
        direccion_competencias,
        direccion_fecha_creacion,
        direccion_baselegal,
        direccion_tipo
    FROM tthh.tb_direcciones
    $$
) AS t (
    direccion_id integer,
    direccion_registro timestamp,
    direccion_estado text,
    fk_usuario_id integer,
    direccion_codigo text,
    direccion_nombre text,
    direccion_competencias text,
    direccion_fecha_creacion date,
    direccion_baselegal text,
    direccion_tipo text
)
ON CONFLICT DO NOTHING;

PERFORM setval(pg_get_serial_sequence('tthh.tb_direcciones', 'direccion_id'), (SELECT MAX(direccion_id) FROM tthh.tb_direcciones));

-- Organigrama: unidad superior (también completa bases importadas antes de esta columna; no pisa lo editado)
UPDATE tthh.tb_direcciones d SET fk_direccion_id = t.padre
  FROM dblink('legacy', $$ SELECT direccion_id, fk_direccion_id FROM tthh.tb_direcciones WHERE fk_direccion_id IS NOT NULL $$)
       AS t (direccion_id integer, padre integer)
 WHERE d.direccion_id = t.direccion_id AND d.fk_direccion_id IS NULL AND t.padre <> t.direccion_id
   AND EXISTS (SELECT 1 FROM tthh.tb_direcciones x WHERE x.direccion_id = t.padre);

INSERT INTO administrativo.tb_vehiculos (
    vehiculo_id,
    fk_usuario_id,
    fk_estacion_id,
    fk_marca_id,
    vehiculo_registro,
    vehiculo_estado,
    vehiculo_direccion,
    vehiculo_placa,
    vehiculo_toneladas,
    vehiculo_tipo,
    vehiculo_color1,
    vehiculo_marca,
    vehiculo_fingreso,
    custodio_id,
    vehiculo_modelo,
    vehiculo_chasis,
    vehiculo_motor,
    vehiculo_combustible,
    vehiculo_avaluo,
    vehiculo_anio,
    vehiculo_pais,
    vehiculo_corroceria,
    vehiculo_pasajeros,
    vehiculo_cilindraje,
    vehiculo_color2,
    vehiculo_proposito,
    vehiculo_anio_matricula,
    vehiculo_ramv,
    vehiculo_sigla
)
SELECT 
    vehiculo_id,
    fk_usuario_id,
    fk_estacion_id,
    fk_marca_id,
    vehiculo_registro,
    vehiculo_estado,
    vehiculo_direccion,
    vehiculo_placa,
    vehiculo_toneladas,
    vehiculo_tipo,
    vehiculo_color1,
    vehiculo_marca,
    vehiculo_fingreso,
    custodio_id,
    vehiculo_modelo,
    vehiculo_chasis,
    vehiculo_motor,
    vehiculo_combustible,
    vehiculo_avaluo,
    vehiculo_anio,
    vehiculo_pais,
    vehiculo_corroceria,
    vehiculo_pasajeros,
    vehiculo_cilindraje,
    vehiculo_color2,
    vehiculo_proposito,
    vehiculo_anio_matricula,
    vehiculo_ramv,
    vehiculo_sigla
FROM dblink('legacy',
    $$
    SELECT 
        vehiculo_id,
        fk_usuario_id,
        1 as fk_estacion_id,
        1 as fk_marca_id,
        vehiculo_registro,
        vehiculo_estado,
        vehiculo_direccion,
        vehiculo_placa,
        vehiculo_toneladas,
        vehiculo_tipo,
        vehiculo_color1,
        vehiculo_marca,
        vehiculo_fingreso,
        1 as custodio_id,
        vehiculo_modelo,
        vehiculo_chasis,
        vehiculo_motor,
        vehiculo_combustible,
        vehiculo_avaluo,
        vehiculo_anio,
        vehiculo_pais,
        vehiculo_corroceria,
        vehiculo_pasajeros,
        vehiculo_cilindraje,
        vehiculo_color2,
        vehiculo_proposito,
        vehiculo_anio_matricula,
        vehiculo_ramv,
        (select unidad_nombre from logistica.tb_unidades where resources.tb_vehiculos.vehiculo_id = logistica.tb_unidades.fk_vehiculo_id ) as vehiculo_sigla
    FROM resources.tb_vehiculos where vehiculo_id in (select fk_vehiculo_id from logistica.tb_unidades)
    $$
) AS t (
    vehiculo_id integer,
    fk_usuario_id integer,
    fk_estacion_id integer,
    fk_marca_id integer,
    vehiculo_registro timestamp,
    vehiculo_estado text,
    vehiculo_direccion text,
    vehiculo_placa text,
    vehiculo_toneladas numeric(4,2),
    vehiculo_tipo text,
    vehiculo_color1 text,
    vehiculo_marca text,
    vehiculo_fingreso timestamp,
    custodio_id integer,
    vehiculo_modelo text,
    vehiculo_chasis text,
    vehiculo_motor text,
    vehiculo_combustible text,
    vehiculo_avaluo numeric(10,2),
    vehiculo_anio integer,
    vehiculo_pais text,
    vehiculo_corroceria text,
    vehiculo_pasajeros integer,
    vehiculo_cilindraje numeric(6,2),
    vehiculo_color2 text,
    vehiculo_proposito text,
    vehiculo_anio_matricula integer,
    vehiculo_ramv text,
    vehiculo_sigla text
)
ON CONFLICT DO NOTHING;

PERFORM setval(pg_get_serial_sequence('administrativo.tb_vehiculos', 'vehiculo_id'), (SELECT MAX(vehiculo_id) FROM administrativo.tb_vehiculos));

INSERT INTO tthh.tb_personal (
    personal_id,
    personal_registro,
    personal_estado,
    fk_usuario_id,
    fk_persona_id,
    fk_estacion_id,
    personal_contrasenia,
    personal_cambiar_pass,
    personal_notificar_acceso_exitoso,
    personal_notificar_acceso_fallido,
    personal_notificar_cambios_perfil,
    personal_notificar_permisos,
    personal_notificar_eventos,
    personal_correo_institucional,
    biometrico_id,
    fk_jornada_id
)
SELECT 
    personal_id,
    personal_registro,
    personal_estado,
    fk_usuario_id,
    fk_persona_id,
    fk_estacion_id,
    personal_contrasenia,
    personal_cambiar_pass,
    personal_notificar_acceso_exitoso,
    personal_notificar_acceso_fallido,
    personal_notificar_cambios_perfil,
    personal_notificar_permisos,
    personal_notificar_eventos,
    personal_correo_institucional,
    biometrico_id,
    fk_jornada_id
FROM dblink('legacy',
    $$
    SELECT 
        personal_id,
        personal_registro,
        personal_estado,
        fk_usuario_id,
        fk_persona_id,
        fk_estacion_id,
        personal_contrasenia,
        personal_cambiar_pass,
        personal_notificar_acceso_exitoso,
        personal_notificar_acceso_fallido,
        personal_notificar_cambios_perfil,
        personal_notificar_permisos,
        personal_notificar_eventos,
        personal_correo_institucional,
        biometrico_id,
        fk_jornada_id
    FROM tthh.tb_personal
    $$
) AS t (
    personal_id integer,
    personal_registro timestamp,
    personal_estado text,
    fk_usuario_id integer,
    fk_persona_id integer,
    fk_estacion_id integer,
    personal_contrasenia text,
    personal_cambiar_pass text,
    personal_notificar_acceso_exitoso boolean,
    personal_notificar_acceso_fallido boolean,
    personal_notificar_cambios_perfil boolean,
    personal_notificar_permisos boolean,
    personal_notificar_eventos boolean,
    personal_correo_institucional text,
    biometrico_id integer,
    fk_jornada_id integer
)
ON CONFLICT DO NOTHING;

PERFORM setval(pg_get_serial_sequence('tthh.tb_personal', 'personal_id'), (SELECT MAX(personal_id) FROM tthh.tb_personal));

INSERT INTO tthh.tb_puestos (
    puesto_id,
    puesto_registro,
    puesto_estado,
    fk_usuario_id,
    puesto_departamento,
    puesto_nombre,
    fk_direccion_id,
    puesto_remuneracion,
    puesto_direccion,
    puesto_grado,
    puesto_modalidad,
    puesto_fecha_creacion,
    puesto_baselegal,
    puesto_partida,
    fk_grupo_id
)
SELECT 
    puesto_id,
    puesto_registro,
    puesto_estado,
    fk_usuario_id,
    puesto_departamento,
    puesto_nombre,
    fk_direccion_id,
    puesto_remuneracion,
    puesto_direccion,
    puesto_grado,
    puesto_modalidad,
    puesto_fecha_creacion,
    puesto_baselegal,
    puesto_partida,
    fk_grupo_id
FROM dblink('legacy',
    $$
    SELECT 
        puesto_id,
        puesto_registro,
        puesto_estado,
        fk_usuario_id,
        puesto_departamento,
        puesto_nombre,
        fk_direccion_id,
        puesto_remuneracion,
        puesto_direccion,
        puesto_grado,
        puesto_modalidad,
        puesto_fecha_creacion,
        puesto_baselegal,
        puesto_partida,
        fk_grupo_id
    FROM tthh.tb_puestos
    $$
) AS t (
    puesto_id integer,
    puesto_registro timestamp,
    puesto_estado text,
    fk_usuario_id integer,
    puesto_departamento text,
    puesto_nombre text,
    fk_direccion_id integer,
    puesto_remuneracion numeric(10,2),
    puesto_direccion text,
    puesto_grado integer,
    puesto_modalidad text,
    puesto_fecha_creacion date,
    puesto_baselegal text,
    puesto_partida text,
    fk_grupo_id integer
)
ON CONFLICT DO NOTHING;

PERFORM setval(pg_get_serial_sequence('tthh.tb_puestos', 'puesto_id'), (SELECT MAX(puesto_id) FROM tthh.tb_puestos));

INSERT INTO tthh.tb_personal_puestos (
    ppersonal_id,
    ppersonal_registro,
    ppersonal_estado,
    fk_usuario_id,
    fk_personal_id,
    fk_puesto_id,
    personal_definicion,
    personal_contrato,
    personal_fecha_ingreso,
    personal_fecha_salida,
    personal_fecha_registro,
    personal_motivo_salida,
    personal_observacion,
    personal_baselegal,
    personal_regimen_laboral
)
SELECT 
    ppersonal_id,
    ppersonal_registro,
    ppersonal_estado,
    fk_usuario_id,
    fk_personal_id,
    fk_puesto_id,
    personal_definicion,
    personal_contrato,
    personal_fecha_ingreso,
    personal_fecha_salida,
    personal_fecha_registro,
    personal_motivo_salida,
    personal_observacion,
    personal_baselegal,
    personal_regimen_laboral
FROM dblink('legacy',
    $$
    SELECT 
        ppersonal_id,
        ppersonal_registro,
        ppersonal_estado,
        fk_usuario_id,
        fk_personal_id,
        fk_puesto_id,
        personal_definicion,
        personal_contrato,
        personal_fecha_ingreso,
        personal_fecha_salida,
        personal_fecha_registro,
        personal_motivo_salida,
        personal_observacion,
        personal_baselegal,
        personal_regimen_laboral
    FROM tthh.tb_personal_puestos
    $$
) AS t (
    ppersonal_id integer,
    ppersonal_registro timestamp,
    ppersonal_estado text,
    fk_usuario_id integer,
    fk_personal_id integer,
    fk_puesto_id integer,
    personal_definicion text,
    personal_contrato text,
    personal_fecha_ingreso date,
    personal_fecha_salida date,
    personal_fecha_registro date,
    personal_motivo_salida text,
    personal_observacion text,
    personal_baselegal text,
    personal_regimen_laboral text
)
ON CONFLICT DO NOTHING;

PERFORM setval(pg_get_serial_sequence('tthh.tb_personal_puestos', 'ppersonal_id'), (SELECT MAX(ppersonal_id) FROM tthh.tb_personal_puestos));

-- MODO RÉPLICA (variable replicar_personal = true en script-3.sql): personas, personal, puestos y asignaciones quedan IGUAL
-- al sistema anterior, como cuando script-2.sql borraba y volvía a importar esas tablas, pero sin borrar nada:
--   1. cada fila con el id del sistema anterior se sobrescribe con sus valores (corrige lo importado con el script.sql
--      anterior, que no copiaba persona_id ni personal_id y dejaba el personal apuntando a otras personas);
--   2. las fichas de personal que no existen en el sistema anterior y repiten la cédula de una que sí existe (copias del
--      script.sql anterior) quedan en estado DUPLICADO, con sus asignaciones: no aparecen en ningún selector.
IF replicar_personal THEN
    UPDATE resources.tb_personas n
       SET persona_tipo_doc = t.persona_tipo_doc,
           persona_doc_identidad = t.persona_doc_identidad,
           persona_nombres = t.persona_nombres,
           persona_apellidos = t.persona_apellidos,
           persona_sexo = t.persona_sexo,
           persona_imagen = t.persona_imagen,
           persona_direccion = t.persona_direccion,
           persona_telefono = t.persona_telefono,
           persona_correo = t.persona_correo,
           persona_fingreso = t.persona_fingreso,
           fk_usuario_id = t.fk_usuario_id,
           persona_fnacimiento = t.persona_fnacimiento,
           persona_nacionalidad = t.persona_nacionalidad,
           persona_celular = t.persona_celular,
           persona_estadocivil = t.persona_estadocivil,
           persona_tiposangre = t.persona_tiposangre,
           fk_parroquia_id = t.fk_parroquia_id,
           persona_estatura = t.persona_estatura,
           persona_peso = t.persona_peso,
           persona_acerca = t.persona_acerca,
           persona_destrezas = t.persona_destrezas,
           persona_alergias = t.persona_alergias,
           persona_discapacidad = t.persona_discapacidad,
           persona_lugarnacimiento = t.persona_lugarnacimiento,
           persona_etnia = t.persona_etnia,
           persona_senialesparticulares = t.persona_senialesparticulares,
           fk_conyugeue_id = t.fk_conyugeue_id,
           persona_principal = t.persona_principal,
           persona_secundaria = t.persona_secundaria,
           persona_no_casa = t.persona_no_casa,
           persona_referencia = t.persona_referencia,
           persona_barrio_ciudadela = t.persona_barrio_ciudadela,
           persona_barrio_sector = t.persona_barrio_sector,
           persona_titulo = t.persona_titulo,
           persona_anexo_cedula = t.persona_anexo_cedula,
           persona_anexo_votacion = t.persona_anexo_votacion,
           persona_cemergencia_nombre = t.persona_cemergencia_nombre,
           persona_cemergencia_parentesco = t.persona_cemergencia_parentesco,
           persona_cemergencia_direccion = t.persona_cemergencia_direccion,
           persona_cemergencia_telefono = t.persona_cemergencia_telefono,
           persona_discapacidad_tiene = t.persona_discapacidad_tiene,
           persona_discapacidad_tipo = t.persona_discapacidad_tipo,
           persona_discapacidad_porcentaje = t.persona_discapacidad_porcentaje,
           persona_discapacidad_conadis = t.persona_discapacidad_conadis,
           persona_discapacidad_conadis_numero = t.persona_discapacidad_conadis_numero,
           persona_enfermedad_cronica = t.persona_enfermedad_cronica,
           persona_enfermedad_cronica_describa = t.persona_enfermedad_cronica_describa
      FROM dblink('legacy', $$
        SELECT
        persona_id,
        persona_tipo_doc,
        persona_doc_identidad,
        persona_nombres,
        persona_apellidos,
        persona_sexo,
        persona_imagen,
        persona_direccion,
        persona_telefono,
        persona_correo,
        persona_fingreso,
        fk_usuario_id,
        persona_fnacimiento,
        persona_nacionalidad,
        persona_celular,
        persona_estadocivil,
        persona_tiposangre,
        fk_parroquia_id,
        persona_estatura,
        persona_peso,
        persona_acerca,
        persona_destrezas,
        persona_alergias,
        persona_discapacidad,
        persona_lugarnacimiento,
        persona_etnia,
        persona_senialesparticulares,
        fk_conyugeue_id,
        persona_principal,
        persona_secundaria,
        persona_no_casa,
        persona_referencia,
        persona_barrio_ciudadela,
        persona_barrio_sector,
        persona_titulo,
        persona_anexo_cedula,
        persona_anexo_votacion,
        persona_cemergencia_nombre,
        persona_cemergencia_parentesco,
        persona_cemergencia_direccion,
        persona_cemergencia_telefono,
        persona_discapacidad_tiene,
        persona_discapacidad_tipo,
        persona_discapacidad_porcentaje,
        persona_discapacidad_conadis,
        persona_discapacidad_conadis_numero,
        persona_enfermedad_cronica,
        persona_enfermedad_cronica_describa
        FROM resources.tb_personas
      $$) AS t (
        persona_id integer,
    persona_tipo_doc text,
    persona_doc_identidad text,
    persona_nombres text,
    persona_apellidos text,
    persona_sexo text,
    persona_imagen text,
    persona_direccion text,
    persona_telefono text,
    persona_correo text,
    persona_fingreso timestamp,
    fk_usuario_id integer,
    persona_fnacimiento date,
    persona_nacionalidad text,
    persona_celular text,
    persona_estadocivil text,
    persona_tiposangre text,
    fk_parroquia_id integer,
    persona_estatura text,
    persona_peso text,
    persona_acerca text,
    persona_destrezas text,
    persona_alergias text,
    persona_discapacidad text,
    persona_lugarnacimiento text,
    persona_etnia text,
    persona_senialesparticulares text,
    fk_conyugeue_id integer,
    persona_principal text,
    persona_secundaria text,
    persona_no_casa text,
    persona_referencia text,
    persona_barrio_ciudadela text,
    persona_barrio_sector text,
    persona_titulo text,
    persona_anexo_cedula text,
    persona_anexo_votacion text,
    persona_cemergencia_nombre text,
    persona_cemergencia_parentesco text,
    persona_cemergencia_direccion text,
    persona_cemergencia_telefono text,
    persona_discapacidad_tiene text,
    persona_discapacidad_tipo text,
    persona_discapacidad_porcentaje text,
    persona_discapacidad_conadis text,
    persona_discapacidad_conadis_numero text,
    persona_enfermedad_cronica text,
    persona_enfermedad_cronica_describa text
      )
     WHERE n.persona_id = t.persona_id
       AND ROW(n.persona_tipo_doc, n.persona_doc_identidad, n.persona_nombres, n.persona_apellidos, n.persona_sexo, n.persona_imagen, n.persona_direccion, n.persona_telefono, n.persona_correo, n.persona_fingreso, n.fk_usuario_id, n.persona_fnacimiento, n.persona_nacionalidad, n.persona_celular, n.persona_estadocivil, n.persona_tiposangre, n.fk_parroquia_id, n.persona_estatura, n.persona_peso, n.persona_acerca, n.persona_destrezas, n.persona_alergias, n.persona_discapacidad, n.persona_lugarnacimiento, n.persona_etnia, n.persona_senialesparticulares, n.fk_conyugeue_id, n.persona_principal, n.persona_secundaria, n.persona_no_casa, n.persona_referencia, n.persona_barrio_ciudadela, n.persona_barrio_sector, n.persona_titulo, n.persona_anexo_cedula, n.persona_anexo_votacion, n.persona_cemergencia_nombre, n.persona_cemergencia_parentesco, n.persona_cemergencia_direccion, n.persona_cemergencia_telefono, n.persona_discapacidad_tiene, n.persona_discapacidad_tipo, n.persona_discapacidad_porcentaje, n.persona_discapacidad_conadis, n.persona_discapacidad_conadis_numero, n.persona_enfermedad_cronica, n.persona_enfermedad_cronica_describa) IS DISTINCT FROM ROW(t.persona_tipo_doc, t.persona_doc_identidad, t.persona_nombres, t.persona_apellidos, t.persona_sexo, t.persona_imagen, t.persona_direccion, t.persona_telefono, t.persona_correo, t.persona_fingreso, t.fk_usuario_id, t.persona_fnacimiento, t.persona_nacionalidad, t.persona_celular, t.persona_estadocivil, t.persona_tiposangre, t.fk_parroquia_id, t.persona_estatura, t.persona_peso, t.persona_acerca, t.persona_destrezas, t.persona_alergias, t.persona_discapacidad, t.persona_lugarnacimiento, t.persona_etnia, t.persona_senialesparticulares, t.fk_conyugeue_id, t.persona_principal, t.persona_secundaria, t.persona_no_casa, t.persona_referencia, t.persona_barrio_ciudadela, t.persona_barrio_sector, t.persona_titulo, t.persona_anexo_cedula, t.persona_anexo_votacion, t.persona_cemergencia_nombre, t.persona_cemergencia_parentesco, t.persona_cemergencia_direccion, t.persona_cemergencia_telefono, t.persona_discapacidad_tiene, t.persona_discapacidad_tipo, t.persona_discapacidad_porcentaje, t.persona_discapacidad_conadis, t.persona_discapacidad_conadis_numero, t.persona_enfermedad_cronica, t.persona_enfermedad_cronica_describa);
    GET DIAGNOSTICS filas = ROW_COUNT;
    RAISE NOTICE 'Réplica: Personas corregidas con los valores del sistema anterior: %', filas;

    UPDATE tthh.tb_personal n
       SET personal_registro = t.personal_registro,
           personal_estado = t.personal_estado,
           fk_usuario_id = t.fk_usuario_id,
           fk_persona_id = t.fk_persona_id,
           fk_estacion_id = t.fk_estacion_id,
           personal_contrasenia = t.personal_contrasenia,
           personal_cambiar_pass = t.personal_cambiar_pass,
           personal_notificar_acceso_exitoso = t.personal_notificar_acceso_exitoso,
           personal_notificar_acceso_fallido = t.personal_notificar_acceso_fallido,
           personal_notificar_cambios_perfil = t.personal_notificar_cambios_perfil,
           personal_notificar_permisos = t.personal_notificar_permisos,
           personal_notificar_eventos = t.personal_notificar_eventos,
           personal_correo_institucional = t.personal_correo_institucional,
           biometrico_id = t.biometrico_id,
           fk_jornada_id = t.fk_jornada_id
      FROM dblink('legacy', $$
        SELECT
        personal_id,
        personal_registro,
        personal_estado,
        fk_usuario_id,
        fk_persona_id,
        fk_estacion_id,
        personal_contrasenia,
        personal_cambiar_pass,
        personal_notificar_acceso_exitoso,
        personal_notificar_acceso_fallido,
        personal_notificar_cambios_perfil,
        personal_notificar_permisos,
        personal_notificar_eventos,
        personal_correo_institucional,
        biometrico_id,
        fk_jornada_id
        FROM tthh.tb_personal
      $$) AS t (
        personal_id integer,
    personal_registro timestamp,
    personal_estado text,
    fk_usuario_id integer,
    fk_persona_id integer,
    fk_estacion_id integer,
    personal_contrasenia text,
    personal_cambiar_pass text,
    personal_notificar_acceso_exitoso boolean,
    personal_notificar_acceso_fallido boolean,
    personal_notificar_cambios_perfil boolean,
    personal_notificar_permisos boolean,
    personal_notificar_eventos boolean,
    personal_correo_institucional text,
    biometrico_id integer,
    fk_jornada_id integer
      )
     WHERE n.personal_id = t.personal_id
       AND ROW(n.personal_registro, n.personal_estado, n.fk_usuario_id, n.fk_persona_id, n.fk_estacion_id, n.personal_contrasenia, n.personal_cambiar_pass, n.personal_notificar_acceso_exitoso, n.personal_notificar_acceso_fallido, n.personal_notificar_cambios_perfil, n.personal_notificar_permisos, n.personal_notificar_eventos, n.personal_correo_institucional, n.biometrico_id, n.fk_jornada_id) IS DISTINCT FROM ROW(t.personal_registro, t.personal_estado, t.fk_usuario_id, t.fk_persona_id, t.fk_estacion_id, t.personal_contrasenia, t.personal_cambiar_pass, t.personal_notificar_acceso_exitoso, t.personal_notificar_acceso_fallido, t.personal_notificar_cambios_perfil, t.personal_notificar_permisos, t.personal_notificar_eventos, t.personal_correo_institucional, t.biometrico_id, t.fk_jornada_id);
    GET DIAGNOSTICS filas = ROW_COUNT;
    RAISE NOTICE 'Réplica: Fichas de personal corregidas con los valores del sistema anterior: %', filas;

    UPDATE tthh.tb_puestos n
       SET puesto_registro = t.puesto_registro,
           puesto_estado = t.puesto_estado,
           fk_usuario_id = t.fk_usuario_id,
           puesto_departamento = t.puesto_departamento,
           puesto_nombre = t.puesto_nombre,
           fk_direccion_id = t.fk_direccion_id,
           puesto_remuneracion = t.puesto_remuneracion,
           puesto_direccion = t.puesto_direccion,
           puesto_grado = t.puesto_grado,
           puesto_modalidad = t.puesto_modalidad,
           puesto_fecha_creacion = t.puesto_fecha_creacion,
           puesto_baselegal = t.puesto_baselegal,
           puesto_partida = t.puesto_partida,
           fk_grupo_id = t.fk_grupo_id
      FROM dblink('legacy', $$
        SELECT
        puesto_id,
        puesto_registro,
        puesto_estado,
        fk_usuario_id,
        puesto_departamento,
        puesto_nombre,
        fk_direccion_id,
        puesto_remuneracion,
        puesto_direccion,
        puesto_grado,
        puesto_modalidad,
        puesto_fecha_creacion,
        puesto_baselegal,
        puesto_partida,
        fk_grupo_id
        FROM tthh.tb_puestos
      $$) AS t (
        puesto_id integer,
    puesto_registro timestamp,
    puesto_estado text,
    fk_usuario_id integer,
    puesto_departamento text,
    puesto_nombre text,
    fk_direccion_id integer,
    puesto_remuneracion numeric(10,2),
    puesto_direccion text,
    puesto_grado integer,
    puesto_modalidad text,
    puesto_fecha_creacion date,
    puesto_baselegal text,
    puesto_partida text,
    fk_grupo_id integer
      )
     WHERE n.puesto_id = t.puesto_id
       AND ROW(n.puesto_registro, n.puesto_estado, n.fk_usuario_id, n.puesto_departamento, n.puesto_nombre, n.fk_direccion_id, n.puesto_remuneracion, n.puesto_direccion, n.puesto_grado, n.puesto_modalidad, n.puesto_fecha_creacion, n.puesto_baselegal, n.puesto_partida, n.fk_grupo_id) IS DISTINCT FROM ROW(t.puesto_registro, t.puesto_estado, t.fk_usuario_id, t.puesto_departamento, t.puesto_nombre, t.fk_direccion_id, t.puesto_remuneracion, t.puesto_direccion, t.puesto_grado, t.puesto_modalidad, t.puesto_fecha_creacion, t.puesto_baselegal, t.puesto_partida, t.fk_grupo_id);
    GET DIAGNOSTICS filas = ROW_COUNT;
    RAISE NOTICE 'Réplica: Puestos corregidas con los valores del sistema anterior: %', filas;

    UPDATE tthh.tb_personal_puestos n
       SET ppersonal_registro = t.ppersonal_registro,
           ppersonal_estado = t.ppersonal_estado,
           fk_usuario_id = t.fk_usuario_id,
           fk_personal_id = t.fk_personal_id,
           fk_puesto_id = t.fk_puesto_id,
           personal_definicion = t.personal_definicion,
           personal_contrato = t.personal_contrato,
           personal_fecha_ingreso = t.personal_fecha_ingreso,
           personal_fecha_salida = t.personal_fecha_salida,
           personal_fecha_registro = t.personal_fecha_registro,
           personal_motivo_salida = t.personal_motivo_salida,
           personal_observacion = t.personal_observacion,
           personal_baselegal = t.personal_baselegal,
           personal_regimen_laboral = t.personal_regimen_laboral
      FROM dblink('legacy', $$
        SELECT
        ppersonal_id,
        ppersonal_registro,
        ppersonal_estado,
        fk_usuario_id,
        fk_personal_id,
        fk_puesto_id,
        personal_definicion,
        personal_contrato,
        personal_fecha_ingreso,
        personal_fecha_salida,
        personal_fecha_registro,
        personal_motivo_salida,
        personal_observacion,
        personal_baselegal,
        personal_regimen_laboral
        FROM tthh.tb_personal_puestos
      $$) AS t (
        ppersonal_id integer,
    ppersonal_registro timestamp,
    ppersonal_estado text,
    fk_usuario_id integer,
    fk_personal_id integer,
    fk_puesto_id integer,
    personal_definicion text,
    personal_contrato text,
    personal_fecha_ingreso date,
    personal_fecha_salida date,
    personal_fecha_registro date,
    personal_motivo_salida text,
    personal_observacion text,
    personal_baselegal text,
    personal_regimen_laboral text
      )
     WHERE n.ppersonal_id = t.ppersonal_id
       AND ROW(n.ppersonal_registro, n.ppersonal_estado, n.fk_usuario_id, n.fk_personal_id, n.fk_puesto_id, n.personal_definicion, n.personal_contrato, n.personal_fecha_ingreso, n.personal_fecha_salida, n.personal_fecha_registro, n.personal_motivo_salida, n.personal_observacion, n.personal_baselegal, n.personal_regimen_laboral) IS DISTINCT FROM ROW(t.ppersonal_registro, t.ppersonal_estado, t.fk_usuario_id, t.fk_personal_id, t.fk_puesto_id, t.personal_definicion, t.personal_contrato, t.personal_fecha_ingreso, t.personal_fecha_salida, t.personal_fecha_registro, t.personal_motivo_salida, t.personal_observacion, t.personal_baselegal, t.personal_regimen_laboral);
    GET DIAGNOSTICS filas = ROW_COUNT;
    RAISE NOTICE 'Réplica: Asignaciones de puesto corregidas con los valores del sistema anterior: %', filas;

    -- Copias: fichas que no están en el sistema anterior y cuya cédula ya tiene una ficha que sí está
    CREATE TEMP TABLE IF NOT EXISTS tmp_replica_personal_ids (personal_id integer PRIMARY KEY) ON COMMIT DROP;
    INSERT INTO tmp_replica_personal_ids
    SELECT personal_id FROM dblink('legacy', $$ SELECT personal_id FROM tthh.tb_personal $$) AS t (personal_id integer) ON CONFLICT DO NOTHING;
    UPDATE tthh.tb_personal n SET personal_estado = 'DUPLICADO'
      FROM resources.tb_personas pe
     WHERE pe.persona_id = n.fk_persona_id AND COALESCE(n.personal_estado, '') <> 'DUPLICADO'
       AND NOT EXISTS (SELECT 1 FROM tmp_replica_personal_ids x WHERE x.personal_id = n.personal_id)
       AND EXISTS (SELECT 1 FROM tthh.tb_personal o JOIN resources.tb_personas po ON po.persona_id = o.fk_persona_id
                     JOIN tmp_replica_personal_ids x ON x.personal_id = o.personal_id
                    WHERE o.personal_id <> n.personal_id AND upper(trim(po.persona_doc_identidad)) = upper(trim(pe.persona_doc_identidad)));
    GET DIAGNOSTICS filas = ROW_COUNT;
    UPDATE tthh.tb_personal_puestos pp SET ppersonal_estado = 'DUPLICADO'
      FROM tthh.tb_personal n
     WHERE n.personal_id = pp.fk_personal_id AND n.personal_estado = 'DUPLICADO' AND COALESCE(pp.ppersonal_estado, '') <> 'DUPLICADO';
    RAISE NOTICE 'Réplica: fichas de personal copiadas por el script anterior, marcadas DUPLICADO (no salen en los selectores): %', filas;
END IF;

-- Estados del personal al día con el sistema anterior: lo ya importado no se repite (ON CONFLICT DO NOTHING), así que
-- quien salió o cambió de puesto después de la primera importación seguía EN FUNCIONES. Solo se actualiza la fila que es
-- la misma en ambas bases (mismo id y misma persona / mismo funcionario); no se borra nada.
UPDATE tthh.tb_personal n
   SET personal_estado = t.personal_estado
  FROM dblink('legacy', $$ SELECT personal_id, fk_persona_id, personal_estado FROM tthh.tb_personal $$)
       AS t (personal_id integer, fk_persona_id integer, personal_estado text)
 WHERE n.personal_id = t.personal_id AND n.fk_persona_id = t.fk_persona_id
   AND n.personal_estado IS DISTINCT FROM t.personal_estado;

UPDATE tthh.tb_puestos n
   SET puesto_estado = t.puesto_estado
  FROM dblink('legacy', $$ SELECT puesto_id, puesto_nombre, puesto_estado FROM tthh.tb_puestos $$)
       AS t (puesto_id integer, puesto_nombre text, puesto_estado text)
 WHERE n.puesto_id = t.puesto_id AND upper(trim(n.puesto_nombre)) = upper(trim(t.puesto_nombre))
   AND n.puesto_estado IS DISTINCT FROM t.puesto_estado;

UPDATE tthh.tb_personal_puestos n
   SET ppersonal_estado = t.ppersonal_estado, personal_fecha_salida = t.personal_fecha_salida,
       personal_motivo_salida = t.personal_motivo_salida
  FROM dblink('legacy', $$ SELECT ppersonal_id, fk_personal_id, fk_puesto_id, ppersonal_estado, personal_fecha_salida, personal_motivo_salida
                             FROM tthh.tb_personal_puestos $$)
       AS t (ppersonal_id integer, fk_personal_id integer, fk_puesto_id integer, ppersonal_estado text, personal_fecha_salida date,
             personal_motivo_salida text)
 WHERE n.ppersonal_id = t.ppersonal_id AND n.fk_personal_id = t.fk_personal_id AND n.fk_puesto_id = t.fk_puesto_id
   AND (n.ppersonal_estado, n.personal_fecha_salida, n.personal_motivo_salida)
       IS DISTINCT FROM (t.ppersonal_estado, t.personal_fecha_salida, t.personal_motivo_salida);

-- Filas con el mismo id pero otra persona (la base nueva ya tenía datos propios, p. ej. importados con el script.sql anterior,
-- que no copiaba persona_id): no se tocan; se avisan. Revisar con herramientas/diagnostico-importacion-personal.sql
RAISE NOTICE 'Personas: con el mismo id y otra cédula que en db_cbsd: %.',
    (SELECT count(*) FROM resources.tb_personas n
       JOIN dblink('legacy', $$ SELECT persona_id, persona_doc_identidad FROM resources.tb_personas $$) AS t (persona_id integer, cedula text)
         ON t.persona_id = n.persona_id AND upper(trim(t.cedula)) IS DISTINCT FROM upper(trim(n.persona_doc_identidad)));
RAISE NOTICE 'Personal: fichas con el mismo id y otra persona que en db_cbsd: %; asignaciones de puesto con el mismo id y otro funcionario o puesto: %.',
    (SELECT count(*) FROM tthh.tb_personal n
       JOIN dblink('legacy', $$ SELECT personal_id, fk_persona_id FROM tthh.tb_personal $$) AS t (personal_id integer, fk_persona_id integer)
         ON t.personal_id = n.personal_id AND t.fk_persona_id IS DISTINCT FROM n.fk_persona_id),
    (SELECT count(*) FROM tthh.tb_personal_puestos n
       JOIN dblink('legacy', $$ SELECT ppersonal_id, fk_personal_id, fk_puesto_id FROM tthh.tb_personal_puestos $$)
            AS t (ppersonal_id integer, fk_personal_id integer, fk_puesto_id integer)
         ON t.ppersonal_id = n.ppersonal_id AND (t.fk_personal_id, t.fk_puesto_id) IS DISTINCT FROM (n.fk_personal_id, n.fk_puesto_id));

INSERT INTO tthh.tb_conductores (
    conductor_id,
    conductor_registro,
    conductor_estado,
    fk_usuario_id,
    fk_personal_id,
    fk_licencia_id,
    conductor_licencia_emision,
    conductor_licencia_validez,
    conductor_pdf
)
SELECT 
    conductor_id,
    conductor_registro,
    conductor_estado,
    fk_usuario_id,
    fk_personal_id,
    fk_licencia_id,
    conductor_licencia_emision,
    conductor_licencia_validez,
    conductor_pdf
FROM dblink('legacy',
    $$
    SELECT 
        conductor_id,
        conductor_registro,
        conductor_estado,
        fk_usuario_id,
        fk_personal_id,
        fk_licencia_id,
        conductor_licencia_emision,
        conductor_licencia_validez,
        conductor_pdf
    FROM tthh.tb_conductores
    $$
) AS t (
    conductor_id integer,
    conductor_registro timestamp,
    conductor_estado text,
    fk_usuario_id integer,
    fk_personal_id integer,
    fk_licencia_id integer,
    conductor_licencia_emision date,
    conductor_licencia_validez date,
    conductor_pdf text
)
ON CONFLICT DO NOTHING;

PERFORM setval(pg_get_serial_sequence('tthh.tb_conductores', 'conductor_id'), (SELECT MAX(conductor_id) FROM tthh.tb_conductores));

INSERT INTO operaciones.tb_pelotones (
    peloton_id,
    peloton_registro,
    peloton_estado,
    fk_usuario_id,
    fk_estacion_id,
    peloton_nombre
)
SELECT 
    peloton_id,
    peloton_registro,
    peloton_estado,
    fk_usuario_id,
    fk_estacion_id,
    peloton_nombre
FROM dblink('legacy',
    $$
    SELECT 
        peloton_id,
        peloton_registro,
        peloton_estado,
        fk_usuario_id,
        fk_estacion_id,
        peloton_nombre
    FROM tthh.tb_pelotones
    $$
) AS t (
    peloton_id integer,
    peloton_registro timestamp,
    peloton_estado text,
    fk_usuario_id integer,
    fk_estacion_id integer,
    peloton_nombre text
)
ON CONFLICT DO NOTHING;

PERFORM setval(pg_get_serial_sequence('operaciones.tb_pelotones', 'peloton_id'), (SELECT MAX(peloton_id) FROM operaciones.tb_pelotones));

INSERT INTO resources.countries (
    country_id,
    country_sortname,
    country_name,
    country_nombre,
    country_gentilicio,
    country_iso3
)
SELECT 
    country_id,
    country_sortname,
    country_name,
    country_nombre,
    country_gentilicio,
    country_iso3
FROM dblink('legacy',
    $$
    SELECT 
        country_id,
        country_sortname,
        country_name,
        country_nombre,
        country_gentilicio,
        country_iso3
    FROM resources.countries
    $$
) AS t (
    country_id integer,
    country_sortname character varying(3),
    country_name text,
    country_nombre text,
    country_gentilicio text,
    country_iso3 text
)
ON CONFLICT DO NOTHING;

PERFORM setval(
    pg_get_serial_sequence('resources.countries', 'country_id'),
    (SELECT MAX(country_id) FROM resources.countries)
);

INSERT INTO resources.states (
    state_id,
    state_name,
    fk_country_id
)
SELECT 
    state_id,
    state_name,
    fk_country_id
FROM dblink('legacy',
    $$
    SELECT 
        state_id,
        state_name,
        fk_country_id
    FROM resources.states
    $$
) AS t (
    state_id integer,
    state_name text,
    fk_country_id integer
)
ON CONFLICT DO NOTHING;

PERFORM setval(
    pg_get_serial_sequence('resources.states', 'state_id'),
    (SELECT MAX(state_id) FROM resources.states)
);

INSERT INTO resources.towns (
    town_id,
    town_name,
    fk_state_id
)
SELECT 
    town_id,
    town_name,
    fk_state_id
FROM dblink('legacy',
    $$
    SELECT 
        town_id,
        town_name,
        fk_state_id
    FROM resources.towns
    $$
) AS t (
    town_id integer,
    town_name text,
    fk_state_id integer
)
ON CONFLICT DO NOTHING;

PERFORM setval(
    pg_get_serial_sequence('resources.towns', 'town_id'),
    (SELECT MAX(town_id) FROM resources.towns)
);

INSERT INTO resources.parishes (
    parish_id,
    parish_name,
    fk_town_id
)
SELECT 
    parish_id,
    parish_name,
    fk_town_id
FROM dblink('legacy',
    $$
    SELECT 
        parish_id,
        parish_name,
        fk_town_id
    FROM resources.parishes
    $$
) AS t (
    parish_id integer,
    parish_name text,
    fk_town_id integer
)
ON CONFLICT DO NOTHING;

PERFORM setval(
    pg_get_serial_sequence('resources.parishes', 'parish_id'),
    (SELECT MAX(parish_id) FROM resources.parishes)
);

INSERT INTO resources.cie (
    cie_id,
    cie_codigo,
    cie_simbolo,
    cie_descripcion,
    cie_sexo,
    cie_limite_inferior,
    cie_limite_superior,
    cie_no_afeccion,
    cie_observacion
)
SELECT
    cie_id,
    cie_codigo,
    cie_simbolo,
    cie_descripcion,
    cie_sexo,
    cie_limite_inferior,
    cie_limite_superior,
    cie_no_afeccion,
    cie_observacion
FROM dblink('legacy',
    $$
    SELECT
        cie_id,
        cie_codigo,
        cie_simbolo,
        cie_descripcion,
        cie_sexo,
        cie_limite_inferior,
        cie_limite_superior,
        cie_no_afeccion,
        cie_observacion
    FROM resources.cie
    $$
) AS t (
    cie_id integer,
    cie_codigo text,
    cie_simbolo text,
    cie_descripcion text,
    cie_sexo text,
    cie_limite_inferior text,
    cie_limite_superior text,
    cie_no_afeccion text,
    cie_observacion text
)
ON CONFLICT DO NOTHING;

PERFORM setval(
    pg_get_serial_sequence('resources.cie', 'cie_id'),
    (SELECT MAX(cie_id) FROM resources.cie)
);

-- Órdenes de trabajo (lavado de vehículos): se copian con su número; la unidad (logistica.tb_unidades) pasa a su vehículo
-- y la estación queda como texto. Quien emitió, el director y el operador se dejan vacíos si no existen en la base nueva
-- (salvo quien emitió, obligatorio: esa orden se omite). Estados: lo que diga ANUL... -> ANULADA; lo demás -> EMITIDA.
INSERT INTO logistica.tb_ordenestrabajo (
    orden_id, orden_registro, orden_estado, fk_usuario_id, fk_vehiculo_id, orden_estacion, operador_id, director_administrativo,
    tecnico_servicios, tecnico_puesto, orden_codigo, orden_serie, orden_anio, orden_tipo, orden_destino, orden_fecha_emision,
    orden_fecha_validez, orden_fecha_utilizacion, orden_observaciones
)
SELECT t.orden_id, t.orden_registro, t.orden_estado, t.fk_usuario_id, t.fk_vehiculo_id, t.orden_estacion,
       CASE WHEN EXISTS (SELECT 1 FROM tthh.tb_conductores c WHERE c.conductor_id = t.operador_id) THEN t.operador_id END,
       CASE WHEN EXISTS (SELECT 1 FROM tthh.tb_personal_puestos x WHERE x.ppersonal_id = t.director_administrativo) THEN t.director_administrativo END,
       t.tecnico_servicios, t.tecnico_puesto, t.orden_codigo, t.orden_serie, t.orden_anio, t.orden_tipo, t.orden_destino, t.orden_fecha_emision,
       t.orden_fecha_validez, t.orden_fecha_utilizacion, t.orden_observaciones
FROM dblink('legacy', $$
    SELECT o.orden_id, o.orden_registro,
           CASE WHEN upper(COALESCE(o.orden_estado, '')) LIKE '%ANUL%' THEN 'ANULADA' ELSE 'EMITIDA' END,
           o.fk_usuario_id, u.fk_vehiculo_id,
           -- el nombre de la estación sin depender de las columnas exactas de la tabla anterior
           NULLIF(trim(to_jsonb(e) ->> 'estacion_nombre'), ''),
           o.operador_id, o.director_administrativo, o.tecnico_servicios, o.tecnico_puesto, o.orden_codigo, COALESCE(o.orden_serie, 0),
           date_part('year', COALESCE(o.orden_fecha_emision, o.orden_registro))::int,
           COALESCE(NULLIF(trim(o.orden_tipo), ''), 'LAVADA COMPLETA'), o.orden_destino, COALESCE(o.orden_fecha_emision, o.orden_registro),
           COALESCE(o.orden_fecha_validez, COALESCE(o.orden_fecha_emision, o.orden_registro)::date), o.orden_fecha_utilizacion, o.orden_observaciones
      FROM logistica.tb_ordenestrabajo o
      JOIN logistica.tb_unidades u ON u.unidad_id = o.fk_unidad_id
      LEFT JOIN tthh.tb_estaciones e ON e.estacion_id = o.fk_estacion_id
$$) AS t (
    orden_id integer, orden_registro timestamp, orden_estado text, fk_usuario_id integer, fk_vehiculo_id integer, orden_estacion text,
    operador_id integer, director_administrativo integer, tecnico_servicios integer, tecnico_puesto text, orden_codigo text, orden_serie integer,
    orden_anio integer, orden_tipo text, orden_destino text, orden_fecha_emision timestamp, orden_fecha_validez date, orden_fecha_utilizacion date,
    orden_observaciones text
)
WHERE EXISTS (SELECT 1 FROM administrativo.tb_vehiculos v WHERE v.vehiculo_id = t.fk_vehiculo_id)
  AND EXISTS (SELECT 1 FROM admin.tb_usuarios x WHERE x.usuario_id = t.fk_usuario_id)
  AND EXISTS (SELECT 1 FROM tthh.tb_personal_puestos x WHERE x.ppersonal_id = t.tecnico_servicios)
ON CONFLICT DO NOTHING;

PERFORM setval(pg_get_serial_sequence('logistica.tb_ordenestrabajo', 'orden_id'), (SELECT MAX(orden_id) FROM logistica.tb_ordenestrabajo));

-- Insumos APH del sistema anterior -> catálogo de productos del inventario (sin existencias: el saldo inicial se carga con un conteo).
-- No traen tipo ni control de lote: se revisan en Inventario > Productos antes del primer ingreso.
INSERT INTO inventario.tb_productos (producto_codigo, producto_nombre, producto_presentacion, producto_concentracion, producto_categoria, producto_estado)
SELECT DISTINCT ON (upper(trim(t.codigo))) upper(trim(t.codigo)), upper(trim(t.nombre)), NULLIF(upper(trim(t.presentacion)), ''), NULLIF(upper(trim(t.concentracion)), ''), 'INSUMOS APH',
       CASE WHEN upper(COALESCE(t.estado, 'ACTIVO')) = 'ACTIVO' THEN 'ACTIVO' ELSE 'INACTIVO' END
FROM dblink('legacy', $$ SELECT insumo_id, insumo_codigo, insumo_nombre, insumo_presentacion, insumo_concentracion, insumo_estado FROM subjefatura.tb_insumosaph $$)
  AS t (id integer, codigo text, nombre text, presentacion text, concentracion text, estado text)
WHERE trim(COALESCE(t.codigo, '')) <> '' AND trim(COALESCE(t.nombre, '')) <> ''
ORDER BY upper(trim(t.codigo)), t.id DESC
ON CONFLICT DO NOTHING;
