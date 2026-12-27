<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../classes/sppat.php';

/** Hoja 002 y planillas del SPPAT: validaciones, avisos y cálculos sin base de datos */
final class AtencionAphTest extends TestCase
{
    private const OPCIONES = [
        'TRAUMA' => ['opcion_seccion' => 'B', 'opcion_grupo' => 'TIPO', 'opcion_etiqueta' => 'Trauma', 'opcion_exclusiva' => null, 'opcion_tipo_valor' => 'NINGUNO', 'opcion_unidad' => null],
        'MIOSIS' => ['opcion_seccion' => 'D', 'opcion_grupo' => 'PUPILAR', 'opcion_etiqueta' => 'Miosis', 'opcion_exclusiva' => 'T', 'opcion_tipo_valor' => 'NINGUNO', 'opcion_unidad' => null],
        'MIDRIASIS' => ['opcion_seccion' => 'D', 'opcion_grupo' => 'PUPILAR', 'opcion_etiqueta' => 'Midriasis', 'opcion_exclusiva' => 'T', 'opcion_tipo_valor' => 'NINGUNO', 'opcion_unidad' => null],
        'TORNIQUETE' => ['opcion_seccion' => 'G', 'opcion_grupo' => 'HEMORRAGIA', 'opcion_etiqueta' => 'Torniquete', 'opcion_exclusiva' => null, 'opcion_tipo_valor' => 'HORA', 'opcion_unidad' => 'hora de aplicación'],
        'AT_MOTO' => ['opcion_seccion' => 'H', 'opcion_grupo' => 'TRANSITO', 'opcion_etiqueta' => 'Moto', 'opcion_exclusiva' => null, 'opcion_tipo_valor' => 'NINGUNO', 'opcion_unidad' => null],
    ];

    private function hoja(array $cambios = []): array
    {
        return aphValidar(json_decode(json_encode($cambios + [
            'fk_vehiculo_id' => 1, 'paciente_tipo_documento' => 'CEDULA', 'paciente_documento' => '1710034065', 'paciente_primer_apellido' => 'uno', 'paciente_primer_nombre' => 'ana', 'paciente_sexo' => 'MUJER',
            'paciente_edad' => 30, 'paciente_edad_unidad' => 'AÑOS', 'despacho_fecha' => '2026-01-10', 'despacho_hora' => '22:40', 'atencion_fecha' => '2026-01-10', 'atencion_hora' => '22:55', 'destino_atendido_lugar' => true,
            'marcas' => ['TRAUMA' => true], 'signos' => [['signo_tas' => 120, 'signo_tad' => 80, 'signo_fr' => 18, 'glasgow_ocular' => 4, 'glasgow_verbal' => 5, 'glasgow_motor' => 6]],
            'diagnosticos' => [['diagnostico_descripcion' => 'contusión']], 'equipo' => [['equipo_rol' => 'PROFESIONAL 1', 'equipo_apellidos' => 'X', 'equipo_nombres' => 'Y']],
        ])), '2026-02-01');
    }

    private function rechaza(array $cambios, string $mensaje): void
    {
        try {
            $this->hoja($cambios);
            $this->fail("Debió rechazar: $mensaje");
        } catch (ValidacionException $e) {
            $this->assertStringContainsString($mensaje, $e->getMessage());
        }
    }

    public function testHojaCompletaSinAvisosNiFaltantes(): void
    {
        $d = $this->hoja();
        $this->assertSame('UNO', $d['cab']['paciente_primer_apellido']);
        $this->assertSame([], aphAvisos($d, self::OPCIONES));
        $this->assertSame([], aphFaltantes($d, true, []));
        $this->assertSame(['el escaneado de la hoja firmada'], aphFaltantes($d, false, []));
        $this->assertSame(15, $d['signos'][0]['glasgow_total']);
        $this->assertSame(12, $d['signos'][0]['rts_total']);
    }

    /** @dataProvider puntajes */
    public function testRts(?int $g, ?int $tas, ?int $fr, ?int $total): void
    {
        $this->assertSame($total, aphRts($g, $tas, $fr)['rts_total']);
    }

