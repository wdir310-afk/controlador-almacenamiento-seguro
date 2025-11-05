<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/bootstrap.php';

use App\Config\Database;
use App\Utils\QuotaManager;

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];

$quota_manager = new QuotaManager($db, $user_id);
$used_bytes = $quota_manager->getCurrentUsageInBytes();
$assigned_bytes = $quota_manager->getAssignedQuotaInBytes();
$used_percent = ($assigned_bytes > 0) ? ($used_bytes / $assigned_bytes) * 100 : 0;
$used_mb = round($used_bytes / 1024 / 1024, 2);
$assigned_mb = round($assigned_bytes / 1024 / 1024, 2);

?>
<!DOCTYPE html>
<html lang="es" class="h-full bg-gray-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Usuario - Controlador de Almacenamiento</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="h-full">
    <div class="min-h-full">
        <nav class="bg-blue-600">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between h-16">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <svg class="h-8 w-8 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5V9.75m0 0l3 3m-3-3l-3 3M6.75 19.5a4.5 4.5 0 01-1.41-8.775 5.25 5.25 0 0110.33-2.33 4.5 4.5 0 01-1.41 8.775" />
                            </svg>
                        </div>
                        <div class="hidden md:block">
                            <div class="ml-10 flex items-baseline space-x-4">
                                <a href="#" class="bg-blue-700 text-white px-3 py-2 rounded-md text-sm font-medium" aria-current="page">Mis Archivos</a>
                            </div>
                        </div>
                    </div>
                    <div class="hidden md:block">
                        <div class="ml-4 flex items-center md:ml-6">
                            <span class="text-blue-200 text-sm mr-3">Hola, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                            <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white px-3 py-2 rounded-md text-sm font-medium">Cerrar Sesión</a>
                        </div>
                    </div>
                </div>
            </div>
        </nav>

        <header class="bg-white shadow">
            <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                <h1 class="text-3xl font-bold tracking-tight text-gray-900">Panel de Usuario</h1>
            </div>
        </header>

        <main>
            <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
                <div class="px-4 py-6 sm:px-0">
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                        <div class="lg:col-span-1">
                            <div class="bg-white shadow sm:rounded-lg">
                                <div class="px-4 py-5 sm:p-6">
                                    <h3 class="text-lg leading-6 font-medium text-gray-900">Subir Nuevo Archivo</h3>

                                    <form id="upload-form" class="mt-5 space-y-4">
                                        <div>
                                            <label for="fileToUpload" class="block text-sm font-medium text-gray-700">Seleccionar archivo</label>
                                            <input type="file" name="fileToUpload" id="fileToUpload" class="mt-1 block w-full text-sm text-gray-500
                                                file:mr-4 file:py-2 file:px-4
                                                file:rounded-md file:border-0
                                                file:text-sm file:font-semibold
                                                file:bg-blue-50 file:text-blue-700
                                                hover:file:bg-blue-100" required>
                                        </div>

                                        <button type="submit" id="submit-btn" class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                            Subir Archivo
                                        </button>
                                    </form>

                                    <div id="progress-container" class="hidden mt-4">
                                        <div class="relative pt-1">
                                            <div class="flex mb-2 items-center justify-between">
                                                <div>
                                                    <span id="progress-text" class="text-xs font-semibold inline-block py-1 px-2 uppercase rounded-full text-blue-600 bg-blue-200">
                                                        Subiendo...
                                                    </span>
                                                </div>
                                                <div class="text-right">
                                                    <span id="progress-percent" class="text-xs font-semibold inline-block text-blue-600">
                                                        0%
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="overflow-hidden h-2 mb-4 text-xs flex rounded bg-blue-200">
                                                <div id="progress-bar" style="width:0%" class="shadow-none flex flex-col text-center whitespace-nowrap text-white justify-center bg-blue-500"></div>
                                            </div>
                                        </div>
                                    </div>

                                    <div id="status-message" class="mt-4 p-4 rounded-md hidden"></div>

                                    <div class="mt-6">
                                        <h4 class="text-md font-medium text-gray-800">Uso de Almacenamiento</h4>
                                        <div class="mt-2">
                                            <div class="relative pt-1">
                                                <div class="overflow-hidden h-3 mb-2 text-xs flex rounded bg-gray-200">
                                                    <div style="width: <?php echo $used_percent; ?>%" class="shadow-none flex flex-col text-center whitespace-nowrap text-white justify-center bg-blue-500"></div>
                                                </div>
                                                <p id="quota-usage-text" class="text-sm text-gray-600">
                                                    Has usado <?php echo $used_mb; ?> MB de <?php echo $assigned_mb; ?> MB
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="lg:col-span-2">
                            <div class="bg-white shadow sm:rounded-lg">
                                <div class="px-4 py-5 sm:p-6">
                                    <h3 class="text-lg leading-6 font-medium text-gray-900">Mis Archivos</h3>
                                    <div class="mt-4 overflow-x-auto">
                                        <table class="min-w-full divide-y divide-gray-200">
                                            <thead class="bg-gray-50">
                                                <tr>
                                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nombre</th>
                                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tamaño</th>
                                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Subido el</th>
                                                </tr>
                                            </thead>
                                            <tbody id="file-list" class="bg-white divide-y divide-gray-200">
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script src="assets/js/main.js"></script>
</body>
</html>