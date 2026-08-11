<?php
/**
 * Modelo Usuario - Maneja operaciones CRUD de usuarios
 * Incluye encriptación de contraseñas con password_hash()
 */
class Usuario {
    private $db;
    
    public function __construct() {
        $this->db = DatabaseConfig::getInstance();
    }
    
    /**
     * Crear un nuevo usuario con contraseña encriptada
     */
    public function crear($datos) {
        try {
            // Validar datos requeridos
            if (empty($datos['nombre']) || empty($datos['email']) || empty($datos['password'])) {
                throw new Exception('Todos los campos son requeridos');
            }
            
            // Validar formato de email
            if (!filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
                throw new Exception('Email inválido');
            }
            
            // Verificar si el email ya existe
            if ($this->existeEmail($datos['email'])) {
                throw new Exception('El email ya está registrado');
            }
            
            // Encriptar contraseña
            $passwordHash = password_hash($datos['password'], PASSWORD_DEFAULT);
            
            // Generar código de verificación
            $codigoVerificacion = bin2hex(random_bytes(32));
            
            $sql = "INSERT INTO usuarios (nombre, email, password_hash, perfil, telefono, direccion, codigo_verificacion) 
                    VALUES (:nombre, :email, :password_hash, :perfil, :telefono, :direccion, :codigo_verificacion)";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':nombre' => trim($datos['nombre']),
                ':email' => strtolower(trim($datos['email'])),
                ':password_hash' => $passwordHash,
                ':perfil' => $datos['perfil'] ?? 'usuario',
                ':telefono' => $datos['telefono'] ?? null,
                ':direccion' => $datos['direccion'] ?? null,
                ':codigo_verificacion' => $codigoVerificacion
            ]);
            
            return [
                'id' => $this->db->lastInsertId(),
                'codigo_verificacion' => $codigoVerificacion
            ];
            
        } catch (PDOException $e) {
            throw new Exception('Error al crear usuario: ' . $e->getMessage());
        }
    }
    
    /**
     * Autenticar usuario - Verificar credenciales
     */
    public function autenticar($email, $password) {
        try {
            $sql = "SELECT id, nombre, email, password_hash, perfil, activo, email_verificado 
                    FROM usuarios 
                    WHERE email = :email 
                    LIMIT 1";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':email' => strtolower(trim($email))]);
            $usuario = $stmt->fetch();
            
            // Verificar si usuario existe
            if (!$usuario) {
                throw new Exception('Credenciales incorrectas');
            }
            
            // Verificar si la cuenta está activa
            if (!$usuario['activo']) {
                throw new Exception('La cuenta está desactivada');
            }
            
            // Verificar contraseña
            if (!password_verify($password, $usuario['password_hash'])) {
                throw new Exception('Credenciales incorrectas');
            }
            
            // Actualizar último login
            $this->actualizarUltimoLogin($usuario['id']);
            
            // Remover contraseña del resultado
            unset($usuario['password_hash']);
            
            return $usuario;
            
        } catch (PDOException $e) {
            throw new Exception('Error en autenticación: ' . $e->getMessage());
        }
    }
    
    /**
     * Verificar si email ya existe
     */
    private function existeEmail($email) {
        $sql = "SELECT COUNT(*) as count FROM usuarios WHERE email = :email";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':email' => strtolower(trim($email))]);
        $result = $stmt->fetch();
        return $result['count'] > 0;
    }
    
    /**
     * Actualizar último login
     */
    private function actualizarUltimoLogin($id) {
        $sql = "UPDATE usuarios SET ultimo_login = NOW() WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
    }
    
    /**
     * Obtener usuario por ID
     */
    public function obtenerPorId($id) {
        $sql = "SELECT id, nombre, email, perfil, telefono, direccion, fecha_registro 
                FROM usuarios 
                WHERE id = :id AND activo = 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }
    
    /**
     * Verificar email
     */
    public function verificarEmail($codigo) {
        $sql = "UPDATE usuarios 
                SET email_verificado = 1, codigo_verificacion = NULL 
                WHERE codigo_verificacion = :codigo";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':codigo' => $codigo]);
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Generar token para reset de contraseña
     */
    public function generarTokenReset($email) {
        $token = bin2hex(random_bytes(32));
        $expiracion = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        $sql = "UPDATE usuarios 
                SET reset_token = :token, reset_token_expira = :expiracion 
                WHERE email = :email";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':token' => $token,
            ':expiracion' => $expiracion,
            ':email' => $email
        ]);
        
        return $stmt->rowCount() > 0 ? $token : false;
    }
    
    /**
     * Resetear contraseña con token
     */
    public function resetPassword($token, $nuevaPassword) {
        // Verificar token válido y no expirado
        $sql = "SELECT id FROM usuarios 
                WHERE reset_token = :token 
                AND reset_token_expira > NOW()";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':token' => $token]);
        $usuario = $stmt->fetch();
        
        if (!$usuario) {
            throw new Exception('Token inválido o expirado');
        }
        
        // Actualizar contraseña
        $passwordHash = password_hash($nuevaPassword, PASSWORD_DEFAULT);
        
        $sql = "UPDATE usuarios 
                SET password_hash = :password_hash, 
                    reset_token = NULL, 
                    reset_token_expira = NULL 
                WHERE id = :id";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':password_hash' => $passwordHash,
            ':id' => $usuario['id']
        ]);
    }
}
?>