    public static function puntajes(): array
    {
        return [[13, 90, 10, 12], [12, 89, 30, 9], [8, 75, 9, 6], [5, 49, 5, 3], [3, 0, 0, 0], [15, 90, 29, 12], [null, 120, 18, null]];
    }

    public function testRechazaLoImposible(): void
    {
        $this->rechaza(['signos' => [['signo_spo2' => 101]]], 'SpO2');
        $this->rechaza(['signos' => [['signo_tas' => 80, 'signo_tad' => 90]]], 'diastólica');
        $this->rechaza(['paciente_edad' => 40, 'paciente_edad_unidad' => 'DIAS'], 'no puede pasar de 31');
        $this->rechaza(['paciente_documento' => '1710034066'], 'Paciente');
        $this->rechaza(['paciente_tipo_documento' => 'SIN IDENTIFICACION'], 'aclaración de transcripción');
        $this->rechaza(['atencion_fecha' => '2026-02-02'], 'futura');
        $this->rechaza(['km_salida' => 10, 'km_llegada' => 9], 'kilometraje');
        $this->rechaza(['despacho_hora' => '25:00'], 'hora');
        $this->rechaza(['insumos' => [['insumo_nombre' => 'GASA']]], 'cantidad');
        $this->rechaza(['insumos' => [['fk_producto_id' => 1, 'insumo_cantidad' => 1], ['fk_producto_id' => 1, 'insumo_cantidad' => 2]]], 'ya está');
        $this->rechaza(['equipo' => [['equipo_rol' => 'OPERADOR', 'equipo_nombres' => 'A'], ['equipo_rol' => 'OPERADOR', 'equipo_nombres' => 'B']]], 'una sola vez');
        $this->rechaza(['lesiones' => [['lesion_tipo' => 16, 'lesion_vista' => 'ANTERIOR', 'lesion_x' => 1, 'lesion_y' => 1]]], 'entre 1 y 15');
    }

    public function testIncoherenciasAvisan(): void
    {
        $avisos = fn(array $c) => implode(' | ', aphAvisos($this->hoja($c), self::OPCIONES));
        $this->assertStringContainsString('Solo corresponde una opción: Miosis / Midriasis', $avisos(['marcas' => ['MIOSIS' => true, 'MIDRIASIS' => true]]));
        $this->assertStringContainsString('Torniquete: falta el dato', $avisos(['marcas' => ['TORNIQUETE' => true]]));
        $this->assertStringContainsString('sección H', $avisos(['marcas' => ['AT_MOTO' => true]]));
        $this->assertStringContainsString('Trasladado: falta el establecimiento, la hora de llegada, quién recibe', $avisos(['destino_atendido_lugar' => false, 'destino_trasladado' => true]));
        $this->assertStringContainsString('Exoneración', $avisos(['rehusa_traslado' => true]));
        $this->assertStringContainsString('anterior al despacho', $avisos(['atencion_hora' => '22:00']));
        $this->assertStringContainsString('valores extremos', $avisos(['signos' => [['signo_fc' => 0]]]));
        $this->assertStringNotContainsString('valores extremos', $avisos(['signos' => [['signo_fc' => 0]], 'pcr' => ['pcr_presenciado' => true]]), 'en un paro, FC 0 es correcto');
        // Cambio de día: 22:55 -> 23:30 -> 00:20 es normal
        $this->assertSame('', $avisos(['destino_hora_llegada' => '23:30', 'hora_en_base' => '00:20']));
        $this->assertStringContainsString('hora en base', $avisos(['hora_en_base' => '20:00']));
        // Con avisos se exige la aclaración
        $d = $this->hoja(['marcas' => ['TRAUMA' => true, 'TORNIQUETE' => true]]);
        $this->assertCount(1, aphFaltantes($d, true, aphAvisos($d, self::OPCIONES)));
    }

