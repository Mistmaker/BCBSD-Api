<?php
/*
 * Marca institucional: nombre, siglas, escudo y colores de la interfaz y de los reportes.
 * Datos en admin.tb_sistema; colores en parámetros (INST_COLOR_PRIMARIO, INST_COLOR_MENU); escudo subido en
 * DOCS_DIR/institucion/ (logo.png y sus versiones para reportes). Sin escudo propio se usa el emblema genérico de
 * reportes/recursos/marca-generica/. Migración: migrations/admin/06-marca-institucional.sql.
 */
require_once __DIR__ . '/api.php';

const MARCA_COLOR_PRIMARIO = '#BF0411';
const MARCA_COLOR_MENU = '#212631';
const MARCA_LOGO_MAX_MB = 2;
const MARCA_LOGO_MIN_PX = 64;
const MARCA_LOGO_MAX_PX = 800;
/** Versiones del escudo: archivo => [ancho, alto, tipo] (0 = proporcional) */
const MARCA_ARCHIVOS = ['logo' => 'logo.png', 'encabezado' => 'encabezado.png', 'marca-agua' => 'marca-agua.jpg', 'marca-agua-tenue' => 'marca-agua-tenue.jpg'];

/** Color #RRGGBB en mayúsculas, o $porDefecto si no es válido */
function marcaColor(?string $color, string $porDefecto): string
{
    $c = strtoupper(trim((string) $color));
    if (preg_match('/^#[0-9A-F]{3}$/', $c)) {
        $c = '#' . $c[1] . $c[1] . $c[2] . $c[2] . $c[3] . $c[3];
    }
    return preg_match('/^#[0-9A-F]{6}$/', $c) ? $c : $porDefecto;
}

/** Medidas para que una imagen de $ancho x $alto entre en $maxAncho x $maxAlto sin deformarse (sin agrandar) */
function marcaMedidas(int $ancho, int $alto, int $maxAncho, int $maxAlto, bool $agrandar = false): array
{
    $escala = min($maxAncho / max(1, $ancho), $maxAlto / max(1, $alto));
    if (!$agrandar) {
        $escala = min(1.0, $escala);
    }
    return [max(1, (int) round($ancho * $escala)), max(1, (int) round($alto * $escala))];
}

function marcaCarpeta(): string
{
    return rtrim(DOCS_DIR, '/') . '/institucion';
}

/** Ruta de una versión del escudo propio (logo, encabezado, marca-agua, marca-agua-tenue), o null si no se subió */
function marcaArchivoPropio(string $version): ?string
{
    $ruta = marcaCarpeta() . '/' . (MARCA_ARCHIVOS[$version] ?? '');
    return isset(MARCA_ARCHIVOS[$version]) && is_file($ruta) ? $ruta : null;
}

/** Ruta del escudo para reportes: el propio o el emblema genérico */
function marcaArchivo(string $version): string
{
    return marcaArchivoPropio($version) ?? realpath(__DIR__ . '/../reportes/recursos/marca-generica') . '/' . MARCA_ARCHIVOS[$version];
}

/**
 * Datos públicos de la marca (sin información sensible): los usa la pantalla de inicio de sesión antes de entrar.
 * Leer antes de preparar otras consultas (Database comparte una sentencia).
 */
function marcaDatos(Database $db): array
{
    $primario = marcaColor(parametro($db, 'INST_COLOR_PRIMARIO', MARCA_COLOR_PRIMARIO), MARCA_COLOR_PRIMARIO);
    $menu = marcaColor(parametro($db, 'INST_COLOR_MENU', MARCA_COLOR_MENU), MARCA_COLOR_MENU);
    $inst = institucion($db);
    $logo = marcaArchivoPropio('logo');
    return [
        'nombre' => (string) ($inst['sistema_nombre'] ?? 'CUERPO DE BOMBEROS'),
        'siglas' => (string) ($inst['sistema_siglas'] ?? 'CB'),
        'slogan' => (string) ($inst['sistema_slogan'] ?? ''),
        'color_primario' => $primario,
        'color_menu' => $menu,
        'logo_propio' => $logo !== null,
        // cambia cuando se sube otro escudo: el navegador no usa la copia anterior
        'logo_version' => $logo ? (string) filemtime($logo) : 'generico',
    ];
}

