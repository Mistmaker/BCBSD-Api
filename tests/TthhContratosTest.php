<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../classes/tthh.php';

/** Talento Humano: validación de contratos y cambios de puesto (classes/tthh.php). */
final class TthhContratosTest extends TestCase
{
    private function contrato(array $datos): object
    {
        return (object) ($datos + ['contrato_tipo' => 'contrato ocasional', 'contrato_fecha_inicio' => '2026-01-01', 'contrato_fecha_fin' => '2026-12-31']);
    }

    public function testNormalizaElContrato(): void
    {
        $r = tthhValidarContrato($this->contrato(['contrato_regimen' => 'losep', 'contrato_numero' => ' ', 'contrato_baselegal' => ' Art. 58 LOSEP ']));
        $this->assertSame(['CONTRATO OCASIONAL', 'LOSEP', null, '2026-01-01', '2026-12-31', 'Art. 58 LOSEP', null], $r);
    }

    public function testSinPlazo(): void
    {
        $r = tthhValidarContrato($this->contrato(['contrato_tipo' => 'NOMBRAMIENTO DEFINITIVO', 'contrato_fecha_fin' => '']));
        $this->assertNull($r[4]);
    }

    public static function invalidos(): array
    {
        return [
            'sin tipo' => [['contrato_tipo' => ' '], 'tipo de contrato'],
            'sin inicio' => [['contrato_fecha_inicio' => ''], 'fecha de inicio'],
            'fecha imposible' => [['contrato_fecha_inicio' => '2026-02-30'], 'fecha de inicio'],
            'fin inválido' => [['contrato_fecha_fin' => '31/12/2026'], 'fin no es válida'],
            'fin antes del inicio' => [['contrato_fecha_fin' => '2025-12-31'], 'anterior a la de inicio'],
        ];
    }

    /** @dataProvider invalidos */
    public function testRechazaDatosInvalidos(array $datos, string $mensaje): void
    {
        $this->expectException(ValidacionException::class);
        $this->expectExceptionMessage($mensaje);
        tthhValidarContrato($this->contrato($datos));
    }

    public function testNoSeCruzaConOtrosContratos(): void
    {
        $otros = [['contrato_id' => 1, 'contrato_fecha_inicio' => '2025-01-01', 'contrato_fecha_fin' => '2025-12-31']];
        $this->assertSame('2026-01-01', tthhValidarContrato($this->contrato([]), $otros)[3], 'contiguo: no se cruza');
        $this->expectExceptionMessage('se cruzan con otro contrato del funcionario (del 01/01/2025 al 31/12/2025)');
        tthhValidarContrato($this->contrato(['contrato_fecha_inicio' => '2025-12-31']), $otros);
    }

    public function testUnContratoSinPlazoCubreTodoLoQueSigue(): void
    {
        $otros = [['contrato_id' => 1, 'contrato_fecha_inicio' => '2020-01-01', 'contrato_fecha_fin' => null]];
        $this->expectExceptionMessage('sin plazo');
        tthhValidarContrato($this->contrato([]), $otros);
    }

    public function testRenovacionEmpiezaDespuesDelAnterior(): void
    {
        $anterior = ['contrato_id' => 5, 'contrato_fecha_inicio' => '2025-01-01', 'contrato_fecha_fin' => '2025-12-31'];
        $this->assertSame('2026-01-01', tthhValidarContrato($this->contrato([]), [$anterior], $anterior)[3]);
    }

    public function testRenovacionQueEmpiezaAntesDelFinSeRechaza(): void
    {
        $anterior = ['contrato_id' => 5, 'contrato_fecha_inicio' => '2025-01-01', 'contrato_fecha_fin' => '2026-03-31'];
        $this->expectExceptionMessage('después del fin del contrato anterior (31/03/2026)');
        tthhValidarContrato($this->contrato([]), [], $anterior);
    }

    public function testNoSeRenuevaUnContratoSinPlazo(): void
    {
        $this->expectExceptionMessage('no tiene fecha de fin');
        tthhValidarContrato($this->contrato([]), [], ['contrato_id' => 5, 'contrato_fecha_inicio' => '2020-01-01', 'contrato_fecha_fin' => null]);
    }

    public function testLista(): void
    {
        $this->assertSame(['LOSEP', 'CÓDIGO DEL TRABAJO'], tthhLista(' losep | código del trabajo || LOSEP '));
        $this->assertSame([], tthhLista(null));
    }

    private function asignacion(array $cambios = []): array
    {
        return $cambios + ['fk_puesto_id' => 10, 'personal_fecha_ingreso' => '2024-01-01', 'ppersonal_estado' => 'EN FUNCIONES'];
    }

    public function testMovimientoValido(): void
    {
        $o = (object) ['fk_puesto_nuevo' => 11, 'movimiento_fecha' => '2026-12-01', 'movimiento_motivo' => 'Ascenso a sargento', 'movimiento_documento' => ''];
        $this->assertSame(['2026-12-01', 'Ascenso a sargento', null], tthhValidarMovimiento($o, $this->asignacion(), '2026-12-08'));
    }

    public static function movimientosInvalidos(): array
    {
        return [
            'origen cerrado' => [[], ['ppersonal_estado' => 'CAMBIO DE PUESTO'], 'ya no está EN FUNCIONES'],
            'sin puesto' => [['fk_puesto_nuevo' => 0], [], 'puesto nuevo'],
            'mismo puesto' => [['fk_puesto_nuevo' => 10], [], 'mismo que el actual'],
            'fecha futura' => [['movimiento_fecha' => '2026-12-09'], [], 'no puede ser futura'],
            'antes del ingreso' => [['movimiento_fecha' => '2023-12-31'], [], 'anterior al ingreso'],
            'sin motivo' => [['movimiento_motivo' => 'x'], [], 'motivo'],
        ];
    }

    /** @dataProvider movimientosInvalidos */
    public function testMovimientoInvalido(array $datos, array $asignacion, string $mensaje): void
    {
        $o = (object) ($datos + ['fk_puesto_nuevo' => 11, 'movimiento_fecha' => '2026-12-01', 'movimiento_motivo' => 'Ascenso a sargento']);
        $this->expectException(ValidacionException::class);
        $this->expectExceptionMessage($mensaje);
        tthhValidarMovimiento($o, $this->asignacion($asignacion), '2026-12-08');
    }
}
