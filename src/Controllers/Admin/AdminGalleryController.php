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

/**
 * Admin Gallery Controller
 *
 * Handles gallery and image management in the admin area
 */
class AdminGalleryController extends Controller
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
        $this->imageModel = new Image($this->db);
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
        if (!$this->auth->hasRole('admin')) {
            $this->redirect('/login');
            exit;
        }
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
        $projectId = $request->getRouteParam('id');
        
        if (!$projectId) {
            $this->flash('error', 'Project not found');
            return $this->redirect('/admin/projects');
        }
        
        // Get project
        $itemModel = $this->itemModel;
        $imageModel = $this->imageModel;
        
        $project = $itemModel->getProject($projectId);
        if (!$project) {
            return (new Response())->notFound('Project not found');
        }
        
        // Get all images for the project
        $images = $imageModel->getProjectImages($projectId);
        
        // Add URLs to each image
        foreach ($images as &$image) {
            $image['urls'] = [
                'original' => $imageModel->getImageUrl($image['filename'], $projectId . '/original'),
                'medium' => $imageModel->getImageUrl($image['filename'], $projectId . '/medium'),
                'thumb' => $imageModel->getImageUrl($image['filename'], $projectId . '/thumb')
            ];
        }
        
        $view = new View();
        $view->set('project', $project);
        $view->set('images', $images);
        
        return (new Response())->html($view->render('admin/projects/gallery', 'admin'));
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
        if (!$image) {
            error_log("No image file provided for gallery upload, project ID: $id");
            $this->flash('error', 'Please select an image to upload');
            return $this->redirect('/admin/projects/' . $id . '/gallery');
        }
        
        if ($image['error'] !== UPLOAD_ERR_OK) {
            // Log and display specific error message based on error code
            $errorMessages = [
                UPLOAD_ERR_INI_SIZE => "The uploaded file exceeds the server's maximum file size limit.",
                UPLOAD_ERR_FORM_SIZE => "The uploaded file exceeds the form's maximum file size limit.",
                UPLOAD_ERR_PARTIAL => "The file was only partially uploaded. Please try again.",
                UPLOAD_ERR_NO_FILE => "No file was selected for upload.",
                UPLOAD_ERR_NO_TMP_DIR => "Server error: Missing temporary folder for uploads.",
                UPLOAD_ERR_CANT_WRITE => "Server error: Failed to write file to disk.",
                UPLOAD_ERR_EXTENSION => "File upload was stopped by a PHP extension."
            ];
            
            $errorMessage = $errorMessages[$image['error']] ?? "Unknown upload error (code: {$image['error']})";
            error_log("Gallery image upload error for project ID: $id - $errorMessage");
            $this->flash('error', "Image upload failed: $errorMessage");
            return $this->redirect('/admin/projects/' . $id . '/gallery');
        }
        
        // Upload image
        error_log("Processing gallery image upload for project ID: $id");
        
        // Start a transaction
        $this->db->beginTransaction();
        
        try {
            // Upload file
            $fileUpload = new FileUpload();
            $uploadResult = $fileUpload->upload($image, $id);
            
            if (!$uploadResult || !isset($uploadResult['filename'])) {
                throw new Exception("Failed to upload image");
            }
            
            // Process image sizes
            $imageProcessor = new ImageProcessor($fileUpload);
            $processResult = $imageProcessor->generateSizes(
                $uploadResult['path'],
                $id,
                $uploadResult['filename']
            );
            
            if (!$processResult) {
                throw new Exception("Failed to process image sizes");
            }
            
            // Save to database
            $imageId = $this->imageModel->saveImageRecord(
                $id,
                $uploadResult['filename'],
                $uploadResult['original_name']
            );
            
            if (!$imageId) {
                throw new Exception("Failed to save image record to database");
            }
            
            // Commit the transaction - all went well
            $this->db->commit();
            
            // Success message
            $this->flash('success', 'Image uploaded successfully');
            return $this->redirect('/admin/projects/' . $id . '/gallery');
            
        } catch (Exception $e) {
            // Rollback on error
            $this->db->rollback();
            error_log("AdminGalleryController: Image upload failed: " . $e->getMessage());
            
            // Error message to user
            $this->flash('error', 'Failed to upload image: ' . $e->getMessage());
            return $this->redirect('/admin/projects/' . $id . '/gallery');
        }
    }

    /**
     * Delete an image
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
        
        // Get image ID from route parameter
        $imageId = $request->getRouteParam('id');
        
        if (!$imageId) {
            $this->flash('error', 'Image not found');
            return $this->redirect('/admin/projects');
        }
        
        // Get the image record
        $image = $this->imageModel->getImageById($imageId);
        
        if (!$image) {
            $this->flash('error', 'Image not found');
            return $this->redirect('/admin/projects');
        }
        
        $projectId = $image['project_id'];
        
        // Start a transaction
        $this->db->beginTransaction();
        
        try {
            // Delete the image files
            $fileUpload = new FileUpload();
            $result = $fileUpload->deleteImage($projectId, $image['filename']);
            
            if (!$result) {
                throw new Exception("Failed to delete image files");
            }
            
            // Delete the image record
            $result = $this->imageModel->deleteImageRecord($imageId);
            
            if (!$result) {
                throw new Exception("Failed to delete image record");
            }
            
            // Commit the transaction - all went well
            $this->db->commit();
            
            // Success message
            $this->flash('success', 'Image deleted successfully');
            return $this->redirect('/admin/projects/' . $projectId . '/gallery');
            
        } catch (Exception $e) {
            // Rollback on error
            $this->db->rollback();
            error_log("AdminGalleryController: Image deletion failed: " . $e->getMessage());
            
            // Error message to user
            $this->flash('error', 'Failed to delete image: ' . $e->getMessage());
            return $this->redirect('/admin/projects/' . $projectId . '/gallery');
        }
    }

    /**
     * Set a featured image for a project
     *
     * @param Request $request Request object
     * @return Response
     */
    public function setFeaturedImage(Request $request)
    {
        // Verify CSRF token
        if (!$this->verifyCsrf($request)) {
            $this->flash('error', 'Invalid CSRF token');
            return $this->redirect('/admin/projects');
        }
        
        // Get project ID and image ID from request
        $projectId = $request->param('project_id');
        $imageId = $request->param('image_id');
        
        if (!$projectId || !$imageId) {
            $this->flash('error', 'Invalid request');
            return $this->redirect('/admin/projects');
        }
        
        // Get project
        $project = $this->itemModel->getProject($projectId);
        
        if (!$project) {
            $this->flash('error', 'Project not found');
            return $this->redirect('/admin/projects');
        }
        
        // Get image
        $image = $this->imageModel->getImageById($imageId);
        
        if (!$image || $image['project_id'] != $projectId) {
            $this->flash('error', 'Image not found or does not belong to the project');
            return $this->redirect('/admin/projects/' . $projectId . '/gallery');
        }
        
        // Set as featured
        $result = $this->imageModel->setFeaturedImage($projectId, $imageId);
        
        if (!$result) {
            $this->flash('error', 'Failed to set featured image');
            return $this->redirect('/admin/projects/' . $projectId . '/gallery');
        }
        
        // Success message
        $this->flash('success', 'Featured image set successfully');
        return $this->redirect('/admin/projects/' . $projectId . '/gallery');
    }
}