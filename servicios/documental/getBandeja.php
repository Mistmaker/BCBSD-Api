<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/gestionDocumental.php';
// GET ?bandeja=recibidos|revision|firmar|borradores|enviados|archivados&q=texto -> { documentos: [...], contadores: {...} }
// Solo los documentos del usuario de la sesión. Privilegio: DOC_BANDEJA.
apiMetodo(['GET']);
try {
    $usuario = authUsuarioId();
    if ($usuario === null) {
        jsonResponse(['error' => 'No autorizado'], 403);
    }
    $db = new Database();
    requirePermiso($db, 'DOC_BANDEJA');
    $bandeja = (string) ($_GET['bandeja'] ?? 'recibidos');
    $buscar = gdTexto($_GET['q'] ?? null);
    jsonResponse(['documentos' => gdBandeja($db, $usuario, $bandeja, $buscar), 'contadores' => gdContadores($db, $usuario)]);
} catch (Throwable $e) {
    apiError($e, 'No se pudo cargar la bandeja');
}
