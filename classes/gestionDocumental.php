<?php
/*
 * Gestión documental (fase 1): numeración, documentos, bandejas, hoja de ruta (recorrido) y ventanilla.
 * Estructura: migrations/documental/01-gestion-documental.sql.
 *
 * Número: {SIGLAS}-{UNIDAD}-{AAAA}-{NNN}-{SUFIJO}; resoluciones y órdenes generales (tipo con iniciales) llevan las
 * iniciales de quien firma después de la unidad: BCBSD-JB-HJPC-2025-024-RA. NNN tiene DOC_NUMERO_DIGITOS dígitos
 * como mínimo y crece sin límite (999 -> 1000). Se asigna al emitir, no al guardar el borrador.
 */
require_once __DIR__ . '/api.php';
require_once __DIR__ . '/documentos.php';

const GD_ESTADOS = ['BORRADOR', 'EN_REVISION', 'POR_FIRMAR', 'EMITIDO', 'RECIBIDO', 'ANULADO'];
const GD_BANDEJAS = ['recibidos', 'revision', 'firmar', 'borradores', 'enviados', 'archivados'];
/** Acciones del recorrido que ponen un documento en la bandeja de entrada de alguien */
const GD_ACCIONES_ENTRADA = ['ENVIADO', 'COPIA', 'REASIGNADO', 'INFORMADO', 'RECIBIDO'];
const GD_PARTICULAS = ['DE', 'DEL', 'LA', 'LAS', 'LOS', 'Y', 'E', 'DA', 'DI', 'VAN', 'VON'];

// ------------------------------------------------------------------ funciones puras

/** Texto en una línea, sin espacios repetidos; null si queda vacío. */
function gdTexto($v): ?string
{
    $t = trim(preg_replace('/\s+/u', ' ', (string) $v));
    return $t === '' ? null : $t;
}

