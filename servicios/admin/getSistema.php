<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/api.php';
require_once __DIR__ . '/../../classes/marca.php';
// GET -> datos de la institución (nombre, siglas, logo, contacto), su marca (colores, escudo; classes/marca.php)
//        y parámetros por módulo (?modulo=MANTENIMIENTO)
apiMetodo(['GET']);
try {
    $db = new Database();
    $marca = marcaDatos($db);
    $pie = strtoupper((string) parametro($db, 'INST_REPORTE_PIE_DECORATIVO', 'NO'));
    $respuesta = institucion($db) + ['marca' => $marca + ['pie_decorativo' => $pie]];
    if (!empty($_GET['modulo'])) {
        $db->query('SELECT param_key, param_value, param_type, param_name FROM admin.tb_params WHERE param_modulo = :m ORDER BY param_key');
        $db->bind(':m', (string) $_GET['modulo']);
        $respuesta['parametros'] = $db->resultset();
        if ($_GET['modulo'] === 'MANTENIMIENTO') {
            require_once __DIR__ . '/../../classes/mantenimiento.php';
            $respuesta['director_administrativo'] = mantDirectorAdministrativo($db);
        }
    }
    jsonResponse($respuesta);
} catch (Throwable $e) {
    apiError($e, 'Error al obtener los datos de la institución');
}
