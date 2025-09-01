<?php
/**
 * Global Helper Functions
 */

/**
 * Escape HTML output
 */
function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Generate URL
 */
function url(string $path = ''): string {
    return ($_ENV['APP_URL'] ?? '') . '/' . ltrim($path, '/');
}

/**
 * Generate asset URL
 */
function asset(string $path): string {
    return url('assets/' . ltrim($path, '/'));
}

/**
 * Redirect to URL
 */
function redirect(string $url): void {
    header("Location: $url");
    exit;
}

/**
 * Get current URL
 */
function currentUrl(): string {
    return $_SERVER['REQUEST_URI'] ?? '';
}

/**
 * Check if current URL matches pattern
 */
function isCurrentUrl(string $pattern): bool {
    return strpos(currentUrl(), $pattern) !== false;
}

/**
 * Format money
 */
function money(float $amount, string $currency = '₹'): string {
    return $currency . number_format($amount, 2);
}

/**
 * Format date
 */
function formatDate(string $date, string $format = 'M d, Y'): string {
    return date($format, strtotime($date));
}

/**
 * Format time ago
 */
function timeAgo(string $datetime): string {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'just now';
    if ($time < 3600) return floor($time/60) . ' minutes ago';
    if ($time < 86400) return floor($time/3600) . ' hours ago';
    if ($time < 2592000) return floor($time/86400) . ' days ago';
    if ($time < 31536000) return floor($time/2592000) . ' months ago';
    
    return floor($time/31536000) . ' years ago';
}

/**
 * Generate random string
 */
