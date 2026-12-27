<?php
/*
 * Inventario: productos, bodegas (general -> estación -> unidad), movimientos con motivo, existencias por lote y kardex.
 * El kardex solo lo escribe invMover() al confirmar o anular un documento. Costo promedio ponderado por bodega y producto.
 * Migración: migrations/inventario/01-inventario.sql.
 */
require_once __DIR__ . '/api.php';
require_once __DIR__ . '/mantenimiento.php'; // mantCodigo

const INV_TIPOS = ['INGRESO' => 'ING', 'EGRESO' => 'EGR', 'TRANSFERENCIA' => 'TRF', 'AJUSTE' => 'AJU'];
const INV_TIPOS_PRODUCTO = ['MEDICAMENTO', 'DISPOSITIVO MÉDICO', 'MATERIAL', 'OTRO'];
const INV_TIPOS_BODEGA = ['GENERAL', 'ESTACION', 'UNIDAD'];
/** Privilegios que permiten leer las listas del módulo */
const INV_LECTURA = ['INV_EXISTENCIAS', 'INV_MOVIMIENTOS', 'INV_MOVIMIENTO_REGISTRAR', 'INV_KARDEX', 'INV_PRODUCTOS', 'INV_BODEGAS', 'INV_EGRESO_IMPORTAR'];

function invTexto($v, bool $mayusculas = false): ?string
{
    $t = trim(preg_replace('/\s+/u', ' ', (string) $v));
    return $t === '' ? null : ($mayusculas ? mb_strtoupper($t) : $t);
}

function invId($v, string $campo): ?int
{
    if ($v === null || $v === '' || $v === 0) {
        return null;
    }
    $n = filter_var($v, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $n === false ? throw new ValidacionException("Valor inválido en $campo") : $n;
}

function invFecha($v, string $campo): ?string
{
    $t = invTexto($v);
    if ($t === null) {
        return null;
    }
    $f = DateTime::createFromFormat('!Y-m-d', substr($t, 0, 10));
    return $f && $f->format('Y-m-d') === substr($t, 0, 10) ? substr($t, 0, 10) : throw new ValidacionException("Fecha inválida en $campo");
}

function invCantidad($v): string
{
    return rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ',');
}

/** Consulta con parámetros */
function invFilas(Database $db, string $sql, array $params = []): array
{
    $db->query($sql);
    foreach ($params as $k => $v) {
        $db->bind($k, is_bool($v) ? ($v ? 'true' : 'false') : $v);
    }
    return $db->resultset();
}

/** Los decimales llegan como texto desde PDO: se envían como número (null se conserva) */
function invNumeros(array $filas, string ...$campos): array
{
    foreach ($filas as &$f) {
        foreach ($campos as $c) {
            $f[$c] = $f[$c] === null ? null : (float) $f[$c];
        }
    }
    return $filas;
}

function invEjecutar(Database $db, string $sql, array $params = []): void
{
    $db->query($sql);
    foreach ($params as $k => $v) {
        $db->bind($k, is_bool($v) ? ($v ? 'true' : 'false') : $v);
    }
    $db->execute();
}

/** Inserta (id null) o actualiza una fila por su clave; devuelve el id o null si no existe */
function invGuardarFila(Database $db, string $tabla, string $clave, ?int $id, array $fila): ?int
{
    $cols = array_keys($fila);
    $params = array_combine(array_map(fn($c) => ":$c", $cols), array_values($fila));
    $sql = $id === null
        ? "INSERT INTO inventario.$tabla (" . implode(', ', $cols) . ') VALUES (:' . implode(', :', $cols) . ") RETURNING $clave"
        : "UPDATE inventario.$tabla SET " . implode(', ', array_map(fn($c) => "$c = :$c", $cols)) . " WHERE $clave = :id_ RETURNING $clave";
    $r = invFilas($db, $sql, $params + ($id === null ? [] : [':id_' => $id]));
    return $r ? (int) $r[0][$clave] : null;
}

// ---- Productos y bodegas ------------------------------------------------------------------------------------------

function invProductoValidar(object $p): array
{
    $codigo = invTexto(prop($p, 'producto_codigo'), true) ?? throw new ValidacionException('Ingrese el código del producto');
    $nombre = invTexto(prop($p, 'producto_nombre'), true) ?? throw new ValidacionException('Ingrese el nombre del producto');
    $tipo = invTexto(prop($p, 'producto_tipo'), true) ?? 'MATERIAL';
    if (!in_array($tipo, INV_TIPOS_PRODUCTO, true)) {
        throw new ValidacionException('Tipo de producto inválido');
    }
    return ['producto_codigo' => $codigo, 'producto_nombre' => $nombre, 'producto_tipo' => $tipo,
        'producto_presentacion' => invTexto(prop($p, 'producto_presentacion'), true), 'producto_concentracion' => invTexto(prop($p, 'producto_concentracion'), true),
        'producto_categoria' => invTexto(prop($p, 'producto_categoria'), true), 'producto_unidad' => invTexto(prop($p, 'producto_unidad'), true) ?? 'UNIDAD',
        'producto_controla_lote' => prop($p, 'producto_controla_lote') === true,
        'producto_estado' => prop($p, 'producto_estado') === 'INACTIVO' ? 'INACTIVO' : 'ACTIVO'];
}

