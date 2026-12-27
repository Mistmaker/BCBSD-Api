<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/partes.php';
// POST -> el despachador crea el encabezado de un parte: queda PENDIENTE hasta que lo complete quien atendió -> { id, parte_numero }
// PUT  -> corrige el encabezado (con parte_id) solo mientras siga PENDIENTE; el tipo, la estación y el año no cambian (son parte del número).
// vehiculos: ids de las unidades enviadas. El responsable de despacho es el usuario conectado, no un dato enviado.
// Privilegio: OPE_DESPACHO.
$metodo = apiMetodo(['POST', 'PUT']);
$p = apiCuerpoJson();
$db = null;
try {
    $usuario = authUsuarioId();
    if ($usuario === null) {
        jsonResponse(['error' => 'No autorizado'], 403);
    }
    $db = new Database();
    requirePermiso($db, 'OPE_DESPACHO');
    $siglas = institucion($db)['sistema_siglas'];
    $d = parteEncabezadoValidar($p);
    $cab = $d['cab'];
    $despachador = partePersonalDeUsuario($db, $usuario);
    $db->beginTransaction();
    if ($metodo === 'PUT') {
        $id = parteEntero(prop($p, 'parte_id'), 'el parte', 1) ?? throw new ValidacionException('Indique el parte');
        $db->query('SELECT * FROM operaciones.tb_partes WHERE parte_id = :id FOR UPDATE');
        $db->bind(':id', $id);
        $actual = $db->single();
        if (!$actual) {
            $db->cancelTransaction();
            jsonResponse(['error' => 'Parte no encontrado'], 404);
        }
        if ($actual['parte_estado'] !== 'PENDIENTE') {
            throw new ValidacionException('El parte ya fue completado: el encabezado no se puede cambiar desde despacho');
        }
        if ($actual['parte_tipo'] !== $cab['parte_tipo'] || (int) $actual['fk_estacion_id'] !== $cab['fk_estacion_id'] || (int) $actual['parte_anio'] !== (int) substr($cab['parte_fecha'], 0, 4)) {
            throw new ValidacionException('No se puede cambiar el tipo, la estación ni el año de un parte ya numerado');
        }
        $numero = $actual['parte_numero'];
        $sets = implode(', ', array_map(fn($c) => "$c = :$c", array_keys($cab)));
        $db->query("UPDATE operaciones.tb_partes SET $sets, parte_actualizado = now(), fk_usuario_actualiza = :usuario WHERE parte_id = :id");
        foreach ($cab as $c => $v) {
            $db->bind(":$c", $v);
        }
        $db->bind(':usuario', $usuario);
        $db->bind(':id', $id);
        $db->execute();
        $db->query('DELETE FROM operaciones.tb_partes_vehiculos WHERE fk_parte_id = :id');
        $db->bind(':id', $id);
        $db->execute();
        $cambios = parteCambios($actual, $cab);
        parteHistorialAgregar($db, $id, $usuario, 'ENCABEZADO CORREGIDO', 'PENDIENTE', 'PENDIENTE', $cambios ? "Cambió: $cambios" : null);
    } else {
        $anio = (int) substr($cab['parte_fecha'], 0, 4);
        $n = parteSiguienteNumero($db, $siglas, $cab['parte_tipo'], $cab['fk_estacion_id'], $anio);
        $numero = $n['numero'];
        $fila = $cab + ['parte_estado' => 'PENDIENTE', 'parte_numero' => $numero, 'parte_anio' => $anio, 'parte_serie' => $n['serie'],
            'fk_usuario_id' => $usuario, 'fk_personal_despacho_id' => $despachador];
        $cols = array_keys($fila);
        $db->query('INSERT INTO operaciones.tb_partes (' . implode(', ', $cols) . ') VALUES (:' . implode(', :', $cols) . ') RETURNING parte_id');
        foreach ($fila as $c => $v) {
            $db->bind(":$c", $v);
        }
        $id = (int) $db->single()['parte_id'];
        parteHistorialAgregar($db, $id, $usuario, 'ENCABEZADO', null, 'PENDIENTE', 'Creado por despacho');
    }
    parteGuardarVehiculos($db, $id, $d['vehiculos']);
    $db->endTransaction();
    jsonResponse(['msg' => $metodo === 'PUT' ? 'Encabezado actualizado' : "Parte $numero creado: queda pendiente de completar", 'id' => $id, 'parte_numero' => $numero],
        $metodo === 'PUT' ? 200 : 201);
} catch (Throwable $e) {
    $db?->cancelTransaction();
    apiError($e, 'Error al guardar el encabezado del parte');
}
