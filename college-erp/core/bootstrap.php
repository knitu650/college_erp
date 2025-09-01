<?php

// Bootstrap the College ERP Application

// Start session and output buffering
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
ob_start();

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', $_ENV['APP_DEBUG'] ?? false);

// Set timezone
date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'UTC');

// Load environment variables
if (file_exists(__DIR__ . '/../.env')) {
    $lines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            [$key, $value] = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
        }
    }
}

// Load constants
require_once __DIR__ . '/../config/constants.php';

// Autoloader for classes
spl_autoload_register(function ($class) {
    // Convert namespace to file path
    $file = str_replace(['\\', '_'], '/', $class) . '.php';
    
    // Try different base paths
    $basePaths = [
        __DIR__ . '/../',
        __DIR__ . '/../app/',
        __DIR__ . '/../core/',
    ];
    
    foreach ($basePaths as $basePath) {
        $fullPath = $basePath . $file;
        if (file_exists($fullPath)) {
            require_once $fullPath;
            return;
        }
    }
});

// Load helper functions
$helperFiles = [
    __DIR__ . '/helpers/functions.php',
    __DIR__ . '/helpers/date_helper.php',
    __DIR__ . '/helpers/string_helper.php',
    __DIR__ . '/helpers/security_helper.php',
    __DIR__ . '/helpers/file_helper.php',
    __DIR__ . '/helpers/url_helper.php',
];

foreach ($helperFiles as $file) {
    if (file_exists($file)) {
        require_once $file;
    }
}

// Initialize core services
use Core\Classes\Database;
use Core\Classes\Logger;
use Core\Classes\Session;
use Core\Classes\Auth;
use Core\Classes\Cache;
use Core\Classes\Router;

try {
    // Initialize database connection
    $db = Database::getInstance();
    
    // Initialize session
    $session = new Session();
    
    // Initialize authentication
    $auth = new Auth();
    
    // Check for remember me login
    if (!$auth->check() && isset($_COOKIE['remember_token'])) {
        $auth->loginUsingRememberToken();
    }
    
    // Update last activity
    if ($auth->check()) {
        $auth->updateLastActivity();
        
        // Check if session expired
        if ($auth->isSessionExpired()) {
            $auth->logout();
            if (!isApiRequest()) {
                redirect('/auth/login?expired=1');
            }
        }
    }
    
    // Initialize cache
    $cache = Cache::getInstance();
    
    // Set security headers
    setSecurityHeaders();
    
    // Handle maintenance mode
    if (config('app.maintenance_mode', false) && !isMaintenanceAllowed()) {
        if (isApiRequest()) {
            jsonResponse(['message' => 'System under maintenance'], 503);
        } else {
            include __DIR__ . '/../app/views/errors/maintenance.php';
        }
        exit;
    }
    
    Logger::info('Application bootstrapped successfully');
    
} catch (Exception $e) {
    Logger::error('Bootstrap failed: ' . $e->getMessage());
    
    if ($_ENV['APP_DEBUG'] ?? false) {
        die('Bootstrap Error: ' . $e->getMessage());
    } else {
        die('Application initialization failed. Please try again later.');
    }
}

// Helper functions for bootstrap

function config($key, $default = null)
{
    static $configs = [];
    
    $keys = explode('.', $key);
    $configFile = $keys[0];
    
    if (!isset($configs[$configFile])) {
        $configPath = __DIR__ . "/../config/{$configFile}.php";
        if (file_exists($configPath)) {
            $configs[$configFile] = require $configPath;
        } else {
            return $default;
        }
    }
    
    $value = $configs[$configFile];
    
    for ($i = 1; $i < count($keys); $i++) {
        if (isset($value[$keys[$i]])) {
            $value = $value[$keys[$i]];
        } else {
            return $default;
        }
    }
    
    return $value;
}

function env($key, $default = null)
{
    return $_ENV[$key] ?? $default;
}

