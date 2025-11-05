<?php

define('PROJECT_ROOT', __DIR__);

$autoload_file = PROJECT_ROOT . '/vendor/autoload.php';

if (!file_exists($autoload_file)) {
    die('Error fatal: No se encuentra el autoloader de Composer. Por favor, ejecuta "composer install" en la raíz del proyecto.');
}

require_once $autoload_file;
