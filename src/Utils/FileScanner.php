<?php
namespace App\Utils;

use PDO;
use ZipArchive;
class FileScanner {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Obtiene las extensiones prohibidas de la BD
    public function getBlockedExtensions() {
        $stmt = $this->conn->prepare("SELECT valor FROM configuraciones WHERE clave = 'extensiones_prohibidas'");
        $stmt->execute();
        $extensionsStr = $stmt->fetchColumn();
        return explode(',', $extensionsStr);
    }

    // Requerimiento 3.2: Verifica una extensión
    public function isExtensionBlocked($filename) {
        $blockedExtensions = $this->getBlockedExtensions();
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        return in_array($extension, $blockedExtensions);
    }

    // Requerimiento 3.3: Analiza el contenido de un ZIP
    public function scanZipFile($zipPath) {
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== TRUE) {
            return ['blocked' => false, 'reason' => 'No se pudo abrir el ZIP.'];
        }

        $blockedExtensions = $this->getBlockedExtensions();

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $filename = $zip->getNameIndex($i);
            // Ignorar directorios
            if (substr($filename, -1) == '/') {
                continue;
            }

            $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (in_array($extension, $blockedExtensions)) {
                $zip->close();
                return [
                    'blocked' => true, 
                    'reason' => "El archivo '" . htmlspecialchars($filename) . "' dentro del ZIP no está permitido."
                ];
            }
        }
        
        $zip->close();
        return ['blocked' => false];
    }
}
?>
