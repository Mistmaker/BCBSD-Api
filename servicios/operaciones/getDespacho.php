<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/partes.php';
// GET            -> encabezados de los últimos 7 días y todos los que sigan pendientes (sin personas, víctimas ni descripción)
// GET ?config=1  -> listas del encabezado: estaciones, unidades, formas de aviso y ubicación por defecto
// Privilegio: OPE_DESPACHO.
apiMetodo(['GET']);
try {
    $db = new Database();
    requirePermiso($db, 'OPE_DESPACHO');
    $lista = function (string $sql) use ($db): array {
        $db->query($sql);
        return $db->resultset();
    };
    if (!empty($_GET['config'])) {
        $parroquia = (int) parametro($db, 'OPE_PARTE_PARROQUIA_ID', 0);
        jsonResponse([
            'estaciones' => $lista("SELECT estacion_id, estacion_nombre FROM operaciones.tb_estaciones
                                     WHERE COALESCE(estacion_estado, 'ACTIVO') NOT IN ('INACTIVO', 'ELIMINADO') AND COALESCE(estacion_atiende_partes, COALESCE(estacion_tipo, 'ESTACION') IN ('ESTACION', 'GRUPO'))
                                     ORDER BY (estacion_tipo = 'ESTACION') DESC, estacion_nombre"),
            'vehiculos' => $lista("SELECT vehiculo_id, vehiculo_placa, vehiculo_sigla, vehiculo_tipo, fk_estacion_id FROM administrativo.tb_vehiculos
                                    WHERE COALESCE(vehiculo_estado, 'ACTIVO') NOT IN ('INACTIVO', 'BAJA', 'ELIMINADO') ORDER BY vehiculo_sigla, vehiculo_placa"),
            'formas_aviso' => array_column($lista("SELECT forma_aviso_descripcion AS d FROM operaciones.tb_partes_catalogo_forma_aviso WHERE forma_aviso_estado = 'ACTIVO' ORDER BY forma_aviso_id"), 'd'),
            'ubicacion' => $parroquia > 0 ? ($lista("SELECT pa.parish_id AS parroquia, t.town_id AS canton, t.fk_state_id AS provincia
                                                       FROM resources.parishes pa JOIN resources.towns t ON t.town_id = pa.fk_town_id WHERE pa.parish_id = $parroquia")[0] ?? null) : null,
        ]);
    }
    $filas = $lista("SELECT p.parte_id, p.parte_numero, p.parte_tipo, p.parte_estado, p.fk_estacion_id, e.estacion_nombre, p.parte_fecha::text AS parte_fecha, to_char(p.parte_hora_aviso, 'HH24:MI') AS parte_hora_aviso,
               p.parte_forma_aviso, p.parte_codigo_salida, p.parte_direccion, p.parte_calle_principal, p.parte_calle_secundaria, p.parte_sector, p.parte_referencia, p.parte_telefono,
               p.parte_informacion_alertante, p.parte_provincia, p.parte_canton, p.parte_parroquia, h.usuario_nombre AS despachado_por,
               (SELECT string_agg(COALESCE(v.parte_vehiculo_siglas, v.parte_vehiculo_placa), ', ' ORDER BY v.parte_vehiculo_id) FROM operaciones.tb_partes_vehiculos v WHERE v.fk_parte_id = p.parte_id) AS unidades,
               (SELECT json_agg(v.fk_vehiculo_id ORDER BY v.parte_vehiculo_id) FROM operaciones.tb_partes_vehiculos v WHERE v.fk_parte_id = p.parte_id AND v.fk_vehiculo_id IS NOT NULL) AS vehiculos,
               (SELECT c.usuario_nombre FROM operaciones.tb_partes_historial c WHERE c.fk_parte_id = p.parte_id AND c.historial_accion = 'COMPLETADO' ORDER BY c.historial_id LIMIT 1) AS completado_por
          FROM operaciones.tb_partes p
          JOIN operaciones.tb_partes_historial h ON h.fk_parte_id = p.parte_id AND h.historial_accion = 'ENCABEZADO'
          LEFT JOIN operaciones.tb_estaciones e ON e.estacion_id = p.fk_estacion_id
         WHERE p.parte_estado = 'PENDIENTE' OR p.parte_fecha >= current_date - 7
         ORDER BY p.parte_fecha DESC, p.parte_hora_aviso DESC, p.parte_id DESC LIMIT 300");
    jsonResponse(array_map(fn($f) => ['vehiculos' => json_decode($f['vehiculos'] ?? '[]')] + $f, $filas));
} catch (Throwable $e) {
    apiError($e, 'Error al consultar los despachos');
}