function invBodegaValidar(object $b): array
{
    $nombre = invTexto(prop($b, 'bodega_nombre'), true) ?? throw new ValidacionException('Ingrese el nombre de la bodega');
    $tipo = invTexto(prop($b, 'bodega_tipo'), true);
    if (!in_array($tipo, INV_TIPOS_BODEGA, true)) {
        throw new ValidacionException('Seleccione el tipo de bodega');
    }
    $estacion = invId(prop($b, 'fk_estacion_id'), 'la estación');
    $vehiculo = invId(prop($b, 'fk_vehiculo_id'), 'la unidad');
    $padre = invId(prop($b, 'fk_bodega_padre_id'), 'la bodega que abastece');
    if ($tipo === 'ESTACION' && !$estacion) {
        throw new ValidacionException('Seleccione la estación de la bodega');
    }
    if ($tipo === 'UNIDAD' && !$vehiculo) {
        throw new ValidacionException('Seleccione la unidad (ambulancia) de la bodega');
    }
    if ($padre !== null && $padre === invId(prop($b, 'bodega_id'), 'la bodega')) {
        throw new ValidacionException('Una bodega no puede abastecerse de sí misma');
    }
    return ['bodega_nombre' => $nombre, 'bodega_tipo' => $tipo, 'fk_estacion_id' => $tipo === 'GENERAL' ? null : $estacion, 'fk_vehiculo_id' => $tipo === 'UNIDAD' ? $vehiculo : null,
        'fk_bodega_padre_id' => $tipo === 'GENERAL' ? null : $padre, 'fk_responsable_id' => invId(prop($b, 'fk_responsable_id'), 'el responsable'),
        'bodega_estado' => prop($b, 'bodega_estado') === 'INACTIVO' ? 'INACTIVO' : 'ACTIVO'];
}

// ---- Documentos ---------------------------------------------------------------------------------------------------

/**
 * Valida un movimiento sin consultar la base (lanza ValidacionException).
 * Devuelve ['cab' => columnas, 'motivo_nuevo' => texto|null, 'detalle' => [[producto, lote_id, lote_codigo, caducidad, cantidad, costo]...]].
 */
