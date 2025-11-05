<?php
session_start();
// Si ya está logueado, redirigir al dashboard correspondiente
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'administrador') {
        header('Location: admin.php');
    } else {
        header('Location: dashboard.php');
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Secure Storage</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    <div class="w-full max-w-md p-8 bg-white rounded-lg shadow-md">
        <h1 class="text-3xl font-bold text-center text-gray-800 mb-6">Iniciar Sesión</h1>
        
        <!-- Contenedor de mensajes de error -->
        <div id="message-container" class="mb-4 text-center text-red-500 font-medium">
            <?php
            if (isset($_SESSION['error_message'])) {
                echo htmlspecialchars($_SESSION['error_message']);
                unset($_SESSION['error_message']); // Limpiar después de mostrar
            }
            ?>
        </div>

        <form action="api/auth.php" method="POST">
            <input type="hidden" name="action" value="login">
            <div class="mb-4">
                <label for="username" class="block text-sm font-medium text-gray-700 mb-2">Usuario</label>
                <input type="text" id="username" name="username" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
            </div>
            <div class="mb-6">
                <label for="password" class="block text-sm font-medium text-gray-700 mb-2">Contraseña</label>
                <input type="password" id="password" name="password" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
            </div>
            <button type="submit" class="w-full py-2 px-4 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition duration-300">
                Entrar
            </button>
        </form>
    </div>
</body>
</html>
