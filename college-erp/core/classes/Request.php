<?php

namespace Core\Classes;

class Request
{
    private $data = [];
    private $files = [];
    private $headers = [];
    private $server = [];
    
    public function __construct()
    {
        $this->data = array_merge($_GET, $_POST);
        $this->files = $_FILES;
        $this->headers = $this->getAllHeaders();
        $this->server = $_SERVER;
        
        // Parse JSON input for API requests
        if ($this->isJson()) {
            $json = json_decode(file_get_contents('php://input'), true);
            if ($json) {
                $this->data = array_merge($this->data, $json);
            }
        }
    }
    
    public function all()
    {
        return $this->data;
    }
    
    public function get($key, $default = null)
    {
        return $this->data[$key] ?? $default;
    }
    
    public function has($key)
    {
        return isset($this->data[$key]);
    }
    
    public function only($keys)
    {
        $keys = is_array($keys) ? $keys : func_get_args();
        $result = [];
        
        foreach ($keys as $key) {
            if ($this->has($key)) {
                $result[$key] = $this->get($key);
            }
        }
        
        return $result;
    }
    
    public function except($keys)
    {
        $keys = is_array($keys) ? $keys : func_get_args();
        $result = $this->all();
        
        foreach ($keys as $key) {
            unset($result[$key]);
        }
        
        return $result;
    }
    
    public function input($key, $default = null)
    {
        return $this->get($key, $default);
    }
    
    public function query($key = null, $default = null)
    {
        if ($key === null) {
            return $_GET;
        }
        
        return $_GET[$key] ?? $default;
    }
    
    public function post($key = null, $default = null)
    {
        if ($key === null) {
            return $_POST;
        }
        
        return $_POST[$key] ?? $default;
    }
    
    public function file($key)
    {
        return $this->files[$key] ?? null;
    }
    
    public function hasFile($key)
    {
        return isset($this->files[$key]) && $this->files[$key]['error'] === UPLOAD_ERR_OK;
    }
    
    public function files()
    {
        return $this->files;
    }
    
    public function header($key, $default = null)
    {
        $key = strtoupper(str_replace('-', '_', $key));
        return $this->headers[$key] ?? $default;
    }
    
    public function getHeader($key, $default = null)
    {
        return $this->header($key, $default);
    }
    
    public function headers()
    {
        return $this->headers;
    }
    
    private function getAllHeaders()
    {
        $headers = [];
        
        foreach ($_SERVER as $key => $value) {
            if (strpos($key, 'HTTP_') === 0) {
                $headers[$key] = $value;
            }
        }
        
        return $headers;
    }
    
    public function method()
    {
        return strtoupper($this->server['REQUEST_METHOD'] ?? 'GET');
    }
    
    public function isMethod($method)
    {
        return $this->method() === strtoupper($method);
    }
    
    public function isGet()
    {
        return $this->isMethod('GET');
    }
    
    public function isPost()
    {
        return $this->isMethod('POST');
    }
    
    public function isPut()
    {
        return $this->isMethod('PUT');
    }
    
    public function isDelete()
    {
        return $this->isMethod('DELETE');
    }
    
    public function isPatch()
    {
        return $this->isMethod('PATCH');
    }
    
    public function url()
    {
        $protocol = $this->isSecure() ? 'https' : 'http';
        $host = $this->getHost();
        $uri = $this->getRequestUri();
        
        return $protocol . '://' . $host . $uri;
    }
    
    public function fullUrl()
    {
        return $this->url();
    }
    
    public function path()
    {
        $uri = $this->getRequestUri();
        return parse_url($uri, PHP_URL_PATH);
    }
    
    public function getRequestUri()
    {
        return $this->server['REQUEST_URI'] ?? '/';
    }
    
    public function getHost()
    {
        return $this->server['HTTP_HOST'] ?? $this->server['SERVER_NAME'] ?? 'localhost';
    }
    
    public function getScheme()
    {
        return $this->isSecure() ? 'https' : 'http';
    }
    
    public function isSecure()
    {
        return (!empty($this->server['HTTPS']) && $this->server['HTTPS'] !== 'off') ||
               $this->server['SERVER_PORT'] == 443 ||
               $this->header('X-Forwarded-Proto') === 'https';
    }
    
    public function ip()
    {
        return $this->server['HTTP_X_FORWARDED_FOR'] ?? 
               $this->server['HTTP_CLIENT_IP'] ?? 
               $this->server['REMOTE_ADDR'] ?? 
               'unknown';
    }
    
    public function userAgent()
    {
        return $this->server['HTTP_USER_AGENT'] ?? '';
    }
    
    public function isAjax()
    {
        return $this->header('X-Requested-With') === 'XMLHttpRequest';
    }
    
    public function expectsJson()
    {
        return $this->isAjax() || $this->wantsJson();
    }
    
    public function wantsJson()
    {
        $acceptable = $this->getAcceptableContentTypes();
        return isset($acceptable[0]) && strpos($acceptable[0], 'json') !== false;
    }
    
