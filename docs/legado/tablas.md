# Sistema anterior: tablas de `db_cbsd`

Generado del esquema (`pg_dump --schema-only`, PostgreSQL 18). Importada = la lee `script-3.sql` del sistema nuevo.
Reglas = validaciones de los triggers `validations_on_before` / `actions_on_after` del esquema (mensajes de error que muestra el sistema anterior).

| Esquema | Tablas | Vistas | Importadas |
|---|---|---|---|
| `tthh` | 82 | 104 | 7 |
| `prevencion` | 67 | 53 | 0 |
| `records` | 42 | 12 | 0 |
| `logistica` | 38 | 23 | 13 |
| `resources` | 26 | 14 | 3 |
| `permisos` | 20 | 18 | 0 |
| `admin` | 17 | 11 | 4 |
| `subjefatura` | 16 | 21 | 1 |
| `recaudacion` | 10 | 12 | 0 |
| `planificacion` | 5 | 0 | 0 |
| `servicios` | 4 | 2 | 0 |

## `tthh`

| Tabla | Col. | Importada | Referencia a | Reglas |
|---|---|---|---|---|
| `tb_accionespersonal` | 26 |  | `admin.tb_usuarios`, `tthh.tb_personal_puestos`, `tthh.tb_tipoacciones` |  |
| `tb_actividadesdiarias` | 15 |  | `tthh.tb_personal`, `tthh.tb_personal_puestos` |  |
| `tb_actividadeslaborales` | 6 |  | `admin.tb_usuarios` |  |
| `tb_antecedentesenfermedades` | 16 |  | `resources.tb_personas`, `tthh.tb_historiasclinicas` |  |
| `tb_anticipos` | 23 |  | `tthh.tb_cuentasbancarias`, `tthh.tb_personal`, `tthh.tb_personal_puestos` |  |
| `tb_aspirantes` | 7 |  | `admin.tb_usuarios`, `resources.tb_personas` | Ya se ha registrado para el concurso, por favor verifique su correo electrónico para conce |
| `tb_atrasos` | 8 |  | `admin.tb_usuarios`, `tthh.tb_personal` |  |
| `tb_baselegal` | 2 |  | `resources.tb_reglamentos`, `tthh.tb_accionespersonal` |  |
| `tb_biometrico_marcaciones` | 22 |  | `tthh.tb_biometrico_periodos`, `tthh.tb_estaciones`, `tthh.tb_jornadas_trabajo`, `tthh.tb_personal` |  |
| `tb_biometrico_periodos` | 8 |  |  |  |
| `tb_bodegas` | 8 |  | `tthh.tb_estaciones`, `tthh.tb_personal` |  |
| `tb_cargas_familiares` | 9 |  | `admin.tb_usuarios`, `resources.tb_personas` |  |
| `tb_categoria_equiposrescatevertical` | 6 |  | `tthh.tb_personal` |  |
| `tb_certificadosmedicos` | 21 |  | `tthh.tb_historiasclinicas`, `tthh.tb_personal`, `tthh.tb_personal_puestos` |  |
| `tb_certificadosmedicos_destinatarios` | 4 |  | `tthh.tb_personal` |  |
| `tb_competenciaslaborales` | 9 |  | `admin.tb_usuarios` |  |
| `tb_conductores` | 9 | ✅ | `admin.tb_usuarios`, `resources.tb_licenciasdeconducir`, `tthh.tb_personal` | Ya se ha registrado este tipo de licencia con el personal! |
| `tb_consulta_diagnostico` | 3 |  | `resources.cie`, `tthh.tb_consultasmedicas` |  |
| `tb_consultasmedicas` | 48 |  | `tthh.tb_historiasclinicas`, `tthh.tb_personal_puestos` |  |
| `tb_consultasmedicas_medicamentos` | 7 |  | `tthh.tb_consultasmedicas`, `tthh.tb_medicamentos` |  |
| `tb_cuentasbancarias` | 8 |  | `resources.tb_personas`, `tthh.tb_personal` |  |
| `tb_cursos_realizados` | 10 |  | `admin.tb_usuarios`, `resources.tb_personas` |  |
| `tb_declaraciones_juramentadas` | 11 |  | `admin.tb_usuarios`, `resources.tb_personas` |  |
| `tb_delegaciones` | 19 |  | `tthh.tb_estaciones`, `tthh.tb_jornadas_trabajo`, `tthh.tb_personal`, `tthh.tb_personal_puestos` … |  |
| `tb_direcciones` | 11 | ✅ | `admin.tb_usuarios`, `tthh.tb_direcciones` | % ya se ha ingresado este registro! |
| `tb_distributivo` | 10 |  | `admin.tb_usuarios` |  |
| `tb_distributivo_peloton` | 3 |  | `tthh.tb_distributivo`, `tthh.tb_pelotones` |  |
| `tb_equiposrescatevertical` | 15 |  | `resources.tb_formulariosevaluaciones`, `tthh.tb_categoria_equiposrescatevertical`, `tthh.tb_pelotones`, `tthh.tb_personal` |  |
| `tb_estaciones` | 15 | ✅ | `admin.tb_usuarios` | Ya se ha ingresado este registro! |
| `tb_estadosemergencia` | 8 |  | `admin.tb_usuarios` | No puede declarar como estado de emergencia a una fecha futura! |
| `tb_evaluacion_actividades` | 9 |  | `tthh.tb_actividadeslaborales`, `tthh.tb_evaluaciones_personal` |  |
| `tb_evaluacion_competencias` | 9 |  | `tthh.tb_competenciaslaborales`, `tthh.tb_evaluaciones_personal` |  |
| `tb_evaluaciones_personal` | 17 |  | `admin.tb_usuarios`, `tthh.tb_evaluacionesdesempenio`, `tthh.tb_pelotones`, `tthh.tb_personal` |  |
| `tb_evaluacionesdesempenio` | 14 |  | `admin.tb_usuarios` |  |
| `tb_evaluacionespersonal` | 10 |  | `resources.tb_formulariosevaluaciones`, `tthh.tb_personal` |  |
| `tb_evaluacionesriesgopsicosocial` | 7 |  | `tthh.tb_formulariosriesgopsicosocial`, `tthh.tb_personal` |  |
| `tb_evaluacionesriesgopsicosocial_preguntas` | 2 |  | `tthh.tb_evaluacionesriesgopsicosocial`, `tthh.tb_formulariosriesgopsicosocial_preguntas` |  |
| `tb_evaluacionpersonal` | 12 |  | `tthh.tb_evaluacionespersonal`, `tthh.tb_personal` |  |
| `tb_evaluacionpersonal_respuestas` | 6 |  | `resources.tb_formulariosevaluaciones_preguntas`, `tthh.tb_evaluacionpersonal` |  |
| `tb_eventos` | 7 |  | `admin.tb_usuarios` |  |
| `tb_experiencias_laborales` | 16 |  | `admin.tb_usuarios`, `resources.tb_personas` |  |
| `tb_feriado` | 6 |  | `admin.tb_usuarios` |  |
| `tb_fichacascada` | 12 |  | `tthh.tb_filtrocascada`, `tthh.tb_pelotones`, `tthh.tb_personal` |  |
| `tb_filtrocascada` | 9 |  | `tthh.tb_personal` |  |
| `tb_formacionacademica` | 13 |  | `admin.tb_usuarios`, `resources.tb_personas` |  |
| `tb_formulariosriesgopsicosocial` | 5 |  | `tthh.tb_personal` |  |
| `tb_formulariosriesgopsicosocial_preguntas` | 8 |  | `resources.tb_recursos`, `tthh.tb_formulariosriesgopsicosocial_secciones`, `tthh.tb_personal` |  |
| `tb_formulariosriesgopsicosocial_secciones` | 7 |  | `tthh.tb_formulariosriesgopsicosocial`, `tthh.tb_personal` |  |
| `tb_gruposocupacionales` | 8 |  | `admin.tb_usuarios` |  |
| `tb_historiasclinicas` | 22 |  | `tthh.tb_personal` | Ya existe un registro creado para este usuario! |
| `tb_hojaruta` | 10 |  | `tthh.tb_personal`, `tthh.tb_personal_puestos` |  |
| `tb_inasistencias` | 15 |  | `tthh.tb_personal` |  |
| `tb_inasistencias_control` | 7 |  | `tthh.tb_inasistencias`, `tthh.tb_personal` |  |
| `tb_inventario_medicamentos` | 11 |  | `tthh.tb_estaciones`, `tthh.tb_medicamentos`, `tthh.tb_personal` |  |
| `tb_jornadas_trabajo` | 8 |  | `admin.tb_usuarios` |  |
| `tb_jornadashorario` | 10 |  | `tthh.tb_jornadas_trabajo` |  |
| `tb_medicamentos` | 10 |  | `tthh.tb_personal` |  |
| `tb_pelotones` | 6 | ✅ | `admin.tb_usuarios`, `tthh.tb_estaciones` |  |
| `tb_permisos_solicitados` | 42 |  | `tthh.tb_personal`, `tthh.tb_personal_puestos`, `tthh.tb_tropas` |  |
| `tb_personal` | 16 | ✅ | `admin.tb_usuarios`, `resources.tb_personas`, `tthh.tb_estaciones`, `tthh.tb_jornadas_trabajo` | Ya se ha ingresado este registro! |
| `tb_personal_cargos` | 19 |  | `admin.tb_usuarios`, `tthh.tb_personal`, `tthh.tb_puestos` |  |
| `tb_personal_hojaruta` | 2 |  | `tthh.tb_hojaruta`, `tthh.tb_personal` |  |
| `tb_personal_modulos` | 6 |  | `admin.tb_usuarios`, `tthh.tb_personal` |  |
| `tb_personal_puestos` | 15 | ✅ | `admin.tb_usuarios`, `tthh.tb_personal`, `tthh.tb_puestos` |  |
| `tb_puestos` | 16 | ✅ | `admin.tb_usuarios`, `tthh.tb_direcciones`, `tthh.tb_gruposocupacionales` | % ya se ha ingresado este registro!; No es posible registrar más de un puesto de director para la presente dirección!; ¡No es posible registrar más de un puesto de director para la presente dirección! |
| `tb_puestos_actividades` | 2 |  | `tthh.tb_actividadeslaborales`, `tthh.tb_puestos` |  |
| `tb_puestos_competencias` | 2 |  | `tthh.tb_competenciaslaborales`, `tthh.tb_puestos` |  |
| `tb_puestos_permisos` | 9 |  | `admin.tb_usuarios`, `tthh.tb_puestos` |  |
| `tb_reconocimientos` | 10 |  | `admin.tb_usuarios`, `resources.tb_personas` |  |
| `tb_registrosrescatevertical` | 14 |  | `resources.tb_formulariosevaluaciones`, `tthh.tb_equiposrescatevertical`, `tthh.tb_pelotones`, `tthh.tb_personal` |  |
| `tb_rvertical_respuestas` | 5 |  | `resources.tb_formulariosevaluaciones_preguntas`, `tthh.tb_registrosrescatevertical` |  |
| `tb_sanciones` | 10 |  | `admin.tb_usuarios`, `tthh.tb_personal` |  |
| `tb_subordinados` | 6 |  | `admin.tb_usuarios`, `tthh.tb_puestos` |  |
| `tb_tanques_fichacascada` | 4 |  | `tthh.tb_fichacascada` |  |
| `tb_tipoaccion_reglamento` | 2 |  | `resources.tb_reglamentos`, `tthh.tb_tipoacciones` |  |
| `tb_tipoacciones` | 7 |  | `admin.tb_usuarios` | Ya se ha ingresado este registro! |
| `tb_tiposanticipos` | 12 |  | `tthh.tb_personal` |  |
| `tb_tiposcontratos` | 7 |  | `tthh.tb_personal`, `tthh.tb_tiposanticipos` |  |
| `tb_tropas` | 9 |  | `admin.tb_usuarios`, `tthh.tb_distributivo_peloton`, `tthh.tb_personal` | ¡La operación ha sido cancelada, la plataforma no permite registrar 2 encargados para %! |
| `tb_vacaciones` | 12 |  | `admin.tb_usuarios`, `tthh.tb_personal` |  |
| `tb_vacaciones_generadas` | 13 |  | `admin.tb_usuarios`, `tthh.tb_personal` |  |
| `tb_vacaciones_solicitadas` | 34 |  | `tthh.tb_personal`, `tthh.tb_personal_puestos`, `tthh.tb_tropas` |  |