function randomString(int $length = 10): string {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Clean string for URL
 */
function slug(string $text): string {
    $text = preg_replace('/[^a-zA-Z0-9\s]/', '', $text);
    $text = preg_replace('/\s+/', '-', trim($text));
    return strtolower($text);
}

/**
 * Truncate text
 */
function truncate(string $text, int $length = 100, string $suffix = '...'): string {
    if (strlen($text) <= $length) {
        return $text;
    }
    
    return substr($text, 0, $length) . $suffix;
}

/**
 * Get file size in human readable format
 */
function humanFileSize(int $bytes, int $decimals = 2): string {
    $size = ['B', 'KB', 'MB', 'GB', 'TB'];
    $factor = floor((strlen($bytes) - 1) / 3);
    
    return sprintf("%.{$decimals}f", $bytes / pow(1024, $factor)) . ' ' . $size[$factor];
}

/**
 * Check if value is empty
 */
function isEmpty($value): bool {
    return empty($value) && $value !== '0' && $value !== 0;
}

/**
 * Get array value with default
 */
function array_get(array $array, string $key, $default = null) {
    return $array[$key] ?? $default;
}

/**
 * Set array value using dot notation
 */
function array_set(array &$array, string $key, $value): void {
    $keys = explode('.', $key);
    $current = &$array;
    
    foreach ($keys as $key) {
        $current = &$current[$key];
    }
    
    $current = $value;
}

/**
 * Check if user has permission
 */
function hasPermission(string $permission): bool {
    $auth = new Core\Classes\Auth();
    return $auth->hasPermission($permission);
}

/**
 * Check if user has role
 */
function hasRole(string $role): bool {
    $auth = new Core\Classes\Auth();
    return $auth->hasRole($role);
}

/**
 * Get current user
 */
function user(): ?array {
    $auth = new Core\Classes\Auth();
    return $auth->user();
}

/**
 * Sanitize input
 */
function sanitize(string $input): string {
    return trim(strip_tags($input));
}

/**
 * Validate email
 */
function isValidEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate phone number (Indian format)
 */
function isValidPhone(string $phone): bool {
    return preg_match('/^[6-9]\d{9}$/', $phone);
}

/**
 * Generate UUID
 */
function generateUuid(): string {
    return \Ramsey\Uuid\Uuid::uuid4()->toString();
}

/**
 * Log activity
 */
function logActivity(string $action, array $data = []): void {
    $logger = new Core\Classes\Logger();
    $logger->info($action, array_merge($data, [
        'user_id' => user()['id'] ?? null,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
    ]));
}

/**
 * Format grade
 */
function formatGrade(float $percentage): string {
    if ($percentage >= 90) return 'A+';
    if ($percentage >= 80) return 'A';
    if ($percentage >= 70) return 'B+';
    if ($percentage >= 60) return 'B';
    if ($percentage >= 50) return 'C';
    if ($percentage >= 40) return 'D';
    return 'F';
}

/**
 * Get grade points
 */
function getGradePoints(string $grade): float {
    switch ($grade) {
        case 'A+': return 10.0;
        case 'A': return 9.0;
        case 'B+': return 8.0;
        case 'B': return 7.0;
        case 'C+': return 6.0;
        case 'C': return 5.0;
        case 'D': return 4.0;
        default: return 0.0;
    }
}

/**
 * Calculate CGPA
 */
function calculateCGPA(array $grades, array $credits): float {
    $totalPoints = 0;
    $totalCredits = 0;
    
    for ($i = 0; $i < count($grades); $i++) {
        $points = getGradePoints($grades[$i]);
        $credit = $credits[$i] ?? 0;
        
        $totalPoints += $points * $credit;
        $totalCredits += $credit;
    }
    
    return $totalCredits > 0 ? round($totalPoints / $totalCredits, 2) : 0;
}

/**
 * Get Indian currency in words
 */
function numberToWords(float $amount): string {
    $ones = [
        '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine',
        'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen',
        'Seventeen', 'Eighteen', 'Nineteen'
    ];
    
    $tens = [
        '', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'
    ];
    
    // Implementation for Indian number system
    // This is a simplified version - full implementation would be more complex
    $integer = (int) $amount;
    $decimal = round(($amount - $integer) * 100);
    
    if ($integer == 0) {
        return 'Zero Rupees';
    }
    
    $result = '';
    
    // Convert integer part
    if ($integer >= 10000000) {
        $crores = (int) ($integer / 10000000);
        $result .= numberToWordsHelper($crores) . ' Crore ';
        $integer %= 10000000;
    }
    
    if ($integer >= 100000) {
        $lakhs = (int) ($integer / 100000);
        $result .= numberToWordsHelper($lakhs) . ' Lakh ';
        $integer %= 100000;
    }
    
    if ($integer >= 1000) {
        $thousands = (int) ($integer / 1000);
        $result .= numberToWordsHelper($thousands) . ' Thousand ';
        $integer %= 1000;
    }
    
    if ($integer > 0) {
        $result .= numberToWordsHelper($integer) . ' ';
    }
    
    $result .= 'Rupees';
    
    if ($decimal > 0) {
        $result .= ' and ' . numberToWordsHelper($decimal) . ' Paise';
    }
    
    return trim($result);
}

function numberToWordsHelper(int $number): string {
    $ones = [
        '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine',
        'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen',
        'Seventeen', 'Eighteen', 'Nineteen'
    ];
    
    $tens = [
        '', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'
    ];
    
    $result = '';
    
    if ($number >= 100) {
        $result .= $ones[(int) ($number / 100)] . ' Hundred ';
        $number %= 100;
    }
    
    if ($number >= 20) {
        $result .= $tens[(int) ($number / 10)] . ' ';
        $number %= 10;
    }
    
    if ($number > 0) {
        $result .= $ones[$number] . ' ';
    }
    
    return trim($result);
}

/**
 * Get configuration value
 */
function config(string $key, $default = null) {
    static $config = null;
    
    if ($config === null) {
        $config = require CONFIG_PATH . DS . 'app.php';
    }
    
    $keys = explode('.', $key);
    $value = $config;
    
    foreach ($keys as $k) {
        if (!is_array($value) || !isset($value[$k])) {
            return $default;
        }
        $value = $value[$k];
    }
    
    return $value;
}

/**
 * Cache helper
 */
function cache(string $key, callable $callback = null, int $ttl = 3600) {
    $cache = new Core\Classes\Cache();
    
    if ($callback === null) {
        return $cache->get($key);
    }
    
    return $cache->remember($key, $callback, $ttl);
}

/**
 * Generate CSRF token
 */
function csrf_token(): string {
    $session = new Core\Classes\Session();
    return $session->token();
}

/**
 * Generate CSRF field
 */
function csrf_field(): string {
    return '<input type="hidden" name="_token" value="' . csrf_token() . '">';
}

/**
 * Method spoofing field
 */
function method_field(string $method): string {
    return '<input type="hidden" name="_method" value="' . strtoupper($method) . '">';
}
?>