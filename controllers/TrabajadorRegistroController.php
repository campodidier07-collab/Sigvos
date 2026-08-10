<?php
/**
 * TrabajadorRegistroController.php — DP-14
 * Permite al trabajador registrar sus propias labores de campo.
 * La actividad se inserta directamente como 'completada'.
 */
$rootPath = dirname(__DIR__);
require_once $rootPath . '/config/session.php';

// Solo trabajadores (rol 2)
if (!isset($_SESSION['id_usuario']) || (int)($_SESSION['id_rol'] ?? 0) !== 2) {
    header('Location: ../views/auth/login.php');
    exit;
}

require_once $rootPath . '/config/database.php';

$db         = (new Database())->conectar();
$id_usuario = (int)$_SESSION['id_usuario'];

$id_cultivo  = (int)($_POST['id_cultivo']      ?? 0);
$id_tipo     = (int)($_POST['id_tipo_actividad'] ?? 0);
$descripcion = trim($_POST['descripcion']       ?? '');
$fecha       = trim($_POST['fecha']             ?? date('Y-m-d'));

// DP-14 C1: Validar campos obligatorios
if (!$id_cultivo || !$id_tipo || empty($descripcion)) {
    $_SESSION['toast'] = ['text' => 'Completa todos los campos obligatorios.', 'type' => 'error'];
    header('Location: ../views/dashboards/trabajador.php#actividades');
    exit;
}

// DP-14 C3: Descripción mínima de 10 caracteres
if (mb_strlen($descripcion) < 10) {
    $_SESSION['toast'] = ['text' => 'La descripción debe tener al menos 10 caracteres.', 'type' => 'error'];
    header('Location: ../views/dashboards/trabajador.php#actividades');
    exit;
}

// DP-14 C4: Fecha no puede ser futura
if ($fecha > date('Y-m-d')) {
    $_SESSION['toast'] = ['text' => 'La fecha no puede ser futura para una labor ya realizada.', 'type' => 'error'];
    header('Location: ../views/dashboards/trabajador.php#actividades');
    exit;
}

// Validar que el cultivo pertenezca a los lotes asignados al trabajador
$chk = $db->prepare(
    "SELECT c.id_cultivo FROM cultivos c
     JOIN usuarios_lotes ul ON c.id_lote = ul.id_lote
     WHERE c.id_cultivo = :c AND ul.id_usuario = :u AND ul.activo = 1
     AND c.estado NOT IN ('cosechado','inactivo') LIMIT 1"
);
$chk->execute([':c' => $id_cultivo, ':u' => $id_usuario]);

if (!$chk->fetch()) {
    $_SESSION['toast'] = ['text' => 'No tienes permiso para registrar en ese cultivo o ya fue cosechado.', 'type' => 'error'];
    header('Location: ../views/dashboards/trabajador.php#actividades');
    exit;
}

// Validar que el tipo de actividad exista
$chkTipo = $db->prepare("SELECT id_tipo_actividad FROM tipos_actividad WHERE id_tipo_actividad = :t LIMIT 1");
$chkTipo->execute([':t' => $id_tipo]);
if (!$chkTipo->fetch()) {
    $_SESSION['toast'] = ['text' => 'Tipo de actividad inválido.', 'type' => 'error'];
    header('Location: ../views/dashboards/trabajador.php#actividades');
    exit;
}

// DP-14 C2: Insertar actividad como 'completada'
$stmt = $db->prepare(
    "INSERT INTO actividades
        (id_cultivo, id_tipo_actividad, id_creado_por, id_asignado_a,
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

$_SESSION['toast'] = ['text' => '✅ Labor registrada exitosamente como completada.', 'type' => 'success'];
header('Location: ../views/dashboards/trabajador.php#actividades');
exit;
