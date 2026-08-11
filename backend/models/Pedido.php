<?php
/**
 * Modelo Pedido - Maneja operaciones CRUD de pedidos
 */
class Pedido {
    private $db;
    
    public function __construct() {
        $this->db = DatabaseConfig::getInstance();
    }
    
    /**
     * Crear nuevo pedido
     */
    public function crear($idUsuario, $datos) {
        try {
            // Iniciar transacción
            $this->db->beginTransaction();
            
            // Generar número de pedido (el trigger lo hará automáticamente)
            // Pero por si acaso, generamos uno manualmente
            $numeroPedido = 'PED-' . date('Y') . '-' . str_pad($this->obtenerProximoNumero(), 4, '0', STR_PAD_LEFT);
            
            // Calcular total
            $total = 0;
            $items = $datos['items'] ?? [];
            
            // Validar y calcular total
            foreach ($items as $item) {
                if (empty($item['id_producto']) || empty($item['cantidad']) || empty($item['precio_unitario'])) {
                    throw new Exception("Datos de items incompletos");
                }
                
                // Verificar stock
                if (!$this->verificarStock($item['id_producto'], $item['cantidad'])) {
                    throw new Exception("Stock insuficiente para el producto ID: " . $item['id_producto']);
                }
                
                $total += $item['precio_unitario'] * $item['cantidad'];
            }
            
            // Crear pedido
            $sql = "INSERT INTO pedidos 
                    (id_usuario, numero_pedido, estado, total, direccion_envio, 
                     metodo_pago, notas, fecha_entrega) 
                    VALUES 
                    (:id_usuario, :numero_pedido, 'pendiente', :total, :direccion_envio, 
                     :metodo_pago, :notas, :fecha_entrega)";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id_usuario' => $idUsuario,
                ':numero_pedido' => $numeroPedido,
                ':total' => $total,
                ':direccion_envio' => $datos['direccion_envio'] ?? '',
                ':metodo_pago' => $datos['metodo_pago'] ?? 'tarjeta',
                ':notas' => $datos['notas'] ?? null,
                ':fecha_entrega' => $datos['fecha_entrega'] ?? null
            ]);
            
            $idPedido = $this->db->lastInsertId();
            
            // Crear detalles del pedido
            foreach ($items as $item) {
                $this->crearDetalle($idPedido, $item);
                
                // Actualizar stock
                $this->actualizarStock($item['id_producto'], $item['cantidad']);
                
                // Registrar venta
                $this->registrarVenta($idUsuario, $idPedido, $item['id_producto'], 
                                    $item['cantidad'], $item['precio_unitario']);
            }
            
            // Confirmar transacción
            $this->db->commit();
            
