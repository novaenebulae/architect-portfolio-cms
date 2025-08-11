<?php
namespace Utils;

use Exception;

/**
 * Token Generator
 * 
 * Utility class for generating and validating secure tokens
 */
class TokenGenerator
{
    /**
     * Token length in hexadecimal characters
     */
    const TOKEN_LENGTH = 64;
    
    /**
     * Generate a secure random token
     * 
     * @return string Hexadecimal token string
     */
    public static function generateSecureToken()
    {
        try {
            // Generate 32 bytes of random data (64 hex chars)
            return bin2hex(random_bytes(32));
        } catch (Exception $e) {
            // Fallback if random_bytes is not available
            $data = openssl_random_pseudo_bytes(32);
            return bin2hex($data);
        }
    }
    
    /**
     * Hash a token for secure storage
     * 
     * @param string $token The token to hash
     * @return string Hashed token
     */
    public static function hashToken($token)
    {
        return hash('sha256', $token);
    }
    
    /**
     * Generate a token with expiry information
     * 
     * @param int $duration Token lifetime in hours (default: 24)
     * @return array Array containing token and expiry timestamp
     */
    public static function generateTokenWithExpiry($duration = 24)
    {
        $token = self::generateSecureToken();
        $expires = date('Y-m-d H:i:s', time() + ($duration * 3600));
        
        return [
            'token' => $token,
            'expires' => $expires
        ];
    }
    
    /**
     * Validate token format
     * 
     * @param string $token Token to validate
     * @return bool Whether the token has a valid format
     */
    public static function validateTokenFormat($token)
    {
        // Check if token is a string
        if (!is_string($token)) {
            return false;
        }
        
        // Check token length
        if (strlen($token) !== self::TOKEN_LENGTH) {
            return false;
        }
        
        // Check if token contains only hexadecimal characters
        return ctype_xdigit($token);
    }
}