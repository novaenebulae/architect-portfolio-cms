<?php
/**
 * Test script for token generation
 * 
 * This script tests the token generation process for the admin user.
 */

// Define the application root directory
define('APP_ROOT', dirname(__DIR__));

// Register autoloader
spl_autoload_register(function ($class) {
    // Convert namespace to file path
    $class = str_replace('\\', DIRECTORY_SEPARATOR, $class);
    $file = APP_ROOT . '/src/' . $class . '.php';

    if (file_exists($file)) {
        require $file;
        return true;
    }
    return false;
});

// Load configuration
$config = [
    'app' => require APP_ROOT . '/config/app.php',
    'database' => require APP_ROOT . '/config/database.php',
    'routes' => require APP_ROOT . '/config/routes.php',
];

try {
    echo "Testing token generation...\n";
    
    // Initialize the database connection
    $db = new \Core\Database($config['database']);
    
    // Create a User model instance
    $userModel = new \Models\User($db);
    
    // Find the admin user
    $user = $userModel->findByEmail('admin@example.com');
    
    if (!$user) {
        echo "Error: Admin user not found\n";
        exit(1);
    }
    
    echo "Admin user found: " . $user['email'] . "\n";
    
    // Generate a token
    $token = $userModel->generateToken('admin@example.com');
    
    if ($token === false) {
        echo "Error: Failed to generate token\n";
        
        // Get validation errors if any
        $errors = $userModel->getErrors();
        if (!empty($errors)) {
            echo "Validation errors:\n";
            foreach ($errors as $field => $error) {
                echo "  $field: $error\n";
            }
        }
        
        exit(1);
    }
    
    echo "Token generated successfully: " . $token . "\n";
    
    // Verify the token
    $verifiedUser = $userModel->verifyToken($token);
    
    if ($verifiedUser === false) {
        echo "Error: Failed to verify token\n";
        exit(1);
    }
    
    echo "Token verified successfully\n";
    
} catch (Exception $e) {
    echo "Exception: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
    echo "Trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}