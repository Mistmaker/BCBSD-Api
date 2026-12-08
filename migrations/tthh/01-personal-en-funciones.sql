-- Personal EN FUNCIONES: una sola definición para todos los selects de personal (partes, órdenes de movilización,
-- mantenimiento, abastecimiento, APH, distributivos, petición de materiales...).
-- Re-ejecutable (CREATE OR REPLACE VIEW). No cambia datos.
--
-- Un puesto asignado está vigente cuando:
--   * la asignación (tb_personal_puestos.ppersonal_estado) está EN FUNCIONES,
--   * la ficha del funcionario (tb_personal.personal_estado) está EN FUNCIONES (vacía se toma como EN FUNCIONES),
--   La fecha de salida NO se usa: en el sistema anterior es la del fin del contrato y el funcionario sigue trabajando al
--   renovarlo; quien sale de verdad deja de estar EN FUNCIONES. El historial de contratos y su situación (vencido, por
--   vencer...) están en 02-historial-contratos-puestos.sql y son informativos: no cambian esta regla.
--   * el puesto no está INACTIVO ni ELIMINADO.
-- tthh.vw_personal_simple se mantiene SIN filtro: sirve para mostrar el nombre de quien firmó documentos antiguos.

CREATE OR REPLACE VIEW tthh.vw_personal_puestos_vigentes AS
SELECT pp.ppersonal_id, p.personal_id, pe.persona_id, pe.persona_doc_identidad, pe.persona_apellidos, pe.persona_nombres,
       pu.puesto_id, pu.puesto_nombre, pu.puesto_modalidad, p.fk_estacion_id, pp.personal_fecha_ingreso,
       concat(pe.persona_apellidos, ' ', pe.persona_nombres, ' ', pu.puesto_nombre) AS nombre_completo
  FROM tthh.tb_personal_puestos pp
  JOIN tthh.tb_personal p ON p.personal_id = pp.fk_personal_id
  JOIN resources.tb_personas pe ON pe.persona_id = p.fk_persona_id
  JOIN tthh.tb_puestos pu ON pu.puesto_id = pp.fk_puesto_id
 WHERE upper(trim(pp.ppersonal_estado)) = 'EN FUNCIONES'
   AND upper(trim(COALESCE(p.personal_estado, 'EN FUNCIONES'))) = 'EN FUNCIONES'
   AND upper(trim(COALESCE(pu.puesto_estado, 'ACTIVO'))) NOT IN ('INACTIVO', 'ELIMINADO');

-- Una fila por persona (si quedó con dos fichas o dos puestos vigentes, el ingreso más reciente; a igual fecha, el último registro)
CREATE OR REPLACE VIEW tthh.vw_personal_en_funciones AS
SELECT * FROM (
    SELECT DISTINCT ON (v.persona_id) v.*
      FROM tthh.vw_personal_puestos_vigentes v
     ORDER BY v.persona_id, v.personal_fecha_ingreso DESC NULLS LAST, v.ppersonal_id DESC
) x;
