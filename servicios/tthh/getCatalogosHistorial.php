<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/tthh.php';
require_once __DIR__ . '/../../classes/documentos.php';
// GET -> catálogos de Talento Humano > Panel: tipos de contrato y regímenes (parámetros TTHH_TIPOS_CONTRATO y
//        TTHH_REGIMENES_LABORALES, más los ya usados en contratos), puestos activos, días de aviso y tamaño máximo del PDF.
apiMetodo(['GET']);
try {
    $db = new Database();
    requirePermiso($db, 'TTHH_PERSONAL');
    // Parámetros antes de preparar otras sentencias (comparten la conexión)
    $tipos = tthhLista(parametro($db, 'TTHH_TIPOS_CONTRATO', 'CONTRATO OCASIONAL|NOMBRAMIENTO DEFINITIVO'));
    $regimenes = tthhLista(parametro($db, 'TTHH_REGIMENES_LABORALES', 'LOSEP|CÓDIGO DEL TRABAJO'));
    $dias = (int) parametro($db, 'TTHH_CONTRATO_DIAS_AVISO', 30);
    $maxMb = (int) parametro($db, 'TTHH_CONTRATO_PDF_MAX_MB', 10);
    $db->query("SELECT DISTINCT contrato_tipo AS t FROM tthh.tb_personal_contratos WHERE contrato_estado = 'ACTIVO'");
    $usados = array_column($db->resultset(), 't');
    $db->query("SELECT DISTINCT contrato_regimen AS r FROM tthh.tb_personal_contratos WHERE contrato_regimen IS NOT NULL AND contrato_estado = 'ACTIVO'");
    $regimenesUsados = array_column($db->resultset(), 'r');
    $db->query("SELECT puesto_id, puesto_nombre, puesto_modalidad FROM tthh.tb_puestos
                 WHERE COALESCE(puesto_estado, 'ACTIVO') NOT IN ('INACTIVO', 'ELIMINADO') ORDER BY puesto_modalidad, puesto_nombre");
    jsonResponse([
        'tipos' => array_values(array_unique(array_merge($tipos, $usados))),
        'regimenes' => array_values(array_unique(array_merge($regimenes, $regimenesUsados))),
        'puestos' => $db->resultset(),
        'dias_aviso' => $dias,
        'pdf_max_mb' => min($maxMb, docLimiteSubidaMb()),
    ]);
} catch (Throwable $e) {
    apiError($e, 'Error al obtener los catálogos');
}
