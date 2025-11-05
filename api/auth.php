<?php
require_once dirname(__DIR__) . '/bootstrap.php';

use App\Config\Database;

session_start();

$database = new Database();
$db = $database->getConnection();

$action = $_POST['action'] ?? '';

if ($action === 'login') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $_SESSION['error_message'] = 'Usuario y contraseña son requeridos.';
        header('Location: ../index.php');
        exit;
    }

    try {
        $stmt = $db->prepare("SELECT id, username, password, `role` FROM usuarios WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && isset($user['password']) && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            if ($user['role'] === 'admin') {
                header('Location: ../admin.php');
            } else {
                header('Location: ../dashboard.php');
            }
            exit;
        } else {
            $_SESSION['error_message'] = 'Usuario o contraseña incorrectos.';
            header('Location: ../index.php');
            exit;
        }

    } catch (PDOException $e) {
        $_SESSION['error_message'] = 'Error de base de datos: ' . $e->getMessage();
        header('Location: ../index.php');
        exit;
    }
} elseif ($action === 'logout') {
    session_start();
    session_unset();
    session_destroy();
    header('Location: ../index.php');
    exit;
} else {
    $_SESSION['error_message'] = 'Acción no válida.';
    header('Location: ../index.php');
    exit;
}