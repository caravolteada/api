<?php
require_once __DIR__ . '/../config/database.php';

class AuthController {
    private $db;
    private $table = "users";

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    public function login() {
        $data = json_decode(file_get_contents("php://input"));
        
        if(!empty($data->email) && !empty($data->password)) {
            $query = "SELECT id, name, email, password_hash, role, avatar_url FROM " . $this->table . " WHERE email = ? LIMIT 1";
            $stmt = $this->db->prepare($query);
            $stmt->execute([$data->email]);
            
            if($stmt->rowCount() == 1) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if(password_verify($data->password, $row['password_hash'])) {
                    http_response_code(200);
                    echo json_encode([
                        "success" => true,
                        "user" => [
                            "id" => $row['id'],
                            "name" => $row['name'],
                            "email" => $row['email'],
                            "role" => $row['role'],
                            "avatar_url" => $row['avatar_url']
                        ]
                    ]);
                } else {
                    http_response_code(401);
                    echo json_encode(["success" => false, "message" => "Contraseña incorrecta"]);
                }
            } else {
                http_response_code(404);
                echo json_encode(["success" => false, "message" => "Usuario no encontrado"]);
            }
        } else {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Datos incompletos"]);
        }
    }

    public function register() {
        $data = json_decode(file_get_contents("php://input"));
        
        if(!empty($data->name) && !empty($data->email) && !empty($data->password) && !empty($data->role)) {
            // Verificar si el email ya existe
            $check_query = "SELECT id FROM " . $this->table . " WHERE email = ?";
            $check_stmt = $this->db->prepare($check_query);
            $check_stmt->execute([$data->email]);
            
            if($check_stmt->rowCount() > 0) {
                http_response_code(409);
                echo json_encode(["success" => false, "message" => "El email ya está registrado"]);
                return;
            }
            
            // Insertar nuevo usuario
            $query = "INSERT INTO " . $this->table . " (name, email, password_hash, role) VALUES (?, ?, ?, ?)";
            $stmt = $this->db->prepare($query);
            
            $password_hash = password_hash($data->password, PASSWORD_DEFAULT);
            
            if($stmt->execute([$data->name, $data->email, $password_hash, $data->role])) {
                http_response_code(201);
                echo json_encode([
                    "success" => true, 
                    "message" => "Usuario registrado exitosamente"
                ]);
            } else {
                http_response_code(503);
                echo json_encode(["success" => false, "message" => "Error al registrar usuario"]);
            }
        } else {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Todos los campos son requeridos"]);
        }
    }
}
?>