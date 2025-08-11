<?php
namespace Controllers;

use Core\Auth;
use Core\Controller;
use Core\Request;
use Core\Response;
use Exception;
use Models\User;
use Validators\EmailValidator;

/**
 * Auth Controller
 * 
 * Handles user authentication
 */
class AuthController extends Controller
{
    /**
     * User model
     *
     * @var User
     */
    protected $userModel;
    
    /**
     * Auth service
     *
     * @var Auth
     */
    protected $auth;
    
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();
        $this->userModel = $this->model('User');

        // Passer l'instance de base de données à Auth
        $this->auth = new Auth($this->db);
    }

    /**
     * Display login form
     *
     * @param Request $request Request object
     * @return Response
     */
    public function loginForm(Request $request)
    {
        // Check if user is already authenticated
        $token = $this->session('auth_token');
        if ($token) {
            $user = $this->userModel->verifyToken($token);
            if ($user) {
                // Redirect to admin dashboard
                return $this->redirect('/admin');
            }
        }
        
        // Render login form
        return $this->render('auth/login', [
            'title' => 'Login',
            'csrf' => $this->csrf()
        ], 'auth');
    }
    
    /**
     * Process login
     *
     * @param Request $request Request object
     * @return Response
     */
    public function login(Request $request)
    {
        // Verify CSRF token
        if (!$this->verifyCsrf($request)) {
            $this->flash('error', 'Invalid CSRF token');
            return $this->redirect('/auth/login');
        }
        
        // Validate request
        $errors = $this->validate($request, [
            'email' => 'required|email'
        ]);
        
        if ($errors) {
            $this->flash('error', 'Please enter a valid email address');
            return $this->redirect('/auth/login');
        }
        
        // Get email from request
        $email = $request->param('email');
        
        // Validate and sanitize email
        $email = EmailValidator::validateAndSanitize($email);
        if (!$email) {
            $this->flash('error', 'Invalid email format');
            return $this->redirect('/auth/login');
        }

        try {
            // Request login token and send email
            $token = $this->auth->requestLogin($email, true);

            // Set success flash message
            $this->flash('success', 'Un lien de connexion a été envoyé à votre adresse email.');

            if ($this->config['app']['environment'] === 'dev') {
                $this->flash('info', 'Mode développement - Token: ' . $token);
                $this->flash('warning', 'Cliquez ici pour vous connecter directement : <a href="/auth/verify/' . $token . '">Connexion directe</a>');
            }


            return $this->redirect('/auth/login');

        } catch (Exception $e) {
            // Handle specific error cases
            if (strpos($e->getMessage(), 'User not found') !== false) {
                $this->flash('error', 'No account found with this email address');
            } else if (strpos($e->getMessage(), 'Too many login attempts') !== false) {
                $this->flash('error', 'Too many login attempts. Please try again later.');
            } else {
                $this->flash('error', 'An error occurred while processing your request: ' . $e->getMessage());
                // Log the error
                error_log('Login error: ' . $e->getMessage());
            }
            
            return $this->redirect('/auth/login');
        }
    }
    
    /**
     * Display verify form
     *
     * @param Request $request Request object
     * @return Response
     */
    public function showVerifyForm(Request $request)
    {
        // Get token from route parameter
        $token = $request->getRouteParam('token');
        
        if (!$token) {
            $this->flash('error', 'Invalid token');
            return $this->redirect('/auth/login');
        }
        
        // Render verify form
        return $this->render('auth/verify', [
            'title' => 'Verify Login',
            'token' => $token
        ], 'auth');
    }
    
    /**
     * Verify token
     *
     * @param Request $request Request object
     * @return Response
     */
    public function verify(Request $request)
    {
        // Get token from route parameter
        $token = $request->getRouteParam('token');
        
        if (!$token) {
            $this->flash('error', 'Invalid token');
            return $this->redirect('/auth/login');
        }
        
        // Get email from request or session
        $email = $request->param('email');
        
        if (!$email) {
            // Try to extract email from token (if using JWT or similar)
            // For our simple token system, we need to find the user by token first
            $user = $this->userModel->findByToken($token);
            if ($user) {
                $email = $user['email'];
            } else {
                $this->flash('error', 'Invalid or expired token');
                return $this->redirect('/auth/login');
            }
        }
        
        try {
            // Verify login with token
            $success = $this->auth->verifyLogin($email, $token);
            
            if (!$success) {
                $this->flash('error', 'Invalid or expired token');
                return $this->redirect('/auth/login');
            }
            
            // Get user data
            $user = $this->auth->getCurrentUser();
            
            // Set success flash message
            $this->flash('success', 'You have been successfully logged in');
            
            // Redirect to admin dashboard
            return $this->redirect('/admin');
            
        } catch (Exception $e) {
            $this->flash('error', 'An error occurred during verification: ' . $e->getMessage());
            error_log('Verification error: ' . $e->getMessage());
            return $this->redirect('/auth/login');
        }
    }
    
    /**
     * Logout
     *
     * @param Request $request Request object
     * @return Response
     */
    public function logout(Request $request)
    {
        try {
            // Use Auth service to handle logout
            $success = $this->auth->logout();
            
            if ($success) {
                // Set success flash message
                $this->flash('success', 'You have been successfully logged out');
            } else {
                // This should rarely happen, but just in case
                $this->flash('error', 'An error occurred during logout');
                error_log('Logout failed');
            }
        } catch (Exception $e) {
            // Log the error but still redirect to login page
            $this->flash('error', 'An error occurred during logout');
            error_log('Logout error: ' . $e->getMessage());
        }
        
        // Redirect to login page
        return $this->redirect('/auth/login');
    }
}