function invDocumentoValidar(object $d, ?string $hoy = null): array
{
    $hoy ??= date('Y-m-d');
    $tipo = invTexto(prop($d, 'documento_tipo'), true);
    if (!isset(INV_TIPOS[$tipo])) {
        throw new ValidacionException('Tipo de movimiento inválido');
    }
    $fecha = invFecha(prop($d, 'documento_fecha'), 'la fecha del movimiento') ?? $hoy;
    if ($fecha > $hoy) {
        throw new ValidacionException('La fecha no puede ser futura');
    }
    $origen = invId(prop($d, 'fk_bodega_origen_id'), 'la bodega de origen');
    $destino = invId(prop($d, 'fk_bodega_destino_id'), 'la bodega de destino');
    if (in_array($tipo, ['EGRESO', 'TRANSFERENCIA'], true) && !$origen) {
        throw new ValidacionException('Seleccione la bodega de la que sale');
    }
    if (in_array($tipo, ['INGRESO', 'TRANSFERENCIA'], true) && !$destino) {
        throw new ValidacionException('Seleccione la bodega a la que entra');
    }
    if ($tipo === 'AJUSTE' && !$destino) {
        throw new ValidacionException('Seleccione la bodega que se contó');
    }
    if ($tipo === 'TRANSFERENCIA' && $origen === $destino) {
        throw new ValidacionException('La bodega de origen y la de destino deben ser distintas');
    }
    $motivo = invId(prop($d, 'fk_motivo_id'), 'el motivo');
    $motivoNuevo = $motivo ? null : invTexto(prop($d, 'motivo_nuevo'), true);
    if (in_array($tipo, ['INGRESO', 'EGRESO'], true) && !$motivo && !$motivoNuevo) {
        throw new ValidacionException('Seleccione o escriba el motivo');
    }
    $obs = invTexto(prop($d, 'documento_observaciones'));
    if ($tipo === 'AJUSTE' && $obs === null) {
        throw new ValidacionException('Explique en observaciones el motivo del ajuste');
    }
    $detalle = [];
    foreach ((array) prop($d, 'detalle', []) as $i => $f) {
        $f = (object) $f;
        $n = 'Ítem ' . ($i + 1);
        $producto = invId(prop($f, 'fk_producto_id'), $n) ?? throw new ValidacionException("$n: seleccione el producto");
        $cant = prop($f, 'detalle_cantidad');
        if (!is_numeric($cant) || (float) $cant < 0 || ((float) $cant == 0 && $tipo !== 'AJUSTE')) {
            throw new ValidacionException("$n: " . ($tipo === 'AJUSTE' ? 'ingrese la cantidad contada (0 si no hay)' : 'la cantidad debe ser mayor a 0'));
        }
        $costo = prop($f, 'detalle_costo');
        if ($tipo !== 'INGRESO' || $costo === null || $costo === '') {
            $costo = null; // sin costo: se toma el promedio vigente
        } elseif (!is_numeric($costo) || (float) $costo < 0) {
            throw new ValidacionException("$n: costo inválido");
        }
        $loteId = invId(prop($f, 'fk_lote_id'), "$n (lote)");
        $loteCodigo = $loteId ? null : invTexto(prop($f, 'lote_codigo'), true);
        $caducidad = $loteId ? null : invFecha(prop($f, 'lote_caducidad'), "$n (caducidad)");
        if ($caducidad !== null && $tipo === 'INGRESO' && $caducidad < $fecha) {
            throw new ValidacionException("$n: el lote ya está caducado");
        }
        $clave = $producto . '|' . ($loteId ?? "$loteCodigo/$caducidad");
        if (isset($detalle[$clave])) {
            throw new ValidacionException("$n: el producto" . ($loteId || $loteCodigo ? ' y lote ya están' : ' ya está') . ' en la lista');
        }
        $detalle[$clave] = ['producto' => $producto, 'lote_id' => $loteId, 'lote_codigo' => $loteCodigo, 'caducidad' => $caducidad,
            'cantidad' => round((float) $cant, 3), 'costo' => $costo === null ? null : round((float) $costo, 6)];
    }
    if (!$detalle) {
        throw new ValidacionException('Agregue al menos un producto');
    }
    $cab = ['documento_tipo' => $tipo, 'documento_fecha' => $fecha, 'fk_motivo_id' => $motivo, 'documento_referencia' => invTexto(prop($d, 'documento_referencia'), true),
        'fk_bodega_origen_id' => in_array($tipo, ['EGRESO', 'TRANSFERENCIA'], true) ? $origen : null, 'fk_bodega_destino_id' => $tipo === 'EGRESO' ? null : $destino,
        'documento_observaciones' => $obs];
    foreach (['entrega_nombre', 'entrega_cargo', 'recibe_nombre', 'recibe_cargo'] as $c) {
        $cab[$c] = invTexto(prop($d, $c));
    }
    return ['cab' => $cab, 'motivo_nuevo' => $motivoNuevo, 'detalle' => array_values($detalle)];
}

/**
 * Guarda un movimiento en BORRADOR (no mueve existencias). Dentro de una transacción. Devuelve [id, código].
 * $sinLote: acepta una salida sin lote (consumo de una hoja 002 por regularizar); no se podrá confirmar hasta que bodega lo elija.
 */
