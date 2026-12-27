<?php
/*
 * Hoja de atención prehospitalaria 002 (SNS-MSP/HCU-Anexo2/2022): una por paciente, transcrita del papel firmado.
 * Nace siempre de un parte; se identifica por el parte y el orden del paciente. Estados: BORRADOR -> CERRADA (exige lo mínimo y el
 * escaneado) -> solo notas; ANULADA con motivo. Al cerrar, la sección M descuenta de la bodega de la ambulancia (inventario).
 * Lo imposible se rechaza; lo incoherente solo avisa, porque el papel ya está firmado. Migración: migrations/aph/01-atenciones.sql.
 */
require_once __DIR__ . '/inventario.php';
require_once __DIR__ . '/identificacion.php';
require_once __DIR__ . '/documentos.php';
require_once __DIR__ . '/partes.php';

const APH_DOCUMENTOS = ['CEDULA', 'PASAPORTE', 'CARNET DE REFUGIADO', 'SIN IDENTIFICACION'];
const APH_EDAD_TOPES = ['HORAS' => 23, 'DIAS' => 31, 'MESES' => 11, 'AÑOS' => 120];
const APH_ROLES_EQUIPO = ['OPERADOR', 'PROFESIONAL 1', 'PROFESIONAL 2', 'PROFESIONAL 3', 'RADIO DESPACHADOR', 'EVALUADOR PREHOSPITALAR'];
const APH_ROLES_FIRMA = ['ESTABILIZA', 'ENTREGA PERTENENCIAS', 'RECIBE PERTENENCIAS', 'ENTREGA PACIENTE', 'RECIBE PACIENTE', 'EXONERA'];
const APH_VISTAS = ['ANTERIOR', 'POSTERIOR', 'LATERAL 1', 'LATERAL 2'];
const APH_LESIONES = [1 => 'Herida penetrante', 'Herida no penetrante', 'Herida cortante', 'Esguince', 'Luxación', 'Fractura expuesta', 'Fractura cerrada', 'Hematoma',
    'Amputación', 'Objeto empalado', 'Mordedura', 'Cuerpo extraño', 'Quemadura', 'Contusión', 'Dolor'];
/** Privilegios que permiten abrir el módulo */
const APH_LECTURA = ['APH_ATENCIONES', 'APH_ATENCION_REGISTRAR', 'APH_ATENCION_VER_TODAS', 'APH_ATENCION_SUPERVISAR'];

/**
 * Columnas de cada tabla: campo => [tipo, etiqueta, extra]. Tipos: T texto en mayúsculas, L texto libre, E entero [mín, máx],
 * N decimal [mín, máx], F fecha, H hora, B sí/no, O opción de una lista, I id de otra tabla.
 */
const APH_CAMPOS = [
    'atencion' => [
        'atencion_formulario' => ['T', 'el número de formulario'], 'fk_vehiculo_id' => ['I', 'la ambulancia'],
        'paciente_tipo_documento' => ['O', 'el tipo de documento', APH_DOCUMENTOS], 'paciente_documento' => ['T', 'el documento'],
        'paciente_primer_apellido' => ['T', 'el apellido'], 'paciente_segundo_apellido' => ['T', 'el apellido'], 'paciente_primer_nombre' => ['T', 'el nombre'], 'paciente_segundo_nombre' => ['T', 'el nombre'],
        'paciente_sexo' => ['O', 'el sexo', ['HOMBRE', 'MUJER']], 'paciente_edad' => ['E', 'la edad', [0, 120]], 'paciente_edad_unidad' => ['O', 'la condición de la edad', ['HORAS', 'DIAS', 'MESES', 'AÑOS', 'IGNORADO']],
        'paciente_fecha_nacimiento' => ['F', 'la fecha de nacimiento'],
        'despacho_fecha' => ['F', 'la fecha de despacho'], 'despacho_hora' => ['H', 'la hora de despacho'], 'evento_direccion' => ['T', 'la dirección'], 'evento_escenario' => ['T', 'el escenario'],
        'evento_latitud' => ['N', 'la latitud', [-90, 90]], 'evento_longitud' => ['N', 'la longitud', [-180, 180]],
        'atencion_fecha' => ['F', 'la fecha de atención'], 'atencion_hora' => ['H', 'la hora de atención'],
        'alergias' => ['B', 'alergias'], 'alergias_detalle' => ['T', 'alergias'], 'interrogatorio' => ['L', 'el interrogatorio'], 'examen_fisico' => ['L', 'el examen físico'],
        'otros_procedimientos' => ['L', 'otros procedimientos'], 'observaciones' => ['L', 'observaciones'],
        'km_salida' => ['N', 'el kilometraje de salida', [0, 9999999]], 'km_llegada' => ['N', 'el kilometraje de llegada', [0, 9999999]], 'hora_en_base' => ['H', 'la hora en base'],
        'destino_signos_vitales' => ['O', 'signos vitales en el destino', ['PRESENCIA', 'AUSENCIA']], 'destino_atendido_lugar' => ['B', 'atendido en el lugar'],
        'destino_amerita_traslado' => ['B', 'amerita traslado'], 'destino_trasladado' => ['B', 'trasladado'], 'fk_establecimiento_id' => ['I', 'el establecimiento'],
        'destino_hora_llegada' => ['H', 'la hora de llegada al establecimiento'], 'destino_hora_firma' => ['H', 'la hora de firma'],
        'rehusa_atencion' => ['B', 'rehúsa atención'], 'rehusa_traslado' => ['B', 'rehúsa traslado'], 'rehusa_tratamiento' => ['B', 'rehúsa tratamiento'], 'exoneracion_observaciones' => ['L', 'observaciones de la exoneración'],
        'fk_atencion_madre_id' => ['I', 'la hoja de la madre'], 'transcripcion_aclaracion' => ['L', 'la aclaración de transcripción'],
    ],
    'signos' => [
        'signo_hora' => ['H', 'hora'], 'signo_fc' => ['E', 'frecuencia cardíaca', [0, 350]], 'signo_temperatura' => ['N', 'temperatura', [10, 47]], 'signo_tas' => ['E', 'tensión sistólica', [0, 350]],
        'signo_tad' => ['E', 'tensión diastólica', [0, 300]], 'signo_fr' => ['E', 'frecuencia respiratoria', [0, 120]], 'signo_spo2' => ['E', 'SpO2', [0, 100]], 'signo_glucosa' => ['E', 'glucosa', [0, 2000]],
        'glasgow_ocular' => ['E', 'Glasgow ocular', [1, 4]], 'glasgow_verbal' => ['E', 'Glasgow verbal', [1, 5]], 'glasgow_motor' => ['E', 'Glasgow motor', [1, 6]],
    ],
    'diagnosticos' => ['fk_cie_id' => ['I', 'CIE-10'], 'diagnostico_descripcion' => ['T', 'descripción']],
    'medicacion' => ['medicacion_autorizado' => ['T', 'autorizado por'], 'medicacion_nombre' => ['T', 'medicación'], 'medicacion_dosis' => ['T', 'dosis'], 'medicacion_via' => ['T', 'vía'],
        'medicacion_hora' => ['H', 'hora'], 'fk_producto_id' => ['I', 'producto']],
    'lesiones' => ['lesion_tipo' => ['E', 'tipo', [1, 15]], 'lesion_vista' => ['O', 'vista', APH_VISTAS], 'lesion_x' => ['N', 'posición', [0, 100]], 'lesion_y' => ['N', 'posición', [0, 100]]],
    'contracciones' => ['contraccion_hora' => ['H', 'hora'], 'contraccion_duracion' => ['T', 'duración'], 'contraccion_frecuencia' => ['T', 'frecuencia']],
    'insumos' => ['fk_producto_id' => ['I', 'producto'], 'fk_lote_id' => ['I', 'lote'], 'insumo_nombre' => ['T', 'medicamento o dispositivo'], 'insumo_presentacion' => ['T', 'presentación'],
        'insumo_cantidad' => ['N', 'consumo', [0.001, 100000]]],
    'equipo' => ['equipo_rol' => ['O', 'cargo', APH_ROLES_EQUIPO], 'fk_personal_id' => ['I', 'funcionario'], 'equipo_apellidos' => ['T', 'apellidos'], 'equipo_nombres' => ['T', 'nombres'], 'equipo_cargo' => ['T', 'cargo']],
    'firmas' => ['firma_rol' => ['O', 'rol', APH_ROLES_FIRMA], 'firma_apellidos' => ['T', 'apellidos'], 'firma_nombres' => ['T', 'nombres'], 'firma_documento' => ['T', 'documento'], 'firma_cargo' => ['T', 'cargo o parentesco'],
        'firma_firmado' => ['B', 'firmado']],
    'obstetricia' => [
        'obs_tipo' => ['O', 'parto o aborto', ['PARTO', 'ABORTO']], 'obs_fum' => ['F', 'la FUM'], 'obs_semanas' => ['E', 'semanas de gestación', [0, 45]], 'obs_gestas' => ['E', 'gestas', [0, 30]], 'obs_partos' => ['E', 'partos', [0, 30]],
        'obs_abortos' => ['E', 'abortos', [0, 30]], 'obs_cesareas' => ['E', 'cesáreas', [0, 30]], 'obs_expulsivo' => ['B', 'expulsivo'], 'obs_membranas' => ['O', 'membranas', ['INTEGRAS', 'ROTAS']],
        'obs_tiempo_ruptura' => ['T', 'tiempo de ruptura'], 'obs_movimiento_fetal' => ['B', 'movimiento fetal'], 'obs_fc_fetal' => ['E', 'frecuencia cardíaca fetal', [0, 300]], 'obs_presentacion' => ['T', 'presentación'],
        'obs_dilatacion' => ['T', 'dilatación'], 'obs_borramiento' => ['T', 'borramiento'], 'obs_plano' => ['T', 'plano'], 'obs_altura_uterina' => ['T', 'altura uterina'], 'obs_score_mama' => ['E', 'score MAMA', [0, 30]],
        'rn_fecha' => ['F', 'la fecha de nacimiento'], 'rn_hora' => ['H', 'la hora del nacimiento'], 'rn_apgar_1' => ['E', 'APGAR al minuto', [0, 10]], 'rn_apgar_5' => ['E', 'APGAR a los 5 minutos', [0, 10]],
        'rn_sexo' => ['O', 'el sexo del recién nacido', ['HOMBRE', 'MUJER']],
    ],
    'pcr' => [
        'pcr_presenciado' => ['B', 'presenciado'], 'pcr_entrenado' => ['B', 'RCP por personal entrenado'], 'pcr_lego' => ['B', 'RCP por lego'], 'pcr_via_publica' => ['B', 'RCP en vía pública'], 'pcr_ambulancia' => ['B', 'RCP en ambulancia'],
        'pcr_terapia_electrica' => ['B', 'terapia eléctrica'], 'pcr_medicacion' => ['B', 'medicación'], 'pcr_minutos_previo' => ['E', 'tiempo de RCP previo', [0, 600]], 'pcr_hora_inicio' => ['H', 'inicio de RCP'],
        'pcr_hora_final' => ['H', 'final de RCP'], 'pcr_basico' => ['B', 'RCP básico'], 'pcr_avanzado' => ['B', 'RCP avanzado'], 'pcr_observaciones' => ['L', 'observaciones'],
    ],
    'estabilizacion' => ['est_establecimiento' => ['T', 'establecimiento'], 'est_servicio' => ['T', 'servicio'], 'est_fecha' => ['F', 'la fecha de estabilización'], 'est_hora' => ['H', 'la hora de estabilización'], 'est_causa' => ['L', 'causa']],
    'pertenencias' => ['per_descripcion' => ['L', 'descripción']],
    'acompanante' => ['aco_tipo_documento' => ['O', 'el tipo de documento', APH_DOCUMENTOS], 'aco_documento' => ['T', 'documento'], 'aco_primer_apellido' => ['T', 'apellido'], 'aco_segundo_apellido' => ['T', 'apellido'],
        'aco_primer_nombre' => ['T', 'nombre'], 'aco_segundo_nombre' => ['T', 'nombre'], 'aco_parentesco' => ['T', 'parentesco'], 'aco_telefono' => ['T', 'teléfono']],
];
/** Tablas con varias filas: nombre => [título, campos de los que al menos uno debe tener dato para guardar la fila] */
const APH_LISTAS = [
    'signos' => ['Constantes vitales', null], 'diagnosticos' => ['Diagnóstico', ['fk_cie_id', 'diagnostico_descripcion']], 'medicacion' => ['Medicación', ['medicacion_nombre', 'medicacion_dosis', 'medicacion_via', 'medicacion_hora']],
    'lesiones' => ['Lesión', null], 'contracciones' => ['Contracción', null], 'insumos' => ['Descargo', ['fk_producto_id', 'insumo_nombre', 'insumo_cantidad']],
    'equipo' => ['Equipo', ['fk_personal_id', 'equipo_apellidos', 'equipo_nombres']], 'firmas' => ['Firma', ['firma_apellidos', 'firma_nombres', 'firma_documento', 'firma_cargo', 'firma_firmado']],
];
/** Secciones que solo existen si aplican (una fila por hoja) */
const APH_SECCIONES = ['obstetricia' => 'I', 'pcr' => 'J', 'estabilizacion' => 'K', 'pertenencias' => 'L', 'acompanante' => 'O'];

