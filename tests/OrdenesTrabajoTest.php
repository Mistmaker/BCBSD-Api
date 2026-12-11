<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../classes/ordenesTrabajo.php';

final class OrdenesTrabajoTest extends TestCase
{
    private const TIPOS = ['LAVADA COMPLETA', 'LAVADA SENCILLA'];

    private function orden(array $extra = []): object
    {
        return (object) array_merge([
            'vehiculos' => [3, '5', 3, 0], 'orden_tipo_trabajo' => ' lavada  completa', 'orden_destino' => ' lavadora   cedeño ',
            'orden_fecha_emision' => '2026-06-03T08:13', 'orden_valido_hasta' => '2026-06-30', 'responsable_id' => 7,
            'responsable_cargo' => 'conductor', 'director_id' => '4', 'director_cargo' => 'DIRECTOR ADMINISTRATIVO, ENCARGADO',
        ], $extra);
    }

    public function testNormalizaYQuitaRepetidas(): void
    {
        $d = odtValidar($this->orden(), self::TIPOS);
        $this->assertSame([3, 5], $d['vehiculos']);
        $this->assertSame('LAVADA COMPLETA', $d['tipo']);
        $this->assertSame('LAVADORA CEDEÑO', $d['destino']);
        $this->assertSame('2026-06-03 08:13:00', $d['emision']);
        $this->assertSame('CONDUCTOR', $d['responsable_cargo']);
        $this->assertSame(4, $d['director_id']);
        $this->assertNull($d['observaciones']);
    }

    public function testEdicionUnaSolaUnidad(): void
    {
        $d = odtValidar($this->orden(['vehiculos' => null, 'fk_vehiculo_id' => 9]), self::TIPOS, false);
        $this->assertSame([9], $d['vehiculos']);
    }

    /** @dataProvider invalidas */
    public function testRechaza(array $extra, string $mensaje, bool $multiple = true): void
    {
        try {
            odtValidar($this->orden($extra), self::TIPOS, $multiple);
            $this->fail('Debió rechazar');
        } catch (ValidacionException $e) {
            $this->assertStringContainsString($mensaje, $e->getMessage());
        }
    }

    public static function invalidas(): array
    {
        return [
            [['vehiculos' => []], 'al menos una unidad'],
            [['fk_vehiculo_id' => null], 'Seleccione la unidad', false],
            [['responsable_id' => null], 'responsable'],
            [['orden_tipo_trabajo' => ''], 'tipo de trabajo'],
            [['orden_tipo_trabajo' => 'PINTURA'], 'no está en la lista'],
            [['orden_destino' => '  '], 'destino'],
            [['orden_fecha_emision' => '03/06/2026'], 'emisión'],
            [['orden_valido_hasta' => ''], 'válido hasta'],
            [['orden_valido_hasta' => '2026-06-02'], 'anterior a la fecha de emisión'],
        ];
    }

    public function testValidoHastaPorDefecto(): void
    {
        $this->assertSame('2026-06-30', odtValidoHastaPorDefecto('2026-06-03 08:13'));
        $this->assertSame('2026-12-31', odtValidoHastaPorDefecto('2026-12-11 10:38', 0));
        $this->assertSame('2027-02-28', odtValidoHastaPorDefecto('2027-02-01'));
        $this->assertSame('2026-06-18', odtValidoHastaPorDefecto('2026-06-03 08:13', 15));
    }

    public function testContinuacionDelSistemaAnterior(): void
    {
        $this->assertSame(340, odtContinuacion('2026:340', 2026));
        $this->assertSame(340, odtContinuacion(' 2026 - 340 ', 2026));
        $this->assertSame(0, odtContinuacion('2026:340', 2027)); // otro año: reinicia
        $this->assertSame(0, odtContinuacion('', 2026));
        $this->assertSame(0, odtContinuacion('340', 2026));
    }

    public function testCodigo(): void
    {
        $this->assertSame('CBSD26ODT00341', mantCodigo('cbsd', ODT_TIPO, 341, 2026));
    }
}
