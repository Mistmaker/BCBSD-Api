<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/inventario.php';
// POST -> registra un ingreso, egreso, transferencia o ajuste en BORRADOR; con confirmar: true lo confirma en la misma operación -> { id, codigo }
// PUT  -> edita un borrador (con documento_id), o { documento_id, accion: 'CONFIRMAR' } | { documento_id, accion: 'ANULAR', motivo }
// Privilegio: INV_MOVIMIENTO_REGISTRAR. Los ajustes y anular algo confirmado exigen INV_AJUSTAR.
$metodo = apiMetodo(['POST', 'PUT']);
$p = apiCuerpoJson();
$db = null;
try {
    $usuario = authUsuarioId();
    if ($usuario === null) {
        jsonResponse(['error' => 'No autorizado'], 403);
    }
    $db = new Database();
    requirePermiso($db, 'INV_MOVIMIENTO_REGISTRAR', 'INV_AJUSTAR');
    $siglas = institucion($db)['sistema_siglas'];
    $id = $metodo === 'PUT' ? (invId(prop($p, 'documento_id'), 'el movimiento') ?? throw new ValidacionException('Indique el movimiento')) : null;
    $accion = $id ? strtoupper((string) prop($p, 'accion', '')) : '';
    $actual = $id ? (invFilas($db, 'SELECT documento_tipo, documento_estado, documento_codigo FROM inventario.tb_documentos WHERE documento_id = :id', [':id' => $id])[0] ?? null) : null;
    if ($id && !$actual) {
        jsonResponse(['error' => 'Movimiento no encontrado'], 404);
    }
    $tipo = $actual['documento_tipo'] ?? strtoupper((string) prop($p, 'documento_tipo', ''));
    $ajuste = $tipo === 'AJUSTE' || ($accion === 'ANULAR' && $actual['documento_estado'] === 'CONFIRMADO');
    requirePermiso($db, $ajuste ? 'INV_AJUSTAR' : 'INV_MOVIMIENTO_REGISTRAR');
    $db->beginTransaction();
    if ($accion === 'ANULAR') {
        invDocumentoAnular($db, $id, $usuario, invTexto(prop($p, 'motivo')) ?? throw new ValidacionException('Indique el motivo de la anulación'));
        $r = [$id, $actual['documento_codigo'], 'anulado'];
    } elseif ($accion === 'CONFIRMAR') {
        invDocumentoConfirmar($db, $id, $usuario);
        $r = [$id, $actual['documento_codigo'], 'confirmado'];
    } else {
        [$id, $codigo] = invDocumentoGuardar($db, $siglas, $id, invDocumentoValidar($p), $usuario);
        if (prop($p, 'confirmar') === true) {
            invDocumentoConfirmar($db, $id, $usuario);
        }
        $r = [$id, $codigo, prop($p, 'confirmar') === true ? 'confirmado' : 'guardado como borrador'];
    }
    $db->endTransaction();
    jsonResponse(['msg' => "Movimiento {$r[1]} {$r[2]}", 'id' => $r[0], 'codigo' => $r[1]], $metodo === 'PUT' ? 200 : 201);
} catch (Throwable $e) {
    $db?->cancelTransaction();
    apiError($e, 'Error al guardar el movimiento');
}
