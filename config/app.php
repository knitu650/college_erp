<?php
/**
 * Application Configuration
 */

return [
    'name' => $_ENV['APP_NAME'] ?? 'College ERP System',
    'env' => $_ENV['APP_ENV'] ?? 'production',
    'debug' => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
    'url' => $_ENV['APP_URL'] ?? 'http://localhost',
    'timezone' => $_ENV['APP_TIMEZONE'] ?? 'UTC',
    
    // Encryption
    'key' => $_ENV['APP_KEY'] ?? 'base64:' . base64_encode(random_bytes(32)),
    'cipher' => 'AES-256-CBC',
    
    // Localization
    'locale' => 'en',
    'fallback_locale' => 'en',
    
    // Providers
    'providers' => [
        'database' => Core\Classes\Database::class,
        'auth' => Core\Classes\Auth::class,
        'cache' => Core\Classes\Cache::class,
        'mailer' => Core\Classes\Mailer::class,
        'sms' => Core\Classes\SMS::class,
        'logger' => Core\Classes\Logger::class,
    ],
    
    // Middleware
    'middleware' => [
        'auth' => Core\Middleware\AuthMiddleware::class,
        'role' => Core\Middleware\RoleMiddleware::class,
        'csrf' => Core\Middleware\CsrfMiddleware::class,
        'throttle' => Core\Middleware\ThrottleMiddleware::class,
    ],
    
    // View settings
    'views' => [
        'path' => APP_PATH . DS . 'views',
        'cache' => ROOT_PATH . DS . 'storage' . DS . 'cache' . DS . 'views',
        'extension' => '.php'
    ],
    
    // Upload settings
    'uploads' => [
        'path' => PUBLIC_PATH . DS . 'uploads',
        'max_size' => $_ENV['MAX_UPLOAD_SIZE'] ?? '10M',
        'allowed_types' => explode(',', $_ENV['ALLOWED_FILE_TYPES'] ?? 'jpg,jpeg,png,pdf,doc,docx,xls,xlsx'),
        'image_quality' => 90
    ]
];
?>