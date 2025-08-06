<?php
namespace Core;

use Exception;

/**
 * Config Class
 * 
 * Handles loading and accessing configuration values
 */
class Config
{
    /**
     * Configuration data
     *
     * @var array
     */
    private static $config = [];
    
    /**
     * Environment variables
     *
     * @var array
     */
    private static $env = [];
    
    /**
     * Load configuration files
     *
     * @param string $configPath Path to configuration files
     * @return void
     * @throws Exception If configuration files not found
     */
    public static function load($configPath)
    {
        // Check if configuration path exists
        if (!is_dir($configPath)) {
            throw new Exception("Configuration directory not found: $configPath");
        }
        
        // Load environment variables
        self::loadEnv();
        
        // Load configuration files
        $files = glob($configPath . '/*.php');
        
        foreach ($files as $file) {
            $name = basename($file, '.php');
            self::$config[$name] = require $file;
        }
    }
    
    /**
     * Load environment variables from .env file
     *
     * @return void
     */
    private static function loadEnv()
    {
        $envFile = APP_ROOT . '/.env';
        
        if (file_exists($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            
            foreach ($lines as $line) {
                // Skip comments
                if (strpos(trim($line), '#') === 0) {
                    continue;
                }
                
                // Parse the line
                if (strpos($line, '=') !== false) {
                    list($name, $value) = explode('=', $line, 2);
                    $name = trim($name);
                    $value = trim($value);
                    
                    // Remove quotes if present
                    if (strpos($value, '"') === 0 && strrpos($value, '"') === strlen($value) - 1) {
                        $value = substr($value, 1, -1);
                    }
                    
                    // Set environment variable
                    self::$env[$name] = $value;
                    putenv("$name=$value");
                    $_ENV[$name] = $value;
                    $_SERVER[$name] = $value;
                }
            }
        }
    }
    
    /**
     * Get a configuration value
     *
     * @param string $key Configuration key (dot notation)
     * @param mixed $default Default value if key doesn't exist
     * @return mixed
     */
    public static function get($key, $default = null)
    {
        // Check if key contains dots
        if (strpos($key, '.') !== false) {
            $keys = explode('.', $key);
            $value = self::$config;
            
            foreach ($keys as $k) {
                if (!isset($value[$k])) {
                    return $default;
                }
                
                $value = $value[$k];
            }
            
            return $value;
        }
        
        return self::$config[$key] ?? $default;
    }
    
    /**
     * Get all configuration data
     *
     * @return array
     */
    public static function all()
    {
        return self::$config;
    }
    
    /**
     * Get an environment variable
     *
     * @param string $key Environment variable name
     * @param mixed $default Default value if variable doesn't exist
     * @return mixed
     */
    public static function env($key, $default = null)
    {
        return self::$env[$key] ?? $default;
    }
    
    /**
     * Check if a configuration key exists
     *
     * @param string $key Configuration key (dot notation)
     * @return bool
     */
    public static function has($key)
    {
        // Check if key contains dots
        if (strpos($key, '.') !== false) {
            $keys = explode('.', $key);
            $value = self::$config;
            
            foreach ($keys as $k) {
                if (!isset($value[$k])) {
                    return false;
                }
                
                $value = $value[$k];
            }
            
            return true;
        }
        
        return isset(self::$config[$key]);
    }
    
    /**
     * Set a configuration value
     *
     * @param string $key Configuration key (dot notation)
     * @param mixed $value Configuration value
     * @return void
     */
    public static function set($key, $value)
    {
        // Check if key contains dots
        if (strpos($key, '.') !== false) {
            $keys = explode('.', $key);
            $config = &self::$config;
            
            foreach ($keys as $i => $k) {
                if ($i === count($keys) - 1) {
                    $config[$k] = $value;
                } else {
                    if (!isset($config[$k]) || !is_array($config[$k])) {
                        $config[$k] = [];
                    }
                    
                    $config = &$config[$k];
                }
            }
        } else {
            self::$config[$key] = $value;
        }
    }
}