/** Datos de la institución para los reportes antiguos (claves de sus plantillas) */
function marcaDatosReporte(Database $db): array
{
    $i = institucion($db);
    $v = fn(string $k) => (string) ($i[$k] ?? '');
    return [
        'INSTITUTION_FULL_NAME' => mb_strtoupper($v('sistema_nombre')),
        'INSTITUTION_NAME' => mb_strtoupper($v('sistema_nombre')),
        'sistema_header' => $v('sistema_nombre'),
        'sistema_ruc' => $v('sistema_ruc'),
        'sistema_slogan' => $v('sistema_slogan'),
        'sistema_ciudad' => $v('sistema_ciudad'),
        'sistema_direccion' => $v('sistema_direccion'),
        'sistema_telefono' => $v('sistema_telefono'),
        'sistema_correo' => $v('sistema_correo'),
        'sistema_sitioweb' => $v('sistema_sitioweb'),
        'SYSTEM_FACEBOOK_URI' => $v('sistema_facebook'),
        'SYSTEM_TWITTER_URI' => $v('sistema_twitter'),
        'REPORT_HEADER_IMG_PATH' => marcaArchivo('logo'),
    ];
}

/**
 * Valida la imagen subida (PNG, JPG o WEBP, hasta MARCA_LOGO_MAX_MB y al menos MARCA_LOGO_MIN_PX de lado).
 * Devuelve [ancho, alto, tipo IMAGETYPE_*]. Lanza ValidacionException.
 */
function marcaValidarImagen(?array $archivo): array
{
    if (!$archivo || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        throw new ValidacionException('Adjunte la imagen del escudo');
    }
    if (($archivo['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new ValidacionException('No se pudo recibir la imagen (código ' . $archivo['error'] . '); intente de nuevo');
    }
    if (($archivo['size'] ?? 0) > MARCA_LOGO_MAX_MB * 1024 * 1024) {
        throw new ValidacionException('La imagen supera ' . MARCA_LOGO_MAX_MB . ' MB');
    }
    $info = @getimagesize((string) ($archivo['tmp_name'] ?? ''));
    if (!$info || !in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP], true)) {
        throw new ValidacionException('El escudo debe ser una imagen PNG, JPG o WEBP (de preferencia PNG con fondo transparente)');
    }
    if (min($info[0], $info[1]) < MARCA_LOGO_MIN_PX) {
        throw new ValidacionException('La imagen es muy pequeña: al menos ' . MARCA_LOGO_MIN_PX . ' px de lado');
    }
    return [$info[0], $info[1], $info[2]];
}

/** Lienzo de $ancho x $alto transparente (o de $fondo RGB) */
function marcaLienzo(int $ancho, int $alto, ?array $fondo = null): GdImage
{
    $im = imagecreatetruecolor($ancho, $alto);
    imagealphablending($im, false);
    imagesavealpha($im, true);
    $color = $fondo ? imagecolorallocate($im, ...$fondo) : imagecolorallocatealpha($im, 0, 0, 0, 127);
    imagefilledrectangle($im, 0, 0, $ancho - 1, $alto - 1, $color);
    imagealphablending($im, true);
    return $im;
}

/** Copia $origen dentro de $destino, ajustada a la caja ($x, $y, $ancho, $alto) y centrada (o a la derecha) */
function marcaPegar(GdImage $destino, GdImage $origen, int $x, int $y, int $ancho, int $alto, bool $derecha = false): void
{
    [$w, $h] = marcaMedidas(imagesx($origen), imagesy($origen), $ancho, $alto, true);
    $dx = $derecha ? $x + $ancho - $w : $x + intdiv($ancho - $w, 2);
    imagecopyresampled($destino, $origen, $dx, $y + intdiv($alto - $h, 2), 0, 0, $w, $h, imagesx($origen), imagesy($origen));
}

