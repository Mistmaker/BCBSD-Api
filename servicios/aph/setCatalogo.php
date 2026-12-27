<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/sppat.php';
// POST { tipo: 'ambulancia' | 'establecimiento' | 'tarifa', ...datos }: crea (sin id) o edita.
// Ambulancias y establecimientos: APH_CATALOGOS. Tarifas del SPPAT: APH_SPPAT_GESTIONAR.
apiMetodo(['POST']);
$p = apiCuerpoJson();
$db = null;
try {
    $db = new Database();
    $tipo = prop($p, 'tipo');
    $estado = fn(string $c) => prop($p, $c) === 'INACTIVO' ? 'INACTIVO' : 'ACTIVO';
    if ($tipo === 'tarifa') {
        requirePermiso($db, 'APH_SPPAT_GESTIONAR');
        $d = sppatTarifaValidar($p);
        [$tabla, $clave, $fila] = ['tb_tarifas', 'tarifa_id', $d['cab']];
    } elseif ($tipo === 'ambulancia') {
        requirePermiso($db, 'APH_CATALOGOS');
        [$tabla, $clave, $fila] = ['tb_ambulancias', 'ambulancia_id', ['fk_vehiculo_id' => invId(prop($p, 'fk_vehiculo_id'), 'el vehículo') ?? throw new ValidacionException('Seleccione el vehículo'),
            'ambulancia_numero' => invTexto(prop($p, 'ambulancia_numero'), true), 'ambulancia_unicodigo' => invTexto(prop($p, 'ambulancia_unicodigo'), true), 'ambulancia_tipologia' => invTexto(prop($p, 'ambulancia_tipologia'), true),
            'ambulancia_zona' => invTexto(prop($p, 'ambulancia_zona'), true), 'ambulancia_estado' => $estado('ambulancia_estado')]];
    } elseif ($tipo === 'establecimiento') {
        requirePermiso($db, 'APH_CATALOGOS');
        [$tabla, $clave, $fila] = ['tb_establecimientos', 'establecimiento_id', ['establecimiento_nombre' => invTexto(prop($p, 'establecimiento_nombre'), true) ?? throw new ValidacionException('Ingrese el nombre del establecimiento'),
            'establecimiento_unicodigo' => invTexto(prop($p, 'establecimiento_unicodigo'), true), 'establecimiento_estado' => $estado('establecimiento_estado')]];
    } else {
        throw new ValidacionException('Catálogo desconocido');
    }
    $id = invId(prop($p, $clave), 'el registro');
    $db->beginTransaction();
    if ($id === null) {
        $id = aphInsertar($db, $tabla, $fila, $clave);
    } elseif (!invFilas($db, "UPDATE aph.$tabla SET " . implode(', ', array_map(fn($c) => "$c = :$c", array_keys($fila))) . " WHERE $clave = :id_ RETURNING $clave",
        array_combine(array_map(fn($c) => ":$c", array_keys($fila)), array_values($fila)) + [':id_' => $id])) {
        throw new ValidacionException('El registro no existe');
    }
    if ($tipo === 'tarifa') { // un producto se cobra con una sola tarifa: la última que lo toma
        invEjecutar($db, 'DELETE FROM aph.tb_tarifa_productos WHERE fk_tarifa_id = :t', [':t' => $id]);
        foreach ($d['productos'] as $x) {
            invEjecutar($db, 'INSERT INTO aph.tb_tarifa_productos (fk_producto_id, fk_tarifa_id) VALUES (:p, :t) ON CONFLICT (fk_producto_id) DO UPDATE SET fk_tarifa_id = excluded.fk_tarifa_id', [':p' => $x, ':t' => $id]);
        }
    }
    $db->endTransaction();
    jsonResponse(['msg' => 'Registro guardado', 'id' => $id]);
} catch (Throwable $e) {
    $db?->cancelTransaction();
    apiError($e, 'Error al guardar el catálogo');
}
