<?php
/*
 * Órdenes de trabajo (servicios generales): lavado de vehículos y trabajos externos sobre una unidad.
 * Código {SIGLAS}{AA}ODT{NNNNN} (mantCodigo); se emite una orden por unidad, con números consecutivos.
 * Migración: migrations/servicios-generales/03-ordenes-trabajo.sql.
 */
require_once __DIR__ . '/api.php';
require_once __DIR__ . '/mantenimiento.php'; // mantCodigo, mantLista, mantDirectorAdministrativo

const ODT_TIPO = 'ODT';
const ODT_ESTADOS = ['EMITIDA', 'ANULADA'];

/** Texto en una línea y en mayúsculas ("  lavadora   cedeño " -> "LAVADORA CEDEÑO"); null si queda vacío. */
function odtTexto($v): ?string
{
    $t = mb_strtoupper(trim(preg_replace('/\s+/u', ' ', (string) $v)));
    return $t === '' ? null : $t;
}

/**
 * Fecha "válido hasta" por defecto: $dias después de la emisión, o el último día del mes de emisión si $dias <= 0
 * (como el sistema anterior: emitida el 2026-06-03, válida hasta el 2026-06-30).
 */
function odtValidoHastaPorDefecto(string $emision, int $dias = 0): string
{
    $t = strtotime(substr($emision, 0, 10));
    return $dias > 0 ? date('Y-m-d', strtotime("+$dias days", $t)) : date('Y-m-t', $t);
}

/**
 * Parámetro ODT_CONTINUAR_NUMERACION ("2026:340"): último número del sistema anterior para ese año.
 * Devuelve el número si el año coincide; 0 en otro caso (vacío, mal escrito u otro año).
 */
function odtContinuacion(?string $valor, int $anio): int
{
    if (!preg_match('/^\s*(\d{4})\s*[:\-\/]\s*(\d+)\s*$/', (string) $valor, $m)) {
        return 0;
    }
    return (int) $m[1] === $anio ? (int) $m[2] : 0;
}

/**
 * Valida y normaliza la orden (lanza ValidacionException). $tipos: tipos de trabajo permitidos (parámetro).
 * $multiple = true al emitir (vehiculos: [ids]); false al editar (fk_vehiculo_id).
 * Devuelve ['vehiculos' => int[], 'tipo' => , 'destino' => , 'emision' => 'Y-m-d H:i:s', 'valido_hasta' => 'Y-m-d',
 *           'responsable_id' => int, 'responsable_cargo' => , 'director_id' => ?int, 'director_cargo' => , 'observaciones' => ].
 */
function odtValidar(object $o, array $tipos, bool $multiple = true): array
{
    $vehiculos = $multiple ? (array) prop($o, 'vehiculos', []) : [prop($o, 'fk_vehiculo_id')];
    $vehiculos = array_values(array_unique(array_filter(array_map('intval', $vehiculos), fn($v) => $v > 0)));
    if (!$vehiculos) {
        throw new ValidacionException($multiple ? 'Seleccione al menos una unidad' : 'Seleccione la unidad');
    }
    if (!$multiple && count($vehiculos) !== 1) {
        throw new ValidacionException('Una orden corresponde a una sola unidad');
    }
    if (!prop($o, 'responsable_id')) {
        throw new ValidacionException('Seleccione al responsable');
    }
    $tipo = odtTexto(prop($o, 'orden_tipo_trabajo'));
    if ($tipo === null) {
        throw new ValidacionException('Seleccione el tipo de trabajo');
    }
    $permitidos = array_map('odtTexto', $tipos);
    if ($permitidos && !in_array($tipo, $permitidos, true)) {
        throw new ValidacionException("El tipo de trabajo \"$tipo\" no está en la lista (parámetro ODT_TIPOS_TRABAJO)");
    }
    $destino = odtTexto(prop($o, 'orden_destino'));
    if ($destino === null) {
        throw new ValidacionException('Indique el destino (lavadora o taller)');
    }
    $emision = str_replace('T', ' ', trim((string) prop($o, 'orden_fecha_emision', '')));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}( \d{2}:\d{2}(:\d{2})?)?$/', $emision) || strtotime($emision) === false) {
        throw new ValidacionException('Fecha de emisión inválida');
    }
    $emision = date('Y-m-d H:i:s', strtotime($emision));
    $hasta = trim((string) prop($o, 'orden_valido_hasta', ''));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta) || strtotime($hasta) === false) {
        throw new ValidacionException('Fecha "válido hasta" inválida');
    }
    if ($hasta < substr($emision, 0, 10)) {
        throw new ValidacionException('"Válido hasta" no puede ser anterior a la fecha de emisión');
    }
    $texto = fn($v) => trim(preg_replace('/\s+/u', ' ', (string) $v)) ?: null;
    return [
        'vehiculos' => $vehiculos,
        'tipo' => $tipo,
        'destino' => $destino,
        'emision' => $emision,
        'valido_hasta' => $hasta,
        'responsable_id' => (int) prop($o, 'responsable_id'),
        'responsable_cargo' => odtTexto(prop($o, 'responsable_cargo')),
        'director_id' => prop($o, 'director_id') ? (int) prop($o, 'director_id') : null,
        'director_cargo' => odtTexto(prop($o, 'director_cargo')),
        'observaciones' => $texto(prop($o, 'orden_observaciones')),
    ];
}

