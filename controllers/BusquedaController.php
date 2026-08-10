<?php
require_once dirname(__DIR__) . '/config/session.php';
if (!isset($_SESSION['id_usuario'])) { http_response_code(403); exit; }
require_once dirname(__DIR__) . '/config/database.php';

$db = (new Database())->conectar();

if (isset($_GET['accion']) && $_GET['accion'] === 'historial') {
    $stmt = $db->prepare("SELECT termino, fecha FROM historial_busquedas WHERE id_usuario = :u ORDER BY fecha DESC LIMIT 5");
    $stmt->execute([':u' => $_SESSION['id_usuario']]);
    echo json_encode(['ok' => true, 'historial' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    exit;
}

$q  = trim($_GET['q'] ?? '');
$tipo   = $_GET['tipo']   ?? 'todos';  // todos, cultivos, lotes, actividades
$estado = $_GET['estado'] ?? '';
$desde  = $_GET['desde']  ?? '';
$hasta  = $_GET['hasta']  ?? '';
$lote   = (int)($_GET['lote'] ?? 0);

header('Content-Type: application/json; charset=utf-8');

if (strlen($q) < 2 && empty($estado) && empty($desde)) {
    echo json_encode(['ok' => true, 'resultados' => [], 'total' => 0]);
    exit;
}

$resultados = [];
$params = [];
$where = [];

// Búsqueda en cultivos
if ($tipo === 'todos' || $tipo === 'cultivos') {
    $sql = "SELECT 'cultivo' AS tipo_resultado, c.codigo AS titulo, 
                   v.nombre AS subtitulo, c.estado, l.identificador AS lote_id, c.id_cultivo as id
            FROM cultivos c
            JOIN variedades v ON c.id_variedad = v.id_variedad
            JOIN lotes l ON c.id_lote = l.id_lote
            WHERE (c.codigo LIKE :q OR v.nombre LIKE :q2)";
    $p = [':q' => "%{$q}%", ':q2' => "%{$q}%"];
    if ($estado) { $sql .= " AND c.estado = :e"; $p[':e'] = $estado; }
    if ($lote)   { $sql .= " AND c.id_lote = :l"; $p[':l'] = $lote; }
    $stmt = $db->prepare($sql . " LIMIT 20");
    $stmt->execute($p);
    $resultados = array_merge($resultados, $stmt->fetchAll(PDO::FETCH_ASSOC));
}

// Búsqueda en actividades
if ($tipo === 'todos' || $tipo === 'actividades') {
    $sql = "SELECT 'actividad' AS tipo_resultado, ta.nombre AS titulo, 
                   a.descripcion AS subtitulo, a.estado, c.codigo AS lote_id, a.id_actividad as id
            FROM actividades a
            JOIN tipos_actividad ta ON a.id_tipo_actividad = ta.id_tipo_actividad
            JOIN cultivos c ON a.id_cultivo = c.id_cultivo
            WHERE (ta.nombre LIKE :q OR a.descripcion LIKE :q2)";
    $p = [':q' => "%{$q}%", ':q2' => "%{$q}%"];
    if ($estado) { $sql .= " AND a.estado = :e"; $p[':e'] = $estado; }
    if ($desde) { $sql .= " AND a.fecha_programada >= :d"; $p[':d'] = $desde; }
    if ($hasta) { $sql .= " AND a.fecha_programada <= :h"; $p[':h'] = $hasta; }
    $stmt = $db->prepare($sql . " LIMIT 20");
    $stmt->execute($p);
    $resultados = array_merge($resultados, $stmt->fetchAll(PDO::FETCH_ASSOC));
}

// Guardar búsqueda en historial
if ($q) {
    $db->prepare("INSERT INTO historial_busquedas (id_usuario, termino, fecha) VALUES (:u, :t, NOW())
                  ON DUPLICATE KEY UPDATE fecha = NOW()")
       ->execute([':u' => $_SESSION['id_usuario'], ':t' => $q]);
}

echo json_encode(['ok' => true, 'resultados' => $resultados, 'total' => count($resultados)]);
