<?php
require_once __DIR__ . '/../../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../../classes/hojaRutaAph.php';
// GET ?anio=AAAA  -> hojas de ruta APH del año (por defecto el actual), sin datos de pacientes
// GET ?id=N       -> una hoja con sus unidades, pacientes y medicamentos
// GET ?config=1   -> listas del formulario
// GET ?partes=1&buscar=texto -> partes no anulados para elegir el origen
// GET ?parte=N    -> datos de un parte para proponerlos en una hoja nueva
// Privilegio: SBJ_APH_HOJAS.
apiMetodo(['GET']);
try {
    $db = new Database();
    requirePermiso($db, 'SBJ_APH_HOJAS');
    if (!empty($_GET['config'])) {
        jsonResponse(hrCatalogos($db));
    }
    if (!empty($_GET['partes'])) {
        jsonResponse(hrPartes($db, trim((string) ($_GET['buscar'] ?? ''))));
    }
    $parte = apiParamId('parte');
    if ($parte !== null) {
        $d = hrDesdeParte($db, $parte);
        $d ? jsonResponse($d) : jsonResponse(['error' => 'Parte no encontrado', 'msg' => 'El parte no existe o está anulado'], 404);
    }
    $id = apiParamId();
    if ($id !== null) {
        $h = hrObtener($db, $id);
        $h ? jsonResponse($h) : jsonResponse(['error' => 'Hoja de ruta no encontrada'], 404);
    }
    $anio = apiParamId('anio') ?? (int) date('Y');
    if ($anio < 2000 || $anio > 2100) {
        jsonResponse(['error' => "Parámetro 'anio' inválido"], 400);
    }
    jsonResponse(hrListar($db, $anio));
} catch (Throwable $e) {
    apiError($e, 'Error al obtener las hojas de ruta');
}
