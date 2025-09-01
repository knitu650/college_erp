<?php
namespace Core\Classes;

/**
 * Base Controller Class
 */
abstract class Controller
{
    protected View $view;
    protected Auth $auth;
    protected Session $session;
    protected Validation $validation;
    protected array $data = [];

    public function __construct()
    {
        $this->view = new View();
        $this->auth = new Auth();
        $this->session = new Session();
        $this->validation = new Validation();
    }

    protected function render(string $template, array $data = []): void
    {
        $this->data = array_merge($this->data, $data);
        $this->view->render($template, $this->data);
    }

    protected function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    protected function redirect(string $url, int $status = 302): void
    {
        http_response_code($status);
        header("Location: $url");
        exit;
    }

    protected function redirectBack(string $fallback = '/'): void
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? $fallback;
        $this->redirect($referer);
    }

    protected function requireAuth(): void
    {
        if (!$this->auth->check()) {
            $this->session->flash('error', 'Please login to continue');
            $this->redirect('/auth/login');
        }
    }

    protected function requireRole(string $role): void
    {
        $this->requireAuth();
        
        if (!$this->auth->hasRole($role)) {
            $this->session->flash('error', 'Access denied');
            $this->redirect('/auth/login');
        }
    }

    protected function requirePermission(string $permission): void
    {
        $this->requireAuth();
        
        if (!$this->auth->hasPermission($permission)) {
            $this->session->flash('error', 'Access denied');
            $this->redirect('/dashboard');
        }
    }

    protected function validate(array $data, array $rules): array
    {
        $errors = $this->validation->validate($data, $rules);
        
        if (!empty($errors)) {
            $this->session->flash('errors', $errors);
            $this->session->flash('old', $data);
            $this->redirectBack();
        }
        
        return $data;
    }

    protected function upload(string $field, string $path = 'uploads'): ?string
    {
        if (!isset($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
            return null;
        }
        
        $upload = new Upload();
        return $upload->handle($_FILES[$field], $path);
    }

    protected function setPaginationData(array $pagination): void
    {
        $this->data['pagination'] = $pagination;
    }

    protected function setPageTitle(string $title): void
    {
        $this->data['page_title'] = $title;
    }

    protected function setBreadcrumb(array $breadcrumb): void
    {
        $this->data['breadcrumb'] = $breadcrumb;
    }

    protected function addMessage(string $type, string $message): void
    {
        $this->session->flash($type, $message);
    }

    protected function getUser(): ?array
    {
        return $this->auth->user();
    }

    protected function getUserId(): ?int
    {
        $user = $this->getUser();
        return $user['id'] ?? null;
    }

    protected function getUserRole(): ?string
    {
        $user = $this->getUser();
        return $user['role'] ?? null;
    }

    public function middleware(string $middleware): void
    {
        $middlewareClass = "Core\\Middleware\\{$middleware}Middleware";
        
        if (class_exists($middlewareClass)) {
            $instance = new $middlewareClass();
            $instance->handle();
        }
    }
}
?>