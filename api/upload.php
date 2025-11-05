<?php
require_once dirname(__DIR__) . '/bootstrap.php';

use App\Config\Database;
use App\Utils\QuotaManager;
use App\Utils\FileScanner;

session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'No autenticado.']);
    exit;
}

if (!isset($_FILES['file'])) {
    echo json_encode(['success' => false, 'error' => 'No se recibió ningún archivo.']);
    exit;
}

$file = $_FILES['file'];
$user_id = $_SESSION['user_id'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    $errors = [
        UPLOAD_ERR_INI_SIZE => 'El archivo excede el límite de PHP (upload_max_filesize).',
        UPLOAD_ERR_FORM_SIZE => 'El archivo excede el límite del formulario.',
        UPLOAD_ERR_PARTIAL => 'El archivo se subió parcialmente.',
        UPLOAD_ERR_NO_FILE => 'No se subió ningún archivo.',
        UPLOAD_ERR_NO_TMP_DIR => 'Falta la carpeta temporal del servidor.',
        UPLOAD_ERR_CANT_WRITE => 'Error al escribir el archivo en el disco.',
        UPLOAD_ERR_EXTENSION => 'Una extensión de PHP detuvo la subida.',
    ];
    $error_message = $errors[$file['error']] ?? 'Error desconocido al subir.';
    echo json_encode(['success' => false, 'error' => $error_message]);
    exit;
}

$file_size = $file['size'];
$file_tmp_name = $file['tmp_name'];
$file_original_name = $file['name'];
$file_extension = strtolower(pathinfo($file_original_name, PATHINFO_EXTENSION));

try {
    $database = new Database();
    $db = $database->getConnection();

    $quotaManager = new QuotaManager($db, $user_id);
    if (!$quotaManager->canUpload($file_size)) {
        $quota_mb = $quotaManager->getFormattedQuota();
        echo json_encode(['success' => false, 'error' => "Cuota excedida: {$quota_mb}"]);
        exit;
    }

    $stmt = $db->prepare("SELECT banned_file_types FROM configuraciones WHERE id = 1");
    $stmt->execute();
    $config = $stmt->fetch(PDO::FETCH_ASSOC);
    $banned_extensions = explode(',', $config['banned_file_types'] ?? 'exe,php,js,bat,sh');
    $banned_extensions = array_map('trim', $banned_extensions);

    if (in_array($file_extension, $banned_extensions)) {
        echo json_encode(['success' => false, 'error' => "Tipo de archivo '{$file_extension}' no permitido."]);
        exit;
    }

    if ($file_extension === 'zip') {
        $scanner = new FileScanner($banned_extensions);
        $scanner->scanZipFile($file_tmp_name);
    }

    $storage_path = dirname(__DIR__) . '/uploads/';
    $file_unique_name = uniqid('file_', true) . '.' . $file_extension;
    $destination = $storage_path . $file_unique_name;

    if (!move_uploaded_file($file_tmp_name, $destination)) {
        echo json_encode(['success' => false, 'error' => 'Error al mover el archivo al directorio final.']);
        exit;
    }

    $stmt = $db->prepare(
        "INSERT INTO archivos (user_id, file_name, file_size, file_path, uploaded_at) VALUES (:user_id, :file_name, :file_size, :file_path, NOW())"
    );
    $stmt->execute([
        ':user_id' => $user_id,
        ':file_name' => $file_original_name,
        ':file_size' => $file_size,
        ':file_path' => $file_unique_name
    ]);

    echo json_encode(['success' => true, 'message' => 'Archivo subido con éxito.']);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Error del servidor: ' . $e->getMessage()]);
}