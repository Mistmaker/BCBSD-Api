<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/marca.php';
// POST multipart, campo "logo": escudo de la institución (PNG, JPG o WEBP; de preferencia PNG con fondo transparente).
//      Se generan sus versiones para el menú, el inicio de sesión y los reportes (encabezado y marcas de agua).
// DELETE -> quita el escudo propio: vuelve el emblema genérico. Los anteriores quedan en institucion/historico/.
// Privilegio: SIS_INSTITUCION_EDITAR.
$metodo = apiMetodo(['POST', 'DELETE']);
try {
    $db = new Database();
    requirePermiso($db, 'SIS_INSTITUCION_EDITAR');
    if ($metodo === 'DELETE') {
        $habia = marcaArchivarLogo();
        jsonResponse(['msg' => $habia ? 'Se quitó el escudo: se usa el emblema genérico' : 'No había un escudo propio', 'marca' => marcaDatos($db)]);
    }
    marcaValidarImagen($_FILES['logo'] ?? null);
    marcaGuardarLogo($_FILES['logo']['tmp_name']);
    jsonResponse(['msg' => 'Escudo actualizado', 'marca' => marcaDatos($db)], 201);
} catch (Throwable $e) {
    apiError($e, 'No se pudo guardar el escudo');
}
