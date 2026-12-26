<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../classes/inventario.php';

/** Reglas del inventario sin base de datos */
final class InventarioTest extends TestCase
{
    private function doc(array $c = []): object
    {
        return json_decode(json_encode($c + ['documento_tipo' => 'INGRESO', 'documento_fecha' => '2026-12-20', 'fk_bodega_destino_id' => 1, 'fk_motivo_id' => 1,
            'detalle' => [['fk_producto_id' => 5, 'detalle_cantidad' => '10', 'detalle_costo' => '1.5']]]));
    }

    private function falla(string $texto, array $c): void
    {
        try {
            invDocumentoValidar($this->doc($c), '2026-12-26');
            $this->fail("Debió rechazarse: $texto");
        } catch (ValidacionException $e) {
            $this->assertStringContainsString($texto, $e->getMessage());
        }
    }

    public function testPromedioPonderado(): void
    {
        $this->assertSame(1.5, invPromedio(0, 0, 10, 1.5));
        $this->assertSame(2.0, invPromedio(10, 1.5, 10, 2.5));
        $this->assertSame(1.5, invPromedio(20, 2.0, -10, 2.5), 'anular el segundo ingreso devuelve el promedio anterior');
        $this->assertSame(2.0, invPromedio(5, 2.0, -5, 2.0), 'sin saldo se conserva el último promedio');
    }

    public function testValidaciones(): void
    {
        $d = invDocumentoValidar($this->doc(), '2026-12-26');
        $this->assertSame([10.0, 1.5], [$d['detalle'][0]['cantidad'], $d['detalle'][0]['costo']]);
        $item = ['fk_producto_id' => 5, 'detalle_cantidad' => 1];
        $this->falla('futura', ['documento_fecha' => '2026-12-27']);
        $this->falla('bodega a la que entra', ['fk_bodega_destino_id' => null]);
        $this->falla('de la que sale', ['documento_tipo' => 'EGRESO']);
        $this->falla('deben ser distintas', ['documento_tipo' => 'TRANSFERENCIA', 'fk_bodega_origen_id' => 1]);
        $this->falla('motivo', ['fk_motivo_id' => null]);
        $this->falla('al menos un producto', ['detalle' => []]);
        $this->falla('mayor a 0', ['detalle' => [['detalle_cantidad' => 0] + $item]]);
        $this->falla('ya está en la lista', ['detalle' => [$item, $item]]);
        $this->falla('ya está caducado', ['detalle' => [$item + ['lote_codigo' => 'A', 'lote_caducidad' => '2026-12-01']]]);
        $this->falla('observaciones', ['documento_tipo' => 'AJUSTE']);
        $a = invDocumentoValidar($this->doc(['documento_tipo' => 'AJUSTE', 'documento_observaciones' => 'Conteo', 'detalle' => [['detalle_cantidad' => 0] + $item]]), '2026-12-26');
        $this->assertSame(0.0, $a['detalle'][0]['cantidad']);
    }

    public function testBodegas(): void
    {
        $b = invBodegaValidar((object) ['bodega_nombre' => 'ambulancia 1', 'bodega_tipo' => 'UNIDAD', 'fk_vehiculo_id' => 3, 'fk_bodega_padre_id' => 2]);
        $this->assertSame(['AMBULANCIA 1', 3, 2], [$b['bodega_nombre'], $b['fk_vehiculo_id'], $b['fk_bodega_padre_id']]);
        $this->expectExceptionMessage('Seleccione la unidad');
        invBodegaValidar((object) ['bodega_nombre' => 'X', 'bodega_tipo' => 'UNIDAD']);
    }
}