function invDocumentoGuardar(Database $db, string $siglas, ?int $id, array $d, int $usuario, bool $sinLote = false): array
{
    $cab = $d['cab'];
    $tipo = $cab['documento_tipo'];
    $codigo = null;
    if ($id !== null) {
        $actual = invFilas($db, 'SELECT documento_estado, documento_codigo, documento_tipo, documento_anio FROM inventario.tb_documentos WHERE documento_id = :id FOR UPDATE', [':id' => $id])[0]
            ?? throw new ValidacionException('El movimiento no existe');
        if ($actual['documento_estado'] !== 'BORRADOR') {
            throw new ValidacionException('Solo se edita un borrador. Uno confirmado se anula y se registra de nuevo');
        }
        if ($actual['documento_tipo'] !== $tipo || (int) $actual['documento_anio'] !== (int) substr($cab['documento_fecha'], 0, 4)) {
            throw new ValidacionException('No se puede cambiar el tipo ni el año de un movimiento ya numerado');
        }
        $codigo = $actual['documento_codigo'];
    }
    if ($d['motivo_nuevo'] !== null) {
        invEjecutar($db, 'INSERT INTO inventario.tb_motivos (motivo_tipo, motivo_nombre) VALUES (:t, :n) ON CONFLICT DO NOTHING', [':t' => $tipo, ':n' => $d['motivo_nuevo']]);
        $cab['fk_motivo_id'] = (int) invFilas($db, 'SELECT motivo_id FROM inventario.tb_motivos WHERE motivo_tipo = :t AND upper(motivo_nombre) = :n', [':t' => $tipo, ':n' => $d['motivo_nuevo']])[0]['motivo_id'];
    }
    if (!in_array($tipo, ['INGRESO', 'EGRESO'], true)) {
        $cab['fk_motivo_id'] = null;
    } else {
        $m = invFilas($db, 'SELECT motivo_tipo, motivo_nombre, motivo_pide_referencia FROM inventario.tb_motivos WHERE motivo_id = :m', [':m' => $cab['fk_motivo_id']])[0] ?? null;
        if (!$m || $m['motivo_tipo'] !== $tipo) {
            throw new ValidacionException('El motivo no corresponde al tipo de movimiento');
        }
        if ($m['motivo_pide_referencia'] && $cab['documento_referencia'] === null) {
            throw new ValidacionException("El motivo {$m['motivo_nombre']} exige el número de comprobante");
        }
    }
    foreach (array_filter([$cab['fk_bodega_origen_id'], $cab['fk_bodega_destino_id']]) as $b) {
        if ((invFilas($db, 'SELECT bodega_estado FROM inventario.tb_bodegas WHERE bodega_id = :b', [':b' => $b])[0]['bodega_estado'] ?? '') !== 'ACTIVO') {
            throw new ValidacionException('La bodega no existe o está inactiva');
        }
    }
    if ($id === null) {
        $anio = (int) substr($cab['documento_fecha'], 0, 4);
        invFilas($db, 'SELECT pg_advisory_xact_lock(hashtext(:k))', [':k' => "inventario.tb_documentos.$tipo.$anio"]);
        $serie = (int) invFilas($db, 'SELECT COALESCE(MAX(documento_serie), 0) + 1 AS n FROM inventario.tb_documentos WHERE documento_tipo = :t AND documento_anio = :a', [':t' => $tipo, ':a' => $anio])[0]['n'];
        $codigo = mantCodigo($siglas, INV_TIPOS[$tipo], $serie, $anio);
        $id = invGuardarFila($db, 'tb_documentos', 'documento_id', null, $cab + ['documento_codigo' => $codigo, 'documento_anio' => $anio, 'documento_serie' => $serie, 'fk_usuario_id' => $usuario]);
    } else {
        invGuardarFila($db, 'tb_documentos', 'documento_id', $id, $cab);
        invEjecutar($db, 'DELETE FROM inventario.tb_documentos_detalle WHERE fk_documento_id = :id', [':id' => $id]);
    }
    foreach ($d['detalle'] as $i => $f) {
        $n = 'Ítem ' . ($i + 1);
        $p = invFilas($db, 'SELECT producto_nombre, producto_controla_lote, producto_estado FROM inventario.tb_productos WHERE producto_id = :p', [':p' => $f['producto']])[0]
            ?? throw new ValidacionException("$n: el producto no existe");
        if ($p['producto_estado'] !== 'ACTIVO' && $tipo === 'INGRESO') {
            throw new ValidacionException("$n: {$p['producto_nombre']} está inactivo");
        }
        $lote = $f['lote_id'];
        if (!$p['producto_controla_lote']) {
            $lote = null;
        } elseif ($lote !== null) {
            if (!invFilas($db, 'SELECT 1 FROM inventario.tb_lotes WHERE lote_id = :l AND fk_producto_id = :p', [':l' => $lote, ':p' => $f['producto']])) {
                throw new ValidacionException("$n: el lote no es de {$p['producto_nombre']}");
            }
        } elseif (in_array($tipo, ['EGRESO', 'TRANSFERENCIA'], true) && $sinLote) {
            $lote = null;
        } elseif (in_array($tipo, ['EGRESO', 'TRANSFERENCIA'], true)) {
            throw new ValidacionException("$n: seleccione el lote de {$p['producto_nombre']}");
        } elseif ($f['lote_codigo'] === null || $f['caducidad'] === null) {
            throw new ValidacionException("$n: ingrese el lote y la caducidad de {$p['producto_nombre']}");
        } else {
            $params = [':p' => $f['producto'], ':l' => $f['lote_codigo'], ':c' => $f['caducidad']];
            invEjecutar($db, 'INSERT INTO inventario.tb_lotes (fk_producto_id, lote_codigo, lote_caducidad) VALUES (:p, :l, :c) ON CONFLICT DO NOTHING', $params);
            $lote = (int) invFilas($db, 'SELECT lote_id FROM inventario.tb_lotes WHERE fk_producto_id = :p AND upper(lote_codigo) = upper(:l) AND lote_caducidad = :c', $params)[0]['lote_id'];
        }
        invGuardarFila($db, 'tb_documentos_detalle', 'detalle_id', null, ['fk_documento_id' => $id, 'fk_producto_id' => $f['producto'], 'fk_lote_id' => $lote,
            'detalle_cantidad' => $f['cantidad'], 'detalle_costo' => $f['costo']]);
    }
    return [$id, $codigo];
}

