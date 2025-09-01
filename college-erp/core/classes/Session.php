<?php

namespace Core\Classes;

class Session
{
    private $config;
    private $started = false;
    private $csrfToken = null;
    
    public function __construct()
    {
        $this->config = require __DIR__ . '/../../config/session.php';
        $this->start();
    }
    
    public function start()
    {
        if ($this->started) {
            return;
        }
        
        // Configure session settings
        ini_set('session.lifetime', $this->config['lifetime']);
        ini_set('session.gc_maxlifetime', $this->config['lifetime']);
        ini_set('session.cookie_lifetime', $this->config['lifetime']);
        ini_set('session.cookie_httponly', $this->config['cookie']['http_only']);
        ini_set('session.cookie_secure', $this->config['cookie']['secure']);
        ini_set('session.cookie_samesite', $this->config['cookie']['same_site']);
        ini_set('session.use_strict_mode', 1);
        
        // Set session name
        session_name($this->config['cookie']['name']);
        
        // Set session save path
        if ($this->config['driver'] === 'file') {
            session_save_path($this->config['files']);
        }
        
        // Start session
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
            $this->started = true;
            
            // Initialize security measures
            $this->initializeSecurity();
        }
    }
    
    private function initializeSecurity()
    {
        // Regenerate session ID periodically
        if ($this->config['security']['regenerate_id']) {
            $lastRegeneration = $this->get('_last_regeneration', 0);
            $regenerateInterval = $this->config['security']['regenerate_interval'];
            
            if (time() - $lastRegeneration > $regenerateInterval) {
                $this->regenerateId();
                $this->set('_last_regeneration', time());
            }
        }
        
        // Validate session fingerprint
        if ($this->config['security']['fingerprint_check']) {
            $this->validateFingerprint();
        }
        
        // Validate IP address
        if ($this->config['security']['ip_validation']) {
            $this->validateIpAddress();
        }
        
        // Validate user agent
        if ($this->config['security']['user_agent_validation']) {
            $this->validateUserAgent();
        }
        
        // Initialize CSRF token
        $this->initializeCsrfToken();
    }
    
    private function validateFingerprint()
    {
        $currentFingerprint = $this->generateFingerprint();
        $storedFingerprint = $this->get('_fingerprint');
        
        if ($storedFingerprint && $storedFingerprint !== $currentFingerprint) {
            $this->destroy();
            throw new SecurityException('Session fingerprint mismatch');
        }
        
        $this->set('_fingerprint', $currentFingerprint);
    }
    
    private function generateFingerprint()
    {
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $acceptLanguage = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';
        $acceptEncoding = $_SERVER['HTTP_ACCEPT_ENCODING'] ?? '';
        
        return hash('sha256', $userAgent . $acceptLanguage . $acceptEncoding);
    }
    
    private function validateIpAddress()
    {
        $currentIp = $_SERVER['REMOTE_ADDR'] ?? '';
        $storedIp = $this->get('_ip_address');
        
        if ($storedIp && $storedIp !== $currentIp) {
            Logger::warning('Session IP address changed', [
                'stored_ip' => $storedIp,
                'current_ip' => $currentIp,
                'session_id' => session_id()
            ]);
            
            $this->destroy();
            throw new SecurityException('Session IP address mismatch');
        }
        
        $this->set('_ip_address', $currentIp);
    }
    
    private function validateUserAgent()
    {
        $currentUserAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $storedUserAgent = $this->get('_user_agent');
        
        if ($storedUserAgent && $storedUserAgent !== $currentUserAgent) {
            $this->destroy();
            throw new SecurityException('Session user agent mismatch');
        }
        
        $this->set('_user_agent', $currentUserAgent);
    }
    
    private function initializeCsrfToken()
    {
        if (!$this->has('_csrf_token')) {
            $this->regenerateCsrfToken();
        }
        
        $this->csrfToken = $this->get('_csrf_token');
    }
    
    public function regenerateCsrfToken()
    {
        $token = bin2hex(random_bytes(32));
        $this->set('_csrf_token', $token);
        $this->csrfToken = $token;
        return $token;
    }
    
    public function getCsrfToken()
    {
        return $this->csrfToken;
    }
    
    public function verifyCsrfToken($token)
    {
        return hash_equals($this->csrfToken, $token);
    }
    
    public function set($key, $value)
    {
        $_SESSION[$key] = $value;
    }
    
    public function get($key, $default = null)
    {
        return $_SESSION[$key] ?? $default;
    }
    
    public function has($key)
    {
        return isset($_SESSION[$key]);
    }
    
    public function forget($key)
    {
        unset($_SESSION[$key]);
    }
    
    public function flush()
    {
        $_SESSION = [];
    }
    
    public function regenerateId($deleteOld = true)
    {
        session_regenerate_id($deleteOld);
    }
    
    public function destroy()
    {
        $_SESSION = [];
        
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        
        session_destroy();
        $this->started = false;
    }
    
    public function setFlash($key, $value)
    {
        $this->set("_flash_{$key}", $value);
    }
    
    public function getFlash($key, $default = null)
    {
        $value = $this->get("_flash_{$key}", $default);
        $this->forget("_flash_{$key}");
        return $value;
    }
    
    public function hasFlash($key)
    {
        return $this->has("_flash_{$key}");
    }
    
    public function keepFlash($keys = null)
    {
        if ($keys === null) {
            // Keep all flash data
            foreach ($_SESSION as $key => $value) {
                if (strpos($key, '_flash_') === 0) {
                    $newKey = str_replace('_flash_', '_flash_keep_', $key);
                    $this->set($newKey, $value);
                }
            }
        } else {
            // Keep specific flash data
            $keys = is_array($keys) ? $keys : [$keys];
            foreach ($keys as $key) {
                $value = $this->get("_flash_{$key}");
                if ($value !== null) {
                    $this->set("_flash_keep_{$key}", $value);
                }
            }
        }
    }
    
    public function reflash()
    {
        // Move kept flash data back to flash
        foreach ($_SESSION as $key => $value) {
            if (strpos($key, '_flash_keep_') === 0) {
                $newKey = str_replace('_flash_keep_', '_flash_', $key);
                $this->set($newKey, $value);
                $this->forget($key);
            }
        }
    }
    
    public function now($key, $value)
    {
        $this->set("_flash_now_{$key}", $value);
    }
    
    public function getNow($key, $default = null)
    {
        return $this->get("_flash_now_{$key}", $default);
    }
    
    public function pull($key, $default = null)
    {
        $value = $this->get($key, $default);
        $this->forget($key);
        return $value;
    }
    
    public function increment($key, $amount = 1)
    {
        $value = $this->get($key, 0);
        $this->set($key, $value + $amount);
        return $value + $amount;
    }
    
    public function decrement($key, $amount = 1)
    {
        return $this->increment($key, -$amount);
    }
    
    public function push($key, $value)
    {
        $array = $this->get($key, []);
        $array[] = $value;
        $this->set($key, $array);
    }
    
    public function all()
    {
        return $_SESSION;
    }
    
    public function getId()
    {
        return session_id();
    }
    
    public function getName()
    {
        return session_name();
    }
    
    public function isStarted()
    {
        return $this->started;
    }
    
    public function save()
    {
        session_write_close();
    }
    
    public function getHandler()
    {
        return session_get_save_handler();
    }
    
    public function setHandler($handler)
    {
        session_set_save_handler($handler);
    }
    
    public function getCookieParams()
    {
        return session_get_cookie_params();
    }
    
    public function setCookieParams($params)
    {
        session_set_cookie_params(
            $params['lifetime'] ?? $this->config['lifetime'],
            $params['path'] ?? $this->config['cookie']['path'],
            $params['domain'] ?? $this->config['cookie']['domain'],
            $params['secure'] ?? $this->config['cookie']['secure'],
            $params['httponly'] ?? $this->config['cookie']['http_only']
        );
    }
    
    public function migrate($destroy = false)
    {
        session_regenerate_id($destroy);
        return session_id();
    }
    
    public function invalidate()
    {
        $this->flush();
        $this->regenerateId(true);
        $this->regenerateCsrfToken();
    }
    
    public function isValid()
    {
        // Check if session is still valid
        $lastActivity = $this->get(SESSION_LAST_ACTIVITY);
        
        if (!$lastActivity) {
            return false;
        }
        
        return (time() - $lastActivity) <= $this->config['lifetime'];
    }
    
    public function cleanup()
    {
        // Remove expired flash data
        foreach ($_SESSION as $key => $value) {
            if (strpos($key, '_flash_') === 0 && strpos($key, '_flash_keep_') !== 0) {
                $this->forget($key);
            }
        }
        
        // Move kept flash data to regular flash
        $this->reflash();
    }
    
    public function __destruct()
    {
        $this->cleanup();
    }
}