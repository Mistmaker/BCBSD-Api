<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/tthh.php';
require_once __DIR__ . '/../../classes/documentos.php';
// GET ?id=N -> PDF del contrato (tthh.tb_personal_contratos.contrato_pdf). Nunca se sirve directamente desde la carpeta.
apiMetodo(['GET']);
try {
    $id = apiParamId();
    if ($id === null) {
        jsonResponse(['error' => 'Falta el contrato (?id=)'], 400);
    }
    $db = new Database();
    requirePermiso($db, 'TTHH_PERSONAL');
    $db->query('SELECT contrato_pdf FROM tthh.tb_personal_contratos WHERE contrato_id = :id');
    $db->bind(':id', $id);
    $fila = $db->single();
    if (!$fila) {
        jsonResponse(['error' => 'Contrato no encontrado'], 404);
    }
    docEnviarPdf((string) $fila['contrato_pdf'], basename((string) $fila['contrato_pdf']) ?: 'contrato.pdf');
} catch (Throwable $e) {
    apiError($e, 'Error al obtener el PDF del contrato');
}
