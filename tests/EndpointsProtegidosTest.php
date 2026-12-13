<?php

use PHPUnit\Framework\TestCase;

/**
 * Verifica que todo endpoint del API (excepto los de login) exija el JWT
 * como primera instrucción, para que ningún archivo nuevo quede desprotegido.
 */
final class EndpointsProtegidosTest extends TestCase
{
    private const PUBLICOS = [
        'servicios/auth/login.php',
        'servicios/auth/loginVoluntarios.php',
        'servicios/auth/loginOperativos.php',
    ];
    /** Marca institucional para la pantalla de inicio de sesión: públicos, pero solo con datos de presentación */
    private const MARCA_PUBLICOS = [
        'servicios/auth/getMarca.php',
        'servicios/auth/getLogo.php',
    ];

    public function testMarcaPublicaSoloDatosDePresentacion(): void
    {
        foreach (self::MARCA_PUBLICOS as $rel) {
            $contenido = file_get_contents(dirname(__DIR__) . '/' . $rel);
            $this->assertStringNotContainsString('requireAuth()', $contenido, "$rel debe poder usarse sin token");
            // Solo la marca (classes/marca.php): nada de consultas propias, parámetros ni datos completos de la institución
            foreach (['->query(', 'institucion(', 'parametro(', '$_GET[', '$_POST', 'file_get_contents('] as $prohibido) {
                $this->assertStringNotContainsString($prohibido, $contenido, "$rel no debe usar $prohibido");
            }
        }
    }

    public function testLoginsSonPublicos(): void
    {
        foreach (self::PUBLICOS as $rel) {
            $contenido = file_get_contents(dirname(__DIR__) . '/' . $rel);
            $this->assertStringNotContainsString('requireAuth()', $contenido, "$rel debe poder usarse sin token");
            $this->assertStringContainsString('jwtEmitir(', $contenido, "$rel debe emitir el token con jwtEmitir()");
        }
    }

    public static function endpoints(): array
    {
        $raiz = dirname(__DIR__);
        $casos = [];
        foreach (['servicios', 'reportes', 'impresion'] as $carpeta) {
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$raiz/$carpeta", FilesystemIterator::SKIP_DOTS));
            foreach ($it as $archivo) {
                $rel = str_replace('\\', '/', substr($archivo->getPathname(), strlen($raiz) + 1));
                if ($archivo->getExtension() !== 'php' || str_starts_with($rel, 'servicios/no_usar/') || in_array($rel, self::PUBLICOS, true)
                    || in_array($rel, self::MARCA_PUBLICOS, true)) {
                    continue;
                }
                $casos[$rel] = [$rel];
            }
        }
        ksort($casos);
        return $casos;
    }

    /** @dataProvider endpoints */
    public function testEndpointExigeToken(string $rel): void
    {
        $contenido = file_get_contents(dirname(__DIR__) . '/' . $rel);
        $profundidad = substr_count($rel, '/');
        $esperado = "<?php\nrequire_once __DIR__ . '/" . implode('/', array_fill(0, $profundidad, '..')) . "/classes/auth.php';\n\$auth = requireAuth();\n";

        $this->assertStringStartsWith($esperado, str_replace("\r\n", "\n", $contenido), "$rel debe iniciar con requireAuth()");
    }
}
