<?php
namespace Core;

/**
 * Request Class
 * 
 * Handles HTTP request data and provides methods for accessing
 * request parameters, headers, and other request information
 */
class Request
{
    /**
     * Request parameters
     *
     * @var array
     */
    private $params = [];
    
    /**
     * Request body
     *
     * @var array|null
     */
    private $body = null;
    
    /**
     * Request files
     *
     * @var array
     */
    private $files = [];
    
    /**
     * Request URI
     *
     * @var string
     */
    private $uri;
    
    /**
     * Request path
     *
     * @var string
     */
    private $path;
    
    /**
     * Request method
     *
     * @var string
     */
    private $method;
    
    /**
     * Request query string
     *
     * @var array
     */
    private $query = [];
    
    /**
     * Request headers
     *
     * @var array
     */
    private $headers = [];
    
    /**
     * Constructor
     */
    public function __construct()
    {
        $this->uri = $_SERVER['REQUEST_URI'] ?? '/';
        $this->method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $this->path = parse_url($this->uri, PHP_URL_PATH);
        $this->query = $_GET;
        $this->params = $_REQUEST;
        $this->files = $_FILES;
        $this->loadHeaders();
        $this->loadBody();
    }
    
    /**
     * Load request headers
     *
     * @return void
     */
    private function loadHeaders()
    {
        // If getallheaders() is available (Apache)
        if (function_exists('getallheaders')) {
            $this->headers = getallheaders();
            return;
        }
        
        // Otherwise, use $_SERVER
        foreach ($_SERVER as $name => $value) {
            if (substr($name, 0, 5) === 'HTTP_') {
                $name = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))));
                $this->headers[$name] = $value;
            } elseif ($name === 'CONTENT_TYPE' || $name === 'CONTENT_LENGTH') {
                $name = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', $name))));
                $this->headers[$name] = $value;
            }
        }
    }
    
    /**
     * Load request body
     *
     * @return void
     */
    private function loadBody()
    {
        // For JSON content type
        if (isset($this->headers['Content-Type']) && 
            strpos($this->headers['Content-Type'], 'application/json') !== false) {
            $input = file_get_contents('php://input');
            if ($input) {
                $this->body = json_decode($input, true);
            }
            return;
        }
        
        // For form data
        if ($this->method === 'POST' || $this->method === 'PUT' || $this->method === 'PATCH') {
            $this->body = $_POST;
        }
    }
    
    /**
     * Get the request URI
     *
     * @return string
     */
    public function getUri()
    {
        return $this->uri;
    }
    
    /**
     * Get the request path
     *
     * @return string
     */
    public function getPath()
    {
        return $this->path;
    }
    
    /**
     * Get the request method
     *
     * @return string
     */
    public function getMethod()
    {
        return $this->method;
    }
    
    /**
     * Check if the request is an AJAX request
     *
     * @return bool
     */
    public function isAjax()
    {
        return isset($this->headers['X-Requested-With']) && 
               $this->headers['X-Requested-With'] === 'XMLHttpRequest';
    }
    
    /**
     * Get a query parameter
     *
     * @param string $key Parameter name
     * @param mixed $default Default value if parameter doesn't exist
     * @return mixed
     */
    public function query($key, $default = null)
    {
        return $this->query[$key] ?? $default;
    }
    
    /**
     * Get all query parameters
     *
     * @return array
     */
    public function getQuery()
    {
        return $this->query;
    }
    
    /**
     * Get a request parameter
     *
     * @param string $key Parameter name
     * @param mixed $default Default value if parameter doesn't exist
     * @return mixed
     */
    public function param($key, $default = null)
    {
        return $this->params[$key] ?? $default;
    }
    
    /**
     * Get all request parameters
     *
     * @return array
     */
    public function getParams()
    {
        return $this->params;
    }
    
    /**
     * Get a body parameter
     *
     * @param string $key Parameter name
     * @param mixed $default Default value if parameter doesn't exist
     * @return mixed
     */
    public function body($key = null, $default = null)
    {
        if ($key === null) {
            return $this->body;
        }
        
        return $this->body[$key] ?? $default;
    }
    
    /**
     * Get a file
     *
     * @param string $key File name
     * @return array|null
     */
    public function file($key)
    {
        return $this->files[$key] ?? null;
    }
    
    /**
     * Get all files
     *
     * @return array
     */
    public function getFiles()
    {
        return $this->files;
    }
    
    /**
     * Get a header
     *
     * @param string $key Header name
     * @param mixed $default Default value if header doesn't exist
     * @return mixed
     */
    public function header($key, $default = null)
    {
        return $this->headers[$key] ?? $default;
    }
    
    /**
     * Get all headers
     *
     * @return array
     */
    public function getHeaders()
    {
        return $this->headers;
    }
    
    /**
     * Get the client IP address
     *
     * @return string
     */
    public function getIp()
    {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        }
        
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return $_SERVER['HTTP_X_FORWARDED_FOR'];
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? '';
    }
    
    /**
     * Get the user agent
     *
     * @return string
     */
    public function getUserAgent()
    {
        return $_SERVER['HTTP_USER_AGENT'] ?? '';
    }
    
    /**
     * Get the referer
     *
     * @return string
     */
    public function getReferer()
    {
        return $_SERVER['HTTP_REFERER'] ?? '';
    }
    
    /**
     * Check if the request is secure (HTTPS)
     *
     * @return bool
     */
    public function isSecure()
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || 
               (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
    }
    
    /**
     * Get the base URL
     *
     * @return string
     */
    public function getBaseUrl()
    {
        $protocol = $this->isSecure() ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        
        return "$protocol://$host";
    }
    
    /**
     * Set a route parameter
     *
     * @param string $key Parameter name
     * @param mixed $value Parameter value
     * @return void
     */
    public function setRouteParam($key, $value)
    {
        $this->params[$key] = $value;
    }
    
    /**
     * Get a route parameter
     *
     * @param string $key Parameter name
     * @param mixed $default Default value if parameter doesn't exist
     * @return mixed
     */
    public function getRouteParam($key, $default = null)
    {
        return $this->params[$key] ?? $default;
    }
    
    /**
     * Validate request data
     *
     * @param array $rules Validation rules
     * @return array Validation errors
     */
    public function validate(array $rules)
    {
        $errors = [];
        
        foreach ($rules as $field => $rule) {
            $value = $this->param($field);
            
            // Required rule
            if (strpos($rule, 'required') !== false && empty($value)) {
                $errors[$field] = "The $field field is required";
                continue;
            }
            
            // Skip other validations if the field is empty and not required
            if (empty($value) && strpos($rule, 'required') === false) {
                continue;
            }
            
            // Email rule
            if (strpos($rule, 'email') !== false && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $errors[$field] = "The $field must be a valid email address";
            }
            
            // Min length rule
            if (preg_match('/min:(\d+)/', $rule, $matches)) {
                $min = (int) $matches[1];
                if (strlen($value) < $min) {
                    $errors[$field] = "The $field must be at least $min characters";
                }
            }
            
            // Max length rule
            if (preg_match('/max:(\d+)/', $rule, $matches)) {
                $max = (int) $matches[1];
                if (strlen($value) > $max) {
                    $errors[$field] = "The $field must not exceed $max characters";
                }
            }
            
            // Numeric rule
            if (strpos($rule, 'numeric') !== false && !is_numeric($value)) {
                $errors[$field] = "The $field must be numeric";
            }
            
            // Integer rule
            if (strpos($rule, 'integer') !== false && !filter_var($value, FILTER_VALIDATE_INT)) {
                $errors[$field] = "The $field must be an integer";
            }
        }
        
        return $errors;
    }
}