<?php
require_once __DIR__ . '/../vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Servicio de envío de emails usando PHPMailer
 */
class EmailService {
    private $mailer;
    
    public function __construct() {
        $this->mailer = new PHPMailer(true);
        $this->configurar();
    }
    
    /**
     * Configurar PHPMailer con datos de .env
     */
    private function configurar() {
        try {
            // Configuración del servidor SMTP
            $this->mailer->isSMTP();
            $this->mailer->Host = getenv('EMAIL_HOST') ?: 'smtp.gmail.com';
            $this->mailer->SMTPAuth = true;
            $this->mailer->Username = getenv('EMAIL_USER');
            $this->mailer->Password = getenv('EMAIL_PASS');
            $this->mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $this->mailer->Port = getenv('EMAIL_PORT') ?: 587;
            
            // Configuración del remitente
            $this->mailer->setFrom(
                getenv('EMAIL_FROM') ?: 'no-reply@libreria.com',
                getenv('EMAIL_FROM_NAME') ?: 'Libreria Online'
            );
            
            $this->mailer->isHTML(true);
            
        } catch (Exception $e) {
            throw new Exception("Error configurando email: " . $e->getMessage());
        }
    }
    
    /**
     * Enviar email de verificación de cuenta
     */
    public function enviarVerificacion($email, $nombre, $codigoVerificacion) {
        try {
            $appUrl = getenv('APP_URL') ?: 'http://localhost';
            $enlaceVerificacion = $appUrl . "/backend/verificar.php?token=" . $codigoVerificacion;
            
            $this->mailer->addAddress($email, $nombre);
            $this->mailer->Subject = 'Verifica tu cuenta - Libreria Online';
            
            $html = $this->plantillaVerificacion($nombre, $enlaceVerificacion);
            $this->mailer->Body = $html;
            $this->mailer->AltBody = strip_tags($html);
            
            $this->mailer->send();
            return true;
            
        } catch (Exception $e) {
            error_log("Error enviando email de verificación: " . $this->mailer->ErrorInfo);
            return false;
        }
    }
    
    /**
     * Enviar email de recuperación de contraseña
     */
    public function enviarRecuperacion($email, $nombre, $token) {
        try {
            $appUrl = getenv('APP_URL') ?: 'http://localhost';
            $enlaceReset = $appUrl . "/frontend/views/auth/reset-password.html?token=" . $token;
            
            $this->mailer->addAddress($email, $nombre);
            $this->mailer->Subject = 'Recuperación de contraseña - Libreria Online';
            
            $html = $this->plantillaRecuperacion($nombre, $enlaceReset);
            $this->mailer->Body = $html;
            $this->mailer->AltBody = strip_tags($html);
            
            $this->mailer->send();
            return true;
            
        } catch (Exception $e) {
            error_log("Error enviando email de recuperación: " . $this->mailer->ErrorInfo);
            return false;
        }
    }
    
    /**
     * Plantilla HTML para verificación de email
     */
    private function plantillaVerificacion($nombre, $enlace) {
        return <<<HTML
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #4CAF50; color: white; padding: 20px; text-align: center; }
                .button { display: inline-block; background: #4CAF50; color: white; padding: 12px 24px; 
                         text-decoration: none; border-radius: 4px; margin: 15px 0; }
                .footer { margin-top: 30px; font-size: 12px; color: #666; border-top: 1px solid #ddd; padding-top: 20px; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>Libreria Online</h1>
                </div>
                
                <h2>¡Hola $nombre!</h2>
                <p>Gracias por registrarte en nuestra librería online.</p>
                <p>Para activar tu cuenta y comenzar a comprar, haz clic en el siguiente botón:</p>
                
                <p style="text-align: center;">
                    <a href="$enlace" class="button">Verificar mi cuenta</a>
                </p>
                
                <p>O copia y pega este enlace en tu navegador:</p>
                <p style="word-break: break-all; background: #f5f5f5; padding: 10px; border-radius: 4px;">
                    $enlace
                </p>
                
                <p><strong>Este enlace expirará en 24 horas.</strong></p>
                
                <div class="footer">
                    <p>Si no te registraste en Libreria Online, ignora este correo.</p>
                    <p>&copy; " . date('Y') . " Libreria Online. Todos los derechos reservados.</p>
                </div>
            </div>
        </body>
        </html>
        HTML;
    }
    
    /**
     * Plantilla HTML para recuperación de contraseña
     */
    private function plantillaRecuperacion($nombre, $enlace) {
        return <<<HTML
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #2196F3; color: white; padding: 20px; text-align: center; }
                .button { display: inline-block; background: #2196F3; color: white; padding: 12px 24px; 
                         text-decoration: none; border-radius: 4px; margin: 15px 0; }
                .warning { background: #fff3cd; border: 1px solid #ffc107; padding: 10px; border-radius: 4px; margin: 15px 0; }
                .footer { margin-top: 30px; font-size: 12px; color: #666; border-top: 1px solid #ddd; padding-top: 20px; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>Libreria Online</h1>
                </div>
                
                <h2>Hola $nombre,</h2>
                <p>Recibimos una solicitud para restablecer la contraseña de tu cuenta.</p>
                
                <div class="warning">
                    <p><strong>¿No solicitaste este cambio?</strong> Si no fuiste tú, ignora este correo.</p>
                </div>
                
                <p>Para crear una nueva contraseña, haz clic en el siguiente botón:</p>
                
                <p style="text-align: center;">
                    <a href="$enlace" class="button">Restablecer contraseña</a>
                </p>
                
                <p>O copia y pega este enlace en tu navegador:</p>
                <p style="word-break: break-all; background: #f5f5f5; padding: 10px; border-radius: 4px;">
                    $enlace
                </p>
                
                <p><strong>Este enlace expirará en 1 hora por seguridad.</strong></p>
                
                <div class="footer">
                    <p>&copy; " . date('Y') . " Libreria Online. Todos los derechos reservados.</p>
                </div>
            </div>
        </body>
        </html>
        HTML;
    }
}
?>
