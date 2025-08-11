<?php
/**
 * Routes Configuration
 */

return [
    // Public routes (pour les visiteurs du site)
    'public' => [
        // Home page (masonry layout)
        '/' => [
            'controller' => 'HomeController',
            'action' => 'index',
            'method' => 'GET',
        ],

        // Serve uploaded files - CORRECTION: Capture tous les niveaux de chemin
        '/data/uploads/{path:.+}' => [
            'controller' => 'FileController',
            'action' => 'serveUploadedFile',
            'method' => 'GET',
        ],

        // Individual project page (affichage public)
        '/project/{id}' => [
            'controller' => 'ProjectController',
            'action' => 'show',
            'method' => 'GET',
        ],

        // Project gallery (affichage public)
        '/project/{id}/gallery' => [
            'controller' => 'ProjectController',
            'action' => 'gallery',
            'method' => 'GET',
        ],
    ],

    // Authentication routes
    'auth' => [
        // Login form
        'GET /auth/login' => [
            'controller' => 'AuthController',
            'action' => 'loginForm',
            'method' => 'GET',
        ],

        // Process login
        'POST /auth/login' => [
            'controller' => 'AuthController',
            'action' => 'login',
            'method' => 'POST',
        ],

        // Verify token
        '/auth/verify/{token}' => [
            'controller' => 'AuthController',
            'action' => 'verify',
            'method' => 'GET',
        ],

        // Logout
        '/auth/logout' => [
            'controller' => 'AuthController',
            'action' => 'logout',
            'method' => 'GET',
        ],
    ],

    // Admin routes (interface d'administration - retourne du HTML)
    'admin' => [
        // Dashboard
        '/admin' => [
            'controller' => 'Admin\\AdminController',
            'action' => 'dashboard',
            'method' => 'GET',
            'middleware' => ['auth', 'admin'],
        ],

        // Projects management
        '/admin/projects' => [
            'controller' => 'Admin\\AdminProjectController',
            'action' => 'projectsList',
            'method' => 'GET',
            'middleware' => ['auth', 'admin'],
        ],

        // Create project form
        '/admin/projects/create' => [
            'controller' => 'Admin\\AdminProjectController',
            'action' => 'createProjectForm',
            'method' => 'GET',
            'middleware' => ['auth', 'admin'],
        ],

        // Process project creation
        'POST /admin/projects/create' => [
            'controller' => 'Admin\\AdminProjectController',
            'action' => 'createProject',
            'method' => 'POST',
            'middleware' => ['auth', 'admin'],
        ],

        // Edit project form
        '/admin/projects/{id}/edit' => [
            'controller' => 'Admin\\AdminProjectController',
            'action' => 'editProjectForm',
            'method' => 'GET',
            'middleware' => ['auth', 'admin'],
        ],

        // Process project update
        'POST /admin/projects/{id}/edit' => [
            'controller' => 'Admin\\AdminProjectController',
            'action' => 'updateProject',
            'method' => 'POST',
            'middleware' => ['auth', 'admin'],
        ],

        // Delete project (form POST, pas AJAX)
        'POST /admin/projects/{id}/delete' => [
            'controller' => 'Admin\\AdminProjectController',
            'action' => 'deleteProject',
            'method' => 'POST',
            'middleware' => ['auth', 'admin'],
        ],

        // Project gallery management
        '/admin/projects/{id}/gallery' => [
            'controller' => 'Admin\\AdminGalleryController',
            'action' => 'projectGallery',
            'method' => 'GET',
            'middleware' => ['auth', 'admin'],
        ],

        // Upload image to project
        'POST /admin/projects/{id}/gallery/upload' => [
            'controller' => 'Admin\\AdminGalleryController',
            'action' => 'uploadImage',
            'method' => 'POST',
            'middleware' => ['auth', 'admin'],
        ],

        // Delete image from project
        'POST /admin/projects/{id}/gallery/{imageId}/delete' => [
            'controller' => 'Admin\\AdminGalleryController',
            'action' => 'deleteImage',
            'method' => 'POST',
            'middleware' => ['auth', 'admin'],
        ],

        // Layout management
        '/admin/layout' => [
            'controller' => 'Admin\\AdminLayoutController',
            'action' => 'index',
            'method' => 'GET',
            'middleware' => ['auth', 'admin'],
        ],

        // Text tile creation form
        '/admin/layout/create-text' => [
            'controller' => 'Admin\\AdminLayoutController',
            'action' => 'createText',
            'method' => 'GET',
            'middleware' => ['auth', 'admin'],
        ],

        // Store text tile
        'POST /admin/layout/store-text' => [
            'controller' => 'Admin\\AdminLayoutController',
            'action' => 'storeText',
            'method' => 'POST',
            'middleware' => ['auth', 'admin'],
        ],

        // Add project to layout
        'POST /admin/layout/add-project' => [
            'controller' => 'Admin\\AdminLayoutController',
            'action' => 'addProject',
            'method' => 'POST',
            'middleware' => ['auth', 'admin'],
        ],

        // Remove item from layout
        'POST /admin/layout/remove/{id}' => [
            'controller' => 'Admin\\AdminLayoutController',
            'action' => 'removeItem',
            'method' => 'POST',
            'middleware' => ['auth', 'admin'],
        ],

        // Add project images as individual tiles
        'POST /admin/layout/add-project-images' => [
            'controller' => 'Admin\\AdminLayoutController',
            'action' => 'addProjectImages',
            'method' => 'POST',
            'middleware' => ['auth', 'admin'],
        ],

        // Cabinet settings (new routes)
        '/admin/cabinet' => [
            'controller' => 'Admin\\AdminCabinetController',
            'action' => 'cabinetSettings',
            'method' => 'GET',
            'middleware' => ['auth', 'admin'],
        ],

        // Save cabinet settings (new route)
        'POST /admin/cabinet/save' => [
            'controller' => 'Admin\\AdminCabinetController',
            'action' => 'saveCabinetSettings',
            'method' => 'POST',
            'middleware' => ['auth', 'admin'],
        ],

        // Cabinet settings (legacy routes for backward compatibility)
        '/admin/settings/cabinet' => [
            'controller' => 'Admin\\AdminCabinetController',
            'action' => 'cabinetSettings',
            'method' => 'GET',
            'middleware' => ['auth', 'admin'],
        ],

        // Save cabinet settings (legacy route)
        'POST /admin/settings/cabinet' => [
            'controller' => 'Admin\\AdminCabinetController',
            'action' => 'saveCabinetSettings',
            'method' => 'POST',
            'middleware' => ['auth', 'admin'],
        ],
    ],

    // API routes (pour les requêtes AJAX - retourne du JSON)
    'api' => [
        // Projects API (REST)
        'GET /api/projects' => [
            'controller' => 'Api\\ProjectApiController',
            'action' => 'index',
            'method' => 'GET',
            'middleware' => ['auth'],
        ],

        'GET /api/projects/{id}' => [
            'controller' => 'Api\\ProjectApiController',
            'action' => 'show',
            'method' => 'GET',
            'middleware' => ['auth'],
        ],

        'POST /api/projects' => [
            'controller' => 'Api\\ProjectApiController',
            'action' => 'store',
            'method' => 'POST',
            'middleware' => ['auth'],
        ],

        'PUT /api/projects/{id}' => [
            'controller' => 'Api\\ProjectApiController',
            'action' => 'update',
            'method' => 'PUT',
            'middleware' => ['auth'],
        ],

        'DELETE /api/projects/{id}' => [
            'controller' => 'Api\\ProjectApiController',
            'action' => 'destroy',
            'method' => 'DELETE',
            'middleware' => ['auth'],
        ],

        'POST /api/projects/{id}/duplicate' => [
            'controller' => 'Api\\ProjectApiController',
            'action' => 'duplicate',
            'method' => 'POST',
            'middleware' => ['auth'],
        ],

        // Layout API
        'GET /api/layout' => [
            'controller' => 'Api\\LayoutApiController',
            'action' => 'index',
            'method' => 'GET',
            'middleware' => ['auth'],
        ],

        'POST /api/layout' => [
            'controller' => 'Api\\LayoutApiController',
            'action' => 'store',
            'method' => 'POST',
            'middleware' => ['auth'],
        ],

        'PUT /api/layout/{id}' => [
            'controller' => 'Api\\LayoutApiController',
            'action' => 'update',
            'method' => 'PUT',
            'middleware' => ['auth'],
        ],

        'DELETE /api/layout/{id}' => [
            'controller' => 'Api\\LayoutApiController',
            'action' => 'delete',
            'method' => 'DELETE',
            'middleware' => ['auth'],
        ],

        'POST /api/layout/reorder' => [
            'controller' => 'Api\\LayoutApiController',
            'action' => 'reorder',
            'method' => 'POST',
            'middleware' => ['auth'],
        ],

        // Cabinet API
        'GET /api/cabinet' => [
            'controller' => 'Api\\CabinetApiController',
            'action' => 'show',
            'method' => 'GET',
            'middleware' => ['auth'],
        ],

        'PUT /api/cabinet' => [
            'controller' => 'Api\\CabinetApiController',
            'action' => 'update',
            'method' => 'PUT',
            'middleware' => ['auth'],
        ],

        // Image API
        'POST /api/images/project/{id}' => [
            'controller' => 'FileController',
            'action' => 'upload',
            'method' => 'POST',
            'middleware' => ['auth'],
        ],

        'GET /api/images/project/{id}' => [
            'controller' => 'FileController',
            'action' => 'list',
            'method' => 'GET',
            'middleware' => ['auth'],
        ],

        'DELETE /api/images/{id}' => [
            'controller' => 'FileController',
            'action' => 'delete',
            'method' => 'DELETE',
            'middleware' => ['auth'],
        ],

        'POST /api/images/project/{id}/reorder' => [
            'controller' => 'FileController',
            'action' => 'reorder',
            'method' => 'POST',
            'middleware' => ['auth'],
        ],

        'POST /api/images/featured' => [
            'controller' => 'FileController',
            'action' => 'setFeatured',
            'method' => 'POST',
            'middleware' => ['auth'],
        ],

        'GET /api/images/project/{id}/featured' => [
            'controller' => 'FileController',
            'action' => 'getFeatured',
            'method' => 'GET',
            'middleware' => ['auth'],
        ],
    ],

    // Error routes
    'error' => [
        '404' => [
            'controller' => 'ErrorController',
            'action' => 'notFound',
        ],
        '500' => [
            'controller' => 'ErrorController',
            'action' => 'serverError',
        ],
    ],
];