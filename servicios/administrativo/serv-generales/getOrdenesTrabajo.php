<?php
require_once __DIR__ . '/../../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../../classes/ordenesTrabajo.php';
// GET            -> órdenes de trabajo (?anio=AAAA; por defecto el año en curso)
// GET ?id=N      -> una orden
// GET ?lote=X    -> las órdenes emitidas juntas
// GET ?config=1  -> datos del formulario: tipos de trabajo, cargos sugeridos, director administrativo, responsable por
//                   defecto (el usuario conectado si es funcionario), unidades, destinos usados y validez por defecto
apiMetodo(['GET']);
try {
    $db = new Database();
    requirePermiso($db, 'ADM_ORDENES_TRABAJO', 'ADM_ORDEN_TRABAJO_GESTIONAR');
    if (!empty($_GET['config'])) {
        // Parámetros antes de preparar otras consultas (Database comparte una sentencia)
        $tipos = mantLista(parametro($db, 'ODT_TIPOS_TRABAJO', 'LAVADA COMPLETA'));
        $cargos = mantLista(parametro($db, 'ODT_CARGOS_RESPONSABLE', ''));
        $dias = (int) parametro($db, 'ODT_VALIDEZ_DIAS', 0);
        $complemento = (string) parametro($db, 'ODT_DIRECTOR_CARGO_COMPLEMENTO', '');
        $director = mantDirectorAdministrativo($db);
        if ($director) {
            $director['cargo'] = odtCargoDirector($director['puesto_nombre'], $complemento);
        }
        $db->query('SELECT v.ppersonal_id, concat(v.persona_apellidos, \' \', v.persona_nombres) AS nombre, v.puesto_nombre
                      FROM admin.tb_usuarios u JOIN tthh.vw_personal_en_funciones v ON v.persona_id = u.fk_persona_id
                     WHERE u.usuario_id = :u');
        $db->bind(':u', authUsuarioId());
        $responsable = $db->single() ?: null;
        $db->query("SELECT orden_destino FROM logistica.tb_ordenestrabajo WHERE orden_estado = 'EMITIDA'
                     GROUP BY orden_destino ORDER BY max(orden_fecha_emision) DESC LIMIT 30");
        $destinos = array_column($db->resultset(), 'orden_destino');
        $ahora = date('Y-m-d H:i');
        jsonResponse([
            'tipos' => $tipos, 'cargos' => $cargos, 'director' => $director, 'responsable' => $responsable,
            'vehiculos' => odtVehiculos($db), 'destinos' => $destinos,
            'fecha_emision' => $ahora, 'valido_hasta' => odtValidoHastaPorDefecto($ahora, $dias), 'validez_dias' => $dias,
        ]);
    }
    $id = apiParamId();
    if ($id !== null) {
        $o = odtListar($db, 'AND o.orden_id = :id', [':id' => $id])[0] ?? null;
        $o ? jsonResponse($o) : jsonResponse(['error' => 'Orden de trabajo no encontrada'], 404);
    }
    if (isset($_GET['lote']) && $_GET['lote'] !== '') {
        jsonResponse(odtListar($db, 'AND o.orden_lote = :l', [':l' => (string) $_GET['lote']]));
    }
    $anio = isset($_GET['anio']) && ctype_digit((string) $_GET['anio']) ? (int) $_GET['anio'] : (int) date('Y');
    jsonResponse(odtListar($db, 'AND o.orden_anio = :a', [':a' => $anio]));
} catch (Throwable $e) {
    apiError($e, 'Error al obtener las órdenes de trabajo');
}