## `prevencion`

| Tabla | Col. | Importada | Referencia a | Reglas |
|---|---|---|---|---|
| `tb_atencionusuario` | 14 |  | `admin.tb_usuarios`, `resources.tb_personas` |  |
| `tb_autoproteccion_anexos` | 7 |  | `prevencion.tb_planesemergencia` |  |
| `tb_autoproteccion_mantenimiento` | 11 |  | `permisos.tb_entidades`, `prevencion.tb_planesemergencia`, `resources.tb_recursos` |  |
| `tb_autoproteccion_meseri` | 4 |  | `prevencion.tb_planesemergencia`, `resources.tb_recursos` |  |
| `tb_autoproteccion_prevencion` | 8 |  | `prevencion.tb_planesemergencia`, `resources.tb_recursos` |  |
| `tb_autoproteccion_recursos` | 6 |  | `prevencion.tb_planesemergencia`, `resources.tb_recursos` |  |
| `tb_bioseguridad_covid19` | 14 |  | `admin.tb_usuarios`, `permisos.tb_locales` |  |
| `tb_brigadas` | 6 |  | `permisos.tb_locales`, `resources.tb_personas` |  |
| `tb_brigadistas` | 4 |  | `permisos.tb_local_empleados`, `prevencion.tb_brigadas` |  |
| `tb_capacitadores` | 11 |  | `admin.tb_usuarios`, `tthh.tb_personal` |  |
| `tb_citaciones` | 12 |  | `admin.tb_usuarios`, `prevencion.tb_inspecciones` | Ya se ha emitido la citación #%! |
| `tb_covid19_recursos` | 6 |  | `prevencion.tb_bioseguridad_covid19`, `resources.tb_recursos` |  |
| `tb_definitivo_inspector` | 2 |  | `prevencion.tb_definitivoglp`, `tthh.tb_personal_puestos` |  |
| `tb_definitivoglp` | 14 |  | `admin.tb_usuarios`, `prevencion.tb_factibilidadglp`, `tthh.tb_personal_puestos` |  |
| `tb_definitivoglp_migracion` | 12 |  |  |  |
| `tb_evaluacion_has_questions` | 3 |  | `prevencion.tb_evaluacionsatisfaccion`, `prevencion.tb_questions` |  |
| `tb_evaluacionsatisfaccion` | 7 |  | `admin.tb_usuarios` |  |
| `tb_factibilidad_inspector` | 2 |  | `prevencion.tb_factibilidadglp`, `tthh.tb_personal_puestos` |  |
| `tb_factibilidad_profesionales` | 6 |  | `admin.tb_usuarios`, `prevencion.tb_factibilidadglp`, `tthh.tb_formacionacademica` |  |
| `tb_factibilidad_tanques` | 5 |  | `admin.tb_usuarios`, `prevencion.tb_factibilidadglp` |  |
| `tb_factibilidadglp` | 29 |  | `admin.tb_usuarios`, `permisos.tb_entidades`, `tthh.tb_personal`, `tthh.tb_personal_puestos` |  |
| `tb_factibilidadglp_migracion` | 12 |  |  |  |
| `tb_formulariosinspeccion` | 10 |  | `admin.tb_usuarios` |  |
| `tb_habitabilidad` | 18 |  | `admin.tb_usuarios`, `permisos.tb_entidades`, `prevencion.tb_vbp`, `tthh.tb_formacionacademica` … | Ya se ha registrado una solicitud para este proyecto!! |
| `tb_habitabilidad_inspector` | 2 |  | `prevencion.tb_habitabilidad`, `tthh.tb_personal_puestos` |  |
| `tb_inspeccion_comentarios` | 5 |  | `prevencion.tb_inspecciones`, `prevencion.tb_recursosinspecciones` |  |
| `tb_inspeccion_inspector` | 6 |  | `admin.tb_usuarios`, `prevencion.tb_inspecciones` |  |
| `tb_inspeccion_local` | 8 |  | `permisos.tb_locales`, `prevencion.tb_inspecciones` | Ya se ha asignado este establecimiento! |
| `tb_inspeccion_recursos` | 12 |  | `admin.tb_usuarios`, `prevencion.tb_inspecciones`, `prevencion.tb_reglasinspecciones` |  |
| `tb_inspecciones` | 22 |  | `admin.tb_usuarios`, `resources.tb_personas` | Ya se ha emitido el informe de inspección #%! |
| `tb_modificacion_inspector` | 2 |  | `prevencion.tb_vbp_modificaciones`, `tthh.tb_personal_puestos` |  |
| `tb_ocasional_has_documentos` | 3 |  | `prevencion.tb_ocasionales`, `prevencion.tb_recursosocasionales` |  |
| `tb_ocasionales` | 37 |  | `admin.tb_usuarios`, `permisos.tb_entidades`, `permisos.tb_permisos`, `resources.tb_personas` … | La fecha de incio y cierre del evento no se encuentran correctamente ingresadas!; Ya existe un registro para esta fecha!; El permiso número % ya ha sido despachado! |
| `tb_participantes` | 6 |  | `admin.tb_usuarios`, `permisos.tb_entidades`, `resources.tb_personas` | Ya se ha registrado esta persona! |
| `tb_plan_has_amenazas` | 5 |  | `prevencion.tb_ocasionales`, `prevencion.tb_recursosocasionales` |  |
| `tb_plan_has_rexternos` | 8 |  | `prevencion.tb_ocasionales`, `prevencion.tb_recursosocasionales` |  |
| `tb_plan_has_rinternos` | 6 |  | `prevencion.tb_ocasionales`, `prevencion.tb_recursosocasionales` |  |
| `tb_planesemergencia` | 67 |  | `admin.tb_usuarios`, `permisos.tb_entidades`, `permisos.tb_locales`, `resources.tb_personas` … | Código de proyecto duplicado: %!; No se puede completar esta operación, ya existe un plan de emergencia vigente para esta ac |
| `tb_planesemergencia_inspector` | 3 |  | `prevencion.tb_planesemergencia`, `tthh.tb_personal_puestos` |  |
| `tb_prorroga_recursos` | 11 |  | `admin.tb_usuarios`, `prevencion.tb_prorrogas`, `prevencion.tb_reglasinspecciones` |  |
| `tb_prorrogas` | 17 |  | `admin.tb_usuarios`, `prevencion.tb_inspecciones`, `resources.tb_personas`, `tthh.tb_personal_puestos` |  |
| `tb_proyecto_inspector` | 2 |  | `tthh.tb_personal` |  |
| `tb_questions` | 6 |  | `admin.tb_usuarios` |  |
| `tb_recursosglp` | 6 |  |  |  |
| `tb_recursosinspecciones` | 5 |  |  |  |
| `tb_recursosocasionales` | 8 |  | `admin.tb_usuarios` |  |
| `tb_reglasinspecciones` | 4 |  | `prevencion.tb_recursosinspecciones` |  |
| `tb_reglasocasionales` | 9 |  | `prevencion.tb_recursosocasionales` |  |
| `tb_reinspecciones` | 9 |  | `prevencion.tb_inspecciones` | Error en fechas, favor verifique que la fecha de la nueva inspección sea posterior a las y |
| `tb_revisiones_procesos` | 8 |  | `admin.tb_usuarios` |  |
| `tb_simulacros` | 21 |  | `admin.tb_usuarios`, `permisos.tb_entidades`, `permisos.tb_permisos`, `prevencion.tb_planesemergencia` … | Ya existe un registro para esta fecha!; Operación abortada, no se puede reagendar un simulacro donde ya existe una, revise el cale; Operación abortada, no se puede reagendar un simulacro para una fecha anterior a %! (+2) |
| `tb_stands` | 19 |  | `admin.tb_usuarios`, `permisos.tb_entidades`, `resources.tb_personas`, `tthh.tb_personal_puestos` | Ya existe un registro para esta fecha!; Operación abortada, no se puede reagendar una casa abierta donde ya existe una, revise el ; Operación abortada, no se puede reagendar una casa abierta para una fecha anterior a %! (+2) |
| `tb_temario` | 7 |  | `admin.tb_usuarios` |  |
| `tb_tglp_inspector` | 3 |  | `prevencion.tb_transporteglp`, `tthh.tb_personal_puestos` |  |
| `tb_trabajoficina` | 13 |  | `admin.tb_usuarios` |  |
| `tb_trainer_has_question` | 3 |  | `prevencion.tb_capacitadores`, `prevencion.tb_questions` |  |
| `tb_trainers` | 5 |  | `admin.tb_usuarios`, `tthh.tb_personal` | Ya se ha registrado esta persona! |
| `tb_training` | 18 |  | `admin.tb_usuarios`, `permisos.tb_entidades`, `prevencion.tb_temario`, `resources.tb_personas` … | No se puede generar capacitaciones desde el 2022-06-01 hasta el 2022-07-06!; No se puede generar capacitaciones desde el 2022-09-12 hasta el 2022-09-20!; No se puede generar capacitaciones desde el 2023-12-01 hasta el 2023-12-31! (+5) |
| `tb_training_has_people` | 6 |  | `prevencion.tb_participantes`, `prevencion.tb_training` | El númeor máximo de participantes por capacitación es de %!; El númeor máximo de participantes por capacitación es de 30! |
| `tb_transporte_has_recursos` | 5 |  | `prevencion.tb_transporteglp`, `resources.tb_recursos` |  |
| `tb_transporteglp` | 14 |  | `admin.tb_usuarios`, `permisos.tb_permisos`, `resources.tb_vehiculos`, `tthh.tb_personal_puestos` | Ya se ha registrado este vehículo! |
| `tb_vbp` | 44 |  | `admin.tb_usuarios`, `permisos.tb_actividades`, `permisos.tb_entidades`, `tthh.tb_formacionacademica` … | Ya se ha ingresado este proyecto, verificar en el listado de VBP! |
| `tb_vbp_inspector` | 2 |  | `prevencion.tb_vbp`, `tthh.tb_personal_puestos` |  |
| `tb_vbp_migracion` | 15 |  | `admin.tb_usuarios`, `tthh.tb_personal_puestos` |  |
| `tb_vbp_modificaciones` | 27 |  | `admin.tb_usuarios`, `prevencion.tb_vbp`, `tthh.tb_personal_puestos` | Ya se ha registrado una solicitud para este proyecto!! |
| `tb_vehiculosglp` | 3 |  | `permisos.tb_entidades`, `resources.tb_vehiculos` | Ya se ha registrado este vehículo! |
| `tb_visitas` | 17 |  | `admin.tb_usuarios`, `permisos.tb_entidades`, `resources.tb_personas`, `tthh.tb_personal_puestos` | Ya existe un registro para esta fecha!; Operación abortada, no se puede reagendar una visita donde ya existe una, revise el calend; Operación abortada, no se puede reagendar una visita para una fecha anterior a %! (+2) |

