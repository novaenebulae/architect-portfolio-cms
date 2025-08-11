<?php
namespace Controllers\Admin;

use Core\Controller;
use Core\Request;
use Core\Response;
use Core\View;
use Exception;
use Models\Item;
use Models\Layout;

/**
 * Admin Layout Controller
 *
 * Handles layout management in the admin area
 */
class AdminLayoutController extends Controller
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
     * Auth service
     *
     * @var \Core\Auth
     */
    protected $auth;

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();
    
        $this->itemModel = new Item($this->db);
        $this->layoutModel = new Layout($this->db);
        $this->auth = new \Core\Auth($this->db);
    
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
        if (!$this->auth->check()) {
            $this->redirect('/login');
            exit;
        }
    }

    /**
     * Display layout organization page
     *
     * @param Request $request Request object
     * @return Response
     */
    public function layoutOrganize(Request $request)
    {
        // Get all layout items
        $layoutItems = $this->layoutModel->getAllLayoutItems();
        
        // Get all projects for reference
        $projects = $this->itemModel->getProjects(null, null, null, true);
        
        // Create a lookup array for projects
        $projectsLookup = [];
        foreach ($projects as $project) {
            $projectsLookup[$project['id']] = $project;
        }
        
        // Add project details to layout items
        foreach ($layoutItems as &$item) {
            if (isset($projectsLookup[$item['item_id']])) {
                $item['project'] = $projectsLookup[$item['item_id']];
            }
        }
        
        // Render view
        $view = new View();
        $view->set('layoutItems', $layoutItems);
        $view->set('projects', $projects);
        
        return (new Response())->html($view->render('admin/layout/organize', 'admin'));
    }

    /**
     * Save layout changes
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
        
        // Get layout data from request
        $layoutData = $request->param('layout');
        
        if (!$layoutData || !is_array($layoutData)) {
            $this->flash('error', 'Invalid layout data');
            return $this->redirect('/admin/layout');
        }
        
        // Start a transaction
        $this->db->beginTransaction();
        
        try {
            // Update each layout item
            foreach ($layoutData as $itemId => $data) {
                // Validate data
                if (!isset($data['sort_order']) || !is_numeric($data['sort_order'])) {
                    throw new Exception("Invalid sort order for item $itemId");
                }
                
                // Update layout item
                $result = $this->layoutModel->updateLayoutItem(
                    $itemId,
                    [
                        'sort_order' => (int)$data['sort_order'],
                        'visible' => isset($data['visible']) ? 1 : 0
                    ]
                );
                
                if (!$result) {
                    throw new Exception("Failed to update layout item $itemId");
                }
            }
            
            // Commit the transaction - all went well
            $this->db->commit();
            
            // Success message
            $this->flash('success', 'Layout updated successfully');
            return $this->redirect('/admin/layout');
            
        } catch (Exception $e) {
            // Rollback on error
            $this->db->rollback();
            error_log("AdminLayoutController: Layout update failed: " . $e->getMessage());
            
            // Error message to user
            $this->flash('error', 'Failed to update layout: ' . $e->getMessage());
            return $this->redirect('/admin/layout');
        }
    }
}