// ---- Validación y cálculos (sin base de datos) -----------------------------------------------------------------------

/** Valor normalizado de un campo según APH_CAMPOS; null si está vacío. Lanza ValidacionException si es imposible. */
function aphValor($v, array $def, string $prefijo = '')
{
    [$tipo, $etiqueta] = $def;
    if (is_string($v)) {
        $v = trim($v);
    }
    if ($v === null || $v === '') {
        return null;
    }
    $mal = fn(string $m) => throw new ValidacionException(($prefijo === '' ? '' : "$prefijo: ") . $m);
    if (!is_scalar($v)) {
        $mal("valor inválido en $etiqueta");
    }
    switch ($tipo) {
        case 'T':
            return invTexto($v, true);
        case 'L':
            $t = trim(preg_replace(["/\r\n?/", '/[^\S\n]+/u'], ["\n", ' '], (string) $v));
            return $t === '' ? null : $t;
        case 'E':
        case 'N':
            $v = str_replace(',', '.', (string) $v);
            if (!is_numeric($v) || ($tipo === 'E' && (float) $v != floor((float) $v))) {
                $mal("ingrese un número" . ($tipo === 'E' ? ' entero' : '') . " en $etiqueta");
            }
            [$min, $max] = $def[2];
            if ((float) $v < $min || (float) $v > $max) {
                $mal("$etiqueta debe estar entre $min y $max");
            }
            return $tipo === 'E' ? (int) $v : (float) $v;
        case 'F':
            return invFecha($v, $etiqueta);
        case 'H':
            return preg_match('/^([01]\d|2[0-3]):[0-5]\d(:\d\d)?$/', (string) $v) ? substr((string) $v, 0, 5) : $mal("hora inválida en $etiqueta");
        case 'B':
            return in_array($v, [true, 't', 'true', 1, '1'], true) ? true : (in_array($v, [false, 'f', 'false', 0, '0'], true) ? false : $mal("valor inválido en $etiqueta"));
        case 'O':
            return in_array($v, $def[2], true) ? $v : $mal("opción inválida en $etiqueta");
        case 'I':
            return invId($v, $etiqueta);
    }
    throw new LogicException("Tipo desconocido: $tipo");
}

function aphFila(object $f, string $tabla, string $prefijo = ''): array
{
    $fila = [];
    foreach (APH_CAMPOS[$tabla] as $c => $def) {
        $fila[$c] = aphValor(prop($f, $c), $def, $prefijo);
    }
    return $fila;
}

/** La fila no tiene ningún dato en los campos indicados (null = en ninguno) */
function aphVacia(?array $fila, ?array $campos = null): bool
{
    return !array_filter($fila === null ? [] : ($campos === null ? $fila : array_intersect_key($fila, array_flip($campos))), fn($v) => $v !== null && $v !== false);
}

/** Puntajes del RTS (0 a 4 cada uno, total sobre 12). Null si falta algún dato. Tablas por validar por el área médica. */
function aphRts(?int $glasgow, ?int $tas, ?int $fr): array
{
    $ecg = $glasgow === null ? null : ($glasgow >= 13 ? 4 : ($glasgow >= 9 ? 3 : ($glasgow >= 6 ? 2 : ($glasgow >= 4 ? 1 : 0))));
    $t = $tas === null ? null : ($tas > 89 ? 4 : ($tas >= 76 ? 3 : ($tas >= 50 ? 2 : ($tas >= 1 ? 1 : 0))));
    $f = $fr === null ? null : ($fr > 29 ? 3 : ($fr >= 10 ? 4 : ($fr >= 6 ? 2 : ($fr >= 1 ? 1 : 0))));
    return ['rts_ecg' => $ecg, 'rts_tas' => $t, 'rts_fr' => $f, 'rts_total' => $ecg === null || $t === null || $f === null ? null : $ecg + $t + $f];
}

/** Toma de signos con sus totales calculados */
function aphSignos(array $s, string $n): array
{
    if ($s['signo_tas'] !== null && $s['signo_tad'] !== null && $s['signo_tad'] >= $s['signo_tas'] && $s['signo_tas'] > 0) {
        throw new ValidacionException("$n: la tensión diastólica debe ser menor que la sistólica");
    }
    $g = [$s['glasgow_ocular'], $s['glasgow_verbal'], $s['glasgow_motor']];
    $total = in_array(null, $g, true) ? null : array_sum($g);
    return $s + ['glasgow_total' => $total] + aphRts($total, $s['signo_tas'], $s['signo_fr']);
}

