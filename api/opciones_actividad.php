<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET');

$rootPath = dirname(__DIR__);
require_once $rootPath . '/config/database.php';
require_once $rootPath . '/models/Actividad.php';

try {
    $database = new Database();
    $db = $database->conectar();
    $actividadModel = new Actividad($db);
    
    echo json_encode([
        "exito" => true, 
        "tipos" => $actividadModel->obtenerTipos(),
        "cultivos" => $actividadModel->obtenerCultivosActivos(),
        "trabajadores" => $actividadModel->obtenerTrabajadores(),
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["exito" => false, "mensaje" => "Error: " . $e->getMessage()]);
}
?>
