Controlador de Almacenamiento Seguro

Esta es una pequeña aplicación web para la gestión de archivos, desarrollada como una prueba técnica. Implementa un sistema de roles, gestión de cuotas de almacenamiento y reglas de seguridad avanzadas para la subida de archivos.

Características Principales

Lógica de Cuota Jerárquica (Req 3.1): El sistema aplica una cuota de almacenamiento con tres niveles de prioridad: un límite específico por usuario (máxima prioridad), un límite por grupo (prioridad media) y un límite global por defecto (prioridad baja).

Lista Negra de Extensiones (Req 3.2): El administrador puede configurar una lista de extensiones de archivo prohibidas (ej. .php, .exe).

Análisis de Archivos ZIP (Req 3.3): El backend inspecciona el contenido de los archivos .zip y rechaza la subida si algún archivo interno tiene una extensión prohibida.

Decisiones de Diseño (Arquitectura)

PHP 8+ (Puro, POO): Se utilizó PHP puro con una arquitectura Orientada a Objetos (POO) para construir el backend, separando la lógica de negocio (Utils), la conexión (Config) y los endpoints (api).

Vanilla JavaScript (ES6+): El frontend es SPA (Single Page Application) en espíritu, utilizando Vanilla JS para manejar todas las interacciones del DOM, peticiones asíncronas (fetch) y notificaciones sin recargar la página.

MySQL (PDO): Se eligió MySQL para la persistencia de datos, accediendo a ella a través de la extensión PDO de PHP para prevenir inyecciones SQL.

Tailwind CSS (CDN): Se utilizó Tailwind para un diseño de UI limpio y moderno sin depender de un framework de JavaScript.

Instalación y Configuración

Sigue estos pasos para ejecutar el proyecto localmente.

1. Clonar el Repositorio

git clone [URL-DE-TU-REPOSITORIO-GIT]
cd controlador-almacenamiento


2. Base de Datos
Importar el archivo schema.sql en tu gestor de bases de datos (ej. phpMyAdmin) para crear las tablas y los datos de ejemplo.

3. Instalar Dependencias (Composer)
Abre una terminal en la raíz del proyecto y ejecuta composer install para generar el autoloader (vendor/autoload.php).

4. Configurar Conexión a Base de Datos
Abre el archivo src/Config/Database.php y edita las credenciales ($host, $db_name, $username, $password) para que coincidan con tu configuración local (ej. XAMPP suele usar root y contraseña vacía '').

5. Iniciar el Servidor
Puedes usar el servidor incorporado de PHP:

php -S localhost:8000


O configurar un Virtual Host en tu entorno XAMPP/WAMP apuntando a la raíz del proyecto.

Credenciales de Ejemplo

Administrador:

Usuario: admin

Contraseña: admin

Usuario Estándar:

Usuario: usuario

Contraseña: 1234