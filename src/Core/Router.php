<?php
namespace Core;

use Exception;

/**
 * Router Class
 * 
 * Handles URL routing and dispatches requests to the appropriate controllers
 */
class Router
{
    /**
     * Routes configuration
     *
     * @var array
     */
    private $routes = [];
    
    /**
     * Current route
     *
     * @var array|null
     */
    private $currentRoute = null;
    
    /**
     * Route parameters
     *
     * @var array
     */
    private $params = [];
    
    /**
     * Constructor
     *
     * @param array $routes Routes configuration
     */
    public function __construct(array $routes)
    {
        $this->routes = $routes;
    }
    
    /**
     * Dispatch the request to the appropriate controller
     *
     * @param Request $request Request object
     * @return Response
     */
    public function dispatch(Request $request)
    {
        // Find the matching route
        $route = $this->findRoute($request->getPath(), $request->getMethod());
        
        // If no route found, return 404 with debug information
        if (!$route) {
            // Debug information
            $debugInfo = "Route not found for path: " . $request->getPath() . ", method: " . $request->getMethod() . "\n\n";
            $debugInfo .= "Available routes:\n";
            
            foreach ($this->routes as $group => $routes) {
                if ($group === 'error') {
                    continue;
                }
                
                $debugInfo .= "Group: $group\n";
                
                foreach ($routes as $routePath => $routeConfig) {
                    $method = $routeConfig['method'] ?? 'ANY';
                    $controller = $routeConfig['controller'] ?? 'Unknown';
                    $action = $routeConfig['action'] ?? 'Unknown';
                    $debugInfo .= "  $method $routePath -> $controller::$action\n";
                }
                
                $debugInfo .= "\n";
            }
            
            // If in debug mode, return the debug information
            if (isset($GLOBALS['config']['app']['debug']) && $GLOBALS['config']['app']['debug']) {
                return (new Response())->html("<h1>Debug: Route Not Found</h1><pre>$debugInfo</pre>");
            }
            
            // Check if there's a custom 404 handler
            if (isset($this->routes['error']['404'])) {
                return $this->handleErrorRoute('404', $request);
            }
            
            // Otherwise, return a default 404 response
            return (new Response())->notFound('Page not found');
        }
        
        // Set the current route
        $this->currentRoute = $route;
        
        // Set route parameters in the request
        foreach ($this->params as $key => $value) {
            $request->setRouteParam($key, $value);
        }
        
        // Check if middleware is defined for this route
        if (isset($route['middleware']) && is_array($route['middleware'])) {
            // Process middleware
            foreach ($route['middleware'] as $middleware) {
                // Capitalize the first letter of middleware name to match class naming convention
                $middlewareName = ucfirst($middleware);
                $middlewareClass = "\\Middleware\\{$middlewareName}Middleware";
                
                if (!class_exists($middlewareClass)) {
                    throw new Exception("Middleware class not found: $middlewareClass");
                }
                
                $middlewareInstance = new $middlewareClass();
                $response = $middlewareInstance->handle($request, function ($request) {
                    return $this->runController($request);
                });
                
                if ($response instanceof Response) {
                    return $response;
                }
            }
        }
        
        // Run the controller
        return $this->runController($request);
    }
    
    /**
     * Find a matching route for the given path and method
     *
     * @param string $path Request path
     * @param string $method Request method
     * @return array|null Matching route or null if not found
     */
    private function findRoute($path, $method)
    {
        // Normalize the path
        $path = rtrim($path, '/');
        if (empty($path)) {
            $path = '/';
        }
        
        // Debug output
        error_log("Router: Finding route for path: $path, method: $method");
        
        // Reset params
        $this->params = [];
        
        // Loop through route groups
        foreach ($this->routes as $group => $routes) {
            // Skip error routes
            if ($group === 'error') {
                continue;
            }
            
            error_log("Router: Checking route group: $group");
            
            // Loop through routes in the group
            foreach ($routes as $routePath => $routeConfig) {
                error_log("Router: Checking route: $routePath");
                
                // Skip if method doesn't match
                if (isset($routeConfig['method']) && $routeConfig['method'] !== $method) {
                    error_log("Router: Method doesn't match. Route method: {$routeConfig['method']}, Request method: $method");
                    continue;
                }
                
                // Extract the actual path from the route key if it contains HTTP method
                $actualRoutePath = $routePath;
                if (strpos($routePath, ' ') !== false) {
                    list($routeMethod, $actualRoutePath) = explode(' ', $routePath, 2);
                    // Skip if the route method doesn't match the request method
                    if ($routeMethod !== $method) {
                        error_log("Router: Route method in key doesn't match. Route method: $routeMethod, Request method: $method");
                        continue;
                    }
                }
                
                // Convert route parameters to regex pattern
                $pattern = $this->convertRouteToRegex($actualRoutePath);
                error_log("Router: Regex pattern: $pattern");
                
                // Check if the path matches the pattern
                if (preg_match($pattern, $path, $matches)) {
                    error_log("Router: Path matches pattern. Route found: $actualRoutePath");
                    // Extract route parameters
                    $this->extractRouteParams($actualRoutePath, $matches);
                    
                    return $routeConfig;
                } else {
                    error_log("Router: Path doesn't match pattern");
                }
            }
        }
        
        return null;
    }
    
