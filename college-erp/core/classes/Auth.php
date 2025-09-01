<?php

namespace Core\Classes;

use App\Models\User;
use Exception;

class Auth
{
    private $session;
    private $user = null;
    private $permissions = null;
    
    public function __construct()
    {
        $this->session = new Session();
        $this->loadUser();
    }
    
    private function loadUser()
    {
        $userId = $this->session->get(SESSION_USER_ID);
        
        if ($userId) {
            $this->user = User::find($userId);
            
            if (!$this->user || $this->user->status !== STATUS_ACTIVE) {
                $this->logout();
            }
        }
    }
    
    public function attempt($credentials, $remember = false)
    {
        $user = User::where('email', $credentials['email'])
                   ->orWhere('username', $credentials['email'])
                   ->first();
        
        if (!$user) {
            Logger::warning('Login attempt with invalid email/username', [
                'email' => $credentials['email'],
                'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
            ]);
            return false;
        }
        
        if ($user->status !== STATUS_ACTIVE) {
            Logger::warning('Login attempt with inactive account', [
                'user_id' => $user->id,
                'status' => $user->status,
                'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
            ]);
            return false;
        }
        
        if (!password_verify($credentials['password'], $user->password)) {
            $this->incrementLoginAttempts($user);
            Logger::warning('Login attempt with invalid password', [
                'user_id' => $user->id,
                'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
            ]);
            return false;
        }
        
        // Check if account is locked
        if ($this->isAccountLocked($user)) {
            Logger::warning('Login attempt on locked account', [
                'user_id' => $user->id,
                'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
            ]);
            return false;
        }
        
        // Login successful
        $this->login($user, $remember);
        $this->clearLoginAttempts($user);
        
        Logger::info('User logged in successfully', [
            'user_id' => $user->id,
            'role' => $user->role,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
        
        return true;
    }
    
    public function login($user, $remember = false)
    {
        $this->session->set(SESSION_USER_ID, $user->id);
        $this->session->set(SESSION_USER_ROLE, $user->role);
        $this->session->set(SESSION_LOGIN_TIME, time());
        $this->session->set(SESSION_LAST_ACTIVITY, time());
        
        // Update last login
        $user->update([
            'last_login_at' => date('Y-m-d H:i:s'),
            'last_login_ip' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
        
        if ($remember) {
            $this->setRememberToken($user);
        }
        
        $this->user = $user;
        $this->loadPermissions();
        
        return true;
    }
    
    public function logout()
    {
        if ($this->user) {
            Logger::info('User logged out', [
                'user_id' => $this->user->id,
                'session_duration' => time() - $this->session->get(SESSION_LOGIN_TIME, time())
            ]);
        }
        
        $this->session->destroy();
        $this->user = null;
        $this->permissions = null;
        
        // Clear remember token cookie
        if (isset($_COOKIE['remember_token'])) {
            setcookie('remember_token', '', time() - 3600, '/');
        }
        
        return true;
    }
    
    public function check()
    {
        return $this->user !== null;
    }
    
    public function guest()
    {
        return !$this->check();
    }
    
    public function user()
    {
        return $this->user;
    }
    
    public function id()
    {
        return $this->user ? $this->user->id : null;
    }
    
    public function hasRole($roles)
    {
        if (!$this->user) {
            return false;
        }
        
        $roles = is_array($roles) ? $roles : [$roles];
        return in_array($this->user->role, $roles);
    }
    
    public function can($permission, $resource = null)
    {
        if (!$this->user) {
            return false;
        }
        
        // Super admin has all permissions
        if ($this->user->role === ROLE_SUPER_ADMIN) {
            return true;
        }
        
        $this->loadPermissions();
        
        if ($resource) {
            return isset($this->permissions[$resource]) && 
                   in_array($permission, $this->permissions[$resource]);
        }
        
        // Check if permission exists in any resource
        foreach ($this->permissions as $resourcePerms) {
            if (in_array($permission, $resourcePerms)) {
                return true;
            }
        }
        
        return false;
    }
    
    public function cannot($permission, $resource = null)
    {
        return !$this->can($permission, $resource);
    }
    
    private function loadPermissions()
    {
        if ($this->permissions !== null) {
            return;
        }
        
        $cacheKey = CACHE_PERMISSIONS . $this->user->id;
        $cache = new Cache();
        
        $this->permissions = $cache->remember($cacheKey, function() {
            $db = Database::getInstance();
            $permissions = $db->select("
                SELECT p.name, p.resource 
                FROM permissions p
                INNER JOIN role_permissions rp ON p.id = rp.permission_id
                INNER JOIN roles r ON rp.role_id = r.id
                INNER JOIN users u ON r.name = u.role
                WHERE u.id = :user_id
            ", [':user_id' => $this->user->id]);
            
            $grouped = [];
            foreach ($permissions as $perm) {
                $grouped[$perm['resource']][] = $perm['name'];
            }
            
            return $grouped;
        }, CACHE_TTL_MEDIUM);
    }
    
    public function getPermissions()
    {
        $this->loadPermissions();
        return $this->permissions;
    }
    
    private function incrementLoginAttempts($user)
    {
        $key = 'login_attempts_' . $user->id;
        $cache = new Cache();
        
        $attempts = $cache->get($key, 0) + 1;
        $cache->put($key, $attempts, LOGIN_LOCKOUT_DURATION);
        
        if ($attempts >= MAX_LOGIN_ATTEMPTS) {
            $user->update([
                'locked_until' => date('Y-m-d H:i:s', time() + LOGIN_LOCKOUT_DURATION)
            ]);
        }
    }
    
    private function clearLoginAttempts($user)
    {
        $key = 'login_attempts_' . $user->id;
        $cache = new Cache();
        $cache->forget($key);
        
        $user->update(['locked_until' => null]);
    }
    
    private function isAccountLocked($user)
    {
        if ($user->locked_until && strtotime($user->locked_until) > time()) {
            return true;
        }
        
        $key = 'login_attempts_' . $user->id;
        $cache = new Cache();
        $attempts = $cache->get($key, 0);
        
        return $attempts >= MAX_LOGIN_ATTEMPTS;
    }
    
    private function setRememberToken($user)
    {
        $token = bin2hex(random_bytes(32));
        $hashedToken = hash('sha256', $token);
        
        $user->update(['remember_token' => $hashedToken]);
        
        setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/', '', true, true);
    }
    
    public function loginUsingRememberToken()
    {
        if (!isset($_COOKIE['remember_token'])) {
            return false;
        }
        
        $token = $_COOKIE['remember_token'];
        $hashedToken = hash('sha256', $token);
        
        $user = User::where('remember_token', $hashedToken)
                   ->where('status', STATUS_ACTIVE)
                   ->first();
        
        if ($user) {
            $this->login($user, true);
            return true;
        }
        
        // Clear invalid cookie
        setcookie('remember_token', '', time() - 3600, '/');
        return false;
    }
    
    public function generatePasswordResetToken($email)
    {
        $user = User::where('email', $email)->first();
        
        if (!$user) {
            return false;
        }
        
        $token = bin2hex(random_bytes(32));
        $hashedToken = hash('sha256', $token);
        
        $db = Database::getInstance();
        $db->insert('password_resets', [
            'email' => $email,
            'token' => $hashedToken,
            'created_at' => date('Y-m-d H:i:s'),
            'expires_at' => date('Y-m-d H:i:s', time() + PASSWORD_RESET_EXPIRY)
        ]);
        
        return $token;
    }
    
    public function resetPassword($token, $password)
    {
        $hashedToken = hash('sha256', $token);
        $db = Database::getInstance();
        
        $reset = $db->selectOne("
            SELECT * FROM password_resets 
            WHERE token = :token AND expires_at > NOW()
        ", [':token' => $hashedToken]);
        
        if (!$reset) {
            return false;
        }
        
        $user = User::where('email', $reset['email'])->first();
        
        if (!$user) {
            return false;
        }
        
        $user->update([
            'password' => password_hash($password, PASSWORD_HASH_ALGO),
            'password_changed_at' => date('Y-m-d H:i:s')
        ]);
        
        // Delete used reset token
        $db->delete('password_resets', 'token = :token', [':token' => $hashedToken]);
        
        Logger::info('Password reset successful', ['user_id' => $user->id]);
        
        return true;
    }
    
    public function changePassword($currentPassword, $newPassword)
    {
        if (!$this->user) {
            return false;
        }
        
        if (!password_verify($currentPassword, $this->user->password)) {
            return false;
        }
        
        $this->user->update([
            'password' => password_hash($newPassword, PASSWORD_HASH_ALGO),
            'password_changed_at' => date('Y-m-d H:i:s')
        ]);
        
        Logger::info('Password changed', ['user_id' => $this->user->id]);
        
        return true;
    }
    
    public function updateLastActivity()
    {
        if ($this->user) {
            $this->session->set(SESSION_LAST_ACTIVITY, time());
        }
    }
    
    public function isSessionExpired()
    {
        $lastActivity = $this->session->get(SESSION_LAST_ACTIVITY);
        
        if (!$lastActivity) {
            return true;
        }
        
        return (time() - $lastActivity) > SESSION_TIMEOUT;
    }
    
    public function extendSession()
    {
        $this->session->set(SESSION_LAST_ACTIVITY, time());
    }
    
    public function getSessionDuration()
    {
        $loginTime = $this->session->get(SESSION_LOGIN_TIME);
        return $loginTime ? time() - $loginTime : 0;
    }
    
    public function generateTwoFactorCode()
    {
        if (!$this->user) {
            return false;
        }
        
        $code = sprintf('%06d', mt_rand(0, 999999));
        $hashedCode = hash('sha256', $code);
        
        $this->user->update([
            'two_factor_code' => $hashedCode,
            'two_factor_expires_at' => date('Y-m-d H:i:s', time() + VERIFICATION_CODE_EXPIRY)
        ]);
        
        return $code;
    }
    
    public function verifyTwoFactorCode($code)
    {
        if (!$this->user) {
            return false;
        }
        
        $hashedCode = hash('sha256', $code);
        
        if ($this->user->two_factor_code === $hashedCode && 
            strtotime($this->user->two_factor_expires_at) > time()) {
            
            $this->user->update([
                'two_factor_code' => null,
                'two_factor_expires_at' => null,
                'two_factor_verified_at' => date('Y-m-d H:i:s')
            ]);
            
            return true;
        }
        
        return false;
    }
    
    public function impersonate($userId)
    {
        if (!$this->hasRole([ROLE_SUPER_ADMIN, ROLE_ADMIN])) {
            return false;
        }
        
        $targetUser = User::find($userId);
        
        if (!$targetUser) {
            return false;
        }
        
        // Store original user for restoration
        $this->session->set('impersonated_by', $this->user->id);
        
        $this->login($targetUser);
        
        Logger::info('User impersonation started', [
            'impersonator_id' => $this->session->get('impersonated_by'),
            'target_user_id' => $userId
        ]);
        
        return true;
    }
    
    public function stopImpersonation()
    {
        $originalUserId = $this->session->get('impersonated_by');
        
        if (!$originalUserId) {
            return false;
        }
        
        $originalUser = User::find($originalUserId);
        
        if (!$originalUser) {
            return false;
        }
        
        Logger::info('User impersonation stopped', [
            'impersonator_id' => $originalUserId,
            'impersonated_user_id' => $this->user->id
        ]);
        
        $this->session->forget('impersonated_by');
        $this->login($originalUser);
        
        return true;
    }
    
    public function isImpersonating()
    {
        return $this->session->has('impersonated_by');
    }
    
    public function getImpersonator()
    {
        $impersonatorId = $this->session->get('impersonated_by');
        return $impersonatorId ? User::find($impersonatorId) : null;
    }
}