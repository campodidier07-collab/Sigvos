<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$rootPath = dirname(__DIR__);
require_once $rootPath . '/config/database.php';
require_once $rootPath . '/models/Usuario.php';

try {
    $db = (new Database())->conectar();
    $usuarioModel = new Usuario($db);
    
    $data = json_decode(file_get_contents("php://input"), true);
    
    $id = (int)($data['id_usuario'] ?? 0);
    $nombre = trim($data['nombre'] ?? '');
    $email = trim($data['email'] ?? '');
    $telefono = trim($data['telefono'] ?? '');
    $passwordActual = trim($data['password_actual'] ?? '');
    $nuevaPassword = trim($data['nueva_password'] ?? '');

    if (!$id || !$nombre || !$email) {
        http_response_code(400);
        echo json_encode(["exito" => false, "mensaje" => "ID, nombre y email son obligatorios."]);
        exit;
    }

    $usuario = $usuarioModel->obtenerPorId($id);
    if (!$usuario) {
        http_response_code(404);
        echo json_encode(["exito" => false, "mensaje" => "Usuario no encontrado."]);
        exit;
    }

    // Si intenta cambiar clave, verificar la actual
    if (!empty($nuevaPassword)) {
        if (!password_verify($passwordActual, $usuario['contrasena_hash'])) {
            http_response_code(401);
            echo json_encode(["exito" => false, "mensaje" => "La contraseña actual es incorrecta."]);
            exit;
        }
    }

    $updateData = [
        'nombre' => $nombre,
        'correo' => $email,
        'telefono' => $telefono,
        'contrasena_hash' => !empty($nuevaPassword) ? password_hash($nuevaPassword, PASSWORD_DEFAULT) : $usuario['contrasena_hash']
    ];

    $usuarioModel->editar($id, $updateData);

    echo json_encode(["exito" => true, "mensaje" => "Perfil actualizado correctamente."]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["exito" => false, "mensaje" => "Error: " . $e->getMessage()]);
}
?>
