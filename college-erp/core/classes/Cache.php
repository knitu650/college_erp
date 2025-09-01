<?php

namespace Core\Classes;

use Exception;

class Cache
{
    private static $instance = null;
    private $config;
    private $driver;
    
    private function __construct()
    {
        $this->config = require __DIR__ . '/../../config/cache.php';
        $this->initializeDriver();
    }
    
    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function initializeDriver()
    {
        $driverName = $this->config['default'];
        $driverConfig = $this->config['stores'][$driverName];
        
        switch ($driverName) {
            case 'file':
                $this->driver = new FileCache($driverConfig);
                break;
            case 'redis':
                $this->driver = new RedisCache($driverConfig);
                break;
            case 'memcached':
                $this->driver = new MemcachedCache($driverConfig);
                break;
            case 'database':
                $this->driver = new DatabaseCache($driverConfig);
                break;
            case 'array':
                $this->driver = new ArrayCache($driverConfig);
                break;
            default:
                throw new Exception("Unsupported cache driver: $driverName");
        }
    }
    
    public function get($key, $default = null)
    {
        $key = $this->buildKey($key);
        return $this->driver->get($key, $default);
    }
    
    public function put($key, $value, $ttl = null)
    {
        $key = $this->buildKey($key);
        $ttl = $ttl ?: $this->config['ttl']['default'];
        return $this->driver->put($key, $value, $ttl);
    }
    
    public function forever($key, $value)
    {
        $key = $this->buildKey($key);
        return $this->driver->forever($key, $value);
    }
    
    public function forget($key)
    {
        $key = $this->buildKey($key);
        return $this->driver->forget($key);
    }
    
    public function flush()
    {
        return $this->driver->flush();
    }
    
    public function remember($key, $callback, $ttl = null)
    {
        $value = $this->get($key);
        
        if ($value !== null) {
            return $value;
        }
        
        $value = call_user_func($callback);
        $this->put($key, $value, $ttl);
        
        return $value;
    }
    
    public function rememberForever($key, $callback)
    {
        $value = $this->get($key);
        
        if ($value !== null) {
            return $value;
        }
        
        $value = call_user_func($callback);
        $this->forever($key, $value);
        
        return $value;
    }
    
    public function increment($key, $value = 1)
    {
        $key = $this->buildKey($key);
        return $this->driver->increment($key, $value);
    }
    
    public function decrement($key, $value = 1)
    {
        $key = $this->buildKey($key);
        return $this->driver->decrement($key, $value);
    }
    
    public function has($key)
    {
        $key = $this->buildKey($key);
        return $this->driver->has($key);
    }
    
    public function missing($key)
    {
        return !$this->has($key);
    }
    
    public function pull($key, $default = null)
    {
        $value = $this->get($key, $default);
        $this->forget($key);
        return $value;
    }
    
    public function add($key, $value, $ttl = null)
    {
        if ($this->has($key)) {
            return false;
        }
        
        return $this->put($key, $value, $ttl);
    }
    
    public function many($keys)
    {
        $result = [];
        
        foreach ($keys as $key) {
            $result[$key] = $this->get($key);
        }
        
        return $result;
    }
    
    public function putMany($values, $ttl = null)
    {
        foreach ($values as $key => $value) {
            $this->put($key, $value, $ttl);
        }
        
        return true;
    }
    
    private function buildKey($key)
    {
        $prefix = $this->config['prefix'] ?? '';
        return $prefix ? $prefix . ':' . $key : $key;
    }
    
    public function tags($tags)
    {
        // Tagged cache functionality
        return new TaggedCache($this->driver, $tags);
    }
    
    public function getStats()
    {
        if (method_exists($this->driver, 'getStats')) {
            return $this->driver->getStats();
        }
        
        return null;
    }
    
    public function clear()
    {
        return $this->flush();
    }
}

// File Cache Driver
class FileCache
{
    private $path;
    private $prefix;
    
    public function __construct($config)
    {
        $this->path = $config['path'];
        $this->prefix = $config['prefix'] ?? '';
        
        if (!is_dir($this->path)) {
            mkdir($this->path, 0755, true);
        }
    }
    
    public function get($key, $default = null)
    {
        $file = $this->getFilePath($key);
        
        if (!file_exists($file)) {
            return $default;
        }
        
        $content = file_get_contents($file);
        $data = unserialize($content);
        
        if ($data['expires'] && $data['expires'] < time()) {
            $this->forget($key);
            return $default;
        }
        
        return $data['value'];
    }
    
    public function put($key, $value, $ttl)
    {
        $file = $this->getFilePath($key);
        $expires = $ttl > 0 ? time() + $ttl : 0;
        
        $data = [
            'value' => $value,
            'expires' => $expires,
            'created' => time(),
        ];
        
        return file_put_contents($file, serialize($data), LOCK_EX) !== false;
    }
    
    public function forever($key, $value)
    {
        return $this->put($key, $value, 0);
    }
    
    public function forget($key)
    {
        $file = $this->getFilePath($key);
        
        if (file_exists($file)) {
            return unlink($file);
        }
        
        return true;
    }
    
    public function flush()
    {
        $files = glob($this->path . '/*');
        $success = true;
        
        foreach ($files as $file) {
            if (is_file($file)) {
                $success = $success && unlink($file);
            }
        }
        
        return $success;
    }
    
    public function increment($key, $value = 1)
    {
        $current = $this->get($key, 0);
        $new = $current + $value;
        $this->put($key, $new, 3600);
        return $new;
    }
    
    public function decrement($key, $value = 1)
    {
        return $this->increment($key, -$value);
    }
    
    public function has($key)
    {
        return $this->get($key) !== null;
    }
    
    private function getFilePath($key)
    {
        $hash = hash('sha256', $this->prefix . $key);
        return $this->path . '/' . $hash . '.cache';
    }
}