<?php
/*
 * Cobro al SPPAT de las hojas 002 cerradas con SPPAT marcado: tarifas, una planilla por hoja y la matriz mensual (una fila por ítem cobrado,
 * 34 columnas, formato de la plantilla del área). La planilla copia código, descripción y valor de la tarifa al generarse.
 * Migración: migrations/aph/02-planillas-sppat.sql.
 */
require_once __DIR__ . '/atencionAph.php';
require_once __DIR__ . '/xlsx.php';

const SPPAT_TIPOS = ['P' => 'Procedimiento', 'I' => 'Insumo', 'M' => 'Medicamento'];
/** Encabezado de la matriz: [título de la columna, anexo, grupo, ancho] */
const SPPAT_COLUMNAS = [
    ['CODIGO', '', '', 18], ['NUMERO', '', '', 8], ['UNITARIO', '', '', 12], ['BLANCO', '', '', 13], ['BLANCO', '', '', 40], ['BLANCO', '', '', 10], ['PLANILLA', '', 'N°', 26],
    ['CEDULA', 'ANEXO 1', 'INFORMACION DEL ACCIDENTADO', 13], ['APELLIDOS', '', '', 26], ['NOMBRES', '', '', 26], ['FECHA DE NACIMIENTO', 'ANEXO 2', '', 13], ['EDAD', '', '', 7],
    ['FECHA DEL ACCIDENTE', '', 'IDENTIFICACIÓN DEL ACCIDENTE', 13], ['HORA', '', '', 9], ['CIUDAD', '', '', 18], ['RUC', '', 'DATOS DEL SERVICIO DE SALUD (PRESTADOR DE SALUD)', 16], ['RAZON SOCIAL', 'ANEXO 3', '', 40],
    ['NOMBRE COMERCIAL O SUCURSAL', 'ANEXO 4', '', 40], ['NIVEL DE ATENCION', 'ANEXO 4', '', 11], ['PROVINCIA', 'ANEXO 5', '', 18], ['CIUDAD', 'ANEXO 5', '', 18], ['DIRECCION', 'ANEXO 5', '', 40],
    ['FECHA DE INGRESO DE LA ATENCION', '', 'DATOS SOBRE LA ATENCION MEDICA POR PROTECCIÓN SPPAT', 13], ['FECHA DE EGRESO DE LA ATENCION', '', '', 13], ['FECHA DIARIA DE ATENCION', '', '', 13], ['CODIGO', 'ANEXO 6', '', 13],
    ['DESCRIPCION', '', '', 60], ['TIPO DE EXAMEN', '', '', 10], ['TIPO DE ATENCION', 'ANEXO 7', '', 18], ['DIAGNOSTICO 1 CODIGO CIE10', '', '', 13], ['DIAGNOSTICO 2 CODIGO CIE10', 'ANEXO 8', '', 13], ['CANTIDAD', '', '', 10],
    ['VALOR UNITARIO', '', '', 10], ['TOTAL SOLICITADO', '', '', 12],
];

/** Edad cumplida en la fecha indicada */
function sppatEdad(string $nacimiento, string $fecha): int
{
    return (new DateTime($nacimiento))->diff(new DateTime($fecha))->y;
}

/** Datos de la tarifa y los productos que se cobran con ella */
function sppatTarifaValidar(object $t): array
{
    $codigo = invTexto(prop($t, 'tarifa_codigo'), true) ?? throw new ValidacionException('Ingrese el código de la tarifa');
    $desc = invTexto(prop($t, 'tarifa_descripcion'), true) ?? throw new ValidacionException('Ingrese la descripción de la tarifa');
    if (!isset(SPPAT_TIPOS[prop($t, 'tarifa_tipo')])) {
        throw new ValidacionException('Seleccione el tipo: procedimiento, insumo o medicamento');
    }
    $valor = aphValor(prop($t, 'tarifa_valor'), ['N', 'el valor unitario', [0, 1000000]]) ?? throw new ValidacionException('Ingrese el valor unitario');
    return ['cab' => ['tarifa_codigo' => $codigo, 'tarifa_descripcion' => $desc, 'tarifa_tipo' => prop($t, 'tarifa_tipo'), 'tarifa_valor' => $valor,
            'tarifa_automatica' => prop($t, 'tarifa_automatica') === true, 'tarifa_estado' => prop($t, 'tarifa_estado') === 'INACTIVO' ? 'INACTIVO' : 'ACTIVO'],
        'productos' => array_values(array_unique(array_filter(array_map(fn($p) => invId($p, 'el producto'), (array) prop($t, 'productos', [])))))];
}

