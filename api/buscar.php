<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET');

$rootPath = dirname(__DIR__);
require_once $rootPath . '/config/database.php';

try {
    $db = (new Database())->conectar();
    
    $termino = trim($_GET['q'] ?? '');
    if (empty($termino)) {
        echo json_encode(["exito" => true, "resultados" => []]);
        exit;
    }

    $termino = "%{$termino}%";
    $resultados = [];

    // Buscar en Lotes
    $stmtLotes = $db->prepare("SELECT id_lote as id, nombre as titulo, 'Lote' as tipo FROM lotes WHERE nombre LIKE :t OR identificador LIKE :t");
    $stmtLotes->execute([':t' => $termino]);
    $lotes = $stmtLotes->fetchAll(PDO::FETCH_ASSOC);
    $resultados = array_merge($resultados, $lotes);

    // Buscar en Cultivos
    $stmtCultivos = $db->prepare("SELECT id_cultivo as id, codigo as titulo, 'Cultivo' as tipo FROM cultivos WHERE codigo LIKE :t OR observaciones LIKE :t");
    $stmtCultivos->execute([':t' => $termino]);
    $cultivos = $stmtCultivos->fetchAll(PDO::FETCH_ASSOC);
    $resultados = array_merge($resultados, $cultivos);

    // Buscar en Actividades
    $stmtAct = $db->prepare("SELECT id_actividad as id, descripcion as titulo, 'Actividad' as tipo FROM actividades WHERE descripcion LIKE :t");
    $stmtAct->execute([':t' => $termino]);
    $actividades = $stmtAct->fetchAll(PDO::FETCH_ASSOC);
    $resultados = array_merge($resultados, $actividades);

    echo json_encode(["exito" => true, "resultados" => $resultados]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["exito" => false, "mensaje" => "Error interno: " . $e->getMessage()]);
}
?>