    /**
     * Convert a route path to a regex pattern
     *
     * @param string $route Route path
     * @return string Regex pattern
     */
    private function convertRouteToRegex($route)
    {
        // Escape forward slashes
        $route = str_replace('/', '\\/', $route);
        
        // Convert parameters to regex
        $route = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '([^\/]+)', $route);
        
        // Add start and end delimiters
        return '/^' . $route . '$/';
    }
    
    /**
     * Extract route parameters from matches
     *
     * @param string $route Route path
     * @param array $matches Regex matches
     * @return void
     */
    private function extractRouteParams($route, $matches)
    {
        // Extract parameter names from the route
        preg_match_all('/\{([a-zA-Z0-9_]+)\}/', $route, $paramNames);
        
        // Skip the first match (full string)
        array_shift($matches);
        
        // Combine parameter names and values
        if (isset($paramNames[1]) && count($paramNames[1]) === count($matches)) {
            $this->params = array_combine($paramNames[1], $matches);
        }
    }
    
    /**
     * Run the controller for the current route
     *
     * @param Request $request Request object
     * @return Response
     * @throws Exception If controller or action not found
     */
    private function runController(Request $request)
    {
        // Get controller and action from the route
        $controllerName = $this->currentRoute['controller'];
        $actionName = $this->currentRoute['action'];
        
        // Create the controller instance
        $controllerClass = "\\Controllers\\$controllerName";
        
        if (!class_exists($controllerClass)) {
            throw new Exception("Controller not found: $controllerClass");
        }
        
        $controller = new $controllerClass();
        
        if (!method_exists($controller, $actionName)) {
            throw new Exception("Action not found: $actionName in $controllerClass");
        }
        
        // Call the controller action
        return $controller->$actionName($request);
    }
    
    /**
     * Handle an error route
     *
     * @param string $errorCode Error code (e.g., '404')
     * @param Request $request Request object
     * @return Response
     */
    private function handleErrorRoute($errorCode, Request $request)
    {
        $route = $this->routes['error'][$errorCode];
        
        // Create the controller instance
        $controllerClass = "\\Controllers\\{$route['controller']}";
        
        if (!class_exists($controllerClass)) {
            // Fallback to a simple response if controller not found
            return (new Response())->setStatusCode((int) $errorCode)->html("Error $errorCode");
        }
        
        $controller = new $controllerClass();
        $actionName = $route['action'];
        
        if (!method_exists($controller, $actionName)) {
            // Fallback to a simple response if action not found
            return (new Response())->setStatusCode((int) $errorCode)->html("Error $errorCode");
        }
        
        // Call the error controller action
        return $controller->$actionName($request);
    }
    
    /**
     * Generate a URL for a named route
     *
     * @param string $routeName Route name
     * @param array $params Route parameters
     * @return string Generated URL
     * @throws Exception If route not found
     */
    public function generateUrl($routeName, $params = [])
    {
        // Find the route by name
        foreach ($this->routes as $group => $routes) {
            foreach ($routes as $routePath => $routeConfig) {
                if (isset($routeConfig['name']) && $routeConfig['name'] === $routeName) {
                    // Replace parameters in the route path
                    $url = $routePath;
                    foreach ($params as $key => $value) {
                        $url = str_replace("{{$key}}", $value, $url);
                    }
                    
                    return $url;
                }
            }
        }
        
        throw new Exception("Route not found: $routeName");
    }
    
    /**
     * Get the current route
     *
     * @return array|null
     */
    public function getCurrentRoute()
    {
        return $this->currentRoute;
    }
    
    /**
     * Get the route parameters
     *
     * @return array
     */
    public function getParams()
    {
        return $this->params;
    }
}