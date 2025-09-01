<?php

namespace Core\Classes;

class Response
{
    private $content = '';
    private $statusCode = 200;
    private $headers = [];
    private $cookies = [];
    
    private $statusTexts = [
        200 => 'OK',
        201 => 'Created',
        202 => 'Accepted',
        204 => 'No Content',
        301 => 'Moved Permanently',
        302 => 'Found',
        304 => 'Not Modified',
        400 => 'Bad Request',
        401 => 'Unauthorized',
        403 => 'Forbidden',
        404 => 'Not Found',
        405 => 'Method Not Allowed',
        419 => 'Page Expired',
        422 => 'Unprocessable Entity',
        429 => 'Too Many Requests',
        500 => 'Internal Server Error',
        502 => 'Bad Gateway',
        503 => 'Service Unavailable',
    ];
    
    public function __construct($content = '', $status = 200, $headers = [])
    {
        $this->setContent($content);
        $this->setStatusCode($status);
        $this->setHeaders($headers);
    }
    
    public function setContent($content)
    {
        $this->content = $content;
        return $this;
    }
    
    public function getContent()
    {
        return $this->content;
    }
    
    public function setStatusCode($code)
    {
        $this->statusCode = $code;
        return $this;
    }
    
    public function getStatusCode()
    {
        return $this->statusCode;
    }
    
    public function setHeader($name, $value)
    {
        $this->headers[$name] = $value;
        return $this;
    }
    
    public function setHeaders($headers)
    {
        foreach ($headers as $name => $value) {
            $this->setHeader($name, $value);
        }
        return $this;
    }
    
    public function getHeader($name, $default = null)
    {
        return $this->headers[$name] ?? $default;
    }
    
    public function getHeaders()
    {
        return $this->headers;
    }
    
    public function removeHeader($name)
    {
        unset($this->headers[$name]);
        return $this;
    }
    
    public function json($data, $status = 200, $headers = [])
    {
        $this->setStatusCode($status);
        $this->setHeader('Content-Type', 'application/json');
        $this->setHeaders($headers);
        $this->setContent(json_encode($data, JSON_UNESCAPED_UNICODE));
        
        return $this;
    }
    
    public function xml($data, $status = 200, $headers = [])
    {
        $this->setStatusCode($status);
        $this->setHeader('Content-Type', 'application/xml');
        $this->setHeaders($headers);
        
        $xml = $this->arrayToXml($data);
        $this->setContent($xml);
        
        return $this;
    }
    
    private function arrayToXml($data, $rootElement = 'response')
    {
        $xml = new \SimpleXMLElement("<?xml version=\"1.0\"?><{$rootElement}></{$rootElement}>");
        $this->arrayToXmlRecursive($data, $xml);
        return $xml->asXML();
    }
    
