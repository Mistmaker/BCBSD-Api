-- =============================================================================
-- CONTRATOS Y MOVIMIENTOS A PARTIR DE LAS ASIGNACIONES DE PUESTO (datos del sistema anterior) - re-ejecutable
-- Va DESPUÉS de la importación de db_cbsd. No modifica ni borra tb_personal_puestos: solo agrega filas IMPORTADO a
-- tthh.tb_personal_contratos y tthh.tb_personal_movimientos (migrations/tthh/02-historial-contratos-puestos.sql).
--
-- 1. Un contrato por asignación que aún no tiene ninguno:
--      tipo = personal_contrato, régimen = personal_regimen_laboral, base legal = personal_baselegal,
--      inicio = personal_fecha_ingreso (sin ella no se genera: queda SIN CONTRATO),
--      fin = personal_fecha_salida (en el sistema anterior es el FIN DEL CONTRATO, no la salida de la institución).
-- 2. Renovaciones hechas en el sistema anterior mientras convivan ambos: si la fecha de salida de la asignación pasó a
--    ser posterior al fin del último contrato importado, se agrega la renovación (inicio = fin anterior + 1 día).
--    Solo para asignaciones que Talento Humano aún no gestiona en este sistema (sin contratos propios ni editados).
-- 3. Movimientos: la primera asignación de cada funcionario es su INGRESO; cada asignación siguiente (por fecha de
--    ingreso) es un CAMBIO DE PUESTO desde la anterior.
-- =============================================================================

-- 1. Contrato inicial de cada asignación heredada sin contratos (en cualquier estado: lo anulado por TTHH no se vuelve a
--    crear). Sin fecha de ingreso no se inventa el inicio: queda SIN CONTRATO para que TTHH lo registre (también las
--    asignaciones creadas en este sistema: ingreso rápido de operadores o cambios de puesto).
INSERT INTO tthh.tb_personal_contratos (fk_personal_id, fk_ppersonal_id, contrato_tipo, contrato_regimen, contrato_fecha_inicio,
                                        contrato_fecha_fin, contrato_baselegal, contrato_observacion, contrato_origen, contrato_registro)
SELECT pp.fk_personal_id, pp.ppersonal_id,
       COALESCE(NULLIF(upper(trim(pp.personal_contrato)), ''), 'CONTRATO OCASIONAL'),
       NULLIF(upper(trim(pp.personal_regimen_laboral)), ''),
       pp.personal_fecha_ingreso,
       -- Una fecha de salida anterior al ingreso es un error del dato heredado: el contrato queda sin fin (se avisa abajo)
       CASE WHEN pp.personal_fecha_salida >= pp.personal_fecha_ingreso THEN pp.personal_fecha_salida END,
       NULLIF(trim(pp.personal_baselegal), ''),
       'Generado de la asignación de puesto del sistema anterior'
           || CASE WHEN pp.personal_fecha_salida < pp.personal_fecha_ingreso
                   THEN ' (la fecha de salida ' || to_char(pp.personal_fecha_salida, 'DD/MM/YYYY') || ' era anterior al ingreso)' ELSE '' END,
       'IMPORTADO', COALESCE(pp.ppersonal_registro, now())
  FROM tthh.tb_personal_puestos pp
 WHERE pp.personal_fecha_ingreso IS NOT NULL
   AND EXISTS (SELECT 1 FROM tthh.tb_personal p WHERE p.personal_id = pp.fk_personal_id)
   AND NOT EXISTS (SELECT 1 FROM tthh.tb_personal_contratos c WHERE c.fk_ppersonal_id = pp.ppersonal_id)
   AND NOT EXISTS (SELECT 1 FROM tthh.tb_personal_movimientos m WHERE m.fk_ppersonal_nuevo = pp.ppersonal_id AND m.movimiento_origen = 'SISTEMA');

-- 2. Renovación registrada en el sistema anterior (sobrescribió la fecha de salida con una posterior)
INSERT INTO tthh.tb_personal_contratos (fk_personal_id, fk_ppersonal_id, contrato_tipo, contrato_regimen, contrato_fecha_inicio,
                                        contrato_fecha_fin, fk_contrato_anterior, contrato_baselegal, contrato_observacion, contrato_origen)
