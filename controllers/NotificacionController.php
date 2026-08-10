<?php
$rootPath = dirname(__DIR__);
if (!empty($_GET['PHPSESSID']) && session_status() === PHP_SESSION_NONE) {
    session_id(preg_replace('/[^a-zA-Z0-9,-]/', '', $_GET['PHPSESSID']));
}
require_once $rootPath . '/config/session.php';
if (!isset($_SESSION['id_usuario'])) { header('Location: ../views/auth/login.php'); exit; }
require_once $rootPath . '/config/database.php';

$db         = (new Database())->conectar();
$id_usuario = (int)$_SESSION['id_usuario'];
$esAdmin    = (int)$_SESSION['id_rol'] === 1;
$redirect   = $esAdmin ? '../views/dashboards/admin.php' : '../views/dashboards/trabajador.php';
$accion     = $_POST['accion'] ?? $_GET['accion'] ?? '';

switch ($accion) {

    case 'marcar_leida':
        $id = (int)($_GET['id'] ?? 0);
        if ($id) {
            $db->prepare("UPDATE notificaciones SET leida = 1, leida_en = NOW() WHERE id_notificacion = :id AND id_usuario = :u")
               ->execute([':id' => $id, ':u' => $id_usuario]);
        }
        header('Location: ' . $redirect); exit;

    case 'marcar_todas':
        $db->prepare("UPDATE notificaciones SET leida = 1, leida_en = NOW() WHERE id_usuario = :u AND leida = 0")
           ->execute([':u' => $id_usuario]);
        $_SESSION['toast'] = ['text' => 'Todas las notificaciones marcadas como leídas.', 'type' => 'success'];
        header('Location: ' . $redirect); exit;

    case 'sincronizar':
        $isAjax = isset($_GET['ajax']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest');
        try {
            $db->beginTransaction();
            
            // Simular conflicto o error de sync
            if (isset($_GET['fail']) && $_GET['fail'] === '1') {
                throw new Exception("Error de red: no se pudo establecer conexión con el servidor central.");
            }
            $db->query("SELECT 1");
            
            $db->commit();
            
            $stmt = $db->prepare(
                "INSERT INTO sincronizaciones (id_usuario, dispositivo, tipo, estado, registros_subidos, registros_descargados, iniciada_en, finalizada_en)
                 VALUES (:u, 'Web', 'manual', 'completada', 0, 0, NOW(), NOW())"
            );
            $stmt->execute([':u' => $id_usuario]);
            
            $msg = 'Sincronización completada correctamente.';
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => true, 'mensaje' => $msg, 'fecha' => date('d/m/Y H:i')]);
                exit;
            }
            $_SESSION['toast'] = ['text' => $msg, 'type' => 'success'];
            $_SESSION['ultima_sync'] = date('Y-m-d H:i:s');
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            
            $stmt = $db->prepare(
                "INSERT INTO sincronizaciones (id_usuario, dispositivo, tipo, estado, registros_subidos, registros_descargados, iniciada_en, finalizada_en, mensaje_error)
                 VALUES (:u, 'Web', 'manual', 'fallida', 0, 0, NOW(), NOW(), :err)"
            );
            $stmt->execute([':u' => $id_usuario, ':err' => $e->getMessage()]);
            
            $errMsg = 'Error en la sincronización: ' . $e->getMessage() . '. Puedes reintentar.';
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(500);
                echo json_encode(['ok' => false, 'error' => $errMsg]);
                exit;
            }
            $_SESSION['toast'] = ['text' => $errMsg, 'type' => 'error'];
        }
        header('Location: ' . $redirect); exit;

    default:
        header('Location: ' . $redirect); exit;
}
?>
