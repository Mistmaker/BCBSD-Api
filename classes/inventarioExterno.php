<?php
/*
 * Egresos de la bodega general llevada en el sistema administrativo financiero: se leen de su base (solo lectura) y se registran
 * como INGRESO en una bodega del inventario. Cantidades y costos se toman siempre del egreso, nunca de lo que envía el navegador.
 * Conexión: FIN_DB_* (classes/config.local.php). Migración: migrations/inventario/02-egresos-bodega-general.sql.
 */
require_once __DIR__ . '/inventario.php';

const INV_EXTERNO_MOTIVO = 'EGRESO DE LA BODEGA GENERAL';

/** Conexión de solo lectura al sistema financiero */
function extConexion(): PDO
{
    if (FIN_DB_NAME === '') {
        throw new ValidacionException('La conexión con el sistema financiero no está configurada (FIN_DB_* en config.local.php). Puede registrar el ingreso a mano');
    }
    try {
        $pdo = new PDO('pgsql:host=' . FIN_DB_HOST . ';port=' . FIN_DB_PORT . ';dbname=' . FIN_DB_NAME . ';connect_timeout=5', FIN_DB_USER, FIN_DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $pdo->exec("SET default_transaction_read_only = on; SET statement_timeout = '15s'; SET client_encoding = 'UTF8'");
        return $pdo;
    } catch (PDOException $e) {
        error_log('Sistema financiero: ' . $e->getMessage());
        throw new ValidacionException('No se pudo conectar con el sistema financiero. Intente más tarde o registre el ingreso a mano');
    }
}

function extFilas(PDO $fin, string $sql, array $params = []): array
{
    try {
        $s = $fin->prepare($sql);
        $s->execute($params);
        return $s->fetchAll();
    } catch (PDOException $e) {
        error_log('Sistema financiero: ' . $e->getMessage());
        throw new ValidacionException('El sistema financiero no respondió la consulta. Revise los permisos del usuario de lectura');
    }
}

const EXT_CABECERA = "SELECT m.id_movimiento::bigint AS egreso_id, m.fecha::date::text AS fecha, trim(m.comprobante::text) AS comprobante, trim(m.estado::text) AS estado,
        trim(m.detalle::text) AS detalle, trim(m.documento::text) AS documento, trim(d.nombre::text) AS departamento
   FROM inv_movimiento m LEFT JOIN nom_departamento d ON d.id_departamento::text = m.id_departamento::text
  WHERE trim(m.tipo::text) = 'E'";

/** Egresos aprobados del período; $buscar: comprobante (con o sin ceros), documento, detalle o departamento */
function extEgresos(PDO $fin, string $desde, string $hasta, ?string $buscar): array
{
    $sql = EXT_CABECERA . " AND trim(m.estado::text) = 'aprobado' AND m.fecha::date BETWEEN :d AND :h";
    $p = [':d' => $desde, ':h' => $hasta];
    if ($buscar !== null) {
        $sql .= " AND (strpos(lower(concat_ws(' ', m.comprobante, m.documento, m.detalle, d.nombre)), :b) > 0)";
        $p[':b'] = mb_strtolower($buscar);
    }
    return extFilas($fin, "$sql ORDER BY m.fecha::date DESC, m.id_movimiento DESC LIMIT 200", $p);
}

/** Egresos por id, con sus productos: [id => cabecera + lineas] */
function extEgresosPorId(PDO $fin, array $ids): array
{
    $ids = array_values(array_unique(array_map('intval', $ids)));
    if (!$ids) {
        return [];
    }
    $lista = implode(',', $ids);
    $r = [];
    foreach (extFilas($fin, EXT_CABECERA . " AND m.id_movimiento IN ($lista)") as $c) {
        $r[(int) $c['egreso_id']] = $c + ['lineas' => []];
    }
    foreach (extFilas($fin, "SELECT x.id_movimiento::bigint AS egreso_id, x.id_movimientod::bigint AS linea_id, x.idproducto::bigint AS externo_id, COALESCE(x.cantidad, 0)::float AS cantidad,
            COALESCE(NULLIF(x.costo::float, 0), x.total::float / NULLIF(x.cantidad::float, 0), 0) AS costo,
            trim(p.producto::text) AS nombre, trim(p.codigo::text) AS codigo, trim(p.unidad::text) AS unidad
       FROM inv_movimiento_det x LEFT JOIN web_producto p ON p.idproducto = x.idproducto WHERE x.id_movimiento IN ($lista) ORDER BY x.id_movimientod") as $l) {
        $id = (int) $l['egreso_id'];
        unset($l['egreso_id']);
        if (isset($r[$id]) && $l['cantidad'] > 0) {
            $r[$id]['lineas'][] = ['costo' => round((float) $l['costo'], 6), 'cantidad' => (float) $l['cantidad'], 'nombre' => $l['nombre'] ?: "PRODUCTO {$l['externo_id']}"] + $l;
        }
    }
    return $r;
}

/** Diferencias entre lo importado y lo que hoy tiene el egreso; [] = sin cambios */
function extCambios(array $copia, ?array $hoy): array
{
    if ($hoy === null) {
        return ['El egreso ya no existe en el sistema financiero'];
    }
    $r = [];
    if ($hoy['estado'] !== 'aprobado') {
        $r[] = "El egreso está en estado {$hoy['estado']}";
    }
    $por = fn(array $e) => array_column($e['lineas'], null, 'linea_id');
    [$a, $b] = [$por($copia), $por($hoy)];
    foreach ($a + $b as $k => $l) {
        if (!isset($b[$k])) {
            $r[] = "Quitaron {$l['nombre']}";
        } elseif (!isset($a[$k])) {
            $r[] = "Agregaron {$l['nombre']}";
        } elseif ((int) $a[$k]['externo_id'] !== (int) $b[$k]['externo_id']) {
            $r[] = "Cambiaron {$a[$k]['nombre']} por {$b[$k]['nombre']}";
        } elseif (abs($a[$k]['cantidad'] - $b[$k]['cantidad']) > 0.0005) {
            $r[] = "{$l['nombre']}: la cantidad era " . invCantidad($a[$k]['cantidad']) . ' y ahora es ' . invCantidad($b[$k]['cantidad']);
        } elseif (abs($a[$k]['costo'] - $b[$k]['costo']) > 0.00005) {
            $r[] = "{$l['nombre']}: cambió el costo";
        }
    }
    return $r;
}

/**
 * Arma el detalle del ingreso. $lineas: [linea_id => {producto_id, factor, recibido: [{cantidad, lote_codigo, lote_caducidad}]}], cantidades en unidades del catálogo.
 * El costo unitario es el del egreso dividido para el factor. Junta lo que llegue del mismo producto y lote. Devuelve ['detalle' => ..., 'diferencias' => textos].
 */
function extDetalle(array $egreso, array $lineas): array
{
    $detalle = [];
    $diferencias = [];
    foreach ($egreso['lineas'] as $l) {
        $n = $l['nombre'];
        $x = $lineas[$l['linea_id']] ?? throw new ValidacionException("Falta revisar $n");
        $producto = invId(prop($x, 'producto_id'), $n) ?? throw new ValidacionException("$n: elija el producto del catálogo");
        $factor = prop($x, 'factor');
        if (!is_numeric($factor) || round((float) $factor, 3) <= 0) {
            throw new ValidacionException("$n: indique cuántas unidades trae cada una de la bodega general");
        }
        $factor = round((float) $factor, 3);
        $total = 0;
        foreach ((array) prop($x, 'recibido', []) as $r) {
            $q = prop($r, 'cantidad');
            if (!is_numeric($q) || (float) $q < 0) {
                throw new ValidacionException("$n: ingrese la cantidad recibida (0 si no llegó)");
            }
            $q = round((float) $q, 3);
            if ($q == 0) {
                continue;
            }
            $total += $q;
            $lote = invTexto(prop($r, 'lote_codigo'), true);
            $caducidad = invFecha(prop($r, 'lote_caducidad'), $n);
            $k = "$producto|$lote|$caducidad";
            $antes = $detalle[$k] ?? ['detalle_cantidad' => 0, 'detalle_costo' => 0];
            $suma = $antes['detalle_cantidad'] + $q;
            $detalle[$k] = ['fk_producto_id' => $producto, 'lote_codigo' => $lote, 'lote_caducidad' => $caducidad, 'detalle_cantidad' => round($suma, 3),
                'detalle_costo' => round(($antes['detalle_cantidad'] * $antes['detalle_costo'] + $q * $l['costo'] / $factor) / $suma, 6)];
        }
        $esperado = round($l['cantidad'] * $factor, 3);
        if ($total > $esperado + 0.0005) {
            throw new ValidacionException("$n: se recibieron " . invCantidad($total) . ' y el egreso es por ' . invCantidad($esperado));
        }
        if ($total < $esperado - 0.0005) {
            $diferencias[] = "$n: llegaron " . invCantidad($total) . ' de ' . invCantidad($esperado);
        }
    }
    return ['detalle' => array_values($detalle), 'diferencias' => $diferencias];
}

/** Ingresos vigentes de esos egresos: [egreso_id => fila] */
function extImportados(Database $db, ?array $ids = null): array
{
    $filtro = $ids === null ? "AND documento_fecha > current_date - 365" : ($ids ? 'AND documento_externo_id IN (' . implode(',', array_map('intval', $ids)) . ')' : 'AND false');
    $f = invFilas($db, "SELECT documento_externo_id, documento_id, documento_codigo, documento_externo FROM inventario.tb_documentos
                         WHERE documento_externo_id IS NOT NULL AND documento_estado <> 'ANULADO' $filtro ORDER BY documento_id DESC");
    return array_column($f, null, 'documento_externo_id');
}

/** Registra y confirma el ingreso de un egreso. Dentro de una transacción. Devuelve [id, código]. */
function extImportar(Database $db, PDO $fin, string $siglas, object $p, int $usuario, bool $creaProductos): array
{
    $egresoId = invId(prop($p, 'egreso_id'), 'el egreso') ?? throw new ValidacionException('Seleccione el egreso');
    invFilas($db, 'SELECT pg_advisory_xact_lock(hashtext(:k))', [':k' => "inventario.egreso.$egresoId"]);
    if ($ya = extImportados($db, [$egresoId])[$egresoId] ?? null) {
        throw new ValidacionException("Este egreso ya ingresó con {$ya['documento_codigo']}");
    }
    $egreso = extEgresosPorId($fin, [$egresoId])[$egresoId] ?? throw new ValidacionException('El egreso no existe en el sistema financiero');
    if ($egreso['estado'] !== 'aprobado') {
        throw new ValidacionException("El egreso ya no está aprobado en el sistema financiero (estado {$egreso['estado']})");
    }
    $bodega = invId(prop($p, 'fk_bodega_destino_id'), 'la bodega') ?? throw new ValidacionException('Seleccione la bodega que recibe');
    $manual = invFilas($db, "SELECT documento_codigo FROM inventario.tb_documentos d JOIN inventario.tb_motivos m ON m.motivo_id = d.fk_motivo_id
                              WHERE d.documento_estado = 'CONFIRMADO' AND d.documento_tipo = 'INGRESO' AND d.documento_externo_id IS NULL AND m.motivo_nombre = :m
                                AND ltrim(d.documento_referencia, '0') = ltrim(:r, '0') AND d.documento_fecha >= :f::date AND d.documento_fecha < :f::date + 365 LIMIT 1",
        [':m' => INV_EXTERNO_MOTIVO, ':r' => $egreso['comprobante'], ':f' => $egreso['fecha']]);
    if ($manual) {
        throw new ValidacionException("El comprobante {$egreso['comprobante']} ya se registró a mano con {$manual[0]['documento_codigo']}. Si es el mismo, no lo importe; si fue un error, anúlelo primero");
    }
    $lineas = [];
    $creados = [];
    foreach ((array) prop($p, 'lineas', []) as $x) {
        $x = (object) $x;
        $l = array_column($egreso['lineas'], null, 'linea_id')[prop($x, 'linea_id')] ?? throw new ValidacionException('El egreso cambió: vuelva a abrirlo');
        if (!prop($x, 'producto_id') && is_object($nuevo = prop($x, 'nuevo'))) {
            if (!$creaProductos) {
                throw new ValidacionException('No tiene el privilegio para crear productos: elija uno del catálogo o pida que lo creen');
            }
            $x->producto_id = $creados[$l['externo_id']] ??= invGuardarFila($db, 'tb_productos', 'producto_id', null, invProductoValidar($nuevo) + ['fk_usuario_id' => $usuario]);
        }
        $lineas[$l['linea_id']] = $x;
    }
    $r = extDetalle($egreso, $lineas);
    $obs = invTexto(prop($p, 'documento_observaciones'));
    if ($r['diferencias'] && $obs === null) {
        throw new ValidacionException('Explique en observaciones por qué no llegó todo: ' . implode('; ', $r['diferencias']));
    }
    $fecha = invFecha(prop($p, 'documento_fecha'), 'la fecha de recepción') ?? date('Y-m-d');
    if ($fecha < $egreso['fecha']) {
        throw new ValidacionException('La recepción no puede ser anterior al egreso');
    }
    $motivo = invFilas($db, "SELECT motivo_id FROM inventario.tb_motivos WHERE motivo_tipo = 'INGRESO' AND motivo_nombre = :m", [':m' => INV_EXTERNO_MOTIVO])[0]['motivo_id'];
    $doc = ['documento_tipo' => 'INGRESO', 'documento_fecha' => $fecha, 'fk_motivo_id' => $motivo, 'fk_bodega_destino_id' => $bodega, 'documento_referencia' => $egreso['comprobante'],
        'documento_observaciones' => implode('. ', array_filter([$obs, $r['diferencias'] ? 'Diferencias: ' . implode('; ', $r['diferencias']) : null])), 'detalle' => $r['detalle']];
    foreach (['entrega_nombre', 'entrega_cargo', 'recibe_nombre', 'recibe_cargo'] as $c) {
        $doc[$c] = prop($p, $c);
    }
    $d = invDocumentoValidar((object) $doc);
    $d['cab'] += ['documento_externo_id' => $egresoId, 'documento_externo' => json_encode($egreso, JSON_UNESCAPED_UNICODE)];
    foreach ($egreso['lineas'] as $l) {
        invEjecutar($db, 'INSERT INTO inventario.tb_productos_externos (externo_id, externo_nombre, fk_producto_id, externo_factor, fk_usuario_id) VALUES (:e, :n, :p, :f, :u)
                          ON CONFLICT (externo_id) DO UPDATE SET externo_nombre = excluded.externo_nombre, fk_producto_id = excluded.fk_producto_id, externo_factor = excluded.externo_factor, fk_usuario_id = excluded.fk_usuario_id',
            [':e' => $l['externo_id'], ':n' => $l['nombre'], ':p' => $lineas[$l['linea_id']]->producto_id, ':f' => $lineas[$l['linea_id']]->factor, ':u' => $usuario]);
    }
    [$id, $codigo] = invDocumentoGuardar($db, $siglas, null, $d, $usuario);
    invDocumentoConfirmar($db, $id, $usuario);
    return [$id, $codigo];
}
