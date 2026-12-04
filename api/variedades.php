<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET');

$rootPath = dirname(__DIR__);
require_once $rootPath . '/config/database.php';
require_once $rootPath . '/models/Cultivo.php';

try {
    $database = new Database();
    $db = $database->conectar();
    $cultivoModel = new Cultivo($db);
    
    $variedades = $cultivoModel->obtenerVariedades();
    $lotesDisponibles = $cultivoModel->obtenerLotesDisponibles();
    
    echo json_encode([
        "exito" => true, 
        "variedades" => $variedades,
        "lotes" => $lotesDisponibles
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["exito" => false, "mensaje" => "Error: " . $e->getMessage()]);
}
?>
