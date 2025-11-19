<?php
require_once __DIR__ . '/../config/database.php';

class WalkersController {
    private $db;
    private $users_table = "users";

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    // Obtener todos los paseadores
    public function getWalkers() {
        try {
            $query = "
                SELECT id, name, email, bio, avatar_url, rating_avg, total_walks, created_at 
                FROM {$this->users_table} 
                WHERE role = 'walker'
                ORDER BY rating_avg DESC, total_walks DESC
            ";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $walkers = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            http_response_code(200);
            echo json_encode([
                "success" => true,
                "walkers" => $walkers
            ]);
            
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode([
                "success" => false,
                "message" => "Error al cargar paseadores: " . $e->getMessage()
            ]);
        }
    }
}
?>