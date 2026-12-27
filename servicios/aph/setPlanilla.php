<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/sppat.php';
// POST { atencion_id }                       -> genera la planilla de una hoja 002 cerrada con SPPAT
// PUT  { planilla_id, ...datos, detalle }    -> corrige un borrador; accion 'PRESENTAR' además la marca como presentada (exige que esté completa)
// PUT  { planilla_id, accion: 'REABRIR' }    -> vuelve a borrador una presentada
// PUT  { planilla_id, accion: 'ANULAR', motivo }
// Privilegio: APH_SPPAT_GESTIONAR.
$metodo = apiMetodo(['POST', 'PUT']);
$p = apiCuerpoJson();
$db = null;
try {
    $usuario = authUsuarioId();
    if ($usuario === null) {
        jsonResponse(['error' => 'No autorizado'], 403);
    }
    $db = new Database();
    requirePermiso($db, 'APH_SPPAT_GESTIONAR');
    $ciudad = mb_strtoupper((string) (institucion($db)['sistema_ciudad'] ?? ''));
    $db->beginTransaction();
    if ($metodo === 'POST') {
        $id = sppatGenerar($db, invId(prop($p, 'atencion_id'), 'la hoja') ?? 0, $usuario, $ciudad);
        [$msg, $registro] = ['Planilla generada', 'GENERACIÓN'];
    } else {
        $id = invId(prop($p, 'planilla_id'), 'la planilla') ?? 0;
        $accion = prop($p, 'accion');
        $actual = invFilas($db, 'SELECT planilla_estado, planilla_anio, planilla_mes FROM aph.tb_planillas WHERE planilla_id = :id FOR UPDATE', [':id' => $id])[0] ?? throw new ValidacionException('La planilla no existe');
        $estado = $actual['planilla_estado'];
        $cambiar = fn(string $e, ?string $motivo = null) => invEjecutar($db, 'UPDATE aph.tb_planillas SET planilla_estado = :e, planilla_anulado_motivo = :m, fk_usuario_actualiza = :u, planilla_actualizado = now() WHERE planilla_id = :id',
            [':e' => $e, ':m' => $motivo, ':u' => $usuario, ':id' => $id]);
        if ($estado === 'ANULADA') {
            throw new ValidacionException('La planilla está anulada');
        }
        if ($accion === 'ANULAR') {
            $cambiar('ANULADA', invTexto(prop($p, 'motivo')) ?? throw new ValidacionException('Indique el motivo de la anulación'));
            [$msg, $registro] = ['Planilla anulada', 'ANULACIÓN'];
        } elseif ($accion === 'REABRIR') {
            $cambiar('BORRADOR');
            [$msg, $registro] = ['Planilla en borrador', 'REAPERTURA'];
        } else {
            if ($estado !== 'BORRADOR') {
                throw new ValidacionException('La planilla ya fue presentada: reábrala para corregirla');
            }
            $d = sppatPlanillaValidar($p);
            if ($otra = sppatFormularioOcupado($db, $d['cab']['planilla_formulario'], $id)) {
                throw new ValidacionException("El formulario {$d['cab']['planilla_formulario']} ya está en otra planilla ($otra)");
            }
            invEjecutar($db, 'UPDATE aph.tb_planillas SET ' . implode(', ', array_map(fn($c) => "$c = :$c", array_keys($d['cab']))) . ', fk_usuario_actualiza = :u_, planilla_actualizado = now() WHERE planilla_id = :id_',
                array_combine(array_map(fn($c) => ":$c", array_keys($d['cab'])), array_values($d['cab'])) + [':u_' => $usuario, ':id_' => $id]);
            invEjecutar($db, 'DELETE FROM aph.tb_planillas_detalle WHERE fk_planilla_id = :id', [':id' => $id]);
            foreach ($d['detalle'] as $f) {
                aphInsertar($db, 'tb_planillas_detalle', ['fk_planilla_id' => $id] + $f);
            }
            [$msg, $registro] = ['Planilla guardada', 'EDICIÓN'];
            if ($accion === 'PRESENTAR') {
                if ($faltan = sppatPlanilla($db, $id)['faltantes']) {
                    throw new ValidacionException('Para presentarla falta: ' . implode('; ', $faltan));
                }
                $cambiar('PRESENTADA');
                [$msg, $registro] = ['Planilla presentada', 'PRESENTACIÓN'];
            }
        }
    }
    $atencion = (int) invFilas($db, 'SELECT fk_atencion_id AS a FROM aph.tb_planillas WHERE planilla_id = :id', [':id' => $id])[0]['a'];
    aphAcceso($db, $atencion, $usuario, "PLANILLA SPPAT: $registro");
    $db->endTransaction();
    jsonResponse(['msg' => $msg, 'id' => $id], $metodo === 'POST' ? 201 : 200);
} catch (Throwable $e) {
    $db?->cancelTransaction();
    apiError($e, 'Error al guardar la planilla del SPPAT');
}
