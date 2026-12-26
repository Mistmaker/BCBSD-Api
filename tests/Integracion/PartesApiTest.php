<?php

use PHPUnit\Framework\TestCase;

/**
 * Partes de servicio: registro con numeración por estación y año, validaciones, edición, anulación y estadística.
 * Mismas condiciones que MantenimientoApiTest. IDs 9801-9899 (estación T-98), borrados al terminar.
 */
final class PartesApiTest extends TestCase
{
    private const SECRETO = 'secreto-de-prueba-integracion-de-al-menos-32-caracteres';
    private static ?PDO $pdo = null;
    /** @var resource|null */
    private static $servidor = null;
    private static int $puerto = 0;
    private static string $docs = '';
    private static array $paramsMapa = [];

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
            INSERT INTO admin.tb_usuarios (usuario_id, fk_persona_id, fk_perfil_id, usuario_login, usuario_pass)
                 VALUES (9801, 1, 1, 'prueba.partes1', 'x'), (9802, 1, 1, 'prueba.partes2', 'x'), (9803, 9803, 1, 'prueba.partes3', 'x');
            INSERT INTO operaciones.tb_estaciones (estacion_id, estacion_nombre, fk_jornada_id)
                 VALUES (9801, 'T-98', (SELECT jornada_id FROM tthh.tb_jornadas_trabajo WHERE jornada_nombre = 'OPERATIVOS 24H/48H'));
            INSERT INTO tthh.tb_personal_puestos (ppersonal_id, fk_personal_id, fk_puesto_id, ppersonal_estado)
                 VALUES (9801, 9801, (SELECT min(puesto_id) FROM tthh.tb_puestos), 'EN FUNCIONES'), (9802, 9802, (SELECT min(puesto_id) FROM tthh.tb_puestos), 'EN FUNCIONES'),
                        (9803, 9803, (SELECT min(puesto_id) FROM tthh.tb_puestos), 'FINALIZADO');
            -- Distributivo desde el 1 de junio de 2025 a las 08:00 con tres pelotones en la estación de prueba
            INSERT INTO operaciones.tb_distributivo (distributivo_id, distributivo_codigo, distributivo_periodo_inicio) VALUES (9801, 'PRUEBA-9801', '2025-06-01');
            INSERT INTO operaciones.tb_pelotones (peloton_id, fk_estacion_id, peloton_nombre)
                 VALUES (9801, 9801, 'Primer pelotón'), (9802, 9801, 'Segundo pelotón'), (9803, 9801, 'Tercer pelotón');
            INSERT INTO operaciones.tb_distributivo_peloton (dist_pelo_id, fk_peloton_id, fk_distributivo_id) VALUES (9801, 9801, 9801), (9802, 9802, 9801), (9803, 9803, 9801);
            INSERT INTO operaciones.tb_tropas (tropa_id, fk_dist_pelo_id, fk_personal_id, tropa_cargo) VALUES (9801, 9802, 9801, 'CLASE DE GUARDIA'), (9802, 9801, 9802, 'BOMBERO');
            INSERT INTO resources.tb_personas (persona_id, persona_doc_identidad, persona_nombres, persona_apellidos)
                 VALUES (9801, 'P9801', 'ANA', 'PRUEBA UNO'), (9802, 'P9802', 'LUIS', 'PRUEBA DOS'), (9803, 'P9803', 'JOSE', 'PRUEBA ANTIGUO');
            INSERT INTO tthh.tb_personal (personal_id, fk_persona_id, fk_estacion_id) VALUES (9801, 9801, 9801), (9802, 9802, 9801), (9803, 9803, 9801);
            INSERT INTO administrativo.tb_vehiculos (vehiculo_id, fk_usuario_id, fk_marca_id, vehiculo_placa, vehiculo_sigla, vehiculo_tipo, vehiculo_combustible, vehiculo_estado, fk_estacion_id)
                 VALUES (9801, 1, 1, 'PRB-9801', 'R-98', 'AUTOBOMBA', 'DIESEL', 'ACTIVO', 9801), (9802, 1, 1, 'PRB-9802', 'A-98', 'AMBULANCIA', 'DIESEL', 'ACTIVO', 9801);
            SET session_replication_role = origin;
            INSERT INTO admin.tb_usuario_rol (fk_usuario_id, fk_rol_id) SELECT 9801, rol_id FROM admin.tb_roles
             WHERE rol_codigo IN ('OPE_PARTES', 'OPE_PARTE_REGISTRAR', 'OPE_PARTE_ANULAR', 'OPE_PARTES_ESTADISTICAS', 'ADM_BITACORA_VEHICULOS', 'SBJ_ESTADISTICAS');
            INSERT INTO admin.tb_usuario_rol (fk_usuario_id, fk_rol_id) SELECT 9802, rol_id FROM admin.tb_roles
             WHERE rol_codigo IN ('OPE_PARTES', 'OPE_PARTE_REGISTRAR');
            INSERT INTO admin.tb_usuario_rol (fk_usuario_id, fk_rol_id) SELECT 9803, rol_id FROM admin.tb_roles WHERE rol_codigo IN ('OPE_PARTES', 'OPE_DESPACHO', 'SBJ_INTERVENCIONES', 'ADM_DASHBOARD', 'ADM_VEHICULOS', 'ADM_OPERADORES', 'ADM_MOVILIZACION');");

