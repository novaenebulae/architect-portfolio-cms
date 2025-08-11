<?php
/**
 * Architect Portfolio CMS
 *
 * Main entry point for the application
 * All requests are routed through this file
 */

// Define the application root directory
use Core\Database;
use Core\Request;
use Core\Router;

define('APP_ROOT', __DIR__);

// === CONFIGURATION DES LOGS (AJOUT) ===
// Créer le dossier logs s'il n'existe pas
$logDir = APP_ROOT . '/logs';
if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
}

// Configurer le fichier de log PHP
$phpLogFile = $logDir . '/php_errors.log';
ini_set('log_errors', '1');
ini_set('error_log', $phpLogFile);

// Log de démarrage pour confirmer que ça marche
error_log("=== Application démarrée - " . date('Y-m-d H:i:s') . " ===");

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
    error_log("Mode DEBUG activé");
} else {
    error_reporting(E_ERROR | E_PARSE);
    ini_set('display_errors', 0);
    error_log("Mode PRODUCTION activé");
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

    // Log les classes non trouvées pour debug
    error_log("Autoloader: Classe non trouvée - $class (fichier: $file)");
    return false;
});

// Load configuration
$config = [
    'app' => require APP_ROOT . '/config/app.php',
    'database' => require APP_ROOT . '/config/database.php',
    'routes' => require APP_ROOT . '/config/routes.php',
];

error_log("Configuration chargée");

// Initialize error handling
set_error_handler(function ($severity, $message, $file, $line) use ($config) {
    if (!(error_reporting() & $severity)) {
        // This error code is not included in error_reporting
        return;
    }

    // Log the error avec plus de détails
    $severityName = '';
    switch ($severity) {
        case E_ERROR: $severityName = 'ERROR'; break;
        case E_WARNING: $severityName = 'WARNING'; break;
        case E_NOTICE: $severityName = 'NOTICE'; break;
        case E_USER_ERROR: $severityName = 'USER_ERROR'; break;
        case E_USER_WARNING: $severityName = 'USER_WARNING'; break;
        case E_USER_NOTICE: $severityName = 'USER_NOTICE'; break;
        default: $severityName = 'UNKNOWN'; break;
    }

    error_log("PHP $severityName: $message in $file on line $line");

    // Log aussi dans le fichier de l'app si configuré
    if (isset($config['app']['logging']['enabled']) && $config['app']['logging']['enabled']) {
        $errorMessage = date('Y-m-d H:i:s') . " - Error: $message in $file on line $line" . PHP_EOL;
        error_log($errorMessage, 3, $config['app']['logging']['error_file']);
    }

    // Display error in debug mode
    if (isset($config['app']['debug']) && $config['app']['debug']) {
        echo "<h1>Error</h1>";
        echo "<p>$message in $file on line $line</p>";
    } else {
        // In production, show a generic error page
        http_response_code(500);
        if (file_exists(APP_ROOT . '/src/Views/errors/500.php')) {
            include APP_ROOT . '/src/Views/errors/500.php';
        } else {
            echo "Une erreur interne s'est produite.";
        }
    }

    exit(1);
});

// Initialize the application
try {
    error_log("Initialisation de l'application...");

    // Check if SQLite extension is available
    if (!extension_loaded('pdo_sqlite')) {
        throw new Exception('PDO SQLite extension is not available. Please install it before continuing.');
    }
    error_log("Extension PDO SQLite disponible");

    // Initialize the database connection
    $db = new Database($config['database']);
    error_log("Connexion base de données initialisée");
    
    // Make database and config globally available for controllers
    global $db, $config;

    // Initialize the router
    $router = new Router($config['routes']);
    error_log("Router initialisé");

    // Process the request
    $request = new Request();
    error_log("Request créée: " . $request->getMethod() . " " . $request->getPath());

    // Route the request
    $response = $router->dispatch($request);
    error_log("Request routée avec succès");

    // Send the response
    $response->send();

} catch (Exception $e) {
    // Log the error avec stack trace complet
    error_log("EXCEPTION: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());
    error_log("Stack trace: " . $e->getTraceAsString());

    // Log aussi dans le fichier de l'app si configuré
    if (isset($config['app']['logging']['enabled']) && $config['app']['logging']['enabled']) {
        $errorMessage = date('Y-m-d H:i:s') . " - Exception: " . $e->getMessage() .
            " in " . $e->getFile() . " on line " . $e->getLine() . PHP_EOL;
        error_log($errorMessage, 3, $config['app']['logging']['error_file']);
    }

    // Display error in debug mode
    if (isset($config['app']['debug']) && $config['app']['debug']) {
        echo "<h1>Exception</h1>";
        echo "<p>" . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine() . "</p>";
        echo "<h2>Stack Trace</h2>";
        echo "<pre>" . $e->getTraceAsString() . "</pre>";
    } else {
        // In production, show a generic error page
        http_response_code(500);
        if (file_exists(APP_ROOT . '/src/Views/errors/500.php')) {
            include APP_ROOT . '/src/Views/errors/500.php';
        } else {
            echo "Une erreur interne s'est produite.";
        }
    }

    exit(1);
}