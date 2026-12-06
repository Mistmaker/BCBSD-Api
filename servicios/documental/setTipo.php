<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/gestionDocumental.php';
// POST -> crea; PUT (tipo_id) -> edita { tipo_nombre, tipo_sufijo, tipo_iniciales_firmante, tipo_externo, tipo_orden, tipo_estado }.
// Cambiar el sufijo no modifica los números ya emitidos. Privilegio: DOC_CONFIGURAR.
$metodo = apiMetodo(['POST', 'PUT']);
$p = apiCuerpoJson();
try {
    $db = new Database();
    requirePermiso($db, 'DOC_CONFIGURAR');
    $nombre = gdTexto(prop($p, 'tipo_nombre'));
    if ($nombre === null) {
        throw new ValidacionException('Escriba el nombre del tipo de documento');
    }
    $sufijo = gdSufijo(prop($p, 'tipo_sufijo'));
    $orden = (int) prop($p, 'tipo_orden', 100);
    $id = (int) prop($p, 'tipo_id', 0);
    if ($metodo === 'PUT') {
        $db->query('UPDATE documental.tb_tipos SET tipo_nombre = :n, tipo_sufijo = :s, tipo_iniciales_firmante = :i, tipo_externo = :x,
                           tipo_orden = :o, tipo_estado = :e WHERE tipo_id = :id RETURNING tipo_id');
        $db->bind(':id', $id);
    } else {
        $db->query('INSERT INTO documental.tb_tipos (tipo_nombre, tipo_sufijo, tipo_iniciales_firmante, tipo_externo, tipo_orden, tipo_estado)
                    VALUES (:n, :s, :i, :x, :o, :e) RETURNING tipo_id');
    }
    $db->bind(':n', $nombre);
    $db->bind(':s', $sufijo);
    $db->bind(':i', (bool) prop($p, 'tipo_iniciales_firmante', false));
    $db->bind(':x', (bool) prop($p, 'tipo_externo', false));
    $db->bind(':o', $orden);
    $db->bind(':e', prop($p, 'tipo_estado', 'ACTIVO') === 'INACTIVO' ? 'INACTIVO' : 'ACTIVO');
    $fila = $db->single();
    if (!$fila) {
        jsonResponse(['error' => 'Tipo no encontrado'], 404);
    }
    jsonResponse(['msg' => 'Tipo de documento guardado', 'id' => (int) $fila['tipo_id']]);
} catch (Throwable $e) {
    apiError($e, 'No se pudo guardar el tipo de documento');
}
