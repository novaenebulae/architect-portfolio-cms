<?php
namespace Controllers\Api;

use Core\Controller;
use Core\Request;
use Core\Response;
use Core\ApiResponse;
use Models\Layout;
use Models\Item;

/**
 * Layout API Controller
 *
 * Handles REST API endpoints for layout management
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
    }

    /**
     * GET /api/layout?page=home or /api/layout?page=project&id=42
     * Get layout entries for a specific page
     *
     * @param Request $request
     * @return Response
     */
    public function index(Request $request)
    {
        try {
            $page = $request->get('page');
            
            if (!$page) {
                return ApiResponse::error('Page parameter is required', 400);
            }

            $parentId = 0; // Default for homepage
            
            if ($page === 'project') {
                $projectId = $request->get('id');
                if (!$projectId) {
                    return ApiResponse::error('Project ID is required when page=project', 400);
                }
                $parentId = (int)$projectId;
            }

            $layoutItems = $this->layoutModel->getForPage($parentId);
            
            return ApiResponse::success($layoutItems);
            
        } catch (\Exception $e) {
            error_log("Layout API index error: " . $e->getMessage());
            return ApiResponse::error('Internal server error', 500);
        }
    }

    /**
     * POST /api/layout
     * Add a new layout entry
     *
     * @param Request $request
     * @return Response
     */
    public function store(Request $request)
    {
        try {
            $data = $request->body();
            
            if (!$data) {
                return ApiResponse::error('Invalid JSON data', 400);
            }

            // Validate required fields
            if (!isset($data['parentitemid']) || !isset($data['itemtype']) || !isset($data['itemid'])) {
                return ApiResponse::error('parentitemid, itemtype, and itemid are required', 400);
            }

            $parentId = (int)$data['parentitemid'];
            $itemType = $data['itemtype'];
            $itemId = (int)$data['itemid'];

            // Validate itemtype
            if (!in_array($itemType, ['project', 'text', 'image'])) {
                return ApiResponse::error('Invalid itemtype. Must be project, text, or image', 400);
            }

            // Check if item exists based on type
            if ($itemType === 'image') {
                // For image items, check in the image table
                $imageModel = $this->model('Image');
                $item = $imageModel->find($itemId);
                if (!$item) {
                    return ApiResponse::error('Image not found', 404);
                }
            } else {
                // For project and text items, check in the item table
                $item = $this->itemModel->find($itemId);
                if (!$item) {
                    return ApiResponse::error('Item not found', 404);
                }
            }

            // Check if item is already in layout
            if ($this->layoutModel->itemExistsInLayout($parentId, $itemId, $itemType)) {
                return ApiResponse::error('Item already exists in this layout', 409);
            }

            $layoutId = $this->layoutModel->add($parentId, $itemType, $itemId);
            
            if ($layoutId) {
                // Get the created layout entry with item details
                $layoutEntry = $this->layoutModel->getForPage($parentId);
                $createdEntry = array_filter($layoutEntry, function($entry) use ($layoutId) {
                    return $entry['id'] == $layoutId;
                });
                
                return ApiResponse::success(array_values($createdEntry)[0] ?? [], 201);
            } else {
                return ApiResponse::error('Failed to create layout entry', 500);
            }
            
        } catch (\Exception $e) {
            error_log("Layout API store error: " . $e->getMessage());
            return ApiResponse::error('Internal server error', 500);
        }
    }

    /**
     * PUT /api/layout/{id}
     * Update layout entry (sort order or content)
     *
     * @param Request $request
     * @param int $id Layout ID
     * @return Response
     */
    public function update(Request $request, $id)
    {
        try {
            $data = $request->body();
            
            if (!$data) {
                return ApiResponse::error('Invalid JSON data', 400);
            }

            $layoutId = (int)$id;
            
            // Check if layout entry exists
            $layoutEntry = $this->layoutModel->find($layoutId);
            if (!$layoutEntry) {
                return ApiResponse::error('Layout entry not found', 404);
            }

            // Handle sort order update
            if (isset($data['sortorder'])) {
                $sortOrder = (int)$data['sortorder'];
                $result = $this->layoutModel->updateSortOrder($layoutId, $sortOrder);
                
                if ($result) {
                    return ApiResponse::success(['message' => 'Sort order updated successfully']);
                } else {
                    return ApiResponse::error('Failed to update sort order', 500);
                }
            }

            // Handle content update (for text items)
            if (isset($data['content']) && $layoutEntry['itemtype'] === 'text') {
                $itemId = $layoutEntry['itemid'];
                $content = $data['content'];
                
                // Validate content length
                $contentLength = strlen($content);
                if ($contentLength < 3) {
                    return ApiResponse::error('Content must be at least 3 characters long', 400);
                }
                if ($contentLength > 10000) {
                    return ApiResponse::error('Content must not exceed 10000 characters', 400);
                }

                $updateData = ['content' => $content];
                if (isset($data['title'])) {
                    $updateData['title'] = $data['title'];
                }

                $result = $this->itemModel->update($itemId, $updateData);
                
                if ($result) {
                    return ApiResponse::success(['message' => 'Content updated successfully']);
                } else {
                    return ApiResponse::error('Failed to update content', 500);
                }
            }

            return ApiResponse::error('No valid update data provided', 400);
            
        } catch (\Exception $e) {
            error_log("Layout API update error: " . $e->getMessage());
            return ApiResponse::error('Internal server error', 500);
        }
    }

    /**
     * POST /api/layout/reorder
     * Reorder layout entries
     *
     * @param Request $request
     * @return Response
     */
    public function reorder(Request $request)
    {
        try {
            $data = $request->body();
            
            if (!$data) {
                return ApiResponse::error('Invalid JSON data', 400);
            }

            if (!isset($data['parentitemid']) || !isset($data['orderedIds'])) {
                return ApiResponse::error('parentitemid and orderedIds are required', 400);
            }

            $parentId = (int)$data['parentitemid'];
            $orderedIds = $data['orderedIds'];

            if (!is_array($orderedIds)) {
                return ApiResponse::error('orderedIds must be an array', 400);
            }

            $result = $this->layoutModel->reorder($parentId, $orderedIds);
            
            if ($result) {
                return ApiResponse::success(['message' => 'Layout reordered successfully']);
            } else {
                return ApiResponse::error('Failed to reorder layout', 500);
            }
            
        } catch (\Exception $e) {
            error_log("Layout API reorder error: " . $e->getMessage());
            return ApiResponse::error('Internal server error', 500);
        }
    }

    /**
     * DELETE /api/layout/{id}
     * Delete a layout entry
     *
     * @param Request $request
     * @param int $id Layout ID
     * @return Response
     */
    public function delete(Request $request, $id)
    {
        try {
            $layoutId = (int)$id;
            
            // Check if layout entry exists
            $layoutEntry = $this->layoutModel->find($layoutId);
            if (!$layoutEntry) {
                return ApiResponse::error('Layout entry not found', 404);
            }

            $result = $this->layoutModel->deleteLayoutEntry($layoutId);
            
            if ($result) {
                return ApiResponse::success(null, 204);
            } else {
                return ApiResponse::error('Failed to delete layout entry', 500);
            }
            
        } catch (\Exception $e) {
            error_log("Layout API delete error: " . $e->getMessage());
            return ApiResponse::error('Internal server error', 500);
        }
    }
}