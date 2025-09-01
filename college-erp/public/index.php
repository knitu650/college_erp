<?php

/**
 * College ERP System
 * Main Application Entry Point
 * 
 * @version 1.0.0
 * @author College ERP Team
 */

// Bootstrap the application
require_once __DIR__ . '/../core/bootstrap.php';

use Core\Classes\Router;
use Core\Classes\Request;
use Core\Classes\Response;
use Core\Classes\Logger;

try {
    // Initialize router
    $router = new Router();
    $request = new Request();
    
    // Get request method and path
    $method = $request->method();
    $path = $request->path();
    
    // Handle method override for forms
    if ($method === 'POST' && $request->has('_method')) {
        $method = strtoupper($request->get('_method'));
    }
    
    // Resolve and execute route
    $response = $router->resolve($method, $path);
    
    // Send response if it's a Response object
    if ($response instanceof Response) {
        $response->send();
    } elseif (is_string($response)) {
        echo $response;
    }
    
} catch (Exception $e) {
    Logger::error('Application error', [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString(),
        'url' => $_SERVER['REQUEST_URI'] ?? 'unknown',
        'method' => $_SERVER['REQUEST_METHOD'] ?? 'unknown',
        'ip' => getClientIP()
    ]);
    
    // Handle different types of errors
    $statusCode = $e->getCode() ?: 500;
    
    if ($request->isAjax() || $request->expectsJson()) {
        $response = new Response();
        $response->json([
            'success' => false,
            'message' => config('app.debug') ? $e->getMessage() : 'An error occurred',
            'code' => $statusCode
        ], $statusCode)->send();
    } else {
        http_response_code($statusCode);
        
        $errorView = __DIR__ . "/../app/views/errors/{$statusCode}.php";
        if (file_exists($errorView)) {
            include $errorView;
        } else {
            include __DIR__ . '/../app/views/errors/500.php';
        }
    }
}

// Clean up
if (ob_get_level()) {
    ob_end_flush();
}