<?php
namespace Core\Classes;

/**
 * View Rendering Class
 */
class View
{
    private string $viewPath;
    private string $cachePath;
    private array $data = [];
    private string $layout = '';

    public function __construct()
    {
        $config = require CONFIG_PATH . DS . 'app.php';
        $this->viewPath = $config['views']['path'];
        $this->cachePath = $config['views']['cache'];
        
        // Ensure cache directory exists
        if (!is_dir($this->cachePath)) {
            mkdir($this->cachePath, 0755, true);
        }
    }

    public function render(string $view, array $data = []): void
    {
        $this->data = array_merge($this->data, $data);
        
        // Add global data
        $this->data['auth'] = new Auth();
        $this->data['session'] = new Session();
        $this->data['app_name'] = $_ENV['APP_NAME'] ?? 'College ERP';
        $this->data['app_url'] = $_ENV['APP_URL'] ?? '';
        
        $viewFile = $this->findViewFile($view);
        
        if (!$viewFile) {
            throw new \Exception("View not found: $view");
        }
        
        // Start output buffering
        ob_start();
        
        // Extract data to variables
        extract($this->data);
        
        // Include the view file
        include $viewFile;
        
        // Get the content
        $content = ob_get_clean();
        
        // If layout is set, wrap content in layout
        if ($this->layout) {
            $this->data['content'] = $content;
            $layoutFile = $this->findViewFile("layouts/{$this->layout}");
            
            if ($layoutFile) {
                ob_start();
                extract($this->data);
                include $layoutFile;
                $content = ob_get_clean();
            }
        }
        
        echo $content;
    }

    public function setLayout(string $layout): void
    {
        $this->layout = $layout;
    }

    public function share(string $key, $value): void
    {
        $this->data[$key] = $value;
    }

    public function exists(string $view): bool
    {
        return $this->findViewFile($view) !== null;
    }

    private function findViewFile(string $view): ?string
    {
        $viewFile = $this->viewPath . DS . str_replace('.', DS, $view) . '.php';
        return file_exists($viewFile) ? $viewFile : null;
    }

    public function partial(string $view, array $data = []): string
    {
        $originalData = $this->data;
        $this->data = array_merge($this->data, $data);
        
        ob_start();
        
        $viewFile = $this->findViewFile($view);
        if ($viewFile) {
            extract($this->data);
            include $viewFile;
        }
        
        $content = ob_get_clean();
        $this->data = $originalData;
        
        return $content;
    }

    public static function make(string $view, array $data = []): View
    {
        $instance = new static();
        $instance->data = $data;
        return $instance;
    }

    // Helper methods for views
    public function asset(string $path): string
    {
        return ($_ENV['APP_URL'] ?? '') . '/assets/' . ltrim($path, '/');
    }

    public function url(string $path = ''): string
    {
        return ($_ENV['APP_URL'] ?? '') . '/' . ltrim($path, '/');
    }

    public function route(string $name, array $params = []): string
    {
        $router = new Router();
        return $router->route($name, $params);
    }

    public function old(string $key, $default = ''): string
    {
        $old = $this->session->flash('old');
        return $old[$key] ?? $default;
    }

    public function error(string $key): ?string
    {
        $errors = $this->session->flash('errors');
        return $errors[$key] ?? null;
    }

    public function csrf(): string
    {
        return '<input type="hidden" name="_token" value="' . $this->session->token() . '">';
    }
}
?>