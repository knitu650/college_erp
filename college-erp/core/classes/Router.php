<?php

namespace Core\Classes;

use Exception;

class Router
{
    private $routes = [];
    private $namedRoutes = [];
    private $middleware = [];
    private $currentGroup = null;
    private $groupStack = [];
    
    public function __construct()
    {
        $this->loadRoutes();
    }
    
    private function loadRoutes()
    {
        // Load route definitions
        $routeFiles = [
            __DIR__ . '/../../routes/web.php',
            __DIR__ . '/../../routes/api.php',
            __DIR__ . '/../../routes/admin.php',
        ];
        
        foreach ($routeFiles as $file) {
            if (file_exists($file)) {
                require $file;
            }
        }
    }
    
    public function get($path, $handler, $name = null)
    {
        return $this->addRoute('GET', $path, $handler, $name);
    }
    
    public function post($path, $handler, $name = null)
    {
        return $this->addRoute('POST', $path, $handler, $name);
    }
    
    public function put($path, $handler, $name = null)
    {
        return $this->addRoute('PUT', $path, $handler, $name);
    }
    
    public function patch($path, $handler, $name = null)
    {
        return $this->addRoute('PATCH', $path, $handler, $name);
    }
    
    public function delete($path, $handler, $name = null)
    {
        return $this->addRoute('DELETE', $path, $handler, $name);
    }
    
    public function any($path, $handler, $name = null)
    {
        $methods = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'];
        foreach ($methods as $method) {
            $this->addRoute($method, $path, $handler, $name);
        }
        return $this;
    }
    
    public function match($methods, $path, $handler, $name = null)
    {
        foreach ($methods as $method) {
            $this->addRoute($method, $path, $handler, $name);
        }
        return $this;
    }
    
    private function addRoute($method, $path, $handler, $name = null)
    {
        // Apply group prefix and middleware
        if ($this->currentGroup) {
            $path = $this->currentGroup['prefix'] . $path;
            $middleware = array_merge(
                $this->currentGroup['middleware'] ?? [],
                is_array($handler) && isset($handler['middleware']) ? $handler['middleware'] : []
            );
        } else {
            $middleware = is_array($handler) && isset($handler['middleware']) ? $handler['middleware'] : [];
        }
        
        $route = [
            'method' => $method,
            'path' => $this->normalizePath($path),
            'handler' => $handler,
            'middleware' => $middleware,
            'parameters' => [],
            'pattern' => $this->compilePattern($path),
        ];
        
        $this->routes[] = $route;
        
        // Store named route
        if ($name) {
            $this->namedRoutes[$name] = $route;
        }
        
        return $this;
    }
    
    public function group($attributes, $callback)
    {
        $this->groupStack[] = $this->currentGroup;
        
        $this->currentGroup = array_merge(
            $this->currentGroup ?? [],
            $attributes
        );
        
        call_user_func($callback, $this);
        
        $this->currentGroup = array_pop($this->groupStack);
        
        return $this;
    }
    
    public function prefix($prefix)
    {
        return $this->group(['prefix' => $prefix], function($router) {
            // Group will be applied in the callback
        });
    }
    
    public function middleware($middleware)
    {
        return $this->group(['middleware' => (array) $middleware], function($router) {
            // Group will be applied in the callback
        });
    }
    
    public function resource($name, $controller, $options = [])
    {
        $only = $options['only'] ?? ['index', 'show', 'create', 'store', 'edit', 'update', 'destroy'];
        $except = $options['except'] ?? [];
        $prefix = $options['prefix'] ?? '';
        
        $actions = array_diff($only, $except);
        
        $routes = [
            'index' => ['GET', "/{$name}", 'index'],
            'create' => ['GET', "/{$name}/create", 'create'],
            'store' => ['POST', "/{$name}", 'store'],
            'show' => ['GET', "/{$name}/{id}", 'show'],
            'edit' => ['GET', "/{$name}/{id}/edit", 'edit'],
            'update' => ['PUT', "/{$name}/{id}", 'update'],
            'destroy' => ['DELETE', "/{$name}/{id}", 'destroy'],
        ];
        
        foreach ($actions as $action) {
            if (isset($routes[$action])) {
                [$method, $path, $controllerMethod] = $routes[$action];
                $this->addRoute($method, $prefix . $path, $controller . '@' . $controllerMethod, "{$name}.{$action}");
            }
        }
        
        return $this;
    }
    
