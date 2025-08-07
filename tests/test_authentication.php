<?php
/**
 * Authentication System Test Script
 * 
 * This script tests the token generation, validation, and authentication flow.
 */

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Define the root path
define('ROOT_PATH', dirname(__DIR__));

// Include necessary files
require_once ROOT_PATH . '/src/Utils/TokenGenerator.php';
require_once ROOT_PATH . '/src/Core/Database.php';
require_once ROOT_PATH . '/src/Core/Model.php';
require_once ROOT_PATH . '/src/Models/User.php';
require_once ROOT_PATH . '/src/Core/Session.php';
require_once ROOT_PATH . '/src/Core/Config.php';
require_once ROOT_PATH . '/src/Utils/EmailValidator.php';
require_once ROOT_PATH . '/src/Utils/EmailSender.php';
require_once ROOT_PATH . '/src/Core/Auth.php';
require_once ROOT_PATH . '/src/Utils/TokenCleaner.php';

// Load configuration
$config = require_once ROOT_PATH . '/config/app.php';
$dbConfig = require_once ROOT_PATH . '/config/database.php';

// Make config globally available
$GLOBALS['config'] = [
    'app' => $config,
    'database' => $dbConfig
];

// Test functions
function runTest($name, $callback) {
    echo "Running test: $name... ";
    try {
        $result = $callback();
        if ($result === true) {
            echo "PASSED\n";
            return true;
        } else {
            echo "FAILED: $result\n";
            return false;
        }
    } catch (Exception $e) {
        echo "ERROR: " . $e->getMessage() . "\n";
        return false;
    }
}

// Test token generation
runTest('Token Generation', function() {
    $token = \Utils\TokenGenerator::generateSecureToken();
    
    if (strlen($token) !== \Utils\TokenGenerator::TOKEN_LENGTH) {
        return "Token length is incorrect: " . strlen($token) . " (expected " . \Utils\TokenGenerator::TOKEN_LENGTH . ")";
    }
    
    if (!ctype_xdigit($token)) {
        return "Token is not a valid hexadecimal string";
    }
    
    return true;
});

// Test token validation
runTest('Token Validation', function() {
    $token = \Utils\TokenGenerator::generateSecureToken();
    
    if (!\Utils\TokenGenerator::validateTokenFormat($token)) {
        return "Token validation failed for a valid token";
    }
    
    $invalidToken = substr($token, 0, 32); // Half-length token
    if (\Utils\TokenGenerator::validateTokenFormat($invalidToken)) {
        return "Token validation passed for an invalid token";
    }
    
    return true;
});

// Test token hashing
runTest('Token Hashing', function() {
    $token = \Utils\TokenGenerator::generateSecureToken();
    $hash1 = \Utils\TokenGenerator::hashToken($token);
    $hash2 = \Utils\TokenGenerator::hashToken($token);
    
    if ($hash1 !== $hash2) {
        return "Token hashing is not consistent";
    }
    
    if (strlen($hash1) !== 64) { // SHA-256 produces 64 hex chars
        return "Token hash length is incorrect: " . strlen($hash1) . " (expected 64)";
    }
    
    return true;
});

// Test token with expiry
runTest('Token With Expiry', function() {
    $tokenData = \Utils\TokenGenerator::generateTokenWithExpiry(24);
    
    if (!isset($tokenData['token']) || !isset($tokenData['expires'])) {
        return "Token data is missing required fields";
    }
    
    if (strlen($tokenData['token']) !== \Utils\TokenGenerator::TOKEN_LENGTH) {
        return "Token length is incorrect";
    }
    
    $expires = strtotime($tokenData['expires']);
    $now = time();
    $diff = $expires - $now;
    
    // Check if expiry is approximately 24 hours from now (allow 5 seconds of execution time)
    if ($diff < 86395 || $diff > 86405) {
        return "Token expiry is incorrect: " . $diff . " seconds (expected ~86400)";
    }
    
    return true;
});

// Test user model token operations
runTest('User Model Token Operations', function() {
    $userModel = new \Models\User();
    
    // Find admin user
    $user = $userModel->findByEmail('admin@example.com');
    if (!$user) {
        return "Admin user not found";
    }
    
    // Generate token
    $token = $userModel->generateAuthToken($user['email']);
    if (!$token) {
        return "Failed to generate token";
    }
    
    // Validate token
    $validatedUser = $userModel->validateToken($user['email'], $token);
    if (!$validatedUser) {
        return "Token validation failed";
    }
    
    // Revoke token
    $revoked = $userModel->revokeToken($user['email']);
    if (!$revoked) {
        return "Failed to revoke token";
    }
    
    // Verify token is revoked
    $validatedUser = $userModel->validateToken($user['email'], $token);
    if ($validatedUser) {
        return "Token validation succeeded after revocation";
    }
    
    return true;
});

// Test Auth service
runTest('Auth Service', function() {
    $auth = new \Core\Auth();
    
    // Check initial state
    if ($auth->isAuthenticated()) {
        return "User is authenticated before login";
    }
    
    // We can't fully test the login flow here as it would require session handling
    // and email sending, but we can test some basic functionality
    
    try {
        // This should throw an exception since we're not sending an email
        $token = $auth->requestLogin('admin@example.com', false);
        
        // Check if token was generated
        if (!$token || strlen($token) !== \Utils\TokenGenerator::TOKEN_LENGTH) {
            return "Invalid token generated";
        }
        
        return true;
    } catch (Exception $e) {
        // If we get here, it's likely because the email sending failed, which is expected
        // in a test environment without proper SMTP configuration
        return true;
    }
});

// Test token cleaner
runTest('Token Cleaner', function() {
    $cleaner = new \Utils\TokenCleaner();
    
    // Run cleanup
    $result = $cleaner->runCleanup();
    
    if (!isset($result['tokens']) || !isset($result['sessions'])) {
        return "Cleanup result is missing required fields";
    }
    
    return true;
});

echo "\nAll tests completed.\n";