/**
 * Siguiente número del año: el mayor entre lo emitido en el sistema y el último del sistema anterior (parámetro).
 * Llamar dentro de la transacción que inserta (bloqueo: dos usuarios no obtienen el mismo número).
 */
function odtSiguienteSerie(Database $db, int $anio, int $continuacion): int
{
    $db->query("SELECT pg_advisory_xact_lock(hashtext('logistica.tb_ordenestrabajo.serie'))");
    $db->execute();
    $db->query('SELECT COALESCE(MAX(orden_serie), 0) AS serie FROM logistica.tb_ordenestrabajo WHERE orden_anio = :a');
    $db->bind(':a', $anio);
    return max((int) $db->single()['serie'], $continuacion) + 1;
}

/** Órdenes con unidad, responsable, director y usuario. $donde / $params filtran (alias o, v). */
function odtListar(Database $db, string $donde = '', array $params = [], int $limite = 0): array
{
    $db->query("SELECT o.orden_id, o.orden_codigo, o.orden_anio, o.orden_serie, o.orden_lote, o.fk_vehiculo_id,
                       o.orden_tipo_trabajo, o.orden_destino, to_char(o.orden_fecha_emision, 'YYYY-MM-DD HH24:MI') AS orden_fecha_emision,
                       o.orden_valido_hasta::text AS orden_valido_hasta, o.director_id, o.director_cargo, o.responsable_id, o.responsable_cargo,
                       o.orden_observaciones, o.orden_estado, o.orden_motivo_anulacion,
                       to_char(o.orden_fecha_anulacion, 'YYYY-MM-DD HH24:MI') AS orden_fecha_anulacion,
                       to_char(o.orden_registro, 'YYYY-MM-DD HH24:MI:SS') AS orden_registro,
                       v.vehiculo_sigla, v.vehiculo_placa, v.vehiculo_marca, v.vehiculo_modelo, v.vehiculo_tipo, v.vehiculo_motor, v.vehiculo_chasis,
                       COALESCE(e.estacion_nombre, d.direccion_nombre) AS vehiculo_unidad,
                       NULLIF(trim(concat_ws(' ', r.persona_apellidos, r.persona_nombres)), '') AS responsable_nombre,
                       r.persona_doc_identidad AS responsable_cc, r.puesto_nombre AS responsable_puesto,
                       NULLIF(trim(concat_ws(' ', di.persona_apellidos, di.persona_nombres)), '') AS director_nombre,
                       di.persona_doc_identidad AS director_cc, di.puesto_nombre AS director_puesto,
                       u.usuario_login AS usuario, ua.usuario_login AS usuario_anula
                  FROM logistica.tb_ordenestrabajo o
                  JOIN administrativo.tb_vehiculos v ON v.vehiculo_id = o.fk_vehiculo_id
                  LEFT JOIN operaciones.tb_estaciones e ON e.estacion_id = v.fk_estacion_id
                  LEFT JOIN tthh.tb_direcciones d ON d.direccion_id = v.fk_direccion_id
                  LEFT JOIN tthh.vw_personal_simple r ON r.ppersonal_id = o.responsable_id
                  LEFT JOIN tthh.vw_personal_simple di ON di.ppersonal_id = o.director_id
                  LEFT JOIN admin.tb_usuarios u ON u.usuario_id = o.fk_usuario_id
                  LEFT JOIN admin.tb_usuarios ua ON ua.usuario_id = o.fk_usuario_anula
                 WHERE TRUE $donde
                 ORDER BY o.orden_anio DESC, o.orden_serie DESC" . ($limite > 0 ? " LIMIT $limite" : ''));
    foreach ($params as $k => $v) {
        $db->bind($k, $v);
    }
    return $db->resultset();
}

/** Unidades que pueden recibir una orden: activas, con su estación o dirección. */
function odtVehiculos(Database $db): array
{
    $db->query("SELECT v.vehiculo_id, v.vehiculo_sigla, v.vehiculo_placa, v.vehiculo_marca, v.vehiculo_modelo, v.vehiculo_tipo,
                       v.vehiculo_motor, v.vehiculo_chasis, COALESCE(e.estacion_nombre, d.direccion_nombre) AS vehiculo_unidad
                  FROM administrativo.tb_vehiculos v
                  LEFT JOIN operaciones.tb_estaciones e ON e.estacion_id = v.fk_estacion_id
                  LEFT JOIN tthh.tb_direcciones d ON d.direccion_id = v.fk_direccion_id
                 WHERE upper(COALESCE(v.vehiculo_estado, 'ACTIVO')) NOT IN ('INACTIVO', 'BAJA', 'ELIMINADO', 'DADO DE BAJA')
                 ORDER BY COALESCE(e.estacion_nombre, d.direccion_nombre) NULLS LAST, v.vehiculo_sigla, v.vehiculo_placa");
    return $db->resultset();
}
