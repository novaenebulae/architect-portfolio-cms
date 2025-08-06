<?php
namespace Core;

/**
 * Session Class
 * 
 * Handles session management, including flash messages and CSRF protection
 */
class Session
{
    /**
     * Session started flag
     *
     * @var bool
     */
    private static $started = false;
    
    /**
     * Start the session
     *
     * @return void
     */
    public static function start()
    {
        if (self::$started) {
            return;
        }
        
        // Get session configuration
        global $config;
        $sessionConfig = $config['app']['security']['session'] ?? [];
        
        // Set session cookie parameters
        if (!empty($sessionConfig)) {
            session_set_cookie_params(
                $sessionConfig['lifetime'] ?? 7200,
                '/',
                '', // domain
                $sessionConfig['secure'] ?? false,
                $sessionConfig['http_only'] ?? true
            );
            
            // Set session name
            if (isset($sessionConfig['name'])) {
                session_name($sessionConfig['name']);
            }
        }
        
        // Start the session
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        self::$started = true;
        
        // Initialize flash messages if not set
        if (!isset($_SESSION['flash'])) {
            $_SESSION['flash'] = [];
        }
        
        // Initialize CSRF token if not set
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = self::generateToken();
        }
        
        // Process flash messages
        self::processFlash();
    }
    
    /**
     * Get a session value
     *
     * @param string $key Session key
     * @param mixed $default Default value if key doesn't exist
     * @return mixed
     */
    public static function get($key, $default = null)
    {
        self::start();
        return $_SESSION[$key] ?? $default;
    }
    
    /**
     * Set a session value
     *
     * @param string $key Session key
     * @param mixed $value Session value
     * @return void
     */
    public static function set($key, $value)
    {
        self::start();
        $_SESSION[$key] = $value;
    }
    
    /**
     * Check if a session key exists
     *
     * @param string $key Session key
     * @return bool
     */
    public static function has($key)
    {
        self::start();
        return isset($_SESSION[$key]);
    }
    
    /**
     * Remove a session value
     *
     * @param string $key Session key
     * @return void
     */
    public static function remove($key)
    {
        self::start();
        if (isset($_SESSION[$key])) {
            unset($_SESSION[$key]);
        }
    }
    
    /**
     * Clear all session data
     *
     * @return void
     */
    public static function clear()
    {
        self::start();
        session_unset();
    }
    
    /**
     * Destroy the session
     *
     * @return void
     */
    public static function destroy()
    {
        self::start();
        session_destroy();
        self::$started = false;
        
        // Clear the session cookie
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
    }
    
    /**
     * Regenerate the session ID
     *
     * @param bool $deleteOldSession Whether to delete the old session data
     * @return void
     */
    public static function regenerate($deleteOldSession = true)
    {
        self::start();
        session_regenerate_id($deleteOldSession);
    }
    
    /**
     * Set a flash message
     *
     * @param string $type Message type (success, error, info, warning)
     * @param string $message Flash message
     * @return void
     */
    public static function flash($type, $message)
    {
        self::start();
        $_SESSION['flash'][$type] = $message;
    }
    
    /**
     * Get a flash message
     *
     * @param string $type Message type (success, error, info, warning)
     * @return string|null Flash message or null if not found
     */
    public static function getFlash($type)
    {
        self::start();
        return $_SESSION['flash_messages'][$type] ?? null;
    }
    
    /**
     * Check if a flash message exists
     *
     * @param string $type Message type (success, error, info, warning)
     * @return bool
     */
    public static function hasFlash($type)
    {
        self::start();
        return isset($_SESSION['flash_messages'][$type]);
    }
    
    /**
     * Process flash messages
     *
     * @return void
     */
    private static function processFlash()
    {
        // Move flash messages to flash_messages
        $_SESSION['flash_messages'] = $_SESSION['flash'];
        $_SESSION['flash'] = [];
    }
    
    /**
     * Generate a CSRF token
     *
     * @return string
     */
    private static function generateToken()
    {
        return bin2hex(random_bytes(32));
    }
    
    /**
     * Get the CSRF token
     *
     * @return string
     */
    public static function csrf()
    {
        self::start();
        return $_SESSION['csrf_token'];
    }
    
    /**
     * Verify a CSRF token
     *
     * @param string $token Token to verify
     * @return bool
     */
    public static function verifyCsrf($token)
    {
        self::start();
        return hash_equals($_SESSION['csrf_token'], $token);
    }
    
    /**
     * Refresh the CSRF token
     *
     * @return string New CSRF token
     */
    public static function refreshCsrf()
    {
        self::start();
        $_SESSION['csrf_token'] = self::generateToken();
        return $_SESSION['csrf_token'];
    }
}