<?php

return [
    'driver' => $_ENV['SESSION_DRIVER'] ?? 'file',
    
    'lifetime' => $_ENV['SESSION_LIFETIME'] ?? 7200, // 2 hours
    
    'expire_on_close' => false,
    
    'encrypt' => true,
    
    'files' => __DIR__ . '/../storage/cache/sessions',
    
    'connection' => null,
    
    'table' => 'sessions',
    
    'store' => null,
    
    'lottery' => [2, 100],
    
    'cookie' => [
        'name' => 'college_erp_session',
        'path' => '/',
        'domain' => null,
        'secure' => $_ENV['APP_ENV'] === 'production',
        'http_only' => true,
        'same_site' => 'lax',
    ],
    
    'security' => [
        'regenerate_id' => true,
        'regenerate_interval' => 300, // 5 minutes
        'fingerprint_check' => true,
        'ip_validation' => true,
        'user_agent_validation' => true,
    ],
    
    'cleanup' => [
        'enabled' => true,
        'probability' => 2,
        'divisor' => 100,
        'gc_maxlifetime' => 7200,
    ],
    
    'redis' => [
        'host' => $_ENV['REDIS_HOST'] ?? '127.0.0.1',
        'port' => $_ENV['REDIS_PORT'] ?? 6379,
        'password' => $_ENV['REDIS_PASSWORD'] ?? null,
        'database' => $_ENV['REDIS_DB'] ?? 0,
        'prefix' => 'college_erp_session:',
    ],
    
    'database' => [
        'table' => 'sessions',
        'connection' => null,
    ],
    
    'handlers' => [
        'file' => Core\Classes\Session\FileSessionHandler::class,
        'database' => Core\Classes\Session\DatabaseSessionHandler::class,
        'redis' => Core\Classes\Session\RedisSessionHandler::class,
        'memcached' => Core\Classes\Session\MemcachedSessionHandler::class,
    ],
];