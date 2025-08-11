<?php
namespace Controllers\Admin;

use Core\Controller;
use Core\Request;
use Core\Response;
use Core\View;
use Exception;
use Models\Cabinet;
use Validators\CabinetValidator;

/**
 * Admin Cabinet Controller
 *
 * Handles cabinet settings in the admin area
 */
class AdminCabinetController extends Controller
{
    /**
     * Cabinet model
     *
     * @var Cabinet
     */
    protected $cabinetModel;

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
    
        $this->cabinetModel = new Cabinet($this->db);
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
     * Display cabinet settings page
     *
     * @param Request $request Request object
     * @return Response
     */
    public function cabinetSettings(Request $request)
    {
        // Get cabinet settings
        $settings = $this->cabinetModel->getSettings();
        
        // Render view
        $view = new View();
        $view->set('settings', $settings);
        
        return (new Response())->html($view->render('admin/cabinet/settings', 'admin'));
    }

    /**
     * Save cabinet settings
     *
     * @param Request $request Request object
     * @return Response
     */
    public function saveCabinetSettings(Request $request)
    {
        // Verify CSRF token
        if (!$this->verifyCsrf($request)) {
            $this->flash('error', 'Invalid CSRF token');
            return $this->redirect('/admin/cabinet');
        }
        
        // Get settings data from request
        $settingsData = [
            'name' => $request->param('name'),
            'address' => $request->param('address'),
            'phone' => $request->param('phone'),
            'email' => $request->param('email'),
            'description' => $request->param('description'),
            'meta_title' => $request->param('meta_title'),
            'meta_description' => $request->param('meta_description'),
            'social_links' => $request->param('social_links')
        ];
        
        // Validate settings data
        $validator = new CabinetValidator();
        $errors = $validator->validate($settingsData);
        
        if (!empty($errors)) {
            // Set error messages
            foreach ($errors as $field => $message) {
                $this->flash('error_' . $field, $message);
            }
            
            // Set form data for redisplay
            foreach ($settingsData as $field => $value) {
                $this->flash('input_' . $field, $value);
            }
            
            $this->flash('error', 'Please correct the errors in the form');
            return $this->redirect('/admin/cabinet');
        }
        
        // Start a transaction
        $this->db->beginTransaction();
        
        try {
            // Update cabinet settings
            $result = $this->cabinetModel->updateSettings($settingsData);
            
            if (!$result) {
                throw new Exception("Failed to update cabinet settings");
            }
            
            // Commit the transaction - all went well
            $this->db->commit();
            
            // Success message
            $this->flash('success', 'Cabinet settings updated successfully');
            return $this->redirect('/admin/cabinet');
            
        } catch (Exception $e) {
            // Rollback on error
            $this->db->rollback();
            error_log("AdminCabinetController: Cabinet settings update failed: " . $e->getMessage());
            
            // Error message to user
            $this->flash('error', 'Failed to update cabinet settings: ' . $e->getMessage());
            return $this->redirect('/admin/cabinet');
        }
    }
}