/** Mayúsculas sin tildes (para siglas e iniciales). */
function gdMayusculasSinTildes(string $t): string
{
    return strtr(mb_strtoupper($t, 'UTF-8'), ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N']);
}

/** Iniciales de quien firma: ('Hugo Javier', 'Parra Chávez') -> 'HJPC'. Omite partículas (de, del, la...). */
function gdIniciales(?string $nombres, ?string $apellidos): string
{
    $iniciales = '';
    foreach ([$nombres, $apellidos] as $parte) {
        foreach (preg_split('/[\s\-]+/u', gdMayusculasSinTildes((string) $parte), -1, PREG_SPLIT_NO_EMPTY) as $palabra) {
            $palabra = preg_replace('/[^A-Z]/', '', $palabra);
            if ($palabra !== '' && !in_array($palabra, GD_PARTICULAS, true)) {
                $iniciales .= $palabra[0];
            }
        }
    }
    return $iniciales;
}

/** Siglas válidas (unidad, institución): 'dpce ' -> 'DPCE'. Lanza ValidacionException. */
function gdSiglas(?string $siglas, string $que = 'Las siglas'): string
{
    $s = gdMayusculasSinTildes(trim((string) $siglas));
    if (!preg_match('/^[A-Z][A-Z0-9]{0,9}$/', $s)) {
        throw new ValidacionException("$que deben tener de 1 a 10 letras o números, sin espacios ni guiones (p. ej. DA, DPCE)");
    }
    return $s;
}

/** Sufijo del tipo de documento: 1 a 4 letras (M, MC, O, I, RA, OG). */
function gdSufijo(?string $sufijo): string
{
    $s = gdMayusculasSinTildes(trim((string) $sufijo));
    if (!preg_match('/^[A-Z]{1,4}$/', $s)) {
        throw new ValidacionException('El sufijo debe tener de 1 a 4 letras (p. ej. M, O, RA)');
    }
    return $s;
}

/** Número del documento: ('BCBSD','DA',2026,4801,3,'M') -> 'BCBSD-DA-2026-4801-M'; con iniciales: 'BCBSD-JB-HJPC-2025-024-RA' */
function gdNumero(string $institucion, string $unidad, int $anio, int $serie, int $digitos, string $sufijo, ?string $iniciales = null): string
{
    if ($serie < 1) {
        throw new InvalidArgumentException('La serie debe ser mayor a 0');
    }
    $digitos = max(1, min(6, $digitos));
    $partes = [$institucion, $unidad];
    if ($iniciales !== null && $iniciales !== '') {
        $partes[] = $iniciales;
    }
    array_push($partes, (string) $anio, str_pad((string) $serie, $digitos, '0', STR_PAD_LEFT), $sufijo);
    return implode('-', $partes);
}

/** Número de registro de ventanilla: ('BCBSD','RE',2026,7,3) -> 'BCBSD-RE-2026-007' */
function gdNumeroRegistro(string $institucion, string $siglas, int $anio, int $serie, int $digitos): string
{
    return implode('-', [$institucion, $siglas, $anio, str_pad((string) $serie, max(1, min(6, $digitos)), '0', STR_PAD_LEFT)]);
}

/** '2026-12-06' -> '6 de diciembre de 2026' */
function gdFechaLarga(string $fecha): string
{
    $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $t = strtotime($fecha);
    return (int) date('j', $t) . ' de ' . $meses[(int) date('n', $t) - 1] . ' de ' . date('Y', $t);
}

/**
 * Si poner $padre como unidad superior de $unidad crea un ciclo. $padres: [direccion_id => fk_direccion_id|null].
 */
function gdCreaCiclo(array $padres, int $unidad, ?int $padre): bool
{
    $visto = [];
    for ($actual = $padre; $actual !== null; $actual = $padres[$actual] ?? null) {
        if ($actual === $unidad || isset($visto[$actual])) {
            return true;
        }
        $visto[$actual] = true;
    }
    return false;
}

/**
 * Datos del borrador validados. Devuelve ['tipo_id', 'direccion_id', 'asunto', 'contenido', 'firmante_id', 'respuesta_id',
 * 'anexos', 'destinatarios' => [[tipo PARA|COPIA, direccion_id, usuario_id, nombre, cargo, entidad]]].
 */
function gdValidarBorrador(object $p): array
{
    $tipo = (int) prop($p, 'fk_tipo_id', 0);
    if ($tipo < 1) {
        throw new ValidacionException('Seleccione el tipo de documento');
    }
    $asunto = gdTexto(prop($p, 'documento_asunto'));
    if ($asunto === null) {
        throw new ValidacionException('Escriba el asunto');
    }
    if (mb_strlen($asunto) > 500) {
        throw new ValidacionException('El asunto no puede superar 500 caracteres');
    }
    $contenido = trim(str_replace("\r\n", "\n", (string) prop($p, 'documento_contenido', '')));
    $destinatarios = [];
    $vistos = [];
    foreach ((array) prop($p, 'destinatarios', []) as $i => $d) {
        $d = (object) $d;
        $n = $i + 1;
        $tipoDest = prop($d, 'destinatario_tipo', 'PARA') === 'COPIA' ? 'COPIA' : 'PARA';
        $dir = (int) prop($d, 'fk_direccion_id', 0) ?: null;
        $usr = (int) prop($d, 'fk_usuario_id', 0) ?: null;
        $nombre = gdTexto(prop($d, 'destinatario_nombre'));
        $cargo = gdTexto(prop($d, 'destinatario_cargo'));
        $entidad = gdTexto(prop($d, 'destinatario_entidad'));
        if (!$dir && !$usr && !$nombre && !$entidad) {
            continue; // fila vacía
        }
        if (!$dir && !$usr && !$nombre) {
            throw new ValidacionException("Destinatario $n: indique la unidad, el usuario o el nombre de la persona");
        }
        $clave = $dir ? "d$dir" : ($usr ? "u$usr" : 'n' . mb_strtoupper($nombre . '|' . $entidad));
        if (isset($vistos[$clave])) {
            throw new ValidacionException("Destinatario $n: está repetido");
        }
        $vistos[$clave] = true;
        $destinatarios[] = ['tipo' => $tipoDest, 'direccion_id' => $dir, 'usuario_id' => $usr, 'nombre' => $nombre,
                            'cargo' => $cargo, 'entidad' => $entidad];
    }
    return [
        'tipo_id' => $tipo,
        'direccion_id' => (int) prop($p, 'fk_direccion_id', 0) ?: null,
        'asunto' => $asunto,
        'contenido' => $contenido === '' ? null : $contenido,
        'firmante_id' => (int) prop($p, 'fk_usuario_firmante', 0) ?: null,
        'respuesta_id' => (int) prop($p, 'fk_documento_respuesta_id', 0) ?: null,
        'anexos' => gdTexto(prop($p, 'documento_anexos')),
        'destinatarios' => $destinatarios,
    ];
}

/** Validaciones para emitir (además del borrador): contenido, destinatario principal, unidad con siglas y firmante. */
function gdValidarParaEmitir(array $doc, array $destinatarios): void
{
    if (trim((string) ($doc['documento_contenido'] ?? '')) === '') {
        throw new ValidacionException('El documento no tiene contenido');
    }
    if (!array_filter($destinatarios, fn($d) => ($d['destinatario_tipo'] ?? $d['tipo'] ?? '') === 'PARA')) {
        throw new ValidacionException('Agregue al menos un destinatario principal (PARA)');
    }
    if (empty($doc['fk_direccion_id'])) {
        throw new ValidacionException('Seleccione la unidad que emite el documento');
    }
    if (empty($doc['direccion_siglas'])) {
        throw new ValidacionException('La unidad que emite no tiene siglas: complételas en Gestión documental > Organigrama');
    }
    if (empty($doc['fk_usuario_firmante'])) {
        throw new ValidacionException('Seleccione quién firma el documento');
    }
}

/** Datos de ventanilla validados (Reglamento de Archivo, art. 26.4). */
function gdValidarVentanilla(object $p): array
{
    $remitente = gdTexto(prop($p, 'documento_remitente'));
    $entidad = gdTexto(prop($p, 'documento_remitente_entidad'));
    $asunto = gdTexto(prop($p, 'documento_asunto'));
    $reservado = filter_var(prop($p, 'documento_reservado', false), FILTER_VALIDATE_BOOLEAN);
    if ($remitente === null) {
        throw new ValidacionException('Indique quién remite el documento');
    }
    if ($entidad === null) {
        throw new ValidacionException('Indique la entidad u organización del remitente (o "Particular")');
    }
    if ($asunto === null && !$reservado) {
        throw new ValidacionException('Escriba el asunto');
    }
    $fecha = gdTexto(prop($p, 'documento_fecha'));
    if ($fecha !== null && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) || strtotime($fecha) === false)) {
        throw new ValidacionException('Fecha de emisión inválida');
    }
    if ($fecha !== null && $fecha > date('Y-m-d')) {
        throw new ValidacionException('La fecha de emisión no puede ser posterior a hoy');
    }
    $recepcion = gdTexto(prop($p, 'documento_fecha_recepcion')) ?? date('Y-m-d H:i');
    $recepcion = str_replace('T', ' ', $recepcion);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}( \d{2}:\d{2}(:\d{2})?)?$/', $recepcion) || strtotime($recepcion) === false) {
        throw new ValidacionException('Fecha de recepción inválida');
    }
    if (strtotime($recepcion) > time() + 300) {
        throw new ValidacionException('La fecha de recepción no puede ser futura');
    }
    $correo = gdTexto(prop($p, 'documento_remitente_correo'));
    if ($correo !== null && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        throw new ValidacionException('Correo electrónico del remitente inválido');
    }
    $fojas = prop($p, 'documento_fojas');
    if ($fojas !== null && $fojas !== '' && (!is_numeric($fojas) || (int) $fojas < 0 || (int) $fojas != $fojas)) {
        throw new ValidacionException('El número de fojas debe ser un entero positivo');
    }
    return [
        'remitente' => $remitente,
        'cargo' => gdTexto(prop($p, 'documento_remitente_cargo')),
        'entidad' => $entidad,
        'fecha' => $fecha,
        'numero_externo' => gdTexto(prop($p, 'documento_numero_externo')),
        'recepcion' => $recepcion,
        'asunto' => $asunto ?? 'DOCUMENTO RESERVADO (registrado sin abrir)',
        'anexos' => gdTexto(prop($p, 'documento_anexos')),
        'fojas' => ($fojas === null || $fojas === '') ? null : (int) $fojas,
        'direccion' => gdTexto(prop($p, 'documento_remitente_direccion')),
        'correo' => $correo,
        'reservado' => $reservado,
        'tipo_id' => (int) prop($p, 'fk_tipo_id', 0) ?: null,
        'destino_id' => (int) prop($p, 'destino_direccion_id', 0) ?: null,
        'destino_usuario_id' => (int) prop($p, 'destino_usuario_id', 0) ?: null,
    ];
}

