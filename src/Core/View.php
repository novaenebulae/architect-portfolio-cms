<?php
namespace Core;

use Exception;

/**
 * View Class
 * 
 * Handles template rendering and provides a simple template engine
 */
class View
{
    /**
     * View data
     *
     * @var array
     */
    private $data = [];
    
    /**
     * View path
     *
     * @var string
     */
    private $viewPath;
    
    /**
     * Layout path
     *
     * @var string
     */
    private $layoutPath;
    
    /**
     * Constructor
     */
    public function __construct()
    {
        // Set view and layout paths
        $this->viewPath = APP_ROOT . '/src/Views';
        $this->layoutPath = $this->viewPath . '/layouts';
    }
    
    /**
     * Set a view variable
     *
     * @param string $key Variable name
     * @param mixed $value Variable value
     * @return self
     */
    public function set($key, $value)
    {
        $this->data[$key] = $value;
        return $this;
    }
    
    /**
     * Set multiple view variables
     *
     * @param array $data View data
     * @return self
     */
    public function setData(array $data)
    {
        $this->data = array_merge($this->data, $data);
        return $this;
    }
    
    /**
     * Get a view variable
     *
     * @param string $key Variable name
     * @param mixed $default Default value if variable doesn't exist
     * @return mixed
     */
    public function get($key, $default = null)
    {
        return $this->data[$key] ?? $default;
    }
    
    /**
     * Get all view variables
     *
     * @return array
     */
    public function getData()
    {
        return $this->data;
    }
    
    /**
     * Render a view
     *
     * @param string $view View name
     * @param string|null $layout Layout name
     * @return string Rendered view
     * @throws Exception If view or layout not found
     */
    public function render($view, $layout = null)
    {
        // Get the view file path
        $viewFile = $this->resolvePath($view);
        
        if (!file_exists($viewFile)) {
            throw new Exception("View not found: $view");
        }
        
        // Extract view data to make variables available in the view
        extract($this->data);
        
        // Start output buffering
        ob_start();
        
        // Include the view file
        include $viewFile;
        
        // Get the view content
        $content = ob_get_clean();
        
        // If no layout specified, return the view content
        if ($layout === null) {
            return $content;
        }
        
        // Get the layout file path
        $layoutFile = $this->layoutPath . '/' . $layout . '.php';
        
        if (!file_exists($layoutFile)) {
            throw new Exception("Layout not found: $layout");
        }
        
        // Make the view content available to the layout
        $this->set('content', $content);
        
        // Start output buffering again
        ob_start();
        
        // Include the layout file
        include $layoutFile;
        
        // Return the rendered layout with the view content
        return ob_get_clean();
    }
    
    /**
     * Render a partial view
     *
     * @param string $partial Partial view name
     * @param array $data Partial view data
     * @return string Rendered partial view
     * @throws Exception If partial view not found
     */
    public function partial($partial, $data = [])
    {
        // Get the partial file path
        $partialFile = $this->resolvePath($partial);
        
        if (!file_exists($partialFile)) {
            throw new Exception("Partial view not found: $partial");
        }
        
        // Merge partial data with view data
        $mergedData = array_merge($this->data, $data);
        
        // Extract merged data to make variables available in the partial
        extract($mergedData);
        
        // Start output buffering
        ob_start();
        
        // Include the partial file
        include $partialFile;
        
        // Return the rendered partial
        return ob_get_clean();
    }
    
    /**
     * Escape HTML special characters
     *
     * @param string $string String to escape
     * @return string Escaped string
     */
    public function escape($string)
    {
        return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Resolve a view path
     *
     * @param string $view View name
     * @return string Full path to the view file
     */
    private function resolvePath($view)
    {
        // Check if the view is a full path
        if (strpos($view, '/') === 0) {
            return $this->viewPath . $view . '.php';
        }
        
        // Check if the view is in a subdirectory
        if (strpos($view, '/') !== false) {
            return $this->viewPath . '/' . $view . '.php';
        }
        
        // Default to the views directory
        return $this->viewPath . '/' . $view . '.php';
    }
    
    /**
     * Get the CSRF token field
     *
     * @return string HTML input field with CSRF token
     */
    public function csrf()
    {
        $token = Session::csrf();
        return '<input type="hidden" name="_token" value="' . $this->escape($token) . '">';
    }
    
    /**
     * Get the method field for spoofing HTTP methods
     *
     * @param string $method HTTP method (PUT, PATCH, DELETE)
     * @return string HTML input field for method spoofing
     */
    public function method($method)
    {
        return '<input type="hidden" name="_method" value="' . $this->escape($method) . '">';
    }
    
    /**
     * Get flash messages
     *
     * @param string $type Message type (success, error, info, warning)
     * @return string|null Flash message or null if not found
     */
    public function flash($type)
    {
        return Session::getFlash($type);
    }
    
    /**
     * Check if a flash message exists
     *
     * @param string $type Message type (success, error, info, warning)
     * @return bool
     */
    public function hasFlash($type)
    {
        return Session::hasFlash($type);
    }
    
    /**
     * Generate a URL for an asset
     *
     * @param string $path Asset path
     * @return string Full URL to the asset
     */
    public function asset($path)
    {
        global $config;
        $baseUrl = $config['app']['url'] ?? '';
        // Remove leading slash if present
        $path = ltrim($path, '/');
        return "$baseUrl/public/$path";  // ← Changé de /assets/ vers /public/
    }
    
    /**
     * Generate a URL for a route
     *
     * @param string $route Route name
     * @param array $params Route parameters
     * @return string Generated URL
     */
    public function url($route, $params = [])
    {
        global $router;
        
        try {
            $path = $router->generateUrl($route, $params);
            
            global $config;
            $baseUrl = $config['app']['url'] ?? '';
            
            return $baseUrl . $path;
        } catch (Exception $e) {
            return '#';
        }
    }
}