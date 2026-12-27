-- HOJA DE ATENCIÓN PREHOSPITALARIA 002 (SNS-MSP/HCU-Anexo2/2022): una hoja por paciente, transcrita del papel firmado.
-- Siempre nace de un parte de servicio y no lleva número propio: parte + orden del paciente. Es independiente de la hoja de ruta
-- provisional (subjefatura.tb_aph_*). Los datos son de salud: cada consulta, impresión y cambio queda en tb_atencion_accesos.
-- Re-ejecutable; no borra datos.
CREATE SCHEMA IF NOT EXISTS aph;

-- Datos del MSP de cada ambulancia que la ficha del vehículo no tiene
CREATE TABLE IF NOT EXISTS aph.tb_ambulancias (
    ambulancia_id SERIAL PRIMARY KEY,
    fk_vehiculo_id integer NOT NULL UNIQUE REFERENCES administrativo.tb_vehiculos(vehiculo_id),
    ambulancia_numero text, ambulancia_unicodigo text, ambulancia_tipologia text, ambulancia_zona text,
    ambulancia_estado text NOT NULL DEFAULT 'ACTIVO' CHECK (ambulancia_estado IN ('ACTIVO', 'INACTIVO'))
);
CREATE TABLE IF NOT EXISTS aph.tb_establecimientos (
    establecimiento_id SERIAL PRIMARY KEY,
    establecimiento_nombre text NOT NULL,
    establecimiento_unicodigo text,
    establecimiento_estado text NOT NULL DEFAULT 'ACTIVO' CHECK (establecimiento_estado IN ('ACTIVO', 'INACTIVO'))
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_establecimientos ON aph.tb_establecimientos (upper(establecimiento_nombre));

-- Casilleros del formato. opcion_exclusiva: de las opciones con el mismo valor (en su grupo) solo va una
CREATE TABLE IF NOT EXISTS aph.tb_opciones (
    opcion_id SERIAL PRIMARY KEY,
    opcion_seccion text NOT NULL, opcion_grupo text NOT NULL, opcion_codigo text NOT NULL UNIQUE, opcion_etiqueta text NOT NULL,
    opcion_tipo_valor text NOT NULL DEFAULT 'NINGUNO' CHECK (opcion_tipo_valor IN ('NINGUNO', 'TEXTO', 'NUMERO', 'HORA')),
    opcion_unidad text, opcion_exclusiva text, opcion_orden integer NOT NULL DEFAULT 0,
    opcion_estado text NOT NULL DEFAULT 'ACTIVO' CHECK (opcion_estado IN ('ACTIVO', 'INACTIVO'))
);
INSERT INTO aph.tb_opciones (opcion_seccion, opcion_grupo, opcion_codigo, opcion_etiqueta, opcion_tipo_valor, opcion_unidad, opcion_exclusiva, opcion_orden) VALUES
    ('B', 'TIPO DE EMERGENCIA', 'TRAUMA', 'Trauma', 'NINGUNO', NULL, NULL, 10),
    ('B', 'TIPO DE EMERGENCIA', 'OBSTETRICO', 'Obstétrico', 'NINGUNO', NULL, NULL, 20),
    ('B', 'TIPO DE EMERGENCIA', 'CLINICA', 'Clínica', 'NINGUNO', NULL, NULL, 30),
    ('B', 'TIPO DE EMERGENCIA', 'SALUD_MENTAL', 'Salud mental', 'NINGUNO', NULL, NULL, 40),
    ('B', 'TIPO DE SEGURO', 'ISSFA', 'ISSFA', 'NINGUNO', NULL, NULL, 10),
    ('B', 'TIPO DE SEGURO', 'ISSPOL', 'ISSPOL', 'NINGUNO', NULL, NULL, 20),
    ('B', 'TIPO DE SEGURO', 'IESS', 'IESS', 'NINGUNO', NULL, NULL, 30),
    ('B', 'TIPO DE SEGURO', 'SEGURO_NINGUNO', 'Ninguno', 'NINGUNO', NULL, NULL, 40),
    ('B', 'TIPO DE SEGURO', 'SEGURO_PRIVADO', 'Seguro privado', 'TEXTO', 'describa', NULL, 50),
    ('B', 'SPPAT', 'SPPAT', 'SPPAT (accidente de tránsito)', 'TEXTO', 'placa del vehículo', NULL, 10),
    ('C', 'DISCAPACIDAD', 'DISC_AUDITIVA', 'Auditiva', 'NINGUNO', NULL, NULL, 10),
    ('C', 'DISCAPACIDAD', 'DISC_VISUAL', 'Visual', 'NINGUNO', NULL, NULL, 20),
    ('C', 'DISCAPACIDAD', 'DISC_FISICA', 'Física', 'NINGUNO', NULL, NULL, 30),
    ('C', 'DISCAPACIDAD', 'DISC_INTELECTUAL', 'Intelectual', 'NINGUNO', NULL, NULL, 40),
    ('C', 'DISCAPACIDAD', 'DISC_PSICOSOCIAL', 'Psicosocial', 'NINGUNO', NULL, NULL, 50),
    ('D', 'EXAMEN PUPILAR', 'PUPILA_OD_SI', 'Reactividad OD: sí', 'NINGUNO', NULL, 'OD', 10),
    ('D', 'EXAMEN PUPILAR', 'PUPILA_OD_NO', 'Reactividad OD: no', 'NINGUNO', NULL, 'OD', 20),
    ('D', 'EXAMEN PUPILAR', 'PUPILA_OI_SI', 'Reactividad OI: sí', 'NINGUNO', NULL, 'OI', 30),
    ('D', 'EXAMEN PUPILAR', 'PUPILA_OI_NO', 'Reactividad OI: no', 'NINGUNO', NULL, 'OI', 40),
    ('D', 'EXAMEN PUPILAR', 'ISOCORIA', 'Isocoria', 'NINGUNO', NULL, 'SIMETRIA', 50),
    ('D', 'EXAMEN PUPILAR', 'ANISOCORIA', 'Anisocoria', 'NINGUNO', NULL, 'SIMETRIA', 60),
    ('D', 'EXAMEN PUPILAR', 'MIOSIS', 'Miosis', 'NINGUNO', NULL, 'TAMANO', 70),
    ('D', 'EXAMEN PUPILAR', 'MIDRIASIS', 'Midriasis', 'NINGUNO', NULL, 'TAMANO', 80),
    ('E', 'EXAMEN FÍSICO', 'EF_CARA', '1. Cara', 'NINGUNO', NULL, NULL, 10),
    ('E', 'EXAMEN FÍSICO', 'EF_CRANEO', '2. Cráneo', 'NINGUNO', NULL, NULL, 20),
    ('E', 'EXAMEN FÍSICO', 'EF_CUELLO', '3. Cuello', 'NINGUNO', NULL, NULL, 30),
    ('E', 'EXAMEN FÍSICO', 'EF_TORAX', '4. Tórax', 'NINGUNO', NULL, NULL, 40),
    ('E', 'EXAMEN FÍSICO', 'EF_ABDOMEN', '5. Abdomen', 'NINGUNO', NULL, NULL, 50),
    ('E', 'EXAMEN FÍSICO', 'EF_PELVIS', '6. Pelvis, ingle, periné', 'NINGUNO', NULL, NULL, 60),
    ('E', 'EXAMEN FÍSICO', 'EF_COLUMNA', '7. Columna', 'NINGUNO', NULL, NULL, 70),
    ('E', 'EXAMEN FÍSICO', 'EF_EXT_SUPERIORES', '8. Extremidades superiores', 'NINGUNO', NULL, NULL, 80),
    ('E', 'EXAMEN FÍSICO', 'EF_EXT_INFERIORES', '9. Extremidades inferiores', 'NINGUNO', NULL, NULL, 90),
    ('E', 'EXAMEN FÍSICO', 'EF_SIN_PATOLOGIA', '10. Sin patología aparente', 'NINGUNO', NULL, NULL, 100),
    ('G', 'VÍA AÉREA', 'VA_MANUAL', 'Manual', 'NINGUNO', NULL, NULL, 10),
    ('G', 'VÍA AÉREA', 'VA_CANULA_OF', 'Cánula O.F.', 'NINGUNO', NULL, NULL, 20),
    ('G', 'VÍA AÉREA', 'VA_CANULA_NF', 'Cánula N.F.', 'NINGUNO', NULL, NULL, 30),
    ('G', 'VÍA AÉREA', 'VA_SUPRAGLOTICO', 'Dispositivo supraglótico', 'NINGUNO', NULL, NULL, 40),
    ('G', 'VÍA AÉREA', 'VA_INTUBACION', 'Intubación orotraqueal', 'NINGUNO', NULL, NULL, 50),
    ('G', 'VÍA AÉREA', 'VA_CRICOTIROIDEA', 'Punción cricotiroidea', 'NINGUNO', NULL, NULL, 60),
    ('G', 'VENTILACIÓN', 'VTP', 'V.T.P.', 'NINGUNO', NULL, NULL, 10),
    ('G', 'VENTILACIÓN', 'VENT_MANUAL', 'Ventilación manual', 'NINGUNO', NULL, NULL, 20),
    ('G', 'VENTILACIÓN', 'CANULA_NASAL', 'Cánula nasal', 'NINGUNO', NULL, NULL, 30),
    ('G', 'VENTILACIÓN', 'MASCARILLA', 'Mascarilla', 'NINGUNO', NULL, NULL, 40),
    ('G', 'VENTILACIÓN', 'BVM', 'BVM', 'NINGUNO', NULL, NULL, 50),
    ('G', 'VENTILACIÓN', 'OXIGENO', 'O2', 'NUMERO', 'lt/min', NULL, 60),
    ('G', 'VENTILACIÓN', 'VENT_MECANICA', 'Ventilación mecánica', 'NINGUNO', NULL, NULL, 70),
    ('G', 'MODO VENTILATORIO', 'MODO_ASISTIDO', 'Asistido', 'NINGUNO', NULL, 'MODO', 10),
    ('G', 'MODO VENTILATORIO', 'MODO_ESPONTANEO', 'Espontáneo', 'NINGUNO', NULL, 'MODO', 20),
    ('G', 'MODO VENTILATORIO', 'PEEP', 'PEEP', 'NUMERO', 'cmH2O', NULL, 30),
    ('G', 'MODO VENTILATORIO', 'VOLUMEN_TIDAL', 'Volumen tidal', 'NUMERO', 'ml', NULL, 40),
    ('G', 'MODO VENTILATORIO', 'VENT_FR', 'FR', 'NUMERO', '/min', NULL, 50),
    ('G', 'MODO VENTILATORIO', 'FIO2', 'FiO2', 'NUMERO', '%', NULL, 60),
    ('G', 'CONTROL DE HEMORRAGIA', 'PRESION_DIRECTA', 'Presión directa', 'NINGUNO', NULL, NULL, 10),
    ('G', 'CONTROL DE HEMORRAGIA', 'VENDAJE_COMPRESIVO', 'Vendaje compresivo', 'NINGUNO', NULL, NULL, 20),
    ('G', 'CONTROL DE HEMORRAGIA', 'TORNIQUETE', 'Torniquete', 'HORA', 'hora de aplicación', NULL, 30),
    ('G', 'CANALIZACIÓN DE VÍAS', 'INTRAVENOSO', 'Intravenoso', 'NINGUNO', NULL, NULL, 10),
    ('G', 'CANALIZACIÓN DE VÍAS', 'INTRAOSEO', 'Intraóseo', 'NINGUNO', NULL, NULL, 20),
    ('G', 'CANALIZACIÓN DE VÍAS', 'CATETER', 'Catéter N.º', 'TEXTO', 'número', NULL, 30),
    ('G', 'INMOVILIZACIÓN', 'COLLAR_CERVICAL', 'Collar cervical', 'NINGUNO', NULL, NULL, 10),
    ('G', 'INMOVILIZACIÓN', 'FERULAS_RIGIDAS', 'Férulas rígidas', 'NINGUNO', NULL, NULL, 20),
    ('G', 'INMOVILIZACIÓN', 'FEL', 'F.E.L.', 'NINGUNO', NULL, NULL, 30),
    ('G', 'INMOVILIZACIÓN', 'CHALECO_EXTRICACION', 'Chaleco de extricación', 'NINGUNO', NULL, NULL, 40),
    ('G', 'INMOVILIZACIÓN', 'FERULA_TRACCION', 'Férula de tracción', 'NINGUNO', NULL, NULL, 50),
    ('G', 'INMOVILIZACIÓN', 'INMOVILIZACION_OTRA', 'Otra', 'TEXTO', 'especifique', NULL, 60),
    ('G', 'OTROS PROCEDIMIENTOS', 'DESCOMPRESION_TORACICA', 'Descompresión torácica', 'NINGUNO', NULL, NULL, 10),
    ('G', 'OTROS PROCEDIMIENTOS', 'SONDAJE_VESICAL', 'Sondaje vesical', 'NINGUNO', NULL, NULL, 20),
    ('G', 'OTROS PROCEDIMIENTOS', 'LAVADO_GASTRICO', 'Lavado gástrico', 'NINGUNO', NULL, NULL, 30),
    ('G', 'OTROS PROCEDIMIENTOS', 'EKG', 'EKG', 'NINGUNO', NULL, NULL, 40),
    ('H', 'CAUSA', 'VIOLENCIA', 'Violencia', 'NINGUNO', NULL, NULL, 10),
    ('H', 'CAUSA', 'ACCIDENTE', 'Accidente', 'NINGUNO', NULL, NULL, 20),
    ('H', 'CAUSA', 'AUTOAGRESION', 'Autoagresión', 'NINGUNO', NULL, NULL, 30),
    ('H', 'ACCIDENTE DE TRÁNSITO', 'AT_VEHICULAR', 'Accidente vehicular', 'NINGUNO', NULL, NULL, 10),
    ('H', 'ACCIDENTE DE TRÁNSITO', 'AT_MOTO', 'Accidente moto', 'NINGUNO', NULL, NULL, 20),
    ('H', 'ACCIDENTE DE TRÁNSITO', 'AT_BICICLETA', 'Accidente bicicleta', 'NINGUNO', NULL, NULL, 30),
    ('H', 'ACCIDENTE DE TRÁNSITO', 'AT_OTRO', 'Otro', 'TEXTO', 'especifique', NULL, 40),
    ('H', 'ACCIDENTE DE TRÁNSITO', 'AT_CONDUCTOR', 'Víctima conductor', 'NINGUNO', NULL, 'VICTIMA', 50),
    ('H', 'ACCIDENTE DE TRÁNSITO', 'AT_PASAJERO', 'Víctima pasajero', 'NINGUNO', NULL, 'VICTIMA', 60),
    ('H', 'ACCIDENTE DE TRÁNSITO', 'AT_PEATON', 'Víctima peatón', 'NINGUNO', NULL, 'VICTIMA', 70),
    ('H', 'ACCIDENTE DE TRÁNSITO', 'AT_ASIENTO_DELANTERO', 'Asiento delantero', 'NINGUNO', NULL, 'ASIENTO', 80),
    ('H', 'ACCIDENTE DE TRÁNSITO', 'AT_ASIENTO_TRASERO', 'Asiento trasero', 'NINGUNO', NULL, 'ASIENTO', 90),
    ('H', 'ACCIDENTE DE TRÁNSITO', 'AT_EYECTADO', 'Eyectado del vehículo', 'NINGUNO', NULL, NULL, 100),
    ('H', 'ACCIDENTE DE TRÁNSITO', 'AT_CAIDO', 'Caído del vehículo', 'NINGUNO', NULL, NULL, 110),
    ('H', 'ACCIDENTE DE TRÁNSITO', 'AT_ATROPELLO', 'Atropello', 'NINGUNO', NULL, NULL, 120),
    ('H', 'ACCIDENTE DE TRÁNSITO', 'AT_IMPACTO_FRONTAL', 'Impacto frontal', 'NINGUNO', NULL, NULL, 130),
    ('H', 'ACCIDENTE DE TRÁNSITO', 'AT_IMPACTO_LATERAL', 'Impacto lateral', 'NINGUNO', NULL, NULL, 140),
    ('H', 'ACCIDENTE DE TRÁNSITO', 'AT_IMPACTO_POSTERIOR', 'Impacto posterior', 'NINGUNO', NULL, NULL, 150),
    ('H', 'ACCIDENTE DE TRÁNSITO', 'AT_VOLCAMIENTO', 'Volcamiento', 'NINGUNO', NULL, NULL, 160),
    ('H', 'ACCIDENTE DE TRÁNSITO', 'AT_ATRAPADO', 'Atrapado', 'NINGUNO', NULL, NULL, 170),
    ('H', 'ACCIDENTE DE TRÁNSITO', 'AT_TIEMPO_RESCATE', 'Tiempo de rescate', 'NUMERO', 'min', NULL, 180),
    ('H', 'ACCIDENTE DE TRÁNSITO', 'AT_AIRBAG', 'Airbag activado', 'NINGUNO', NULL, NULL, 190),
    ('H', 'ACCIDENTE DE TRÁNSITO', 'AT_CINTURON', 'Cinturón colocado', 'NINGUNO', NULL, NULL, 200),
    ('H', 'ACCIDENTE DE TRÁNSITO', 'AT_CASCO', 'Casco colocado', 'NINGUNO', NULL, NULL, 210),
    ('H', 'ACCIDENTE DE TRÁNSITO', 'AT_CHALECO_AIRBAG', 'Chaleco airbag', 'NINGUNO', NULL, NULL, 220),
    ('H', 'ACCIDENTE DE TRÁNSITO', 'AT_ROPA_PROTECCION', 'Ropa de protección', 'NINGUNO', NULL, NULL, 230),
    ('H', 'OTROS', 'TR_AGRESION_FISICA', 'Agresión física', 'NINGUNO', NULL, NULL, 10),
    ('H', 'OTROS', 'TR_AGRESION_INTRAFAMILIAR', 'Agresión intrafamiliar', 'NINGUNO', NULL, NULL, 20),
    ('H', 'OTROS', 'TR_AGRESION_SEXUAL', 'Agresión sexual', 'NINGUNO', NULL, NULL, 30),
    ('H', 'OTROS', 'TR_CUERPO_EXTRANO', 'Cuerpo extraño', 'NINGUNO', NULL, NULL, 40),
    ('H', 'OTROS', 'TR_SUMERSION', 'Sumersión', 'NINGUNO', NULL, NULL, 50),
    ('H', 'OTROS', 'TR_EXPLOSION', 'Explosión', 'NINGUNO', NULL, NULL, 60),
    ('H', 'OTROS', 'TR_APLASTAMIENTO', 'Aplastamiento', 'NINGUNO', NULL, NULL, 70),
    ('H', 'OTROS', 'TR_ELECTROCUSION', 'Electrocución', 'NINGUNO', NULL, NULL, 80),
    ('H', 'OTROS', 'TR_ARMA_FUEGO', 'Arma de fuego', 'NINGUNO', NULL, NULL, 90),
    ('H', 'OTROS', 'TR_ARMA_CORTANTE', 'Arma cortante', 'NINGUNO', NULL, NULL, 100),
    ('H', 'OTROS', 'TR_ARMA_PUNZANTE', 'Arma punzante', 'NINGUNO', NULL, NULL, 110),
    ('H', 'OTROS', 'TR_AMPUTACION', 'Amputación', 'NINGUNO', NULL, NULL, 120),
    ('H', 'OTROS', 'TR_OTROS', 'Otros', 'TEXTO', 'especifique', NULL, 130),
    ('H', 'OTROS', 'TR_CAIDA', 'Caída', 'NUMERO', 'altura aprox. en m', NULL, 140)
ON CONFLICT (opcion_codigo) DO NOTHING;

CREATE TABLE IF NOT EXISTS aph.tb_atenciones (
    atencion_id SERIAL PRIMARY KEY,
    fk_parte_id integer NOT NULL REFERENCES operaciones.tb_partes(parte_id),
    atencion_orden integer NOT NULL,                       -- número de paciente en el parte; no se reutiliza
    atencion_formato text NOT NULL DEFAULT 'SNS-MSP/HCU-Anexo2/2022',
    atencion_estado text NOT NULL DEFAULT 'BORRADOR' CHECK (atencion_estado IN ('BORRADOR', 'CERRADA', 'ANULADA')),
    -- A. Ambulancia: se enlaza al vehículo (el detalle del parte se reescribe al editarlo); los textos se copian al guardar
    fk_vehiculo_id integer REFERENCES administrativo.tb_vehiculos(vehiculo_id),
    fk_estacion_id integer REFERENCES operaciones.tb_estaciones(estacion_id),
    atencion_entidad text, atencion_base text, atencion_unicodigo text, atencion_ambulancia text, atencion_tipologia text, atencion_zona text,
    -- B. Datos generales
    paciente_tipo_documento text CHECK (paciente_tipo_documento IN ('CEDULA', 'PASAPORTE', 'CARNET DE REFUGIADO', 'SIN IDENTIFICACION')),
    paciente_documento text,
    paciente_primer_apellido text, paciente_segundo_apellido text, paciente_primer_nombre text, paciente_segundo_nombre text,
    paciente_sexo text CHECK (paciente_sexo IN ('HOMBRE', 'MUJER')),
    paciente_edad integer, paciente_edad_unidad text CHECK (paciente_edad_unidad IN ('HORAS', 'DIAS', 'MESES', 'AÑOS', 'IGNORADO')),
    paciente_fecha_nacimiento date,                        -- no está en el papel: la pide la matriz del SPPAT
    despacho_fecha date, despacho_hora time without time zone,
    evento_direccion text, evento_escenario text, evento_latitud numeric, evento_longitud numeric,
    atencion_fecha date, atencion_hora time without time zone,
    -- C, E, G, N
    alergias boolean, alergias_detalle text, interrogatorio text, examen_fisico text, otros_procedimientos text, observaciones text,
    -- Q. Radio despacho
    km_salida numeric, km_llegada numeric, hora_en_base time without time zone,
    -- R. Destino
    destino_signos_vitales text CHECK (destino_signos_vitales IN ('PRESENCIA', 'AUSENCIA')),
    destino_atendido_lugar boolean, destino_amerita_traslado boolean, destino_trasladado boolean,
    fk_establecimiento_id integer REFERENCES aph.tb_establecimientos(establecimiento_id),
    destino_establecimiento text, destino_hora_llegada time without time zone, destino_hora_firma time without time zone,
    -- S. Exoneración
    rehusa_atencion boolean, rehusa_traslado boolean, rehusa_tratamiento boolean, exoneracion_observaciones text,
    fk_atencion_madre_id integer REFERENCES aph.tb_atenciones(atencion_id),  -- en la hoja del recién nacido
    atencion_archivo text, atencion_archivo_fecha timestamp without time zone, -- hoja firmada escaneada
    transcripcion_aclaracion text,                         -- lo ilegible o contradictorio del papel
    fk_documento_inventario_id integer REFERENCES inventario.tb_documentos(documento_id), -- consumo de la sección M
    fk_usuario_id integer NOT NULL REFERENCES admin.tb_usuarios(usuario_id),              -- quien transcribe
    atencion_registro timestamp without time zone NOT NULL DEFAULT now()::timestamp(0),
    fk_usuario_actualiza integer REFERENCES admin.tb_usuarios(usuario_id), atencion_actualizado timestamp without time zone,
    fk_usuario_cierra integer REFERENCES admin.tb_usuarios(usuario_id), atencion_cierre timestamp without time zone,
    fk_usuario_anula integer REFERENCES admin.tb_usuarios(usuario_id), atencion_anulado timestamp without time zone, atencion_anulado_motivo text,
    UNIQUE (fk_parte_id, atencion_orden)
);
-- Número impreso en el papel (texto: conserva los ceros). No es la clave de la hoja: los talonarios pueden repetirlo, y eso solo avisa
ALTER TABLE aph.tb_atenciones ADD COLUMN IF NOT EXISTS atencion_formulario text;
CREATE INDEX IF NOT EXISTS ix_atenciones_formulario ON aph.tb_atenciones (upper(atencion_formulario));
CREATE INDEX IF NOT EXISTS ix_atenciones_fecha ON aph.tb_atenciones (atencion_fecha DESC);

CREATE TABLE IF NOT EXISTS aph.tb_atencion_marcas (
    fk_atencion_id integer NOT NULL REFERENCES aph.tb_atenciones(atencion_id) ON DELETE CASCADE,
    fk_opcion_id integer NOT NULL REFERENCES aph.tb_opciones(opcion_id),
    marca_valor text,
    PRIMARY KEY (fk_atencion_id, fk_opcion_id)
);
-- D. Constantes vitales (el papel trae 3 tomas; el sistema no limita)
CREATE TABLE IF NOT EXISTS aph.tb_atencion_signos (
    signo_id SERIAL PRIMARY KEY, fk_atencion_id integer NOT NULL REFERENCES aph.tb_atenciones(atencion_id) ON DELETE CASCADE,
    signo_hora time without time zone, signo_fc integer, signo_temperatura numeric(4,1), signo_tas integer, signo_tad integer, signo_fr integer, signo_spo2 integer, signo_glucosa integer,
    glasgow_ocular integer CHECK (glasgow_ocular BETWEEN 1 AND 4), glasgow_verbal integer CHECK (glasgow_verbal BETWEEN 1 AND 5), glasgow_motor integer CHECK (glasgow_motor BETWEEN 1 AND 6),
    glasgow_total integer, rts_ecg integer, rts_tas integer, rts_fr integer, rts_total integer   -- calculados por el sistema
);
-- F. Diagnóstico presuntivo
CREATE TABLE IF NOT EXISTS aph.tb_atencion_diagnosticos (
    diagnostico_id SERIAL PRIMARY KEY, fk_atencion_id integer NOT NULL REFERENCES aph.tb_atenciones(atencion_id) ON DELETE CASCADE,
    fk_cie_id integer REFERENCES resources.cie(cie_id), diagnostico_cie text, diagnostico_descripcion text NOT NULL
);
-- G. Medicación administrada (no descuenta: lo que descuenta es la sección M)
CREATE TABLE IF NOT EXISTS aph.tb_atencion_medicacion (
    medicacion_id SERIAL PRIMARY KEY, fk_atencion_id integer NOT NULL REFERENCES aph.tb_atenciones(atencion_id) ON DELETE CASCADE,
    medicacion_autorizado text, medicacion_nombre text NOT NULL, medicacion_dosis text, medicacion_via text, medicacion_hora time without time zone,
    fk_producto_id integer REFERENCES inventario.tb_productos(producto_id)
);
-- H. Lesiones sobre las figuras: tipo 1 a 15 y posición en porcentaje
CREATE TABLE IF NOT EXISTS aph.tb_atencion_lesiones (
    lesion_id SERIAL PRIMARY KEY, fk_atencion_id integer NOT NULL REFERENCES aph.tb_atenciones(atencion_id) ON DELETE CASCADE,
    lesion_tipo integer NOT NULL CHECK (lesion_tipo BETWEEN 1 AND 15),
    lesion_vista text NOT NULL CHECK (lesion_vista IN ('ANTERIOR', 'POSTERIOR', 'LATERAL 1', 'LATERAL 2')),
    lesion_x numeric(5,2) NOT NULL CHECK (lesion_x BETWEEN 0 AND 100), lesion_y numeric(5,2) NOT NULL CHECK (lesion_y BETWEEN 0 AND 100)
);
-- I. Contracciones
CREATE TABLE IF NOT EXISTS aph.tb_atencion_contracciones (
    contraccion_id SERIAL PRIMARY KEY, fk_atencion_id integer NOT NULL REFERENCES aph.tb_atenciones(atencion_id) ON DELETE CASCADE,
    contraccion_hora time without time zone, contraccion_duracion text, contraccion_frecuencia text
);
-- M. Descargo de medicamentos y dispositivos: se descuenta de la bodega de la ambulancia al cerrar
CREATE TABLE IF NOT EXISTS aph.tb_atencion_insumos (
    insumo_id SERIAL PRIMARY KEY, fk_atencion_id integer NOT NULL REFERENCES aph.tb_atenciones(atencion_id) ON DELETE CASCADE,
    fk_producto_id integer REFERENCES inventario.tb_productos(producto_id), fk_lote_id integer REFERENCES inventario.tb_lotes(lote_id),
    insumo_nombre text NOT NULL, insumo_presentacion text, insumo_cantidad numeric(14,3) NOT NULL CHECK (insumo_cantidad > 0)
);
-- P y Q. Equipo de la unidad y radio despacho (nombres copiados: la hoja no cambia si cambia la ficha)
CREATE TABLE IF NOT EXISTS aph.tb_atencion_equipo (
    equipo_id SERIAL PRIMARY KEY, fk_atencion_id integer NOT NULL REFERENCES aph.tb_atenciones(atencion_id) ON DELETE CASCADE,
    equipo_rol text NOT NULL CHECK (equipo_rol IN ('OPERADOR', 'PROFESIONAL 1', 'PROFESIONAL 2', 'PROFESIONAL 3', 'RADIO DESPACHADOR', 'EVALUADOR PREHOSPITALAR')),
    fk_personal_id integer REFERENCES tthh.tb_personal(personal_id), equipo_apellidos text, equipo_nombres text, equipo_cargo text,
    UNIQUE (fk_atencion_id, equipo_rol)
);
-- K, L, R y S. Personas que firman en el papel
CREATE TABLE IF NOT EXISTS aph.tb_atencion_firmas (
    firma_id SERIAL PRIMARY KEY, fk_atencion_id integer NOT NULL REFERENCES aph.tb_atenciones(atencion_id) ON DELETE CASCADE,
    firma_rol text NOT NULL CHECK (firma_rol IN ('ESTABILIZA', 'ENTREGA PERTENENCIAS', 'RECIBE PERTENENCIAS', 'ENTREGA PACIENTE', 'RECIBE PACIENTE', 'EXONERA')),
    firma_apellidos text, firma_nombres text, firma_documento text, firma_cargo text, firma_firmado boolean NOT NULL DEFAULT false,
    UNIQUE (fk_atencion_id, firma_rol)
);
-- Secciones que solo existen cuando aplican (máximo una por hoja)
CREATE TABLE IF NOT EXISTS aph.tb_atencion_obstetricia (
    fk_atencion_id integer PRIMARY KEY REFERENCES aph.tb_atenciones(atencion_id) ON DELETE CASCADE,
    obs_tipo text CHECK (obs_tipo IN ('PARTO', 'ABORTO')), obs_fum date, obs_semanas integer, obs_gestas integer, obs_partos integer, obs_abortos integer, obs_cesareas integer, obs_expulsivo boolean,
    obs_membranas text CHECK (obs_membranas IN ('INTEGRAS', 'ROTAS')), obs_tiempo_ruptura text, obs_movimiento_fetal boolean, obs_fc_fetal integer, obs_presentacion text, obs_dilatacion text,
    obs_borramiento text, obs_plano text, obs_altura_uterina text, obs_score_mama integer,
    rn_fecha date, rn_hora time without time zone, rn_apgar_1 integer CHECK (rn_apgar_1 BETWEEN 0 AND 10), rn_apgar_5 integer CHECK (rn_apgar_5 BETWEEN 0 AND 10), rn_sexo text CHECK (rn_sexo IN ('HOMBRE', 'MUJER'))
);
CREATE TABLE IF NOT EXISTS aph.tb_atencion_pcr (
    fk_atencion_id integer PRIMARY KEY REFERENCES aph.tb_atenciones(atencion_id) ON DELETE CASCADE,
    pcr_presenciado boolean, pcr_entrenado boolean, pcr_lego boolean, pcr_via_publica boolean, pcr_ambulancia boolean, pcr_terapia_electrica boolean, pcr_medicacion boolean,
    pcr_minutos_previo integer, pcr_hora_inicio time without time zone, pcr_hora_final time without time zone, pcr_basico boolean, pcr_avanzado boolean, pcr_observaciones text
);
CREATE TABLE IF NOT EXISTS aph.tb_atencion_estabilizacion (
    fk_atencion_id integer PRIMARY KEY REFERENCES aph.tb_atenciones(atencion_id) ON DELETE CASCADE,
    est_establecimiento text, est_servicio text, est_fecha date, est_hora time without time zone, est_causa text
);
CREATE TABLE IF NOT EXISTS aph.tb_atencion_pertenencias (
    fk_atencion_id integer PRIMARY KEY REFERENCES aph.tb_atenciones(atencion_id) ON DELETE CASCADE, per_descripcion text
);
CREATE TABLE IF NOT EXISTS aph.tb_atencion_acompanante (
    fk_atencion_id integer PRIMARY KEY REFERENCES aph.tb_atenciones(atencion_id) ON DELETE CASCADE,
    aco_tipo_documento text CHECK (aco_tipo_documento IN ('CEDULA', 'PASAPORTE', 'CARNET DE REFUGIADO', 'SIN IDENTIFICACION')), aco_documento text,
    aco_primer_apellido text, aco_segundo_apellido text, aco_primer_nombre text, aco_segundo_nombre text, aco_parentesco text, aco_telefono text
);
-- Aclaraciones posteriores al cierre y registro de quién vio o cambió cada hoja
CREATE TABLE IF NOT EXISTS aph.tb_atencion_notas (
    nota_id SERIAL PRIMARY KEY, fk_atencion_id integer NOT NULL REFERENCES aph.tb_atenciones(atencion_id),
    nota_texto text NOT NULL, fk_usuario_id integer NOT NULL REFERENCES admin.tb_usuarios(usuario_id), nota_registro timestamp without time zone NOT NULL DEFAULT now()::timestamp(0)
);
CREATE TABLE IF NOT EXISTS aph.tb_atencion_accesos (
    acceso_id BIGSERIAL PRIMARY KEY, fk_atencion_id integer NOT NULL REFERENCES aph.tb_atenciones(atencion_id),
    acceso_accion text NOT NULL, fk_usuario_id integer NOT NULL REFERENCES admin.tb_usuarios(usuario_id), acceso_registro timestamp without time zone NOT NULL DEFAULT now()::timestamp(0)
);
CREATE INDEX IF NOT EXISTS ix_atencion_accesos ON aph.tb_atencion_accesos (fk_atencion_id, acceso_id);
DO $ix$
DECLARE t text;
BEGIN
    FOREACH t IN ARRAY ARRAY['signos', 'diagnosticos', 'medicacion', 'lesiones', 'contracciones', 'insumos', 'notas'] LOOP
        EXECUTE format('CREATE INDEX IF NOT EXISTS ix_atencion_%s ON aph.tb_atencion_%s (fk_atencion_id)', t, t);
    END LOOP;
END $ix$;

-- Ambulancias activas del registro de vehículos: el área completa número, unicódigo, tipología y zona
INSERT INTO aph.tb_ambulancias (fk_vehiculo_id)
SELECT vehiculo_id FROM administrativo.tb_vehiculos
 WHERE vehiculo_tipo ILIKE '%AMBULANCIA%' AND COALESCE(vehiculo_estado, 'ACTIVO') NOT IN ('INACTIVO', 'BAJA', 'ELIMINADO')
ON CONFLICT DO NOTHING;

INSERT INTO admin.tb_params (param_key, param_value, param_type, param_name, param_modulo) VALUES
    ('APH_ENTIDAD_SISTEMA', '', 'TEXTO', 'Hoja 002: entidad del sistema (vacío = nombre de la institución)', 'APH'),
    ('APH_ESCANEO_MAX_MB', '10', 'NUMERO', 'Hoja 002: tamaño máximo del escaneado en MB', 'APH')
ON CONFLICT (param_key) DO NOTHING;

-- MENÚ Y PRIVILEGIOS
INSERT INTO admin.tb_modulos (modulo_nombre) SELECT 'Subjefatura' WHERE NOT EXISTS (SELECT 1 FROM admin.tb_modulos WHERE modulo_nombre = 'Subjefatura');
INSERT INTO admin.tb_submodulos (fk_modulo_id, submodulo_nombre)
SELECT m.modulo_id, 'Atención prehospitalaria' FROM admin.tb_modulos m
 WHERE m.modulo_nombre = 'Subjefatura' AND NOT EXISTS (SELECT 1 FROM admin.tb_submodulos s WHERE s.fk_modulo_id = m.modulo_id AND s.submodulo_nombre = 'Atención prehospitalaria');
INSERT INTO admin.tb_roles (rol_nombre, rol_descripcion, fk_submodulo_id, rol_path, rol_codigo)
SELECT v.nombre, v.descripcion, s.submodulo_id, v.ruta, v.codigo
  FROM (VALUES
        ('Hojas 002', 'Hojas de atención prehospitalaria 002: ver el listado y las hojas propias', '/aph/atenciones', 'APH_ATENCIONES'),
        ('Registrar hojas 002', 'Transcribir, completar y cerrar hojas 002', NULL, 'APH_ATENCION_REGISTRAR'),
        ('Ver todas las hojas 002', 'Ver las hojas 002 de otros equipos (datos de salud)', NULL, 'APH_ATENCION_VER_TODAS'),
        ('Supervisar hojas 002', 'Completar y cerrar hojas de otros, aclarar y anular', NULL, 'APH_ATENCION_SUPERVISAR'),
        ('Catálogos APH', 'Ambulancias y establecimientos de salud de la hoja 002', '/aph/catalogos', 'APH_CATALOGOS')
       ) AS v(nombre, descripcion, ruta, codigo)
  JOIN admin.tb_modulos m ON m.modulo_nombre = 'Subjefatura'
  JOIN admin.tb_submodulos s ON s.fk_modulo_id = m.modulo_id AND s.submodulo_nombre = 'Atención prehospitalaria'
 WHERE NOT EXISTS (SELECT 1 FROM admin.tb_roles r WHERE r.rol_codigo = v.codigo OR (v.ruta IS NOT NULL AND r.rol_path = v.ruta));
INSERT INTO admin.tb_usuario_rol (fk_usuario_id, fk_rol_id)
SELECT u.usuario_id, r.rol_id FROM admin.tb_usuarios u JOIN admin.tb_roles r ON r.rol_codigo LIKE 'APH\_%'
 WHERE admin.fn_es_administrador(u.usuario_id) AND NOT EXISTS (SELECT 1 FROM admin.tb_usuario_rol x WHERE x.fk_usuario_id = u.usuario_id AND x.fk_rol_id = r.rol_id);
-- Quien ya registra hojas de ruta APH puede transcribir las 002
INSERT INTO admin.tb_usuario_rol (fk_usuario_id, fk_rol_id)
SELECT a.fk_usuario_id, r.rol_id FROM admin.tb_usuario_rol a JOIN admin.tb_roles o ON o.rol_id = a.fk_rol_id AND o.rol_codigo = 'SBJ_APH_HOJAS'
  JOIN admin.tb_roles r ON r.rol_codigo IN ('APH_ATENCIONES', 'APH_ATENCION_REGISTRAR')
 WHERE NOT EXISTS (SELECT 1 FROM admin.tb_usuario_rol y JOIN admin.tb_roles z ON z.rol_id = y.fk_rol_id WHERE z.rol_codigo LIKE 'APH\_%' AND NOT admin.fn_es_administrador(y.fk_usuario_id)) -- solo la primera vez
   AND NOT EXISTS (SELECT 1 FROM admin.tb_usuario_rol x WHERE x.fk_usuario_id = a.fk_usuario_id AND x.fk_rol_id = r.rol_id);
INSERT INTO admin.tb_perfil_rol (fk_perfil_id, fk_rol_id)
SELECT p.perfil_id, r.rol_id FROM admin.tb_perfiles p JOIN admin.tb_roles r ON r.rol_codigo LIKE 'APH\_%'
 WHERE admin.fn_perfil_es_administrador(p.perfil_id)
ON CONFLICT DO NOTHING;
