<?php
/**
 * Configuración de conexión a la base de datos
 */
class DatabaseConfig {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        // Cargar variables de entorno
        $host = getenv('DB_HOST') ?: 'localhost:3307';
        $dbname = getenv('DB_NAME') ?: 'libreria';
        $username = getenv('DB_USER') ?: 'root';
        $password = getenv('DB_PASS') ?: '';
        
        try {
            $this->connection = new PDO(
                "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
                $username,
                $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch (PDOException $e) {
            die("Error de conexión: " . $e->getMessage());
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new DatabaseConfig();
        }
        return self::$instance->connection;
    }
}
?>