    public function resolve($method, $path)
    {
        $path = $this->normalizePath($path);
        
        foreach ($this->routes as $route) {
            if ($route['method'] === $method && $this->matchRoute($route, $path)) {
                return $this->executeRoute($route, $path);
            }
        }
        
        throw new Exception("Route not found: $method $path", 404);
    }
    
    private function matchRoute($route, $path)
    {
        if (preg_match($route['pattern'], $path, $matches)) {
            // Extract parameters
            $route['parameters'] = array_slice($matches, 1);
            return true;
        }
        
        return false;
    }
    
    private function executeRoute($route, $path)
    {
        // Run middleware
        foreach ($route['middleware'] as $middleware) {
            $this->runMiddleware($middleware);
        }
        
        // Parse handler
        if (is_string($route['handler'])) {
            [$controller, $method] = $this->parseHandler($route['handler']);
        } elseif (is_callable($route['handler'])) {
            return call_user_func_array($route['handler'], $route['parameters']);
        } else {
            throw new Exception('Invalid route handler');
        }
        
        // Instantiate controller and call method
        if (!class_exists($controller)) {
            throw new Exception("Controller not found: $controller");
        }
        
        $controllerInstance = new $controller();
        
        if (!method_exists($controllerInstance, $method)) {
            throw new Exception("Method not found: $controller@$method");
        }
        
        return $controllerInstance->callAction($method, $route['parameters']);
    }
    
    private function parseHandler($handler)
    {
        if (strpos($handler, '@') !== false) {
            [$controller, $method] = explode('@', $handler, 2);
        } else {
            $controller = $handler;
            $method = 'index';
        }
        
        // Add namespace if not present
        if (strpos($controller, '\\') === false) {
            $controller = 'App\\Controllers\\' . $controller;
        }
        
        return [$controller, $method];
    }
    
    private function runMiddleware($middleware)
    {
        if (is_string($middleware)) {
            $middlewareClass = config("app.middleware.{$middleware}");
            if ($middlewareClass && class_exists($middlewareClass)) {
                $middlewareInstance = new $middlewareClass();
                $middlewareInstance->handle(new Request(), new Response());
            }
        }
    }
    
    private function compilePattern($path)
    {
        // Convert route parameters to regex patterns
        $pattern = preg_replace('/\{([^}]+)\}/', '([^/]+)', $path);
        $pattern = str_replace('/', '\/', $pattern);
        return '/^' . $pattern . '$/';
    }
    
    private function normalizePath($path)
    {
        $path = '/' . trim($path, '/');
        return $path === '/' ? $path : rtrim($path, '/');
    }
    
    public function url($name, $parameters = [])
    {
        if (!isset($this->namedRoutes[$name])) {
            throw new Exception("Named route not found: $name");
        }
        
        $route = $this->namedRoutes[$name];
        $path = $route['path'];
        
        // Replace parameters in path
        foreach ($parameters as $key => $value) {
            $path = str_replace('{' . $key . '}', $value, $path);
        }
        
        $baseUrl = rtrim($_ENV['APP_URL'] ?? 'http://localhost', '/');
        return $baseUrl . $path;
    }
    
    public function redirect($path, $status = 302)
    {
        header("Location: $path", true, $status);
        exit;
    }
    
    public function back($default = '/')
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? $default;
        $this->redirect($referer);
    }
    
    public function getCurrentRoute()
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $path = $this->getCurrentPath();
        
        foreach ($this->routes as $route) {
            if ($route['method'] === $method && $this->matchRoute($route, $path)) {
                return $route;
            }
        }
        
        return null;
    }
    
    public function getCurrentPath()
    {
        $path = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($path, PHP_URL_PATH);
        return $this->normalizePath($path);
    }
    
    public function getRoutes()
    {
        return $this->routes;
    }
    
    public function getNamedRoutes()
    {
        return $this->namedRoutes;
    }
    
    public function hasRoute($name)
    {
        return isset($this->namedRoutes[$name]);
    }
    
    public function clearRoutes()
    {
        $this->routes = [];
        $this->namedRoutes = [];
        return $this;
    }
}