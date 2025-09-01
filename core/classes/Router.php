<?php
namespace Core\Classes;

/**
 * URL Router Class
 */
class Router
{
    private array $routes = [];
    private array $namedRoutes = [];
    private array $middleware = [];
    private string $currentRoute = '';

    public function __construct()
    {
        $this->loadRoutes();
    }

    public function get(string $pattern, $handler, string $name = ''): void
    {
        $this->addRoute('GET', $pattern, $handler, $name);
    }

    public function post(string $pattern, $handler, string $name = ''): void
    {
        $this->addRoute('POST', $pattern, $handler, $name);
    }

    public function put(string $pattern, $handler, string $name = ''): void
    {
        $this->addRoute('PUT', $pattern, $handler, $name);
    }

    public function delete(string $pattern, $handler, string $name = ''): void
    {
        $this->addRoute('DELETE', $pattern, $handler, $name);
    }

    public function group(array $attributes, callable $callback): void
    {
        $prefix = $attributes['prefix'] ?? '';
        $middleware = $attributes['middleware'] ?? [];
        
        $originalMiddleware = $this->middleware;
        $this->middleware = array_merge($this->middleware, $middleware);
        
        call_user_func($callback, $this);
        
        $this->middleware = $originalMiddleware;
    }

    private function addRoute(string $method, string $pattern, $handler, string $name): void
    {
        $route = [
            'method' => $method,
            'pattern' => $pattern,
            'handler' => $handler,
            'middleware' => $this->middleware,
            'name' => $name
        ];
        
        $this->routes[] = $route;
        
        if ($name) {
            $this->namedRoutes[$name] = $route;
        }
    }

    public function dispatch(): void
    {
        $requestMethod = $_SERVER['REQUEST_METHOD'];
        $requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        
        // Remove leading slash
        $requestUri = ltrim($requestUri, '/');
        
        foreach ($this->routes as $route) {
            if ($route['method'] === $requestMethod && $this->matchPattern($route['pattern'], $requestUri)) {
                $this->currentRoute = $requestUri;
                
                // Execute middleware
                foreach ($route['middleware'] as $middleware) {
                    $this->executeMiddleware($middleware);
                }
                
                // Execute handler
                $this->executeHandler($route['handler'], $this->extractParams($route['pattern'], $requestUri));
                return;
            }
        }
        
        // No route found
        $this->handleNotFound();
    }

    private function matchPattern(string $pattern, string $uri): bool
    {
        // Convert pattern to regex
        $pattern = preg_replace('/\{([^}]+)\}/', '([^/]+)', $pattern);
        $pattern = '#^' . $pattern . '$#';
        
        return preg_match($pattern, $uri);
    }

    private function extractParams(string $pattern, string $uri): array
    {
        $params = [];
        
        // Extract parameter names from pattern
        preg_match_all('/\{([^}]+)\}/', $pattern, $paramNames);
        
        // Extract values from URI
        $pattern = preg_replace('/\{([^}]+)\}/', '([^/]+)', $pattern);
        $pattern = '#^' . $pattern . '$#';
        
        if (preg_match($pattern, $uri, $matches)) {
            array_shift($matches); // Remove full match
            
            for ($i = 0; $i < count($paramNames[1]); $i++) {
                $params[$paramNames[1][$i]] = $matches[$i] ?? '';
            }
        }
        
        return $params;
    }

    private function executeMiddleware(string $middleware): void
    {
        $middlewareClass = "Core\\Middleware\\{$middleware}Middleware";
        
        if (class_exists($middlewareClass)) {
            $instance = new $middlewareClass();
            $instance->handle();
        }
    }

    private function executeHandler($handler, array $params = []): void
    {
        if (is_string($handler)) {
            // Controller@method format
            if (strpos($handler, '@') !== false) {
                [$controllerClass, $method] = explode('@', $handler);
                
                // Add namespace if not present
                if (strpos($controllerClass, '\\') === false) {
                    $controllerClass = "App\\Controllers\\{$controllerClass}";
                }
                
                if (class_exists($controllerClass)) {
                    $controller = new $controllerClass();
                    
                    if (method_exists($controller, $method)) {
                        call_user_func_array([$controller, $method], $params);
                        return;
                    }
                }
            }
        } elseif (is_callable($handler)) {
            call_user_func_array($handler, $params);
            return;
        }
        
        throw new \Exception("Invalid route handler");
    }

