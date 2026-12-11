<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/gestionDocumental.php';
// PUT { fk_direccion_id, fk_tipo_id, secuencia_anio, secuencia_ultimo } -> fija el último número usado (p. ej. 4800: el siguiente
// memorando será 4801). No puede ser menor al mayor número ya emitido en el sistema. Privilegio: DOC_CONFIGURAR.
apiMetodo(['PUT', 'POST']);
$p = apiCuerpoJson();
try {
    $db = new Database();
    requirePermiso($db, 'DOC_CONFIGURAR');
    $dir = (int) prop($p, 'fk_direccion_id', 0);
    $tipo = (int) prop($p, 'fk_tipo_id', 0);
    $anio = (int) prop($p, 'secuencia_anio', date('Y'));
    $ultimo = prop($p, 'secuencia_ultimo');
    if ($dir < 1 || $tipo < 1) {
        throw new ValidacionException('Seleccione la unidad y el tipo de documento');
    }
    if ($anio < 2000 || $anio > (int) date('Y') + 1) {
        throw new ValidacionException('Año inválido');
    }
    if (!is_numeric($ultimo) || (int) $ultimo != $ultimo || (int) $ultimo < 0 || (int) $ultimo > 999999) {
        throw new ValidacionException('El último número usado debe ser un entero entre 0 y 999999');
    }
    $db->query('SELECT COALESCE(max(documento_serie), 0)::int AS m FROM documental.tb_documentos
                 WHERE fk_direccion_id = :d AND fk_tipo_id = :t AND documento_anio = :a');
    $db->bind(':d', $dir);
    $db->bind(':t', $tipo);
    $db->bind(':a', $anio);
    $maximo = (int) $db->single()['m'];
    if ((int) $ultimo < $maximo) {
        throw new ValidacionException("Ya se emitió el número $maximo en el sistema: el último número no puede ser menor");
    }
    $db->query('INSERT INTO documental.tb_secuencias (fk_direccion_id, fk_tipo_id, secuencia_anio, secuencia_ultimo) VALUES (:d, :t, :a, :u)
                ON CONFLICT (fk_direccion_id, fk_tipo_id, secuencia_anio) DO UPDATE SET secuencia_ultimo = EXCLUDED.secuencia_ultimo');
    $db->bind(':d', $dir);
    $db->bind(':t', $tipo);
    $db->bind(':a', $anio);
    $db->bind(':u', (int) $ultimo);
    $db->execute();
    jsonResponse(['msg' => 'Numeración actualizada: el siguiente será el ' . ((int) $ultimo + 1)]);
} catch (Throwable $e) {
    apiError($e, 'No se pudo actualizar la numeración');
}
