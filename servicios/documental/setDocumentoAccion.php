<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/gestionDocumental.php';
// POST { documento_id, accion, usuario_destino_id, comentario } -> { msg, documento_numero? }
// Acciones (las permitidas para el usuario las devuelve getDocumento.php en "acciones"):
//   enviar_revision (a usuario_destino_id), enviar_firma, aprobar, devolver (con comentario), emitir, descartar (borrador),
//   reasignar (a usuario_destino_id; sale de mi bandeja), informar (copia a usuario_destino_id; sigue en mi bandeja),
//   archivar (con comentario opcional), anular (DOC_ANULAR, con motivo).
// Privilegio: DOC_BANDEJA (anular: DOC_ANULAR).
apiMetodo(['POST']);
$p = apiCuerpoJson();
$db = null;
try {
    $usuario = authUsuarioId();
    if ($usuario === null) {
        jsonResponse(['error' => 'No autorizado'], 403);
    }
    $db = new Database();
    requirePermiso($db, 'DOC_BANDEJA');
    $siglas = gdSiglas(parametro($db, 'DOC_SIGLAS_INSTITUCION', institucion($db)['sistema_siglas']), 'Las siglas de la institución (parámetro DOC_SIGLAS_INSTITUCION)');
    $digitos = (int) parametro($db, 'DOC_NUMERO_DIGITOS', 3);
    $permisos = permisosUsuario($db);
    $id = (int) prop($p, 'documento_id', 0);
    $accion = (string) prop($p, 'accion', '');
    $comentario = gdTexto(prop($p, 'comentario'));
    $destino = (int) prop($p, 'usuario_destino_id', 0) ?: null;

    $db->beginTransaction();
    $doc = $id ? gdDocumento($db, $id, true) : null;
    if (!$doc || !gdPuedeVer($db, $doc, $usuario, $permisos)) {
        $db->cancelTransaction();
        jsonResponse(['error' => 'Documento no encontrado'], 404);
    }
    $permitidas = gdAcciones([
        'estado' => $doc['documento_estado'],
        'es_creador' => (int) $doc['fk_usuario_crea'] === $usuario,
        'es_firmante' => (int) ($doc['fk_usuario_firmante'] ?? 0) === $usuario,
        'pendiente' => gdPendienteDe($db, $id, $usuario),
        'puede_redactar' => in_array('DOC_REDACTAR', $permisos, true),
        'puede_anular' => in_array('DOC_ANULAR', $permisos, true),
    ]);
    if (!in_array($accion, $permitidas, true) || $accion === 'editar' || $accion === 'responder') {
        throw new ValidacionException('Acción no permitida para este documento en su estado actual');
    }
    $cambiarEstado = function (string $estado) use ($db, $id) {
        $db->query('UPDATE documental.tb_documentos SET documento_estado = :e, documento_actualizado = now() WHERE documento_id = :id');
        $db->bind(':e', $estado);
        $db->bind(':id', $id);
        $db->execute();
    };
    $numero = null;
    switch ($accion) {
        case 'enviar_revision':
            $revisor = gdUsuarioActivo($db, $destino, 'a quién revisa');
            if ((int) $revisor['usuario_id'] === $usuario) {
                throw new ValidacionException('Seleccione a otra persona para la revisión');
            }
            $cambiarEstado('EN_REVISION');
            gdRecorrido($db, $id, 'REVISION', $usuario, (int) $revisor['usuario_id'], $comentario, 'PENDIENTE');
            $msg = 'Enviado a revisión';
            break;
        case 'enviar_firma':
        case 'aprobar':
            if (!$doc['fk_usuario_firmante']) {
                throw new ValidacionException('El documento no tiene quién firma');
            }
            gdValidarParaEmitir($doc, gdDestinatarios($db, $id));
            gdUsuarioActivo($db, (int) $doc['fk_usuario_firmante'], 'quién firma');
            gdCerrarPendientes($db, $id, $usuario, 'ATENDIDO', ['REVISION']);
            $cambiarEstado('POR_FIRMAR');
            gdRecorrido($db, $id, $accion === 'aprobar' ? 'APROBADO' : 'REVISION', $usuario, (int) $doc['fk_usuario_firmante'], $comentario);
            $msg = 'Enviado para firma';
            break;
        case 'devolver':
            if ($comentario === null) {
                throw new ValidacionException('Indique qué se debe corregir');
            }
            gdCerrarPendientes($db, $id, $usuario, 'ATENDIDO', ['REVISION']);
            $cambiarEstado('BORRADOR');
            gdRecorrido($db, $id, 'DEVUELTO', $usuario, (int) $doc['fk_usuario_crea'], $comentario);
            $msg = 'Devuelto a quien lo redactó';
            break;
        case 'emitir':
            $numero = gdEmitir($db, $doc, $usuario, $siglas, $digitos);
            $msg = "Documento emitido con el número $numero";
            break;
        case 'descartar':
            $cambiarEstado('ANULADO');
            gdRecorrido($db, $id, 'ANULADO', $usuario, null, $comentario ?? 'Borrador descartado');
            $msg = 'Borrador descartado';
            break;
        case 'reasignar':
        case 'informar':
            $a = gdUsuarioActivo($db, $destino, $accion === 'reasignar' ? 'a quién reasigna' : 'a quién informa');
            if ((int) $a['usuario_id'] === $usuario) {
                throw new ValidacionException('Seleccione a otra persona');
            }
            if ($accion === 'reasignar') {
                gdCerrarPendientes($db, $id, $usuario, 'ATENDIDO', GD_ACCIONES_ENTRADA);
            }
            gdRecorrido($db, $id, $accion === 'reasignar' ? 'REASIGNADO' : 'INFORMADO', $usuario, (int) $a['usuario_id'], $comentario,
                'PENDIENTE', $a['direccion_id'] ? (int) $a['direccion_id'] : null);
            $msg = ($accion === 'reasignar' ? 'Reasignado a ' : 'Informado a ') . $a['usuario_nombre'];
            break;
        case 'archivar':
            gdCerrarPendientes($db, $id, $usuario, 'ARCHIVADO', GD_ACCIONES_ENTRADA);
            gdRecorrido($db, $id, 'ARCHIVADO', $usuario, null, $comentario);
            $msg = 'Documento archivado';
            break;
        case 'anular':
            if ($comentario === null) {
                throw new ValidacionException('Indique el motivo de la anulación');
            }
            $db->query("UPDATE documental.tb_documentos SET documento_estado = 'ANULADO', documento_anulado_motivo = :m, documento_actualizado = now()
                         WHERE documento_id = :id");
            $db->bind(':m', $comentario);
            $db->bind(':id', $id);
            $db->execute();
            gdCerrarPendientes($db, $id, null, 'ATENDIDO');
            gdRecorrido($db, $id, 'ANULADO', $usuario, null, $comentario);
            $msg = 'Documento anulado (el número no se reutiliza)';
            break;
        default:
            throw new ValidacionException('Acción desconocida');
    }
    $db->endTransaction();
    jsonResponse(array_filter(['msg' => $msg, 'id' => $id, 'documento_numero' => $numero]));
} catch (Throwable $e) {
    if ($db) {
        try { $db->cancelTransaction(); } catch (Throwable $x) {}
    }
    apiError($e, 'No se pudo completar la acción');
}
