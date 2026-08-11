<?php
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

/**
 * Controlador de Productos - CRUD completo
 */
class ProductoController {
    private $db;
    
    public function __construct() {
        $this->db = DatabaseConfig::getInstance();
        header('Content-Type: application/json');
    }
    
    /**
     * Listar productos (público)
     * GET /api/productos
     */

    public function buscar() {
        try {
            $termino = $_GET['q'] ?? $_GET['termino'] ?? $_GET['busqueda'] ?? '';
            
            if (empty($termino)) {
                echo json_encode([
                    'success' => true,
                    'data' => [],
                    'message' => 'Ingresa un término de búsqueda'
                ]);
                return;
            }
            
            // **VERSIÓN SIMPLIFICADA Y CORREGIDA:**
            $terminoBusqueda = "%" . $termino . "%";
            $terminoExacto = $termino . "%";
            
            $sql = "SELECT * FROM productos 
                    WHERE activo = 1 
                    AND (
                        titulo LIKE ? 
                        OR autor LIKE ? 
                        OR descripcion LIKE ? 
                        OR categoria LIKE ?
                    )
                    ORDER BY 
                        CASE 
                            WHEN titulo LIKE ? THEN 1
                            WHEN autor LIKE ? THEN 2
                            WHEN categoria LIKE ? THEN 3
                            ELSE 4
                        END,
                        fecha_creacion DESC
                    LIMIT 50";
            
            $stmt = $this->db->prepare($sql);
            
            // Los primeros 4 parámetros son para la cláusula WHERE
            $stmt->bindValue(1, $terminoBusqueda);
            $stmt->bindValue(2, $terminoBusqueda);
            $stmt->bindValue(3, $terminoBusqueda);
            $stmt->bindValue(4, $terminoBusqueda);
            
            // Los siguientes 3 parámetros son para el ORDER BY
            $stmt->bindValue(5, $terminoExacto);
            $stmt->bindValue(6, $terminoExacto);
            $stmt->bindValue(7, $terminoExacto);
            
            $stmt->execute();
            
            $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'data' => $productos,
                'termino' => $termino,
                'total' => count($productos)
            ]);
            
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Error en la búsqueda',
                'message' => $e->getMessage()
            ]);
        }
    }
    public function listar() {
        try {
            // Obtener parámetros
            $pagina = isset($_GET['pagina']) ? max(1, (int)$_GET['pagina']) : 1;
            $limite = isset($_GET['limite']) ? min(50, max(1, (int)$_GET['limite'])) : 12;
            $categoria = $_GET['categoria'] ?? '';
            $busqueda = $_GET['busqueda'] ?? '';
            $precio_min = isset($_GET['precio_min']) ? (float)$_GET['precio_min'] : 0;
            $precio_max = isset($_GET['precio_max']) ? (float)$_GET['precio_max'] : 1000;
            $orden = $_GET['orden'] ?? 'fecha_creacion';
            $direccion = $_GET['direccion'] ?? 'DESC';
            
            // Preparar consulta base
            $where = "WHERE activo = 1";
            $params = [];
            
            if (!empty($categoria)) {
                $where .= " AND categoria = :categoria";
                $params[':categoria'] = $categoria;
            }
            
            if (!empty($busqueda)) {
                $where .= " AND (titulo LIKE :busqueda OR autor LIKE :busqueda OR descripcion LIKE :busqueda)";
                $params[':busqueda'] = "%{$busqueda}%";
            }
            
            // Filtro por precio
            if ($precio_min > 0) {
                $where .= " AND precio >= :precio_min";
                $params[':precio_min'] = $precio_min;
            }
            
            if ($precio_max < 1000) {
                $where .= " AND precio <= :precio_max";
                $params[':precio_max'] = $precio_max;
            }
            
            // Consulta para contar total
            $sqlCount = "SELECT COUNT(*) as total FROM productos $where";
            $stmtCount = $this->db->prepare($sqlCount);
            
            foreach ($params as $key => $value) {
                $stmtCount->bindValue($key, $value);
            }
            
            $stmtCount->execute();
            $total = (int)$stmtCount->fetch()['total'];
            
            // Consulta para obtener datos con paginación
            $ordenSQL = in_array($orden, ['titulo', 'precio', 'fecha_creacion', 'stock']) ? $orden : 'fecha_creacion';
            $direccionSQL = strtoupper($direccion) === 'ASC' ? 'ASC' : 'DESC';
            
            $offset = ($pagina - 1) * $limite;
            $sqlData = "SELECT * FROM productos $where 
                    ORDER BY $ordenSQL $direccionSQL 
                    LIMIT :limite OFFSET :offset";
            
            // Agregar parámetros de paginación
            $params[':limite'] = $limite;
            $params[':offset'] = $offset;
            
            $stmtData = $this->db->prepare($sqlData);
            
            foreach ($params as $key => $value) {
                $type = PDO::PARAM_STR;
                if ($key === ':limite' || $key === ':offset') {
                    $type = PDO::PARAM_INT;
                } elseif (strpos($key, 'precio') !== false) {
                    $type = PDO::PARAM_STR; // Los decimales se pasan como string
                }
                $stmtData->bindValue($key, $value, $type);
            }
            
            $stmtData->execute();
            $productos = $stmtData->fetchAll(PDO::FETCH_ASSOC);
            
            // Responder
            echo json_encode([
                'success' => true,
                'data' => $productos,
                'paginacion' => [
                    'pagina' => $pagina,
                    'limite' => $limite,
                    'total' => $total,
                    'paginas' => $total > 0 ? ceil($total / $limite) : 0
                ],
                'filtros_aplicados' => [
                    'busqueda' => $busqueda,
                    'categoria' => $categoria,
                    'precio_min' => $precio_min,
                    'precio_max' => $precio_max
                ]
            ]);
            
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Error en la base de datos',
                'debug' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Obtener un producto por ID
     * GET /api/productos/{id}
     */
    public function obtener($id) {
        try {
            $sql = "SELECT * FROM productos WHERE id = :id AND activo = 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $id]);
            $producto = $stmt->fetch();
            
            if (!$producto) {
                http_response_code(404);
                echo json_encode(['error' => 'Producto no encontrado']);
                return;
            }
            
            // Obtener valoraciones del producto
            $sqlValoraciones = "SELECT v.*, u.nombre as usuario_nombre 
                               FROM valoraciones v 
                               JOIN usuarios u ON v.id_usuario = u.id 
                               WHERE v.id_producto = :id 
                               ORDER BY v.fecha_valoracion DESC 
                               LIMIT 10";
            
            $stmtVal = $this->db->prepare($sqlValoraciones);
            $stmtVal->execute([':id' => $id]);
            $valoraciones = $stmtVal->fetchAll();
            
            $producto['valoraciones'] = $valoraciones;
            $producto['valoracion_promedio'] = $this->calcularPromedioValoraciones($id);
            
            echo json_encode(['success' => true, 'data' => $producto]);
            
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
 * Listar productos en oferta
 * GET /api/productos/ofertas
 */
    public function ofertas() {
        try {
            $params = $this->obtenerParametros();
            
            // Consulta específica para ofertas
            $sql = "SELECT * FROM productos 
                    WHERE activo = 1 
                    AND (
                        titulo LIKE '%oferta%' OR 
                        titulo LIKE '%promo%' OR 
                        titulo LIKE '%descuento%' OR 
                        descripcion LIKE '%oferta%' OR 
                        descripcion LIKE '%promoción%' OR 
                        categoria = 'Ofertas' OR
                        precio < 30 OR
                        stock < 10
                    )";
            
            // Ordenamiento
            $orden = in_array($params['orden'], ['titulo', 'precio', 'fecha_creacion']) 
                ? $params['orden'] 
                : 'fecha_creacion';
            $direccion = strtoupper($params['direccion']) === 'ASC' ? 'ASC' : 'DESC';
            $sql .= " ORDER BY $orden $direccion";
            
            // Paginación
            $pagina = max(1, (int)($params['pagina'] ?? 1));
            $limite = min(50, max(1, (int)($params['limite'] ?? 12)));
            $offset = ($pagina - 1) * $limite;
            $sql .= " LIMIT :limite OFFSET :offset";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Contar total
            $sqlCount = "SELECT COUNT(*) as total FROM productos 
                        WHERE activo = 1 
                        AND (
                            titulo LIKE '%oferta%' OR 
                            titulo LIKE '%promo%' OR 
                            titulo LIKE '%descuento%' OR 
                            descripcion LIKE '%oferta%' OR 
                            descripcion LIKE '%promoción%' OR 
                            categoria = 'Ofertas' OR
                            precio < 30 OR
                            stock < 10
                        )";
            
            $stmtCount = $this->db->prepare($sqlCount);
            $stmtCount->execute();
            $total = $stmtCount->fetch()['total'];
            
            echo json_encode([
                'success' => true,
                'data' => $productos,
                'paginacion' => [
                    'pagina' => $pagina,
                    'limite' => $limite,
                    'total' => $total,
                    'paginas' => ceil($total / $limite)
                ]
            ]);
            
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    
    /**
     * Crear producto (admin)
     * POST /api/productos
     */
    public function crear() {
        try {
            // Verificar que sea admin
            $usuario = AuthMiddleware::verificarAdmin();
            
            $datos = json_decode(file_get_contents('php://input'), true);
            
            // Validar datos requeridos
            $camposRequeridos = ['titulo', 'precio'];
            foreach ($camposRequeridos as $campo) {
                if (empty($datos[$campo])) {
                    throw new Exception("El campo $campo es requerido");
                }
            }
            
            // Validar precio
            if (!is_numeric($datos['precio']) || $datos['precio'] <= 0) {
                throw new Exception('El precio debe ser un número positivo');
            }
            
            // Validar stock
            if (isset($datos['stock']) && (!is_numeric($datos['stock']) || $datos['stock'] < 0)) {
                throw new Exception('El stock debe ser un número no negativo');
            }
            
            // Insertar producto
            $sql = "INSERT INTO productos 
                    (titulo, autor, descripcion, anio_publicacion, categoria, precio, stock, imagen_url, isbn, editorial) 
                    VALUES 
                    (:titulo, :autor, :descripcion, :anio_publicacion, :categoria, :precio, :stock, :imagen_url, :isbn, :editorial)";
            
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
            $this->registrarHistorialPrecio($id, 0, $datos['precio'], $usuario['id']);
            
            http_response_code(201);
            echo json_encode([
                'success' => true,
                'message' => 'Producto creado exitosamente',
                'id' => $id
            ]);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Actualizar producto (admin)
     * PUT /api/productos/{id}
     */
    public function actualizar($id) {
        try {
            $usuario = AuthMiddleware::verificarAdmin();
            
            // Obtener producto actual
            $sqlActual = "SELECT precio FROM productos WHERE id = :id";
            $stmtActual = $this->db->prepare($sqlActual);
            $stmtActual->execute([':id' => $id]);
            $productoActual = $stmtActual->fetch();
            
            if (!$productoActual) {
                throw new Exception('Producto no encontrado');
            }
            
            $datos = json_decode(file_get_contents('php://input'), true);
            
            // Construir consulta dinámica
            $campos = [];
            $valores = [':id' => $id];
            
            $camposPermitidos = [
                'titulo', 'autor', 'descripcion', 'anio_publicacion', 
                'categoria', 'precio', 'stock', 'imagen_url', 'isbn', 'editorial', 'activo'
            ];
            
            foreach ($camposPermitidos as $campo) {
                if (isset($datos[$campo])) {
                    // Validaciones específicas
                    if ($campo === 'precio' && (!is_numeric($datos[$campo]) || $datos[$campo] <= 0)) {
                        throw new Exception('El precio debe ser un número positivo');
                    }
                    if ($campo === 'stock' && (!is_numeric($datos[$campo]) || $datos[$campo] < 0)) {
                        throw new Exception('El stock debe ser un número no negativo');
                    }
                    
                    $campos[] = "$campo = :$campo";
                    $valores[":$campo"] = $campo === 'titulo' ? trim($datos[$campo]) : $datos[$campo];
                }
            }
            
            if (empty($campos)) {
                throw new Exception('No se proporcionaron datos para actualizar');
            }
            
            $sql = "UPDATE productos SET " . implode(', ', $campos) . " WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($valores);
            
            // Registrar cambio de precio en historial
            if (isset($datos['precio']) && $datos['precio'] != $productoActual['precio']) {
                $this->registrarHistorialPrecio($id, $productoActual['precio'], $datos['precio'], $usuario['id']);
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Producto actualizado exitosamente'
            ]);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Eliminar producto (soft delete)
     * DELETE /api/productos/{id}
     */
    public function eliminar($id) {
        try {
            AuthMiddleware::verificarAdmin();
            
            $sql = "UPDATE productos SET activo = 0 WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $id]);
            
            if ($stmt->rowCount() > 0) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Producto eliminado exitosamente'
                ]);
            } else {
                throw new Exception('Producto no encontrado');
            }
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Obtener parámetros de la URL
     */
    private function obtenerParametros() {
        return [
            'pagina' => $_GET['pagina'] ?? 1,
            'limite' => $_GET['limite'] ?? 12,
            'categoria' => $_GET['categoria'] ?? '',
            'busqueda' => $_GET['busqueda'] ?? '',
            'orden' => $_GET['orden'] ?? 'fecha_creacion',
            'direccion' => $_GET['direccion'] ?? 'DESC'
        ];
    }
    
    /**
     * Calcular promedio de valoraciones
     */
    private function calcularPromedioValoraciones($productoId) {
        $sql = "SELECT AVG(valoracion) as promedio FROM valoraciones WHERE id_producto = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $productoId]);
        $result = $stmt->fetch();
        return round($result['promedio'] ?? 0, 1);
    }
    
    /**
     * Registrar en historial de precios
     */
    private function registrarHistorialPrecio($productoId, $precioAnterior, $precioNuevo, $usuarioId) {
        $sql = "INSERT INTO historial_precios 
                (id_producto, precio_anterior, precio_nuevo, id_usuario) 
                VALUES (:id_producto, :precio_anterior, :precio_nuevo, :id_usuario)";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id_producto' => $productoId,
            ':precio_anterior' => $precioAnterior,
            ':precio_nuevo' => $precioNuevo,
            ':id_usuario' => $usuarioId
        ]);
    }

    public function listarCategorias() {
        try {
            $sql = "SELECT DISTINCT categoria FROM productos WHERE activo = 1 AND categoria IS NOT NULL AND categoria != '' ORDER BY categoria";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $categorias = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            echo json_encode([
                'success' => true,
                'data' => $categorias
            ]);
            
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Error al obtener categorías',
                'message' => $e->getMessage()
            ]);
        }
    }
}
?>

