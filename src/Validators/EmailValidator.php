<?php
namespace Validators;

/**
 * Email Validator
 * 
 * Utility class for validating and sanitizing email addresses
 */
class EmailValidator
{
    /**
     * Validate an email address
     *
     * @param string $email Email address to validate
     * @return bool Whether the email is valid
     */
    public static function validate($email)
    {
        // Basic validation using filter_var
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        
        // Additional validation rules could be added here
        // For example, checking for disposable email domains, etc.
        
        return true;
    }
    
    /**
     * Sanitize an email address
     *
     * @param string $email Email address to sanitize
     * @return string Sanitized email address
     */
    public static function sanitize($email)
    {
        // Trim whitespace
        $email = trim($email);
        
        // Convert to lowercase
        $email = strtolower($email);
        
        // Remove any potentially dangerous characters
        $email = filter_var($email, FILTER_SANITIZE_EMAIL);
        
        return $email;
    }
    
    /**
     * Validate and sanitize an email address
     *
     * @param string $email Email address to validate and sanitize
     * @return string|false Sanitized email address or false if invalid
     */
    public static function validateAndSanitize($email)
    {
        // Sanitize first
        $sanitizedEmail = self::sanitize($email);
        
        // Then validate
        if (!self::validate($sanitizedEmail)) {
            return false;
        }
        
        return $sanitizedEmail;
    }
    
    /**
     * Check if an email contains header injection attempts
     *
     * @param string $email Email address to check
     * @return bool Whether the email contains header injection attempts
     */
    public static function containsHeaderInjection($email)
    {
        return preg_match('/[\r\n]/', $email) > 0;
    }
}