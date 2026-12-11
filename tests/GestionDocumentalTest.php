<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../classes/gestionDocumental.php';

final class GestionDocumentalTest extends TestCase
{
    public function testNumeroConTresDigitosQueCrece(): void
    {
        $this->assertSame('BCBSD-DA-2026-001-M', gdNumero('BCBSD', 'DA', 2026, 1, 3, 'M'));
        $this->assertSame('BCBSD-DA-2026-999-M', gdNumero('BCBSD', 'DA', 2026, 999, 3, 'M'));
        $this->assertSame('BCBSD-DA-2026-4801-M', gdNumero('BCBSD', 'DA', 2026, 4801, 3, 'M'));
        $this->assertSame('BCBSD-DPCE-2026-0012-I', gdNumero('BCBSD', 'DPCE', 2026, 12, 4, 'I'));
    }

    public function testResolucionYOrdenGeneralLlevanIniciales(): void
    {
        $this->assertSame('BCBSD-JB-HJPC-2025-024-RA', gdNumero('BCBSD', 'JB', 2025, 24, 3, 'RA', 'HJPC'));
        $this->assertSame('BCBSD-JB-HJPC-2025-003-OG', gdNumero('BCBSD', 'JB', 2025, 3, 3, 'OG', 'HJPC'));
        $this->assertSame('BCBSD-JB-2025-003-M', gdNumero('BCBSD', 'JB', 2025, 3, 3, 'M', ''));
    }

    public function testSerieInvalida(): void
    {
        $this->expectException(InvalidArgumentException::class);
        gdNumero('BCBSD', 'DA', 2026, 0, 3, 'M');
    }

    public function testIniciales(): void
    {
        $this->assertSame('HJPC', gdIniciales('Hugo Javier', 'Parra Chávez'));
        $this->assertSame('MJT', gdIniciales('maría josé', 'de la Torre'), 'sin partículas (de, la)');
        $this->assertSame('AOE', gdIniciales('Ángel', 'Ortiz-Échez'));
        $this->assertSame('', gdIniciales('', null));
    }

    public function testNumeroDeRegistro(): void
    {
        $this->assertSame('BCBSD-RE-2026-007', gdNumeroRegistro('BCBSD', 'RE', 2026, 7, 3));
        $this->assertSame('BCBSD-RE-2026-1500', gdNumeroRegistro('BCBSD', 'RE', 2026, 1500, 3));
    }

    public function testSiglasYSufijo(): void
    {
        $this->assertSame('DPCE', gdSiglas(' dpce '));
        $this->assertSame('UO2', gdSiglas('uo2'));
        $this->assertSame('RA', gdSufijo('ra'));
        foreach (['', 'D A', 'D-A', '1DA', 'ABCDEFGHIJK'] as $malo) {
            try {
                gdSiglas($malo);
                $this->fail("Debió rechazar '$malo'");
            } catch (ValidacionException $e) {
                $this->assertStringContainsString('1 a 10', $e->getMessage());
            }
        }
        $this->expectException(ValidacionException::class);
        gdSufijo('MEMO1');
    }

    public function testCiclosDelOrganigrama(): void
    {
        // 1 Jefatura; 2 DA depende de 1; 3 Unidad de TH depende de 2
        $padres = [1 => null, 2 => 1, 3 => 2];
        $this->assertFalse(gdCreaCiclo($padres, 3, 1));
        $this->assertFalse(gdCreaCiclo($padres, 2, null));
        $this->assertTrue(gdCreaCiclo($padres, 1, 3), 'Jefatura no puede depender de una unidad que depende de ella');
        $this->assertTrue(gdCreaCiclo($padres, 2, 2), 'una unidad no depende de sí misma');
    }

    public function testFechaLarga(): void
    {
        $this->assertSame('6 de diciembre de 2026', gdFechaLarga('2026-12-06'));
    }

    private function borrador(array $extra = []): object
    {
        return json_decode(json_encode($extra + [
            'fk_tipo_id' => 1, 'documento_asunto' => '  Solicitud   de  información ', 'documento_contenido' => "Párrafo 1\r\n\r\nPárrafo 2",
            'destinatarios' => [['destinatario_tipo' => 'PARA', 'fk_direccion_id' => 3], ['destinatario_tipo' => 'COPIA', 'fk_usuario_id' => 9],
                                ['fk_direccion_id' => null, 'destinatario_nombre' => ''],
                                ['destinatario_tipo' => 'PARA', 'destinatario_nombre' => 'Ing. Pedro Pérez', 'destinatario_entidad' => 'GAD Municipal']],
        ]));
    }

    public function testValidaBorrador(): void
    {
        $d = gdValidarBorrador($this->borrador());
        $this->assertSame('Solicitud de información', $d['asunto']);
        $this->assertSame("Párrafo 1\n\nPárrafo 2", $d['contenido']);
        $this->assertCount(3, $d['destinatarios'], 'la fila vacía se omite');
        $this->assertSame(['PARA', 'COPIA', 'PARA'], array_column($d['destinatarios'], 'tipo'));
        $this->assertSame('GAD Municipal', $d['destinatarios'][2]['entidad']);
    }

