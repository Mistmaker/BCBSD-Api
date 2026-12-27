<?php

use PHPUnit\Framework\TestCase;

/**
 * Hoja de ruta APH: nace de un parte y guarda SUS unidades, pacientes y medicamentos.
 * Mismas condiciones que MantenimientoApiTest. IDs 9881-9883, borrados al terminar.
 */
final class HojaRutaAphApiTest extends TestCase
{
    private const SECRETO = 'secreto-de-prueba-integracion-de-al-menos-32-caracteres';
    private const URL = 'servicios/subjefatura/aph/';
    private static ?PDO $pdo = null;
    /** @var resource|null */
    private static $servidor = null;
    private static int $puerto = 0;
    private static int $tipo = 0;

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
        self::$tipo = (int) self::$pdo->query('SELECT max(aph_hojaruta_tipoemergencia_id) FROM subjefatura.tb_aph_hojaruta_tipoemergencia')->fetchColumn();
        self::$pdo->exec("SET session_replication_role = replica;
            INSERT INTO admin.tb_usuarios (usuario_id, fk_persona_id, fk_perfil_id, usuario_login, usuario_pass) VALUES (9881, 1, 9881, 'prueba.aph1', 'x'), (9882, 1, 9881, 'prueba.aph2', 'x');
            INSERT INTO operaciones.tb_estaciones (estacion_id, estacion_nombre) VALUES (9881, 'T-88');
            INSERT INTO resources.tb_personas (persona_id, persona_doc_identidad, persona_nombres, persona_apellidos) VALUES (9881, 'P9881', 'ANA', 'PARAMEDICA'), (9882, 'P9882', 'LUIS', 'OPERADOR');
            INSERT INTO tthh.tb_personal (personal_id, fk_persona_id, fk_estacion_id) VALUES (9881, 9881, 9881), (9882, 9882, 9881);
            INSERT INTO administrativo.tb_vehiculos (vehiculo_id, fk_usuario_id, fk_marca_id, vehiculo_placa, vehiculo_sigla, vehiculo_tipo, vehiculo_combustible, vehiculo_estado, fk_estacion_id)
                 VALUES (9881, 1, 1, 'PRB-9881', 'A-88', 'AMBULANCIA', 'DIESEL', 'ACTIVO', 9881), (9882, 1, 1, 'PRB-9882', 'R-88', 'AUTOBOMBA', 'DIESEL', 'ACTIVO', 9881);
            INSERT INTO operaciones.tb_partes (parte_id, parte_numero, parte_tipo, parte_estado, fk_estacion_id, fk_usuario_id, parte_fecha, parte_hora_aviso, parte_direccion, parte_parroquia, parte_descripcion_operaciones)
                 VALUES (9881, 'PRUEBA-PA-9881', 'AUXILIO', 'REGISTRADO', 9881, 9881, '2025-05-10', '10:00', 'CALLE DE PRUEBA', 9881, 'Prueba'),
                        (9882, 'PRUEBA-PA-9882', 'INCENDIO', 'ANULADO', 9881, 9881, '2025-05-10', '10:00', 'CALLE DE PRUEBA', 9881, 'Prueba');
            INSERT INTO operaciones.tb_partes_personal (fk_parte_id, fk_personal_id, parte_personal_rol) VALUES (9881, 9882, 'PERSONAL OPERATIVO'), (9881, 9881, 'PERSONAL DE APH');
            INSERT INTO operaciones.tb_partes_vehiculos (fk_parte_id, fk_vehiculo_id, parte_vehiculo_km_salida, parte_vehiculo_hora_salida)
                 VALUES (9881, 9881, 1500, '2025-05-10 10:05'), (9881, 9882, 900, '2025-05-10 10:02');
            SET session_replication_role = origin;
            INSERT INTO admin.tb_usuario_rol (fk_usuario_id, fk_rol_id) SELECT 9881, rol_id FROM admin.tb_roles WHERE rol_codigo = 'SBJ_APH_HOJAS';");

        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::$puerto = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);
        $env = array_merge(getenv(), [
            'BCBSD_JWT_SECRET' => self::SECRETO, 'BCBSD_DB_HOST' => $host, 'BCBSD_DB_PORT' => $port, 'BCBSD_DB_NAME' => getenv('BCBSD_TEST_DB_NAME'),
            'BCBSD_DB_USER' => getenv('BCBSD_TEST_DB_USER') ?: 'postgres', 'BCBSD_DB_PASS' => getenv('BCBSD_TEST_DB_PASS') ?: '',
        ]);
        self::$servidor = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . self::$puerto, '-t', dirname(__DIR__, 2)],
            [1 => ['file', '/dev/null', 'w'], 2 => ['file', sys_get_temp_dir() . '/bcbsd-api-aph.log', 'w']], $pipes, dirname(__DIR__, 2), $env);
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
            self::limpiar();
        }
    }

    private static function limpiar(): void
    {
        $hojas = 'SELECT aph_hojaruta_id FROM subjefatura.tb_aph_hojaruta WHERE fk_estacion_id = 9881';
        self::$pdo->exec("
            DELETE FROM subjefatura.tb_aph_hojaruta_medicamentos WHERE fk_aph_hojaruta_id IN ($hojas);
            DELETE FROM subjefatura.tb_aph_hojaruta_pacientes WHERE fk_aph_hojaruta_id IN ($hojas);
            DELETE FROM subjefatura.tb_aph_hojaruta_vehiculos WHERE fk_aph_hojaruta_id IN ($hojas);
            DELETE FROM subjefatura.tb_aph_hojaruta WHERE fk_estacion_id = 9881;
            DELETE FROM subjefatura.tb_aph_medicamentos WHERE medicamento_nombre LIKE 'PRUEBA %';
            DELETE FROM operaciones.tb_partes WHERE fk_estacion_id = 9881;
            DELETE FROM administrativo.tb_vehiculos WHERE vehiculo_id IN (9881, 9882);
            DELETE FROM tthh.tb_personal WHERE personal_id IN (9881, 9882);
            DELETE FROM resources.tb_personas WHERE persona_id IN (9881, 9882);
            DELETE FROM operaciones.tb_estaciones WHERE estacion_id = 9881;
            DELETE FROM admin.tb_usuario_rol WHERE fk_usuario_id IN (9881, 9882);
            DELETE FROM admin.tb_usuarios WHERE usuario_id IN (9881, 9882);");
    }

    protected function setUp(): void
    {
        if (!self::$pdo) {
            $this->markTestSkipped('Defina BCBSD_TEST_DB_NAME para ejecutar las pruebas de integración');
        }
    }

    private function api(string $metodo, string $ruta, $cuerpo = null, int $usuario = 9881): array
    {
        $ctx = stream_context_create(['http' => ['method' => $metodo, 'ignore_errors' => true, 'timeout' => 30,
            'header' => 'Authorization: Bearer ' . jwtEmitir(['sub' => $usuario, 'tipo' => 'usuario'], 600, self::SECRETO) . "\r\nContent-Type: application/json",
            'content' => $cuerpo === null ? '' : json_encode($cuerpo)]]);
        $texto = file_get_contents('http://127.0.0.1:' . self::$puerto . '/' . self::URL . $ruta, false, $ctx);
        return [(int) explode(' ', $http_response_header[0])[1], json_decode($texto, true), $texto];
    }

    private function hoja(array $cambios = []): array
    {
        return $cambios + ['fk_parte_id' => 9881, 'fk_estacion_id' => 9881, 'fk_tipo_emergencia' => self::$tipo, 'fk_responsable_atencion' => 9881, 'fk_parroquia_id' => 9881,
            'aph_hojaruta_direccion' => 'CALLE DE PRUEBA', 'aph_hojaruta_hora_salida_estacion' => '2025-05-10T10:05',
            'vehiculos' => [['fk_vehiculo' => 9881, 'fk_operador' => 9882, 'aph_hojaruta_vehiculo_kilometraje_salida' => 1500]],
            'pacientes' => [['clave' => 'A', 'aph_hojaruta_paciente_apellidos' => 'UNO', 'aph_hojaruta_paciente_edad' => '30', 'aph_hojaruta_paciente_sexo' => 'HOMBRE'],
                            ['clave' => 'B', 'aph_hojaruta_paciente_apellidos' => 'DOS']],
            'medicamentos' => [['fk_paciente_clave' => 'B', 'fk_medicamento_nombre' => 'prueba suero', 'aph_hojaruta_medicamento_presentacion' => '500 ml', 'aph_hojaruta_medicamento_cantidad' => 1]]];
    }

    public function testFlujoCompleto(): void
    {
        [$st, $partes] = $this->api('GET', 'getHojasRuta.php?partes=1&buscar=PRUEBA-PA-988');
        $this->assertSame(200, $st);
        $this->assertSame([9881], array_column($partes, 'parte_id'), 'el parte anulado no se ofrece');

        // Propuesta desde el parte: responsable APH y solo la ambulancia
        [, $d] = $this->api('GET', 'getHojasRuta.php?parte=9881');
        $this->assertSame([9881, 'PARAMEDICA ANA', 'CALLE DE PRUEBA', '2025-05-10T10:05'],
            [$d['fk_responsable_atencion'], $d['responsable_nombre'], $d['aph_hojaruta_direccion'], $d['aph_hojaruta_hora_salida_estacion']]);
        $this->assertSame(['A-88'], array_column($d['vehiculos'], 'fk_vehiculo_sigla'));

        // Crear guarda todo de una vez
        [$st, $r1, $t] = $this->api('POST', 'setHojaRuta.php', $this->hoja());
        $this->assertSame(201, $st, $t);
        [$st, $r2, $t] = $this->api('POST', 'setHojaRuta.php', $this->hoja(['pacientes' => [], 'medicamentos' => []]));
        $this->assertSame(201, $st, $t);
        [, $h] = $this->api('GET', 'getHojasRuta.php?id=' . $r1['id']);
        $this->assertSame(self::$tipo, $h['fk_tipo_emergencia']);
        $this->assertSame(['UNO', 'DOS'], array_column($h['pacientes'], 'aph_hojaruta_paciente_apellidos'));
        $this->assertSame('OPERADOR LUIS', $h['vehiculos'][0]['fk_operador_nombres']);
        $this->assertSame('PRUEBA SUERO', $h['medicamentos'][0]['fk_medicamento_nombre']);
        $this->assertSame($h['pacientes'][1]['aph_hojaruta_paciente_id'], $h['medicamentos'][0]['fk_aph_hojaruta_paciente_id']);

        // Cada hoja trae solo lo suyo
        [, $h2] = $this->api('GET', 'getHojasRuta.php?id=' . $r2['id']);
        $this->assertSame([1, [], []], [count($h2['vehiculos']), $h2['pacientes'], $h2['medicamentos']]);

        // Editar reemplaza sin tocar la otra hoja
        [$st, , $t] = $this->api('PUT', 'setHojaRuta.php', $this->hoja(['aph_hojaruta_id' => $r2['id'], 'pacientes' => [['clave' => 'Z', 'aph_hojaruta_paciente_apellidos' => 'TRES']], 'medicamentos' => []]));
        $this->assertSame(200, $st, $t);
        [, $h] = $this->api('GET', 'getHojasRuta.php?id=' . $r1['id']);
        $this->assertCount(2, $h['pacientes']);

        [, $lista, $t] = $this->api('GET', 'getHojasRuta.php?anio=2025');
        $fila = array_values(array_filter($lista, fn($x) => $x['aph_hojaruta_id'] === $r1['id']))[0];
        $this->assertSame(['PRUEBA-PA-9881', 'T-88', 'PARAMEDICA ANA', 'A-88', 2],
            [$fila['parte_numero'], $fila['estacion_nombre'], $fila['responsable_nombre'], $fila['unidades'], $fila['pacientes_total']]);
        $this->assertStringNotContainsString('"UNO"', $t, 'el listado no lleva datos de pacientes');
        [, $cfg] = $this->api('GET', 'getHojasRuta.php?config=1');
        $this->assertContains('PRUEBA SUERO', array_column($cfg['medicamentos'], 'nombre'));
    }

    public function testRechazos(): void
    {
        $this->assertSame(422, $this->api('POST', 'setHojaRuta.php', $this->hoja(['fk_parte_id' => null]))[0]);
        [$st, $r] = $this->api('POST', 'setHojaRuta.php', $this->hoja(['fk_parte_id' => 9882]));
        $this->assertSame([422, 'El parte elegido está anulado'], [$st, $r['msg']]);
        $this->assertSame(404, $this->api('GET', 'getHojasRuta.php?parte=9882')[0]);
        $this->assertSame(404, $this->api('PUT', 'setHojaRuta.php', $this->hoja(['aph_hojaruta_id' => 999999999]))[0]);
        // Error a mitad del guardado: no queda nada
        $antes = self::$pdo->query('SELECT count(*) FROM subjefatura.tb_aph_hojaruta')->fetchColumn();
        $this->assertSame(422, $this->api('POST', 'setHojaRuta.php', $this->hoja(['vehiculos' => [['fk_vehiculo' => 9881, 'fk_operador' => 999999999]]]))[0]);
        $this->assertSame($antes, self::$pdo->query('SELECT count(*) FROM subjefatura.tb_aph_hojaruta')->fetchColumn());
        // Sin privilegio
        $this->assertSame(403, $this->api('GET', 'getHojasRuta.php', null, 9882)[0]);
        $this->assertSame(403, $this->api('POST', 'setHojaRuta.php', $this->hoja(), 9882)[0]);
    }

    public function testHojaAnteriorSinParteSePuedeEditar(): void
    {
        self::$pdo->exec("INSERT INTO subjefatura.tb_aph_hojaruta (fk_responsable_atencion, fk_tipo_emergencia, fk_estacion_id, fk_parroquia_id, aph_hojaruta_fecha)
                          VALUES (9881, " . self::$tipo . ", 9881, 9881, '2024-01-05')");
        $id = (int) self::$pdo->query("SELECT max(aph_hojaruta_id) FROM subjefatura.tb_aph_hojaruta WHERE fk_estacion_id = 9881 AND fk_parte_id IS NULL")->fetchColumn();
        $this->assertSame(200, $this->api('PUT', 'setHojaRuta.php', $this->hoja(['aph_hojaruta_id' => $id, 'fk_parte_id' => null]))[0]);
        $this->assertSame(200, $this->api('PUT', 'setHojaRuta.php', $this->hoja(['aph_hojaruta_id' => $id]))[0]);
        // Una vez enlazada, el parte ya no se puede quitar
        $this->assertSame(422, $this->api('PUT', 'setHojaRuta.php', $this->hoja(['aph_hojaruta_id' => $id, 'fk_parte_id' => null]))[0]);
    }
}
