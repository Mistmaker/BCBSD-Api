<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../classes/inventarioExterno.php';

/** Reglas de la importación de egresos sin base de datos */
final class InventarioExternoTest extends TestCase
{
    private function egreso(): array
    {
        return ['estado' => 'aprobado', 'lineas' => [
            ['linea_id' => 1, 'externo_id' => 10, 'nombre' => 'GUANTES', 'cantidad' => 2.0, 'costo' => 5.0],
            ['linea_id' => 2, 'externo_id' => 11, 'nombre' => 'SUERO', 'cantidad' => 10.0, 'costo' => 1.2]]];
    }

    private function linea(int $producto, $factor, array $recibido): object
    {
        return (object) ['producto_id' => $producto, 'factor' => $factor, 'recibido' => array_map(fn($r) => (object) $r, $recibido)];
    }

    public function testConvierteUnidadesLotesYDiferencias(): void
    {
        $r = extDetalle($this->egreso(), [1 => $this->linea(7, 100, [['cantidad' => 200]]),
            2 => $this->linea(8, 1, [['cantidad' => 6, 'lote_codigo' => 'a', 'lote_caducidad' => '2030-01-01'], ['cantidad' => 3, 'lote_codigo' => 'B', 'lote_caducidad' => '2030-01-01']])]);
        $this->assertSame([200.0, 0.05], [$r['detalle'][0]['detalle_cantidad'], $r['detalle'][0]['detalle_costo']], '2 cajas de 100 a 5.00');
        $this->assertSame(['A', 'B'], [$r['detalle'][1]['lote_codigo'], $r['detalle'][2]['lote_codigo']]);
        $this->assertSame(['SUERO: llegaron 9 de 10'], $r['diferencias']);
    }

    public function testJuntaElMismoProductoConCostoPonderado(): void
    {
        $r = extDetalle($this->egreso(), [1 => $this->linea(7, 1, [['cantidad' => 2]]), 2 => $this->linea(7, 1, [['cantidad' => 10]])]);
        $this->assertCount(1, $r['detalle']);
        $this->assertSame([12.0, round(22 / 12, 6)], [$r['detalle'][0]['detalle_cantidad'], $r['detalle'][0]['detalle_costo']]);
    }

    public function testNoAceptaMasDeLoEgresado(): void
    {
        $this->expectExceptionMessage('se recibieron 3 y el egreso es por 2');
        extDetalle($this->egreso(), [1 => $this->linea(7, 1, [['cantidad' => 3]]), 2 => $this->linea(8, 1, [['cantidad' => 10]])]);
    }

    public function testCambiosEnElOrigen(): void
    {
        $a = $this->egreso();
        $this->assertSame([], extCambios($a, $a));
        $this->assertStringContainsString('ya no existe', extCambios($a, null)[0]);
        $b = $a;
        $b['estado'] = 'digitado';
        $b['lineas'][0]['cantidad'] = 1.0;
        unset($b['lineas'][1]);
        $this->assertSame(['El egreso está en estado digitado', 'GUANTES: la cantidad era 2 y ahora es 1', 'Quitaron SUERO'], extCambios($a, $b));
    }
}
