<?php

namespace App\Controllers;

use Core\Classes\Controller;
use Core\Classes\Auth;
use Core\Classes\Validation;
use App\Models\User;

class AuthController extends Controller
{
    public function __construct()
    {
        parent::__construct();
    }
    
    public function showLogin()
    {
        if ($this->auth->check()) {
            return $this->redirectToDashboard();
        }
        
        return $this->view('auth/login', [
            'title' => 'Login - ' . config('app.name'),
            'message' => $this->request->get('message'),
            'expired' => $this->request->get('expired')
        ]);
    }
    
    public function login()
    {
        $this->verifyCsrfToken();
        
        $credentials = $this->validate([
            'email' => 'required|email',
            'password' => 'required|min:6',
        ]);
        
        $remember = $this->request->boolean('remember');
        
        if ($this->auth->attempt($credentials, $remember)) {
            // Redirect to intended URL or dashboard
            $intendedUrl = $this->session->get('intended_url');
            $this->session->forget('intended_url');
            
            if ($this->request->isAjax()) {
                return $this->jsonSuccess('Login successful', [
                    'redirect' => $intendedUrl ?: $this->getDashboardUrl()
                ]);
            }
            
            return $this->redirect($intendedUrl ?: $this->getDashboardUrl());
        }
        
        if ($this->request->isAjax()) {
            return $this->jsonError('Invalid credentials', 401);
        }
        
        return $this->redirectWithError('/auth/login', 'Invalid email or password');
    }
    
    public function showRegister()
    {
        if ($this->auth->check()) {
            return $this->redirectToDashboard();
        }
        
        return $this->view('auth/register', [
            'title' => 'Register - ' . config('app.name')
        ]);
    }
    
    public function register()
    {
        $this->verifyCsrfToken();
        
        $data = $this->validate([
            'first_name' => 'required|max:100',
            'last_name' => 'required|max:100',
            'username' => 'required|min:3|max:50|unique:users,username',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|min:8|password|confirmed',
            'phone' => 'phone',
            'role' => 'required|in:student,parent',
        ]);
        
        // Hash password
        $data['password'] = password_hash($data['password'], PASSWORD_ARGON2ID);
        
        // Create user
        $user = User::create($data);
        
        // Send welcome email
        $this->sendWelcomeEmail($user);
        
        if ($this->request->isAjax()) {
            return $this->jsonSuccess('Registration successful', [
                'redirect' => '/auth/login'
            ]);
        }
        
        return $this->redirectWithSuccess('/auth/login', 'Registration successful! Please login.');
    }
    
    public function logout()
    {
        $this->auth->logout();
        
        if ($this->request->isAjax()) {
            return $this->jsonSuccess('Logged out successfully', [
                'redirect' => '/auth/login'
            ]);
        }
        
        return $this->redirect('/auth/login');
    }
    
    public function showForgotPassword()
    {
        return $this->view('auth/forgot-password', [
            'title' => 'Forgot Password - ' . config('app.name')
        ]);
    }
    
    public function sendPasswordReset()
    {
        $this->verifyCsrfToken();
        
        $data = $this->validate([
            'email' => 'required|email|exists:users,email'
        ]);
        
        $token = $this->auth->generatePasswordResetToken($data['email']);
        
        if ($token) {
            $this->sendPasswordResetEmail($data['email'], $token);
            
            if ($this->request->isAjax()) {
                return $this->jsonSuccess('Password reset link sent to your email');
            }
            
            return $this->redirectWithSuccess('/auth/forgot-password', 
                'Password reset link sent to your email');
        }
        
        if ($this->request->isAjax()) {
            return $this->jsonError('Failed to send password reset link');
        }
        
        return $this->redirectWithError('/auth/forgot-password', 
            'Failed to send password reset link');
    }
    
    public function showResetPassword()
    {
        $token = $this->request->get('token');
        
        if (!$token) {
            return $this->redirect('/auth/forgot-password');
        }
        
        return $this->view('auth/reset-password', [
            'title' => 'Reset Password - ' . config('app.name'),
            'token' => $token
        ]);
    }
    