    public function testErroresDelBorrador(): void
    {
        $casos = [
            [['fk_tipo_id' => 0], 'tipo de documento'],
            [['documento_asunto' => ' '], 'asunto'],
            [['destinatarios' => [['fk_direccion_id' => 3], ['fk_direccion_id' => 3]]], 'repetido'],
            [['destinatarios' => [['destinatario_entidad' => 'GAD']]], 'Destinatario 1'],
        ];
        foreach ($casos as [$cambio, $mensaje]) {
            try {
                gdValidarBorrador($this->borrador($cambio));
                $this->fail("Debió fallar: $mensaje");
            } catch (ValidacionException $e) {
                $this->assertStringContainsString($mensaje, $e->getMessage());
            }
        }
    }

    public function testValidacionesParaEmitir(): void
    {
        $doc = ['documento_contenido' => 'Texto', 'fk_direccion_id' => 2, 'direccion_siglas' => 'DA', 'fk_usuario_firmante' => 5];
        $para = [['destinatario_tipo' => 'PARA']];
        gdValidarParaEmitir($doc, $para);
        $casos = [
            [['documento_contenido' => ' '], $para, 'contenido'],
            [[], [['destinatario_tipo' => 'COPIA']], 'PARA'],
            [['direccion_siglas' => null], $para, 'siglas'],
            [['fk_usuario_firmante' => null], $para, 'firma'],
        ];
        foreach ($casos as [$cambio, $dest, $mensaje]) {
            try {
                gdValidarParaEmitir(array_merge($doc, $cambio), $dest);
                $this->fail("Debió fallar: $mensaje");
            } catch (ValidacionException $e) {
                $this->assertStringContainsString($mensaje, $e->getMessage());
            }
        }
        $this->addToAssertionCount(1);
    }

    private function ventanilla(array $extra = []): object
    {
        return json_decode(json_encode($extra + [
            'documento_remitente' => 'Juan Pérez', 'documento_remitente_entidad' => 'GAD Municipal', 'documento_asunto' => 'Pedido de inspección',
            'documento_fecha' => '2026-12-01', 'documento_fecha_recepcion' => '2026-12-02T09:30', 'documento_fojas' => '3',
            'documento_remitente_correo' => 'juan@example.com',
        ]));
    }

    public function testVentanilla(): void
    {
        $v = gdValidarVentanilla($this->ventanilla());
        $this->assertSame('2026-12-02 09:30', $v['recepcion']);
        $this->assertSame(3, $v['fojas']);
        $this->assertFalse($v['reservado']);
        $reservado = gdValidarVentanilla($this->ventanilla(['documento_asunto' => '', 'documento_reservado' => true]));
        $this->assertStringContainsString('RESERVADO', $reservado['asunto']);
        $casos = [
            [['documento_remitente' => ''], 'quién remite'],
            [['documento_remitente_entidad' => ''], 'entidad'],
            [['documento_asunto' => ''], 'asunto'],
            [['documento_fecha' => '01/12/2026'], 'emisión inválida'],
            [['documento_fecha' => date('Y-m-d', strtotime('+2 days'))], 'posterior a hoy'],
            [['documento_fecha_recepcion' => date('Y-m-d H:i', strtotime('+1 day'))], 'futura'],
            [['documento_remitente_correo' => 'no-es-correo'], 'Correo'],
            [['documento_fojas' => '2.5'], 'fojas'],
        ];
        foreach ($casos as [$cambio, $mensaje]) {
            try {
                gdValidarVentanilla($this->ventanilla($cambio));
                $this->fail("Debió fallar: $mensaje");
            } catch (ValidacionException $e) {
                $this->assertStringContainsString($mensaje, $e->getMessage());
            }
        }
    }

    public function testAccionesSegunEstado(): void
    {
        $ctx = fn(array $x) => $x + ['es_creador' => false, 'es_firmante' => false, 'pendiente' => null, 'puede_redactar' => true, 'puede_anular' => false];
        $this->assertSame(['editar', 'enviar_revision', 'enviar_firma', 'descartar'], gdAcciones($ctx(['estado' => 'BORRADOR', 'es_creador' => true])));
        $this->assertSame(['editar', 'enviar_revision', 'emitir', 'descartar'],
            gdAcciones($ctx(['estado' => 'BORRADOR', 'es_creador' => true, 'es_firmante' => true])), 'quien firma su propio documento lo emite');
        $this->assertSame([], gdAcciones($ctx(['estado' => 'BORRADOR'])), 'un borrador ajeno no tiene acciones');
        $this->assertSame(['aprobar', 'devolver'], gdAcciones($ctx(['estado' => 'EN_REVISION', 'pendiente' => 'REVISION'])));
        $this->assertSame(['emitir', 'devolver'], gdAcciones($ctx(['estado' => 'POR_FIRMAR', 'es_firmante' => true])));
        $this->assertSame(['reasignar', 'informar', 'responder', 'archivar'], gdAcciones($ctx(['estado' => 'EMITIDO', 'pendiente' => 'ENVIADO'])));
        $this->assertSame(['reasignar', 'informar', 'archivar', 'anular'],
            gdAcciones($ctx(['estado' => 'RECIBIDO', 'pendiente' => 'RECIBIDO', 'puede_redactar' => false, 'puede_anular' => true])));
        $this->assertSame([], gdAcciones($ctx(['estado' => 'EMITIDO'])), 'ya atendido: solo consulta');
        $this->assertSame([], gdAcciones($ctx(['estado' => 'ANULADO', 'puede_anular' => true])));
    }
}
