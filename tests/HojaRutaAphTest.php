<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../classes/hojaRutaAph.php';

/** Validación de la hoja de ruta APH (sin base de datos) */
final class HojaRutaAphTest extends TestCase
{
    private function hoja(array $cambios = []): object
    {
        return json_decode(json_encode($cambios + [
            'fk_parte_id' => 5, 'fk_estacion_id' => 1, 'fk_tipo_emergencia' => 3, 'fk_responsable_atencion' => 10, 'fk_parroquia_id' => 7,
            'aph_hojaruta_direccion' => ' Av.  Principal ', 'aph_hojaruta_hora_salida_estacion' => '2026-12-20T23:50', 'aph_hojaruta_hora_retorno_estacion' => '2026-12-21T00:40',
            'vehiculos' => [['fk_vehiculo' => 4, 'fk_operador' => 11, 'aph_hojaruta_vehiculo_kilometraje_salida' => '100', 'aph_hojaruta_vehiculo_kilometraje_retorno' => '112.5']],
            'pacientes' => [['clave' => 'A', 'aph_hojaruta_paciente_cedula' => '1712345675', 'aph_hojaruta_paciente_sexo' => 'mujer'], ['clave' => 'SIN-DOC-1']],
            'medicamentos' => [['fk_paciente_clave' => 'SIN-DOC-1', 'fk_medicamento_nombre' => 'suero', 'aph_hojaruta_medicamento_cantidad' => '2']],
        ]));
    }

    private function falla(string $texto, array $cambios): void
    {
        try {
            hrValidar($this->hoja($cambios));
            $this->fail("Debió rechazarse: $texto");
        } catch (ValidacionException $e) {
            $this->assertStringContainsString($texto, $e->getMessage());
        }
    }

    public function testNormaliza(): void
    {
        $d = hrValidar($this->hoja());
        $this->assertSame(3, $d['cab']['fk_tipo_emergencia']); // antes se guardaba la estación
        $this->assertSame('2026-12-20', $d['cab']['aph_hojaruta_fecha']);
        $this->assertSame('Av. Principal', $d['cab']['aph_hojaruta_direccion']);
        $this->assertSame('MUJER', $d['pacientes']['A']['aph_hojaruta_paciente_sexo']);
        $this->assertNull($d['pacientes']['SIN-DOC-1']['aph_hojaruta_paciente_cedula']);
        $this->assertSame(['clave' => 'SIN-DOC-1', 'nombre' => 'SUERO', 'presentacion' => null, 'cantidad' => 2.0], $d['medicamentos'][0]);
    }

    public function testSiempreNaceDeUnParteSalvoLasAnteriores(): void
    {
        $this->falla('Seleccione el parte', ['fk_parte_id' => null]);
        $this->assertNull(hrValidar($this->hoja(['fk_parte_id' => null]), false)['cab']['fk_parte_id']);
    }

    public function testValidaciones(): void
    {
        $v = ['fk_vehiculo' => 4, 'fk_operador' => 11];
        $this->falla('no puede ser anterior a la salida', ['aph_hojaruta_hora_retorno_estacion' => '2026-12-20T23:40']);
        $this->falla('Fecha y hora inválida', ['aph_hojaruta_hora_salida_estacion' => '2026-02-30T10:00']);
        $this->falla('al menos una unidad', ['vehiculos' => []]);
        $this->falla('ya está registrado', ['vehiculos' => [$v, $v]]);
        $this->falla('seleccione al operador', ['vehiculos' => [['fk_vehiculo' => 4]]]);
        $this->falla('no puede ser menor', ['vehiculos' => [$v + ['aph_hojaruta_vehiculo_kilometraje_salida' => 20, 'aph_hojaruta_vehiculo_kilometraje_retorno' => 10]]]);
        $this->falla('Paciente 1: identificación', ['pacientes' => [['clave' => 'A', 'aph_hojaruta_paciente_cedula' => '1712345678']]]);
        $this->falla('ya está registrada', ['pacientes' => [['clave' => 'A', 'aph_hojaruta_paciente_cedula' => '1712345675'], ['clave' => 'B', 'aph_hojaruta_paciente_cedula' => '1712345675']]]);
        $this->falla('seleccione a un paciente', ['medicamentos' => [['fk_paciente_clave' => 'X', 'fk_medicamento_nombre' => 'S', 'aph_hojaruta_medicamento_cantidad' => 1]]]);
        $this->falla('mayor a 0', ['medicamentos' => [['fk_paciente_clave' => 'A', 'fk_medicamento_nombre' => 'S', 'aph_hojaruta_medicamento_cantidad' => 0]]]);
    }
}
