<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET, POST');

$rootPath = dirname(__DIR__);
require_once $rootPath . '/config/database.php';
require_once $rootPath . '/models/Notificacion.php';

try {
    $database = new Database();
    $db = $database->conectar();
    $notifModel = new Notificacion($db);
    
    $method = $_SERVER['REQUEST_METHOD'];
    $id_usuario = (int)($_GET['id_usuario'] ?? $_POST['id_usuario'] ?? 0);

    if (!$id_usuario) {
        http_response_code(400);
        echo json_encode(["exito" => false, "mensaje" => "ID de usuario requerido"]);
        exit;
    }

    if ($method === 'GET') {
        // Obtener no leídas
        $noLeidas = $notifModel->obtenerNoLeidas($id_usuario);
        echo json_encode(["exito" => true, "notificaciones" => $noLeidas]);
    } 
    elseif ($method === 'POST') {
        // Marcar todas como leídas
        $notifModel->marcarLeidas($id_usuario);
        echo json_encode(["exito" => true, "mensaje" => "Notificaciones leídas"]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["exito" => false, "mensaje" => "Error interno: " . $e->getMessage()]);
}
?>
