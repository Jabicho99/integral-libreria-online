<?php
/**
 * Modelo Carrito - Maneja operaciones del carrito de compras
 */
class CarritoModel {
    private $db;
    
    public function __construct() {
        $this->db = DatabaseConfig::getInstance();
    }
    
    /**
     * Obtener carrito de usuario
     */
    public function obtenerPorUsuario($idUsuario) {
        try {
            $sql = "SELECT c.*, p.titulo, p.precio, p.imagen_url, p.stock as stock_disponible,
                    (p.precio * c.cantidad) as subtotal
                    FROM carrito c
                    JOIN productos p ON c.id_producto = p.id
                    WHERE c.id_usuario = :id_usuario
                    AND p.activo = 1
                    ORDER BY c.fecha_agregado DESC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id_usuario' => $idUsuario]);
            
            $items = $stmt->fetchAll();
            
            // Calcular totales
            $subtotal = 0;
            $totalItems = 0;
            
            foreach ($items as &$item) {
                $item['precio_actual'] = $item['precio'];
                $item['subtotal'] = $item['cantidad'] * $item['precio_actual'];
                $subtotal += $item['subtotal'];
                $totalItems += $item['cantidad'];
                
                // Verificar stock disponible
                if ($item['stock_disponible'] < $item['cantidad']) {
                    $item['stock_insuficiente'] = true;
                    $item['cantidad_disponible'] = $item['stock_disponible'];
                } else {
                    $item['stock_insuficiente'] = false;
                    $item['cantidad_disponible'] = $item['stock_disponible'];
                }
            }
            
            return [
                'items' => $items,
                'subtotal' => $subtotal,
                'total_items' => $totalItems,
                'impuesto' => $subtotal * TAX_RATE,
                'total' => $subtotal * (1 + TAX_RATE)
            ];
            
        } catch (PDOException $e) {
            throw new Exception("Error al obtener carrito: " . $e->getMessage());
        }
    }
    
    /**
     * Agregar producto al carrito
     */
    public function agregar($idUsuario, $idProducto, $cantidad = 1) {
        try {
            // Verificar producto
            $producto = $this->verificarProducto($idProducto);
            if (!$producto) {
                throw new Exception('Producto no disponible');
            }
            
            // Verificar stock
            if ($producto['stock'] < $cantidad) {
                throw new Exception('Stock insuficiente. Disponible: ' . $producto['stock']);
            }
            
            // Verificar si ya está en el carrito
            $sql = "SELECT id, cantidad FROM carrito 
                    WHERE id_usuario = :id_usuario AND id_producto = :id_producto";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id_usuario' => $idUsuario,
                ':id_producto' => $idProducto
            ]);
            
            $existente = $stmt->fetch();
            
