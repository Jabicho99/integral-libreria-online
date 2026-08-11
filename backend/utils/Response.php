<?php
/**
 * Clase para manejar respuestas HTTP estandarizadas
 */
class Response {
    
    /**
     * Respuesta exitosa
     */
    public static function success($data = null, $message = null, $code = 200) {
        http_response_code($code);
        
        $response = [
            'success' => true,
            'timestamp' => time(),
            'data' => $data
        ];
        
        if ($message) {
            $response['message'] = $message;
        }
        
        echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    /**
     * Respuesta de error
     */
    public static function error($message, $code = 400, $errors = null) {
        http_response_code($code);
        
        $response = [
            'success' => false,
            'timestamp' => time(),
            'error' => [
                'code' => $code,
                'message' => $message
            ]
        ];
        
        if ($errors) {
            $response['error']['details'] = $errors;
        }
        
        // En desarrollo, agregar información de depuración
        if (getenv('APP_ENV') === 'development') {
            $response['debug'] = [
                'file' => debug_backtrace()[0]['file'] ?? null,
                'line' => debug_backtrace()[0]['line'] ?? null
            ];
        }
        
        echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    /**
     * Respuesta 404 - No encontrado
     */
    public static function notFound($resource = 'Recurso') {
        self::error("$resource no encontrado", 404);
    }
    
    /**
     * Respuesta 403 - Prohibido
     */
    public static function forbidden($message = 'Acceso denegado') {
        self::error($message, 403);
    }
    
    /**
     * Respuesta 401 - No autorizado
     */
    public static function unauthorized($message = 'No autorizado') {
        self::error($message, 401);
    }
    
    /**
     * Respuesta 422 - Validación fallida
     */
    public static function validationError($errors) {
        self::error('Error de validación', 422, $errors);
    }
    
    /**
     * Respuesta 500 - Error interno
     */
    public static function serverError($message = 'Error interno del servidor') {
        self::error($message, 500);
    }
    
    /**
     * Respuesta 201 - Creado
     */
    public static function created($data = null, $message = 'Creado exitosamente') {
        self::success($data, $message, 201);
    }
    
    /**
     * Respuesta 204 - Sin contenido
     */
    public static function noContent() {
        http_response_code(204);
        exit;
    }
    
    /**
     * Respuesta paginada
     */
    public static function paginated($data, $pagination) {
        $response = [
            'success' => true,
            'timestamp' => time(),
            'data' => $data,
            'pagination' => $pagination
        ];
        
        http_response_code(200);
        echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    /**
     * Redirigir con JSON (para APIs)
     */
    public static function redirect($url, $data = null) {
        $response = [
            'success' => true,
            'redirect' => $url
        ];
        
        if ($data) {
            $response['data'] = $data;
        }
        
        echo json_encode($response);
        exit;
    }
    
    /**
     * Enviar archivo para descarga
     */
    public static function download($filePath, $fileName = null) {
        if (!file_exists($filePath)) {
            self::notFound('Archivo');
        }
        
        if (!$fileName) {
            $fileName = basename($filePath);
        }
        
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($filePath));
        
        readfile($filePath);
        exit;
    }
    
    /**
     * Enviar archivo para visualización
     */
    public static function file($filePath, $mimeType = null) {
        if (!file_exists($filePath)) {
            self::notFound('Archivo');
        }
        
        if (!$mimeType) {
            $mimeType = mime_content_type($filePath);
        }
        
        header('Content-Type: ' . $mimeType);
        header('Content-Length: ' . filesize($filePath));
        
        readfile($filePath);
        exit;
    }
}
?>
