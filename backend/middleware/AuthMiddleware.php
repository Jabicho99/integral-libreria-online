<?php
require_once __DIR__ . '/../utils/JWT.php';

/**
 * Middleware de autenticación - Verifica token JWT
 */
class AuthMiddleware {
    
    /**
     * Verificar si el usuario está autenticado
     */
    public static function verificar() {
        try {
            $headers = getallheaders();
            $authHeader = $headers['Authorization'] ?? '';
            
            if (empty($authHeader) || !str_starts_with($authHeader, 'Bearer ')) {
                throw new Exception('Token no proporcionado');
            }
            
            $token = str_replace('Bearer ', '', $authHeader);
            return JWT::verificarToken($token);
            
        } catch (Exception $e) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'error' => 'No autorizado: ' . $e->getMessage()
            ]);
            exit;
        }
    }
    
    /**
     * Verificar si el usuario es administrador
     */
    public static function verificarAdmin() {
        $usuario = self::verificar();
        
        if ($usuario['perfil'] !== 'admin') {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'error' => 'Acceso denegado. Se requiere rol de administrador'
            ]);
            exit;
        }
        
        return $usuario;
    }
}
?>
