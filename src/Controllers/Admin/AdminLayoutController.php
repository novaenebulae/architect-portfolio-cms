<?php

namespace Controllers\Admin;

use Core\Controller;
use Core\Request;
use Core\Response;
use Core\View;
use Models\Layout;
use Models\Item;

/**
 * Admin Layout Controller
 *
 * Handles layout management in the admin interface
 */
class AdminLayoutController extends Controller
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
     * View
     *
     * @var View
     */
    protected $view;

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Initialize models
        $this->layoutModel = $this->model('Layout');
        $this->itemModel = $this->model('Item');

        // Initialize view
        $this->view = new View();

        // Check authentication for all admin routes
        $this->checkAuth();
    }

    /**
     * Check if user is authenticated
     *
     * @return void
     */
    protected function checkAuth()
    {
        // Get token from session
        $token = $this->session('auth_token');

        if (!$token) {
            // Redirect to login page
            $this->flash('error', 'Please log in to access the admin area');
            header('Location: /auth/login');
            exit;
        }

        // Verify token with User model
        $userModel = $this->model('User');
        $user = $userModel->verifyToken($token);

        if (!$user) {
            // Redirect to login page
            $this->flash('error', 'Your session has expired. Please log in again');
            header('Location: /auth/login');
            exit;
        }

        // Set user data in view
        $this->view->set('user', $user);
    }

    /**
     * Display layout management page
     *
     * @param Request $request Request object
     * @return Response
     */
    public function index(Request $request)
    {
        // Get page parameter (home or project)
        $page = $request->query('page', 'home');
        $projectId = $request->query('id', 0);

        $parentId = 0; // Default for homepage
        $pageTitle = 'Home Page Layout';

        if ($page === 'project' && $projectId) {
            $parentId = (int)$projectId;
            $project = $this->itemModel->getProject($parentId);

            if (!$project) {
                $this->flash('error', 'Project not found');
                return $this->redirect('/admin/layout');
            }

            $pageTitle = 'Layout for: ' . $project['title'];
        }

        // Get layout entries for the page
        $layoutItems = $this->layoutModel->getForPage($parentId);

// Add image count for project tiles
        $imageModel = $this->model('Image');
        foreach ($layoutItems as &$item) {
            if ($item['itemtype'] !== 'text' && $item['itemid']) {
                $item['image_count'] = $imageModel->getImageCount($item['itemid']);
            }
        }


        // For project layouts, automatically ensure all project images are added as individual tiles
        if ($page === 'project' && $parentId > 0) {
            $this->ensureProjectImagesInLayout($parentId);
            // Refresh layout items after potential additions
            $layoutItems = $this->layoutModel->getForPage($parentId);
        }

        // Get all projects for navigation
        $projects = $this->itemModel->getProjects('title ASC');

        // Set view data
        $this->view->set('active_menu', 'layout');
        $this->view->set('pageTitle', $pageTitle);
        $this->view->set('currentPage', $page);
        $this->view->set('currentProjectId', $parentId);
        $this->view->set('layoutItems', $layoutItems);
        $this->view->set('projects', $projects);

        return (new Response())->html($this->view->render('admin/layout/index', 'admin'));
    }

    /**
     * Show form to add new text tile
     *
     * @param Request $request Request object
     * @return Response
     */
    public function createText(Request $request)
    {
        $page = $request->query('page', 'home');
        $projectId = $request->query('id', 0);

        $parentId = 0;
        $pageTitle = 'Add Text Tile to Home Page';

        if ($page === 'project' && $projectId) {
            $parentId = (int)$projectId;
            $project = $this->itemModel->getProject($parentId);

            if (!$project) {
                $this->flash('error', 'Project not found');
                return $this->redirect('/admin/layout');
            }

            $pageTitle = 'Add Text Tile to: ' . $project['title'];
        }

        $this->view->set('active_menu', 'layout');
        $this->view->set('pageTitle', $pageTitle);
        $this->view->set('parentId', $parentId);
        $this->view->set('currentPage', $page);
        $this->view->set('currentProjectId', $parentId);

        return (new Response())->html($this->view->render('admin/layout/create-text', 'admin'));
    }

    /**
     * Store new text tile
     *
     * @param Request $request Request object
     * @return Response
     */
    public function storeText(Request $request)
    {
        try {
            $data = $request->body();
            $isAjax = $request->header('Content-Type') === 'application/json' ||
                $request->header('Accept') === 'application/json' ||
                $request->header('X-Requested-With') === 'XMLHttpRequest';

            // Validate required fields
            if (empty($data['title']) || empty($data['content']) || !isset($data['parentitemid'])) {
                $errorMessage = 'Title, content, and parent ID are required';

                if ($isAjax) {
                    return (new Response())->json([
                        'success' => false,
                        'message' => $errorMessage
                    ]);
                }

                $this->flash('error', $errorMessage);
                return $this->redirect('/admin/layout/create-text?' . http_build_query([
                        'page' => $data['page'] ?? 'home',
                        'id' => $data['parentitemid'] ?? 0
                    ]));
            }

            $parentId = (int)$data['parentitemid'];

            // Create the text item
            $textData = [
                'title' => trim($data['title']),
                'content' => trim($data['content']),
                'subtitle' => trim($data['subtitle'] ?? ''),
                'itemtype' => 'text'
            ];

            $textId = $this->itemModel->createText($textData);

            if (!$textId) {
                $errors = $this->itemModel->getErrors();
                $errorMessage = 'Failed to create text item: ' . implode(', ', $errors);

                if ($isAjax) {
                    return (new Response())->json([
                        'success' => false,
                        'message' => $errorMessage
                    ]);
                }

                $this->flash('error', $errorMessage);
                return $this->redirect('/admin/layout/create-text?' . http_build_query([
                        'page' => $data['page'] ?? 'home',
                        'id' => $parentId
                    ]));
            }

            // Add to layout
            $layoutId = $this->layoutModel->add($parentId, 'text', $textId);

            if ($layoutId) {
                $successMessage = 'Text tile added successfully';

                if ($isAjax) {
                    return (new Response())->json([
                        'success' => true,
                        'message' => $successMessage,
                        'textId' => $textId,
                        'layoutId' => $layoutId
                    ]);
                }

                $this->flash('success', $successMessage);
            } else {
                $errorMessage = 'Text item created but failed to add to layout';

                if ($isAjax) {
                    return (new Response())->json([
                        'success' => false,
                        'message' => $errorMessage
                    ]);
                }

                $this->flash('error', $errorMessage);
            }

            // Redirect back to layout management (non-AJAX requests only)
            $redirectParams = ['page' => $data['page'] ?? 'home'];
            if ($parentId > 0) {
                $redirectParams['id'] = $parentId;
            }

            return $this->redirect('/admin/layout?' . http_build_query($redirectParams));

        } catch (\Exception $e) {
            error_log("Admin layout store text error: " . $e->getMessage());
            $errorMessage = 'An error occurred while creating the text tile';

            $isAjax = $request->header('Content-Type') === 'application/json' ||
                $request->header('Accept') === 'application/json' ||
                $request->header('X-Requested-With') === 'XMLHttpRequest';

            if ($isAjax) {
                return (new Response())->json([
                    'success' => false,
                    'message' => $errorMessage
                ]);
            }

            $this->flash('error', $errorMessage);
            return $this->redirect('/admin/layout');
        }
    }

    /**
     * Add existing project to layout
     *
     * @param Request $request Request object
     * @return Response
     */
    public function addProject(Request $request)
    {
        try {
            $data = $request->body();

            if (empty($data['project_id']) || !isset($data['parentitemid'])) {
                $this->flash('error', 'Project ID and parent ID are required');
                return $this->redirect('/admin/layout');
            }

            $parentId = (int)$data['parentitemid'];
            $projectId = (int)$data['project_id'];

            // Check if project exists
            $project = $this->itemModel->getProject($projectId);
            if (!$project) {
                $this->flash('error', 'Project not found');
                return $this->redirect('/admin/layout');
            }

            // Check if project is already in layout
            if ($this->layoutModel->itemExistsInLayout($parentId, $projectId, 'project')) {
                $this->flash('error', 'Project is already in this layout');
                return $this->redirect('/admin/layout');
            }

            $layoutId = $this->layoutModel->add($parentId, 'project', $projectId);

            if ($layoutId) {
                $this->flash('success', 'Project added to layout successfully');
            } else {
                $this->flash('error', 'Failed to add project to layout');
            }

            return $this->redirect('/admin/layout');

        } catch (\Exception $e) {
            error_log("Admin layout add project error: " . $e->getMessage());
            $this->flash('error', 'An error occurred while adding the project');
            return $this->redirect('/admin/layout');
        }
    }

    /**
     * Remove item from layout
     *
     * @param Request $request Request object
     * @param int $id Layout ID
     * @return Response
     */
    public function removeItem(Request $request)
    {
        try {
            // Get layout ID from route parameter
            $id = $request->getRouteParam('id');
            if (!$id) {
                // Fallback to query parameter for backward compatibility
                $id = $request->query('id');
            }

            $layoutId = (int)$id;

            if ($layoutId <= 0) {
                $this->flash('error', 'Invalid layout ID');
                return $this->redirect('/admin/layout');
            }

            // Get layout entry to check if it's a text tile
            $layoutEntry = $this->layoutModel->find($layoutId);
            if (!$layoutEntry) {
                $this->flash('error', 'Layout entry not found');
                return $this->redirect('/admin/layout');
            }

            // If it's a text tile, we should also delete the associated text item
            if ($layoutEntry['itemtype'] === 'text' && $layoutEntry['itemid']) {
                // First delete the layout entry
                $layoutResult = $this->layoutModel->deleteLayoutEntry($layoutId);

                if ($layoutResult) {
                    // Then delete the associated text item
                    $textResult = $this->itemModel->delete($layoutEntry['itemid']);

                    if ($textResult) {
                        $this->flash('success', 'Text tile and content removed successfully');
                    } else {
                        $this->flash('warning', 'Layout entry removed but failed to delete text content');
                    }
                } else {
                    $this->flash('error', 'Failed to remove item from layout');
                }
            } else {
                // For non-text tiles, just remove the layout entry
                $result = $this->layoutModel->deleteLayoutEntry($layoutId);

                if ($result) {
                    $this->flash('success', 'Item removed from layout successfully');
                } else {
                    $this->flash('error', 'Failed to remove item from layout');
                }
            }

            return $this->redirect('/admin/layout');

        } catch (\Exception $e) {
            error_log("Admin layout remove item error: " . $e->getMessage());
            $this->flash('error', 'An error occurred while removing the item');
            return $this->redirect('/admin/layout');
        }
    }

    /**
     * Add project images as individual tiles to layout
     *
     * @param Request $request Request object
     * @return Response
     */
    public function addProjectImages(Request $request)
    {
        try {
            $data = $request->body();

            if (empty($data['project_id']) || !isset($data['parentitemid'])) {
                $this->flash('error', 'Project ID and parent ID are required');
                return $this->redirect('/admin/layout');
            }

            $parentId = (int)$data['parentitemid'];
            $projectId = (int)$data['project_id'];

            // Check if project exists
            $project = $this->itemModel->getProject($projectId);
            if (!$project) {
                $this->flash('error', 'Project not found');
                return $this->redirect('/admin/layout');
            }

            // Add all project images as individual tiles
            $layoutIds = $this->layoutModel->addProjectImagesAsTiles($parentId, $projectId);

            if (!empty($layoutIds)) {
                $imageCount = count($layoutIds);
                $this->flash('success', "Successfully added {$imageCount} image tiles from '{$project['title']}'");
            } else {
                $this->flash('error', 'No images found for this project or failed to add images');
            }

            // Redirect back to layout with proper parameters
            $redirectParams = [];
            if ($parentId > 0) {
                $redirectParams['page'] = 'project';
                $redirectParams['id'] = $parentId;
            } else {
                $redirectParams['page'] = 'home';
            }

            return $this->redirect('/admin/layout?' . http_build_query($redirectParams));

        } catch (\Exception $e) {
            error_log("Admin layout add project images error: " . $e->getMessage());
            $this->flash('error', 'An error occurred while adding project images');
            return $this->redirect('/admin/layout');
        }
    }

    /**
     * Ensure all project images are added as individual tiles in the layout
     *
     * @param int $projectId Project ID
     * @return void
     */
    private function ensureProjectImagesInLayout($projectId)
    {
        try {
            // Get all images for this project
            $imageModel = $this->model('Image');
            $images = $imageModel->findBy('project_id', $projectId, 'sort_order ASC');

            foreach ($images as $image) {
                // Check if this image is already in the layout
                if (!$this->layoutModel->itemExistsInLayout($projectId, $image['id'], 'image')) {
                    // Add it as an individual tile
                    $this->layoutModel->add($projectId, 'image', $image['id']);
                }
            }

        } catch (\Exception $e) {
            error_log("Error ensuring project images in layout: " . $e->getMessage());
        }
    }

}