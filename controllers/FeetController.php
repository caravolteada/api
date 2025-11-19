<?php
require_once __DIR__ . '/../config/database.php';

class FeetController {
    private $db;
    private $posts_table = "feet_posts";
    private $likes_table = "feet_likes";
    private $comments_table = "feet_comments";
    private $users_table = "users";

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    // Obtener todos los posts
    public function getPosts() {
        try {
            $query = "
                SELECT 
                    fp.*,
                    u.name as user_name,
                    u.avatar_url as user_avatar,
                    (SELECT COUNT(*) FROM {$this->likes_table} fl WHERE fl.post_id = fp.id) as likes_count,
                    EXISTS(SELECT 1 FROM {$this->likes_table} fl WHERE fl.post_id = fp.id AND fl.user_id = :current_user_id) as user_liked
                FROM {$this->posts_table} fp
                JOIN {$this->users_table} u ON fp.user_id = u.id
                ORDER BY fp.created_at DESC
            ";
            
            $stmt = $this->db->prepare($query);
            $current_user_id = $_GET['user_id'] ?? 0; // Para verificar likes del usuario actual
            $stmt->bindParam(':current_user_id', $current_user_id);
            $stmt->execute();
            
            $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            http_response_code(200);
            echo json_encode([
                "success" => true,
                "posts" => $posts
            ]);
            
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode([
                "success" => false,
                "message" => "Error al cargar posts: " . $e->getMessage()
            ]);
        }
    }

    // Crear nuevo post
    public function createPost() {
        $data = $_POST;
        $user_id = $data['user_id'] ?? null;
        $text = $data['text'] ?? '';
        
        if (!$user_id) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Usuario no identificado"]);
            return;
        }
        
        if (empty($text)) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "El texto no puede estar vacío"]);
            return;
        }

        try {
            // Manejar upload de imagen
            $image_url = null;
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = __DIR__ . '/../../uploads/feet/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $filename = uniqid() . '.' . $file_extension;
                $filepath = $upload_dir . $filename;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $filepath)) {
                    $image_url = '/uploads/feet/' . $filename;
                }
            }

            $query = "INSERT INTO {$this->posts_table} (user_id, text, image_url) VALUES (?, ?, ?)";
            $stmt = $this->db->prepare($query);
            $stmt->execute([$user_id, $text, $image_url]);
            
            http_response_code(201);
            echo json_encode([
                "success" => true,
                "message" => "Post creado exitosamente",
                "post_id" => $this->db->lastInsertId()
            ]);
            
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode([
                "success" => false,
                "message" => "Error al crear post: " . $e->getMessage()
            ]);
        }
    }

    // Dar like a un post
    public function likePost($post_id) {
    // ✅ DEBUG: Log para ver qué está llegando
    error_log("Like request for post: " . $post_id);
    
    // Obtener el JSON del body
    $input = file_get_contents("php://input");
    error_log("Raw input: " . $input);
    
    $data = json_decode($input, true);
    $user_id = $data['user_id'] ?? null;
    
    error_log("User ID: " . $user_id);
    
    if (!$user_id) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Usuario no identificado"]);
        return;
    }

    try {
        // Verificar si el post existe
        $check_post_query = "SELECT id FROM {$this->posts_table} WHERE id = ?";
        $check_post_stmt = $this->db->prepare($check_post_query);
        $check_post_stmt->execute([$post_id]);
        
        if ($check_post_stmt->rowCount() === 0) {
            http_response_code(404);
            echo json_encode(["success" => false, "message" => "Post no encontrado"]);
            return;
        }

        // Verificar si ya dio like (versión SIN columna id)
$check_query = "SELECT user_id FROM {$this->likes_table} WHERE user_id = ? AND post_id = ?";
$check_stmt = $this->db->prepare($check_query);
$check_stmt->execute([$user_id, $post_id]);
        
        if ($check_stmt->rowCount() > 0) {
            // Quitar like
            $delete_query = "DELETE FROM {$this->likes_table} WHERE user_id = ? AND post_id = ?";
            $delete_stmt = $this->db->prepare($delete_query);
            $delete_stmt->execute([$user_id, $post_id]);
            
            // Actualizar contador de likes
            $this->updateLikesCount($post_id);
            
            http_response_code(200);
            echo json_encode(["success" => true, "message" => "Like removido", "action" => "unlike"]);
        } else {
            // Dar like
            $insert_query = "INSERT INTO {$this->likes_table} (user_id, post_id) VALUES (?, ?)";
            $insert_stmt = $this->db->prepare($insert_query);
            $insert_stmt->execute([$user_id, $post_id]);
            
            // Actualizar contador de likes
            $this->updateLikesCount($post_id);
            
            http_response_code(200);
            echo json_encode(["success" => true, "message" => "Like agregado", "action" => "like"]);
        }
        
    } catch (PDOException $e) {
        error_log("PDO Error in likePost: " . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Error de base de datos: " . $e->getMessage()
        ]);
    } catch (Exception $e) {
        error_log("General Error in likePost: " . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Error general: " . $e->getMessage()
        ]);
    }
    }

    // Actualizar contador de likes
