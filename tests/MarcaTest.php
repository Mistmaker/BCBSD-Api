<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../classes/marca.php';

final class MarcaTest extends TestCase
{
    public function testColor(): void
    {
        $this->assertSame('#BF0411', marcaColor('#bf0411', '#000000'));
        $this->assertSame('#AABBCC', marcaColor(' #abc ', '#000000'));
        $this->assertSame('#212631', marcaColor('rojo', '#212631'));
        $this->assertSame('#212631', marcaColor(null, '#212631'));
        $this->assertSame('#212631', marcaColor('#12345G', '#212631'));
    }

    public function testMedidasSinDeformar(): void
    {
        $this->assertSame([800, 400], marcaMedidas(1600, 800, 800, 800));
        $this->assertSame([300, 600], marcaMedidas(300, 600, 800, 800), 'no agranda');
        $this->assertSame([90, 180], marcaMedidas(300, 600, 540, 180, true));
        $this->assertSame([540, 135], marcaMedidas(1200, 300, 540, 180, true));
    }

    public function testEmblemaGenericoSinEscudoPropio(): void
    {
        foreach (array_keys(MARCA_ARCHIVOS) as $version) {
            $ruta = marcaArchivo($version);
            $this->assertFileExists($ruta);
            $this->assertStringContainsString('marca-generica', marcaArchivoPropio($version) === null ? $ruta : 'marca-generica');
        }
    }

    public function testNadaPropioDeUnaInstitucionEnLosReportes(): void
    {
        require_once __DIR__ . '/../classes/reporte.php';
        $texto = json_encode(REPORTE_INSTITUCION_POR_DEFECTO, JSON_UNESCAPED_UNICODE);
        $this->assertStringNotContainsStringIgnoringCase('santo domingo', $texto);
        foreach (['reportes/ordenMovilizacion.php', 'reportes/ordenAbastecimiento.php', 'reportes/subjefatura/ubv/hojaActividades.php',
                  'reportes/formatos/ordenMovilizacion.html', 'classes/reporte.php'] as $f) {
            $c = file_get_contents(__DIR__ . '/../' . $f);
            foreach (['BENEMÉRITO', '2360003540001', 'cbsd.gob.ec', '@BomberosSD', 'Juntos hacia el crecimiento'] as $fijo) {
                $this->assertStringNotContainsString($fijo, $c, "$f no debe tener \"$fijo\" escrito: va en Administración > Institución");
            }
        }
    }
}
