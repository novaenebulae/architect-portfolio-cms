<?php
namespace Middleware;

use Core\Request;
use Core\Response;

/**
 * Admin Middleware
 * 
 * Verifies that the user is authenticated and has the admin role
 */
class AdminMiddleware extends AuthMiddleware
{
    /**
     * Handle the request
     * 
     * Verifies that the user is authenticated and has the admin role
     *
     * @param Request $request Request object
     * @param callable $next Next middleware or controller
     * @return Response Response object
     */
    public function handle(Request $request, callable $next)
    {
        // First, check authentication using parent middleware
        return parent::handle($request, function($request) use ($next) {
            // Check if user has admin role
            if (!$this->auth->hasRole('admin')) {
                // Create forbidden response
                $response = new Response();
                $response->setStatusCode(403);
                
                // Add flash message
                $request->getSession()->flash('error', 'You do not have permission to access this page');
                
                // Render the forbidden page or redirect to home
                $response->redirect('/');
                
                return $response;
            }
            
            // Authentication and authorization successful, continue with the request
            return $next($request);
        });
    }
}