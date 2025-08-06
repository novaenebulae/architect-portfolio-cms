<?php
namespace Controllers;

use Core\Controller;
use Core\Request;
use Core\Response;
use Models\Item;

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
    public function index(Request $request)
    {
        try {
            // Get projects for the home page
            $projects = [];
            
            // If database is available, try to get projects
            if ($this->db) {
                // Create Item model
                $itemModel = $this->model('Item');
                
                // Get projects
                $projects = $itemModel->findBy('itemtype', 'project', 'created_at DESC');
            }
            
            // Render the home view
            return $this->render('public/home', [
                'title' => 'Home',
                'projects' => $projects
            ]);
        } catch (\Exception $e) {
            // Log the error
            error_log("Error in HomeController::index: " . $e->getMessage());
            
            // Return a simple response if there's an error
            return (new Response())->html('<h1>Welcome to Architect Portfolio CMS</h1><p>The application is being set up.</p>');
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
        } catch (\Exception $e) {
            // Log the error
            error_log("Error in HomeController::show: " . $e->getMessage());
            
            // Return a server error response
            return $this->serverError('An error occurred while loading the project');
        }
    }
    
    /**
     * Display a project gallery
     *
     * @param Request $request Request object
     * @return Response
     */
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
            
            // Get gallery images
            $images = [];
            
            // In a real application, we would get the images from a database or file system
            // For now, we'll just return a simple response
            
            // Render the gallery view
            return $this->render('public/gallery', [
                'title' => $project['title'] . ' - Gallery',
                'project' => $project,
                'images' => $images
            ]);
        } catch (\Exception $e) {
            // Log the error
            error_log("Error in HomeController::gallery: " . $e->getMessage());
            
            // Return a server error response
            return $this->serverError('An error occurred while loading the gallery');
        }
    }
}