/**
 * Acciones que el usuario puede hacer sobre el documento (el front muestra solo estos botones; el API las vuelve a validar).
 * $ctx: estado, es_creador, es_firmante, pendiente (acción de la fila PENDIENTE del usuario o null), puede_redactar, puede_anular.
 */
function gdAcciones(array $ctx): array
{
    $estado = $ctx['estado'];
    $pendiente = $ctx['pendiente'] ?? null;
    $a = [];
    if ($estado === 'BORRADOR' && $ctx['es_creador']) {
        array_push($a, 'editar', 'enviar_revision');
        $a[] = $ctx['es_firmante'] ? 'emitir' : 'enviar_firma';
        $a[] = 'descartar';
    }
    if ($estado === 'EN_REVISION' && $pendiente === 'REVISION') {
        array_push($a, 'aprobar', 'devolver');
    }
    if ($estado === 'POR_FIRMAR' && $ctx['es_firmante']) {
        array_push($a, 'emitir', 'devolver');
    }
    if (in_array($estado, ['EMITIDO', 'RECIBIDO'], true) && $pendiente !== null && in_array($pendiente, GD_ACCIONES_ENTRADA, true)) {
        array_push($a, 'reasignar', 'informar');
        if ($ctx['puede_redactar']) {
            $a[] = 'responder';
        }
        $a[] = 'archivar';
    }
    if (in_array($estado, ['EMITIDO', 'RECIBIDO'], true) && $ctx['puede_anular']) {
        $a[] = 'anular';
    }
    return $a;
}

