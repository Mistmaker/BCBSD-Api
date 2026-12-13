<?php
// PÚBLICO (sin sesión): el escudo de la institución para la pantalla de inicio de sesión y el menú.
// GET -> imagen PNG: el escudo que subió la institución o, si no subió ninguno, el emblema genérico.
// ?v=<logo_version de getMarca.php> solo cambia la URL para que el navegador no use una copia anterior.
require_once __DIR__ . '/../../classes/marca.php';
$ruta = marcaArchivo('logo');
if (!is_file($ruta)) {
    http_response_code(404);
    exit;
}
header('Content-Type: image/png');
header('Content-Length: ' . filesize($ruta));
header('Cache-Control: public, max-age=86400');
header('X-Content-Type-Options: nosniff');
readfile($ruta);
