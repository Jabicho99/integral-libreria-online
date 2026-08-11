<?php
/**
 * Funciones de ayuda generales
 */
class Helpers {
    
    /**
     * Formatear respuesta JSON estandarizada
     */
    public static function respuesta($success, $data = null, $error = null, $code = 200) {
        http_response_code($code);
        
        $respuesta = ['success' => $success];
        
        if ($success && $data !== null) {
            $respuesta['data'] = $data;
        }
        
        if (!$success && $error) {
            $respuesta['error'] = $error;
        }
        
        echo json_encode($respuesta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    /**
     * Validar y sanitizar entrada
     */
    public static function sanitizar($input, $tipo = 'string') {
        if ($input === null) {
            return null;
        }
        
        switch ($tipo) {
            case 'int':
                return filter_var($input, FILTER_SANITIZE_NUMBER_INT);
                
            case 'float':
                return filter_var($input, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
                
            case 'email':
                return filter_var($input, FILTER_SANITIZE_EMAIL);
                
            case 'url':
                return filter_var($input, FILTER_SANITIZE_URL);
                
            case 'string':
            default:
                return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
        }
    }
    
    /**
     * Validar campos requeridos
     */
    public static function validarCampos($campos, $datos) {
        $faltantes = [];
        
        foreach ($campos as $campo) {
            if (!isset($datos[$campo]) || empty($datos[$campo])) {
                $faltantes[] = $campo;
            }
        }
        
        if (!empty($faltantes)) {
            throw new Exception('Campos requeridos: ' . implode(', ', $faltantes));
        }
        
        return true;
    }
    
    /**
     * Generar token aleatorio
     */
    public static function generarToken($longitud = 32) {
        return bin2hex(random_bytes($longitud));
    }
    
    /**
     * Formatear fecha para la base de datos
     */
    public static function fechaDB($fecha = null) {
        if (!$fecha) {
            $fecha = time();
        }
        
        if (is_string($fecha)) {
            $fecha = strtotime($fecha);
        }
        
        return date('Y-m-d H:i:s', $fecha);
    }
    
    /**
     * Formatear fecha para mostrar
     */
    public static function fechaHumana($fecha, $formato = 'd/m/Y H:i') {
        if (!$fecha) {
            return '';
        }
        
        if (is_string($fecha)) {
            $fecha = strtotime($fecha);
        }
        
        return date($formato, $fecha);
    }
    
    /**
     * Calcular diferencia de tiempo en texto
     */
    public static function tiempoRelativo($fecha) {
        $ahora = time();
        
        if (is_string($fecha)) {
            $fecha = strtotime($fecha);
        }
        
        $diferencia = $ahora - $fecha;
        
        if ($diferencia < 60) {
            return 'hace unos segundos';
        } elseif ($diferencia < 3600) {
            $minutos = floor($diferencia / 60);
            return "hace $minutos " . ($minutos === 1 ? 'minuto' : 'minutos');
        } elseif ($diferencia < 86400) {
            $horas = floor($diferencia / 3600);
            return "hace $horas " . ($horas === 1 ? 'hora' : 'horas');
        } elseif ($diferencia < 604800) {
            $dias = floor($diferencia / 86400);
            return "hace $dias " . ($dias === 1 ? 'día' : 'días');
        } else {
            return self::fechaHumana($fecha);
        }
    }
    
    /**
     * Formatear precio
     */
    public static function formatoPrecio($precio, $moneda = 'S/.') {
        return $moneda . ' ' . number_format($precio, 2, '.', ',');
    }
    
    /**
     * Obtener IP del cliente
     */
    public static function obtenerIP() {
        $ip = $_SERVER['HTTP_CLIENT_IP'] ?? 
              $_SERVER['HTTP_X_FORWARDED_FOR'] ?? 
              $_SERVER['REMOTE_ADDR'] ?? 
              '0.0.0.0';
        
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }
    
    /**
     * Validar imagen (tipo y tamaño)
     */
    public static function validarImagen($archivo, $maxTamanoMB = 5) {
        $maxTamanoBytes = $maxTamanoMB * 1024 * 1024;
        
        if ($archivo['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Error al subir la imagen');
        }
        
        if ($archivo['size'] > $maxTamanoBytes) {
            throw new Exception("La imagen debe ser menor a {$maxTamanoMB}MB");
        }
        
        $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        $extensionesPermitidas = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (!in_array($extension, $extensionesPermitidas)) {
            throw new Exception('Formato de imagen no permitido. Use JPG, PNG, GIF o WebP');
        }
        
        // Verificar que realmente sea una imagen
        $info = getimagesize($archivo['tmp_name']);
        if (!$info) {
            throw new Exception('El archivo no es una imagen válida');
        }
        
        return [
            'extension' => $extension,
            'mime' => $info['mime'],
            'ancho' => $info[0],
            'alto' => $info[1]
        ];
    }
    
    /**
     * Subir imagen al servidor
     */
    public static function subirImagen($archivo, $directorio = 'uploads/productos') {
        $info = self::validarImagen($archivo);
        
        // Crear directorio si no existe
        if (!file_exists($directorio)) {
            mkdir($directorio, 0777, true);
        }
        
        // Generar nombre único
        $nombreUnico = uniqid() . '_' . time() . '.' . $info['extension'];
        $rutaCompleta = $directorio . '/' . $nombreUnico;
        
        // Mover archivo
        if (!move_uploaded_file($archivo['tmp_name'], $rutaCompleta)) {
            throw new Exception('Error al guardar la imagen');
        }
        
        // Crear miniaturas si es necesario
        self::crearMiniatura($rutaCompleta, $directorio . '/thumbs/' . $nombreUnico, 300, 300);
        
        return $nombreUnico;
    }
    
    /**
     * Crear miniatura de imagen
     */
    private static function crearMiniatura($origen, $destino, $ancho, $alto) {
        $info = getimagesize($origen);
        if (!$info) return;
        
        $mime = $info['mime'];
        $imgOrigen = null;
        
        switch ($mime) {
            case 'image/jpeg':
                $imgOrigen = imagecreatefromjpeg($origen);
                break;
            case 'image/png':
                $imgOrigen = imagecreatefrompng($origen);
                break;
            case 'image/gif':
                $imgOrigen = imagecreatefromgif($origen);
                break;
            case 'image/webp':
                $imgOrigen = imagecreatefromwebp($origen);
                break;
        }
        
        if (!$imgOrigen) return;
        
        // Calcular nuevas dimensiones manteniendo aspecto
        $anchoOriginal = imagesx($imgOrigen);
        $altoOriginal = imagesy($imgOrigen);
        
        $ratioOriginal = $anchoOriginal / $altoOriginal;
        $ratioNuevo = $ancho / $alto;
        
        if ($ratioOriginal > $ratioNuevo) {
            $nuevoAlto = $alto;
            $nuevoAncho = $alto * $ratioOriginal;
        } else {
            $nuevoAncho = $ancho;
            $nuevoAlto = $ancho / $ratioOriginal;
        }
        
        // Crear imagen redimensionada
        $imgMiniatura = imagecreatetruecolor($ancho, $alto);
        imagecopyresampled(
            $imgMiniatura, $imgOrigen,
            0, 0, 0, 0,
            $nuevoAncho, $nuevoAlto,
            $anchoOriginal, $altoOriginal
        );
        
        // Crear directorio para miniaturas
        $directorio = dirname($destino);
        if (!file_exists($directorio)) {
            mkdir($directorio, 0777, true);
        }
        
        // Guardar miniatura
        switch ($mime) {
            case 'image/jpeg':
                imagejpeg($imgMiniatura, $destino, 85);
                break;
            case 'image/png':
                imagepng($imgMiniatura, $destino, 8);
                break;
            case 'image/gif':
                imagegif($imgMiniatura, $destino);
                break;
            case 'image/webp':
                imagewebp($imgMiniatura, $destino, 85);
                break;
        }
        
        // Liberar memoria
        imagedestroy($imgOrigen);
        imagedestroy($imgMiniatura);
    }
    
    /**
     * Encriptar datos sensibles
     */
    public static function encriptar($datos, $clave = null) {
        if (!$clave) {
            $clave = getenv('ENCRYPTION_KEY') ?: 'clave_por_defecto_cambiar';
        }
        
        $iv = random_bytes(16);
        $encriptado = openssl_encrypt(
            $datos,
            'AES-256-CBC',
            $clave,
            OPENSSL_RAW_DATA,
            $iv
        );
        
        return base64_encode($iv . $encriptado);
    }
    
    /**
     * Desencriptar datos
     */
    public static function desencriptar($datos, $clave = null) {
        if (!$clave) {
            $clave = getenv('ENCRYPTION_KEY') ?: 'clave_por_defecto_cambiar';
        }
        
        $datos = base64_decode($datos);
        $iv = substr($datos, 0, 16);
        $encriptado = substr($datos, 16);
        
        return openssl_decrypt(
            $encriptado,
            'AES-256-CBC',
            $clave,
            OPENSSL_RAW_DATA,
            $iv
        );
    }
    
    /**
     * Generar código aleatorio
     */
    public static function generarCodigo($longitud = 6, $numerico = true) {
        if ($numerico) {
            $caracteres = '0123456789';
        } else {
            $caracteres = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        }
        
        $codigo = '';
        $max = strlen($caracteres) - 1;
        
        for ($i = 0; $i < $longitud; $i++) {
            $codigo .= $caracteres[random_int(0, $max)];
        }
        
        return $codigo;
    }
    
    /**
     * Verificar si es una petición AJAX
     */
    public static function esAjax() {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
    
    /**
     * Redirigir a otra página
     */
    public static function redirigir($url, $codigo = 302) {
        http_response_code($codigo);
        header("Location: $url");
        exit;
    }
    
    /**
     * Obtener URL base
     */
    public static function urlBase() {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $protocol . '://' . $host;
    }
}
?>            
