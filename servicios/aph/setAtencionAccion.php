<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/atencionAph.php';
// POST { atencion_id, accion, texto }; SUBIR llega como multipart (atencion_id, accion, archivo: PDF firmado)
// SUBIR, CERRAR  -> quien transcribe el borrador o un supervisor. Al cerrar se descuentan los insumos de la bodega de la ambulancia
// DESCONTAR      -> reintenta el descuento de una hoja cerrada cuya ambulancia no tenía bodega, o cuyo movimiento se anuló en Inventario
// NOTA, ANULAR   -> APH_ATENCION_SUPERVISAR (quien transcribe puede anular su propio borrador)
apiMetodo(['POST']);
$db = null;
try {
    $usuario = authUsuarioId();
    if ($usuario === null) {
        jsonResponse(['error' => 'No autorizado'], 403);
    }
    $p = $_POST ? (object) $_POST : apiCuerpoJson();
    $db = new Database();
    requirePermiso($db, 'APH_ATENCION_REGISTRAR', 'APH_ATENCION_SUPERVISAR');
    $permisos = permisosUsuario($db, $usuario);
    $supervisa = in_array('APH_ATENCION_SUPERVISAR', $permisos, true);
    $siglas = (string) institucion($db)['sistema_siglas'];
    $maxMb = min((int) parametro($db, 'APH_ESCANEO_MAX_MB', 10), docLimiteSubidaMb());
    $id = invId(prop($p, 'atencion_id'), 'la hoja') ?? 0;
    $accion = prop($p, 'accion');
    $texto = aphValor(prop($p, 'texto'), ['L', 'el texto']);
    $db->beginTransaction();
    invFilas($db, 'SELECT 1 FROM aph.tb_atenciones WHERE atencion_id = :id FOR UPDATE', [':id' => $id]);
    $a = aphObtener($db, $id);
    if (!$a || (!$supervisa && (int) $a['fk_usuario_id'] !== $usuario)) {
        $db->cancelTransaction();
        jsonResponse(['error' => 'Hoja no encontrada', 'msg' => 'La hoja no existe o la transcribe otra persona'], 404);
    }
    $extra = [];
    if (in_array($accion, ['SUBIR', 'CERRAR'], true) && $a['atencion_estado'] !== 'BORRADOR') {
        throw new ValidacionException('La hoja ya está ' . mb_strtolower($a['atencion_estado']));
    }
    if (!$supervisa && ($accion === 'NOTA' || ($accion === 'ANULAR' && $a['atencion_estado'] !== 'BORRADOR'))) {
        throw new ValidacionException('Solo la supervisión puede aclarar o anular una hoja cerrada');
    }
    switch ($accion) {
        case 'SUBIR':
            $archivo = $_FILES['archivo'] ?? null;
            docValidarPdf($archivo, $maxMb);
            $ruta = docGuardar($archivo['tmp_name'], 'atenciones', docNombre('atenciones', [$a['parte_numero'], 'P' . $a['atencion_orden']]), $a['atencion_archivo']);
            invEjecutar($db, 'UPDATE aph.tb_atenciones SET atencion_archivo = :r, atencion_archivo_fecha = now() WHERE atencion_id = :id', [':r' => $ruta, ':id' => $id]);
            [$msg, $registro] = ['Hoja firmada guardada', 'ESCANEADO'];
            break;
        case 'CERRAR':
            $r = aphCerrar($db, $a, $usuario, $siglas);
            $extra = ['inventario' => $r];
            [$msg, $registro] = [trim('Hoja cerrada. ' . $r['msg']), 'CIERRE'];
            break;
        case 'DESCONTAR':
            if ($a['atencion_estado'] !== 'CERRADA' || ($a['fk_documento_inventario_id'] && $a['inventario_estado'] !== 'ANULADO')) {
                throw new ValidacionException('El consumo de esta hoja ya está registrado en Inventario' . ($a['inventario_codigo'] ? " ({$a['inventario_codigo']}: {$a['inventario_estado']})" : ''));
            }
            $r = aphDescontar($db, $a, $usuario, $siglas);
            $extra = ['inventario' => $r];
            [$msg, $registro] = [$r['msg'] ?: 'La hoja no tiene insumos del catálogo', 'DESCUENTO DE INVENTARIO'];
            break;
        case 'NOTA':
            if ($a['atencion_estado'] !== 'CERRADA') {
                throw new ValidacionException('Las notas aclaran hojas cerradas; un borrador se corrige directamente');
            }
            aphInsertar($db, 'tb_atencion_notas', ['fk_atencion_id' => $id, 'fk_usuario_id' => $usuario, 'nota_texto' => $texto ?? throw new ValidacionException('Escriba la aclaración')]);
            [$msg, $registro] = ['Nota agregada', 'NOTA'];
            break;
        case 'ANULAR':
            aphAnular($db, $a, $usuario, $texto ?? throw new ValidacionException('Indique el motivo de la anulación'));
            [$msg, $registro] = ['Hoja anulada', 'ANULACIÓN'];
            break;
        default:
            throw new ValidacionException('Acción desconocida');
    }
    aphAcceso($db, $id, $usuario, $registro);
    $db->endTransaction();
    jsonResponse(['msg' => $msg, 'id' => $id] + $extra);
} catch (Throwable $e) {
    $db?->cancelTransaction();
    apiError($e, 'Error al procesar la hoja 002');
}