/** Bloquea los saldos que se van a tocar, siempre en el mismo orden (dos usuarios no descuentan lo mismo ni se traban entre sí) */
function invBloquear(Database $db, array $bodegas, array $productos): void
{
    $pares = [];
    foreach (array_unique($bodegas) as $b) {
        foreach (array_unique($productos) as $p) {
            $pares[] = [(int) $b, (int) $p];
        }
    }
    sort($pares);
    foreach ($pares as [$b, $p]) {
        invEjecutar($db, 'INSERT INTO inventario.tb_saldos (fk_bodega_id, fk_producto_id) VALUES (:b, :p) ON CONFLICT DO NOTHING', [':b' => $b, ':p' => $p]);
        invFilas($db, 'SELECT 1 FROM inventario.tb_saldos WHERE fk_bodega_id = :b AND fk_producto_id = :p FOR UPDATE', [':b' => $b, ':p' => $p]);
    }
}

/** Costo promedio después de mover $delta unidades (entrada > 0, salida < 0) al costo indicado */
function invPromedio(float $saldo, float $promedio, float $delta, float $costo): float
{
    $nuevo = $saldo + $delta;
    if ($nuevo <= 0) {
        return $promedio;
    }
    $valor = $saldo * $promedio + $delta * $costo;
    return $valor >= 0 ? round($valor / $nuevo, 6) : $promedio;
}

