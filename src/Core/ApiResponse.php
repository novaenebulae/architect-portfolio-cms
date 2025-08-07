<?php
namespace Core;

/**
 * API Response
 * 
 * Standardizes JSON responses for API endpoints
 */
class ApiResponse extends Response
{
    /**
     * Response data
     *
     * @var array
     */
    protected $responseData = [
        'success' => true,
        'message' => '',
        'data' => null,
        'errors' => [],
        'meta' => []
    ];
    
    /**
     * Constructor
     *
     * @param mixed $data Response data
     * @param string $message Response message
     * @param int $statusCode HTTP status code
     */
    public function __construct($data = null, $message = '', $statusCode = 200)
    {
        parent::__construct();
        
        $this->setHeader('Content-Type', 'application/json');
        $this->setStatusCode($statusCode);
        
        if ($data !== null) {
            $this->responseData['data'] = $data;
        }
        
        if ($message) {
            $this->responseData['message'] = $message;
        }
        
        // Set success based on status code
        $this->responseData['success'] = $this->isSuccessStatusCode($statusCode);
    }
    
    /**
     * Check if status code indicates success
     *
     * @param int $statusCode HTTP status code
     * @return bool Whether the status code indicates success
     */
    protected function isSuccessStatusCode($statusCode)
    {
        return $statusCode >= 200 && $statusCode < 300;
    }
    
    /**
     * Set response data
     *
     * @param mixed $data Response data
     * @return self
     */
    public function setData($data)
    {
        $this->responseData['data'] = $data;
        return $this;
    }
    
    /**
     * Set response message
     *
     * @param string $message Response message
     * @return self
     */
    public function setMessage($message)
    {
        $this->responseData['message'] = $message;
        return $this;
    }
    
    /**
     * Set response errors
     *
     * @param array $errors Response errors
     * @return self
     */
    public function setErrors($errors)
    {
        $this->responseData['errors'] = $errors;
        return $this;
    }
    
    /**
     * Add a single error
     *
     * @param string $field Field name
     * @param string $message Error message
     * @return self
     */
    public function addError($field, $message)
    {
        $this->responseData['errors'][$field] = $message;
        return $this;
    }
    
    /**
     * Set response metadata
     *
     * @param array $meta Response metadata
     * @return self
     */
    public function setMeta($meta)
    {
        $this->responseData['meta'] = $meta;
        return $this;
    }
    
    /**
     * Add pagination metadata
     *
     * @param int $total Total number of items
     * @param int $limit Items per page
     * @param int $offset Offset
     * @return self
     */
    public function addPagination($total, $limit, $offset)
    {
        $this->responseData['meta']['pagination'] = [
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset,
            'pages' => ceil($total / max(1, $limit))
        ];
        
        return $this;
    }
    
    /**
     * Add filter metadata
     *
     * @param array $filters Applied filters
     * @return self
     */
    public function addFilters($filters)
    {
        $this->responseData['meta']['filters'] = $filters;
        return $this;
    }
    
    /**
     * Send the response
     *
     * @return void
     */
    public function send()
    {
        $this->setContent(json_encode($this->responseData));
        parent::send();
    }
    
    /**
     * Create a success response
     *
     * @param mixed $data Response data
     * @param string $message Success message
     * @param int $statusCode HTTP status code (default: 200)
     * @return ApiResponse
     */
    public static function makeSuccess($data = null, $message = 'Operation successful', $statusCode = 200)
    {
        return new self($data, $message, $statusCode);
    }
    
    /**
     * Create an error response
     *
     * @param string $message Error message
     * @param array $errors Detailed errors
     * @param int $statusCode HTTP status code (default: 400)
     * @return ApiResponse
     */
    public static function makeError($message = 'An error occurred', $errors = [], $statusCode = 400)
    {
        $response = new self(null, $message, $statusCode);
        $response->responseData['success'] = false;
        
        if (!empty($errors)) {
            $response->setErrors($errors);
        }
        
        return $response;
    }
    
    /**
     * Create a validation error response
     *
     * @param array $errors Validation errors
     * @param string $message Error message
     * @return ApiResponse
     */
    public static function makeValidationError($errors, $message = 'Validation failed')
    {
        return self::makeError($message, $errors, 422);
    }
    
    /**
     * Create a not found response
     *
     * @param string $message Not found message
     * @return ApiResponse
     */
    public static function makeNotFound($message = 'Resource not found')
    {
        return self::makeError($message, [], 404);
    }
    
    /**
     * Create an unauthorized response
     *
     * @param string $message Unauthorized message
     * @return ApiResponse
     */
    public static function makeUnauthorized($message = 'Unauthorized')
    {
        return self::makeError($message, [], 401);
    }
    
    /**
     * Create a forbidden response
     *
     * @param string $message Forbidden message
     * @return ApiResponse
     */
    public static function makeForbidden($message = 'Forbidden')
    {
        return self::makeError($message, [], 403);
    }
    
    /**
     * Create a server error response
     *
     * @param string $message Server error message
     * @return ApiResponse
     */
    public static function makeServerError($message = 'Internal server error')
    {
        return self::makeError($message, [], 500);
    }
    
    /**
     * Create a created response
     *
     * @param mixed $data Created resource data
     * @param string $message Created message
     * @return ApiResponse
     */
    public static function makeCreated($data, $message = 'Resource created successfully')
    {
        return self::makeSuccess($data, $message, 201);
    }
    
    /**
     * Create a no content response
     *
     * @return ApiResponse
     */
    public static function makeNoContent()
    {
        $response = new self(null, '', 204);
        $response->responseData = null; // No content should have empty body
        return $response;
    }
}