/** Planilla editada: cabecera y líneas. Una línea sin código o valor se guarda, pero no se puede presentar. */
function sppatPlanillaValidar(object $p): array
{
    $cab = ['planilla_reclamo' => aphValor(prop($p, 'planilla_reclamo'), ['E', 'el número de reclamo', [1, 999999]]) ?? throw new ValidacionException('Ingrese el número de reclamo'),
        'planilla_formulario' => invTexto(prop($p, 'planilla_formulario'), true),
        'evento_fecha' => invFecha(prop($p, 'evento_fecha'), 'la fecha del evento') ?? throw new ValidacionException('Ingrese la fecha del evento'),
        'evento_hora' => aphValor(prop($p, 'evento_hora'), ['H', 'la hora del evento']), 'evento_ciudad' => invTexto(prop($p, 'evento_ciudad'), true),
        'planilla_nacimiento' => invFecha(prop($p, 'planilla_nacimiento'), 'la fecha de nacimiento'), 'planilla_cie1' => invTexto(prop($p, 'planilla_cie1'), true), 'planilla_cie2' => invTexto(prop($p, 'planilla_cie2'), true),
        'planilla_observaciones' => aphValor(prop($p, 'planilla_observaciones'), ['L', 'observaciones'])];
    if ($cab['planilla_nacimiento'] !== null && $cab['planilla_nacimiento'] > $cab['evento_fecha']) {
        throw new ValidacionException('La fecha de nacimiento es posterior al evento');
    }
    $detalle = [];
    foreach (array_values((array) prop($p, 'detalle', [])) as $i => $f) {
        $f = (object) $f;
        $n = 'Ítem ' . ($i + 1);
        $tipo = prop($f, 'detalle_tipo') ?: null;
        if ($tipo !== null && !isset(SPPAT_TIPOS[$tipo])) {
            throw new ValidacionException("$n: tipo inválido");
        }
        $detalle[] = ['detalle_codigo' => invTexto(prop($f, 'detalle_codigo'), true), 'detalle_descripcion' => invTexto(prop($f, 'detalle_descripcion'), true) ?? throw new ValidacionException("$n: ingrese la descripción"),
            'detalle_tipo' => $tipo, 'detalle_cantidad' => aphValor(prop($f, 'detalle_cantidad'), ['N', 'la cantidad', [0.001, 100000]], $n) ?? throw new ValidacionException("$n: ingrese la cantidad"),
            'detalle_valor' => aphValor(prop($f, 'detalle_valor'), ['N', 'el valor unitario', [0, 1000000]], $n)];
    }
    return ['cab' => $cab, 'detalle' => $detalle];
}

/** Lo que falta para presentar la planilla (vacío = completa) */
function sppatFaltantes(array $p): array
{
    $f = [];
    if ($p['planilla_formulario'] === null) {
        $f[] = 'el número de formulario 002 impreso en el papel';
    }
    if ($p['paciente_documento'] === null) {
        $f[] = 'el paciente no tiene identificación';
    }
    if ($p['planilla_nacimiento'] === null) {
        $f[] = 'la fecha de nacimiento del paciente';
    }
    foreach (['evento_hora' => 'la hora del evento', 'evento_ciudad' => 'la ciudad del evento', 'planilla_cie1' => 'el código CIE-10 del diagnóstico'] as $c => $t) {
        if ($p[$c] === null || $p[$c] === '') {
            $f[] = $t;
        }
    }
    if (!$p['detalle']) {
        $f[] = 'al menos un ítem';
    }
    foreach ($p['detalle'] as $i => $d) {
        if ($d['detalle_codigo'] === null || $d['detalle_valor'] === null || $d['detalle_tipo'] === null) {
            $f[] = 'código, tipo o valor del ítem ' . ($i + 1) . " ({$d['detalle_descripcion']})";
        }
    }
    return $f;
}

