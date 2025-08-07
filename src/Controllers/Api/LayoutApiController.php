<?php
namespace Controllers\Api;

use Core\Controller;
use Core\Request;
use Core\Response;
use Models\Layout;
use Models\Item;

/**
 * Layout API Controller
 * 
 * Handles REST API requests for layout elements (tiles)
 */
class LayoutApiController extends Controller
{
    /**
     * Layout model
     *
     * @var Layout
     */
    protected $layoutModel;
    
    /**
     * Item model
     *
     * @var Item
     */
    protected $itemModel;
    
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();
        
        // Initialize models
        $this->layoutModel = $this->model('Layout');
        $this->itemModel = $this->model('Item');
        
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
     * Get layout structure with hierarchy
     * GET /api/layout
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
        
        // Get parent item ID from query parameter
        $parentItemId = (int) $request->query('parentItemId', 0);
        
        // Get layout with hierarchy
        $layout = $this->layoutModel->getHierarchy($parentItemId);
        
        // Create API response with metadata
        $response = \Core\ApiResponse::makeSuccess($layout);
        $response->setMeta([
            'parentItemId' => $parentItemId
        ]);
        
        return $response;
    }
    
    /**
     * Get a single layout element
     * GET /api/layout/{id}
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
        
        // Get layout ID from route parameter
        $id = $request->getRouteParam('id');
        
        if (!$id) {
            return \Core\ApiResponse::makeError('Layout ID is required', ['id' => 'Layout ID is required'], 400);
        }
        
        // Get layout element
        $layoutItem = $this->layoutModel->find($id);
        
        if (!$layoutItem) {
            return \Core\ApiResponse::makeNotFound('Layout element not found');
        }
        
        // Get associated content if it's a project
        if ($layoutItem['itemtype'] === 'project' && $layoutItem['itemid']) {
            $project = $this->itemModel->getProject($layoutItem['itemid']);
            if ($project) {
                $layoutItem['content'] = $project;
            }
        }
        
        // Get children if any
        $children = $this->layoutModel->getChildrenOf($layoutItem['id']);
        if (!empty($children)) {
            $layoutItem['children'] = $children;
        }
        
        // Return API response
        return \Core\ApiResponse::makeSuccess($layoutItem);
    }
    
    /**
     * Create a new layout element
     * POST /api/layout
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
        
        // Validate layout data
        $validator = new \Validators\LayoutValidator();
        $validationResult = $validator->validateCreate($body);
        
        if (!$validationResult['valid']) {
            return \Core\ApiResponse::makeValidationError($validationResult['errors'], 'Validation failed');
        }
        
        // Check for circular dependency
        if (isset($body['parentitemid']) && $body['parentitemid'] > 0) {
            $circularCheck = $validator->checkCircularDependency($body['itemid'], $body['parentitemid']);
            if (!$circularCheck['valid']) {
                return \Core\ApiResponse::makeValidationError($circularCheck['errors'], 'Circular dependency detected');
            }
        }
        
        // Set default values
        $parentItemId = isset($body['parentitemid']) ? (int)$body['parentitemid'] : 0;
        $sortOrder = isset($body['sortorder']) ? (int)$body['sortorder'] : null;
        $itemType = $body['itemtype'];
        $itemId = isset($body['itemid']) ? (int)$body['itemid'] : 0;
        
        // Add to layout
        $layoutId = $this->layoutModel->addToLayout($itemId, $itemType, $parentItemId, $sortOrder);
        
        if (!$layoutId) {
            return \Core\ApiResponse::makeServerError('Failed to create layout element');
        }
        
        // Get the created layout element
        $layoutItem = $this->layoutModel->find($layoutId);
        
        // Return API response
        return \Core\ApiResponse::makeCreated($layoutItem, 'Layout element created successfully');
    }
    
    /**
     * Update a layout element
     * PUT /api/layout/{id}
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
        
        // Get layout ID from route parameter
        $id = $request->getRouteParam('id');
        
        if (!$id) {
            return \Core\ApiResponse::makeError('Layout ID is required', ['id' => 'Layout ID is required'], 400);
        }
        
        // Get layout element
        $layoutItem = $this->layoutModel->find($id);
        
        if (!$layoutItem) {
            return \Core\ApiResponse::makeNotFound('Layout element not found');
        }
        
        // Get request body
        $body = $request->body();
        
        if (!$body) {
            return \Core\ApiResponse::makeError('Invalid request body', ['body' => 'Request body is required'], 400);
        }
        
        // Validate layout data
        $validator = new \Validators\LayoutValidator();
        $validationResult = $validator->validateUpdate($body, $id);
        
        if (!$validationResult['valid']) {
            return \Core\ApiResponse::makeValidationError($validationResult['errors'], 'Validation failed');
        }
        
        // Check for circular dependency if parent is being changed
        if (isset($body['parentitemid']) && $body['parentitemid'] != $layoutItem['parentitemid']) {
            $circularCheck = $validator->checkCircularDependency($id, $body['parentitemid']);
            if (!$circularCheck['valid']) {
                return \Core\ApiResponse::makeValidationError($circularCheck['errors'], 'Circular dependency detected');
            }
        }
        
        // Prepare update data
        $updateData = [];
        
        if (isset($body['parentitemid'])) {
            $updateData['parentitemid'] = (int)$body['parentitemid'];
        }
        
        if (isset($body['sortorder'])) {
            $updateData['sortorder'] = (int)$body['sortorder'];
        }
        
        if (isset($body['itemtype'])) {
            $updateData['itemtype'] = $body['itemtype'];
        }
        
        if (isset($body['itemid'])) {
            $updateData['itemid'] = (int)$body['itemid'];
        }
        
        // Update layout element
        $updated = $this->layoutModel->update($id, $updateData);
        
        if (!$updated) {
            return \Core\ApiResponse::makeServerError('Failed to update layout element');
        }
        
        // Get the updated layout element
        $layoutItem = $this->layoutModel->find($id);
        
        // Return API response
        return \Core\ApiResponse::makeSuccess($layoutItem, 'Layout element updated successfully');
    }
    
    /**
     * Delete a layout element
     * DELETE /api/layout/{id}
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
        
        // Get layout ID from route parameter
        $id = $request->getRouteParam('id');
        
        if (!$id) {
            return \Core\ApiResponse::makeError('Layout ID is required', ['id' => 'Layout ID is required'], 400);
        }
        
        // Get layout element
        $layoutItem = $this->layoutModel->find($id);
        
        if (!$layoutItem) {
            return \Core\ApiResponse::makeNotFound('Layout element not found');
        }
        
        // Check if it has children
        $children = $this->layoutModel->getChildrenOf($id);
        
        if (!empty($children)) {
            // Handle orphaned children (move them to parent's parent or to root)
            $newParentId = $layoutItem['parentitemid'];
            foreach ($children as $child) {
                $this->layoutModel->update($child['id'], [
                    'parentitemid' => $newParentId
                ]);
            }
        }
        
        // Delete layout element
        $deleted = $this->layoutModel->removeFromLayout($id);
        
        if (!$deleted) {
            return \Core\ApiResponse::makeServerError('Failed to delete layout element');
        }
        
        // Return API response
        return \Core\ApiResponse::makeNoContent();
    }
    
    /**
     * Reorder layout elements
     * POST /api/layout/reorder
     *
     * @param Request $request Request object
     * @return Response
     */
    public function reorder(Request $request)
    {
        // Check authentication
        if (!$this->isAuthenticated($request)) {
            return \Core\ApiResponse::makeUnauthorized('Authentication required');
        }
        
        // Get request body
        $body = $request->body();
        
        if (!$body || !isset($body['items']) || !is_array($body['items'])) {
            return \Core\ApiResponse::makeError('Invalid request body', ['items' => 'Items array is required'], 400);
        }
        
        // Get parent item ID from query parameter or body
        $parentItemId = isset($body['parentItemId']) 
            ? (int)$body['parentItemId'] 
            : (int)$request->query('parentItemId', 0);
        
        // Validate reorder data
        $validator = new \Validators\LayoutValidator();
        $validationResult = $validator->validateReorder($body['items'], $parentItemId);
        
        if (!$validationResult['valid']) {
            return \Core\ApiResponse::makeValidationError($validationResult['errors'], 'Validation failed');
        }
        
        // Reorder items
        $reordered = $this->layoutModel->reorderItems($parentItemId, $body['items']);
        
        if (!$reordered) {
            return \Core\ApiResponse::makeServerError('Failed to reorder layout elements');
        }
        
        // Get the updated layout
        $layout = $this->layoutModel->getHierarchy($parentItemId);
        
        // Return API response
        return \Core\ApiResponse::makeSuccess($layout, 'Layout elements reordered successfully');
    }
}