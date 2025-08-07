<?php
namespace Controllers\Api;

use Core\Controller;
use Core\Request;
use Core\Response;
use Models\User;

/**
 * Cabinet API Controller
 * 
 * Handles REST API requests for cabinet information
 */
class CabinetApiController extends Controller
{
    /**
     * User model
     *
     * @var User
     */
    protected $userModel;
    
    /**
     * Cabinet model
     *
     * @var Cabinet
     */
    protected $cabinetModel;
    
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();
        
        // Initialize models
        $this->userModel = $this->model('User');
        
        // Create Cabinet model (will be implemented later)
        // For now, we'll use the User model directly
        $this->cabinetModel = $this->userModel;
        
        // Set JSON content type for all responses
        header('Content-Type: application/json');
    }
    
    /**
     * Check if user is authenticated
     *
     * @param Request $request Request object
     * @return bool Whether the user is authenticated
     */
    protected function isAuthenticated(Request $request)
    {
        // Check for token in Authorization header
        $authHeader = $request->header('Authorization');
        
        if ($authHeader && preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            $token = $matches[1];
            $user = $this->userModel->verifyToken($token);
            
            if ($user) {
                return true;
            }
        }
        
        // Check for token in query string
        $token = $request->query('token');
        
        if ($token) {
            $user = $this->userModel->verifyToken($token);
            
            if ($user) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Get cabinet information
     * GET /api/cabinet
     *
     * @param Request $request Request object
     * @return Response
     */
    public function show(Request $request)
    {
        // Check authentication for protected endpoints
        if (isset($this->currentRoute['middleware']) && in_array('auth', $this->currentRoute['middleware'])) {
            if (!$this->isAuthenticated($request)) {
                return \Core\ApiResponse::makeUnauthorized('Authentication required');
            }
        }
        
        // Get cabinet information
        $cabinet = $this->cabinetModel->getAllInformation();
        
        // Return API response
        return \Core\ApiResponse::makeSuccess($cabinet);
    }
    
    /**
     * Update cabinet information
     * PUT /api/cabinet
     *
     * @param Request $request Request object
     * @return Response
     */
    public function update(Request $request)
    {
        // Check authentication
        if (!$this->isAuthenticated($request)) {
            return \Core\ApiResponse::makeUnauthorized('Authentication required');
        }
        
        // Get request body
        $body = $request->body();
        
        if (!$body) {
            return \Core\ApiResponse::makeError('Invalid request body', ['body' => 'Request body is required'], 400);
        }
        
        // Validate cabinet data
        $validator = new \Validators\CabinetValidator();
        $validationResult = $validator->validate($body);
        
        if (!$validationResult['valid']) {
            return \Core\ApiResponse::makeValidationError($validationResult['errors'], 'Validation failed');
        }
        
        // Update cabinet information
        $updated = $this->cabinetModel->updateBatch($body);
        
        if (!$updated) {
            return \Core\ApiResponse::makeServerError('Failed to update cabinet information');
        }
        
        // Get the updated cabinet information
        $cabinet = $this->cabinetModel->getAllInformation();
        
        // Return API response
        return \Core\ApiResponse::makeSuccess($cabinet, 'Cabinet information updated successfully');
    }
    
    /**
     * Update cabinet contact information
     * PUT /api/cabinet/contact
     *
     * @param Request $request Request object
     * @return Response
     */
    public function updateContact(Request $request)
    {
        // Check authentication
        if (!$this->isAuthenticated($request)) {
            return \Core\ApiResponse::makeUnauthorized('Authentication required');
        }
        
        // Get request body
        $body = $request->body();
        
        if (!$body) {
            return \Core\ApiResponse::makeError('Invalid request body', ['body' => 'Request body is required'], 400);
        }
        
        // Validate contact data
        $validator = new \Validators\CabinetValidator();
        $validationResult = $validator->validateContact($body);
        
        if (!$validationResult['valid']) {
            return \Core\ApiResponse::makeValidationError($validationResult['errors'], 'Validation failed');
        }
        
        // Update contact information
        $updated = $this->cabinetModel->updateContact($body);
        
        if (!$updated) {
            return \Core\ApiResponse::makeServerError('Failed to update contact information');
        }
        
        // Get the updated cabinet information
        $cabinet = $this->cabinetModel->getAllInformation();
        
        // Return API response
        return \Core\ApiResponse::makeSuccess($cabinet, 'Contact information updated successfully');
    }
    
    /**
     * Update cabinet presentation information
     * PUT /api/cabinet/presentation
     *
     * @param Request $request Request object
     * @return Response
     */
    public function updatePresentation(Request $request)
    {
        // Check authentication
        if (!$this->isAuthenticated($request)) {
            return \Core\ApiResponse::makeUnauthorized('Authentication required');
        }
        
        // Get request body
        $body = $request->body();
        
        if (!$body) {
            return \Core\ApiResponse::makeError('Invalid request body', ['body' => 'Request body is required'], 400);
        }
        
        // Validate presentation data
        $validator = new \Validators\CabinetValidator();
        $validationResult = $validator->validatePresentation($body);
        
        if (!$validationResult['valid']) {
            return \Core\ApiResponse::makeValidationError($validationResult['errors'], 'Validation failed');
        }
        
        // Update presentation information
        $updated = $this->cabinetModel->updatePresentation($body);
        
        if (!$updated) {
            return \Core\ApiResponse::makeServerError('Failed to update presentation information');
        }
        
        // Get the updated cabinet information
        $cabinet = $this->cabinetModel->getAllInformation();
        
        // Return API response
        return \Core\ApiResponse::makeSuccess($cabinet, 'Presentation information updated successfully');
    }
    
    /**
     * Update cabinet social media information
     * PUT /api/cabinet/social
     *
     * @param Request $request Request object
     * @return Response
     */
    public function updateSocial(Request $request)
    {
        // Check authentication
        if (!$this->isAuthenticated($request)) {
            return \Core\ApiResponse::makeUnauthorized('Authentication required');
        }
        
        // Get request body
        $body = $request->body();
        
        if (!$body) {
            return \Core\ApiResponse::makeError('Invalid request body', ['body' => 'Request body is required'], 400);
        }
        
        // Validate social media data
        $validator = new \Validators\CabinetValidator();
        $validationResult = $validator->validateSocial($body);
        
        if (!$validationResult['valid']) {
            return \Core\ApiResponse::makeValidationError($validationResult['errors'], 'Validation failed');
        }
        
        // Update social media information
        $updated = $this->cabinetModel->updateSocial($body);
        
        if (!$updated) {
            return \Core\ApiResponse::makeServerError('Failed to update social media information');
        }
        
        // Get the updated cabinet information
        $cabinet = $this->cabinetModel->getAllInformation();
        
        // Return API response
        return \Core\ApiResponse::makeSuccess($cabinet, 'Social media information updated successfully');
    }
}