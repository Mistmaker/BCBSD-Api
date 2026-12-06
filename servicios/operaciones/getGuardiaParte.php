<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/partes.php';
// GET ?estacion=ID&fecha=Y-m-d&hora=HH:MM -> pelotón de guardia de la unidad a esa hora según el distributivo activo y la
// jornada de la unidad (24/48, 48/96...), con el personal del pelotón. { guardia: null } si no hay distributivo que lo cubra.
// Privilegio: OPE_PARTES (lo usa el formulario del parte).
apiMetodo(['GET']);
try {
    $db = new Database();
    requirePermiso($db, 'OPE_PARTES');
    $estacion = parteEntero($_GET['estacion'] ?? null, 'la estación', 1);
    $fecha = parteFecha($_GET['fecha'] ?? null, 'la fecha', true);
    $hora = parteHora($_GET['hora'] ?? '08:00', 'la hora', true);
    if ($estacion === null) {
        throw new ValidacionException('Indique la estación');
    }
    jsonResponse(['guardia' => parteGuardia($db, $estacion, $fecha, $hora)]);
} catch (Throwable $e) {
    apiError($e, 'No se pudo calcular el pelotón de guardia');
}
