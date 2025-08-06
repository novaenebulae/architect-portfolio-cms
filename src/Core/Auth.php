<?php
namespace Core;

use Models\User;
use Exception;

/**
 * Auth Service
 * 
 * Central authentication service for the application
 */
class Auth
{
    /**
     * User model instance
     *
     * @var User
     */
    protected $userModel;
    
    /**
     * Session instance
     *
     * @var Session
     */
    protected $session;
    
    /**
     * Current authenticated user
     *
     * @var array|null
     */
    protected $currentUser = null;
    
    /**
     * Maximum login attempts per hour
     */
    const MAX_LOGIN_ATTEMPTS = 3;
    
    /**
     * Constructor
     */
    public function __construct()
    {
        $this->userModel = new User();
        $this->session = new Session();
        
        // Initialize session if not already started
        if (!$this->session->has('initialized')) {
            $this->session->start();
            $this->session->set('initialized', true);
        }
        
        // Check if user is already authenticated
        if ($this->session->has('auth_token')) {
            $token = $this->session->get('auth_token');
            $user = $this->userModel->verifyToken($token);
            
            if ($user) {
                $this->currentUser = $user;
            } else {
                // Clear invalid session
                $this->logout();
            }
        }
    }
    
    /**
     * Request a login token for a user
     *
     * @param string $email User email
     * @return string|false Generated token or false on failure
     * @throws Exception If rate limit is exceeded
     */
    public function requestLogin($email)
    {
        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Invalid email format');
        }
        
        // Normalize email (trim and lowercase)
        $email = strtolower(trim($email));
        
        // Check if user exists
        $user = $this->userModel->findByEmail($email);
        if (!$user) {
            throw new Exception('User not found');
        }
        
        // Check rate limiting
        if ($this->isRateLimited($email)) {
            throw new Exception('Too many login attempts. Please try again later.');
        }
        
        // Generate token
        $token = $this->userModel->generateAuthToken($email);
        
        if (!$token) {
            throw new Exception('Failed to generate authentication token');
        }
        
        // Track login attempt
        $this->trackLoginAttempt($email);
        
        return $token;
    }
    
    /**
     * Verify a login token
     *
     * @param string $email User email
     * @param string $token Authentication token
     * @return bool Whether the login was successful
     */
    public function verifyLogin($email, $token)
    {
        // Normalize email
        $email = strtolower(trim($email));
        
        // Validate token
        $user = $this->userModel->validateToken($email, $token);
        
        if (!$user) {
            return false;
        }
        
        // Set authentication in session
        $this->session->regenerate(true); // Regenerate session ID for security
        $this->session->set('auth_token', $token);
        $this->session->set('user_id', $user['id']);
        $this->session->set('user_email', $user['email']);
        $this->session->set('user_role', $user['role']);
        
        // Set current user
        $this->currentUser = $user;
        
        return true;
    }
    
    /**
     * Log out the current user
     *
     * @return bool Whether the logout was successful
     */
    public function logout()
    {
        // Get token from session
        $token = $this->session->get('auth_token');
        
        if ($token) {
            // Invalidate token
            $this->userModel->invalidateToken($token);
        }
        
        // Clear authentication session
        $this->session->remove('auth_token');
        $this->session->remove('user_id');
        $this->session->remove('user_email');
        $this->session->remove('user_role');
        
        // Clear current user
        $this->currentUser = null;
        
        // Regenerate session ID
        $this->session->regenerate(true);
        
        return true;
    }
    
    /**
     * Check if the current user is authenticated
     *
     * @return bool Whether the user is authenticated
     */
    public function isAuthenticated()
    {
        return $this->currentUser !== null;
    }
    
    /**
     * Get the current authenticated user
     *
     * @return array|null User data or null if not authenticated
     */
    public function getCurrentUser()
    {
        return $this->currentUser;
    }
    
    /**
     * Check if the current user has a specific role
     *
     * @param string $role Role to check
     * @return bool Whether the user has the role
     */
    public function hasRole($role)
    {
        if (!$this->isAuthenticated()) {
            return false;
        }
        
        return $this->userModel->hasRole($this->currentUser, $role);
    }
    
    /**
     * Check if a user is rate limited for login attempts
     *
     * @param string $email User email
     * @return bool Whether the user is rate limited
     */
    protected function isRateLimited($email)
    {
        $attempts = $this->getLoginAttempts($email);
        return $attempts >= self::MAX_LOGIN_ATTEMPTS;
    }
    
    /**
     * Track a login attempt for rate limiting
     *
     * @param string $email User email
     * @return void
     */
    protected function trackLoginAttempt($email)
    {
        $key = 'login_attempts_' . md5($email);
        $attempts = $this->session->get($key, []);
        
        // Remove attempts older than 1 hour
        $now = time();
        $attempts = array_filter($attempts, function($timestamp) use ($now) {
            return $now - $timestamp < 3600; // 1 hour
        });
        
        // Add current attempt
        $attempts[] = $now;
        
        // Save attempts
        $this->session->set($key, $attempts);
    }
    
    /**
     * Get the number of login attempts for a user in the last hour
     *
     * @param string $email User email
     * @return int Number of attempts
     */
    protected function getLoginAttempts($email)
    {
        $key = 'login_attempts_' . md5($email);
        $attempts = $this->session->get($key, []);
        
        // Remove attempts older than 1 hour
        $now = time();
        $attempts = array_filter($attempts, function($timestamp) use ($now) {
            return $now - $timestamp < 3600; // 1 hour
        });
        
        return count($attempts);
    }
    
    /**
     * Clean up expired login attempts
     *
     * @return void
     */
    public function cleanupLoginAttempts()
    {
        // This would be more sophisticated in a production environment
        // For now, we rely on the filtering in getLoginAttempts()
    }
}