    private function handleNotFound(): void
    {
        http_response_code(404);
        
        $view = new View();
        $view->render('errors/404');
    }

    public function route(string $name, array $params = []): string
    {
        if (!isset($this->namedRoutes[$name])) {
            throw new \Exception("Route not found: $name");
        }
        
        $route = $this->namedRoutes[$name];
        $url = $route['pattern'];
        
        // Replace parameters
        foreach ($params as $key => $value) {
            $url = str_replace("{{$key}}", $value, $url);
        }
        
        return ($_ENV['APP_URL'] ?? '') . '/' . $url;
    }

    private function loadRoutes(): void
    {
        // Define application routes
        $this->defineRoutes();
    }

    private function defineRoutes(): void
    {
        // Authentication routes
        $this->get('', 'HomeController@index', 'home');
        $this->get('login', 'AuthController@showLogin', 'login');
        $this->post('login', 'AuthController@login');
        $this->get('register', 'AuthController@showRegister', 'register');
        $this->post('register', 'AuthController@register');
        $this->post('logout', 'AuthController@logout', 'logout');
        
        // Admin routes
        $this->group(['prefix' => 'admin', 'middleware' => ['Auth', 'Role:admin']], function($router) {
            $router->get('dashboard', 'Admin\\DashboardController@index', 'admin.dashboard');
            $router->get('users', 'Admin\\UserController@index', 'admin.users');
            $router->get('users/create', 'Admin\\UserController@create', 'admin.users.create');
            $router->post('users', 'Admin\\UserController@store', 'admin.users.store');
            $router->get('users/{id}', 'Admin\\UserController@show', 'admin.users.show');
            $router->get('users/{id}/edit', 'Admin\\UserController@edit', 'admin.users.edit');
            $router->put('users/{id}', 'Admin\\UserController@update', 'admin.users.update');
            $router->delete('users/{id}', 'Admin\\UserController@destroy', 'admin.users.destroy');
        });
        
        // Student routes
        $this->group(['prefix' => 'student', 'middleware' => ['Auth']], function($router) {
            $router->get('dashboard', 'Student\\StudentController@dashboard', 'student.dashboard');
            $router->get('profile', 'Student\\StudentController@profile', 'student.profile');
            $router->post('profile', 'Student\\StudentController@updateProfile', 'student.profile.update');
            $router->get('attendance', 'Student\\StudentController@attendance', 'student.attendance');
            $router->get('fees', 'Student\\StudentController@fees', 'student.fees');
            $router->get('results', 'Student\\StudentController@results', 'student.results');
            $router->get('timetable', 'Student\\StudentController@timetable', 'student.timetable');
        });
        
        // Faculty routes
        $this->group(['prefix' => 'faculty', 'middleware' => ['Auth', 'Role:faculty']], function($router) {
            $router->get('dashboard', 'Faculty\\FacultyController@dashboard', 'faculty.dashboard');
            $router->get('profile', 'Faculty\\FacultyController@profile', 'faculty.profile');
            $router->get('students', 'Faculty\\FacultyController@students', 'faculty.students');
            $router->get('attendance', 'Faculty\\FacultyController@attendance', 'faculty.attendance');
            $router->post('attendance', 'Faculty\\FacultyController@markAttendance');
            $router->get('timetable', 'Faculty\\FacultyController@timetable', 'faculty.timetable');
        });
        
        // API routes
        $this->group(['prefix' => 'api/v1'], function($router) {
            $router->post('auth/login', 'Api\\AuthApiController@login');
            $router->post('auth/logout', 'Api\\AuthApiController@logout');
            $router->get('students', 'Api\\StudentApiController@index');
            $router->get('attendance', 'Api\\AttendanceApiController@index');
            $router->post('notifications', 'Api\\NotificationApiController@send');
        });
    }
}
?>