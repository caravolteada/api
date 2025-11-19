<?php
require_once __DIR__ . '/../config/database.php';

class DogsController {
    private $db;
    private $table = "dogs";

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    // Obtener perros de un usuario
    public function getDogsByOwner($owner_id) {
        try {
            $query = "SELECT * FROM {$this->table} WHERE owner_id = ? ORDER BY created_at DESC";
            $stmt = $this->db->prepare($query);
            $stmt->execute([$owner_id]);
            $dogs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            http_response_code(200);
            echo json_encode([
                "success" => true,
                "dogs" => $dogs
            ]);
            
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode([
                "success" => false,
                "message" => "Error al cargar perros: " . $e->getMessage()
            ]);
        }
    }

    // Crear nuevo perro
    public function createDog() {
        $data = json_decode(file_get_contents("php://input"), true);
        $owner_id = $data['owner_id'] ?? null;
        $name = $data['name'] ?? '';
        $breed = $data['breed'] ?? null;
        $weight_kg = $data['weight_kg'] ?? null;
        $notes = $data['notes'] ?? null;
        
        if (!$owner_id) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Dueño no identificado"]);
            return;
        }
        
        if (empty($name)) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "El nombre del perro es requerido"]);
            return;
        }

        try {
            $query = "INSERT INTO {$this->table} (owner_id, name, breed, weight_kg, notes) VALUES (?, ?, ?, ?, ?)";
            $stmt = $this->db->prepare($query);
            $stmt->execute([$owner_id, $name, $breed, $weight_kg, $notes]);
            
            // Obtener el perro recién creado
            $dog_id = $this->db->lastInsertId();
            $new_dog = $this->getDogData($dog_id);
            
            http_response_code(201);
            echo json_encode([
                "success" => true,
                "message" => "Perro agregado exitosamente",
                "dog" => $new_dog
            ]);
            
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode([
                "success" => false,
                "message" => "Error al crear perro: " . $e->getMessage()
            ]);
        }
    }

    private function getDogData($dog_id) {
        $query = "SELECT * FROM {$this->table} WHERE id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$dog_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>