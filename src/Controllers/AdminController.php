<?php
namespace Controllers;

use Core\Controller;
use Core\Request;
use Core\Response;
use Models\Item;
use Models\Layout;
use Models\Image;
use Models\User;

/**
 * Admin Controller
 * 
 * Handles administration tasks
 */
class AdminController extends Controller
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
     * Image model
     *
     * @var Image
     */
    protected $imageModel;
    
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
        $this->imageModel = new Image($this->db);
        $this->userModel = $this->model('User');
        
        // Check authentication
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
        
        // Set user data in view
        $this->view->set('user', $user);
    }
    
    /**
     * Display admin dashboard
     *
     * @param Request $request Request object
     * @return Response
     */
    public function dashboard(Request $request)
    {
        // Get projects count
        $projectsCount = $this->itemModel->count('itemtype = ?', ['project']);
        
        // Get layout items count
        $layoutCount = $this->layoutModel->count();
        
        // Render dashboard
        return $this->render('admin/dashboard', [
            'title' => 'Admin Dashboard',
            'projectsCount' => $projectsCount,
            'layoutCount' => $layoutCount
        ], 'admin');
    }
    
    /**
     * Display projects list
     *
     * @param Request $request Request object
     * @return Response
     */
    public function projectsList(Request $request)
    {
        // Get projects
        $projects = $this->itemModel->getProjects();
        
        // Render projects list
        return $this->render('admin/projects/index', [
            'title' => 'Projects',
            'projects' => $projects
        ], 'admin');
    }
    
    /**
     * Display create project form
     *
     * @param Request $request Request object
     * @return Response
     */
    public function createProjectForm(Request $request)
    {
        // Render create project form
        return $this->render('admin/projects/create', [
            'title' => 'Create Project',
            'csrf' => $this->csrf()
        ], 'admin');
    }
    
    /**
     * Process project creation
     *
     * @param Request $request Request object
     * @return Response
     */
    public function createProject(Request $request)
    {
        // Verify CSRF token
        if (!$this->verifyCsrf($request)) {
            $this->flash('error', 'Invalid CSRF token');
            return $this->redirect('/admin/projects/create');
        }
        
        // Validate request
        $errors = $this->validate($request, [
            'title' => 'required'
        ]);
        
        if ($errors) {
            $this->flash('error', 'Please fill in all required fields');
            return $this->redirect('/admin/projects/create');
        }
        
        // Get project data from request
        $projectData = [
            'title' => $request->param('title'),
            'subtitle' => $request->param('subtitle'),
            'header' => $request->param('header'),
            'footer' => $request->param('footer'),
            'content' => $request->param('content'),
            'metadata' => $request->param('metadata')
        ];
        
        // Create project
        $projectId = $this->itemModel->createProject($projectData);
        
        if (!$projectId) {
            $this->flash('error', 'Failed to create project');
            return $this->redirect('/admin/projects/create');
        }
        
        // Handle cover image upload
        $coverImage = $request->file('coverimage');
        if ($coverImage && $coverImage['error'] === UPLOAD_ERR_OK) {
            $imageInfo = $this->imageModel->upload($coverImage, 'projects');
            
            if ($imageInfo) {
                // Update project with cover image path
                $this->itemModel->update($projectId, [
                    'coverimagepath' => $this->imageModel->getImageUrl($imageInfo['filename'], 'projects')
                ]);
            }
        }
        
        // Add to layout
        $this->layoutModel->addToLayout($projectId, 'project');
        
        // Set success flash message
        $this->flash('success', 'Project created successfully');
        
        // Redirect to projects list
        return $this->redirect('/admin/projects');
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
            return $this->redirect('/admin/projects');
        }
        
        // Get project
        $project = $this->itemModel->getProject($id);
        
        if (!$project) {
            $this->flash('error', 'Project not found');
            return $this->redirect('/admin/projects');
        }
        
        // Render edit project form
        return $this->render('admin/projects/edit', [
            'title' => 'Edit Project',
            'project' => $project,
            'csrf' => $this->csrf()
        ], 'admin');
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
            return $this->redirect('/admin/projects');
        }
        
        // Get project ID from route parameter
        $id = $request->getRouteParam('id');
        
        if (!$id) {
            $this->flash('error', 'Project not found');
            return $this->redirect('/admin/projects');
        }
        
        // Get project
        $project = $this->itemModel->getProject($id);
        
        if (!$project) {
            $this->flash('error', 'Project not found');
            return $this->redirect('/admin/projects');
        }
        
        // Validate request
        $errors = $this->validate($request, [
            'title' => 'required'
        ]);
        
        if ($errors) {
            $this->flash('error', 'Please fill in all required fields');
            return $this->redirect('/admin/projects/' . $id . '/edit');
        }
        
        // Get project data from request
        $projectData = [
            'title' => $request->param('title'),
            'subtitle' => $request->param('subtitle'),
            'header' => $request->param('header'),
            'footer' => $request->param('footer'),
            'content' => $request->param('content'),
            'metadata' => $request->param('metadata')
        ];
        
        // Handle cover image upload
        $coverImage = $request->file('coverimage');
        if ($coverImage && $coverImage['error'] === UPLOAD_ERR_OK) {
            $imageInfo = $this->imageModel->upload($coverImage, 'projects');
            
            if ($imageInfo) {
                // Update project data with cover image path
                $projectData['coverimagepath'] = $this->imageModel->getImageUrl($imageInfo['filename'], 'projects');
            }
        }
        
        // Update project
        $updated = $this->itemModel->updateProject($id, $projectData);
        
        if (!$updated) {
            $this->flash('error', 'Failed to update project');
            return $this->redirect('/admin/projects/' . $id . '/edit');
        }
        
        // Set success flash message
        $this->flash('success', 'Project updated successfully');
        
        // Redirect to projects list
        return $this->redirect('/admin/projects');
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
            return $this->redirect('/admin/projects');
        }
        
        // Get project ID from route parameter
        $id = $request->getRouteParam('id');
        
        if (!$id) {
            $this->flash('error', 'Project not found');
            return $this->redirect('/admin/projects');
        }
        
        // Get project
        $project = $this->itemModel->getProject($id);
        
        if (!$project) {
            $this->flash('error', 'Project not found');
            return $this->redirect('/admin/projects');
        }
        
        // Remove from layout
        $layoutItems = $this->layoutModel->getLayoutForItem($id);
        foreach ($layoutItems as $layoutItem) {
            $this->layoutModel->removeFromLayout($layoutItem['id']);
        }
        
        // Delete project
        $deleted = $this->itemModel->deleteProject($id);
        
        if (!$deleted) {
            $this->flash('error', 'Failed to delete project');
            return $this->redirect('/admin/projects');
        }
        
        // Set success flash message
        $this->flash('success', 'Project deleted successfully');
        
        // Redirect to projects list
        return $this->redirect('/admin/projects');
    }
    
    /**
     * Display project gallery
     *
     * @param Request $request Request object
     * @return Response
     */
    public function projectGallery(Request $request)
    {
        // Get project ID from route parameter
        $id = $request->getRouteParam('id');
        
        if (!$id) {
            $this->flash('error', 'Project not found');
            return $this->redirect('/admin/projects');
        }
        
        // Get project
        $project = $this->itemModel->getProject($id);
        
        if (!$project) {
            $this->flash('error', 'Project not found');
            return $this->redirect('/admin/projects');
        }
        
        // Render project gallery
        return $this->render('admin/projects/gallery', [
            'title' => 'Project Gallery',
            'project' => $project,
            'csrf' => $this->csrf()
        ], 'admin');
    }
    
    /**
     * Process image upload
     *
     * @param Request $request Request object
     * @return Response
     */
    public function uploadImage(Request $request)
    {
        // Verify CSRF token
        if (!$this->verifyCsrf($request)) {
            $this->flash('error', 'Invalid CSRF token');
            return $this->redirect('/admin/projects');
        }
        
        // Get project ID from route parameter
        $id = $request->getRouteParam('id');
        
        if (!$id) {
            $this->flash('error', 'Project not found');
            return $this->redirect('/admin/projects');
        }
        
        // Get project
        $project = $this->itemModel->getProject($id);
        
        if (!$project) {
            $this->flash('error', 'Project not found');
            return $this->redirect('/admin/projects');
        }
        
        // Handle image upload
        $image = $request->file('image');
        if (!$image || $image['error'] !== UPLOAD_ERR_OK) {
            $this->flash('error', 'Please select an image to upload');
            return $this->redirect('/admin/projects/' . $id . '/gallery');
        }
        
        // Upload image
        $imageInfo = $this->imageModel->upload($image, 'projects/' . $id);
        
        if (!$imageInfo) {
            $this->flash('error', 'Failed to upload image');
            return $this->redirect('/admin/projects/' . $id . '/gallery');
        }
        
        // Set success flash message
        $this->flash('success', 'Image uploaded successfully');
        
        // Redirect to project gallery
        return $this->redirect('/admin/projects/' . $id . '/gallery');
    }
    
    /**
     * Process image deletion
     *
     * @param Request $request Request object
     * @return Response
     */
    public function deleteImage(Request $request)
    {
        // Verify CSRF token
        if (!$this->verifyCsrf($request)) {
            $this->flash('error', 'Invalid CSRF token');
            return $this->redirect('/admin/projects');
        }
        
        // Get project ID and image ID from route parameters
        $id = $request->getRouteParam('id');
        $imageId = $request->getRouteParam('imageId');
        
        if (!$id || !$imageId) {
            $this->flash('error', 'Project or image not found');
            return $this->redirect('/admin/projects');
        }
        
        // Get project
        $project = $this->itemModel->getProject($id);
        
        if (!$project) {
            $this->flash('error', 'Project not found');
            return $this->redirect('/admin/projects');
        }
        
        // Delete image
        $deleted = $this->imageModel->delete($imageId, 'projects/' . $id);
        
        if (!$deleted) {
            $this->flash('error', 'Failed to delete image');
            return $this->redirect('/admin/projects/' . $id . '/gallery');
        }
        
        // Set success flash message
        $this->flash('success', 'Image deleted successfully');
        
        // Redirect to project gallery
        return $this->redirect('/admin/projects/' . $id . '/gallery');
    }
    
    /**
     * Display layout organization
     *
     * @param Request $request Request object
     * @return Response
     */
    public function layoutOrganize(Request $request)
    {
        // Get layout with content
        $layout = $this->layoutModel->getLayoutWithContent();
        
        // Get projects not in layout
        $projects = $this->itemModel->getProjects();
        $projectsNotInLayout = [];
        
        foreach ($projects as $project) {
            if (!$this->layoutModel->isItemInLayout($project['id'])) {
                $projectsNotInLayout[] = $project;
            }
        }
        
        // Render layout organization
        return $this->render('admin/layout/organize', [
            'title' => 'Layout Organization',
            'layout' => $layout,
            'projectsNotInLayout' => $projectsNotInLayout,
            'csrf' => $this->csrf()
        ], 'admin');
    }
    
    /**
     * Process layout changes
     *
     * @param Request $request Request object
     * @return Response
     */
    public function saveLayout(Request $request)
    {
        // Verify CSRF token
        if (!$this->verifyCsrf($request)) {
            $this->flash('error', 'Invalid CSRF token');
            return $this->redirect('/admin/layout');
        }
        
        // Get layout items from request
        $layoutItems = $request->param('layout');
        
        if (!$layoutItems || !is_array($layoutItems)) {
            $this->flash('error', 'Invalid layout data');
            return $this->redirect('/admin/layout');
        }
        
        // Reorder items
        $reordered = $this->layoutModel->reorderItems(0, $layoutItems);
        
        if (!$reordered) {
            $this->flash('error', 'Failed to save layout');
            return $this->redirect('/admin/layout');
        }
        
        // Set success flash message
        $this->flash('success', 'Layout saved successfully');
        
        // Redirect to layout organization
        return $this->redirect('/admin/layout');
    }
    
    /**
     * Display cabinet settings
     *
     * @param Request $request Request object
     * @return Response
     */
    public function cabinetSettings(Request $request)
    {
        // Render cabinet settings
        return $this->render('admin/settings/cabinet', [
            'title' => 'Cabinet Settings',
            'csrf' => $this->csrf()
        ], 'admin');
    }
    
    /**
     * Process cabinet settings
     *
     * @param Request $request Request object
     * @return Response
     */
    public function saveCabinetSettings(Request $request)
    {
        // Verify CSRF token
        if (!$this->verifyCsrf($request)) {
            $this->flash('error', 'Invalid CSRF token');
            return $this->redirect('/admin/settings/cabinet');
        }
        
        // Set success flash message
        $this->flash('success', 'Cabinet settings saved successfully');
        
        // Redirect to cabinet settings
        return $this->redirect('/admin/settings/cabinet');
    }
}