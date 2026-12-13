-- =============================================================================
-- IDENTIFICACIÓN ECUATORIANA - re-ejecutable, no cambia datos
-- Misma regla que classes/identificacion.php (API) y src/app/core/identificacion.ts (front):
--   cédula: 10 dígitos, provincia 01-24 o 30, tercer dígito 0-5, verificador módulo 10;
--   RUC: 13 dígitos; persona natural (tercer dígito 0-5: cédula + establecimiento <> 000), entidad pública (6: módulo 11
--   sobre 8 dígitos, establecimiento <> 0000) o sociedad (9: módulo 11 sobre 9 dígitos, establecimiento <> 000).
-- Las funciones sirven para revisar los datos ya registrados: herramientas/identificaciones-no-validas.sql.
-- =============================================================================

INSERT INTO admin.tb_params (param_key, param_value, param_type, param_name, param_modulo) VALUES
    ('ID_RUC_VERIFICAR_SOCIEDADES', 'SI', 'SI_NO',
     'Identificación: verificar el dígito (módulo 11) de los RUC de entidades públicas y sociedades. NO solo si el SRI emitió un RUC que no lo cumple',
     'GENERAL')
ON CONFLICT (param_key) DO NOTHING;

CREATE OR REPLACE FUNCTION resources.fn_cedula_valida(p_cedula text) RETURNS boolean LANGUAGE plpgsql IMMUTABLE AS $f$
DECLARE
    c text := regexp_replace(COALESCE(p_cedula, ''), '[^0-9]', '', 'g');
    suma integer := 0;
    d integer;
BEGIN
    IF c !~ '^\d{10}$' OR length(regexp_replace(COALESCE(p_cedula, ''), '[^0-9A-Za-z]', '', 'g')) <> 10 THEN
        RETURN false;
    END IF;
    IF NOT (substr(c, 1, 2)::int BETWEEN 1 AND 24 OR substr(c, 1, 2)::int = 30) OR substr(c, 3, 1)::int > 5 THEN
        RETURN false;
    END IF;
    FOR i IN 1..9 LOOP
        d := substr(c, i, 1)::int * CASE WHEN i % 2 = 1 THEN 2 ELSE 1 END;
        suma := suma + CASE WHEN d > 9 THEN d - 9 ELSE d END;
    END LOOP;
    RETURN (10 - suma % 10) % 10 = substr(c, 10, 1)::int;
END
$f$;

CREATE OR REPLACE FUNCTION resources.fn_ruc_valido(p_ruc text, p_verificar_sociedades boolean DEFAULT true) RETURNS boolean
LANGUAGE plpgsql IMMUTABLE AS $f$
DECLARE
    r text := regexp_replace(COALESCE(p_ruc, ''), '[^0-9]', '', 'g');
    tercero integer;
    suma integer := 0;
    resto integer;
    coef integer[];
    n integer;
BEGIN
    IF r !~ '^\d{13}$' OR length(regexp_replace(COALESCE(p_ruc, ''), '[^0-9A-Za-z]', '', 'g')) <> 13 THEN
        RETURN false;
    END IF;
    IF NOT (substr(r, 1, 2)::int BETWEEN 1 AND 24 OR substr(r, 1, 2)::int = 30) THEN
        RETURN false;
    END IF;
    tercero := substr(r, 3, 1)::int;
    IF tercero <= 5 THEN
        RETURN resources.fn_cedula_valida(substr(r, 1, 10)) AND substr(r, 11) <> '000';
    ELSIF tercero = 6 THEN
        coef := ARRAY[3, 2, 7, 6, 5, 4, 3, 2]; n := 8;
        IF substr(r, 10) = '0000' THEN RETURN false; END IF;
    ELSIF tercero = 9 THEN
        coef := ARRAY[4, 3, 2, 7, 6, 5, 4, 3, 2]; n := 9;
        IF substr(r, 11) = '000' THEN RETURN false; END IF;
    ELSE
        RETURN false;
    END IF;
    IF NOT p_verificar_sociedades THEN
        RETURN true;
    END IF;
    FOR i IN 1..n LOOP
        suma := suma + substr(r, i, 1)::int * coef[i];
    END LOOP;
    resto := suma % 11;
    RETURN CASE WHEN resto = 0 THEN 0 ELSE 11 - resto END = substr(r, n + 1, 1)::int;
END
$f$;
COMMENT ON FUNCTION resources.fn_cedula_valida(text) IS 'Cédula ecuatoriana válida (módulo 10); igual que classes/identificacion.php';
COMMENT ON FUNCTION resources.fn_ruc_valido(text, boolean) IS 'RUC ecuatoriano válido (natural, público o sociedad); igual que classes/identificacion.php';
