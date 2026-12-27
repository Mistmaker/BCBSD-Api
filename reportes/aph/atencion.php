<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/reporteAtencionAph.php';
// GET ?id=N -> hoja 002 con el formato oficial (PDF). Mismo acceso que la hoja; queda registrada la impresión.
apiMetodo(['GET']);
try {
    $usuario = authUsuarioId();
    $id = apiParamId();
    if ($usuario === null || $id === null) {
        jsonResponse(['error' => 'Solicitud inválida'], 400);
    }
    $db = new Database();
    requirePermiso($db, ...APH_LECTURA);
    $inst = institucion($db);
    $a = aphObtener($db, $id);
    if (!$a || !aphPuedeVer($a, permisosUsuario($db, $usuario), $usuario, partePersonalDeUsuario($db, $usuario))) {
        jsonResponse(['error' => 'Hoja no encontrada'], 404);
    }
    aphAcceso($db, $id, $usuario, 'IMPRESIÓN');
    hoja002Pdf($a, $inst)->Output('Hoja_002_' . aphReferencia($a) . '.pdf', 'I');
} catch (Throwable $e) {
    apiError($e, 'No se pudo generar la hoja 002');
}