/**
 * Valida y normaliza una hoja (un borrador puede estar incompleto). Devuelve ['cab', 'marcas' => [código => valor|null],
 * una lista por cada APH_LISTAS y una fila o null por cada APH_SECCIONES].
 */
function aphValidar(object $p, ?string $hoy = null): array
{
    $hoy ??= date('Y-m-d');
    $cab = aphFila($p, 'atencion');
    foreach (['despacho_fecha' => 'La fecha de despacho', 'atencion_fecha' => 'La fecha de atención', 'paciente_fecha_nacimiento' => 'La fecha de nacimiento'] as $c => $t) {
        if ($cab[$c] !== null && $cab[$c] > $hoy) {
            throw new ValidacionException("$t no puede ser futura");
        }
    }
    $cab['paciente_documento'] = aphDocumento($cab['paciente_tipo_documento'], $cab['paciente_documento'], 'Paciente');
    $unidad = $cab['paciente_edad_unidad'];
    if ($unidad === 'IGNORADO') {
        $cab['paciente_edad'] = null;
    } elseif ($unidad !== null && $cab['paciente_edad'] !== null && $cab['paciente_edad'] > APH_EDAD_TOPES[$unidad]) {
        throw new ValidacionException('La edad en ' . mb_strtolower($unidad) . ' no puede pasar de ' . APH_EDAD_TOPES[$unidad] . ': use la unidad siguiente');
    }
    if ($cab['km_salida'] !== null && $cab['km_llegada'] !== null && $cab['km_llegada'] < $cab['km_salida']) {
        throw new ValidacionException('El kilometraje de llegada no puede ser menor al de salida');
    }

    $marcas = [];
    foreach ((array) prop($p, 'marcas', []) as $codigo => $valor) {
        if ($valor !== false && $valor !== null) {
            $marcas[(string) $codigo] = $valor === true ? null : invTexto($valor);
        }
    }

    $d = ['cab' => $cab, 'marcas' => $marcas];
    foreach (APH_LISTAS as $lista => [$titulo, $campos]) {
        $d[$lista] = [];
        foreach (array_values((array) prop($p, $lista, [])) as $i => $f) {
            $n = "$titulo " . ($i + 1);
            $fila = aphFila((object) $f, $lista, $n);
            if (!aphVacia($fila, $campos)) {
                $d[$lista][] = $lista === 'signos' ? aphSignos($fila, $n) : $fila;
            }
        }
    }
    foreach (['equipo' => 'equipo_rol', 'firmas' => 'firma_rol'] as $lista => $c) {
        $roles = array_column($d[$lista], $c);
        if (in_array(null, $roles, true) || count($roles) !== count(array_unique($roles))) {
            throw new ValidacionException(APH_LISTAS[$lista][0] . ': cada cargo o rol va una sola vez');
        }
    }
    foreach ($d['diagnosticos'] as $i => $f) {
        if ($f['fk_cie_id'] === null && $f['diagnostico_descripcion'] === null) {
            throw new ValidacionException('Diagnóstico ' . ($i + 1) . ': descríbalo o elija el código CIE-10');
        }
    }
    foreach ($d['medicacion'] as $i => $f) {
        if ($f['medicacion_nombre'] === null) {
            throw new ValidacionException('Medicación ' . ($i + 1) . ': ingrese el nombre');
        }
    }
    foreach ($d['lesiones'] as $i => $f) {
        if (in_array(null, $f, true)) {
            throw new ValidacionException('Lesión ' . ($i + 1) . ': indique el tipo y márquela sobre la figura');
        }
    }
    $vistos = [];
    foreach ($d['insumos'] as $i => $f) {
        $n = 'Descargo ' . ($i + 1);
        if ($f['fk_producto_id'] === null && $f['insumo_nombre'] === null) {
            throw new ValidacionException("$n: elija el producto o escriba el nombre");
        }
        if ($f['insumo_cantidad'] === null) {
            throw new ValidacionException("$n: ingrese la cantidad consumida");
        }
        $clave = $f['fk_producto_id'] === null ? null : "{$f['fk_producto_id']}|{$f['fk_lote_id']}";
        if ($clave !== null && isset($vistos[$clave])) {
            throw new ValidacionException("$n: el producto ya está en la lista; sume las cantidades");
        }
        $vistos[$clave ?? "libre$i"] = true;
    }
    foreach (APH_SECCIONES as $s => $letra) {
        $f = prop($p, $s);
        $d[$s] = is_object($f) || is_array($f) ? aphFila((object) $f, $s, "Sección $letra") : null;
    }
    if ($d['acompanante']) {
        $d['acompanante']['aco_documento'] = aphDocumento($d['acompanante']['aco_tipo_documento'], $d['acompanante']['aco_documento'], 'Acompañante');
    }
    return $d;
}

/** Documento según su tipo: cédula válida; pasaporte y carnet sin dígito verificador; vacío si no tiene identificación */
function aphDocumento(?string $tipo, ?string $numero, string $quien): ?string
{
    if ($tipo === null && $numero !== null) {
        throw new ValidacionException("$quien: seleccione el tipo de documento");
    }
    if ($tipo === 'SIN IDENTIFICACION') {
        if ($numero !== null) {
            throw new ValidacionException("$quien: sin identificación no lleva número; si el del papel no es válido, escríbalo en la aclaración de transcripción");
        }
        return null;
    }
    if ($numero === null) {
        return null;
    }
    if ($tipo === 'CARNET DE REFUGIADO') {
        $n = idLimpiar($numero);
        return preg_match('/^[A-Z0-9]{5,20}$/', $n) ? $n : throw new ValidacionException("$quien: número de carnet inválido");
    }
    return idValidar($numero, $tipo, $quien, false, [$tipo]) ?: null;
}

/** Minutos entre dos horas contando el cambio de día (22:50 -> 00:10 = 80) */
function aphMinutos(string $desde, string $hasta): int
{
    $m = fn(string $h) => (int) substr($h, 0, 2) * 60 + (int) substr($h, 3, 2);
    return ($m($hasta) - $m($desde) + 1440) % 1440;
}