## `records`

| Tabla | Col. | Importada | Referencia a | Reglas |
|---|---|---|---|---|
| `tb_accionespersonal` | 26 |  | `admin.tb_usuarios`, `tthh.tb_accionespersonal`, `tthh.tb_personal_puestos`, `tthh.tb_tipoacciones` |  |
| `tb_actividades` | 8 |  | `admin.tb_usuarios`, `permisos.tb_actividades` |  |
| `tb_autoinspecciones` | 8 |  | `admin.tb_usuarios`, `permisos.tb_autoinspecciones`, `permisos.tb_formularios`, `permisos.tb_locales` |  |
| `tb_ciiu` | 10 |  | `admin.tb_usuarios`, `permisos.tb_ciiu`, `permisos.tb_tasas` |  |
| `tb_citaciones` | 12 |  | `admin.tb_usuarios`, `prevencion.tb_citaciones`, `prevencion.tb_inspecciones` |  |
| `tb_definitivoglp` | 14 |  | `admin.tb_usuarios`, `prevencion.tb_definitivoglp`, `prevencion.tb_factibilidadglp`, `tthh.tb_personal_puestos` |  |
| `tb_direcciones` | 11 |  | `admin.tb_usuarios`, `tthh.tb_direcciones` |  |
| `tb_entidades` | 30 |  | `admin.tb_usuarios`, `permisos.tb_entidades`, `resources.tb_personas` |  |
| `tb_factibilidadglp` | 29 |  | `admin.tb_usuarios`, `permisos.tb_entidades`, `prevencion.tb_factibilidadglp`, `tthh.tb_personal` … |  |
| `tb_flotasvehiculares` | 22 |  | `logistica.tb_unidades`, `resources.tb_codigosinstitucionales`, `subjefatura.tb_flotasvehiculares`, `tthh.tb_conductores` … |  |
| `tb_formularios` | 9 |  | `admin.tb_usuarios`, `permisos.tb_formularios` |  |
| `tb_guardias` | 15 |  | `subjefatura.tb_guardias`, `tthh.tb_distributivo_peloton`, `tthh.tb_personal`, `tthh.tb_personal_puestos` |  |
| `tb_habitabilidad` | 18 |  | `admin.tb_usuarios`, `permisos.tb_entidades`, `prevencion.tb_habitabilidad`, `prevencion.tb_vbp` … |  |
| `tb_inspecciones` | 22 |  | `admin.tb_usuarios`, `prevencion.tb_inspecciones`, `resources.tb_personas` |  |
| `tb_items` | 9 |  | `admin.tb_usuarios`, `permisos.tb_formularios`, `permisos.tb_items`, `permisos.tb_preguntas` |  |
| `tb_libronovedades` | 14 |  | `subjefatura.tb_guardias`, `subjefatura.tb_libronovedades`, `tthh.tb_personal`, `tthh.tb_tropas` |  |
| `tb_locales` | 62 |  | `admin.tb_usuarios`, `permisos.tb_ciiu`, `permisos.tb_entidades`, `permisos.tb_locales` |  |
| `tb_ocasionales` | 37 |  | `admin.tb_usuarios`, `permisos.tb_entidades`, `permisos.tb_permisos`, `prevencion.tb_ocasionales` … |  |
| `tb_ordenesmantenimiento` | 23 |  | `admin.tb_usuarios`, `logistica.tb_ordenesmantenimiento`, `logistica.tb_unidades`, `tthh.tb_personal_puestos` |  |
| `tb_ordenesmovilizacion` | 20 |  | `admin.tb_usuarios`, `logistica.tb_ordenesmovilizacion`, `logistica.tb_unidades`, `tthh.tb_conductores` … |  |
| `tb_ordenestrabajo` | 18 |  | `admin.tb_usuarios`, `logistica.tb_ordenestrabajo`, `logistica.tb_unidades`, `tthh.tb_conductores` … |  |
| `tb_permisos` | 13 |  | `admin.tb_usuarios`, `permisos.tb_autoinspecciones`, `permisos.tb_permisos` |  |
| `tb_permisos_solicitados` | 42 |  | `tthh.tb_permisos_solicitados`, `tthh.tb_personal`, `tthh.tb_personal_puestos`, `tthh.tb_tropas` |  |
| `tb_personal` | 21 |  | `admin.tb_usuarios`, `resources.tb_personas`, `tthh.tb_estaciones`, `tthh.tb_jornadas_trabajo` … |  |
| `tb_planesemergencia` | 67 |  | `admin.tb_usuarios`, `permisos.tb_entidades`, `permisos.tb_locales`, `prevencion.tb_planesemergencia` … |  |
| `tb_preguntas` | 10 |  | `admin.tb_usuarios`, `permisos.tb_preguntas`, `permisos.tb_requerimientos` |  |
| `tb_puestos` | 16 |  | `admin.tb_usuarios`, `tthh.tb_direcciones`, `tthh.tb_gruposocupacionales`, `tthh.tb_puestos` |  |
| `tb_req` | 6 |  | `admin.tb_usuarios`, `permisos.tb_req` |  |
| `tb_requerimientos` | 11 |  | `admin.tb_usuarios`, `permisos.tb_req`, `permisos.tb_requerimientos` |  |
| `tb_simulacros` | 21 |  | `admin.tb_usuarios`, `permisos.tb_entidades`, `permisos.tb_permisos`, `prevencion.tb_planesemergencia` … |  |
| `tb_stands` | 19 |  | `admin.tb_usuarios`, `permisos.tb_entidades`, `prevencion.tb_stands`, `resources.tb_personas` … |  |
| `tb_tasas` | 11 |  | `admin.tb_usuarios`, `permisos.tb_actividades`, `permisos.tb_tasas` |  |
| `tb_threads` | 7 |  | `admin.tb_usuarios`, `permisos.tb_formularios`, `permisos.tb_preguntas`, `permisos.tb_threads` |  |
| `tb_training` | 18 |  | `admin.tb_usuarios`, `permisos.tb_entidades`, `prevencion.tb_temario`, `prevencion.tb_training` … |  |
| `tb_transporteglp` | 14 |  | `admin.tb_usuarios`, `permisos.tb_permisos`, `prevencion.tb_transporteglp`, `resources.tb_vehiculos` … |  |
| `tb_tropas` | 9 |  | `admin.tb_usuarios`, `tthh.tb_distributivo_peloton`, `tthh.tb_personal`, `tthh.tb_tropas` |  |
| `tb_unidades` | 11 |  | `admin.tb_usuarios`, `logistica.tb_planesmantenimiento`, `logistica.tb_unidades`, `resources.tb_vehiculos` … |  |
| `tb_vacaciones` | 12 |  | `admin.tb_usuarios`, `tthh.tb_personal`, `tthh.tb_vacaciones` |  |
| `tb_vacaciones_solicitadas` | 34 |  | `tthh.tb_personal`, `tthh.tb_personal_puestos`, `tthh.tb_tropas`, `tthh.tb_vacaciones_solicitadas` |  |
| `tb_vbp` | 44 |  | `admin.tb_usuarios`, `permisos.tb_actividades`, `permisos.tb_entidades`, `prevencion.tb_vbp` … |  |
| `tb_vbp_modificaciones` | 14 |  | `admin.tb_usuarios`, `prevencion.tb_vbp`, `tthh.tb_personal`, `tthh.tb_personal_puestos` |  |
| `tb_visitas` | 17 |  | `admin.tb_usuarios`, `permisos.tb_entidades`, `prevencion.tb_visitas`, `resources.tb_personas` … |  |

