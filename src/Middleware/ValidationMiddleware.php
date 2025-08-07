<?php
namespace Middleware;

use Core\Request;
use Core\Response;
use Core\ValidationEngine;
use Utils\DataSanitizer;

/**
 * Validation Middleware
 * 
 * Validates and sanitizes request data based on route-specific rules
 */
class ValidationMiddleware
{
    /**
     * Validation engine
     *
     * @var ValidationEngine
     */
    protected $validator;
    
    /**
     * Data sanitizer
     *
     * @var DataSanitizer
     */
    protected $sanitizer;
    
    /**
     * Validation rules by route
     *
     * @var array
     */
    protected $rules = [];
    
    /**
     * Constructor
     */
    public function __construct()
    {
        $this->validator = new ValidationEngine();
        $this->sanitizer = new DataSanitizer();
        
        // Initialize validation rules for different routes
        $this->initRules();
    }
    
    /**
     * Initialize validation rules for different routes
     *
     * @return void
     */
    protected function initRules()
    {
        // Project API validation rules
        $this->rules['POST /api/projects'] = [
            'title' => 'required|max_length:255',
            'itemtype' => 'required|project_type',
            'subtitle' => 'max_length:255',
            'header' => 'max_length:255',
            'footer' => 'max_length:255',
            'coverimagepath' => 'max_length:255',
            'content' => '',
            'metadata' => ''
        ];
        
        $this->rules['PUT /api/projects/{id}'] = [
            'title' => 'max_length:255',
            'itemtype' => 'project_type',
            'subtitle' => 'max_length:255',
            'header' => 'max_length:255',
            'footer' => 'max_length:255',
            'coverimagepath' => 'max_length:255',
            'content' => '',
            'metadata' => ''
        ];
        
        // Layout API validation rules
        $this->rules['POST /api/layout'] = [
            'parentitemid' => 'integer|min:0',
            'sortorder' => 'integer|min:0',
            'itemtype' => 'required|in:project,separator,text,spacer',
            'itemid' => 'integer|min:0'
        ];
        
        $this->rules['PUT /api/layout/{id}'] = [
            'parentitemid' => 'integer|min:0',
            'sortorder' => 'integer|min:0',
            'itemtype' => 'in:project,separator,text,spacer',
            'itemid' => 'integer|min:0'
        ];
        
        $this->rules['POST /api/layout/reorder'] = [
            'items' => 'required|array',
            'parentItemId' => 'integer|min:0'
        ];
        
        // Cabinet API validation rules
        $this->rules['PUT /api/cabinet'] = [
            'basic.name' => 'max_length:255',
            'basic.director' => 'max_length:255',
            'basic.founded' => 'integer|min:1800|max:' . date('Y'),
            'basic.siret' => 'pattern:/^[0-9]{14}$/',
            'basic.vat' => 'pattern:/^[A-Z]{2}[0-9A-Z]{2,12}$/',
            'contact.address.street' => 'max_length:255',
            'contact.address.city' => 'max_length:255',
            'contact.address.postal_code' => 'max_length:20',
            'contact.address.country' => 'max_length:255',
            'contact.phone' => 'pattern:/^[+]?[0-9\s\-\(\)]{8,20}$/',
            'contact.fax' => 'pattern:/^[+]?[0-9\s\-\(\)]{8,20}$/',
            'contact.email' => 'email|max_length:255',
            'contact.website' => 'url|max_length:255',
            'social.linkedin' => 'url|max_length:255',
            'social.instagram' => 'url|max_length:255',
            'social.facebook' => 'url|max_length:255',
            'social.twitter' => 'url|max_length:255'
        ];
        
        $this->rules['PUT /api/cabinet/contact'] = [
            'address.street' => 'max_length:255',
            'address.city' => 'max_length:255',
            'address.postal_code' => 'max_length:20',
            'address.country' => 'max_length:255',
            'phone' => 'pattern:/^[+]?[0-9\s\-\(\)]{8,20}$/',
            'fax' => 'pattern:/^[+]?[0-9\s\-\(\)]{8,20}$/',
            'email' => 'email|max_length:255',
            'website' => 'url|max_length:255'
        ];
        
        $this->rules['PUT /api/cabinet/social'] = [
            'linkedin' => 'url|max_length:255',
            'instagram' => 'url|max_length:255',
            'facebook' => 'url|max_length:255',
            'twitter' => 'url|max_length:255'
        ];
    }
    
