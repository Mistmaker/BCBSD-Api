-- Hoja de ruta APH (PROVISIONAL): nace de un parte de servicio (auxilio o incendio).
-- Flujo: parte -> hoja de ruta APH -> anexos 002 -> matriz de cobro SPPAT. La versión definitiva irá en el esquema aph,
-- cuando el área la valide; estas tablas (subjefatura.tb_aph_*) se conservan con sus datos.
-- Re-ejecutable. Las hojas registradas antes quedan sin parte hasta que se editen.
ALTER TABLE subjefatura.tb_aph_hojaruta ADD COLUMN IF NOT EXISTS fk_parte_id integer REFERENCES operaciones.tb_partes(parte_id);
ALTER TABLE subjefatura.tb_aph_hojaruta ADD COLUMN IF NOT EXISTS fk_usuario_id integer REFERENCES admin.tb_usuarios(usuario_id);
ALTER TABLE subjefatura.tb_aph_hojaruta ADD COLUMN IF NOT EXISTS aph_hojaruta_actualizado timestamp without time zone;
ALTER TABLE subjefatura.tb_aph_hojaruta ADD COLUMN IF NOT EXISTS fk_usuario_actualiza integer REFERENCES admin.tb_usuarios(usuario_id);
CREATE INDEX IF NOT EXISTS ix_aph_hojaruta_parte ON subjefatura.tb_aph_hojaruta (fk_parte_id);
CREATE INDEX IF NOT EXISTS ix_aph_hojaruta_pacientes_hoja ON subjefatura.tb_aph_hojaruta_pacientes (fk_aph_hojaruta_id);
CREATE INDEX IF NOT EXISTS ix_aph_hojaruta_vehiculos_hoja ON subjefatura.tb_aph_hojaruta_vehiculos (fk_aph_hojaruta_id);
CREATE INDEX IF NOT EXISTS ix_aph_hojaruta_medicamentos_hoja ON subjefatura.tb_aph_hojaruta_medicamentos (fk_aph_hojaruta_id);
COMMENT ON COLUMN subjefatura.tb_aph_hojaruta.fk_parte_id IS 'Parte de servicio del que nace la hoja (obligatorio en las nuevas; vacío en las anteriores)';
