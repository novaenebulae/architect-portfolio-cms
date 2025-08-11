<?php
/**
 * Project API Test
 *
 * Tests the Project API endpoints
 */

// Définir la racine de l'application si pas déjà définie
use Core\Config;
use Core\Database;
use Models\User;

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__, 2));
}

// Charger l'autoloader
require_once APP_ROOT . '/src/bootstrap.php';

// Test class
class ProjectApiTest {
    /**
     * Base URL for API requests
     *
     * @var string
     */
    private $baseUrl;

    /**
     * Authentication token
     *
     * @var string
     */
    private $token;

    /**
     * Test project ID
     *
     * @var int
     */
    private $testProjectId;

    /**
     * Constructor
     */
    public function __construct() {
        // Charger la configuration
        Config::load(APP_ROOT . '/config');

        // Set base URL from config or default to localhost
        $this->baseUrl = Config::get('app.url', 'http://localhost');
        $this->baseUrl .= '/api';

        echo "Project API Test initialized with base URL: {$this->baseUrl}\n";

        // Get authentication token
        $this->getAuthToken();
    }

    /**
     * Get authentication token
     *
     * @return void
     */
    private function getAuthToken() {
        // For testing purposes, we'll get a token directly from the database
        try {
            $db = new Database();
            $userModel = new User($db);

            // Get admin user
            $user = $userModel->findByEmail('admin@example.com');

            if (!$user) {
                die("Error: Admin user not found. Please ensure the database is properly set up.\n");
            }

            // Generate a token for testing
            $this->token = $userModel->generateToken($user['id']);

            if (!$this->token) {
                die("Error: Failed to generate authentication token.\n");
            }

            echo "Authentication token generated successfully.\n";
        } catch (Exception $e) {
            die("Error initializing database or user model: " . $e->getMessage() . "\n");
        }
    }

    // ... reste des méthodes identique à votre code précédent ...

