<?php
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

/**
 * Controlador de Valoraciones - Maneja valoraciones de productos
 */
class ValoracionController {
    private $db;
    
    public function __construct() {
        $this->db = DatabaseConfig::getInstance();
        header('Content-Type: application/json');
    }
    
    /**
     * Obtener valoraciones de un producto
     * GET /api/productos/{id}/valoraciones
     */
    public function listar($idProducto) {
        try {
            $filtros = $this->obtenerFiltros();
            
            $valoraciones = $this->obtenerValoraciones($idProducto, $filtros);
            
            echo json_encode([
                'success' => true,
                'data' => $valoraciones['valoraciones'],
                'paginacion' => $valoraciones['paginacion'],
                'estadisticas' => $this->obtenerEstadisticasValoraciones($idProducto)
            ]);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    
    /**
     * Crear valoración
     * POST /api/productos/{id}/valoraciones
     */
    public function crear($idProducto) {
        try {
            $usuario = AuthMiddleware::verificar();
            
            $datos = json_decode(file_get_contents('php://input'), true);
            
            // Validar datos
            if (!isset($datos['valoracion']) || !is_numeric($datos['valoracion'])) {
                throw new Exception('La valoración es requerida y debe ser un número');
            }
            
            $valoracion = (int)$datos['valoracion'];
            if ($valoracion < 1 || $valoracion > 5) {
                throw new Exception('La valoración debe estar entre 1 y 5');
            }
            
            // Verificar si el usuario ya valoró este producto
            $sql = "SELECT id FROM valoraciones 
                    WHERE id_usuario = :id_usuario AND id_producto = :id_producto";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id_usuario' => $usuario['id'],
                ':id_producto' => $idProducto
            ]);
            
            if ($stmt->fetch()) {
                throw new Exception('Ya has valorado este producto');
            }
            
            // Verificar que el usuario haya comprado el producto
            if (!$this->verificarCompraProducto($usuario['id'], $idProducto)) {
                throw new Exception('Debes haber comprado este producto para valorarlo');
            }
            
            // Crear valoración
            $sql = "INSERT INTO valoraciones 
                    (id_usuario, id_producto, valoracion, comentario) 
                    VALUES (:id_usuario, :id_producto, :valoracion, :comentario)";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id_usuario' => $usuario['id'],
                ':id_producto' => $idProducto,
                ':valoracion' => $valoracion,
                ':comentario' => $datos['comentario'] ?? null
            ]);
            
            $idValoracion = $this->db->lastInsertId();
            
            echo json_encode([
                'success' => true,
                'message' => 'Valoración creada exitosamente',
                'id' => $idValoracion
            ]);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    
    /**
     * Actualizar valoración
     * PUT /api/valoraciones/{id}
     */
    public function actualizar($id) {
        try {
            $usuario = AuthMiddleware::verificar();
            
            $datos = json_decode(file_get_contents('php://input'), true);
            
            // Verificar que la valoración pertenece al usuario
            $sql = "SELECT id FROM valoraciones 
                    WHERE id = :id AND id_usuario = :id_usuario";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id' => $id,
                ':id_usuario' => $usuario['id']
            ]);
            
            if (!$stmt->fetch()) {
                throw new Exception('Valoración no encontrada o no tienes permiso');
            }
            
            // Validar datos
            $camposActualizar = [];
            if (isset($datos['valoracion'])) {
                $valoracion = (int)$datos['valoracion'];
                if ($valoracion < 1 || $valoracion > 5) {
                    throw new Exception('La valoración debe estar entre 1 y 5');
                }
                $camposActualizar['valoracion'] = $valoracion;
            }
            
            if (isset($datos['comentario'])) {
                $camposActualizar['comentario'] = $datos['comentario'];
            }
            
            if (empty($camposActualizar)) {
                throw new Exception('No se proporcionaron datos para actualizar');
            }
            
            // Actualizar valoración
            $sql = "UPDATE valoraciones SET ";
            $params = [':id' => $id];
            
            $updates = [];
            foreach ($camposActualizar as $campo => $valor) {
                $updates[] = "$campo = :$campo";
                $params[":$campo"] = $valor;
            }
            
