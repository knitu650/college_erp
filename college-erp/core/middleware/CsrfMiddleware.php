<?php

namespace Core\Middleware;

use Core\Classes\Session;
use Core\Classes\Request;
use Core\Classes\Response;

class CsrfMiddleware
{
    private $excludedMethods = ['GET', 'HEAD', 'OPTIONS'];
    private $excludedRoutes = [
        '/api/webhooks/*',
        '/api/external/*',
    ];
    
    public function handle(Request $request, Response $response)
    {
        // Skip CSRF for safe methods
        if (in_array($request->method(), $this->excludedMethods)) {
            return null;
        }
        
        // Skip CSRF for excluded routes
        if ($this->isExcludedRoute($request->path())) {
            return null;
        }
        
        $session = new Session();
        $token = $request->get('_token') ?: $request->getHeader('X-CSRF-TOKEN');
        
        if (!$token || !$session->verifyCsrfToken($token)) {
            \Core\Classes\Logger::warning('CSRF token mismatch', [
                'url' => $request->fullUrl(),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'token_provided' => !empty($token),
                'method' => $request->method()
            ]);
            
            if ($request->isAjax() || $request->expectsJson()) {
                return $response->json([
                    'success' => false,
                    'message' => 'CSRF token mismatch',
                    'code' => 'CSRF_MISMATCH'
                ], 419);
            }
            
            return $response->setStatusCode(419)->setContent(view('errors.419'));
        }
        
        return null;
    }
    
    private function isExcludedRoute($path)
    {
        foreach ($this->excludedRoutes as $pattern) {
            if (fnmatch($pattern, $path)) {
                return true;
            }
        }
        
        return false;
    }
}