    public function testRehusarAtencionNoExigeSignosNiDiagnostico(): void
    {
        $this->assertSame([], aphFaltantes($this->hoja(['rehusa_atencion' => true, 'signos' => [], 'diagnosticos' => [], 'destino_atendido_lugar' => false]), true, []));
    }

    public function testReparteLotesPrimeroElQueCaducaAntes(): void
    {
        $lotes = [['lote_id' => 1, 'existencia_cantidad' => 3], ['lote_id' => 2, 'existencia_cantidad' => 5]];
        $this->assertSame([[1, 3.0], [2, 1.0]], aphRepartirLotes(4, $lotes));
        $this->assertSame([[1, 3.0], [2, 5.0], [null, 2.0]], aphRepartirLotes(10, $lotes));
        $this->assertSame([[null, 1.0]], aphRepartirLotes(1, []));
    }

    public function testCasillasDelFormatoImpreso(): void
    {
        require_once __DIR__ . '/../classes/reporteAtencionAph.php';
        $f = json_decode(file_get_contents(__DIR__ . '/../reportes/formatos/aph/hoja002.json'), true);
        $this->assertCount(count($f['paginas'][0]['casillas']), HOJA002_CASILLAS);
        $sql = file_get_contents(__DIR__ . '/../migrations/aph/01-atenciones.sql');
        foreach (HOJA002_CASILLAS as $c) {
            if ($c !== '' && $c[0] !== '=') {
                $this->assertStringContainsString("'$c'", $sql, "El casillero $c no está en el catálogo");
            }
        }
        $this->assertStringNotContainsString('SANTO DOMINGO', json_encode($f), 'el nombre de la institución sale de la configuración');
    }

    public function testPlanillaIncompletaYMatriz(): void
    {
        $p = ['planilla_reclamo' => 1, 'planilla_formulario' => 'CB-PA-1-P1', 'planilla_cie1' => 'S06', 'planilla_cie2' => null, 'planilla_nacimiento' => '1990-06-15', 'paciente_documento' => '0102030405', 'paciente' => 'UNO ANA & <B>',
            'paciente_primer_apellido' => 'UNO', 'paciente_segundo_apellido' => null, 'paciente_primer_nombre' => 'ANA', 'paciente_segundo_nombre' => null, 'edad' => sppatEdad('1990-06-15', '2026-06-14'), 'evento_fecha' => '2026-06-14',
            'evento_hora' => '18:00', 'evento_ciudad' => 'X', 'atencion_fecha' => '2026-06-14', 'total' => 24.57,
            'detalle' => [['detalle_codigo' => '397153', 'detalle_descripcion' => 'ARRANQUE', 'detalle_tipo' => 'P', 'detalle_cantidad' => 1.0, 'detalle_valor' => 20.57], ['detalle_codigo' => null, 'detalle_descripcion' => 'GASA', 'detalle_tipo' => 'I', 'detalle_cantidad' => 4.0, 'detalle_valor' => null]]];
        $this->assertSame(35, $p['edad']);
        $this->assertContains('el número de formulario 002 impreso en el papel', sppatFaltantes(['planilla_formulario' => null] + $p));
        $this->assertSame(['código, tipo o valor del ítem 2 (GASA)'], sppatFaltantes($p));
        $xlsx = sppatMatriz([$p], ['ruc' => '1790000000001', 'nombre' => 'CB', 'nivel_atencion' => 'III', 'provincia' => 'P', 'ciudad' => 'C', 'direccion' => 'D', 'tipo_atencion' => 'PREHOSPITALARIO']);
        $this->assertSame("PK\x03\x04", substr($xlsx, 0, 4));
        $this->assertSame(['A', 'Z', 'AA', 'AH'], array_map('xlsxColumna', [1, 26, 27, 34]));
        $this->assertSame(46187, xlsxFecha('2026-06-14'));
        $this->assertStringContainsString('UNO ANA &amp; &lt;B&gt;', xlsxCelda('A1', $p['paciente']));
        $this->assertStringContainsString('<v>0.75</v>', xlsxCelda('A1', ['v' => '18:00', 'e' => 'hora']));
    }
}
