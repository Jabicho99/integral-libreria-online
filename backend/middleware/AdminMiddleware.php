<?php
require_once __DIR__ . '/AuthMiddleware.php';

/**
 * Middleware para verificar rol de administrador
 */
class AdminMiddleware {
    
    /**
     * Verificar que el usuario sea administrador
     */
    public static function verificar() {
        $usuario = AuthMiddleware::verificar();
        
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
    
    /**
     * Verificar permisos específicos
     */
    public static function verificarPermisos($permisosRequeridos) {
        $usuario = self::verificar();
        
        // Obtener permisos del usuario desde la base de datos
        $permisosUsuario = self::obtenerPermisosUsuario($usuario['id']);
        
        // Verificar que tenga todos los permisos requeridos
        foreach ($permisosRequeridos as $permiso) {
            if (!in_array($permiso, $permisosUsuario)) {
                http_response_code(403);
                echo json_encode([
                    'success' => false,
                    'error' => "Acceso denegado. Se requiere permiso: $permiso"
                ]);
                exit;
            }
        }
        
        return $usuario;
    }
    
    /**
     * Obtener permisos del usuario
     */
    private static function obtenerPermisosUsuario($idUsuario) {
        // En una implementación real, esto vendría de la base de datos
        // Por ahora, retornamos permisos por defecto según el perfil
        $db = DatabaseConfig::getInstance();
        
        $sql = "SELECT perfil FROM usuarios WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $idUsuario]);
        $usuario = $stmt->fetch();
        
        if ($usuario['perfil'] === 'admin') {
            // Permisos completos para admin
            return [
                'ver_usuarios',
                'crear_usuarios',
                'editar_usuarios',
                'eliminar_usuarios',
                'ver_productos',
                'crear_productos',
                'editar_productos',
                'eliminar_productos',
                'ver_pedidos',
                'editar_pedidos',
                'ver_reportes',
                'ver_estadisticas'
            ];
        }
        
        // Permisos para usuario normal (si se implementan roles avanzados)
        return [
            'ver_productos',
            'ver_pedidos_propios'
        ];
    }
}
?>
