<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../classes/identificacion.php';

final class IdentificacionTest extends TestCase
{
    /** @dataProvider cedulas */
    public function testCedula(string $cedula, ?string $error): void
    {
        $e = idErrorCedula($cedula);
        $error === null ? $this->assertNull($e) : $this->assertStringContainsString($error, (string) $e);
    }

    public static function cedulas(): array
    {
        return [
            ['1712345675', null], ['2301234569', null], ['0926687856', null], ['3012345678', null],
            ['1712345670', 'verificador'], ['2512345678', 'provincia'], ['0012345678', 'provincia'],
            ['1762345675', 'tercer dígito'], ['171234567', '10 dígitos'], ['17123456751', '10 dígitos'], ['17A2345675', '10 dígitos'],
        ];
    }

    /** @dataProvider rucs */
    public function testRuc(string $ruc, ?string $error, ?string $tipo = null): void
    {
        $e = idErrorRuc($ruc);
        $error === null ? $this->assertNull($e, (string) $e) : $this->assertStringContainsString($error, (string) $e);
        if ($tipo !== null) {
            $this->assertSame($tipo, idTipoRuc($ruc));
        }
    }

    public static function rucs(): array
    {
        return [
            // persona natural, entidad pública (SRI y otra) y sociedades privadas reales
            ['1712345675001', null, 'NATURAL'], ['1760013210001', null, 'PUBLICO'], ['1768152560001', null, 'PUBLICO'],
            ['1790011674001', null, 'PRIVADO'], ['0990004196001', null, 'PRIVADO'],
            ['1712345670001', 'persona natural'], ['1712345675000', 'establecimiento'], ['1760013210000', 'establecimiento'],
            ['1790011675001', 'verificador'], ['1760013220001', 'verificador'], ['1782345675001', 'tercer dígito'],
            ['2590011674001', 'provincia'], ['179001167400', '13 dígitos'],
        ];
    }

    public function testSociedadesSinVerificador(): void
    {
        // Parámetro ID_RUC_VERIFICAR_SOCIEDADES = NO: solo estructura
        $this->assertNull(idErrorRuc('1790011675001', false));
        $this->assertNotNull(idErrorRuc('1790011675000', false));
        $this->assertNotNull(idErrorRuc('1712345670001', false), 'el de persona natural siempre se verifica');
    }

    public function testTiposYLimpieza(): void
    {
        $this->assertSame('1712345675', idLimpiar(' 171234567-5 '));
        $this->assertSame('CEDULA', idTipo('Cédula'));
        $this->assertSame('CEDULA', idTipo('Licencia'));
        $this->assertSame('SIN DOCUMENTO', idTipo('Sin documento'));
        $this->assertNull(idTipo(''));
        $this->assertTrue(idCedulaValida('171234567-5'));
        $this->assertTrue(idRucValido('1790011674001'));
    }

    public function testErrorSegunTipo(): void
    {
        $this->assertNull(idError('', null));                       // opcional y vacío
        $this->assertSame('ingrese el número de identificación', idError('', 'CEDULA', true));
        $this->assertNull(idError('1712345675', null));              // sin tipo: 10 dígitos = cédula
        $this->assertNull(idError('1790011674001', null));           // 13 = RUC
        $this->assertNull(idError('AB123456', null));                // con letras = pasaporte
        $this->assertStringContainsString('10 dígitos y el RUC 13', idError('12345678', null));
        $this->assertStringContainsString('verificador', idError('1712345670', 'Cédula'));
        $this->assertNull(idError('1712345675', 'Licencia'));
        $this->assertNull(idError('', 'Sin documento'));
        $this->assertStringContainsString('no se ingresa número', idError('1712345675', 'Sin documento'));
        $this->assertNull(idError('X1234567', 'PASAPORTE'));
        $this->assertStringContainsString('5 a 20', idError('X1', 'PASAPORTE'));
        $this->assertStringContainsString('aquí se acepta: ruc', idError('1712345675', 'CEDULA', false, ['RUC']));
        $this->assertStringContainsString('aquí se acepta', idError('AB123456', null, false, ['CEDULA']));
    }

    public function testValidarDevuelveLimpioOLanza(): void
    {
        $this->assertSame('1712345675', idValidar('171234567-5', 'CEDULA', 'Cédula'));
        $this->assertNull(idValidar('  ', null, 'Cédula'));
        try {
            idValidar('1712345670', 'CEDULA', 'Cédula del operador');
            $this->fail('Debió rechazar');
        } catch (ValidacionException $e) {
            $this->assertSame('Cédula del operador: el dígito verificador de la cédula no corresponde (1712345670)', $e->getMessage());
        }
    }
}