/** Aclara una imagen sobre blanco: $porcentaje = cuánto del original se ve (18 = marca de agua) */
function marcaAclarar(GdImage $im, int $porcentaje): GdImage
{
    $blanco = marcaLienzo(imagesx($im), imagesy($im), [255, 255, 255]);
    imagecopymerge($blanco, $im, 0, 0, 0, 0, imagesx($im), imagesy($im), $porcentaje);
    return $blanco;
}

/**
 * Guarda el escudo subido y genera sus versiones para la interfaz y los reportes. El anterior pasa a
 * institucion/historico/ con fecha y hora. Devuelve las rutas generadas.
 */
function marcaGuardarLogo(string $tmp): array
{
    $info = @getimagesize($tmp);
    $origen = match ($info[2] ?? 0) {
        IMAGETYPE_PNG => @imagecreatefrompng($tmp),
        IMAGETYPE_JPEG => @imagecreatefromjpeg($tmp),
        IMAGETYPE_WEBP => @imagecreatefromwebp($tmp),
        default => false,
    };
    if (!$origen) {
        throw new ValidacionException('No se pudo leer la imagen del escudo');
    }
    $carpeta = marcaCarpeta();
    if (!is_dir("$carpeta/historico") && !@mkdir("$carpeta/historico", 0750, true) && !is_dir("$carpeta/historico")) {
        throw new RuntimeException("No se pudo crear la carpeta $carpeta (revise los permisos de DOCS_DIR)");
    }
    marcaArchivarLogo();
    // Escudo (PNG con transparencia), a lo más MARCA_LOGO_MAX_PX
    [$w, $h] = marcaMedidas(imagesx($origen), imagesy($origen), MARCA_LOGO_MAX_PX, MARCA_LOGO_MAX_PX);
    $logo = marcaLienzo($w, $h);
    imagecopyresampled($logo, $origen, 0, 0, 0, 0, $w, $h, imagesx($origen), imagesy($origen));
    imagepng($logo, "$carpeta/logo.png", 9);
    // Encabezado de los reportes: caja 3:1 (la plantilla lo muestra a 180 x 64 px), escudo a la derecha
    $enc = marcaLienzo(540, 180);
    marcaPegar($enc, $logo, 0, 0, 540, 180, true);
    imagepng($enc, "$carpeta/encabezado.png", 9);
    // Marcas de agua sobre blanco, como las del formato original
    $agua = marcaLienzo(772, 780, [255, 255, 255]);
    marcaPegar($agua, $logo, 20, 20, 732, 740);
    imagejpeg(marcaAclarar($agua, 18), "$carpeta/marca-agua.jpg", 88);
    imagejpeg(marcaAclarar($agua, 9), "$carpeta/marca-agua-tenue.jpg", 88);
    return array_map(fn($f) => "$carpeta/$f", MARCA_ARCHIVOS);
}

/** Mueve el escudo propio (y sus versiones) al histórico; la institución vuelve al emblema genérico */
function marcaArchivarLogo(): bool
{
    $carpeta = marcaCarpeta();
    $sello = date('Ymd-His');
    $habia = false;
    foreach (MARCA_ARCHIVOS as $archivo) {
        if (is_file("$carpeta/$archivo")) {
            if (!is_dir("$carpeta/historico")) {
                @mkdir("$carpeta/historico", 0750, true);
            }
            $base = pathinfo($archivo, PATHINFO_FILENAME);
            rename("$carpeta/$archivo", "$carpeta/historico/{$base}_$sello." . pathinfo($archivo, PATHINFO_EXTENSION));
            $habia = true;
        }
    }
    return $habia;
}
