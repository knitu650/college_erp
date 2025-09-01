<?php

return [
    'name' => $_ENV['APP_NAME'] ?? 'College ERP System',
    'env' => $_ENV['APP_ENV'] ?? 'production',
    'debug' => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
    'url' => $_ENV['APP_URL'] ?? 'http://localhost',
    'timezone' => $_ENV['APP_TIMEZONE'] ?? 'UTC',
    'locale' => $_ENV['APP_LOCALE'] ?? 'en',
    'fallback_locale' => 'en',
    'key' => $_ENV['APP_KEY'] ?? '',
    
    'cipher' => 'AES-256-CBC',
    
    'providers' => [
        'auth' => Core\Classes\Auth::class,
        'session' => Core\Classes\Session::class,
        'cache' => Core\Classes\Cache::class,
        'mailer' => Core\Classes\Mailer::class,
        'sms' => Core\Classes\SMS::class,
        'upload' => Core\Classes\Upload::class,
        'pdf' => Core\Classes\PDF::class,
        'excel' => Core\Classes\Excel::class,
        'backup' => Core\Classes\Backup::class,
    ],
    
    'middleware' => [
        'auth' => Core\Middleware\AuthMiddleware::class,
        'role' => Core\Middleware\RoleMiddleware::class,
        'csrf' => Core\Middleware\CsrfMiddleware::class,
        'throttle' => Core\Middleware\ThrottleMiddleware::class,
    ],
    
    'aliases' => [
        'DB' => Core\Classes\Database::class,
        'View' => Core\Classes\View::class,
        'Router' => Core\Classes\Router::class,
        'Validator' => Core\Classes\Validation::class,
        'Logger' => Core\Classes\Logger::class,
    ],
    
    'paths' => [
        'views' => __DIR__ . '/../app/views',
        'cache' => __DIR__ . '/../storage/cache',
        'logs' => __DIR__ . '/../storage/logs',
        'uploads' => __DIR__ . '/../public/uploads',
        'temp' => __DIR__ . '/../storage/temp',
    ],
    
    'security' => [
        'csrf_protection' => true,
        'xss_protection' => true,
        'sql_injection_protection' => true,
        'rate_limiting' => true,
        'secure_headers' => true,
        'encryption_enabled' => true,
    ],
    
    'features' => [
        'biometric_attendance' => filter_var($_ENV['BIOMETRIC_ENABLED'] ?? false, FILTER_VALIDATE_BOOLEAN),
        'mobile_app' => true,
        'api_access' => true,
        'multi_language' => true,
        'real_time_notifications' => true,
        'advanced_reporting' => true,
        'backup_automation' => true,
    ]
];