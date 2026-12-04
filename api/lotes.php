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
require_once $rootPath . '/models/Lote.php';

try {
    $database = new Database();
    $db = $database->conectar();
    $loteModel = new Lote($db);
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        $lotes = $loteModel->obtenerTodos();
        echo json_encode(["exito" => true, "lotes" => $lotes]);
    } 
    elseif ($method === 'POST') {
        $data = json_decode(file_get_contents("php://input"), true);
        if (empty($data['identificador']) || empty($data['nombre'])) {
            http_response_code(400);
            echo json_encode(["exito" => false, "mensaje" => "Identificador y Nombre son requeridos"]);
            exit;
        }
        if ($loteModel->existeIdentificador($data['identificador'])) {
            http_response_code(409);
            echo json_encode(["exito" => false, "mensaje" => "El identificador ya existe"]);
            exit;
        }
        $id = $loteModel->crear($data);
        echo json_encode(["exito" => true, "mensaje" => "Lote creado", "id" => $id]);
    } 
    elseif ($method === 'PUT') {
        $data = json_decode(file_get_contents("php://input"), true);
        if (empty($data['id_lote'])) {
            http_response_code(400);
            echo json_encode(["exito" => false, "mensaje" => "ID es requerido"]);
            exit;
        }
        if ($loteModel->existeIdentificador($data['identificador'], $data['id_lote'])) {
            http_response_code(409);
            echo json_encode(["exito" => false, "mensaje" => "El identificador ya existe"]);
            exit;
        }
        $loteModel->editar($data['id_lote'], $data);
        echo json_encode(["exito" => true, "mensaje" => "Lote actualizado"]);
    } 
    elseif ($method === 'DELETE') {
        $id = isset($_GET['id']) ? $_GET['id'] : null;
        if (!$id) {
            $data = json_decode(file_get_contents("php://input"), true);
            $id = $data['id_lote'] ?? null;
        }
        if ($id) {
            $loteModel->eliminar($id);
            echo json_encode(["exito" => true, "mensaje" => "Lote eliminado"]);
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
