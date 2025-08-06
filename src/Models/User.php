<?php
namespace Models;

use Core\Model;
use Exception;
use Utils\TokenGenerator;

/**
 * User Model
 * 
 * Handles user authentication and token management
 */
class User extends Model
{
    /**
     * Table name
     *
     * @var string
     */
    protected $table = 'user';
    
    /**
     * Fillable fields
     *
     * @var array
     */
    protected $fillable = [
        'email',
        'role',
        'token',
        'token_expires',
        'created_at'
    ];
    
    /**
     * Validation rules
     *
     * @var array
     */
    protected $rules = [
        'email' => 'required|email|unique'
    ];
    
    /**
     * Find a user by email
     *
     * @param string $email User email
     * @return array|null User data or null if not found
     */
    public function findByEmail($email)
    {
        return $this->findOneBy('email', $email);
    }
    
    /**
     * Find a user by token
     *
     * @param string $token Authentication token
     * @return array|null User data or null if not found
     */
    public function findByToken($token)
    {
        // We store the hash of the token, so we need to hash the input token
        $hashedToken = TokenGenerator::hashToken($token);
        return $this->findOneBy('token', $hashedToken);
    }
    
    /**
     * Generate a secure authentication token
     *
     * @param string $email User email
     * @param int $lifetime Token lifetime in seconds
     * @return string|false Generated token or false on failure
     * @deprecated Use generateAuthToken() instead
     */
    public function generateToken($email, $lifetime = 86400)
    {
        return $this->generateAuthToken($email, $lifetime / 3600);
    }
    
    /**
     * Generate a secure authentication token
     * 
     * Generates a new token, sets expiration to 24h from now,
     * saves the hash in the database, and returns the token in clear text
     *
     * @param string $email User email
     * @param int $duration Token lifetime in hours (default: 24)
     * @return string|false Generated token or false on failure
     */
    public function generateAuthToken($email, $duration = 24)
    {
        // Find the user by email
        $user = $this->findByEmail($email);
        
        if (!$user) {
            return false;
        }
        
        // Generate a secure token with expiry
        $tokenData = TokenGenerator::generateTokenWithExpiry($duration);
        $token = $tokenData['token'];
        $expires = $tokenData['expires'];
        
        // Hash the token for storage
        $hashedToken = TokenGenerator::hashToken($token);
        
        // Update the user with the new token
        $updated = $this->update($user['id'], [
            'email' => $user['email'], // Include email to satisfy validation
            'token' => $hashedToken,
            'token_expires' => $expires
        ]);
        
        return $updated ? $token : false;
    }
    
    /**
     * Validate a token for a specific email
     * 
     * Verifies the existence of the user by email,
     * compares the hash of the provided token with the one in the database,
     * checks the token expiration, and cleans up expired tokens
     *
     * @param string $email User email
     * @param string $token Authentication token
     * @return array|false User data or false if token is invalid
     */
    public function validateToken($email, $token)
    {
        // Find the user by email
        $user = $this->findByEmail($email);
        
        if (!$user) {
            return false;
        }
        
        // Check if token is valid
        if (!TokenGenerator::validateTokenFormat($token)) {
            return false;
        }
        
        // Hash the token for comparison
        $hashedToken = TokenGenerator::hashToken($token);
        
        // Check if the token matches
        if ($user['token'] !== $hashedToken) {
            return false;
        }
        
        // Check if token has expired
        if (strtotime($user['token_expires']) < time()) {
            // Clean up this expired token
            $this->update($user['id'], [
                'token' => null,
                'token_expires' => null
            ]);
            return false;
        }
        
        // Clean up other expired tokens
        $this->clearExpiredTokens();
        
        return $user;
    }
    
    /**
     * Verify a token
     *
     * @param string $token Authentication token
     * @return array|false User data or false if token is invalid
     */
    public function verifyToken($token)
    {
        // Find the user by token
        $user = $this->findByToken($token);
        
        if (!$user) {
            return false;
        }
        
        // Check if token has expired
        if (strtotime($user['token_expires']) < time()) {
            return false;
        }
        
        return $user;
    }
    
    /**
     * Invalidate a token
     *
     * @param string $token Authentication token
     * @return bool Whether the token was invalidated
     */
    public function invalidateToken($token)
    {
        // Find the user by token
        $user = $this->findByToken($token);
        
        if (!$user) {
            return false;
        }
        
        // Clear the token
        $updated = $this->update($user['id'], [
            'token' => null,
            'token_expires' => null
        ]);
        
        return $updated ? true : false;
    }
    
    /**
     * Revoke a token for a specific email
     *
     * @param string $email User email
     * @return bool Whether the token was revoked
     */
    public function revokeToken($email)
    {
        // Find the user by email
        $user = $this->findByEmail($email);
        
        if (!$user) {
            return false;
        }
        
        // Clear the token
        $updated = $this->update($user['id'], [
            'token' => null,
            'token_expires' => null
        ]);
        
        return $updated ? true : false;
    }
    
    /**
     * Clear expired tokens from the database
     *
     * @return int Number of tokens cleared
     */
    public function clearExpiredTokens()
    {
        $now = date('Y-m-d H:i:s');
        $sql = "UPDATE {$this->table} SET token = NULL, token_expires = NULL WHERE token_expires < :now";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':now', $now);
        $stmt->execute();
        
        return $stmt->rowCount();
    }
    
    /**
     * Create a new user
     *
     * @param string $email User email
     * @param string $role User role (default: 'admin')
     * @return int|false User ID or false on failure
     */
    public function createUser($email, $role = 'admin')
    {
        return $this->create([
            'email' => $email,
            'role' => $role
        ]);
    }
    
    /**
     * Check if a user has a specific role
     *
     * @param array $user User data
     * @param string $role Role to check
     * @return bool Whether the user has the role
     */
    public function hasRole($user, $role)
    {
        return isset($user['role']) && $user['role'] === $role;
    }
}