<?php
/**
 * Cabinet API Test
 *
 * Tests the Cabinet API endpoints
 */

use Core\Config;
use Core\Database;
use Models\User;

define('APP_ROOT', dirname(__DIR__, 2));

// Include test classes
require_once APP_ROOT . '/config/app.php';
require_once APP_ROOT . '/config/database.php';
require_once APP_ROOT . '/src/Core/Database.php';
require_once APP_ROOT . '/src/Core/Model.php';
require_once APP_ROOT . '/src/Models/Item.php';
require_once APP_ROOT . '/src/Models/User.php';

// Test class
class CabinetApiTest {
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
     * Original cabinet data
     *
     * @var array
     */
    private $originalCabinetData;

    /**
     * Constructor
     */
    public function __construct() {
        // Charger la configuration
        Config::load(APP_ROOT . '/config');

        // Set base URL from config or default to localhost
        $this->baseUrl = Config::get('app.url', 'http://localhost');
        $this->baseUrl .= '/api';

        echo "Cabinet API Test initialized with base URL: {$this->baseUrl}\n";

        // Get authentication token
        $this->getAuthToken();

        // Store original cabinet data for restoration after tests
        $this->backupCabinetData();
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

    /**
     * Backup original cabinet data
     *
     * @return void
     */
    private function backupCabinetData() {
        $response = $this->request('GET', '/cabinet');

        if ($response['code'] !== 200 || !isset($response['data']['data'])) {
            echo "Warning: Failed to backup original cabinet data. Restoration after tests may not be possible.\n";
            return;
        }

        $this->originalCabinetData = $response['data']['data'];
        echo "Original cabinet data backed up successfully.\n";
    }

    /**
     * Restore original cabinet data
     *
     * @return void
     */
    public function restoreOriginalData() {
        echo "\n=== Restoring original cabinet data ===\n";

        if (!$this->originalCabinetData) {
            echo "No original data to restore.\n";
            return;
        }

        $response = $this->request('PUT', '/cabinet', $this->originalCabinetData);

        if ($response['code'] === 200) {
            echo "Original cabinet data restored successfully.\n";
        } else {
            echo "Warning: Failed to restore original cabinet data.\n";
        }
    }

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
     * Test getting cabinet information
     *
     * @return void
     */
    public function testGetCabinetInfo() {
        echo "\n=== Testing GET /cabinet ===\n";

        $response = $this->request('GET', '/cabinet');

        $this->assert($response['code'] === 200, "Response code should be 200");
        $this->assert(isset($response['data']['success']), "Response should have success field");
        $this->assert($response['data']['success'] === true, "Success should be true");
        $this->assert(isset($response['data']['data']), "Response should have data field");
        $this->assert(is_array($response['data']['data']), "Data should be an array");

        echo "Cabinet information retrieved successfully.\n";

        return $response['data']['data'];
    }

    /**
     * Test updating cabinet information
     *
     * @return void
     */
    public function testUpdateCabinetInfo() {
        echo "\n=== Testing PUT /cabinet ===\n";

        $updateData = [
            'basic' => [
                'name' => 'Test Cabinet Name ' . time(),
                'director' => 'Test Director'
            ],
            'contact' => [
                'phone' => '+352 12 34 56 78',
                'email' => 'test@example.com'
            ]
        ];

        $response = $this->request('PUT', '/cabinet', $updateData);

        $this->assert($response['code'] === 200, "Response code should be 200");
        $this->assert(isset($response['data']['success']), "Response should have success field");
        $this->assert($response['data']['success'] === true, "Success should be true");
        $this->assert(isset($response['data']['data']), "Response should have data field");
        $this->assert(isset($response['data']['data']['basic']), "Data should have basic field");
        $this->assert($response['data']['data']['basic']['name'] === $updateData['basic']['name'], "Name should be updated");

        echo "Cabinet information updated successfully.\n";

        return $response['data']['data'];
    }

    /**
     * Test validation errors
     *
     * @return void
     */
    public function testValidationErrors() {
        echo "\n=== Testing Validation Errors ===\n";

        // Test updating contact with invalid email
        $invalidContactData = [
            'contact' => [
                'email' => 'invalid-email'
            ]
        ];

        $response = $this->request('PUT', '/cabinet', $invalidContactData);

        $this->assert($response['code'] === 422 || $response['code'] === 400, "Response code should be 422 or 400");
        $this->assert(isset($response['data']['success']), "Response should have success field");
        $this->assert($response['data']['success'] === false, "Success should be false");

        echo "Validation error for invalid email handled correctly.\n";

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

        // Try to get cabinet info with invalid token
        $response = $this->request('GET', '/cabinet');

        $this->assert($response['code'] === 401, "Response code should be 401");
        $this->assert(isset($response['data']['success']), "Response should have success field");
        $this->assert($response['data']['success'] === false, "Success should be false");

        echo "Authentication error handled correctly.\n";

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
        echo "\n=== Running Cabinet API Tests ===\n";

        // Test getting cabinet information
        $this->testGetCabinetInfo();

        // Test updating cabinet information
        $this->testUpdateCabinetInfo();

        // Test validation errors
        $this->testValidationErrors();

        // Test authentication errors
        $this->testAuthenticationErrors();

        echo "\n=== Cabinet API Tests Completed ===\n";
    }
}

// Si ce fichier est exécuté directement, lancer les tests
if (basename(__FILE__) === basename($_SERVER['SCRIPT_NAME'])) {
    $test = new CabinetApiTest();
    $test->runTests();
    $test->restoreOriginalData();
}