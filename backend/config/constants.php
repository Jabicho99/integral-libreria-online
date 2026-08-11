<?php
/**
 * Archivo de constantes de configuración
 * Carga variables de entorno y define constantes globales
 */

// Cargar variables de entorno desde .env
function loadEnv() {
    $envFile = __DIR__ . '/../.env';
    
    if (!file_exists($envFile)) {
        // Si no existe .env, usar valores por defecto (solo desarrollo)
        define('APP_ENV', 'development');
        define('APP_URL', 'http://localhost/Integral');
        define('FRONTEND_URL', 'http://localhost:5500');
        return;
    }
    
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    foreach ($lines as $line) {
        // Ignorar comentarios
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        
        // Separar nombre y valor
        $parts = explode('=', $line, 2);
        if (count($parts) === 2) {
            $name = trim($parts[0]);
            $value = trim($parts[1]);
            
            // Eliminar comillas si existen
            $value = trim($value, '"\'');
            
            // Definir como constante
            if (!defined($name)) {
                define($name, $value);
            }
            
            // También poner en $_ENV y $_SERVER
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }
}

// Función para obtener variable de entorno
function env($key, $default = null) {
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    return $value !== false ? $value : $default;
}

// Cargar variables de entorno
loadEnv();

// Definir constantes de aplicación
define('APP_NAME', 'Libreria Online');
define('APP_VERSION', '1.0.0');
define('APP_TIMEZONE', 'America/Lima');

// Constantes de base de datos
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATION', 'utf8mb4_unicode_ci');

// Constantes de seguridad
define('JWT_EXPIRY_HOURS', 24);
define('PASSWORD_MIN_LENGTH', 6);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME_MINUTES', 15);

// Constantes de negocio
define('MAX_PRODUCTS_PER_PAGE', 50);
define('DEFAULT_PRODUCTS_PER_PAGE', 12);
define('MAX_CART_ITEMS', 50);
define('TAX_RATE', 0.18); // 18% IGV

// Rutas de directorios
define('ROOT_PATH', dirname(__DIR__, 2));
define('BACKEND_PATH', __DIR__ . '/..');
define('FRONTEND_PATH', ROOT_PATH . '/frontend');
define('UPLOADS_PATH', ROOT_PATH . '/uploads');
define('LOG_PATH', ROOT_PATH . '/logs');

// Configurar manejo de errores según entorno
if (env('APP_ENV', 'production') === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    define('DEBUG_MODE', true);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    define('DEBUG_MODE', false);
}

// Configurar zona horaria
date_default_timezone_set(env('APP_TIMEZONE', 'UTC'));

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE && env('APP_ENV') !== 'api') {
    session_start([
        'cookie_lifetime' => 86400, // 24 horas
        'cookie_secure' => env('APP_ENV') === 'production',
        'cookie_httponly' => true,
        'cookie_samesite' => 'Strict'
    ]);
}

// Habilitar compresión si está disponible
if (!headers_sent() && extension_loaded('zlib') && env('APP_ENV') === 'production') {
    ob_start('ob_gzhandler');
}
?>