<?php
/**
 * Test Web Interface
 * 
 * This script simulates a web request to the application
 * to test that the web interface is working correctly.
 */

// Define the application root directory
define('APP_ROOT', dirname(__DIR__));

echo "Testing web interface...\n";

// Simulate a web request to the home page
echo "Simulating a request to the home page...\n";

// Include necessary files
require_once APP_ROOT . '/config/database.php';
require_once APP_ROOT . '/src/Core/Database.php';
require_once APP_ROOT . '/src/Core/Request.php';
require_once APP_ROOT . '/src/Core/Response.php';
require_once APP_ROOT . '/src/Core/View.php';
require_once APP_ROOT . '/src/Core/Controller.php';
require_once APP_ROOT . '/src/Controllers/HomeController.php';

try {
    // Create a database connection
    $config = require APP_ROOT . '/config/database.php';
    $db = new Core\Database($config);
    
    // Create a request object
    $request = new Core\Request();
    
    // Create a home controller
    $controller = new Controllers\HomeController();
    
    // Call the index method to simulate a request to the home page
    $response = $controller->index($request);
    
    // Check if the response contains the expected content
    $content = $response->getBody();
    
    // Output a summary of the response
    echo "\nResponse summary:\n";
    echo "- Status code: " . $response->getStatusCode() . "\n";
    echo "- Content type: " . $response->getHeaders()['Content-Type'] . "\n";
    echo "- Content length: " . strlen($content) . " bytes\n";
    
    // Check if the response contains the sample project
    if (strpos($content, 'Sample Project') !== false) {
        echo "- Content includes 'Sample Project': Yes\n";
    } else {
        echo "- Content includes 'Sample Project': No\n";
    }
    
    // Check if the response contains the expected HTML structure
    if (strpos($content, '<html') !== false && 
        strpos($content, '<head') !== false && 
        strpos($content, '<body') !== false) {
        echo "- Content includes HTML structure: Yes\n";
    } else {
        echo "- Content includes HTML structure: No\n";
    }
    
    echo "\nWeb interface test completed successfully!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    
    // Print the stack trace for debugging
    echo "Stack trace:\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}
?>