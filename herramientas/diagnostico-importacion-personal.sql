-- =============================================================================
-- DIAGNÓSTICO: ¿las personas y el personal de esta base coinciden con el sistema anterior (db_cbsd)?
-- Solo lee (no cambia nada). Ejecutar en pgAdmin sobre la base nueva, con la extensión dblink.
-- 1) Edite la línea de conexión (misma que la variable "conexion" de script-3.sql).
-- 2) Ejecute todo: el resultado es un resumen con la cantidad de casos y hasta 5 ejemplos de cada uno.
-- Compara por CÉDULA (persona_doc_identidad), que es lo que identifica a la persona en ambas bases.
-- =============================================================================
CREATE EXTENSION IF NOT EXISTS dblink;
SELECT dblink_connect('diag', 'dbname=db_cbsd host=localhost port=5432 user=postgres password=CAMBIAR');  -- <<< EDITE

CREATE TEMP TABLE leg_personas AS
SELECT * FROM dblink('diag', $$ SELECT persona_id, upper(trim(persona_doc_identidad)), upper(trim(concat_ws(' ', persona_apellidos, persona_nombres))) FROM resources.tb_personas $$)
    AS t (persona_id integer, cedula text, nombre text);
CREATE TEMP TABLE leg_personal AS
SELECT * FROM dblink('diag', $$ SELECT p.personal_id, p.fk_persona_id, upper(trim(pe.persona_doc_identidad)), p.personal_estado
                                   FROM tthh.tb_personal p LEFT JOIN resources.tb_personas pe ON pe.persona_id = p.fk_persona_id $$)
    AS t (personal_id integer, fk_persona_id integer, cedula text, estado text);
CREATE TEMP TABLE leg_pp AS
SELECT * FROM dblink('diag', $$ SELECT pp.ppersonal_id, pp.fk_personal_id, pp.fk_puesto_id, upper(trim(pe.persona_doc_identidad)), pp.ppersonal_estado
                                   FROM tthh.tb_personal_puestos pp JOIN tthh.tb_personal p ON p.personal_id = pp.fk_personal_id
                                   LEFT JOIN resources.tb_personas pe ON pe.persona_id = p.fk_persona_id $$)
    AS t (ppersonal_id integer, fk_personal_id integer, fk_puesto_id integer, cedula text, estado text);
CREATE TEMP TABLE leg_usuarios AS
SELECT * FROM dblink('diag', $$ SELECT u.usuario_id, u.usuario_login, upper(trim(pe.persona_doc_identidad))
                                   FROM admin.tb_usuarios u LEFT JOIN resources.tb_personas pe ON pe.persona_id = u.fk_persona_id $$)
    AS t (usuario_id integer, login text, cedula text);
SELECT dblink_disconnect('diag');

WITH
nue_personas AS (SELECT persona_id, upper(trim(persona_doc_identidad)) AS cedula, upper(trim(concat_ws(' ', persona_apellidos, persona_nombres))) AS nombre
                   FROM resources.tb_personas),
c1 AS (SELECT l.persona_id, l.cedula, l.nombre AS anterior, n.cedula AS cedula_nueva, n.nombre AS nueva
         FROM leg_personas l JOIN nue_personas n USING (persona_id) WHERE n.cedula IS DISTINCT FROM l.cedula),
c2 AS (SELECT l.* FROM leg_personas l WHERE NOT EXISTS (SELECT 1 FROM nue_personas n WHERE n.cedula = l.cedula)),
c3 AS (SELECT cedula, count(*) AS veces, string_agg(persona_id::text, ',' ORDER BY persona_id) AS ids FROM nue_personas
        WHERE cedula <> '' GROUP BY cedula HAVING count(*) > 1),
c4 AS (SELECT l.personal_id, l.cedula AS cedula_anterior, upper(trim(pe.persona_doc_identidad)) AS cedula_nueva
         FROM leg_personal l JOIN tthh.tb_personal p USING (personal_id) LEFT JOIN resources.tb_personas pe ON pe.persona_id = p.fk_persona_id
        WHERE upper(trim(pe.persona_doc_identidad)) IS DISTINCT FROM l.cedula),
