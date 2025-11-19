<?php
require_once __DIR__ . '/../config/database.php';

class UsersController {
    private $db;
    private $table = "users";

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    // Obtener perfil de usuario
    public function getUser($user_id) {
        try {
            $query = "SELECT id, name, email, role, bio, avatar_url, rating_avg, total_walks, created_at FROM {$this->table} WHERE id = ?";
            $stmt = $this->db->prepare($query);
            $stmt->execute([$user_id]);
            
            if ($stmt->rowCount() == 0) {
                http_response_code(404);
                echo json_encode(["success" => false, "message" => "Usuario no encontrado"]);
                return;
            }

            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            http_response_code(200);
            echo json_encode([
                "success" => true,
                "user" => $user
            ]);
            
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode([
                "success" => false,
                "message" => "Error al cargar perfil: " . $e->getMessage()
            ]);
        }
    }

    // Actualizar perfil de usuario (vía JSON)
public function updateUser($user_id) {
    try {
        error_log("👤 [PHP] Update user llamado para user_id: " . $user_id);
        
        // Verificar que el usuario existe
        $check_query = "SELECT id FROM {$this->table} WHERE id = ?";
        $check_stmt = $this->db->prepare($check_query);
        $check_stmt->execute([$user_id]);
        
        if ($check_stmt->rowCount() == 0) {
            http_response_code(404);
            echo json_encode(["success" => false, "message" => "Usuario no encontrado"]);
            return;
        }

        // ✅ SOLUCIÓN: Leer datos JSON
        $input = file_get_contents("php://input");
        error_log("👤 [PHP] Raw input: " . $input);
        
        $data = json_decode($input, true);
        $request_user_id = $data['user_id'] ?? null;
        
        error_log("👤 [PHP] User ID from JSON: " . $request_user_id);
        
        // Verificar que el usuario está actualizando su propio perfil
        if ($request_user_id != $user_id) {
            http_response_code(403);
            echo json_encode([
                "success" => false, 
                "message" => "No tienes permiso. URL: $user_id, JSON: $request_user_id"
            ]);
            return;
        }

        // Construir query de actualización
        $update_fields = [];
        $params = [];

        if (!empty($data['name'])) {
            $update_fields[] = "name = ?";
            $params[] = $data['name'];
        }

        if (isset($data['bio'])) {
            $update_fields[] = "bio = ?";
            $params[] = $data['bio'];
        }

        if (!empty($data['avatar_url'])) {
            $update_fields[] = "avatar_url = ?";
            $params[] = $data['avatar_url'];
        }

        if (empty($update_fields)) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "No hay datos para actualizar"]);
            return;
        }

        $params[] = $user_id; // Para el WHERE

        $query = "UPDATE {$this->table} SET " . implode(', ', $update_fields) . " WHERE id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);

        // Obtener usuario actualizado
        $updated_user = $this->getUserData($user_id);
        
        error_log("👤 [PHP] Perfil actualizado exitosamente");
        
        http_response_code(200);
        echo json_encode([
            "success" => true,
            "message" => "Perfil actualizado exitosamente",
            "user" => $updated_user
        ]);
        
    } catch (PDOException $e) {
        error_log("💥 [PHP] Error en updateUser: " . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Error al actualizar perfil: " . $e->getMessage()
        ]);
    }
}

    private function getUserData($user_id) {
        $query = "SELECT id, name, email, role, bio, avatar_url, rating_avg, total_walks, created_at FROM {$this->table} WHERE id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$user_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Subir avatar de usuario
public function uploadAvatar($user_id) {
    try {
        error_log("📸 [PHP] Upload avatar llamado para user_id: " . $user_id);
        
        // Verificar que el usuario existe
        $check_query = "SELECT id FROM {$this->table} WHERE id = ?";
        $check_stmt = $this->db->prepare($check_query);
        $check_stmt->execute([$user_id]);
        
        if ($check_stmt->rowCount() == 0) {
            http_response_code(404);
            echo json_encode(["success" => false, "message" => "Usuario no encontrado"]);
            return;
        }

        // ✅ SOLUCIÓN: Para FormData, leer user_id de $_POST
        $request_user_id = $_POST['user_id'] ?? null;
        error_log("📸 [PHP] User ID from POST: " . $request_user_id);
        
        // Verificar permisos
        if ($request_user_id != $user_id) {
            http_response_code(403);
            echo json_encode([
                "success" => false, 
                "message" => "No tienes permiso. URL: $user_id, POST: $request_user_id"
            ]);
            return;
        }

        // Manejar upload de imagen
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            error_log("📸 [PHP] Archivo recibido: " . $_FILES['avatar']['name']);
            
            $upload_dir = __DIR__ . '/../../uploads/avatars/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
            $filename = uniqid() . '.' . $file_extension;
            $filepath = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $filepath)) {
                $avatar_url = '/uploads/avatars/' . $filename;
                
                // Actualizar en la base de datos
                $query = "UPDATE {$this->table} SET avatar_url = ? WHERE id = ?";
                $stmt = $this->db->prepare($query);
                $stmt->execute([$avatar_url, $user_id]);
                
                error_log("📸 [PHP] Avatar actualizado: " . $avatar_url);
                
                http_response_code(200);
                echo json_encode([
                    "success" => true,
                    "message" => "Avatar actualizado exitosamente",
                    "avatar_url" => $avatar_url
                ]);
                return;
            } else {
                error_log("❌ [PHP] Error moviendo archivo");
            }
        } else {
            $error_code = $_FILES['avatar']['error'] ?? 'No file';
            error_log("❌ [PHP] Error en upload: " . $error_code);
        }
        
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Error subiendo imagen"]);
        
    } catch (PDOException $e) {
        error_log("💥 [PHP] Error en uploadAvatar: " . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Error del servidor: " . $e->getMessage()
        ]);
    }
}
}
?>