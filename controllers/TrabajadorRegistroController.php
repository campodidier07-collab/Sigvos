<?php
session_start();
if (!isset($_SESSION['id_usuario']) || (int)$_SESSION['id_rol'] !== 2) {
    header('Location: ../views/auth/login.php'); exit;
}

$rootPath = dirname(__DIR__);
require_once $rootPath . '/config/database.php';

$db = (new Database())->conectar();
$id_usuario = (int)$_SESSION['id_usuario'];

$id_cultivo    = (int)($_POST['id_cultivo'] ?? 0);
$id_tipo       = (int)($_POST['id_tipo_actividad'] ?? 0);
$descripcion   = trim($_POST['descripcion'] ?? '');
$fecha         = trim($_POST['fecha'] ?? date('Y-m-d'));

// Validar descripción mínima
if (mb_strlen($descripcion) < 10) {
    $_SESSION['toast'] = ['text' => 'La descripción debe tener al menos 10 caracteres.', 'type' => 'error'];
    header('Location: ../views/dashboards/trabajador.php#actividades'); exit;
}

// Validar que el cultivo pertenece a sus lotes
$chk = $db->prepare(
    "SELECT c.id_cultivo FROM cultivos c 
     JOIN usuarios_lotes ul ON c.id_lote = ul.id_lote
     WHERE c.id_cultivo = :c AND ul.id_usuario = :u AND ul.activo = 1 
     AND c.estado != 'cosechado' LIMIT 1"
);
$chk->execute([':c' => $id_cultivo, ':u' => $id_usuario]);
if (!$chk->fetch()) {
    $_SESSION['toast'] = ['text' => 'No tienes permiso o el cultivo ya fue cosechado.', 'type' => 'error'];
    header('Location: ../views/dashboards/trabajador.php#actividades'); exit;
}

// Validar fecha no futura
if ($fecha > date('Y-m-d')) {
    $_SESSION['toast'] = ['text' => 'La fecha no puede ser futura para una labor ya realizada.', 'type' => 'error'];
    header('Location: ../views/dashboards/trabajador.php#actividades'); exit;
}

// Si no se proporcionó fecha, asignar hoy automáticamente
if (empty($fecha)) $fecha = date('Y-m-d');

// Insertar actividad como "completada" directamente
$stmt = $db->prepare(
    "INSERT INTO actividades (id_cultivo, id_tipo_actividad, id_creado_por, id_asignado_a, 
     estado, fecha_programada, descripcion, creado_en, actualizado_en)
     VALUES (:cultivo, :tipo, :creador, :creador2, 'completada', :fecha, :desc, NOW(), NOW())"
);
$stmt->execute([
    ':cultivo'  => $id_cultivo,
    ':tipo'     => $id_tipo,
    ':creador'  => $id_usuario,
    ':creador2' => $id_usuario,
    ':fecha'    => $fecha,
    ':desc'     => $descripcion,
]);

$_SESSION['toast'] = ['text' => 'Labor registrada exitosamente.', 'type' => 'success'];
header('Location: ../views/dashboards/trabajador.php#actividades');
