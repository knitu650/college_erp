<?php

return [
    'default' => $_ENV['CACHE_DRIVER'] ?? 'file',
    
    'stores' => [
        'array' => [
            'driver' => 'array',
            'serialize' => false,
        ],
        
        'file' => [
            'driver' => 'file',
            'path' => __DIR__ . '/../storage/cache/data',
            'prefix' => 'college_erp',
        ],
        
        'redis' => [
            'driver' => 'redis',
            'connection' => 'cache',
            'prefix' => 'college_erp_cache',
        ],
        
        'memcached' => [
            'driver' => 'memcached',
            'persistent_id' => $_ENV['MEMCACHED_PERSISTENT_ID'] ?? null,
            'sasl' => [
                $_ENV['MEMCACHED_USERNAME'] ?? null,
                $_ENV['MEMCACHED_PASSWORD'] ?? null,
            ],
            'options' => [
                // Memcached options
            ],
            'servers' => [
                [
                    'host' => $_ENV['MEMCACHED_HOST'] ?? '127.0.0.1',
                    'port' => $_ENV['MEMCACHED_PORT'] ?? 11211,
                    'weight' => 100,
                ],
            ],
        ],
        
        'database' => [
            'driver' => 'database',
            'table' => 'cache',
            'connection' => null,
            'prefix' => 'college_erp',
        ],
    ],
    
    'prefix' => 'college_erp_cache',
    
    'ttl' => [
        'default' => $_ENV['CACHE_EXPIRE'] ?? 3600,
        'short' => 300,    // 5 minutes
        'medium' => 1800,  // 30 minutes
        'long' => 3600,    // 1 hour
        'extended' => 86400, // 24 hours
    ],
    
    'tags' => [
        'enabled' => true,
        'separator' => ':',
    ],
    
    'serialization' => [
        'method' => 'serialize',
        'compression' => false,
    ],
    
    'redis' => [
        'client' => 'phpredis',
        'options' => [
            'cluster' => $_ENV['REDIS_CLUSTER'] ?? 'redis',
            'prefix' => 'college_erp_cache:',
        ],
        'default' => [
            'url' => $_ENV['REDIS_URL'] ?? null,
            'host' => $_ENV['REDIS_HOST'] ?? '127.0.0.1',
            'password' => $_ENV['REDIS_PASSWORD'] ?? null,
            'port' => $_ENV['REDIS_PORT'] ?? 6379,
            'database' => $_ENV['REDIS_CACHE_DB'] ?? 1,
        ],
        'cache' => [
            'url' => $_ENV['REDIS_URL'] ?? null,
            'host' => $_ENV['REDIS_HOST'] ?? '127.0.0.1',
            'password' => $_ENV['REDIS_PASSWORD'] ?? null,
            'port' => $_ENV['REDIS_PORT'] ?? 6379,
            'database' => $_ENV['REDIS_CACHE_DB'] ?? 1,
        ],
    ],
    
    'memcached' => [
        'persistent_id' => $_ENV['MEMCACHED_PERSISTENT_ID'] ?? null,
        'sasl' => [
            $_ENV['MEMCACHED_USERNAME'] ?? null,
            $_ENV['MEMCACHED_PASSWORD'] ?? null,
        ],
        'options' => [],
        'servers' => [
            [
                'host' => $_ENV['MEMCACHED_HOST'] ?? '127.0.0.1',
                'port' => $_ENV['MEMCACHED_PORT'] ?? 11211,
                'weight' => 100,
            ],
        ],
    ],
    
    'strategies' => [
        'user_data' => 'medium',
        'system_settings' => 'extended',
        'academic_data' => 'long',
        'reports' => 'short',
        'api_responses' => 'short',
        'session_data' => 'medium',
    ],
    
    'auto_cleanup' => [
        'enabled' => true,
        'probability' => 2,
        'divisor' => 100,
    ],
];