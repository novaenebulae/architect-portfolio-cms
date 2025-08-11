<?php
namespace Controllers;

use Core\Controller;
use Core\Request;
use Core\Response;
use Exception;
use Models\Image;

/**
 * Home Controller
 * 
 * Handles the home page and other public pages
 */
class HomeController extends Controller
{
    /**
     * Display the home page
     *
     * @param Request $request Request object
     * @return Response
     */
// Dans src/Controllers/HomeController.php - Méthode index
    public function index(Request $request)
    {
        try {
            $projects = [];

            // If database is available, get projects with featured images
            if ($this->db) {
                // Create models
                $itemModel = $this->model('Item');
                $imageModel = new Image($this->db);

                // Get projects
                $projects = $itemModel->findBy('itemtype', 'project', 'created_at DESC');

                // CORRECTION: Add featured/cover images to each project
                foreach ($projects as &$project) {
                    // First try to get featured image
                    $featuredImage = $imageModel->getFeaturedImage($project['id']);
                    if ($featuredImage) {
                        $project['image_url'] = $imageModel->getImageUrl(
                            $featuredImage['filename'],
                            $project['id'] . '/medium'
                        );
                    } elseif (!empty($project['coverimagepath'])) {
                        // Use existing cover image path
                        $project['image_url'] = $project['coverimagepath'];
                    } else {
                        // No image available
                        $project['image_url'] = null;
                    }
                }
            }

            // Render the home view
            return $this->render('public/home', [
                'title' => 'Home',
                'projects' => $projects
            ]);

        } catch (Exception $e) {
            // Log the error
            error_log("Error in HomeController::index: " . $e->getMessage());

            // Return a simple response if there's an error
            return (new Response())->html('<h1>The application is being set up.</h1>');
        }
    }

    /**
     * Display a project
     *
     * @param Request $request Request object
     * @return Response
     */
    public function show(Request $request)
    {
        try {
            // Get project ID from route parameters
            $id = $request->getRouteParam('id');
            
            if (!$id) {
                return $this->notFound('Project not found');
            }
            
            // Get project
            $project = null;
            
            // If database is available, try to get the project
            if ($this->db) {
                // Create Item model
                $itemModel = $this->model('Item');
                
                // Get project
                $project = $itemModel->find($id);
            }
            
            if (!$project) {
                return $this->notFound('Project not found');
            }
            
            // Render the project view
            return $this->render('public/project', [
                'title' => $project['title'],
                'project' => $project
            ]);
        } catch (Exception $e) {
            // Log the error
            error_log("Error in HomeController::show: " . $e->getMessage());
            
            // Return a server error response
            return $this->serverError('An error occurred while loading the project');
        }
    }

    public function gallery(Request $request)
    {
        try {
            // Get project ID from route parameters
            $id = $request->getRouteParam('id');

            if (!$id) {
                return $this->notFound('Project not found');
            }

            // Get project
            $project = null;

            // If database is available, try to get the project
            if ($this->db) {
                // Create Item model
                $itemModel = $this->model('Item');

                // Get project
                $project = $itemModel->find($id);
            }

            if (!$project) {
                return $this->notFound('Project not found');
            }

            // Get gallery images from the uploads directory
            $images = $this->getGalleryImages($id);

            // Render the gallery view
            return $this->render('public/gallery', [
                'title' => $project['title'] . ' - Gallery',
                'project' => $project,
                'images' => $images
            ]);
        } catch (Exception $e) {
            // Log the error
            error_log("Error in HomeController::gallery: " . $e->getMessage());

            // Return a server error response
            return $this->serverError('An error occurred while loading the gallery');
        }
    }

    /**
     * Get gallery images for a project
     *
     * @param int $projectId Project ID
     * @return array Gallery images
     */
    protected function getGalleryImages($projectId)
    {
        // Check if the project's uploads directory exists
        $uploadsDir = APP_ROOT . '/data/uploads/projects/' . $projectId;
        $images = [];

        if (is_dir($uploadsDir)) {
            // Get all image files in the directory
            $files = glob($uploadsDir . '/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE);

            foreach ($files as $file) {
                $filename = basename($file);
                $images[] = [
                    'id' => md5($filename), // Generate a simple ID for consistency
                    'filename' => $filename,
                    'path' => '/data/uploads/projects/' . $projectId . '/' . $filename,
                    'thumbnail' => '/data/uploads/thumbs/' . pathinfo($filename, PATHINFO_FILENAME) . '_small.' . pathinfo($filename, PATHINFO_EXTENSION),
                    'created_at' => date('Y-m-d H:i:s', filemtime($file)),
                    'is_featured' => false,
                    'description' => ''
                ];
            }
        }

        return $images;
    }

}