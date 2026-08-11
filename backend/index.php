<?php
/**
 * Punto de entrada principal de la API REST
 * Configura CORS, rutas y manejo de errores
 */

// Cargar variables de entorno
require_once __DIR__ . '/config/constants.php';

// Configurar manejo de errores
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Configurar zona horaria
date_default_timezone_set('America/Lima');

// Habilitar CORS
header("Access-Control-Allow-Origin: " . getenv('FRONTEND_URL') ?: '*');
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Allow-Credentials: true");

// Manejar preflight OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Configurar cabeceras JSON
header('Content-Type: application/json; charset=utf-8');

// Cargar autoloader de Composer
//require_once __DIR__ . '/vendor/autoload.php';

// Cargar archivos necesarios
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/utils/JWT.php';

// Obtener ruta solicitada
$request_uri = $_SERVER['REQUEST_URI'];
$base_path = '/Integral/backend';
$route = str_replace($base_path, '', $request_uri);
$route = explode('?', $route)[0];

// Método HTTP
$method = $_SERVER['REQUEST_METHOD'];

// Manejo de rutas
try {
    switch ($route) {

        // =================== RUTA PRINCIPAL ===================
        case '/':
        case '':
            echo json_encode([
                'success' => true,
                'message' => 'API Librería Online - Backend funcionando',
                'timestamp' => date('Y-m-d H:i:s'),
                'environment' => getenv('APP_ENV') ?: 'development',
                'base_url' => 'http://' . $_SERVER['HTTP_HOST'] . '/Integral/backend',
                'api_base' => 'http://' . $_SERVER['HTTP_HOST'] . '/Integral/backend/api',
                'documentation' => 'Usa rutas que comiencen con /api/',
                'example_endpoints' => [
                    'GET  /api/health' => 'Verificar estado del servidor',
                    'POST /api/auth/login' => 'Iniciar sesión',
                    'POST /api/auth/register' => 'Registrar usuario',
                    'GET  /api/productos' => 'Listar productos',
                    'GET  /api/productos/1' => 'Ver producto con ID 1',
                    'GET  /api/categorias' => 'Listar categorías'
                ],
                'note' => 'Para desarrollo local - Proyecto Integral'
            ]);
            break;

        // =================== AUTENTICACIÓN ===================
        case '/api/auth/register':
            if ($method === 'POST') {
                require_once __DIR__ . '/controllers/AuthController.php';
                $controller = new AuthController();
                $controller->register();
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            }
            break;

        case '/api/productos/ofertas':
            if ($method === 'GET') {
                require_once __DIR__ . '/controllers/ProductoController.php';
                $controller = new ProductoController();
                $controller->ofertas();
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            }
            break;
            
        case '/api/auth/login':
            if ($method === 'POST') {
                require_once __DIR__ . '/controllers/AuthController.php';
                $controller = new AuthController();
                $controller->login();
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            }
            break;
            
        case '/api/auth/verify':
            if ($method === 'GET') {
                require_once __DIR__ . '/controllers/AuthController.php';
                $controller = new AuthController();
                $controller->verify();
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            }
            break;
            
        case '/api/auth/me':
            if ($method === 'GET') {
                require_once __DIR__ . '/controllers/AuthController.php';
                $controller = new AuthController();
                $controller->me();
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            }
            break;
            
        case '/api/auth/forgot-password':
            if ($method === 'POST') {
                require_once __DIR__ . '/controllers/AuthController.php';
                $controller = new AuthController();
                $controller->forgotPassword();
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            }
            break;
            
        case '/api/auth/reset-password':
            if ($method === 'POST') {
                require_once __DIR__ . '/controllers/AuthController.php';
                $controller = new AuthController();
                $controller->resetPassword();
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            }
            break;
            
        case '/api/auth/logout':
            if ($method === 'POST') {
                require_once __DIR__ . '/controllers/AuthController.php';
                $controller = new AuthController();
                $controller->logout();
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            }
            break;
            
        // =================== PRODUCTOS ===================

        case '/api/productos':
            if ($method === 'GET') {
                require_once __DIR__ . '/controllers/ProductoController.php';
                $controller = new ProductoController();
                $controller->listar();
            } elseif ($method === 'POST') {
                require_once __DIR__ . '/controllers/ProductoController.php';
                $controller = new ProductoController();
                $controller->crear();
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            }
            break;

        case '/api/productos/buscar':
            if ($method === 'GET') {
                require_once __DIR__ . '/controllers/ProductoController.php';
                $controller = new ProductoController();
                $controller->buscar();
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            }
            break;
            
        case preg_match('/^\/api\/productos\/(\d+)$/', $route, $matches) ? true : false:
            $id = $matches[1];
            if ($method === 'GET') {
                require_once __DIR__ . '/controllers/ProductoController.php';
                $controller = new ProductoController();
                $controller->obtener($id);
            } elseif ($method === 'PUT') {
                require_once __DIR__ . '/controllers/ProductoController.php';
                $controller = new ProductoController();
                $controller->actualizar($id);
            } elseif ($method === 'DELETE') {
                require_once __DIR__ . '/controllers/ProductoController.php';
                $controller = new ProductoController();
                $controller->eliminar($id);
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            }
            break;
            
        // =================== VALORACIONES ===================
        case preg_match('/^\/api\/productos\/(\d+)\/valoraciones$/', $route, $matches) ? true : false:
            $idProducto = $matches[1];
            if ($method === 'GET') {
                require_once __DIR__ . '/controllers/ValoracionController.php';
                $controller = new ValoracionController();
                $controller->obtenerPorProducto($idProducto);
            } elseif ($method === 'POST') {
                require_once __DIR__ . '/controllers/ValoracionController.php';
                $controller = new ValoracionController();
                $controller->crear($idProducto);
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            }
            break;
            
        case preg_match('/^\/api\/valoraciones\/(\d+)$/', $route, $matches) ? true : false:
            $id = $matches[1];
            if ($method === 'DELETE') {
                require_once __DIR__ . '/controllers/ValoracionController.php';
                $controller = new ValoracionController();
                $controller->eliminar($id);
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            }
            break;
            
        // =================== CARRITO ===================
        case '/api/carrito':
            if ($method === 'GET') {
                require_once __DIR__ . '/controllers/CarritoController.php';
                $controller = new CarritoController();
                $controller->obtener();
            } elseif ($method === 'POST') {
                require_once __DIR__ . '/controllers/CarritoController.php';
                $controller = new CarritoController();
                $controller->agregar();
            } elseif ($method === 'DELETE') {
                require_once __DIR__ . '/controllers/CarritoController.php';
                $controller = new CarritoController();
                $controller->vaciar();
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            }
            break;
            
        case '/api/carrito/sincronizar':
            if ($method === 'POST') {
                require_once __DIR__ . '/controllers/CarritoController.php';
                $controller = new CarritoController();
                $controller->sincronizar();
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            }
            break;
            
        case preg_match('/^\/api\/carrito\/(\d+)$/', $route, $matches) ? true : false:
            $id = $matches[1];
            if ($method === 'PUT') {
                require_once __DIR__ . '/controllers/CarritoController.php';
                $controller = new CarritoController();
                $controller->actualizar($id);
            } elseif ($method === 'DELETE') {
                require_once __DIR__ . '/controllers/CarritoController.php';
                $controller = new CarritoController();
                $controller->eliminar($id);
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            }
            break;
            
        // =================== PEDIDOS ===================
        case '/api/pedidos':
            if ($method === 'GET') {
                require_once __DIR__ . '/controllers/PedidoController.php';
                $controller = new PedidoController();
                $controller->listar();
            } elseif ($method === 'POST') {
                require_once __DIR__ . '/controllers/PedidoController.php';
                $controller = new PedidoController();
                $controller->crear();
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            }
            break;
            
        case preg_match('/^\/api\/pedidos\/(\d+)$/', $route, $matches) ? true : false:
            $id = $matches[1];
            if ($method === 'GET') {
                require_once __DIR__ . '/controllers/PedidoController.php';
                $controller = new PedidoController();
                $controller->obtener($id);
            } elseif ($method === 'PUT') {
                require_once __DIR__ . '/controllers/PedidoController.php';
                $controller = new PedidoController();
                $controller->actualizar($id);
            } elseif ($method === 'DELETE') {
                require_once __DIR__ . '/controllers/PedidoController.php';
                $controller = new PedidoController();
                $controller->eliminar($id);
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            }
            break;
            
        case preg_match('/^\/api\/pedidos\/(\d+)\/cancelar$/', $route, $matches) ? true : false:
            $id = $matches[1];
            if ($method === 'PUT') {
                require_once __DIR__ . '/controllers/PedidoController.php';
                $controller = new PedidoController();
                $controller->cancelar($id);
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            }
            break;
            
        case '/api/pedidos/estadisticas':
            if ($method === 'GET') {
                require_once __DIR__ . '/controllers/PedidoController.php';
                $controller = new PedidoController();
                $controller->estadisticas();
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            }
            break;
            
        // =================== USUARIOS (ADMIN) ===================
        case '/api/usuarios':
            if ($method === 'GET') {
                require_once __DIR__ . '/controllers/UsuarioController.php';
                $controller = new UsuarioController();
                $controller->listar();
            } elseif ($method === 'POST') {
                require_once __DIR__ . '/controllers/UsuarioController.php';
                $controller = new UsuarioController();
                $controller->crear();
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            }
            break;
            
        case preg_match('/^\/api\/usuarios\/(\d+)$/', $route, $matches) ? true : false:
            $id = $matches[1];
            if ($method === 'GET') {
                require_once __DIR__ . '/controllers/UsuarioController.php';
                $controller = new UsuarioController();
                $controller->obtener($id);
            } elseif ($method === 'PUT') {
                require_once __DIR__ . '/controllers/UsuarioController.php';
                $controller = new UsuarioController();
                $controller->actualizar($id);
            } elseif ($method === 'DELETE') {
                require_once __DIR__ . '/controllers/UsuarioController.php';
                $controller = new UsuarioController();
                $controller->eliminar($id);
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            }
            break;
            
        // =================== PERFIL USUARIO ===================
        case '/api/usuario/perfil':
            if ($method === 'GET') {
                require_once __DIR__ . '/controllers/UsuarioController.php';
                $controller = new UsuarioController();
                $controller->obtenerPerfil();
            } elseif ($method === 'PUT') {
                require_once __DIR__ . '/controllers/UsuarioController.php';
                $controller = new UsuarioController();
                $controller->actualizarPerfil();
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            }
            break;
            
        case '/api/usuario/cambiar-password':
            if ($method === 'POST') {
                require_once __DIR__ . '/controllers/UsuarioController.php';
                $controller = new UsuarioController();
                $controller->cambiarPassword();
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            }
            break;
            
        // =================== CATEGORÍAS ===================
        case '/api/categorias':
            if ($method === 'GET') {
                require_once __DIR__ . '/controllers/ProductoController.php';
                $controller = new ProductoController();
                $controller->listarCategorias();
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            }
            break;
            
        // =================== ESTADÍSTICAS ===================
        case '/api/estadisticas':
            if ($method === 'GET') {
                require_once __DIR__ . '/controllers/ProductoController.php';
                $controller = new ProductoController();
                $controller->estadisticas();
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            }
            break;
            
        // =================== PRUEBA DE CONEXIÓN ===================
        case '/api/health':
            if ($method === 'GET') {
                echo json_encode([
                    'success' => true,
                    'message' => 'API funcionando correctamente',
                    'timestamp' => date('Y-m-d H:i:s'),
                    'version' => '1.0.0'
                ]);
            } else {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            }
            break;
            
        // =================== RUTA NO ENCONTRADA ===================
        default:
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'error' => 'Ruta no encontrada',
                'requested' => $route,
                'method' => $method
            ]);
            break;
    }
    
} catch (Exception $e) {
    // Manejo global de excepciones
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Error interno del servidor',
        'message' => $e->getMessage(),
        'trace' => getenv('APP_ENV') === 'development' ? $e->getTrace() : null
    ]);
    
    // Log del error
    error_log('API Error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
}
