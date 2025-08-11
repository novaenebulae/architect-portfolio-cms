<?php
namespace Core;

use Exception;

/**
 * Controller Base Class
 * 
 * Provides common functionality for all controllers
 */
abstract class Controller
{
    /**
     * Database instance
     *
     * @var Database
     */
    protected $db;
    
    /**
     * View instance
     *
     * @var View
     */
    protected $view;
    
    /**
     * Application configuration
     *
     * @var array
     */
    protected $config;
    
    /**
     * Constructor
     */
    public function __construct()
    {
        global $db, $config;
        
        // Get the database instance from the global scope
        $this->db = $db;
        
        // Get the configuration from the global scope
        $this->config = $config;
        
        // Create a new view instance
        $this->view = new View();
        
        // Set default view data
        $this->view->set('app_name', $this->config['app']['name']);
        $this->view->set('app_url', $this->config['app']['url']);
    }
    
    /**
     * Render a view
     *
     * @param string $view View name
     * @param array $data View data
     * @param string|null $layout Layout name
     * @return Response
     */
    protected function render($view, $data = [], $layout = 'app')
    {
        // Set view data
        foreach ($data as $key => $value) {
            $this->view->set($key, $value);
        }
        
        // Render the view
        $content = $this->view->render($view, $layout);
        
        // Create a response
        return (new Response())->html($content);
    }
    
    /**
     * Redirect to a URL
     *
     * @param string $url URL to redirect to
     * @param int $statusCode HTTP status code
     * @return Response
     */
    protected function redirect($url, $statusCode = 302)
    {
        return (new Response())->redirect($url, $statusCode);
    }
    
    /**
     * Create a JSON response
     *
     * @param array|object $data Data to encode as JSON
     * @param int $statusCode HTTP status code
     * @return Response
     */
    protected function json($data, $statusCode = 200)
    {
        return (new Response())->json($data, $statusCode);
    }
    
    /**
     * Create a success response
     *
     * @param array $data Response data
     * @param string $message Success message
     * @return Response
     */
    protected function success($data = [], $message = 'Success')
    {
        return (new Response())->success($data, $message);
    }
    
    /**
     * Create an error response
     *
     * @param string $message Error message
     * @param int $statusCode HTTP status code
     * @return Response
     */
    protected function error($message = 'Error', $statusCode = 400)
    {
        return (new Response())->error($message, $statusCode);
    }
    
    /**
     * Create a validation error response
     *
     * @param array $errors Validation errors
     * @return Response
     */
    protected function validationError(array $errors)
    {
        return (new Response())->validationError($errors);
    }
    
    /**
     * Create a not found response
     *
     * @param string $message Error message
     * @return Response
     */
    protected function notFound($message = 'Not Found')
    {
        return (new Response())->notFound($message);
    }
    
    /**
     * Create a forbidden response
     *
     * @param string $message Error message
     * @return Response
     */
    protected function forbidden($message = 'Forbidden')
    {
        return (new Response())->forbidden($message);
    }
    
    /**
     * Create an unauthorized response
     *
     * @param string $message Error message
     * @return Response
     */
    protected function unauthorized($message = 'Unauthorized')
    {
        return (new Response())->unauthorized($message);
    }
    
    /**
     * Create a server error response
     *
     * @param string $message Error message
     * @return Response
     */
    protected function serverError($message = 'Internal Server Error')
    {
        return (new Response())->serverError($message);
    }
    
    /**
     * Validate request data
     *
     * @param Request $request Request object
     * @param array $rules Validation rules
     * @return array|null Validation errors or null if validation passes
     */
    protected function validate(Request $request, array $rules)
    {
        $errors = $request->validate($rules);
        
        return empty($errors) ? null : $errors;
    }
    
    /**
     * Get a model instance
     *
     * @param string $modelName Model name
     * @return Model
     */
    protected function model($modelName)
    {
        $modelClass = "\\Models\\$modelName";
        
        if (!class_exists($modelClass)) {
            throw new Exception("Model not found: $modelClass");
        }
        
        return new $modelClass($this->db);
    }
    
    /**
     * Get a session value
     *
     * @param string $key Session key
     * @param mixed $default Default value if key doesn't exist
     * @return mixed
     */
    protected function session($key, $default = null)
    {
        return Session::get($key, $default);
    }
    
    /**
     * Set a session value
     *
     * @param string $key Session key
     * @param mixed $value Session value
     * @return void
     */
    protected function setSession($key, $value)
    {
        Session::set($key, $value);
    }
    
    /**
     * Remove a session value
     *
     * @param string $key Session key
     * @return void
     */
    protected function removeSession($key)
    {
        Session::remove($key);
    }
    
    /**
     * Set a flash message
     *
     * @param string $type Message type (success, error, info, warning)
     * @param string $message Flash message
     * @return void
     */
    protected function flash($type, $message)
    {
        Session::flash($type, $message);
    }
    
    /**
     * Get CSRF token
     *
     * @return string
     */
    protected function csrf()
    {
        return Session::csrf();
    }
    
    /**
     * Verify CSRF token
     *
     * @param Request $request Request object
     * @return bool
     */
    protected function verifyCsrf(Request $request)
    {
        $token = $request->param('_token');
        
        if (!$token) {
            return false;
        }
        
        return Session::verifyCsrf($token);
    }
}