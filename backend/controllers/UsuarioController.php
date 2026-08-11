<?php
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../models/Usuario.php';

/**
 * Controlador de Usuarios - CRUD de usuarios (admin)
 */
class UsuarioController {
    private $usuarioModel;
    
    public function __construct() {
        $this->usuarioModel = new Usuario();
        header('Content-Type: application/json');
    }
    
    /**
     * Listar usuarios (admin)
     * GET /api/usuarios
     */
    public function listar() {
        try {
            $usuario = AuthMiddleware::verificarAdmin();
            
            $filtros = $this->obtenerFiltros();
            $usuarios = $this->obtenerUsuarios($filtros);
            
            echo json_encode([
                'success' => true,
                'data' => $usuarios['usuarios'],
                'paginacion' => $usuarios['paginacion']
            ]);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    
    /**
     * Obtener usuario por ID
     * GET /api/usuarios/{id}
     */
    public function obtener($id) {
        try {
            $usuario = AuthMiddleware::verificar();
            
            // Usuario puede ver su propio perfil, admin puede ver todos
            if ($usuario['perfil'] !== 'admin' && $usuario['id'] != $id) {
                throw new Exception('No tienes permiso para ver este usuario');
            }
            
            $usuarioData = $this->usuarioModel->obtenerPorId($id);
            
            if (!$usuarioData) {
                throw new Exception('Usuario no encontrado');
            }
            
            // No enviar información sensible
            unset($usuarioData['password_hash']);
            unset($usuarioData['codigo_verificacion']);
            unset($usuarioData['reset_token']);
            unset($usuarioData['reset_token_expira']);
            
            echo json_encode([
                'success' => true,
                'data' => $usuarioData
            ]);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    
    /**
     * Actualizar perfil de usuario
     * PUT /api/usuarios/{id}
     */
    public function actualizar($id) {
        try {
            $usuarioAutenticado = AuthMiddleware::verificar();
            
            // Verificar permisos
            if ($usuarioAutenticado['perfil'] !== 'admin' && $usuarioAutenticado['id'] != $id) {
                throw new Exception('No tienes permiso para actualizar este usuario');
            }
            
            $datos = json_decode(file_get_contents('php://input'), true);
            
            // Validar campos permitidos
            $camposPermitidos = ['nombre', 'telefono', 'direccion'];
            if ($usuarioAutenticado['perfil'] === 'admin') {
                $camposPermitidos = array_merge($camposPermitidos, ['perfil', 'activo', 'email_verificado']);
            }
            
            $camposActualizar = [];
            foreach ($camposPermitidos as $campo) {
                if (isset($datos[$campo])) {
                    $camposActualizar[$campo] = $datos[$campo];
                }
            }
            
            if (empty($camposActualizar)) {
                throw new Exception('No se proporcionaron datos para actualizar');
            }
            
            // Actualizar usuario
            $actualizado = $this->actualizarUsuario($id, $camposActualizar);
            
            if (!$actualizado) {
                throw new Exception('No se pudo actualizar el usuario');
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Usuario actualizado exitosamente'
            ]);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    
    /**
     * Actualizar contraseña
     * PUT /api/usuarios/{id}/password
     */
    public function actualizarPassword($id) {
        try {
            $usuarioAutenticado = AuthMiddleware::verificar();
            
            // Verificar permisos
            if ($usuarioAutenticado['perfil'] !== 'admin' && $usuarioAutenticado['id'] != $id) {
                throw new Exception('No tienes permiso para actualizar esta contraseña');
            }
            
            $datos = json_decode(file_get_contents('php://input'), true);
            
            if (empty($datos['password_actual']) && $usuarioAutenticado['perfil'] !== 'admin') {
                throw new Exception('La contraseña actual es requerida');
            }
            
            if (empty($datos['password_nueva'])) {
                throw new Exception('La nueva contraseña es requerida');
            }
            
            // Validar fortaleza de contraseña
            if (strlen($datos['password_nueva']) < 6) {
                throw new Exception('La contraseña debe tener al menos 6 caracteres');
            }
            
            // Si no es admin, verificar contraseña actual
            if ($usuarioAutenticado['perfil'] !== 'admin') {
                $usuario = $this->usuarioModel->autenticar($usuarioAutenticado['email'], $datos['password_actual']);
                if (!$usuario) {
                    throw new Exception('Contraseña actual incorrecta');
                }
            }
            
            // Actualizar contraseña
            $actualizado = $this->actualizarPasswordUsuario($id, $datos['password_nueva']);
            
            if (!$actualizado) {
                throw new Exception('No se pudo actualizar la contraseña');
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Contraseña actualizada exitosamente'
            ]);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    
    /**
     * Desactivar usuario (soft delete)
     * DELETE /api/usuarios/{id}
     */
    public function desactivar($id) {
        try {
            $usuario = AuthMiddleware::verificarAdmin();
            
            // No permitir desactivarse a sí mismo
            if ($usuario['id'] == $id) {
                throw new Exception('No puedes desactivar tu propia cuenta');
            }
            
            $desactivado = $this->desactivarUsuario($id);
            
            if (!$desactivado) {
                throw new Exception('No se pudo desactivar el usuario');
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Usuario desactivado exitosamente'
            ]);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    
    /**
     * Obtener estadísticas de usuarios (admin)
     * GET /api/usuarios/estadisticas
     */
    public function estadisticas() {
        try {
            $usuario = AuthMiddleware::verificarAdmin();
            
            $estadisticas = $this->obtenerEstadisticasUsuarios();
            
            echo json_encode([
                'success' => true,
                'data' => $estadisticas
            ]);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    
    /**
     * Obtener usuarios con filtros
     */
    private function obtenerUsuarios($filtros) {
        $db = DatabaseConfig::getInstance();
        
        $sql = "SELECT SQL_CALC_FOUND_ROWS 
                id, nombre, email, perfil, fecha_registro, activo, 
                email_verificado, telefono, direccion, ultimo_login 
                FROM usuarios 
                WHERE 1=1";
        
        $params = [];
        
        // Aplicar filtros
        if (!empty($filtros['busqueda'])) {
            $sql .= " AND (nombre LIKE :busqueda OR email LIKE :busqueda2)";
            $params[':busqueda'] = "%{$filtros['busqueda']}%";
            $params[':busqueda2'] = "%{$filtros['busqueda']}%";
        }
        
        if (!empty($filtros['perfil'])) {
            $sql .= " AND perfil = :perfil";
            $params[':perfil'] = $filtros['perfil'];
        }
        
        if (isset($filtros['activo'])) {
            $sql .= " AND activo = :activo";
            $params[':activo'] = $filtros['activo'] ? 1 : 0;
        }
        
        if (isset($filtros['email_verificado'])) {
            $sql .= " AND email_verificado = :email_verificado";
            $params[':email_verificado'] = $filtros['email_verificado'] ? 1 : 0;
        }
        
        if (!empty($filtros['desde'])) {
            $sql .= " AND DATE(fecha_registro) >= :desde";
            $params[':desde'] = $filtros['desde'];
        }
        
        if (!empty($filtros['hasta'])) {
            $sql .= " AND DATE(fecha_registro) <= :hasta";
            $params[':hasta'] = $filtros['hasta'];
        }
        
        // Ordenamiento
        $orden = in_array($filtros['orden'] ?? '', ['nombre', 'email', 'fecha_registro', 'ultimo_login']) 
               ? $filtros['orden'] 
               : 'fecha_registro';
        
        $direccion = strtoupper($filtros['direccion'] ?? '') === 'ASC' ? 'ASC' : 'DESC';
        $sql .= " ORDER BY $orden $direccion";
        
        // Paginación
        $pagina = max(1, $filtros['pagina'] ?? 1);
        $limite = min(100, max(1, $filtros['limite'] ?? 20));
        $offset = ($pagina - 1) * $limite;
        
        $sql .= " LIMIT :limite OFFSET :offset";
        $params[':limite'] = $limite;
        $params[':offset'] = $offset;
        
        $stmt = $db->prepare($sql);
        
        // Vincular parámetros
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        
        $stmt->execute();
        $usuarios = $stmt->fetchAll();
        
        // Obtener total
        $stmtTotal = $db->query("SELECT FOUND_ROWS() as total");
        $total = $stmtTotal->fetch()['total'];
        
        return [
            'usuarios' => $usuarios,
            'paginacion' => [
                'pagina' => $pagina,
                'limite' => $limite,
                'total' => $total,
                'paginas' => ceil($total / $limite)
            ]
        ];
    }
    
    /**
     * Actualizar datos de usuario
     */
    private function actualizarUsuario($id, $datos) {
        $db = DatabaseConfig::getInstance();
        
        $campos = [];
        $params = [':id' => $id];
        
        foreach ($datos as $campo => $valor) {
            $campos[] = "$campo = :$campo";
            $params[":$campo"] = $valor;
        }
        
        $sql = "UPDATE usuarios SET " . implode(', ', $campos) . " WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Actualizar contraseña de usuario
     */
    private function actualizarPasswordUsuario($id, $nuevaPassword) {
        $db = DatabaseConfig::getInstance();
        
        $passwordHash = password_hash($nuevaPassword, PASSWORD_DEFAULT);
        
        $sql = "UPDATE usuarios 
                SET password_hash = :password_hash, 
                    reset_token = NULL, 
                    reset_token_expira = NULL 
                WHERE id = :id";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':password_hash' => $passwordHash,
            ':id' => $id
        ]);
        
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Desactivar usuario
     */
    private function desactivarUsuario($id) {
        $db = DatabaseConfig::getInstance();
        
        $sql = "UPDATE usuarios SET activo = 0 WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);
        
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Obtener estadísticas de usuarios
     */
    private function obtenerEstadisticasUsuarios() {
        $db = DatabaseConfig::getInstance();
        $estadisticas = [];
        
        // Total de usuarios
        $sql = "SELECT COUNT(*) as total FROM usuarios";
        $stmt = $db->query($sql);
        $estadisticas['total'] = $stmt->fetch()['total'];
        
        // Usuarios por perfil
        $sql = "SELECT perfil, COUNT(*) as cantidad 
                FROM usuarios 
                GROUP BY perfil 
                ORDER BY cantidad DESC";
        $stmt = $db->query($sql);
        $estadisticas['por_perfil'] = $stmt->fetchAll();
        
        // Usuarios activos/inactivos
        $sql = "SELECT 
                SUM(CASE WHEN activo = 1 THEN 1 ELSE 0 END) as activos,
                SUM(CASE WHEN activo = 0 THEN 1 ELSE 0 END) as inactivos
                FROM usuarios";
        $stmt = $db->query($sql);
        $estadisticas['actividad'] = $stmt->fetch();
        
        // Usuarios verificados/no verificados
        $sql = "SELECT 
                SUM(CASE WHEN email_verificado = 1 THEN 1 ELSE 0 END) as verificados,
                SUM(CASE WHEN email_verificado = 0 THEN 1 ELSE 0 END) as no_verificados
                FROM usuarios";
        $stmt = $db->query($sql);
        $estadisticas['verificacion'] = $stmt->fetch();
        
        // Registros por mes (últimos 6 meses)
        $sql = "SELECT DATE_FORMAT(fecha_registro, '%Y-%m') as mes, COUNT(*) as registros
                FROM usuarios 
                WHERE fecha_registro >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                GROUP BY DATE_FORMAT(fecha_registro, '%Y-%m')
                ORDER BY mes DESC";
        $stmt = $db->query($sql);
        $estadisticas['registros_mensuales'] = $stmt->fetchAll();
        
        // Usuarios con más pedidos (top 10)
        $sql = "SELECT u.id, u.nombre, u.email, COUNT(p.id) as total_pedidos
                FROM usuarios u
                LEFT JOIN pedidos p ON u.id = p.id_usuario
                GROUP BY u.id
                ORDER BY total_pedidos DESC
                LIMIT 10";
        $stmt = $db->query($sql);
        $estadisticas['top_clientes'] = $stmt->fetchAll();
        
        return $estadisticas;
    }
    
    /**
     * Obtener filtros de la URL
     */
    private function obtenerFiltros() {
        $filtros = [];
        
        if (!empty($_GET['busqueda'])) {
            $filtros['busqueda'] = $_GET['busqueda'];
        }
        
        if (!empty($_GET['perfil'])) {
            $filtros['perfil'] = $_GET['perfil'];
        }
        
        if (isset($_GET['activo'])) {
            $filtros['activo'] = $_GET['activo'] === 'true';
        }
        
        if (isset($_GET['email_verificado'])) {
            $filtros['email_verificado'] = $_GET['email_verificado'] === 'true';
        }
        
        if (!empty($_GET['desde'])) {
            $filtros['desde'] = $_GET['desde'];
        }
        
        if (!empty($_GET['hasta'])) {
            $filtros['hasta'] = $_GET['hasta'];
        }
        
        if (!empty($_GET['pagina'])) {
            $filtros['pagina'] = (int)$_GET['pagina'];
        }
        
        if (!empty($_GET['limite'])) {
            $filtros['limite'] = (int)$_GET['limite'];
        }
        
        if (!empty($_GET['orden'])) {
            $filtros['orden'] = $_GET['orden'];
        }
        
        if (!empty($_GET['direccion'])) {
            $filtros['direccion'] = $_GET['direccion'];
        }
        
        return $filtros;
    }
}
?>        