    /**
     * Make an HTTP request
     *
     * @param string $method HTTP method
     * @param string $endpoint API endpoint
     * @param array $data Request data
     * @return array Response data
     */
    private function request($method, $endpoint, $data = null) {
        $url = $this->baseUrl . $endpoint;

        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $this->token,
            'Content-Type: application/json',
            'Accept: application/json'
        ]);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($data) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            }
        } else if ($method === 'PUT') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
            if ($data) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            }
        } else if ($method === 'DELETE') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        return [
            'code' => $httpCode,
            'data' => json_decode($response, true)
        ];
    }

    /**
     * Assert that a condition is true
     *
     * @param bool $condition Condition to check
     * @param string $message Error message
     * @return void
     */
    private function assert($condition, $message) {
        if (!$condition) {
            echo "ASSERTION FAILED: {$message}\n";
        } else {
            echo "ASSERTION PASSED: {$message}\n";
        }
    }

    /**
     * Test getting all projects
     *
     * @return void
     */
    public function testGetProjects() {
        echo "\n=== Testing GET /projects ===\n";

        $response = $this->request('GET', '/projects');

        $this->assert($response['code'] === 200, "Response code should be 200");
        $this->assert(isset($response['data']['success']), "Response should have success field");
        $this->assert($response['data']['success'] === true, "Success should be true");
        $this->assert(isset($response['data']['data']), "Response should have data field");
        $this->assert(is_array($response['data']['data']), "Data should be an array");
        $this->assert(isset($response['data']['meta']['pagination']), "Response should have pagination metadata");

        echo "Projects found: " . count($response['data']['data']) . "\n";

        return $response['data']['data'];
    }

    /**
     * Test creating a project
     *
     * @return int Created project ID
     */
    public function testCreateProject() {
        echo "\n=== Testing POST /projects ===\n";

        $projectData = [
            'title' => 'Test Project ' . time(),
            'itemtype' => 'project',
            'subtitle' => 'Test project for API testing',
            'header' => date('Y'),
            'footer' => 'Test',
            'content' => '<p>This is a test project created by the API test script.</p>',
            'metadata' => [
                'surface' => 250,
                'volume' => 750,
                'cost' => 500000,
                'start_date' => date('Y-m-d'),
                'end_date' => date('Y-m-d', strtotime('+1 year')),
                'client' => 'Test Client',
                'location' => 'Test Location'
            ]
        ];

        $response = $this->request('POST', '/projects', $projectData);

        $this->assert($response['code'] === 201, "Response code should be 201");
        $this->assert(isset($response['data']['success']), "Response should have success field");
        $this->assert($response['data']['success'] === true, "Success should be true");
        $this->assert(isset($response['data']['data']['id']), "Response should have project ID");

        echo "Project created with ID: " . $response['data']['data']['id'] . "\n";

        $this->testProjectId = $response['data']['data']['id'];
        return $this->testProjectId;
    }

    /**
     * Test getting a single project
     *
     * @param int $projectId Project ID
     * @return void
     */
    public function testGetProject($projectId) {
        echo "\n=== Testing GET /projects/{$projectId} ===\n";

        $response = $this->request('GET', "/projects/{$projectId}");

        $this->assert($response['code'] === 200, "Response code should be 200");
        $this->assert(isset($response['data']['success']), "Response should have success field");
        $this->assert($response['data']['success'] === true, "Success should be true");
        $this->assert(isset($response['data']['data']['id']), "Response should have project ID");
        $this->assert($response['data']['data']['id'] == $projectId, "Project ID should match");

        echo "Project found: " . $response['data']['data']['title'] . "\n";

        return $response['data']['data'];
    }

    /**
     * Test updating a project
     *
     * @param int $projectId Project ID
     * @return void
     */
    public function testUpdateProject($projectId) {
        echo "\n=== Testing PUT /projects/{$projectId} ===\n";

        $updateData = [
            'title' => 'Updated Test Project ' . time(),
            'subtitle' => 'Updated test project for API testing',
            'content' => '<p>This is an updated test project.</p>',
            'metadata' => [
                'surface' => 300,
                'cost' => 600000
            ]
        ];

        $response = $this->request('PUT', "/projects/{$projectId}", $updateData);

        $this->assert($response['code'] === 200, "Response code should be 200");
        $this->assert(isset($response['data']['success']), "Response should have success field");
        $this->assert($response['data']['success'] === true, "Success should be true");
        $this->assert(isset($response['data']['data']['id']), "Response should have project ID");
        $this->assert($response['data']['data']['id'] == $projectId, "Project ID should match");
        $this->assert($response['data']['data']['title'] === $updateData['title'], "Title should be updated");

        echo "Project updated: " . $response['data']['data']['title'] . "\n";

        return $response['data']['data'];
    }

    /**
     * Test duplicating a project
     *
     * @param int $projectId Project ID
     * @return int Duplicated project ID
     */
    public function testDuplicateProject($projectId) {
        echo "\n=== Testing POST /projects/{$projectId}/duplicate ===\n";

        $response = $this->request('POST', "/projects/{$projectId}/duplicate");

        $this->assert($response['code'] === 201, "Response code should be 201");
        $this->assert(isset($response['data']['success']), "Response should have success field");
        $this->assert($response['data']['success'] === true, "Success should be true");
        $this->assert(isset($response['data']['data']['id']), "Response should have project ID");
        $this->assert($response['data']['data']['id'] != $projectId, "Duplicated project ID should be different");

        echo "Project duplicated with ID: " . $response['data']['data']['id'] . "\n";

        return $response['data']['data']['id'];
    }

    /**
     * Test deleting a project
     *
     * @param int $projectId Project ID
     * @return void
     */
    public function testDeleteProject($projectId) {
        echo "\n=== Testing DELETE /projects/{$projectId} ===\n";

        $response = $this->request('DELETE', "/projects/{$projectId}");

        $this->assert($response['code'] === 204, "Response code should be 204");

        echo "Project deleted successfully.\n";

        // Verify that the project is deleted
        $verifyResponse = $this->request('GET', "/projects/{$projectId}");
        $this->assert($verifyResponse['code'] === 404, "Project should not be found after deletion");

        return true;
    }

    /**
     * Test validation errors
     *
     * @return void
     */
    public function testValidationErrors() {
        echo "\n=== Testing Validation Errors ===\n";

        // Test creating a project with invalid data
        $invalidData = [
            // Missing required fields
            'subtitle' => 'Invalid project'
        ];

        $response = $this->request('POST', '/projects', $invalidData);

        $this->assert($response['code'] === 422, "Response code should be 422");
        $this->assert(isset($response['data']['success']), "Response should have success field");
        $this->assert($response['data']['success'] === false, "Success should be false");
        $this->assert(isset($response['data']['errors']), "Response should have errors field");
        $this->assert(is_array($response['data']['errors']), "Errors should be an array");

        echo "Validation errors: " . json_encode($response['data']['errors']) . "\n";

        return true;
    }

    /**
     * Test authentication errors
     *
     * @return void
     */
    public function testAuthenticationErrors() {
        echo "\n=== Testing Authentication Errors ===\n";

        // Save the current token
        $savedToken = $this->token;

        // Set an invalid token
        $this->token = 'invalid_token';

        // Try to get projects with invalid token
        $response = $this->request('GET', '/projects');

        $this->assert($response['code'] === 401, "Response code should be 401");
        $this->assert(isset($response['data']['success']), "Response should have success field");
        $this->assert($response['data']['success'] === false, "Success should be false");
        $this->assert(isset($response['data']['message']), "Response should have message field");
        $this->assert($response['data']['message'] === 'Unauthorized', "Message should be 'Unauthorized'");

        echo "Authentication error: " . $response['data']['message'] . "\n";

        // Restore the valid token
        $this->token = $savedToken;

        return true;
    }

    /**
     * Run all tests
     *
     * @return void
     */
    public function runTests() {
        echo "\n=== Running Project API Tests ===\n";

        // Test getting all projects
        $this->testGetProjects();

        // Test creating a project
        $projectId = $this->testCreateProject();

        // Test getting a single project
        $this->testGetProject($projectId);

        // Test updating a project
        $this->testUpdateProject($projectId);

        // Test duplicating a project
        $duplicatedProjectId = $this->testDuplicateProject($projectId);

        // Test deleting projects
        $this->testDeleteProject($projectId);
        $this->testDeleteProject($duplicatedProjectId);

        // Test validation errors
        $this->testValidationErrors();

        // Test authentication errors
        $this->testAuthenticationErrors();

        echo "\n=== Project API Tests Completed ===\n";
    }
}

// Si ce fichier est exécuté directement, lancer les tests
if (basename(__FILE__) === basename($_SERVER['SCRIPT_NAME'])) {
    $test = new ProjectApiTest();
    $test->runTests();
}