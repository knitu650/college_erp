<?php
/**
 * College ERP System Entry Point
 * 
 * This file bootstraps the application and handles all incoming requests
 */

// Define application constants
define('APP_START_TIME', microtime(true));
define('DS', DIRECTORY_SEPARATOR);
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . DS . 'app');
define('CORE_PATH', ROOT_PATH . DS . 'core');
define('CONFIG_PATH', ROOT_PATH . DS . 'config');
define('PUBLIC_PATH', __DIR__);
define('UPLOAD_PATH', PUBLIC_PATH . DS . 'uploads');

// Load environment variables
if (file_exists(ROOT_PATH . DS . '.env')) {
    $dotenv = Dotenv\Dotenv::createImmutable(ROOT_PATH);
    $dotenv->load();
}

// Include composer autoloader
require_once ROOT_PATH . DS . 'vendor' . DS . 'autoload.php';

// Bootstrap the application
require_once CORE_PATH . DS . 'bootstrap.php';

try {
    // Initialize the application
    $app = new Core\Classes\Application();
    
    // Handle the request
    $app->run();
    
} catch (Exception $e) {
    // Handle fatal errors
    error_log("Fatal Error: " . $e->getMessage());
    
    if ($_ENV['APP_DEBUG'] ?? false) {
        echo "<h1>Application Error</h1>";
        echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
        echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    } else {
        include_once APP_PATH . DS . 'views' . DS . 'errors' . DS . '500.php';
    }
}
?>