/** Aplica un movimiento a una bodega (saldo ya bloqueado) y lo escribe en el kardex. $costo null = promedio vigente. Devuelve el costo usado. */
function invMover(Database $db, int $documento, string $fecha, string $concepto, int $bodega, int $producto, ?int $lote, float $delta, ?float $costo = null): float
{
    $s = invFilas($db, 'SELECT s.saldo_cantidad, s.saldo_costo_promedio, p.producto_nombre, b.bodega_nombre, COALESCE(x.existencia_cantidad, 0) AS existencia, l.lote_codigo
          FROM inventario.tb_saldos s JOIN inventario.tb_productos p ON p.producto_id = s.fk_producto_id JOIN inventario.tb_bodegas b ON b.bodega_id = s.fk_bodega_id
          LEFT JOIN inventario.tb_existencias x ON x.fk_bodega_id = s.fk_bodega_id AND x.fk_producto_id = s.fk_producto_id AND x.lote_id = :l
          LEFT JOIN inventario.tb_lotes l ON l.lote_id = :l
         WHERE s.fk_bodega_id = :b AND s.fk_producto_id = :p', [':b' => $bodega, ':p' => $producto, ':l' => $lote ?? 0])[0];
    if (round($s['existencia'] + $delta, 3) < 0) {
        throw new ValidacionException("No hay existencias suficientes de {$s['producto_nombre']}" . ($s['lote_codigo'] ? " (lote {$s['lote_codigo']})" : '')
            . " en {$s['bodega_nombre']}: hay " . invCantidad($s['existencia']) . ' y se necesitan ' . invCantidad(-$delta));
    }
    $promedio = (float) $s['saldo_costo_promedio'];
    $costoUsado = $costo ?? $promedio;
    $nuevoPromedio = $costo === null ? $promedio : invPromedio((float) $s['saldo_cantidad'], $promedio, $delta, $costo);
    $saldo = round($s['saldo_cantidad'] + $delta, 3);
    invEjecutar($db, 'UPDATE inventario.tb_saldos SET saldo_cantidad = :q, saldo_costo_promedio = :c WHERE fk_bodega_id = :b AND fk_producto_id = :p',
        [':q' => $saldo, ':c' => $nuevoPromedio, ':b' => $bodega, ':p' => $producto]);
    invEjecutar($db, 'INSERT INTO inventario.tb_existencias AS x (fk_bodega_id, fk_producto_id, lote_id, existencia_cantidad) VALUES (:b, :p, :l, :q)
                      ON CONFLICT (fk_bodega_id, fk_producto_id, lote_id) DO UPDATE SET existencia_cantidad = excluded.existencia_cantidad',
        [':b' => $bodega, ':p' => $producto, ':l' => $lote ?? 0, ':q' => round($s['existencia'] + $delta, 3)]);
    invEjecutar($db, 'INSERT INTO inventario.tb_kardex (kardex_fecha, fk_bodega_id, fk_producto_id, fk_lote_id, fk_documento_id, kardex_concepto, kardex_entrada, kardex_salida, kardex_costo, kardex_saldo, kardex_promedio)
                      VALUES (:f, :b, :p, :l, :d, :c, :e, :s, :k, :q, :m)',
        [':f' => $fecha, ':b' => $bodega, ':p' => $producto, ':l' => $lote, ':d' => $documento, ':c' => $concepto, ':e' => max($delta, 0), ':s' => max(-$delta, 0),
         ':k' => $costoUsado, ':q' => $saldo, ':m' => $nuevoPromedio]);
    return $costoUsado;
}

/** Confirma un borrador: mueve existencias y escribe el kardex, todo o nada. Dentro de una transacción. */
function invDocumentoConfirmar(Database $db, int $id, int $usuario): array
{
    $doc = invFilas($db, 'SELECT d.*, m.motivo_nombre, m.motivo_pide_referencia, m.motivo_permite_caducado FROM inventario.tb_documentos d
                            LEFT JOIN inventario.tb_motivos m ON m.motivo_id = d.fk_motivo_id WHERE d.documento_id = :id FOR UPDATE OF d', [':id' => $id])[0]
        ?? throw new ValidacionException('El movimiento no existe');
    if ($doc['documento_estado'] !== 'BORRADOR') {
        throw new ValidacionException('El movimiento ya está ' . mb_strtolower($doc['documento_estado']));
    }
    if ($doc['documento_tipo'] === 'INGRESO' && $doc['motivo_pide_referencia'] && !$doc['documento_externo_id']) {
        // El mismo comprobante no entra dos veces a la misma bodega en el año (la numeración se reinicia); lo importado se controla por su id
        $k = "{$doc['documento_anio']}|{$doc['fk_motivo_id']}|{$doc['documento_referencia']}|{$doc['fk_bodega_destino_id']}";
        invFilas($db, 'SELECT pg_advisory_xact_lock(hashtext(:k))', [':k' => "inventario.referencia.$k"]);
        $otro = invFilas($db, "SELECT documento_codigo FROM inventario.tb_documentos WHERE documento_estado = 'CONFIRMADO' AND fk_motivo_id = :m
                                AND documento_referencia = :r AND fk_bodega_destino_id = :b AND documento_anio = :a LIMIT 1", [':a' => $doc['documento_anio'], ':m' => $doc['fk_motivo_id'], ':r' => $doc['documento_referencia'], ':b' => $doc['fk_bodega_destino_id']]);
        if ($otro) {
            throw new ValidacionException("El comprobante {$doc['documento_referencia']} ya ingresó a esta bodega con {$otro[0]['documento_codigo']}");
        }
    }
    $detalle = invFilas($db, 'SELECT x.*, p.producto_nombre, l.lote_codigo, l.lote_caducidad FROM inventario.tb_documentos_detalle x
                                JOIN inventario.tb_productos p ON p.producto_id = x.fk_producto_id LEFT JOIN inventario.tb_lotes l ON l.lote_id = x.fk_lote_id
                               WHERE x.fk_documento_id = :id ORDER BY x.detalle_id', [':id' => $id]);
    $origen = $doc['fk_bodega_origen_id'];
    $destino = $doc['fk_bodega_destino_id'];
    invBloquear($db, array_filter([$origen, $destino]), array_column($detalle, 'fk_producto_id'));
    $concepto = $doc['documento_tipo'] . ($doc['motivo_nombre'] ? ': ' . $doc['motivo_nombre'] : '');
    foreach ($detalle as $f) {
        $q = (float) $f['detalle_cantidad'];
        if ($origen && $f['lote_caducidad'] && $f['lote_caducidad'] < date('Y-m-d') && !$doc['motivo_permite_caducado']) {
            throw new ValidacionException("El lote {$f['lote_codigo']} de {$f['producto_nombre']} está caducado: sáquelo con el motivo CADUCADO");
        }
        $mover = fn(int $bodega, float $delta, ?float $costo = null) => invMover($db, $id, $doc['documento_fecha'], $concepto, $bodega, $f['fk_producto_id'], $f['fk_lote_id'], $delta, $costo);
        switch ($doc['documento_tipo']) {
            case 'INGRESO':
                $mover($destino, $q, $f['detalle_costo'] === null ? null : (float) $f['detalle_costo']);
                break;
            case 'EGRESO':
                $mover($origen, -$q);
                break;
            case 'TRANSFERENCIA':
                $mover($destino, $q, $mover($origen, -$q)); // el costo promedio viaja con el producto
                break;
            case 'AJUSTE':
                $hay = (float) (invFilas($db, 'SELECT existencia_cantidad FROM inventario.tb_existencias WHERE fk_bodega_id = :b AND fk_producto_id = :p AND lote_id = :l',
                    [':b' => $destino, ':p' => $f['fk_producto_id'], ':l' => $f['fk_lote_id'] ?? 0])[0]['existencia_cantidad'] ?? 0);
                if (round($q - $hay, 3) != 0) {
                    $mover($destino, round($q - $hay, 3));
                }
        }
    }
    invEjecutar($db, "UPDATE inventario.tb_documentos SET documento_estado = 'CONFIRMADO', fk_usuario_confirma = :u, documento_confirmado = now() WHERE documento_id = :id", [':u' => $usuario, ':id' => $id]);
    return $doc;
}

/** Anula: un borrador solo cambia de estado; uno confirmado genera los movimientos contrarios al mismo costo. */
function invDocumentoAnular(Database $db, int $id, int $usuario, string $motivo): void
{
    $doc = invFilas($db, 'SELECT * FROM inventario.tb_documentos WHERE documento_id = :id FOR UPDATE', [':id' => $id])[0] ?? throw new ValidacionException('El movimiento no existe');
    if ($doc['documento_estado'] === 'ANULADO') {
        throw new ValidacionException('El movimiento ya está anulado');
    }
    if ($doc['documento_estado'] === 'CONFIRMADO') {
        $filas = invFilas($db, 'SELECT * FROM inventario.tb_kardex WHERE fk_documento_id = :id ORDER BY kardex_id DESC', [':id' => $id]);
        invBloquear($db, array_column($filas, 'fk_bodega_id'), array_column($filas, 'fk_producto_id'));
        foreach ($filas as $k) {
            invMover($db, $id, date('Y-m-d'), 'ANULACIÓN DE ' . $doc['documento_codigo'], $k['fk_bodega_id'], $k['fk_producto_id'], $k['fk_lote_id'],
                (float) $k['kardex_salida'] - (float) $k['kardex_entrada'], (float) $k['kardex_costo']);
        }
    }
    invEjecutar($db, "UPDATE inventario.tb_documentos SET documento_estado = 'ANULADO', fk_usuario_anula = :u, documento_anulado = now(), documento_anulado_motivo = :m WHERE documento_id = :id",
        [':u' => $usuario, ':m' => $motivo, ':id' => $id]);
}

// ---- Consultas ----------------------------------------------------------------------------------------------------

function invDocumentos(Database $db, string $donde = '', array $params = []): array
{
    $usuario = fn(string $c) => "(SELECT COALESCE(NULLIF(concat_ws(' ', pe.persona_apellidos, pe.persona_nombres), ''), u.usuario_login) FROM admin.tb_usuarios u
                                    LEFT JOIN resources.tb_personas pe ON pe.persona_id = u.fk_persona_id WHERE u.usuario_id = $c)";
    return invFilas($db, "SELECT d.*, d.documento_fecha::text AS documento_fecha, m.motivo_nombre, o.bodega_nombre AS origen_nombre, x.bodega_nombre AS destino_nombre,
               {$usuario('d.fk_usuario_id')} AS usuario_registra, {$usuario('d.fk_usuario_confirma')} AS usuario_confirma, {$usuario('d.fk_usuario_anula')} AS usuario_anula,
               (SELECT count(*) FROM inventario.tb_documentos_detalle t WHERE t.fk_documento_id = d.documento_id)::int AS items
          FROM inventario.tb_documentos d LEFT JOIN inventario.tb_motivos m ON m.motivo_id = d.fk_motivo_id
          LEFT JOIN inventario.tb_bodegas o ON o.bodega_id = d.fk_bodega_origen_id LEFT JOIN inventario.tb_bodegas x ON x.bodega_id = d.fk_bodega_destino_id
         WHERE TRUE $donde ORDER BY d.documento_fecha DESC, d.documento_id DESC LIMIT 500", $params);
}

function invDocumento(Database $db, int $id): ?array
{
    $d = invDocumentos($db, 'AND d.documento_id = :id', [':id' => $id])[0] ?? null;
    if ($d) {
        // Costo real del movimiento (kardex) si ya se confirmó; si no, el digitado
        $d['detalle'] = invNumeros(invFilas($db, "SELECT t.detalle_id, t.fk_producto_id, t.fk_lote_id, t.detalle_cantidad::float AS detalle_cantidad,
                   COALESCE((SELECT k.kardex_costo FROM inventario.tb_kardex k WHERE k.fk_documento_id = t.fk_documento_id AND k.fk_producto_id = t.fk_producto_id
                              AND k.fk_lote_id IS NOT DISTINCT FROM t.fk_lote_id ORDER BY k.kardex_id LIMIT 1), t.detalle_costo)::float AS detalle_costo,
                   p.producto_codigo, p.producto_nombre, p.producto_presentacion, p.producto_concentracion, p.producto_unidad, p.producto_controla_lote, l.lote_codigo, l.lote_caducidad::text AS lote_caducidad
              FROM inventario.tb_documentos_detalle t JOIN inventario.tb_productos p ON p.producto_id = t.fk_producto_id LEFT JOIN inventario.tb_lotes l ON l.lote_id = t.fk_lote_id
             WHERE t.fk_documento_id = :id ORDER BY t.detalle_id", [':id' => $id]), 'detalle_cantidad', 'detalle_costo');
    }
    return $d;
}

/** Existencias por bodega y producto con su nivel y los lotes que quedan */
function invExistencias(Database $db, int $dias, ?int $bodega = null): array
{
    $filas = invFilas($db, "SELECT s.fk_bodega_id AS bodega_id, b.bodega_nombre, b.bodega_tipo, p.producto_id, p.producto_codigo, p.producto_nombre, p.producto_presentacion, p.producto_concentracion,
               p.producto_categoria, p.producto_unidad, s.saldo_cantidad::float AS saldo, s.saldo_minimo::float AS minimo, s.saldo_costo_promedio::float AS costo_promedio,
               round(s.saldo_cantidad * s.saldo_costo_promedio, 2)::float AS valor,
               CASE WHEN s.saldo_cantidad <= 0 THEN 'AGOTADO' WHEN s.saldo_cantidad <= s.saldo_minimo THEN 'BAJO' ELSE 'SUFICIENTE' END AS nivel,
               (SELECT json_agg(json_build_object('lote_id', l.lote_id, 'lote_codigo', l.lote_codigo, 'lote_caducidad', l.lote_caducidad, 'cantidad', x.existencia_cantidad,
                                'aviso', CASE WHEN l.lote_caducidad < current_date THEN 'CADUCADO' WHEN l.lote_caducidad <= current_date + CAST(:dias AS int) THEN 'POR CADUCAR' END)
                                ORDER BY l.lote_caducidad, l.lote_id)
                  FROM inventario.tb_existencias x JOIN inventario.tb_lotes l ON l.lote_id = x.lote_id
                 WHERE x.fk_bodega_id = s.fk_bodega_id AND x.fk_producto_id = s.fk_producto_id AND x.existencia_cantidad > 0) AS lotes
          FROM inventario.tb_saldos s JOIN inventario.tb_bodegas b ON b.bodega_id = s.fk_bodega_id JOIN inventario.tb_productos p ON p.producto_id = s.fk_producto_id
         WHERE b.bodega_estado = 'ACTIVO' AND (p.producto_estado = 'ACTIVO' OR s.saldo_cantidad > 0)" . ($bodega ? ' AND s.fk_bodega_id = :b' : '') . '
         ORDER BY b.bodega_nombre, p.producto_nombre, p.producto_id', [':dias' => $dias] + ($bodega ? [':b' => $bodega] : []));
    return array_map(fn($f) => ['lotes' => json_decode($f['lotes'] ?? '[]', true)] + $f, invNumeros($filas, 'saldo', 'minimo', 'costo_promedio', 'valor'));
}

/** Kardex de un producto en una bodega: saldo anterior al período y sus movimientos */
function invKardex(Database $db, int $bodega, int $producto, ?string $desde, ?string $hasta): array
{
    $p = [':b' => $bodega, ':p' => $producto];
    // El saldo corre en el orden en que se registró; el período filtra por la fecha de registro
    $anterior = $desde ? invFilas($db, 'SELECT kardex_saldo::float AS saldo, kardex_promedio::float AS promedio FROM inventario.tb_kardex WHERE fk_bodega_id = :b AND fk_producto_id = :p
                                          AND kardex_registro::date < :d ORDER BY kardex_id DESC LIMIT 1', $p + [':d' => $desde])[0] ?? null : null;
    $filas = invFilas($db, "SELECT k.kardex_id, to_char(k.kardex_registro, 'YYYY-MM-DD\"T\"HH24:MI') AS kardex_registro, k.kardex_fecha::text AS kardex_fecha, k.kardex_concepto, k.kardex_entrada::float AS kardex_entrada,
               k.kardex_salida::float AS kardex_salida, k.kardex_costo::float AS kardex_costo, k.kardex_saldo::float AS kardex_saldo, k.kardex_promedio::float AS kardex_promedio,
               l.lote_codigo, d.documento_id, d.documento_codigo, d.documento_referencia
          FROM inventario.tb_kardex k JOIN inventario.tb_documentos d ON d.documento_id = k.fk_documento_id LEFT JOIN inventario.tb_lotes l ON l.lote_id = k.fk_lote_id
         WHERE k.fk_bodega_id = :b AND k.fk_producto_id = :p" . ($desde ? ' AND k.kardex_registro::date >= :d' : '') . ($hasta ? ' AND k.kardex_registro::date <= :h' : '') . '
         ORDER BY k.kardex_id', $p + ($desde ? [':d' => $desde] : []) + ($hasta ? [':h' => $hasta] : []));
    return ['anterior' => $anterior ? invNumeros([$anterior], 'saldo', 'promedio')[0] : ['saldo' => 0, 'promedio' => 0],
        'movimientos' => invNumeros($filas, 'kardex_entrada', 'kardex_salida', 'kardex_costo', 'kardex_saldo', 'kardex_promedio')];
}
