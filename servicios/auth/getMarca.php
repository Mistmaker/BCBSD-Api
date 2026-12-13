<?php
// PÚBLICO (sin sesión, como los de login): la pantalla de inicio de sesión necesita el nombre, el escudo y los colores
// de la institución antes de que el usuario entre. Solo datos de presentación: nombre, siglas, eslogan, colores y si
// hay escudo propio (classes/marca.php). Nada de contacto, RUC ni parámetros de negocio.
// GET -> { nombre, siglas, slogan, color_primario, color_menu, logo_propio, logo_version }
require_once __DIR__ . '/../../classes/marca.php';
apiMetodo(['GET']);
try {
    $db = new Database();
    header('Cache-Control: public, max-age=300');
    jsonResponse(marcaDatos($db));
} catch (Throwable $e) {
    // Sin base disponible: la interfaz usa la marca genérica
    jsonResponse(['nombre' => 'CUERPO DE BOMBEROS', 'siglas' => 'CB', 'slogan' => '', 'color_primario' => MARCA_COLOR_PRIMARIO,
                  'color_menu' => MARCA_COLOR_MENU, 'logo_propio' => false, 'logo_version' => 'generico']);
}
