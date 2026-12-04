<?php
// Permitir solicitudes desde cualquier origen (CORS) - Útil para desarrollo con Flutter
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json'); // Esto le dice a Flutter que la respuesta es JSON
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With');

$rootPath = dirname(__DIR__);
require_once $rootPath . '/config/database.php';
require_once $rootPath . '/models/Usuario.php';

// 1. Obtener la conexión a la Base de Datos usando tu clase actual
$database = new Database();
$db = $database->conectar();
$usuarioModel = new Usuario($db);

// 2. Leer los datos que enviará Flutter (en formato JSON)
$data = json_decode(file_get_contents("php://input"));

// Validar que sí llegaron los datos
if (!isset($data->correo) || !isset($data->contrasena)) {
    http_response_code(400); // Bad Request
    echo json_encode(["exito" => false, "mensaje" => "Faltan datos (correo o contraseña)"]);
    exit;
}

$correo = trim($data->correo);
$contrasena = trim($data->contrasena);

// 3. Usamos tu modelo actual (Usuario.php) para buscar en la BD
$user = $usuarioModel->obtenerPorCorreoSinFiltro($correo);

if ($user) {
    // Verificar que la cuenta esté activa
    if (!(int)$user['activo']) {
        http_response_code(401);
        echo json_encode(["exito" => false, "mensaje" => "Tu cuenta está desactivada. Contacta al administrador."]);
        exit;
    }

    // Verificar la contraseña (igual que en tu UsuarioController.php)
    if (password_verify($contrasena, $user['contrasena_hash'])) {
        
        // Todo salió bien, devolvemos los datos del usuario a Flutter
        http_response_code(200); 
        echo json_encode([
            "exito" => true,
            "mensaje" => "Login exitoso",
            "usuario" => [
                "id_usuario" => $user['id_usuario'],
                "nombre" => $user['nombre'],
                "correo" => $user['correo'],
                "id_rol" => $user['id_rol'],
                "rol" => $user['nombre_rol']
            ]
        ]);
        exit;
    }
}

// Si llega aquí, es porque el correo no existe o la clave es incorrecta
http_response_code(401); // Unauthorized
echo json_encode(["exito" => false, "mensaje" => "Credenciales incorrectas"]);
?>