SELECT u.fk_personal_id, u.fk_ppersonal_id, u.contrato_tipo, u.contrato_regimen, u.contrato_fecha_fin + 1, pp.personal_fecha_salida,
       u.contrato_id, COALESCE(NULLIF(trim(pp.personal_baselegal), ''), u.contrato_baselegal),
       'Renovación detectada en el sistema anterior (nueva fecha de salida ' || to_char(pp.personal_fecha_salida, 'DD/MM/YYYY') || ')',
       'IMPORTADO'
  FROM tthh.tb_personal_puestos pp
  JOIN LATERAL (SELECT c.* FROM tthh.tb_personal_contratos c
                 WHERE c.fk_ppersonal_id = pp.ppersonal_id AND c.contrato_estado = 'ACTIVO'
                 ORDER BY c.contrato_fecha_inicio DESC, c.contrato_id DESC LIMIT 1) u ON true
 WHERE u.contrato_origen = 'IMPORTADO' AND u.contrato_fecha_fin IS NOT NULL AND pp.personal_fecha_salida > u.contrato_fecha_fin
   AND NOT EXISTS (SELECT 1 FROM tthh.tb_personal_contratos x
                    WHERE x.fk_ppersonal_id = pp.ppersonal_id AND (x.contrato_origen = 'SISTEMA' OR x.contrato_actualizado IS NOT NULL
                                                                   OR x.contrato_estado = 'ANULADO'))
   AND NOT EXISTS (SELECT 1 FROM tthh.tb_personal_contratos x WHERE x.fk_contrato_anterior = u.contrato_id);

-- 3. Movimientos: ingreso y cambios de puesto según el orden de las asignaciones de cada funcionario
INSERT INTO tthh.tb_personal_movimientos (fk_personal_id, movimiento_tipo, fk_ppersonal_anterior, fk_ppersonal_nuevo, movimiento_fecha,
                                          movimiento_motivo, movimiento_origen, movimiento_registro)
SELECT o.fk_personal_id, CASE WHEN o.anterior IS NULL THEN 'INGRESO' ELSE 'CAMBIO DE PUESTO' END, o.anterior, o.ppersonal_id, o.fecha,
       CASE WHEN o.anterior IS NULL THEN 'Sistema anterior: ingreso'
            ELSE 'Sistema anterior: ' || COALESCE(NULLIF(trim(o.motivo_anterior), ''), 'sin motivo registrado') END,
       'IMPORTADO', COALESCE(o.ppersonal_registro, now())
  FROM (SELECT pp.ppersonal_id, pp.fk_personal_id, pp.ppersonal_registro,
               COALESCE(pp.personal_fecha_ingreso, pp.personal_fecha_registro, pp.ppersonal_registro::date) AS fecha,
               lag(pp.ppersonal_id) OVER w AS anterior, lag(pp.personal_motivo_salida) OVER w AS motivo_anterior
          FROM tthh.tb_personal_puestos pp
         WHERE EXISTS (SELECT 1 FROM tthh.tb_personal p WHERE p.personal_id = pp.fk_personal_id)
        WINDOW w AS (PARTITION BY pp.fk_personal_id
                     ORDER BY COALESCE(pp.personal_fecha_ingreso, pp.personal_fecha_registro, pp.ppersonal_registro::date) NULLS FIRST,
                              pp.ppersonal_id)) o
 WHERE o.fecha IS NOT NULL
   AND NOT EXISTS (SELECT 1 FROM tthh.tb_personal_movimientos m WHERE m.fk_ppersonal_nuevo = o.ppersonal_id);

-- Aviso para revisar en la pantalla de Talento Humano
DO $aviso$
DECLARE
    sin_fecha integer;
    salida_antes integer;
    vencidos integer;
BEGIN
    SELECT count(*) INTO sin_fecha FROM tthh.tb_personal_puestos pp
     WHERE pp.personal_fecha_ingreso IS NULL AND NOT EXISTS (SELECT 1 FROM tthh.tb_personal_contratos c WHERE c.fk_ppersonal_id = pp.ppersonal_id);
    SELECT count(*) INTO salida_antes FROM tthh.tb_personal_contratos WHERE contrato_observacion LIKE '%era anterior al ingreso%';
    SELECT count(*) INTO vencidos FROM tthh.vw_personal_contrato_actual c
      JOIN tthh.vw_personal_en_funciones v ON v.personal_id = c.personal_id
     WHERE c.contrato_situacion IN ('VENCIDO', 'SIN CONTRATO');
    RAISE NOTICE 'Contratos: % asignaciones sin fecha de ingreso ni contrato registrado, % con salida anterior al ingreso, % funcionarios EN FUNCIONES con contrato vencido o sin contrato (Talento Humano > Panel).',
        sin_fecha, salida_antes, vencidos;
END
$aviso$;
