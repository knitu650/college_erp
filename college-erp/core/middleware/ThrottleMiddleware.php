<?php

namespace Core\Middleware;

use Core\Classes\Cache;
use Core\Classes\Request;
use Core\Classes\Response;
use Core\Classes\Logger;

class ThrottleMiddleware
{
    private $cache;
    
    public function __construct()
    {
        $this->cache = Cache::getInstance();
    }
    
    public function handle(Request $request, Response $response, $maxAttempts = 60, $decayMinutes = 1)
    {
        $key = $this->resolveRequestSignature($request);
        
        if ($this->tooManyAttempts($key, $maxAttempts)) {
            $retryAfter = $this->getTimeUntilNextRetry($key);
            
            Logger::warning('Rate limit exceeded', [
                'ip' => $request->ip(),
                'url' => $request->fullUrl(),
                'user_agent' => $request->userAgent(),
                'max_attempts' => $maxAttempts,
                'retry_after' => $retryAfter
            ]);
            
            if ($request->isAjax() || $request->expectsJson()) {
                return $response->json([
                    'success' => false,
                    'message' => 'Too many requests',
                    'retry_after' => $retryAfter
                ], 429)->setHeader('Retry-After', $retryAfter);
            }
            
            return $response->setStatusCode(429)
                          ->setHeader('Retry-After', $retryAfter)
                          ->setContent(view('errors.429', ['retry_after' => $retryAfter]));
        }
        
        $this->hit($key, $decayMinutes);
        
        // Add rate limit headers
        $response->setHeader('X-RateLimit-Limit', $maxAttempts);
        $response->setHeader('X-RateLimit-Remaining', max(0, $maxAttempts - $this->attempts($key)));
        
        return null;
    }
    
    private function resolveRequestSignature(Request $request)
    {
        $signature = $request->ip();
        
        // Include user ID if authenticated
        $auth = new \Core\Classes\Auth();
        if ($auth->check()) {
            $signature .= '|' . $auth->id();
        }
        
        // Include route for different limits per endpoint
        $signature .= '|' . $request->path();
        
        return 'throttle:' . sha1($signature);
    }
    
    private function tooManyAttempts($key, $maxAttempts)
    {
        return $this->attempts($key) >= $maxAttempts;
    }
    
    private function attempts($key)
    {
        return $this->cache->get($key . ':attempts', 0);
    }
    
    private function hit($key, $decayMinutes)
    {
        $attemptsKey = $key . ':attempts';
        $timerKey = $key . ':timer';
        
        $this->cache->add($timerKey, time() + ($decayMinutes * 60), $decayMinutes * 60);
        
        $added = $this->cache->add($attemptsKey, 0, $decayMinutes * 60);
        
        $attempts = (int) $this->cache->increment($attemptsKey);
        
        if (!$added && $attempts === 1) {
            $this->cache->put($attemptsKey, 1, $decayMinutes * 60);
        }
        
        return $attempts;
    }
    
    private function getTimeUntilNextRetry($key)
    {
        $timerKey = $key . ':timer';
        $timer = $this->cache->get($timerKey);
        
        return $timer ? max(0, $timer - time()) : 0;
    }
    
    public function clear($request)
    {
        $key = $this->resolveRequestSignature($request);
        $this->cache->forget($key . ':attempts');
        $this->cache->forget($key . ':timer');
    }
    
    public function remaining($request, $maxAttempts)
    {
        $key = $this->resolveRequestSignature($request);
        return max(0, $maxAttempts - $this->attempts($key));
    }
    
    public static function for($name)
    {
        return new static($name);
    }
}