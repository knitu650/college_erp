<?php

namespace Core\Classes;

use Exception;

class View
{
    private $viewsPath;
    private $layoutsPath;
    private $componentsPath;
    private $data = [];
    private $sections = [];
    private $currentSection = null;
    private $layout = null;
    
    public function __construct()
    {
        $this->viewsPath = __DIR__ . '/../../app/views';
        $this->layoutsPath = $this->viewsPath . '/layouts';
        $this->componentsPath = $this->viewsPath . '/components';
    }
    
    public function render($view, $data = [])
    {
        $this->data = array_merge($this->data, $data);
        
        $viewFile = $this->findViewFile($view);
        
        if (!file_exists($viewFile)) {
            throw new Exception("View file not found: $view");
        }
        
        // Start output buffering
        ob_start();
        
        // Extract data to variables
        extract($this->data);
        
        // Include the view file
        include $viewFile;
        
        $content = ob_get_clean();
        
        // If layout is set, render with layout
        if ($this->layout) {
            return $this->renderWithLayout($content);
        }
        
        return $content;
    }
    
    private function findViewFile($view)
    {
        $viewPath = str_replace('.', '/', $view);
        $viewFile = $this->viewsPath . '/' . $viewPath . '.php';
        
        return $viewFile;
    }
    
    private function renderWithLayout($content)
    {
        $layoutFile = $this->layoutsPath . '/' . $this->layout . '.php';
        
        if (!file_exists($layoutFile)) {
            throw new Exception("Layout file not found: {$this->layout}");
        }
        
        // Set content section
        $this->sections['content'] = $content;
        
        // Start output buffering for layout
        ob_start();
        
        // Extract data to variables
        extract($this->data);
        
        // Include the layout file
        include $layoutFile;
        
        return ob_get_clean();
    }
    
    public function setLayout($layout)
    {
        $this->layout = $layout;
        return $this;
    }
    
    public function with($key, $value = null)
    {
        if (is_array($key)) {
            $this->data = array_merge($this->data, $key);
        } else {
            $this->data[$key] = $value;
        }
        
        return $this;
    }
    
    public function section($name, $content = null)
    {
        if ($content === null) {
            // Start section
            $this->currentSection = $name;
            ob_start();
        } else {
            // Set section content directly
            $this->sections[$name] = $content;
        }
        
        return $this;
    }
    
    public function endSection()
    {
        if ($this->currentSection) {
            $this->sections[$this->currentSection] = ob_get_clean();
            $this->currentSection = null;
        }
        
        return $this;
    }
    
    public function yield($section, $default = '')
    {
        return $this->sections[$section] ?? $default;
    }
    
    public function include($view, $data = [])
    {
        $viewFile = $this->findViewFile($view);
        
        if (!file_exists($viewFile)) {
            throw new Exception("Include view file not found: $view");
        }
        
        // Merge data
        $mergedData = array_merge($this->data, $data);
        
        // Extract data to variables
        extract($mergedData);
        
        // Include the view file
        include $viewFile;
    }
    
    public function component($component, $data = [])
    {
        $componentFile = $this->componentsPath . '/' . $component . '.php';
        
        if (!file_exists($componentFile)) {
            throw new Exception("Component file not found: $component");
        }
        
        // Merge data
        $mergedData = array_merge($this->data, $data);
        
        // Extract data to variables
        extract($mergedData);
        
        // Include the component file
        include $componentFile;
    }
    
    public function exists($view)
    {
        $viewFile = $this->findViewFile($view);
        return file_exists($viewFile);
    }
    
    public function share($key, $value = null)
    {
        if (is_array($key)) {
            foreach ($key as $k => $v) {
                $this->data[$k] = $v;
            }
        } else {
            $this->data[$key] = $value;
        }
        
        return $this;
    }
    
    public function composer($view, $callback)
    {
        // View composer functionality
        // This would be called before rendering specific views
        if (is_callable($callback)) {
            $callback($this);
        }
        
        return $this;
    }
    