/** Incoherencias del papel: avisan y piden la aclaración de transcripción para cerrar. $opciones: catálogo (código => fila) */
function aphAvisos(array $d, array $opciones): array
{
    $c = $d['cab'];
    $tiene = fn(string ...$cods) => (bool) array_intersect($cods, array_keys($d['marcas']));
    $etiqueta = fn(string $cod) => $opciones[$cod]['opcion_etiqueta'] ?? $cod;
    $deSeccion = fn(string $s) => array_filter(array_keys($d['marcas']), fn($m) => ($opciones[$m]['opcion_seccion'] ?? '') === $s);
    $firma = fn(string $rol) => array_values(array_filter($d['firmas'], fn($f) => $f['firma_rol'] === $rol))[0] ?? null;
    $a = [];
    $grupos = [];
    foreach ($d['marcas'] as $cod => $valor) {
        $o = $opciones[$cod] ?? null;
        if ($o && $o['opcion_exclusiva']) {
            $grupos[$o['opcion_grupo'] . '|' . $o['opcion_exclusiva']][] = $etiqueta($cod);
        }
        if ($o && $o['opcion_tipo_valor'] !== 'NINGUNO' && $valor === null) {
            $a[] = "{$o['opcion_etiqueta']}: falta el dato (" . ($o['opcion_unidad'] ?? 'valor') . ')';
        }
    }
    foreach ($grupos as $g) {
        if (count($g) > 1) {
            $a[] = 'Solo corresponde una opción: ' . implode(' / ', $g);
        }
    }
    if ($tiene('EF_SIN_PATOLOGIA') && count($deSeccion('E')) > 1) {
        $a[] = 'Examen físico: "sin patología aparente" junto con otras zonas marcadas';
    }
    if ($tiene('SEGURO_NINGUNO') && $tiene('ISSFA', 'ISSPOL', 'IESS', 'SEGURO_PRIVADO')) {
        $a[] = 'Seguro: "ninguno" junto con otro seguro';
    }
    if (($deSeccion('H') || $d['lesiones']) && !$tiene('TRAUMA')) {
        $a[] = 'La sección H (trauma) tiene datos y el tipo de emergencia no es trauma';
    }
    if ($d['obstetricia'] && !$tiene('OBSTETRICO')) {
        $a[] = 'La sección I (gineco-obstétrica) tiene datos y el tipo de emergencia no es obstétrico';
    }
    if ($d['obstetricia'] && $c['paciente_sexo'] === 'HOMBRE' && !$c['fk_atencion_madre_id']) {
        $a[] = 'La sección I (gineco-obstétrica) tiene datos y el sexo es hombre';
    }
    if ($tiene('AT_ASIENTO_DELANTERO', 'AT_ASIENTO_TRASERO') && !$tiene('AT_PASAJERO')) {
        $a[] = 'El asiento solo aplica a una víctima pasajero';
    }
    foreach ($d['signos'] as $i => $s) {
        $extremos = [];
        foreach (['signo_fc' => ['FC', 30, 220], 'signo_temperatura' => ['temperatura', 32, 42], 'signo_tas' => ['TAS', 60, 250], 'signo_fr' => ['FR', 6, 60], 'signo_spo2' => ['SpO2', 70, 100], 'signo_glucosa' => ['glucosa', 40, 500]] as $k => [$t, $min, $max]) {
            if ($s[$k] !== null && ($s[$k] < $min || $s[$k] > $max)) {
                $extremos[] = "$t {$s[$k]}";
            }
        }
        if ($extremos && !$d['pcr']) {
            $a[] = 'Constantes vitales ' . ($i + 1) . ': valores extremos (' . implode(', ', $extremos) . '); confirme que así consta en el papel';
        }
    }
    foreach ($d['insumos'] as $f) {
        if ($f['fk_producto_id'] === null) {
            $a[] = "Descargo: {$f['insumo_nombre']} no está en el catálogo de productos y no se descontará del inventario";
        }
    }
    // Tiempos
    $momento = fn(string $x) => $c["{$x}_fecha"] !== null && $c["{$x}_hora"] !== null ? "{$c["{$x}_fecha"]} {$c["{$x}_hora"]}" : null;
    if ($momento('despacho') && $momento('atencion') && $momento('atencion') < $momento('despacho')) {
        $a[] = 'La atención es anterior al despacho';
    }
    $previa = $c['atencion_hora'];
    foreach (['destino_hora_llegada' => 'llegada al establecimiento', 'hora_en_base' => 'hora en base'] as $k => $t) {
        if ($previa !== null && $c[$k] !== null && aphMinutos($previa, $c[$k]) > 720) {
            $a[] = "Los tiempos no cuadran: revise la $t";
        }
        $previa = $c[$k] ?? $previa;
    }
    // Destino y exoneración
    if ($c['destino_atendido_lugar'] && $c['destino_trasladado']) {
        $a[] = 'Destino: "atendido en el lugar" y "trasladado" a la vez';
    }
    if ($c['destino_trasladado']) {
        $falta = array_keys(array_filter(['el establecimiento' => $c['fk_establecimiento_id'] === null && ($c['destino_establecimiento'] ?? null) === null,
            'la hora de llegada' => $c['destino_hora_llegada'] === null, 'quién recibe' => aphVacia($firma('RECIBE PACIENTE'), ['firma_apellidos', 'firma_nombres'])]));
        if ($falta) {
            $a[] = 'Trasladado: falta ' . implode(', ', $falta);
        }
    } elseif ($c['destino_amerita_traslado'] && !$c['rehusa_traslado'] && $c['observaciones'] === null) {
        $a[] = 'Amerita traslado y no fue trasladado: marque que rehúsa el traslado o explíquelo en observaciones';
    }
    if (($c['rehusa_atencion'] || $c['rehusa_traslado'] || $c['rehusa_tratamiento']) && aphVacia($firma('EXONERA'), ['firma_apellidos', 'firma_nombres'])) {
        $a[] = 'Exoneración: faltan los datos de quien firma';
    }
    return $a;
}

/** Lo que falta para cerrar la hoja (vacío = se puede cerrar) */
function aphFaltantes(array $d, bool $archivo, array $avisos): array
{
    $c = $d['cab'];
    $f = [];
    $si = function (bool $falta, string $texto) use (&$f): void {
        if ($falta) {
            $f[] = $texto;
        }
    };
    $si($c['atencion_formulario'] === null && array_key_exists('SPPAT', $d['marcas']), 'el número de formulario impreso en el papel (lo pide el SPPAT)');
    $si($c['fk_vehiculo_id'] === null, 'la ambulancia');
    $si(!array_intersect(['TRAUMA', 'OBSTETRICO', 'CLINICA', 'SALUD_MENTAL'], array_keys($d['marcas'])), 'el tipo de emergencia');
    $tipo = $c['paciente_tipo_documento'];
    $si($tipo === null, 'el tipo de documento del paciente');
    if ($tipo !== null && $tipo !== 'SIN IDENTIFICACION') {
        $si($c['paciente_documento'] === null, 'el número de documento del paciente');
        $si($c['paciente_primer_apellido'] === null || $c['paciente_primer_nombre'] === null, 'el apellido y el nombre del paciente');
    }
    $si($c['paciente_sexo'] === null, 'el sexo del paciente');
    $si($c['paciente_edad_unidad'] === null || ($c['paciente_edad_unidad'] !== 'IGNORADO' && $c['paciente_edad'] === null), 'la edad y su condición (o ignorado)');
    $si($c['despacho_fecha'] === null || $c['despacho_hora'] === null, 'la fecha y hora de despacho');
    $si($c['atencion_fecha'] === null || $c['atencion_hora'] === null, 'la fecha y hora de atención');
    if (!$c['rehusa_atencion']) {
        $si(!$d['signos'], 'al menos una toma de constantes vitales');
        $si(!$d['diagnosticos'], 'el diagnóstico presuntivo');
    }
    $si(!array_filter($d['equipo'], fn($e) => str_starts_with($e['equipo_rol'], 'PROFESIONAL')), 'el profesional de salud que atendió');
    $si(!$c['destino_atendido_lugar'] && !$c['destino_trasladado'] && !$c['rehusa_atencion'] && !$c['rehusa_traslado'], 'el destino del paciente');
    $si(!$archivo, 'el escaneado de la hoja firmada');
    $si($avisos && $c['transcripcion_aclaracion'] === null, 'la aclaración de transcripción (hay avisos)');
    return $f;
}

/** 'PARTE · Paciente 2': la hoja no tiene número propio */
function aphReferencia(array $a): string
{
    return "{$a['parte_numero']}-P{$a['atencion_orden']}";
}

function aphPaciente(array $a): string
{
    return implode(' ', array_filter([$a['paciente_primer_apellido'], $a['paciente_segundo_apellido'], $a['paciente_primer_nombre'], $a['paciente_segundo_nombre']])) ?: 'NN';
}

// ---- Base de datos ---------------------------------------------------------------------------------------------------

/** Casilleros del formato: código => fila */
function aphOpciones(Database $db): array
{
    return array_column(invFilas($db, "SELECT * FROM aph.tb_opciones ORDER BY opcion_seccion, opcion_id"), null, 'opcion_codigo');
}

function aphInsertar(Database $db, string $tabla, array $fila, ?string $clave = null): ?int
{
    $cols = array_keys($fila);
    $r = invFilas($db, "INSERT INTO aph.$tabla (" . implode(', ', $cols) . ') VALUES (:' . implode(', :', $cols) . ')' . ($clave ? " RETURNING $clave" : ''),
        array_combine(array_map(fn($c) => ":$c", $cols), array_values($fila)));
    return $clave ? (int) $r[0][$clave] : null;
}

function aphAcceso(Database $db, int $id, int $usuario, string $accion): void
{
    aphInsertar($db, 'tb_atencion_accesos', ['fk_atencion_id' => $id, 'fk_usuario_id' => $usuario, 'acceso_accion' => $accion]);
}

/** ¿Puede ver la hoja? Todas con APH_ATENCION_VER_TODAS o SUPERVISAR; si no, las que transcribió o en las que atendió */
function aphPuedeVer(array $a, array $permisos, int $usuario, ?int $personal): bool
{
    return array_intersect(['APH_ATENCION_VER_TODAS', 'APH_ATENCION_SUPERVISAR'], $permisos) || (int) $a['fk_usuario_id'] === $usuario
        || ($personal && in_array($personal, array_map('intval', array_column($a['equipo'], 'fk_personal_id')), true));
}

/** Puede completar, subir el escaneado o cerrar un borrador: quien lo transcribe o un supervisor */
function aphPuedeEditar(array $a, array $permisos, int $usuario): bool
{
    return $a['atencion_estado'] === 'BORRADOR' && (in_array('APH_ATENCION_SUPERVISAR', $permisos, true)
        || (in_array('APH_ATENCION_REGISTRAR', $permisos, true) && (int) $a['fk_usuario_id'] === $usuario));
}

