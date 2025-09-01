<?php
namespace Core\Classes;

use App\Models\User;

/**
 * Authentication Class
 */
class Auth
{
    private Session $session;
    private ?array $user = null;

    public function __construct()
    {
        $this->session = new Session();
        $this->loadUser();
    }

    public function attempt(string $email, string $password): bool
    {
        $userModel = new User();
        $user = $userModel->where('email', $email)
                          ->where('status', USER_STATUS_ACTIVE)
                          ->first();
        
        if ($user && password_verify($password, $user['password'])) {
            $this->login($user);
            
            // Update last login
            $userModel->update($user['id'], [
                'last_login_at' => date('Y-m-d H:i:s'),
                'last_login_ip' => $_SERVER['REMOTE_ADDR'] ?? ''
            ]);
            
            return true;
        }
        
        return false;
    }

    public function login(array $user): void
    {
        $this->session->set('user_id', $user['id']);
        $this->session->set('user_type', $user['user_type']);
        $this->session->regenerate();
        $this->user = $user;
        
        // Log login activity
        $logger = new Logger();
        $logger->info("User logged in", [
            'user_id' => $user['id'],
            'email' => $user['email'],
            'ip' => $_SERVER['REMOTE_ADDR'] ?? ''
        ]);
    }

    public function logout(): void
    {
        if ($this->check()) {
            // Log logout activity
            $logger = new Logger();
            $logger->info("User logged out", [
                'user_id' => $this->id(),
                'email' => $this->user()['email'] ?? ''
            ]);
        }
        
        $this->session->destroy();
        $this->user = null;
    }

    public function check(): bool
    {
        return $this->user !== null;
    }

    public function guest(): bool
    {
        return !$this->check();
    }

    public function user(): ?array
    {
        return $this->user;
    }

    public function id(): ?int
    {
        return $this->user['id'] ?? null;
    }

    public function hasRole(string $role): bool
    {
        if (!$this->check()) {
            return false;
        }
        
        $userRole = $this->user['role'] ?? '';
        return strtolower($userRole) === strtolower($role);
    }

    public function hasPermission(string $permission): bool
    {
        if (!$this->check()) {
            return false;
        }
        
        // Check if user has permission
        $userModel = new User();
        return $userModel->hasPermission($this->id(), $permission);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    public function isStudent(): bool
    {
        return $this->hasRole('student');
    }

    public function isFaculty(): bool
    {
        return $this->hasRole('faculty');
    }

    public function isStaff(): bool
    {
        return $this->hasRole('staff');
    }

    public function isParent(): bool
    {
        return $this->hasRole('parent');
    }

    private function loadUser(): void
    {
        $userId = $this->session->get('user_id');
        
        if ($userId) {
            $userModel = new User();
            $this->user = $userModel->find($userId);
            
            // Check if user is still active
            if ($this->user && $this->user['status'] != USER_STATUS_ACTIVE) {
                $this->logout();
            }
        }
    }

    public function generateToken(): string
    {
        $payload = [
            'iss' => $_ENV['APP_URL'],
            'aud' => $_ENV['APP_URL'],
            'iat' => time(),
            'exp' => time() + 3600, // 1 hour
            'user_id' => $this->id(),
            'user_type' => $this->user['user_type'] ?? null
        ];
        
        return \Firebase\JWT\JWT::encode($payload, $_ENV['JWT_SECRET'], 'HS256');
    }

    public function validateToken(string $token): bool
    {
        try {
            $decoded = \Firebase\JWT\JWT::decode($token, new \Firebase\JWT\Key($_ENV['JWT_SECRET'], 'HS256'));
            return isset($decoded->user_id);
        } catch (\Exception $e) {
            return false;
        }
    }

    public function register(array $data): int
    {
        $userModel = new User();
        
        // Hash password
        $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        
        // Set default values
        $data['status'] = USER_STATUS_ACTIVE;
        $data['created_at'] = date('Y-m-d H:i:s');
        
        return $userModel->create($data);
    }

    public function changePassword(string $currentPassword, string $newPassword): bool
    {
        if (!$this->check()) {
            return false;
        }
        
        // Verify current password
        if (!password_verify($currentPassword, $this->user['password'])) {
            return false;
        }
        
        // Update password
        $userModel = new User();
        return $userModel->update($this->id(), [
            'password' => password_hash($newPassword, PASSWORD_DEFAULT)
        ]);
    }
}
?>