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
        if (!$this->auth->isAuthenticated()) {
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
        
        // Get settings data from request and map to nested structure
        $settingsData = [
            'basic' => [
                'name' => $request->param('basic_name', ''),
                'founded' => $request->param('basic_founded', '')
            ],
            'contact' => [
                'address' => [
                    'street' => $request->param('contact_address_street', ''),
                    'city' => $request->param('contact_address_city', ''),
                    'postal_code' => $request->param('contact_address_postal_code', ''),
                    'country' => $request->param('contact_address_country', '')
                ],
                'phone' => $request->param('contact_phone', ''),
                'email' => $request->param('contact_email', '')
            ],
            'presentation' => [
                'about' => [
                    'fr' => $request->param('presentation_about_fr', ''),
                    'en' => $request->param('presentation_about_en', '')
                ],
                'history' => [
                    'fr' => $request->param('presentation_history_fr', ''),
                    'en' => $request->param('presentation_history_en', '')
                ],
                'philosophy' => [
                    'fr' => $request->param('presentation_philosophy_fr', ''),
                    'en' => $request->param('presentation_philosophy_en', '')
                ],
                'services' => [
                    'fr' => $request->param('presentation_services_fr', ''),
                    'en' => $request->param('presentation_services_en', '')
                ]
            ]
        ];
        
        // Process links data
        $linksData = $request->param('links', []);
        $processedLinks = [];
        
        if (is_array($linksData)) {
            foreach ($linksData as $link) {
                // Only add links that have both label and URL
                if (!empty($link['label']) && !empty($link['url'])) {
                    $processedLinks[] = [
                        'label' => trim($link['label']),
                        'url' => trim($link['url'])
                    ];
                }
            }
        }
        
        $settingsData['links'] = $processedLinks;
        
        // Validate settings data
        $validator = new CabinetValidator();
        $validation = $validator->validate($settingsData);
        
        if (!$validation['valid']) {
            $errors = $validation['errors'];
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