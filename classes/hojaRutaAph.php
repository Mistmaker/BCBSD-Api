<?php
/*
 * Hoja de ruta APH (PROVISIONAL, sin validar por el área): atención prehospitalaria de una emergencia.
 * Nace de un parte de servicio; una hoja puede tener varias unidades y varios pacientes, y un parte varias hojas.
 * Tablas subjefatura.tb_aph_hojaruta*. La versión definitiva irá en el esquema aph.
 * Los funcionarios (responsable y operador) se guardan por personal_id (ficha), como en el parte.
 */
require_once __DIR__ . '/api.php';
require_once __DIR__ . '/identificacion.php';

const HR_SEXOS = ['HOMBRE', 'MUJER'];
const HR_CONDICIONES = ['VIVO', 'MUERTO'];

function hrTexto($v): ?string
{
    $t = trim(preg_replace('/\s+/', ' ', (string) $v));
    return $t === '' ? null : $t;
}

/** Entero positivo o null; lanza ValidacionException si trae otra cosa */
function hrEntero($v, string $campo): ?int
{
    if ($v === null || $v === '' || $v === 0 || $v === '0') {
        return null;
    }
    $n = filter_var($v, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($n === false) {
        throw new ValidacionException("Valor inválido en $campo");
    }
    return $n;
}

/** Fecha y hora como 'AAAA-MM-DDTHH:MM' (formato del formulario) o null */
function hrFechaHora($v, string $campo): ?string
{
    $t = hrTexto($v);
    if ($t === null) {
        return null;
    }
    $t = substr(str_replace(' ', 'T', $t), 0, 16);
    $f = DateTime::createFromFormat('!Y-m-d\TH:i', $t);
    if (!$f || $f->format('Y-m-d\TH:i') !== $t) {
        throw new ValidacionException("Fecha y hora inválida en $campo");
    }
    return $t;
}

function hrNumero($v, string $campo): ?float
{
    if ($v === null || trim((string) $v) === '') {
        return null;
    }
    if (!is_numeric($v) || (float) $v < 0) {
        throw new ValidacionException("Ingrese un número válido en $campo");
    }
    return (float) $v;
}

/** 'hasta' no puede ser anterior a 'desde' (si están ambas) */
function hrOrden(?string $desde, ?string $hasta, string $mensaje): void
{
    if ($desde !== null && $hasta !== null && $hasta < $desde) {
        throw new ValidacionException($mensaje);
    }
}

/**
 * Valida y normaliza una hoja (lanza ValidacionException). $exigirParte = false solo al editar una hoja anterior al enlace.
 * Devuelve ['cab' => columnas, 'vehiculos' => [...], 'pacientes' => [... con 'clave'], 'medicamentos' => [... con 'clave' del paciente]].
 */
function hrValidar(object $p, bool $exigirParte = true): array
{
    $parte = hrEntero(prop($p, 'fk_parte_id'), 'el parte');
    if (!$parte && $exigirParte) {
        throw new ValidacionException('Seleccione el parte de servicio del que nace la hoja de ruta');
    }
    $obligatorio = function (string $campo, string $mensaje) use ($p): int {
        return hrEntero(prop($p, $campo), $campo) ?? throw new ValidacionException($mensaje);
    };
    $estacion = $obligatorio('fk_estacion_id', 'Seleccione la estación');
    $tipo = $obligatorio('fk_tipo_emergencia', 'Seleccione el tipo de emergencia');
    $responsable = $obligatorio('fk_responsable_atencion', 'Seleccione al responsable de la atención');
    $parroquia = $obligatorio('fk_parroquia_id', 'Seleccione la parroquia');
    $direccion = hrTexto(prop($p, 'aph_hojaruta_direccion')) ?? throw new ValidacionException('Ingrese la dirección');
    $salida = hrFechaHora(prop($p, 'aph_hojaruta_hora_salida_estacion'), 'la salida de la estación')
        ?? throw new ValidacionException('Ingrese la fecha y hora de salida de la estación');
    $retorno = hrFechaHora(prop($p, 'aph_hojaruta_hora_retorno_estacion'), 'el retorno a la estación');
    hrOrden($salida, $retorno, 'El retorno a la estación no puede ser anterior a la salida');

    $filas = fn(string $clave) => array_values(array_map(fn($f) => (object) $f, (array) prop($p, $clave, [])));

    $vehiculos = [];
    foreach ($filas('vehiculos') as $i => $f) {
        $n = 'Unidad ' . ($i + 1);
        $id = hrEntero(prop($f, 'fk_vehiculo'), $n) ?? throw new ValidacionException("$n: seleccione el vehículo");
        if (isset($vehiculos[$id])) {
            throw new ValidacionException("$n: el vehículo ya está registrado en la hoja");
        }
        $operador = hrEntero(prop($f, 'fk_operador'), $n) ?? throw new ValidacionException("$n: seleccione al operador");
        $hs = hrFechaHora(prop($f, 'aph_hojaruta_vehiculo_hora_salida'), "$n (salida)");
        $ha = hrFechaHora(prop($f, 'aph_hojaruta_vehiculo_hora_arribo'), "$n (arribo)");
        $hr = hrFechaHora(prop($f, 'aph_hojaruta_vehiculo_hora_retorno'), "$n (retorno)");
        hrOrden($hs, $ha, "$n: el arribo no puede ser anterior a la salida");
        hrOrden($ha ?? $hs, $hr, "$n: el retorno no puede ser anterior a la salida ni al arribo");
        $kmS = hrNumero(prop($f, 'aph_hojaruta_vehiculo_kilometraje_salida'), "$n (kilometraje de salida)");
        $kmR = hrNumero(prop($f, 'aph_hojaruta_vehiculo_kilometraje_retorno'), "$n (kilometraje de retorno)");
        if ($kmS !== null && $kmR !== null && $kmR < $kmS) {
            throw new ValidacionException("$n: el kilometraje de retorno no puede ser menor al de salida");
        }
        $vehiculos[$id] = ['fk_vehiculo' => $id, 'fk_operador' => $operador, 'aph_hojaruta_vehiculo_kilometraje_salida' => $kmS,
            'aph_hojaruta_vehiculo_kilometraje_retorno' => $kmR, 'aph_hojaruta_vehiculo_hora_salida' => $hs,
            'aph_hojaruta_vehiculo_hora_arribo' => $ha, 'aph_hojaruta_vehiculo_hora_retorno' => $hr];
    }
    if (!$vehiculos) {
        throw new ValidacionException('Registre al menos una unidad');
    }

    $pacientes = [];
    $cedulas = [];
    foreach ($filas('pacientes') as $i => $f) {
        $n = 'Paciente ' . ($i + 1);
        // Opcional (puede no portarla), pero si se ingresa debe ser una cédula, RUC o pasaporte válido
        $cedula = idValidar(prop($f, 'aph_hojaruta_paciente_cedula'), null, "$n: identificación") ?: null;
        if ($cedula !== null && isset($cedulas[$cedula])) {
            throw new ValidacionException("$n: la identificación ya está registrada en la hoja");
        }
        $cedulas[$cedula ?? "sin$i"] = true;
        $sexo = mb_strtoupper((string) hrTexto(prop($f, 'aph_hojaruta_paciente_sexo'))) ?: null;
        if ($sexo !== null && !in_array($sexo, HR_SEXOS, true)) {
            throw new ValidacionException("$n: sexo inválido");
        }
        $fila = ['fk_cie10' => hrEntero(prop($f, 'fk_cie10'), "$n (CIE-10)"), 'aph_hojaruta_paciente_cedula' => $cedula, 'aph_hojaruta_paciente_sexo' => $sexo];
        foreach (['nombres', 'apellidos', 'edad', 'diagnostico_preliminar', 'destino'] as $c) {
            $fila["aph_hojaruta_paciente_$c"] = hrTexto(prop($f, "aph_hojaruta_paciente_$c"));
        }
        foreach (['condicion_inicial', 'condicion_final'] as $c) {
            $v = hrTexto(prop($f, "aph_hojaruta_paciente_$c"));
            if ($v !== null && !in_array($v, HR_CONDICIONES, true)) {
                throw new ValidacionException("$n: condición inválida");
            }
            $fila["aph_hojaruta_paciente_$c"] = $v;
        }
        $clave = (string) prop($f, 'clave', "P$i");
        if (isset($pacientes[$clave])) {
            throw new ValidacionException("$n: está repetido en la hoja");
        }
        $pacientes[$clave] = $fila;
    }

    $medicamentos = [];
    foreach ($filas('medicamentos') as $i => $f) {
        $n = 'Medicamento ' . ($i + 1);
        $clave = (string) prop($f, 'fk_paciente_clave', '');
        if (!isset($pacientes[$clave])) {
            throw new ValidacionException("$n: seleccione a un paciente de la hoja");
        }
        $nombre = hrTexto(prop($f, 'fk_medicamento_nombre')) ?? throw new ValidacionException("$n: ingrese el nombre");
        $cantidad = hrNumero(prop($f, 'aph_hojaruta_medicamento_cantidad'), "$n (cantidad)");
        if (!$cantidad) {
            throw new ValidacionException("$n: la cantidad debe ser mayor a 0");
        }
        $medicamentos[] = ['clave' => $clave, 'nombre' => mb_strtoupper($nombre),
            'presentacion' => mb_strtoupper((string) hrTexto(prop($f, 'aph_hojaruta_medicamento_presentacion'))) ?: null, 'cantidad' => $cantidad];
    }

    return ['cab' => ['fk_parte_id' => $parte, 'fk_responsable_atencion' => $responsable, 'fk_tipo_emergencia' => $tipo, 'fk_estacion_id' => $estacion,
            'fk_parroquia_id' => $parroquia, 'aph_hojaruta_codigo002' => hrTexto(prop($p, 'aph_hojaruta_codigo002')),
            'aph_hojaruta_fecha' => substr($salida, 0, 10), 'aph_hojaruta_direccion' => $direccion,
            'aph_hojaruta_hora_salida_estacion' => $salida, 'aph_hojaruta_hora_retorno_estacion' => $retorno],
        'vehiculos' => array_values($vehiculos), 'pacientes' => $pacientes, 'medicamentos' => $medicamentos];
}

function hrInsertar(Database $db, string $tabla, array $fila, string $id): int
{
    $cols = array_keys($fila);
    $db->query("INSERT INTO subjefatura.$tabla (" . implode(', ', $cols) . ') VALUES (:' . implode(', :', $cols) . ") RETURNING $id");
    foreach ($fila as $c => $v) {
        $db->bind(":$c", $v);
    }
    return (int) $db->single()[$id];
}

/** Medicamento del catálogo por nombre y presentación; lo crea si es nuevo (provisional, hasta el inventario) */
function hrMedicamentoId(Database $db, string $nombre, ?string $presentacion): int
{
    $db->query('SELECT medicamento_id FROM subjefatura.tb_aph_medicamentos
                 WHERE upper(medicamento_nombre) = :n AND upper(COALESCE(medicamento_presentacion, \'\')) = :p ORDER BY medicamento_id LIMIT 1');
    $db->bind(':n', $nombre);
    $db->bind(':p', $presentacion ?? '');
    $fila = $db->single();
    return $fila ? (int) $fila['medicamento_id']
        : hrInsertar($db, 'tb_aph_medicamentos', ['medicamento_nombre' => $nombre, 'medicamento_presentacion' => $presentacion], 'medicamento_id');
}

/** Crea ($id null) o actualiza una hoja con sus detalles, dentro de una transacción ya abierta. Devuelve su id. */
function hrGuardar(Database $db, ?int $id, array $d, int $usuario, ?int $parteAnterior = null): int
{
    $parte = $d['cab']['fk_parte_id'];
    if ($parte !== null && $parte !== $parteAnterior) {
        $db->query('SELECT parte_estado FROM operaciones.tb_partes WHERE parte_id = :p FOR SHARE');
        $db->bind(':p', $parte);
        $fila = $db->single();
        if (!$fila) {
            throw new ValidacionException('El parte elegido no existe');
        }
        if ($fila['parte_estado'] === 'ANULADO') {
            throw new ValidacionException('El parte elegido está anulado');
        }
    }
    if ($id === null) {
        $id = hrInsertar($db, 'tb_aph_hojaruta', $d['cab'] + ['fk_usuario_id' => $usuario], 'aph_hojaruta_id');
    } else {
        $sets = implode(', ', array_map(fn($c) => "$c = :$c", array_keys($d['cab'])));
        $db->query("UPDATE subjefatura.tb_aph_hojaruta SET $sets, aph_hojaruta_actualizado = now(), fk_usuario_actualiza = :usuario WHERE aph_hojaruta_id = :id");
        foreach ($d['cab'] as $c => $v) {
            $db->bind(":$c", $v);
        }
        $db->bind(':usuario', $usuario);
        $db->bind(':id', $id);
        $db->execute();
        foreach (['medicamentos', 'pacientes', 'vehiculos'] as $t) { // los medicamentos dependen de los pacientes
            $db->query("DELETE FROM subjefatura.tb_aph_hojaruta_$t WHERE fk_aph_hojaruta_id = :id");
            $db->bind(':id', $id);
            $db->execute();
        }
    }
    foreach ($d['vehiculos'] as $f) {
        hrInsertar($db, 'tb_aph_hojaruta_vehiculos', ['fk_aph_hojaruta_id' => $id] + $f, 'aph_hojaruta_vehiculo_id');
    }
    $ids = [];
    foreach ($d['pacientes'] as $clave => $f) {
        $ids[$clave] = hrInsertar($db, 'tb_aph_hojaruta_pacientes', ['fk_aph_hojaruta_id' => $id] + $f, 'aph_hojaruta_paciente_id');
    }
    foreach ($d['medicamentos'] as $m) {
        hrInsertar($db, 'tb_aph_hojaruta_medicamentos', ['fk_aph_hojaruta_id' => $id, 'fk_aph_hojaruta_paciente_id' => $ids[$m['clave']],
            'fk_medicamento_id' => hrMedicamentoId($db, $m['nombre'], $m['presentacion']), 'aph_hojaruta_medicamento_presentacion' => $m['presentacion'],
            'aph_hojaruta_medicamento_cantidad' => $m['cantidad']], 'aph_hojaruta_medicamento_id');
    }
    return $id;
}

/** Consulta simple con parámetros */
function hrConsulta(Database $db, string $sql, array $params = []): array
{
    $db->query($sql);
    foreach ($params as $k => $v) {
        $db->bind($k, $v);
    }
    return $db->resultset();
}

/** Nombre de un funcionario por su ficha (en cualquier estado) */
const HR_NOMBRE = "(SELECT concat_ws(' ', pe.persona_apellidos, pe.persona_nombres) FROM tthh.tb_personal t
                      JOIN resources.tb_personas pe ON pe.persona_id = t.fk_persona_id WHERE t.personal_id = %s)";

/** Hojas de un año, sin datos de pacientes (solo cuántos) */
function hrListar(Database $db, int $anio): array
{
    return hrConsulta($db, 'SELECT h.aph_hojaruta_id, h.aph_hojaruta_fecha::date::text AS aph_hojaruta_fecha, h.aph_hojaruta_direccion, h.aph_hojaruta_hora_salida_estacion,
               h.aph_hojaruta_hora_retorno_estacion, h.fk_parte_id, p.parte_numero, p.parte_tipo, p.parte_estado, e.estacion_nombre,
               te.aph_hojaruta_tipoemergencia_descripcion AS tipo_emergencia, ' . sprintf(HR_NOMBRE, 'h.fk_responsable_atencion') . " AS responsable_nombre,
               (SELECT string_agg(COALESCE(NULLIF(v.vehiculo_sigla, ''), v.vehiculo_placa), ', ' ORDER BY hv.aph_hojaruta_vehiculo_id)
                  FROM subjefatura.tb_aph_hojaruta_vehiculos hv JOIN administrativo.tb_vehiculos v ON v.vehiculo_id = hv.fk_vehiculo
                 WHERE hv.fk_aph_hojaruta_id = h.aph_hojaruta_id) AS unidades,
               (SELECT count(*) FROM subjefatura.tb_aph_hojaruta_pacientes x WHERE x.fk_aph_hojaruta_id = h.aph_hojaruta_id)::int AS pacientes_total
          FROM subjefatura.tb_aph_hojaruta h
          LEFT JOIN operaciones.tb_partes p ON p.parte_id = h.fk_parte_id
          LEFT JOIN operaciones.tb_estaciones e ON e.estacion_id = h.fk_estacion_id
          LEFT JOIN subjefatura.tb_aph_hojaruta_tipoemergencia te ON te.aph_hojaruta_tipoemergencia_id = h.fk_tipo_emergencia
         WHERE h.aph_hojaruta_fecha >= make_date(:a, 1, 1) AND h.aph_hojaruta_fecha < make_date(:b, 1, 1)
         ORDER BY h.aph_hojaruta_fecha DESC, h.aph_hojaruta_id DESC", [':a' => $anio, ':b' => $anio + 1]);
}

/** Hoja completa con SUS unidades, pacientes y medicamentos (null si no existe) */
function hrObtener(Database $db, int $id): ?array
{
    $h = hrConsulta($db, 'SELECT h.*, h.aph_hojaruta_fecha::date::text AS aph_hojaruta_fecha, s.state_id, t.town_id, p.parte_numero, p.parte_tipo, p.parte_estado, '
        . sprintf(HR_NOMBRE, 'h.fk_responsable_atencion') . ' AS responsable_nombre
          FROM subjefatura.tb_aph_hojaruta h
          LEFT JOIN operaciones.tb_partes p ON p.parte_id = h.fk_parte_id
          LEFT JOIN resources.parishes pa ON pa.parish_id = h.fk_parroquia_id
          LEFT JOIN resources.towns t ON t.town_id = pa.fk_town_id LEFT JOIN resources.states s ON s.state_id = t.fk_state_id
         WHERE h.aph_hojaruta_id = :id', [':id' => $id])[0] ?? null;
    if (!$h) {
        return null;
    }
    $h['vehiculos'] = hrConsulta($db, "SELECT hv.*, COALESCE(NULLIF(v.vehiculo_sigla, ''), v.vehiculo_placa) AS fk_vehiculo_sigla, " . sprintf(HR_NOMBRE, 'hv.fk_operador') . ' AS fk_operador_nombres
          FROM subjefatura.tb_aph_hojaruta_vehiculos hv LEFT JOIN administrativo.tb_vehiculos v ON v.vehiculo_id = hv.fk_vehiculo
         WHERE hv.fk_aph_hojaruta_id = :id ORDER BY hv.aph_hojaruta_vehiculo_id', [':id' => $id]);
    $h['pacientes'] = hrConsulta($db, "SELECT x.*, NULLIF(x.fk_cie10, '')::int AS fk_cie10, concat_ws(' - ', c.cie_codigo, c.cie_descripcion) AS cie10_descripcion
          FROM subjefatura.tb_aph_hojaruta_pacientes x LEFT JOIN resources.cie c ON c.cie_id::text = x.fk_cie10
         WHERE x.fk_aph_hojaruta_id = :id ORDER BY x.aph_hojaruta_paciente_id", [':id' => $id]);
    $h['medicamentos'] = hrConsulta($db, 'SELECT m.*, c.medicamento_nombre AS fk_medicamento_nombre
          FROM subjefatura.tb_aph_hojaruta_medicamentos m LEFT JOIN subjefatura.tb_aph_medicamentos c ON c.medicamento_id = m.fk_medicamento_id
         WHERE m.fk_aph_hojaruta_id = :id ORDER BY m.aph_hojaruta_medicamento_id', [':id' => $id]);
    return $h;
}

/** Listas del formulario en una sola consulta: quien registra APH no necesita privilegios de otros módulos */
function hrCatalogos(Database $db): array
{
    return [
        'tipos' => hrConsulta($db, 'SELECT * FROM subjefatura.tb_aph_hojaruta_tipoemergencia ORDER BY aph_hojaruta_tipoemergencia_descripcion'),
        'estaciones' => hrConsulta($db, "SELECT estacion_id, estacion_nombre FROM operaciones.tb_estaciones WHERE COALESCE(estacion_estado, 'ACTIVO') = 'ACTIVO' ORDER BY estacion_nombre"),
        // Primero las ambulancias
        'vehiculos' => hrConsulta($db, "SELECT vehiculo_id, vehiculo_sigla, vehiculo_placa, vehiculo_tipo FROM administrativo.tb_vehiculos
                                         WHERE COALESCE(vehiculo_estado, 'ACTIVO') NOT IN ('INACTIVO', 'BAJA', 'ELIMINADO')
                                         ORDER BY (vehiculo_tipo ILIKE '%AMBULANCIA%') DESC NULLS LAST, vehiculo_sigla, vehiculo_placa"),
        'personal' => hrConsulta($db, "SELECT personal_id, concat_ws(' ', persona_apellidos, persona_nombres) AS nombre, puesto_nombre, persona_doc_identidad
                                         FROM tthh.vw_personal_en_funciones WHERE puesto_modalidad = 'OPERATIVO' ORDER BY 2"),
        'medicamentos' => hrConsulta($db, 'SELECT DISTINCT medicamento_nombre AS nombre, medicamento_presentacion AS presentacion FROM subjefatura.tb_aph_medicamentos
                                            WHERE medicamento_nombre IS NOT NULL ORDER BY 1, 2'),
        'sexos' => HR_SEXOS, 'condiciones' => HR_CONDICIONES,
    ];
}

/** Partes no anulados para elegir el origen de la hoja: los más recientes, o los que coinciden con el número o la dirección */
function hrPartes(Database $db, string $buscar = ''): array
{
    $params = $buscar === '' ? [] : [':q' => '%' . addcslashes($buscar, '%_\\') . '%'];
    return hrConsulta($db, "SELECT p.parte_id, p.parte_numero, p.parte_tipo, p.parte_estado, p.parte_fecha::text AS parte_fecha, to_char(p.parte_hora_aviso, 'HH24:MI') AS hora_aviso,
               p.parte_direccion, e.estacion_nombre, (SELECT count(*) FROM subjefatura.tb_aph_hojaruta h WHERE h.fk_parte_id = p.parte_id)::int AS hojas
          FROM operaciones.tb_partes p LEFT JOIN operaciones.tb_estaciones e ON e.estacion_id = p.fk_estacion_id
         WHERE p.parte_estado <> 'ANULADO'" . ($params ? " AND concat_ws(' ', p.parte_numero, p.parte_direccion) ILIKE :q" : '') . '
         ORDER BY p.parte_fecha DESC, p.parte_hora_aviso DESC, p.parte_id DESC LIMIT 100', $params);
}

/** Datos del parte que se proponen en la hoja nueva (null si no existe o está anulado): lugar, responsable y ambulancias */
function hrDesdeParte(Database $db, int $parteId): ?array
{
    $p = hrConsulta($db, "SELECT p.parte_id AS fk_parte_id, p.parte_numero, p.parte_tipo, p.parte_estado, p.fk_estacion_id, p.parte_direccion AS aph_hojaruta_direccion,
               p.parte_parroquia AS fk_parroquia_id, p.parte_canton AS town_id, p.parte_provincia AS state_id
          FROM operaciones.tb_partes p WHERE p.parte_id = :id AND p.parte_estado <> 'ANULADO'", [':id' => $parteId])[0] ?? null;
    if (!$p) {
        return null;
    }
    $aph = hrConsulta($db, "SELECT d.fk_personal_id AS id, " . sprintf(HR_NOMBRE, 'd.fk_personal_id') . " AS nombre FROM operaciones.tb_partes_personal d
         WHERE d.fk_parte_id = :id AND d.parte_personal_rol = 'PERSONAL DE APH' ORDER BY d.parte_personal_id LIMIT 1", [':id' => $parteId])[0] ?? null;
    $p['fk_responsable_atencion'] = $aph['id'] ?? null;
    $p['responsable_nombre'] = $aph['nombre'] ?? null;
    $f = 'YYYY-MM-DD"T"HH24:MI';
    $p['vehiculos'] = hrConsulta($db, "SELECT v.vehiculo_id AS fk_vehiculo, COALESCE(NULLIF(v.vehiculo_sigla, ''), v.vehiculo_placa) AS fk_vehiculo_sigla, NULL AS fk_operador,
               d.parte_vehiculo_km_salida AS aph_hojaruta_vehiculo_kilometraje_salida, d.parte_vehiculo_km_retorno AS aph_hojaruta_vehiculo_kilometraje_retorno,
               to_char(d.parte_vehiculo_hora_salida, '$f') AS aph_hojaruta_vehiculo_hora_salida, to_char(d.parte_vehiculo_hora_arribo, '$f') AS aph_hojaruta_vehiculo_hora_arribo,
               NULL AS aph_hojaruta_vehiculo_hora_retorno
          FROM operaciones.tb_partes_vehiculos d JOIN administrativo.tb_vehiculos v ON v.vehiculo_id = d.fk_vehiculo_id
         WHERE d.fk_parte_id = :id AND v.vehiculo_tipo ILIKE '%AMBULANCIA%' ORDER BY d.parte_vehiculo_id", [':id' => $parteId]);
    $salidas = array_filter(array_column($p['vehiculos'], 'aph_hojaruta_vehiculo_hora_salida'));
    $p['aph_hojaruta_hora_salida_estacion'] = $salidas ? min($salidas) : null;
    return $p;
}
