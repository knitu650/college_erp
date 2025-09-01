<?php

return [
    'default' => $_ENV['MAIL_DRIVER'] ?? 'smtp',
    
    'mailers' => [
        'smtp' => [
            'transport' => 'smtp',
            'host' => $_ENV['MAIL_HOST'] ?? 'localhost',
            'port' => $_ENV['MAIL_PORT'] ?? 587,
            'encryption' => $_ENV['MAIL_ENCRYPTION'] ?? 'tls',
            'username' => $_ENV['MAIL_USERNAME'] ?? '',
            'password' => $_ENV['MAIL_PASSWORD'] ?? '',
            'timeout' => 60,
            'auth_mode' => null,
        ],
        
        'sendmail' => [
            'transport' => 'sendmail',
            'path' => '/usr/sbin/sendmail -bs',
        ],
        
        'log' => [
            'transport' => 'log',
            'channel' => 'mail',
        ],
        
        'array' => [
            'transport' => 'array',
        ],
    ],
    
    'from' => [
        'address' => $_ENV['MAIL_FROM_ADDRESS'] ?? 'noreply@collegeerp.com',
        'name' => $_ENV['MAIL_FROM_NAME'] ?? 'College ERP System',
    ],
    
    'markdown' => [
        'theme' => 'default',
        'paths' => [
            __DIR__ . '/../app/views/emails',
        ],
    ],
    
    'templates' => [
        'welcome' => 'emails/welcome',
        'password_reset' => 'emails/password_reset',
        'admission_confirmation' => 'emails/admission_confirmation',
        'fee_reminder' => 'emails/fee_reminder',
        'exam_notification' => 'emails/exam_notification',
        'result_declaration' => 'emails/result_declaration',
        'attendance_alert' => 'emails/attendance_alert',
        'leave_approval' => 'emails/leave_approval',
        'announcement' => 'emails/announcement',
        'newsletter' => 'emails/newsletter',
    ],
    
    'queue' => [
        'enabled' => true,
        'queue_name' => 'emails',
        'max_retries' => 3,
        'retry_delay' => 300, // 5 minutes
    ],
    
    'rate_limiting' => [
        'enabled' => true,
        'max_emails_per_hour' => 100,
        'max_emails_per_day' => 1000,
    ],
    
    'tracking' => [
        'enabled' => true,
        'open_tracking' => true,
        'click_tracking' => true,
        'unsubscribe_tracking' => true,
    ],
    
    'validation' => [
        'verify_email_addresses' => true,
        'bounce_handling' => true,
        'spam_check' => true,
    ]
];