    public function cache($key, $minutes = 60)
    {
        // Cache the rendered view
        $cache = new Cache();
        $cacheKey = "view_cache_{$key}";
        
        return $cache->remember($cacheKey, function() {
            return $this->render($key, $this->data);
        }, $minutes * 60);
    }
    
    public function minify($content)
    {
        // Remove unnecessary whitespace and comments
        $content = preg_replace('/<!--(.|\s)*?-->/', '', $content);
        $content = preg_replace('/\s+/', ' ', $content);
        $content = trim($content);
        
        return $content;
    }
    
    public function escape($value, $encoding = 'UTF-8')
    {
        return htmlspecialchars($value, ENT_QUOTES, $encoding);
    }
    
    public function url($path = '')
    {
        $baseUrl = rtrim($_ENV['APP_URL'] ?? 'http://localhost', '/');
        return $baseUrl . '/' . ltrim($path, '/');
    }
    
    public function asset($path)
    {
        return $this->url('assets/' . ltrim($path, '/'));
    }
    
    public function route($name, $params = [])
    {
        $router = new Router();
        return $router->url($name, $params);
    }
    
    public function old($key, $default = null)
    {
        $session = new Session();
        $oldInput = $session->getFlash('old_input', []);
        return $oldInput[$key] ?? $default;
    }
    
    public function errors($key = null)
    {
        $session = new Session();
        $errors = $session->getFlash('errors', []);
        
        if ($key) {
            return $errors[$key] ?? [];
        }
        
        return $errors;
    }
    
    public function hasError($key)
    {
        $errors = $this->errors();
        return isset($errors[$key]) && !empty($errors[$key]);
    }
    
    public function csrf()
    {
        $session = new Session();
        return $session->getCsrfToken();
    }
    
    public function user()
    {
        $auth = new Auth();
        return $auth->user();
    }
    
    public function auth()
    {
        $auth = new Auth();
        return $auth->check();
    }
    
    public function guest()
    {
        $auth = new Auth();
        return !$auth->check();
    }
    
    public function can($permission, $resource = null)
    {
        $auth = new Auth();
        return $auth->can($permission, $resource);
    }
    
    public function role($role)
    {
        $auth = new Auth();
        return $auth->hasRole($role);
    }
    
    public function config($key, $default = null)
    {
        return config($key, $default);
    }
    
    public function formatDate($date, $format = null)
    {
        $format = $format ?: config('app.date_format', 'd/m/Y');
        
        if ($date instanceof \DateTime) {
            return $date->format($format);
        }
        
        return date($format, strtotime($date));
    }
    
    public function formatCurrency($amount, $currency = 'INR')
    {
        $symbol = config("currency.{$currency}.symbol", '₹');
        return $symbol . number_format($amount, 2);
    }
    
    public function truncate($text, $length = 100, $suffix = '...')
    {
        if (strlen($text) <= $length) {
            return $text;
        }
        
        return substr($text, 0, $length) . $suffix;
    }
    
    public function avatar($user, $size = 50)
    {
        $avatar = $user['avatar'] ?? '/assets/images/default-avatar.png';
        return $this->asset($avatar);
    }
    
    public function breadcrumb($items)
    {
        return $this->component('breadcrumb', ['items' => $items]);
    }
    
    public function pagination($pagination)
    {
        return $this->component('pagination', ['pagination' => $pagination]);
    }
    
    public function alert($type, $message)
    {
        return $this->component('alert', [
            'type' => $type,
            'message' => $message
        ]);
    }
    
    public function modal($id, $title, $content, $size = 'md')
    {
        return $this->component('modal', [
            'id' => $id,
            'title' => $title,
            'content' => $content,
            'size' => $size
        ]);
    }
    
    public function datatable($id, $columns, $data = [], $options = [])
    {
        return $this->component('datatables', [
            'id' => $id,
            'columns' => $columns,
            'data' => $data,
            'options' => $options
        ]);
    }
}