<?php

use PHPUnit\Framework\TestCase;

/**
 * Selectores de personal: solo personal EN FUNCIONES (vistas tthh.vw_personal_puestos_vigentes y tthh.vw_personal_en_funciones,
 * migrations/tthh/01-personal-en-funciones.sql) en getPersonal, getPersonalOperativo y el catálogo de partes.
 * Usa IDs 9401-9409; al terminar borra solo esas filas.
 */
final class PersonalEnFuncionesApiTest extends TestCase
{
    private const SECRETO = 'secreto-de-prueba-integracion-de-al-menos-32-caracteres';
    private static ?PDO $pdo = null;
    /** @var resource|null */
    private static $servidor = null;
    private static int $puerto = 0;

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
        $personas = [];
        foreach (range(9401, 9407) as $i) {
            $personas[] = "($i, '99940000$i', 'NOMBRE$i', 'ZZPRUEBA$i')";
        }
        self::$pdo->exec("SET session_replication_role = replica;
            INSERT INTO admin.tb_usuarios (usuario_id, fk_persona_id, fk_perfil_id, usuario_login, usuario_pass) VALUES (9401, 9401, 1, 'prueba_personal', 'x');
            INSERT INTO tthh.tb_puestos (puesto_id, puesto_nombre, puesto_modalidad, puesto_estado) VALUES
                (9401, 'BOMBERO PRUEBA', 'OPERATIVO', 'ACTIVO'), (9402, 'ASISTENTE PRUEBA', 'ADMINISTRATIVO', 'ACTIVO'),
                (9403, 'PUESTO SUPRIMIDO PRUEBA', 'OPERATIVO', 'INACTIVO');
            INSERT INTO resources.tb_personas (persona_id, persona_doc_identidad, persona_nombres, persona_apellidos) VALUES " . implode(', ', $personas) . ";
            INSERT INTO tthh.tb_personal (personal_id, fk_persona_id, personal_estado) VALUES
                (9401, 9401, 'EN FUNCIONES'), (9402, 9402, 'EN FUNCIONES'), (9403, 9403, 'PASIVO'), (9404, 9404, 'EN FUNCIONES'),
                (9405, 9405, 'EN FUNCIONES'), (9406, 9406, 'EN FUNCIONES'), (9407, 9407, 'EN FUNCIONES');
            INSERT INTO tthh.tb_personal_puestos (ppersonal_id, fk_personal_id, fk_puesto_id, ppersonal_estado, personal_fecha_ingreso, personal_fecha_salida) VALUES
                (9401, 9401, 9401, 'EN FUNCIONES', '2020-01-01', NULL),          -- vigente operativo
                (9402, 9402, 9401, 'SALIDA', '2020-01-01', '2024-01-31'),        -- salió (asignación cerrada)
                (9403, 9403, 9401, 'EN FUNCIONES', '2020-01-01', NULL),          -- ficha PASIVO
                (9404, 9404, 9401, 'EN FUNCIONES', '2020-01-01', '2024-06-30'),  -- contrato con fecha de salida pasada pero sigue EN FUNCIONES
                (9405, 9405, 9403, 'EN FUNCIONES', '2020-01-01', NULL),          -- puesto INACTIVO
                (9406, 9406, 9401, 'EN FUNCIONES', '2018-01-01', NULL),          -- dos asignaciones abiertas: vale la más reciente
                (9408, 9406, 9402, 'EN FUNCIONES', '2023-01-01', NULL),
                (9409, 9407, 9402, 'EN FUNCIONES', '2021-01-01', '2099-12-31');  -- administrativo
            SET session_replication_role = origin;");

        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::$puerto = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);
        $env = array_merge(getenv(), [
            'BCBSD_JWT_SECRET' => self::SECRETO, 'BCBSD_DB_HOST' => $host, 'BCBSD_DB_PORT' => $port,
            'BCBSD_DB_NAME' => getenv('BCBSD_TEST_DB_NAME'), 'BCBSD_DB_USER' => getenv('BCBSD_TEST_DB_USER') ?: 'postgres',
            'BCBSD_DB_PASS' => getenv('BCBSD_TEST_DB_PASS') ?: '',
        ]);
        self::$servidor = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . self::$puerto, '-t', dirname(__DIR__, 2)],
            [1 => ['file', '/dev/null', 'w'], 2 => ['file', sys_get_temp_dir() . '/bcbsd-api-personal.log', 'w']], $pipes, dirname(__DIR__, 2), $env);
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

    /** Borra solo lo que creó la prueba (IDs 9401-9409) */
    private static function limpiar(): void
    {
        self::$pdo->exec("
            DELETE FROM tthh.tb_personal_puestos WHERE ppersonal_id BETWEEN 9401 AND 9409;
            DELETE FROM tthh.tb_personal WHERE personal_id BETWEEN 9401 AND 9409;
            DELETE FROM tthh.tb_puestos WHERE puesto_id BETWEEN 9401 AND 9409;
            DELETE FROM resources.tb_personas WHERE persona_id BETWEEN 9401 AND 9409;
            DELETE FROM admin.tb_usuarios WHERE usuario_id = 9401;");
    }

    protected function setUp(): void
    {
        if (!self::$pdo) {
            $this->markTestSkipped('Defina BCBSD_TEST_DB_NAME para ejecutar las pruebas de integración');
        }
    }

    private function api(string $ruta): array
    {
        $token = jwtEmitir(['sub' => 9401, 'tipo' => 'usuario'], 600, self::SECRETO);
        $ctx = stream_context_create(['http' => ['method' => 'GET', 'ignore_errors' => true, 'timeout' => 15,
            'header' => "Authorization: Bearer $token"]]);
        $texto = file_get_contents('http://127.0.0.1:' . self::$puerto . '/servicios/' . $ruta, false, $ctx);
        return [(int) explode(' ', $http_response_header[0])[1], json_decode($texto, true), $texto];
    }

    /** ppersonal_id de prueba que devuelve la lista */
    private function propios(array $filas): array
    {
        $ids = array_map('intval', array_column($filas, 'ppersonal_id'));
        $ids = array_values(array_filter($ids, fn($i) => $i >= 9401 && $i <= 9409));
        sort($ids);
        return $ids;
    }

    public function testVistaSoloPersonalEnFuncionesUnaFilaPorPersona(): void
    {
        $ids = self::$pdo->query('SELECT ppersonal_id FROM tthh.vw_personal_en_funciones WHERE ppersonal_id BETWEEN 9401 AND 9409 ORDER BY 1')
            ->fetchAll(PDO::FETCH_COLUMN);
        $this->assertSame([9401, 9404, 9408, 9409], array_map('intval', $ids));
    }

    public function testGetPersonalYOperativo(): void
    {
        [$codigo, $filas, $texto] = $this->api('tthh/getPersonal.php');
        $this->assertSame(200, $codigo, $texto);
        $this->assertSame([9401, 9404, 9408, 9409], $this->propios($filas));

        [$codigo, $filas, $texto] = $this->api('tthh/getPersonalOperativo.php');
        $this->assertSame(200, $codigo, $texto);
        $this->assertSame([9401, 9404], $this->propios($filas));
    }

    public function testGetPersonalPorIdMuestraCualquierEstado(): void
    {
        // Para mostrar a quien ya figura en un documento antiguo
        [$codigo, $fila, $texto] = $this->api('tthh/getPersonal.php?id=9402');
        $this->assertSame(200, $codigo, $texto);
        $this->assertSame(9402, (int) $fila['ppersonal_id']);
        $this->assertSame(404, $this->api('tthh/getPersonal.php?id=9399999')[0]);
    }

    public function testCatalogoDePartes(): void
    {
        self::$pdo->exec("INSERT INTO admin.tb_usuario_rol (fk_usuario_id, fk_rol_id) SELECT 9401, rol_id FROM admin.tb_roles WHERE rol_codigo = 'OPE_PARTES'
                           AND NOT EXISTS (SELECT 1 FROM admin.tb_usuario_rol WHERE fk_usuario_id = 9401)");
        try {
            [$codigo, $cat, $texto] = $this->api('operaciones/getCatalogosParte.php');
            $this->assertSame(200, $codigo, $texto);
            $ids = array_values(array_filter(array_map('intval', array_column($cat['personal'], 'personal_id')), fn($i) => $i >= 9401 && $i <= 9409));
            sort($ids);
            // 9406 tiene dos asignaciones abiertas: una sola fila (en partes se prefiere la operativa)
            $this->assertSame([9401, 9404, 9406, 9407], $ids);
        } finally {
            self::$pdo->exec('DELETE FROM admin.tb_usuario_rol WHERE fk_usuario_id = 9401');
        }
    }
}
