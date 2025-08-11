<?php
namespace Middleware;

use Core\Auth;
use Core\Request;
use Core\Response;
use Core\Session;

/**
 * Authentication Middleware
 * 
 * Verifies that the user is authenticated before allowing access to protected routes
 */
class AuthMiddleware
{
    /**
     * Auth service instance
     *
     * @var Auth
     */
    protected $auth;

    /**
     * Session instance
     *
     * @var Session
     */
    protected $session;


    /**
     * Constructor
     */
    public function __construct()
    {
        // Récupérer l'instance de base de données globale
        global $db;
        $this->auth = new Auth($db);
        $this->session = new Session();
    }


    /**
     * Handle the request
     *
     * Verifies that the user is authenticated, redirects to login page if not
     *
     * @param Request $request Request object
     * @param callable $next Next middleware or controller
     * @return Response Response object
     */
    public function handle(Request $request, callable $next)
    {
        // Check if user is authenticated
        if (!$this->auth->isAuthenticated()) {
            // Check if this is an API request
            $path = $request->getPath();
            $isApiRequest = strpos($path, '/api/') === 0;
            
            if ($isApiRequest) {
                // Return JSON error response for API calls
                $response = new Response();
                return $response->json([
                    'success' => false,
                    'message' => 'Authentication required',
                    'error' => 'Unauthorized'
                ], 401);
            } else {
                // Store the intended URL for redirection after login
                $intendedUrl = $request->getUri();
                $this->session->set('intended_url', $intendedUrl);

                // Add flash message
                $this->session->flash('error', 'Veuillez vous connecter pour accéder à cette page');

                // Redirect to login page
                $response = new Response();
                return $response->redirect('/auth/login');
            }
        }

        // Check if session needs renewal
        $this->renewSessionIfNeeded();

        // Authentication successful, continue with the request
        return $next($request);
    }

    /**
     * Renew the session if it's close to expiration
     *
     * @return void
     */
    protected function renewSessionIfNeeded()
    {
        // Get the last activity time
        $lastActivity = $this->session->get('last_activity');
        $now = time();

        // If last activity is not set or more than 30 minutes ago, renew the session
        if (!$lastActivity || ($now - $lastActivity > 1800)) {
            $this->session->regenerate(true);
        }

        // Update the last activity time
        $this->session->set('last_activity', $now);
    }
}