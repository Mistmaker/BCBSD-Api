<?php
require_once __DIR__ . '/../../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../../classes/ordenesTrabajo.php';
// POST -> emite una orden por cada unidad: { vehiculos: [vehiculo_id...], orden_tipo_trabajo, orden_destino, orden_fecha_emision,
//         orden_valido_hasta, responsable_id, responsable_cargo, director_id, director_cargo, orden_observaciones }
//         -> { lote, ordenes: [{ orden_id, orden_codigo, orden_serie, fk_vehiculo_id }] }
// PUT  -> edita una orden EMITIDA (con orden_id y fk_vehiculo_id); conserva su número.
//         Anular: { orden_id, orden_estado: 'ANULADA', orden_motivo_anulacion }.
// Privilegio: ADM_ORDEN_TRABAJO_GESTIONAR.
$metodo = apiMetodo(['POST', 'PUT']);
$o = apiCuerpoJson();
$db = null;
try {
    $usuario = authUsuarioId();
    if ($usuario === null) {
        jsonResponse(['error' => 'No autorizado'], 403);
    }
    $db = new Database();
    requirePermiso($db, 'ADM_ORDEN_TRABAJO_GESTIONAR');
    // Parámetros e institución antes de preparar otras consultas
    $siglas = institucion($db)['sistema_siglas'];
    $tipos = mantLista(parametro($db, 'ODT_TIPOS_TRABAJO', 'LAVADA COMPLETA'));
    $continuar = (string) parametro($db, 'ODT_CONTINUAR_NUMERACION', '');
    $id = (int) prop($o, 'orden_id', 0);

    // Anulación
    if ($metodo === 'PUT' && prop($o, 'orden_estado') === 'ANULADA') {
        $motivo = trim(preg_replace('/\s+/u', ' ', (string) prop($o, 'orden_motivo_anulacion', '')));
        if ($motivo === '') {
            throw new ValidacionException('Indique el motivo de la anulación');
        }
        $db->query("UPDATE logistica.tb_ordenestrabajo SET orden_estado = 'ANULADA', orden_motivo_anulacion = :m,
                           orden_fecha_anulacion = now()::timestamp(0), fk_usuario_anula = :u
                     WHERE orden_id = :id AND orden_estado = 'EMITIDA' RETURNING orden_codigo");
        $db->bind(':m', $motivo);
        $db->bind(':u', $usuario);
        $db->bind(':id', $id);
        $fila = $db->single();
        $fila ? jsonResponse(['msg' => 'Orden de trabajo anulada', 'orden_id' => $id, 'orden_codigo' => $fila['orden_codigo']])
              : jsonResponse(['error' => 'No encontrada', 'msg' => 'La orden no existe o ya está anulada'], 404);
    }

    $d = odtValidar($o, $tipos, $metodo === 'POST');
    $db->beginTransaction();
    // Las unidades deben existir y estar activas
    $db->query("SELECT vehiculo_id FROM administrativo.tb_vehiculos
                 WHERE vehiculo_id = ANY (CAST(:ids AS int[])) AND upper(COALESCE(vehiculo_estado, 'ACTIVO')) NOT IN ('INACTIVO', 'BAJA', 'ELIMINADO', 'DADO DE BAJA')");
    $db->bind(':ids', '{' . implode(',', $d['vehiculos']) . '}');
    if (count($db->resultset()) !== count($d['vehiculos'])) {
        throw new ValidacionException('Una de las unidades seleccionadas no existe o no está activa');
    }

    if ($metodo === 'PUT') {
        $db->query('SELECT orden_estado, orden_codigo, orden_anio FROM logistica.tb_ordenestrabajo WHERE orden_id = :id FOR UPDATE');
        $db->bind(':id', $id);
        $actual = $db->single();
        if (!$actual) {
            $db->cancelTransaction();
            jsonResponse(['error' => 'Orden de trabajo no encontrada'], 404);
        }
        if ($actual['orden_estado'] !== 'EMITIDA') {
            throw new ValidacionException('Una orden anulada no se puede editar');
        }
        if ((int) substr($d['emision'], 0, 4) !== (int) $actual['orden_anio']) {
            throw new ValidacionException('La fecha de emisión debe quedar en el año del número de la orden (' . $actual['orden_anio'] . ')');
        }
        $db->query('UPDATE logistica.tb_ordenestrabajo SET fk_vehiculo_id = :v, orden_tipo_trabajo = :t, orden_destino = :de, orden_fecha_emision = :fe,
                           orden_valido_hasta = :vh, responsable_id = :r, responsable_cargo = :rc, director_id = :di, director_cargo = :dc,
                           orden_observaciones = :ob
                     WHERE orden_id = :id');
        $db->bind(':id', $id);
        $db->bind(':v', $d['vehiculos'][0]);
        odtBindComunes($db, $d);
        $db->execute();
        $db->endTransaction();
        jsonResponse(['msg' => 'Orden de trabajo actualizada', 'orden_id' => $id, 'orden_codigo' => $actual['orden_codigo']]);
    }

    // Emisión: una orden por unidad, números consecutivos
    $anio = (int) substr($d['emision'], 0, 4);
    $serie = odtSiguienteSerie($db, $anio, odtContinuacion($continuar, $anio));
    $lote = bin2hex(random_bytes(8));
    $ordenes = [];
    foreach ($d['vehiculos'] as $vehiculo) {
        $codigo = mantCodigo($siglas, ODT_TIPO, $serie, $anio);
        $db->query('INSERT INTO logistica.tb_ordenestrabajo (fk_usuario_id, orden_codigo, orden_anio, orden_serie, orden_lote, fk_vehiculo_id,
                           orden_tipo_trabajo, orden_destino, orden_fecha_emision, orden_valido_hasta, responsable_id, responsable_cargo,
                           director_id, director_cargo, orden_observaciones)
                    VALUES (:u, :c, :an, :se, :lo, :v, :t, :de, :fe, :vh, :r, :rc, :di, :dc, :ob) RETURNING orden_id');
        $db->bind(':u', $usuario);
        $db->bind(':c', $codigo);
        $db->bind(':an', $anio);
        $db->bind(':se', $serie);
        $db->bind(':lo', $lote);
        $db->bind(':v', $vehiculo);
        odtBindComunes($db, $d);
        $ordenes[] = ['orden_id' => (int) $db->single()['orden_id'], 'orden_codigo' => $codigo, 'orden_serie' => $serie, 'fk_vehiculo_id' => $vehiculo];
        $serie++;
    }
    $db->endTransaction();
    $n = count($ordenes);
    jsonResponse(['msg' => $n === 1 ? 'Orden de trabajo emitida' : "$n órdenes de trabajo emitidas", 'lote' => $lote, 'ordenes' => $ordenes], 201);
} catch (Throwable $e) {
    $db?->cancelTransaction();
    apiError($e, 'Error al guardar la orden de trabajo');
}

function odtBindComunes(Database $db, array $d): void
{
    $db->bind(':t', $d['tipo']);
    $db->bind(':de', $d['destino']);
    $db->bind(':fe', $d['emision']);
    $db->bind(':vh', $d['valido_hasta']);
    $db->bind(':r', $d['responsable_id']);
    $db->bind(':rc', $d['responsable_cargo']);
    $db->bind(':di', $d['director_id']);
    $db->bind(':dc', $d['director_cargo']);
    $db->bind(':ob', $d['observaciones']);
}