    public function isJson()
    {
        $contentType = $this->header('Content-Type');
        return strpos($contentType, 'application/json') !== false;
    }
    
    public function getAcceptableContentTypes()
    {
        $accept = $this->header('Accept', '');
        $types = explode(',', $accept);
        
        return array_map('trim', $types);
    }
    
    public function accepts($contentType)
    {
        $acceptable = $this->getAcceptableContentTypes();
        
        foreach ($acceptable as $type) {
            if (strpos($type, $contentType) !== false) {
                return true;
            }
        }
        
        return false;
    }
    
    public function prefers($contentTypes)
    {
        $acceptable = $this->getAcceptableContentTypes();
        $contentTypes = is_array($contentTypes) ? $contentTypes : func_get_args();
        
        foreach ($acceptable as $acceptable_type) {
            foreach ($contentTypes as $content_type) {
                if (strpos($acceptable_type, $content_type) !== false) {
                    return $content_type;
                }
            }
        }
        
        return $contentTypes[0] ?? null;
    }
    
    public function segment($index, $default = null)
    {
        $segments = explode('/', trim($this->path(), '/'));
        return $segments[$index - 1] ?? $default;
    }
    
    public function segments()
    {
        return explode('/', trim($this->path(), '/'));
    }
    
    public function is($pattern)
    {
        $path = $this->path();
        
        foreach ((array) $pattern as $p) {
            if (fnmatch($p, $path)) {
                return true;
            }
        }
        
        return false;
    }
    
    public function routeIs($name)
    {
        $router = new Router();
        $currentRoute = $router->getCurrentRoute();
        
        return $currentRoute && $currentRoute['name'] === $name;
    }
    
    public function filled($key)
    {
        return $this->has($key) && !empty($this->get($key));
    }
    
    public function missing($key)
    {
        return !$this->filled($key);
    }
    
    public function whenFilled($key, $callback)
    {
        if ($this->filled($key)) {
            return $callback($this->get($key));
        }
        
        return null;
    }
    
    public function boolean($key, $default = false)
    {
        $value = $this->get($key, $default);
        
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
    
    public function integer($key, $default = 0)
    {
        return (int) $this->get($key, $default);
    }
    
    public function float($key, $default = 0.0)
    {
        return (float) $this->get($key, $default);
    }
    
    public function string($key, $default = '')
    {
        return (string) $this->get($key, $default);
    }
    
    public function date($key, $format = 'Y-m-d', $default = null)
    {
        $value = $this->get($key, $default);
        
        if ($value) {
            return date($format, strtotime($value));
        }
        
        return $default;
    }
    
    public function json($key = null, $default = null)
    {
        if ($key === null) {
            return json_decode(file_get_contents('php://input'), true);
        }
        
        $value = $this->get($key, $default);
        return is_string($value) ? json_decode($value, true) : $value;
    }
    
    public function validate($rules, $messages = [])
    {
        $validator = new Validation();
        
        if (!$validator->validate($this->all(), $rules, $messages)) {
            throw new ValidationException($validator->getErrors());
        }
        
        return $this->all();
    }
    
    public function merge($data)
    {
        $this->data = array_merge($this->data, $data);
        return $this;
    }
    
    public function replace($data)
    {
        $this->data = $data;
        return $this;
    }
    
    public function remove($key)
    {
        unset($this->data[$key]);
        return $this;
    }
    
    public function flash($key = null, $value = null)
    {
        $session = new Session();
        
        if ($key === null) {
            return $session->getFlash('request_data', []);
        }
        
        if ($value === null) {
            return $session->getFlash($key);
        }
        
        $session->setFlash($key, $value);
        return $this;
    }
    
    public function flashOnly($keys)
    {
        $session = new Session();
        $data = $this->only($keys);
        $session->setFlash('request_data', $data);
        return $this;
    }
    
    public function flashExcept($keys)
    {
        $session = new Session();
        $data = $this->except($keys);
        $session->setFlash('request_data', $data);
        return $this;
    }
    
    public function old($key = null, $default = null)
    {
        $session = new Session();
        $oldInput = $session->getFlash('old_input', []);
        
        if ($key === null) {
            return $oldInput;
        }
        
        return $oldInput[$key] ?? $default;
    }
    
    public function hasOld($key)
    {
        return $this->old($key) !== null;
    }
    
    public function flush()
    {
        $this->data = [];
        $this->files = [];
        return $this;
    }
    
    public function toArray()
    {
        return $this->all();
    }
    
    public function toJson()
    {
        return json_encode($this->all());
    }
    
    public function __get($key)
    {
        return $this->get($key);
    }
    
    public function __set($key, $value)
    {
        $this->data[$key] = $value;
    }
    
    public function __isset($key)
    {
        return $this->has($key);
    }
    
    public function __unset($key)
    {
        $this->remove($key);
    }
}