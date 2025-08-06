<?php
namespace Controllers;

use Core\Controller;
use Core\Request;
use Core\Response;
use Models\User;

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
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();
        $this->userModel = $this->model('User');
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
        
        // Find user by email
        $user = $this->userModel->findByEmail($email);
        
        if (!$user) {
            $this->flash('error', 'User not found');
            return $this->redirect('/auth/login');
        }
        
        // Generate token
        $token = $this->userModel->generateToken($email);
        
        if (!$token) {
            $this->flash('error', 'Failed to generate authentication token');
            return $this->redirect('/auth/login');
        }
        
        // In a real application, we would send an email with the token link
        // For this implementation, we'll just redirect to the verify page with the token
        
        // Set a flash message with instructions
        $this->flash('info', 'In a real application, an email would be sent with a login link. For this demo, you can use the link below to log in.');
        
        // Redirect to verify page with token
        return $this->redirect('/auth/verify/' . $token);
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
        
        // Verify token
        $user = $this->userModel->verifyToken($token);
        
        if (!$user) {
            $this->flash('error', 'Invalid or expired token');
            return $this->redirect('/auth/login');
        }
        
        // Set authentication in session
        $this->setSession('auth_token', $token);
        $this->setSession('user_id', $user['id']);
        $this->setSession('user_email', $user['email']);
        $this->setSession('user_role', $user['role']);
        
        // Set success flash message
        $this->flash('success', 'You have been successfully logged in');
        
        // Redirect to admin dashboard
        return $this->redirect('/admin');
    }
    
    /**
     * Logout
     *
     * @param Request $request Request object
     * @return Response
     */
    public function logout(Request $request)
    {
        // Get token from session
        $token = $this->session('auth_token');
        
        if ($token) {
            // Invalidate token
            $this->userModel->invalidateToken($token);
            
            // Clear authentication session
            $this->removeSession('auth_token');
            $this->removeSession('user_id');
            $this->removeSession('user_email');
            $this->removeSession('user_role');
        }
        
        // Set success flash message
        $this->flash('success', 'You have been successfully logged out');
        
        // Redirect to login page
        return $this->redirect('/auth/login');
    }
}