/** Hojas del año (y mes) que el usuario puede ver; sin diagnóstico: el listado no lo muestra junto al nombre */
function aphListar(Database $db, int $anio, ?int $mes, array $permisos, int $usuario, ?int $personal, ?int $parte = null): array
{
    $todas = (bool) array_intersect(['APH_ATENCION_VER_TODAS', 'APH_ATENCION_SUPERVISAR'], $permisos);
    $params = $parte ? [':parte' => $parte] : [':a' => sprintf('%d-%02d-01', $anio, $mes ?? 1), ':b' => $mes ? date('Y-m-d', strtotime(sprintf('%d-%02d-01 +1 month', $anio, $mes))) : ($anio + 1) . '-01-01'];
    return invFilas($db, "SELECT a.atencion_id, a.atencion_orden, a.atencion_formulario, a.atencion_estado, COALESCE(a.atencion_fecha, p.parte_fecha)::text AS fecha, to_char(a.atencion_hora, 'HH24:MI') AS hora, a.fk_parte_id, p.parte_numero, p.parte_estado,
               COALESCE(NULLIF(concat_ws(' ', a.paciente_primer_apellido, a.paciente_segundo_apellido, a.paciente_primer_nombre, a.paciente_segundo_nombre), ''), 'NN') AS paciente,
               COALESCE(NULLIF(v.vehiculo_sigla, ''), v.vehiculo_placa) AS ambulancia, e.estacion_nombre, a.atencion_archivo IS NOT NULL AS tiene_archivo, d.documento_estado AS inventario_estado, d.documento_codigo AS inventario_codigo,
               EXISTS (SELECT 1 FROM aph.tb_atencion_marcas m JOIN aph.tb_opciones o ON o.opcion_id = m.fk_opcion_id WHERE m.fk_atencion_id = a.atencion_id AND o.opcion_codigo = 'SPPAT') AS sppat,
               EXISTS (SELECT 1 FROM aph.tb_atencion_insumos i WHERE i.fk_atencion_id = a.atencion_id AND i.fk_producto_id IS NOT NULL) AS tiene_insumos,
               concat_ws(' ', pe.persona_apellidos, pe.persona_nombres) AS transcribe
          FROM aph.tb_atenciones a JOIN operaciones.tb_partes p ON p.parte_id = a.fk_parte_id
          LEFT JOIN administrativo.tb_vehiculos v ON v.vehiculo_id = a.fk_vehiculo_id LEFT JOIN operaciones.tb_estaciones e ON e.estacion_id = a.fk_estacion_id
          LEFT JOIN inventario.tb_documentos d ON d.documento_id = a.fk_documento_inventario_id
          LEFT JOIN admin.tb_usuarios u ON u.usuario_id = a.fk_usuario_id LEFT JOIN resources.tb_personas pe ON pe.persona_id = u.fk_persona_id
         WHERE " . ($parte ? 'a.fk_parte_id = :parte' : 'COALESCE(a.atencion_fecha, p.parte_fecha) >= CAST(:a AS date) AND COALESCE(a.atencion_fecha, p.parte_fecha) < CAST(:b AS date)')
        . ($todas ? '' : ' AND (a.fk_usuario_id = :u OR EXISTS (SELECT 1 FROM aph.tb_atencion_equipo q WHERE q.fk_atencion_id = a.atencion_id AND q.fk_personal_id = :pe))')
        . ' ORDER BY fecha DESC, a.fk_parte_id DESC, a.atencion_orden', $params + ($todas ? [] : [':u' => $usuario, ':pe' => $personal]));
}

/** Convierte lo que devuelve PDO (textos, horas con segundos) al formato del formulario */
function aphLeerFila(array $f, string $tabla): array
{
    foreach (APH_CAMPOS[$tabla] as $c => [$tipo]) {
        if (($f[$c] ?? null) !== null) {
            $f[$c] = match ($tipo) { 'H' => substr($f[$c], 0, 5), 'N' => (float) $f[$c], 'E', 'I' => (int) $f[$c], 'B' => in_array($f[$c], [true, 't', 1, '1'], true), default => $f[$c] };
        }
    }
    return $f;
}