            $sql .= implode(', ', $updates) . " WHERE id = :id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            
            echo json_encode([
                'success' => true,
                'message' => 'Valoración actualizada exitosamente'
            ]);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    
    /**
     * Eliminar valoración
     * DELETE /api/valoraciones/{id}
     */
    public function eliminar($id) {
        try {
            $usuario = AuthMiddleware::verificar();
            
            // Verificar permisos (usuario puede eliminar sus valoraciones, admin puede eliminar cualquier)
            $sql = "SELECT id FROM valoraciones WHERE id = :id";
            $params = [':id' => $id];
            
            if ($usuario['perfil'] !== 'admin') {
                $sql .= " AND id_usuario = :id_usuario";
                $params[':id_usuario'] = $usuario['id'];
            }
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            
            if (!$stmt->fetch()) {
                throw new Exception('Valoración no encontrada o no tienes permiso');
            }
            
            // Eliminar valoración
            $sql = "DELETE FROM valoraciones WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $id]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Valoración eliminada exitosamente'
            ]);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    
    /**
     * Obtener valoraciones recientes (admin)
     * GET /api/valoraciones/recientes
     */
    public function recientes() {
        try {
            $usuario = AuthMiddleware::verificarAdmin();
            
            $limite = min(20, max(5, $_GET['limite'] ?? 10));
            
            $sql = "SELECT v.*, u.nombre as usuario_nombre, p.titulo as producto_titulo
                    FROM valoraciones v
                    JOIN usuarios u ON v.id_usuario = u.id
                    JOIN productos p ON v.id_producto = p.id
                    ORDER BY v.fecha_valoracion DESC
                    LIMIT :limite";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':limite' => $limite]);
            
            $valoraciones = $stmt->fetchAll();
            
            echo json_encode([
                'success' => true,
                'data' => $valoraciones
            ]);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    
    /**
     * Obtener valoraciones con filtros
     */
    private function obtenerValoraciones($idProducto, $filtros) {
        $sql = "SELECT SQL_CALC_FOUND_ROWS 
                v.*, u.nombre as usuario_nombre, u.email as usuario_email
                FROM valoraciones v
                JOIN usuarios u ON v.id_usuario = u.id
                WHERE v.id_producto = :id_producto";
        
        $params = [':id_producto' => $idProducto];
        
        // Filtros
        if (!empty($filtros['valoracion_min'])) {
            $sql .= " AND v.valoracion >= :valoracion_min";
            $params[':valoracion_min'] = $filtros['valoracion_min'];
        }
        
        if (!empty($filtros['valoracion_max'])) {
            $sql .= " AND v.valoracion <= :valoracion_max";
            $params[':valoracion_max'] = $filtros['valoracion_max'];
        }
        
        if (!empty($filtros['con_comentario'])) {
            $sql .= " AND v.comentario IS NOT NULL AND v.comentario != ''";
        }
        
        // Ordenamiento
        $orden = $filtros['orden'] ?? 'fecha_valoracion';
        $direccion = strtoupper($filtros['direccion'] ?? '') === 'ASC' ? 'ASC' : 'DESC';
        $sql .= " ORDER BY v.$orden $direccion";
        
        // Paginación
        $pagina = max(1, $filtros['pagina'] ?? 1);
        $limite = min(50, max(1, $filtros['limite'] ?? 10));
        $offset = ($pagina - 1) * $limite;
        
        $sql .= " LIMIT :limite OFFSET :offset";
        $params[':limite'] = $limite;
        $params[':offset'] = $offset;
        
        $stmt = $this->db->prepare($sql);
        
        // Vincular parámetros
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        
        $stmt->execute();
        $valoraciones = $stmt->fetchAll();
        
        // Obtener total
        $stmtTotal = $this->db->query("SELECT FOUND_ROWS() as total");
        $total = $stmtTotal->fetch()['total'];
        
        return [
            'valoraciones' => $valoraciones,
            'paginacion' => [
                'pagina' => $pagina,
                'limite' => $limite,
                'total' => $total,
                'paginas' => ceil($total / $limite)
            ]
        ];
    }
    
    /**
     * Verificar si usuario compró el producto
     */
    private function verificarCompraProducto($idUsuario, $idProducto) {
        $sql = "SELECT COUNT(*) as count
                FROM detalle_pedido dp
                JOIN pedidos p ON dp.id_pedido = p.id
                WHERE p.id_usuario = :id_usuario 
                AND dp.id_producto = :id_producto
                AND p.estado NOT IN ('pendiente', 'cancelado')";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id_usuario' => $idUsuario,
            ':id_producto' => $idProducto
        ]);
        
        $result = $stmt->fetch();
        return $result['count'] > 0;
    }
    
    /**
     * Obtener estadísticas de valoraciones
     */
    private function obtenerEstadisticasValoraciones($idProducto) {
        $sql = "SELECT 
                COUNT(*) as total,
                AVG(valoracion) as promedio,
                SUM(CASE WHEN valoracion = 5 THEN 1 ELSE 0 END) as cinco_estrellas,
                SUM(CASE WHEN valoracion = 4 THEN 1 ELSE 0 END) as cuatro_estrellas,
                SUM(CASE WHEN valoracion = 3 THEN 1 ELSE 0 END) as tres_estrellas,
                SUM(CASE WHEN valoracion = 2 THEN 1 ELSE 0 END) as dos_estrellas,
                SUM(CASE WHEN valoracion = 1 THEN 1 ELSE 0 END) as una_estrella
                FROM valoraciones 
                WHERE id_producto = :id_producto";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id_producto' => $idProducto]);
        $result = $stmt->fetch();
        
        if ($result['total'] > 0) {
            $result['promedio'] = round($result['promedio'], 1);
            
            // Calcular porcentajes
            $result['porcentaje_5'] = round(($result['cinco_estrellas'] / $result['total']) * 100, 1);
            $result['porcentaje_4'] = round(($result['cuatro_estrellas'] / $result['total']) * 100, 1);
            $result['porcentaje_3'] = round(($result['tres_estrellas'] / $result['total']) * 100, 1);
            $result['porcentaje_2'] = round(($result['dos_estrellas'] / $result['total']) * 100, 1);
            $result['porcentaje_1'] = round(($result['una_estrella'] / $result['total']) * 100, 1);
        }
        
        return $result;
    }
    
    /**
     * Obtener filtros de la URL
     */
    private function obtenerFiltros() {
        $filtros = [];
        
        if (!empty($_GET['valoracion_min'])) {
            $filtros['valoracion_min'] = (int)$_GET['valoracion_min'];
        }
        
        if (!empty($_GET['valoracion_max'])) {
            $filtros['valoracion_max'] = (int)$_GET['valoracion_max'];
        }
        
        if (isset($_GET['con_comentario'])) {
            $filtros['con_comentario'] = $_GET['con_comentario'] === 'true';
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
