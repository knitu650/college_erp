<?php

namespace Core\Middleware;

use Core\Classes\Auth;
use Core\Classes\Request;
use Core\Classes\Response;

class AuthMiddleware
{
    public function handle(Request $request, Response $response)
    {
        $auth = new Auth();
        
        if (!$auth->check()) {
            if ($request->isAjax() || $request->expectsJson()) {
                return $response->json([
                    'success' => false,
                    'message' => 'Authentication required',
                    'redirect' => '/auth/login'
                ], 401);
            }
            
            // Store intended URL
            $session = new \Core\Classes\Session();
            $session->set('intended_url', $request->fullUrl());
            
            return $response->redirect('/auth/login');
        }
        
        // Check if session is expired
        if ($auth->isSessionExpired()) {
            $auth->logout();
            
            if ($request->isAjax() || $request->expectsJson()) {
                return $response->json([
                    'success' => false,
                    'message' => 'Session expired',
                    'redirect' => '/auth/login'
                ], 401);
            }
            
            return $response->redirect('/auth/login?expired=1');
        }
        
        // Update last activity
        $auth->updateLastActivity();
        
        return null; // Continue to next middleware/controller
    }
}