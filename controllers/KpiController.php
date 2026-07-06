<?php
/**
 * KpiController.php — DP-3 C3
 * Endpoint AJAX que retorna los KPIs del dashboard admin en JSON.
 * Se consume via setInterval cada 30 segundos para auto-refresh sin recargar.
 */

require_once dirname(__DIR__) . '/config/session.php';

// Solo admins autenticados (id_rol = 1)
if (!isset($_SESSION['id_usuario']) || (int)($_SESSION['id_rol'] ?? 0) !== 1) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

require_once dirname(__DIR__) . '/config/database.php';

try {
    $db = (new Database())->conectar();

    $cultivos_activos     = $db->query("SELECT COUNT(*) FROM cultivos WHERE activo_en_lote IS NOT NULL")->fetchColumn();
    $act_pendientes       = $db->query("SELECT COUNT(*) FROM actividades WHERE estado = 'pendiente'")->fetchColumn();
    $cosechas_mes         = $db->query("SELECT COUNT(*) FROM cultivos WHERE estado = 'cosechado' AND MONTH(fecha_cosecha_real) = MONTH(CURDATE()) AND YEAR(fecha_cosecha_real) = YEAR(CURDATE())")->fetchColumn();
    $productores_activos  = $db->query("SELECT COUNT(*) FROM usuarios WHERE id_rol = 2 AND activo = 1")->fetchColumn();
    $total_productores    = $db->query("SELECT COUNT(*) FROM usuarios WHERE id_rol = 2")->fetchColumn();

    header('Content-Type: appl
    ication/json; charset=utf-8');
    echo json_encode([
        'ok'                   => true,
        'cultivos_activos'     => (int)$cultivos_activos,
        'act_pendientes'       => (int)$act_pendientes,
        'cosechas_mes'         => (int)$cosechas_mes,
        'productores_activos'  => (int)$productores_activos,
        'total_productores'    => (int)$total_productores,
    ]);
} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['ok' => false, 'error' => 'Error al consultar KPIs']);
}
