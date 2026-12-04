<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$rootPath = dirname(__DIR__);
require_once $rootPath . '/config/database.php';
require_once $rootPath . '/models/Cultivo.php';

try {
    $database = new Database();
    $db = $database->conectar();
    
    $cultivoModel = new Cultivo($db);
    $method = $_SERVER['REQUEST_METHOD'];
    
    if ($method === 'GET') {
        $cosechas = $cultivoModel->obtenerHistorialCosechas();
        http_response_code(200);
        echo json_encode(["exito" => true, "cosechas" => $cosechas]);
    } 
    elseif ($method === 'POST') {
        $data = json_decode(file_get_contents("php://input"), true);
        if (empty($data['id_cultivo']) || empty($data['fecha_cosecha_real']) || empty($data['cantidad_kg'])) {
            http_response_code(400);
            echo json_encode(["exito" => false, "mensaje" => "Cultivo, fecha y cantidad son requeridos"]);
            exit;
        }
        
        $cultivoModel->registrarCosecha($data['id_cultivo'], $data);
        
        echo json_encode(["exito" => true, "mensaje" => "Cosecha registrada. Lote liberado."]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["exito" => false, "mensaje" => "Error interno: " . $e->getMessage()]);
}
?>
