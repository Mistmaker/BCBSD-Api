<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/sppat.php';
// GET ?anio=AAAA&mes=M -> matriz mensual del SPPAT en Excel (planillas no anuladas). Privilegio: APH_SPPAT.
apiMetodo(['GET']);
try {
    $usuario = authUsuarioId();
    [$anio, $mes] = [apiParamId('anio'), apiParamId('mes')];
    if ($usuario === null || !$anio || !$mes || $mes > 12) {
        jsonResponse(['error' => 'Indique el año y el mes'], 400);
    }
    $db = new Database();
    requirePermiso($db, 'APH_SPPAT', 'APH_SPPAT_GESTIONAR');
    $inst = sppatInstitucion($db);
    $planillas = array_values(array_filter(sppatMes($db, $anio, $mes)['planillas'], fn($p) => $p['planilla_estado'] !== 'ANULADA'));
    if (!$planillas) {
        throw new ValidacionException('No hay planillas en ese mes');
    }
    foreach ($planillas as $p) {
        aphAcceso($db, (int) $p['fk_atencion_id'], $usuario, 'MATRIZ SPPAT: DESCARGA');
    }
    $xlsx = sppatMatriz($planillas, $inst);
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Length: ' . strlen($xlsx));
    header(sprintf('Content-Disposition: attachment; filename="Matriz_SPPAT_%d-%02d.xlsx"', $anio, $mes));
    header('Cache-Control: private, no-store');
    echo $xlsx;
} catch (Throwable $e) {
    apiError($e, 'No se pudo generar la matriz del SPPAT');
}
