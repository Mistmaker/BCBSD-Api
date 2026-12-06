<?php

use PHPUnit\Framework\TestCase;

/**
 * Gestión documental contra PostgreSQL real: borrador -> revisión -> firma -> emisión con número, bandejas, reasignar,
 * archivar, resolución con iniciales, respuesta, ventanilla con escaneado, anulación, organigrama y numeración.
 * Usa IDs 9601-9604 (personas, usuarios, puestos, unidades con siglas TJB/TDA) y el año 2001 para el registro de
 * ventanilla; borra solo lo que crea.
 */
final class GestionDocumentalApiTest extends TestCase
{
    private const SECRETO = 'secreto-de-prueba-integracion-de-al-menos-32-caracteres';
    private const PDF = "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\nOficio escaneado de prueba.....................................";
    private const JEFE = 9601, DIRECTOR = 9602, ANALISTA = 9603, VENTANILLA = 9604;
    private const U_JB = 9601, U_DA = 9602;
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
            INSERT INTO resources.tb_personas (persona_id, persona_doc_identidad, persona_nombres, persona_apellidos) VALUES
                (9601, 'GD9601', 'HUGO JAVIER', 'PARRA CHÁVEZ'), (9602, 'GD9602', 'ANA', 'DIRECTORA PRUEBA'),
                (9603, 'GD9603', 'LUIS', 'ANALISTA PRUEBA'), (9604, 'GD9604', 'ROSA', 'SECRETARIA PRUEBA');
            INSERT INTO tthh.tb_direcciones (direccion_id, direccion_codigo, direccion_nombre, direccion_siglas) VALUES
                (9601, 'TJB', 'JEFATURA PRUEBA GD', 'TJB'), (9602, 'TDA', 'DIRECCIÓN ADMINISTRATIVA PRUEBA GD', 'TDA');
            UPDATE tthh.tb_direcciones SET fk_direccion_id = 9601 WHERE direccion_id = 9602;
            INSERT INTO tthh.tb_puestos (puesto_id, puesto_nombre, fk_direccion_id, puesto_direccion) VALUES
                (9601, 'JEFE DE BOMBEROS PRUEBA', 9601, 'SI'), (9602, 'DIRECTORA ADMINISTRATIVA PRUEBA', 9602, 'SI'),
                (9603, 'ANALISTA ADMINISTRATIVO PRUEBA', 9602, 'NO'), (9604, 'SECRETARIA PRUEBA', 9601, 'NO');
            INSERT INTO tthh.tb_personal (personal_id, fk_persona_id) VALUES (9601, 9601), (9602, 9602), (9603, 9603), (9604, 9604);
            INSERT INTO tthh.tb_personal_puestos (ppersonal_id, fk_personal_id, fk_puesto_id) VALUES (9601, 9601, 9601), (9602, 9602, 9602),
                (9603, 9603, 9603), (9604, 9604, 9604);
            INSERT INTO admin.tb_usuarios (usuario_id, fk_persona_id, fk_perfil_id, usuario_login, usuario_pass) VALUES
                (9601, 9601, 1, 'prueba.gd.jefe', 'x'), (9602, 9602, 1, 'prueba.gd.dir', 'x'), (9603, 9603, 1, 'prueba.gd.ana', 'x'),
                (9604, 9604, 1, 'prueba.gd.vent', 'x');
            SET session_replication_role = origin;
            INSERT INTO admin.tb_usuario_rol (fk_usuario_id, fk_rol_id) SELECT u, rol_id FROM admin.tb_roles, unnest(ARRAY[9601, 9602, 9603]) u
             WHERE rol_codigo IN ('DOC_BANDEJA', 'DOC_REDACTAR');
            INSERT INTO admin.tb_usuario_rol (fk_usuario_id, fk_rol_id) SELECT 9604, rol_id FROM admin.tb_roles
             WHERE rol_codigo IN ('DOC_BANDEJA', 'DOC_VENTANILLA', 'DOC_VENTANILLA_REGISTRAR', 'DOC_ANULAR', 'DOC_TIPOS', 'DOC_ORGANIGRAMA', 'DOC_CONFIGURAR');");

        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::$puerto = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);
        self::$docs = sys_get_temp_dir() . '/bcbsd-docs-gd-' . getmypid();
        $env = array_merge(getenv(), [
            'BCBSD_DOCS_DIR' => self::$docs,
            'BCBSD_JWT_SECRET' => self::SECRETO, 'BCBSD_DB_HOST' => $host, 'BCBSD_DB_PORT' => $port,
            'BCBSD_DB_NAME' => getenv('BCBSD_TEST_DB_NAME'), 'BCBSD_DB_USER' => getenv('BCBSD_TEST_DB_USER') ?: 'postgres',
            'BCBSD_DB_PASS' => getenv('BCBSD_TEST_DB_PASS') ?: '',
        ]);
        self::$servidor = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . self::$puerto, '-t', dirname(__DIR__, 2)],
            [1 => ['file', '/dev/null', 'w'], 2 => ['file', sys_get_temp_dir() . '/bcbsd-api-gd.log', 'w']], $pipes, dirname(__DIR__, 2), $env);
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
        if (self::$docs && is_dir(self::$docs)) {
            exec('rm -rf ' . escapeshellarg(self::$docs));
        }
    }

    private static function limpiar(): void
    {
        self::$pdo->exec("
            DELETE FROM documental.tb_documentos WHERE fk_documento_respuesta_id IN (SELECT documento_id FROM documental.tb_documentos WHERE fk_usuario_crea BETWEEN 9601 AND 9604);
            DELETE FROM documental.tb_documentos WHERE fk_usuario_crea BETWEEN 9601 AND 9604;
            DELETE FROM documental.tb_secuencias WHERE fk_direccion_id BETWEEN 9601 AND 9605
                OR fk_tipo_id IN (SELECT tipo_id FROM documental.tb_tipos WHERE tipo_sufijo = 'ZZQ');
            DELETE FROM documental.tb_secuencias_registro WHERE registro_anio = 2001;
            DELETE FROM documental.tb_tipos WHERE tipo_sufijo = 'ZZQ';
            DELETE FROM admin.tb_usuario_rol WHERE fk_usuario_id BETWEEN 9601 AND 9604;
            UPDATE tthh.tb_direcciones SET fk_direccion_id = NULL, fk_usuario_titular = NULL WHERE direccion_id BETWEEN 9601 AND 9699
                OR direccion_codigo = 'TPX';
            DELETE FROM tthh.tb_direcciones WHERE direccion_codigo = 'TPX';
            DELETE FROM admin.tb_usuarios WHERE usuario_id BETWEEN 9601 AND 9604;
            DELETE FROM tthh.tb_personal_puestos WHERE ppersonal_id BETWEEN 9601 AND 9604;
            DELETE FROM tthh.tb_personal WHERE personal_id BETWEEN 9601 AND 9604;
            DELETE FROM tthh.tb_puestos WHERE puesto_id BETWEEN 9601 AND 9604;
            DELETE FROM tthh.tb_direcciones WHERE direccion_id BETWEEN 9601 AND 9602;
            DELETE FROM resources.tb_personas WHERE persona_id BETWEEN 9601 AND 9604;");
    }

    protected function setUp(): void
    {
        if (!self::$pdo) {
            $this->markTestSkipped('Defina BCBSD_TEST_DB_NAME para ejecutar las pruebas de integración');
        }
    }

    private function api(string $metodo, string $ruta, int $usuario, $cuerpo = null): array
    {
        $ctx = stream_context_create(['http' => ['method' => $metodo, 'ignore_errors' => true, 'timeout' => 30,
            'header' => 'Authorization: Bearer ' . jwtEmitir(['sub' => $usuario, 'tipo' => 'usuario'], 600, self::SECRETO) . "\r\nContent-Type: application/json",
            'content' => $cuerpo === null ? '' : json_encode($cuerpo)]]);
        $texto = file_get_contents('http://127.0.0.1:' . self::$puerto . '/' . $ruta, false, $ctx);
        return [(int) explode(' ', $http_response_header[0])[1], json_decode($texto, true), $texto];
    }

    private function ventanilla(array $datos, ?string $pdf): array
    {
        $limite = '----bcbsd' . bin2hex(random_bytes(8));
        $cuerpo = "--$limite\r\nContent-Disposition: form-data; name=\"datos\"\r\n\r\n" . json_encode($datos) . "\r\n";
        if ($pdf !== null) {
            $cuerpo .= "--$limite\r\nContent-Disposition: form-data; name=\"archivo\"; filename=\"oficio.pdf\"\r\nContent-Type: application/pdf\r\n\r\n$pdf\r\n";
        }
        $cuerpo .= "--$limite--\r\n";
        $ctx = stream_context_create(['http' => ['method' => 'POST', 'ignore_errors' => true, 'timeout' => 15,
            'header' => 'Authorization: Bearer ' . jwtEmitir(['sub' => self::VENTANILLA, 'tipo' => 'usuario'], 600, self::SECRETO)
                . "\r\nContent-Type: multipart/form-data; boundary=$limite", 'content' => $cuerpo]]);
        $texto = file_get_contents('http://127.0.0.1:' . self::$puerto . '/servicios/documental/setVentanilla.php', false, $ctx);
        return [(int) explode(' ', $http_response_header[0])[1], json_decode($texto, true), $texto];
    }

    private function accion(int $usuario, int $doc, string $accion, array $extra = []): array
    {
        return $this->api('POST', 'servicios/documental/setDocumentoAccion.php', $usuario, ['documento_id' => $doc, 'accion' => $accion] + $extra);
    }

    private function bandeja(int $usuario, string $bandeja): array
    {
        [$st, $r, $t] = $this->api('GET', "servicios/documental/getBandeja.php?bandeja=$bandeja", $usuario);
        $this->assertSame(200, $st, $t);
        return $r;
    }

    private function tipo(string $sufijo): int
    {
        $st = self::$pdo->prepare('SELECT tipo_id FROM documental.tb_tipos WHERE tipo_sufijo = ?');
        $st->execute([$sufijo]);
        return (int) $st->fetchColumn();
    }

    public function testCircuitoDelMemorando(): void
    {
        $b = 'servicios/documental/';
        $anio = date('Y');
        [$st, $cat] = $this->api('GET', $b . 'getCatalogosDocumental.php', self::ANALISTA);
        $this->assertSame(200, $st);
        $this->assertSame(self::U_DA, $cat['yo']['direccion_id']);
        $da = array_values(array_filter($cat['unidades'], fn($u) => $u['direccion_id'] === self::U_DA))[0];
        $this->assertSame(self::DIRECTOR, $da['titular_usuario_id'], 'titular: jefe en funciones del puesto de dirección');

        // Borrador del analista: unidad y firmante por defecto (su unidad y su titular)
        $memo = ['fk_tipo_id' => $this->tipo('M'), 'documento_asunto' => 'Solicitud de mantenimiento', 'documento_contenido' => "Texto 1\n\nTexto 2",
                 'destinatarios' => [['destinatario_tipo' => 'PARA', 'fk_direccion_id' => self::U_JB]]];
        [$st, $r, $t] = $this->api('POST', $b . 'setDocumento.php', self::ANALISTA, $memo);
        $this->assertSame(200, $st, $t);
        $id = $r['id'];
        [, $d] = $this->api('GET', $b . "getDocumento.php?id=$id", self::ANALISTA);
        $this->assertSame(self::DIRECTOR, $d['documento']['fk_usuario_firmante']);
        $this->assertSame(['editar', 'enviar_revision', 'enviar_firma', 'descartar'], $d['acciones']);
        $this->assertSame('JEFE DE BOMBEROS PRUEBA', $d['destinatarios'][0]['cargo_mostrar'], 'a una unidad: nombre y cargo de su titular');
        [$st] = $this->api('GET', $b . "getDocumento.php?id=$id", self::JEFE);
        $this->assertSame(403, $st, 'el borrador no es visible para el destinatario');
        [$st] = $this->accion(self::ANALISTA, $id, 'emitir');
        $this->assertSame(422, $st, 'quien redacta no emite si no firma');

        // Revisión: devuelve con observación, se corrige y va a firma
        [$st, , $t] = $this->accion(self::ANALISTA, $id, 'enviar_revision', ['usuario_destino_id' => self::DIRECTOR]);
        $this->assertSame(200, $st, $t);
        $this->assertSame(1, $this->bandeja(self::DIRECTOR, 'revision')['contadores']['revision']);
        [$st] = $this->accion(self::DIRECTOR, $id, 'devolver');
        $this->assertSame(422, $st, 'devolver exige la observación');
        [$st] = $this->accion(self::DIRECTOR, $id, 'devolver', ['comentario' => 'Agregar la placa']);
        $this->assertSame(200, $st);
        [$st] = $this->api('PUT', $b . 'setDocumento.php', self::ANALISTA, ['documento_id' => $id, 'documento_contenido' => 'Vehículo placa PEI-1234'] + $memo);
        $this->assertSame(200, $st);
        [$st, , $t] = $this->accion(self::ANALISTA, $id, 'enviar_firma');
        $this->assertSame(200, $st, $t);
        $this->assertSame([$id], array_column($this->bandeja(self::DIRECTOR, 'firmar')['documentos'], 'documento_id'));

        // La institución viene del memo 4800: el siguiente es 4801
        [$st, , $t] = $this->api('PUT', $b . 'setSecuencia.php', self::VENTANILLA,
            ['fk_direccion_id' => self::U_DA, 'fk_tipo_id' => $this->tipo('M'), 'secuencia_anio' => (int) $anio, 'secuencia_ultimo' => 4800]);
        $this->assertSame(200, $st, $t);
        [$st, $r, $t] = $this->accion(self::DIRECTOR, $id, 'emitir');
        $this->assertSame(200, $st, $t);
        $this->assertMatchesRegularExpression("/^[A-Z0-9]+-TDA-$anio-4801-M$/", $r['documento_numero']);
        [$st] = $this->api('PUT', $b . 'setSecuencia.php', self::VENTANILLA,
            ['fk_direccion_id' => self::U_DA, 'fk_tipo_id' => $this->tipo('M'), 'secuencia_anio' => (int) $anio, 'secuencia_ultimo' => 4700]);
        $this->assertSame(422, $st, 'no se puede bajar del número ya emitido');
        [$st, , $pdf] = $this->api('GET', "reportes/documental/documento.php?id=$id", self::JEFE);
        $this->assertSame(200, $st);
        $this->assertStringStartsWith('%PDF', $pdf);

        // Jefatura lo recibe (sin leer), lo abre y lo reasigna al analista, que lo archiva
        $recibidos = $this->bandeja(self::JEFE, 'recibidos');
        $this->assertSame([$id], array_column($recibidos['documentos'], 'documento_id'));
        $this->assertSame(1, $recibidos['contadores']['sin_leer']);
        [, $d] = $this->api('GET', $b . "getDocumento.php?id=$id", self::JEFE);
        $this->assertSame(['reasignar', 'informar', 'responder', 'archivar'], $d['acciones']);
        $this->assertSame(0, $this->bandeja(self::JEFE, 'recibidos')['contadores']['sin_leer']);
        [$st] = $this->accion(self::JEFE, $id, 'reasignar', ['usuario_destino_id' => self::ANALISTA, 'comentario' => 'Atender']);
        $this->assertSame(200, $st);
        $this->assertSame([], $this->bandeja(self::JEFE, 'recibidos')['documentos']);
        $this->assertSame([$id], array_column($this->bandeja(self::JEFE, 'archivados')['documentos'], 'documento_id'), 'atendido por Jefatura');
        $this->assertSame('REASIGNADO', $this->bandeja(self::ANALISTA, 'recibidos')['documentos'][0]['recorrido_accion']);
        [$st] = $this->accion(self::ANALISTA, $id, 'archivar');
        $this->assertSame(200, $st);
        [, $d] = $this->api('GET', $b . "getDocumento.php?id=$id", self::ANALISTA);
        $this->assertSame(['CREADO', 'REVISION', 'DEVUELTO', 'REVISION', 'EMITIDO', 'ENVIADO', 'REASIGNADO', 'ARCHIVADO'],
            array_column($d['recorrido'], 'recorrido_accion'));
        $this->assertSame([], $d['acciones']);
    }

    public function testResolucionConInicialesYRespuesta(): void
    {
        $b = 'servicios/documental/';
        $anio = date('Y');
        [$st, $r, $t] = $this->api('POST', $b . 'setDocumento.php', self::JEFE, ['fk_tipo_id' => $this->tipo('RA'), 'documento_asunto' => 'Resolución de prueba',
            'documento_contenido' => 'Resuelve...', 'destinatarios' => [['destinatario_tipo' => 'PARA', 'fk_direccion_id' => self::U_DA]]]);
        $this->assertSame(200, $st, $t);
        $ra = $r['id'];
        [$st, $r, $t] = $this->accion(self::JEFE, $ra, 'emitir');
        $this->assertSame(200, $st, $t);
        $this->assertMatchesRegularExpression("/^[A-Z0-9]+-TJB-HJPC-$anio-001-RA$/", $r['documento_numero']);
        [$st] = $this->api('GET', $b . "getDocumento.php?id=$ra", self::ANALISTA);
        $this->assertSame(403, $st, 'quien no está en la hoja de ruta no lo ve');

        // La directora responde: al emitir, la resolución sale de su bandeja
        [$st, $r, $t] = $this->api('POST', $b . 'setDocumento.php', self::DIRECTOR, ['fk_tipo_id' => $this->tipo('M'), 'documento_asunto' => 'Respuesta',
            'documento_contenido' => 'Cumplido', 'fk_documento_respuesta_id' => $ra,
            'destinatarios' => [['destinatario_tipo' => 'PARA', 'fk_direccion_id' => self::U_JB]]]);
        $this->assertSame(200, $st, $t);
        [$st, , $t] = $this->accion(self::DIRECTOR, $r['id'], 'emitir');
        $this->assertSame(200, $st, $t);
        $this->assertNotContains($ra, array_column($this->bandeja(self::DIRECTOR, 'recibidos')['documentos'], 'documento_id'));
        [, $d] = $this->api('GET', $b . "getDocumento.php?id=$ra", self::JEFE);
        $this->assertContains('RESPONDIDO', array_column($d['recorrido'], 'recorrido_accion'));
    }

    public function testVentanillaYAnulacion(): void
    {
        $b = 'servicios/documental/';
        $datos = ['documento_remitente' => 'Juan Pérez', 'documento_remitente_entidad' => 'GAD Municipal', 'documento_asunto' => 'Pedido de inspección',
                  'documento_fecha' => '2001-02-28', 'documento_fecha_recepcion' => '2001-03-01 10:00', 'documento_fojas' => 2,
                  'destino_direccion_id' => self::U_JB];
        [$st] = $this->ventanilla($datos, null);
        $this->assertSame(422, $st, 'el escaneado es obligatorio');
        [$st, $r, $t] = $this->ventanilla($datos, self::PDF);
        $this->assertSame(200, $st, $t);
        $this->assertMatchesRegularExpression('/^[A-Z0-9]+-RE-2001-001$/', $r['documento_registro_numero']);
        $id = $r['id'];
        $this->assertContains($id, array_column($this->bandeja(self::JEFE, 'recibidos')['documentos'], 'documento_id'));
        [$st, , $pdf] = $this->api('GET', "reportes/documental/documento.php?id=$id&escaneado=1", self::JEFE);
        $this->assertSame(200, $st);
        $this->assertSame(self::PDF, $pdf);
        [$st, $lista] = $this->api('GET', $b . 'getVentanilla.php?anio=2001', self::VENTANILLA);
        $this->assertSame(200, $st);
        $this->assertStringContainsString('HUGO JAVIER', $lista[0]['pendiente_de']);
        [$st] = $this->api('GET', $b . 'getVentanilla.php', self::ANALISTA);
        $this->assertSame(403, $st);

        // Reservado: sin escaneado, directo a la persona
        [$st, $r, $t] = $this->ventanilla(['documento_asunto' => '', 'documento_reservado' => true, 'destino_usuario_id' => self::DIRECTOR] + $datos, null);
        $this->assertSame(200, $st, $t);
        $this->assertStringEndsWith('-RE-2001-002', $r['documento_registro_numero']);
        [, $lista] = $this->api('GET', $b . 'getVentanilla.php?anio=2001', self::VENTANILLA);
        $this->assertSame('RESERVADO', $lista[0]['documento_asunto']);
        [$st] = $this->api('GET', $b . "getDocumento.php?id={$r['id']}", self::VENTANILLA);
        $this->assertSame(200, $st, 'ventanilla ve lo que registró');

        // Anulación con motivo: sale de la bandeja de Jefatura
        [$st] = $this->accion(self::VENTANILLA, $id, 'anular');
        $this->assertSame(422, $st);
        [$st] = $this->accion(self::VENTANILLA, $id, 'anular', ['comentario' => 'Registrado por error']);
        $this->assertSame(200, $st);
        $this->assertNotContains($id, array_column($this->bandeja(self::JEFE, 'recibidos')['documentos'], 'documento_id'));
        [$st] = $this->accion(self::JEFE, $id, 'archivar');
        $this->assertSame(422, $st);
    }

    public function testOrganigramaYTipos(): void
    {
        $b = 'servicios/documental/';
        [$st, $org] = $this->api('GET', $b . 'getOrganigrama.php', self::VENTANILLA);
        $this->assertSame(200, $st);
        $jb = array_values(array_filter($org, fn($u) => $u['direccion_id'] === self::U_JB))[0];
        $this->assertSame('HUGO JAVIER PARRA CHÁVEZ', $jb['titular_nombre']);
        $base = ['direccion_id' => self::U_JB, 'direccion_nombre' => 'Jefatura prueba GD', 'direccion_codigo' => 'TJB', 'direccion_siglas' => 'TJB'];
        [$st, $r] = $this->api('PUT', $b . 'setUnidad.php', self::VENTANILLA, ['fk_direccion_id' => self::U_DA] + $base);
        $this->assertSame(422, $st);
        $this->assertStringContainsString('depende de ella', $r['msg']);
        [$st, $r] = $this->api('PUT', $b . 'setUnidad.php', self::VENTANILLA, ['direccion_siglas' => 'tda'] + $base);
        $this->assertSame(422, $st);
        $this->assertStringContainsString('ya son de la unidad', $r['msg']);
        // Titular designado (encargo): la secretaria recibe por Jefatura
        [$st, , $t] = $this->api('PUT', $b . 'setUnidad.php', self::VENTANILLA, ['fk_usuario_titular' => self::VENTANILLA] + $base);
        $this->assertSame(200, $st, $t);
        [, $org] = $this->api('GET', $b . 'getOrganigrama.php', self::VENTANILLA);
        $jb = array_values(array_filter($org, fn($u) => $u['direccion_id'] === self::U_JB))[0];
        $this->assertSame(self::VENTANILLA, $jb['titular_usuario_id']);
        $this->assertTrue($jb['designado']);
        [$st] = $this->api('PUT', $b . 'setUnidad.php', self::VENTANILLA, $base);
        $this->assertSame(200, $st);
        [$st] = $this->api('PUT', $b . 'setUnidad.php', self::ANALISTA, $base);
        $this->assertSame(403, $st, 'configurar exige DOC_CONFIGURAR');

        [$st, $r, $t] = $this->api('POST', $b . 'setTipo.php', self::VENTANILLA, ['tipo_nombre' => 'Tipo de prueba GD', 'tipo_sufijo' => 'zzq']);
        $this->assertSame(200, $st, $t);
        [$st] = $this->api('POST', $b . 'setTipo.php', self::VENTANILLA, ['tipo_nombre' => 'Otro', 'tipo_sufijo' => 'ZZQ']);
        $this->assertSame(409, $st, 'sufijo repetido');
        [$st, $num] = $this->api('GET', $b . 'getNumeracion.php', self::VENTANILLA);
        $this->assertSame(200, $st);
        $this->assertContains('ZZQ', array_column($num['tipos'], 'tipo_sufijo'));
    }
}
