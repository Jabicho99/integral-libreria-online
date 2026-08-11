<?php
require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../models/EmailService.php';
require_once __DIR__ . '/../utils/JWT.php';

/**
 * Controlador de Autenticación - Maneja login, registro, verificación
 */
class AuthController {
    private $usuarioModel;
    private $emailService;
    
    public function __construct() {
        $this->usuarioModel = new Usuario();
        $this->emailService = new EmailService();
        header('Content-Type: application/json');
    }
    
    /**
     * Registrar nuevo usuario
     * POST /api/auth/register
     */
    public function register() {
        try {
            // Obtener datos del POST
            $datos = json_decode(file_get_contents('php://input'), true);
            
            // Validar datos requeridos
            if (empty($datos['nombre']) || empty($datos['email']) || empty($datos['password'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Todos los campos son requeridos']);
                return;
            }
            
            // Validar fortaleza de contraseña
            if (strlen($datos['password']) < 6) {
                http_response_code(400);
                echo json_encode(['error' => 'La contraseña debe tener al menos 6 caracteres']);
                return;
            }
            
            // Crear usuario
            $resultado = $this->usuarioModel->crear($datos);
            
            // Enviar email de verificación
            $this->emailService->enviarVerificacion(
                $datos['email'],
                $datos['nombre'],
                $resultado['codigo_verificacion']
            );
            
            // Responder con éxito
            http_response_code(201);
            echo json_encode([
                'message' => 'Usuario registrado exitosamente. Verifica tu email.',
                'id' => $resultado['id']
            ]);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Iniciar sesión
     * POST /api/auth/login
     */
    public function login() {
        try {
            $datos = json_decode(file_get_contents('php://input'), true);
            
            if (empty($datos['email']) || empty($datos['password'])) {
                throw new Exception('Email y contraseña son requeridos');
            }
            
            // Autenticar usuario
            $usuario = $this->usuarioModel->autenticar($datos['email'], $datos['password']);
            
            // Verificar si el email está verificado
            if (!$usuario['email_verificado']) {
                throw new Exception('Por favor verifica tu email antes de iniciar sesión');
            }
            
            // Generar token JWT
            $token = JWT::generarToken([
                'id' => $usuario['id'],
                'email' => $usuario['email'],
                'perfil' => $usuario['perfil'],
                'nombre' => $usuario['nombre']
            ]);
            
            // Responder con token y datos del usuario
            echo json_encode([
                'success' => true,
                'token' => $token,
                'usuario' => [
                    'id' => $usuario['id'],
                    'nombre' => $usuario['nombre'],
                    'email' => $usuario['email'],
                    'perfil' => $usuario['perfil']
                ]
            ]);
            
        } catch (Exception $e) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Verificar email con token
     * GET /api/auth/verify?token=xxx
     */
    public function verify() {
        try {
            $token = $_GET['token'] ?? '';
            
            if (empty($token)) {
                throw new Exception('Token no proporcionado');
            }
            
            $verificado = $this->usuarioModel->verificarEmail($token);
            
            if ($verificado) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Email verificado exitosamente. Ya puedes iniciar sesión.'
                ]);
            } else {
                throw new Exception('Token inválido o expirado');
            }
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Solicitar recuperación de contraseña
     * POST /api/auth/forgot-password
     */
    public function forgotPassword() {
        try {
            $datos = json_decode(file_get_contents('php://input'), true);
            $email = $datos['email'] ?? '';
            
            if (empty($email)) {
                throw new Exception('Email es requerido');
            }
            
            // Buscar usuario
            $sql = "SELECT id, nombre FROM usuarios WHERE email = :email AND activo = 1";
            $stmt = DatabaseConfig::getInstance()->prepare($sql);
            $stmt->execute([':email' => $email]);
            $usuario = $stmt->fetch();
            
            if ($usuario) {
                // Generar token de recuperación
                $token = $this->usuarioModel->generarTokenReset($email);
                
                if ($token) {
                    // Enviar email de recuperación
                    $this->emailService->enviarRecuperacion($email, $usuario['nombre'], $token);
                }
            }
            
            // Siempre responder igual por seguridad
            echo json_encode([
                'success' => true,
                'message' => 'Si el email existe, recibirás instrucciones para recuperar tu contraseña.'
            ]);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Resetear contraseña con token
     * POST /api/auth/reset-password
     */
    public function resetPassword() {
        try {
            $datos = json_decode(file_get_contents('php://input'), true);
            $token = $datos['token'] ?? '';
            $password = $datos['password'] ?? '';
            
            if (empty($token) || empty($password)) {
                throw new Exception('Token y nueva contraseña son requeridos');
            }
            
            if (strlen($password) < 6) {
                throw new Exception('La contraseña debe tener al menos 6 caracteres');
            }
            
            $actualizado = $this->usuarioModel->resetPassword($token, $password);
            
            if ($actualizado) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Contraseña actualizada exitosamente'
                ]);
            } else {
                throw new Exception('No se pudo actualizar la contraseña');
            }
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Obtener información del usuario actual
     * GET /api/auth/me (requiere token)
     */
    public function me() {
        try {
            // Obtener token del header
            $headers = getallheaders();
            $authHeader = $headers['Authorization'] ?? '';
            
            if (empty($authHeader) || !str_starts_with($authHeader, 'Bearer ')) {
                throw new Exception('Token no proporcionado');
            }
            
            $token = str_replace('Bearer ', '', $authHeader);
            $datosToken = JWT::verificarToken($token);
            
            // Obtener información actualizada del usuario
            $usuario = $this->usuarioModel->obtenerPorId($datosToken['id']);
            
            if (!$usuario) {
                throw new Exception('Usuario no encontrado');
            }
            
            echo json_encode([
                'success' => true,
                'usuario' => $usuario
            ]);
            
        } catch (Exception $e) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }
}
?>
