<?php
/*
 * PDF de la hoja 002 con el formato oficial (SNS-MSP/HCU-Anexo2/2022, A4, 2 páginas). La cuadrícula, los rótulos y las figuras están en
 * reportes/formatos/aph/hoja002.json (coordenadas en puntos); aquí solo se escribe cada dato en su celda. Lo que no cabe en el papel
 * (más filas o un texto largo) sale completo en una hoja de continuación.
 */
require_once __DIR__ . '/atencionAph.php';
require_once __DIR__ . '/reporte.php';
require_once __DIR__ . '/../vendor/autoload.php';

const HOJA002_COLORES = ['amarillo' => [255, 245, 140], 'verde' => [204, 255, 204], 'azul' => [153, 204, 255], 'linea' => [51, 51, 51], 'blanco' => [255, 255, 255]];
/** Casillero que corresponde a cada celda amarilla de la página 1, en orden (de arriba abajo, de izquierda a derecha). '' = no es una marca */
const HOJA002_CASILLAS = ['TRAUMA', 'OBSTETRICO', 'CLINICA', 'SALUD_MENTAL', '=CEDULA', '=PASAPORTE', '=CARNET DE REFUGIADO', '=SIN IDENTIFICACION', '', '=HORAS', '=DIAS', '=MESES', '=AÑOS', '=IGNORADO',
    'ISSFA', 'ISSPOL', 'IESS', 'SEGURO_NINGUNO', 'SEGURO_PRIVADO', 'SPPAT', '=ALERGIAS', 'DISC_AUDITIVA', 'DISC_VISUAL', 'DISC_FISICA', 'DISC_INTELECTUAL', 'DISC_PSICOSOCIAL',
    'PUPILA_OD_SI', 'PUPILA_OD_NO', 'PUPILA_OI_SI', 'PUPILA_OI_NO', 'ISOCORIA', 'ANISOCORIA', 'MIOSIS', 'MIDRIASIS',
    'EF_CARA', 'EF_CRANEO', 'EF_CUELLO', 'EF_TORAX', 'EF_ABDOMEN', 'EF_PELVIS', 'EF_COLUMNA', 'EF_EXT_SUPERIORES', 'EF_EXT_INFERIORES', 'EF_SIN_PATOLOGIA',
    'VA_MANUAL', 'VA_CANULA_OF', 'VA_CANULA_NF', 'VA_SUPRAGLOTICO', 'VA_INTUBACION', 'VA_CRICOTIROIDEA', 'VTP', 'VENT_MANUAL', 'CANULA_NASAL', 'MASCARILLA', 'BVM', 'VENT_MECANICA',
    'MODO_ASISTIDO', 'MODO_ESPONTANEO', 'PRESION_DIRECTA', 'VENDAJE_COMPRESIVO', 'INTRAVENOSO', 'INTRAOSEO', 'TORNIQUETE',
    'COLLAR_CERVICAL', 'FERULAS_RIGIDAS', 'FEL', 'CHALECO_EXTRICACION', 'FERULA_TRACCION', 'INMOVILIZACION_OTRA', 'DESCOMPRESION_TORACICA', 'SONDAJE_VESICAL', 'LAVADO_GASTRICO', 'EKG',
    'VIOLENCIA', 'ACCIDENTE', 'AUTOAGRESION', 'AT_VEHICULAR', 'AT_MOTO', 'AT_BICICLETA', 'AT_OTRO', 'AT_CONDUCTOR', 'TR_AGRESION_FISICA', 'TR_AGRESION_INTRAFAMILIAR', 'TR_AGRESION_SEXUAL', 'TR_CUERPO_EXTRANO',
    'AT_PASAJERO', 'AT_ASIENTO_DELANTERO', 'AT_ASIENTO_TRASERO', 'AT_EYECTADO', 'AT_CAIDO', 'AT_PEATON', 'AT_ATROPELLO', 'TR_SUMERSION', 'TR_EXPLOSION', 'TR_APLASTAMIENTO', 'TR_ELECTROCUSION',
    'AT_IMPACTO_FRONTAL', 'AT_IMPACTO_LATERAL', 'AT_IMPACTO_POSTERIOR', 'AT_VOLCAMIENTO', 'AT_ATRAPADO', 'TR_ARMA_FUEGO', 'TR_ARMA_CORTANTE', 'TR_ARMA_PUNZANTE', 'TR_AMPUTACION',
    'AT_AIRBAG', 'AT_CINTURON', 'AT_CASCO', 'AT_CHALECO_AIRBAG', 'AT_ROPA_PROTECCION', 'TR_OTROS', 'TR_CAIDA'];