// ------------------------------------------------------------------ base de datos

/** Usuario con nombre, puesto y unidad (documental.vw_usuarios). */
function gdUsuario(Database $db, int $usuarioId): ?array
{
    $db->query('SELECT v.*, d.direccion_nombre, d.direccion_siglas FROM documental.vw_usuarios v
                  LEFT JOIN tthh.tb_direcciones d ON d.direccion_id = v.direccion_id WHERE v.usuario_id = :u');
    $db->bind(':u', $usuarioId);
    return $db->single() ?: null;
}

/** Usuario titular de la unidad (designado o jefe en funciones); null si no tiene. */
function gdTitular(Database $db, int $direccionId): ?int
{
    $db->query('SELECT usuario_id FROM documental.vw_titulares WHERE direccion_id = :d');
    $db->bind(':d', $direccionId);
    $f = $db->single();
    return $f && $f['usuario_id'] ? (int) $f['usuario_id'] : null;
}

/** Unidad por siglas (activa); null si no existe. */
function gdUnidadPorSiglas(Database $db, string $siglas): ?array
{
    $db->query("SELECT * FROM tthh.tb_direcciones WHERE upper(direccion_siglas) = upper(:s)
                 ORDER BY (COALESCE(direccion_estado, 'ACTIVO') = 'ACTIVO') DESC, direccion_id LIMIT 1");
    $db->bind(':s', $siglas);
    return $db->single() ?: null;
}

/** Siguiente número de la unidad, tipo y año (atómico: bloquea la fila de la secuencia hasta el fin de la transacción). */
function gdSiguienteSerie(Database $db, int $direccionId, int $tipoId, int $anio): int
{
    $db->query('INSERT INTO documental.tb_secuencias (fk_direccion_id, fk_tipo_id, secuencia_anio, secuencia_ultimo) VALUES (:d, :t, :a, 1)
                ON CONFLICT (fk_direccion_id, fk_tipo_id, secuencia_anio)
                DO UPDATE SET secuencia_ultimo = documental.tb_secuencias.secuencia_ultimo + 1 RETURNING secuencia_ultimo');
    $db->bind(':d', $direccionId);
    $db->bind(':t', $tipoId);
    $db->bind(':a', $anio);
    return (int) $db->single()['secuencia_ultimo'];
}

function gdSiguienteRegistro(Database $db, int $anio): int
{
    $db->query('INSERT INTO documental.tb_secuencias_registro (registro_anio, registro_ultimo) VALUES (:a, 1)
                ON CONFLICT (registro_anio) DO UPDATE SET registro_ultimo = documental.tb_secuencias_registro.registro_ultimo + 1
                RETURNING registro_ultimo');
    $db->bind(':a', $anio);
    return (int) $db->single()['registro_ultimo'];
}

/** Agrega un paso a la hoja de ruta. */
function gdRecorrido(Database $db, int $documentoId, string $accion, ?int $origen, ?int $destino = null, ?string $comentario = null,
                     string $estado = 'INFORMATIVO', ?int $direccionDestino = null): void
{
    $db->query('INSERT INTO documental.tb_recorrido (fk_documento_id, recorrido_accion, fk_usuario_origen, fk_usuario_destino,
                       fk_direccion_destino, recorrido_comentario, recorrido_estado)
                VALUES (:doc, :acc, :o, :d, :dir, :c, :e)');
    $db->bind(':doc', $documentoId);
    $db->bind(':acc', $accion);
    $db->bind(':o', $origen);
    $db->bind(':d', $destino);
    $db->bind(':dir', $direccionDestino);
    $db->bind(':c', $comentario);
    $db->bind(':e', $estado);
    $db->execute();
}

/** Cierra las filas pendientes del usuario (o de todos si $usuario es null) para el documento. */
function gdCerrarPendientes(Database $db, int $documentoId, ?int $usuario, string $estado = 'ATENDIDO', ?array $acciones = null): void
{
    $db->query("UPDATE documental.tb_recorrido SET recorrido_estado = :e, recorrido_atendido = now()
                 WHERE fk_documento_id = :doc AND recorrido_estado = 'PENDIENTE'"
        . ($usuario !== null ? ' AND fk_usuario_destino = :u' : '')
        . ($acciones ? ' AND recorrido_accion = ANY (string_to_array(:acc, \',\'))' : ''));
    $db->bind(':e', $estado);
    $db->bind(':doc', $documentoId);
    if ($usuario !== null) {
        $db->bind(':u', $usuario);
    }
    if ($acciones) {
        $db->bind(':acc', implode(',', $acciones));
    }
    $db->execute();
}

const GD_SELECT_DOCUMENTO = "SELECT d.*, d.documento_fecha::text AS documento_fecha,
       to_char(d.documento_fecha_recepcion, 'YYYY-MM-DD HH24:MI') AS documento_fecha_recepcion,
       to_char(d.documento_registro, 'YYYY-MM-DD HH24:MI') AS documento_registro,
       t.tipo_nombre, t.tipo_sufijo, t.tipo_iniciales_firmante, u.direccion_nombre, u.direccion_siglas,
       cr.usuario_nombre AS creador_nombre, fi.usuario_nombre AS firmante_actual_nombre, fi.puesto_nombre AS firmante_actual_cargo,
       r.documento_numero AS respuesta_a_numero, r.documento_asunto AS respuesta_a_asunto
  FROM documental.tb_documentos d
  LEFT JOIN documental.tb_tipos t ON t.tipo_id = d.fk_tipo_id
  LEFT JOIN tthh.tb_direcciones u ON u.direccion_id = d.fk_direccion_id
  LEFT JOIN documental.vw_usuarios cr ON cr.usuario_id = d.fk_usuario_crea
  LEFT JOIN documental.vw_usuarios fi ON fi.usuario_id = d.fk_usuario_firmante
  LEFT JOIN documental.tb_documentos r ON r.documento_id = d.fk_documento_respuesta_id";

function gdDocumento(Database $db, int $id, bool $bloquear = false): ?array
{
    $db->query(GD_SELECT_DOCUMENTO . ' WHERE d.documento_id = :id' . ($bloquear ? ' FOR UPDATE OF d' : ''));
    $db->bind(':id', $id);
    return $db->single() ?: null;
}

function gdDestinatarios(Database $db, int $id): array
{
    $db->query('SELECT x.*, d.direccion_nombre, d.direccion_siglas, v.usuario_nombre, v.puesto_nombre,
                       COALESCE(x.destinatario_nombre, v.usuario_nombre, tv.usuario_nombre) AS nombre_mostrar,
                       COALESCE(x.destinatario_cargo, v.puesto_nombre,
                                CASE WHEN t.designado THEN \'RESPONSABLE DE \' || d.direccion_nombre END, tv.puesto_nombre,
                                CASE WHEN d.direccion_id IS NOT NULL THEN \'TITULAR DE \' || d.direccion_nombre END) AS cargo_mostrar
                  FROM documental.tb_destinatarios x
                  LEFT JOIN tthh.tb_direcciones d ON d.direccion_id = x.fk_direccion_id
                  LEFT JOIN documental.vw_usuarios v ON v.usuario_id = x.fk_usuario_id
                  LEFT JOIN documental.vw_titulares t ON t.direccion_id = x.fk_direccion_id
                  LEFT JOIN documental.vw_usuarios tv ON tv.usuario_id = t.usuario_id
                 WHERE x.fk_documento_id = :id ORDER BY x.destinatario_tipo DESC, x.destinatario_orden, x.destinatario_id');
    $db->bind(':id', $id);
    return $db->resultset();
}

function gdHojaDeRuta(Database $db, int $id): array
{
    $db->query("SELECT r.recorrido_id, r.recorrido_accion, r.recorrido_estado, r.recorrido_comentario,
                       to_char(r.recorrido_fecha, 'YYYY-MM-DD HH24:MI') AS recorrido_fecha,
                       to_char(r.recorrido_leido, 'YYYY-MM-DD HH24:MI') AS recorrido_leido,
                       to_char(r.recorrido_atendido, 'YYYY-MM-DD HH24:MI') AS recorrido_atendido,
                       r.fk_usuario_origen, o.usuario_nombre AS origen_nombre, o.puesto_nombre AS origen_cargo,
                       r.fk_usuario_destino, de.usuario_nombre AS destino_nombre, de.puesto_nombre AS destino_cargo,
                       u.direccion_nombre AS destino_unidad
                  FROM documental.tb_recorrido r
                  LEFT JOIN documental.vw_usuarios o ON o.usuario_id = r.fk_usuario_origen
                  LEFT JOIN documental.vw_usuarios de ON de.usuario_id = r.fk_usuario_destino
                  LEFT JOIN tthh.tb_direcciones u ON u.direccion_id = r.fk_direccion_destino
                 WHERE r.fk_documento_id = :id ORDER BY r.recorrido_fecha, r.recorrido_id");
    $db->bind(':id', $id);
    return $db->resultset();
}

/** Acción de la fila PENDIENTE más reciente del usuario en el documento (o null). */
function gdPendienteDe(Database $db, int $id, int $usuario): ?string
{
    $db->query("SELECT recorrido_accion FROM documental.tb_recorrido
                 WHERE fk_documento_id = :id AND fk_usuario_destino = :u AND recorrido_estado = 'PENDIENTE'
                 ORDER BY recorrido_fecha DESC, recorrido_id DESC LIMIT 1");
    $db->bind(':id', $id);
    $db->bind(':u', $usuario);
    $f = $db->single();
    return $f ? $f['recorrido_accion'] : null;
}

/**
 * Puede ver el documento: quien lo creó o firma, quien está en la hoja de ruta o es destinatario directo, y ventanilla
 * (solo documentos externos no reservados).
 */
function gdPuedeVer(Database $db, array $doc, int $usuario, array $permisos): bool
{
    if ((int) $doc['fk_usuario_crea'] === $usuario || (int) ($doc['fk_usuario_firmante'] ?? 0) === $usuario) {
        return true;
    }
    if ($doc['documento_origen'] === 'EXTERNO' && !$doc['documento_reservado'] && in_array('DOC_VENTANILLA', $permisos, true)) {
        return true;
    }
    $db->query('SELECT 1 FROM documental.tb_recorrido WHERE fk_documento_id = :id AND (fk_usuario_destino = :u OR fk_usuario_origen = :u)
                UNION ALL SELECT 1 FROM documental.tb_destinatarios WHERE fk_documento_id = :id AND fk_usuario_id = :u LIMIT 1');
    $db->bind(':id', (int) $doc['documento_id']);
    $db->bind(':u', $usuario);
    return (bool) $db->single();
}

/**
 * Bandeja del usuario. Filas: documento + (recibidos/archivados) la fila del recorrido que lo trajo.
 * $buscar filtra por número, registro, asunto o remitente.
 */
function gdBandeja(Database $db, int $usuario, string $bandeja, ?string $buscar = null, int $limite = 200): array
{
    if (!in_array($bandeja, GD_BANDEJAS, true)) {
        throw new ValidacionException('Bandeja desconocida');
    }
    $base = "SELECT d.documento_id, d.documento_numero, d.documento_registro_numero, d.documento_estado, d.documento_origen,
                    d.documento_asunto, d.documento_fecha::text AS documento_fecha, d.documento_reservado,
                    to_char(d.documento_registro, 'YYYY-MM-DD HH24:MI') AS documento_registro, t.tipo_nombre, t.tipo_sufijo,
                    COALESCE(d.documento_remitente, d.documento_firmante_nombre, fi.usuario_nombre) AS remitente,
                    COALESCE(d.documento_remitente_entidad, u.direccion_nombre) AS remitente_unidad,
                    (SELECT string_agg(COALESCE(x.destinatario_nombre, dd.direccion_nombre, xv.usuario_nombre), '; ' ORDER BY x.destinatario_orden)
                       FROM documental.tb_destinatarios x LEFT JOIN tthh.tb_direcciones dd ON dd.direccion_id = x.fk_direccion_id
                       LEFT JOIN documental.vw_usuarios xv ON xv.usuario_id = x.fk_usuario_id
                      WHERE x.fk_documento_id = d.documento_id AND x.destinatario_tipo = 'PARA') AS para";
    $desde = ' FROM documental.tb_documentos d
               LEFT JOIN documental.tb_tipos t ON t.tipo_id = d.fk_tipo_id
               LEFT JOIN tthh.tb_direcciones u ON u.direccion_id = d.fk_direccion_id
               LEFT JOIN documental.vw_usuarios fi ON fi.usuario_id = d.fk_usuario_firmante';
    $filtro = $buscar ? " AND (d.documento_numero ILIKE :q OR d.documento_registro_numero ILIKE :q OR d.documento_asunto ILIKE :q
                              OR d.documento_remitente ILIKE :q OR d.documento_remitente_entidad ILIKE :q)" : '';
    $conRecorrido = ", r.recorrido_id, r.recorrido_accion, r.recorrido_comentario, r.recorrido_estado,
                      to_char(r.recorrido_fecha, 'YYYY-MM-DD HH24:MI') AS recorrido_fecha, r.recorrido_leido IS NOT NULL AS leido,
                      o.usuario_nombre AS enviado_por";
    $joinRecorrido = ' JOIN documental.tb_recorrido r ON r.fk_documento_id = d.documento_id
                       LEFT JOIN documental.vw_usuarios o ON o.usuario_id = r.fk_usuario_origen';
    switch ($bandeja) {
        case 'recibidos':
            $sql = "$base $conRecorrido $desde $joinRecorrido
                    WHERE r.fk_usuario_destino = :u AND r.recorrido_estado = 'PENDIENTE'
                      AND r.recorrido_accion IN ('" . implode("','", GD_ACCIONES_ENTRADA) . "') AND d.documento_estado IN ('EMITIDO', 'RECIBIDO')
                      $filtro ORDER BY r.recorrido_fecha DESC";
            break;
        case 'revision':
            $sql = "$base $conRecorrido $desde $joinRecorrido
                    WHERE r.fk_usuario_destino = :u AND r.recorrido_estado = 'PENDIENTE' AND r.recorrido_accion = 'REVISION'
                      AND d.documento_estado = 'EN_REVISION' $filtro ORDER BY r.recorrido_fecha DESC";
            break;
        case 'firmar':
            $sql = "$base $desde WHERE d.documento_estado = 'POR_FIRMAR' AND d.fk_usuario_firmante = :u $filtro
                    ORDER BY COALESCE(d.documento_actualizado, d.documento_registro) DESC";
            break;
        case 'borradores':
            $sql = "$base $desde WHERE d.documento_estado = 'BORRADOR' AND d.fk_usuario_crea = :u $filtro
                    ORDER BY COALESCE(d.documento_actualizado, d.documento_registro) DESC";
            break;
        case 'enviados':
            $sql = "$base $desde WHERE d.documento_origen = 'INTERNO' AND d.documento_estado <> 'BORRADOR'
                      AND (d.fk_usuario_crea = :u OR (d.fk_usuario_firmante = :u AND d.documento_estado IN ('EMITIDO', 'ANULADO'))) $filtro
                    ORDER BY COALESCE(d.documento_actualizado, d.documento_registro) DESC";
            break;
        default: // archivados y atendidos: la última fila del usuario por documento
            $sql = 'SELECT * FROM (SELECT DISTINCT ON (d.documento_id) ' . substr($base, strlen('SELECT ')) . " $conRecorrido $desde $joinRecorrido
                    WHERE r.fk_usuario_destino = :u AND r.recorrido_estado IN ('ARCHIVADO', 'ATENDIDO')
                      AND NOT EXISTS (SELECT 1 FROM documental.tb_recorrido p WHERE p.fk_documento_id = d.documento_id
                                         AND p.fk_usuario_destino = :u AND p.recorrido_estado = 'PENDIENTE') $filtro
                    ORDER BY d.documento_id, r.recorrido_fecha DESC) x ORDER BY recorrido_fecha DESC";
    }
    $db->query($sql . ' LIMIT ' . max(1, min(1000, $limite)));
    $db->bind(':u', $usuario);
    if ($buscar) {
        $db->bind(':q', '%' . $buscar . '%');
    }
    return $db->resultset();
}

/** Contadores de las bandejas (pendientes) para el panel. */
function gdContadores(Database $db, int $usuario): array
{
    $db->query("SELECT
        (SELECT count(*) FROM documental.tb_recorrido r JOIN documental.tb_documentos d ON d.documento_id = r.fk_documento_id
          WHERE r.fk_usuario_destino = :u AND r.recorrido_estado = 'PENDIENTE' AND d.documento_estado IN ('EMITIDO', 'RECIBIDO')
            AND r.recorrido_accion IN ('" . implode("','", GD_ACCIONES_ENTRADA) . "'))::int AS recibidos,
        (SELECT count(*) FROM documental.tb_recorrido r JOIN documental.tb_documentos d ON d.documento_id = r.fk_documento_id
          WHERE r.fk_usuario_destino = :u AND r.recorrido_estado = 'PENDIENTE' AND d.documento_estado IN ('EMITIDO', 'RECIBIDO')
            AND r.recorrido_leido IS NULL AND r.recorrido_accion IN ('" . implode("','", GD_ACCIONES_ENTRADA) . "'))::int AS sin_leer,
        (SELECT count(*) FROM documental.tb_recorrido r JOIN documental.tb_documentos d ON d.documento_id = r.fk_documento_id
          WHERE r.fk_usuario_destino = :u AND r.recorrido_estado = 'PENDIENTE' AND r.recorrido_accion = 'REVISION'
            AND d.documento_estado = 'EN_REVISION')::int AS revision,
        (SELECT count(*) FROM documental.tb_documentos WHERE documento_estado = 'POR_FIRMAR' AND fk_usuario_firmante = :u)::int AS firmar,
        (SELECT count(*) FROM documental.tb_documentos WHERE documento_estado = 'BORRADOR' AND fk_usuario_crea = :u)::int AS borradores");
    $db->bind(':u', $usuario);
    return $db->single();
}

/** Guarda los destinatarios del borrador (reemplaza los anteriores). */
function gdGuardarDestinatarios(Database $db, int $documentoId, array $destinatarios): void
{
    $db->query('DELETE FROM documental.tb_destinatarios WHERE fk_documento_id = :id');
    $db->bind(':id', $documentoId);
    $db->execute();
    foreach ($destinatarios as $i => $d) {
        $db->query('INSERT INTO documental.tb_destinatarios (fk_documento_id, destinatario_tipo, fk_direccion_id, fk_usuario_id,
                           destinatario_nombre, destinatario_cargo, destinatario_entidad, destinatario_orden)
                    VALUES (:doc, :t, :dir, :u, :n, :c, :e, :o)');
        $db->bind(':doc', $documentoId);
        $db->bind(':t', $d['tipo']);
        $db->bind(':dir', $d['direccion_id']);
        $db->bind(':u', $d['usuario_id']);
        $db->bind(':n', $d['nombre']);
        $db->bind(':c', $d['cargo']);
        $db->bind(':e', $d['entidad']);
        $db->bind(':o', $i + 1);
        $db->execute();
    }
}

/** Usuario activo; ValidacionException si no existe o está inactivo. */
function gdUsuarioActivo(Database $db, ?int $usuarioId, string $que): array
{
    $u = $usuarioId ? gdUsuario($db, $usuarioId) : null;
    if (!$u || $u['usuario_estado'] !== 'ACTIVO') {
        throw new ValidacionException("Seleccione $que (usuario activo)");
    }
    return $u;
}

/**
 * Emite el documento (dentro de una transacción ya abierta y con el documento bloqueado): número, firmante y envío a los
 * destinatarios internos (bandeja del usuario indicado o del titular de la unidad). Devuelve el número.
 */
function gdEmitir(Database $db, array $doc, int $usuario, string $siglasInstitucion, int $digitos): string
{
    $destinatarios = gdDestinatarios($db, (int) $doc['documento_id']);
    gdValidarParaEmitir($doc, $destinatarios);
    $firmante = gdUsuarioActivo($db, (int) $doc['fk_usuario_firmante'], 'quién firma');
    $iniciales = $doc['tipo_iniciales_firmante'] ? gdIniciales($firmante['persona_nombres'], $firmante['persona_apellidos']) : null;
    if ($doc['tipo_iniciales_firmante'] && $iniciales === '') {
        throw new ValidacionException('No se pudieron obtener las iniciales de quien firma (revise sus nombres)');
    }
    // Destinos internos: se resuelven antes de numerar (si falta un titular, no se consume número)
    $envios = [];
    foreach ($destinatarios as $d) {
        $destino = $d['fk_usuario_id'] ? (int) $d['fk_usuario_id'] : ($d['fk_direccion_id'] ? gdTitular($db, (int) $d['fk_direccion_id']) : null);
        if ($d['fk_direccion_id'] && !$d['fk_usuario_id'] && !$destino) {
            throw new ValidacionException("La unidad {$d['direccion_nombre']} no tiene titular con usuario: desígnelo en Gestión documental > Organigrama");
        }
        if ($destino) {
            $envios[] = [$d['destinatario_tipo'] === 'COPIA' ? 'COPIA' : 'ENVIADO', $destino, $d['fk_direccion_id'] ? (int) $d['fk_direccion_id'] : null];
        }
    }
    $anio = (int) date('Y');
    $serie = gdSiguienteSerie($db, (int) $doc['fk_direccion_id'], (int) $doc['fk_tipo_id'], $anio);
    $numero = gdNumero($siglasInstitucion, $doc['direccion_siglas'], $anio, $serie, $digitos, $doc['tipo_sufijo'], $iniciales);
    $db->query("UPDATE documental.tb_documentos SET documento_estado = 'EMITIDO', documento_numero = :n, documento_anio = :a,
                       documento_serie = :s, documento_fecha = CURRENT_DATE, documento_firmante_nombre = :fn,
                       documento_firmante_cargo = :fc, documento_firmante_iniciales = :fi, documento_actualizado = now()
                 WHERE documento_id = :id");
    $db->bind(':n', $numero);
    $db->bind(':a', $anio);
    $db->bind(':s', $serie);
    $db->bind(':fn', $firmante['usuario_nombre']);
    $db->bind(':fc', $firmante['puesto_nombre']);
    $db->bind(':fi', $iniciales);
    $db->bind(':id', (int) $doc['documento_id']);
    $db->execute();
    $id = (int) $doc['documento_id'];
    gdCerrarPendientes($db, $id, null, 'ATENDIDO', ['REVISION']);
    gdRecorrido($db, $id, 'EMITIDO', $usuario, null, $numero);
    $ya = [];
    foreach ($envios as [$accion, $destino, $dir]) {
        if (!isset($ya[$destino])) {
            $ya[$destino] = true;
            gdRecorrido($db, $id, $accion, $usuario, $destino, null, 'PENDIENTE', $dir);
        }
    }
    // Respuesta: el documento original queda atendido para quien responde
    if ($doc['fk_documento_respuesta_id']) {
        $original = (int) $doc['fk_documento_respuesta_id'];
        foreach (array_unique([(int) $doc['fk_usuario_crea'], $usuario]) as $quien) {
            gdCerrarPendientes($db, $original, $quien, 'ATENDIDO', GD_ACCIONES_ENTRADA);
        }
        gdRecorrido($db, $original, 'RESPONDIDO', $usuario, null, $numero);
    }
    return $numero;
}
