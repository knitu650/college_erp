<?php

return [
    'default' => $_ENV['BACKUP_DRIVER'] ?? 'local',
    
    'drivers' => [
        'local' => [
            'driver' => 'local',
            'path' => __DIR__ . '/../backups',
            'compression' => true,
            'encryption' => true,
        ],
        
        's3' => [
            'driver' => 's3',
            'key' => $_ENV['AWS_ACCESS_KEY_ID'] ?? '',
            'secret' => $_ENV['AWS_SECRET_ACCESS_KEY'] ?? '',
            'region' => $_ENV['AWS_DEFAULT_REGION'] ?? 'us-east-1',
            'bucket' => $_ENV['AWS_BACKUP_BUCKET'] ?? '',
            'prefix' => 'college-erp-backups/',
        ],
        
        'google_drive' => [
            'driver' => 'google_drive',
            'client_id' => $_ENV['GOOGLE_DRIVE_CLIENT_ID'] ?? '',
            'client_secret' => $_ENV['GOOGLE_DRIVE_CLIENT_SECRET'] ?? '',
            'refresh_token' => $_ENV['GOOGLE_DRIVE_REFRESH_TOKEN'] ?? '',
            'folder_id' => $_ENV['GOOGLE_DRIVE_FOLDER_ID'] ?? '',
        ],
        
        'dropbox' => [
            'driver' => 'dropbox',
            'access_token' => $_ENV['DROPBOX_ACCESS_TOKEN'] ?? '',
            'app_key' => $_ENV['DROPBOX_APP_KEY'] ?? '',
            'app_secret' => $_ENV['DROPBOX_APP_SECRET'] ?? '',
        ],
    ],
    
    'schedule' => [
        'database' => [
            'enabled' => true,
            'frequency' => $_ENV['BACKUP_DATABASE_FREQUENCY'] ?? 'daily',
            'time' => '02:00',
            'retention_days' => $_ENV['BACKUP_RETENTION_DAYS'] ?? 30,
        ],
        
        'files' => [
            'enabled' => true,
            'frequency' => $_ENV['BACKUP_FILES_FREQUENCY'] ?? 'weekly',
            'time' => '03:00',
            'retention_days' => $_ENV['BACKUP_RETENTION_DAYS'] ?? 30,
        ],
        
        'system' => [
            'enabled' => true,
            'frequency' => $_ENV['BACKUP_SYSTEM_FREQUENCY'] ?? 'monthly',
            'time' => '04:00',
            'retention_days' => $_ENV['BACKUP_RETENTION_DAYS'] ?? 90,
        ],
    ],
    
    'includes' => [
        'database' => [
            'structure' => true,
            'data' => true,
            'stored_procedures' => true,
            'views' => true,
            'triggers' => true,
            'functions' => true,
        ],
        
        'files' => [
            'uploads' => true,
            'documents' => true,
            'media' => true,
            'logs' => false,
            'cache' => false,
            'temp' => false,
        ],
        
        'system' => [
            'configuration' => true,
            'custom_code' => true,
            'themes' => true,
            'plugins' => true,
        ],
    ],
    
    'excludes' => [
        'patterns' => [
            '*.log',
            '*.tmp',
            '.git/*',
            'node_modules/*',
            'vendor/*',
            'storage/cache/*',
            'storage/temp/*',
        ],
        
        'tables' => [
            'cache',
            'sessions',
            'failed_jobs',
            'password_resets',
        ],
    ],
    
    'compression' => [
        'enabled' => true,
        'method' => 'gzip',
        'level' => 6,
    ],
    
    'encryption' => [
        'enabled' => true,
        'method' => 'AES-256-CBC',
        'key' => $_ENV['BACKUP_ENCRYPTION_KEY'] ?? '',
    ],
    
    'verification' => [
        'enabled' => true,
        'checksum_algorithm' => 'sha256',
        'integrity_check' => true,
    ],
    
    'notifications' => [
        'success' => [
            'email' => true,
            'slack' => false,
            'webhook' => false,
        ],
        'failure' => [
            'email' => true,
            'sms' => true,
            'slack' => true,
            'webhook' => true,
        ],
    ],
    
    'cleanup' => [
        'enabled' => true,
        'old_backups' => true,
        'failed_backups' => true,
        'temp_files' => true,
    ],
    
    'monitoring' => [
        'enabled' => true,
        'health_checks' => true,
        'performance_metrics' => true,
        'storage_usage' => true,
    ],
];