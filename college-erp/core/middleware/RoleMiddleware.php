<?php

namespace Core\Middleware;

use Core\Classes\Auth;
use Core\Classes\Request;
use Core\Classes\Response;

class RoleMiddleware
{
    public function handle(Request $request, Response $response, $roles = [])
    {
        $auth = new Auth();
        
        if (!$auth->check()) {
            if ($request->isAjax() || $request->expectsJson()) {
                return $response->json([
                    'success' => false,
                    'message' => 'Authentication required'
                ], 401);
            }
            
            return $response->redirect('/auth/login');
        }
        
        $roles = is_array($roles) ? $roles : [$roles];
        
        if (!$auth->hasRole($roles)) {
            \Core\Classes\Logger::warning('Unauthorized access attempt', [
                'user_id' => $auth->id(),
                'user_role' => $auth->user()->role,
                'required_roles' => $roles,
                'url' => $request->fullUrl(),
                'ip' => $request->ip()
            ]);
            
            if ($request->isAjax() || $request->expectsJson()) {
                return $response->json([
                    'success' => false,
                    'message' => 'Insufficient privileges'
                ], 403);
            }
            
            return $response->setStatusCode(403)->setContent(view('errors.403'));
        }
        
        return null; // Continue to next middleware/controller
    }
}