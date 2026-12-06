<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/gestionDocumental.php';
// POST multipart: campo "datos" (JSON) + "archivo" (PDF escaneado; obligatorio salvo correspondencia reservada sin abrir).
// datos: { documento_remitente, documento_remitente_cargo, documento_remitente_entidad, documento_fecha (emisión),
//          documento_numero_externo, documento_fecha_recepcion, documento_asunto, documento_anexos, documento_fojas,
//          documento_remitente_direccion, documento_remitente_correo, documento_reservado, fk_tipo_id,
//          destino_direccion_id (por defecto la unidad del parámetro DOC_UNIDAD_VENTANILLA: Jefatura, art. 26.5),
//          destino_usuario_id (reservado: va directo a la persona) }
// -> { id, documento_registro_numero }. Privilegio: DOC_VENTANILLA_REGISTRAR.
apiMetodo(['POST']);
$db = null;
$guardado = null;
try {
    $usuario = authUsuarioId();
    if ($usuario === null) {
        jsonResponse(['error' => 'No autorizado'], 403);
    }
    $db = new Database();
    requirePermiso($db, 'DOC_VENTANILLA_REGISTRAR');
    $siglas = gdSiglas(parametro($db, 'DOC_SIGLAS_INSTITUCION', institucion($db)['sistema_siglas']), 'Las siglas de la institución (parámetro DOC_SIGLAS_INSTITUCION)');
    $siglasRegistro = gdSiglas(parametro($db, 'DOC_SIGLAS_REGISTRO', 'RE'), 'Las siglas del registro (parámetro DOC_SIGLAS_REGISTRO)');
    $digitos = (int) parametro($db, 'DOC_NUMERO_DIGITOS', 3);
    $maxMb = min((int) parametro($db, 'DOC_ESCANEO_MAX_MB', 20), docLimiteSubidaMb());
    $siglasVentanilla = (string) parametro($db, 'DOC_UNIDAD_VENTANILLA', 'JB');

    $p = json_decode($_POST['datos'] ?? '');
    if (!is_object($p)) {
        throw new ValidacionException('Datos del registro inválidos');
    }
    $v = gdValidarVentanilla($p);
    $archivo = $_FILES['archivo'] ?? null;
    $hayArchivo = $archivo && ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    if ($hayArchivo || !$v['reservado']) {
        docValidarPdf($archivo, $maxMb);
    }
    // Destino: unidad indicada o la de ventanilla; o directamente un usuario (reservado / personal)
    $direccionDestino = $v['destino_id'];
    if (!$direccionDestino && !$v['destino_usuario_id']) {
        $u = gdUnidadPorSiglas($db, $siglasVentanilla);
        if (!$u) {
            throw new ValidacionException("No existe la unidad con siglas $siglasVentanilla (parámetro DOC_UNIDAD_VENTANILLA): complétela en Organigrama");
        }
        $direccionDestino = (int) $u['direccion_id'];
    }
    if ($v['destino_usuario_id']) {
        $destino = (int) gdUsuarioActivo($db, $v['destino_usuario_id'], 'el destinatario')['usuario_id'];
    } else {
        $destino = gdTitular($db, $direccionDestino);
        if (!$destino) {
            throw new ValidacionException('La unidad de destino no tiene titular con usuario: desígnelo en Gestión documental > Organigrama');
        }
    }
    if ($v['tipo_id']) {
        $db->query('SELECT 1 FROM documental.tb_tipos WHERE tipo_id = :t');
        $db->bind(':t', $v['tipo_id']);
        if (!$db->single()) {
            throw new ValidacionException('El tipo de documento no existe');
        }
    }

    $db->beginTransaction();
    $anio = (int) date('Y', strtotime($v['recepcion']));
    $numero = gdNumeroRegistro($siglas, $siglasRegistro, $anio, gdSiguienteRegistro($db, $anio), $digitos);
    $db->query("INSERT INTO documental.tb_documentos (documento_origen, documento_estado, fk_tipo_id, documento_registro_numero, documento_fecha,
                       documento_asunto, fk_usuario_crea, documento_anexos, documento_fojas, documento_remitente, documento_remitente_cargo,
                       documento_remitente_entidad, documento_numero_externo, documento_fecha_recepcion, documento_remitente_direccion,
                       documento_remitente_correo, documento_reservado)
                VALUES ('EXTERNO', 'RECIBIDO', :t, :n, :f, :a, :u, :x, :fo, :r, :rc, :re, :ne, :fr, :rd, :co, :res) RETURNING documento_id");
    $db->bind(':t', $v['tipo_id']);
    $db->bind(':n', $numero);
    $db->bind(':f', $v['fecha']);
    $db->bind(':a', $v['asunto']);
    $db->bind(':u', $usuario);
    $db->bind(':x', $v['anexos']);
    $db->bind(':fo', $v['fojas']);
    $db->bind(':r', $v['remitente']);
    $db->bind(':rc', $v['cargo']);
    $db->bind(':re', $v['entidad']);
    $db->bind(':ne', $v['numero_externo']);
    $db->bind(':fr', $v['recepcion']);
    $db->bind(':rd', $v['direccion']);
    $db->bind(':co', $v['correo']);
    $db->bind(':res', $v['reservado']);
    $id = (int) $db->single()['documento_id'];
    gdGuardarDestinatarios($db, $id, [['tipo' => 'PARA', 'direccion_id' => $v['destino_usuario_id'] ? null : $direccionDestino,
                                       'usuario_id' => $v['destino_usuario_id'], 'nombre' => null, 'cargo' => null, 'entidad' => null]]);
    gdRecorrido($db, $id, 'RECIBIDO', $usuario, $destino, $v['reservado'] ? 'Reservado: entregar sin abrir' : null, 'PENDIENTE', $direccionDestino);
    if ($hayArchivo) {
        $guardado = docGuardar($archivo['tmp_name'], 'documental', docNombre('documental', [$numero]));
        $db->query('UPDATE documental.tb_documentos SET documento_archivo = :a WHERE documento_id = :id');
        $db->bind(':a', $guardado);
        $db->bind(':id', $id);
        $db->execute();
    }
    $db->endTransaction();
    jsonResponse(['msg' => "Registrado con el número $numero", 'id' => $id, 'documento_registro_numero' => $numero]);
} catch (Throwable $e) {
    if ($db) {
        try { $db->cancelTransaction(); } catch (Throwable $x) {}
    }
    if ($guardado && docExiste($guardado)) {
        @unlink(docRutaAbsoluta($guardado));
    }
    apiError($e, 'No se pudo registrar el documento');
}
