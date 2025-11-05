<?php
require_once dirname(__DIR__) . '/bootstrap.php';

use App\Config\Database;

session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acceso denegado.']);
    exit;
}

$database = new Database();
$db = $database->getConnection();

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'get-settings':
            $stmt = $db->query("SELECT * FROM configuraciones WHERE id = 1");
            $settings = $stmt->fetch(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'settings' => $settings]);
            break;

        case 'update-settings':
            $global_quota_mb = $_POST['global_quota_mb'];
            $banned_extensions = $_POST['banned_extensions'];
            
            $stmt = $db->prepare("UPDATE configuraciones SET global_quota_mb = :quota, banned_file_types = :ext WHERE id = 1");
            $stmt->bindParam(':quota', $global_quota_mb);
            $stmt->bindParam(':ext', $banned_extensions);
            $stmt->execute();
            
            echo json_encode(['success' => true, 'message' => 'Configuración actualizada.']);
            break;

        case 'get-users':
            $stmt = $db->query("SELECT u.id, u.username, u.role, u.group_id, u.quota_mb, g.name as group_name 
                               FROM usuarios u 
                               LEFT JOIN grupos g ON u.group_id = g.id 
                               ORDER BY u.username");
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'users' => $users]);
            break;
            
        case 'update-user':
            $user_id = $_POST['user_id'];
            $group_id = empty($_POST['group_id']) ? null : $_POST['group_id'];
            $quota_mb = empty($_POST['quota_mb']) ? null : $_POST['quota_mb'];

            $stmt = $db->prepare("UPDATE usuarios SET group_id = :group_id, quota_mb = :quota_mb WHERE id = :user_id");
            $stmt->bindParam(':group_id', $group_id);
            $stmt->bindParam(':quota_mb', $quota_mb);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            
            echo json_encode(['success' => true, 'message' => 'Usuario actualizado.']);
            break;

        case 'get-groups':
            $stmt = $db->query("SELECT id, COALESCE(name, '') AS name, quota_mb FROM grupos ORDER BY name");
            if ($stmt === false) {
                throw new Exception('Error executing query for grupos: ' . implode(' ', $db->errorInfo()));
            }
            $groups = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'groups' => $groups]);
            break;

        case 'add-group':
            $name = $_POST['group_name'] ?? null;
            $quota_mb = !empty($_POST['group_quota_mb']) ? (int)$_POST['group_quota_mb'] : null;

            $stmt = $db->prepare("INSERT INTO grupos (name, quota_mb) VALUES (:name, :quota_mb)");
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':quota_mb', $quota_mb);
            $stmt->execute();
            
            echo json_encode(['success' => true, 'message' => 'Grupo creado.']);
            break;

        case 'delete-group':
            $group_id = $_POST['group_id'];
            $stmt_update = $db->prepare("UPDATE usuarios SET group_id = NULL WHERE group_id = :group_id");
            $stmt_update->bindParam(':group_id', $group_id);
            $stmt_update->execute();

            $stmt_delete = $db->prepare("DELETE FROM grupos WHERE id = :group_id");
            $stmt_delete->bindParam(':group_id', $group_id);
            $stmt_delete->execute();
            
            echo json_encode(['success' => true, 'message' => 'Grupo eliminado.']);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Acción no válida.']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error del servidor: ' . $e->getMessage()]);
}