    public function resetPassword()
    {
        $this->verifyCsrfToken();
        
        $data = $this->validate([
            'token' => 'required',
            'password' => 'required|min:8|password|confirmed'
        ]);
        
        if ($this->auth->resetPassword($data['token'], $data['password'])) {
            if ($this->request->isAjax()) {
                return $this->jsonSuccess('Password reset successful', [
                    'redirect' => '/auth/login'
                ]);
            }
            
            return $this->redirectWithSuccess('/auth/login', 
                'Password reset successful! Please login with your new password.');
        }
        
        if ($this->request->isAjax()) {
            return $this->jsonError('Invalid or expired reset token');
        }
        
        return $this->redirectWithError('/auth/reset-password?token=' . $data['token'], 
            'Invalid or expired reset token');
    }
    
    public function changePassword()
    {
        $this->requireAuth();
        $this->verifyCsrfToken();
        
        $data = $this->validate([
            'current_password' => 'required',
            'password' => 'required|min:8|password|confirmed'
        ]);
        
        if ($this->auth->changePassword($data['current_password'], $data['password'])) {
            if ($this->request->isAjax()) {
                return $this->jsonSuccess('Password changed successfully');
            }
            
            return $this->redirectWithSuccess('/profile', 'Password changed successfully');
        }
        
        if ($this->request->isAjax()) {
            return $this->jsonError('Current password is incorrect');
        }
        
        return $this->redirectWithError('/profile', 'Current password is incorrect');
    }
    
    public function verifyEmail()
    {
        $token = $this->request->get('token');
        $email = $this->request->get('email');
        
        if (!$token || !$email) {
            return $this->redirect('/');
        }
        
        // Verify email token
        $hashedToken = hash('sha256', $token);
        $verification = $this->db->selectOne(
            "SELECT * FROM email_verifications WHERE email = :email AND token = :token AND expires_at > NOW()",
            [':email' => $email, ':token' => $hashedToken]
        );
        
        if (!$verification) {
            return $this->redirectWithError('/', 'Invalid or expired verification link');
        }
        
        // Update user email verification
        $user = User::findByEmail($email);
        if ($user) {
            $user->verifyEmail();
            
            // Delete verification record
            $this->db->delete('email_verifications', 'id = :id', [':id' => $verification['id']]);
            
            return $this->redirectWithSuccess('/auth/login', 'Email verified successfully! You can now login.');
        }
        
        return $this->redirectWithError('/', 'User not found');
    }
    
    public function resendVerification()
    {
        $this->requireAuth();
        
        $user = $this->getUser();
        
        if ($user->isEmailVerified()) {
            return $this->jsonError('Email is already verified');
        }
        
        $this->sendVerificationEmail($user);
        
        return $this->jsonSuccess('Verification email sent');
    }
    
    public function showTwoFactor()
    {
        $this->requireAuth();
        
        $user = $this->getUser();
        
        if (!$user->two_factor_enabled) {
            return $this->redirect('/dashboard');
        }
        
        return $this->view('auth/two-factor', [
            'title' => 'Two Factor Authentication'
        ]);
    }
    
    public function verifyTwoFactor()
    {
        $this->requireAuth();
        $this->verifyCsrfToken();
        
        $data = $this->validate([
            'code' => 'required|numeric|digits:6'
        ]);
        
        if ($this->auth->verifyTwoFactorCode($data['code'])) {
            if ($this->request->isAjax()) {
                return $this->jsonSuccess('Two factor authentication successful', [
                    'redirect' => $this->getDashboardUrl()
                ]);
            }
            
            return $this->redirect($this->getDashboardUrl());
        }
        
        if ($this->request->isAjax()) {
            return $this->jsonError('Invalid verification code');
        }
        
        return $this->redirectWithError('/auth/two-factor', 'Invalid verification code');
    }
    
    public function enableTwoFactor()
    {
        $this->requireAuth();
        
        $user = $this->getUser();
        $code = $user->generateTwoFactorCode();
        
        // Send SMS with verification code
        $this->sendTwoFactorSMS($user, $code);
        
        return $this->jsonSuccess('Verification code sent to your phone');
    }
    
    public function disableTwoFactor()
    {
        $this->requireAuth();
        $this->verifyCsrfToken();
        
        $data = $this->validate([
            'password' => 'required'
        ]);
        
        $user = $this->getUser();
        
        if (!password_verify($data['password'], $user->password)) {
            return $this->jsonError('Invalid password');
        }
        
        $user->disableTwoFactor();
        
        return $this->jsonSuccess('Two factor authentication disabled');
    }
    
