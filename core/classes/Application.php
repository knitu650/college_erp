<?php
namespace Core\Classes;

/**
 * Main Application Class
 */
class Application
{
    private Router $router;
    private Database $database;
    private Logger $logger;

    public function __construct()
    {
        $this->database = Database::getInstance();
        $this->router = new Router();
        $this->logger = new Logger();
    }

    public function run(): void
    {
        try {
            // Handle CORS for API requests
            $this->handleCors();
            
            // Dispatch the request
            $this->router->dispatch();
            
        } catch (\Exception $e) {
            $this->handleException($e);
        }
    }

    private function handleCors(): void
    {
        // Check if this is an API request
        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        
        if (strpos($requestUri, '/api/') !== false) {
            header('Access-Control-Allow-Origin: *');
            header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
            
            // Handle preflight OPTIONS request
            if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
                http_response_code(200);
                exit;
            }
        }
    }

    private function handleException(\Exception $e): void
    {
        $this->logger->error("Application Exception", [
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ]);
        
        if ($_ENV['APP_DEBUG'] ?? false) {
            echo "<h1>Application Error</h1>";
            echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
            echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
        } else {
            http_response_code(500);
            
            $view = new View();
            $view->render('errors/500');
        }
    }

    public function getVersion(): string
    {
        return SYSTEM_VERSION;
    }

    public function getEnvironment(): string
    {
        return $_ENV['APP_ENV'] ?? 'production';
    }

    public function isDebug(): bool
    {
        return filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }
}
?>