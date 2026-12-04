<?php
// Permitir solicitudes CORS para Flutter
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With');

$rootPath = dirname(__DIR__);
require_once $rootPath . '/config/database.php';

try {
    $database = new Database();
    $db = $database->conectar();
    
    // Obtenemos los trabajadores (rol 2)
    $sql = "SELECT id_usuario, nombre, correo, telefono, ultimo_acceso 
            FROM usuarios 
            WHERE id_rol = 2 AND activo = 1 
            ORDER BY nombre";
            
    $stmt = $db->query($sql);
    $trabajadores = $stmt->fetchAll(PDO::FETCH_ASSOC);

    http_response_code(200);
    echo json_encode(["exito" => true, "trabajadores" => $trabajadores]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "exito" => false,
        "mensaje" => "Error interno: " . $e->getMessage()
    ]);
}
?>
