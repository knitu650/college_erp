<?php

return [
    'default' => $_ENV['PAYMENT_GATEWAY'] ?? 'razorpay',
    
    'gateways' => [
        'razorpay' => [
            'key_id' => $_ENV['RAZORPAY_KEY_ID'] ?? '',
            'key_secret' => $_ENV['RAZORPAY_KEY_SECRET'] ?? '',
            'webhook_secret' => $_ENV['RAZORPAY_WEBHOOK_SECRET'] ?? '',
            'currency' => 'INR',
            'test_mode' => $_ENV['RAZORPAY_TEST_MODE'] ?? true,
            'webhook_url' => $_ENV['APP_URL'] . '/webhooks/razorpay',
        ],
        
        'paytm' => [
            'merchant_id' => $_ENV['PAYTM_MERCHANT_ID'] ?? '',
            'merchant_key' => $_ENV['PAYTM_MERCHANT_KEY'] ?? '',
            'website' => $_ENV['PAYTM_WEBSITE'] ?? 'WEBSTAGING',
            'industry_type' => $_ENV['PAYTM_INDUSTRY_TYPE'] ?? 'Retail',
            'channel_id' => $_ENV['PAYTM_CHANNEL_ID'] ?? 'WEB',
            'test_mode' => $_ENV['PAYTM_TEST_MODE'] ?? true,
            'callback_url' => $_ENV['APP_URL'] . '/payments/paytm/callback',
        ],
        
        'stripe' => [
            'public_key' => $_ENV['STRIPE_PUBLIC_KEY'] ?? '',
            'secret_key' => $_ENV['STRIPE_SECRET_KEY'] ?? '',
            'webhook_secret' => $_ENV['STRIPE_WEBHOOK_SECRET'] ?? '',
            'currency' => 'inr',
            'test_mode' => $_ENV['STRIPE_TEST_MODE'] ?? true,
            'webhook_url' => $_ENV['APP_URL'] . '/webhooks/stripe',
        ],
        
        'paypal' => [
            'client_id' => $_ENV['PAYPAL_CLIENT_ID'] ?? '',
            'client_secret' => $_ENV['PAYPAL_CLIENT_SECRET'] ?? '',
            'test_mode' => $_ENV['PAYPAL_TEST_MODE'] ?? true,
            'webhook_url' => $_ENV['APP_URL'] . '/webhooks/paypal',
        ],
        
        'phonepe' => [
            'merchant_id' => $_ENV['PHONEPE_MERCHANT_ID'] ?? '',
            'salt_key' => $_ENV['PHONEPE_SALT_KEY'] ?? '',
            'salt_index' => $_ENV['PHONEPE_SALT_INDEX'] ?? 1,
            'test_mode' => $_ENV['PHONEPE_TEST_MODE'] ?? true,
            'callback_url' => $_ENV['APP_URL'] . '/payments/phonepe/callback',
        ],
    ],
    
    'currency' => [
        'default' => 'INR',
        'symbol' => '₹',
        'precision' => 2,
        'format' => '{symbol}{amount}',
    ],
    
    'fees' => [
        'late_fee_percentage' => 2,
        'late_fee_grace_days' => 7,
        'installment_allowed' => true,
        'partial_payment_allowed' => true,
        'refund_processing_days' => 7,
        'receipt_auto_generation' => true,
    ],
    
    'security' => [
        'encrypt_payment_data' => true,
        'pci_compliance' => true,
        'fraud_detection' => true,
        'webhook_verification' => true,
        'ip_whitelist' => [],
    ],
    
    'notifications' => [
        'payment_success' => [
            'email' => true,
            'sms' => true,
            'push' => true,
        ],
        'payment_failed' => [
            'email' => true,
            'sms' => false,
            'push' => true,
        ],
        'refund_processed' => [
            'email' => true,
            'sms' => true,
            'push' => true,
        ],
    ],
    
    'reconciliation' => [
        'enabled' => true,
        'auto_reconcile' => true,
        'reconcile_interval' => 'daily',
        'mismatch_alert' => true,
    ],
    
    'reporting' => [
        'transaction_logs' => true,
        'settlement_reports' => true,
        'tax_reports' => true,
        'reconciliation_reports' => true,
    ],
    
    'limits' => [
        'min_amount' => 1,
        'max_amount' => 1000000,
        'daily_limit' => 500000,
        'monthly_limit' => 5000000,
    ],
    
    'retry' => [
        'enabled' => true,
        'max_attempts' => 3,
        'delay_seconds' => [60, 300, 900], // 1min, 5min, 15min
    ],
];