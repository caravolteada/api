<?php
class Database {
    private $host;
    private $db_name;
    private $username;
    private $password;
    private $port;
    public $conn;

    public function __construct() {
        // Usar variables de entorno con valores por defecto para desarrollo local
        $this->host = getenv('DB_HOST') ?: "localhost";
        $this->db_name = getenv('DB_NAME') ?: "caminacan";
        $this->username = getenv('DB_USER') ?: "root";
        $this->password = getenv('DB_PASSWORD') ?: "";
        $this->port = getenv('DB_PORT') ?: "3306";
        
        // Log para debugging (solo en desarrollo)
        if (getenv('RAILWAY_ENVIRONMENT') === 'development') {
            error_log("Database config - Host: " . $this->host . ", DB: " . $this->db_name . ", User: " . $this->username);
        }
    }

    public function getConnection() {
        $this->conn = null;
        
        try {
            // Construir el DSN para MySQL/MariaDB
            $dsn = "mysql:host=" . $this->host . ";port=" . $this->port . ";dbname=" . $this->db_name . ";charset=utf8";
            
            $this->conn = new PDO(
                $dsn,
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_PERSISTENT => false
                ]
            );
            
        } catch(PDOException $exception) {
            // Log del error sin mostrar detalles sensibles al usuario
            error_log("Error de conexión a la base de datos: " . $exception->getMessage());
            
            // Respuesta amigable para el cliente
            throw new Exception("Error de conexión con la base de datos. Por favor, intente más tarde.");
        }
        
        return $this->conn;
    }

    /**
     * Método para verificar la conexión (útil para health checks)
     */
    public function testConnection() {
        try {
            $conn = $this->getConnection();
            $stmt = $conn->query("SELECT 1 as test");
            $result = $stmt->fetch();
            return $result && $result['test'] == 1;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Método para obtener información de la conexión (sin contraseña)
     */
    public function getConnectionInfo() {
        return [
            'host' => $this->host,
            'database' => $this->db_name,
            'user' => $this->username,
            'port' => $this->port,
            'status' => $this->testConnection() ? 'connected' : 'disconnected'
        ];
    }
}

/**
 * Función helper para crear instancia de la base de datos
 */
function getDatabaseConnection() {
    $database = new Database();
    return $database->getConnection();
}

/**
 * Función para health check de la base de datos
 */
function checkDatabaseHealth() {
    $database = new Database();
    return $database->testConnection();
}
?>