<?php

namespace Core\Classes;

use Exception;

class Logger
{
    private static $instance = null;
    private $logPath;
    private $dateFormat = 'Y-m-d H:i:s';
    private $logLevel = LOG_INFO;
    
    private $levels = [
        LOG_EMERGENCY => 'EMERGENCY',
        LOG_ALERT => 'ALERT',
        LOG_CRITICAL => 'CRITICAL', 
        LOG_ERROR => 'ERROR',
        LOG_WARNING => 'WARNING',
        LOG_NOTICE => 'NOTICE',
        LOG_INFO => 'INFO',
        LOG_DEBUG => 'DEBUG',
    ];
    
    private function __construct()
    {
        $this->logPath = __DIR__ . '/../../storage/logs';
        $this->ensureLogDirectory();
    }
    
    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function ensureLogDirectory()
    {
        if (!is_dir($this->logPath)) {
            mkdir($this->logPath, 0755, true);
        }
    }
    
    public static function emergency($message, $context = [])
    {
        return self::getInstance()->log(LOG_EMERGENCY, $message, $context);
    }
    
    public static function alert($message, $context = [])
    {
        return self::getInstance()->log(LOG_ALERT, $message, $context);
    }
    
    public static function critical($message, $context = [])
    {
        return self::getInstance()->log(LOG_CRITICAL, $message, $context);
    }
    
    public static function error($message, $context = [])
    {
        return self::getInstance()->log(LOG_ERROR, $message, $context);
    }
    
    public static function warning($message, $context = [])
    {
        return self::getInstance()->log(LOG_WARNING, $message, $context);
    }
    
    public static function notice($message, $context = [])
    {
        return self::getInstance()->log(LOG_NOTICE, $message, $context);
    }
    
    public static function info($message, $context = [])
    {
        return self::getInstance()->log(LOG_INFO, $message, $context);
    }
    
    public static function debug($message, $context = [])
    {
        return self::getInstance()->log(LOG_DEBUG, $message, $context);
    }
    
    public function log($level, $message, $context = [])
    {
        if (!$this->shouldLog($level)) {
            return false;
        }
        
        $timestamp = date($this->dateFormat);
        $levelName = $this->levels[$level] ?? 'UNKNOWN';
        $contextString = !empty($context) ? ' ' . json_encode($context) : '';
        
        $logEntry = sprintf(
            "[%s] %s: %s%s%s",
            $timestamp,
            $levelName,
            $message,
            $contextString,
            PHP_EOL
        );
        
        // Write to appropriate log file
        $this->writeToFile($level, $logEntry);
        
        // Write to main application log
        $this->writeToFile('application', $logEntry);
        
        // Send alerts for critical errors
        if (in_array($level, [LOG_EMERGENCY, LOG_ALERT, LOG_CRITICAL])) {
            $this->sendAlert($level, $message, $context);
        }
        
        return true;
    }
    
    private function shouldLog($level)
    {
        return $level <= $this->logLevel;
    }
    
    private function writeToFile($type, $logEntry)
    {
        $filename = is_string($type) ? $type : $this->levels[$type];
        $filename = strtolower($filename);
        $filepath = $this->logPath . '/' . $filename . '.log';
        
        // Rotate log if it's too large
        if (file_exists($filepath) && filesize($filepath) > 10 * 1024 * 1024) { // 10MB
            $this->rotateLog($filepath);
        }
        
        file_put_contents($filepath, $logEntry, FILE_APPEND | LOCK_EX);
    }
    
    private function rotateLog($filepath)
    {
        $rotatedPath = $filepath . '.' . date('Y-m-d-H-i-s');
        rename($filepath, $rotatedPath);
        
        // Compress old log
        if (function_exists('gzopen')) {
            $this->compressLog($rotatedPath);
        }
        
        // Clean up old rotated logs
        $this->cleanupOldLogs();
    }
    
    private function compressLog($filepath)
    {
        $compressedPath = $filepath . '.gz';
        
        $file = fopen($filepath, 'rb');
        $compressed = gzopen($compressedPath, 'wb9');
        
        while (!feof($file)) {
            gzwrite($compressed, fread($file, 1024));
        }
        
        fclose($file);
        gzclose($compressed);
        
        unlink($filepath);
    }
    
    private function cleanupOldLogs()
    {
        $files = glob($this->logPath . '/*.log.*');
        $cutoff = time() - (30 * 24 * 60 * 60); // 30 days
        
        foreach ($files as $file) {
            if (filemtime($file) < $cutoff) {
                unlink($file);
            }
        }
    }
    