private function updateLikesCount($post_id) {
    try {
        $count_query = "SELECT COUNT(*) as likes_count FROM {$this->likes_table} WHERE post_id = ?";
        $count_stmt = $this->db->prepare($count_query);
        $count_stmt->execute([$post_id]);
        $result = $count_stmt->fetch(PDO::FETCH_ASSOC);
        
        $update_query = "UPDATE {$this->posts_table} SET likes = ? WHERE id = ?";
        $update_stmt = $this->db->prepare($update_query);
        $update_stmt->execute([$result['likes_count'], $post_id]);
        
        return true;
    } catch (PDOException $e) {
        error_log("Error updating likes count: " . $e->getMessage());
        return false;
    }
}

    // Obtener comentarios de un post
    public function getComments($post_id) {
        try {
            $query = "
                SELECT fc.*, u.name as user_name, u.avatar_url as user_avatar
                FROM {$this->comments_table} fc
                JOIN {$this->users_table} u ON fc.user_id = u.id
                WHERE fc.post_id = ?
                ORDER BY fc.created_at ASC
            ";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute([$post_id]);
            $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            http_response_code(200);
            echo json_encode([
                "success" => true,
                "comments" => $comments
            ]);
            
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode([
                "success" => false,
                "message" => "Error al cargar comentarios: " . $e->getMessage()
            ]);
        }
    }

    // Agregar comentario
    public function addComment($post_id) {
        $data = json_decode(file_get_contents("php://input"), true);
        $user_id = $data['user_id'] ?? null;
        $text = $data['text'] ?? '';
        
        if (!$user_id) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Usuario no identificado"]);
            return;
        }
        
        if (empty($text)) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "El comentario no puede estar vacío"]);
            return;
        }

        try {
            $query = "INSERT INTO {$this->comments_table} (post_id, user_id, text) VALUES (?, ?, ?)";
            $stmt = $this->db->prepare($query);
            $stmt->execute([$post_id, $user_id, $text]);
            
            http_response_code(201);
            echo json_encode([
                "success" => true,
                "message" => "Comentario agregado",
                "comment_id" => $this->db->lastInsertId()
            ]);
            
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode([
                "success" => false,
                "message" => "Error al agregar comentario: " . $e->getMessage()
            ]);
        }
    }

    // Editar post
    public function updatePost($post_id) {
        $data = json_decode(file_get_contents("php://input"), true);
        $user_id = $data['user_id'] ?? null;
        $text = $data['text'] ?? '';
        
        if (!$user_id) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Usuario no identificado"]);
            return;
        }

        try {
            // Verificar que el usuario es el dueño del post
            $check_query = "SELECT user_id FROM {$this->posts_table} WHERE id = ?";
            $check_stmt = $this->db->prepare($check_query);
            $check_stmt->execute([$post_id]);
            $post = $check_stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$post || $post['user_id'] != $user_id) {
                http_response_code(403);
                echo json_encode(["success" => false, "message" => "No tienes permiso para editar este post"]);
                return;
            }
            
            $update_query = "UPDATE {$this->posts_table} SET text = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
            $update_stmt = $this->db->prepare($update_query);
            $update_stmt->execute([$text, $post_id]);
            
            http_response_code(200);
            echo json_encode(["success" => true, "message" => "Post actualizado"]);
            
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode([
                "success" => false,
                "message" => "Error al actualizar post: " . $e->getMessage()
            ]);
        }
    }

    // Eliminar post
    public function deletePost($post_id) {
        $data = json_decode(file_get_contents("php://input"), true);
        $user_id = $data['user_id'] ?? null;
        
        if (!$user_id) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Usuario no identificado"]);
            return;
        }

        try {
            // Verificar que el usuario es el dueño del post
            $check_query = "SELECT user_id FROM {$this->posts_table} WHERE id = ?";
            $check_stmt = $this->db->prepare($check_query);
            $check_stmt->execute([$post_id]);
            $post = $check_stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$post || $post['user_id'] != $user_id) {
                http_response_code(403);
                echo json_encode(["success" => false, "message" => "No tienes permiso para eliminar este post"]);
                return;
            }
            
            $delete_query = "DELETE FROM {$this->posts_table} WHERE id = ?";
            $delete_stmt = $this->db->prepare($delete_query);
            $delete_stmt->execute([$post_id]);
            
            http_response_code(200);
            echo json_encode(["success" => true, "message" => "Post eliminado"]);
            
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode([
                "success" => false,
                "message" => "Error al eliminar post: " . $e->getMessage()
            ]);
        }
    }
}
?>