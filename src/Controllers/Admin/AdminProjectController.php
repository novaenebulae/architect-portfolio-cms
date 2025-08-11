<?php
namespace Controllers\Admin;

use Core\Controller;
use Core\FileUpload;
use Core\ImageProcessor;
use Core\Request;
use Core\Response;
use Core\View;
use Exception;
use Models\Image;
use Models\Item;
use Models\Layout;

/**
 * Admin Project Controller
 *
 * Handles project management in the admin area
 */
class AdminProjectController extends Controller
{
    /**
     * Item model
     *
     * @var Item
     */
    protected $itemModel;

    /**
     * Image model
     *
     * @var Image
     */
    protected $imageModel;

    /**
     * Layout model
     *
     * @var Layout
     */
    protected $layoutModel;

    /**
     * User model
     *
     * @var \Models\User
     */
    protected $userModel;

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();
    
        $this->itemModel = new Item($this->db);
        $this->imageModel = new Image($this->db);
        $this->layoutModel = new Layout($this->db);
        $this->userModel = $this->model('User');
    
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

        // Verify token
        $user = $this->userModel->verifyToken($token);

        if (!$user) {
            // Redirect to login page
            $this->flash('error', 'Your session has expired. Please log in again');
            header('Location: /auth/login');
            exit;
        }
    }

    /**
     * Display projects list
     *
     * @param Request $request Request object
     * @return Response
     */
    public function projectsList(Request $request)
    {
        // Get all projects
        $projects = $this->itemModel->getProjects();

        // Add featured images to each project
        foreach ($projects as &$project) {
            $featuredImage = $this->imageModel->getFeaturedImage($project['id']);
            if ($featuredImage) {
                $project['featured_image'] = $featuredImage;
                // Add URLs for the featured image
                $project['featured_image']['urls'] = [
                    'original' => $this->imageModel->getImageUrl($featuredImage['filename'], $project['id'] . '/original'),
                    'medium' => $this->imageModel->getImageUrl($featuredImage['filename'], $project['id'] . '/medium'),
                    'thumb' => $this->imageModel->getImageUrl($featuredImage['filename'], $project['id'] . '/thumb')
                ];
            } else {
                $project['featured_image'] = null;
            }
        }

        // Render view
        $view = new View();
        $view->set('projects', $projects);

        return (new Response())->html($view->render('admin/projects/index', 'admin'));
    }

    /**
     * Display create project form
     *
     * @param Request $request Request object
     * @return Response
     */
    public function createProjectForm(Request $request)
    {
        $view = new View();
        return (new Response())->html($view->render('admin/projects/form', 'admin'));
    }

    /**
     * Process project creation
     *
     * @param Request $request Request object
     * @return Response
     */
    public function createProject(Request $request)
    {
        error_log("AdminProjectController::createProject - Début");

        // Verify CSRF token
        if (!$this->verifyCsrf($request)) {
            error_log("CSRF token invalid");
            $this->flash('error', 'Invalid CSRF token');
            header('Location: /admin/projects/create');
            exit;
        }

        // Basic validation
        $title = trim($request->param('title'));
        $itemtype = $request->param('itemtype') ?: 'project';

        error_log("Title: " . $title . ", Type: " . $itemtype);

        if (empty($title)) {
            error_log("Title is empty");
            $this->flash('error', 'Title is required');
            header('Location: /admin/projects/create');
            exit;
        }

        // Get project data from request
        $projectData = [
            'itemtype' => $itemtype,
            'title' => $title,
            'subtitle' => trim($request->param('subtitle') ?: ''),
            'header' => trim($request->param('header') ?: ''),
            'footer' => trim($request->param('footer') ?: ''),
            'content' => trim($request->param('content') ?: ''),
            'metadata' => trim($request->param('metadata') ?: ''),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];

        error_log("Project data: " . json_encode($projectData));

        try {
            // Create the project
            $projectId = $this->itemModel->createProject($projectData);
            error_log("Project creation result: " . var_export($projectId, true));

            if (!$projectId) {
                throw new Exception("Failed to create project - no ID returned");
            }

            error_log("Project created successfully with ID: " . $projectId);

            // Verify the project was actually created
            $createdProject = $this->itemModel->getProject($projectId);
            if (!$createdProject) {
                error_log("Project creation verification failed - project not found after creation");
                throw new Exception("Project creation verification failed");
            }

            error_log("Project verification successful: " . json_encode($createdProject));

            // Success message
            $this->flash('success', 'Project created successfully');

            // Redirect to the projects list instead of create form
            error_log("Redirecting to /admin/projects");
            header('Location: /admin/projects');
            exit;

        } catch (Exception $e) {
            error_log("AdminProjectController: Project creation failed: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            $this->flash('error', 'Failed to create project: ' . $e->getMessage());
            header('Location: /admin/projects/create');
            exit;
        }
    }

    /**
     * Display edit project form
     *
     * @param Request $request Request object
     * @return Response
     */
    public function editProjectForm(Request $request)
    {
        // Get project ID from route parameter
        $id = $request->getRouteParam('id');

        if (!$id) {
            $this->flash('error', 'Project not found');
            header('Location: /admin/projects');
            exit;
        }

        // Get project
        $project = $this->itemModel->getProject($id);

        if (!$project) {
            $this->flash('error', 'Project not found');
            header('Location: /admin/projects');
            exit;
        }

        // Get featured image for the project
        $featuredImage = $this->imageModel->getFeaturedImage($id);
        if ($featuredImage) {
            $project['featured_image'] = $featuredImage;
            // Add URLs for the featured image
            $project['featured_image']['urls'] = [
                'original' => $this->imageModel->getImageUrl($featuredImage['filename'], $id . '/original'),
                'medium' => $this->imageModel->getImageUrl($featuredImage['filename'], $id . '/medium'),
                'thumb' => $this->imageModel->getImageUrl($featuredImage['filename'], $id . '/thumb')
            ];
        } else {
            $project['featured_image'] = null;
        }

        // Get all images for the project (for gallery section)
        $images = $this->imageModel->getProjectImages($id);

        // Add URLs to each image
        foreach ($images as &$image) {
            $image['urls'] = [
                'original' => $this->imageModel->getImageUrl($image['filename'], $id . '/original'),
                'medium' => $this->imageModel->getImageUrl($image['filename'], $id . '/medium'),
                'thumb' => $this->imageModel->getImageUrl($image['filename'], $id . '/thumb')
            ];
        }

        // Render view
        $view = new View();
        $view->set('project', $project);
        $view->set('images', $images);
        $view->set('edit', true);

        return (new Response())->html($view->render('admin/projects/form', 'admin'));
    }

    /**
     * Process project update
     *
     * @param Request $request Request object
     * @return Response
     */
    public function updateProject(Request $request)
    {
        // Verify CSRF token
        if (!$this->verifyCsrf($request)) {
            $this->flash('error', 'Invalid CSRF token');
            header('Location: /admin/projects');
            exit;
        }

        // Get project ID from route parameter
        $id = $request->getRouteParam('id');

        if (!$id) {
            $this->flash('error', 'Project not found');
            header('Location: /admin/projects');
            exit;
        }

        // Get project
        $project = $this->itemModel->getProject($id);

        if (!$project) {
            $this->flash('error', 'Project not found');
            header('Location: /admin/projects');
            exit;
        }

        // Basic validation
        $title = trim($request->param('title'));
        if (empty($title)) {
            $this->flash('error', 'Title is required');
            header('Location: /admin/projects/' . $id . '/edit');
            exit;
        }

        // Get project data from request (sans coverimagepath)
        $projectData = [
            'itemtype' => $request->param('itemtype') ?: 'project',
            'title' => $title,
            'subtitle' => trim($request->param('subtitle') ?: ''),
            'header' => trim($request->param('header') ?: ''),
            'footer' => trim($request->param('footer') ?: ''),
            'content' => trim($request->param('content') ?: ''),
            'metadata' => trim($request->param('metadata') ?: ''),
            'updated_at' => date('Y-m-d H:i:s')
        ];

        try {
            // Update the project
            $updateResult = $this->itemModel->updateProject($id, $projectData);
            if (!$updateResult) {
                throw new Exception("Failed to update project");
            }

            // Success message
            $this->flash('success', 'Project updated successfully');
            header('Location: /admin/projects/' . $id . '/edit'); // Rediriger vers l'édition pour voir la galerie
            exit;

        } catch (Exception $e) {
            error_log("AdminProjectController: Project update failed: " . $e->getMessage());
            $this->flash('error', 'Failed to update project: ' . $e->getMessage());
            header('Location: /admin/projects/' . $id . '/edit');
            exit;
        }
    }

    /**
     * Process project deletion
     *
     * @param Request $request Request object
     * @return Response
     */
    public function deleteProject(Request $request)
    {
        // Verify CSRF token
        if (!$this->verifyCsrf($request)) {
            $this->flash('error', 'Invalid CSRF token');
            header('Location: /admin/projects');
            exit;
        }

        // Get project ID from route parameter
        $id = $request->getRouteParam('id');

        if (!$id) {
            $this->flash('error', 'Project not found');
            header('Location: /admin/projects');
            exit;
        }

        // Get project
        $project = $this->itemModel->getProject($id);

        if (!$project) {
            $this->flash('error', 'Project not found');
            header('Location: /admin/projects');
            exit;
        }

        try {
            // Delete project images and gallery files
            $images = $this->imageModel->getProjectImages($id);
            if ($images) {
                $fileUpload = new FileUpload();
                foreach ($images as $image) {
                    // Delete image files from filesystem
                    $fileUpload->deleteImage($id, $image['filename']);
                    
                    // Delete image record from database
                    $this->imageModel->deleteImageRecord($image['id']);
                }
            }

            // Delete the project from database
            $result = $this->itemModel->deleteProject($id);
            if (!$result) {
                throw new Exception("Failed to delete project");
            }

            // Success message
            $this->flash('success', 'Project and related files deleted successfully');
            header('Location: /admin/projects');
            exit;

        } catch (Exception $e) {
            error_log("AdminProjectController: Project deletion failed: " . $e->getMessage());
            $this->flash('error', 'Failed to delete project: ' . $e->getMessage());
            header('Location: /admin/projects');
            exit;
        }
    }
}