            return [
                'id' => $idPedido,
                'numero_pedido' => $numeroPedido,
                'total' => $total
            ];
            
        } catch (Exception $e) {
            // Revertir en caso de error
            $this->db->rollBack();
            throw new Exception("Error al crear pedido: " . $e->getMessage());
        }
    }
    
    /**
     * Obtener pedidos de un usuario
     */
    public function obtenerPorUsuario($idUsuario, $filtros = []) {
        try {
            $sql = "SELECT p.*, 
                    (SELECT COUNT(*) FROM detalle_pedido WHERE id_pedido = p.id) as total_items
                    FROM pedidos p 
                    WHERE p.id_usuario = :id_usuario";
            
            $params = [':id_usuario' => $idUsuario];
            
            // Filtros
            if (!empty($filtros['estado'])) {
                $sql .= " AND p.estado = :estado";
                $params[':estado'] = $filtros['estado'];
            }
            
            if (!empty($filtros['desde'])) {
                $sql .= " AND DATE(p.fecha_pedido) >= :desde";
                $params[':desde'] = $filtros['desde'];
            }
            
            if (!empty($filtros['hasta'])) {
                $sql .= " AND DATE(p.fecha_pedido) <= :hasta";
                $params[':hasta'] = $filtros['hasta'];
            }
            
            // Ordenamiento
            $sql .= " ORDER BY p.fecha_pedido DESC";
            
            // Paginación
            if (isset($filtros['limite'])) {
                $sql .= " LIMIT :limite";
                $params[':limite'] = $filtros['limite'];
            }
            
            $stmt = $this->db->prepare($sql);
            
            // Vincular parámetros
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }
            
            $stmt->execute();
            $pedidos = $stmt->fetchAll();
            
            // Obtener detalles para cada pedido
            foreach ($pedidos as &$pedido) {
                $pedido['detalles'] = $this->obtenerDetalles($pedido['id']);
            }
            
            return $pedidos;
            
        } catch (PDOException $e) {
            throw new Exception("Error al obtener pedidos: " . $e->getMessage());
        }
    }
    
    /**
     * Obtener todos los pedidos (admin)
     */
    public function obtenerTodos($filtros = []) {
        try {
            $sql = "SELECT p.*, u.nombre as usuario_nombre, u.email as usuario_email,
                    (SELECT COUNT(*) FROM detalle_pedido WHERE id_pedido = p.id) as total_items
                    FROM pedidos p
                    JOIN usuarios u ON p.id_usuario = u.id
                    WHERE 1=1";
            
            $params = [];
            
            // Filtros
            if (!empty($filtros['estado'])) {
                $sql .= " AND p.estado = :estado";
                $params[':estado'] = $filtros['estado'];
            }
            
            if (!empty($filtros['id_usuario'])) {
                $sql .= " AND p.id_usuario = :id_usuario";
                $params[':id_usuario'] = $filtros['id_usuario'];
            }
            
            if (!empty($filtros['desde'])) {
                $sql .= " AND DATE(p.fecha_pedido) >= :desde";
                $params[':desde'] = $filtros['desde'];
            }
            
            if (!empty($filtros['hasta'])) {
                $sql .= " AND DATE(p.fecha_pedido) <= :hasta";
                $params[':hasta'] = $filtros['hasta'];
            }
            
            if (!empty($filtros['busqueda'])) {
                $sql .= " AND (p.numero_pedido LIKE :busqueda OR u.nombre LIKE :busqueda2 OR u.email LIKE :busqueda3)";
                $params[':busqueda'] = "%{$filtros['busqueda']}%";
                $params[':busqueda2'] = "%{$filtros['busqueda']}%";
                $params[':busqueda3'] = "%{$filtros['busqueda']}%";
            }
            
            // Ordenamiento
            $orden = $filtros['orden'] ?? 'fecha_pedido';
            $direccion = strtoupper($filtros['direccion'] ?? '') === 'ASC' ? 'ASC' : 'DESC';
            $sql .= " ORDER BY p.$orden $direccion";
            
            // Paginación
            $pagina = max(1, $filtros['pagina'] ?? 1);
            $limite = min(50, max(1, $filtros['limite'] ?? 20));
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
            $pedidos = $stmt->fetchAll();
            
            // Obtener total para paginación
            $sqlCount = "SELECT COUNT(*) as total FROM pedidos p JOIN usuarios u ON p.id_usuario = u.id";
            if (!empty($filtros)) {
                // Reconstruir condiciones WHERE sin LIMIT/OFFSET
                // (implementación simplificada)
            }
            
            // Obtener detalles para cada pedido
            foreach ($pedidos as &$pedido) {
                $pedido['detalles'] = $this->obtenerDetalles($pedido['id']);
            }
            
            return [
                'pedidos' => $pedidos,
                'paginacion' => [
                    'pagina' => $pagina,
                    'limite' => $limite,
                    'total' => 0 // Se debería calcular
                ]
            ];
            
        } catch (PDOException $e) {
            throw new Exception("Error al obtener pedidos: " . $e->getMessage());
        }
    }
    
    /**
     * Obtener pedido por ID
     */
    public function obtenerPorId($id) {
        try {
            $sql = "SELECT p.*, u.nombre as usuario_nombre, u.email as usuario_email,
                    u.telefono as usuario_telefono, u.direccion as usuario_direccion
                    FROM pedidos p
                    JOIN usuarios u ON p.id_usuario = u.id
                    WHERE p.id = :id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $id]);
            $pedido = $stmt->fetch();
            
            if (!$pedido) {
                return null;
            }
            
            // Obtener detalles
            $pedido['detalles'] = $this->obtenerDetalles($id);
            
            return $pedido;
            
        } catch (PDOException $e) {
            throw new Exception("Error al obtener pedido: " . $e->getMessage());
        }
    }
    
    /**
     * Actualizar estado de pedido
     */
    public function actualizarEstado($id, $estado, $datosAdicionales = []) {
        try {
            // Validar estado
            $estadosPermitidos = ['pendiente', 'procesando', 'enviado', 'entregado', 'cancelado'];
            if (!in_array($estado, $estadosPermitidos)) {
                throw new Exception("Estado no válido");
            }
            
            $sql = "UPDATE pedidos SET estado = :estado";
            $params = [':id' => $id, ':estado' => $estado];
            
            // Agregar campos adicionales si se proporcionan
            if (!empty($datosAdicionales['tracking_number'])) {
                $sql .= ", tracking_number = :tracking_number";
                $params[':tracking_number'] = $datosAdicionales['tracking_number'];
            }
            
            if (!empty($datosAdicionales['fecha_entrega'])) {
                $sql .= ", fecha_entrega = :fecha_entrega";
                $params[':fecha_entrega'] = $datosAdicionales['fecha_entrega'];
            }
            
            if (!empty($datosAdicionales['notas'])) {
                $sql .= ", notas = CONCAT(COALESCE(notas, ''), :nueva_nota)";
                $params[':nueva_nota'] = "\n" . date('Y-m-d H:i:s') . " - " . $datosAdicionales['notas'];
            }
            
            $sql .= " WHERE id = :id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->rowCount() > 0;
            
        } catch (PDOException $e) {
            throw new Exception("Error al actualizar estado: " . $e->getMessage());
        }
    }
    
    /**
     * Obtener detalles de un pedido
     */
    private function obtenerDetalles($idPedido) {
        try {
            $sql = "SELECT dp.*, p.titulo, p.autor, p.imagen_url
                    FROM detalle_pedido dp
                    JOIN productos p ON dp.id_producto = p.id
                    WHERE dp.id_pedido = :id_pedido";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id_pedido' => $idPedido]);
            
            return $stmt->fetchAll();
            
        } catch (PDOException $e) {
            return [];
        }
    }
    
    /**
     * Crear detalle de pedido
     */
    private function crearDetalle($idPedido, $item) {
        $sql = "INSERT INTO detalle_pedido 
                (id_pedido, id_producto, cantidad, precio_unitario) 
                VALUES (:id_pedido, :id_producto, :cantidad, :precio_unitario)";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id_pedido' => $idPedido,
            ':id_producto' => $item['id_producto'],
            ':cantidad' => $item['cantidad'],
            ':precio_unitario' => $item['precio_unitario']
        ]);
    }
    
    /**
     * Verificar stock
     */
    private function verificarStock($idProducto, $cantidad) {
        $sql = "SELECT stock FROM productos WHERE id = :id AND activo = 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $idProducto]);
        $producto = $stmt->fetch();
        
        return $producto && $producto['stock'] >= $cantidad;
    }
    
    /**
     * Actualizar stock
     */
    private function actualizarStock($idProducto, $cantidad) {
        $sql = "UPDATE productos 
                SET stock = stock - :cantidad 
                WHERE id = :id AND activo = 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id' => $idProducto,
            ':cantidad' => $cantidad
        ]);
    }
    
    /**
     * Registrar venta
     */
    private function registrarVenta($idUsuario, $idPedido, $idProducto, $cantidad, $precioUnitario) {
        $sql = "INSERT INTO ventas 
                (id_usuario, id_pedido, id_producto, cantidad, precio_unitario, fecha) 
                VALUES (:id_usuario, :id_pedido, :id_producto, :cantidad, :precio_unitario, CURDATE())";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id_usuario' => $idUsuario,
            ':id_pedido' => $idPedido,
            ':id_producto' => $idProducto,
            ':cantidad' => $cantidad,
            ':precio_unitario' => $precioUnitario
        ]);
    }
    
    /**
     * Obtener próximo número de pedido
     */
    private function obtenerProximoNumero() {
        $sql = "SELECT MAX(CAST(SUBSTRING(numero_pedido, 10) AS UNSIGNED)) as ultimo_numero 
                FROM pedidos 
                WHERE numero_pedido LIKE CONCAT('PED-', YEAR(CURDATE()), '-%')";
        
        $stmt = $this->db->query($sql);
        $result = $stmt->fetch();
        
        return ($result['ultimo_numero'] ?? 0) + 1;
    }
    
    /**
     * Obtener estadísticas de pedidos
     */
    public function obtenerEstadisticas($filtros = []) {
        try {
            $estadisticas = [];
            
            // Total de pedidos
            $sql = "SELECT COUNT(*) as total FROM pedidos WHERE 1=1";
            $params = [];
            
            if (!empty($filtros['desde'])) {
                $sql .= " AND DATE(fecha_pedido) >= :desde";
                $params[':desde'] = $filtros['desde'];
            }
            
            if (!empty($filtros['hasta'])) {
                $sql .= " AND DATE(fecha_pedido) <= :hasta";
                $params[':hasta'] = $filtros['hasta'];
            }
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $estadisticas['total_pedidos'] = $stmt->fetch()['total'];
            
            // Total ventas
            $sql = "SELECT COALESCE(SUM(total), 0) as total_ventas FROM pedidos WHERE 1=1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $estadisticas['total_ventas'] = $stmt->fetch()['total_ventas'];
            
            // Pedidos por estado
            $sql = "SELECT estado, COUNT(*) as cantidad 
                    FROM pedidos 
                    WHERE 1=1";
            
            if (!empty($filtros['desde'])) {
                $sql .= " AND DATE(fecha_pedido) >= :desde";
            }
            
            if (!empty($filtros['hasta'])) {
                $sql .= " AND DATE(fecha_pedido) <= :hasta";
            }
            
            $sql .= " GROUP BY estado ORDER BY cantidad DESC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $estadisticas['por_estado'] = $stmt->fetchAll();
            
            // Ventas por mes (últimos 6 meses)
            $sql = "SELECT DATE_FORMAT(fecha_pedido, '%Y-%m') as mes, 
                    COUNT(*) as pedidos, 
                    COALESCE(SUM(total), 0) as ventas
                    FROM pedidos 
                    WHERE fecha_pedido >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                    GROUP BY DATE_FORMAT(fecha_pedido, '%Y-%m')
                    ORDER BY mes DESC";
            
            $stmt = $this->db->query($sql);
            $estadisticas['ventas_mensuales'] = $stmt->fetchAll();
            
            // Métodos de pago más usados
            $sql = "SELECT metodo_pago, COUNT(*) as cantidad, 
                    COALESCE(SUM(total), 0) as total
                    FROM pedidos 
                    GROUP BY metodo_pago 
                    ORDER BY cantidad DESC";
            
            $stmt = $this->db->query($sql);
            $estadisticas['metodos_pago'] = $stmt->fetchAll();
            
            return $estadisticas;
            
        } catch (PDOException $e) {
            throw new Exception("Error al obtener estadísticas: " . $e->getMessage());
        }
    }
}
?>
