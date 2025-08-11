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
use Models\Layout;

/**
 * Admin Project Controller
 *
 * Handles project management in the admin area
 */
class AdminProjectController extends Controller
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
     * Layout model
     *
     * @var Layout
     */
    protected $layoutModel;

    /**
     * User model
     *
     * @var \Models\User
     */
    protected $userModel;

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        $this->itemModel = new Item($this->db);
        $this->imageModel = new Image($this->db);
        $this->layoutModel = new Layout($this->db);
        $this->userModel = $this->model('User');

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
    }

    /**
     * Display projects list
     *
     * @param Request $request Request object
     * @return Response
     */
    public function projectsList(Request $request)
    {
        // Get all projects
        $projects = $this->itemModel->getProjects();

        // Add featured images to each project
        foreach ($projects as &$project) {
            $featuredImage = $this->imageModel->getFeaturedImage($project['id']);
            if ($featuredImage) {
                $project['featured_image'] = $featuredImage;
                // Add URLs for the featured image
                $project['featured_image']['urls'] = [
                    'original' => $this->imageModel->getImageUrl($featuredImage['filename'], $project['id'] . '/original'),
                    'medium' => $this->imageModel->getImageUrl($featuredImage['filename'], $project['id'] . '/medium'),
                    'thumb' => $this->imageModel->getImageUrl($featuredImage['filename'], $project['id'] . '/thumb')
                ];
            } else {
                $project['featured_image'] = null;
            }
        }

        // Render view
        $view = new View();
        $view->set('projects', $projects);

        return (new Response())->html($view->render('admin/projects/index', 'admin'));
    }

    /**
     * Display create project form
     *
     * @param Request $request Request object
     * @return Response
     */
    public function createProjectForm(Request $request)
    {
        $view = new View();
        // Initialiser des variables vides pour la galerie
        $view->set('images', []); // Galerie vide pour la création
        return (new Response())->html($view->render('admin/projects/form', 'admin'));
    }

    /**
     * Process project creation
     *
     * @param Request $request Request object
     * @return Response
     */
    public function createProject(Request $request)
    {
        error_log("AdminProjectController::createProject - Début");

        // Verify CSRF token
        if (!$this->verifyCsrf($request)) {
            error_log("CSRF token invalid");
            $this->flash('error', 'Invalid CSRF token');
            header('Location: /admin/projects/create');
            exit;
        }

        // Basic validation
        $title = trim($request->param('title'));
        $itemtype = $request->param('itemtype') ?: 'project';

        error_log("Title: " . $title . ", Type: " . $itemtype);

        if (empty($title)) {
            error_log("Title is empty");
            $this->flash('error', 'Title is required');
            header('Location: /admin/projects/create');
            exit;
        }

        // Get project data from request
        $projectData = [
            'itemtype' => $itemtype,
            'title' => $title,
            'subtitle' => trim($request->param('subtitle') ?: ''),
            'header' => trim($request->param('header') ?: ''),
            'footer' => trim($request->param('footer') ?: ''),
            'content' => trim($request->param('content') ?: ''),
            'metadata' => trim($request->param('metadata') ?: ''),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];

        error_log("Project data: " . json_encode($projectData));

        // Commencer une transaction pour la création complète
        $this->db->beginTransaction();

        try {
            // Create the project
            $projectId = $this->itemModel->createProject($projectData);
            error_log("Project creation result: " . var_export($projectId, true));

            if (!$projectId) {
                throw new Exception("Failed to create project - no ID returned");
            }

            error_log("Project created successfully with ID: " . $projectId);

            // Verify the project was actually created
            $createdProject = $this->itemModel->getProject($projectId);
            if (!$createdProject) {
                error_log("Project creation verification failed - project not found after creation");
                throw new Exception("Project creation verification failed");
            }

            error_log("Project verification successful: " . json_encode($createdProject));

            // Traiter les images si elles sont présentes
            $uploadedImages = [];
            if (!empty($_FILES['project_images']) && !empty($_FILES['project_images']['name'][0])) {
                error_log("Images trouvées dans la création du projet");

                $uploadedImages = $this->processProjectImages($_FILES['project_images'], $projectId);
                if (!empty($uploadedImages)) {
                    error_log("Images traitées avec succès: " . count($uploadedImages) . " images");
                }
            }

            // Add the project to the homepage layout automatically
            $layoutModel = $this->model('Layout');
            $layoutId = $layoutModel->add(0, 'project', $projectId); // 0 = homepage
            
            if ($layoutId) {
                error_log("Project added to homepage layout successfully with layout ID: " . $layoutId);
            } else {
                error_log("Failed to add project to homepage layout");
            }

            // Commit de la transaction - tout s'est bien passé
            $this->db->commit();

            // Message de succès
            if (!empty($uploadedImages)) {
                $this->flash('success', 'Project created successfully with ' . count($uploadedImages) . ' images and added to homepage');
            } else {
                $this->flash('success', 'Project created successfully and added to homepage');
            }

            // Rediriger vers l'édition du projet pour permettre l'ajout d'images si nécessaire
            error_log("Redirecting to /admin/projects/{$projectId}/edit");
            header("Location: /admin/projects/{$projectId}/edit");
            exit;

        } catch (Exception $e) {
            // Rollback en cas d'erreur
            $this->db->rollback();
            error_log("AdminProjectController: Project creation failed: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            $this->flash('error', 'Failed to create project: ' . $e->getMessage());
            header('Location: /admin/projects/create');
            exit;
        }
    }

    /**
     * Process images during project creation (version améliorée)
     *
     * @param array $files Files from $_FILES['project_images']
     * @param int $projectId Project ID
     * @return array Array of processed image results
     */
    protected function processProjectImages($files, $projectId)
    {
        $uploadedImages = [];

        try {
            // Restructurer les fichiers
            $restructuredFiles = $this->restructureFilesForProjectCreation($files);

            if (empty($restructuredFiles)) {
                error_log("Aucun fichier valide trouvé après restructuration");
                return $uploadedImages;
            }

            // Augmenter la limite à 30 fichiers
            if (count($restructuredFiles) > 30) {
                $restructuredFiles = array_slice($restructuredFiles, 0, 30);
                error_log("Limitation à 30 images lors de la création du projet");
            }

            $fileUpload = new FileUpload();
            $imageProcessor = new ImageProcessor($fileUpload);

            foreach ($restructuredFiles as $index => $file) {
                try {
                    // Ignorer les fichiers avec des erreurs
                    if ($file['error'] !== UPLOAD_ERR_OK) {
                        error_log("Fichier ignoré à cause d'une erreur d'upload: " . $file['name'] . " (erreur: " . $file['error'] . ")");
                        continue;
                    }

                    // Valider le fichier
                    if (!$fileUpload->validateImageFile($file)) {
                        error_log("Validation échouée pour: " . $file['name']);
                        continue;
                    }

                    // Uploader le fichier
                    $uploadResult = $fileUpload->upload($file, $projectId);
                    if (!$uploadResult) {
                        error_log("Upload échoué pour: " . $file['name']);
                        continue;
                    }

                    // Traiter l'image
                    $processResult = $imageProcessor->generateSizes(
                        $uploadResult['path'],
                        $projectId,
                        $uploadResult['filename']
                    );

                    if (!$processResult) {
                        // Nettoyer le fichier original en cas d'échec du traitement
                        if (file_exists($uploadResult['path'])) {
                            unlink($uploadResult['path']);
                        }
                        error_log("Traitement de l'image échoué pour: " . $uploadResult['filename']);
                        continue;
                    }

                    // Sauvegarder en base de données
                    // La première image est marquée comme featured
                    $isFeatured = ($index === 0 && empty($uploadedImages));

                    $imageId = $this->imageModel->saveImageRecord(
                        $projectId,
                        $uploadResult['filename'],
                        $file['name'],
                        $index, // sort_order
                        $isFeatured
                    );

                    if ($imageId) {
                        $uploadedImages[] = [
                            'id' => $imageId,
                            'filename' => $uploadResult['filename'],
                            'original_name' => $file['name'],
                            'is_featured' => $isFeatured
                        ];

                        error_log("Image traitée avec succès: " . $uploadResult['filename'] . ($isFeatured ? ' (featured)' : ''));
                    } else {
                        error_log("Échec de la sauvegarde en base pour: " . $uploadResult['filename']);
                        // Nettoyer les fichiers
                        $fileUpload->deleteImage($projectId, $uploadResult['filename']);
                    }

                } catch (Exception $e) {
                    error_log("Erreur lors du traitement du fichier " . $file['name'] . ": " . $e->getMessage());
                    continue;
                }
            }

        } catch (Exception $e) {
            error_log("Erreur lors du traitement des images de création: " . $e->getMessage());
        }

        return $uploadedImages;
    }

    /**
     * Restructure files array for project creation (version améliorée)
     *
     * @param array $files Files array from $_FILES
     * @return array Restructured files array
     */
    protected function restructureFilesForProjectCreation($files)
    {
        $result = [];

        if (isset($files['name']) && is_array($files['name'])) {
            for ($i = 0; $i < count($files['name']); $i++) {
                // Ignorer les fichiers vides ou avec des erreurs critiques
                if (empty($files['name'][$i])) {
                    continue;
                }

                // Inclure même les fichiers avec des erreurs pour les traiter individuellement
                $result[] = [
                    'name' => $files['name'][$i],
                    'type' => $files['type'][$i],
                    'tmp_name' => $files['tmp_name'][$i],
                    'error' => $files['error'][$i],
                    'size' => $files['size'][$i],
                ];
            }
        }

        return $result;
    }

    /**
     * Display edit project form
     *
     * @param Request $request Request object
     * @return Response
     */
    public function editProjectForm(Request $request)
    {
        // Get project ID from route parameter
        $id = $request->getRouteParam('id');

        if (!$id) {
            $this->flash('error', 'Project not found');
            header('Location: /admin/projects');
            exit;
        }

        // Get project
        $project = $this->itemModel->getProject($id);

        if (!$project) {
            $this->flash('error', 'Project not found');
            header('Location: /admin/projects');
            exit;
        }

        // Get featured image for the project
        $featuredImage = $this->imageModel->getFeaturedImage($id);
        if ($featuredImage) {
            $project['featured_image'] = $featuredImage;
            // Add URLs for the featured image
            $project['featured_image']['urls'] = [
                'original' => $this->imageModel->getImageUrl($featuredImage['filename'], $id . '/original'),
                'medium' => $this->imageModel->getImageUrl($featuredImage['filename'], $id . '/medium'),
                'thumb' => $this->imageModel->getImageUrl($featuredImage['filename'], $id . '/thumb')
            ];
        } else {
            $project['featured_image'] = null;
        }

        // Get all images for the project (for gallery section)
        $images = $this->imageModel->getProjectImages($id);

        // Add URLs to each image
        foreach ($images as &$image) {
            $image['urls'] = [
                'original' => $this->imageModel->getImageUrl($image['filename'], $id . '/original'),
                'medium' => $this->imageModel->getImageUrl($image['filename'], $id . '/medium'),
                'thumb' => $this->imageModel->getImageUrl($image['filename'], $id . '/thumb')
            ];
        }

        // Render view
        $view = new View();
        $view->set('project', $project);
        $view->set('images', $images);
        $view->set('edit', true);

        return (new Response())->html($view->render('admin/projects/form', 'admin'));
    }

    /**
     * Process project update
     *
     * @param Request $request Request object
     * @return Response
     */
    public function updateProject(Request $request)
    {
        // Verify CSRF token
        if (!$this->verifyCsrf($request)) {
            $this->flash('error', 'Invalid CSRF token');
            header('Location: /admin/projects');
            exit;
        }

        // Get project ID from route parameter
        $id = $request->getRouteParam('id');

        if (!$id) {
            $this->flash('error', 'Project not found');
            header('Location: /admin/projects');
            exit;
        }

        // Get project
        $project = $this->itemModel->getProject($id);

        if (!$project) {
            $this->flash('error', 'Project not found');
            header('Location: /admin/projects');
            exit;
        }

        // Basic validation
        $title = trim($request->param('title'));
        if (empty($title)) {
            $this->flash('error', 'Title is required');
            header('Location: /admin/projects/' . $id . '/edit');
            exit;
        }

        // Get project data from request (sans coverimagepath)
        $projectData = [
            'itemtype' => $request->param('itemtype') ?: 'project',
            'title' => $title,
            'subtitle' => trim($request->param('subtitle') ?: ''),
            'header' => trim($request->param('header') ?: ''),
            'footer' => trim($request->param('footer') ?: ''),
            'content' => trim($request->param('content') ?: ''),
            'metadata' => trim($request->param('metadata') ?: ''),
            'updated_at' => date('Y-m-d H:i:s')
        ];

        try {
            // Update the project
            $updateResult = $this->itemModel->updateProject($id, $projectData);
            if (!$updateResult) {
                throw new Exception("Failed to update project");
            }

            // Success message
            $this->flash('success', 'Project updated successfully');
            header('Location: /admin/projects/' . $id . '/edit'); // Rediriger vers l'édition pour voir la galerie
            exit;

        } catch (Exception $e) {
            error_log("AdminProjectController: Project update failed: " . $e->getMessage());
            $this->flash('error', 'Failed to update project: ' . $e->getMessage());
            header('Location: /admin/projects/' . $id . '/edit');
            exit;
        }
    }

    /**
     * Process project deletion
     *
     * @param Request $request Request object
     * @return Response
     */
    public function deleteProject(Request $request)
    {
        // Verify CSRF token
        if (!$this->verifyCsrf($request)) {
            $this->flash('error', 'Invalid CSRF token');
            header('Location: /admin/projects');
            exit;
        }

        // Get project ID from route parameter
        $id = $request->getRouteParam('id');

        if (!$id) {
            $this->flash('error', 'Project not found');
            header('Location: /admin/projects');
            exit;
        }

        // Get project
        $project = $this->itemModel->getProject($id);

        if (!$project) {
            $this->flash('error', 'Project not found');
            header('Location: /admin/projects');
            exit;
        }

        try {
            // Delete project images and gallery files
            $images = $this->imageModel->getProjectImages($id);
            $fileUpload = new FileUpload();

            if ($images) {
                foreach ($images as $image) {
                    // Delete image files from filesystem (individual files)
                    $fileUpload->deleteImage($id, $image['filename']);

                    // Delete image record from database
                    $this->imageModel->deleteImageRecord($image['id']);
                }
            }

            // Delete the entire project directory and all remaining files
            $directoryDeleted = $fileUpload->deleteProjectDirectory($id);

            if (!$directoryDeleted) {
                error_log("Warning: Failed to completely delete project directory for project $id");
                // Try to clean up empty directories as fallback
                $fileUpload->cleanupEmptyDirectories($id);
            }

            // Delete all layout entries for this project (where project is the item)
            $layoutEntries = $this->layoutModel->getLayoutForItem($id);
            foreach ($layoutEntries as $layoutEntry) {
                $this->layoutModel->deleteLayoutEntry($layoutEntry['id']);
            }
            
            // Delete all text tiles that are on this project's layout page
            $projectLayoutItems = $this->layoutModel->getForPage($id);
            foreach ($projectLayoutItems as $layoutItem) {
                if ($layoutItem['itemtype'] === 'text' && $layoutItem['itemid']) {
                    // Delete the text item from the item table
                    $this->itemModel->delete($layoutItem['itemid']);
                    // Delete the layout entry
                    $this->layoutModel->deleteLayoutEntry($layoutItem['id']);
                }
            }

            // Delete the project from database
            $result = $this->itemModel->deleteProject($id);
            if (!$result) {
                throw new Exception("Failed to delete project from database");
            }

            // Success message
            if ($directoryDeleted) {
                $this->flash('success', 'Project and all related files deleted successfully');
            } else {
                $this->flash('success', 'Project deleted successfully (some files may remain)');
            }

            header('Location: /admin/projects');
            exit;

        } catch (Exception $e) {
            error_log("AdminProjectController: Project deletion failed: " . $e->getMessage());
            $this->flash('error', 'Failed to delete project: ' . $e->getMessage());
            header('Location: /admin/projects');
            exit;
        }
    }
}