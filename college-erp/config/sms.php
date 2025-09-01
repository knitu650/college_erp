<?php

return [
    'default' => $_ENV['SMS_DRIVER'] ?? 'twilio',
    
    'drivers' => [
        'twilio' => [
            'sid' => $_ENV['TWILIO_SID'] ?? '',
            'token' => $_ENV['TWILIO_TOKEN'] ?? '',
            'from' => $_ENV['TWILIO_FROM'] ?? '',
            'webhook_url' => $_ENV['TWILIO_WEBHOOK_URL'] ?? '',
        ],
        
        'msg91' => [
            'auth_key' => $_ENV['MSG91_AUTH_KEY'] ?? '',
            'sender_id' => $_ENV['MSG91_SENDER_ID'] ?? '',
            'route' => $_ENV['MSG91_ROUTE'] ?? '4',
            'country_code' => $_ENV['MSG91_COUNTRY_CODE'] ?? '91',
        ],
        
        'textlocal' => [
            'api_key' => $_ENV['TEXTLOCAL_API_KEY'] ?? '',
            'sender' => $_ENV['TEXTLOCAL_SENDER'] ?? '',
            'test_mode' => $_ENV['TEXTLOCAL_TEST_MODE'] ?? false,
        ],
        
        'nexmo' => [
            'api_key' => $_ENV['NEXMO_API_KEY'] ?? '',
            'api_secret' => $_ENV['NEXMO_API_SECRET'] ?? '',
            'from' => $_ENV['NEXMO_FROM'] ?? '',
        ],
        
        'aws_sns' => [
            'key' => $_ENV['AWS_ACCESS_KEY_ID'] ?? '',
            'secret' => $_ENV['AWS_SECRET_ACCESS_KEY'] ?? '',
            'region' => $_ENV['AWS_DEFAULT_REGION'] ?? 'us-east-1',
        ],
        
        'log' => [
            'driver' => 'log',
            'channel' => 'sms',
        ],
        
        'array' => [
            'driver' => 'array',
        ],
    ],
    
    'templates' => [
        'welcome' => 'Welcome to {college_name}! Your registration is successful. Login ID: {username}, Password: {password}',
        'password_reset' => 'Your password reset OTP is: {otp}. Valid for 10 minutes. Do not share with anyone.',
        'fee_reminder' => 'Dear {student_name}, your fee of Rs.{amount} is due on {due_date}. Please pay to avoid late charges.',
        'exam_notification' => 'Exam Alert: {subject} exam on {date} at {time}. Venue: {venue}. Best of luck!',
        'attendance_alert' => 'Low Attendance Alert: {student_name} attendance is {percentage}%. Minimum required: 75%.',
        'admission_confirmation' => 'Congratulations! Your admission to {course} is confirmed. Report on {date} with documents.',
        'result_notification' => 'Your {exam} results are declared. Login to check your marks and grade.',
        'leave_approval' => 'Your leave application from {from_date} to {to_date} has been {status}.',
        'emergency_alert' => 'Emergency Alert: {message}. Please contact administration immediately.',
        'event_reminder' => 'Reminder: {event_name} on {date} at {time}. Venue: {venue}.',
    ],
    
    'rate_limiting' => [
        'enabled' => true,
        'max_sms_per_minute' => 10,
        'max_sms_per_hour' => 100,
        'max_sms_per_day' => 500,
    ],
    
    'queue' => [
        'enabled' => true,
        'queue_name' => 'sms',
        'max_retries' => 3,
        'retry_delay' => 300, // 5 minutes
    ],
    
    'validation' => [
        'verify_phone_numbers' => true,
        'country_code_required' => true,
        'format_numbers' => true,
    ],
    
    'logging' => [
        'enabled' => true,
        'log_successful' => true,
        'log_failed' => true,
        'retention_days' => 90,
    ],
    
    'delivery_reports' => [
        'enabled' => true,
        'webhook_url' => $_ENV['SMS_WEBHOOK_URL'] ?? '',
        'webhook_secret' => $_ENV['SMS_WEBHOOK_SECRET'] ?? '',
    ],
    
    'bulk_messaging' => [
        'enabled' => true,
        'batch_size' => 100,
        'delay_between_batches' => 5, // seconds
        'max_recipients' => 1000,
    ],
    
    'emergency' => [
        'enabled' => true,
        'bypass_rate_limits' => true,
        'priority_queue' => true,
        'immediate_delivery' => true,
    ],
];