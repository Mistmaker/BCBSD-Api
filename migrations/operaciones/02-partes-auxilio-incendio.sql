-- =============================================================================
-- PARTES DE AUXILIO (PA) E INCENDIO (PI): CARACTERÍSTICAS PROPIAS DE CADA TIPO - re-ejecutable, no borra datos
-- Auxilio: tipo de auxilio (clasificación > subclasificación > uso) y posibles causas de esas clasificaciones.
-- Incendio: tipo de incendio, naturaleza del lugar, causas de incendio (una o varias, lista unificada), causante, área,
--           superficie quemada y afectación humana de las víctimas (asfixia, quemaduras, caída, otras).
-- =============================================================================

-- 1. Lista unificada de causas de incendio (clasificación 'Incendio' del catálogo de causas): las 18 del sistema anterior
--    (tb_partes_catalogo_causas_incendio) más Condiciones atmosféricas, Deflagración y MATPEL. "Desconocida" va al final.
INSERT INTO operaciones.tb_partes_catalogo_causas (causa_clasificacion, causa_descripcion, causa_orden)
SELECT 'Incendio', v.descripcion, v.orden
  FROM (VALUES ('Accidente de tránsito', 101), ('Combustión espontánea', 102), ('Condiciones atmosféricas', 103), ('Deflagración', 104),
               ('Derrame de combustible', 105), ('Descuido', 106), ('Desprendimiento de chispas', 107), ('Eléctrica', 108),
               ('Explosión', 109), ('Fuga de gas', 110), ('Imprevisión', 111), ('Instruir a la ciudadanía', 112), ('Intencional', 113),
               ('Maniobras militares', 114), ('MATPEL', 115), ('Propagación de incendio', 116), ('Quema agrícola', 117),
               ('Quema de basura', 118), ('Rayo', 119), ('Vehicular', 120), ('Desconocida', 199)) AS v(descripcion, orden)
 WHERE NOT EXISTS (SELECT 1 FROM operaciones.tb_partes_catalogo_causas c
                    WHERE c.causa_clasificacion = 'Incendio' AND lower(c.causa_descripcion) = lower(v.descripcion));

UPDATE operaciones.tb_partes_catalogo_causas c SET causa_orden = v.orden
  FROM (VALUES ('Accidente de tránsito', 101), ('Combustión espontánea', 102), ('Condiciones atmosféricas', 103), ('Deflagración', 104),
               ('Derrame de combustible', 105), ('Descuido', 106), ('Desprendimiento de chispas', 107), ('Eléctrica', 108),
               ('Explosión', 109), ('Fuga de gas', 110), ('Imprevisión', 111), ('Instruir a la ciudadanía', 112), ('Intencional', 113),
               ('Maniobras militares', 114), ('MATPEL', 115), ('Propagación de incendio', 116), ('Quema agrícola', 117),
               ('Quema de basura', 118), ('Rayo', 119), ('Vehicular', 120), ('Desconocida', 199)) AS v(descripcion, orden)
 WHERE c.causa_clasificacion = 'Incendio' AND lower(c.causa_descripcion) = lower(v.descripcion) AND c.causa_orden < 100;

-- 2. Causas de incendio anteriores que tienen equivalente en la lista unificada: se inactivan (los partes que ya las usan se
--    convierten en el paso 3). Cortocircuito -> Eléctrica; Negligencia -> Descuido.
UPDATE operaciones.tb_partes_catalogo_causas SET causa_estado = 'INACTIVO'
 WHERE causa_clasificacion = 'Incendio' AND causa_descripcion IN ('Cortocircuito', 'Negligencia') AND causa_estado = 'ACTIVO';

-- 3. Partes ya registrados: la causa anterior pasa a su equivalente y el texto original queda en "especifique"
UPDATE operaciones.tb_partes_causas pc
   SET parte_causa_descripcion = v.nueva,
       parte_causa_especifique = COALESCE(NULLIF(trim(pc.parte_causa_especifique), '') || ' (antes: ' || v.anterior || ')', 'Antes: ' || v.anterior),
       fk_causa_id = (SELECT causa_id FROM operaciones.tb_partes_catalogo_causas
                       WHERE causa_clasificacion = 'Incendio' AND causa_descripcion = v.nueva)
  FROM (VALUES ('Cortocircuito', 'Eléctrica'), ('Negligencia', 'Descuido')) AS v(anterior, nueva)
 WHERE pc.parte_causa_clasificacion = 'Incendio' AND pc.parte_causa_descripcion = v.anterior;

COMMENT ON TABLE operaciones.tb_partes_catalogo_causas_incendio IS
    'Lista del sistema anterior. Reemplazada por tb_partes_catalogo_causas (clasificación Incendio); se conserva como histórico';

-- 4. Afectación humana de cada víctima en los partes de incendio (catálogo tb_partes_catalogo_causas_afectacion_humana)
ALTER TABLE operaciones.tb_partes_victimas ADD COLUMN IF NOT EXISTS parte_victima_afectacion text;
COMMENT ON COLUMN operaciones.tb_partes_victimas.parte_victima_afectacion IS
    'Solo partes de incendio: Asfixia, Quemaduras, Caída u Otras';
