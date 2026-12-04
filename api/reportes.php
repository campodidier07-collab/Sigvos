<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET');

$rootPath = dirname(__DIR__);
require_once $rootPath . '/config/database.php';

try {
    $db = (new Database())->conectar();
    
    // Usaremos un período por defecto: desde inicio de año hasta hoy
    $desde = $_GET['desde'] ?? date('Y-01-01');
    $hasta = $_GET['hasta'] ?? date('Y-m-d');
    
    $stmt = $db->prepare(
        "SELECT
            (SELECT COUNT(*) FROM cultivos WHERE estado NOT IN ('cosechado', 'cancelado')) AS cultivos_activos,
            (SELECT COUNT(*) FROM cultivos WHERE estado='cosechado'
                AND fecha_cosecha_real BETWEEN :d1 AND :h1) AS cosechas_periodo,
            (SELECT COALESCE(SUM(cantidad_cosechada_kg),0) FROM cultivos WHERE estado='cosechado'
                AND fecha_cosecha_real BETWEEN :d2 AND :h2) AS kg_total,
            (SELECT COUNT(*) FROM actividades WHERE estado='completada'
                AND fecha_programada BETWEEN :d3 AND :h3) AS actividades_completadas,
            (SELECT COUNT(*) FROM actividades WHERE estado='pendiente') AS actividades_pendientes,
            (SELECT COUNT(*) FROM cultivos WHERE fecha_cosecha_estimada BETWEEN CURDATE()
                AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) AND estado NOT IN ('cosechado', 'cancelado')) AS cosechas_proximas,
            (SELECT COUNT(*) FROM lotes WHERE activo=1) AS total_lotes"
    );
    $stmt->execute([':d1'=>$desde,':h1'=>$hasta,':d2'=>$desde,':h2'=>$hasta,':d3'=>$desde,':h3'=>$hasta]);
    $metricas = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode(["exito" => true, "metricas" => $metricas, "desde" => $desde, "hasta" => $hasta]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["exito" => false, "mensaje" => "Error: " . $e->getMessage()]);
}
?>
