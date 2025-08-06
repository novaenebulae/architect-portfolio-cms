<?php
/**
 * Architect Portfolio CMS
 *
 * Main entry point for the application
 * All requests are routed through this file
 */

// Define the application root directory
define('APP_ROOT', dirname(__DIR__));

// Set error reporting based on environment
if (file_exists(APP_ROOT . '/.env')) {
    // Load environment variables from .env file
    $envLines = file(APP_ROOT . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($envLines as $line) {
        // Skip comments
        if (strpos(trim($line), '#') === 0) {
            continue;
        }

        // Parse the line
        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);

        // Remove quotes if present
        if (strpos($value, '"') === 0 && strrpos($value, '"') === strlen($value) - 1) {
            $value = substr($value, 1, -1);
        }

        // Set environment variable
        putenv("$name=$value");
        $_ENV[$name] = $value;
        $_SERVER[$name] = $value;
    }
}

// Set error reporting based on environment
$environment = getenv('APP_ENV') ?: 'dev';
$debug = getenv('APP_DEBUG') === 'true';

if ($debug) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(E_ERROR | E_PARSE);
    ini_set('display_errors', 0);
}

// Set timezone
date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Europe/Paris');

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

// Initialize error handling
set_error_handler(function ($severity, $message, $file, $line) use ($config) {
    if (!(error_reporting() & $severity)) {
        // This error code is not included in error_reporting
        return;
    }

    // Log the error
    if ($config['app']['logging']['enabled']) {
        $errorMessage = date('Y-m-d H:i:s') . " - Error: $message in $file on line $line" . PHP_EOL;
        error_log($errorMessage, 3, $config['app']['logging']['error_file']);
    }

    // Display error in debug mode
    if ($config['app']['debug']) {
        echo "<h1>Error</h1>";
        echo "<p>$message in $file on line $line</p>";
    } else {
        // In production, show a generic error page
        http_response_code(500);
        include APP_ROOT . '/src/Views/errors/500.php';
    }

    exit(1);
});

// Initialize the application
try {
    // Check if SQLite extension is available
    if (!extension_loaded('pdo_sqlite')) {
        throw new Exception('PDO SQLite extension is not available. Please install it before continuing.');
    }

    // Initialize the database connection
    $db = new \Core\Database($config['database']);

    // Initialize the router
    $router = new \Core\Router($config['routes']);

    // Process the request
    $request = new \Core\Request();

    // Route the request
    $response = $router->dispatch($request);

    // Send the response
    $response->send();

} catch (Exception $e) {
    // Log the error
    if ($config['app']['logging']['enabled']) {
        $errorMessage = date('Y-m-d H:i:s') . " - Exception: " . $e->getMessage() .
                        " in " . $e->getFile() . " on line " . $e->getLine() . PHP_EOL;
        error_log($errorMessage, 3, $config['app']['logging']['error_file']);
    }

    // Display error in debug mode
    if ($config['app']['debug']) {
        echo "<h1>Exception</h1>";
        echo "<p>" . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine() . "</p>";
        echo "<h2>Stack Trace</h2>";
        echo "<pre>" . $e->getTraceAsString() . "</pre>";
    } else {
        // In production, show a generic error page
        http_response_code(500);
        include APP_ROOT . '/src/Views/errors/500.php';
    }

    exit(1);
}