c5 AS (SELECT l.ppersonal_id, l.cedula AS cedula_anterior, upper(trim(pe.persona_doc_identidad)) AS cedula_nueva
         FROM leg_pp l JOIN tthh.tb_personal_puestos pp USING (ppersonal_id) JOIN tthh.tb_personal p ON p.personal_id = pp.fk_personal_id
         LEFT JOIN resources.tb_personas pe ON pe.persona_id = p.fk_persona_id
        WHERE upper(trim(pe.persona_doc_identidad)) IS DISTINCT FROM l.cedula OR pp.fk_puesto_id IS DISTINCT FROM l.fk_puesto_id),
c6 AS (SELECT l.usuario_id, l.login, l.cedula AS cedula_anterior, upper(trim(pe.persona_doc_identidad)) AS cedula_nueva
         FROM leg_usuarios l JOIN admin.tb_usuarios u USING (usuario_id) LEFT JOIN resources.tb_personas pe ON pe.persona_id = u.fk_persona_id
        WHERE upper(trim(pe.persona_doc_identidad)) IS DISTINCT FROM l.cedula),
c7 AS (SELECT l.* FROM leg_personal l WHERE NOT EXISTS (SELECT 1 FROM tthh.tb_personal p WHERE p.personal_id = l.personal_id))
SELECT 1 AS n, 'Personas: el mismo ID es otra persona (cédula distinta)' AS revision, (SELECT count(*) FROM c1) AS casos,
       (SELECT string_agg(format('id %s: antes %s %s / ahora %s %s', persona_id, cedula, anterior, cedula_nueva, nueva), ' | ') FROM (SELECT * FROM c1 ORDER BY persona_id LIMIT 5) x) AS ejemplos
UNION ALL SELECT 2, 'Personas del sistema anterior que no están (por cédula)', (SELECT count(*) FROM c2),
       (SELECT string_agg(format('%s %s', cedula, nombre), ' | ') FROM (SELECT * FROM c2 ORDER BY persona_id LIMIT 5) x)
UNION ALL SELECT 3, 'Cédulas repetidas en la base nueva', (SELECT count(*) FROM c3),
       (SELECT string_agg(format('%s x%s (ids %s)', cedula, veces, ids), ' | ') FROM (SELECT * FROM c3 LIMIT 5) x)
UNION ALL SELECT 4, 'Personal: la ficha apunta a otra persona', (SELECT count(*) FROM c4),
       (SELECT string_agg(format('personal %s: antes %s / ahora %s', personal_id, cedula_anterior, cedula_nueva), ' | ') FROM (SELECT * FROM c4 ORDER BY personal_id LIMIT 5) x)
UNION ALL SELECT 5, 'Puestos asignados: otra persona u otro puesto', (SELECT count(*) FROM c5),
       (SELECT string_agg(format('ppersonal %s: antes %s / ahora %s', ppersonal_id, cedula_anterior, cedula_nueva), ' | ') FROM (SELECT * FROM c5 ORDER BY ppersonal_id LIMIT 5) x)
UNION ALL SELECT 6, 'Usuarios: el mismo ID es de otra persona', (SELECT count(*) FROM c6),
       (SELECT string_agg(format('usuario %s %s: antes %s / ahora %s', usuario_id, login, cedula_anterior, cedula_nueva), ' | ') FROM (SELECT * FROM c6 ORDER BY usuario_id LIMIT 5) x)
UNION ALL SELECT 7, 'Fichas de personal del sistema anterior que no están (por ID)', (SELECT count(*) FROM c7),
       (SELECT string_agg(format('personal %s (%s)', personal_id, cedula), ' | ') FROM (SELECT * FROM c7 ORDER BY personal_id LIMIT 5) x)
UNION ALL SELECT 8, 'Totales: personas anterior / nueva', (SELECT count(*) FROM leg_personas), (SELECT count(*)::text FROM resources.tb_personas)
UNION ALL SELECT 9, 'Totales: personal anterior / nueva', (SELECT count(*) FROM leg_personal), (SELECT count(*)::text FROM tthh.tb_personal)
ORDER BY 1;
