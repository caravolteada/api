<?php
// DEBUG: Mostrar errores (desactivar en producción)
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// CORS para producción y desarrollo
$allowed_origins = [
    'http://localhost:5173',
    'http://localhost:3000',
    'https://tu-frontend.vercel.app' // Reemplaza con tu frontend en producción
];

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowed_origins)) {
    header("Access-Control-Allow-Origin: " . $origin);
} else {
    // Default seguro para desarrollo
    header("Access-Control-Allow-Origin: http://localhost:5173");
}

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With, Accept, Origin");
header("Access-Control-Allow-Credentials: true");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit(0);
}

// Obtener el puerto de Railway (necesario para el servidor PHP integrado)
$port = getenv('PORT') ?: '8000';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/FeetController.php';
require_once __DIR__ . '/controllers/UsersController.php';
require_once __DIR__ . '/controllers/WalkersController.php';
require_once __DIR__ . '/controllers/ParksController.php';
require_once __DIR__ . '/controllers/DogsController.php';
require_once __DIR__ . '/controllers/WalksController.php';

$request_uri = $_SERVER['REQUEST_URI'];
$method = $_SERVER['REQUEST_METHOD'];

// Enrutamiento básico
$path = parse_url($request_uri, PHP_URL_PATH);

// Para Railway, podemos necesitar manejar diferentes estructuras de path
// Extraer la parte después de /api/ o la ruta base
if (preg_match('/\/(?:caminacan\/)?api\/(.*)/', $path, $matches)) {
    $path = $matches[1];
} else if (preg_match('/^\/(.*)/', $path, $matches)) {
    // Si no hay prefijo /api/, usar la ruta completa
    $path = $matches[1];
} else {
    $path = '';
}

// Log para debugging
error_log("API Request: " . $method . " " . $path . " - Origin: " . ($_SERVER['HTTP_ORIGIN'] ?? 'none'));

switch($path) {
    // Auth
    case 'auth/login':
        if ($method == 'POST') {
            $authController = new AuthController();
            $authController->login();
        } else {
            http_response_code(405);
            echo json_encode(["message" => "Método no permitido"]);
        }
        break;

    case 'auth/register':
        if ($method == 'POST') {
            $authController = new AuthController();
            $authController->register();
        } else {
            http_response_code(405);
            echo json_encode(["message" => "Método no permitido"]);
        }
        break;

    // Feet
    case 'feet':
        if ($method == 'GET') {
            $feetController = new FeetController();
            $feetController->getPosts();
        } else if ($method == 'POST') {
            $feetController = new FeetController();
            $feetController->createPost();
        }
        break;

    case preg_match('/^feet\/(\d+)\/comments$/', $path, $matches) ? true : false:
        if ($method == 'GET') {
            $feetController = new FeetController();
            $feetController->getComments($matches[1]);
        } else if ($method == 'POST') {
            $feetController = new FeetController();
            $feetController->addComment($matches[1]);
        }
        break;

    case preg_match('/^feet\/(\d+)\/like$/', $path, $matches) ? true : false:
        if ($method == 'POST') {
            $feetController = new FeetController();
            $feetController->likePost($matches[1]);
        }
        break;

    case preg_match('/^feet\/(\d+)$/', $path, $matches) ? true : false:
        if ($method == 'PUT') {
            $feetController = new FeetController();
            $feetController->updatePost($matches[1]);
        } else if ($method == 'DELETE') {
            $feetController = new FeetController();
            $feetController->deletePost($matches[1]);
        }
        break;

    // Users
    case preg_match('/^users\/(\d+)$/', $path, $matches) ? true : false:
        if ($method == 'GET') {
            $usersController = new UsersController();
            $usersController->getUser($matches[1]);
        } else if ($method == 'PUT') {
            $usersController = new UsersController();
            $usersController->updateUser($matches[1]);
        }
        break;

    // Users - Avatar upload
    case preg_match('/^users\/(\d+)\/avatar$/', $path, $matches) ? true : false:
    if ($method == 'POST') {
        $usersController = new UsersController();
        $usersController->uploadAvatar($matches[1]);
    } else {
        http_response_code(405);
        echo json_encode(["message" => "Método no permitido"]);
    }
    break;

    // Walkers
    case 'walkers':
        if ($method == 'GET') {
            $walkersController = new WalkersController();
            $walkersController->getWalkers();
        }
        break;

    // Parks
    case 'parks':
        if ($method == 'GET') {
            $parksController = new ParksController();
            $parksController->getParks();
        }
        break;

    // Dogs
    case 'dogs':
        if ($method == 'GET') {
            $dogsController = new DogsController();
            $user_id = $_GET['user_id'] ?? null;
            if ($user_id) {
                $dogsController->getDogsByOwner($user_id);
            } else {
                http_response_code(400);
                echo json_encode(["success" => false, "message" => "user_id requerido"]);
            }
        } else if ($method == 'POST') {
            $dogsController = new DogsController();
            $dogsController->createDog();
        }
        break;

    // Walks
    case 'walks/price':
        if ($method == 'GET') {
            $walksController = new WalksController();
            $walksController->calculatePrice();
        }
        break;

    case preg_match('/^walks\/walker\/(\d+)$/', $path, $matches) ? true : false:
        if ($method == 'GET') {
            $walksController = new WalksController();
            $walksController->getWalksByWalker($matches[1]);
        }
        break;

    case 'walks':
        if ($method == 'POST') {
            $walksController = new WalksController();
            $walksController->createWalk();
        }
        break;

    case preg_match('/^walks\/(\d+)\/status$/', $path, $matches) ? true : false:
        if ($method == 'PATCH') {
            $walksController = new WalksController();
            $walksController->updateWalkStatus($matches[1]);
        }
        break;

    // Health check para Railway
    case 'health':
    case '':
        if ($method == 'GET') {
            http_response_code(200);
            echo json_encode([
                "status" => "OK",
                "message" => "API Caminacan funcionando",
                "timestamp" => date('Y-m-d H:i:s')
            ]);
        }
        break;

    // Test endpoint
    case 'test-like':
        if ($method == 'POST') {
            $input = json_decode(file_get_contents("php://input"), true);
            error_log("Test like received: " . print_r($input, true));
            
            http_response_code(200);
            echo json_encode([
                "success" => true, 
                "message" => "Test funciona",
                "data_received" => $input
            ]);
        }
        break;

    default:
        http_response_code(404);
        echo json_encode(["message" => "Endpoint no encontrado: " . $path]);
        break;
}

// Manejo de errores global
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        error_log("Fatal error: " . print_r($error, true));
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Error interno del servidor"
        ]);
    }
});
?>