/** Escribe en las celdas del formato y junta lo que no cabe */
final class Hoja002Pdf
{
    /** @var array<string, string[]> título => líneas que pasan a la hoja de continuación */
    public array $continuacion = [];

    public function __construct(private TCPDF $pdf) {}

    /** Texto en una celda [x0, x1] de altura $h, reduciendo la letra hasta que quepa */
    public function celda($texto, float $x0, float $x1, float $y, float $h = 12.5, string $alinea = 'L', float $tam = 7): void
    {
        $t = trim((string) $texto);
        if ($t === '') {
            return;
        }
        $ancho = $x1 - $x0 - 2.5;
        for ($s = $tam; $s > 3.6; $s -= 0.2) {
            $this->pdf->SetFont('helvetica', '', $s);
            if ($this->pdf->GetStringWidth($t) <= $ancho) {
                break;
            }
            $palabra = max(array_map(fn($p) => $this->pdf->GetStringWidth($p), explode(' ', $t)));
            if ($palabra <= $ancho && $this->pdf->GetStringWidth($t) <= $ancho * 1.85 && $s * 2.5 <= $h) { // en dos líneas
                $this->pdf->SetXY($x0 + 1.2, $y);
                if ($this->pdf->getNumLines($t, $ancho) <= 2) {
                    $this->pdf->MultiCell($ancho, $h, $t, 0, $alinea, false, 1, $x0 + 1.2, $y, true, 0, false, false, $h, 'M');
                    return;
                }
            }
        }
        $this->pdf->SetXY($x0 + 1.2, $y);
        $this->pdf->Cell($ancho, $h, $t, 0, 0, $alinea, false, '', $this->pdf->GetStringWidth($t) > $ancho ? 1 : 0, true, 'T', 'M');
    }

    public function x(array $casilla): void
    {
        [$x, $y, $w, $h] = $casilla;
        $this->pdf->SetFont('helvetica', 'B', 8.5);
        $this->pdf->SetXY($x, $y);
        $this->pdf->Cell($w, $h, 'X', 0, 0, 'C', false, '', 0, true, 'T', 'M');
    }

    /** Texto largo sobre los renglones [[x0, x1, y0, y1], ...]; si no cabe se avisa y sale completo en la continuación */
    public function renglones(string $titulo, ?string $texto, array $renglones): void
    {
        if ($texto === null || $texto === '') {
            return;
        }
        $pendiente = explode(' ', str_replace("\n", ' / ', $texto));
        $lineas = null;
        foreach ([7, 6.4, 5.8, 5.2] as $tam) {
            $tam = min($tam, ($renglones[0][3] - $renglones[0][2]) * 0.9);
            $this->pdf->SetFont('helvetica', '', $tam);
            $resto = $pendiente;
            $lineas = [];
            foreach ($renglones as $r) {
                $l = '';
                while ($resto && $this->pdf->GetStringWidth(trim("$l {$resto[0]}")) <= $r[1] - $r[0] - 4) {
                    $l = trim($l . ' ' . array_shift($resto));
                }
                $lineas[] = $l;
            }
            if (!$resto) {
                break;
            }
        }
        if ($resto) {
            $this->continuacion[$titulo] = explode("\n", $texto);
            $lineas[count($lineas) - 1] = '(continúa en la hoja siguiente)';
        }
        foreach ($renglones as $i => [$x0, $x1, $y0, $y1]) {
            $this->pdf->SetXY($x0 + 2, $y0);
            $this->pdf->Cell($x1 - $x0 - 4, $y1 - $y0, $lineas[$i], 0, 0, 'L', false, '', 0, true, 'T', 'M');
        }
    }

    /** Filas de más respecto a las del papel */
    public function sobrantes(string $titulo, array $filas, int $caben, callable $texto): void
    {
        foreach (array_slice($filas, $caben) as $f) {
            $this->continuacion[$titulo][] = $texto($f);
        }
    }
}

