<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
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
        $cultivos = $cultivoModel->obtenerTodos();
        echo json_encode(["exito" => true, "cultivos" => $cultivos]);
    } 
    elseif ($method === 'POST') {
        $data = json_decode(file_get_contents("php://input"), true);
        if (empty($data['id_lote']) || empty($data['id_variedad']) || empty($data['codigo'])) {
            http_response_code(400);
            echo json_encode(["exito" => false, "mensaje" => "Lote, Variedad y Código son requeridos"]);
            exit;
        }
        if (!$cultivoModel->loteDisponible($data['id_lote'])) {
            http_response_code(409);
            echo json_encode(["exito" => false, "mensaje" => "El lote seleccionado ya no está disponible"]);
            exit;
        }
        $id = $cultivoModel->crear($data);
        echo json_encode(["exito" => true, "mensaje" => "Cultivo registrado con éxito", "id" => $id]);
    } 
    elseif ($method === 'PUT') {
        $data = json_decode(file_get_contents("php://input"), true);
        if (empty($data['id_cultivo'])) {
            http_response_code(400);
            echo json_encode(["exito" => false, "mensaje" => "ID es requerido"]);
            exit;
        }
        $cultivoModel->editar($data['id_cultivo'], $data);
        echo json_encode(["exito" => true, "mensaje" => "Cultivo actualizado correctamente"]);
    } 
    elseif ($method === 'DELETE') {
        $id = isset($_GET['id']) ? $_GET['id'] : null;
        if (!$id) {
            $data = json_decode(file_get_contents("php://input"), true);
            $id = $data['id_cultivo'] ?? null;
        }
        if ($id) {
            $cultivoModel->eliminar($id);
            echo json_encode(["exito" => true, "mensaje" => "Cultivo eliminado correctamente (Lote liberado)"]);
        } else {
            http_response_code(400);
            echo json_encode(["exito" => false, "mensaje" => "ID es requerido"]);
        }
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["exito" => false, "mensaje" => "Error interno: " . $e->getMessage()]);
}
?>
