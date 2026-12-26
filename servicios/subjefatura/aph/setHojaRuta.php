<?php
require_once __DIR__ . '/../../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../../classes/hojaRutaAph.php';
require_once __DIR__ . '/../../../classes/partes.php';
// POST -> registra una hoja de ruta APH (nace de un parte: fk_parte_id) con sus vehiculos, pacientes y medicamentos -> { id }
// PUT  -> edita (con aph_hojaruta_id); reemplaza los detalles.
// Cada medicamento indica su paciente con fk_paciente_clave = clave del paciente en la misma petición.
// Privilegio: SBJ_APH_HOJAS.
$metodo = apiMetodo(['POST', 'PUT']);
$p = apiCuerpoJson();
$db = null;
try {
    $usuario = authUsuarioId();
    if ($usuario === null) {
        jsonResponse(['error' => 'No autorizado'], 403);
    }
    $db = new Database();
    requirePermiso($db, 'SBJ_APH_HOJAS');
    $id = null;
    $parteAnterior = null;
    $db->beginTransaction();
    if ($metodo === 'PUT') {
        $id = hrEntero(prop($p, 'aph_hojaruta_id'), 'la hoja') ?? throw new ValidacionException('Indique la hoja de ruta');
        $actual = hrConsulta($db, 'SELECT fk_parte_id FROM subjefatura.tb_aph_hojaruta WHERE aph_hojaruta_id = :id FOR UPDATE', [':id' => $id])[0] ?? null;
        if (!$actual) {
            $db->cancelTransaction();
            jsonResponse(['error' => 'Hoja de ruta no encontrada'], 404);
        }
        $parteAnterior = $actual['fk_parte_id'] !== null ? (int) $actual['fk_parte_id'] : null;
    }
    // Una hoja registrada antes del enlace puede seguir sin parte al editarla; las nuevas siempre lo llevan
    $d = hrValidar($p, $metodo === 'POST' || $parteAnterior !== null);
    $id = hrGuardar($db, $id, $d, $usuario, $parteAnterior);
    if ($d['cab']['fk_parte_id'] !== null) {
        parteHistorialAgregar($db, $d['cab']['fk_parte_id'], $usuario, 'HOJA DE RUTA APH', null, null, $metodo === 'PUT' ? 'Editada' : 'Registrada');
    }
    $db->endTransaction();
    jsonResponse(['msg' => $metodo === 'PUT' ? 'Hoja de ruta actualizada' : 'Hoja de ruta registrada', 'id' => $id], $metodo === 'PUT' ? 200 : 201);
} catch (Throwable $e) {
    $db?->cancelTransaction();
    apiError($e, 'Error al guardar la hoja de ruta');
}
