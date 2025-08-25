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

class HomeController extends Controller
{
    public function index(Request $request)
    {
        try {
            $layoutTiles = [];
            $projects = [];
            $textItems = [];
            $cabinetInfo = [];

            if ($this->db) {
                $layoutModel = new Layout($this->db);
                $itemModel = $this->model('Item');
                $imageModel = new Image($this->db);

                // Get homepage layout tiles (parentitemid = 0)
                $layoutTiles = $layoutModel->getForPage(0);

                // Process each layout tile to get complete item data
                foreach ($layoutTiles as &$layoutTile) {
                    if (!empty($layoutTile['itemid'])) {
                        $item = $itemModel->find($layoutTile['itemid']);
                        if ($item) {
                            $layoutTile['item_data'] = $item;
                            
                            // Add image data for projects
                            if ($item['itemtype'] !== 'text') {
                                $featuredImage = $imageModel->getFeaturedImage($item['id']);
                                if ($featuredImage) {
                                    $layoutTile['item_data']['image_url'] = $imageModel->getImageUrl(
                                        $featuredImage['filename'],
                                        $item['id'] . '/medium'
                                    );
                                } elseif (!empty($item['coverimagepath'])) {
                                    $layoutTile['item_data']['image_url'] = $item['coverimagepath'];
                                } else {
                                    $layoutTile['item_data']['image_url'] = null;
                                }
                            }
                        }
                    }
                }

                // Get cabinet information with better error handling and defaults
                try {
                    $cabinetModel = new Cabinet($this->db);
                    $cabinetInfo = $cabinetModel->getAllInformation();

                    // Ensure we have the basic structure with defaults
                    if (empty($cabinetInfo) || !is_array($cabinetInfo)) {
                        $cabinetInfo = [];
                    }

                    // Set defaults if not present
                    $cabinetInfo = array_merge([
                        'basic' => [
                            'name' => 'Architecture Studio',
                            'founded' => ''
                        ],
                        'contact' => [
                            'address' => '',
                            'phone' => '',
                            'email' => ''
                        ],
                        'presentation' => [
                            'about' => [
                                'fr' => '',
                                'en' => ''
                            ]
                        ]
                    ], $cabinetInfo);

                    // Add logo URL with correct path
                    $cabinetInfo['logo_url'] = '/public/assets/logo.png';

                    error_log("Cabinet info loaded: " . json_encode($cabinetInfo));

                } catch (Exception $e) {
                    error_log("Warning: Could not load cabinet info: " . $e->getMessage());
                }

            } else {
                // Fallback when no database
                $cabinetInfo = [
                    'basic' => [
                        'name' => 'Architecture Studio',
                        'founded' => ''
                    ],
                    'contact' => [
                        'address' => '',
                        'phone' => '',
                        'email' => ''
                    ],
                    'presentation' => [
                        'about' => [
                            'fr' => '',
                            'en' => ''
                        ]
                    ],
                    'logo_url' => '/public/assets/logo.png'
                ];
            }

            // Ensure we always have cabinet info
            if (empty($cabinetInfo['basic']['name'])) {
                $cabinetInfo['basic']['name'] = 'Architecture Studio';
            }

            return $this->render('public/home', [
                'title' => $cabinetInfo['basic']['name'] ?? 'Architect Portfolio',
                'description' => $cabinetInfo['presentation']['about']['fr'] ?? 'Professional architect portfolio showcasing innovative design projects',
                'architect_name' => $cabinetInfo['basic']['name'] ?? 'Architect',
                'current_url' => $request->getUri(),
                'layout_tiles' => $layoutTiles,
                'cabinet_info' => $cabinetInfo
            ], 'app');

        } catch (Exception $e) {
            error_log("Error in HomeController::index: " . $e->getMessage());
            return (new Response())->html('<h1>The application is being set up.</h1><pre>' . $e->getMessage() . '</pre>');
        }
    }

    // Le reste des méthodes reste identique...

    public function show(Request $request)
    {
        try {
            $id = $request->getRouteParam('id');

            if (!$id) {
                return $this->notFound('Project not found');
            }

            $project = null;
            $projectImages = [];
            $layoutItems = [];
            $cabinetInfo = null;

            if ($this->db) {
                $itemModel = $this->model('Item');
                $imageModel = new Image($this->db);
                $layoutModel = new Layout($this->db);
                $cabinetModel = new Cabinet($this->db);

                $project = $itemModel->find($id);

                if (!$project) {
                    return $this->notFound('Project not found');
                }

                $projectImages = $imageModel->getProjectImages($id);

                foreach ($projectImages as &$image) {
                    $image['image_url'] = $imageModel->getImageUrl(
                        $image['filename'],
                        $id . '/medium'
                    );
                    $image['thumbnail_url'] = $imageModel->getImageUrl(
                        $image['filename'],
                        $id . '/small'
                    );
                    $image['full_url'] = $imageModel->getImageUrl(
                        $image['filename'],
                        $id . '/large'
                    );
                }

                $layoutItems = $layoutModel->getForPage($id);

                try {
                    $cabinetInfo = $cabinetModel->getAllInformation();
                } catch (Exception $e) {
                    error_log("Warning: Could not load cabinet info: " . $e->getMessage());
                    $cabinetInfo = [
                        'basic' => ['name' => 'Architecture Studio'],
                        'contact' => ['address' => '', 'phone' => '', 'email' => ''],
                        'logo_url' => '/public/assets/logo.png'
                    ];
                }
            }

            if (!$project) {
                return $this->notFound('Project not found');
            }

            return $this->render('public/project', [
                'title' => $project['title'] . ' - Project',
                'description' => $project['description'] ?? 'Project showcase',
                'architect_name' => $cabinetInfo['basic']['name'] ?? 'Architect',
                'current_url' => $request->getUri(),
                'project' => $project,
                'projectImages' => $projectImages,
                'layoutItems' => $layoutItems,
                'cabinet' => $cabinetInfo
            ], 'app');

        } catch (Exception $e) {
            error_log("Error in HomeController::show: " . $e->getMessage());
            return $this->serverError('An error occurred while loading the project');
        }
    }

    public function gallery(Request $request)
    {
        try {
            $id = $request->getRouteParam('id');

            if (!$id) {
                return $this->notFound('Project not found');
            }

            $project = null;

            if ($this->db) {
                $itemModel = $this->model('Item');
                $project = $itemModel->find($id);
            }

            if (!$project) {
                return $this->notFound('Project not found');
            }

            $images = $this->getGalleryImages($id);

            return $this->render('public/gallery', [
                'title' => $project['title'] . ' - Gallery',
                'project' => $project,
                'images' => $images
            ], 'app');

        } catch (Exception $e) {
            error_log("Error in HomeController::gallery: " . $e->getMessage());
            return $this->serverError('An error occurred while loading the gallery');
        }
    }

    protected function getGalleryImages($projectId)
    {
        $uploadsDir = APP_ROOT . '/data/uploads/projects/' . $projectId;
        $images = [];

        if (is_dir($uploadsDir)) {
            $files = glob($uploadsDir . '/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE);

            foreach ($files as $file) {
                $filename = basename($file);
                $images[] = [
                    'id' => md5($filename),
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