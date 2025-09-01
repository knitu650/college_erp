<?php

namespace Core\Classes;

use Exception;

abstract class Controller
{
    protected $request;
    protected $response;
    protected $view;
    protected $session;
    protected $auth;
    protected $validator;
    protected $middleware = [];
    
    public function __construct()
    {
        $this->request = new Request();
        $this->response = new Response();
        $this->view = new View();
        $this->session = new Session();
        $this->auth = new Auth();
        $this->validator = new Validation();
        
        $this->initializeController();
    }
    
    protected function initializeController()
    {
        // Override in child controllers for initialization
    }
    
    public function callAction($method, $parameters = [])
    {
        try {
            // Run middleware before action
            $this->runMiddleware('before');
            
            // Check if method exists
            if (!method_exists($this, $method)) {
                throw new Exception("Method {$method} not found in " . get_class($this));
            }
            
            // Call the action method
            $result = call_user_func_array([$this, $method], $parameters);
            
            // Run middleware after action
            $this->runMiddleware('after');
            
            return $result;
            
        } catch (Exception $e) {
            Logger::error('Controller action failed', [
                'controller' => get_class($this),
                'method' => $method,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return $this->handleException($e);
        }
    }
    
    protected function runMiddleware($type)
    {
        foreach ($this->middleware as $middleware) {
            if (is_string($middleware)) {
                $middlewareClass = $middleware;
                $middlewareInstance = new $middlewareClass();
            } else {
                $middlewareInstance = $middleware;
            }
            
            if (method_exists($middlewareInstance, $type)) {
                $middlewareInstance->$type($this->request, $this->response);
            }
        }
    }
    
    protected function handleException(Exception $e)
    {
        if ($this->request->isAjax() || $this->request->expectsJson()) {
            return $this->jsonError($e->getMessage(), 500);
        }
        
        return $this->view->render('errors/500', [
            'error' => $e->getMessage(),
            'debug' => config('app.debug')
        ]);
    }
    
    protected function view($template, $data = [])
    {
        return $this->view->render($template, $data);
    }
    
    protected function json($data, $status = 200)
    {
        return $this->response->json($data, $status);
    }
    
    protected function jsonSuccess($message = 'Success', $data = null, $status = 200)
    {
        $response = [
            'success' => true,
            'message' => $message,
        ];
        
        if ($data !== null) {
            $response['data'] = $data;
        }
        
        return $this->json($response, $status);
    }
    
    protected function jsonError($message = 'Error', $status = 400, $errors = null)
    {
        $response = [
            'success' => false,
            'message' => $message,
        ];
        
        if ($errors !== null) {
            $response['errors'] = $errors;
        }
        
        return $this->json($response, $status);
    }
    
    protected function redirect($url, $status = 302)
    {
        return $this->response->redirect($url, $status);
    }
    
    protected function redirectBack($default = '/')
    {
        $referer = $this->request->getHeader('HTTP_REFERER');
        return $this->redirect($referer ?: $default);
    }
    
    protected function redirectWithSuccess($url, $message)
    {
        $this->session->setFlash('success', $message);
        return $this->redirect($url);
    }
    
    protected function redirectWithError($url, $message)
    {
        $this->session->setFlash('error', $message);
        return $this->redirect($url);
    }
    
    protected function redirectWithInput($url, $input = null)
    {
        $input = $input ?: $this->request->all();
        $this->session->setFlash('old_input', $input);
        return $this->redirect($url);
    }
    
    protected function validate($rules, $messages = [])
    {
        $data = $this->request->all();
        $validator = new Validation();
        
        if (!$validator->validate($data, $rules, $messages)) {
            if ($this->request->isAjax()) {
                throw new ValidationException($validator->getErrors());
            } else {
                $this->session->setFlash('errors', $validator->getErrors());
                $this->session->setFlash('old_input', $data);
                $this->redirectBack();
                exit;
            }
        }
        
        return $data;
    }
    
    protected function authorize($permission, $resource = null)
    {
        if (!$this->auth->can($permission, $resource)) {
            if ($this->request->isAjax()) {
                return $this->jsonError('Unauthorized', 403);
            } else {
                return $this->view('errors/403');
            }
        }
    }
    
    protected function requireAuth()
    {
        if (!$this->auth->check()) {
            if ($this->request->isAjax()) {
                return $this->jsonError('Authentication required', 401);
            } else {
                return $this->redirect('/auth/login');
            }
        }
    }
    
    protected function requireRole($roles)
    {
        if (!$this->auth->hasRole($roles)) {
            if ($this->request->isAjax()) {
                return $this->jsonError('Insufficient privileges', 403);
            } else {
                return $this->view('errors/403');
            }
        }
    }
    
    protected function paginate($query, $perPage = null)
    {
        $page = (int) $this->request->get('page', 1);
        $perPage = $perPage ?: (int) $this->request->get('per_page', DEFAULT_PAGE_SIZE);
        $perPage = min($perPage, MAX_PAGE_SIZE);
        
        return $this->db->paginate($query, [], $page, $perPage);
    }
    
    protected function search($model, $searchTerm, $searchFields = [])
    {
        if (empty($searchTerm) || empty($searchFields)) {
            return $model::all();
        }
        
        $instance = new $model();
        $conditions = [];
        $params = [];
        
        foreach ($searchFields as $field) {
            $conditions[] = "$field LIKE :search_$field";
            $params[":search_$field"] = "%$searchTerm%";
        }
        
        $whereClause = implode(' OR ', $conditions);
        $sql = "SELECT * FROM {$instance->table} WHERE ($whereClause)";
        
        if ($instance->softDeletes) {
            $sql .= " AND {$instance->deletedAt} IS NULL";
        }
        
        $results = $this->db->select($sql, $params);
        
        return array_map(function($result) use ($instance) {
            return $instance->newFromBuilder($result);
        }, $results);
    }
    
    protected function export($data, $filename, $format = 'excel')
    {
        switch (strtolower($format)) {
            case 'excel':
                $excel = new Excel();
                return $excel->export($data, $filename);
                
            case 'pdf':
                $pdf = new PDF();
                return $pdf->export($data, $filename);
                
            case 'csv':
                $csv = new CSV();
                return $csv->export($data, $filename);
                
            default:
                throw new Exception("Unsupported export format: $format");
        }
    }
    
    protected function upload($file, $path = 'uploads/', $allowedTypes = null)
    {
        $upload = new Upload();
        
        if ($allowedTypes) {
            $upload->setAllowedTypes($allowedTypes);
        }
        
        return $upload->handle($file, $path);
    }
    
    protected function sendNotification($users, $message, $channels = ['email'])
    {
        $notification = new Notification();
        return $notification->send($users, $message, $channels);
    }
    
    protected function logActivity($action, $description = null, $data = null)
    {
        $logger = new ActivityLogger();
        return $logger->log($action, $description, $data);
    }
    
    protected function cache($key, $callback = null, $ttl = null)
    {
        $cache = new Cache();
        
        if ($callback === null) {
            return $cache->get($key);
        }
        
        return $cache->remember($key, $callback, $ttl);
    }
    
    protected function clearCache($pattern = null)
    {
        $cache = new Cache();
        
        if ($pattern) {
            return $cache->forget($pattern);
        }
        
        return $cache->flush();
    }
    
    protected function rateLimit($key, $maxAttempts = 60, $decayMinutes = 1)
    {
        $rateLimiter = new RateLimiter();
        
        if ($rateLimiter->tooManyAttempts($key, $maxAttempts)) {
            $seconds = $rateLimiter->availableIn($key);
            
            if ($this->request->isAjax()) {
                return $this->jsonError("Too many attempts. Try again in $seconds seconds.", 429);
            } else {
                return $this->view('errors/429', ['seconds' => $seconds]);
            }
        }
        
        $rateLimiter->hit($key, $decayMinutes * 60);
    }
    
    protected function generateCsrfToken()
    {
        return $this->session->getCsrfToken();
    }
    
    protected function verifyCsrfToken()
    {
        $token = $this->request->get('_token') ?: $this->request->getHeader('X-CSRF-TOKEN');
        
        if (!$this->session->verifyCsrfToken($token)) {
            if ($this->request->isAjax()) {
                return $this->jsonError('CSRF token mismatch', 419);
            } else {
                return $this->view('errors/419');
            }
        }
    }
    
    protected function sanitizeInput($input)
    {
        if (is_array($input)) {
            return array_map([$this, 'sanitizeInput'], $input);
        }
        
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
    
    protected function formatResponse($data, $message = null, $meta = [])
    {
        $response = [
            'success' => true,
            'data' => $data,
        ];
        
        if ($message) {
            $response['message'] = $message;
        }
        
        if (!empty($meta)) {
            $response['meta'] = $meta;
        }
        
        return $response;
    }
    
    protected function handleValidationError($errors)
    {
        if ($this->request->isAjax()) {
            return $this->jsonError('Validation failed', 422, $errors);
        } else {
            $this->session->setFlash('errors', $errors);
            $this->session->setFlash('old_input', $this->request->all());
            return $this->redirectBack();
        }
    }
    
    protected function getUser()
    {
        return $this->auth->user();
    }
    
    protected function getUserId()
    {
        return $this->auth->id();
    }
    
    protected function getUserRole()
    {
        return $this->auth->user()->role ?? null;
    }
    
    protected function hasPermission($permission)
    {
        return $this->auth->can($permission);
    }
    
    protected function middleware($middleware)
    {
        $this->middleware[] = $middleware;
        return $this;
    }
    
    public function __call($method, $parameters)
    {
        throw new Exception("Method {$method} not found in " . get_class($this));
    }
}