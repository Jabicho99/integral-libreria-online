<?php
/**
 * Clase de utilidades para validación de datos
 */
class Validator {
    
    /**
     * Validar email
     */
    public static function validarEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    /**
     * Validar contraseña fuerte
     */
    public static function validarPassword($password) {
        // Mínimo 6 caracteres, al menos una letra y un número
        return strlen($password) >= 6 && 
               preg_match('/[A-Za-z]/', $password) && 
               preg_match('/\d/', $password);
    }
    
    /**
     * Validar teléfono
     */
    public static function validarTelefono($telefono) {
        // Eliminar espacios y caracteres especiales
        $limpio = preg_replace('/[^0-9]/', '', $telefono);
        return strlen($limpio) >= 9 && strlen($limpio) <= 15;
    }
    
    /**
     * Validar precio
     */
    public static function validarPrecio($precio) {
        return is_numeric($precio) && $precio > 0 && $precio <= 999999.99;
    }
    
    /**
     * Validar cantidad (stock)
     */
    public static function validarCantidad($cantidad) {
        return is_numeric($cantidad) && $cantidad >= 0 && $cantidad <= 9999;
    }
    
    /**
     * Sanitizar entrada de texto
     */
    public static function sanitizarTexto($texto) {
        return htmlspecialchars(trim($texto), ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Validar URL de imagen
     */
    public static function validarUrlImagen($url) {
        if (empty($url)) return true;
        
        $patron = '/^(https?:\/\/.*\.(jpg|jpeg|png|gif|webp|svg))$/i';
        return preg_match($patron, $url) || filter_var($url, FILTER_VALIDATE_URL);
    }
    
    /**
     * Validar ISBN
     */
    public static function validarISBN($isbn) {
        if (empty($isbn)) return true;
        
        // Formato ISBN-10 o ISBN-13
        $isbn = str_replace(['-', ' '], '', $isbn);
        
        if (strlen($isbn) === 10) {
            return self::validarISBN10($isbn);
        } elseif (strlen($isbn) === 13) {
            return self::validarISBN13($isbn);
        }
        
        return false;
    }
    
    private static function validarISBN10($isbn) {
        $sum = 0;
        for ($i = 0; $i < 9; $i++) {
            $sum += (int)$isbn[$i] * (10 - $i);
        }
        
        $check = $isbn[9];
        if ($check === 'X') {
            $check = 10;
        } else {
            $check = (int)$check;
        }
        
        return (($sum + $check) % 11 === 0);
    }
    
    private static function validarISBN13($isbn) {
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += (int)$isbn[$i] * (($i % 2 === 0) ? 1 : 3);
        }
        
        $check = (10 - ($sum % 10)) % 10;
        return $check === (int)$isbn[12];
    }
}
?>
