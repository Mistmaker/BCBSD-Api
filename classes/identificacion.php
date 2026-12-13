<?php
/*
 * Identificación ecuatoriana: cédula, RUC (persona natural, entidad pública, sociedad privada) y pasaporte.
 * Una sola regla para todo el sistema (usuarios, operadores, partes, APH, voluntarios, contratos...). El front tiene la
 * misma lógica en src/app/core/identificacion.ts.
 *
 * Cédula (10 dígitos): provincia 01-24 o 30 (ecuatorianos en el exterior), tercer dígito 0-5, verificador módulo 10
 *   (coeficientes 2,1,2,1,2,1,2,1,2; los productos mayores a 9 restan 9).
 * RUC (13 dígitos), según el tercer dígito:
 *   0-5 persona natural: los 10 primeros son una cédula válida y el establecimiento (3 últimos) no es 000.
 *   6   entidad pública: verificador en la posición 9, módulo 11 con 3,2,7,6,5,4,3,2; establecimiento (4 últimos) no 0000.
 *   9   sociedad privada o extranjera: verificador en la posición 10, módulo 11 con 4,3,2,7,6,5,4,3,2; establecimiento no 000.
 * Pasaporte: 5 a 20 letras o números.
 * Parámetro ID_RUC_VERIFICAR_SOCIEDADES (SI/NO): verificar el dígito de los RUC de sociedades (6 y 9). Se puede apagar si
 * el SRI emite un RUC que no cumpla el módulo 11.
 */
require_once __DIR__ . '/api.php';

const ID_TIPOS = ['CEDULA', 'RUC', 'PASAPORTE', 'SIN DOCUMENTO'];

/** Solo dígitos y letras en mayúsculas ("171234567-5" -> "1712345675") */
function idLimpiar(?string $numero): string
{
    return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $numero));
}

/** Motivo por el que la cédula no es válida, o null si es válida */
function idErrorCedula(string $cedula): ?string
{
    if (!preg_match('/^\d{10}$/', $cedula)) {
        return 'la cédula debe tener 10 dígitos';
    }
    $provincia = (int) substr($cedula, 0, 2);
    if (!(($provincia >= 1 && $provincia <= 24) || $provincia === 30)) {
        return 'los dos primeros dígitos de la cédula deben ser una provincia (01 a 24, o 30)';
    }
    if ((int) $cedula[2] > 5) {
        return 'el tercer dígito de la cédula debe estar entre 0 y 5';
    }
    $suma = 0;
    for ($i = 0; $i < 9; $i++) {
        $d = (int) $cedula[$i] * ($i % 2 === 0 ? 2 : 1);
        $suma += $d > 9 ? $d - 9 : $d;
    }
    return (10 - $suma % 10) % 10 === (int) $cedula[9] ? null : 'el dígito verificador de la cédula no corresponde';
}

function idCedulaValida(?string $cedula): bool
{
    return idErrorCedula(idLimpiar($cedula)) === null;
}

/** Dígito verificador módulo 11 (10 = no válido) */
function idModulo11(string $digitos, array $coeficientes): int
{
    $suma = 0;
    foreach ($coeficientes as $i => $c) {
        $suma += (int) $digitos[$i] * $c;
    }
    $resto = $suma % 11;
    return $resto === 0 ? 0 : 11 - $resto;
}

/** NATURAL | PUBLICO | PRIVADO según el tercer dígito; null si no corresponde a ninguno */
function idTipoRuc(string $ruc): ?string
{
    if (!preg_match('/^\d{13}$/', $ruc)) {
        return null;
    }
    $t = (int) $ruc[2];
    return $t <= 5 ? 'NATURAL' : ($t === 6 ? 'PUBLICO' : ($t === 9 ? 'PRIVADO' : null));
}

/** Motivo por el que el RUC no es válido, o null si es válido. $verificarSociedades: dígito verificador de los tipos 6 y 9 */
function idErrorRuc(string $ruc, bool $verificarSociedades = true): ?string
{
    if (!preg_match('/^\d{13}$/', $ruc)) {
        return 'el RUC debe tener 13 dígitos';
    }
    $provincia = (int) substr($ruc, 0, 2);
    if (!(($provincia >= 1 && $provincia <= 24) || $provincia === 30)) {
        return 'los dos primeros dígitos del RUC deben ser una provincia (01 a 24, o 30)';
    }
    switch (idTipoRuc($ruc)) {
        case 'NATURAL':
            $e = idErrorCedula(substr($ruc, 0, 10));
            if ($e !== null) {
                return 'RUC de persona natural: ' . $e;
            }
            return substr($ruc, 10) === '000' ? 'los tres últimos dígitos del RUC (establecimiento) no pueden ser 000' : null;
        case 'PUBLICO':
            if ($verificarSociedades && idModulo11($ruc, [3, 2, 7, 6, 5, 4, 3, 2]) !== (int) $ruc[8]) {
                return 'el dígito verificador del RUC (entidad pública) no corresponde';
            }
            return substr($ruc, 9) === '0000' ? 'los cuatro últimos dígitos del RUC (establecimiento) no pueden ser 0000' : null;
        case 'PRIVADO':
            if ($verificarSociedades && idModulo11($ruc, [4, 3, 2, 7, 6, 5, 4, 3, 2]) !== (int) $ruc[9]) {
                return 'el dígito verificador del RUC (sociedad) no corresponde';
            }
            return substr($ruc, 10) === '000' ? 'los tres últimos dígitos del RUC (establecimiento) no pueden ser 000' : null;
        default:
            return 'el tercer dígito del RUC debe ser 0-5 (persona natural), 6 (entidad pública) o 9 (sociedad)';
    }
}

