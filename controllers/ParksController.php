<?php
require_once __DIR__ . '/../config/database.php';

class ParksController {
    private $db;
    private $table = "parks";

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    // Obtener todos los parques
    public function getParks() {
        try {
            $query = "SELECT id, name, lat, lng FROM {$this->table} ORDER BY name";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $parks = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            http_response_code(200);
            echo json_encode([
                "success" => true,
                "parks" => $parks
            ]);
            
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode([
                "success" => false,
                "message" => "Error al cargar parques: " . $e->getMessage()
            ]);
        }
    }
}
?>