            if ($existente) {
                // Actualizar cantidad
                $nuevaCantidad = $existente['cantidad'] + $cantidad;
                
                if ($producto['stock'] < $nuevaCantidad) {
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
                
            } else {
                // Agregar nuevo item
                $sql = "INSERT INTO carrito (id_usuario, id_producto, cantidad) 
                        VALUES (:id_usuario, :id_producto, :cantidad)";
                
                $stmt = $this->db->prepare($sql);
                $stmt->execute([
                    ':id_usuario' => $idUsuario,
                    ':id_producto' => $idProducto,
                    ':cantidad' => $cantidad
                ]);
            }
            
            return true;
            
        } catch (PDOException $e) {
            throw new Exception("Error al agregar al carrito: " . $e->getMessage());
        }
    }
    
    /**
     * Actualizar cantidad en carrito
     */
    public function actualizar($idCarrito, $idUsuario, $cantidad) {
        try {
            if ($cantidad <= 0) {
                return $this->eliminar($idCarrito, $idUsuario);
            }
            
            // Obtener item del carrito
            $sql = "SELECT c.*, p.stock as stock_disponible 
                    FROM carrito c
                    JOIN productos p ON c.id_producto = p.id
                    WHERE c.id = :id AND c.id_usuario = :id_usuario";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id' => $idCarrito,
                ':id_usuario' => $idUsuario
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
                ':id' => $idCarrito
            ]);
            
            return true;
            
        } catch (PDOException $e) {
            throw new Exception("Error al actualizar carrito: " . $e->getMessage());
        }
    }
    
    /**
     * Eliminar item del carrito
     */
    public function eliminar($idCarrito, $idUsuario) {
        try {
            $sql = "DELETE FROM carrito 
                    WHERE id = :id AND id_usuario = :id_usuario";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id' => $idCarrito,
                ':id_usuario' => $idUsuario
            ]);
            
            return $stmt->rowCount() > 0;
            
        } catch (PDOException $e) {
            throw new Exception("Error al eliminar del carrito: " . $e->getMessage());
        }
    }
    
    /**
     * Vaciar carrito
     */
    public function vaciar($idUsuario) {
        try {
            $sql = "DELETE FROM carrito WHERE id_usuario = :id_usuario";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id_usuario' => $idUsuario]);
            
            return true;
            
        } catch (PDOException $e) {
            throw new Exception("Error al vaciar carrito: " . $e->getMessage());
        }
    }
    
    /**
     * Sincronizar carrito local con base de datos
     */
    public function sincronizar($idUsuario, $itemsLocales) {
        try {
            $this->db->beginTransaction();
            
            // Obtener carrito actual del servidor
            $carritoActual = $this->obtenerPorUsuario($idUsuario);
            $itemsServidor = $carritoActual['items'];
            
            // Convertir a formato más manejable
            $servidorMap = [];
            foreach ($itemsServidor as $item) {
                $servidorMap[$item['id_producto']] = $item;
            }
            
            $resultados = [];
            
            // Procesar items locales
            foreach ($itemsLocales as $itemLocal) {
                $idProducto = $itemLocal['id'];
                $cantidadLocal = $itemLocal['cantidad'] ?? 1;
                
                // Verificar producto
                $producto = $this->verificarProducto($idProducto);
                if (!$producto) {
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
                        ':id_usuario' => $idUsuario,
                        ':id_producto' => $idProducto
                    ]);
                    
                    $estado = 'actualizado';
                    
                } else {
                    // Insertar si no existe
                    $sql = "INSERT INTO carrito (id_usuario, id_producto, cantidad) 
                            VALUES (:id_usuario, :id_producto, :cantidad)";
                    
                    $stmt = $this->db->prepare($sql);
                    $stmt->execute([
                        ':id_usuario' => $idUsuario,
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
            $carritoActualizado = $this->obtenerPorUsuario($idUsuario);
            
            $this->db->commit();
            
            return [
                'resultados' => $resultados,
                'carrito' => $carritoActualizado
            ];
            
        } catch (Exception $e) {
            $this->db->rollBack();
            throw new Exception("Error sincronizando carrito: " . $e->getMessage());
        }
    }
    
    /**
     * Verificar si producto está disponible
     */
    private function verificarProducto($idProducto) {
        $sql = "SELECT id, titulo, precio, stock FROM productos 
                WHERE id = :id AND activo = 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $idProducto]);
        
        return $stmt->fetch();
    }
    
    /**
     * Obtener conteo de items en carrito
     */
    public function obtenerConteo($idUsuario) {
        try {
            $sql = "SELECT SUM(cantidad) as total 
                    FROM carrito c
                    JOIN productos p ON c.id_producto = p.id
                    WHERE c.id_usuario = :id_usuario
                    AND p.activo = 1";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id_usuario' => $idUsuario]);
            
            $result = $stmt->fetch();
            return $result['total'] ?? 0;
            
        } catch (PDOException $e) {
            return 0;
        }
    }
    
    /**
     * Migrar carrito de sesión a usuario después de login
     */
    public function migrarDeSesion($idUsuario, $carritoSesion) {
        try {
            $this->db->beginTransaction();
            
            foreach ($carritoSesion as $item) {
                $idProducto = $item['id'];
                $cantidad = $item['cantidad'];
                
                // Verificar producto
                $producto = $this->verificarProducto($idProducto);
                if (!$producto) continue;
                
                // Verificar si ya está en el carrito del usuario
                $sql = "SELECT id, cantidad FROM carrito 
                        WHERE id_usuario = :id_usuario AND id_producto = :id_producto";
                
                $stmt = $this->db->prepare($sql);
                $stmt->execute([
                    ':id_usuario' => $idUsuario,
                    ':id_producto' => $idProducto
                ]);
                
                $existente = $stmt->fetch();
                
                if ($existente) {
                    // Actualizar cantidad
                    $nuevaCantidad = $existente['cantidad'] + $cantidad;
                    $nuevaCantidad = min($nuevaCantidad, $producto['stock']);
                    
                    $sql = "UPDATE carrito 
                            SET cantidad = :cantidad 
                            WHERE id = :id";
                    
                    $stmt = $this->db->prepare($sql);
                    $stmt->execute([
                        ':cantidad' => $nuevaCantidad,
                        ':id' => $existente['id']
                    ]);
                    
                } else {
                    // Agregar nuevo item
                    $cantidad = min($cantidad, $producto['stock']);
                    
                    $sql = "INSERT INTO carrito (id_usuario, id_producto, cantidad) 
                            VALUES (:id_usuario, :id_producto, :cantidad)";
                    
                    $stmt = $this->db->prepare($sql);
                    $stmt->execute([
                        ':id_usuario' => $idUsuario,
                        ':id_producto' => $idProducto,
                        ':cantidad' => $cantidad
                    ]);
                }
            }
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollBack();
            throw new Exception("Error migrando carrito: " . $e->getMessage());
        }
    }
}
?>