    private function arrayToXmlRecursive($data, $xml)
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $subnode = $xml->addChild($key);
                $this->arrayToXmlRecursive($value, $subnode);
            } else {
                $xml->addChild($key, htmlspecialchars($value));
            }
        }
    }
    
    public function download($file, $name = null, $headers = [])
    {
        if (!file_exists($file)) {
            throw new \Exception("File not found: $file");
        }
        
        $name = $name ?: basename($file);
        $size = filesize($file);
        $mimeType = mime_content_type($file);
        
        $this->setHeader('Content-Type', $mimeType);
        $this->setHeader('Content-Disposition', "attachment; filename=\"$name\"");
        $this->setHeader('Content-Length', $size);
        $this->setHeader('Cache-Control', 'must-revalidate');
        $this->setHeader('Pragma', 'public');
        $this->setHeaders($headers);
        
        $this->setContent(file_get_contents($file));
        
        return $this;
    }
    
    public function stream($file, $name = null, $headers = [])
    {
        if (!file_exists($file)) {
            throw new \Exception("File not found: $file");
        }
        
        $name = $name ?: basename($file);
        $size = filesize($file);
        $mimeType = mime_content_type($file);
        
        $this->setHeader('Content-Type', $mimeType);
        $this->setHeader('Content-Disposition', "inline; filename=\"$name\"");
        $this->setHeader('Content-Length', $size);
        $this->setHeader('Accept-Ranges', 'bytes');
        $this->setHeaders($headers);
        
        // Handle range requests for video/audio streaming
        $this->handleRangeRequest($file, $size);
        
        return $this;
    }
    
    private function handleRangeRequest($file, $size)
    {
        $range = $_SERVER['HTTP_RANGE'] ?? null;
        
        if ($range) {
            $ranges = explode('=', $range, 2);
            if (count($ranges) == 2 && $ranges[0] == 'bytes') {
                $range = explode('-', $ranges[1], 2);
                $start = $range[0];
                $end = $range[1] ?? ($size - 1);
                
                $start = intval($start);
                $end = intval($end);
                
                if ($start < 0 || $start >= $size || $end >= $size || $start > $end) {
                    $this->setStatusCode(416);
                    return;
                }
                
                $this->setStatusCode(206);
                $this->setHeader('Content-Range', "bytes $start-$end/$size");
                $this->setHeader('Content-Length', $end - $start + 1);
                
                $content = file_get_contents($file, false, null, $start, $end - $start + 1);
                $this->setContent($content);
            }
        } else {
            $this->setContent(file_get_contents($file));
        }
    }
    
    public function redirect($url, $status = 302)
    {
        $this->setStatusCode($status);
        $this->setHeader('Location', $url);
        return $this;
    }
    
    public function redirectTo($url, $status = 302)
    {
        return $this->redirect($url, $status);
    }
    
    public function redirectRoute($name, $parameters = [], $status = 302)
    {
        $router = new Router();
        $url = $router->url($name, $parameters);
        return $this->redirect($url, $status);
    }
    
    public function back($default = '/', $status = 302)
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? $default;
        return $this->redirect($referer, $status);
    }
    
    public function cookie($name, $value, $minutes = 0, $path = '/', $domain = null, $secure = null, $httpOnly = true)
    {
        $secure = $secure ?? ($_ENV['APP_ENV'] === 'production');
        $expire = $minutes > 0 ? time() + ($minutes * 60) : 0;
        
        $this->cookies[$name] = [
            'value' => $value,
            'expire' => $expire,
            'path' => $path,
            'domain' => $domain,
            'secure' => $secure,
            'httpOnly' => $httpOnly,
        ];
        
        return $this;
    }
    
    public function withCookie($name, $value, $minutes = 0)
    {
        return $this->cookie($name, $value, $minutes);
    }
    
    public function withoutCookie($name, $path = '/', $domain = null)
    {
        return $this->cookie($name, '', -1, $path, $domain);
    }
    
    public function send()
    {
        // Send status code
        http_response_code($this->statusCode);
        
        // Send headers
        foreach ($this->headers as $name => $value) {
            header("$name: $value");
        }
        
        // Send cookies
        foreach ($this->cookies as $name => $cookie) {
            setcookie(
                $name,
                $cookie['value'],
                $cookie['expire'],
                $cookie['path'],
                $cookie['domain'],
                $cookie['secure'],
                $cookie['httpOnly']
            );
        }
        
        // Send content
        echo $this->content;
        
        return $this;
    }
    
    public function sendAndExit()
    {
        $this->send();
        exit;
    }
    
    public function getStatusText()
    {
        return $this->statusTexts[$this->statusCode] ?? 'Unknown Status';
    }
    
    public function isSuccessful()
    {
        return $this->statusCode >= 200 && $this->statusCode < 300;
    }
    
    public function isRedirection()
    {
        return $this->statusCode >= 300 && $this->statusCode < 400;
    }
    
    public function isClientError()
    {
        return $this->statusCode >= 400 && $this->statusCode < 500;
    }
    
    public function isServerError()
    {
        return $this->statusCode >= 500;
    }
    
    public function isEmpty()
    {
        return in_array($this->statusCode, [204, 304]);
    }
    
    public function __toString()
    {
        return $this->content;
    }
}