    /**
     * Handle the request
     *
     * @param Request $request Request object
     * @param callable $next Next middleware or controller
     * @return Response Response object
     */
    public function handle(Request $request, callable $next)
    {
        // Get the route pattern
        $routePattern = $this->getRoutePattern($request);
        
        // Check if we have validation rules for this route
        if (isset($this->rules[$routePattern])) {
            // Get request body
            $body = $request->body();
            
            if ($body) {
                // Sanitize input data
                $sanitized = $this->sanitizeData($body);
                
                // Validate data
                if (!$this->validator->validate($sanitized, $this->rules[$routePattern])) {
                    // Return validation errors
                    $response = new Response();
                    $response->setStatusCode(422);
                    $response->setHeader('Content-Type', 'application/json');
                    
                    return $response->setContent(json_encode([
                        'success' => false,
                        'message' => 'Validation failed',
                        'errors' => $this->validator->getErrors()
                    ]));
                }
                
                // Set sanitized data back to request
                $request->setSanitizedBody($sanitized);
            }
        }
        
        // Continue with the request
        return $next($request);
    }
    
    /**
     * Get the route pattern for the current request
     *
     * @param Request $request Request object
     * @return string Route pattern
     */
    protected function getRoutePattern(Request $request)
    {
        $method = $request->getMethod();
        $path = $request->getUri();
        
        // Remove query string
        if (($pos = strpos($path, '?')) !== false) {
            $path = substr($path, 0, $pos);
        }
        
        // Replace route parameters with placeholders
        $path = preg_replace('~/\d+~', '/{id}', $path);
        
        return $method . ' ' . $path;
    }
    
    /**
     * Sanitize request data
     *
     * @param array $data Request data
     * @return array Sanitized data
     */
    protected function sanitizeData($data)
    {
        if (!is_array($data)) {
            return $data;
        }
        
        $sanitized = [];
        
        foreach ($data as $key => $value) {
            // Recursively sanitize nested arrays
            if (is_array($value)) {
                $sanitized[$key] = $this->sanitizeData($value);
            } 
            // Sanitize HTML content
            elseif (is_string($value) && $this->looksLikeHtml($value)) {
                $sanitized[$key] = $this->sanitizer->sanitizeHtml($value);
            }
            // Sanitize JSON
            elseif (is_string($value) && $this->looksLikeJson($value)) {
                $sanitizedJson = $this->sanitizer->sanitizeJson($value);
                $sanitized[$key] = $sanitizedJson !== null ? $sanitizedJson : $value;
            }
            // Sanitize URLs
            elseif (is_string($value) && $this->looksLikeUrl($value)) {
                $sanitized[$key] = $this->sanitizer->sanitizeUrl($value);
            }
            // Other values
            else {
                $sanitized[$key] = $value;
            }
        }
        
        return $sanitized;
    }
    
    /**
     * Check if a string looks like HTML
     *
     * @param string $value String to check
     * @return bool Whether the string looks like HTML
     */
    protected function looksLikeHtml($value)
    {
        return is_string($value) && preg_match('/<[^>]+>/', $value);
    }
    
    /**
     * Check if a string looks like JSON
     *
     * @param string $value String to check
     * @return bool Whether the string looks like JSON
     */
    protected function looksLikeJson($value)
    {
        if (!is_string($value)) {
            return false;
        }
        
        $value = trim($value);
        
        return (
            ($value[0] === '{' && $value[strlen($value) - 1] === '}') ||
            ($value[0] === '[' && $value[strlen($value) - 1] === ']')
        );
    }
    
    /**
     * Check if a string looks like a URL
     *
     * @param string $value String to check
     * @return bool Whether the string looks like a URL
     */
    protected function looksLikeUrl($value)
    {
        return is_string($value) && 
               (strpos($value, 'http://') === 0 || 
                strpos($value, 'https://') === 0 || 
                strpos($value, 'ftp://') === 0);
    }
    
    /**
     * Log validation errors
     *
     * @param string $route Route pattern
     * @param array $data Request data
     * @param array $errors Validation errors
     * @return void
     */
    protected function logValidationErrors($route, $data, $errors)
    {
        // Log validation errors for analysis
        $logMessage = date('Y-m-d H:i:s') . " - Validation failed for route: $route\n";
        $logMessage .= "Data: " . json_encode($data) . "\n";
        $logMessage .= "Errors: " . json_encode($errors) . "\n\n";
        
        // Append to log file
        file_put_contents(
            __DIR__ . '/../../logs/validation_errors.log',
            $logMessage,
            FILE_APPEND
        );
    }
}