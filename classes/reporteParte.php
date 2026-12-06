<?php
/*
 * PDF del parte de servicio con el formato impreso del área operativa (PARTE DE AUXILIO / PARTE DE INCENDIO, N.- serie X-1).
 * Plantilla editable: reportes/formatos/operaciones/parte.html (ver LEEME.md de esa carpeta).
 */
require_once __DIR__ . '/partes.php';
require_once __DIR__ . '/reporte.php';

const PARTE_DIAS = ['lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo'];
const PARTE_MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

/** '2026-11-20' -> 'viernes, 20 de noviembre de 2026' */
function parteFechaTexto(?string $fecha): string
{
    if (!$fecha) {
        return '';
    }
    $t = strtotime($fecha);
    return PARTE_DIAS[(int) date('N', $t) - 1] . ', ' . (int) date('j', $t) . ' de ' . PARTE_MESES[(int) date('n', $t) - 1] . ' de ' . date('Y', $t);
}

/** '2026-11-20T22:14' -> '20/11 22:14' (el día solo si difiere de la fecha del parte) */
function parteHoraCorta(?string $fh, string $fechaParte): string
{
    if (!$fh) {
        return '';
    }
    $fh = str_replace('T', ' ', $fh);
    $fecha = substr($fh, 0, 10);
    $hora = substr($fh, 11, 5);
    return $fecha === $fechaParte ? $hora : date('d/m', strtotime($fecha)) . ' ' . $hora;
}

/** Número sin ceros a la derecha ('6.0000' -> '6') */
function parteCantidad($v): string
{
    if ($v === null || $v === '') {
        return '';
    }
    return rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
}

/** Tabla con encabezados [[título, ancho%], ...] y filas ya escapadas; 'Ninguno' si no hay filas */
function parteTabla(array $columnas, array $filas, string $vacio = 'Ninguno'): string
{
    $h = '<table class="t"><tr>';
    foreach ($columnas as [$titulo, $ancho]) {
        $h .= '<th style="width:' . $ancho . '%;">' . $titulo . '</th>';
    }
    $h .= '</tr>';
    if (!$filas) {
        return $h . '<tr><td colspan="' . count($columnas) . '" style="text-align:center;color:#555;">' . $vacio . '</td></tr></table>';
    }
    foreach ($filas as $fila) {
        $h .= '<tr>';
        foreach (array_values($fila) as $i => $celda) {
            $h .= '<td style="width:' . $columnas[$i][1] . '%;">' . $celda . '</td>';
        }
        $h .= '</tr>';
    }
    return $h . '</table>';
}

/** Casilla del formato impreso: cuadro vacío o relleno */
function parteCasilla(bool $marcada): string
{
    return '<div class="' . ($marcada ? 'cxsi' : 'cx') . '"></div>';
}

function parteIgual(?string $a, ?string $b): bool
{
    return mb_strtolower(trim((string) $a)) === mb_strtolower(trim((string) $b));
}

/**
 * Fila o cuadrícula de casillas como en el formato: [etiqueta][casilla] por opción, $columnas por fila.
 * $marcadas: textos marcados (sin distinguir mayúsculas) o posiciones (int). $ancho: ancho total en mm.
 */
function parteCasillas(array $opciones, array $marcadas, int $columnas, float $ancho = 150): string
{
    $celda = round($ancho / max(1, $columnas), 1);
    $h = '<table class="cs">';
    foreach (array_chunk(array_values($opciones), $columnas, true) as $fila) {
        $h .= '<tr>';
        foreach ($fila as $i => $op) {
            $marcada = (bool) array_filter($marcadas, fn($m) => is_int($m) ? $m === $i : parteIgual($m, $op));
            $h .= '<td style="width:' . ($celda - 6) . 'mm;">' . e($op) . '</td><td style="width:6mm;">' . parteCasilla($marcada) . '</td>';
        }
        $h .= str_repeat('<td style="width:' . ($celda - 6) . 'mm;"></td><td style="width:6mm;"></td>', $columnas - count($fila)) . '</tr>';
    }
    return $h . '</table>';
}

/** Hora en casillas por dígito (09:25 -> |0|9| |2|5|) */
function parteHoraCasillas(?string $hora): string
{
    $hora = $hora ? substr(str_replace('T', ' ', $hora), -8, 5) : '';
    if (strlen($hora) > 5 || !preg_match('/^\d{2}:\d{2}$/', $hora)) {
        $hora = preg_match('/(\d{2}):(\d{2})/', (string) $hora, $m) ? $m[0] : '';
    }
    $d = $hora ? [$hora[0], $hora[1], $hora[3], $hora[4]] : ['', '', '', ''];
    $c = fn($x) => '<td class="dg">' . $x . '</td>';
    return '<td style="width:20mm;"><table class="dgs"><tr>' . $c($d[0]) . $c($d[1]) . '</tr></table></td>'
        . '<td style="width:20mm;"><table class="dgs"><tr>' . $c($d[2]) . $c($d[3]) . '</tr></table></td>';
}

