<?php
// Permitir solicitudes CORS para Flutter
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With');

$rootPath = dirname(__DIR__);
require_once $rootPath . '/config/database.php';
require_once $rootPath . '/models/Usuario.php';

try {
    $database = new Database();
    $db = $database->conectar();
    
    // Instanciamos el modelo de Usuario
    $usuarioModel = new Usuario($db);
    
    // Leer los datos JSON que envía Flutter
    $data = json_decode(file_get_contents("php://input"));

    // Validar datos básicos
    if (empty($data->nombre) || empty($data->correo) || empty($data->contrasena) || empty($data->telefono)) {
        http_response_code(400);
        echo json_encode(["exito" => false, "mensaje" => "Faltan datos obligatorios"]);
        exit;
    }

    $correo = trim($data->correo);
    
    // Validar si el correo ya existe
    if ($usuarioModel->existeCorreo($correo)) {
        http_response_code(409); // Conflict
        echo json_encode(["exito" => false, "mensaje" => "Ya existe una cuenta con ese correo."]);
        exit;
    }

    // Preparar el array de datos tal como lo espera el modelo
    // NOTA: 'id_rol' = 1 (Admin) o 2 (Trabajador), dependiendo de lo que elija en Flutter
    $datos = [
        'id_rol' => isset($data->id_rol) ? (int)$data->id_rol : 2, 
        'nombre' => trim($data->nombre),
        'correo' => $correo,
        'telefono' => trim($data->telefono),
        'contrasena_hash' => password_hash(trim($data->contrasena), PASSWORD_BCRYPT),
    ];

    // Registrar en BD
    $resultado = $usuarioModel->registrar($datos);

    if ($resultado === true) {
        http_response_code(201); // Created
        echo json_encode(["exito" => true, "mensaje" => "Usuario registrado correctamente"]);
    } else {
        http_response_code(500);
        echo json_encode(["exito" => false, "mensaje" => "Error interno: " . $resultado]);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "exito" => false,
        "mensaje" => "Error al registrar usuario: " . $e->getMessage()
    ]);
}
?>
