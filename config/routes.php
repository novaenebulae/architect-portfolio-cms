<?php
/**
 * Routes Configuration
 * 
 * This file defines all application routes and their associated controllers/actions.
 */

return [
    // Public routes
    'public' => [
        // Home page (masonry layout)
        '/' => [
            'controller' => 'HomeController',
            'action' => 'index',
            'method' => 'GET',
        ],
        
        // Individual project page
        '/project/{id}' => [
            'controller' => 'ProjectController',
            'action' => 'show',
            'method' => 'GET',
        ],
        
        // Project gallery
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
    
    // Admin routes (all require authentication)
    'admin' => [
        // Dashboard
        '/admin' => [
            'controller' => 'AdminController',
            'action' => 'dashboard',
            'method' => 'GET',
            'middleware' => ['auth', 'admin'],
        ],
        
        // Projects management
        '/admin/projects' => [
            'controller' => 'AdminController',
            'action' => 'projectsList',
            'method' => 'GET',
            'middleware' => ['auth', 'admin'],
        ],
        
        // Create project form
        '/admin/projects/create' => [
            'controller' => 'AdminController',
            'action' => 'createProjectForm',
            'method' => 'GET',
            'middleware' => ['auth', 'admin'],
        ],
        
        // Process project creation
        '/admin/projects/create' => [
            'controller' => 'AdminController',
            'action' => 'createProject',
            'method' => 'POST',
            'middleware' => ['auth', 'admin'],
        ],
        
        // Edit project form
        '/admin/projects/{id}/edit' => [
            'controller' => 'AdminController',
            'action' => 'editProjectForm',
            'method' => 'GET',
            'middleware' => ['auth', 'admin'],
        ],
        
        // Process project update
        '/admin/projects/{id}/edit' => [
            'controller' => 'AdminController',
            'action' => 'updateProject',
            'method' => 'POST',
            'middleware' => ['auth', 'admin'],
        ],
        
        // Delete project
        '/admin/projects/{id}/delete' => [
            'controller' => 'AdminController',
            'action' => 'deleteProject',
            'method' => 'POST',
            'middleware' => ['auth', 'admin'],
        ],
        
        // Project gallery management
        '/admin/projects/{id}/gallery' => [
            'controller' => 'AdminController',
            'action' => 'projectGallery',
            'method' => 'GET',
            'middleware' => ['auth', 'admin'],
        ],
        
        // Upload image to project
        '/admin/projects/{id}/gallery/upload' => [
            'controller' => 'AdminController',
            'action' => 'uploadImage',
            'method' => 'POST',
            'middleware' => ['auth', 'admin'],
        ],
        
        // Delete image from project
        '/admin/projects/{id}/gallery/{imageId}/delete' => [
            'controller' => 'AdminController',
            'action' => 'deleteImage',
            'method' => 'POST',
            'middleware' => ['auth', 'admin'],
        ],
        
        // Layout organization
        '/admin/layout' => [
            'controller' => 'AdminController',
            'action' => 'layoutOrganize',
            'method' => 'GET',
            'middleware' => ['auth', 'admin'],
        ],
        
        // Save layout changes
        '/admin/layout/save' => [
            'controller' => 'AdminController',
            'action' => 'saveLayout',
            'method' => 'POST',
            'middleware' => ['auth', 'admin'],
        ],
        
        // Cabinet settings
        '/admin/settings/cabinet' => [
            'controller' => 'AdminController',
            'action' => 'cabinetSettings',
            'method' => 'GET',
            'middleware' => ['auth', 'admin'],
        ],
        
        // Save cabinet settings
        '/admin/settings/cabinet' => [
            'controller' => 'AdminController',
            'action' => 'saveCabinetSettings',
            'method' => 'POST',
            'middleware' => ['auth', 'admin'],
        ],
    ],
    
    // API routes (for AJAX requests)
    'api' => [
        // Get projects
        '/api/projects' => [
            'controller' => 'ApiController',
            'action' => 'getProjects',
            'method' => 'GET',
            'middleware' => ['auth'],
        ],
        
        // Get single project
        '/api/projects/{id}' => [
            'controller' => 'ApiController',
            'action' => 'getProject',
            'method' => 'GET',
            'middleware' => ['auth'],
        ],
        
        // Create project
        '/api/projects' => [
            'controller' => 'ApiController',
            'action' => 'createProject',
            'method' => 'POST',
            'middleware' => ['auth'],
        ],
        
        // Update project
        '/api/projects/{id}' => [
            'controller' => 'ApiController',
            'action' => 'updateProject',
            'method' => 'PUT',
            'middleware' => ['auth'],
        ],
        
        // Delete project
        '/api/projects/{id}' => [
            'controller' => 'ApiController',
            'action' => 'deleteProject',
            'method' => 'DELETE',
            'middleware' => ['auth'],
        ],
        
        // Get layout
        '/api/layout' => [
            'controller' => 'ApiController',
            'action' => 'getLayout',
            'method' => 'GET',
            'middleware' => ['auth'],
        ],
        
        // Update layout
        '/api/layout' => [
            'controller' => 'ApiController',
            'action' => 'updateLayout',
            'method' => 'PUT',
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