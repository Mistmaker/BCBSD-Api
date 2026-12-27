<?php
/*
 * Libro de Excel (.xlsx) mínimo, sin bibliotecas ni la extensión zip: hojas con textos, números, fechas, horas y fórmulas.
 * Celda: valor suelto o ['v' => valor, 'f' => fórmula sin "=", 'e' => estilo]. Estilos: titulo, texto, fecha, hora, dinero.
 */
const XLSX_ESTILOS = ['normal' => 0, 'titulo' => 1, 'texto' => 2, 'fecha' => 3, 'hora' => 4, 'dinero' => 5];

/** 1 -> A, 27 -> AA */
function xlsxColumna(int $n): string
{
    for ($c = ''; $n > 0; $n = intdiv($n - 1, 26)) {
        $c = chr(65 + ($n - 1) % 26) . $c;
    }
    return $c;
}

/** Fecha 'AAAA-MM-DD' como número de serie de Excel */
function xlsxFecha(string $fecha): int
{
    return (int) round((strtotime("$fecha UTC") - strtotime('1899-12-30 UTC')) / 86400);
}

function xlsxTexto(string $t): string
{
    return htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $t), ENT_QUOTES | ENT_XML1, 'UTF-8');
}

function xlsxCelda(string $ref, $c): string
{
    $c = is_array($c) ? $c : ['v' => $c];
    $v = $c['v'] ?? null;
    $e = $c['e'] ?? 'normal';
    if ($v !== null && $v !== '' && $e === 'fecha') {
        $v = xlsxFecha((string) $v);
    } elseif ($v !== null && $v !== '' && $e === 'hora') {
        $v = ((int) substr((string) $v, 0, 2) * 60 + (int) substr((string) $v, 3, 2)) / 1440;
    }
    $s = XLSX_ESTILOS[$e] ? ' s="' . XLSX_ESTILOS[$e] . '"' : '';
    if (isset($c['f'])) {
        $num = is_int($v) || is_float($v);
        return "<c r=\"$ref\"$s" . ($num ? '' : ' t="str"') . '><f>' . xlsxTexto($c['f']) . '</f><v>' . xlsxTexto((string) $v) . '</v></c>';
    }
    if ($v === null || $v === '') {
        return $s ? "<c r=\"$ref\"$s/>" : '';
    }
    return is_int($v) || is_float($v) ? "<c r=\"$ref\"$s><v>$v</v></c>"
        : "<c r=\"$ref\"$s t=\"inlineStr\"><is><t xml:space=\"preserve\">" . xlsxTexto((string) $v) . '</t></is></c>';
}

/** $hojas: nombre => ['anchos' => [col => ancho], 'filas' => [[celda, ...], ...]]. Devuelve los bytes del .xlsx. */
function xlsxLibro(array $hojas): string
{
    $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
    $ns = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    $archivos = [];
    $lista = $rels = $tipos = '';
    $n = 0;
    foreach ($hojas as $nombre => $hoja) {
        $n++;
        $cols = '';
        foreach ($hoja['anchos'] ?? [] as $c => $ancho) {
            $cols .= "<col min=\"$c\" max=\"$c\" width=\"$ancho\" customWidth=\"1\"/>";
        }
        $filas = '';
        foreach (array_values($hoja['filas']) as $i => $fila) {
            $r = $i + 1;
            $celdas = '';
            foreach (array_values($fila) as $j => $c) {
                $celdas .= xlsxCelda(xlsxColumna($j + 1) . $r, $c);
            }
            $filas .= "<row r=\"$r\">$celdas</row>";
        }
        $archivos["xl/worksheets/sheet$n.xml"] = "$x<worksheet xmlns=\"$ns\">" . ($cols ? "<cols>$cols</cols>" : '') . "<sheetData>$filas</sheetData></worksheet>";
        $lista .= '<sheet name="' . xlsxTexto(mb_substr((string) $nombre, 0, 31)) . "\" sheetId=\"$n\" r:id=\"rId$n\"/>";
        $rels .= "<Relationship Id=\"rId$n\" Type=\"$rel/worksheet\" Target=\"worksheets/sheet$n.xml\"/>";
        $tipos .= "<Override PartName=\"/xl/worksheets/sheet$n.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/>";
    }
    $xf = fn(int $fmt, int $fuente = 0, string $extra = '') => "<xf numFmtId=\"$fmt\" fontId=\"$fuente\" fillId=\"0\" borderId=\"0\" xfId=\"0\" applyNumberFormat=\"1\" applyFont=\"1\"" . ($extra ? " applyAlignment=\"1\">$extra</xf>" : '/>');
    $archivos['xl/styles.xml'] = "$x<styleSheet xmlns=\"$ns\"><numFmts count=\"1\"><numFmt numFmtId=\"164\" formatCode=\"dd/mm/yyyy\"/></numFmts>"
        . '<fonts count="2"><font><sz val="10"/><name val="Calibri"/></font><font><b/><sz val="10"/><name val="Calibri"/></font></fonts>'
        . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="6">' . $xf(0) . $xf(0, 1, '<alignment horizontal="center" vertical="center" wrapText="1"/>') . $xf(49) . $xf(164) . $xf(20) . $xf(2) . '</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    $archivos['xl/workbook.xml'] = "$x<workbook xmlns=\"$ns\" xmlns:r=\"$rel\"><sheets>$lista</sheets></workbook>";
    $archivos['xl/_rels/workbook.xml.rels'] = "$x<Relationships xmlns=\"http://schemas.openxmlformats.org/package/2006/relationships\">$rels<Relationship Id=\"rIdE\" Type=\"$rel/styles\" Target=\"styles.xml\"/></Relationships>";
    $archivos['_rels/.rels'] = "$x<Relationships xmlns=\"http://schemas.openxmlformats.org/package/2006/relationships\"><Relationship Id=\"rId1\" Type=\"$rel/officeDocument\" Target=\"xl/workbook.xml\"/></Relationships>";
    $archivos = ['[Content_Types].xml' => "$x<Types xmlns=\"http://schemas.openxmlformats.org/package/2006/content-types\"><Default Extension=\"rels\" ContentType=\"application/vnd.openxmlformats-package.relationships+xml\"/><Default Extension=\"xml\" ContentType=\"application/xml\"/>"
        . "<Override PartName=\"/xl/workbook.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml\"/><Override PartName=\"/xl/styles.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml\"/>$tipos</Types>"] + $archivos;
    return xlsxZip($archivos);
}

/** Archivo ZIP comprimido: ruta => contenido */
function xlsxZip(array $archivos): string
{
    $cuerpo = $indice = '';
    foreach ($archivos as $ruta => $datos) {
        $z = gzdeflate($datos);
        // versión, banderas, método (8 = deflate), hora, fecha (1980-01-01), CRC, tamaños, largo del nombre, extra
        $comun = pack('vvvvvVVVvv', 20, 0, 8, 0, 33, crc32($datos), strlen($z), strlen($datos), strlen($ruta), 0);
        $indice .= "PK\x01\x02" . pack('v', 20) . $comun . pack('vvvVV', 0, 0, 0, 0, strlen($cuerpo)) . $ruta;
        $cuerpo .= "PK\x03\x04" . $comun . $ruta . $z;
    }
    $n = count($archivos);
    return $cuerpo . $indice . "PK\x05\x06" . pack('vvvvVVv', 0, 0, $n, $n, strlen($indice), strlen($cuerpo), 0);
}
