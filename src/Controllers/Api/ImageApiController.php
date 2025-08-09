<?php
namespace Controllers\Api;

use Core\ApiResponse;
use Core\Controller;
use Core\FileUpload;
use Core\Request;
use Core\ImageProcessor;
use Models\Image;

/**
 * Image API Controller
 * 
 * Handles API endpoints for image management
 */
class ImageApiController extends Controller
{
    /**
     * Image model
     *
     * @var Image
     */
    protected $imageModel;
    
    /**
     * File upload service
     *
     * @var FileUpload
     */
    protected $fileUpload;
    
    /**
     * Image processor service
     *
     * @var ImageProcessor
     */
    protected $imageProcessor;
    
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();
        
        $this->imageModel = new Image($this->db);
        $this->fileUpload = new FileUpload();
        $this->imageProcessor = new ImageProcessor($this->fileUpload);
    }

    /**
     * Upload images to a project
     *
     * POST /api/images/project/{id}
     *
     * @param Request $request Request object
     * @return ApiResponse
     */
    public function upload(Request $request)
    {
        // Extract project ID from route parameter
        $projectId = $request->getRouteParam('id');

        if (!$projectId) {
            return new ApiResponse(false, 'Project ID is required', null, ['project' => 'Project ID is required'], 400);
        }

        // Check if project exists
        $projectModel = new \Models\Item($this->db);
        $project = $projectModel->getProject($projectId);

        if (!$project) {
            return new ApiResponse(false, 'Project not found', null, ['project' => 'Project not found'], 404);
        }

        // Check if files were uploaded
        if (empty($_FILES['images'])) {
            return new ApiResponse(false, 'No files uploaded', null, ['files' => 'No files uploaded'], 400);
        }

        $files = $this->restructureFiles($_FILES['images']);

        // Limit to 5 files per upload
        if (count($files) > 5) {
            return new ApiResponse(false, 'Too many files', null, ['files' => 'Maximum 5 files allowed per upload'], 400);
        }

        $results = [];
        $success = true;

        // Process each file
        foreach ($files as $file) {
            $result = $this->processUploadedFile($file, $projectId);
            $results[] = $result;

            if (!$result['success']) {
                $success = false;
            }
        }

        return new ApiResponse(
            $success,
            $success ? 'Files uploaded successfully' : 'Some files failed to upload',
            $results
        );
    }

    /**
     * List images for a project
     *
     * GET /api/images/project/{id}
     *
     * @param Request $request Request object
     * @return ApiResponse
     */
    public function list(Request $request)
    {
        // Extract project ID from route parameter
        $projectId = $request->getRouteParam('id');

        if (!$projectId) {
            return new ApiResponse(false, 'Project ID is required', null, ['project' => 'Project ID is required'], 400);
        }

        // Check if project exists
        $projectModel = new \Models\Item($this->db);
        $project = $projectModel->getProject($projectId);

        if (!$project) {
            return new ApiResponse(false, 'Project not found', null, ['project' => 'Project not found'], 404);
        }

        // Get images
        $images = $this->imageModel->getProjectImages($projectId);

        if (!$images) {
            $images = [];
        }

        // Add URLs to each image
        foreach ($images as &$image) {
            $image['urls'] = [
                'original' => $this->imageModel->getImageUrl($image['filename'], $projectId . '/original'),
                'medium' => $this->imageModel->getImageUrl($image['filename'], $projectId . '/medium'),
                'thumb' => $this->imageModel->getImageUrl($image['filename'], $projectId . '/thumb')
            ];
        }

        return new ApiResponse(true, '', $images);
    }

    /**
     * Delete an image
     *
     * DELETE /api/images/{id}
     *
     * @param Request $request Request object
     * @return ApiResponse
     */
    public function delete(Request $request)
    {
        // Extract image ID from route parameter
        $imageId = $request->getRouteParam('id');

        if (!$imageId) {
            return new ApiResponse(false, 'Image ID is required', null, ['image' => 'Image ID is required'], 400);
        }

        // Get the image record
        $sql = "SELECT * FROM image WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $imageId]);
        $image = $stmt->fetch();

        if (!$image) {
            return new ApiResponse(false, 'Image not found', null, ['image' => 'Image not found'], 404);
        }

        // Delete the image
        $result = $this->imageModel->deleteImageRecord($imageId);

        if (!$result) {
            return new ApiResponse(false, 'Failed to delete image', null, ['image' => 'Failed to delete image'], 500);
        }

        return new ApiResponse(true, 'Image deleted successfully');
    }

    /**
     * Reorder images for a project
     *
     * POST /api/images/project/{id}/reorder
     *
     * @param Request $request Request object
     * @return ApiResponse
     */
    public function reorder(Request $request)
    {
        // Extract project ID from route parameter
        $projectId = $request->getRouteParam('id');

        if (!$projectId) {
            return new ApiResponse(false, 'Project ID is required', null, ['project' => 'Project ID is required'], 400);
        }

        // Check if project exists
        $projectModel = new \Models\Item($this->db);
        $project = $projectModel->getProject($projectId);

        if (!$project) {
            return new ApiResponse(false, 'Project not found', null, ['project' => 'Project not found'], 404);
        }

        // Get the image IDs from the request
        $data = $this->getRequestData();

        if (!isset($data['image_ids']) || !is_array($data['image_ids'])) {
            return new ApiResponse(false, 'Invalid request', null, ['image_ids' => 'Image IDs are required'], 400);
        }

        // Update the order
        $result = $this->imageModel->updateImageOrder($projectId, $data['image_ids']);

        if (!$result) {
            return new ApiResponse(false, 'Failed to update image order', null, ['order' => 'Failed to update image order'], 500);
        }

        return new ApiResponse(true, 'Image order updated successfully');
    }

    /**
     * Get the featured image for a project
     *
     * GET /api/images/project/{id}/featured
     *
     * @param Request $request Request object
     * @return ApiResponse
     */
    public function getFeatured(Request $request)
    {
        // Extract project ID from route parameter
        $projectId = $request->getRouteParam('id');

        if (!$projectId) {
            return new ApiResponse(false, 'Project ID is required', null, ['project' => 'Project ID is required'], 400);
        }

        // Check if project exists
        $projectModel = new \Models\Item($this->db);
        $project = $projectModel->getProject($projectId);

        if (!$project) {
            return new ApiResponse(false, 'Project not found', null, ['project' => 'Project not found'], 404);
        }

        // Get the featured image
        $featuredImage = $this->imageModel->getFeaturedImage($projectId);

        if (!$featuredImage) {
            return new ApiResponse(true, 'No featured image found', null);
        }

        // Add URLs
        $featuredImage['urls'] = [
            'original' => $this->imageModel->getImageUrl($featuredImage['filename'], $projectId . '/original'),
            'medium' => $this->imageModel->getImageUrl($featuredImage['filename'], $projectId . '/medium'),
            'thumb' => $this->imageModel->getImageUrl($featuredImage['filename'], $projectId . '/thumb')
        ];

        return new ApiResponse(true, '', $featuredImage);
    }

    /**
     * Process an uploaded file
     *
     * @param array $file File data
     * @param int $projectId Project ID
     * @return array Result data
     */
    protected function processUploadedFile($file, $projectId)
    {
        $result = [
            'original_name' => $file['name'],
            'success' => false,
            'message' => '',
            'image_id' => null,
            'urls' => []
        ];
        
        try {
            // Upload the file
            $uploadResult = $this->fileUpload->upload($file, $projectId);
            
            if (!$uploadResult) {
                $result['message'] = 'Failed to upload file';
                return $result;
            }
            
            // Process the image
            $imagePath = $uploadResult['path'];
            $filename = $uploadResult['filename'];
            
            $processResult = $this->imageProcessor->generateSizes($imagePath, $projectId, $filename);
            
            if (!$processResult) {
                $result['message'] = 'Failed to process image';
                return $result;
            }
            
            // Save to database
            $imageId = $this->imageModel->saveImageRecord(
                $projectId,
                $filename,
                $file['name']
            );
            
            if (!$imageId) {
                $result['message'] = 'Failed to save image record';
                return $result;
            }
            
            // Set as featured if it's the first image
            $imageCount = $this->imageModel->getImageCount($projectId);
            if ($imageCount === 1) {
                $this->imageModel->setFeaturedImage($projectId, $imageId);
            }
            
            // Build URLs
            $urls = [
                'original' => $this->imageModel->getImageUrl($filename, $projectId . '/original'),
                'medium' => $this->imageModel->getImageUrl($filename, $projectId . '/medium'),
                'thumb' => $this->imageModel->getImageUrl($filename, $projectId . '/thumb')
            ];
            
            $result['success'] = true;
            $result['message'] = 'File uploaded successfully';
            $result['image_id'] = $imageId;
            $result['urls'] = $urls;
            
            return $result;
        } catch (\Exception $e) {
            $result['message'] = 'Error: ' . $e->getMessage();
            return $result;
        }
    }

    /**
     * Set a featured image for a project
     * 
     * POST /api/images/featured
     *
     * @return ApiResponse
     */
    public function setFeatured()
    {
        // Get the project ID and image ID from the request
        $data = $this->getRequestData();
        
        if (!isset($data['project_id']) || !isset($data['image_id'])) {
            return new ApiResponse(false, 'Invalid request', null, [
                'project_id' => 'Project ID is required',
                'image_id' => 'Image ID is required'
            ], 400);
        }
        
        $projectId = $data['project_id'];
        $imageId = $data['image_id'];
        
        // Check if project exists
        $projectModel = new \Models\Item($this->db);
        $project = $projectModel->getProject($projectId);
        
        if (!$project) {
            return new ApiResponse(false, 'Project not found', null, ['project' => 'Project not found'], 404);
        }
        
        // Check if image exists and belongs to the project
        $sql = "SELECT * FROM image WHERE id = :id AND project_id = :project_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $imageId, 'project_id' => $projectId]);
        $image = $stmt->fetch();
        
        if (!$image) {
            return new ApiResponse(false, 'Image not found or does not belong to the project', null, ['image' => 'Image not found or does not belong to the project'], 404);
        }
        
        // Set as featured
        $result = $this->imageModel->setFeaturedImage($projectId, $imageId);
        
        if (!$result) {
            return new ApiResponse(false, 'Failed to set featured image', null, ['featured' => 'Failed to set featured image'], 500);
        }
        
        return new ApiResponse(true, 'Featured image set successfully');
    }

    /**
     * Restructure $_FILES array for multiple file uploads
     *
     * @param array $files Files array from $_FILES
     * @return array Restructured files array
     */
    protected function restructureFiles($files)
    {
        $result = [];
        
        if (is_array($files['name'])) {
            // Multiple files
            for ($i = 0; $i < count($files['name']); $i++) {
                if (!empty($files['name'][$i])) {
                    $result[] = [
                        'name' => $files['name'][$i],
                        'type' => $files['type'][$i],
                        'tmp_name' => $files['tmp_name'][$i],
                        'error' => $files['error'][$i],
                        'size' => $files['size'][$i]
                    ];
                }
            }
        } else {
            // Single file
            if (!empty($files['name'])) {
                $result[] = $files;
            }
        }
        
        return $result;
    }
    
    /**
     * Get request data
     *
     * @return array Request data
     */
    protected function getRequestData()
    {
        $json = file_get_contents('php://input');
        return json_decode($json, true) ?: [];
    }
}