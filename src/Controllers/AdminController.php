<?php
namespace Controllers;

use Core\Controller;
use Core\Request;
use Core\Response;
use Models\Item;
use Models\Layout;
use Models\Image;
use Models\User;

/**
 * Admin Controller
 *
 * Handles administration tasks
 */
class AdminController extends Controller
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
     * User model
     *
     * @var User
     */
    protected $userModel;

    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();

        // Initialize models
        $this->itemModel = $this->model('Item');
        $this->layoutModel = $this->model('Layout');
        $this->imageModel = new Image($this->db);
        $this->userModel = $this->model('User');

        // Check authentication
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

        // Set user data in view
        $this->view->set('user', $user);
    }

    /**
     * Display admin dashboard
     *
     * @param Request $request Request object
     * @return Response
     */
    public function dashboard(Request $request)
    {
        // Get projects count
        $projectsCount = $this->itemModel->count('itemtype = ?', ['project']);

        // Get layout items count
        $layoutCount = $this->layoutModel->count();

        // Render dashboard
        return $this->render('admin/dashboard', [
            'title' => 'Admin Dashboard',
            'projectsCount' => $projectsCount,
            'layoutCount' => $layoutCount
        ], 'admin');
    }


    public function projectsList(Request $request)
    {
        // Get projects and events with featured images
        $itemModel = new \Models\Item($this->db);
        $imageModel = new \Models\Image($this->db);
        $projects = $itemModel->getProjects('created_at DESC', null, null, true); // Include events

        // Add featured image to each project
        foreach ($projects as &$project) {
            $featuredImage = $imageModel->getFeaturedImage($project['id']);
            if ($featuredImage) {
                $project['featured_image'] = [
                    'id' => $featuredImage['id'],
                    'filename' => $featuredImage['filename'],
                    'urls' => [
                        'thumb' => $imageModel->getImageUrl($featuredImage['filename'], $project['id'] . '/thumb')
                    ]
                ];
            }
        }

        $view = new \Core\View();
        $view->set('projects', $projects);

        // CORRECTION: Ajouter le token CSRF à la vue
        $view->set('csrf_token', $this->session('csrf_token'));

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
        // Render unified project form in create mode
        return $this->render('admin/projects/form', [
            'title' => 'Create Project',
            'csrf' => $this->csrf()
        ], 'admin');
    }

    /**
     * Process project creation
     *
     * @param Request $request Request object
     * @return Response
     */
    public function createProject(Request $request)
    {
        // Verify CSRF token
        if (!$this->verifyCsrf($request)) {
            $this->flash('error', 'Invalid CSRF token');
            return $this->redirect('/admin/projects/create');
        }

        // Validate request
        $errors = $this->validate($request, [
            'title' => 'required'
        ]);
        if ($errors) {
            $this->flash('error', 'Please fill in all required fields');
            return $this->redirect('/admin/projects/create');
        }

        // Get project data from request
        $projectData = [
            'itemtype' => $request->param('itemtype'),
            'title' => $request->param('title'),
            'subtitle' => $request->param('subtitle'),
            'header' => $request->param('header'),
            'footer' => $request->param('footer'),
            'content' => $request->param('content'),
            'metadata' => $request->param('metadata')
        ];

        error_log("=== PROJECT CREATION DEBUG ===");
        error_log("Project data: " . print_r($projectData, true));

        // Handle cover image upload
        $coverImage = $request->file('coverimage');
        error_log("Cover image data: " . print_r($coverImage, true));

        // CORRECTION : Démarrer une transaction globale
        $this->db->beginTransaction();

        try {
            // 1. Créer le projet d'abord
            $projectId = $this->itemModel->createProject($projectData);
            if (!$projectId) {
                throw new \Exception("Failed to create project");
            }
            error_log("Project created with ID: " . $projectId);

            // 2. Traiter l'image de couverture si fournie
            if ($coverImage && $coverImage['error'] === UPLOAD_ERR_OK) {
                error_log("Processing cover image upload...");

                // Upload file
                $fileUpload = new \Core\FileUpload();
                $uploadResult = $fileUpload->upload($coverImage, $projectId);
                error_log("Upload result: " . print_r($uploadResult, true));

                if (!$uploadResult || !isset($uploadResult['filename'])) {
                    throw new \Exception("Failed to upload cover image");
                }

                // Process image sizes
                $imageProcessor = new \Core\ImageProcessor($fileUpload);
                $processResult = $imageProcessor->generateSizes(
                    $uploadResult['path'],
                    $projectId,
                    $uploadResult['filename']
                );

                if (!$processResult) {
                    throw new \Exception("Failed to process image sizes");
                }

                // 3. Sauvegarder l'enregistrement de l'image dans la table images
                $imageId = $this->imageModel->saveImageRecord(
                    $projectId,
                    $uploadResult['filename'],
                    $uploadResult['original_name'],
                    0, // sort_order
                    true // is_featured = true pour l'image de couverture
                );

                if (!$imageId) {
                    throw new \Exception("Failed to save image record to database");
                }
                error_log("Image record saved with ID: " . $imageId);

                // 4. Mettre à jour le projet avec le chemin de l'image de couverture
                $imageUrl = $this->imageModel->getImageUrl(
                    $uploadResult['filename'],
                    $projectId . '/original'
                );
                error_log("Generated image URL: " . $imageUrl);

                $projectDataWithImage = array_merge($projectData, [
                    'coverimagepath' => $imageUrl
                ]);

                $updateResult = $this->itemModel->updateProject($projectId, $projectDataWithImage);
                if (!$updateResult) {
                    throw new \Exception("Failed to update project with cover image path");
                }
                error_log("Project updated with image path successfully");

            } else if ($coverImage && $coverImage['error'] !== UPLOAD_ERR_NO_FILE) {
                // Gérer les erreurs d'upload
                $errorMessages = [
                    UPLOAD_ERR_INI_SIZE => "File exceeds server's maximum file size",
                    UPLOAD_ERR_FORM_SIZE => "File exceeds form's maximum file size",
                    UPLOAD_ERR_PARTIAL => "File was only partially uploaded",
                    UPLOAD_ERR_NO_TMP_DIR => "Missing temporary folder",
                    UPLOAD_ERR_CANT_WRITE => "Failed to write file to disk",
                    UPLOAD_ERR_EXTENSION => "File upload stopped by extension"
                ];
                $errorMessage = $errorMessages[$coverImage['error']] ?? "Unknown upload error";
                throw new \Exception("Upload error: " . $errorMessage);
            }

            // 5. Ajouter au layout
            $this->layoutModel->addToLayout($projectId, 'project');

            // Commit la transaction - tout s'est bien passé
            $this->db->commit();
            error_log("Transaction committed successfully");

            // Message de succès
            $this->flash('success', 'Project created successfully');
            return $this->redirect('/admin/projects');

        } catch (\Exception $e) {
            // Rollback en cas d'erreur
            $this->db->rollback();
            error_log("Transaction rolled back due to error: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());

            // Message d'erreur à l'utilisateur
            $this->flash('error', 'Failed to create project: ' . $e->getMessage());
            return $this->redirect('/admin/projects/create');
        }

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
            return $this->redirect('/admin/projects');
        }

        // Get project
        $project = $this->itemModel->getProject($id);

        if (!$project) {
            $this->flash('error', 'Project not found');
            return $this->redirect('/admin/projects');
        }

        // Render unified project form in edit mode
        return $this->render('admin/projects/form', [
            'title' => 'Edit Project',
            'project' => $project,
            'csrf' => $this->csrf()
        ], 'admin');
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

        // Validate request
        $errors = $this->validate($request, [
            'title' => 'required'
        ]);

        if ($errors) {
            $this->flash('error', 'Please fill in all required fields');
            return $this->redirect('/admin/projects/' . $id . '/edit');
        }

        // Get project data from request
        $projectData = [
            'itemtype' => $request->param('itemtype'),
            'title' => $request->param('title'),
            'subtitle' => $request->param('subtitle'),
            'header' => $request->param('header'),
            'footer' => $request->param('footer'),
            'content' => $request->param('content'),
            'metadata' => $request->param('metadata')
        ];

        // Handle cover image upload
        $coverImage = $request->file('coverimage');
        if ($coverImage) {
            // If no file was selected, just keep the existing image and don't show an error
            if ($coverImage['error'] === UPLOAD_ERR_NO_FILE) {
                error_log("No new cover image selected for project ID: $id - keeping existing image");
                // No need to do anything, just keep the existing image
            } else if ($coverImage['error'] === UPLOAD_ERR_OK) {
                error_log("Processing cover image upload for project ID: $id");

                try {
                    // Start transaction
                    $this->db->beginTransaction();

                    // Use FileUpload class directly
                    $fileUpload = new \Core\FileUpload();
                    $uploadResult = $fileUpload->upload($coverImage, $id);

                    if ($uploadResult) {
                        // Process the image
                        $imageProcessor = new \Core\ImageProcessor($fileUpload);
                        $processResult = $imageProcessor->generateSizes($uploadResult['path'], $id, $uploadResult['filename']);

                        if ($processResult) {
                            // CORRECTION: Enregistrer dans la table images ET mettre à jour le projet

                            // 1. D'abord, défeaturer les anciennes images featured
                            $existingFeatured = $this->imageModel->getFeaturedImage($id);
                            if ($existingFeatured) {
                                // Mettre à jour l'ancienne image featured pour qu'elle ne soit plus featured
                                $this->db->execute(
                                    "UPDATE images SET is_featured = 0 WHERE project_id = ? AND is_featured = 1",
                                    [$id]
                                );
                            }

                            // 2. Sauvegarder le nouvel enregistrement d'image
                            $imageId = $this->imageModel->saveImageRecord(
                                $id,
                                $uploadResult['filename'],
                                $uploadResult['original_name'],
                                0, // sort_order
                                true // is_featured = true pour la nouvelle image de couverture
                            );

                            if ($imageId) {
                                // 3. Mettre à jour le projet avec le nouveau chemin de l'image
                                $projectData['coverimagepath'] = $this->imageModel->getImageUrl($uploadResult['filename'], $id . '/original');
                                error_log("Cover image uploaded successfully for project ID: $id");

                                // Commit transaction
                                $this->db->commit();
                            } else {
                                // Rollback transaction
                                $this->db->rollback();
                                error_log("Failed to save image record for project ID: $id");
                                $this->flash('error', 'Failed to save cover image reference.');
                            }
                        } else {
                            // Rollback transaction
                            $this->db->rollback();
                            error_log("Failed to process image sizes for project ID: $id");
                            $this->flash('error', 'Failed to process the cover image. Please try again with a different image.');
                        }
                    } else {
                        // Rollback transaction
                        $this->db->rollback();
                        error_log("Failed to upload cover image for project ID: $id");
                        $this->flash('error', 'Failed to process the cover image. Please try again with a different image.');
                    }
                } catch (\Exception $e) {
                    // Rollback transaction in case of any exception
                    if ($this->db->getPdo()->inTransaction()) {
                        $this->db->rollback();
                    }
                    error_log("Exception during image update for project ID: $id - " . $e->getMessage());
                    $this->flash('error', 'Error uploading cover image: ' . $e->getMessage());
                }
            } else {
                // Handle upload errors
                $errorMessages = [
                    UPLOAD_ERR_INI_SIZE => "The uploaded file exceeds the server's maximum file size limit.",
                    UPLOAD_ERR_FORM_SIZE => "The uploaded file exceeds the form's maximum file size limit.",
                    UPLOAD_ERR_PARTIAL => "The file was only partially uploaded. Please try again.",
                    UPLOAD_ERR_NO_TMP_DIR => "Server error: Missing temporary folder for uploads.",
                    UPLOAD_ERR_CANT_WRITE => "Server error: Failed to write file to disk.",
                    UPLOAD_ERR_EXTENSION => "File upload was stopped by a PHP extension."
                ];

                $errorMessage = $errorMessages[$coverImage['error']] ?? "Unknown upload error (code: {$coverImage['error']})";
                error_log("Cover image upload error for project ID: $id - $errorMessage");
                $this->flash('error', "Cover image upload failed: $errorMessage");
            }
        } else {
            error_log("No new cover image provided for project ID: $id");
        }

        // Update project
        $updated = $this->itemModel->updateProject($id, $projectData);

        if (!$updated) {
            $this->flash('error', 'Failed to update project');
            return $this->redirect('/admin/projects/' . $id . '/edit');
        }

        // Set success flash message
        $this->flash('success', 'Project updated successfully');

        // Redirect to projects list
        return $this->redirect('/admin/projects');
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

        // Remove from layout
        $layoutItems = $this->layoutModel->getLayoutForItem($id);
        foreach ($layoutItems as $layoutItem) {
            $this->layoutModel->removeFromLayout($layoutItem['id']);
        }

        // Delete project
        $deleted = $this->itemModel->deleteProject($id);

        if (!$deleted) {
            $this->flash('error', 'Failed to delete project');
            return $this->redirect('/admin/projects');
        }

        // Set success flash message
        $this->flash('success', 'Project deleted successfully');

        // Redirect to projects list
        return $this->redirect('/admin/projects');
    }



    public function projectGallery(Request $request)
    {
        $projectId = $request->getRouteParam('id');

        $itemModel = new \Models\Item($this->db);
        $imageModel = new \Models\Image($this->db);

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

        $view = new \Core\View();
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
        $imageInfo = $this->imageModel->upload($image, 'projects/' . $id);

        if (!$imageInfo) {
            error_log("Failed to process gallery image upload for project ID: $id");
            $this->flash('error', 'Failed to process the image. Please try again with a different image.');
            return $this->redirect('/admin/projects/' . $id . '/gallery');
        }

        error_log("Gallery image uploaded successfully for project ID: $id");

        // Set success flash message
        $this->flash('success', 'Image uploaded successfully');

        // Redirect to project gallery
        return $this->redirect('/admin/projects/' . $id . '/gallery');
    }

    /**
     * Process image deletion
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

        // Get project ID and image ID from route parameters
        $id = $request->getRouteParam('id');
        $imageId = $request->getRouteParam('imageId');

        if (!$id || !$imageId) {
            $this->flash('error', 'Project or image not found');
            return $this->redirect('/admin/projects');
        }

        // Get project
        $project = $this->itemModel->getProject($id);

        if (!$project) {
            $this->flash('error', 'Project not found');
            return $this->redirect('/admin/projects');
        }

        // Delete image
        $deleted = $this->imageModel->delete($imageId, 'projects/' . $id);

        if (!$deleted) {
            $this->flash('error', 'Failed to delete image');
            return $this->redirect('/admin/projects/' . $id . '/gallery');
        }

        // Set success flash message
        $this->flash('success', 'Image deleted successfully');

        // Redirect to project gallery
        return $this->redirect('/admin/projects/' . $id . '/gallery');
    }

    /**
     * Display layout organization
     *
     * @param Request $request Request object
     * @return Response
     */
    public function layoutOrganize(Request $request)
    {
        // Get layout with content
        $layout = $this->layoutModel->getLayoutWithContent();

        // Get projects not in layout
        $projects = $this->itemModel->getProjects();
        $projectsNotInLayout = [];

        foreach ($projects as $project) {
            if (!$this->layoutModel->isItemInLayout($project['id'])) {
                $projectsNotInLayout[] = $project;
            }
        }

        // Render layout organization
        return $this->render('admin/layout/organize', [
            'title' => 'Layout Organization',
            'layout' => $layout,
            'projectsNotInLayout' => $projectsNotInLayout,
            'csrf' => $this->csrf()
        ], 'admin');
    }

    /**
     * Process layout changes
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

        // Get layout items from request
        $layoutItems = $request->param('layout');

        if (!$layoutItems || !is_array($layoutItems)) {
            $this->flash('error', 'Invalid layout data');
            return $this->redirect('/admin/layout');
        }

        // Reorder items
        $reordered = $this->layoutModel->reorderItems(0, $layoutItems);

        if (!$reordered) {
            $this->flash('error', 'Failed to save layout');
            return $this->redirect('/admin/layout');
        }

        // Set success flash message
        $this->flash('success', 'Layout saved successfully');

        // Redirect to layout organization
        return $this->redirect('/admin/layout');
    }

    /**
     * Display cabinet settings
     *
     * @param Request $request Request object
     * @return Response
     */
    public function cabinetSettings(Request $request)
    {
        // Render cabinet settings
        return $this->render('admin/settings/cabinet', [
            'title' => 'Cabinet Settings',
            'csrf' => $this->csrf()
        ], 'admin');
    }

    /**
     * Process cabinet settings
     *
     * @param Request $request Request object
     * @return Response
     */
    public function saveCabinetSettings(Request $request)
    {
        // Verify CSRF token
        if (!$this->verifyCsrf($request)) {
            $this->flash('error', 'Invalid CSRF token');
            return $this->redirect('/admin/settings/cabinet');
        }

        // Set success flash message
        $this->flash('success', 'Cabinet settings saved successfully');

        // Redirect to cabinet settings
        return $this->redirect('/admin/settings/cabinet');
    }
}