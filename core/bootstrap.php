<?php
/**
 * Application Bootstrap
 * 
 * This file initializes the core application components
 */

// Set error reporting based on environment
if ($_ENV['APP_DEBUG'] ?? false) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Set timezone
date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'UTC');

// Set memory limit
ini_set('memory_limit', '256M');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include configuration files
$configFiles = [
    'app.php',
    'database.php',
    'constants.php'
];

foreach ($configFiles as $configFile) {
    $path = CONFIG_PATH . DS . $configFile;
    if (file_exists($path)) {
        require_once $path;
    }
}

// Include helper functions
$helperFiles = glob(CORE_PATH . DS . 'helpers' . DS . '*.php');
foreach ($helperFiles as $helperFile) {
    require_once $helperFile;
}

// Initialize core services
spl_autoload_register(function ($className) {
    $className = str_replace('\\', DS, $className);
    $paths = [
        ROOT_PATH . DS . $className . '.php',
        CORE_PATH . DS . 'classes' . DS . basename($className) . '.php',
        APP_PATH . DS . $className . '.php'
    ];
    
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

// Initialize logger
$logger = new Core\Classes\Logger();

// Register error handler
set_error_handler(function($severity, $message, $file, $line) use ($logger) {
    if (error_reporting() & $severity) {
        $logger->error("Error: $message in $file on line $line");
        
        if ($_ENV['APP_DEBUG'] ?? false) {
            throw new ErrorException($message, 0, $severity, $file, $line);
        }
    }
});

// Register exception handler
set_exception_handler(function($exception) use ($logger) {
    $logger->error("Uncaught Exception: " . $exception->getMessage(), [
        'file' => $exception->getFile(),
        'line' => $exception->getLine(),
        'trace' => $exception->getTraceAsString()
    ]);
    
    if ($_ENV['APP_DEBUG'] ?? false) {
        echo "<h1>Uncaught Exception</h1>";
        echo "<p>" . htmlspecialchars($exception->getMessage()) . "</p>";
        echo "<pre>" . htmlspecialchars($exception->getTraceAsString()) . "</pre>";
    } else {
        http_response_code(500);
        include APP_PATH . DS . 'views' . DS . 'errors' . DS . '500.php';
    }
});
?>