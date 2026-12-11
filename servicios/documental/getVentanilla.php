<?php
require_once __DIR__ . '/../../classes/auth.php';
$auth = requireAuth();
require_once __DIR__ . '/../../classes/gestionDocumental.php';
// GET ?anio=2026&q=texto -> documentos externos registrados en ventanilla con su ubicación actual (quién lo tiene pendiente).
// Los reservados muestran solo remitente y número de registro. Privilegio: DOC_VENTANILLA.
apiMetodo(['GET']);
try {
    $db = new Database();
    requirePermiso($db, 'DOC_VENTANILLA');
    $anio = (int) ($_GET['anio'] ?? date('Y'));
    $buscar = gdTexto($_GET['q'] ?? null);
    $db->query("SELECT d.documento_id, d.documento_registro_numero, d.documento_estado, d.documento_reservado,
                       CASE WHEN d.documento_reservado THEN 'RESERVADO' ELSE d.documento_asunto END AS documento_asunto,
                       d.documento_remitente, d.documento_remitente_cargo, d.documento_remitente_entidad, d.documento_numero_externo,
                       d.documento_fecha::text AS documento_fecha, to_char(d.documento_fecha_recepcion, 'YYYY-MM-DD HH24:MI') AS documento_fecha_recepcion,
                       d.documento_anexos, d.documento_fojas, d.documento_archivo IS NOT NULL AS tiene_escaneado, t.tipo_nombre,
                       (SELECT string_agg(DISTINCT v.usuario_nombre, '; ') FROM documental.tb_recorrido r
                          JOIN documental.vw_usuarios v ON v.usuario_id = r.fk_usuario_destino
                         WHERE r.fk_documento_id = d.documento_id AND r.recorrido_estado = 'PENDIENTE') AS pendiente_de,
                       cr.usuario_nombre AS registrado_por
                  FROM documental.tb_documentos d
                  LEFT JOIN documental.tb_tipos t ON t.tipo_id = d.fk_tipo_id
                  LEFT JOIN documental.vw_usuarios cr ON cr.usuario_id = d.fk_usuario_crea
                 WHERE d.documento_origen = 'EXTERNO' AND extract(year FROM d.documento_fecha_recepcion) = :a"
        . ($buscar ? " AND (d.documento_registro_numero ILIKE :q OR d.documento_remitente ILIKE :q OR d.documento_remitente_entidad ILIKE :q
                            OR d.documento_numero_externo ILIKE :q OR (NOT d.documento_reservado AND d.documento_asunto ILIKE :q))" : '')
        . ' ORDER BY d.documento_fecha_recepcion DESC, d.documento_id DESC LIMIT 1000');
    $db->bind(':a', $anio);
    if ($buscar) {
        $db->bind(':q', "%$buscar%");
    }
    jsonResponse($db->resultset());
} catch (Throwable $e) {
    apiError($e, 'No se pudo cargar la ventanilla');
}