function hoja002Num($v): string
{
    return $v === null ? '' : rtrim(rtrim(number_format((float) $v, 3, '.', ''), '0'), '.');
}

/** Dibuja la hoja completa y devuelve el PDF. $a: aphObtener(); $inst: institucion(). */
function hoja002Pdf(array $a, array $inst): TCPDF
{
    $formato = json_decode(file_get_contents(__DIR__ . '/../reportes/formatos/aph/hoja002.json'), true);
    $pdf = new TCPDF('P', 'pt', 'A4', true, 'UTF-8');
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->SetMargins(0, 0, 0);
    $pdf->SetAutoPageBreak(false);
    $pdf->setCellPaddings(0, 0, 0, 0);
    $pdf->SetTitle('Hoja 002 ' . aphReferencia($a));
    $h = new Hoja002Pdf($pdf);
    foreach ($formato['paginas'] as $n => $pagina) {
        $pdf->AddPage();
        foreach ($pagina['rectangulos'] as [$color, $x, $y, $w, $alto]) {
            $pdf->Rect($x, $y, $w, $alto, 'F', [], HOJA002_COLORES[$color]);
        }
        foreach ($pagina['figuras'] as [$vista, $x, $y, $w, $alto]) {
            $pdf->Image(__DIR__ . "/../reportes/recursos/aph/$vista.png", $x, $y, $w, $alto);
        }
        foreach ($pagina['textos'] as [$t, $x, $y, $tam, $negrita, $giro, $ancho]) {
            $pdf->SetFont('helvetica', $negrita ? 'B' : '', $tam);
            if ($giro) {
                $pdf->StartTransform();
                $pdf->Rotate($giro, $x, $y);
            }
            $pdf->Text($x, $y, $t, false, false, true, 0, 0, '', false, '', 0, false, 'L', 'T');
            if ($giro) {
                $pdf->StopTransform();
            }
        }
        $n === 0 ? hoja002Pagina1($h, $pdf, $pagina, $a, $inst) : hoja002Pagina2($h, $pagina['casillas'], $a);
        $pie = ($a['atencion_formulario'] !== null ? 'Formulario ' . $a['atencion_formulario'] . ' · ' : '') . 'Parte ' . $a['parte_numero'] . ' · Paciente ' . $a['atencion_orden'] . ($a['atencion_estado'] === 'BORRADOR' ? ' · BORRADOR' : '');
        $h->celda($pie, 170, 425, 798, 12, 'C', 7);
        if ($a['atencion_estado'] !== 'CERRADA') {
            hoja002Marca($pdf, $a['atencion_estado']);
        }
    }
    hoja002Continuacion($h, $pdf, $a);
    return $pdf;
}

function hoja002Marca(TCPDF $pdf, string $texto): void
{
    $pdf->SetAlpha(0.12);
    $pdf->SetFont('helvetica', 'B', 90);
    $pdf->SetTextColor(191, 4, 17);
    $pdf->StartTransform();
    $pdf->Rotate(50, 298, 421);
    $pdf->SetXY(0, 370);
    $pdf->Cell(595, 100, $texto, 0, 0, 'C');
    $pdf->StopTransform();
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetAlpha(1);
}

