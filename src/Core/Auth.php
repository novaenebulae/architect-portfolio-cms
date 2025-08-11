<?php
namespace Core;

use Exception;
use Models\User;
use Utils\EmailSender;
use Utils\TokenCleaner;
use Validators\EmailValidator;

/**
 * Authentication Service
 *
 * Handles user authentication, token management, and session management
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
     * Database instance
     *
     * @var Database
     */
    protected $db;

    /**
     * Current authenticated user
     *
     * @var array|null
     */
    protected $currentUser = null;

    /**
     * Maximum login attempts per hour
     */
    const MAX_LOGIN_ATTEMPTS = 10000;

    /**
     * Constructor
     *
     * @param Database $db Database instance
     */
    public function __construct($db = null)
    {
        // Get database instance from global scope if not provided
        if ($db === null) {
            global $db;
            $this->db = $db;
        } else {
            $this->db = $db;
        }

        $this->userModel = new User($this->db);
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
     * @param bool $sendEmail Whether to send an email with the token (default: true)
     * @return string|false Generated token or false on failure
     * @throws Exception If rate limit is exceeded, email is invalid, or email sending fails
     */
    public function requestLogin($email, $sendEmail = true)
    {
        // Validate and sanitize email
        $email = EmailValidator::validateAndSanitize($email);
        if (!$email) {
            throw new Exception('Invalid email format');
        }
        
        // Check for header injection attempts
        if (EmailValidator::containsHeaderInjection($email)) {
            throw new Exception('Invalid email format');
        }
        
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
        
        // Send email with token if requested
        if ($sendEmail) {
            $emailSent = $this->sendLoginEmail($email, $token);
            if (!$emailSent) {
                // Log the error but don't throw an exception
                // This allows the token to be used even if email sending fails
                error_log("Failed to send login email to $email");
            }
        }
        
        return $token;
    }
    
    /**
     * Send a login email with token
     *
     * @param string $email Recipient email
     * @param string $token Authentication token
     * @return bool Whether the email was sent successfully
     */
    protected function sendLoginEmail($email, $token)
    {
        try {
            $emailSender = new EmailSender();
            return $emailSender->sendLoginToken($email, $token);
        } catch (Exception $e) {
            error_log("Error sending login email: " . $e->getMessage());
            return false;
        }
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
        // Validate and sanitize email
        $email = EmailValidator::validateAndSanitize($email);
        if (!$email) {
            return false;
        }
        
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
        $email = $this->session->get('user_email');
        
        if ($token) {
            // Invalidate token in database
            $this->userModel->invalidateToken($token);
        }
        
        if ($email) {
            // Revoke all tokens for this user
            $this->userModel->revokeToken($email);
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
        
        // Clean up expired tokens and sessions
        $this->cleanupExpiredData();
        
        return true;
    }

    /**
     * Clean up expired tokens and sessions
     *
     * @return void
     */
    protected function cleanupExpiredData()
    {
        try {
            // Pass the database instance to TokenCleaner
            $cleaner = new TokenCleaner($this->db);
            $cleaner->runCleanup();
        } catch (Exception $e) {
            // Log the error but don't throw an exception
            error_log("Error cleaning up expired data: " . $e->getMessage());
        }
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