    public function impersonate()
    {
        $this->requireRole([ROLE_SUPER_ADMIN, ROLE_ADMIN]);
        
        $userId = $this->request->get('user_id');
        
        if ($this->auth->impersonate($userId)) {
            return $this->jsonSuccess('Impersonation started', [
                'redirect' => $this->getDashboardUrl()
            ]);
        }
        
        return $this->jsonError('Failed to start impersonation');
    }
    
    public function stopImpersonation()
    {
        if ($this->auth->stopImpersonation()) {
            return $this->jsonSuccess('Impersonation stopped', [
                'redirect' => $this->getDashboardUrl()
            ]);
        }
        
        return $this->jsonError('Not currently impersonating');
    }
    
    private function redirectToDashboard()
    {
        return $this->redirect($this->getDashboardUrl());
    }
    
    private function getDashboardUrl()
    {
        $user = $this->auth->user();
        
        if (!$user) {
            return '/auth/login';
        }
        
        switch ($user->role) {
            case ROLE_SUPER_ADMIN:
            case ROLE_ADMIN:
                return '/admin/dashboard';
            case ROLE_PRINCIPAL:
            case ROLE_HOD:
            case ROLE_TEACHER:
            case ROLE_STAFF:
                return '/faculty/dashboard';
            case ROLE_STUDENT:
                return '/student/dashboard';
            case ROLE_PARENT:
                return '/parent/dashboard';
            case ROLE_ACCOUNTANT:
                return '/accounts/dashboard';
            case ROLE_LIBRARIAN:
                return '/library/dashboard';
            case ROLE_HOSTEL_WARDEN:
                return '/hostel/dashboard';
            case ROLE_TRANSPORT_MANAGER:
                return '/transport/dashboard';
            default:
                return '/dashboard';
        }
    }
    
    private function sendWelcomeEmail($user)
    {
        try {
            $mailer = new \Core\Classes\Mailer();
            $mailer->send([
                'to' => $user->email,
                'subject' => 'Welcome to ' . config('app.name'),
                'template' => 'emails/welcome',
                'data' => [
                    'user' => $user,
                    'login_url' => url('/auth/login'),
                    'support_email' => config('mail.from.address')
                ]
            ]);
        } catch (Exception $e) {
            Logger::error('Failed to send welcome email', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    private function sendVerificationEmail($user)
    {
        $token = bin2hex(random_bytes(32));
        $hashedToken = hash('sha256', $token);
        
        // Store verification token
        $this->db->insert('email_verifications', [
            'email' => $user->email,
            'token' => $hashedToken,
            'expires_at' => date('Y-m-d H:i:s', time() + 3600) // 1 hour
        ]);
        
        try {
            $mailer = new \Core\Classes\Mailer();
            $mailer->send([
                'to' => $user->email,
                'subject' => 'Verify Your Email - ' . config('app.name'),
                'template' => 'emails/verify_email',
                'data' => [
                    'user' => $user,
                    'verification_url' => url("/auth/verify-email?token=$token&email=" . urlencode($user->email))
                ]
            ]);
        } catch (Exception $e) {
            Logger::error('Failed to send verification email', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    private function sendPasswordResetEmail($email, $token)
    {
        try {
            $mailer = new \Core\Classes\Mailer();
            $mailer->send([
                'to' => $email,
                'subject' => 'Password Reset - ' . config('app.name'),
                'template' => 'emails/password_reset',
                'data' => [
                    'reset_url' => url("/auth/reset-password?token=$token"),
                    'expire_time' => '1 hour'
                ]
            ]);
        } catch (Exception $e) {
            Logger::error('Failed to send password reset email', [
                'email' => $email,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    private function sendTwoFactorSMS($user, $code)
    {
        try {
            $sms = new \Core\Classes\SMS();
            $message = "Your verification code for " . config('app.name') . " is: $code. Valid for 5 minutes.";
            $sms->send($user->phone, $message);
        } catch (Exception $e) {
            Logger::error('Failed to send two factor SMS', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
        }
    }
}