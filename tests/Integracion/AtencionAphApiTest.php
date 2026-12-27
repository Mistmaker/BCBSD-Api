<?php

use PHPUnit\Framework\TestCase;

/**
 * Hoja 002 y planillas del SPPAT contra PostgreSQL: nace de un parte, se cierra con el escaneado, descuenta de la bodega de la ambulancia,
 * se anula devolviendo el stock y se cobra. Mismas condiciones que MantenimientoApiTest. IDs 9871-9873, borrados al terminar.
 */
final class AtencionAphApiTest extends TestCase
{
    private const SECRETO = 'secreto-de-prueba-integracion-de-al-menos-32-caracteres';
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
        // 9871 transcribe, 9872 supervisa, 9873 solo ve las propias (es la paramédica 9871)
        self::$pdo->exec("SET session_replication_role = replica;
            INSERT INTO resources.tb_personas (persona_id, persona_doc_identidad, persona_nombres, persona_apellidos) VALUES (9871, 'P9871', 'ANA', 'PARAMEDICA'), (9872, 'P9872', 'LUIS', 'OTRO');
            INSERT INTO admin.tb_usuarios (usuario_id, fk_persona_id, fk_perfil_id, usuario_login, usuario_pass) VALUES (9871, 9872, 9871, 'prueba.002a', 'x'), (9872, 9872, 9871, 'prueba.002b', 'x'), (9873, 9871, 9871, 'prueba.002c', 'x');
            INSERT INTO operaciones.tb_estaciones (estacion_id, estacion_nombre) VALUES (9871, 'T-87');
            INSERT INTO tthh.tb_personal (personal_id, fk_persona_id, fk_estacion_id) VALUES (9871, 9871, 9871);
            INSERT INTO administrativo.tb_vehiculos (vehiculo_id, fk_usuario_id, fk_marca_id, vehiculo_placa, vehiculo_sigla, vehiculo_tipo, vehiculo_combustible, vehiculo_estado, fk_estacion_id)
                 VALUES (9871, 1, 1, 'PRB-9871', 'A-87', 'AMBULANCIA', 'DIESEL', 'ACTIVO', 9871), (9872, 1, 1, 'PRB-9872', 'A-86', 'AMBULANCIA', 'DIESEL', 'ACTIVO', 9871);
            INSERT INTO aph.tb_ambulancias (fk_vehiculo_id, ambulancia_numero, ambulancia_unicodigo) VALUES (9871, 'A87', '009871'), (9872, 'A86', NULL);
            INSERT INTO operaciones.tb_partes (parte_id, parte_numero, parte_tipo, parte_estado, fk_estacion_id, fk_usuario_id, parte_fecha, parte_hora_aviso, parte_direccion, parte_descripcion_operaciones)
                 VALUES (9871, 'PRUEBA-PA-9871', 'AUXILIO', 'REGISTRADO', 9871, 9871, '2025-05-10', '10:00', 'CALLE DE PRUEBA', 'Prueba'), (9872, 'PRUEBA-PA-9872', 'AUXILIO', 'PENDIENTE', 9871, 9871, '2025-05-10', '10:00', 'CALLE', 'Prueba');
            INSERT INTO operaciones.tb_partes_personal (fk_parte_id, fk_personal_id, parte_personal_rol) VALUES (9871, 9871, 'PERSONAL DE APH');
            INSERT INTO operaciones.tb_partes_vehiculos (fk_parte_id, fk_vehiculo_id, parte_vehiculo_km_salida, parte_vehiculo_hora_salida, parte_vehiculo_hora_arribo) VALUES (9871, 9871, 1500, '2025-05-10 10:05', '2025-05-10 10:15');
            INSERT INTO resources.cie (cie_id, cie_codigo, cie_descripcion) VALUES (9871, 'Z987', 'DIAGNOSTICO DE PRUEBA');
            INSERT INTO inventario.tb_productos (producto_id, producto_codigo, producto_nombre, producto_controla_lote) VALUES (9871, 'P9871', 'GASA PRUEBA', false), (9872, 'P9872', 'SUERO PRUEBA', true);
            INSERT INTO inventario.tb_bodegas (bodega_id, bodega_nombre, bodega_tipo, fk_vehiculo_id) VALUES (9871, 'PRUEBA A-87', 'UNIDAD', 9871);
            INSERT INTO inventario.tb_lotes (lote_id, fk_producto_id, lote_codigo, lote_caducidad) VALUES (9871, 9872, 'L1', CURRENT_DATE + 10), (9872, 9872, 'L2', CURRENT_DATE + 100);
            INSERT INTO inventario.tb_saldos (fk_bodega_id, fk_producto_id, saldo_cantidad, saldo_costo_promedio) VALUES (9871, 9871, 10, 0.5), (9871, 9872, 5, 2);
            INSERT INTO inventario.tb_existencias (fk_bodega_id, fk_producto_id, lote_id, existencia_cantidad) VALUES (9871, 9871, 0, 10), (9871, 9872, 9871, 2), (9871, 9872, 9872, 3);
            SET session_replication_role = origin;
            INSERT INTO admin.tb_usuario_rol (fk_usuario_id, fk_rol_id) SELECT 9871, rol_id FROM admin.tb_roles WHERE rol_codigo IN ('APH_ATENCIONES', 'APH_ATENCION_REGISTRAR', 'APH_SPPAT', 'APH_SPPAT_GESTIONAR');
            INSERT INTO admin.tb_usuario_rol (fk_usuario_id, fk_rol_id) SELECT 9872, rol_id FROM admin.tb_roles WHERE rol_codigo IN ('APH_ATENCION_SUPERVISAR', 'OPE_PARTE_ANULAR');
            INSERT INTO admin.tb_usuario_rol (fk_usuario_id, fk_rol_id) SELECT 9873, rol_id FROM admin.tb_roles WHERE rol_codigo = 'APH_ATENCIONES';");

        self::$docs = sys_get_temp_dir() . '/bcbsd-docs-002-' . getmypid();
        mkdir(self::$docs);
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::$puerto = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);
        $env = array_merge(getenv(), [
            'BCBSD_JWT_SECRET' => self::SECRETO, 'BCBSD_DB_HOST' => $host, 'BCBSD_DB_PORT' => $port, 'BCBSD_DB_NAME' => getenv('BCBSD_TEST_DB_NAME'),
            'BCBSD_DB_USER' => getenv('BCBSD_TEST_DB_USER') ?: 'postgres', 'BCBSD_DB_PASS' => getenv('BCBSD_TEST_DB_PASS') ?: '', 'BCBSD_DOCS_DIR' => self::$docs,
        ]);
        self::$servidor = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . self::$puerto, '-t', dirname(__DIR__, 2)],
            [1 => ['file', '/dev/null', 'w'], 2 => ['file', sys_get_temp_dir() . '/bcbsd-api-002.log', 'w']], $pipes, dirname(__DIR__, 2), $env);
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
        if (self::$docs !== '') {
            exec('rm -rf ' . escapeshellarg(self::$docs));
        }
    }

    private static function limpiar(): void
    {
        $hojas = 'SELECT atencion_id FROM aph.tb_atenciones WHERE fk_parte_id IN (9871, 9872)';
        self::$pdo->exec("SET session_replication_role = replica;
            DELETE FROM aph.tb_planillas_detalle WHERE fk_planilla_id IN (SELECT planilla_id FROM aph.tb_planillas WHERE fk_atencion_id IN ($hojas));
            DELETE FROM aph.tb_planillas WHERE fk_atencion_id IN ($hojas);
            DELETE FROM aph.tb_tarifa_productos WHERE fk_producto_id IN (9871, 9872);
            DELETE FROM aph.tb_tarifas WHERE tarifa_codigo LIKE 'PRUEBA-%';");
        foreach (['marcas', 'signos', 'diagnosticos', 'medicacion', 'lesiones', 'contracciones', 'insumos', 'equipo', 'firmas', 'obstetricia', 'pcr', 'estabilizacion', 'pertenencias', 'acompanante', 'notas', 'accesos'] as $t) {
            self::$pdo->exec("DELETE FROM aph.tb_atencion_$t WHERE fk_atencion_id IN ($hojas)");
        }
        self::$pdo->exec("DELETE FROM aph.tb_atenciones WHERE fk_parte_id IN (9871, 9872);
            DELETE FROM aph.tb_ambulancias WHERE fk_vehiculo_id IN (9871, 9872);
            DELETE FROM inventario.tb_kardex WHERE fk_bodega_id = 9871;
            DELETE FROM inventario.tb_documentos_detalle WHERE fk_documento_id IN (SELECT documento_id FROM inventario.tb_documentos WHERE fk_bodega_origen_id = 9871);
            DELETE FROM inventario.tb_documentos WHERE fk_bodega_origen_id = 9871;
            DELETE FROM inventario.tb_existencias WHERE fk_bodega_id = 9871; DELETE FROM inventario.tb_saldos WHERE fk_bodega_id = 9871;
            DELETE FROM inventario.tb_lotes WHERE fk_producto_id IN (9871, 9872); DELETE FROM inventario.tb_bodegas WHERE bodega_id = 9871; DELETE FROM inventario.tb_productos WHERE producto_id IN (9871, 9872);
            DELETE FROM resources.cie WHERE cie_id = 9871;
            DELETE FROM operaciones.tb_partes_historial WHERE fk_parte_id IN (9871, 9872); DELETE FROM operaciones.tb_partes_personal WHERE fk_parte_id IN (9871, 9872); DELETE FROM operaciones.tb_partes_vehiculos WHERE fk_parte_id IN (9871, 9872);
            DELETE FROM operaciones.tb_partes WHERE parte_id IN (9871, 9872); DELETE FROM administrativo.tb_vehiculos WHERE vehiculo_id IN (9871, 9872);
            DELETE FROM tthh.tb_personal WHERE personal_id = 9871; DELETE FROM resources.tb_personas WHERE persona_id IN (9871, 9872); DELETE FROM operaciones.tb_estaciones WHERE estacion_id = 9871;
            DELETE FROM admin.tb_usuario_rol WHERE fk_usuario_id IN (9871, 9872, 9873); DELETE FROM admin.tb_usuarios WHERE usuario_id IN (9871, 9872, 9873);
            SET session_replication_role = origin;");
    }

    protected function setUp(): void
    {
        if (!self::$pdo) {
            $this->markTestSkipped('Defina BCBSD_TEST_DB_NAME para ejecutar las pruebas de integración');
        }
    }

    private function api(string $metodo, string $ruta, $cuerpo = null, int $usuario = 9871, ?string $tipo = null): array
    {
        $ctx = stream_context_create(['http' => ['method' => $metodo, 'ignore_errors' => true, 'timeout' => 30,
            'header' => 'Authorization: Bearer ' . jwtEmitir(['sub' => $usuario, 'tipo' => 'usuario'], 600, self::SECRETO) . "\r\nContent-Type: " . ($tipo ?? 'application/json'),
            'content' => $cuerpo === null ? '' : ($tipo ? $cuerpo : json_encode($cuerpo))]]);
        $texto = file_get_contents('http://127.0.0.1:' . self::$puerto . '/' . $ruta, false, $ctx);
        return [(int) explode(' ', $http_response_header[0])[1], json_decode($texto, true), $texto];
    }

    private function subir(int $id, string $contenido = null, int $usuario = 9871): array
    {
        $contenido ??= "%PDF-1.4\n" . str_repeat("% hoja firmada de prueba\n", 10) . '%%EOF';
        $b = 'x9871';
        $campo = fn($n, $v) => "--$b\r\nContent-Disposition: form-data; name=\"$n\"\r\n\r\n$v\r\n";
        return $this->api('POST', 'servicios/aph/setAtencionAccion.php', $campo('atencion_id', $id) . $campo('accion', 'SUBIR')
            . "--$b\r\nContent-Disposition: form-data; name=\"archivo\"; filename=\"h.pdf\"\r\nContent-Type: application/pdf\r\n\r\n$contenido\r\n--$b--\r\n", $usuario, "multipart/form-data; boundary=$b");
    }

    private function accion(int $id, string $accion, ?string $texto = null, int $usuario = 9871): array
    {
        return $this->api('POST', 'servicios/aph/setAtencionAccion.php', ['atencion_id' => $id, 'accion' => $accion, 'texto' => $texto], $usuario);
    }

    private function hoja(array $cambios = []): array
    {
        return $cambios + ['fk_parte_id' => 9871, 'atencion_formulario' => '0098711', 'fk_vehiculo_id' => 9871, 'paciente_tipo_documento' => 'CEDULA', 'paciente_documento' => '1710034065', 'paciente_primer_apellido' => 'UNO', 'paciente_primer_nombre' => 'ANA',
            'paciente_sexo' => 'MUJER', 'paciente_edad' => 30, 'paciente_edad_unidad' => 'AÑOS', 'despacho_fecha' => '2025-05-10', 'despacho_hora' => '10:05', 'atencion_fecha' => '2025-05-10', 'atencion_hora' => '10:15',
            'destino_atendido_lugar' => true, 'marcas' => ['TRAUMA' => true, 'ACCIDENTE' => true, 'SPPAT' => 'ABC-1234'],
            'signos' => [['signo_hora' => '10:16', 'signo_tas' => 120, 'signo_tad' => 80, 'signo_fr' => 18, 'signo_temperatura' => 36.5, 'glasgow_ocular' => 4, 'glasgow_verbal' => 5, 'glasgow_motor' => 6]],
            'diagnosticos' => [['fk_cie_id' => 9871]], 'equipo' => [['equipo_rol' => 'PROFESIONAL 1', 'fk_personal_id' => 9871]],
            'lesiones' => [['lesion_tipo' => 7, 'lesion_vista' => 'ANTERIOR', 'lesion_x' => 40.5, 'lesion_y' => 70]],
            'pcr' => ['pcr_presenciado' => false],
            'insumos' => [['fk_producto_id' => 9871, 'insumo_cantidad' => 4], ['fk_producto_id' => 9872, 'insumo_cantidad' => 3]]];
    }

    private function stock(int $producto, int $lote = 0): float
    {
        return (float) self::$pdo->query("SELECT existencia_cantidad FROM inventario.tb_existencias WHERE fk_bodega_id = 9871 AND fk_producto_id = $producto AND lote_id = $lote")->fetchColumn();
    }

    public function testCicloCompletoConDescuentoCobroYAnulacion(): void
    {
        // Propuesta desde el parte
        [$c, $d] = $this->api('GET', 'servicios/aph/getAtenciones.php?parte=9871');
        $this->assertSame(200, $c);
        $this->assertSame([9871, '10:05', '10:15', 'PARAMEDICA'], [$d['fk_vehiculo_id'], $d['despacho_hora'], $d['atencion_hora'], $d['equipo'][0]['equipo_apellidos']]);
        $this->assertSame(422, $this->api('GET', 'servicios/aph/getAtenciones.php?parte=9872')[0], 'un parte pendiente no admite hojas');

        // Borrador: lo que falta se informa, y la hoja se guarda tal como se envió
        [$c, $r, $t] = $this->api('POST', 'servicios/aph/setAtencion.php', $this->hoja());
        $this->assertSame(201, $c, $t);
        $this->assertSame([[], ['el escaneado de la hoja firmada']], [$r['avisos'], $r['faltantes']]);
        $id = $r['id'];
        [, $h] = $this->api('GET', "servicios/aph/getAtenciones.php?id=$id");
        $this->assertSame([1, 'A87', '009871', 'T-87', 15, 12, 'Z987', 'GASA PRUEBA', '10:16'], [$h['atencion_orden'], $h['atencion_ambulancia'], $h['atencion_unicodigo'], $h['atencion_base'], $h['signos'][0]['glasgow_total'], $h['signos'][0]['rts_total'],
            $h['diagnosticos'][0]['diagnostico_cie'], $h['insumos'][0]['insumo_nombre'], $h['signos'][0]['signo_hora']]);
        $this->assertSame([true, 'ABC-1234', false, 40.5], [$h['marcas']['TRAUMA'], $h['marcas']['SPPAT'], $h['pcr']['pcr_presenciado'], (float) $h['lesiones'][0]['lesion_x']]);
        $this->assertSame(200, $this->api('PUT', 'servicios/aph/setAtencion.php', $this->hoja(['atencion_id' => $id]))[0]);
        [, $h2] = $this->api('GET', "servicios/aph/getAtenciones.php?id=$id");
        $this->assertCount(2, $h2['insumos'], 'editar reemplaza el detalle, no lo duplica');

        // Cierre
        $this->assertStringContainsString('escaneado', $this->accion($id, 'CERRAR')[1]['msg']);
        $this->assertSame(422, $this->subir($id, str_repeat('no es pdf ', 20))[0]);
        $this->assertSame(200, $this->subir($id)[0]);
        [$c, $r, $t] = $this->accion($id, 'CERRAR');
        $this->assertSame([200, 'DESCONTADO'], [$c, $r['inventario']['estado'] ?? $t]);
        $this->assertSame([6.0, 0.0, 2.0], [$this->stock(9871), $this->stock(9872, 9871), $this->stock(9872, 9872)], 'primero el lote que caduca antes');
        $this->assertSame(1, (int) self::$pdo->query('SELECT count(*) FROM inventario.tb_documentos WHERE fk_bodega_origen_id = 9871')->fetchColumn());
        $this->assertSame(422, $this->api('PUT', 'servicios/aph/setAtencion.php', $this->hoja(['atencion_id' => $id]))[0]);
        $this->assertSame(422, $this->accion($id, 'CERRAR')[0]);
        $this->assertSame(422, $this->accion($id, 'DESCONTAR')[0], 'no se descuenta dos veces');
        $this->assertSame(6.0, $this->stock(9871));

        // El parte no se anula ni pierde la ambulancia
        [$c, $r] = $this->api('PUT', 'servicios/operaciones/setParte.php', ['parte_id' => 9871, 'parte_estado' => 'ANULADO', 'parte_anulado_motivo' => 'x'], 9872);
        $this->assertSame(422, $c);
        $this->assertStringContainsString('hojas 002', $r['msg']);

        // SPPAT
        [$c, , $t] = $this->api('POST', 'servicios/aph/setCatalogo.php', ['tipo' => 'tarifa', 'tarifa_codigo' => 'PRUEBA-1', 'tarifa_descripcion' => 'Arranque', 'tarifa_tipo' => 'P', 'tarifa_valor' => 20.57, 'tarifa_automatica' => true]);
        $this->assertSame(200, $c, $t);
        $this->assertSame(200, $this->api('POST', 'servicios/aph/setCatalogo.php', ['tipo' => 'tarifa', 'tarifa_codigo' => 'PRUEBA-2', 'tarifa_descripcion' => 'Gasa', 'tarifa_tipo' => 'I', 'tarifa_valor' => 0.93, 'productos' => [9871]])[0]);
        [, $m] = $this->api('GET', 'servicios/aph/getSppat.php?anio=2025&mes=5');
        $this->assertContains($id, array_column($m['pendientes'], 'atencion_id'));
        [$c, $r, $t] = $this->api('POST', 'servicios/aph/setPlanilla.php', ['atencion_id' => $id]);
        $this->assertSame(201, $c, $t);
        $this->assertSame(422, $this->api('POST', 'servicios/aph/setPlanilla.php', ['atencion_id' => $id])[0], 'una planilla por hoja');
        $pid = $r['id'];
        [, $p] = $this->api('GET', "servicios/aph/getSppat.php?id=$pid");
        $detalle = array_column($p['detalle'], 'detalle_valor', 'detalle_descripcion');
        $this->assertEquals([20.57, 0.93, null], [$detalle['ARRANQUE'], $detalle['GASA'], $detalle['SUERO PRUEBA']]);
        $this->assertSame('0098711', $p['planilla_formulario'], 'el número impreso, con sus ceros');
        $this->assertContains('la fecha de nacimiento del paciente', $p['faltantes']);
        [$c, $r] = $this->api('PUT', 'servicios/aph/setPlanilla.php', ['accion' => 'PRESENTAR'] + $p);
        $this->assertSame(422, $c);
        $p['detalle'] = array_map(fn($d) => ['detalle_codigo' => $d['detalle_codigo'] ?? 'X1', 'detalle_valor' => $d['detalle_valor'] ?? 2] + $d, $p['detalle']);
        [$c, , $t] = $this->api('PUT', 'servicios/aph/setPlanilla.php', ['accion' => 'PRESENTAR', 'planilla_nacimiento' => '1995-01-01', 'evento_ciudad' => 'X'] + $p);
        $this->assertSame(200, $c, $t);
        $this->assertSame(422, $this->api('PUT', 'servicios/aph/setPlanilla.php', $p)[0], 'una presentada no se edita');
        [, , $x] = $this->api('GET', 'reportes/aph/matriz.php?anio=2025&mes=5');
        $this->assertSame("PK\x03\x04", substr($x, 0, 4), $x);
        foreach (["reportes/aph/planilla.php?id=$pid", "reportes/aph/atencion.php?id=$id", "servicios/aph/getAtencionArchivo.php?id=$id"] as $u) {
            $this->assertStringStartsWith('%PDF-', $this->api('GET', $u)[2], $u);
        }

        // Aclarar y anular: solo la supervisión
        $this->assertSame(422, $this->accion($id, 'NOTA', 'Aclaración')[0]);
        $this->assertSame(200, $this->accion($id, 'NOTA', 'Aclaración', 9872)[0]);
        $this->assertStringContainsString('planilla SPPAT', $this->accion($id, 'ANULAR', 'Error', 9872)[1]['msg']);
        $this->assertSame(200, $this->api('PUT', 'servicios/aph/setPlanilla.php', ['planilla_id' => $pid, 'accion' => 'ANULAR', 'motivo' => 'Prueba'])[0]);
        $this->assertSame(422, $this->accion($id, 'ANULAR', 'Error')[0]);
        [$c, , $t] = $this->accion($id, 'ANULAR', 'Error', 9872);
        $this->assertSame(200, $c, $t);
        $this->assertSame([10.0, 2.0, 3.0], [$this->stock(9871), $this->stock(9872, 9871), $this->stock(9872, 9872)], 'vuelve a la misma bodega y lote');
        $acciones = array_column($this->api('GET', "servicios/aph/getAtenciones.php?accesos=$id", null, 9872)[1], 'acceso_accion');
        foreach (['CREACIÓN', 'CONSULTA', 'EDICIÓN', 'CIERRE', 'IMPRESIÓN', 'ANULACIÓN', 'MATRIZ SPPAT: DESCARGA'] as $a) {
            $this->assertContains($a, $acciones);
        }

        // Número de formulario: repetido avisa; con SPPAT es obligatorio
        $r = [];
        foreach (['0098711', '0098711', null] as $n) {
            $r[] = $this->api('POST', 'servicios/aph/setAtencion.php', $this->hoja(['atencion_formulario' => $n]))[1];
        }
        $this->assertStringNotContainsString('ya está registrado', implode($r[0]['avisos']), 'el de una hoja anulada se puede volver a usar');
        $this->assertStringContainsString('ya está registrado', implode($r[1]['avisos']));
        $this->assertStringContainsString('número de formulario', implode($r[2]['faltantes']));
        foreach ($r as $x) {
            $this->assertSame(200, $this->accion($x['id'], 'ANULAR', 'Prueba', 9872)[0]);
        }

        // El orden de una hoja anulada no se reutiliza
        [, $r] = $this->api('POST', 'servicios/aph/setAtencion.php', $this->hoja());
        $this->assertSame(5, $this->api('GET', "servicios/aph/getAtenciones.php?id={$r['id']}")[1]['atencion_orden']);
    }

    public function testSinStockCierraIgualYQuedaPendiente(): void
    {
        [, $r] = $this->api('POST', 'servicios/aph/setAtencion.php', $this->hoja(['atencion_formulario' => '0098712', 'insumos' => [['fk_producto_id' => 9871, 'insumo_cantidad' => 4], ['fk_producto_id' => 9872, 'insumo_cantidad' => 50]]]));
        $antes = [$this->stock(9871), $this->stock(9872, 9871), $this->stock(9872, 9872)];
        $this->subir($r['id']);
        [$c, $x, $t] = $this->accion($r['id'], 'CERRAR');
        $this->assertSame([200, 'PENDIENTE'], [$c, $x['inventario']['estado'] ?? $t]);
        $this->assertSame($antes, [$this->stock(9871), $this->stock(9872, 9871), $this->stock(9872, 9872)], 'pendiente: nada se descuenta a medias');
        $this->assertSame('CERRADA', self::$pdo->query("SELECT atencion_estado FROM aph.tb_atenciones WHERE atencion_id = {$r['id']}")->fetchColumn());
        $this->assertSame('BORRADOR', self::$pdo->query("SELECT documento_estado FROM inventario.tb_documentos WHERE documento_codigo = '{$x['inventario']['codigo']}'")->fetchColumn());
        $this->assertSame(0, (int) self::$pdo->query("SELECT count(*) FROM inventario.tb_kardex k JOIN inventario.tb_documentos d ON d.documento_id = k.fk_documento_id WHERE d.documento_codigo = '{$x['inventario']['codigo']}'")->fetchColumn());
    }

    public function testAccesoPorPrivilegio(): void
    {
        [, $r] = $this->api('POST', 'servicios/aph/setAtencion.php', $this->hoja(['equipo' => []]));
        $u = "servicios/aph/getAtenciones.php?id={$r['id']}";
        $this->assertSame(404, $this->api('GET', $u, null, 9873)[0], 'no la transcribió ni atendió');
        $this->assertSame(403, $this->api('POST', 'servicios/aph/setAtencion.php', $this->hoja(), 9873)[0]);
        $this->api('PUT', 'servicios/aph/setAtencion.php', $this->hoja(['atencion_id' => $r['id']]));
        $this->assertSame(200, $this->api('GET', $u, null, 9873)[0], 'atendió: es del equipo');
        $this->assertNotEmpty($this->api('GET', 'servicios/aph/getAtenciones.php?anio=2025&mes=5', null, 9873)[1]);
        $this->assertSame(403, $this->api('GET', 'servicios/aph/getSppat.php', null, 9873)[0]);
        $this->assertSame(403, $this->api('GET', "servicios/aph/getAtenciones.php?accesos={$r['id']}", null, 9873)[0]);
        [$c, $x] = $this->api('POST', 'servicios/aph/setAtencion.php', $this->hoja(['fk_vehiculo_id' => 9872]));
        $this->assertSame(422, $c);
        $this->assertStringContainsString('no está en el parte', $x['msg']);
        $this->assertSame(422, $this->api('POST', 'servicios/aph/setAtencion.php', $this->hoja(['marcas' => ['NO_EXISTE' => true]]))[0]);
    }
}
