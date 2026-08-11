<?php
/**
 * Modelo Producto - Maneja operaciones CRUD de productos
 */
class Producto {
    private $db;
    
    public function __construct() {
        $this->db = DatabaseConfig::getInstance();
    }
    
    /**
     * Listar productos con filtros
     */
    public function listar($filtros = []) {
        try {
            // Parámetros por defecto
            $pagina = $filtros['pagina'] ?? 1;
            $limite = min(MAX_PRODUCTS_PER_PAGE, $filtros['limite'] ?? DEFAULT_PRODUCTS_PER_PAGE);
            $offset = ($pagina - 1) * $limite;
            
            // Construir consulta
            $sql = "SELECT SQL_CALC_FOUND_ROWS * FROM productos WHERE activo = 1";
            $where = [];
            $params = [];
            
            // Aplicar filtros
            if (!empty($filtros['categoria'])) {
                $where[] = "categoria = :categoria";
                $params[':categoria'] = $filtros['categoria'];
            }
            
            if (!empty($filtros['autor'])) {
                $where[] = "autor LIKE :autor";
                $params[':autor'] = "%{$filtros['autor']}%";
            }
            
            if (!empty($filtros['busqueda'])) {
                $where[] = "(titulo LIKE :busqueda OR autor LIKE :busqueda2 OR descripcion LIKE :busqueda3)";
                $params[':busqueda'] = "%{$filtros['busqueda']}%";
                $params[':busqueda2'] = "%{$filtros['busqueda']}%";
                $params[':busqueda3'] = "%{$filtros['busqueda']}%";
            }
            
            if (isset($filtros['precio_min']) && is_numeric($filtros['precio_min'])) {
                $where[] = "precio >= :precio_min";
                $params[':precio_min'] = $filtros['precio_min'];
            }
            
            if (isset($filtros['precio_max']) && is_numeric($filtros['precio_max'])) {
                $where[] = "precio <= :precio_max";
                $params[':precio_max'] = $filtros['precio_max'];
            }
            
            // Agregar condiciones WHERE
            if (!empty($where)) {
                $sql .= " AND " . implode(" AND ", $where);
            }
            
            // Ordenamiento
            $ordenCampos = ['titulo', 'precio', 'fecha_creacion', 'anio_publicacion'];
            $orden = in_array($filtros['orden'] ?? '', $ordenCampos) 
                   ? $filtros['orden'] 
                   : 'fecha_creacion';
            
            $direccion = strtoupper($filtros['direccion'] ?? '') === 'ASC' ? 'ASC' : 'DESC';
            $sql .= " ORDER BY $orden $direccion";
            
            // Paginación
            $sql .= " LIMIT :limite OFFSET :offset";
            $params[':limite'] = $limite;
            $params[':offset'] = $offset;
            
            // Ejecutar consulta
            $stmt = $this->db->prepare($sql);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }
            $stmt->execute();
            $productos = $stmt->fetchAll();
            
            // Obtener total
            $stmtTotal = $this->db->query("SELECT FOUND_ROWS() as total");
            $total = $stmtTotal->fetch()['total'];
            
            return [
                'productos' => $productos,
                'paginacion' => [
                    'pagina' => (int)$pagina,
                    'limite' => (int)$limite,
                    'total' => (int)$total,
                    'paginas' => ceil($total / $limite)
                ]
            ];
            
        } catch (PDOException $e) {
            throw new Exception("Error al listar productos: " . $e->getMessage());
        }
    }
    
    /**
     * Obtener producto por ID con información relacionada
     */
    public function obtenerPorId($id, $incluirValoraciones = true) {
        try {
            // Obtener producto
            $sql = "SELECT * FROM productos WHERE id = :id AND activo = 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $id]);
            $producto = $stmt->fetch();
            
            if (!$producto) {
                return null;
            }
            
            // Obtener valoraciones si se solicita
            if ($incluirValoraciones) {
                $producto['valoraciones'] = $this->obtenerValoraciones($id);
                $producto['valoracion_promedio'] = $this->calcularValoracionPromedio($id);
                $producto['total_valoraciones'] = count($producto['valoraciones']);
            }
            
            // Obtener productos relacionados (misma categoría)
            $producto['relacionados'] = $this->obtenerRelacionados($id, $producto['categoria']);
            
            return $producto;
            
        } catch (PDOException $e) {
            throw new Exception("Error al obtener producto: " . $e->getMessage());
        }
    }
    
    /**
     * Crear nuevo producto
     */
    public function crear($datos) {
        try {
            // Validar datos requeridos
            $camposRequeridos = ['titulo', 'precio'];
            foreach ($camposRequeridos as $campo) {
                if (empty($datos[$campo])) {
                    throw new Exception("El campo '$campo' es requerido");
                }
            }
            
            // Validar precio
            if (!is_numeric($datos['precio']) || $datos['precio'] <= 0) {
                throw new Exception("El precio debe ser un número positivo");
            }
            
            // Validar stock si se proporciona
            if (isset($datos['stock']) && (!is_numeric($datos['stock']) || $datos['stock'] < 0)) {
                throw new Exception("El stock debe ser un número no negativo");
            }
            
            // Insertar producto
            $sql = "INSERT INTO productos 
                    (titulo, autor, descripcion, anio_publicacion, categoria, 
                     precio, stock, imagen_url, isbn, editorial) 
                    VALUES 
                    (:titulo, :autor, :descripcion, :anio_publicacion, :categoria, 
                     :precio, :stock, :imagen_url, :isbn, :editorial)";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':titulo' => trim($datos['titulo']),
                ':autor' => $datos['autor'] ?? null,
                ':descripcion' => $datos['descripcion'] ?? null,
                ':anio_publicacion' => $datos['anio_publicacion'] ?? null,
                ':categoria' => $datos['categoria'] ?? 'Libros',
                ':precio' => $datos['precio'],
                ':stock' => $datos['stock'] ?? 0,
                ':imagen_url' => $datos['imagen_url'] ?? null,
                ':isbn' => $datos['isbn'] ?? null,
                ':editorial' => $datos['editorial'] ?? null
            ]);
            
            $id = $this->db->lastInsertId();
            
            // Registrar en historial de precios
            $this->registrarHistorialPrecio($id, 0, $datos['precio']);
            
            return $id;
            
        } catch (PDOException $e) {
            throw new Exception("Error al crear producto: " . $e->getMessage());
        }
    }
    
    /**
     * Actualizar producto
     */
    public function actualizar($id, $datos) {
        try {
            // Verificar que el producto existe
            $productoActual = $this->obtenerPorId($id, false);
            if (!$productoActual) {
                throw new Exception("Producto no encontrado");
            }
            
            // Construir consulta dinámica
            $campos = [];
            $params = [':id' => $id];
            
            $camposPermitidos = [
                'titulo', 'autor', 'descripcion', 'anio_publicacion', 
                'categoria', 'precio', 'stock', 'imagen_url', 'isbn', 
                'editorial', 'activo'
            ];
            
            foreach ($camposPermitidos as $campo) {
                if (array_key_exists($campo, $datos)) {
                    // Validaciones específicas
                    if ($campo === 'precio' && (!is_numeric($datos[$campo]) || $datos[$campo] <= 0)) {
                        throw new Exception("El precio debe ser un número positivo");
                    }
                    
                    if ($campo === 'stock' && (!is_numeric($datos[$campo]) || $datos[$campo] < 0)) {
                        throw new Exception("El stock debe ser un número no negativo");
                    }
                    
                    $campos[] = "$campo = :$campo";
                    $params[":$campo"] = $campo === 'titulo' ? trim($datos[$campo]) : $datos[$campo];
                }
            }
            
            if (empty($campos)) {
                throw new Exception("No se proporcionaron datos para actualizar");
            }
            
            // Actualizar producto
            $sql = "UPDATE productos SET " . implode(', ', $campos) . " WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            
            // Registrar cambio de precio en historial
            if (isset($datos['precio']) && $datos['precio'] != $productoActual['precio']) {
                $this->registrarHistorialPrecio($id, $productoActual['precio'], $datos['precio']);
            }
            
            return $stmt->rowCount() > 0;
            
        } catch (PDOException $e) {
            throw new Exception("Error al actualizar producto: " . $e->getMessage());
        }
    }
    
    /**
     * Eliminar producto (soft delete)
     */
    public function eliminar($id) {
        try {
            $sql = "UPDATE productos SET activo = 0 WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $id]);
            
            return $stmt->rowCount() > 0;
            
        } catch (PDOException $e) {
            throw new Exception("Error al eliminar producto: " . $e->getMessage());
        }
    }
    
    /**
     * Obtener productos relacionados
     */
    private function obtenerRelacionados($idProducto, $categoria, $limite = 4) {
        try {
            $sql = "SELECT id, titulo, autor, precio, imagen_url 
                    FROM productos 
                    WHERE categoria = :categoria 
                    AND id != :id 
                    AND activo = 1 
                    ORDER BY RAND() 
                    LIMIT :limite";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':categoria' => $categoria,
                ':id' => $idProducto,
                ':limite' => $limite
            ]);
            
            return $stmt->fetchAll();
            
        } catch (PDOException $e) {
            return [];
        }
    }
    
    /**
     * Obtener valoraciones del producto
     */
    private function obtenerValoraciones($idProducto) {
        try {
            $sql = "SELECT v.*, u.nombre as usuario_nombre, u.email as usuario_email
                    FROM valoraciones v
                    JOIN usuarios u ON v.id_usuario = u.id
                    WHERE v.id_producto = :id_producto
                    ORDER BY v.fecha_valoracion DESC
                    LIMIT 10";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id_producto' => $idProducto]);
            
            return $stmt->fetchAll();
            
        } catch (PDOException $e) {
            return [];
        }
    }
    
    /**
     * Calcular valoración promedio
     */
    private function calcularValoracionPromedio($idProducto) {
        try {
            $sql = "SELECT AVG(valoracion) as promedio, COUNT(*) as total
                    FROM valoraciones 
                    WHERE id_producto = :id_producto";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id_producto' => $idProducto]);
            $result = $stmt->fetch();
            
            return [
                'promedio' => round($result['promedio'] ?? 0, 1),
                'total' => $result['total'] ?? 0
            ];
            
        } catch (PDOException $e) {
            return ['promedio' => 0, 'total' => 0];
        }
    }
    
    /**
     * Registrar cambio de precio en historial
     */
    private function registrarHistorialPrecio($idProducto, $precioAnterior, $precioNuevo, $idUsuario = null) {
        try {
            $sql = "INSERT INTO historial_precios 
                    (id_producto, precio_anterior, precio_nuevo, id_usuario) 
                    VALUES (:id_producto, :precio_anterior, :precio_nuevo, :id_usuario)";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id_producto' => $idProducto,
                ':precio_anterior' => $precioAnterior,
                ':precio_nuevo' => $precioNuevo,
                ':id_usuario' => $idUsuario
            ]);
            
        } catch (PDOException $e) {
            // No lanzar error, solo log
            error_log("Error registrando historial de precio: " . $e->getMessage());
        }
    }
    
    /**
     * Actualizar stock después de una venta
     */
    public function actualizarStock($id, $cantidadVendida) {
        try {
            $sql = "UPDATE productos 
                    SET stock = GREATEST(0, stock - :cantidad) 
                    WHERE id = :id AND activo = 1";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id' => $id,
                ':cantidad' => $cantidadVendida
            ]);
            
            return $stmt->rowCount() > 0;
            
        } catch (PDOException $e) {
            throw new Exception("Error al actualizar stock: " . $e->getMessage());
        }
    }
    
    /**
     * Verificar stock disponible
     */
    public function verificarStock($id, $cantidadRequerida) {
        try {
            $sql = "SELECT stock FROM productos WHERE id = :id AND activo = 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $id]);
            $producto = $stmt->fetch();
            
            return $producto ? ($producto['stock'] >= $cantidadRequerida) : false;
            
        } catch (PDOException $e) {
            throw new Exception("Error al verificar stock: " . $e->getMessage());
        }
    }
    
    /**
     * Obtener estadísticas de productos
     */
    public function obtenerEstadisticas() {
        try {
            $estadisticas = [];
            
            // Total de productos
            $sql = "SELECT COUNT(*) as total FROM productos WHERE activo = 1";
            $stmt = $this->db->query($sql);
            $estadisticas['total'] = $stmt->fetch()['total'];
            
            // Total por categoría
            $sql = "SELECT categoria, COUNT(*) as cantidad 
                    FROM productos 
                    WHERE activo = 1 
                    GROUP BY categoria 
                    ORDER BY cantidad DESC";
            $stmt = $this->db->query($sql);
            $estadisticas['por_categoria'] = $stmt->fetchAll();
            
            // Stock bajo (menos de 10 unidades)
            $sql = "SELECT COUNT(*) as bajo_stock 
                    FROM productos 
                    WHERE activo = 1 AND stock > 0 AND stock <= 10";
            $stmt = $this->db->query($sql);
            $estadisticas['bajo_stock'] = $stmt->fetch()['bajo_stock'];
            
            // Sin stock
            $sql = "SELECT COUNT(*) as sin_stock 
                    FROM productos 
                    WHERE activo = 1 AND stock = 0";
            $stmt = $this->db->query($sql);
            $estadisticas['sin_stock'] = $stmt->fetch()['sin_stock'];
            
            // Productos más caros
            $sql = "SELECT id, titulo, precio 
                    FROM productos 
                    WHERE activo = 1 
                    ORDER BY precio DESC 
                    LIMIT 5";
            $stmt = $this->db->query($sql);
            $estadisticas['mas_caros'] = $stmt->fetchAll();
            
            return $estadisticas;
            
        } catch (PDOException $e) {
            throw new Exception("Error al obtener estadísticas: " . $e->getMessage());
        }
    }
}
?>