## `logistica`

| Tabla | Col. | Importada | Referencia a | Reglas |
|---|---|---|---|---|
| `parte_has_causas` | 2 |  |  |  |
| `parte_has_clases` | 2 |  |  |  |
| `tb_abastecimiento` | 6 |  | `subjefatura.tb_flotasvehiculares` | Ya se ha registrado la orden de abastecimiento #%! |
| `tb_archivo_cajas` | 9 |  | `logistica.tb_archivo_estanterias`, `tthh.tb_direcciones`, `tthh.tb_personal` |  |
| `tb_archivo_estanterias` | 9 |  | `tthh.tb_personal` |  |
| `tb_archivo_folder` | 23 |  | `logistica.tb_archivo_cajas`, `tthh.tb_direcciones`, `tthh.tb_personal` |  |
| `tb_archivo_seriesdocumentales` | 12 |  | `logistica.tb_archivo_seriesdocumentales`, `tthh.tb_direcciones`, `tthh.tb_personal` |  |
| `tb_atendidos` | 9 |  | `resources.tb_personas` |  |
| `tb_auxilios` | 2 |  |  |  |
| `tb_categoria_herramientas` | 7 |  | `tthh.tb_personal` |  |
| `tb_checking_externos` | 16 |  | `admin.tb_usuarios`, `resources.tb_personas`, `tthh.tb_direcciones` | Ya se ha ingresado este registro. |
| `tb_documentacion_electronica` | 13 |  | `tthh.tb_personal`, `tthh.tb_personal_puestos` |  |
| `tb_documentacion_electronica_destinatarios` | 8 |  | `logistica.tb_documentacion_electronica`, `tthh.tb_personal` |  |
| `tb_documentacion_electronica_firmas` | 6 |  | `logistica.tb_documentacion_electronica`, `tthh.tb_personal`, `tthh.tb_personal_puestos` |  |
| `tb_herramientasmenores` | 10 |  | `logistica.tb_categoria_herramientas`, `tthh.tb_estaciones`, `tthh.tb_personal` |  |
| `tb_incendios` | 2 |  |  |  |
| `tb_informe_ordenesmantenimiento` | 2 | ✅ | `logistica.tb_informemantenimiento`, `logistica.tb_ordenesmantenimiento` |  |
| `tb_informemantenimiento` | 11 | ✅ | `admin.tb_usuarios`, `tthh.tb_personal_puestos` |  |
| `tb_mantenimiento_anexos` | 5 | ✅ | `admin.tb_usuarios`, `logistica.tb_ordenesmantenimiento` |  |
| `tb_mantenimiento_detalle` | 6 |  | `logistica.tb_mantenimientosvehiculares`, `logistica.tb_recursosmantenimiento` |  |
| `tb_mantenimiento_facturas` | 9 | ✅ | `logistica.tb_ordenesmantenimiento`, `tthh.tb_personal` |  |
| `tb_mantenimiento_herramientas` | 8 |  | `logistica.tb_herramientasmenores`, `logistica.tb_mantenimientos_menores`, `tthh.tb_personal` |  |
| `tb_mantenimiento_recursos` | 3 | ✅ | `logistica.tb_recursosmantenimiento`, `logistica.tb_reglasmantenimiento` |  |
| `tb_mantenimiento_sugeridos` | 6 | ✅ | `admin.tb_usuarios`, `logistica.tb_ordenesmantenimiento` |  |
| `tb_mantenimiento_trabajos` | 6 | ✅ | `admin.tb_usuarios`, `logistica.tb_ordenesmantenimiento` |  |
| `tb_mantenimientos_menores` | 19 |  | `tthh.tb_personal`, `tthh.tb_personal_puestos` |  |
| `tb_mantenimientosvehiculares` | 7 |  | `subjefatura.tb_flotasvehiculares` |  |
| `tb_ordenescombustible` | 23 |  | `logistica.tb_unidades`, `tthh.tb_conductores`, `tthh.tb_personal`, `tthh.tb_personal_puestos` … | Codigo de solicitud ya registrado: %! |
| `tb_ordenescombustible_llenado` | 9 |  | `logistica.tb_ordenescombustible`, `logistica.tb_unidades` |  |
| `tb_ordenesmantenimiento` | 23 | ✅ | `admin.tb_usuarios`, `logistica.tb_unidades`, `tthh.tb_personal_puestos` |  |
| `tb_ordenesmovilizacion` | 20 |  | `admin.tb_usuarios`, `logistica.tb_unidades`, `tthh.tb_conductores`, `tthh.tb_personal_puestos` |  |
| `tb_ordenestrabajo` | 18 | ✅ | `admin.tb_usuarios`, `logistica.tb_unidades`, `tthh.tb_conductores`, `tthh.tb_estaciones` … |  |
| `tb_planesmantenimiento` | 6 | ✅ | `admin.tb_usuarios` | Ya se ha ingresado este registro: %! |
| `tb_recursosmantenimiento` | 7 | ✅ | `admin.tb_usuarios` | Ya se ha ingresado este registro: %! |
| `tb_reglasmantenimiento` | 7 | ✅ | `admin.tb_usuarios`, `logistica.tb_planesmantenimiento` |  |
| `tb_revisionvehicular` | 10 |  | `subjefatura.tb_flotasvehiculares` |  |
| `tb_salacapacitaciones` | 16 |  | `tthh.tb_personal`, `tthh.tb_personal_puestos` | Lo sentimos, el horario que usted ha seleccionado se encuentra dentro de la planificación  |
| `tb_unidades` | 11 | ✅ | `admin.tb_usuarios`, `logistica.tb_planesmantenimiento`, `resources.tb_vehiculos`, `tthh.tb_estaciones` … | Ya se ha registrado este vehículo!; Ya se ha registrado esta unidad %! |

