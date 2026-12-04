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

try {
    $db = (new Database())->conectar();
    
    // Como es multipart/form-data, leemos $_POST y $_FILES
    $id_usuario = (int)($_POST['id_usuario'] ?? 0);
    $tipo = $_POST['tipo'] ?? ''; // 'cultivo' o 'actividad'
    $id_referencia = (int)($_POST['id_referencia'] ?? 0);
    $descripcion = trim($_POST['descripcion'] ?? '');
    
    if (!$id_usuario || !$id_referencia || empty($_FILES['foto']['name'])) {
        http_response_code(400);
        echo json_encode(["exito" => false, "mensaje" => "Faltan datos o archivo de foto."]);
        exit;
    }

    $uploadDir = $rootPath . '/public/storage/fotos/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $file = $_FILES['foto'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $extValidas = ['jpg', 'jpeg', 'png', 'webp'];
    $tamanoMax = 5 * 1024 * 1024; // 5MB

    if (!in_array($ext, $extValidas)) {
        http_response_code(400);
        echo json_encode(["exito" => false, "mensaje" => "Formato no válido. Solo JPG/PNG/WEBP."]);
        exit;
    }
    
    if ($file['size'] > $tamanoMax) {
        http_response_code(400);
        echo json_encode(["exito" => false, "mensaje" => "El archivo excede los 5MB."]);
        exit;
    }

    $nombreFoto = 'api_foto_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $uploadDir . $nombreFoto)) {
        http_response_code(500);
        echo json_encode(["exito" => false, "mensaje" => "Error al guardar el archivo."]);
        exit;
    }

    $rutaRelativa = 'public/storage/fotos/' . $nombreFoto;

    if ($tipo === 'cultivo') {
        $db->prepare("INSERT INTO fotos_cultivo (id_cultivo, id_usuario, ruta, descripcion, fecha_captura) VALUES (:id, :u, :r, :d, NOW())")
           ->execute([':id' => $id_referencia, ':u' => $id_usuario, ':r' => $rutaRelativa, ':d' => $descripcion]);
           
        $db->prepare("UPDATE cultivos SET fotografia = :r, actualizado_en = NOW() WHERE id_cultivo = :id")
           ->execute([':r' => $rutaRelativa, ':id' => $id_referencia]);
           
    } elseif ($tipo === 'actividad') {
        $db->prepare("INSERT INTO fotos_actividad (id_actividad, id_usuario, ruta, descripcion, fecha_captura) VALUES (:id, :u, :r, :d, NOW())")
           ->execute([':id' => $id_referencia, ':u' => $id_usuario, ':r' => $rutaRelativa, ':d' => $descripcion]);
           
        $db->prepare("UPDATE actividades SET fotografia = :r, actualizado_en = NOW() WHERE id_actividad = :id")
           ->execute([':r' => $rutaRelativa, ':id' => $id_referencia]);
    } else {
        http_response_code(400);
        echo json_encode(["exito" => false, "mensaje" => "Tipo de foto inválido."]);
        exit;
    }

    echo json_encode(["exito" => true, "mensaje" => "Evidencia subida correctamente."]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["exito" => false, "mensaje" => "Error interno: " . $e->getMessage()]);
}
?>