    private function sendAlert($level, $message, $context)
    {
        // Send email alert for critical errors
        try {
            $mailer = new Mailer();
            $mailer->send([
                'to' => config('app.admin_email'),
                'subject' => 'Critical Error Alert - ' . config('app.name'),
                'template' => 'emails/error_alert',
                'data' => [
                    'level' => $this->levels[$level],
                    'message' => $message,
                    'context' => $context,
                    'timestamp' => date($this->dateFormat),
                    'server' => $_SERVER['SERVER_NAME'] ?? 'unknown',
                    'url' => $_SERVER['REQUEST_URI'] ?? 'unknown',
                    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
                    'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                ]
            ]);
        } catch (Exception $e) {
            // Prevent infinite loop if mailer fails
            error_log("Failed to send error alert: " . $e->getMessage());
        }
    }
    
    public function setLogLevel($level)
    {
        $this->logLevel = $level;
    }
    
    public function getLogLevel()
    {
        return $this->logLevel;
    }
    
    public function tail($type = 'application', $lines = 100)
    {
        $filename = strtolower($type);
        $filepath = $this->logPath . '/' . $filename . '.log';
        
        if (!file_exists($filepath)) {
            return [];
        }
        
        $file = file($filepath);
        return array_slice($file, -$lines);
    }
    
    public function search($query, $type = 'application', $limit = 100)
    {
        $filename = strtolower($type);
        $filepath = $this->logPath . '/' . $filename . '.log';
        
        if (!file_exists($filepath)) {
            return [];
        }
        
        $results = [];
        $handle = fopen($filepath, 'r');
        $count = 0;
        
        while (($line = fgets($handle)) !== false && $count < $limit) {
            if (stripos($line, $query) !== false) {
                $results[] = trim($line);
                $count++;
            }
        }
        
        fclose($handle);
        return $results;
    }
    
    public function clear($type = null)
    {
        if ($type) {
            $filename = strtolower($type);
            $filepath = $this->logPath . '/' . $filename . '.log';
            
            if (file_exists($filepath)) {
                file_put_contents($filepath, '');
            }
        } else {
            $files = glob($this->logPath . '/*.log');
            foreach ($files as $file) {
                file_put_contents($file, '');
            }
        }
    }
    
    public function getLogFiles()
    {
        $files = glob($this->logPath . '/*.log');
        $result = [];
        
        foreach ($files as $file) {
            $name = basename($file, '.log');
            $result[$name] = [
                'path' => $file,
                'size' => filesize($file),
                'modified' => filemtime($file),
                'lines' => $this->countLines($file),
            ];
        }
        
        return $result;
    }
    
    private function countLines($filepath)
    {
        $count = 0;
        $handle = fopen($filepath, 'r');
        
        while (fgets($handle) !== false) {
            $count++;
        }
        
        fclose($handle);
        return $count;
    }
    
    public function export($type, $format = 'txt', $startDate = null, $endDate = null)
    {
        $filename = strtolower($type);
        $filepath = $this->logPath . '/' . $filename . '.log';
        
        if (!file_exists($filepath)) {
            throw new Exception("Log file not found: $type");
        }
        
        $logs = $this->filterLogsByDate($filepath, $startDate, $endDate);
        
        switch ($format) {
            case 'json':
                return json_encode($logs);
            case 'csv':
                return $this->convertToCsv($logs);
            case 'xml':
                return $this->convertToXml($logs);
            default:
                return implode("\n", $logs);
        }
    }
    
    private function filterLogsByDate($filepath, $startDate, $endDate)
    {
        $logs = [];
        $handle = fopen($filepath, 'r');
        
        while (($line = fgets($handle)) !== false) {
            if ($startDate || $endDate) {
                // Extract timestamp from log line
                if (preg_match('/\[([\d\-\s:]+)\]/', $line, $matches)) {
                    $logDate = $matches[1];
                    
                    if ($startDate && strtotime($logDate) < strtotime($startDate)) {
                        continue;
                    }
                    
                    if ($endDate && strtotime($logDate) > strtotime($endDate)) {
                        continue;
                    }
                }
            }
            
            $logs[] = trim($line);
        }
        
        fclose($handle);
        return $logs;
    }
    
    private function convertToCsv($logs)
    {
        $csv = "Timestamp,Level,Message,Context\n";
        
        foreach ($logs as $log) {
            if (preg_match('/\[([\d\-\s:]+)\]\s+(\w+):\s+(.+)/', $log, $matches)) {
                $timestamp = $matches[1];
                $level = $matches[2];
                $message = $matches[3];
                
                $csv .= sprintf('"%s","%s","%s","%s"' . "\n", $timestamp, $level, $message, '');
            }
        }
        
        return $csv;
    }
    
    private function convertToXml($logs)
    {
        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<logs>\n";
        
        foreach ($logs as $log) {
            if (preg_match('/\[([\d\-\s:]+)\]\s+(\w+):\s+(.+)/', $log, $matches)) {
                $timestamp = htmlspecialchars($matches[1]);
                $level = htmlspecialchars($matches[2]);
                $message = htmlspecialchars($matches[3]);
                
                $xml .= "  <log>\n";
                $xml .= "    <timestamp>$timestamp</timestamp>\n";
                $xml .= "    <level>$level</level>\n";
                $xml .= "    <message>$message</message>\n";
                $xml .= "  </log>\n";
            }
        }
        
        $xml .= "</logs>";
        return $xml;
    }
}