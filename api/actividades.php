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
require_once $rootPath . '/models/Actividad.php';

try {
    $database = new Database();
    $db = $database->conectar();
    $actividadModel = new Actividad($db);
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        if (isset($_GET['id_usuario'])) {
            $actividades = $actividadModel->obtenerPorTrabajador((int)$_GET['id_usuario']);
        } else {
            $actividades = $actividadModel->obtenerTodas();
        }
        echo json_encode(["exito" => true, "actividades" => $actividades]);
    } 
    elseif ($method === 'POST') {
        $data = json_decode(file_get_contents("php://input"), true);
        if (empty($data['id_cultivo']) || empty($data['id_tipo_actividad']) || empty($data['descripcion'])) {
            http_response_code(400);
            echo json_encode(["exito" => false, "mensaje" => "Cultivo, Tipo y Descripción son obligatorios"]);
            exit;
        }
        $id = $actividadModel->crear($data);
        echo json_encode(["exito" => true, "mensaje" => "Actividad asignada con éxito", "id" => $id]);
    } 
    elseif ($method === 'PUT') {
        $data = json_decode(file_get_contents("php://input"), true);
        if (empty($data['id_actividad'])) {
            http_response_code(400);
            echo json_encode(["exito" => false, "mensaje" => "ID es requerido"]);
            exit;
        }
        
        // Si solo envían el estado (para el swipe to complete)
        if (count($data) == 2 && isset($data['estado'])) {
            $actActual = $actividadModel->obtenerPorId($data['id_actividad']);
            $actActual['estado'] = $data['estado'];
            $actividadModel->editar($data['id_actividad'], $actActual);
        } else {
            // Edición completa
            $actividadModel->editar($data['id_actividad'], $data);
        }
        
        echo json_encode(["exito" => true, "mensaje" => "Actividad actualizada"]);
    } 
    elseif ($method === 'DELETE') {
        $id = isset($_GET['id']) ? $_GET['id'] : null;
        if (!$id) {
            $data = json_decode(file_get_contents("php://input"), true);
            $id = $data['id_actividad'] ?? null;
        }
        if ($id) {
            $actividadModel->eliminar($id);
            echo json_encode(["exito" => true, "mensaje" => "Actividad eliminada"]);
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
