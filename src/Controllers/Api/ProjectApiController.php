<?php
namespace Controllers\Api;

use Core\Controller;
use Core\Request;
use Core\Response;
use Models\Item;
use Models\Layout;

/**
 * Project API Controller
 * 
 * Handles REST API requests for architectural projects
 */
class ProjectApiController extends Controller
{
    /**
     * Item model
     *
     * @var Item
     */
    protected $itemModel;
    
    /**
     * Layout model
     *
     * @var Layout
     */
    protected $layoutModel;
    
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();
        
        // Initialize models
        $this->itemModel = $this->model('Item');
        $this->layoutModel = $this->model('Layout');
        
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
            $userModel = $this->model('User');
            $user = $userModel->verifyToken($token);
            
            if ($user) {
                return true;
            }
        }
        
        // Check for token in query string
        $token = $request->query('token');
        
        if ($token) {
            $userModel = $this->model('User');
            $user = $userModel->verifyToken($token);
            
            if ($user) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * List all projects with filtering and pagination
     * GET /api/projects
     *
     * @param Request $request Request object
     * @return Response
     */
    public function index(Request $request)
    {
        // Check authentication for protected endpoints
        if (isset($this->currentRoute['middleware']) && in_array('auth', $this->currentRoute['middleware'])) {
            if (!$this->isAuthenticated($request)) {
                return \Core\ApiResponse::makeUnauthorized('Authentication required');
            }
        }
        
        // Get query parameters for filtering and pagination
        $limit = (int) $request->query('limit', 10);
        $offset = (int) $request->query('offset', 0);
        $orderBy = $request->query('sort', 'created_at DESC');
        $itemType = $request->query('itemtype');
        $search = $request->query('search');
        
        // Build query based on filters
        $projects = [];
        $total = 0;
        
        if ($search) {
            // Search in title, subtitle, content
            $projects = $this->itemModel->search($search, $itemType ?: 'project');
            $total = count($projects);
            
            // Apply pagination manually
            $projects = array_slice($projects, $offset, $limit);
        } else if ($itemType) {
            // Filter by item type
            $projects = $this->itemModel->findByType($itemType, $orderBy, $limit, $offset);
            $total = $this->itemModel->count('itemtype = ?', [$itemType]);
        } else {
            // Get all projects with pagination
            $projects = $this->itemModel->getProjects($orderBy, $limit, $offset);
            $total = $this->itemModel->count('itemtype = ?', ['project']);
        }
        
        // Parse metadata for each project
        foreach ($projects as &$project) {
            $project = $this->itemModel->parseMetadata($project);
        }
        
        // Create API response with pagination and filters
        $response = \Core\ApiResponse::makeSuccess($projects);
        $response->addPagination($total, $limit, $offset);
        $response->addFilters([
            'itemtype' => $itemType,
            'search' => $search,
            'sort' => $orderBy
        ]);
        
        return $response;
    }
    
    /**
     * Get a single project
     * GET /api/projects/{id}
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
        
        // Get project ID from route parameter
        $id = $request->getRouteParam('id');
        
        if (!$id) {
            return \Core\ApiResponse::makeError('Project ID is required', ['id' => 'Project ID is required'], 400);
        }
        
        // Get project
        $project = $this->itemModel->getProject($id);
        
        if (!$project) {
            return \Core\ApiResponse::makeNotFound('Project not found');
        }
        
        // Parse metadata if present
        $project = $this->itemModel->parseMetadata($project);
        
        // Get layout entries for this project
        $layoutEntries = $this->itemModel->getLayoutEntries($id);
        
        // Return API response
        return \Core\ApiResponse::makeSuccess(array_merge($project, ['layout_entries' => $layoutEntries]));
    }
    
    /**
     * Create a new project
     * POST /api/projects
     *
     * @param Request $request Request object
     * @return Response
     */
    public function store(Request $request)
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
        
        // Validate project data
        $validator = new \Validators\ProjectValidator();
        $validationResult = $validator->validateCreate($body);
        
        if (!$validationResult['valid']) {
            return \Core\ApiResponse::makeValidationError($validationResult['errors'], 'Validation failed');
        }
        
        // Process metadata if present
        if (isset($body['metadata']) && is_array($body['metadata'])) {
            $body['metadata'] = json_encode($body['metadata']);
        }
        
        // Sanitize content if present
        if (isset($body['content'])) {
            $body['content'] = $validator->sanitizeContent($body['content']);
        }
        
        // Create project
        $projectId = $this->itemModel->createProject($body);
        
        if (!$projectId) {
            return \Core\ApiResponse::makeServerError('Failed to create project');
        }
        
        // Add to layout if specified
        if (isset($body['add_to_layout']) && $body['add_to_layout']) {
            $parentId = isset($body['parent_item_id']) ? (int)$body['parent_item_id'] : 0;
            $sortOrder = isset($body['sort_order']) ? (int)$body['sort_order'] : null;
            $this->layoutModel->addToLayout($projectId, 'project', $parentId, $sortOrder);
        }
        
        // Get the created project
        $project = $this->itemModel->getProject($projectId);
        $project = $this->itemModel->parseMetadata($project);
        
        // Return API response
        return \Core\ApiResponse::makeCreated($project, 'Project created successfully');
    }
    
    /**
     * Update an existing project
     * PUT /api/projects/{id}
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
        
        // Get project ID from route parameter
        $id = $request->getRouteParam('id');
        
        if (!$id) {
            return \Core\ApiResponse::makeError('Project ID is required', ['id' => 'Project ID is required'], 400);
        }
        
        // Get project
        $project = $this->itemModel->getProject($id);
        
        if (!$project) {
            return \Core\ApiResponse::makeNotFound('Project not found');
        }
        
        // Get request body
        $body = $request->body();
        
        if (!$body) {
            return \Core\ApiResponse::makeError('Invalid request body', ['body' => 'Request body is required'], 400);
        }
        
        // Validate project data
        $validator = new \Validators\ProjectValidator();
        $validationResult = $validator->validateUpdate($body, $id);
        
        if (!$validationResult['valid']) {
            return \Core\ApiResponse::makeValidationError($validationResult['errors'], 'Validation failed');
        }
        
        // Process metadata if present
        if (isset($body['metadata']) && is_array($body['metadata'])) {
            $body['metadata'] = json_encode($body['metadata']);
        }
        
        // Sanitize content if present
        if (isset($body['content'])) {
            $body['content'] = $validator->sanitizeContent($body['content']);
        }
        
        // Update project
        $updated = $this->itemModel->updateProject($id, $body);
        
        if (!$updated) {
            return \Core\ApiResponse::makeServerError('Failed to update project');
        }
        
        // Update layout if specified
        if (isset($body['update_layout']) && $body['update_layout']) {
            if (isset($body['sort_order'])) {
                $this->itemModel->updateSortOrder($id, (int)$body['sort_order']);
            }
        }
        
        // Get the updated project
        $project = $this->itemModel->getProject($id);
        $project = $this->itemModel->parseMetadata($project);
        
        // Return API response
        return \Core\ApiResponse::makeSuccess($project, 'Project updated successfully');
    }
    
    /**
     * Delete a project
     * DELETE /api/projects/{id}
     *
     * @param Request $request Request object
     * @return Response
     */
    public function destroy(Request $request)
    {
        // Check authentication
        if (!$this->isAuthenticated($request)) {
            return \Core\ApiResponse::makeUnauthorized('Authentication required');
        }
        
        // Get project ID from route parameter
        $id = $request->getRouteParam('id');
        
        if (!$id) {
            return \Core\ApiResponse::makeError('Project ID is required', ['id' => 'Project ID is required'], 400);
        }
        
        // Get project
        $project = $this->itemModel->getProject($id);
        
        if (!$project) {
            return \Core\ApiResponse::makeNotFound('Project not found');
        }
        
        // Remove from layout
        $layoutItems = $this->layoutModel->getLayoutForItem($id);
        foreach ($layoutItems as $layoutItem) {
            $this->layoutModel->removeFromLayout($layoutItem['id']);
        }
        
        // Delete project
        $deleted = $this->itemModel->deleteProject($id);
        
        if (!$deleted) {
            return \Core\ApiResponse::makeServerError('Failed to delete project');
        }
        
        // Return API response
        return \Core\ApiResponse::makeNoContent();
    }
    
    /**
     * Duplicate a project
     * POST /api/projects/{id}/duplicate
     *
     * @param Request $request Request object
     * @return Response
     */
    public function duplicate(Request $request)
    {
        // Check authentication
        if (!$this->isAuthenticated($request)) {
            return \Core\ApiResponse::makeUnauthorized('Authentication required');
        }
        
        // Get project ID from route parameter
        $id = $request->getRouteParam('id');
        
        if (!$id) {
            return \Core\ApiResponse::makeError('Project ID is required', ['id' => 'Project ID is required'], 400);
        }
        
        // Get project
        $project = $this->itemModel->getProject($id);
        
        if (!$project) {
            return \Core\ApiResponse::makeNotFound('Project not found');
        }
        
        // Duplicate project
        $newProjectId = $this->itemModel->duplicate($id);
        
        if (!$newProjectId) {
            return \Core\ApiResponse::makeServerError('Failed to duplicate project');
        }
        
        // Get the duplicated project
        $newProject = $this->itemModel->getProject($newProjectId);
        $newProject = $this->itemModel->parseMetadata($newProject);
        
        // Return API response
        return \Core\ApiResponse::makeCreated($newProject, 'Project duplicated successfully');
    }
}