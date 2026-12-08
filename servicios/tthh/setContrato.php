<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/tthh.php';
require_once __DIR__ . '/../../classes/documentos.php';
// Talento Humano > Panel: contratos del funcionario (tthh.tb_personal_contratos). Privilegio TTHH_CONTRATO_GESTIONAR.
// POST multipart/form-data con 'datos' (JSON) y opcional 'contrato_pdf', o JSON sin archivo:
//   Registrar: { fk_personal_id, fk_ppersonal_id, contrato_tipo, contrato_regimen, contrato_numero, contrato_fecha_inicio,
//                contrato_fecha_fin (vacío = sin plazo), fk_contrato_anterior (renovación), contrato_baselegal, contrato_observacion }
//   Corregir:  { contrato_id, ...los mismos campos } (un contrato IMPORTADO corregido deja de sincronizarse con el sistema anterior)
//   Solo PDF:  { contrato_id, solo_pdf: true } + contrato_pdf
//   Anular:    { contrato_id, accion: 'ANULAR', motivo }
// No modifica tb_personal_puestos (sus columnas heredadas quedan como registro del sistema anterior) ni la regla EN FUNCIONES.
// El PDF se guarda en documentos/contratos/CTR-{CÉDULA}-{ID}.pdf; el anterior pasa a documentos/historico/contratos/.
apiMetodo(['POST']);
$multipart = str_starts_with(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'multipart/form-data');
$o = $multipart ? json_decode($_POST['datos'] ?? '') : apiCuerpoJson();
if (!is_object($o)) {
    jsonResponse(['error' => 'Datos inválidos', 'msg' => 'Falta el campo datos (JSON)'], 400);
}
$archivo = $_FILES['contrato_pdf'] ?? null;
$hayArchivo = $archivo && ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
$db = null;
$guardado = null;
try {
    $usuario = authUsuarioId();
    $db = new Database();
    requirePermiso($db, 'TTHH_CONTRATO_GESTIONAR');
    $maxMb = (int) parametro($db, 'TTHH_CONTRATO_PDF_MAX_MB', 10);
    if ($hayArchivo) {
        docValidarPdf($archivo, $maxMb);
    }
    $id = (int) prop($o, 'contrato_id', 0);
    $db->beginTransaction();

    $actual = null;
    if ($id > 0) {
        $db->query("SELECT c.*, pe.persona_doc_identidad FROM tthh.tb_personal_contratos c
                      JOIN tthh.tb_personal p ON p.personal_id = c.fk_personal_id JOIN resources.tb_personas pe ON pe.persona_id = p.fk_persona_id
                     WHERE c.contrato_id = :id FOR UPDATE OF c");
        $db->bind(':id', $id);
        $actual = $db->single();
        if (!$actual) {
            $db->cancelTransaction();
            jsonResponse(['error' => 'Contrato no encontrado'], 404);
        }
        if ($actual['contrato_estado'] !== 'ACTIVO') {
            throw new ValidacionException('El contrato está anulado: no se puede modificar');
        }
    }

    // Anular (con motivo; el registro se conserva)
    if ($actual && strtoupper((string) prop($o, 'accion', '')) === 'ANULAR') {
        $motivo = trim((string) prop($o, 'motivo', ''));
        if (mb_strlen($motivo) < 5) {
            throw new ValidacionException('Indique el motivo de la anulación');
        }
        $db->query("UPDATE tthh.tb_personal_contratos SET contrato_estado = 'ANULADO', contrato_motivo_anulacion = :m,
                           fk_usuario_actualiza = :u, contrato_actualizado = now() WHERE contrato_id = :id");
        $db->bind(':m', $motivo);
        $db->bind(':u', $usuario);
        $db->bind(':id', $id);
        $db->execute();
        $db->endTransaction();
        jsonResponse(['msg' => 'Contrato anulado', 'id' => $id]);
    }

    // Solo adjuntar o reemplazar el PDF (p. ej. de un contrato importado)
    if ($actual && prop($o, 'solo_pdf')) {
        if (!$hayArchivo) {
            throw new ValidacionException('Adjunte el PDF del contrato');
        }
        $guardado = docGuardar($archivo['tmp_name'], 'contratos', docNombre('contratos', [$actual['persona_doc_identidad'], $id]), $actual['contrato_pdf']);
        $db->query('UPDATE tthh.tb_personal_contratos SET contrato_pdf = :pdf, fk_usuario_actualiza = :u WHERE contrato_id = :id');
        $db->bind(':pdf', $guardado);
        $db->bind(':u', $usuario);
        $db->bind(':id', $id);
        $db->execute();
        $db->endTransaction();
        jsonResponse(['msg' => 'PDF del contrato guardado', 'id' => $id]);
    }

    // Registrar o corregir
    $personalId = $actual ? (int) $actual['fk_personal_id'] : (int) prop($o, 'fk_personal_id', 0);
    $asignacionId = (int) prop($o, 'fk_ppersonal_id', $actual['fk_ppersonal_id'] ?? 0);
    $db->query('SELECT pg_advisory_xact_lock(hashtext(:k))');
    $db->bind(':k', 'tthh-contratos-' . $personalId);
    $db->execute();
    $db->query("SELECT pe.persona_doc_identidad FROM tthh.tb_personal_puestos pp JOIN tthh.tb_personal p ON p.personal_id = pp.fk_personal_id
                  JOIN resources.tb_personas pe ON pe.persona_id = p.fk_persona_id
                 WHERE pp.ppersonal_id = :a AND pp.fk_personal_id = :p");
    $db->bind(':a', $asignacionId);
    $db->bind(':p', $personalId);
    $cedula = $db->single()['persona_doc_identidad'] ?? null;
    if ($cedula === null) {
        throw new ValidacionException('Seleccione el puesto del funcionario al que corresponde el contrato');
    }
    $anteriorId = $actual ? ($actual['fk_contrato_anterior'] === null ? null : (int) $actual['fk_contrato_anterior'])
                          : ((int) prop($o, 'fk_contrato_anterior', 0) ?: null);
    $anterior = null;
    if ($anteriorId) {
        $db->query("SELECT contrato_id, contrato_fecha_inicio::text AS contrato_fecha_inicio, contrato_fecha_fin::text AS contrato_fecha_fin
                      FROM tthh.tb_personal_contratos WHERE contrato_id = :a AND fk_personal_id = :p AND contrato_estado = 'ACTIVO'");
        $db->bind(':a', $anteriorId);
        $db->bind(':p', $personalId);
        $anterior = $db->single();
        if (!$anterior) {
            throw new ValidacionException('El contrato que se renueva no existe o está anulado');
        }
        if (!$actual) {
            $db->query("SELECT 1 FROM tthh.tb_personal_contratos WHERE fk_contrato_anterior = :a AND contrato_estado = 'ACTIVO'");
            $db->bind(':a', $anteriorId);
            if ($db->single()) {
                throw new ValidacionException('Ese contrato ya tiene registrada su renovación');
            }
        }
    }
    $db->query("SELECT contrato_id, contrato_fecha_inicio::text AS contrato_fecha_inicio, contrato_fecha_fin::text AS contrato_fecha_fin
                  FROM tthh.tb_personal_contratos WHERE fk_personal_id = :p AND contrato_estado = 'ACTIVO' AND contrato_id <> :id");
    $db->bind(':p', $personalId);
    $db->bind(':id', $id);
    [$tipo, $regimen, $numero, $inicio, $fin, $baselegal, $observacion] = tthhValidarContrato($o, $db->resultset(), $anterior);

    if ($actual) {
        $db->query("UPDATE tthh.tb_personal_contratos SET fk_ppersonal_id = :a, contrato_tipo = :t, contrato_regimen = :r, contrato_numero = :n,
                           contrato_fecha_inicio = :i, contrato_fecha_fin = :f, contrato_baselegal = :b, contrato_observacion = :o,
                           fk_usuario_actualiza = :u, contrato_actualizado = now()
                     WHERE contrato_id = :id");
        $db->bind(':id', $id);
    } else {
        $db->query("INSERT INTO tthh.tb_personal_contratos (fk_personal_id, fk_ppersonal_id, contrato_tipo, contrato_regimen, contrato_numero,
                           contrato_fecha_inicio, contrato_fecha_fin, fk_contrato_anterior, contrato_baselegal, contrato_observacion, fk_usuario_id)
                    VALUES (:p, :a, :t, :r, :n, :i, :f, :ant, :b, :o, :u) RETURNING contrato_id");
        $db->bind(':p', $personalId);
        $db->bind(':ant', $anteriorId);
    }
    $db->bind(':a', $asignacionId);
    $db->bind(':t', $tipo);
    $db->bind(':r', $regimen);
    $db->bind(':n', $numero);
    $db->bind(':i', $inicio);
    $db->bind(':f', $fin);
    $db->bind(':b', $baselegal);
    $db->bind(':o', $observacion);
    $db->bind(':u', $usuario);
    if ($actual) {
        $db->execute();
    } else {
        $id = (int) $db->single()['contrato_id'];
    }
    if ($hayArchivo) {
        $guardado = docGuardar($archivo['tmp_name'], 'contratos', docNombre('contratos', [$cedula, $id]), $actual['contrato_pdf'] ?? null);
        $db->query('UPDATE tthh.tb_personal_contratos SET contrato_pdf = :pdf WHERE contrato_id = :id');
        $db->bind(':pdf', $guardado);
        $db->bind(':id', $id);
        $db->execute();
    }
    $db->endTransaction();
    jsonResponse(['msg' => $actual ? 'Contrato actualizado' : ($anteriorId ? 'Renovación registrada' : 'Contrato registrado'), 'id' => $id],
        $actual ? 200 : 201);
} catch (Throwable $e) {
    $db?->cancelTransaction();
    if ($guardado && docExiste($guardado)) {
        @unlink(docRutaAbsoluta($guardado));
    }
    apiError($e, 'Error al guardar el contrato');
}