/** Tarifas con los productos que cobran */
function sppatTarifas(Database $db): array
{
    $t = invNumeros(invFilas($db, 'SELECT * FROM aph.tb_tarifas ORDER BY tarifa_automatica DESC, tarifa_descripcion'), 'tarifa_valor');
    $p = [];
    foreach (invFilas($db, 'SELECT fk_tarifa_id, fk_producto_id FROM aph.tb_tarifa_productos') as $f) {
        $p[$f['fk_tarifa_id']][] = (int) $f['fk_producto_id'];
    }
    return array_map(fn($x) => $x + ['productos' => $p[$x['tarifa_id']] ?? []], $t);
}

/** Ítems que se proponen al generar la planilla: tarifas automáticas y los insumos de la sección M (sin tarifa = valor vacío) */
function sppatItems(Database $db, int $atencion): array
{
    $items = invFilas($db, "SELECT tarifa_codigo AS detalle_codigo, tarifa_descripcion AS detalle_descripcion, tarifa_tipo AS detalle_tipo, 1 AS detalle_cantidad, tarifa_valor AS detalle_valor
          FROM aph.tb_tarifas WHERE tarifa_automatica AND tarifa_estado = 'ACTIVO' ORDER BY tarifa_tipo DESC, tarifa_descripcion");
    $insumos = invFilas($db, "SELECT t.tarifa_codigo AS detalle_codigo, COALESCE(t.tarifa_descripcion, min(i.insumo_nombre)) AS detalle_descripcion,
               COALESCE(t.tarifa_tipo, CASE WHEN min(p.producto_tipo) = 'MEDICAMENTO' THEN 'M' ELSE 'I' END) AS detalle_tipo, sum(i.insumo_cantidad) AS detalle_cantidad, t.tarifa_valor AS detalle_valor
          FROM aph.tb_atencion_insumos i LEFT JOIN inventario.tb_productos p ON p.producto_id = i.fk_producto_id
          LEFT JOIN aph.tb_tarifa_productos x ON x.fk_producto_id = i.fk_producto_id LEFT JOIN aph.tb_tarifas t ON t.tarifa_id = x.fk_tarifa_id AND t.tarifa_estado = 'ACTIVO'
         WHERE i.fk_atencion_id = :id
         GROUP BY t.tarifa_id, CASE WHEN t.tarifa_id IS NULL THEN i.insumo_nombre END ORDER BY min(i.insumo_id)", [':id' => $atencion]);
    return invNumeros(array_merge($items, $insumos), 'detalle_cantidad', 'detalle_valor');
}

/** Otra planilla vigente con el mismo número de formulario, para el mensaje (null = libre) */
function sppatFormularioOcupado(Database $db, ?string $formulario, int $planilla = 0): ?string
{
    $x = $formulario === null ? null : (invFilas($db, "SELECT planilla_reclamo AS r, planilla_mes AS m, planilla_anio AS a FROM aph.tb_planillas WHERE upper(planilla_formulario) = upper(:f) AND planilla_id <> :id AND planilla_estado <> 'ANULADA'",
        [':f' => $formulario, ':id' => $planilla])[0] ?? null);
    return $x ? "reclamo {$x['r']} de {$x['m']}/{$x['a']}" : null;
}

/** Genera la planilla de una hoja cerrada con SPPAT. Dentro de una transacción. Devuelve su id. */
function sppatGenerar(Database $db, int $atencion, int $usuario, string $ciudad): int
{
    $a = invFilas($db, 'SELECT a.*, p.parte_numero FROM aph.tb_atenciones a JOIN operaciones.tb_partes p ON p.parte_id = a.fk_parte_id WHERE a.atencion_id = :id FOR UPDATE OF a', [':id' => $atencion])[0]
        ?? throw new ValidacionException('La hoja 002 no existe');
    if ($a['atencion_estado'] !== 'CERRADA') {
        throw new ValidacionException('Solo se cobra una hoja 002 cerrada');
    }
    if (!invFilas($db, "SELECT 1 FROM aph.tb_atencion_marcas m JOIN aph.tb_opciones o ON o.opcion_id = m.fk_opcion_id WHERE m.fk_atencion_id = :id AND o.opcion_codigo = 'SPPAT'", [':id' => $atencion])) {
        throw new ValidacionException('La hoja 002 no tiene marcado SPPAT');
    }
    if ($x = invFilas($db, "SELECT planilla_reclamo AS f FROM aph.tb_planillas WHERE fk_atencion_id = :id AND planilla_estado <> 'ANULADA'", [':id' => $atencion])[0] ?? null) {
        throw new ValidacionException("La hoja ya tiene la planilla del reclamo {$x['f']}");
    }
    [$anio, $mes] = array_map('intval', explode('-', $a['atencion_fecha']));
    invFilas($db, 'SELECT pg_advisory_xact_lock(hashtext(:k))', [':k' => "aph.planillas.$anio.$mes"]);
    $n = (int) invFilas($db, 'SELECT COALESCE(MAX(planilla_reclamo), 0) + 1 AS n FROM aph.tb_planillas WHERE planilla_anio = :a AND planilla_mes = :m', [':a' => $anio, ':m' => $mes])[0]['n'];
    $cie = array_values(array_filter(array_column(invFilas($db, 'SELECT diagnostico_cie AS c FROM aph.tb_atencion_diagnosticos WHERE fk_atencion_id = :id ORDER BY diagnostico_id', [':id' => $atencion]), 'c')));
    $id = aphInsertar($db, 'tb_planillas', ['planilla_nacimiento' => $a['paciente_fecha_nacimiento'], 'planilla_cie1' => $cie[0] ?? null, 'planilla_cie2' => $cie[1] ?? null,
        'fk_atencion_id' => $atencion, 'planilla_anio' => $anio, 'planilla_mes' => $mes, 'planilla_reclamo' => $n, 'planilla_formulario' => sppatFormularioOcupado($db, $a['atencion_formulario']) ? null : $a['atencion_formulario'],
        'evento_fecha' => $a['despacho_fecha'], 'evento_hora' => $a['despacho_hora'], 'evento_ciudad' => $ciudad ?: null, 'fk_usuario_id' => $usuario], 'planilla_id');
    foreach (sppatItems($db, $atencion) as $f) {
        aphInsertar($db, 'tb_planillas_detalle', ['fk_planilla_id' => $id] + $f);
    }
    return $id;
}

const SPPAT_SELECT = "SELECT p.planilla_id, p.fk_atencion_id, p.planilla_anio, p.planilla_mes, p.planilla_reclamo, p.planilla_formulario, p.planilla_estado, p.evento_fecha::text AS evento_fecha, to_char(p.evento_hora, 'HH24:MI') AS evento_hora, p.evento_ciudad,
           p.planilla_observaciones, p.planilla_anulado_motivo, a.atencion_orden, x.parte_numero, a.atencion_fecha::text AS atencion_fecha, a.paciente_tipo_documento, a.paciente_documento, a.paciente_primer_apellido, a.paciente_segundo_apellido,
           a.paciente_primer_nombre, a.paciente_segundo_nombre, a.paciente_edad, a.paciente_edad_unidad, p.planilla_nacimiento::text AS planilla_nacimiento, p.planilla_cie1, p.planilla_cie2
      FROM aph.tb_planillas p JOIN aph.tb_atenciones a ON a.atencion_id = p.fk_atencion_id JOIN operaciones.tb_partes x ON x.parte_id = a.fk_parte_id";

/** Completa las planillas leídas con su detalle, total, edad y faltantes */
function sppatCompletar(Database $db, array $planillas): array
{
    return array_map(function ($p) use ($db) {
        $p['detalle'] = invNumeros(invFilas($db, 'SELECT detalle_codigo, detalle_descripcion, detalle_tipo, detalle_cantidad, detalle_valor FROM aph.tb_planillas_detalle WHERE fk_planilla_id = :id ORDER BY detalle_id', [':id' => $p['planilla_id']]), 'detalle_cantidad', 'detalle_valor');
        $p['total'] = round(array_sum(array_map(fn($d) => round($d['detalle_cantidad'] * (float) $d['detalle_valor'], 2), $p['detalle'])), 2);
        $p['paciente'] = aphPaciente($p);
        $fecha = $p['evento_fecha'] ?? $p['atencion_fecha'];
        $p['edad'] = $p['planilla_nacimiento'] && $p['planilla_nacimiento'] <= $fecha ? sppatEdad($p['planilla_nacimiento'], $fecha) : ($p['paciente_edad_unidad'] === 'AÑOS' ? $p['paciente_edad'] : ($p['paciente_edad_unidad'] === 'IGNORADO' ? null : 0));
        $p['faltantes'] = sppatFaltantes($p);
        return $p;
    }, $planillas);
}

function sppatPlanilla(Database $db, int $id): ?array
{
    return sppatCompletar($db, invFilas($db, SPPAT_SELECT . ' WHERE p.planilla_id = :id', [':id' => $id]))[0] ?? null;
}

/** Planillas del mes y hojas cerradas con SPPAT que aún no tienen planilla */
function sppatMes(Database $db, int $anio, int $mes): array
{
    $p = [':a' => $anio, ':m' => $mes];
    return ['planillas' => sppatCompletar($db, invFilas($db, SPPAT_SELECT . ' WHERE p.planilla_anio = :a AND p.planilla_mes = :m ORDER BY p.planilla_reclamo, p.planilla_id', $p)),
        'pendientes' => array_map(fn($a) => $a + ['paciente' => aphPaciente($a)], invFilas($db, "SELECT a.atencion_id, a.atencion_orden, a.atencion_estado, a.atencion_fecha::text AS atencion_fecha, x.parte_numero, a.paciente_primer_apellido, a.paciente_segundo_apellido, a.paciente_primer_nombre, a.paciente_segundo_nombre
              FROM aph.tb_atenciones a JOIN operaciones.tb_partes x ON x.parte_id = a.fk_parte_id
              JOIN aph.tb_atencion_marcas m ON m.fk_atencion_id = a.atencion_id JOIN aph.tb_opciones o ON o.opcion_id = m.fk_opcion_id AND o.opcion_codigo = 'SPPAT'
             WHERE a.atencion_estado <> 'ANULADA' AND EXTRACT(YEAR FROM a.atencion_fecha) = :a AND EXTRACT(MONTH FROM a.atencion_fecha) = :m
               AND NOT EXISTS (SELECT 1 FROM aph.tb_planillas p WHERE p.fk_atencion_id = a.atencion_id AND p.planilla_estado <> 'ANULADA') ORDER BY a.atencion_fecha, a.atencion_id", $p))];
}

/** Datos de la institución y del SPPAT para la planilla y la matriz */
function sppatInstitucion(Database $db): array
{
    $i = institucion($db);
    $r = ['nombre' => mb_strtoupper((string) ($i['sistema_nombre'] ?? '')), 'ruc' => $i['sistema_ruc'] ?? '', 'direccion' => $i['sistema_direccion'] ?? '', 'telefono' => $i['sistema_telefono'] ?? '', 'correo' => $i['sistema_correo'] ?? '',
        'ciudad' => mb_strtoupper((string) ($i['sistema_ciudad'] ?? ''))];
    foreach (['cliente_nombre', 'cliente_ruc', 'cliente_direccion', 'tipo_atencion', 'nivel_atencion', 'provincia'] as $k) {
        $r[$k] = (string) parametro($db, 'SPPAT_' . strtoupper($k), '');
    }
    return $r;
}

/** Libro de Excel del mes: hoja BASE (matriz) y hoja RESUMEN. $planillas: sppatCompletar() sin las anuladas. */
function sppatMatriz(array $planillas, array $i): string
{
    $t = fn($v) => ['v' => $v === null ? null : (string) $v, 'e' => 'texto'];
    $f = fn($v) => ['v' => $v, 'e' => 'fecha'];
    $filas = [range(1, count(SPPAT_COLUMNAS))];
    foreach ([1, 2, 0] as $k) { // anexos, grupos y títulos
        $filas[] = array_map(fn($c) => ['v' => $c[$k], 'e' => 'titulo'], SPPAT_COLUMNAS);
    }
    $resumen = [array_map(fn($x) => ['v' => $x, 'e' => 'titulo'], ['Nº RECLAMO', 'FORMULARIO', 'CEDULA', 'PACIENTE', 'EDAD', 'TIPO DE SERVICIO', 'TOTAL'])];
    foreach ($planillas as $p) {
        foreach ($p['detalle'] as $n => $d) {
            $r = count($filas) + 1;
            $total = round($d['detalle_cantidad'] * (float) $d['detalle_valor'], 2);
            $dinero = fn($v, ?string $formula = null) => ['v' => $v, 'e' => 'dinero'] + ($formula ? ['f' => $formula] : []);
            $filas[] = [
                ['v' => $p['planilla_formulario'] . ($n + 1), 'f' => "G$r&B$r"], $n + 1, $dinero($total, "ROUND(AG$r*AF$r,2)"), $t($p['paciente_documento']), $p['paciente'], null, $t($p['planilla_formulario']),
                $t($p['paciente_documento']), trim("{$p['paciente_primer_apellido']} {$p['paciente_segundo_apellido']}"), trim("{$p['paciente_primer_nombre']} {$p['paciente_segundo_nombre']}"), $f($p['planilla_nacimiento']), $p['edad'],
                $f($p['evento_fecha']), ['v' => $p['evento_hora'], 'e' => 'hora'], $p['evento_ciudad'], $t($i['ruc']), $i['nombre'], $i['nombre'], $i['nivel_atencion'], $i['provincia'], $i['ciudad'], $i['direccion'],
                $f($p['atencion_fecha']), $f($p['atencion_fecha']), $f($p['atencion_fecha']), $t($d['detalle_codigo']), $d['detalle_descripcion'], $d['detalle_tipo'], $i['tipo_atencion'], $p['planilla_cie1'], $p['planilla_cie2'],
                $d['detalle_cantidad'], $dinero($d['detalle_valor']), $dinero($total, "ROUND(AG$r*AF$r,2)"),
            ];
        }
        $resumen[] = [$p['planilla_reclamo'], $t($p['planilla_formulario']), $t($p['paciente_documento']), $p['paciente'], $p['edad'], $i['tipo_atencion'], ['v' => $p['total'], 'e' => 'dinero']];
    }
    $u = count($resumen);
    $resumen[] = [null, null, null, null, null, ['v' => 'TOTAL', 'e' => 'titulo'], ['v' => array_sum(array_column($planillas, 'total')), 'e' => 'dinero'] + ($u > 1 ? ['f' => "SUM(G2:G$u)"] : [])];
    return xlsxLibro(['BASE' => ['anchos' => array_combine(range(1, count(SPPAT_COLUMNAS)), array_column(SPPAT_COLUMNAS, 3)), 'filas' => $filas],
        'RESUMEN' => ['anchos' => [1 => 12, 2 => 28, 3 => 14, 4 => 42, 5 => 8, 6 => 20, 7 => 12], 'filas' => $resumen]]);
}
