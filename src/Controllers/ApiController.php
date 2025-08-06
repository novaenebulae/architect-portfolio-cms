<?php
namespace Controllers;

use Core\Controller;
use Core\Request;
use Core\Response;
use Models\Item;
use Models\Layout;
use Models\User;

/**
 * API Controller
 * 
 * Handles REST API requests
 */
class ApiController extends Controller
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
     * User model
     *
     * @var User
     */
    protected $userModel;
    
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();
        
        // Initialize models
        $this->itemModel = $this->model('Item');
        $this->layoutModel = $this->model('Layout');
        $this->userModel = $this->model('User');
        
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
     * Get all projects
     *
     * @param Request $request Request object
     * @return Response
     */
    public function getProjects(Request $request)
    {
        // Check authentication for protected endpoints
        if (isset($this->currentRoute['middleware']) && in_array('auth', $this->currentRoute['middleware'])) {
            if (!$this->isAuthenticated($request)) {
                return $this->json([
                    'status' => 'error',
                    'message' => 'Unauthorized'
                ], 401);
            }
        }
        
        // Get query parameters
        $limit = (int) $request->query('limit', 10);
        $offset = (int) $request->query('offset', 0);
        $orderBy = $request->query('orderBy', 'created_at DESC');
        
        // Get projects
        $projects = $this->itemModel->getProjects($orderBy, $limit, $offset);
        
        // Get total count
        $total = $this->itemModel->count('itemtype = ?', ['project']);
        
        // Return JSON response
        return $this->json([
            'status' => 'success',
            'data' => [
                'projects' => $projects,
                'total' => $total,
                'limit' => $limit,
                'offset' => $offset
            ]
        ]);
    }
    
    /**
     * Get a single project
     *
     * @param Request $request Request object
     * @return Response
     */
    public function getProject(Request $request)
    {
        // Check authentication for protected endpoints
        if (isset($this->currentRoute['middleware']) && in_array('auth', $this->currentRoute['middleware'])) {
            if (!$this->isAuthenticated($request)) {
                return $this->json([
                    'status' => 'error',
                    'message' => 'Unauthorized'
                ], 401);
            }
        }
        
        // Get project ID from route parameter
        $id = $request->getRouteParam('id');
        
        if (!$id) {
            return $this->json([
                'status' => 'error',
                'message' => 'Project ID is required'
            ], 400);
        }
        
        // Get project
        $project = $this->itemModel->getProject($id);
        
        if (!$project) {
            return $this->json([
                'status' => 'error',
                'message' => 'Project not found'
            ], 404);
        }
        
        // Parse metadata if present
        if (isset($project['metadata']) && !empty($project['metadata'])) {
            $project = $this->itemModel->parseMetadata($project);
        }
        
        // Return JSON response
        return $this->json([
            'status' => 'success',
            'data' => $project
        ]);
    }
    
    /**
     * Create a project
     *
     * @param Request $request Request object
     * @return Response
     */
    public function createProject(Request $request)
    {
        // Check authentication
        if (!$this->isAuthenticated($request)) {
            return $this->json([
                'status' => 'error',
                'message' => 'Unauthorized'
            ], 401);
        }
        
        // Get request body
        $body = $request->body();
        
        if (!$body) {
            return $this->json([
                'status' => 'error',
                'message' => 'Invalid request body'
            ], 400);
        }
        
        // Validate required fields
        if (!isset($body['title']) || empty($body['title'])) {
            return $this->json([
                'status' => 'error',
                'message' => 'Title is required'
            ], 400);
        }
        
        // Create project
        $projectId = $this->itemModel->createProject($body);
        
        if (!$projectId) {
            return $this->json([
                'status' => 'error',
                'message' => 'Failed to create project'
            ], 500);
        }
        
        // Add to layout
        $this->layoutModel->addToLayout($projectId, 'project');
        
        // Get the created project
        $project = $this->itemModel->getProject($projectId);
        
        // Return JSON response
        return $this->json([
            'status' => 'success',
            'message' => 'Project created successfully',
            'data' => $project
        ], 201);
    }
    
    /**
     * Update a project
     *
     * @param Request $request Request object
     * @return Response
     */
    public function updateProject(Request $request)
    {
        // Check authentication
        if (!$this->isAuthenticated($request)) {
            return $this->json([
                'status' => 'error',
                'message' => 'Unauthorized'
            ], 401);
        }
        
        // Get project ID from route parameter
        $id = $request->getRouteParam('id');
        
        if (!$id) {
            return $this->json([
                'status' => 'error',
                'message' => 'Project ID is required'
            ], 400);
        }
        
        // Get project
        $project = $this->itemModel->getProject($id);
        
        if (!$project) {
            return $this->json([
                'status' => 'error',
                'message' => 'Project not found'
            ], 404);
        }
        
        // Get request body
        $body = $request->body();
        
        if (!$body) {
            return $this->json([
                'status' => 'error',
                'message' => 'Invalid request body'
            ], 400);
        }
        
        // Validate required fields
        if (isset($body['title']) && empty($body['title'])) {
            return $this->json([
                'status' => 'error',
                'message' => 'Title cannot be empty'
            ], 400);
        }
        
        // Update project
        $updated = $this->itemModel->updateProject($id, $body);
        
        if (!$updated) {
            return $this->json([
                'status' => 'error',
                'message' => 'Failed to update project'
            ], 500);
        }
        
        // Get the updated project
        $project = $this->itemModel->getProject($id);
        
        // Return JSON response
        return $this->json([
            'status' => 'success',
            'message' => 'Project updated successfully',
            'data' => $project
        ]);
    }
    
    /**
     * Delete a project
     *
     * @param Request $request Request object
     * @return Response
     */
    public function deleteProject(Request $request)
    {
        // Check authentication
        if (!$this->isAuthenticated($request)) {
            return $this->json([
                'status' => 'error',
                'message' => 'Unauthorized'
            ], 401);
        }
        
        // Get project ID from route parameter
        $id = $request->getRouteParam('id');
        
        if (!$id) {
            return $this->json([
                'status' => 'error',
                'message' => 'Project ID is required'
            ], 400);
        }
        
        // Get project
        $project = $this->itemModel->getProject($id);
        
        if (!$project) {
            return $this->json([
                'status' => 'error',
                'message' => 'Project not found'
            ], 404);
        }
        
        // Remove from layout
        $layoutItems = $this->layoutModel->getLayoutForItem($id);
        foreach ($layoutItems as $layoutItem) {
            $this->layoutModel->removeFromLayout($layoutItem['id']);
        }
        
        // Delete project
        $deleted = $this->itemModel->deleteProject($id);
        
        if (!$deleted) {
            return $this->json([
                'status' => 'error',
                'message' => 'Failed to delete project'
            ], 500);
        }
        
        // Return JSON response
        return $this->json([
            'status' => 'success',
            'message' => 'Project deleted successfully'
        ]);
    }
    
    /**
     * Get layout
     *
     * @param Request $request Request object
     * @return Response
     */
    public function getLayout(Request $request)
    {
        // Check authentication for protected endpoints
        if (isset($this->currentRoute['middleware']) && in_array('auth', $this->currentRoute['middleware'])) {
            if (!$this->isAuthenticated($request)) {
                return $this->json([
                    'status' => 'error',
                    'message' => 'Unauthorized'
                ], 401);
            }
        }
        
        // Get parent item ID from query parameter
        $parentItemId = (int) $request->query('parentItemId', 0);
        
        // Get layout with content
        $layout = $this->layoutModel->getLayoutWithContent($parentItemId);
        
        // Return JSON response
        return $this->json([
            'status' => 'success',
            'data' => $layout
        ]);
    }
    
    /**
     * Update layout
     *
     * @param Request $request Request object
     * @return Response
     */
    public function updateLayout(Request $request)
    {
        // Check authentication
        if (!$this->isAuthenticated($request)) {
            return $this->json([
                'status' => 'error',
                'message' => 'Unauthorized'
            ], 401);
        }
        
        // Get request body
        $body = $request->body();
        
        if (!$body || !isset($body['layout']) || !is_array($body['layout'])) {
            return $this->json([
                'status' => 'error',
                'message' => 'Invalid request body'
            ], 400);
        }
        
        // Get parent item ID from query parameter
        $parentItemId = (int) $request->query('parentItemId', 0);
        
        // Reorder items
        $reordered = $this->layoutModel->reorderItems($parentItemId, $body['layout']);
        
        if (!$reordered) {
            return $this->json([
                'status' => 'error',
                'message' => 'Failed to update layout'
            ], 500);
        }
        
        // Get the updated layout
        $layout = $this->layoutModel->getLayoutWithContent($parentItemId);
        
        // Return JSON response
        return $this->json([
            'status' => 'success',
            'message' => 'Layout updated successfully',
            'data' => $layout
        ]);
    }
}