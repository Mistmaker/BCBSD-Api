<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/gestionDocumental.php';
// GET -> unidades (todas, también inactivas) con unidad superior, siglas, titular (designado o jefe en funciones) y personal con usuario.
// Privilegio: DOC_ORGANIGRAMA.
apiMetodo(['GET']);
try {
    $db = new Database();
    requirePermiso($db, 'DOC_ORGANIGRAMA');
    $db->query("SELECT d.direccion_id, d.direccion_codigo, d.direccion_nombre, d.direccion_tipo, COALESCE(d.direccion_estado, 'ACTIVO') AS direccion_estado,
                       d.fk_direccion_id, d.direccion_siglas, d.fk_usuario_titular, t.usuario_id AS titular_usuario_id, t.designado,
                       v.usuario_nombre AS titular_nombre, v.puesto_nombre AS titular_cargo,
                       (SELECT count(*) FROM documental.vw_usuarios x WHERE x.direccion_id = d.direccion_id AND x.usuario_estado = 'ACTIVO')::int AS usuarios
                  FROM tthh.tb_direcciones d
                  LEFT JOIN documental.vw_titulares t ON t.direccion_id = d.direccion_id
                  LEFT JOIN documental.vw_usuarios v ON v.usuario_id = t.usuario_id
                 ORDER BY d.direccion_nombre");
    jsonResponse($db->resultset());
} catch (Throwable $e) {
    apiError($e, 'No se pudo cargar el organigrama');
}