function isApiRequest()
{
    return strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') === 0 ||
           ($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json' ||
           ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
}

function isMaintenanceAllowed()
{
    $allowedIps = config('app.maintenance_allowed_ips', ['127.0.0.1']);
    $clientIp = $_SERVER['REMOTE_ADDR'] ?? '';
    
    return in_array($clientIp, $allowedIps);
}

function setSecurityHeaders()
{
    if (!config('app.security.secure_headers', true)) {
        return;
    }
    
    // Prevent clickjacking
    header('X-Frame-Options: DENY');
    
    // XSS Protection
    header('X-XSS-Protection: 1; mode=block');
    
    // Prevent MIME type sniffing
    header('X-Content-Type-Options: nosniff');
    
    // Referrer Policy
    header('Referrer-Policy: strict-origin-when-cross-origin');
    
    // Content Security Policy
    $csp = "default-src 'self'; " .
           "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; " .
           "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com; " .
           "font-src 'self' https://fonts.gstatic.com; " .
           "img-src 'self' data: https:; " .
           "connect-src 'self' https:;";
    
    header("Content-Security-Policy: $csp");
    
    // HTTPS Strict Transport Security (only in production)
    if ($_ENV['APP_ENV'] === 'production' && isHttps()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
    }
}

function isHttps()
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
           $_SERVER['SERVER_PORT'] == 443 ||
           ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

function redirect($url, $status = 302)
{
    header("Location: $url", true, $status);
    exit;
}

function jsonResponse($data, $status = 200)
{
    header('Content-Type: application/json');
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function abort($code, $message = null)
{
    http_response_code($code);
    
    if (isApiRequest()) {
        jsonResponse(['error' => $message ?: "HTTP $code Error"], $code);
    } else {
        $errorView = __DIR__ . "/../app/views/errors/$code.php";
        if (file_exists($errorView)) {
            include $errorView;
        } else {
            echo "<h1>Error $code</h1>";
            if ($message) echo "<p>$message</p>";
        }
    }
    
    exit;
}

function old($key, $default = null)
{
    $session = new Session();
    $oldInput = $session->getFlash('old_input', []);
    return $oldInput[$key] ?? $default;
}

function errors($key = null)
{
    $session = new Session();
    $errors = $session->getFlash('errors', []);
    
    if ($key) {
        return $errors[$key] ?? [];
    }
    
    return $errors;
}

function hasError($key)
{
    $errors = errors();
    return isset($errors[$key]) && !empty($errors[$key]);
}

function csrf_token()
{
    $session = new Session();
    return $session->getCsrfToken();
}

function csrf_field()
{
    return '<input type="hidden" name="_token" value="' . csrf_token() . '">';
}

function method_field($method)
{
    return '<input type="hidden" name="_method" value="' . strtoupper($method) . '">';
}

function asset($path)
{
    $baseUrl = rtrim($_ENV['APP_URL'] ?? 'http://localhost', '/');
    return $baseUrl . '/assets/' . ltrim($path, '/');
}

function url($path = '')
{
    $baseUrl = rtrim($_ENV['APP_URL'] ?? 'http://localhost', '/');
    return $baseUrl . '/' . ltrim($path, '/');
}

function route($name, $parameters = [])
{
    $router = new Router();
    return $router->url($name, $parameters);
}

function back($default = '/')
{
    return $_SERVER['HTTP_REFERER'] ?? $default;
}

function request($key = null, $default = null)
{
    static $request = null;
    
    if ($request === null) {
        $request = new \Core\Classes\Request();
    }
    
    if ($key === null) {
        return $request;
    }
    
    return $request->get($key, $default);
}

function response($content = '', $status = 200, $headers = [])
{
    return new \Core\Classes\Response($content, $status, $headers);
}

function view($template, $data = [])
{
    $view = new \Core\Classes\View();
    return $view->render($template, $data);
}

function auth()
{
    static $auth = null;
    
    if ($auth === null) {
        $auth = new Auth();
    }
    
    return $auth;
}

function user()
{
    return auth()->user();
}

function cache($key = null, $value = null, $ttl = null)
{
    $cache = Cache::getInstance();
    
    if ($key === null) {
        return $cache;
    }
    
    if ($value === null) {
        return $cache->get($key);
    }
    
    return $cache->put($key, $value, $ttl);
}

function logger($level = null, $message = null, $context = [])
{
    if ($level === null) {
        return Logger::getInstance();
    }
    
    return Logger::$level($message, $context);
}

function dd(...$vars)
{
    foreach ($vars as $var) {
        echo '<pre>';
        var_dump($var);
        echo '</pre>';
    }
    exit;
}

function dump(...$vars)
{
    foreach ($vars as $var) {
        echo '<pre>';
        var_dump($var);
        echo '</pre>';
    }
}

function encrypt($value)
{
    $key = $_ENV['ENCRYPTION_KEY'] ?? '';
    $cipher = 'AES-256-CBC';
    
    $iv = random_bytes(openssl_cipher_iv_length($cipher));
    $encrypted = openssl_encrypt($value, $cipher, $key, 0, $iv);
    
    return base64_encode($iv . $encrypted);
}

function decrypt($value)
{
    $key = $_ENV['ENCRYPTION_KEY'] ?? '';
    $cipher = 'AES-256-CBC';
    
    $data = base64_decode($value);
    $ivLength = openssl_cipher_iv_length($cipher);
    $iv = substr($data, 0, $ivLength);
    $encrypted = substr($data, $ivLength);
    
    return openssl_decrypt($encrypted, $cipher, $key, 0, $iv);
}

function hash_password($password)
{
    return password_hash($password, PASSWORD_ARGON2ID);
}

function verify_password($password, $hash)
{
    return password_verify($password, $hash);
}

function generate_token($length = 32)
{
    return bin2hex(random_bytes($length));
}

function sanitize($input)
{
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }
    
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function formatBytes($size, $precision = 2)
{
    $base = log($size, 1024);
    $suffixes = ['B', 'KB', 'MB', 'GB', 'TB'];
    
    return round(pow(1024, $base - floor($base)), $precision) . ' ' . $suffixes[floor($base)];
}

function formatDate($date, $format = null)
{
    $format = $format ?: config('app.date_format', 'd/m/Y');
    
    if ($date instanceof DateTime) {
        return $date->format($format);
    }
    
    return date($format, strtotime($date));
}

function formatTime($time, $format = 'H:i:s')
{
    if ($time instanceof DateTime) {
        return $time->format($format);
    }
    
    return date($format, strtotime($time));
}

function formatCurrency($amount, $currency = 'INR')
{
    $symbol = '₹';
    return $symbol . number_format($amount, 2);
}

function slugify($text)
{
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    
    return empty($text) ? 'n-a' : $text;
}

function str_limit($value, $limit = 100, $end = '...')
{
    if (mb_strwidth($value, 'UTF-8') <= $limit) {
        return $value;
    }
    
    return rtrim(mb_strimwidth($value, 0, $limit, '', 'UTF-8')) . $end;
}

function array_get($array, $key, $default = null)
{
    if (is_null($key)) {
        return $array;
    }
    
    if (isset($array[$key])) {
        return $array[$key];
    }
    
    foreach (explode('.', $key) as $segment) {
        if (is_array($array) && array_key_exists($segment, $array)) {
            $array = $array[$segment];
        } else {
            return $default;
        }
    }
    
    return $array;
}

function array_set(&$array, $key, $value)
{
    if (is_null($key)) {
        return $array = $value;
    }
    
    $keys = explode('.', $key);
    
    while (count($keys) > 1) {
        $key = array_shift($keys);
        
        if (!isset($array[$key]) || !is_array($array[$key])) {
            $array[$key] = [];
        }
        
        $array = &$array[$key];
    }
    
    $array[array_shift($keys)] = $value;
    
    return $array;
}

function collect($items = [])
{
    return new \Core\Classes\Collection($items);
}

function now()
{
    return new DateTime();
}

function today()
{
    return new DateTime('today');
}

function carbon($time = null)
{
    return new DateTime($time);
}

function rescue($callback, $rescue = null)
{
    try {
        return $callback();
    } catch (Throwable $e) {
        Logger::error('Rescue callback failed', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        
        return is_callable($rescue) ? $rescue($e) : $rescue;
    }
}

function retry($times, $callback, $sleep = 0)
{
    $attempts = 0;
    
    beginning:
    $attempts++;
    
    try {
        return $callback($attempts);
    } catch (Exception $e) {
        if ($attempts < $times) {
            if ($sleep) {
                usleep($sleep * 1000);
            }
            goto beginning;
        }
        
        throw $e;
    }
}

function tap($value, $callback)
{
    $callback($value);
    return $value;
}

function with($value)
{
    return $value;
}

function blank($value)
{
    if (is_null($value)) {
        return true;
    }
    
    if (is_string($value)) {
        return trim($value) === '';
    }
    
    if (is_numeric($value) || is_bool($value)) {
        return false;
    }
    
    if ($value instanceof Countable) {
        return count($value) === 0;
    }
    
    return empty($value);
}

function filled($value)
{
    return !blank($value);
}

function optional($value, $callback = null)
{
    if (is_null($value)) {
        return null;
    }
    
    if (is_null($callback)) {
        return $value;
    }
    
    return $callback($value);
}

function throw_if($condition, $exception, $message = null)
{
    if ($condition) {
        if (is_string($exception)) {
            throw new $exception($message);
        }
        
        throw $exception;
    }
    
    return $condition;
}

function throw_unless($condition, $exception, $message = null)
{
    return throw_if(!$condition, $exception, $message);
}

function value($value)
{
    return $value instanceof Closure ? $value() : $value;
}

// Global exception handler
set_exception_handler(function($exception) {
    Logger::error('Uncaught exception', [
        'message' => $exception->getMessage(),
        'file' => $exception->getFile(),
        'line' => $exception->getLine(),
        'trace' => $exception->getTraceAsString()
    ]);
    
    if (isApiRequest()) {
        jsonResponse(['error' => 'Internal server error'], 500);
    } else {
        if ($_ENV['APP_DEBUG'] ?? false) {
            echo '<h1>Uncaught Exception</h1>';
            echo '<p><strong>Message:</strong> ' . $exception->getMessage() . '</p>';
            echo '<p><strong>File:</strong> ' . $exception->getFile() . '</p>';
            echo '<p><strong>Line:</strong> ' . $exception->getLine() . '</p>';
            echo '<pre>' . $exception->getTraceAsString() . '</pre>';
        } else {
            include __DIR__ . '/../app/views/errors/500.php';
        }
    }
});

// Global error handler
set_error_handler(function($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) {
        return;
    }
    
    Logger::error('PHP Error', [
        'severity' => $severity,
        'message' => $message,
        'file' => $file,
        'line' => $line
    ]);
    
    if ($_ENV['APP_DEBUG'] ?? false) {
        echo "<b>Error:</b> $message in <b>$file</b> on line <b>$line</b><br>";
    }
});

// Shutdown function
register_shutdown_function(function() {
    $error = error_get_last();
    
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        Logger::critical('Fatal error', $error);
        
        if (!($_ENV['APP_DEBUG'] ?? false)) {
            if (isApiRequest()) {
                jsonResponse(['error' => 'Internal server error'], 500);
            } else {
                include __DIR__ . '/../app/views/errors/500.php';
            }
        }
    }
});

// Memory limit warning
if (config('app.performance_monitoring', true)) {
    $memoryLimit = ini_get('memory_limit');
    $memoryLimitBytes = return_bytes($memoryLimit);
    $memoryUsage = memory_get_usage(true);
    $memoryPercentage = ($memoryUsage / $memoryLimitBytes) * 100;
    
    if ($memoryPercentage > config('app.memory_limit_warning', 80)) {
        Logger::warning('High memory usage detected', [
            'usage' => formatBytes($memoryUsage),
            'limit' => $memoryLimit,
            'percentage' => round($memoryPercentage, 2)
        ]);
    }
}

function return_bytes($val)
{
    $val = trim($val);
    $last = strtolower($val[strlen($val)-1]);
    $val = (int) $val;
    
    switch($last) {
        case 'g':
            $val *= 1024;
        case 'm':
            $val *= 1024;
        case 'k':
            $val *= 1024;
    }
    
    return $val;
}