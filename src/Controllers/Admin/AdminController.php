<?php
namespace Controllers\Admin;

use Core\Controller;
use Core\Request;
use Core\Response;
use Core\View;
use Models\Item;
use Models\Layout;
use Models\User;

/**
 * Admin Controller
 *
 * Handles dashboard and common admin functionality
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
     * User model
     *
     * @var User
     */
    protected $userModel;
    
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
        $this->itemModel = $this->model('Item');
        $this->layoutModel = $this->model('Layout');
        $this->userModel = $this->model('User');
        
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
        $projectsCount = $this->itemModel->count('itemtype != ?', ['text']);

        // Get layout items count
        $layoutCount = $this->layoutModel->count('itemtype != ?', ['image']);
        
        // Get recent projects
        $recentProjects = $this->itemModel->getProjects('created_at DESC', 5);
        
        // Render view
        $this->view->set('projectsCount', $projectsCount);
        $this->view->set('layoutCount', $layoutCount);
        $this->view->set('recentProjects', $recentProjects);
        
        return (new Response())->html($this->view->render('admin/dashboard', 'admin'));
    }
}