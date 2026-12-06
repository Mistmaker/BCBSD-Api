<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/gestionDocumental.php';
// GET -> { tipos, unidades (con siglas y titular), usuarios activos (nombre, puesto, unidad), yo (mi unidad y si soy titular),
//          ventanilla_direccion_id, siglas_institucion, digitos }
// Para redactar, ventanilla, reasignar e informar.
apiMetodo(['GET']);
try {
    $usuario = authUsuarioId();
    if ($usuario === null) {
        jsonResponse(['error' => 'No autorizado'], 403);
    }
    $db = new Database();
    requirePermiso($db, 'DOC_BANDEJA', 'DOC_VENTANILLA', 'DOC_TIPOS', 'DOC_ORGANIGRAMA');
    $siglas = parametro($db, 'DOC_SIGLAS_INSTITUCION', institucion($db)['sistema_siglas']);
    $digitos = (int) parametro($db, 'DOC_NUMERO_DIGITOS', 3);
    $ventanilla = gdUnidadPorSiglas($db, (string) parametro($db, 'DOC_UNIDAD_VENTANILLA', 'JB'));
    $db->query("SELECT tipo_id, tipo_nombre, tipo_sufijo, tipo_iniciales_firmante, tipo_externo, tipo_orden
                  FROM documental.tb_tipos WHERE tipo_estado = 'ACTIVO' ORDER BY tipo_orden, tipo_nombre");
    $tipos = $db->resultset();
    $db->query("SELECT d.direccion_id, d.direccion_nombre, d.direccion_siglas, d.direccion_tipo, d.fk_direccion_id,
                       t.usuario_id AS titular_usuario_id, v.usuario_nombre AS titular_nombre, v.puesto_nombre AS titular_cargo
                  FROM tthh.tb_direcciones d
                  LEFT JOIN documental.vw_titulares t ON t.direccion_id = d.direccion_id
                  LEFT JOIN documental.vw_usuarios v ON v.usuario_id = t.usuario_id
                 WHERE COALESCE(d.direccion_estado, 'ACTIVO') = 'ACTIVO' ORDER BY d.direccion_nombre");
    $unidades = $db->resultset();
    $db->query("SELECT v.usuario_id, v.usuario_nombre, v.puesto_nombre, v.direccion_id, d.direccion_nombre
                  FROM documental.vw_usuarios v LEFT JOIN tthh.tb_direcciones d ON d.direccion_id = v.direccion_id
                 WHERE v.usuario_estado = 'ACTIVO' AND v.usuario_nombre IS NOT NULL ORDER BY v.persona_apellidos, v.persona_nombres");
    $usuarios = $db->resultset();
    $yo = gdUsuario($db, $usuario);
    jsonResponse([
        'tipos' => $tipos, 'unidades' => $unidades, 'usuarios' => $usuarios,
        'yo' => $yo ? ['usuario_id' => $usuario, 'usuario_nombre' => $yo['usuario_nombre'], 'puesto_nombre' => $yo['puesto_nombre'],
                       'direccion_id' => $yo['direccion_id'], 'direccion_nombre' => $yo['direccion_nombre']] : null,
        'ventanilla_direccion_id' => $ventanilla ? (int) $ventanilla['direccion_id'] : null,
        'siglas_institucion' => $siglas, 'digitos' => $digitos,
    ]);
} catch (Throwable $e) {
    apiError($e, 'No se pudieron cargar los catálogos');
}