function idRucValido(?string $ruc, bool $verificarSociedades = true): bool
{
    return idErrorRuc(idLimpiar($ruc), $verificarSociedades) === null;
}

/**
 * Tipo de documento normalizado: CEDULA | RUC | PASAPORTE | SIN DOCUMENTO, o null si no se indicó.
 * Acepta los textos de los formularios ('Cédula', 'Pasaporte', 'Licencia' (la licencia lleva el número de cédula), 'Sin documento').
 */
function idTipo(?string $tipo): ?string
{
    $t = strtoupper(trim(strtr((string) $tipo, ['é' => 'E', 'É' => 'E', 'á' => 'A', 'Á' => 'A'])));
    if ($t === '') {
        return null;
    }
    return match (true) {
        in_array($t, ['CEDULA', 'CI', 'C.I.', 'LICENCIA'], true) => 'CEDULA',
        $t === 'RUC' => 'RUC',
        $t === 'PASAPORTE' => 'PASAPORTE',
        in_array($t, ['SIN DOCUMENTO', 'NINGUNO', 'N/A'], true) => 'SIN DOCUMENTO',
        default => $t,
    };
}

/**
 * Motivo por el que la identificación no es válida para su tipo, o null si es válida (o si está vacía y no es obligatoria).
 * Sin tipo: 10 dígitos = cédula, 13 = RUC, con letras = pasaporte; otro número no se acepta.
 * $permitidos: tipos aceptados en ese campo (p. ej. ['RUC'] para un contratista).
 */
function idError(?string $numero, ?string $tipo = null, bool $obligatorio = false, array $permitidos = ['CEDULA', 'RUC', 'PASAPORTE'],
                 bool $verificarSociedades = true): ?string
{
    $n = idLimpiar($numero);
    $t = idTipo($tipo);
    if ($t === 'SIN DOCUMENTO') {
        return $n === '' ? null : 'si es "Sin documento" no se ingresa número';
    }
    if ($n === '') {
        return $obligatorio ? 'ingrese el número de identificación' : null;
    }
    if ($t === null) {
        $t = ctype_digit($n) ? (strlen($n) === 13 ? 'RUC' : 'CEDULA') : 'PASAPORTE';
        if ($t === 'CEDULA' && strlen($n) !== 10 && in_array('PASAPORTE', $permitidos, true)) {
            return 'número no válido: la cédula tiene 10 dígitos y el RUC 13 (si es un pasaporte, indíquelo como pasaporte)';
        }
    }
    if (!in_array($t, ID_TIPOS, true)) {
        return "tipo de documento no reconocido: $tipo";
    }
    if (!in_array($t, $permitidos, true)) {
        return 'aquí se acepta: ' . strtolower(implode(', ', $permitidos));
    }
    return match ($t) {
        'CEDULA' => idErrorCedula($n),
        'RUC' => idErrorRuc($n, $verificarSociedades),
        'PASAPORTE' => preg_match('/^[A-Z0-9]{5,20}$/', $n) ? null : 'el pasaporte debe tener de 5 a 20 letras o números',
        default => null,
    };
}

/**
 * Valida y devuelve el número limpio (o null si está vacío). Lanza ValidacionException con "{campo}: {motivo}".
 */
function idValidar(?string $numero, ?string $tipo, string $campo, bool $obligatorio = false, array $permitidos = ['CEDULA', 'RUC', 'PASAPORTE'],
                   bool $verificarSociedades = true): ?string
{
    $error = idError($numero, $tipo, $obligatorio, $permitidos, $verificarSociedades);
    if ($error !== null) {
        throw new ValidacionException("$campo: $error" . (idLimpiar($numero) !== '' ? ' (' . idLimpiar($numero) . ')' : ''));
    }
    $n = idLimpiar($numero);
    return $n === '' ? null : $n;
}

/** Parámetro ID_RUC_VERIFICAR_SOCIEDADES. Leer antes de preparar otras consultas (Database comparte una sentencia). */
function idVerificarSociedades(Database $db): bool
{
    return strtoupper((string) parametro($db, 'ID_RUC_VERIFICAR_SOCIEDADES', 'SI')) !== 'NO';
}
