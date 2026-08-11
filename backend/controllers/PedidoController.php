<?php
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../models/Pedido.php';
require_once __DIR__ . '/../models/EmailService.php';

/**
 * Controlador de Pedidos - Maneja operaciones CRUD de pedidos
 */
class PedidoController {
    private $pedidoModel;
    private $emailService;
    
    public function __construct() {
        $this->pedidoModel = new Pedido();
        $this->emailService = new EmailService();
        header('Content-Type: application/json');
    }
    
    /**
     * Listar pedidos del usuario (o todos para admin)
     * GET /api/pedidos
     */
    public function listar() {
        try {
            $usuario = AuthMiddleware::verificar();
            
            // Obtener parámetros de filtro
            $filtros = $this->obtenerFiltros();
            
            if ($usuario['perfil'] === 'admin') {
                // Admin ve todos los pedidos
                $resultado = $this->pedidoModel->obtenerTodos($filtros);
            } else {
                // Usuario solo ve sus pedidos
                $filtros['id_usuario'] = $usuario['id'];
                $pedidos = $this->pedidoModel->obtenerPorUsuario($usuario['id'], $filtros);
                $resultado = [
                    'pedidos' => $pedidos,
                    'paginacion' => [
                        'pagina' => 1,
                        'limite' => count($pedidos),
                        'total' => count($pedidos)
                    ]
                ];
            }
            
            echo json_encode([
                'success' => true,
                'data' => $resultado['pedidos'],
                'paginacion' => $resultado['paginacion']
            ]);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    
    /**
     * Obtener pedido específico
     * GET /api/pedidos/{id}
     */
    public function obtener($id) {
        try {
            $usuario = AuthMiddleware::verificar();
            
            $pedido = $this->pedidoModel->obtenerPorId($id);
            
            if (!$pedido) {
                throw new Exception('Pedido no encontrado');
            }
            
            // Verificar permisos (usuario solo ve sus pedidos, admin ve todos)
            if ($usuario['perfil'] !== 'admin' && $pedido['id_usuario'] != $usuario['id']) {
                throw new Exception('No tienes permiso para ver este pedido');
            }
            
            echo json_encode([
                'success' => true,
                'data' => $pedido
            ]);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    
    /**
     * Crear nuevo pedido desde el carrito
     * POST /api/pedidos
     */
    public function crear() {
        try {
            $usuario = AuthMiddleware::verificar();
            
            $datos = json_decode(file_get_contents('php://input'), true);
            
            // Validar datos requeridos
            $camposRequeridos = ['direccion_envio', 'metodo_pago'];
            foreach ($camposRequeridos as $campo) {
                if (empty($datos[$campo])) {
                    throw new Exception("El campo '$campo' es requerido");
                }
            }
            
            // Obtener carrito del usuario
            $carrito = $this->obtenerCarritoParaPedido($usuario['id']);
            
            if (empty($carrito['items'])) {
                throw new Exception('El carrito está vacío');
            }
            
            // Preparar items para el pedido
            $itemsPedido = [];
            foreach ($carrito['items'] as $item) {
                $itemsPedido[] = [
                    'id_producto' => $item['id_producto'],
                    'cantidad' => $item['cantidad'],
                    'precio_unitario' => $item['precio_actual']
                ];
            }
            
            // Crear pedido
            $datosPedido = [
                'items' => $itemsPedido,
                'direccion_envio' => $datos['direccion_envio'],
                'metodo_pago' => $datos['metodo_pago'],
                'notas' => $datos['notas'] ?? null,
                'fecha_entrega' => $datos['fecha_entrega'] ?? null
            ];
            
            $resultado = $this->pedidoModel->crear($usuario['id'], $datosPedido);
            
            // Vaciar carrito después de crear el pedido
            $this->vaciarCarrito($usuario['id']);
            
            // Enviar email de confirmación
            $this->enviarEmailConfirmacion($usuario, $resultado);
            
            echo json_encode([
                'success' => true,
                'message' => 'Pedido creado exitosamente',
                'data' => $resultado
            ]);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    
    /**
     * Actualizar estado de pedido (admin)
     * PUT /api/pedidos/{id}
     */
    public function actualizarEstado($id) {
        try {
            $usuario = AuthMiddleware::verificarAdmin();
            
            $datos = json_decode(file_get_contents('php://input'), true);
            
            if (empty($datos['estado'])) {
                throw new Exception('El estado es requerido');
            }
            
            // Actualizar estado
            $actualizado = $this->pedidoModel->actualizarEstado($id, $datos['estado'], [
                'tracking_number' => $datos['tracking_number'] ?? null,
                'fecha_entrega' => $datos['fecha_entrega'] ?? null,
                'notas' => $datos['notas'] ?? null
            ]);
            
            if (!$actualizado) {
                throw new Exception('No se pudo actualizar el estado del pedido');
            }
            
            // Obtener pedido para enviar email
            $pedido = $this->pedidoModel->obtenerPorId($id);
            if ($pedido) {
                $this->enviarEmailActualizacionEstado($pedido, $datos['estado']);
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Estado del pedido actualizado'
            ]);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    
    /**
     * Cancelar pedido (usuario o admin)
     * POST /api/pedidos/{id}/cancelar
     */
    public function cancelar($id) {
        try {
            $usuario = AuthMiddleware::verificar();
            
            $pedido = $this->pedidoModel->obtenerPorId($id);
            
            if (!$pedido) {
                throw new Exception('Pedido no encontrado');
            }
            
            // Verificar permisos (usuario solo cancela sus pedidos)
            if ($usuario['perfil'] !== 'admin' && $pedido['id_usuario'] != $usuario['id']) {
                throw new Exception('No tienes permiso para cancelar este pedido');
            }
            
            // Verificar que se pueda cancelar
            if (!in_array($pedido['estado'], ['pendiente', 'procesando'])) {
                throw new Exception('Solo se pueden cancelar pedidos en estado pendiente o procesando');
            }
            
            // Cancelar pedido
            $this->pedidoModel->actualizarEstado($id, 'cancelado', [
                'notas' => 'Cancelado por ' . ($usuario['perfil'] === 'admin' ? 'administrador' : 'usuario')
            ]);
            
            // Restaurar stock
            $this->restaurarStock($pedido);
            
            echo json_encode([
                'success' => true,
                'message' => 'Pedido cancelado exitosamente'
            ]);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
    
    /**
     * Obtener estadísticas de pedidos (admin)
     * GET /api/pedidos/estadisticas
     */
    public function estadisticas() {
        try {
            $usuario = AuthMiddleware::verificarAdmin();
            
            $filtros = $this->obtenerFiltros();
            $estadisticas = $this->pedidoModel->obtenerEstadisticas($filtros);
            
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
     * Obtener filtros de la URL
     */
    private function obtenerFiltros() {
        $filtros = [];
        
        if (!empty($_GET['estado'])) {
            $filtros['estado'] = $_GET['estado'];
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
        
        if (!empty($_GET['busqueda'])) {
            $filtros['busqueda'] = $_GET['busqueda'];
        }
        
        return $filtros;
    }
    
    /**
     * Obtener carrito para procesar pedido
     */
    private function obtenerCarritoParaPedido($idUsuario) {
        $db = DatabaseConfig::getInstance();
        
        $sql = "SELECT c.id_producto, c.cantidad, p.precio as precio_actual, p.stock
                FROM carrito c
                JOIN productos p ON c.id_producto = p.id
                WHERE c.id_usuario = :id_usuario
                AND p.activo = 1";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([':id_usuario' => $idUsuario]);
        $items = $stmt->fetchAll();
        
        // Calcular subtotal
        $subtotal = 0;
        foreach ($items as $item) {
            $subtotal += $item['cantidad'] * $item['precio_actual'];
        }
        
        return [
            'items' => $items,
            'subtotal' => $subtotal,
            'impuesto' => $subtotal * TAX_RATE,
            'total' => $subtotal * (1 + TAX_RATE)
        ];
    }
    
    /**
     * Vaciar carrito después del pedido
     */
    private function vaciarCarrito($idUsuario) {
        $db = DatabaseConfig::getInstance();
        
        $sql = "DELETE FROM carrito WHERE id_usuario = :id_usuario";
        $stmt = $db->prepare($sql);
        $stmt->execute([':id_usuario' => $idUsuario]);
    }
    
    /**
     * Enviar email de confirmación de pedido
     */
    private function enviarEmailConfirmacion($usuario, $pedido) {
        try {
            $html = $this->generarEmailConfirmacion($usuario, $pedido);
            
            $this->emailService->enviar(
                $usuario['email'],
                $usuario['nombre'],
                "Confirmación de pedido #{$pedido['numero_pedido']} - Libreria Online",
                $html
            );
            
        } catch (Exception $e) {
            error_log("Error enviando email de confirmación: " . $e->getMessage());
        }
    }
    
    /**
     * Enviar email de actualización de estado
     */
    private function enviarEmailActualizacionEstado($pedido, $nuevoEstado) {
        try {
            // Obtener usuario
            $db = DatabaseConfig::getInstance();
            $sql = "SELECT email, nombre FROM usuarios WHERE id = :id_usuario";
            $stmt = $db->prepare($sql);
            $stmt->execute([':id_usuario' => $pedido['id_usuario']]);
            $usuario = $stmt->fetch();
            
            if (!$usuario) return;
            
            $estados = [
                'procesando' => 'en procesamiento',
                'enviado' => 'enviado',
                'entregado' => 'entregado',
                'cancelado' => 'cancelado'
            ];
            
            $estadoTexto = $estados[$nuevoEstado] ?? $nuevoEstado;
            
            $html = $this->generarEmailActualizacionEstado($usuario, $pedido, $estadoTexto);
            
            $this->emailService->enviar(
                $usuario['email'],
                $usuario['nombre'],
                "Actualización de pedido #{$pedido['numero_pedido']} - Libreria Online",
                $html
            );
            
        } catch (Exception $e) {
            error_log("Error enviando email de actualización: " . $e->getMessage());
        }
    }
    
    /**
     * Restaurar stock al cancelar pedido
     */
    private function restaurarStock($pedido) {
        try {
            $db = DatabaseConfig::getInstance();
            
            foreach ($pedido['detalles'] as $detalle) {
                $sql = "UPDATE productos 
                        SET stock = stock + :cantidad 
                        WHERE id = :id_producto";
                
                $stmt = $db->prepare($sql);
                $stmt->execute([
                    ':cantidad' => $detalle['cantidad'],
                    ':id_producto' => $detalle['id_producto']
                ]);
            }
            
        } catch (Exception $e) {
            error_log("Error restaurando stock: " . $e->getMessage());
        }
    }
    
    /**
     * Generar HTML para email de confirmación
     */
    private function generarEmailConfirmacion($usuario, $pedido) {
        $appUrl = getenv('APP_URL') ?: 'http://localhost';
        $verPedidoUrl = $appUrl . "/frontend/views/pedidos/detalle.html?id=" . $pedido['id'];
        
        return <<<HTML
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #4CAF50; color: white; padding: 20px; text-align: center; }
                .order-info { background: #f9f9f9; padding: 15px; border-radius: 5px; margin: 15px 0; }
                .product-row { border-bottom: 1px solid #ddd; padding: 10px 0; }
                .total-row { font-weight: bold; border-top: 2px solid #333; padding-top: 10px; }
                .button { display: inline-block; background: #4CAF50; color: white; padding: 12px 24px; 
                         text-decoration: none; border-radius: 4px; margin: 15px 0; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>¡Gracias por tu compra!</h1>
                </div>
                
                <h2>Hola {$usuario['nombre']},</h2>
                <p>Tu pedido ha sido confirmado y está siendo procesado.</p>
                
                <div class="order-info">
                    <h3>Detalles del pedido</h3>
                    <p><strong>Número de pedido:</strong> {$pedido['numero_pedido']}</p>
                    <p><strong>Fecha:</strong> " . date('d/m/Y H:i') . "</p>
                    <p><strong>Estado:</strong> Pendiente</p>
                </div>
                
                <h3>Resumen</h3>
                <p><strong>Total:</strong> S/. {$pedido['total']}</p>
                
                <p style="text-align: center;">
                    <a href="$verPedidoUrl" class="button">Ver mi pedido</a>
                </p>
                
                <p>Te enviaremos una actualización cuando tu pedido sea enviado.</p>
                
                <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd; font-size: 12px; color: #666;">
                    <p>Si tienes alguna pregunta, contáctanos a soporte@libreria.com</p>
                    <p>&copy; " . date('Y') . " Libreria Online. Todos los derechos reservados.</p>
                </div>
            </div>
        </body>
        </html>
        HTML;
    }
    
    /**
     * Generar HTML para email de actualización de estado
     */
    private function generarEmailActualizacionEstado($usuario, $pedido, $estadoTexto) {
        $appUrl = getenv('APP_URL') ?: 'http://localhost';
        $verPedidoUrl = $appUrl . "/frontend/views/pedidos/detalle.html?id=" . $pedido['id'];
        
        $trackingInfo = '';
        if (!empty($pedido['tracking_number'])) {
            $trackingInfo = "<p><strong>Número de tracking:</strong> {$pedido['tracking_number']}</p>";
        }
        
        return <<<HTML
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #2196F3; color: white; padding: 20px; text-align: center; }
                .order-info { background: #f9f9f9; padding: 15px; border-radius: 5px; margin: 15px 0; }
                .button { display: inline-block; background: #2196F3; color: white; padding: 12px 24px; 
                         text-decoration: none; border-radius: 4px; margin: 15px 0; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>Actualización de tu pedido</h1>
                </div>
                
                <h2>Hola {$usuario['nombre']},</h2>
                <p>El estado de tu pedido ha sido actualizado.</p>
                
                <div class="order-info">
                    <h3>Pedido #{$pedido['numero_pedido']}</h3>
                    <p><strong>Nuevo estado:</strong> {$estadoTexto}</p>
                    {$trackingInfo}
                    <p><strong>Fecha de actualización:</strong> " . date('d/m/Y H:i') . "</p>
                </div>
                
                <p style="text-align: center;">
                    <a href="$verPedidoUrl" class="button">Ver detalles del pedido</a>
                </p>
                
                <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd; font-size: 12px; color: #666;">
                    <p>Si tienes alguna pregunta, contáctanos a soporte@libreria.com</p>
                    <p>&copy; " . date('Y') . " Libreria Online. Todos los derechos reservados.</p>
                </div>
            </div>
        </body>
        </html>
        HTML;
    }
}
?>
