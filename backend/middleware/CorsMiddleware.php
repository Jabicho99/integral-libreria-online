<?php
/**
 * Middleware para manejar CORS (Cross-Origin Resource Sharing)
 */
class CorsMiddleware {
    
    /**
     * Aplicar políticas CORS
     */
    public static function aplicar() {
        // Orígenes permitidos (desde .env o lista)
        $originesPermitidos = self::obtenerOriginesPermitidos();
        
        $origen = $_SERVER['HTTP_ORIGIN'] ?? '';
        
        // Si el origen está en la lista de permitidos, lo aceptamos
        if (in_array($origen, $originesPermitidos) || in_array('*', $originesPermitidos)) {
            header("Access-Control-Allow-Origin: $origen");
        }
        
        // Headers permitidos
        header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, PATCH, OPTIONS");
        header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-API-Key");
        header("Access-Control-Allow-Credentials: true");
        header("Access-Control-Max-Age: 3600");
        
        // Si es una petición OPTIONS (preflight), terminar aquí
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit;
        }
    }
    
    /**
     * Obtener orígenes permitidos desde configuración
     */
    private static function obtenerOriginesPermitidos() {
        $origines = getenv('CORS_ALLOWED_ORIGINS');
        
        if ($origines) {
            return array_map('trim', explode(',', $origines));
        }
        
        // Por defecto en desarrollo
        if (getenv('APP_ENV') === 'development') {
            return [
                'http://localhost:3000',
                'http://localhost:5500',
                'http://127.0.0.1:5500',
                'http://localhost:8080'
            ];
        }
        
        // En producción, solo el dominio principal
        $appUrl = getenv('APP_URL');
        return [$appUrl ?: 'https://libreria.com'];
    }
    
    /**
     * Verificar si la petición es segura
     */
    public static function verificarSeguridad() {
        // Verificar HTTPS en producción
        if (getenv('APP_ENV') === 'production' && empty($_SERVER['HTTPS'])) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'error' => 'Conexión no segura. Se requiere HTTPS'
            ]);
            exit;
        }
        
        // Verificar API Key si está configurada
        $apiKey = getenv('API_KEY');
        if ($apiKey) {
            $headerKey = $_SERVER['HTTP_X_API_KEY'] ?? '';
            if ($headerKey !== $apiKey && !self::esRutaPublica()) {
                http_response_code(401);
                echo json_encode([
                    'success' => false,
                    'error' => 'API Key inválida'
                ]);
                exit;
            }
        }
    }
    
    /**
     * Verificar si la ruta es pública (no requiere API Key)
     */
    private static function esRutaPublica() {
        $rutasPublicas = [
            '/api/auth/login',
            '/api/auth/register',
            '/api/auth/verify',
            '/api/auth/forgot-password',
            '/api/auth/reset-password',
            '/api/productos'
        ];
        
        $ruta = $_SERVER['REQUEST_URI'] ?? '';
        $rutaBase = strtok($ruta, '?');
        
        foreach ($rutasPublicas as $rutaPublica) {
            if (strpos($rutaBase, $rutaPublica) === 0) {
                return true;
            }
        }
        
        return false;
    }
}

// Aplicar CORS automáticamente
CorsMiddleware::aplicar();
CorsMiddleware::verificarSeguridad();
?>
