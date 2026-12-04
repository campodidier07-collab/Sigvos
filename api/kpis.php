<?php
// Permitir solicitudes CORS para Flutter
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET');

require_once dirname(__DIR__) . '/config/database.php';

try {
    $db = (new Database())->conectar();

    $cultivos_activos     = $db->query("SELECT COUNT(*) FROM cultivos WHERE activo_en_lote IS NOT NULL")->fetchColumn();
    $act_pendientes       = $db->query("SELECT COUNT(*) FROM actividades WHERE estado = 'pendiente'")->fetchColumn();
    $cosechas_mes         = $db->query("SELECT COUNT(*) FROM cultivos WHERE estado = 'cosechado' AND MONTH(fecha_cosecha_real) = MONTH(CURDATE()) AND YEAR(fecha_cosecha_real) = YEAR(CURDATE())")->fetchColumn();
    $productores_activos  = $db->query("SELECT COUNT(*) FROM usuarios WHERE id_rol = 2 AND activo = 1")->fetchColumn();

    http_response_code(200);
    echo json_encode([
        'exito'                => true,
        'cultivos_activos'     => (int)$cultivos_activos,
        'act_pendientes'       => (int)$act_pendientes,
        'cosechas_mes'         => (int)$cosechas_mes,
        'productores_activos'  => (int)$productores_activos,
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['exito' => false, 'mensaje' => 'Error al consultar KPIs']);
}
?>