function hoja002Pagina1(Hoja002Pdf $h, TCPDF $pdf, array $pagina, array $a, array $inst): void
{
    $casillas = $pagina['casillas'];
    // Encabezado: escudo y nombre de la institución
    [$w, $alto] = getimagesize(marcaArchivo('logo')) ?: [1, 1];
    $f = min(188 / $w, 38 / $alto);
    $pdf->Image(marcaArchivo('logo'), 121 - $w * $f / 2, 52 - $alto * $f / 2, $w * $f, $alto * $f);
    $pdf->SetFont('helvetica', 'B', 11.2);
    foreach ([mb_strtoupper((string) ($inst['sistema_nombre'] ?? '')) => 42, 'HOJA DE ATENCIÓN PRE HOSPITALARIA 002' => 58] as $t => $y) {
        $pdf->SetXY(220, $y);
        $pdf->Cell(350, 14, $t, 0, 0, 'C', false, '', 1);
    }
    // Casilleros
    $propias = ['=' . $a['paciente_tipo_documento'] => true, '=' . $a['paciente_edad_unidad'] => true, '=ALERGIAS' => (bool) $a['alergias']];
    foreach (HOJA002_CASILLAS as $i => $cod) {
        if ($cod !== '' && $cod !== '=' && ($cod[0] === '=' ? ($propias[$cod] ?? false) : array_key_exists($cod, $a['marcas']))) {
            $h->x($casillas[$i]);
        }
    }
    $valor = fn(string $cod) => is_string($a['marcas'][$cod] ?? null) ? $a['marcas'][$cod] : '';
    // A
    foreach ([['atencion_entidad', 23, 136], ['atencion_base', 136, 257], ['atencion_unicodigo', 257, 317.7], ['atencion_ambulancia', 317.7, 416], ['atencion_tipologia', 416, 510], ['atencion_zona', 510, 572]] as [$c, $x0, $x1]) {
        $h->celda($a[$c], $x0, $x1, 100.5, 11, 'C');
    }
    // B
    $h->celda($a['paciente_documento'], 446.5, 572, 131.4, 12.7, 'C', 8);
    foreach (['paciente_primer_apellido', 'paciente_segundo_apellido', 'paciente_primer_nombre', 'paciente_segundo_nombre'] as $i => $c) {
        $h->celda($a[$c], [23, 151.5, 287.6, 423.7][$i], [151.5, 287.6, 423.7, 572][$i], 157, 12.5, 'C', 8);
    }
    $h->celda($a['paciente_sexo'], 56.3, 86.7, 169.5, 12.7, 'C');
    $h->celda($a['paciente_edad'], 144, 189.4, 169.5, 12.7, 'C', 8);
    foreach ([['despacho_fecha', 23, 79], ['despacho_hora', 79, 132], ['evento_direccion', 132, 348], ['evento_escenario', 348, 446.5], ['atencion_fecha', 446.5, 510], ['atencion_hora', 510, 572]] as [$c, $x0, $x1]) {
        $h->celda($a[$c], $x0, $x1, 195, 10.5, $c === 'evento_direccion' ? 'L' : 'C');
    }
    $h->celda($valor('SEGURO_PRIVADO'), 340.5, 438, 217.6, 12.8);
    $h->celda($valor('SPPAT'), 517.7, 572, 217.6, 12.8, 'C');
    // C
    $h->celda($a['alergias_detalle'], 71.5, 219, 250.5);
    $h->renglones('C. INTERROGATORIO', $a['interrogatorio'], [[23, 572, 263.5, 273.8], [23, 572, 273.8, 284.6], [23, 572, 284.6, 294.5], [23, 572, 294.5, 303.5]]);
    // D
    foreach (array_slice($a['signos'], 0, 3) as $i => $s) {
        $y = [346, 357.8, 368.7][$i];
        foreach ([['signo_hora', 23, 56.3], ['signo_fc', 56.3, 79], ['signo_temperatura', 79, 124.3], ['signo_fr', 166.6, 197], ['signo_spo2', 197, 221], ['signo_glucosa', 227, 257.3], ['glasgow_ocular', 257.3, 280], ['glasgow_verbal', 280, 302.7],
            ['glasgow_motor', 302.7, 325.5], ['glasgow_total', 325.5, 347], ['rts_ecg', 355.8, 378.4], ['rts_tas', 378.4, 401], ['rts_fr', 401, 423.7], ['rts_total', 423.7, 445]] as [$c, $x0, $x1]) {
            $h->celda($s[$c], $x0, $x1, $y, 11, 'C');
        }
        $h->celda($s['signo_tas'], 124.3, 143.5, $y, 11, 'R');
        $h->celda($s['signo_tad'], 147, 166.6, $y, 11, 'L');
    }
    $h->sobrantes('D. CONSTANTES VITALES', $a['signos'], 3, fn($s) => "Hora {$s['signo_hora']} · FC {$s['signo_fc']} · T {$s['signo_temperatura']} · TA {$s['signo_tas']}/{$s['signo_tad']} · FR {$s['signo_fr']} · SpO2 {$s['signo_spo2']} · Glucosa {$s['signo_glucosa']}"
        . " · Glasgow {$s['glasgow_ocular']}+{$s['glasgow_verbal']}+{$s['glasgow_motor']} = {$s['glasgow_total']}/15 · RTS {$s['rts_total']}/12");
    // E
    $h->renglones('E. EXAMEN FÍSICO', $a['examen_fisico'], array_map(fn($y, $z) => [23, 572, $y, $z], [412.3, 421.6, 431.6, 441, 449.8], [421.6, 431.6, 441, 449.8, 458.8]));
    // F
    foreach (array_slice($a['diagnosticos'], 0, 2) as $i => $f) {
        $h->celda($f['diagnostico_descripcion'], 44.3, 408.5, [479.3, 487.3][$i], 8, 'L');
        $h->celda($f['diagnostico_cie'], 463, 572, [479.3, 487.3][$i], 8, 'C');
    }
    $h->sobrantes('F. DIAGNÓSTICO PRESUNTIVO', $a['diagnosticos'], 2, fn($f) => trim("{$f['diagnostico_cie']} {$f['diagnostico_descripcion']}"));
    // G
    foreach ([['OXIGENO', 238, 264.9, 529.5], ['PEEP', 174.3, 197, 542.1], ['VOLUMEN_TIDAL', 227, 250, 542.1], ['VENT_FR', 265, 287.7, 542.1], ['FIO2', 302.8, 325.5, 542.1], ['TORNIQUETE', 151.5, 181.7, 567.6], ['CATETER', 280, 325.5, 567.6],
        ['INMOVILIZACION_OTRA', 287.7, 310.3, 580.3], ['AT_OTRO', 204.5, 302.8, 651.7], ['AT_TIEMPO_RESCATE', 315, 348, 677.2], ['TR_OTROS', 401, 454, 690.5], ['TR_CAIDA', 510.2, 572, 690.5]] as [$c, $x0, $x1, $y]) {
        $h->celda($valor($c) . ($c === 'TR_CAIDA' && $valor($c) !== '' ? ' m' : ''), $x0, $x1, $y, 12.5, 'C');
    }
    $h->renglones('G. OTROS PROCEDIMIENTOS', $a['otros_procedimientos'], [[79, 325.5, 605.6, 612.8], [79, 325.5, 612.8, 620]]);
    foreach (array_slice($a['medicacion'], 0, 6) as $i => $f) {
        $y = [542.1, 554.9, 567.6, 580.3, 593, 605.6][$i];
        foreach ([['medicacion_autorizado', 325.5, 393.4], ['medicacion_nombre', 393.4, 463], ['medicacion_dosis', 463, 502.5], ['medicacion_via', 502.5, 532.8], ['medicacion_hora', 532.8, 572]] as [$c, $x0, $x1]) {
            $h->celda($f[$c], $x0, $x1, $y, 12.5, 'C', 6.5);
        }
    }
    $h->sobrantes('G. MEDICACIÓN', $a['medicacion'], 6, fn($f) => implode(' · ', array_filter([$f['medicacion_nombre'], $f['medicacion_dosis'], $f['medicacion_via'], $f['medicacion_hora'], $f['medicacion_autorizado'] ? "Autoriza: {$f['medicacion_autorizado']}" : null])));
    // H: número de la lesión sobre la figura
    $figuras = array_combine(APH_VISTAS, $pagina['figuras']);
    foreach ($a['lesiones'] as $l) {
        [, $x, $y, $w, $alto] = $figuras[$l['lesion_vista']];
        $cx = $x + $w * $l['lesion_x'] / 100;
        $cy = $y + $alto * $l['lesion_y'] / 100;
        $pdf->Circle($cx, $cy, 4.2, 0, 360, 'DF', ['width' => 0.5, 'color' => [191, 4, 17]], [255, 255, 255]);
        $pdf->SetFont('helvetica', 'B', 5.5);
        $pdf->SetTextColor(191, 4, 17);
        $pdf->SetXY($cx - 5, $cy - 4);
        $pdf->Cell(10, 8, (string) $l['lesion_tipo'], 0, 0, 'C', false, '', 0, true, 'T', 'M');
        $pdf->SetTextColor(0, 0, 0);
    }
}

