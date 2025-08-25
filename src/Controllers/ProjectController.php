<?php
namespace Controllers;

use Core\Controller;
use Core\Request;
use Core\Response;
use Exception;
use Models\Image;
use Models\Item;
use Models\Layout;
use Models\User;
use Models\Cabinet;

/**
 * Project Controller
 * 
 * Handles project display on the public-facing side
 */
class ProjectController extends Controller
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
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();
        
        // Initialize models
        $this->itemModel = $this->model('Item');
        $this->layoutModel = $this->model('Layout');
        $this->imageModel = $this->model('Image');
    }
    
    /**
     * Display a project
     *
     * @param Request $request Request object
     * @return Response
     */
    public function show(Request $request)
    {
        // Get project ID from route parameter
        $id = $request->getRouteParam('id');
        
        if (!$id) {
            return $this->notFound('Project not found');
        }
        
        // Get project
        $project = $this->itemModel->getProject($id);
        
        if (!$project) {
            return $this->notFound('Project not found');
        }
        
        // Parse metadata if present
        if (isset($project['metadata']) && !empty($project['metadata'])) {
            $project = $this->itemModel->parseMetadata($project);
        }
        
        // Fix cover image path if it's in the old format
        if (!empty($project['coverimagepath'])) {
            // Initialize Image model if not already done
            if (!isset($this->imageModel)) {
                $this->imageModel = $this->model('Image');
            }
            
            // Check if the path is in the old format (doesn't match the new URL pattern)
            if (strpos($project['coverimagepath'], '/data/uploads/') === 0) {
                // Extract the filename and project ID from the path
                $pathParts = explode('/', $project['coverimagepath']);
                $filename = end($pathParts);
                
                // Generate the new URL using the Image model
                $project['coverimagepath'] = $this->imageModel->getImageUrl($filename, $id . '/original');
            }
        }

        // Get project-specific layout tiles (where projectid = $id)
        $layoutTiles = $this->layoutModel->getForPage($id);
        
        // Get project gallery images for masonry tiles
        $projectImages = $this->getGalleryImages($id);
        
        // Get cabinet information for navigation using the Cabinet model
        $cabinetInfo = null;
        try {
            $cabinetModel = new Cabinet($this->db);
            $cabinetInfo = $cabinetModel->getAllInformation();
        } catch (Exception $e) {
            error_log("Warning: Could not load cabinet info: " . $e->getMessage());
            
            // Create default cabinet info if loading fails
            $cabinetInfo = [
                'name' => 'Architecture Studio',
                'address' => '',
                'phone' => '',
                'email' => '',
                'description' => '',
                'logo_url' => 'public/assets/logo.png'
            ];
        }
        
        // Render project view with masonry data
        return $this->render('public/project', [
            'title' => $project['title'] . ' - ' . ($cabinetInfo['name'] ?? 'Architect Portfolio'),
            'description' => $project['subtitle'] ?? $project['description'] ?? 'Architecture project showcase',
            'architect_name' => $cabinetInfo['name'] ?? 'Architect',
            'current_url' => $request->getUri(),
            'project' => $project,
            'layout_tiles' => $layoutTiles,
            'project_images' => $projectImages,
            'cabinet_info' => $cabinetInfo
        ]);
    }
    
    /**
     * Display a project gallery
     *
     * @param Request $request Request object
     * @return Response
     */
    public function gallery(Request $request)
    {
        // Get project ID from route parameter
        $id = $request->getRouteParam('id');
        
        if (!$id) {
            return $this->notFound('Project not found');
        }
        
        // Get project
        $project = $this->itemModel->getProject($id);
        
        if (!$project) {
            return $this->notFound('Project not found');
        }
        
        // Parse metadata if present
        if (isset($project['metadata']) && !empty($project['metadata'])) {
            $project = $this->itemModel->parseMetadata($project);
        }
        
        // Fix cover image path if it's in the old format
        if (!empty($project['coverimagepath'])) {
            // Initialize Image model if not already done
            if (!isset($this->imageModel)) {
                $this->imageModel = $this->model('Image');
            }
            
            // Check if the path is in the old format (doesn't match the new URL pattern)
            if (strpos($project['coverimagepath'], '/data/uploads/') === 0) {
                // Extract the filename and project ID from the path
                $pathParts = explode('/', $project['coverimagepath']);
                $filename = end($pathParts);
                
                // Generate the new URL using the Image model
                $project['coverimagepath'] = $this->imageModel->getImageUrl($filename, $id . '/original');
            }
        }
        
        // Get gallery images
        $images = $this->getGalleryImages($id);
        
        // Render gallery view
        return $this->render('public/gallery', [
            'title' => $project['title'] . ' - Gallery',
            'project' => $project,
            'images' => $images
        ]);
    }
    
    /**
     * Get related projects
     *
     * @param array $project Current project
     * @param int $limit Number of related projects to get
     * @return array Related projects
     */
    protected function getRelatedProjects($project, $limit = 3)
    {
        // Get all projects
        $projects = $this->itemModel->getProjects();
        
        // Filter out current project
        $relatedProjects = array_filter($projects, function($item) use ($project) {
            return $item['id'] !== $project['id'];
        });
        
        // Limit the number of related projects
        return array_slice($relatedProjects, 0, $limit);
    }

    /**
     * Get gallery images for a project
     *
     * @param int $projectId Project ID
     * @return array Gallery images
     */
    protected function getGalleryImages($projectId)
    {
        $images = [];

        // Initialize Image model if not already done
        if (!isset($this->imageModel)) {
            $this->imageModel = $this->model('Image');
        }

        // Check the original folder for images (c'est là où sont stockées vos images)
        $originalDir = APP_ROOT . '/data/uploads/projects/' . $projectId . '/original';

        // Check if directory exists
        if (!is_dir($originalDir)) {
            error_log("ProjectController: Gallery directory not found: " . $originalDir);
        }

        if (is_dir($originalDir)) {
            // Get all image files in the original directory
            $files = glob($originalDir . '/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE);


            foreach ($files as $file) {
                $filename = basename($file);

                // Use the Image model to generate URLs
                $originalUrl = $this->imageModel->getImageUrl($filename, $projectId . '/original');
                $mediumUrl = $this->imageModel->getImageUrl($filename, $projectId . '/medium');
                $thumbUrl = $this->imageModel->getImageUrl($filename, $projectId . '/thumb');

                // Check if WebP versions exist
                $filenameWithoutExt = pathinfo($filename, PATHINFO_FILENAME);
                $webpFilename = $filenameWithoutExt . '.webp';

                $webpOriginalPath = APP_ROOT . '/data/uploads/projects/' . $projectId . '/original/' . $webpFilename;
                $webpMediumPath = APP_ROOT . '/data/uploads/projects/' . $projectId . '/medium/' . $webpFilename;
                $webpThumbPath = APP_ROOT . '/data/uploads/projects/' . $projectId . '/thumb/' . $webpFilename;

                // Generate WebP URLs if the files exist
                $webpOriginalUrl = file_exists($webpOriginalPath) ? $this->imageModel->getImageUrl($webpFilename, $projectId . '/original') : null;
                $webpMediumUrl = file_exists($webpMediumPath) ? $this->imageModel->getImageUrl($webpFilename, $projectId . '/medium') : null;
                $webpThumbUrl = file_exists($webpThumbPath) ? $this->imageModel->getImageUrl($webpFilename, $projectId . '/thumb') : null;

                $imageData = [
                    'id' => md5($filename . $projectId),
                    'filename' => $filename,
                    'path' => $originalUrl,
                    'thumbnail' => $thumbUrl,
                    'urls' => [
                        'original' => $originalUrl,
                        'medium' => $mediumUrl,
                        'thumb' => $thumbUrl,
                        'original_webp' => $webpOriginalUrl,
                        'medium_webp' => $webpMediumUrl,
                        'thumb_webp' => $webpThumbUrl
                    ],
                    'created_at' => date('Y-m-d H:i:s', filemtime($file)),
                    'is_featured' => false,
                    'description' => ''
                ];


                $images[] = $imageData;
            }
        }

        return $images;
    }

}