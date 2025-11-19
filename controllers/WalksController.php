<?php
require_once __DIR__ . '/../config/database.php';

class WalksController {
    private $db;
    private $table = "walks";
    private $users_table = "users";
    private $dogs_table = "dogs";

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    // Obtener paseos de un paseador
    public function getWalksByWalker($walker_id) {
        try {
            $query = "
                SELECT 
                    w.*,
                    c.name as client_name,
                    d.name as dog_name,
                    u.name as walker_name
                FROM {$this->table} w
                JOIN {$this->users_table} c ON w.client_id = c.id
                JOIN {$this->dogs_table} d ON w.dog_id = d.id
                JOIN {$this->users_table} u ON w.walker_id = u.id
                WHERE w.walker_id = ?
                ORDER BY w.scheduled_at DESC
            ";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute([$walker_id]);
            $walks = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            http_response_code(200);
            echo json_encode([
                "success" => true,
                "walks" => $walks
            ]);
            
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode([
                "success" => false,
                "message" => "Error al cargar paseos: " . $e->getMessage()
            ]);
        }
    }

    // Calcular precio del paseo
    public function calculatePrice() {
        $minutes = $_GET['minutes'] ?? 30;
        $price_per_minute = 0.25; // $0.25 por minuto
        $base_price = 5.00; // Precio base
        
        $price = $base_price + ($minutes * $price_per_minute);
        
        http_response_code(200);
        echo json_encode([
            "success" => true,
            "price" => round($price, 2),
            "minutes" => $minutes
        ]);
    }

    // Crear nuevo paseo
    public function createWalk() {
        $data = json_decode(file_get_contents("php://input"), true);
        
        $required_fields = ['client_id', 'walker_id', 'dog_id', 'scheduled_at', 'duration_min'];
        foreach ($required_fields as $field) {
            if (empty($data[$field])) {
                http_response_code(400);
                echo json_encode(["success" => false, "message" => "Campo requerido: " . $field]);
                return;
            }
        }

        try {
            // Calcular precio
            $price = $this->calculateWalkPrice($data['duration_min']);
            
            $query = "
                INSERT INTO {$this->table} 
                (client_id, walker_id, dog_id, scheduled_at, duration_min, price_usd, location_start, location_notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute([
                $data['client_id'],
                $data['walker_id'],
                $data['dog_id'],
                $data['scheduled_at'],
                $data['duration_min'],
                $price,
                $data['location_start'] ?? 'Casa',
                $data['location_notes'] ?? ''
            ]);
            
            http_response_code(201);
            echo json_encode([
                "success" => true,
                "message" => "Paseo programado exitosamente",
                "walk_id" => $this->db->lastInsertId()
            ]);
            
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode([
                "success" => false,
                "message" => "Error al programar paseo: " . $e->getMessage()
            ]);
        }
    }

    // Actualizar estado del paseo
    public function updateWalkStatus($walk_id) {
        $data = json_decode(file_get_contents("php://input"), true);
        $status = $data['status'] ?? '';
        $walker_id = $data['walker_id'] ?? null;
        
        $allowed_statuses = ['requested', 'accepted', 'in_progress', 'completed', 'cancelled'];
        
        if (!in_array($status, $allowed_statuses)) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Estado no válido"]);
            return;
        }
        
        if (!$walker_id) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Paseador no identificado"]);
            return;
        }

        try {
            // Verificar que el paseo pertenece al paseador
            $check_query = "SELECT id FROM {$this->table} WHERE id = ? AND walker_id = ?";
            $check_stmt = $this->db->prepare($check_query);
            $check_stmt->execute([$walk_id, $walker_id]);
            
            if ($check_stmt->rowCount() == 0) {
                http_response_code(403);
                echo json_encode(["success" => false, "message" => "No tienes permiso para modificar este paseo"]);
                return;
            }

            $query = "UPDATE {$this->table} SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
            $stmt = $this->db->prepare($query);
            $stmt->execute([$status, $walk_id]);
            
            http_response_code(200);
            echo json_encode([
                "success" => true,
                "message" => "Estado del paseo actualizado a: " . $status
            ]);
            
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode([
                "success" => false,
                "message" => "Error al actualizar estado: " . $e->getMessage()
            ]);
        }
    }

    private function calculateWalkPrice($minutes) {
        $price_per_minute = 0.25;
        $base_price = 5.00;
        return round($base_price + ($minutes * $price_per_minute), 2);
    }
}
?>