## `resources`

| Tabla | Col. | Importada | Referencia a | Reglas |
|---|---|---|---|---|
| `brands` | 3 |  |  |  |
| `cie` | 9 |  |  |  |
| `cities` | 3 |  | `resources.states` |  |
| `countries` | 6 |  |  |  |
| `parishes` | 3 |  | `resources.towns` |  |
| `states` | 3 |  | `resources.countries` |  |
| `tb_barcodes` | 5 |  |  |  |
| `tb_bitacora` | 18 |  |  |  |
| `tb_codigosinstitucionales` | 9 |  | `admin.tb_usuarios` | La clave % ya se ha registrado! |
| `tb_coordenadas` | 7 |  |  |  |
| `tb_especie_permisos` | 4 |  | `admin.tb_usuarios` |  |
| `tb_formulariosevaluaciones` | 7 |  | `tthh.tb_personal` |  |
| `tb_formulariosevaluaciones_preguntas` | 12 |  | `resources.tb_formulariosevaluaciones_secciones`, `resources.tb_recursos`, `tthh.tb_personal` |  |
| `tb_formulariosevaluaciones_secciones` | 7 |  | `resources.tb_formulariosevaluaciones`, `tthh.tb_personal` |  |
| `tb_gallery` | 9 |  | `admin.tb_usuarios` |  |
| `tb_georeferenciacion` | 5 |  |  |  |
| `tb_licenciasdeconducir` | 7 | ✅ | `admin.tb_usuarios` | El tipo de licencia % ya se ha registrado! |
| `tb_mensajes` | 10 |  | `admin.tb_usuarios` |  |
| `tb_personas` | 49 | ✅ | `admin.tb_usuarios`, `resources.parishes`, `resources.tb_personas` | El número de documento de identificación % ya se ha registrado!; Documento de identdad % ya registrado! |
| `tb_recovery` | 6 |  |  |  |
| `tb_recursos` | 17 |  | `admin.tb_usuarios` |  |
| `tb_reglamentos` | 9 |  | `admin.tb_usuarios`, `resources.tb_secciones_reglamentos` |  |
| `tb_secciones_reglamentos` | 8 |  | `admin.tb_usuarios`, `resources.tb_secciones_reglamentos` |  |
| `tb_solicitudes` | 6 |  | `admin.tb_usuarios` |  |
| `tb_vehiculos` | 26 | ✅ | `admin.tb_usuarios`, `resources.tb_personas` | Ya se ha registrado el número de chasis: %!; Ya se ha registrado el número de motor: %!; Ya se ha registrado el número de placa: %! |
| `towns` | 3 |  | `resources.states` |  |