function hoja002Pagina2(Hoja002Pdf $h, array $casillas, array $a): void
{
    $marcar = function (int $i, $si) use ($h, $casillas): void {
        if ($si) {
            $h->x($casillas[$i]);
        }
    };
    $firma = fn(string $rol) => array_values(array_filter($a['firmas'], fn($f) => $f['firma_rol'] === $rol))[0] ?? ['firma_apellidos' => '', 'firma_nombres' => '', 'firma_documento' => '', 'firma_cargo' => ''];
    // I
    if ($o = $a['obstetricia']) {
        $marcar(0, $o['obs_tipo'] === 'PARTO');
        $marcar(1, $o['obs_tipo'] === 'ABORTO');
        $marcar(2, $o['obs_expulsivo']);
        $marcar(3, $o['obs_membranas'] === 'INTEGRAS');
        $marcar(4, $o['obs_membranas'] === 'ROTAS');
        if ($o['obs_movimiento_fetal'] !== null) {
            $h->x($o['obs_movimiento_fetal'] ? [295.5, 54.7, 8, 12.6] : [318.5, 54.7, 7, 12.6]);
        }
        foreach ([['obs_fum', 80, 147, 42.3], ['obs_semanas', 191.6, 229, 42.3], ['obs_gestas', 266, 296, 42.3], ['obs_partos', 333, 365, 42.3], ['obs_abortos', 402.6, 432, 42.3], ['obs_cesareas', 469.5, 499, 42.3],
            ['obs_tiempo_ruptura', 199, 229, 54.7], ['obs_fc_fetal', 395, 417.6, 54.7], ['obs_presentacion', 80, 147, 67.3], ['obs_dilatacion', 191.6, 214, 67.3], ['obs_borramiento', 258.7, 281, 67.3], ['obs_plano', 310.8, 333, 67.3],
            ['obs_altura_uterina', 395, 417.6, 67.3], ['obs_score_mama', 417.6, 439.6, 79.7], ['rn_fecha', 65.4, 110, 79.7], ['rn_hora', 154.6, 191.7, 79.7], ['rn_apgar_1', 251.3, 273, 79.7], ['rn_apgar_5', 318.4, 350, 79.7], ['rn_sexo', 395.1, 417.6, 79.7]] as [$c, $x0, $x1, $y]) {
            $h->celda($o[$c], $x0, $x1, $y, 12, 'C');
        }
    }
    foreach (array_slice($a['contracciones'], 0, 2) as $i => $f) {
        foreach ([['contraccion_hora', 454.6, 491.8], ['contraccion_duracion', 491.8, 529], ['contraccion_frecuencia', 529, 566]] as [$c, $x0, $x1]) {
            $h->celda($f[$c], $x0, $x1, [67.3, 79.7][$i], 12, 'C');
        }
    }
    $h->sobrantes('I. CONTRACCIONES UTERINAS', $a['contracciones'], 2, fn($f) => "Hora {$f['contraccion_hora']} · Duración {$f['contraccion_duracion']} · Frecuencia {$f['contraccion_frecuencia']}");
    // J
    if ($p = $a['pcr']) {
        $marcar(7, $p['pcr_presenciado'] === true);
        $marcar(8, $p['pcr_presenciado'] === false);
        foreach (['pcr_entrenado', 'pcr_lego', 'pcr_via_publica', 'pcr_ambulancia', 'pcr_terapia_electrica', 'pcr_medicacion', 'pcr_basico', 'pcr_avanzado'] as $i => $c) {
            $marcar(9 + $i, $p[$c]);
        }
        $h->celda($p['pcr_minutos_previo'] === null ? '' : $p['pcr_minutos_previo'] . ' min', 132.3, 162, 124.6, 12.5, 'C');
        $h->celda($p['pcr_hora_inicio'], 206.7, 244, 124.6, 12.5, 'C');
        $h->celda($p['pcr_hora_final'], 310.9, 343, 124.6, 12.5, 'C');
        $h->renglones('J. PARO: OBSERVACIONES', $p['pcr_observaciones'], [[80, 566, 137.2, 149]]);
    }
    // K
    if ($k = $a['estabilizacion']) {
        $f = $firma('ESTABILIZA');
        foreach ([[$k['est_establecimiento'], 87.6, 288.5, 169.7], [$k['est_servicio'], 318.4, 432, 169.7], [$k['est_fecha'], 462, 506.7, 169.7], [$k['est_hora'], 529, 566, 169.7],
            [$f['firma_apellidos'], 132.3, 221.6, 182], [$f['firma_nombres'], 258.7, 343, 182], [$f['firma_cargo'], 395, 469.5, 182]] as [$t, $x0, $x1, $y]) {
            $h->celda($t, $x0, $x1, $y);
        }
        $h->renglones('K. ESTABILIZACIÓN: CAUSA', $k['est_causa'], [[58, 469.5, 194.5, 207], [29, 469.5, 207, 219.5], [29, 469.5, 219.5, 231]]);
    }
    // L (en "quien recibe" el papel pone primero los nombres)
    if ($a['pertenencias']) {
        $e = $firma('ENTREGA PERTENENCIAS');
        $r = $firma('RECIBE PERTENENCIAS');
        foreach ([[$e['firma_apellidos'], $e['firma_nombres'], $e['firma_cargo'], 252], [$r['firma_nombres'], $r['firma_apellidos'], $r['firma_cargo'], 276.8]] as [$t1, $t2, $t3, $y]) {
            $h->celda($t1, 132.3, 221.6, $y, 24.8);
            $h->celda($t2, 258.7, 343, $y, 24.8);
            $h->celda($t3, 395, 469.5, $y, 24.8);
        }
        $h->renglones('L. PERTENENCIAS', $a['pertenencias']['per_descripcion'], [[72.8, 469.5, 301.7, 307.6], [72.8, 469.5, 307.6, 313.5]]);
    }
    // M
    foreach (array_slice($a['insumos'], 0, 12) as $i => $f) {
        [$x0, $x1, $x2, $x3] = [[43, 117.5, 169.5, 206.7], [221.6, 296, 350.6, 387.7], [402.6, 477, 529, 566]][intdiv($i, 4)];
        $y = 346.7 + 12.5 * ($i % 4);
        $h->celda($f['insumo_nombre'], $x0, $x1, $y, 12, 'L', 6);
        $h->celda($f['insumo_presentacion'], $x1, $x2, $y, 12, 'L', 6);
        $h->celda(hoja002Num($f['insumo_cantidad']), $x2, $x3, $y, 12, 'C');
    }
    $h->sobrantes('M. DESCARGO DE MEDICAMENTOS Y DISPOSITIVOS MÉDICOS', $a['insumos'], 12, fn($f) => implode(' · ', array_filter([$f['insumo_nombre'], $f['insumo_presentacion'], hoja002Num($f['insumo_cantidad'])])));
    // N
    $h->renglones('N. OBSERVACIONES', $a['observaciones'], array_map(fn($y, $z) => [29, 566, $y, $z], [416.7, 429.2, 441.7, 454.2, 466.7], [429.2, 441.7, 454.2, 466.7, 478]));
    // O
    if ($f = $a['acompanante']) {
        foreach (['CEDULA' => 17, 'PASAPORTE' => 18, 'CARNET DE REFUGIADO' => 20, 'SIN IDENTIFICACION' => 21] as $t => $i) {
            $marcar($i, $f['aco_tipo_documento'] === $t);
        }
        $h->celda($f['aco_documento'], 439.6, 566, 498.8, 12.5, 'C', 8);
        foreach ([['aco_primer_apellido', 29, 95], ['aco_segundo_apellido', 95, 162], ['aco_primer_nombre', 162, 229], ['aco_segundo_nombre', 229, 296], ['aco_parentesco', 296, 432], ['aco_telefono', 432, 566]] as [$c, $x0, $x1]) {
            $h->celda($f[$c], $x0, $x1, 524, 11.5, 'C');
        }
    }
    // P y Q
    $filas = ['OPERADOR' => [80, 206.7, 296, 568.7], 'PROFESIONAL 1' => [80, 206.7, 296, 581.5], 'PROFESIONAL 2' => [80, 206.7, 296, 595.5], 'PROFESIONAL 3' => [80, 206.7, 296, 608],
        'RADIO DESPACHADOR' => [350.6, 462, 566, 568.7], 'EVALUADOR PREHOSPITALAR' => [350.6, 462, 566, 581.5]];
    foreach ($a['equipo'] as $f) {
        [$x0, $x1, $x2, $y] = $filas[$f['equipo_rol']];
        $h->celda($f['equipo_apellidos'], $x0, $x1, $y, 12);
        $h->celda($f['equipo_nombres'], $x1, $x2, $y, 12);
    }
    $h->celda(hoja002Num($a['km_salida']), 343, 424.8, 608, 11.5, 'C');
    $h->celda(hoja002Num($a['km_llegada']), 424.8, 506.7, 608, 11.5, 'C');
    $h->celda($a['hora_en_base'], 506.7, 566, 608, 11.5, 'C');
    // R
    $marcar(23, $a['destino_signos_vitales'] === 'PRESENCIA');
    $marcar(24, $a['destino_signos_vitales'] === 'AUSENCIA');
    $marcar(25, $a['destino_atendido_lugar']);
    $marcar(26, $a['destino_trasladado']);
    if ($a['destino_amerita_traslado'] !== null) {
        $h->x($a['destino_amerita_traslado'] ? [177, 640.3, 14.7, 14.4] : [206.7, 640.3, 14.9, 14.4]);
    }
    $h->celda($a['destino_establecimiento'], 110, 303.4, 654.9, 14);
    $h->celda($a['destino_hora_llegada'], 387.7, 417.6, 654.9, 14, 'C');
    $h->celda($a['destino_hora_firma'], 462, 492, 654.9, 14, 'C');
    foreach (['RECIBE PACIENTE' => 669, 'ENTREGA PACIENTE' => 697.7] as $rol => $y) {
        $f = $firma($rol);
        $h->celda($f['firma_apellidos'], 117.4, 221.6, $y, 14);
        $h->celda($f['firma_nombres'], 258.7, 358, $y, 14);
        $h->celda($f['firma_cargo'], 410, 492, $y, 14);
    }
    // S
    $marcar(27, $a['rehusa_atencion']);
    $marcar(28, $a['rehusa_traslado']);
    $marcar(29, $a['rehusa_tratamiento']);
    $f = $firma('EXONERA');
    $h->celda($f['firma_apellidos'], 65.4, 169.5, 757.5, 11);
    $h->celda($f['firma_nombres'], 206.7, 303.4, 757.5, 11);
    $h->celda($f['firma_documento'], 380.3, 492, 757.5, 11);
    $h->renglones('S. EXONERACIÓN: OBSERVACIONES', $a['exoneracion_observaciones'], [[80, 492, 768.9, 780], [29, 566, 780, 790.5]]);
}