        // Servidor de mapas simulado: un cuadro PNG en disco (file://) y documentos en una carpeta temporal
        self::$docs = sys_get_temp_dir() . '/bcbsd-partes-docs-' . getmypid();
        @mkdir(self::$docs, 0750, true);
        $t = imagecreatetruecolor(256, 256);
        imagefill($t, 0, 0, imagecolorallocate($t, 210, 225, 210));
        imagepng($t, self::$docs . '/cuadro.png');
        foreach (self::$pdo->query("SELECT param_key, param_value FROM admin.tb_params WHERE param_key IN ('MAPA_CALLES_URL', 'MAPA_SATELITE_URL')") as $f) {
            self::$paramsMapa[$f['param_key']] = $f['param_value'];
        }
        self::mapaUrl('file://' . self::$docs . '/cuadro.png');

        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::$puerto = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);
        $env = array_merge(getenv(), [
            'BCBSD_JWT_SECRET' => self::SECRETO, 'BCBSD_DB_HOST' => $host, 'BCBSD_DB_PORT' => $port,
            'BCBSD_DB_NAME' => getenv('BCBSD_TEST_DB_NAME'), 'BCBSD_DB_USER' => getenv('BCBSD_TEST_DB_USER') ?: 'postgres',
            'BCBSD_DB_PASS' => getenv('BCBSD_TEST_DB_PASS') ?: '', 'BCBSD_DOCS_DIR' => self::$docs,
        ]);
        self::$servidor = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . self::$puerto, '-t', dirname(__DIR__, 2)],
            [1 => ['file', '/dev/null', 'w'], 2 => ['file', sys_get_temp_dir() . '/bcbsd-api-partes.log', 'w']], $pipes, dirname(__DIR__, 2), $env);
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
            foreach (self::$paramsMapa as $k => $v) {
                self::$pdo->prepare('UPDATE admin.tb_params SET param_value = ? WHERE param_key = ?')->execute([$v, $k]);
            }
        }
        if (self::$docs && is_dir(self::$docs)) {
            exec('rm -rf ' . escapeshellarg(self::$docs));
        }
    }

    /** URL del servidor de mapas (calles y satélite) para la prueba */
    private static function mapaUrl(string $url): void
    {
        self::$pdo->prepare("UPDATE admin.tb_params SET param_value = ? WHERE param_key IN ('MAPA_CALLES_URL', 'MAPA_SATELITE_URL')")->execute([$url]);
    }

    private static function limpiar(): void
    {
        self::$pdo->exec("
            DELETE FROM operaciones.tb_partes WHERE fk_estacion_id = 9801;
            DELETE FROM operaciones.tb_partes_catalogo_recursos WHERE recurso_descripcion LIKE 'PRUEBA %';
            DELETE FROM administrativo.tb_vehiculos WHERE vehiculo_id IN (9801, 9802);
            DELETE FROM operaciones.tb_tropas WHERE tropa_id IN (9801, 9802);
            DELETE FROM operaciones.tb_distributivo_peloton WHERE dist_pelo_id IN (9801, 9802, 9803);
            DELETE FROM operaciones.tb_pelotones WHERE peloton_id IN (9801, 9802, 9803);
            DELETE FROM operaciones.tb_distributivo WHERE distributivo_id = 9801;
            DELETE FROM tthh.tb_personal_puestos WHERE ppersonal_id IN (9801, 9802, 9803);
            DELETE FROM tthh.tb_personal WHERE personal_id IN (9801, 9802, 9803);
            DELETE FROM resources.tb_personas WHERE persona_id IN (9801, 9802, 9803);
            DELETE FROM operaciones.tb_estaciones WHERE estacion_id = 9801;
            DELETE FROM admin.tb_usuario_rol WHERE fk_usuario_id IN (9801, 9802, 9803);
            DELETE FROM admin.tb_usuarios WHERE usuario_id IN (9801, 9802, 9803);");
    }

    protected function setUp(): void
    {
        if (!self::$pdo) {
            $this->markTestSkipped('Defina BCBSD_TEST_DB_NAME para ejecutar las pruebas de integración');
        }
    }

    private function api(string $metodo, string $ruta, $cuerpo = null, int $usuario = 9801): array
    {
        $ctx = stream_context_create(['http' => [
            'method' => $metodo, 'ignore_errors' => true, 'timeout' => 30,
            'header' => 'Authorization: Bearer ' . jwtEmitir(['sub' => $usuario, 'tipo' => 'usuario'], 600, self::SECRETO) . "\r\nContent-Type: application/json",
            'content' => $cuerpo === null ? '' : json_encode($cuerpo),
        ]]);
        $texto = file_get_contents('http://127.0.0.1:' . self::$puerto . (str_starts_with($ruta, 'reportes/') ? '/' : '/servicios/') . $ruta, false, $ctx);
        return [(int) explode(' ', $http_response_header[0])[1], json_decode($texto, true), $texto];
    }

    private function parte(array $cambios = []): array
    {
        return array_merge([
            'parte_tipo' => 'AUXILIO', 'parte_fecha' => '2025-03-10', 'fk_estacion_id' => 9801, 'parte_hora_aviso' => '22:05',
            'parte_tipo_dia' => 'LABORABLE', 'parte_forma_aviso' => 'Cabina de radio', 'parte_calle_principal' => 'Av. Del Cooperativismo',
            'parte_calle_secundaria' => 'Sin nombre', 'parte_descripcion_operaciones' => "A nuestra llegada...\nSe evacuó el menaje.",
            'personal' => [
                ['fk_personal_id' => 9801, 'parte_personal_rol' => 'PERSONA AL MANDO DE LA EMERGENCIA', 'parte_personal_rango' => 'Bro. V.', 'parte_personal_grupo' => 'Pelotón 1'],
                ['fk_personal_id' => 9802, 'parte_personal_rol' => 'PERSONAL OPERATIVO', 'parte_personal_rango' => 'Bro. 2', 'parte_personal_grupo' => 'Pelotón 1'],
                ['fk_personal_id' => null, 'parte_personal_rol' => '', 'parte_personal_rango' => '', 'parte_personal_grupo' => ''], // fila vacía: se ignora
            ],
            'vehiculos' => [[
                'fk_vehiculo_id' => 9801, 'parte_vehiculo_km_salida' => 23337, 'parte_vehiculo_km_retorno' => 23343,
                'parte_vehiculo_hora_despacho' => '2025-03-10T22:10', 'parte_vehiculo_hora_salida' => '2025-03-10T22:14',
                'parte_vehiculo_hora_arribo' => '2025-03-10T22:20', 'parte_vehiculo_hora_fin_operaciones' => '2025-03-10T23:20',
                'parte_vehiculo_apoyo' => 'Apoyo interno',
            ]],
            'tipos_auxilio' => [['parte_auxilio_clave' => '10-1', 'parte_auxilio_clasificacion' => 'Evacuación']],
            'parte_tipo_especifique' => 'Menaje + personas',
            'causas' => [['parte_causa_clave' => '10-1', 'parte_causa_clasificacion' => 'Auxilio', 'parte_causa_descripcion' => 'Daño de tubería']],
            'equipos_herramientas' => [['fk_estacion_id' => 9801, 'parte_recurso_descripcion' => 'Prueba EPP estructural', 'parte_recurso_cantidad' => 2]],
            'materiales_descartables' => [], 'insumos' => [],
            'victimas' => [['parte_victima_nombres' => 'Cordoba Jessica', 'parte_victima_edad' => 35, 'parte_victima_tipo_edad' => 'años', 'parte_victima_sexo' => 'F']],
            'fallecidos' => [['parte_fallecido_tipo_edad' => 'años']], // solo el valor por defecto: fila vacía
        ], $cambios);
    }

    public function testRegistroNumeracionYDetalles(): void
    {
        [$st] = $this->api('POST', 'operaciones/setParte.php', $this->parte(), 9803); // sin OPE_PARTE_REGISTRAR
        $this->assertSame(403, $st);

        // Identificación de la víctima: cédula ecuatoriana válida (no consume número)
        $invalida = $this->parte(['victimas' => [['parte_victima_nombres' => 'Cordoba Jessica', 'parte_victima_tipo_identificacion' => 'Cédula',
            'parte_victima_identificacion' => '1712345670']]]);
        [$st, $r] = $this->api('POST', 'operaciones/setParte.php', $invalida);
        $this->assertSame(422, $st);
        $this->assertStringContainsString('Identificación de la víctima (fila 1)', $r['msg']);

        [$st, $r, $t] = $this->api('POST', 'operaciones/setParte.php', $this->parte());
        $this->assertSame(201, $st, $t);
        $this->assertMatchesRegularExpression('/^[A-Z0-9]+-PA-T98-2025-0001$/', $r['parte_numero']);
        $id = $r['id'];

        [$st, $p, $t] = $this->api('GET', "operaciones/getPartes.php?id=$id");
        $this->assertSame(200, $st, $t);
        $this->assertSame(9801, (int) $p['fk_personal_id'], 'la persona al mando queda en la cabecera');
        $this->assertSame('22:14:00', $p['parte_hora_salida']);
        $this->assertSame('22:20:00', $p['parte_hora_arribo']);
        $this->assertSame('Av. Del Cooperativismo y Sin nombre', $p['parte_direccion']);
        $this->assertCount(2, $p['personal']);
        $this->assertSame('PRB-9801', $p['vehiculos'][0]['parte_vehiculo_placa'], 'placa tomada del registro del vehículo');
        $this->assertSame('R-98', $p['vehiculos'][0]['parte_vehiculo_siglas']);
        $this->assertSame('2025-03-10T22:20', $p['vehiculos'][0]['parte_vehiculo_hora_arribo']);
        $this->assertNotNull($p['tipos_auxilio'][0]['fk_tipo_auxilio_id'], 'tipo de auxilio enlazado al catálogo');
        $this->assertNotNull($p['causas'][0]['fk_causa_id'], 'causa enlazada al catálogo');
        $this->assertNotNull($p['equipos_herramientas'][0]['fk_recurso_id'], 'herramienta nueva agregada al catálogo');
        $this->assertSame('PRUEBA EPP ESTRUCTURAL', $p['equipos_herramientas'][0]['parte_recurso_descripcion']);
        $this->assertSame(1, (int) $p['parte_total_heridos']);
        $this->assertCount(0, $p['fallecidos']);

        // Mismo recurso escrito distinto: reutiliza el catálogo; secuencia +1 en la misma estación; incendio numera aparte
        $segundo = $this->parte(['equipos_herramientas' => [['parte_recurso_descripcion' => 'prueba epp estructural', 'parte_recurso_cantidad' => 1]]]);
        [$st, $r2, $t] = $this->api('POST', 'operaciones/setParte.php', $segundo, 9802);
        $this->assertSame(201, $st, $t);
        $this->assertStringEndsWith('-PA-T98-2025-0002', $r2['parte_numero']);
        $this->assertSame(1, (int) self::$pdo->query("SELECT count(*) FROM operaciones.tb_partes_catalogo_recursos WHERE recurso_descripcion = 'PRUEBA EPP ESTRUCTURAL'")->fetchColumn());
        [$st, $r3, $t] = $this->api('POST', 'operaciones/setParte.php', $this->parte(['parte_tipo' => 'INCENDIO', 'parte_fecha' => '2026-01-02',
            'causas' => [['parte_causa_descripcion' => 'Quema de basura']],
            'vehiculos' => [['fk_vehiculo_id' => 9802, 'parte_vehiculo_km_salida' => 100, 'parte_vehiculo_km_retorno' => 130,
                'parte_vehiculo_hora_salida' => '2026-01-02T22:15', 'parte_vehiculo_hora_arribo' => '2026-01-02T22:35',
                'parte_vehiculo_hora_fin_operaciones' => '2026-01-03T00:35']]]));
        $this->assertSame(201, $st, $t);
        $this->assertStringEndsWith('-PI-T98-2026-0001', $r3['parte_numero'], 'otro año y tipo: reinicia');

        // Listado con filtros
        [$st, $lista] = $this->api('GET', 'operaciones/getPartes.php?estacion=9801&tipo=AUXILIO&q=evacu', null, 9803);
        $this->assertSame(200, $st);
        $this->assertCount(2, $lista);
        $this->assertSame('R-98', $lista[0]['vehiculos']);

        // PDF para imprimir: con OPE_PARTES (también solo consulta); 404 si no existe
        $ctx = fn(int $u) => stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 60,
            'header' => 'Authorization: Bearer ' . jwtEmitir(['sub' => $u, 'tipo' => 'usuario'], 600, self::SECRETO)]]);
        $pdf = file_get_contents('http://127.0.0.1:' . self::$puerto . "/reportes/operaciones/parte.php?id=$id", false, $ctx(9803));
        $this->assertStringContainsString('200', $http_response_header[0]);
        $this->assertStringStartsWith('%PDF', $pdf);
        file_get_contents('http://127.0.0.1:' . self::$puerto . '/reportes/operaciones/parte.php?id=999999', false, $ctx(9803));
        $this->assertStringContainsString('404', $http_response_header[0]);
        $sinPermiso = self::$pdo->query("SELECT 1 FROM admin.tb_usuarios WHERE usuario_id = 9804")->fetchColumn();
        $this->assertFalse($sinPermiso);
        file_get_contents('http://127.0.0.1:' . self::$puerto . "/reportes/operaciones/parte.php?id=$id", false, $ctx(9804));
        $this->assertStringContainsString('403', $http_response_header[0]);

        // La bitácora del vehículo muestra la emergencia con sus km
        [$st, $b, $t] = $this->api('GET', 'administrativo/bitacora/getBitacoraVehiculo.php?id=9801&desde=2025-03-01&hasta=2025-03-31');
        $this->assertSame(200, $st, $t);
        $emergencias = array_values(array_filter($b['eventos'], fn($ev) => $ev['tipo'] === 'EMERGENCIA'));
        $this->assertCount(2, $emergencias);
        $this->assertSame(23343.0, (float) $emergencias[0]['km_fin']);
        $this->assertStringContainsString('Evacuación', $emergencias[0]['detalle']);

        // Kilometraje del vehículo (bitácora / mantenimiento)
        $this->assertSame(23343.0, (float) self::$pdo->query('SELECT vehiculo_kilometraje FROM administrativo.vw_vehiculos_kilometraje WHERE vehiculo_id = 9801')->fetchColumn());
    }

    /** El despachador crea solo el encabezado; quien atendió lo completa; el historial dice quién hizo cada paso */
    public function testDespachoEHistorial(): void
    {
        $enc = ['parte_tipo' => 'AUXILIO', 'fk_estacion_id' => 9801, 'parte_fecha' => date('Y-m-d'), 'parte_hora_aviso' => '10:15', 'parte_calle_principal' => 'Av. Quito',
            'parte_calle_secundaria' => 'Calle 1', 'parte_telefono' => '0999999999', 'vehiculos' => [9801]];
        $this->assertSame(403, $this->api('POST', 'operaciones/setDespacho.php', $enc, 9802)[0]);
        $this->assertSame(422, $this->api('POST', 'operaciones/setDespacho.php', ['parte_calle_principal' => ''] + $enc, 9803)[0]);
        [$st, $r, $t] = $this->api('POST', 'operaciones/setDespacho.php', $enc, 9803);
        $this->assertSame(201, $st, $t);
        $id = $r['id'];
        $this->assertStringContainsString('-PA-T98-' . date('Y') . '-', $r['parte_numero']);

        [, $p] = $this->api('GET', "operaciones/getPartes.php?id=$id");
        $this->assertSame(['PENDIENTE', 9803, 'Av. Quito y Calle 1', 'R-98'], [$p['parte_estado'], $p['fk_personal_despacho_id'], $p['parte_direccion'], $p['vehiculos'][0]['parte_vehiculo_siglas']]);
        [, $lista] = $this->api('GET', 'operaciones/getPartes.php?estado=PENDIENTE&estacion=9801');
        $this->assertSame([$id], array_column($lista, 'parte_id'));

        // El despachador corrige mientras está pendiente
        $this->assertSame(200, $this->api('PUT', 'operaciones/setDespacho.php', ['parte_id' => $id, 'parte_calle_principal' => 'Av. Esmeraldas', 'vehiculos' => [9801, 9802]] + $enc, 9803)[0]);
        $this->assertSame(422, $this->api('PUT', 'operaciones/setDespacho.php', ['parte_id' => $id, 'parte_tipo' => 'INCENDIO'] + $enc, 9803)[0]);

        // Quien atendió lo completa y luego lo finaliza
        $completo = $this->parte(['parte_id' => $id, 'parte_fecha' => date('Y-m-d'), 'fk_personal_despacho_id' => 9801]);
        $this->assertSame(422, $this->api('PUT', 'operaciones/setParte.php', ['personal' => []] + $completo, 9802)[0], 'incompleto: sigue pendiente');
        [$st, , $t] = $this->api('PUT', 'operaciones/setParte.php', $completo, 9802);
        $this->assertSame(200, $st, $t);
        $this->assertSame(200, $this->api('PUT', 'operaciones/setParte.php', ['parte_estado' => 'FINALIZADO', 'parte_novedades' => 'Sin novedad'] + $completo, 9802)[0]);
        $this->assertSame(422, $this->api('PUT', 'operaciones/setDespacho.php', ['parte_id' => $id] + $enc, 9803)[0], 'ya no es del despachador');
        $this->api('PUT', 'operaciones/setParte.php', ['parte_id' => $id, 'parte_estado' => 'ANULADO', 'parte_anulado_motivo' => 'Prueba']);

        [, $p] = $this->api('GET', "operaciones/getPartes.php?id=$id");
        $this->assertSame(9803, $p['fk_personal_despacho_id'], 'el despachador se conserva');
        $h = $p['historial'];
        $this->assertSame(['ENCABEZADO', 'ENCABEZADO CORREGIDO', 'COMPLETADO', 'FINALIZADO', 'ANULADO'], array_column($h, 'historial_accion'));
        $this->assertSame('PRUEBA ANTIGUO JOSE', $h[0]['usuario_nombre']);
        $this->assertSame('Cambió: direccion, calle principal', $h[1]['historial_detalle']);
        $this->assertSame(['PENDIENTE', 'REGISTRADO'], [$h[2]['historial_estado_anterior'], $h[2]['historial_estado_nuevo']]);
        $this->assertStringContainsString('novedades', $h[3]['historial_detalle']);
        $this->assertSame('Prueba', $h[4]['historial_detalle']);

        // La lista del despachador no lleva datos de personas ni la descripción
        [$st, $d, $t] = $this->api('GET', 'operaciones/getDespacho.php', null, 9803);
        $this->assertSame(200, $st, $t);
        $this->assertSame($id, $d[0]['parte_id']);
        $this->assertNotNull($d[0]['completado_por']);
        $this->assertStringNotContainsString('Cordoba', $t);
        $this->assertSame(200, $this->api('GET', 'operaciones/getDespacho.php?config=1', null, 9803)[0]);
    }

    public function testValidaciones(): void
    {
        $sinMando = $this->parte();
        $sinMando['personal'][0]['parte_personal_rol'] = 'PERSONAL OPERATIVO';
        [$st, $r] = $this->api('POST', 'operaciones/setParte.php', $sinMando);
        $this->assertSame(422, $st);
        $this->assertStringContainsString('al mando', $r['msg']);

        $km = $this->parte();
        $km['vehiculos'][0]['parte_vehiculo_km_retorno'] = 100;
        [$st, $r] = $this->api('POST', 'operaciones/setParte.php', $km);
        $this->assertSame(422, $st);
        $this->assertStringContainsString('km de ingreso', $r['msg']);

        $horas = $this->parte();
        $horas['vehiculos'][0]['parte_vehiculo_hora_arribo'] = '2025-03-10T22:00';
        [$st, $r] = $this->api('POST', 'operaciones/setParte.php', $horas);
        $this->assertSame(422, $st);
        $this->assertStringContainsString('orden', $r['msg']);

        [$st] = $this->api('POST', 'operaciones/setParte.php', $this->parte(['vehiculos' => []]));
        $this->assertSame(422, $st);
        [$st] = $this->api('POST', 'operaciones/setParte.php', $this->parte(['parte_fecha' => date('Y-m-d', strtotime('+2 days'))]));
        $this->assertSame(422, $st);
    }

    public function testEdicionAnulacionYEstadistica(): void
    {
        [$st, $r, $t] = $this->api('POST', 'operaciones/setParte.php', $this->parte(['parte_fecha' => '2025-04-01', 'parte_estado' => 'FINALIZADO']));
        $this->assertSame(201, $st, $t);
        $id = $r['id'];
        $edicion = $this->parte(['parte_id' => $id, 'parte_fecha' => '2025-04-01', 'parte_novedades' => 'Ninguna']);
        // Finalizado: solo quien tiene OPE_PARTE_ANULAR lo corrige
        [$st] = $this->api('PUT', 'operaciones/setParte.php', $edicion, 9802);
        $this->assertSame(422, $st);
        [$st, , $t] = $this->api('PUT', 'operaciones/setParte.php', $edicion);
        $this->assertSame(200, $st, $t);
        [$st] = $this->api('PUT', 'operaciones/setParte.php', array_merge($edicion, ['parte_tipo' => 'INCENDIO']));
        $this->assertSame(422, $st, 'no cambia el tipo de un parte numerado');

        // Estadística del período
        [$st, $e, $t] = $this->api('GET', 'operaciones/getEstadisticasPartes.php?desde=2025-03-01&hasta=2025-04-30&estacion=9801');
        $this->assertSame(200, $st, $t);
        $partes = $e['resumen']['partes'];
        $this->assertGreaterThanOrEqual(1, $partes);
        $this->assertSame(15.0, (float) $e['resumen']['respuesta_prom_min'], 'aviso 22:05 -> arribo 22:20');
        $this->assertCount(2, $e['por_mes']);
        $vehiculo = array_values(array_filter($e['por_vehiculo'], fn($v) => $v['vehiculo_id'] === 9801))[0];
        $this->assertSame($partes, $vehiculo['salidas']);
        $this->assertSame(6.0 * $partes, (float) $vehiculo['km']);
        $this->assertEqualsWithDelta(1.1, $vehiculo['horas'] / $partes, 0.01);
        $bombero = array_values(array_filter($e['por_bombero'], fn($b) => $b['personal_id'] === 9801))[0];
        $this->assertSame($partes, $bombero['al_mando']);
        $this->assertContains('PRUEBA EPP ESTRUCTURAL', array_column($e['por_recurso'], 'descripcion'));
        $this->assertSame($partes, $e['por_hora'][22]);
        [$st] = $this->api('GET', 'operaciones/getEstadisticasPartes.php', null, 9802);
        $this->assertSame(403, $st);

        // Anular: requiere privilegio y motivo; el parte sale de la estadística y no se edita
        [$st] = $this->api('PUT', 'operaciones/setParte.php', ['parte_id' => $id, 'parte_estado' => 'ANULADO', 'parte_anulado_motivo' => 'Duplicado'], 9802);
        $this->assertSame(403, $st);
        [$st] = $this->api('PUT', 'operaciones/setParte.php', ['parte_id' => $id, 'parte_estado' => 'ANULADO']);
        $this->assertSame(422, $st);
        [$st] = $this->api('PUT', 'operaciones/setParte.php', ['parte_id' => $id, 'parte_estado' => 'ANULADO', 'parte_anulado_motivo' => 'Duplicado']);
        $this->assertSame(200, $st);
        [, $e2] = $this->api('GET', 'operaciones/getEstadisticasPartes.php?desde=2025-03-01&hasta=2025-04-30&estacion=9801');
        $this->assertSame($partes - 1, $e2['resumen']['partes']);
        [$st] = $this->api('PUT', 'operaciones/setParte.php', $edicion);
        $this->assertSame(422, $st);
    }

    public function testInformeEstadisticoImprimible(): void
    {
        $im = imagecreatetruecolor(400, 150);
        ob_start();
        imagepng($im);
        $png = 'data:image/png;base64,' . base64_encode(ob_get_clean());
        $filtro = ['desde' => '2025-03-01', 'hasta' => '2025-04-30', 'estacion' => 9801];
        [$st, , $t] = $this->api('POST', 'reportes/operaciones/estadisticaPartes.php', $filtro + ['graficos' => ['mes' => $png, 'hora' => $png]]);
        $this->assertSame(200, $st, substr($t, 0, 300));
        $this->assertStringStartsWith('%PDF', $t);
        [$st, $r] = $this->api('POST', 'reportes/operaciones/estadisticaPartes.php', $filtro + ['graficos' => ['mes' => 'data:image/png;base64,AAAA']]);
        $this->assertSame(422, $st);
        $this->assertStringContainsString('mes', $r['msg']);
        [$st] = $this->api('POST', 'reportes/operaciones/estadisticaPartes.php', ['desde' => '2025-05-01', 'hasta' => '2025-04-01']);
        $this->assertSame(422, $st, 'fechas invertidas');
        [$st] = $this->api('POST', 'reportes/operaciones/estadisticaPartes.php', $filtro, 9802);
        $this->assertSame(403, $st, 'sin acceso al tablero no imprime');
        [$st] = $this->api('GET', 'reportes/operaciones/estadisticaPartes.php');
        $this->assertSame(405, $st);
    }

    public function testPanelDeSubjefatura(): void
    {
        $incendio = $this->parte(['parte_tipo' => 'INCENDIO', 'parte_fecha' => '2025-06-07', 'parte_hora_aviso' => '03:10', 'parte_latitud' => '-0.2477',
            'parte_longitud' => '-79.1834', 'parte_sector' => 'coca cola', 'parte_area_destruida_m2' => 40, 'parte_causante_identificado' => true,
            'tipos_incendio' => [(int) self::$pdo->query("SELECT tipo_incendio_id FROM operaciones.tb_partes_catalogo_tipos_incendio WHERE tipo_incendio_codigo = 'FORESTAL'")->fetchColumn()],
            'causas' => [['parte_causa_clasificacion' => 'Incendio', 'parte_causa_descripcion' => 'Eléctrica'], ['parte_causa_descripcion' => 'Descuido']],
            'victimas' => [['parte_victima_nombres' => 'Ana', 'parte_victima_afectacion' => 'Asfixia'], ['parte_victima_nombres' => 'Luis', 'parte_victima_afectacion' => 'Asfixia']],
            'vehiculos' => [['fk_vehiculo_id' => 9802, 'parte_vehiculo_hora_salida' => '2025-06-07T03:15', 'parte_vehiculo_hora_arribo' => '2025-06-07T03:30']]]);
        [$st, , $t] = $this->api('POST', 'operaciones/setParte.php', $incendio);
        $this->assertSame(201, $st, $t);
        [$st, $e, $t] = $this->api('GET', 'subjefatura/estadisticas/getEstadisticasEmergencias.php?desde=2025-06-01&hasta=2025-06-30&estacion=9801');
        $this->assertSame(200, $st, $t);
        $this->assertSame(1, $e['resumen']['incendio']);
        $this->assertSame(0, $e['resumen']['auxilio']);
        $this->assertSame(20.0, (float) $e['incendio']['resumen']['respuesta_prom_min']);
        $this->assertSame(40.0, (float) $e['incendio']['resumen']['area_destruida_m2']);
        $this->assertSame(1, $e['incendio']['resumen']['causante_identificado']);
        $this->assertSame('Forestal', $e['incendio']['tipos_incendio'][0]['nombre']);
        $this->assertEqualsCanonicalizing(['Eléctrica', 'Descuido'], array_column($e['incendio']['causas'], 'nombre'), 'varias causas de incendio');
        $this->assertSame([['nombre' => 'Asfixia', 'detalle' => null, 'partes' => 2]], $e['incendio']['afectaciones']);
        $this->assertSame([], $e['incendio']['clasificaciones'] ?? [], 'el incendio no lleva tipo de auxilio');
        $this->assertSame('Coca Cola', $e['incendio']['por_sector'][0]['nombre']);
        $this->assertSame(1, $e['incendio']['por_hora'][3]);
        $this->assertSame(1, $e['incendio']['por_dia_semana'][5], 'sábado');
        $this->assertSame(0, $e['auxilio']['resumen']['partes']);
        $this->assertCount(1, $e['puntos']);
        $this->assertSame('INCENDIO', $e['puntos'][0]['tipo']);
        [$st] = $this->api('GET', 'subjefatura/estadisticas/getEstadisticasEmergencias.php', null, 9802);
        $this->assertSame(403, $st);
    }

    public function testAuxilioEIncendioContraElCatalogo(): void
    {
        $tipo = fn(string $c) => (int) self::$pdo->query("SELECT tipo_incendio_id FROM operaciones.tb_partes_catalogo_tipos_incendio WHERE tipo_incendio_codigo = '$c'")->fetchColumn();
        $naturaleza = (int) self::$pdo->query("SELECT naturaleza_id FROM operaciones.tb_partes_catalogo_naturalezas WHERE naturaleza_codigo = 'VIVIENDA'")->fetchColumn();
        $incendio = fn(array $c) => $this->parte(array_merge(['parte_tipo' => 'INCENDIO', 'parte_fecha' => '2025-07-01', 'parte_estado' => 'FINALIZADO',
            'tipos_incendio' => [$tipo('DECLARADO')], 'naturalezas' => [$naturaleza], 'causas' => []], $c));
        // Causa fuera de la lista (la anterior "Cortocircuito" quedó inactiva: su equivalente es "Eléctrica")
        [$st, $r] = $this->api('POST', 'operaciones/setParte.php', $incendio(['causas' => [['parte_causa_descripcion' => 'Cortocircuito']]]));
        $this->assertSame(422, $st);
        $this->assertStringContainsString('no está en la lista', $r['msg']);
        // Finalizar un incendio declarado exige causa; una falsa alarma no
        [$st, $r] = $this->api('POST', 'operaciones/setParte.php', $incendio([]));
        $this->assertSame(422, $st);
        $this->assertStringContainsString('al menos una causa', $r['msg']);
        [$st, $r, $t] = $this->api('POST', 'operaciones/setParte.php', $incendio(['tipos_incendio' => [$tipo('FALSA_ALARMA')]]));
        $this->assertSame(201, $st, $t);
        [, $p] = $this->api('GET', 'operaciones/getPartes.php?id=' . $r['id']);
        $this->assertSame([], $p['tipos_auxilio'], 'el tipo de auxilio enviado se descarta en un incendio');
        // Auxilio: la causa debe ser de la clasificación de su tipo de auxilio, y se enlaza al catálogo
        [$st, $r] = $this->api('POST', 'operaciones/setParte.php', $this->parte(['parte_fecha' => '2025-07-02',
            'causas' => [['parte_causa_clasificacion' => 'Rescate', 'parte_causa_descripcion' => 'Caída']]]));
        $this->assertSame(422, $st);
        $this->assertStringContainsString('causas de auxilio', $r['msg']);
        // Catálogo del formulario: reglas por tipo
        [$st, $cat] = $this->api('GET', 'operaciones/getCatalogosParte.php');
        $this->assertSame(200, $st);
        $this->assertSame('Incendio', $cat['causa_incendio']);
        $this->assertContains('FALSA_ALARMA', $cat['incendio_sin_causa']);
        $this->assertSame(['Asfixia', 'Quemaduras', 'Caída', 'Otras'], $cat['afectaciones']);
        $incendioActivas = array_column(array_filter($cat['causas'], fn($c) => $c['clasificacion'] === 'Incendio'), 'descripcion');
        $this->assertCount(21, $incendioActivas, 'lista unificada: 18 del sistema anterior + 3');
        $this->assertSame('Desconocida', end($incendioActivas));
        $this->assertNotContains('Cortocircuito', $incendioActivas);
    }

    public function testMenuAgrupadoYPantallasInactivas(): void
    {
        [$st, $menu, $t] = $this->api('GET', 'auth/getMenuUsuario.php', null, 9803);
        $this->assertSame(200, $st, $t);
        $this->assertSame(['Dir. Administrativa', 'Operaciones'], array_column($menu, 'name'), 'Intervenciones está en desuso: Subjefatura no aparece');
        $adm = $menu[0]['children'];
        $this->assertSame(['Panel', 'Parámetros', 'Órdenes de movilización'], array_column($adm, 'name'));
        $this->assertSame(['Vehículos', 'Operadores'], array_column($adm[1]['children'], 'name'));
        [, $permisos] = $this->api('GET', 'auth/getPermisos.php', null, 9803);
        $this->assertNotContains('SBJ_INTERVENCIONES', $permisos['permisos']);
        // APH: privilegio propio
        [$st] = $this->api('GET', 'subjefatura/aph/getHojasRuta.php', null, 9803);
        $this->assertSame(403, $st);
    }

    public function testImagenDelMapa(): void
    {
        [$st, $r, $t] = $this->api('POST', 'operaciones/setParte.php', $this->parte(['parte_fecha' => '2025-08-01', 'parte_latitud' => '-0.2477', 'parte_longitud' => '-79.1834']));
        $this->assertSame(201, $st, $t);
        $this->assertTrue($r['mapa'], 'imagen generada al guardar');
        $id = $r['id'];
        $ruta = self::$pdo->query("SELECT parte_mapa_archivo FROM operaciones.tb_partes WHERE parte_id = $id")->fetchColumn();
        $this->assertMatchesRegularExpression('#^ubicaciones/partes/MAPA-[A-Z0-9]+-PA-T98-2025-\d{4}\.png$#', $ruta);
        $this->assertFileExists(self::$docs . '/' . $ruta);
        // Vista de la imagen (con sesión y privilegio)
        [$st, , $png] = $this->api('GET', "operaciones/getParteMapa.php?id=$id", null, 9803);
        $this->assertSame(200, $st);
        $this->assertSame([640, 360], array_slice(getimagesizefromstring($png), 0, 2));
        // El PDF incluye la imagen (pesa más que sin ella)
        $ctx = stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 60,
            'header' => 'Authorization: Bearer ' . jwtEmitir(['sub' => 9803, 'tipo' => 'usuario'], 600, self::SECRETO)]]);
        $pdf = file_get_contents('http://127.0.0.1:' . self::$puerto . "/reportes/operaciones/parte.php?id=$id", false, $ctx);
        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertGreaterThan(5, substr_count($pdf, '/Subtype /Image') + substr_count($pdf, '/Subtype/Image'), 'imagen del mapa en el PDF');

        // Cambiar a satelital: se regenera y la anterior queda en el histórico
        [$st, $r] = $this->api('PUT', 'operaciones/setParte.php', $this->parte(['parte_id' => $id, 'parte_fecha' => '2025-08-01', 'parte_latitud' => '-0.2477',
            'parte_longitud' => '-79.1834', 'parte_mapa_tipo' => 'SATELITE']));
        $this->assertSame(200, $st);
        $this->assertTrue($r['mapa']);
        $this->assertNotEmpty(glob(self::$docs . '/ubicaciones/partes/historico/*.png'));
        // Sin cambios de ubicación: no se regenera
        [, $r] = $this->api('PUT', 'operaciones/setParte.php', $this->parte(['parte_id' => $id, 'parte_fecha' => '2025-08-01', 'parte_latitud' => '-0.2477',
            'parte_longitud' => '-79.1834', 'parte_mapa_tipo' => 'SATELITE', 'parte_novedades' => 'Ninguna']));
        $this->assertNull($r['mapa']);

        // Servidor de mapas caído: el parte se guarda igual y avisa; luego se regenera
        self::mapaUrl('file:///no/existe/{z}/{x}/{y}.png');
        [$st, $r] = $this->api('PUT', 'operaciones/setParte.php', $this->parte(['parte_id' => $id, 'parte_fecha' => '2025-08-01', 'parte_latitud' => '-0.2500',
            'parte_longitud' => '-79.1834']));
        $this->assertSame(200, $st);
        $this->assertFalse($r['mapa']);
        $this->assertStringContainsString('Regenerar imagen', $r['msg']);
        [$st] = $this->api('POST', 'operaciones/setParteMapa.php', ['parte_id' => $id]);
        $this->assertSame(503, $st);
        self::mapaUrl('file://' . self::$docs . '/cuadro.png');
        [$st] = $this->api('POST', 'operaciones/setParteMapa.php', ['parte_id' => $id], 9803);
        $this->assertSame(403, $st, 'regenerar requiere OPE_PARTE_REGISTRAR');
        [$st, $r, $t] = $this->api('POST', 'operaciones/setParteMapa.php', ['parte_id' => $id]);
        $this->assertSame(200, $st, $t);
        // Catálogos: el formulario usa los mismos servidores de mapas
        [, $c] = $this->api('GET', 'operaciones/getCatalogosParte.php', null, 9803);
        $this->assertSame(['CALLES', 'SATELITE'], array_column($c['mapas'], 'tipo'));
    }

    public function testPelotonDeGuardiaDesdeElDistributivo(): void
    {
        $g = fn(string $f, string $h) => $this->api('GET', "operaciones/getGuardiaParte.php?estacion=9801&fecha=$f&hora=$h");
        [$st, $r, $t] = $g('2025-06-02', '10:00');
        $this->assertSame(200, $st, $t);
        $this->assertSame('Segundo pelotón', $r['guardia']['peloton_nombre'], '24/48: el 2 de junio desde las 08:00 está el segundo');
        $this->assertSame('2025-06-02 08:00', $r['guardia']['guardia_desde']);
        $this->assertSame('2025-06-03 08:00', $r['guardia']['guardia_hasta']);
        $this->assertSame([9801], array_column($r['guardia']['personal'], 'personal_id'));
        $this->assertSame('CLASE DE GUARDIA', $r['guardia']['personal'][0]['cargo']);
        $this->assertSame('Primer pelotón', $g('2025-06-02', '07:59')[1]['guardia']['peloton_nombre'], 'hasta las 08:00 sigue el primero');
        $this->assertSame('Primer pelotón', $g('2025-06-04', '09:00')[1]['guardia']['peloton_nombre'], 'el cuarto día vuelve el primero');
        // Estación lejana 48/96: cada pelotón cubre dos días
        self::$pdo->exec("UPDATE operaciones.tb_estaciones SET fk_jornada_id = (SELECT jornada_id FROM tthh.tb_jornadas_trabajo WHERE jornada_nombre = 'OPERATIVOS 48H/96H') WHERE estacion_id = 9801");
        $this->assertSame('Primer pelotón', $g('2025-06-02', '10:00')[1]['guardia']['peloton_nombre']);
        $this->assertSame('Segundo pelotón', $g('2025-06-03', '08:00')[1]['guardia']['peloton_nombre']);
        self::$pdo->exec("UPDATE operaciones.tb_estaciones SET fk_jornada_id = (SELECT jornada_id FROM tthh.tb_jornadas_trabajo WHERE jornada_nombre = 'OPERATIVOS 24H/48H') WHERE estacion_id = 9801");
        // Antes del distributivo no hay pelotón
        $this->assertNull($g('2025-05-30', '10:00')[1]['guardia']);
        [$st] = $this->api('GET', 'operaciones/getGuardiaParte.php?estacion=9801&fecha=2025-06-02&hora=10:00', null, 9999);
        $this->assertSame(403, $st);
    }

    public function testCatalogos(): void
    {
        [$st, $c, $t] = $this->api('GET', 'operaciones/getCatalogosParte.php', null, 9803);
        $this->assertSame(200, $st, $t);
        $tipos = array_column($c['tipos_auxilio'], 'clasificacion');
        $this->assertCount(20, $tipos, 'los 20 tipos de auxilio del formato impreso');
        $this->assertSame('Rescate / salvamento', $tipos[0]);
        $this->assertContains('Abrir departamento', $tipos);
        $auxilio = array_column(array_filter($c['causas'], fn($x) => $x['clasificacion'] === 'Auxilio'), 'descripcion');
        $this->assertCount(24, $auxilio, 'las 24 causas de auxilio del formato');
        $this->assertContains('Olvido de llaves', $auxilio);
        $this->assertSame([], array_values(array_diff(array_unique(array_column($c['causas'], 'clasificacion')), ['Auxilio', 'Incendio'])),
            'el modelo Excel (Rescate, Soporte vital...) quedó inactivo');
        $this->assertContains('Cocina', $c['lugares_inicio']);
        $this->assertNotContains('Escuela EFEESB', array_column($c['estaciones'], 'estacion_nombre'), 'la escuela no registra partes');
        $personal = array_column($c['personal'], null, 'personal_id');
        $this->assertArrayHasKey(9801, $personal, 'en funciones');
        $this->assertArrayNotHasKey(9803, $personal, 'su puesto ya no está en funciones');
        $this->assertSame('Segundo pelotón', $personal[9801]['dist_peloton'], 'pelotón del distributivo activo');
        $this->assertContains('Bro. V.', $c['rangos']);
        $this->assertContains('10-1', $c['claves']);
        $this->assertContains(9801, array_map('intval', array_column($c['vehiculos'], 'vehiculo_id')));
        $this->assertContains('Apoyo interno', $c['apoyos']);
    }
}