## `permisos`

| Tabla | Col. | Importada | Referencia a | Reglas |
|---|---|---|---|---|
| `tb_actividades` | 8 |  | `admin.tb_usuarios` | "%" ya se ha registrado! |
| `tb_ai_has_items` | 9 |  | `admin.tb_usuarios`, `permisos.tb_autoinspecciones`, `permisos.tb_items` |  |
| `tb_ai_has_threads` | 9 |  | `admin.tb_usuarios`, `permisos.tb_autoinspecciones`, `permisos.tb_threads` |  |
| `tb_autoinspecciones` | 8 |  | `admin.tb_usuarios`, `permisos.tb_formularios`, `permisos.tb_locales` | Ya se ha realizado la AutoInspección para el año "%" ! |
| `tb_ciiu` | 10 |  | `admin.tb_usuarios`, `permisos.tb_tasas` | "%" ya se ha registrado!; Nombre de CIIU no disponible! |
| `tb_duplicados` | 14 |  | `admin.tb_usuarios`, `permisos.tb_permisos`, `tthh.tb_personal_puestos` |  |
| `tb_entidades` | 30 |  | `admin.tb_usuarios`, `resources.tb_personas` | "%" ya se ha registrado! |
| `tb_formularios` | 9 |  | `admin.tb_usuarios` | Esta regla ya se ha registrado! |
| `tb_frm_has_req` | 6 |  | `admin.tb_usuarios`, `permisos.tb_formularios`, `permisos.tb_requerimientos` |  |
| `tb_items` | 8 |  | `admin.tb_usuarios`, `permisos.tb_formularios`, `permisos.tb_preguntas` |  |
| `tb_local_empleados` | 5 |  | `permisos.tb_locales`, `resources.tb_personas` |  |
| `tb_locales` | 62 |  | `admin.tb_usuarios`, `permisos.tb_ciiu`, `permisos.tb_entidades` |  |
| `tb_permisos` | 13 |  | `admin.tb_usuarios`, `permisos.tb_autoinspecciones` | "%" ya se ha registrado!; La solicitud "%" ya se ha registrado! |
| `tb_preguntas` | 10 |  | `admin.tb_usuarios`, `permisos.tb_requerimientos` |  |
| `tb_reimpresiones` | 9 |  | `admin.tb_usuarios`, `permisos.tb_permisos` | "%" ya se ha registrado! |
| `tb_req` | 6 |  | `admin.tb_usuarios` | "%" ya se ha registrado! |
| `tb_requeridos` | 11 |  | `admin.tb_usuarios`, `permisos.tb_requerimientos` |  |
| `tb_requerimientos` | 11 |  | `admin.tb_usuarios`, `permisos.tb_req` | "%" ya se ha registrado! |
| `tb_tasas` | 11 |  | `admin.tb_usuarios`, `permisos.tb_actividades` | "%" ya se ha registrado! |
| `tb_threads` | 7 |  | `admin.tb_usuarios`, `permisos.tb_formularios`, `permisos.tb_preguntas` |  |

