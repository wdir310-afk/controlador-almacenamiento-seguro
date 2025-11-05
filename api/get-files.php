<?php
require_once dirname(__DIR__) . '/bootstrap.php';

use App\Config\Database;
use App\Utils\QuotaManager;

session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'No autenticado.']);
    exit;
}

try {
    $database = new Database();
    $db = $database->getConnection();
    $user_id = $_SESSION['user_id'];

    $stmt = $db->prepare("SELECT file_name AS nombre_original, file_size AS tamano_bytes, uploaded_at AS fecha_subida FROM archivos WHERE user_id = ? ORDER BY uploaded_at DESC");
    $stmt->execute([$user_id]);
    $files = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $quotaManager = new QuotaManager($db, $user_id);
    $currentUsage = $quotaManager->getCurrentUsageInBytes();
    $assignedQuota = $quotaManager->getAssignedQuotaInBytes();

    $quotaData = [
        'currentUsage' => $currentUsage,
        'assignedQuota' => $assignedQuota
    ];

    echo json_encode([
        'success' => true,
        'files' => $files,
        'quota' => $quotaData
    ]);
    exit;

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Error del servidor: ' . $e->getMessage()]);
    exit;
}