<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/api.php';
// GET -> el personal OPERATIVO EN FUNCIONES para los selectores (una fila por persona; vista tthh.vw_personal_en_funciones:
//        asignación y ficha EN FUNCIONES, sin fecha de salida vencida y puesto activo).
// ?id=N -> una asignación de puesto (ppersonal_id) en cualquier estado, para mostrar a quien ya figura en un documento.
apiMetodo(['GET']);
try {
    $db = new Database();
    $id = apiParamId();
    if ($id !== null) {
        $db->query("SELECT ppersonal_id, personal_id, persona_doc_identidad, persona_apellidos, persona_nombres, puesto_nombre,
                           concat(persona_apellidos, ' ', persona_nombres, ' ', puesto_nombre) AS nombre_completo
                      FROM tthh.vw_personal_simple WHERE ppersonal_id = :id");
        $db->bind(':id', $id);
        $fila = $db->single();
        $fila ? jsonResponse($fila) : jsonResponse(['error' => 'Funcionario no encontrado'], 404);
    }
    $db->query("SELECT ppersonal_id, personal_id, persona_doc_identidad, persona_apellidos, persona_nombres, puesto_nombre, puesto_modalidad,
                       nombre_completo
                  FROM tthh.vw_personal_en_funciones WHERE puesto_modalidad = 'OPERATIVO'
                 ORDER BY persona_apellidos, persona_nombres");
    jsonResponse($db->resultset());
} catch (Throwable $e) {
    apiError($e, 'Error al obtener el personal');
}