## `admin`

| Tabla | Col. | Importada | Referencia a | Reglas |
|---|---|---|---|---|
| `tb_dashboard` | 17 |  | `admin.tb_modulos` |  |
| `tb_groups` | 2 |  | `admin.tb_perfiles`, `admin.tb_roles` | Ya se ha registrado este rol |
| `tb_labels` | 5 |  |  | La etiqueta "%" ya se ha registrado |
| `tb_modulos` | 3 |  |  |  |
| `tb_params` | 6 | ✅ |  | La variable de entorno "%" ya se ha registrado |
| `tb_perfil_dashboard` | 3 |  | `admin.tb_dashboard`, `admin.tb_perfiles` |  |
| `tb_perfiles` | 5 | ✅ | `admin.tb_usuarios` | No se puede eliminar el perfil "%", este un perfil del sistema!; "%" ya se ha registrado; % ya es un perfil registrado |
| `tb_reportes` | 26 |  |  |  |
| `tb_requisitos` | 2 |  | `admin.tb_reportes`, `resources.tb_recursos` |  |
| `tb_roles` | 4 |  | `admin.tb_submodulos` |  |
| `tb_rutas` | 6 |  | `admin.tb_submodulos` |  |
| `tb_sistema` | 20 | ✅ |  |  |
| `tb_submodulos` | 4 |  | `admin.tb_modulos` |  |
| `tb_tablas` | 5 |  | `admin.tb_modulos` |  |
| `tb_usuario_rol` | 2 |  | `admin.tb_roles`, `admin.tb_usuarios` | Ya se ha registrado este rol |
| `tb_usuarios` | 16 | ✅ | `admin.tb_perfiles`, `admin.tb_usuarios`, `resources.tb_personas` | El usuario "%" ya se ha registrado; Ya se ha registrado un usuario con los datos de esta persona, por favor verificar en lista; El usuario % ya se ha registrado |
| `tb_webmail` | 8 |  |  |  |

