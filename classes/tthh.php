<?php
/*
 * Talento Humano: historial de contratos y cambios de puesto (migrations/tthh/02-historial-contratos-puestos.sql).
 * Funciones puras de validación (tests/TthhContratosTest.php); los endpoints están en servicios/tthh/.
 */
require_once __DIR__ . '/api.php';

/** 'YYYY-MM-DD' válida */
function tthhFechaValida(?string $f): bool
{
    if (!$f || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $f, $m)) {
        return false;
    }
    return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
}

/** Valores de un parámetro LISTA ('A|B|C') en mayúsculas, sin vacíos ni repetidos */
function tthhLista(?string $valor): array
{
    $items = array_map(fn($x) => mb_strtoupper(trim($x)), explode('|', (string) $valor));
    return array_values(array_unique(array_filter($items, fn($x) => $x !== '')));
}

/**
 * Normaliza y valida los datos de un contrato. Lanza ValidacionException con el mensaje para el usuario.
 * $otros: los demás contratos ACTIVOS del funcionario (contrato_id, contrato_fecha_inicio, contrato_fecha_fin), para que
 *         no se superpongan. $anterior: el contrato que se renueva (si es renovación).
 * Devuelve [tipo, regimen, numero, inicio, fin, baselegal, observacion].
 */
function tthhValidarContrato(object $o, array $otros = [], ?array $anterior = null): array
{
    $texto = fn($k) => ($v = trim((string) prop($o, $k, ''))) === '' ? null : $v;
    $tipo = mb_strtoupper((string) $texto('contrato_tipo'));
    if ($tipo === '') {
        throw new ValidacionException('Seleccione el tipo de contrato');
    }
    $inicio = (string) $texto('contrato_fecha_inicio');
    $fin = $texto('contrato_fecha_fin');
    if (!tthhFechaValida($inicio)) {
        throw new ValidacionException('Ingrese la fecha de inicio del contrato');
    }
    if ($fin !== null && !tthhFechaValida($fin)) {
        throw new ValidacionException('La fecha de fin no es válida');
    }
    if ($fin !== null && $fin < $inicio) {
        throw new ValidacionException('La fecha de fin no puede ser anterior a la de inicio');
    }
    if ($anterior) {
        if ($anterior['contrato_fecha_fin'] === null) {
            throw new ValidacionException('El contrato que se renueva no tiene fecha de fin');
        }
        if ($inicio <= $anterior['contrato_fecha_fin']) {
            throw new ValidacionException('La renovación debe empezar después del fin del contrato anterior ('
                . date('d/m/Y', strtotime($anterior['contrato_fecha_fin'])) . ')');
        }
    }
    foreach ($otros as $c) {
        $cFin = $c['contrato_fecha_fin'] ?? null;
        $seCruzan = ($cFin === null || $inicio <= $cFin) && ($fin === null || $c['contrato_fecha_inicio'] <= $fin);
        if ($seCruzan) {
            throw new ValidacionException('Las fechas se cruzan con otro contrato del funcionario (del '
                . date('d/m/Y', strtotime($c['contrato_fecha_inicio'])) . ($cFin ? ' al ' . date('d/m/Y', strtotime($cFin)) : ', sin plazo')
                . '). Corrija o anule ese contrato primero.');
        }
    }
    $regimen = $texto('contrato_regimen');
    return [$tipo, $regimen === null ? null : mb_strtoupper($regimen), $texto('contrato_numero'), $inicio, $fin,
            $texto('contrato_baselegal'), $texto('contrato_observacion')];
}

/**
 * Valida un cambio de puesto. $asignacion: la asignación actual (fk_puesto_id, personal_fecha_ingreso, ppersonal_estado).
 * Devuelve [fecha, motivo, documento].
 */
function tthhValidarMovimiento(object $o, array $asignacion, string $hoy): array
{
    if (strtoupper(trim((string) $asignacion['ppersonal_estado'])) !== 'EN FUNCIONES') {
        throw new ValidacionException('El puesto de origen ya no está EN FUNCIONES');
    }
    $puestoNuevo = (int) prop($o, 'fk_puesto_nuevo', 0);
    if ($puestoNuevo <= 0) {
        throw new ValidacionException('Seleccione el puesto nuevo');
    }
    if ($puestoNuevo === (int) $asignacion['fk_puesto_id']) {
        throw new ValidacionException('El puesto nuevo es el mismo que el actual');
    }
    $fecha = trim((string) prop($o, 'movimiento_fecha', ''));
    if (!tthhFechaValida($fecha)) {
        throw new ValidacionException('Ingrese la fecha del cambio');
    }
    if ($fecha > $hoy) {
        throw new ValidacionException('La fecha del cambio no puede ser futura: regístrelo el día en que se hace efectivo');
    }
    if (!empty($asignacion['personal_fecha_ingreso']) && $fecha < $asignacion['personal_fecha_ingreso']) {
        throw new ValidacionException('La fecha del cambio es anterior al ingreso al puesto actual');
    }
    $motivo = trim((string) prop($o, 'movimiento_motivo', ''));
    if (mb_strlen($motivo) < 5) {
        throw new ValidacionException('Indique el motivo del cambio de puesto');
    }
    $documento = trim((string) prop($o, 'movimiento_documento', ''));
    return [$fecha, $motivo, $documento === '' ? null : $documento];
}
