<?php

use PHPUnit\Framework\TestCase;

/**
 * Órdenes de trabajo contra una base PostgreSQL real (migrations/servicios-generales/03-ordenes-trabajo.sql).
 * Usa el año 2031 para no chocar con datos reales; borra solo lo que crea (IDs 9701-9703 y órdenes del usuario 9701)
 * y devuelve el parámetro ODT_CONTINUAR_NUMERACION a su valor.
 */
final class OrdenesTrabajoApiTest extends TestCase
{
    private const SECRETO = 'secreto-de-prueba-integracion-de-al-menos-32-caracteres';
    private static ?PDO $pdo = null;
    /** @var resource|null */
    private static $servidor = null;
    private static int $puerto = 0;
    private static ?string $continuarAntes = null;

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
        self::$continuarAntes = self::$pdo->query("SELECT param_value FROM admin.tb_params WHERE param_key = 'ODT_CONTINUAR_NUMERACION'")->fetchColumn();
        self::$pdo->exec("UPDATE admin.tb_params SET param_value = '2031:340' WHERE param_key = 'ODT_CONTINUAR_NUMERACION'");
        $puesto = (int) self::$pdo->query('SELECT min(puesto_id) FROM tthh.tb_puestos')->fetchColumn();
        $marca = (int) self::$pdo->query('SELECT COALESCE(min(marca_id), 1) FROM administrativo.tb_vehiculos_marcas')->fetchColumn();
        self::$pdo->exec("SET session_replication_role = replica;
            INSERT INTO resources.tb_personas (persona_id, persona_doc_identidad, persona_nombres, persona_apellidos) VALUES (9701, 'ODT9701', 'LADY', 'RESPONSABLE PRUEBA');
            INSERT INTO tthh.tb_personal (personal_id, fk_persona_id) VALUES (9701, 9701);
            INSERT INTO tthh.tb_personal_puestos (ppersonal_id, fk_personal_id, fk_puesto_id) VALUES (9701, 9701, $puesto);
            INSERT INTO admin.tb_usuarios (usuario_id, fk_persona_id, fk_perfil_id, usuario_login, usuario_pass) VALUES (9701, 9701, 1, 'prueba.odt', 'x'), (9702, 9701, 1, 'prueba.odt2', 'x');
            INSERT INTO administrativo.tb_vehiculos (vehiculo_id, fk_usuario_id, fk_marca_id, vehiculo_placa, vehiculo_tipo, vehiculo_combustible, vehiculo_sigla, vehiculo_motor, vehiculo_chasis, vehiculo_estado) VALUES
                (9701, 9701, $marca, 'ODT9701', 'CAMIONETA', 'DIESEL', 'J-6', 'J20A705977', '8LDCK1354B0054643', 'ACTIVO'),
                (9702, 9701, $marca, 'ODT9702', 'CAMIONETA', 'DIESEL', 'J-2', 'LWNF231221194', '9BG156YK0RC403127', 'ACTIVO'),
                (9703, 9701, $marca, 'ODT9703', 'CAMIONETA', 'DIESEL', 'X-9', NULL, NULL, 'BAJA');
            SET session_replication_role = origin;
            INSERT INTO admin.tb_usuario_rol (fk_usuario_id, fk_rol_id) SELECT 9701, rol_id FROM admin.tb_roles WHERE rol_codigo IN ('ADM_ORDENES_TRABAJO', 'ADM_ORDEN_TRABAJO_GESTIONAR');
            INSERT INTO admin.tb_usuario_rol (fk_usuario_id, fk_rol_id) SELECT 9702, rol_id FROM admin.tb_roles WHERE rol_codigo = 'ADM_ORDENES_TRABAJO';");

        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::$puerto = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);
        $env = array_merge(getenv(), [
            'BCBSD_JWT_SECRET' => self::SECRETO, 'BCBSD_DB_HOST' => $host, 'BCBSD_DB_PORT' => $port,
            'BCBSD_DB_NAME' => getenv('BCBSD_TEST_DB_NAME'), 'BCBSD_DB_USER' => getenv('BCBSD_TEST_DB_USER') ?: 'postgres',
            'BCBSD_DB_PASS' => getenv('BCBSD_TEST_DB_PASS') ?: '',
        ]);
        self::$servidor = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . self::$puerto, '-t', dirname(__DIR__, 2)],
            [1 => ['file', '/dev/null', 'w'], 2 => ['file', sys_get_temp_dir() . '/bcbsd-api-odt.log', 'w']], $pipes, dirname(__DIR__, 2), $env);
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
            $st = self::$pdo->prepare("UPDATE admin.tb_params SET param_value = ? WHERE param_key = 'ODT_CONTINUAR_NUMERACION'");
            $st->execute([self::$continuarAntes === false ? '' : (string) self::$continuarAntes]);
            self::limpiar();
        }
    }

    private static function limpiar(): void
    {
        self::$pdo->exec("
            DELETE FROM logistica.tb_ordenestrabajo WHERE fk_usuario_id = 9701;
            DELETE FROM administrativo.tb_vehiculos WHERE vehiculo_id BETWEEN 9701 AND 9703;
            DELETE FROM admin.tb_usuario_rol WHERE fk_usuario_id IN (9701, 9702);
            DELETE FROM admin.tb_usuarios WHERE usuario_id IN (9701, 9702);
            DELETE FROM tthh.tb_personal_puestos WHERE ppersonal_id = 9701;
            DELETE FROM tthh.tb_personal WHERE personal_id = 9701;
            DELETE FROM resources.tb_personas WHERE persona_id = 9701;");
    }

    protected function setUp(): void
    {
        if (!self::$pdo) {
            $this->markTestSkipped('Defina BCBSD_TEST_DB_NAME para ejecutar las pruebas de integración');
        }
    }

    private function api(string $metodo, string $ruta, $cuerpo = null, int $usuario = 9701): array
    {
        $token = jwtEmitir(['sub' => $usuario, 'tipo' => 'usuario'], 600, self::SECRETO);
        $ctx = stream_context_create(['http' => [
            'method' => $metodo, 'ignore_errors' => true, 'timeout' => 30,
            'header' => "Authorization: Bearer $token\r\nContent-Type: application/json",
            'content' => $cuerpo === null ? '' : json_encode($cuerpo),
        ]]);
        $texto = file_get_contents('http://127.0.0.1:' . self::$puerto . '/' . $ruta, false, $ctx);
        return [(int) explode(' ', $http_response_header[0])[1], json_decode($texto, true), $texto, $http_response_header];
    }

    private function orden(array $extra = []): array
    {
        return array_merge([
            'vehiculos' => [9701, 9702], 'orden_tipo_trabajo' => 'LAVADA COMPLETA', 'orden_destino' => 'Lavadora prueba',
            'orden_fecha_emision' => '2031-06-03 08:13', 'orden_valido_hasta' => '2031-06-30', 'responsable_id' => 9701,
            'responsable_cargo' => 'CONDUCTOR',
        ], $extra);
    }

    public function testFlujoCompleto(): void
    {
        // Configuración del formulario: el usuario conectado es el responsable por defecto
        [$codigo, $cfg, $texto] = $this->api('GET', 'servicios/administrativo/serv-generales/getOrdenesTrabajo.php?config=1');
        $this->assertSame(200, $codigo, $texto);
        $this->assertContains('LAVADA COMPLETA', $cfg['tipos']);
        $this->assertSame(9701, (int) $cfg['responsable']['ppersonal_id']);
        $ids = array_map('intval', array_column($cfg['vehiculos'], 'vehiculo_id'));
        $this->assertContains(9701, $ids);
        $this->assertNotContains(9703, $ids, 'Una unidad dada de baja no se ofrece');

        // Una orden por unidad, consecutivas, continuando la numeración del sistema anterior (2031:340)
        [$codigo, $r, $texto] = $this->api('POST', 'servicios/administrativo/serv-generales/setOrdenTrabajo.php', $this->orden());
        $this->assertSame(201, $codigo, $texto);
        $this->assertCount(2, $r['ordenes']);
        $siglas = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) self::$pdo->query('SELECT sistema_siglas FROM admin.tb_sistema LIMIT 1')->fetchColumn()));
        $this->assertSame([341, 342], array_column($r['ordenes'], 'orden_serie'));
        $this->assertSame($siglas . '31ODT00341', $r['ordenes'][0]['orden_codigo']);
        $lote = $r['lote'];
        $id = $r['ordenes'][0]['orden_id'];

        [$codigo, $o] = $this->api('GET', "servicios/administrativo/serv-generales/getOrdenesTrabajo.php?id=$id");
        $this->assertSame(200, $codigo);
        $this->assertSame('LAVADORA PRUEBA', $o['orden_destino']);
        $this->assertSame('J-6', $o['vehiculo_sigla']);
        $this->assertSame('J20A705977', $o['vehiculo_motor']);
        $this->assertSame('prueba.odt', $o['usuario']);
        $this->assertNull($o['operador_id']);
        $this->assertNull($o['orden_fecha_utilizacion']);
        [, $lista] = $this->api('GET', 'servicios/administrativo/serv-generales/getOrdenesTrabajo.php?anio=2031');
        $this->assertSame([342, 341], array_map('intval', array_column(array_filter($lista, fn($x) => $x['orden_lote'] === $lote), 'orden_serie')));

        // Unidad de baja y reglas de validación
        [$codigo, $r] = $this->api('POST', 'servicios/administrativo/serv-generales/setOrdenTrabajo.php', $this->orden(['vehiculos' => [9703]]));
        $this->assertSame(422, $codigo);
        [$codigo] = $this->api('POST', 'servicios/administrativo/serv-generales/setOrdenTrabajo.php', $this->orden(['orden_valido_hasta' => '2031-06-01']));
        $this->assertSame(422, $codigo);

        // Edición: conserva el número
        [$codigo, $r, $texto] = $this->api('PUT', 'servicios/administrativo/serv-generales/setOrdenTrabajo.php',
            $this->orden(['orden_id' => $id, 'vehiculos' => null, 'fk_vehiculo_id' => 9702, 'orden_tipo_trabajo' => 'LAVADA SENCILLA',
                          'orden_fecha_utilizacion' => '2031-06-05']));
        $this->assertSame(200, $codigo, $texto);
        $this->assertSame($siglas . '31ODT00341', $r['orden_codigo']);
        [, $o] = $this->api('GET', "servicios/administrativo/serv-generales/getOrdenesTrabajo.php?id=$id");
        $this->assertSame('2031-06-05', $o['orden_fecha_utilizacion']);
        $this->assertSame('LAVADA SENCILLA', $o['orden_tipo_trabajo']);
        $this->assertSame(9702, (int) $o['fk_vehiculo_id']);
        // Un tipo importado que ya no está en la lista se conserva al editar; cambiar a uno que no está, no
        self::$pdo->exec("UPDATE logistica.tb_ordenestrabajo SET orden_tipo = 'LAVADO ANTIGUO' WHERE orden_id = $id");
        [$codigo, , $texto] = $this->api('PUT', 'servicios/administrativo/serv-generales/setOrdenTrabajo.php',
            $this->orden(['orden_id' => $id, 'fk_vehiculo_id' => 9702, 'orden_tipo_trabajo' => 'LAVADO ANTIGUO']));
        $this->assertSame(200, $codigo, $texto);
        [$codigo] = $this->api('PUT', 'servicios/administrativo/serv-generales/setOrdenTrabajo.php',
            $this->orden(['orden_id' => $id, 'fk_vehiculo_id' => 9702, 'orden_tipo_trabajo' => 'PINTURA']));
        $this->assertSame(422, $codigo);

        // PDF del lote (una página por unidad)
        [$codigo, , $pdf, $cabeceras] = $this->api('GET', 'reportes/servicios-generales/ordenTrabajo.php?lote=' . $lote);
        $this->assertSame(200, $codigo, substr($pdf, 0, 300));
        $this->assertStringStartsWith('%PDF', $pdf);

        // Solo acceso: puede consultar e imprimir, no emitir
        [$codigo] = $this->api('POST', 'servicios/administrativo/serv-generales/setOrdenTrabajo.php', $this->orden(), 9702);
        $this->assertSame(403, $codigo);
        [$codigo] = $this->api('GET', 'reportes/servicios-generales/ordenTrabajo.php?id=' . $id, null, 9702);
        $this->assertSame(200, $codigo);

        // Anulación con motivo; anulada no se edita
        [$codigo] = $this->api('PUT', 'servicios/administrativo/serv-generales/setOrdenTrabajo.php', ['orden_id' => $id, 'orden_estado' => 'ANULADA']);
        $this->assertSame(422, $codigo);
        [$codigo, $r, $texto] = $this->api('PUT', 'servicios/administrativo/serv-generales/setOrdenTrabajo.php',
            ['orden_id' => $id, 'orden_estado' => 'ANULADA', 'orden_motivo_anulacion' => 'Error de unidad']);
        $this->assertSame(200, $codigo, $texto);
        [$codigo] = $this->api('PUT', 'servicios/administrativo/serv-generales/setOrdenTrabajo.php', $this->orden(['orden_id' => $id, 'fk_vehiculo_id' => 9701]));
        $this->assertSame(422, $codigo);
        [, $o] = $this->api('GET', "servicios/administrativo/serv-generales/getOrdenesTrabajo.php?id=$id");
        $this->assertSame('ANULADA', $o['orden_estado']);
        $this->assertSame('prueba.odt', $o['usuario_anula']);

        // La siguiente emisión sigue después de la última (la anulada no libera su número)
        [$codigo, $r] = $this->api('POST', 'servicios/administrativo/serv-generales/setOrdenTrabajo.php', $this->orden(['vehiculos' => [9701]]));
        $this->assertSame(201, $codigo);
        $this->assertSame(343, $r['ordenes'][0]['orden_serie']);
    }
}