## `subjefatura`

| Tabla | Col. | Importada | Referencia a | Reglas |
|---|---|---|---|---|
| `parte_has_insumos` | 5 |  | `subjefatura.tb_insumosaph`, `subjefatura.tb_partes`, `tthh.tb_bodegas` |  |
| `tb_atendidos` | 13 |  | `subjefatura.tb_partes` |  |
| `tb_flotasvehiculares` | 22 |  | `logistica.tb_unidades`, `resources.tb_codigosinstitucionales`, `tthh.tb_conductores`, `tthh.tb_estaciones` … | Registro incorrecto, el kilometraje de salida no debe ser mayor al kilometraje de llegada |
| `tb_guardia_turnos` | 7 |  | `subjefatura.tb_guardias`, `tthh.tb_tropas` |  |
| `tb_guardias` | 15 |  | `tthh.tb_distributivo_peloton`, `tthh.tb_personal`, `tthh.tb_personal_puestos` | Error en el registro, no se puede aperturar una guardia para días futuros. Favor revise la; No se puede aperturar la guardia del % para este pelotón; actualmente otro pelotón ha aper; Ya se ha ingresado este registro, favor actualice su navegador y busque la guardia ingresa (+1) |
| `tb_insumosaph` | 8 | ✅ | `tthh.tb_personal` |  |
| `tb_inventario_insumosaph` | 11 |  | `tthh.tb_bodegas`, `tthh.tb_personal`, `tthh.tb_personal_puestos` |  |
| `tb_libronovedades` | 14 |  | `subjefatura.tb_guardias`, `tthh.tb_personal`, `tthh.tb_tropas` | Error en el registro, no es posible ingresar un registro con una fecha futura. Favor revis; Ya se ha ingresado este registro.Este mensaje de validación se debe a que ya se ha ingresa |
| `tb_movimientos_inventarioaph` | 11 |  | `subjefatura.tb_insumosaph`, `subjefatura.tb_inventario_insumosaph`, `tthh.tb_personal` |  |
| `tb_naturaleza_claves` | 2 |  | `resources.tb_codigosinstitucionales`, `subjefatura.tb_naturalezaincidente` | Ya se ha ingresado este registro. |
| `tb_naturaleza_recursos` | 2 |  | `subjefatura.tb_naturalezaincidente`, `subjefatura.tb_recursospartes` | Ya se ha ingresado este registro. |
| `tb_naturalezaincidente` | 6 |  | `tthh.tb_personal` | Ya se ha ingresado este registro. |
| `tb_partes` | 50 |  | `resources.parishes`, `resources.tb_codigosinstitucionales`, `subjefatura.tb_naturalezaincidente`, `tthh.tb_pelotones` … |  |
| `tb_partes_flotas` | 2 |  | `subjefatura.tb_flotasvehiculares`, `subjefatura.tb_partes` |  |
| `tb_pasajeros` | 4 |  | `subjefatura.tb_flotasvehiculares`, `tthh.tb_personal` | Ya se ha registrado esta persona! |
| `tb_recursospartes` | 7 |  | `tthh.tb_personal` | Ya se ha ingresado este registro. |

## `recaudacion`

| Tabla | Col. | Importada | Referencia a | Reglas |
|---|---|---|---|---|
| `tb_cierres` | 19 |  | `admin.tb_usuarios`, `tthh.tb_personal_puestos` |  |
| `tb_cierres_ordenescobro` | 2 |  | `recaudacion.tb_cierres`, `recaudacion.tb_ordenescobro` |  |
| `tb_documentos_procedimientoscontratacion` | 2 |  | `recaudacion.tb_procedimientoscontratacion`, `resources.tb_recursos` |  |
| `tb_documentos_procesocontratacion` | 11 |  | `recaudacion.tb_procesocontratacion`, `resources.tb_recursos`, `tthh.tb_personal` |  |
| `tb_especies` | 12 |  | `admin.tb_usuarios` | Error al registrar la serie, el número de serie ya ha sido registrado!; El intervalo de la serie está invertido!; La serie del día "%", ya ha sido registrada! |
| `tb_exentaspago` | 6 |  | `admin.tb_usuarios`, `permisos.tb_entidades` |  |
| `tb_ordenescobro` | 31 |  | `admin.tb_usuarios`, `tthh.tb_personal_puestos` | Error al registrar la orden de cobro, ya se ha generado la orden para el proyecto %! |
| `tb_procedimientoscontratacion` | 9 |  | `tthh.tb_personal` |  |
| `tb_procesocontratacion` | 43 |  | `permisos.tb_entidades`, `recaudacion.tb_procedimientoscontratacion`, `tthh.tb_personal`, `tthh.tb_personal_puestos` |  |
| `tb_valorcero` | 7 |  | `admin.tb_usuarios`, `permisos.tb_entidades` |  |

## `planificacion`

| Tabla | Col. | Importada | Referencia a | Reglas |
|---|---|---|---|---|
| `tb_poa` | 9 |  | `tthh.tb_personal` |  |
| `tb_poa_proyectos` | 25 |  | `planificacion.tb_poa_proyectos`, `planificacion.tb_poa_reformas`, `planificacion.tb_programas_poa`, `tthh.tb_personal` |  |
| `tb_poa_proyectos_direcciones` | 2 |  | `planificacion.tb_poa_proyectos`, `tthh.tb_direcciones` |  |
| `tb_poa_reformas` | 10 |  | `planificacion.tb_programas_poa`, `tthh.tb_personal` |  |
| `tb_programas_poa` | 6 |  | `tthh.tb_personal` |  |

## `servicios`

| Tabla | Col. | Importada | Referencia a | Reglas |
|---|---|---|---|---|
| `tb_denuncias` | 28 |  | `admin.tb_usuarios`, `resources.tb_personas`, `tthh.tb_personal`, `tthh.tb_personal_puestos` |  |
| `tb_menu` | 10 |  | `admin.tb_usuarios` |  |
| `tb_pages` | 12 |  | `admin.tb_usuarios` |  |
| `tb_slides` | 8 |  | `admin.tb_usuarios` |  |

