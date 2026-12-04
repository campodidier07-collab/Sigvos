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
require_once $rootPath . '/models/Usuario.php';

try {
    $database = new Database();
    $db = $database->conectar();
    $usuarioModel = new Usuario($db);
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        $usuarios = $usuarioModel->obtenerTodos();
        echo json_encode(["exito" => true, "usuarios" => $usuarios]);
    } 
    elseif ($method === 'POST') {
        $data = json_decode(file_get_contents("php://input"), true);
        if (empty($data['email']) || empty($data['password']) || empty($data['nombre'])) {
            http_response_code(400);
            echo json_encode(["exito" => false, "mensaje" => "Nombre, email y contraseña requeridos"]);
            exit;
        }
        $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        $id = $usuarioModel->crear($data);
        echo json_encode(["exito" => true, "mensaje" => "Usuario creado con éxito", "id" => $id]);
    } 
    elseif ($method === 'PUT') {
        $data = json_decode(file_get_contents("php://input"), true);
        if (empty($data['id_usuario'])) {
            http_response_code(400);
            echo json_encode(["exito" => false, "mensaje" => "ID es requerido"]);
            exit;
        }
        
        $usuario = $usuarioModel->obtenerPorId($data['id_usuario']);
        $updateData = [
            'nombre' => $data['nombre'] ?? $usuario['nombre'],
            'email' => $data['email'] ?? $usuario['email'],
            'telefono' => $data['telefono'] ?? $usuario['telefono'],
            'password' => !empty($data['password']) ? password_hash($data['password'], PASSWORD_DEFAULT) : $usuario['password'],
            'id_rol' => $data['id_rol'] ?? $usuario['id_rol'],
            'activo' => $data['activo'] ?? $usuario['activo']
        ];
        
        $usuarioModel->editar($data['id_usuario'], $updateData);
        echo json_encode(["exito" => true, "mensaje" => "Usuario actualizado"]);
    } 
    elseif ($method === 'DELETE') {
        $id = isset($_GET['id']) ? $_GET['id'] : null;
        if ($id) {
            $usuarioModel->eliminar($id);
            echo json_encode(["exito" => true, "mensaje" => "Usuario eliminado"]);
        }
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["exito" => false, "mensaje" => "Error interno: " . $e->getMessage()]);
}
?>
