<?php
namespace App\Controllers;

use Core\Classes\Controller;
use Core\Classes\Auth;
use App\Models\User;

/**
 * Authentication Controller
 */
class AuthController extends Controller
{
    public function showLogin(): void
    {
        if ($this->auth->check()) {
            $this->redirectToDashboard();
        }
        
        $this->view->setLayout('guest');
        $this->render('auth/login', [
            'page_title' => 'Login'
        ]);
    }

    public function login(): void
    {
        $data = $this->validate($_POST, [
            'email' => 'required|email',
            'password' => 'required'
        ]);
        
        if ($this->auth->attempt($data['email'], $data['password'])) {
            $this->session->flash('success', 'Welcome back!');
            $this->redirectToDashboard();
        } else {
            $this->session->flash('error', 'Invalid email or password');
            $this->redirectBack();
        }
    }

    public function showRegister(): void
    {
        if ($this->auth->check()) {
            $this->redirectToDashboard();
        }
        
        $this->view->setLayout('guest');
        $this->render('auth/register', [
            'page_title' => 'Register'
        ]);
    }

    public function register(): void
    {
        $data = $this->validate($_POST, [
            'name' => 'required|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:8|confirmed',
            'user_type' => 'required|in:2,3,4,5' // Exclude admin registration
        ]);
        
        try {
            $userId = $this->auth->register($data);
            
            $this->session->flash('success', 'Registration successful! Please login.');
            $this->redirect('/login');
            
        } catch (\Exception $e) {
            $this->session->flash('error', 'Registration failed. Please try again.');
            $this->redirectBack();
        }
    }

    public function logout(): void
    {
        $this->auth->logout();
        $this->session->flash('success', 'You have been logged out successfully');
        $this->redirect('/login');
    }

    public function showForgotPassword(): void
    {
        $this->view->setLayout('guest');
        $this->render('auth/forgot-password', [
            'page_title' => 'Forgot Password'
        ]);
    }

    public function forgotPassword(): void
    {
        $data = $this->validate($_POST, [
            'email' => 'required|email|exists:users'
        ]);
        
        // Generate reset token
        $token = bin2hex(random_bytes(32));
        $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Store reset token
        $this->db->table('password_resets')->insert([
            'email' => $data['email'],
            'token' => $token,
            'expires_at' => $expiry,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        // Send reset email
        $mailer = new \Core\Classes\Mailer();
        $resetUrl = $_ENV['APP_URL'] . "/reset-password?token=$token";
        
        $mailer->send(
            $data['email'],
            'Password Reset Request',
            'emails/password-reset',
            ['reset_url' => $resetUrl]
        );
        
        $this->session->flash('success', 'Password reset link sent to your email');
        $this->redirectBack();
    }

    public function showResetPassword(): void
    {
        $token = $_GET['token'] ?? '';
        
        if (!$this->isValidResetToken($token)) {
            $this->session->flash('error', 'Invalid or expired reset token');
            $this->redirect('/forgot-password');
        }
        
        $this->view->setLayout('guest');
        $this->render('auth/reset-password', [
            'page_title' => 'Reset Password',
            'token' => $token
        ]);
    }

    public function resetPassword(): void
    {
        $data = $this->validate($_POST, [
            'token' => 'required',
            'password' => 'required|min:8|confirmed'
        ]);
        
        if (!$this->isValidResetToken($data['token'])) {
            $this->session->flash('error', 'Invalid or expired reset token');
            $this->redirect('/forgot-password');
        }
        
        // Get email from token
        $resetRecord = $this->db->table('password_resets')
                              ->where('token', $data['token'])
                              ->where('expires_at', '>', date('Y-m-d H:i:s'))
                              ->first();
        
        if (!$resetRecord) {
            $this->session->flash('error', 'Invalid reset token');
            $this->redirect('/forgot-password');
        }
        
        // Update password
        $userModel = new User();
        $user = $userModel->getByEmail($resetRecord['email']);
        
        if ($user) {
            $userModel->changePassword($user['id'], $data['password']);
            
            // Delete reset token
            $this->db->table('password_resets')
                    ->where('token', $data['token'])
                    ->delete();
            
            $this->session->flash('success', 'Password reset successfully! Please login.');
            $this->redirect('/login');
        }
    }

    private function isValidResetToken(string $token): bool
    {
        $record = $this->db->table('password_resets')
                          ->where('token', $token)
                          ->where('expires_at', '>', date('Y-m-d H:i:s'))
                          ->first();
        
        return $record !== null;
    }

    private function redirectToDashboard(): void
    {
        $user = $this->auth->user();
        
        switch ($user['user_type']) {
            case USER_TYPE_ADMIN:
                $this->redirect('/admin/dashboard');
                break;
            case USER_TYPE_STUDENT:
                $this->redirect('/student/dashboard');
                break;
            case USER_TYPE_FACULTY:
                $this->redirect('/faculty/dashboard');
                break;
            case USER_TYPE_STAFF:
                $this->redirect('/staff/dashboard');
                break;
            case USER_TYPE_PARENT:
                $this->redirect('/parent/dashboard');
                break;
            default:
                $this->redirect('/dashboard');
        }
    }
}
?>