/** Lo que no cabe en el papel y lo que el papel no tiene: aclaración de transcripción y notas posteriores al cierre */
function hoja002Continuacion(Hoja002Pdf $h, TCPDF $pdf, array $a): void
{
    $c = $h->continuacion;
    if ($a['transcripcion_aclaracion']) {
        $c['ACLARACIÓN DE TRANSCRIPCIÓN'] = explode("\n", $a['transcripcion_aclaracion']);
    }
    if ($a['atencion_estado'] === 'ANULADA') {
        $c['ANULADA'] = [$a['atencion_anulado_motivo']];
    }
    foreach ($a['notas'] as $n) {
        $c['NOTAS ACLARATORIAS POSTERIORES AL CIERRE'][] = "{$n['nota_registro']} · {$n['usuario']}: {$n['nota_texto']}";
    }
    if (!$c) {
        return;
    }
    $pdf->SetMargins(30, 40, 30);
    $pdf->SetAutoPageBreak(true, 50);
    $pdf->AddPage();
    $pdf->SetFont('helvetica', 'B', 11);
    $pdf->MultiCell(0, 16, 'HOJA DE CONTINUACIÓN · Parte ' . $a['parte_numero'] . ' · Paciente ' . $a['atencion_orden'] . "\n" . aphPaciente($a), 0, 'C');
    foreach ($c as $titulo => $lineas) {
        $pdf->Ln(8);
        $pdf->SetFillColor(...HOJA002_COLORES['azul']);
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->MultiCell(0, 15, $titulo, 0, 'L', true, 1, null, null, true, 0, false, true, 15, 'M');
        $pdf->SetFont('helvetica', '', 9);
        foreach ($lineas as $l) {
            $pdf->MultiCell(0, 12, $l, 0, 'L');
        }
    }
}