/** Hora (HH:MM) de un timestamp o time; null si no hay */
function parteHoraDe(?string $v): ?string
{
    if (!$v) {
        return null;
    }
    return preg_match('/(\d{2}):(\d{2})/', $v, $m) ? $m[0] : null;
}

/**
 * HTML completo del parte con el formato impreso del área operativa (PARTE DE AUXILIO / PARTE DE INCENDIO, N.- serie X-1).
 * null si no existe. Devuelve ['html' => ..., 'titulo' => 'Parte de auxilio CBSD-PA-X1-2026-0001'].
 */
function parteReporteHtml(Database $db, int $id): ?array
{
    $inst = reporteInstitucion($db);
    // Parámetros antes de otras consultas (la clase Database comparte una sentencia)
    $lugaresInicio = parteLista(parametro($db, 'OPE_PARTE_LUGARES_INICIO', ''));
    $p = parteObtener($db, $id);
    if (!$p) {
        return null;
    }
    $valor = function (string $sql, array $params = []) use ($db) {
        $db->query($sql);
        foreach ($params as $k => $v) {
            $db->bind($k, $v);
        }
        return $db->single() ?: [];
    };
    $columna = function (string $sql) use ($db): array {
        $db->query($sql);
        return array_column($db->resultset(), 'd');
    };
    $ubic = $valor('SELECT (SELECT state_name FROM resources.states WHERE state_id = :pr) AS provincia,
                           (SELECT town_name FROM resources.towns WHERE town_id = :ca) AS canton,
                           (SELECT parish_name FROM resources.parishes WHERE parish_id = :pa) AS parroquia',
        [':pr' => $p['parte_provincia'] ? (int) $p['parte_provincia'] : null, ':ca' => $p['parte_canton'] ? (int) $p['parte_canton'] : null,
            ':pa' => $p['parte_parroquia'] ? (int) $p['parte_parroquia'] : null]);
    $despacho = $p['fk_personal_despacho_id'] ? ($valor("SELECT concat_ws(' ', pe.persona_apellidos, pe.persona_nombres) AS n FROM tthh.tb_personal t
                                                         JOIN resources.tb_personas pe ON pe.persona_id = t.fk_persona_id WHERE t.personal_id = :id",
        [':id' => (int) $p['fk_personal_despacho_id']])['n'] ?? '') : '';
    $unidad = $valor('SELECT estacion_nombre, estacion_descripcion, estacion_tipo FROM operaciones.tb_estaciones WHERE estacion_id = :id',
        [':id' => (int) $p['fk_estacion_id']]);
    $incendio = $p['parte_tipo'] === 'INCENDIO';
    $fecha = $p['parte_fecha'];
    $t = strtotime($fecha);
    $mes = mb_convert_case(PARTE_MESES[(int) date('n', $t) - 1], MB_CASE_TITLE, 'UTF-8');
    $nombreUnidad = (string) ($unidad['estacion_nombre'] ?? $p['estacion_nombre'] ?? '');
    $esEstacion = ($unidad['estacion_tipo'] ?? 'ESTACION') === 'ESTACION';
    $tituloUnidad = ($esEstacion ? 'Estación ' : '') . $nombreUnidad;
    $lugar = (string) ($unidad['estacion_descripcion'] ?? '');
    $sinoHtml = fn(?bool $v) => parteCasillas(['SI', 'NO'], $v === null ? [] : [$v ? 'SI' : 'NO'], 2, 60);
    $texto = fn($v, $vacio = '') => trim((string) $v) === '' ? $vacio : nl2br(e($v));

    // 1. Día de la semana y clase de día
    $dias = parteCasillas(['L', 'M', 'M', 'J', 'V', 'S', 'D'], [(int) date('N', $t) - 1], 7, 80);
    $clases = ['FESTIVO' => 'Festivo', 'FERIADO' => 'Feriado', 'LABORABLE' => 'Laborable', 'FIN DE SEMANA' => 'F. Semana', 'ESTADO DE EMERGENCIA' => 'Estado de Emergencia'];
    $claseDia = parteCasillas(array_values($clases), [$clases[$p['parte_tipo_dia'] ?? ''] ?? ''], 5, 145);

    // 2. Personal: al mando (firma como clase de guardia) y los demás que concurrieron
    $conRango = fn($x) => trim(($x['parte_personal_rango'] ?? '') . ' ' . $x['nombre']);
    $mando = array_values(array_filter($p['personal'], fn($x) => $x['parte_personal_rol'] === PARTE_ROL_MANDO))[0] ?? null;
    $otros = array_map($conRango, array_filter($p['personal'], fn($x) => $x['parte_personal_rol'] !== PARTE_ROL_MANDO));
    $peloton = trim((string) $p['parte_grupo_asiste']);
    $unidades = implode(', ', array_map(fn($v) => trim(($v['parte_vehiculo_siglas'] ?: '') . ' ' . ($v['parte_vehiculo_placa'] ?: '')), $p['vehiculos']));

    // 3. Forma de aviso (CR: central o cabina de radio y SIS ECU 911) y horas de la emergencia
    $forma = (string) $p['parte_forma_aviso'];
    $avisoMarca = preg_match('/radio|911|ecu/i', $forma) ? 'CR' : (preg_match('/tel/i', $forma) ? 'Teléfono' : (preg_match('/personal/i', $forma) ? 'Personal' : ''));
    $avisoHtml = parteCasillas(['CR', 'Teléfono', 'Personal'], [$avisoMarca], 3, 52);
    $especificacion = trim((in_array($avisoMarca, ['Teléfono', 'Personal'], true) ? '' : $forma) . ' ' . $despacho);
    $min = fn(string $k) => ($x = array_filter(array_column($p['vehiculos'], $k))) ? min($x) : null;
    $max = fn(string $k) => ($x = array_filter(array_column($p['vehiculos'], $k))) ? max($x) : null;
    $horas = [
        'Aviso' => $p['parte_hora_aviso'],
        'Salida de Personal/Unidad (es)' => parteHoraDe($min('parte_vehiculo_hora_salida')) ?? parteHoraDe($p['parte_hora_salida']),
        'Personal/Unidad (es) en lugar' => parteHoraDe($min('parte_vehiculo_hora_arribo')) ?? parteHoraDe($p['parte_hora_arribo']),
        'Fin de operaciones y retorno' => parteHoraDe($max('parte_vehiculo_hora_fin_operaciones')) ?? parteHoraDe($p['parte_hora_finalizacion']),
        'Ingreso al Cuartel' => parteHoraDe($p['parte_hora_retorno']),
    ];
    $horasHtml = '';
    foreach ($horas as $et => $h) {
        $horasHtml .= '<tr><td style="width:40mm;font-size:7px;">' . e($et) . '</td>' . parteHoraCasillas(parteHoraDe($h)) . '</tr>';
    }

    // Apoyo requerido y apoyo adicional (las instituciones del catálogo se agrupan en las casillas del formato)
    $apoyo = (string) $p['parte_apoyo'];
    $apoyoMarca = $apoyo === '' ? '' : (preg_match('/polic/i', $apoyo) ? 'Policía' : (preg_match('/cruz roja/i', $apoyo) ? 'Cruz Roja'
        : (preg_match('/ej[eé]rcito|fuerzas armadas/i', $apoyo) ? 'Ejército' : (preg_match('/particular/i', $apoyo) ? 'Pers. Particulares' : 'Otros'))));
    $apoyoReq = $p['parte_apoyo_requerido'] === 'SI' ? true : ($p['parte_apoyo_requerido'] === 'NO' ? false : null);
    $apoyoHtml = parteCasillas(['Policía', 'Cruz Roja', 'Ejército', 'Pers. Particulares', 'Otros'], [$apoyoMarca], 5, 125)
        . ($apoyoMarca === 'Otros' ? '<span class="v">' . e($apoyo) . '</span>' : '');

    // 4. Localización
    $direccion = implode(' y ', array_filter([$p['parte_calle_principal'] ?? $p['parte_direccion'], $p['parte_calle_secundaria']]))
        . ($p['parte_numero_domicilio'] ? ' N.º ' . $p['parte_numero_domicilio'] : '');
    $zona = parteCasillas(['Urbano', 'Rural'], [$p['parte_tipo_sector'] === 'URBANA' ? 'Urbano' : ($p['parte_tipo_sector'] === 'RURAL' ? 'Rural' : '')], 2, 48);

    // Material y equipo empleado (equipos, material descartable e insumos)
    $material = [];
    foreach (['equipos_herramientas', 'materiales_descartables', 'insumos'] as $k) {
        foreach ($p[$k] as $r) {
            $cant = parteCantidad($r['parte_recurso_cantidad']);
            $material[] = $r['parte_recurso_descripcion'] . ($cant !== '' && $cant !== '1' ? " ($cant)" : '');
        }
    }

    $seccion = fn(string $titulo, string $cuerpo) => '<nobreak><table class="f"><tr><td class="c" style="width:164mm;"><div class="sec">' . $titulo . '</div>' . $cuerpo . '</td></tr></table></nobreak>';
    $especifique = fn($v) => '<div class="esp">Especifique: <span class="v">' . e($v) . '</span></div>';
    $edad = fn($n, $tipo) => $n === null || $n === '' ? '' : e((int) $n . ' ' . $tipo);
    $traslados = ['H. Público' => 'H. Público', 'H. Privado' => 'H. Privado', 'IESS' => 'H. Seguro Social', 'C. Particular' => 'Clínica Particular'];

    if (!$incendio) {
        // 5. Tipo de auxilio y 6. Causas: listas del formato (catálogo activo, en el orden impreso)
        $tipos = $columna("SELECT tipo_auxilio_clasificacion AS d FROM operaciones.tb_partes_catalogo_tipos_auxilio
                            WHERE tipo_auxilio_estado = 'ACTIVO' ORDER BY tipo_auxilio_orden, tipo_auxilio_id");
        $causas = $columna("SELECT causa_descripcion AS d FROM operaciones.tb_partes_catalogo_causas
                             WHERE causa_estado = 'ACTIVO' AND causa_clasificacion = '" . PARTE_CAUSA_AUXILIO . "' ORDER BY causa_orden, causa_id");
        $marcTipos = array_column($p['tipos_auxilio'], 'parte_auxilio_clasificacion');
        $marcCausas = array_column($p['causas'], 'parte_causa_descripcion');
        // Si un parte antiguo tiene un valor que ya no está en la lista, también se imprime
        $tipos = array_merge($tipos, array_filter($marcTipos, fn($x) => !array_filter($tipos, fn($y) => parteIgual($x, $y))));
        $causas = array_merge($causas, array_filter($marcCausas, fn($x) => !array_filter($causas, fn($y) => parteIgual($x, $y))));

        $personasTabla = function (array $filas, string $vacio) use ($edad): string {
            $h = '<table class="lista"><tr><th style="width:47mm;">Nombre</th><th style="width:14mm;">Sexo</th><th style="width:16mm;">Edad</th><th style="width:74mm;">SIGNOS / SÍNTOMAS</th></tr>';
            if (!$filas) {
                return $h . '<tr><td colspan="4" style="text-align:center;">' . $vacio . '</td></tr></table>';
            }
            foreach ($filas as [$nombre, $sexo, $ed, $signos]) {
                $h .= '<tr><td>' . e($nombre) . '</td><td style="text-align:center;">' . e($sexo) . '</td><td>' . $ed . '</td><td>' . e($signos) . '</td></tr>';
            }
            return $h . '</table>';
        };
        $heridos = array_map(fn($v) => [$v['parte_victima_nombres'], $v['parte_victima_sexo'], $edad($v['parte_victima_edad'], $v['parte_victima_tipo_edad']),
            $v['parte_victima_signos_sintomas']], $p['victimas']);
        $fallecidos = array_map(fn($f) => [$f['parte_fallecido_nombres'], $f['parte_fallecido_sexo'], $edad($f['parte_fallecido_edad'], $f['parte_fallecido_tipo_edad']),
            $f['parte_fallecido_observaciones']], $p['fallecidos']);
        $marcTraslado = array_map(fn($v) => $traslados[$v['parte_victima_traslado'] ?? ''] ?? '', $p['victimas']);
        $destinoFallecidos = array_filter(array_column($p['fallecidos'], 'parte_fallecido_traslado'), fn($x) => $x && $x !== 'Sin traslado');
        $asistidas = array_map(fn($a) => trim($a['parte_persona_nombre'] . ($a['parte_persona_identificacion'] ? ' · C.I. ' . $a['parte_persona_identificacion'] : '')
            . ($a['parte_persona_telefono'] ? ' · Telf. ' . $a['parte_persona_telefono'] : '') . ($a['parte_persona_propiedad'] ? ' · ' . $a['parte_persona_propiedad'] : '')), $p['personas_asistidas']);
        $institucion = trim(($p['parte_personas_institucion'] ?? '') === 'NINGUNA' ? '' : (string) $p['parte_personas_institucion']);
        $tipoInst = mb_strtoupper((string) $p['parte_institucion_tipo']);

        $cuerpoTipo = $seccion('5. Tipo de auxilio:', parteCasillas($tipos, $marcTipos, 5) . $especifique($p['parte_tipo_especifique']))
            . $seccion('6. Causas:', parteCasillas($causas, $marcCausas, 5) . $especifique($p['parte_causa_especifique']))
            . $seccion('7. Heridos: No. <span class="v" style="font-weight:normal;">' . (count($heridos) ?: 'Ninguno') . '</span>', $personasTabla($heridos, 'Ninguno')
                . '<div class="esp">Datos adicionales: <span class="v">' . $texto($p['parte_observacion_victimas']) . '</span></div>'
                . '<div class="esp"><span class="n">Traslados a:</span></div>' . parteCasillas(array_values($traslados), $marcTraslado, 4)
                . $especifique($p['parte_traslado_especifique']))
            . $seccion('8. Fallecidos: No. <span class="v" style="font-weight:normal;">' . (count($fallecidos) ?: 'Ninguno') . '</span>', $personasTabla($fallecidos, 'Ninguno')
                . '<div class="esp">Datos adicionales: <span class="v">' . $texto($p['parte_observacion_fallecidos']) . '</span></div>'
                . '<table class="cs"><tr><td style="width:32mm;">Traslado por la unidad:</td><td style="width:54mm;">' . $sinoHtml($p['fallecidos'] ? (bool) $destinoFallecidos : null)
                . '</td><td style="width:59mm;">De ser positivo, ¿A dónde? <span class="v">' . e(implode(', ', array_unique($destinoFallecidos))) . '</span></td></tr></table>')
            . $seccion('9. Personas / Instituciones Atendidas:', parteCasillas(['Pública', 'Privada'], [$tipoInst === 'PÚBLICA' ? 'Pública' : ($tipoInst === 'PRIVADA' ? 'Privada' : '')], 2, 70)
                . '<table class="d">'
                . '<tr><td style="width:36mm;"><span class="n">Nombre o representante:</span></td><td style="width:108mm;" class="v">' . e(trim($institucion . ($p['parte_nombre_representante'] ? ' · ' . $p['parte_nombre_representante'] : ''), ' ·')) . '</td></tr>'
                . '<tr><td><span class="n">Propietario:</span></td><td class="v">' . e($p['parte_propietario_afectado']) . '</td></tr>'
                . '<tr><td><span class="n">Datos adicionales:</span></td><td class="v">' . nl2br(e(implode("\n", array_filter(array_merge([$p['parte_datos_adicionales'], $p['parte_observacion_institucion']], $asistidas))))) . '</td></tr>'
                . '</table>');
        $danios = $seccion('11. Daños materiales: <span class="v" style="font-weight:normal;">' . $texto($p['parte_danios_materiales'], 'Ninguno') . '</span>', '');
        $n = ['descripcion' => 10, 'material' => 12, 'observaciones' => 13, 'croquis' => 14, 'novedades' => 15];
    } else {
        $db->query("SELECT tipo_incendio_id AS id, tipo_incendio_descripcion AS d FROM operaciones.tb_partes_catalogo_tipos_incendio
                                 WHERE tipo_incendio_estado = 'ACTIVO' OR tipo_incendio_id = ANY(:ids::int[]) ORDER BY tipo_incendio_id");
        $db->bind(':ids', '{' . implode(',', $p['tipos_incendio']) . '}');
        $tiposInc = $db->resultset();
        $db->query("SELECT naturaleza_id AS id, naturaleza_descripcion AS d FROM operaciones.tb_partes_catalogo_naturalezas
                     WHERE naturaleza_estado = 'ACTIVO' OR naturaleza_id = ANY(:ids::int[]) ORDER BY naturaleza_id");
        $db->bind(':ids', '{' . implode(',', $p['naturalezas']) . '}');
        $naturalezas = $db->resultset();
        $causasInc = $columna("SELECT causa_descripcion AS d FROM operaciones.tb_partes_catalogo_causas
                                WHERE causa_estado = 'ACTIVO' AND causa_clasificacion = '" . PARTE_CAUSA_INCENDIO . "' ORDER BY causa_orden, causa_id");
        $marcCausas = array_column($p['causas'], 'parte_causa_descripcion');
        $causasInc = array_merge($causasInc, array_filter($marcCausas, fn($x) => !array_filter($causasInc, fn($y) => parteIgual($x, $y))));
        $marcados = fn(array $cat, array $ids) => array_column(array_filter($cat, fn($c) => in_array((int) $c['id'], array_map('intval', $ids), true)), 'd');
        $lugaresMarc = array_map('trim', array_filter(explode(',', (string) $p['parte_lugar_posible_inicio'])));
        $lugaresInicio = array_merge($lugaresInicio, array_filter($lugaresMarc, fn($x) => !array_filter($lugaresInicio, fn($y) => parteIgual($x, $y))));
        $afectado = mb_strtoupper((string) $p['parte_tipo_afectado']);
        $victimasNombres = array_map(fn($v) => trim($v['parte_victima_nombres'] . ($v['parte_victima_edad'] !== null ? ' (' . (int) $v['parte_victima_edad'] . ' ' . $v['parte_victima_tipo_edad'] . ')' : '')), $p['victimas']);
        $fallecidosNombres = array_map(fn($f) => trim($f['parte_fallecido_nombres'] . ($f['parte_fallecido_edad'] !== null ? ' (' . (int) $f['parte_fallecido_edad'] . ' ' . $f['parte_fallecido_tipo_edad'] . ')' : '')), $p['fallecidos']);
        $muertos = $p['parte_total_muertos'] ?? count($p['fallecidos']);
        $heridosN = $p['parte_total_heridos'] ?? count($p['victimas']);
        $superficie = parteCantidad($p['parte_total_superficie_quemada_m2']);

        $cuerpoTipo = $seccion('5. Tipo de Incendio:', parteCasillas(array_column($tiposInc, 'd'), $marcados($tiposInc, $p['tipos_incendio']), 4) . $especifique($p['parte_tipo_especifique']))
            . $seccion('6. Causas:', parteCasillas($causasInc, $marcCausas, 4) . $especifique($p['parte_causa_especifique'])
                . '<table class="cs"><tr><td style="width:27mm;">Causante identificado:</td><td style="width:54mm;">' . $sinoHtml($p['parte_causante_identificado'] === null ? null : (bool) $p['parte_causante_identificado']) . '</td><td style="width:65mm;"></td></tr></table>'
                . '<table class="d"><tr><td style="width:31mm;">Nombre del causante:</td><td style="width:113mm;" class="v">' . e($p['parte_nombre_causante']) . '</td></tr>'
                . '<tr><td>Otros datos:</td><td class="v">' . e($p['parte_otros_datos_causante']) . '</td></tr></table>')
            . $seccion('7. Naturaleza:', parteCasillas(array_column($naturalezas, 'd'), $marcados($naturalezas, $p['naturalezas']), 4) . $especifique($p['parte_naturaleza_especifique']))
            . $seccion('8. Datos del afectado:', parteCasillas(['Propio', 'Arrendado'], [$afectado === 'PROPIO' ? 'Propio' : ($afectado === 'ARRENDADO' ? 'Arrendado' : '')], 2, 70)
                . '<table class="d"><tr><td style="width:31mm;"><span class="n">Propietario:</span></td><td style="width:113mm;" class="v">' . e($p['parte_afectado_propietario']) . '</td></tr>'
                . '<tr><td><span class="n">Arrendatario (a):</span></td><td class="v">' . e($p['parte_afectado_arrendatario']) . '</td></tr>'
                . '<tr><td><span class="n">Otros:</span></td><td class="v">' . e($p['parte_afectado_otros']) . '</td></tr></table>')
            . $seccion('9.1. Pérdidas humanas:', '<table class="d"><tr><td style="width:27mm;">Muertos No.:</td><td style="width:45mm;" class="v">' . ($muertos ?: 'Ninguno')
                . '</td><td style="width:27mm;">Heridos:</td><td style="width:47mm;" class="v">' . ($heridosN ?: 'Ninguno') . '</td></tr>'
                . '<tr><td>Nombre / Edad:</td><td colspan="3" class="v">' . e(implode('; ', array_merge($victimasNombres, array_map(fn($x) => $x . ' (fallecido)', $fallecidosNombres)))) . '</td></tr></table>'
                . '<table class="cs"><tr><td style="width:13mm;">Causa:</td><td style="width:131mm;">'
                . parteCasillas(PARTE_AFECTACIONES, array_column($p['victimas'], 'parte_victima_afectacion'), 4, 140) . '</td></tr></table>')
            . $seccion('9.2. Área destruida aproximadamente (forestales m2):', '<table class="d"><tr><td style="width:34mm;">Especies predominantes:</td><td style="width:41mm;" class="v">'
                . e($p['parte_especies_predominantes'] === 'NINGUNA' ? '' : $p['parte_especies_predominantes']) . '</td><td style="width:34mm;">Total Superficie quemada:</td><td style="width:41mm;" class="v">'
                . ($superficie !== '' ? e($superficie) . ' m2' : 'Ninguna') . '</td></tr>'
                . ($p['parte_area_destruida_m2'] !== null ? '<tr><td>Área destruida:</td><td class="v">' . e(parteCantidad($p['parte_area_destruida_m2'])) . ' m2</td><td></td><td></td></tr>' : '')
                . '</table>')
            . $seccion('9.3. Daños materiales: <span class="v" style="font-weight:normal;">' . $texto($p['parte_danios_materiales'], 'Ninguno') . '</span>',
                '<table class="cs"><tr><td style="width:90mm;">En caso de faltar espacio, adjuntar hoja adicional</td><td style="width:63mm;">'
                . $sinoHtml($p['parte_anexo_requerido'] === null ? null : (bool) $p['parte_anexo_requerido']) . '</td></tr></table>')
            . $seccion('10. Lugar de posible inicio:', parteCasillas($lugaresInicio, $lugaresMarc, 5) . $especifique($p['parte_lugar_inicio_especifique']));
        $danios = '';
        $n = ['descripcion' => 11, 'material' => 12, 'observaciones' => 13, 'croquis' => 14, 'novedades' => 15];
    }

    $lat = $p['parte_latitud'] !== null ? rtrim(rtrim((string) $p['parte_latitud'], '0'), '.') : '';
    $lng = $p['parte_longitud'] !== null ? rtrim(rtrim((string) $p['parte_longitud'], '0'), '.') : '';
    $cfgMapa = mapaConfig($db, $p['parte_mapa_tipo'] ?? 'CALLES');
    // Imagen del mapa con el marcador (generada al guardar el parte) y QR pequeño para abrir la ubicación en el teléfono
    if (mapaExiste($p['parte_mapa_archivo'] ?? null)) {
        $mapa = '<img src="' . e(mapaRutaAbsoluta($p['parte_mapa_archivo'])) . '" style="width:82mm;height:46.1mm;">'; // la atribución del mapa va dentro de la imagen
    } elseif ($lat !== '' && $lng !== '') {
        $mapa = '<div style="font-size:8px;color:#555;padding:8mm 2mm;">Imagen del mapa no disponible: use el código QR para ver la ubicación.</div>';
    } else {
        $mapa = '<div style="font-size:8px;color:#555;padding:8mm 2mm;">Sin coordenadas registradas.</div>';
    }
    $qr = ($lat !== '' && $lng !== '')
        ? '<div style="margin-top:4mm;width:22mm;height:22mm;overflow:hidden;"><qrcode value="' . e($p['parte_croquis_url'] ?: mapaUrlQr($cfgMapa, (float) $lat, (float) $lng)) . '" ec="M" style="width:20mm;border:none;"></qrcode></div>'
            . '<div style="font-size:7px;">Escanee para abrir la ubicación.</div>'
        : '';
    $titulo = $incendio ? 'PARTE DE INCENDIO' : 'PARTE DE AUXILIO';
    $inspectores = $incendio
        ? '<table class="cs" style="margin-top:3mm;"><tr><td style="width:36mm;">Solicita visita de inspectores</td><td style="width:36mm;">'
            . parteCasillas(['SI', 'NO'], $p['parte_visita_inspectores'] === null ? [] : [$p['parte_visita_inspectores'] ? 'SI' : 'NO'], 2, 36) . '</td></tr></table>'
            . '<div class="esp">Si, ¿por qué? <span class="v">' . e($p['parte_visita_inspectores_motivo']) . '</span></div>'
        : '';
    $mandoCargo = 'CLASE DE GUARDIA' . ($peloton !== '' ? ' DEL ' . $peloton : '') . ' ' . $tituloUnidad;

    $cuerpo = reportePlantilla('operaciones/parte.html', [
        'anulado_html' => $p['parte_estado'] === 'ANULADO'
            ? '<div style="text-align:center;color:#bf0411;font-size:14px;font-weight:bold;margin-bottom:3mm;">ANULADO: ' . e($p['parte_anulado_motivo']) . '</div>' : '',
        'unidad' => e($esEstacion ? 'Estación ' . $nombreUnidad : $nombreUnidad), 'unidad_codigo' => e($nombreUnidad), 'unidad_lugar' => e($lugar !== $nombreUnidad ? $lugar : ''),
        'titulo' => $titulo, 'serie' => e($p['parte_serie'] ?? ''),
        'anio' => date('Y', $t), 'mes' => e($mes), 'dia' => (int) date('j', $t), 'dias_html' => $dias, 'clase_dia_html' => $claseDia,
        'estacion' => e(trim($tituloUnidad . ($lugar !== '' && $lugar !== $nombreUnidad ? ' ' . $lugar : ''))),
        'peloton' => e($peloton), 'unidades' => e($unidades),
        'personal_linea' => e(implode(', ', $otros)), 'personal_filas' => '',
        'aviso_html' => $avisoHtml, 'especificacion' => e($especificacion),
        'clave' => e(trim(($p['parte_codigo_salida'] ?? '') . ' # ' . ($p['parte_serie'] ?? ''))), 'horas_html' => $horasHtml,
        'apoyo_sino_html' => $sinoHtml($apoyoReq), 'companias' => e($p['parte_apoyo_otros']), 'apoyo_html' => $apoyoHtml,
        'provincia' => e($ubic['provincia'] ?? ''), 'canton' => e($ubic['canton'] ?? ''), 'parroquia' => e($ubic['parroquia'] ?? ''),
        'direccion' => e($direccion), 'telefono' => e($p['parte_telefono']), 'sector' => e($p['parte_sector']), 'zona_html' => $zona,
        'referencia' => e($p['parte_referencia']),
        'cuerpo_tipo_html' => $cuerpoTipo, 'danios_html' => $danios,
        'n_descripcion' => $n['descripcion'], 'n_material' => $n['material'], 'n_observaciones' => $n['observaciones'],
        'n_croquis' => $n['croquis'], 'n_novedades' => $n['novedades'], 'croquis_de' => $incendio ? 'incendio' : 'auxilio',
        'descripcion' => $texto($p['parte_descripcion_operaciones']),
        'material' => e(implode(', ', $material) ?: 'Ninguno'),
        'observaciones' => $texto($p['parte_observaciones'] ?? null, 'Ninguna'), 'inspectores_html' => $inspectores,
        'latitud' => e($lat), 'longitud' => e($lng), 'mapa_html' => $mapa, 'qr_html' => $qr,
        'novedades' => $texto($p['parte_novedades'], 'Ninguna'),
        'ciudad' => e($inst['sistema_ciudad'] ?? ''),
        'mando' => e($mando ? $conRango($mando) : ''), 'mando_cargo' => e(mb_strtoupper($mandoCargo)),
        'elaborado' => e($p['parte_elaborado_por']), 'revisado' => e($p['parte_revisado_por']), 'aprobado' => e($p['parte_aprobado_por']),
        'elaborado_cargo' => e($p['parte_elaborado_cargo'] ?? ''), 'revisado_cargo' => e($p['parte_revisado_cargo'] ?? ''), 'aprobado_cargo' => e($p['parte_aprobado_cargo'] ?? ''),
        'entregado_titulo' => $incendio ? 'Parte de Incendio entregado a:' : 'Parte entregado a:',
        'entregado_a' => e($p['parte_entregado_a']), 'entregado_cedula' => e($p['parte_entregado_identificacion']),
        'entregado_fecha' => $p['parte_fecha_entrega'] ? e(date('d/m/Y', strtotime($p['parte_fecha_entrega']))) : '',
    ]);
    $estilos = '<style>
        .enc{width:100%;margin-bottom:1mm;} .enc td{vertical-align:bottom;}
        .unidad{font-size:17px;font-weight:bold;color:#2f5597;}
        .f{width:100%;border-collapse:collapse;border:1px solid #222d32;margin-top:-1px;}
        .f td{padding:2px 4px;font-size:8px;vertical-align:top;} .f td.c{border:1px solid #222d32;}
        .n{font-weight:bold;font-size:8px;}
        .sec{font-size:9px;font-weight:bold;margin-bottom:1mm;}
        .d{border-collapse:collapse;} .d td{padding:1px 2px;font-size:8px;}
        .v{border-bottom:1px solid #444;font-size:8px;font-weight:normal;}
        .cs{border-collapse:collapse;} .cs td{padding:1px 1px;font-size:7.5px;vertical-align:middle;}
        .cx{width:3.6mm;height:3.2mm;border:1px solid #222;}
        .cxsi{width:3.6mm;height:3.2mm;border:1px solid #222;background:#000;}
        .dgs{border-collapse:collapse;margin:auto;} .dg{border:1px solid #222;width:4mm;height:3mm;text-align:center;font-size:8px;padding:0;}
        .esp{font-size:8px;margin-top:1mm;}
        .lista{border-collapse:collapse;margin-top:1mm;} .lista th{font-size:7.5px;border-bottom:1px solid #222;padding:1px 2px;} .lista td{font-size:7.5px;border-bottom:1px solid #999;padding:1px 2px;}
        .firmas{border-collapse:collapse;margin:auto;} .firmas td,.firmas th{border:1px solid #222;font-size:6.5px;padding:1px 2px;}
    </style>';
    $html = reporteHtml($inst, ['UNIDAD DE OPERACIONES', $titulo . ' ' . $p['parte_numero']], $estilos . $cuerpo);
    // Número de página en el pie (como el formato impreso: "1 de 3")
    $html = str_replace('</page_footer>', '<div style="position:absolute;right:20mm;bottom:2mm;font-size:7px;">Página [[page_cu]] de [[page_nb]]</div></page_footer>', $html);
    return ['html' => $html, 'titulo' => ($incendio ? 'Parte de incendio ' : 'Parte de auxilio ') . $p['parte_numero']];
}

function minutosTexto(?int $m): string
{
    if ($m === null) {
        return '';
    }
    return $m < 60 ? "$m min" : intdiv($m, 60) . ' h ' . str_pad((string) ($m % 60), 2, '0', STR_PAD_LEFT) . ' min';
}
