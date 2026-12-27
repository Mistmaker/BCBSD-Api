<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/atencionAph.php';
// GET ?id=N -> hoja 002 firmada y escaneada (PDF). Mismo acceso que la hoja; queda registrado.
apiMetodo(['GET']);
try {
    $usuario = authUsuarioId();
    $id = apiParamId();
    if ($usuario === null || $id === null) {
        jsonResponse(['error' => 'Solicitud inválida'], 400);
    }
    $db = new Database();
    requirePermiso($db, ...APH_LECTURA);
    $a = aphObtener($db, $id);
    if (!$a || !aphPuedeVer($a, permisosUsuario($db, $usuario), $usuario, partePersonalDeUsuario($db, $usuario))) {
        jsonResponse(['error' => 'Hoja no encontrada'], 404);
    }
    aphAcceso($db, $id, $usuario, 'ESCANEADO: CONSULTA');
    docEnviarPdf((string) $a['atencion_archivo'], 'Hoja_002_' . aphReferencia($a) . '.pdf');
} catch (Throwable $e) {
    apiError($e, 'Error al obtener la hoja escaneada');
}
