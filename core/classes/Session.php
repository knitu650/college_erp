<?php
namespace Core\Classes;

/**
 * Session Management Class
 */
class Session
{
    private string $flashKey = '_flash';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $this->clearOldFlashData();
    }

    public function get(string $key, $default = null)
    {
        return $_SESSION[$key] ?? $default;
    }

    public function set(string $key, $value): void
    {
        $_SESSION[$key] = $value;
    }

    public function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public function clear(): void
    {
        $_SESSION = [];
    }

    public function destroy(): void
    {
        session_destroy();
        $_SESSION = [];
    }

    public function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public function flash(string $key, $value = null)
    {
        if ($value === null) {
            // Getting flash data
            $flashData = $_SESSION[$this->flashKey] ?? [];
            $data = $flashData[$key] ?? null;
            
            // Remove from flash after retrieving
            if (isset($flashData[$key])) {
                unset($_SESSION[$this->flashKey][$key]);
            }
            
            return $data;
        }
        
        // Setting flash data
        $_SESSION[$this->flashKey][$key] = $value;
    }

    public function hasFlash(string $key): bool
    {
        $flashData = $_SESSION[$this->flashKey] ?? [];
        return isset($flashData[$key]);
    }

    public function token(): string
    {
        if (!$this->has('_token')) {
            $this->set('_token', bin2hex(random_bytes(32)));
        }
        
        return $this->get('_token');
    }

    public function verifyToken(string $token): bool
    {
        return hash_equals($this->token(), $token);
    }

    public function getAll(): array
    {
        return $_SESSION;
    }

    public function getId(): string
    {
        return session_id();
    }

    public function isStarted(): bool
    {
        return session_status() === PHP_SESSION_ACTIVE;
    }

    private function clearOldFlashData(): void
    {
        // Flash data is automatically cleared after being accessed
        // This method can be extended for more sophisticated flash data management
    }

    public function remember(string $key, callable $callback, int $ttl = 3600)
    {
        $cacheKey = "session_remember_{$key}";
        
        if ($this->has($cacheKey)) {
            $cached = $this->get($cacheKey);
            if ($cached['expires'] > time()) {
                return $cached['data'];
            }
        }
        
        $data = $callback();
        $this->set($cacheKey, [
            'data' => $data,
            'expires' => time() + $ttl
        ]);
        
        return $data;
    }
}
?>