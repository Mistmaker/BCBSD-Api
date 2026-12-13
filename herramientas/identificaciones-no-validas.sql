-- =============================================================================
-- IDENTIFICACIONES YA REGISTRADAS QUE NO SON VÁLIDAS (solo lectura). Ejecutar sobre la base nueva (db_bcbsd).
-- Desde ahora el sistema no deja ingresar una cédula o RUC inválido; esto muestra lo que vino del sistema anterior
-- o se registró antes, para corregirlo en su pantalla. Usa resources.fn_cedula_valida y resources.fn_ruc_valido.
-- =============================================================================
SELECT 'Personas' AS donde, p.persona_id AS id, p.persona_tipo_doc AS tipo, p.persona_doc_identidad AS numero,
       concat_ws(' ', p.persona_apellidos, p.persona_nombres) AS nombre,
       EXISTS (SELECT 1 FROM tthh.tb_personal x WHERE x.fk_persona_id = p.persona_id) AS es_funcionario
  FROM resources.tb_personas p
 WHERE upper(COALESCE(p.persona_tipo_doc, 'CEDULA')) IN ('CEDULA', 'CÉDULA') AND NOT resources.fn_cedula_valida(p.persona_doc_identidad)
UNION ALL
SELECT 'Personas (RUC)', p.persona_id, p.persona_tipo_doc, p.persona_doc_identidad, concat_ws(' ', p.persona_apellidos, p.persona_nombres), NULL
  FROM resources.tb_personas p
 WHERE upper(p.persona_tipo_doc) = 'RUC' AND NOT resources.fn_ruc_valido(p.persona_doc_identidad)
UNION ALL
SELECT 'Voluntarios', v.voluntario_id, v.voluntario_tipo_doc, v.voluntario_doc_identidad, concat_ws(' ', v.voluntario_apellidos, v.voluntario_nombres), NULL
  FROM subjefatura.tb_voluntarios v
 WHERE upper(COALESCE(v.voluntario_tipo_doc, 'CEDULA')) IN ('CEDULA', 'CÉDULA') AND NOT resources.fn_cedula_valida(v.voluntario_doc_identidad)
UNION ALL
SELECT 'Contratos de mantenimiento (RUC)', c.contrato_id, 'RUC', c.contrato_ruc, c.contrato_taller, NULL
  FROM logistica.tb_contratosmantenimiento c
 WHERE COALESCE(trim(c.contrato_ruc), '') <> '' AND NOT resources.fn_ruc_valido(c.contrato_ruc)
UNION ALL
SELECT 'Institución (RUC)', 1, 'RUC', s.sistema_ruc, s.sistema_nombre, NULL
  FROM admin.tb_sistema s
 WHERE COALESCE(trim(s.sistema_ruc), '') <> '' AND NOT resources.fn_ruc_valido(s.sistema_ruc)
ORDER BY 1, 6 DESC NULLS LAST, 5;
