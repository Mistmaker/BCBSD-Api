<?php

use PHPUnit\Framework\TestCase;

/**
 * Talento Humano: historial de contratos y cambios de puesto (migrations/tthh/02 y 03, servicios/tthh/*Contrato*, setMovimiento,
 * getHistorialPersonal). Usa IDs 9501-9509 y el usuario 9501; al terminar borra solo eso.
 */
final class HistorialContratosApiTest extends TestCase
{
    private const SECRETO = 'secreto-de-prueba-integracion-de-al-menos-32-caracteres';
    private const PDF = "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\nContrato de prueba escaneado.............................";
    private static ?PDO $pdo = null;
    /** @var resource|null */
    private static $servidor = null;
    private static int $puerto = 0;
    private static string $docs = '';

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
        self::$pdo->exec("SET session_replication_role = replica;
            INSERT INTO admin.tb_usuarios (usuario_id, fk_persona_id, fk_perfil_id, usuario_login, usuario_pass) VALUES
                (9501, 9501, 1, 'prueba_tthh', 'x'), (9502, 9501, 1, 'prueba_tthh_consulta', 'x');
            INSERT INTO tthh.tb_puestos (puesto_id, puesto_nombre, puesto_modalidad, puesto_estado) VALUES
                (9501, 'BOMBERO PRUEBA TTHH', 'OPERATIVO', 'ACTIVO'), (9502, 'SARGENTO PRUEBA TTHH', 'OPERATIVO', 'ACTIVO');
            INSERT INTO resources.tb_personas (persona_id, persona_doc_identidad, persona_nombres, persona_apellidos) VALUES
                (9501, '9995010001', 'ANA', 'ZZTTHH UNO'), (9502, '9995010002', 'BETO', 'ZZTTHH DOS');
            INSERT INTO tthh.tb_personal (personal_id, fk_persona_id, personal_estado) VALUES (9501, 9501, 'EN FUNCIONES'), (9502, 9502, 'EN FUNCIONES');
            -- Sistema anterior: la fecha de salida es el fin del contrato (vencido) y sigue EN FUNCIONES
            INSERT INTO tthh.tb_personal_puestos (ppersonal_id, fk_personal_id, fk_puesto_id, ppersonal_estado, personal_contrato,
                                                  personal_fecha_ingreso, personal_fecha_salida, personal_baselegal) VALUES
                (9501, 9501, 9501, 'EN FUNCIONES', 'contrato ocasional', '2023-01-01', '2023-12-31', 'Art. 58 LOSEP'),
                (9502, 9502, 9501, 'EN FUNCIONES', NULL, NULL, NULL, NULL);
            SET session_replication_role = origin;
            INSERT INTO admin.tb_usuario_rol (fk_usuario_id, fk_rol_id) SELECT 9501, rol_id FROM admin.tb_roles
             WHERE rol_codigo IN ('TTHH_PERSONAL', 'TTHH_CONTRATO_GESTIONAR', 'TTHH_MOVIMIENTO_REGISTRAR');
            INSERT INTO admin.tb_usuario_rol (fk_usuario_id, fk_rol_id) SELECT 9502, rol_id FROM admin.tb_roles WHERE rol_codigo = 'TTHH_PERSONAL';");
        // Paso de la migración que genera los contratos y movimientos desde las asignaciones (re-ejecutable)
        $paso = file_get_contents(dirname(__DIR__, 2) . '/migrations/tthh/03-contratos-desde-asignaciones.sql');
        self::$pdo->exec($paso);
        self::$pdo->exec($paso);

        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::$puerto = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);
        self::$docs = sys_get_temp_dir() . '/bcbsd-docs-tthh-' . getmypid();
        $env = array_merge(getenv(), [
            'BCBSD_DOCS_DIR' => self::$docs,
            'BCBSD_JWT_SECRET' => self::SECRETO, 'BCBSD_DB_HOST' => $host, 'BCBSD_DB_PORT' => $port,
            'BCBSD_DB_NAME' => getenv('BCBSD_TEST_DB_NAME'), 'BCBSD_DB_USER' => getenv('BCBSD_TEST_DB_USER') ?: 'postgres',
            'BCBSD_DB_PASS' => getenv('BCBSD_TEST_DB_PASS') ?: '',
        ]);
        self::$servidor = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . self::$puerto, '-t', dirname(__DIR__, 2)],
            [1 => ['file', '/dev/null', 'w'], 2 => ['file', sys_get_temp_dir() . '/bcbsd-api-tthh.log', 'w']], $pipes, dirname(__DIR__, 2), $env);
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
        if (self::$docs) {
            exec('rm -rf ' . escapeshellarg(self::$docs));
        }
    }

    /** Borra solo lo que creó la prueba (funcionarios 9501-9509 y lo que registró el usuario 9501) */
    private static function limpiar(): void
    {
        self::$pdo->exec("
            DELETE FROM tthh.tb_personal_movimientos WHERE fk_personal_id BETWEEN 9501 AND 9509;
            UPDATE tthh.tb_personal_contratos SET fk_contrato_anterior = NULL WHERE fk_personal_id BETWEEN 9501 AND 9509;
            DELETE FROM tthh.tb_personal_contratos WHERE fk_personal_id BETWEEN 9501 AND 9509;
            DELETE FROM tthh.tb_personal_puestos WHERE fk_personal_id BETWEEN 9501 AND 9509;
            DELETE FROM tthh.tb_personal WHERE personal_id BETWEEN 9501 AND 9509;
            DELETE FROM tthh.tb_puestos WHERE puesto_id BETWEEN 9501 AND 9509;
            DELETE FROM resources.tb_personas WHERE persona_id BETWEEN 9501 AND 9509;
            DELETE FROM admin.tb_usuario_rol WHERE fk_usuario_id IN (9501, 9502);
            DELETE FROM admin.tb_usuarios WHERE usuario_id IN (9501, 9502);");
    }

    protected function setUp(): void
    {
        if (!self::$pdo) {
            $this->markTestSkipped('Defina BCBSD_TEST_DB_NAME para ejecutar las pruebas de integración');
        }
    }

    private function api(string $metodo, string $ruta, $cuerpo = null, int $usuario = 9501): array
    {
        $token = jwtEmitir(['sub' => $usuario, 'tipo' => 'usuario'], 600, self::SECRETO);
        $ctx = stream_context_create(['http' => ['method' => $metodo, 'ignore_errors' => true, 'timeout' => 15,
            'header' => "Authorization: Bearer $token\r\nContent-Type: application/json", 'content' => $cuerpo === null ? '' : json_encode($cuerpo)]]);
        $texto = file_get_contents('http://127.0.0.1:' . self::$puerto . '/servicios/' . $ruta, false, $ctx);
        return [(int) explode(' ', $http_response_header[0])[1], json_decode($texto, true), $texto, $http_response_header];
    }

    private function multipart(array $datos, string $pdf): array
    {
        $limite = '----bcbsd' . bin2hex(random_bytes(8));
        $cuerpo = "--$limite\r\nContent-Disposition: form-data; name=\"datos\"\r\n\r\n" . json_encode($datos) . "\r\n"
            . "--$limite\r\nContent-Disposition: form-data; name=\"contrato_pdf\"; filename=\"contrato.pdf\"\r\nContent-Type: application/pdf\r\n\r\n$pdf\r\n--$limite--\r\n";
        $token = jwtEmitir(['sub' => 9501, 'tipo' => 'usuario'], 600, self::SECRETO);
        $ctx = stream_context_create(['http' => ['method' => 'POST', 'ignore_errors' => true, 'timeout' => 15,
            'header' => "Authorization: Bearer $token\r\nContent-Type: multipart/form-data; boundary=$limite", 'content' => $cuerpo]]);
        $texto = file_get_contents('http://127.0.0.1:' . self::$puerto . '/servicios/tthh/setContrato.php', false, $ctx);
        return [(int) explode(' ', $http_response_header[0])[1], json_decode($texto, true), $texto];
    }

    private function fila(int $personalId): array
    {
        [$st, $filas, $t] = $this->api('GET', 'tthh/getHistorialPersonal.php');
        $this->assertSame(200, $st, $t);
        return array_values(array_filter($filas, fn($f) => (int) $f['personal_id'] === $personalId))[0];
    }

    public function testDatosHeredadosSinBorrarNada(): void
    {
        $f = $this->fila(9501);
        $this->assertSame('VENCIDO', $f['contrato_situacion']);
        $this->assertTrue($f['en_funciones'], 'el contrato vencido NO lo saca de los selects');
        $this->assertSame('CONTRATO OCASIONAL', $f['contrato_tipo']);
        $this->assertSame('SIN CONTRATO', $this->fila(9502)['contrato_situacion'], 'sin fecha de ingreso no se inventa el contrato');
        // tb_personal_puestos no se modificó
        $pp = self::$pdo->query('SELECT personal_contrato, personal_fecha_salida::text FROM tthh.tb_personal_puestos WHERE ppersonal_id = 9501')->fetch(PDO::FETCH_NUM);
        $this->assertSame(['contrato ocasional', '2023-12-31'], $pp);

        [$st, $h] = $this->api('GET', 'tthh/getHistorialPersonal.php?id=9501');
        $this->assertSame(200, $st);
        $this->assertCount(1, $h['contratos']);
        $this->assertSame('IMPORTADO', $h['contratos'][0]['contrato_origen']);
        $this->assertSame('Art. 58 LOSEP', $h['contratos'][0]['contrato_baselegal']);
        $this->assertSame(['INGRESO'], array_column($h['movimientos'], 'movimiento_tipo'));
        $this->assertSame(404, $this->api('GET', 'tthh/getHistorialPersonal.php?id=9599999')[0]);
    }

    public function testRenovacionPdfYAnulacion(): void
    {
        $importado = (int) self::$pdo->query('SELECT contrato_id FROM tthh.tb_personal_contratos WHERE fk_personal_id = 9501')->fetchColumn();
        $base = ['fk_personal_id' => 9501, 'fk_ppersonal_id' => 9501, 'contrato_tipo' => 'CONTRATO OCASIONAL', 'contrato_regimen' => 'LOSEP'];

        // Sin privilegio de gestión
        [$st] = $this->api('POST', 'tthh/setContrato.php', $base, 9502);
        $this->assertSame(403, $st);
        // Se cruza con el importado
        [$st, $r] = $this->api('POST', 'tthh/setContrato.php', $base + ['contrato_fecha_inicio' => '2023-06-01', 'contrato_fecha_fin' => '2024-05-31']);
        $this->assertSame(422, $st);
        $this->assertStringContainsString('se cruzan', $r['msg']);

        // Renovación con PDF: deja de estar VENCIDO
        $hasta = date('Y-m-d', strtotime('+1 year'));
        [$st, $r, $t] = $this->multipart($base + ['fk_contrato_anterior' => $importado, 'contrato_fecha_inicio' => '2024-01-01',
                                                  'contrato_fecha_fin' => $hasta, 'contrato_numero' => 'CT-2024-15'], self::PDF);
        $this->assertSame(201, $st, $t);
        $this->assertSame('Renovación registrada', $r['msg']);
        $renovacion = (int) $r['id'];
        $this->assertFileExists(self::$docs . "/contratos/CTR-9995010001-$renovacion.pdf");
        $this->assertSame('VIGENTE', $this->fila(9501)['contrato_situacion']);
        [$st, , , $cab] = $this->api('GET', "tthh/getContratoPdf.php?id=$renovacion", null, 9502);
        $this->assertSame(200, $st);
        $this->assertContains('Content-Type: application/pdf', $cab);
        // No se renueva dos veces el mismo contrato
        [$st, $r] = $this->api('POST', 'tthh/setContrato.php', $base + ['fk_contrato_anterior' => $importado, 'contrato_fecha_inicio' => '2030-01-01']);
        $this->assertSame(422, $st);
        $this->assertStringContainsString('ya tiene registrada su renovación', $r['msg']);

        // La asignación ya la gestiona TTHH: el paso de la migración no agrega renovaciones desde el sistema anterior
        self::$pdo->exec("UPDATE tthh.tb_personal_puestos SET personal_fecha_salida = '2040-12-31' WHERE ppersonal_id = 9501");
        self::$pdo->exec(file_get_contents(dirname(__DIR__, 2) . '/migrations/tthh/03-contratos-desde-asignaciones.sql'));
        $this->assertSame(2, (int) self::$pdo->query('SELECT count(*) FROM tthh.tb_personal_contratos WHERE fk_personal_id = 9501')->fetchColumn());

        // Anular exige motivo y conserva el registro
        [$st] = $this->api('POST', 'tthh/setContrato.php', ['contrato_id' => $renovacion, 'accion' => 'ANULAR', 'motivo' => '']);
        $this->assertSame(422, $st);
        [$st, , $t] = $this->api('POST', 'tthh/setContrato.php', ['contrato_id' => $renovacion, 'accion' => 'ANULAR', 'motivo' => 'Registrado por error']);
        $this->assertSame(200, $st, $t);
        $this->assertSame('VENCIDO', $this->fila(9501)['contrato_situacion']);
        [$st, $r] = $this->api('POST', 'tthh/setContrato.php', ['contrato_id' => $renovacion, 'accion' => 'ANULAR', 'motivo' => 'Otra vez']);
        $this->assertSame(422, $st);

        // Corregir el importado: queda marcado como actualizado
        [$st, , $t] = $this->api('POST', 'tthh/setContrato.php', $base + ['contrato_id' => $importado, 'contrato_fecha_inicio' => '2023-01-01',
                                                                         'contrato_fecha_fin' => '2023-12-31', 'contrato_observacion' => 'Revisado']);
        $this->assertSame(200, $st, $t);
        $this->assertNotNull(self::$pdo->query("SELECT contrato_actualizado FROM tthh.tb_personal_contratos WHERE contrato_id = $importado")->fetchColumn());
    }

    public function testCambioDePuestoConservaLaAsignacionAnterior(): void
    {
        $cambio = ['fk_ppersonal_anterior' => 9502, 'fk_puesto_nuevo' => 9502, 'movimiento_fecha' => date('Y-m-d'),
                   'movimiento_motivo' => 'Ascenso por concurso', 'movimiento_documento' => 'AP-2026-100'];
        [$st] = $this->api('POST', 'tthh/setMovimiento.php', $cambio, 9502);
        $this->assertSame(403, $st);
        [$st, $r] = $this->api('POST', 'tthh/setMovimiento.php', ['fk_puesto_nuevo' => 9501] + $cambio);
        $this->assertSame(422, $st);
        $this->assertStringContainsString('mismo que el actual', $r['msg']);

        [$st, $r, $t] = $this->api('POST', 'tthh/setMovimiento.php', $cambio);
        $this->assertSame(201, $st, $t);
        $nueva = (int) $r['ppersonal_id'];
        $this->assertNotSame(9502, $nueva);
        // La asignación anterior sigue existiendo con su puesto (los documentos que la referencian no cambian)
        $anterior = self::$pdo->query('SELECT fk_puesto_id, ppersonal_estado FROM tthh.tb_personal_puestos WHERE ppersonal_id = 9502')->fetch(PDO::FETCH_NUM);
        $this->assertSame([9501, 'CAMBIO DE PUESTO'], $anterior);
        // Los selects muestran el puesto nuevo
        $vigente = self::$pdo->query('SELECT ppersonal_id, puesto_nombre FROM tthh.vw_personal_en_funciones WHERE personal_id = 9502')->fetch(PDO::FETCH_NUM);
        $this->assertSame([$nueva, 'SARGENTO PRUEBA TTHH'], $vigente);
        // No se puede volver a mover desde la asignación cerrada
        [$st, $r] = $this->api('POST', 'tthh/setMovimiento.php', $cambio);
        $this->assertSame(422, $st);

        // Historial; el paso de la migración no genera un contrato ni otro movimiento para la asignación nueva
        self::$pdo->exec(file_get_contents(dirname(__DIR__, 2) . '/migrations/tthh/03-contratos-desde-asignaciones.sql'));
        [, $h] = $this->api('GET', 'tthh/getHistorialPersonal.php?id=9502');
        $this->assertSame(['CAMBIO DE PUESTO', 'INGRESO'], array_column($h['movimientos'], 'movimiento_tipo'));
        $this->assertSame('BOMBERO PRUEBA TTHH', $h['movimientos'][0]['puesto_anterior']);
        $this->assertSame('SARGENTO PRUEBA TTHH', $h['movimientos'][0]['puesto_nuevo']);
        $this->assertSame([], $h['contratos']);
    }

    public function testCatalogos(): void
    {
        [$st, $c, $t] = $this->api('GET', 'tthh/getCatalogosHistorial.php', null, 9502);
        $this->assertSame(200, $st, $t);
        $this->assertContains('NOMBRAMIENTO DEFINITIVO', $c['tipos']);
        $this->assertContains('LOSEP', $c['regimenes']);
        $this->assertContains('SARGENTO PRUEBA TTHH', array_column($c['puestos'], 'puesto_nombre'));
        $this->assertSame(30, $c['dias_aviso']);
    }
}
