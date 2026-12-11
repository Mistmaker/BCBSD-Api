<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/gestionDocumental.php';
// POST -> crea una unidad { direccion_nombre, direccion_codigo, direccion_tipo, direccion_siglas, fk_direccion_id, fk_usuario_titular }
// PUT  -> edita { direccion_id, ... } (también direccion_estado ACTIVO|INACTIVO). Las siglas son únicas; la unidad superior no
//         puede crear ciclos. fk_usuario_titular vacío = el jefe en funciones del puesto de dirección.
// Privilegio: DOC_CONFIGURAR.
$metodo = apiMetodo(['POST', 'PUT']);
$p = apiCuerpoJson();
try {
    $usuario = authUsuarioId();
    $db = new Database();
    requirePermiso($db, 'DOC_CONFIGURAR');
    $id = (int) prop($p, 'direccion_id', 0);
    $nombre = gdTexto(prop($p, 'direccion_nombre'));
    if ($nombre === null) {
        throw new ValidacionException('Escriba el nombre de la unidad');
    }
    $siglas = gdTexto(prop($p, 'direccion_siglas')) === null ? null : gdSiglas(prop($p, 'direccion_siglas'), 'Las siglas de la unidad');
    $codigo = gdTexto(prop($p, 'direccion_codigo')) ?? $siglas;
    if ($codigo === null) {
        throw new ValidacionException('Escriba el código o las siglas de la unidad');
    }
    $tipo = gdTexto(prop($p, 'direccion_tipo')) ?? 'DIRECCION';
    $estado = prop($p, 'direccion_estado', 'ACTIVO') === 'INACTIVO' ? 'INACTIVO' : 'ACTIVO';
    $padre = (int) prop($p, 'fk_direccion_id', 0) ?: null;
    $titular = (int) prop($p, 'fk_usuario_titular', 0) ?: null;
    if ($titular) {
        gdUsuarioActivo($db, $titular, 'el titular');
    }
    if ($siglas !== null) {
        $db->query('SELECT direccion_nombre FROM tthh.tb_direcciones WHERE upper(direccion_siglas) = :s AND direccion_id <> :id');
        $db->bind(':s', $siglas);
        $db->bind(':id', $id);
        if ($otra = $db->single()) {
            throw new ValidacionException("Las siglas $siglas ya son de la unidad {$otra['direccion_nombre']}");
        }
    }
    $db->query('SELECT direccion_id, fk_direccion_id FROM tthh.tb_direcciones');
    $padres = [];
    foreach ($db->resultset() as $f) {
        $padres[(int) $f['direccion_id']] = $f['fk_direccion_id'] !== null ? (int) $f['fk_direccion_id'] : null;
    }
    if ($padre !== null && !array_key_exists($padre, $padres)) {
        throw new ValidacionException('La unidad superior no existe');
    }
    if ($metodo === 'PUT') {
        if (!array_key_exists($id, $padres)) {
            jsonResponse(['error' => 'Unidad no encontrada'], 404);
        }
        if (gdCreaCiclo($padres, $id, $padre)) {
            throw new ValidacionException('La unidad superior no puede ser la misma unidad ni una que depende de ella');
        }
        $db->query('UPDATE tthh.tb_direcciones SET direccion_nombre = :n, direccion_codigo = :c, direccion_tipo = :t, direccion_estado = :e,
                           direccion_siglas = :s, fk_direccion_id = :p, fk_usuario_titular = :ti WHERE direccion_id = :id');
        $db->bind(':id', $id);
    } else {
        $db->query('INSERT INTO tthh.tb_direcciones (direccion_nombre, direccion_codigo, direccion_tipo, direccion_estado, direccion_siglas,
                           fk_direccion_id, fk_usuario_titular, fk_usuario_id)
                    VALUES (:n, :c, :t, :e, :s, :p, :ti, :u) RETURNING direccion_id');
        $db->bind(':u', $usuario);
    }
    $db->bind(':n', mb_strtoupper($nombre));
    $db->bind(':c', $codigo);
    $db->bind(':t', mb_strtoupper($tipo));
    $db->bind(':e', $estado);
    $db->bind(':s', $siglas);
    $db->bind(':p', $padre);
    $db->bind(':ti', $titular);
    if ($metodo === 'POST') {
        $id = (int) $db->single()['direccion_id'];
    } else {
        $db->execute();
    }
    jsonResponse(['msg' => 'Unidad guardada', 'id' => $id]);
} catch (Throwable $e) {
    apiError($e, 'No se pudo guardar la unidad');
}
