<?php
/**
 * Configuración del servicio de email
 */

return [
    // Driver a usar: 'phpmailer', 'mailgun', 'sendgrid', 'ses'
    'driver' => env('EMAIL_DRIVER', 'phpmailer'),
    
    // Configuración para PHPMailer
    'phpmailer' => [
        'host' => env('EMAIL_HOST', 'smtp.gmail.com'),
        'port' => env('EMAIL_PORT', 587),
        'username' => env('EMAIL_USER'),
        'password' => env('EMAIL_PASS'),
        'encryption' => env('EMAIL_ENCRYPTION', 'tls'),
        'timeout' => 30,
        'debug' => env('APP_ENV') === 'development' ? 2 : 0,
    ],
    
    // Configuración para Mailgun
    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],
    
    // Configuración para SendGrid
    'sendgrid' => [
        'api_key' => env('SENDGRID_API_KEY'),
        'version' => '2013-10-22',
    ],
    
    // Configuración para Amazon SES
    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
        'version' => 'latest',
    ],
    
    // Configuración del remitente
    'from' => [
        'address' => env('EMAIL_FROM_ADDRESS', 'no-reply@libreria.com'),
        'name' => env('EMAIL_FROM_NAME', 'Libreria Online'),
    ],
    
    // Configuración del reply-to
    'reply_to' => [
        'address' => env('EMAIL_REPLY_TO', 'soporte@libreria.com'),
        'name' => env('EMAIL_REPLY_TO_NAME', 'Soporte Libreria'),
    ],
    
    // Plantillas de email
    'templates' => [
        'verification' => [
            'subject' => 'Verifica tu cuenta - Libreria Online',
            'view' => 'emails/verification.html',
        ],
        'password_reset' => [
            'subject' => 'Recuperación de contraseña - Libreria Online',
            'view' => 'emails/password-reset.html',
        ],
        'order_confirmation' => [
            'subject' => 'Confirmación de pedido #:order_number',
            'view' => 'emails/order-confirmation.html',
        ],
        'order_shipped' => [
            'subject' => 'Tu pedido ha sido enviado #:order_number',
            'view' => 'emails/order-shipped.html',
        ],
        'order_delivered' => [
            'subject' => 'Tu pedido ha sido entregado #:order_number',
            'view' => 'emails/order-delivered.html',
        ],
        'welcome' => [
            'subject' => '¡Bienvenido a Libreria Online!',
            'view' => 'emails/welcome.html',
        ],
    ],
    
    // Configuración de cola de emails
    'queue' => [
        'enabled' => env('EMAIL_QUEUE_ENABLED', false),
        'connection' => env('EMAIL_QUEUE_CONNECTION', 'database'),
        'queue' => env('EMAIL_QUEUE_NAME', 'emails'),
        'delay' => env('EMAIL_QUEUE_DELAY', 0),
    ],
    
    // Configuración de reintentos
    'retry' => [
        'attempts' => 3,
        'delay' => 60, // segundos
    ],
    
    // Configuración de testing
    'testing' => [
        'enabled' => env('APP_ENV') === 'testing',
        'to' => env('EMAIL_TEST_TO'),
        'log' => env('EMAIL_LOG', false),
        'log_path' => LOG_PATH . '/emails.log',
    ],
];
?>
