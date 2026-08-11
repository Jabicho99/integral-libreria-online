<?php
/**
 * Clase JWT - Maneja tokens JSON Web Token para autenticación
 */
class JWT {
    private static $secret;
    
    /**
     * Inicializar con secreto desde .env
     */
    public static function init() {
        self::$secret = getenv('JWT_SECRET') ?: 'secreto_por_defecto_cambiar_en_produccion';
    }
    
    /**
     * Generar token JWT
     */
    public static function generarToken($datos, $expiraEnHoras = 24) {
        $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
        $payload = json_encode([
            'iat' => time(),
            'exp' => time() + ($expiraEnHoras * 3600),
            'data' => $datos
        ]);
        
        $base64Header = self::base64UrlEncode($header);
        $base64Payload = self::base64UrlEncode($payload);
        
        $signature = hash_hmac('sha256', "$base64Header.$base64Payload", self::$secret, true);
        $base64Signature = self::base64UrlEncode($signature);
        
        return "$base64Header.$base64Payload.$base64Signature";
    }
    
    /**
     * Verificar y decodificar token JWT
     */
    public static function verificarToken($token) {
        if (empty($token)) {
            throw new Exception('Token no proporcionado');
        }
        
        $partes = explode('.', $token);
        if (count($partes) !== 3) {
            throw new Exception('Token inválido');
        }
        
        list($base64Header, $base64Payload, $base64Signature) = $partes;
        
        // Verificar firma
        $signature = self::base64UrlDecode($base64Signature);
        $expectedSignature = hash_hmac('sha256', "$base64Header.$base64Payload", self::$secret, true);
        
        if (!hash_equals($signature, $expectedSignature)) {
            throw new Exception('Firma inválida');
        }
        
        $payload = json_decode(self::base64UrlDecode($base64Payload), true);
        
        // Verificar expiración
        if (isset($payload['exp']) && $payload['exp'] < time()) {
            throw new Exception('Token expirado');
        }
        
        return $payload['data'];
    }
    
    /**
     * Codificar base64 URL seguro
     */
    private static function base64UrlEncode($data) {
        return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($data));
    }
    
    /**
     * Decodificar base64 URL seguro
     */
    private static function base64UrlDecode($data) {
        $padding = strlen($data) % 4;
        if ($padding) {
            $data .= str_repeat('=', 4 - $padding);
        }
        return base64_decode(str_replace(['-', '_'], ['+', '/'], $data));
    }
}

// Inicializar JWT
JWT::init();
?>