/** Hoja completa (null si no existe) */
function aphObtener(Database $db, int $id): ?array
{
    $a = invFilas($db, "SELECT a.*, p.parte_numero, p.parte_tipo, p.parte_estado, p.parte_fecha::text AS parte_fecha, d.documento_codigo AS inventario_codigo, d.documento_estado AS inventario_estado,
               COALESCE(NULLIF(v.vehiculo_sigla, ''), v.vehiculo_placa) AS vehiculo_nombre, concat_ws(' ', pe.persona_apellidos, pe.persona_nombres) AS transcribe, concat_ws(' ', pc.persona_apellidos, pc.persona_nombres) AS cierra
          FROM aph.tb_atenciones a JOIN operaciones.tb_partes p ON p.parte_id = a.fk_parte_id
          LEFT JOIN inventario.tb_documentos d ON d.documento_id = a.fk_documento_inventario_id LEFT JOIN administrativo.tb_vehiculos v ON v.vehiculo_id = a.fk_vehiculo_id
          LEFT JOIN admin.tb_usuarios u ON u.usuario_id = a.fk_usuario_id LEFT JOIN resources.tb_personas pe ON pe.persona_id = u.fk_persona_id
          LEFT JOIN admin.tb_usuarios uc ON uc.usuario_id = a.fk_usuario_cierra LEFT JOIN resources.tb_personas pc ON pc.persona_id = uc.fk_persona_id
         WHERE a.atencion_id = :id", [':id' => $id])[0] ?? null;
    if (!$a) {
        return null;
    }
    $a = aphLeerFila($a, 'atencion');
    $a['marcas'] = [];
    foreach (invFilas($db, 'SELECT o.opcion_codigo, m.marca_valor FROM aph.tb_atencion_marcas m JOIN aph.tb_opciones o ON o.opcion_id = m.fk_opcion_id WHERE m.fk_atencion_id = :id ORDER BY o.opcion_id', [':id' => $id]) as $m) {
        $a['marcas'][$m['opcion_codigo']] = $m['marca_valor'] ?? true;
    }
    foreach (array_keys(APH_LISTAS) as $lista) {
        $extra = $lista === 'insumos' ? ', (SELECT l.lote_codigo FROM inventario.tb_lotes l WHERE l.lote_id = t.fk_lote_id) AS lote_codigo' : '';
        $a[$lista] = array_map(fn($f) => aphLeerFila($f, $lista), invFilas($db, "SELECT t.*$extra FROM aph.tb_atencion_$lista t WHERE t.fk_atencion_id = :id ORDER BY 1", [':id' => $id]));
    }
    foreach (array_keys(APH_SECCIONES) as $s) {
        $f = invFilas($db, "SELECT * FROM aph.tb_atencion_$s WHERE fk_atencion_id = :id", [':id' => $id])[0] ?? null;
        $a[$s] = $f ? aphLeerFila($f, $s) : null;
    }
    $a['notas'] = invFilas($db, "SELECT n.nota_texto, to_char(n.nota_registro, 'YYYY-MM-DD HH24:MI') AS nota_registro, concat_ws(' ', pe.persona_apellidos, pe.persona_nombres) AS usuario
          FROM aph.tb_atencion_notas n JOIN admin.tb_usuarios u ON u.usuario_id = n.fk_usuario_id LEFT JOIN resources.tb_personas pe ON pe.persona_id = u.fk_persona_id WHERE n.fk_atencion_id = :id ORDER BY n.nota_id", [':id' => $id]);
    return $a;
}

function aphAccesos(Database $db, int $id): array
{
    return invFilas($db, "SELECT c.acceso_accion, to_char(c.acceso_registro, 'YYYY-MM-DD HH24:MI') AS acceso_registro, concat_ws(' ', pe.persona_apellidos, pe.persona_nombres) AS usuario
          FROM aph.tb_atencion_accesos c JOIN admin.tb_usuarios u ON u.usuario_id = c.fk_usuario_id LEFT JOIN resources.tb_personas pe ON pe.persona_id = u.fk_persona_id
         WHERE c.fk_atencion_id = :id ORDER BY c.acceso_id DESC LIMIT 200", [':id' => $id]);
}

/** Listas del formulario en una sola consulta: quien transcribe no necesita privilegios de otros módulos */
function aphCatalogos(Database $db): array
{
    return [
        'opciones' => array_values(array_filter(aphOpciones($db), fn($o) => $o['opcion_estado'] === 'ACTIVO')),
        'ambulancias' => invFilas($db, "SELECT m.*, COALESCE(NULLIF(v.vehiculo_sigla, ''), v.vehiculo_placa) AS vehiculo_nombre, v.vehiculo_placa, e.estacion_nombre,
                (SELECT b.bodega_id FROM inventario.tb_bodegas b WHERE b.fk_vehiculo_id = v.vehiculo_id AND b.bodega_estado = 'ACTIVO') AS bodega_id
            FROM aph.tb_ambulancias m JOIN administrativo.tb_vehiculos v ON v.vehiculo_id = m.fk_vehiculo_id LEFT JOIN operaciones.tb_estaciones e ON e.estacion_id = v.fk_estacion_id ORDER BY 7"),
        'establecimientos' => invFilas($db, 'SELECT * FROM aph.tb_establecimientos ORDER BY establecimiento_nombre'),
        'personal' => invFilas($db, 'SELECT personal_id, persona_apellidos, persona_nombres, puesto_nombre FROM tthh.vw_personal_en_funciones ORDER BY 2, 3'),
        'productos' => invFilas($db, "SELECT producto_id, producto_codigo, producto_nombre, producto_presentacion, producto_concentracion, producto_tipo, producto_controla_lote, producto_unidad
            FROM inventario.tb_productos WHERE producto_estado = 'ACTIVO' ORDER BY producto_nombre"),
        'lesiones' => APH_LESIONES,
    ];
}

/** Partes de los que puede nacer una hoja: completados y no anulados */
function aphPartes(Database $db, string $buscar = ''): array
{
    $params = $buscar === '' ? [] : [':q' => '%' . addcslashes($buscar, '%_\\') . '%'];
    return invFilas($db, "SELECT p.parte_id, p.parte_numero, p.parte_tipo, p.parte_fecha::text AS parte_fecha, to_char(p.parte_hora_aviso, 'HH24:MI') AS hora_aviso, p.parte_direccion, e.estacion_nombre,
               (SELECT count(*) FROM aph.tb_atenciones a WHERE a.fk_parte_id = p.parte_id AND a.atencion_estado <> 'ANULADA')::int AS hojas
          FROM operaciones.tb_partes p LEFT JOIN operaciones.tb_estaciones e ON e.estacion_id = p.fk_estacion_id
         WHERE p.parte_estado IN ('REGISTRADO', 'FINALIZADO')" . ($params ? " AND concat_ws(' ', p.parte_numero, p.parte_direccion) ILIKE :q" : '') . '
         ORDER BY p.parte_fecha DESC, p.parte_hora_aviso DESC, p.parte_id DESC LIMIT 100', $params);
}

/** Parte válido como origen; lanza ValidacionException si no lo es */
function aphParte(Database $db, int $id, string $bloqueo = ''): array
{
    $p = invFilas($db, "SELECT p.parte_id, p.parte_numero, p.parte_estado, p.parte_tipo, p.parte_fecha::text AS parte_fecha, to_char(p.parte_hora_aviso, 'HH24:MI') AS hora_aviso, p.parte_direccion, p.parte_latitud, p.parte_longitud,
               p.fk_personal_despacho_id FROM operaciones.tb_partes p WHERE p.parte_id = :id $bloqueo", [':id' => $id])[0]
        ?? throw new ValidacionException('El parte no existe');
    if (!in_array($p['parte_estado'], ['REGISTRADO', 'FINALIZADO'], true)) {
        throw new ValidacionException($p['parte_estado'] === 'ANULADO' ? 'El parte está anulado' : 'El parte aún está pendiente: complételo antes de registrar la hoja 002');
    }
    return $p;
}

/** Datos del parte que se proponen en una hoja nueva, y las personas ya registradas en él (o en su hoja de ruta) */
function aphDesdeParte(Database $db, int $id): array
{
    $p = aphParte($db, $id);
    $f = 'HH24:MI';
    $unidades = invFilas($db, "SELECT d.fk_vehiculo_id, d.parte_vehiculo_km_salida AS km_salida, d.parte_vehiculo_km_retorno AS km_llegada, COALESCE(d.parte_vehiculo_hora_despacho, d.parte_vehiculo_hora_salida)::date::text AS despacho_fecha,
               to_char(COALESCE(d.parte_vehiculo_hora_despacho, d.parte_vehiculo_hora_salida), '$f') AS despacho_hora, d.parte_vehiculo_hora_arribo::date::text AS atencion_fecha, to_char(d.parte_vehiculo_hora_arribo, '$f') AS atencion_hora
          FROM operaciones.tb_partes_vehiculos d JOIN aph.tb_ambulancias m ON m.fk_vehiculo_id = d.fk_vehiculo_id WHERE d.fk_parte_id = :id ORDER BY d.parte_vehiculo_id", [':id' => $id]);
    $unidades = invNumeros($unidades, 'km_salida', 'km_llegada');
    $gente = invFilas($db, "SELECT d.fk_personal_id, d.parte_personal_rol, pe.persona_apellidos, pe.persona_nombres FROM operaciones.tb_partes_personal d JOIN tthh.tb_personal t ON t.personal_id = d.fk_personal_id
          JOIN resources.tb_personas pe ON pe.persona_id = t.fk_persona_id WHERE d.fk_parte_id = :id AND d.parte_personal_rol = 'PERSONAL DE APH' ORDER BY d.parte_personal_id LIMIT 3", [':id' => $id]);
    $equipo = array_map(fn($g, $i) => ['equipo_rol' => 'PROFESIONAL ' . ($i + 1), 'fk_personal_id' => $g['fk_personal_id'], 'equipo_apellidos' => $g['persona_apellidos'], 'equipo_nombres' => $g['persona_nombres']], $gente, array_keys($gente));
    if ($p['fk_personal_despacho_id']) {
        $g = invFilas($db, 'SELECT pe.persona_apellidos, pe.persona_nombres FROM tthh.tb_personal t JOIN resources.tb_personas pe ON pe.persona_id = t.fk_persona_id WHERE t.personal_id = :id', [':id' => $p['fk_personal_despacho_id']])[0] ?? null;
        if ($g) {
            $equipo[] = ['equipo_rol' => 'RADIO DESPACHADOR', 'fk_personal_id' => $p['fk_personal_despacho_id'], 'equipo_apellidos' => $g['persona_apellidos'], 'equipo_nombres' => $g['persona_nombres']];
        }
    }
    $personas = invFilas($db, "SELECT parte_victima_nombres AS nombre, parte_victima_identificacion AS documento, parte_victima_edad::int AS edad, parte_victima_sexo AS sexo FROM operaciones.tb_partes_victimas WHERE fk_parte_id = :a
          UNION ALL SELECT parte_fallecido_nombres, parte_fallecido_identificacion, parte_fallecido_edad::int, parte_fallecido_sexo FROM operaciones.tb_partes_fallecidos WHERE fk_parte_id = :b
          UNION ALL SELECT concat_ws(' ', x.aph_hojaruta_paciente_apellidos, x.aph_hojaruta_paciente_nombres), x.aph_hojaruta_paciente_cedula, CASE WHEN x.aph_hojaruta_paciente_edad ~ '^[0-9]{1,3}$' THEN x.aph_hojaruta_paciente_edad::int END, x.aph_hojaruta_paciente_sexo
               FROM subjefatura.tb_aph_hojaruta_pacientes x JOIN subjefatura.tb_aph_hojaruta h ON h.aph_hojaruta_id = x.fk_aph_hojaruta_id WHERE h.fk_parte_id = :c", [':a' => $id, ':b' => $id, ':c' => $id]);
    $u = $unidades[0] ?? [];
    return ['fk_parte_id' => $p['parte_id'], 'parte_numero' => $p['parte_numero'], 'parte_estado' => $p['parte_estado'], 'evento_direccion' => $p['parte_direccion'],
        'evento_latitud' => $p['parte_latitud'] === null ? null : (float) $p['parte_latitud'], 'evento_longitud' => $p['parte_longitud'] === null ? null : (float) $p['parte_longitud'],
        'equipo' => $equipo, 'unidades' => $unidades, 'personas' => array_values(array_filter($personas, fn($x) => trim((string) $x['nombre']) !== '' || $x['documento']))]
        + array_filter($u, fn($v) => $v !== null) + ['despacho_fecha' => $p['parte_fecha'], 'despacho_hora' => $p['hora_aviso'], 'atencion_fecha' => $p['parte_fecha']];
}

/** Ids del catálogo citados en la hoja: existen y se copian sus nombres. Devuelve las columnas de la sección A y del destino. */
function aphCompletar(Database $db, array &$d, int $parte, string $entidad): array
{
    $cab = ['atencion_entidad' => $entidad, 'fk_estacion_id' => null, 'atencion_base' => null, 'atencion_unicodigo' => null, 'atencion_ambulancia' => null, 'atencion_tipologia' => null, 'atencion_zona' => null, 'destino_establecimiento' => null];
    if ($d['cab']['fk_vehiculo_id']) {
        $v = invFilas($db, "SELECT m.*, v.fk_estacion_id, e.estacion_nombre, COALESCE(NULLIF(v.vehiculo_sigla, ''), v.vehiculo_placa) AS nombre,
                   EXISTS (SELECT 1 FROM operaciones.tb_partes_vehiculos x WHERE x.fk_parte_id = :p AND x.fk_vehiculo_id = v.vehiculo_id) AS en_parte
              FROM aph.tb_ambulancias m JOIN administrativo.tb_vehiculos v ON v.vehiculo_id = m.fk_vehiculo_id LEFT JOIN operaciones.tb_estaciones e ON e.estacion_id = v.fk_estacion_id
             WHERE m.fk_vehiculo_id = :v", [':p' => $parte, ':v' => $d['cab']['fk_vehiculo_id']])[0] ?? throw new ValidacionException('La unidad no está registrada como ambulancia (Ambulancias y establecimientos)');
        if (!$v['en_parte']) {
            throw new ValidacionException("La ambulancia {$v['nombre']} no está en el parte: agréguela primero al parte");
        }
        $cab = ['fk_estacion_id' => $v['fk_estacion_id'], 'atencion_base' => $v['estacion_nombre'], 'atencion_unicodigo' => $v['ambulancia_unicodigo'],
            'atencion_ambulancia' => $v['ambulancia_numero'] ?? $v['nombre'], 'atencion_tipologia' => $v['ambulancia_tipologia'], 'atencion_zona' => $v['ambulancia_zona']] + $cab;
    }
    if ($d['cab']['fk_establecimiento_id']) {
        $cab['destino_establecimiento'] = invFilas($db, 'SELECT establecimiento_nombre AS n FROM aph.tb_establecimientos WHERE establecimiento_id = :e', [':e' => $d['cab']['fk_establecimiento_id']])[0]['n']
            ?? throw new ValidacionException('El establecimiento de salud no existe');
    }
    if ($d['cab']['fk_atencion_madre_id']
        && (int) (invFilas($db, 'SELECT fk_parte_id AS p FROM aph.tb_atenciones WHERE atencion_id = :m', [':m' => $d['cab']['fk_atencion_madre_id']])[0]['p'] ?? 0) !== $parte) {
        throw new ValidacionException('La hoja de la madre debe ser del mismo parte');
    }
    foreach ($d['diagnosticos'] as $i => &$f) {
        $f['diagnostico_cie'] = null;
        if ($f['fk_cie_id']) {
            $c = invFilas($db, 'SELECT cie_codigo, cie_descripcion FROM resources.cie WHERE cie_id = :c', [':c' => $f['fk_cie_id']])[0] ?? throw new ValidacionException('Diagnóstico ' . ($i + 1) . ': el código CIE-10 no existe');
            $f['diagnostico_cie'] = $c['cie_codigo'];
            $f['diagnostico_descripcion'] ??= $c['cie_descripcion'];
        }
    }
    unset($f);
    foreach ($d['equipo'] as $i => &$f) {
        if ($f['fk_personal_id']) {
            $g = invFilas($db, 'SELECT pe.persona_apellidos, pe.persona_nombres FROM tthh.tb_personal t JOIN resources.tb_personas pe ON pe.persona_id = t.fk_persona_id WHERE t.personal_id = :id', [':id' => $f['fk_personal_id']])[0]
                ?? throw new ValidacionException("Equipo: el funcionario de {$f['equipo_rol']} no existe");
            $f['equipo_apellidos'] = $g['persona_apellidos'];
            $f['equipo_nombres'] = $g['persona_nombres'];
        }
    }
    unset($f);
    foreach ($d['insumos'] as $i => &$f) {
        if (!$f['fk_producto_id']) {
            $f['fk_lote_id'] = null;
            continue;
        }
        $x = invFilas($db, 'SELECT p.producto_nombre, p.producto_presentacion, p.producto_concentracion, p.producto_controla_lote, EXISTS (SELECT 1 FROM inventario.tb_lotes l WHERE l.lote_id = :l AND l.fk_producto_id = p.producto_id) AS lote_ok
              FROM inventario.tb_productos p WHERE p.producto_id = :p', [':p' => $f['fk_producto_id'], ':l' => $f['fk_lote_id']])[0] ?? throw new ValidacionException('Descargo ' . ($i + 1) . ': el producto no existe');
        if (!$x['producto_controla_lote']) {
            $f['fk_lote_id'] = null;
        } elseif ($f['fk_lote_id'] && !$x['lote_ok']) {
            throw new ValidacionException('Descargo ' . ($i + 1) . ": el lote no es de {$x['producto_nombre']}");
        }
        $f['insumo_nombre'] = implode(' ', array_filter([$x['producto_nombre'], $x['producto_concentracion']]));
        $f['insumo_presentacion'] ??= $x['producto_presentacion'];
    }
    unset($f);
    return $cab;
}

/** Crea ($id null) o actualiza un borrador con todo su detalle. Dentro de una transacción. Devuelve su id. */
function aphGuardar(Database $db, ?int $id, int $parte, array $d, int $usuario, string $entidad): int
{
    $opciones = aphOpciones($db);
    foreach ($d['marcas'] as $cod => $valor) {
        $o = $opciones[$cod] ?? throw new ValidacionException("Casillero desconocido: $cod");
        if ($o['opcion_tipo_valor'] === 'NINGUNO') {
            $d['marcas'][$cod] = null;
        } elseif ($valor !== null && $o['opcion_tipo_valor'] !== 'TEXTO') {
            $d['marcas'][$cod] = (string) aphValor($valor, $o['opcion_tipo_valor'] === 'HORA' ? ['H', $o['opcion_etiqueta']] : ['N', $o['opcion_etiqueta'], [0, 100000]]);
        }
    }
    aphParte($db, $parte, 'FOR UPDATE'); // el orden del paciente se asigna con el parte bloqueado
    $cab = aphCompletar($db, $d, $parte, $entidad) + $d['cab'];
    if ($id === null) {
        $orden = (int) invFilas($db, 'SELECT COALESCE(MAX(atencion_orden), 0) + 1 AS n FROM aph.tb_atenciones WHERE fk_parte_id = :p', [':p' => $parte])[0]['n'];
        $id = aphInsertar($db, 'tb_atenciones', $cab + ['fk_parte_id' => $parte, 'atencion_orden' => $orden, 'fk_usuario_id' => $usuario], 'atencion_id');
    } else {
        invEjecutar($db, 'UPDATE aph.tb_atenciones SET ' . implode(', ', array_map(fn($c) => "$c = :$c", array_keys($cab))) . ', fk_usuario_actualiza = :u_, atencion_actualizado = now() WHERE atencion_id = :id_',
            array_combine(array_map(fn($c) => ":$c", array_keys($cab)), array_values($cab)) + [':u_' => $usuario, ':id_' => $id]);
        foreach (['marcas', ...array_keys(APH_LISTAS), ...array_keys(APH_SECCIONES)] as $t) {
            invEjecutar($db, "DELETE FROM aph.tb_atencion_$t WHERE fk_atencion_id = :id", [':id' => $id]);
        }
    }
    foreach ($d['marcas'] as $cod => $valor) {
        aphInsertar($db, 'tb_atencion_marcas', ['fk_atencion_id' => $id, 'fk_opcion_id' => $opciones[$cod]['opcion_id'], 'marca_valor' => $valor]);
    }
    foreach (array_keys(APH_LISTAS) as $lista) {
        foreach ($d[$lista] as $f) {
            if ($lista === 'firmas') {
                $f['firma_firmado'] ??= false;
            }
            aphInsertar($db, "tb_atencion_$lista", ['fk_atencion_id' => $id] + $f);
        }
    }
    foreach (array_keys(APH_SECCIONES) as $s) {
        if ($d[$s] !== null) {
            aphInsertar($db, "tb_atencion_$s", ['fk_atencion_id' => $id] + $d[$s]);
        }
    }
    return $id;
}

/** Avisos y faltantes de una hoja guardada: lo que ve quien transcribe antes de cerrar */
function aphRevision(Database $db, array $a): array
{
    $d = aphValidar(json_decode(json_encode($a)));
    $d['cab']['destino_establecimiento'] = $a['destino_establecimiento'];
    $avisos = aphAvisos($d, aphOpciones($db));
    $otra = $a['atencion_formulario'] === null ? null : (invFilas($db, "SELECT p.parte_numero, a.atencion_orden FROM aph.tb_atenciones a JOIN operaciones.tb_partes p ON p.parte_id = a.fk_parte_id
          WHERE upper(a.atencion_formulario) = upper(:f) AND a.atencion_id <> :id AND a.atencion_estado <> 'ANULADA' ORDER BY a.atencion_id LIMIT 1", [':f' => $a['atencion_formulario'], ':id' => $a['atencion_id']])[0] ?? null);
    if ($otra) {
        $avisos[] = "El formulario {$a['atencion_formulario']} ya está registrado en el parte {$otra['parte_numero']}, paciente {$otra['atencion_orden']}";
    }
    return ['avisos' => $avisos, 'faltantes' => aphFaltantes($d, docExiste($a['atencion_archivo']), $avisos)];
}

// ---- Inventario: un solo movimiento de consumo por hoja, desde la bodega de la ambulancia -------------------------------

/**
 * Reparte lo consumido entre los lotes disponibles, primero el que caduca antes. Lo que no alcanza queda sin lote (pendiente).
 * $lotes: [['lote_id', 'existencia_cantidad'], ...] ya ordenados. Devuelve [[lote|null, cantidad], ...].
 */
function aphRepartirLotes(float $cantidad, array $lotes): array
{
    $r = [];
    foreach ($lotes as $l) {
        $q = min($cantidad, (float) $l['existencia_cantidad']);
        if ($q > 0) {
            $r[] = [(int) $l['lote_id'], round($q, 3)];
            $cantidad = round($cantidad - $q, 3);
        }
    }
    if ($cantidad > 0) {
        $r[] = [null, $cantidad];
    }
    return $r;
}

/**
 * Descuenta la sección M. La hoja se cierra aunque no alcance el stock (el insumo ya se usó): el movimiento queda en BORRADOR para
 * que bodega lo regularice. Dentro de una transacción. Devuelve ['estado' => SIN INSUMOS|SIN BODEGA|PENDIENTE|DESCONTADO, 'msg', 'codigo'].
 */
function aphDescontar(Database $db, array $a, int $usuario, string $siglas): array
{
    $insumos = array_filter($a['insumos'], fn($f) => $f['fk_producto_id']);
    if (!$insumos) {
        return ['estado' => 'SIN INSUMOS', 'msg' => '', 'codigo' => null];
    }
    $bodega = invFilas($db, "SELECT bodega_id FROM inventario.tb_bodegas WHERE fk_vehiculo_id = :v AND bodega_estado = 'ACTIVO'", [':v' => $a['fk_vehiculo_id']])[0]['bodega_id'] ?? null;
    if (!$bodega) {
        return ['estado' => 'SIN BODEGA', 'codigo' => null, 'msg' => 'La ambulancia no tiene bodega en Inventario: el consumo no se descontó. Créela y use "Descontar del inventario" en la hoja.'];
    }
    invBloquear($db, [$bodega], array_column($insumos, 'fk_producto_id'));
    $suma = [];
    $usados = []; // lo ya elegido a mano de cada lote no se vuelve a repartir
    foreach ($insumos as $f) {
        if ($f['fk_lote_id']) {
            $usados[$f['fk_lote_id']] = ($usados[$f['fk_lote_id']] ?? 0) + $f['insumo_cantidad'];
        }
    }
    foreach ($insumos as $f) {
        $partes = [[$f['fk_lote_id'], $f['insumo_cantidad']]];
        if (!$f['fk_lote_id'] && invFilas($db, 'SELECT producto_controla_lote AS c FROM inventario.tb_productos WHERE producto_id = :p', [':p' => $f['fk_producto_id']])[0]['c']) {
            $lotes = invFilas($db, 'SELECT x.lote_id, x.existencia_cantidad FROM inventario.tb_existencias x JOIN inventario.tb_lotes l ON l.lote_id = x.lote_id
                 WHERE x.fk_bodega_id = :b AND x.fk_producto_id = :p AND x.existencia_cantidad > 0 AND l.lote_caducidad >= :hoy ORDER BY l.lote_caducidad, l.lote_id', [':hoy' => date('Y-m-d'), ':b' => $bodega, ':p' => $f['fk_producto_id']]);
            foreach ($lotes as &$l) {
                $l['existencia_cantidad'] -= $usados[$l['lote_id']] ?? 0;
            }
            unset($l);
            $partes = aphRepartirLotes($f['insumo_cantidad'], $lotes);
        }
        foreach ($partes as [$lote, $q]) {
            $k = "{$f['fk_producto_id']}|$lote";
            $suma[$k] = ['fk_producto_id' => $f['fk_producto_id'], 'fk_lote_id' => $lote, 'detalle_cantidad' => round(($suma[$k]['detalle_cantidad'] ?? 0) + $q, 3)];
        }
    }
    $doc = invDocumentoValidar((object) ['documento_tipo' => 'EGRESO', 'documento_fecha' => $a['atencion_fecha'], 'fk_bodega_origen_id' => $bodega, 'motivo_nuevo' => 'CONSUMO', 'documento_referencia' => aphReferencia($a),
        'documento_observaciones' => 'Hoja 002: parte ' . $a['parte_numero'] . ', paciente ' . $a['atencion_orden'], 'detalle' => array_values($suma)]);
    [$docId, $codigo] = invDocumentoGuardar($db, $siglas, null, $doc, $usuario, true);
    invEjecutar($db, 'UPDATE aph.tb_atenciones SET fk_documento_inventario_id = :d WHERE atencion_id = :id', [':d' => $docId, ':id' => $a['atencion_id']]);
    invEjecutar($db, 'SAVEPOINT aph_consumo');
    try {
        invDocumentoConfirmar($db, $docId, $usuario);
        return ['estado' => 'DESCONTADO', 'codigo' => $codigo, 'msg' => "Insumos descontados con $codigo."];
    } catch (ValidacionException $e) {
        invEjecutar($db, 'ROLLBACK TO SAVEPOINT aph_consumo');
        return ['estado' => 'PENDIENTE', 'codigo' => $codigo, 'msg' => "El descuento quedó pendiente en $codigo para que bodega lo regularice. " . $e->getMessage() . '.'];
    }
}

/** Cierra un borrador completo y descuenta los insumos. Dentro de una transacción con la fila bloqueada. */
function aphCerrar(Database $db, array $a, int $usuario, string $siglas): array
{
    aphParte($db, (int) $a['fk_parte_id'], 'FOR SHARE');
    $r = aphRevision($db, $a);
    if ($r['faltantes']) {
        throw new ValidacionException('Para cerrar la hoja falta: ' . implode('; ', $r['faltantes']));
    }
    invEjecutar($db, "UPDATE aph.tb_atenciones SET atencion_estado = 'CERRADA', fk_usuario_cierra = :u, atencion_cierre = now() WHERE atencion_id = :id", [':u' => $usuario, ':id' => $a['atencion_id']]);
    return aphDescontar($db, $a, $usuario, $siglas);
}

/** Anula una hoja: devuelve lo descontado a la misma bodega y lote. No libera el orden del paciente. */
function aphAnular(Database $db, array $a, int $usuario, string $motivo): void
{
    if ($a['atencion_estado'] === 'ANULADA') {
        throw new ValidacionException('La hoja ya está anulada');
    }
    $p = invFilas($db, "SELECT planilla_reclamo AS f, planilla_mes AS m FROM aph.tb_planillas WHERE fk_atencion_id = :id AND planilla_estado <> 'ANULADA'", [':id' => $a['atencion_id']])[0] ?? null;
    if ($p) {
        throw new ValidacionException("La hoja tiene la planilla SPPAT del reclamo {$p['f']} (mes {$p['m']}): anúlela primero");
    }
    if ($a['fk_documento_inventario_id'] && $a['inventario_estado'] !== 'ANULADO') {
        invDocumentoAnular($db, (int) $a['fk_documento_inventario_id'], $usuario, 'Anulación de la hoja 002 ' . aphReferencia($a) . ": $motivo");
    }
    invEjecutar($db, "UPDATE aph.tb_atenciones SET atencion_estado = 'ANULADA', fk_usuario_anula = :u, atencion_anulado = now(), atencion_anulado_motivo = :m WHERE atencion_id = :id", [':u' => $usuario, ':m' => $motivo, ':id' => $a['atencion_id']]);
}

// ---- Relación con el parte ---------------------------------------------------------------------------------------------

/** Hojas de un parte: solo orden y estado, sin datos del paciente */
function aphHojasDelParte(Database $db, int $parte): array
{
    return invFilas($db, "SELECT a.atencion_id, a.atencion_orden, a.atencion_estado, COALESCE(NULLIF(v.vehiculo_sigla, ''), v.vehiculo_placa) AS ambulancia
          FROM aph.tb_atenciones a LEFT JOIN administrativo.tb_vehiculos v ON v.vehiculo_id = a.fk_vehiculo_id WHERE a.fk_parte_id = :p ORDER BY a.atencion_orden", [':p' => $parte]);
}

/** Un parte con hojas cerradas no se anula; la ambulancia de una hoja no se quita del parte. $vehiculos null = se está anulando */
function aphVerificarParte(Database $db, int $parte, ?array $vehiculos): void
{
    foreach (invFilas($db, "SELECT a.atencion_orden, a.atencion_estado, a.fk_vehiculo_id, COALESCE(NULLIF(v.vehiculo_sigla, ''), v.vehiculo_placa) AS ambulancia
            FROM aph.tb_atenciones a LEFT JOIN administrativo.tb_vehiculos v ON v.vehiculo_id = a.fk_vehiculo_id WHERE a.fk_parte_id = :p AND a.atencion_estado <> 'ANULADA' ORDER BY 1", [':p' => $parte]) as $h) {
        if ($vehiculos === null && $h['atencion_estado'] === 'CERRADA') {
            throw new ValidacionException("El parte tiene hojas 002 cerradas (paciente {$h['atencion_orden']}): anúlelas antes de anular el parte");
        }
        if ($vehiculos !== null && $h['fk_vehiculo_id'] && !in_array((int) $h['fk_vehiculo_id'], $vehiculos, true)) {
            throw new ValidacionException("La ambulancia {$h['ambulancia']} está en la hoja 002 del paciente {$h['atencion_orden']}: no se puede quitar del parte");
        }
    }
}
