<?php

use PHPUnit\Framework\TestCase;

/**
 * Inventario: ingreso -> transferencia -> egreso, con lotes, costo promedio, anulación y kardex.
 * Mismas condiciones que MantenimientoApiTest. IDs 9891-9893 y productos PRUEBA-INV-*, borrados al terminar.
 */
final class InventarioApiTest extends TestCase
{
    private const SECRETO = 'secreto-de-prueba-integracion-de-al-menos-32-caracteres';
    private const URL = 'servicios/inventario/';
    private static ?PDO $pdo = null;
    /** @var resource|null */
    private static $servidor = null;
    private static int $puerto = 0;
    private static array $motivos = [];
    /** Base ficticia del sistema financiero (se crea y se borra aquí) */
    private const FIN = 'bcbsd_prueba_financiero';
    private static ?PDO $fin = null;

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
        self::$pdo->exec('DROP DATABASE IF EXISTS ' . self::FIN);
        self::$pdo->exec('CREATE DATABASE ' . self::FIN);
        self::$fin = new PDO("pgsql:host=$host;port=$port;dbname=" . self::FIN, getenv('BCBSD_TEST_DB_USER') ?: 'postgres', getenv('BCBSD_TEST_DB_PASS') ?: '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        self::$fin->exec("CREATE TABLE nom_departamento (id_departamento integer, nombre text);
            CREATE TABLE web_producto (idproducto integer, codigo text, producto text, unidad text);
            CREATE TABLE inv_movimiento (id_movimiento integer, fecha date, comprobante text, estado text, tipo character(1), detalle text, documento text, id_departamento integer);
            CREATE TABLE inv_movimiento_det (id_movimientod integer, id_movimiento integer, idproducto integer, cantidad numeric, costo numeric, total numeric);
            INSERT INTO nom_departamento VALUES (4, 'ATENCIÓN PREHOSPITALARIA');
            INSERT INTO web_producto VALUES (987001, 'G-1', 'Guantes caja x100', 'CAJA'), (987002, 'S-1', 'Suero 500 ml', 'FRASCO');
            INSERT INTO inv_movimiento SELECT v.id, current_date - v.dias, v.comp, v.est, v.tipo, 'Insumos APH', 'SOL-1', 4
              FROM (VALUES (987101, 5, '00000007', 'aprobado', 'E'), (987102, 4, '00000007', 'aprobado', 'E'), (987103, 3, '-', 'digitado', 'E'), (987104, 3, '00000009', 'aprobado', 'I')) AS v(id, dias, comp, est, tipo);
            INSERT INTO inv_movimiento_det VALUES (1, 987101, 987001, 2, 5, 10), (2, 987101, 987002, 10, 0, 12), (3, 987102, 987001, 1, 6, 6), (4, 987103, 987001, 1, 5, 5);");
        self::$pdo->exec("SET session_replication_role = replica;
            INSERT INTO admin.tb_usuarios (usuario_id, fk_persona_id, fk_perfil_id, usuario_login, usuario_pass)
                 VALUES (9891, 1, 9891, 'prueba.inv1', 'x'), (9892, 1, 9891, 'prueba.inv2', 'x'), (9893, 1, 9891, 'prueba.inv3', 'x');
            INSERT INTO operaciones.tb_estaciones (estacion_id, estacion_nombre) VALUES (9891, 'T-89');
            INSERT INTO administrativo.tb_vehiculos (vehiculo_id, fk_usuario_id, fk_marca_id, vehiculo_placa, vehiculo_sigla, vehiculo_tipo, vehiculo_combustible, vehiculo_estado)
                 VALUES (9891, 1, 1, 'PRB-9891', 'A-89', 'AMBULANCIA', 'DIESEL', 'ACTIVO');
            SET session_replication_role = origin;
            INSERT INTO admin.tb_usuario_rol (fk_usuario_id, fk_rol_id) SELECT 9891, rol_id FROM admin.tb_roles WHERE rol_codigo LIKE 'INV\\_%';
            INSERT INTO admin.tb_usuario_rol (fk_usuario_id, fk_rol_id) SELECT 9892, rol_id FROM admin.tb_roles WHERE rol_codigo IN ('INV_MOVIMIENTOS', 'INV_MOVIMIENTO_REGISTRAR');");
        foreach (self::$pdo->query('SELECT motivo_id, motivo_tipo, motivo_nombre FROM inventario.tb_motivos') as $m) {
            self::$motivos["{$m['motivo_tipo']}:{$m['motivo_nombre']}"] = (int) $m['motivo_id'];
        }

        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::$puerto = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);
        $env = array_merge(getenv(), [
            'BCBSD_FIN_DB_HOST' => $host, 'BCBSD_FIN_DB_PORT' => $port, 'BCBSD_FIN_DB_NAME' => self::FIN, 'BCBSD_FIN_DB_USER' => getenv('BCBSD_TEST_DB_USER') ?: 'postgres',
            'BCBSD_FIN_DB_PASS' => getenv('BCBSD_TEST_DB_PASS') ?: '', 'PHP_CLI_SERVER_WORKERS' => '4', 'BCBSD_JWT_SECRET' => self::SECRETO, 'BCBSD_DB_HOST' => $host, 'BCBSD_DB_PORT' => $port, 'BCBSD_DB_NAME' => getenv('BCBSD_TEST_DB_NAME'),
            'BCBSD_DB_USER' => getenv('BCBSD_TEST_DB_USER') ?: 'postgres', 'BCBSD_DB_PASS' => getenv('BCBSD_TEST_DB_PASS') ?: '',
        ]);
        self::$servidor = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . self::$puerto, '-t', dirname(__DIR__, 2)],
            [1 => ['file', '/dev/null', 'w'], 2 => ['file', sys_get_temp_dir() . '/bcbsd-api-inv.log', 'w']], $pipes, dirname(__DIR__, 2), $env);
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
            self::$fin = null;
            self::$pdo->exec('DROP DATABASE IF EXISTS ' . self::FIN . ' WITH (FORCE)');
        }
    }

    private static function limpiar(): void
    {
        $docs = 'SELECT documento_id FROM inventario.tb_documentos WHERE fk_usuario_id IN (9891, 9892)';
        $prod = "SELECT producto_id FROM inventario.tb_productos WHERE producto_codigo LIKE 'PRUEBA-INV-%'";
        self::$pdo->exec("SET session_replication_role = replica;
            DELETE FROM inventario.tb_kardex WHERE fk_documento_id IN ($docs);
            DELETE FROM inventario.tb_documentos_detalle WHERE fk_documento_id IN ($docs);
            DELETE FROM inventario.tb_documentos WHERE fk_usuario_id IN (9891, 9892);
            DELETE FROM inventario.tb_existencias WHERE fk_producto_id IN ($prod);
            DELETE FROM inventario.tb_saldos WHERE fk_producto_id IN ($prod);
            DELETE FROM inventario.tb_lotes WHERE fk_producto_id IN ($prod);
            DELETE FROM inventario.tb_productos_externos WHERE externo_id IN (987001, 987002);
            DELETE FROM inventario.tb_productos WHERE producto_codigo LIKE 'PRUEBA-INV-%';
            DELETE FROM inventario.tb_bodegas WHERE bodega_nombre LIKE 'PRUEBA INV %';
            DELETE FROM inventario.tb_motivos WHERE motivo_nombre LIKE 'PRUEBA %';
            DELETE FROM administrativo.tb_vehiculos WHERE vehiculo_id = 9891;
            DELETE FROM operaciones.tb_estaciones WHERE estacion_id = 9891;
            DELETE FROM admin.tb_usuario_rol WHERE fk_usuario_id IN (9891, 9892, 9893);
            DELETE FROM admin.tb_usuarios WHERE usuario_id IN (9891, 9892, 9893);
            SET session_replication_role = origin;");
    }

    protected function setUp(): void
    {
        if (!self::$pdo) {
            $this->markTestSkipped('Defina BCBSD_TEST_DB_NAME para ejecutar las pruebas de integración');
        }
    }

    private function api(string $metodo, string $ruta, $cuerpo = null, int $usuario = 9891): array
    {
        $ctx = stream_context_create(['http' => ['method' => $metodo, 'ignore_errors' => true, 'timeout' => 30,
            'header' => 'Authorization: Bearer ' . jwtEmitir(['sub' => $usuario, 'tipo' => 'usuario'], 600, self::SECRETO) . "\r\nContent-Type: application/json",
            'content' => $cuerpo === null ? '' : json_encode($cuerpo)]]);
        $texto = file_get_contents('http://127.0.0.1:' . self::$puerto . '/' . self::URL . $ruta, false, $ctx);
        return [(int) explode(' ', $http_response_header[0])[1], json_decode($texto, true), $texto];
    }

    private function ok(array $r, int $codigo = 201): array
    {
        $this->assertSame($codigo, $r[0], $r[2]);
        return $r[1];
    }

    private function rechaza(string $texto, array $r, int $codigo = 422): void
    {
        $this->assertSame($codigo, $r[0], $r[2]);
        $this->assertStringContainsString($texto, $r[1]['msg']);
    }

    private function mover(string $tipo, array $datos, array $detalle, bool $confirmar = true, int $usuario = 9891): array
    {
        return $this->api('POST', 'setMovimiento.php', $datos + ['documento_tipo' => $tipo, 'documento_fecha' => date('Y-m-d'), 'detalle' => $detalle, 'confirmar' => $confirmar], $usuario);
    }

    private function saldo(int $bodega, int $producto): array
    {
        [, $r] = $this->api('GET', "getExistencias.php?bodega=$bodega");
        $f = array_values(array_filter($r['existencias'], fn($x) => $x['producto_id'] === $producto))[0];
        return [(float) $f['saldo'], round((float) $f['costo_promedio'], 4), $f['nivel'], $f['lotes']];
    }

    public function testFlujoCompleto(): void
    {
        $prod = fn(string $c, bool $lote) => $this->ok($this->api('POST', 'setProducto.php', ['producto_codigo' => "PRUEBA-INV-$c", 'producto_nombre' => "Producto $c", 'producto_controla_lote' => $lote]))['id'];
        $suero = $prod('1', true);
        $gasa = $prod('2', false);
        $this->rechaza('Ya existe', $this->api('POST', 'setProducto.php', ['producto_codigo' => 'prueba-inv-1', 'producto_nombre' => 'X']), 409);
        $est = $this->ok($this->api('POST', 'setBodega.php', ['bodega_nombre' => 'Prueba inv estación', 'bodega_tipo' => 'ESTACION', 'fk_estacion_id' => 9891]))['id'];
        $amb = $this->ok($this->api('POST', 'setBodega.php', ['bodega_nombre' => 'Prueba inv ambulancia', 'bodega_tipo' => 'UNIDAD', 'fk_vehiculo_id' => 9891, 'fk_bodega_padre_id' => $est]))['id'];
        $general = self::$motivos['INGRESO:EGRESO DE LA BODEGA GENERAL'];
        $cad1 = date('Y-m-d', strtotime('+30 days'));
        $cad2 = date('Y-m-d', strtotime('+400 days'));

        // Ingreso con el comprobante de la bodega general: dos lotes a distinto costo
        $ing = ['fk_bodega_destino_id' => $est, 'fk_motivo_id' => $general, 'documento_referencia' => 'EGR-001'];
        $this->rechaza('número de comprobante', $this->mover('INGRESO', ['documento_referencia' => ''] + $ing, [['fk_producto_id' => $gasa, 'detalle_cantidad' => 1]]));
        $this->rechaza('lote y la caducidad', $this->mover('INGRESO', $ing, [['fk_producto_id' => $suero, 'detalle_cantidad' => 1]]));
        $r = $this->ok($this->mover('INGRESO', $ing, [
            ['fk_producto_id' => $suero, 'detalle_cantidad' => 10, 'detalle_costo' => 1.5, 'lote_codigo' => 'L1', 'lote_caducidad' => $cad1],
            ['fk_producto_id' => $suero, 'detalle_cantidad' => 10, 'detalle_costo' => 2.5, 'lote_codigo' => 'L2', 'lote_caducidad' => $cad2],
            ['fk_producto_id' => $gasa, 'detalle_cantidad' => 100, 'detalle_costo' => 0.1]]));
        $this->assertMatchesRegularExpression('/ING\d{5}$/', $r['codigo']);
        [$q, $costo, , $lotes] = $this->saldo($est, $suero);
        $this->assertSame([20.0, 2.0], [$q, $costo], 'costo promedio ponderado');
        $this->assertSame(['L1', 'L2'], array_column($lotes, 'lote_codigo'), 'primero el que caduca antes');
        $this->assertSame(['POR CADUCAR', null], array_column($lotes, 'aviso'));
        $this->rechaza('ya ingresó', $this->mover('INGRESO', $ing, [['fk_producto_id' => $gasa, 'detalle_cantidad' => 5]]));

        // Borrador: no mueve nada hasta confirmarlo; luego ya no se edita
        $tr = ['fk_bodega_origen_id' => $est, 'fk_bodega_destino_id' => $amb];
        $linea = ['fk_producto_id' => $suero, 'fk_lote_id' => $lotes[0]['lote_id'], 'detalle_cantidad' => 4];
        $b = $this->ok($this->mover('TRANSFERENCIA', $tr, [$linea], false));
        $this->assertSame(20.0, $this->saldo($est, $suero)[0]);
        $this->ok($this->api('PUT', 'setMovimiento.php', ['documento_id' => $b['id'], 'accion' => 'CONFIRMAR']), 200);
        $this->rechaza('Solo se edita un borrador', $this->api('PUT', 'setMovimiento.php', ['documento_id' => $b['id'], 'documento_tipo' => 'TRANSFERENCIA', 'documento_fecha' => date('Y-m-d'), 'detalle' => [$linea]] + $tr));
        $this->assertSame([[16.0, 2.0], [4.0, 2.0]], [array_slice($this->saldo($est, $suero), 0, 2), array_slice($this->saldo($amb, $suero), 0, 2)], 'el costo viaja con el producto');

        // Egreso con motivo escrito por el usuario; sin existencias suficientes no guarda nada
        $eg = ['fk_bodega_origen_id' => $amb, 'motivo_nuevo' => 'Prueba demostración'];
        $antes = self::$pdo->query('SELECT count(*) FROM inventario.tb_documentos')->fetchColumn();
        $this->rechaza('hay 4 y se necesitan 5', $this->mover('EGRESO', $eg, [['detalle_cantidad' => 5] + $linea]));
        $this->assertSame($antes, self::$pdo->query('SELECT count(*) FROM inventario.tb_documentos')->fetchColumn());
        $e = $this->ok($this->mover('EGRESO', $eg, [['detalle_cantidad' => 4] + $linea]));
        $this->assertSame([0.0, 'AGOTADO'], [$this->saldo($amb, $suero)[0], $this->saldo($amb, $suero)[2]]);

        // Anular devuelve; anular la transferencia no se puede si la ambulancia ya no lo tiene
        $anular = fn(int $id, int $u = 9891) => $this->api('PUT', 'setMovimiento.php', ['documento_id' => $id, 'accion' => 'ANULAR', 'motivo' => 'Prueba'], $u);
        $this->rechaza('No hay existencias suficientes', $anular($b['id']));
        $this->assertSame(403, $anular($e['id'], 9892)[0], 'anular lo confirmado exige INV_AJUSTAR');
        $this->ok($anular($e['id']), 200);
        $this->ok($anular($b['id']), 200);
        $this->rechaza('ya está anulado', $anular($b['id']));
        $this->assertSame([20.0, 2.0], array_slice($this->saldo($est, $suero), 0, 2));

        // Ajuste por conteo: solo con INV_AJUSTAR; escribe la diferencia
        $aj = ['fk_bodega_destino_id' => $est, 'documento_observaciones' => 'Conteo físico'];
        $this->assertSame(403, $this->mover('AJUSTE', $aj, [['fk_producto_id' => $gasa, 'detalle_cantidad' => 98]], true, 9892)[0]);
        $this->ok($this->mover('AJUSTE', $aj, [['fk_producto_id' => $gasa, 'detalle_cantidad' => 98]]));
        $this->ok($this->api('PUT', 'setBodega.php', ['bodega_id' => $est, 'producto_id' => $gasa, 'minimo' => 100]), 200);
        $this->assertSame([98.0, 'BAJO'], [$this->saldo($est, $gasa)[0], $this->saldo($est, $gasa)[2]]);

        // Kardex: suma de movimientos = saldo, y no se puede alterar
        [, $k] = $this->api('GET', "getKardex.php?bodega=$est&producto=$gasa");
        $this->assertSame([[100, 0, 100], [0, 2, 98]], array_map(fn($m) => [$m['kardex_entrada'], $m['kardex_salida'], $m['kardex_saldo']], $k['movimientos']));
        try {
            self::$pdo->exec("DELETE FROM inventario.tb_kardex WHERE fk_producto_id = $gasa");
            $this->fail('El kardex no debe poder borrarse');
        } catch (PDOException $x) {
            $this->assertStringContainsString('movimiento contrario', $x->getMessage());
        }
        $this->assertSame(0, (int) self::$pdo->query('SELECT count(*) FROM inventario.tb_saldos s WHERE saldo_cantidad <> (SELECT COALESCE(sum(existencia_cantidad), 0) FROM inventario.tb_existencias x
              WHERE x.fk_bodega_id = s.fk_bodega_id AND x.fk_producto_id = s.fk_producto_id)
              OR saldo_cantidad <> (SELECT COALESCE(sum(kardex_entrada - kardex_salida), 0) FROM inventario.tb_kardex k WHERE k.fk_bodega_id = s.fk_bodega_id AND k.fk_producto_id = s.fk_producto_id)')->fetchColumn(), 'saldo = lotes = kardex');

        // Lote caducado: no se transfiere ni consume; sale con el motivo CADUCADO
        self::$pdo->exec("UPDATE inventario.tb_lotes SET lote_caducidad = DATE '" . date('Y-m-d') . "' - 1 WHERE lote_id = {$linea['fk_lote_id']}");
        $this->rechaza('está caducado', $this->mover('TRANSFERENCIA', $tr, [$linea]));
        $this->ok($this->mover('EGRESO', ['fk_bodega_origen_id' => $est, 'fk_motivo_id' => self::$motivos['EGRESO:CADUCADO']], [$linea]));

        // Acta en PDF y permisos
        $ctx = stream_context_create(['http' => ['ignore_errors' => true, 'header' => 'Authorization: Bearer ' . jwtEmitir(['sub' => 9891, 'tipo' => 'usuario'], 600, self::SECRETO)]]);
        $this->assertStringStartsWith('%PDF', file_get_contents('http://127.0.0.1:' . self::$puerto . "/reportes/inventario/movimiento.php?id={$r['id']}", false, $ctx));
        foreach (['getCatalogos.php', 'getProductos.php', 'getBodegas.php', 'getMovimientos.php', 'getExistencias.php', 'getKardex.php?bodega=1&producto=1'] as $u) {
            $this->assertSame(403, $this->api('GET', $u, null, 9893)[0], $u);
            $this->assertSame(200, $this->api('GET', $u)[0], $u);
        }

        // Dos usuarios sacan a la vez más de lo que hay: solo uno lo logra
        $mh = curl_multi_init();
        $cs = [];
        foreach ([9891, 9892] as $u) {
            $c = curl_init('http://127.0.0.1:' . self::$puerto . '/' . self::URL . 'setMovimiento.php');
            curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_PROXY => '', CURLOPT_HTTPHEADER => ['Content-Type: application/json',
                'Authorization: Bearer ' . jwtEmitir(['sub' => $u, 'tipo' => 'usuario'], 600, self::SECRETO)], CURLOPT_POSTFIELDS => json_encode(['documento_tipo' => 'EGRESO', 'confirmar' => true,
                'documento_fecha' => date('Y-m-d'), 'fk_bodega_origen_id' => $est, 'fk_motivo_id' => self::$motivos['EGRESO:CONSUMO'], 'detalle' => [['fk_producto_id' => $gasa, 'detalle_cantidad' => 60]]])]);
            curl_multi_add_handle($mh, $c);
            $cs[] = $c;
        }
        do {
            curl_multi_exec($mh, $activos);
            curl_multi_select($mh, 0.1);
        } while ($activos);
        $codigos = array_map(fn($c) => curl_getinfo($c, CURLINFO_HTTP_CODE), $cs);
        sort($codigos);
        $this->assertSame([201, 422], $codigos);
        $this->assertSame(38.0, $this->saldo($est, $gasa)[0]);
    }

    public function testEgresosDeLaBodegaGeneral(): void
    {
        [, $r] = $this->api('GET', 'getEgresosGenerales.php?buscar=prehospitalaria');
        $this->assertSame([987102, 987101], array_column($r['egresos'], 'egreso_id'), 'solo egresos aprobados');
        $this->assertSame(403, $this->api('GET', 'getEgresosGenerales.php', null, 9892)[0]);
        [, $e] = $this->api('GET', 'getEgresosGenerales.php?id=987101');
        $this->assertSame([[5, 2, null], [1.2, 10, null]], array_map(fn($l) => [$l['costo'], $l['cantidad'], $l['producto_id']], $e['lineas']), 'el costo 0 se toma del total');

        $bod = $this->ok($this->api('POST', 'setBodega.php', ['bodega_nombre' => 'Prueba inv egresos', 'bodega_tipo' => 'ESTACION', 'fk_estacion_id' => 9891]))['id'];
        $nuevo = fn(string $c, bool $l) => ['producto_codigo' => "PRUEBA-INV-$c", 'producto_nombre' => "Externo $c", 'producto_controla_lote' => $l];
        $cad = date('Y-m-d', strtotime('+1 year'));
        $lineas = [['linea_id' => 1, 'nuevo' => $nuevo('X1', false), 'factor' => 100, 'recibido' => [['cantidad' => 200]]],
            ['linea_id' => 2, 'nuevo' => $nuevo('X2', true), 'factor' => 1, 'recibido' => [['cantidad' => 9, 'lote_codigo' => 'L9', 'lote_caducidad' => $cad]]]];
        $importar = fn(int $id, array $l, array $mas = []) => $this->api('POST', 'setEgresoGeneral.php', ['egreso_id' => $id, 'fk_bodega_destino_id' => $bod, 'lineas' => $l] + $mas);
        $this->rechaza('por qué no llegó todo', $importar(987101, $lineas));
        $this->assertSame(0, (int) self::$pdo->query("SELECT count(*) FROM inventario.tb_productos WHERE producto_codigo LIKE 'PRUEBA-INV-X%'")->fetchColumn(), 'si falla no deja productos creados');
        $this->rechaza('no está aprobado', $importar(987103, []));
        $doc = $this->ok($importar(987101, $lineas, ['documento_observaciones' => 'Un frasco roto']));
        $this->rechaza('ya ingresó', $importar(987101, $lineas, ['documento_observaciones' => 'x']));

        // Conversión de unidades y costo; la relación queda guardada para el siguiente
        [, $e2] = $this->api('GET', 'getEgresosGenerales.php?id=987102');
        $guantes = $e2['lineas'][0]['producto_id'];
        $this->assertSame(100, $e2['lineas'][0]['factor']);
        $this->assertSame([200.0, 0.05], array_slice($this->saldo($bod, $guantes), 0, 2));
        // Mismo número de comprobante, distinto egreso: sí entra
        $this->ok($importar(987102, [['linea_id' => 3, 'producto_id' => $guantes, 'factor' => 100, 'recibido' => [['cantidad' => 100]]]]));
        $this->assertSame([300.0, round(16 / 300, 4)], array_slice($this->saldo($bod, $guantes), 0, 2));

        // Lo revierten allá: se avisa y aquí no cambia nada solo
        self::$fin->exec("UPDATE inv_movimiento SET estado = 'digitado' WHERE id_movimiento = 987101; UPDATE inv_movimiento_det SET cantidad = 8 WHERE id_movimientod = 2");
        [, $r] = $this->api('GET', 'getEgresosGenerales.php');
        $c = array_values(array_filter($r['cambios'], fn($x) => $x['documento_id'] === $doc['id']))[0]['cambios'];
        $this->assertSame(['El egreso está en estado digitado', 'SUERO 500 ML: la cantidad era 10 y ahora es 8'], array_map(fn($t) => str_replace('Suero 500 ml', 'SUERO 500 ML', $t), $c));
        $this->assertSame(300.0, $this->saldo($bod, $guantes)[0]);

        // Anulado aquí y aprobado de nuevo allá, se puede volver a importar; si ya se registró a mano, no
        $this->ok($this->api('PUT', 'setMovimiento.php', ['documento_id' => $doc['id'], 'accion' => 'ANULAR', 'motivo' => 'Revertido']), 200);
        self::$fin->exec("UPDATE inv_movimiento SET estado = 'aprobado', comprobante = '00000031' WHERE id_movimiento = 987101");
        $mano = $this->ok($this->mover('INGRESO', ['fk_bodega_destino_id' => $bod, 'fk_motivo_id' => self::$motivos['INGRESO:EGRESO DE LA BODEGA GENERAL'], 'documento_referencia' => '31'], [['fk_producto_id' => $guantes, 'detalle_cantidad' => 1]]));
        [, $e] = $this->api('GET', 'getEgresosGenerales.php?id=987101');
        $todo = array_map(fn($l) => ['linea_id' => $l['linea_id'], 'producto_id' => $l['producto_id'], 'factor' => $l['factor'],
            'recibido' => [['cantidad' => $l['cantidad'] * $l['factor'], 'lote_codigo' => 'L9', 'lote_caducidad' => $cad]]], $e['lineas']);
        $this->rechaza('ya se registró a mano', $importar(987101, $todo));
        $this->ok($this->api('PUT', 'setMovimiento.php', ['documento_id' => $mano['id'], 'accion' => 'ANULAR', 'motivo' => 'Duplicado']), 200);
        $this->ok($importar(987101, $todo));
        $this->assertSame(0, (int) self::$fin->query('SELECT count(*) FROM inv_movimiento WHERE id_movimiento > 987104')->fetchColumn());
    }
}
