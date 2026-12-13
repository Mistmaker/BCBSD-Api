<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../classes/marca.php';

/**
 * Marca institucional contra una base PostgreSQL real (migrations/admin/06-marca-institucional.sql).
 * Usa una carpeta de documentos temporal; al terminar devuelve admin.tb_sistema y los parámetros INST_* a como estaban
 * y borra solo lo que crea (usuarios 9901-9902).
 */
final class MarcaApiTest extends TestCase
{
    private const SECRETO = 'secreto-de-prueba-integracion-de-al-menos-32-caracteres';
    private static ?PDO $pdo = null;
    /** @var resource|null */
    private static $servidor = null;
    private static int $puerto = 0;
    private static string $docs = '';
    private static array $sistemaAntes = [];
    private static array $paramsAntes = [];

    public static function setUpBeforeClass(): void
    {
        if (!getenv('BCBSD_TEST_DB_NAME')) {
            return;
        }
        $host = getenv('BCBSD_TEST_DB_HOST') ?: 'localhost';
        $port = getenv('BCBSD_TEST_DB_PORT') ?: '5432';
        self::$pdo = new PDO("pgsql:host=$host;port=$port;dbname=" . getenv('BCBSD_TEST_DB_NAME'),
            getenv('BCBSD_TEST_DB_USER') ?: 'postgres', getenv('BCBSD_TEST_DB_PASS') ?: '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        self::limpiar();
        self::$sistemaAntes = self::$pdo->query('SELECT * FROM admin.tb_sistema ORDER BY sistema_id LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
        self::$paramsAntes = self::$pdo->query("SELECT param_key, param_value FROM admin.tb_params WHERE param_key LIKE 'INST\\_%'")->fetchAll(PDO::FETCH_KEY_PAIR);
        self::$pdo->exec("SET session_replication_role = replica;
            INSERT INTO admin.tb_usuarios (usuario_id, fk_persona_id, fk_perfil_id, usuario_login, usuario_pass) VALUES (9901, 1, 1, 'prueba.marca', 'x'), (9902, 1, 1, 'prueba.marca2', 'x');
            SET session_replication_role = origin;
            INSERT INTO admin.tb_usuario_rol (fk_usuario_id, fk_rol_id) SELECT 9901, rol_id FROM admin.tb_roles WHERE rol_codigo IN ('SIS_INSTITUCION', 'SIS_INSTITUCION_EDITAR');
            INSERT INTO admin.tb_usuario_rol (fk_usuario_id, fk_rol_id) SELECT 9902, rol_id FROM admin.tb_roles WHERE rol_codigo = 'SIS_INSTITUCION';");

        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::$puerto = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);
        self::$docs = sys_get_temp_dir() . '/bcbsd-docs-marca-' . getmypid();
        $env = array_merge(getenv(), [
            'BCBSD_DOCS_DIR' => self::$docs, 'BCBSD_JWT_SECRET' => self::SECRETO, 'BCBSD_DB_HOST' => $host, 'BCBSD_DB_PORT' => $port,
            'BCBSD_DB_NAME' => getenv('BCBSD_TEST_DB_NAME'), 'BCBSD_DB_USER' => getenv('BCBSD_TEST_DB_USER') ?: 'postgres',
            'BCBSD_DB_PASS' => getenv('BCBSD_TEST_DB_PASS') ?: '',
        ]);
        self::$servidor = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . self::$puerto, '-t', dirname(__DIR__, 2)],
            [1 => ['file', '/dev/null', 'w'], 2 => ['file', sys_get_temp_dir() . '/bcbsd-api-marca.log', 'w']], $pipes, dirname(__DIR__, 2), $env);
        for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', self::$puerto); $i++) {
            usleep(100000);
        }
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$servidor) {
            proc_terminate(self::$servidor);
            proc_close(self::$servidor);
        }
        if (self::$pdo) {
            if (self::$sistemaAntes) {
                $cols = array_diff(array_keys(self::$sistemaAntes), ['sistema_id']);
                $st = self::$pdo->prepare('UPDATE admin.tb_sistema SET ' . implode(', ', array_map(fn($c) => "$c = :$c", $cols)) . ' WHERE sistema_id = :sistema_id');
                $st->execute(self::$sistemaAntes);
            }
            $st = self::$pdo->prepare('UPDATE admin.tb_params SET param_value = ? WHERE param_key = ?');
            foreach (self::$paramsAntes as $k => $v) {
                $st->execute([$v, $k]);
            }
            self::$pdo->exec("DELETE FROM admin.tb_params_historial WHERE fk_usuario_id = 9901");
            self::limpiar();
        }
        if (self::$docs) {
            exec('rm -rf ' . escapeshellarg(self::$docs));
        }
    }

    private static function limpiar(): void
    {
        self::$pdo->exec('DELETE FROM admin.tb_usuario_rol WHERE fk_usuario_id IN (9901, 9902); DELETE FROM admin.tb_usuarios WHERE usuario_id IN (9901, 9902);');
    }

    protected function setUp(): void
    {
        if (!self::$pdo) {
            $this->markTestSkipped('Defina BCBSD_TEST_DB_NAME para ejecutar las pruebas de integración');
        }
    }

    private function api(string $metodo, string $ruta, $cuerpo = null, ?int $usuario = 9901, ?string $multipart = null, string $tipo = 'application/json'): array
    {
        $cab = $usuario ? 'Authorization: Bearer ' . jwtEmitir(['sub' => $usuario, 'tipo' => 'usuario'], 600, self::SECRETO) . "\r\n" : '';
        $ctx = stream_context_create(['http' => ['method' => $metodo, 'ignore_errors' => true, 'timeout' => 20,
            'header' => $cab . "Content-Type: $tipo", 'content' => $multipart ?? ($cuerpo === null ? '' : json_encode($cuerpo))]]);
        $texto = file_get_contents('http://127.0.0.1:' . self::$puerto . '/servicios/' . $ruta, false, $ctx);
        $tipoResp = '';
        foreach ($http_response_header as $h) {
            if (stripos($h, 'Content-Type:') === 0) {
                $tipoResp = trim(substr($h, 13));
            }
        }
        return [(int) explode(' ', $http_response_header[0])[1], json_decode($texto, true), $texto, $tipoResp];
    }

    private function subirLogo(string $png, int $usuario = 9901): array
    {
        $limite = '----marca' . bin2hex(random_bytes(6));
        $cuerpo = "--$limite\r\nContent-Disposition: form-data; name=\"logo\"; filename=\"escudo.png\"\r\nContent-Type: image/png\r\n\r\n$png\r\n--$limite--\r\n";
        return $this->api('POST', 'admin/setLogo.php', null, $usuario, $cuerpo, "multipart/form-data; boundary=$limite");
    }

    private function png(int $w, int $h): string
    {
        $im = imagecreatetruecolor($w, $h);
        imagefilledrectangle($im, 0, 0, $w - 1, $h - 1, imagecolorallocate($im, 20, 90, 200));
        ob_start();
        imagepng($im);
        return ob_get_clean();
    }

    private function datos(array $extra = []): array
    {
        return array_merge(['sistema_nombre' => 'Cuerpo de Bomberos de Prueba', 'sistema_siglas' => 'cbp', 'sistema_slogan' => 'Siempre listos',
            'sistema_ruc' => '1760013210001', 'sistema_correo' => 'info@bomberos.example', 'color_primario' => '#1d4ed8',
            'color_menu' => '#0f172a', 'pie_decorativo' => 'NO'], $extra);
    }

    public function testMarcaCompleta(): void
    {
        // Pública: el inicio de sesión la lee sin token
        [$codigo, $m] = $this->api('GET', 'auth/getMarca.php', null, null);
        $this->assertSame(200, $codigo);
        $this->assertFalse($m['logo_propio']);
        $this->assertArrayNotHasKey('sistema_ruc', $m, 'Solo datos de presentación');
        [$codigo, , $img, $tipo] = $this->api('GET', 'auth/getLogo.php', null, null);
        $this->assertSame(200, $codigo);
        $this->assertSame('image/png', $tipo);
        $generico = strlen($img);

        // Editar: privilegio, RUC y colores validados
        [$codigo] = $this->api('PUT', 'admin/setSistema.php', $this->datos(), 9902);
        $this->assertSame(403, $codigo);
        [$codigo, $r] = $this->api('PUT', 'admin/setSistema.php', $this->datos(['sistema_ruc' => '1790011675001']));
        $this->assertSame(422, $codigo);
        $this->assertStringContainsString('RUC de la institución', $r['msg']);
        [$codigo] = $this->api('PUT', 'admin/setSistema.php', $this->datos(['color_menu' => 'azul']));
        $this->assertSame(422, $codigo);
        [$codigo] = $this->api('PUT', 'admin/setSistema.php', $this->datos(['sistema_siglas' => 'C B']));
        $this->assertSame(422, $codigo);
        [$codigo, $r, $t] = $this->api('PUT', 'admin/setSistema.php', $this->datos());
        $this->assertSame(200, $codigo, $t);
        [, $m] = $this->api('GET', 'auth/getMarca.php', null, null);
        $this->assertSame(['CUERPO DE BOMBEROS DE PRUEBA', 'CBP', '#1D4ED8', '#0F172A'], [$m['nombre'], $m['siglas'], $m['color_primario'], $m['color_menu']]);
        $hist = (int) self::$pdo->query("SELECT count(*) FROM admin.tb_params_historial WHERE fk_usuario_id = 9901")->fetchColumn();
        $this->assertGreaterThanOrEqual(2, $hist, 'Los colores quedan en el historial de parámetros');

        // Escudo: validación, versiones generadas y servido sin token
        [$codigo, $r] = $this->subirLogo('no es una imagen');
        $this->assertSame(422, $codigo);
        [$codigo] = $this->subirLogo($this->png(300, 300), 9902);
        $this->assertSame(403, $codigo);
        [$codigo, $r, $t] = $this->subirLogo($this->png(1200, 600));
        $this->assertSame(201, $codigo, $t);
        $this->assertTrue($r['marca']['logo_propio']);
        foreach (MARCA_ARCHIVOS as $archivo) {
            $this->assertFileExists(self::$docs . "/institucion/$archivo");
        }
        $this->assertSame([800, 400], array_slice(getimagesize(self::$docs . '/institucion/logo.png'), 0, 2));
        $this->assertSame([540, 180], array_slice(getimagesize(self::$docs . '/institucion/encabezado.png'), 0, 2));
        [, , $img] = $this->api('GET', 'auth/getLogo.php', null, null);
        $this->assertNotSame($generico, strlen($img));
        [, $s] = $this->api('GET', 'admin/getSistema.php');
        $this->assertTrue($s['marca']['logo_propio']);
        $this->assertSame('NO', $s['marca']['pie_decorativo']);

        // Otro escudo: el anterior pasa al histórico; quitarlo vuelve al genérico
        $this->subirLogo($this->png(400, 400));
        $this->assertNotEmpty(glob(self::$docs . '/institucion/historico/logo_*.png'));
        [$codigo, $r] = $this->api('DELETE', 'admin/setLogo.php');
        $this->assertSame(200, $codigo);
        $this->assertFalse($r['marca']['logo_propio']);
        $this->assertFileDoesNotExist(self::$docs . '/institucion/logo.png');
    }
}
