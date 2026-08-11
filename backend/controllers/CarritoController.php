<?php
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../models/Producto.php';

/**
 * Controlador del Carrito - Maneja operaciones del carrito de compras
 */
class CarritoController {
    private $db;
    private $productoModel;
    
    public function __construct() {
        $this->db = DatabaseConfig::getInstance();
        $this->productoModel = new Producto();
        header('Content-Type: application/json');
    }
    
    /**
     * Obtener carrito del usuario
     * GET /api/carrito
     */
    public function obtener() {
        try {
            $usuario = AuthMiddleware::verificar();
            
            $sql = "SELECT c.*, p.titulo, p.imagen_url, p.stock as stock_disponible
                    FROM carrito c
                    JOIN productos p ON c.id_producto = p.id
                    WHERE c.id_usuario = :id_usuario
                    AND p.activo = 1
                    ORDER BY c.fecha_agregado DESC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id_usuario' => $usuario['id']]);
            $items = $stmt->fetchAll();
            
            // Calcular totales
            $subtotal = 0;
            $totalItems = 0;
            
            foreach ($items as $item) {
                $item['subtotal'] = $item['cantidad'] * $this->obtenerPrecioActual($item['id_producto']);
                $subtotal += $item['subtotal'];
                $totalItems += $item['cantidad'];
            }
            
            echo json_encode([
                'success' => true,
                'data' => [
                    'items' => $items,
                    'subtotal' => $subtotal,
                    'total_items' => $totalItems,
                    'impuesto' => $subtotal * TAX_RATE,
                    'total' => $subtotal * (1 + TAX_RATE)
                ]
            ]);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    
    /**
     * Agregar producto al carrito
     * POST /api/carrito
     */
    public function agregar() {
        try {
            $usuario = AuthMiddleware::verificar();
            
            $datos = json_decode(file_get_contents('php://input'), true);
            
            // Validar datos
            if (empty($datos['id_producto'])) {
                throw new Exception('ID de producto es requerido');
            }
            
            $cantidad = max(1, $datos['cantidad'] ?? 1);
            $idProducto = (int)$datos['id_producto'];
            
            // Verificar que el producto existe y tiene stock
            $producto = $this->productoModel->obtenerPorId($idProducto, false);
            if (!$producto || !$producto['activo']) {
                throw new Exception('Producto no disponible');
            }
            
            // Verificar stock
            if (!$this->productoModel->verificarStock($idProducto, $cantidad)) {
                throw new Exception('Stock insuficiente');
            }
            
            // Verificar si ya está en el carrito
            $sql = "SELECT id, cantidad FROM carrito 
                    WHERE id_usuario = :id_usuario AND id_producto = :id_producto";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id_usuario' => $usuario['id'],
                ':id_producto' => $idProducto
            ]);
            
            $existente = $stmt->fetch();
            
            if ($existente) {
                // Actualizar cantidad
                $nuevaCantidad = $existente['cantidad'] + $cantidad;
                
                // Verificar stock con nueva cantidad
                if (!$this->productoModel->verificarStock($idProducto, $nuevaCantidad)) {
                    throw new Exception('Stock insuficiente para la cantidad solicitada');
                }
                
                $sql = "UPDATE carrito 
                        SET cantidad = :cantidad, fecha_agregado = NOW() 
                        WHERE id = :id";
                
                $stmt = $this->db->prepare($sql);
                $stmt->execute([
                    ':cantidad' => $nuevaCantidad,
                    ':id' => $existente['id']
                ]);
                
                $mensaje = 'Cantidad actualizada en el carrito';
                
            } else {
                // Agregar nuevo item
                $sql = "INSERT INTO carrito (id_usuario, id_producto, cantidad) 
                        VALUES (:id_usuario, :id_producto, :cantidad)";
                
                $stmt = $this->db->prepare($sql);
                $stmt->execute([
                    ':id_usuario' => $usuario['id'],
                    ':id_producto' => $idProducto,
                    ':cantidad' => $cantidad
                ]);
                
                $mensaje = 'Producto agregado al carrito';
            }
            
            echo json_encode([
                'success' => true,
                'message' => $mensaje
            ]);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    
    /**
     * Actualizar cantidad en carrito
     * PUT /api/carrito/{id}
     */
    public function actualizar($id) {
        try {
            $usuario = AuthMiddleware::verificar();
            
            $datos = json_decode(file_get_contents('php://input'), true);
            $cantidad = $datos['cantidad'] ?? 1;
            
            if ($cantidad <= 0) {
                // Si cantidad es 0, eliminar del carrito
                return $this->eliminar($id);
            }
            
            // Verificar que el item pertenece al usuario
            $sql = "SELECT c.*, p.stock as stock_disponible 
                    FROM carrito c
                    JOIN productos p ON c.id_producto = p.id
                    WHERE c.id = :id AND c.id_usuario = :id_usuario";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id' => $id,
                ':id_usuario' => $usuario['id']
            ]);
            
            $item = $stmt->fetch();
            
            if (!$item) {
                throw new Exception('Item no encontrado en el carrito');
            }
            
            // Verificar stock
            if ($cantidad > $item['stock_disponible']) {
                throw new Exception('Stock insuficiente. Máximo disponible: ' . $item['stock_disponible']);
            }
            
            // Actualizar cantidad
            $sql = "UPDATE carrito SET cantidad = :cantidad WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':cantidad' => $cantidad,
                ':id' => $id
            ]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Cantidad actualizada'
            ]);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    
    /**
     * Eliminar item del carrito
     * DELETE /api/carrito/{id}
     */
    public function eliminar($id) {
        try {
            $usuario = AuthMiddleware::verificar();
            
            $sql = "DELETE FROM carrito 
                    WHERE id = :id AND id_usuario = :id_usuario";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id' => $id,
                ':id_usuario' => $usuario['id']
            ]);
            
            if ($stmt->rowCount() > 0) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Producto eliminado del carrito'
                ]);
            } else {
                throw new Exception('Item no encontrado en el carrito');
            }
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    
    /**
     * Vaciar carrito
     * DELETE /api/carrito
     */
    public function vaciar() {
        try {
            $usuario = AuthMiddleware::verificar();
            
            $sql = "DELETE FROM carrito WHERE id_usuario = :id_usuario";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id_usuario' => $usuario['id']]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Carrito vaciado'
            ]);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    
    /**
     * Sincronizar carrito local con servidor
     * POST /api/carrito/sincronizar
     */
    public function sincronizar() {
        try {
            $usuario = AuthMiddleware::verificar();
            
            $datos = json_decode(file_get_contents('php://input'), true);
            $itemsLocales = $datos['items'] ?? [];
            
            // Obtener carrito actual del servidor
            $sql = "SELECT * FROM carrito WHERE id_usuario = :id_usuario";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id_usuario' => $usuario['id']]);
            $itemsServidor = $stmt->fetchAll();
            
            // Convertir a formato más manejable
            $servidorMap = [];
            foreach ($itemsServidor as $item) {
                $servidorMap[$item['id_producto']] = $item;
            }
            
            // Procesar items locales
            $resultados = [];
            
            foreach ($itemsLocales as $itemLocal) {
                $idProducto = $itemLocal['id'];
                $cantidadLocal = $itemLocal['cantidad'] ?? 1;
                
                // Verificar producto
                $producto = $this->productoModel->obtenerPorId($idProducto, false);
                if (!$producto || !$producto['activo']) {
                    $resultados[] = [
                        'id_producto' => $idProducto,
                        'estado' => 'error',
                        'mensaje' => 'Producto no disponible'
                    ];
                    continue;
                }
                
                // Verificar stock
                $stockDisponible = $producto['stock'];
                $cantidadFinal = min($cantidadLocal, $stockDisponible);
                
                if ($cantidadFinal <= 0) {
                    $resultados[] = [
                        'id_producto' => $idProducto,
                        'estado' => 'error',
                        'mensaje' => 'Sin stock disponible'
                    ];
                    continue;
                }
                
                if (isset($servidorMap[$idProducto])) {
                    // Actualizar si ya existe
                    $sql = "UPDATE carrito 
                            SET cantidad = :cantidad 
                            WHERE id_usuario = :id_usuario AND id_producto = :id_producto";
                    
                    $stmt = $this->db->prepare($sql);
                    $stmt->execute([
                        ':cantidad' => $cantidadFinal,
                        ':id_usuario' => $usuario['id'],
                        ':id_producto' => $idProducto
                    ]);
                    
                    $estado = 'actualizado';
                    
                } else {
                    // Insertar si no existe
                    $sql = "INSERT INTO carrito (id_usuario, id_producto, cantidad) 
                            VALUES (:id_usuario, :id_producto, :cantidad)";
                    
                    $stmt = $this->db->prepare($sql);
                    $stmt->execute([
                        ':id_usuario' => $usuario['id'],
                        ':id_producto' => $idProducto,
                        ':cantidad' => $cantidadFinal
                    ]);
                    
                    $estado = 'agregado';
                }
                
                $resultados[] = [
                    'id_producto' => $idProducto,
                    'estado' => $estado,
                    'cantidad' => $cantidadFinal,
                    'mensaje' => $cantidadLocal > $stockDisponible 
                               ? "Stock limitado. Se agregaron $cantidadFinal unidades" 
                               : 'Producto sincronizado'
                ];
            }
            
            // Obtener carrito actualizado
            $carritoActualizado = $this->obtenerCarritoCompleto($usuario['id']);
            
            echo json_encode([
                'success' => true,
                'message' => 'Carrito sincronizado',
                'resultados' => $resultados,
                'carrito' => $carritoActualizado
            ]);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    
    /**
     * Obtener precio actual de producto
     */
    private function obtenerPrecioActual($idProducto) {
        $sql = "SELECT precio FROM productos WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $idProducto]);
        $result = $stmt->fetch();
        return $result['precio'] ?? 0;
    }
    
    /**
     * Obtener carrito completo
     */
    private function obtenerCarritoCompleto($idUsuario) {
        $sql = "SELECT c.*, p.titulo, p.imagen_url, p.precio, p.stock as stock_disponible
                FROM carrito c
                JOIN productos p ON c.id_producto = p.id
                WHERE c.id_usuario = :id_usuario
                AND p.activo = 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id_usuario' => $idUsuario]);
        
        return $stmt->fetchAll();
    }
}
?>
