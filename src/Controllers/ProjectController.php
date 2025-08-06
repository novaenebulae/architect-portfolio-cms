<?php
namespace Controllers;

use Core\Controller;
use Core\Request;
use Core\Response;
use Models\Item;
use Models\Layout;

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
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();
        
        // Initialize models
        $this->itemModel = $this->model('Item');
        $this->layoutModel = $this->model('Layout');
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
        
        // Get related projects
        $relatedProjects = $this->getRelatedProjects($project);
        
        // Render project view
        return $this->render('public/project', [
            'title' => $project['title'],
            'project' => $project,
            'relatedProjects' => $relatedProjects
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
        // In a real implementation, this would fetch images from a database or directory
        // For now, we'll return a placeholder array
        
        // Check if the project's uploads directory exists
        $uploadsDir = APP_ROOT . '/data/uploads/projects/' . $projectId;
        $images = [];
        
        if (is_dir($uploadsDir)) {
            // Get all image files in the directory
            $files = glob($uploadsDir . '/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE);
            
            foreach ($files as $file) {
                $filename = basename($file);
                $images[] = [
                    'filename' => $filename,
                    'path' => '/data/uploads/projects/' . $projectId . '/' . $filename,
                    'thumbnail' => '/data/uploads/thumbs/' . pathinfo($filename, PATHINFO_FILENAME) . '_small.' . pathinfo($filename, PATHINFO_EXTENSION)
                ];
            }
        }
        
        return $images;
    }
}