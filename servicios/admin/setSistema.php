<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/parametros.php';
require_once __DIR__ . '/../../classes/identificacion.php';
require_once __DIR__ . '/../../classes/marca.php';
// PUT -> datos de la institución (admin.tb_sistema) y colores de la interfaz:
//   { sistema_nombre, sistema_siglas, sistema_slogan, sistema_ruc, sistema_ciudad, sistema_direccion, sistema_telefono,
//     sistema_correo, sistema_sitioweb, sistema_facebook, sistema_twitter, color_primario, color_menu, pie_decorativo (SI|NO) }
// Los colores y el pie quedan en parámetros (INST_*), con su historial de cambios. Privilegio: SIS_INSTITUCION_EDITAR.
apiMetodo(['PUT']);
$p = apiCuerpoJson();
$db = null;
try {
    $db = new Database();
    requirePermiso($db, 'SIS_INSTITUCION_EDITAR');
    $verificar = idVerificarSociedades($db);
    $usuario = (int) authUsuarioId();
    $texto = fn(string $k) => trim(preg_replace('/\s+/u', ' ', (string) prop($p, $k, ''))) ?: null;

    $nombre = $texto('sistema_nombre');
    if ($nombre === null) {
        throw new ValidacionException('Ingrese el nombre de la institución');
    }
    $siglas = strtoupper((string) $texto('sistema_siglas'));
    if (!preg_match('/^[A-Z0-9]{2,10}$/', $siglas)) {
        throw new ValidacionException('Las siglas deben tener de 2 a 10 letras o números, sin espacios (se usan en los códigos de los documentos)');
    }
    $ruc = idValidar(prop($p, 'sistema_ruc'), 'RUC', 'RUC de la institución', false, ['RUC'], $verificar);
    $correo = $texto('sistema_correo');
    if ($correo !== null && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        throw new ValidacionException('El correo de la institución no es válido');
    }
    $colores = [
        'INST_COLOR_PRIMARIO' => paramValidar('COLOR', prop($p, 'color_primario', MARCA_COLOR_PRIMARIO)),
        'INST_COLOR_MENU' => paramValidar('COLOR', prop($p, 'color_menu', MARCA_COLOR_MENU)),
        'INST_REPORTE_PIE_DECORATIVO' => paramValidar('SI_NO', prop($p, 'pie_decorativo', 'NO')),
    ];

    $db->beginTransaction();
    $db->query('SELECT sistema_id FROM admin.tb_sistema ORDER BY sistema_id LIMIT 1 FOR UPDATE');
    $id = $db->single()['sistema_id'] ?? null;
    $campos = ['sistema_nombre' => mb_strtoupper($nombre), 'sistema_siglas' => $siglas, 'sistema_slogan' => $texto('sistema_slogan'),
               'sistema_ruc' => $ruc, 'sistema_ciudad' => $texto('sistema_ciudad'), 'sistema_direccion' => $texto('sistema_direccion'),
               'sistema_telefono' => $texto('sistema_telefono'), 'sistema_correo' => $correo, 'sistema_sitioweb' => $texto('sistema_sitioweb'),
               'sistema_facebook' => $texto('sistema_facebook'), 'sistema_twitter' => $texto('sistema_twitter')];
    if ($id === null) {
        $db->query('INSERT INTO admin.tb_sistema (' . implode(', ', array_keys($campos)) . ') VALUES (:' . implode(', :', array_keys($campos)) . ')');
    } else {
        $db->query('UPDATE admin.tb_sistema SET ' . implode(', ', array_map(fn($k) => "$k = :$k", array_keys($campos))) . ' WHERE sistema_id = :id');
        $db->bind(':id', (int) $id);
    }
    foreach ($campos as $k => $v) {
        $db->bind(":$k", $v);
    }
    $db->execute();

    // Colores y pie: parámetros con historial (como Administración > Parámetros)
    foreach ($colores as $clave => $valor) {
        $db->query('SELECT param_id, param_value FROM admin.tb_params WHERE param_key = :k');
        $db->bind(':k', $clave);
        $param = $db->single();
        if (!$param) {
            throw new RuntimeException("Falta el parámetro $clave: ejecute script-3.sql");
        }
        if ($param['param_value'] === $valor) {
            continue;
        }
        $db->query('UPDATE admin.tb_params SET param_value = :v, param_actualizado = now(), fk_usuario_actualiza = :u WHERE param_id = :id');
        $db->bind(':v', $valor);
        $db->bind(':u', $usuario);
        $db->bind(':id', (int) $param['param_id']);
        $db->execute();
        $db->query('INSERT INTO admin.tb_params_historial (fk_param_id, historial_valor_anterior, historial_valor_nuevo, fk_usuario_id) VALUES (:id, :a, :n, :u)');
        $db->bind(':id', (int) $param['param_id']);
        $db->bind(':a', $param['param_value']);
        $db->bind(':n', $valor);
        $db->bind(':u', $usuario);
        $db->execute();
    }
    $db->endTransaction();
    jsonResponse(['msg' => 'Datos de la institución actualizados', 'marca' => marcaDatos($db)]);
} catch (Throwable $e) {
    $db?->cancelTransaction();
    apiError($e, 'Error al guardar los datos de la institución');
}
