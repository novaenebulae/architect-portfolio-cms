<?php
/**
 * Layout API Test
 * 
 * Tests the Layout API endpoints
 */

use Core\Database;
use Models\User;

define('APP_ROOT', dirname(__DIR__, 2));

require_once APP_ROOT . '/config/app.php';
require_once APP_ROOT . '/config/database.php';
require_once APP_ROOT . '/src/Core/Database.php';
require_once APP_ROOT . '/src/Core/Model.php';
require_once APP_ROOT . '/src/Models/Item.php';
require_once APP_ROOT . '/src/Models/User.php';

// Test class
class LayoutApiTest {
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
     * Test layout element ID
     * 
     * @var int
     */
    private $testLayoutId;
    
    /**
     * Test project ID for layout testing
     * 
     * @var int
     */
    private $testProjectId;
    
    /**
     * Constructor
     */
    public function __construct() {
        global $config;
        
        // Set base URL from config or default to localhost
        $this->baseUrl = isset($config['app']['url']) ? $config['app']['url'] : 'http://localhost';
        $this->baseUrl .= '/api';
        
        echo "Layout API Test initialized with base URL: {$this->baseUrl}\n";
        
        // Get authentication token
        $this->getAuthToken();
        
        // Create a test project for layout testing
        $this->createTestProject();
    }
    
    /**
     * Get authentication token
     * 
     * @return void
     */
    private function getAuthToken() {
        // For testing purposes, we'll get a token directly from the database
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
    }
    
    /**
     * Create a test project for layout testing
     * 
     * @return void
     */
    private function createTestProject() {
        // Create a test project using the API
        $projectData = [
            'title' => 'Layout Test Project ' . time(),
            'itemtype' => 'project',
            'subtitle' => 'Test project for layout API testing',
            'header' => date('Y'),
            'footer' => 'Test',
            'content' => '<p>This is a test project for layout API testing.</p>',
            'metadata' => [
                'surface' => 250,
                'volume' => 750,
                'cost' => 500000,
                'client' => 'Test Client',
                'location' => 'Test Location'
            ]
        ];
        
        $response = $this->request('POST', '/projects', $projectData);
        
        if ($response['code'] !== 201 || !isset($response['data']['data']['id'])) {
            die("Error: Failed to create test project for layout testing.\n");
        }
        
        $this->testProjectId = $response['data']['data']['id'];
        echo "Test project created with ID: {$this->testProjectId}\n";
    }
    
    /**
     * Clean up test data
     * 
     * @return void
     */
    public function cleanup() {
        echo "\n=== Cleaning up test data ===\n";
        
        // Delete test project
        if ($this->testProjectId) {
            $response = $this->request('DELETE', "/projects/{$this->testProjectId}");
            if ($response['code'] === 204) {
                echo "Test project deleted successfully.\n";
            } else {
                echo "Warning: Failed to delete test project.\n";
            }
        }
        
        echo "Cleanup completed.\n";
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
     * Test getting layout structure
     * 
     * @return void
     */
    public function testGetLayout() {
        echo "\n=== Testing GET /layout ===\n";
        
        $response = $this->request('GET', '/layout');
        
        $this->assert($response['code'] === 200, "Response code should be 200");
        $this->assert(isset($response['data']['success']), "Response should have success field");
        $this->assert($response['data']['success'] === true, "Success should be true");
        $this->assert(isset($response['data']['data']), "Response should have data field");
        $this->assert(is_array($response['data']['data']), "Data should be an array");
        $this->assert(isset($response['data']['meta']), "Response should have meta field");
        
        echo "Layout elements found: " . count($response['data']['data']) . "\n";
        
        return $response['data']['data'];
    }
    
    /**
     * Test creating a layout element
     * 
     * @return int Created layout element ID
     */
    public function testCreateLayoutElement() {
        echo "\n=== Testing POST /layout ===\n";
        
        $layoutData = [
            'parentitemid' => 0,
            'sortorder' => 1,
            'itemtype' => 'project',
            'itemid' => $this->testProjectId
        ];
        
        $response = $this->request('POST', '/layout', $layoutData);
        
        $this->assert($response['code'] === 201, "Response code should be 201");
        $this->assert(isset($response['data']['success']), "Response should have success field");
        $this->assert($response['data']['success'] === true, "Success should be true");
        $this->assert(isset($response['data']['data']['id']), "Response should have layout element ID");
        
        echo "Layout element created with ID: " . $response['data']['data']['id'] . "\n";
        
        $this->testLayoutId = $response['data']['data']['id'];
        return $this->testLayoutId;
    }
    
    /**
     * Test getting a single layout element
     * 
     * @param int $layoutId Layout element ID
     * @return void
     */
    public function testGetLayoutElement($layoutId) {
        echo "\n=== Testing GET /layout/{$layoutId} ===\n";
        
        $response = $this->request('GET', "/layout/{$layoutId}");
        
        $this->assert($response['code'] === 200, "Response code should be 200");
        $this->assert(isset($response['data']['success']), "Response should have success field");
        $this->assert($response['data']['success'] === true, "Success should be true");
        $this->assert(isset($response['data']['data']['id']), "Response should have layout element ID");
        $this->assert($response['data']['data']['id'] == $layoutId, "Layout element ID should match");
        
        echo "Layout element found with itemtype: " . $response['data']['data']['itemtype'] . "\n";
        
        return $response['data']['data'];
    }
    
    /**
     * Test updating a layout element
     * 
     * @param int $layoutId Layout element ID
     * @return void
     */
    public function testUpdateLayoutElement($layoutId) {
        echo "\n=== Testing PUT /layout/{$layoutId} ===\n";
        
        $updateData = [
            'sortorder' => 2
        ];
        
        $response = $this->request('PUT', "/layout/{$layoutId}", $updateData);
        
        $this->assert($response['code'] === 200, "Response code should be 200");
        $this->assert(isset($response['data']['success']), "Response should have success field");
        $this->assert($response['data']['success'] === true, "Success should be true");
        $this->assert(isset($response['data']['data']['id']), "Response should have layout element ID");
        $this->assert($response['data']['data']['id'] == $layoutId, "Layout element ID should match");
        $this->assert($response['data']['data']['sortorder'] == $updateData['sortorder'], "Sort order should be updated");
        
        echo "Layout element updated with sort order: " . $response['data']['data']['sortorder'] . "\n";
        
        return $response['data']['data'];
    }
    
    /**
     * Test creating a child layout element
     * 
     * @param int $parentId Parent layout element ID
     * @return int Created child layout element ID
     */
    public function testCreateChildLayoutElement($parentId) {
        echo "\n=== Testing POST /layout (child element) ===\n";
        
        $layoutData = [
            'parentitemid' => $parentId,
            'sortorder' => 1,
            'itemtype' => 'separator',
            'itemid' => 0
        ];
        
        $response = $this->request('POST', '/layout', $layoutData);
        
        $this->assert($response['code'] === 201, "Response code should be 201");
        $this->assert(isset($response['data']['success']), "Response should have success field");
        $this->assert($response['data']['success'] === true, "Success should be true");
        $this->assert(isset($response['data']['data']['id']), "Response should have layout element ID");
        $this->assert($response['data']['data']['parentitemid'] == $parentId, "Parent ID should match");
        
        echo "Child layout element created with ID: " . $response['data']['data']['id'] . "\n";
        
        return $response['data']['data']['id'];
    }
    
    /**
     * Test reordering layout elements
     * 
     * @return void
     */
    public function testReorderLayoutElements() {
        echo "\n=== Testing POST /layout/reorder ===\n";
        
        // First, create another layout element
        $layoutData = [
            'parentitemid' => 0,
            'sortorder' => 3,
            'itemtype' => 'separator',
            'itemid' => 0
        ];
        
        $response = $this->request('POST', '/layout', $layoutData);
        $secondLayoutId = $response['data']['data']['id'];
        
        // Now reorder the elements
        $reorderData = [
            'items' => [$secondLayoutId, $this->testLayoutId],
            'parentItemId' => 0
        ];
        
        $response = $this->request('POST', '/layout/reorder', $reorderData);
        
        $this->assert($response['code'] === 200, "Response code should be 200");
        $this->assert(isset($response['data']['success']), "Response should have success field");
        $this->assert($response['data']['success'] === true, "Success should be true");
        $this->assert(isset($response['data']['data']), "Response should have data field");
        $this->assert(is_array($response['data']['data']), "Data should be an array");
        
        // Verify the order
        $this->assert($response['data']['data'][0]['id'] == $secondLayoutId, "First element should be the second layout element");
        $this->assert($response['data']['data'][1]['id'] == $this->testLayoutId, "Second element should be the first layout element");
        
        echo "Layout elements reordered successfully.\n";
        
        // Clean up the second layout element
        $this->request('DELETE', "/layout/{$secondLayoutId}");
        
        return true;
    }
    
    /**
     * Test deleting a layout element
     * 
     * @param int $layoutId Layout element ID
     * @return void
     */
    public function testDeleteLayoutElement($layoutId) {
        echo "\n=== Testing DELETE /layout/{$layoutId} ===\n";
        
        $response = $this->request('DELETE', "/layout/{$layoutId}");
        
        $this->assert($response['code'] === 204, "Response code should be 204");
        
        echo "Layout element deleted successfully.\n";
        
        // Verify that the layout element is deleted
        $verifyResponse = $this->request('GET', "/layout/{$layoutId}");
        $this->assert($verifyResponse['code'] === 404, "Layout element should not be found after deletion");
        
        return true;
    }
    
    /**
     * Test validation errors
     * 
     * @return void
     */
    public function testValidationErrors() {
        echo "\n=== Testing Validation Errors ===\n";
        
        // Test creating a layout element with invalid data
        $invalidData = [
            // Missing required fields
            'parentitemid' => 0
        ];
        
        $response = $this->request('POST', '/layout', $invalidData);
        
        $this->assert($response['code'] === 422, "Response code should be 422");
        $this->assert(isset($response['data']['success']), "Response should have success field");
        $this->assert($response['data']['success'] === false, "Success should be false");
        $this->assert(isset($response['data']['errors']), "Response should have errors field");
        $this->assert(is_array($response['data']['errors']), "Errors should be an array");
        
        echo "Validation errors: " . json_encode($response['data']['errors']) . "\n";
        
        // Test circular dependency
        $circularData = [
            'parentitemid' => 999, // Non-existent parent
            'sortorder' => 1,
            'itemtype' => 'project',
            'itemid' => $this->testProjectId
        ];
        
        $response = $this->request('POST', '/layout', $circularData);
        
        $this->assert($response['code'] === 422, "Response code should be 422");
        $this->assert(isset($response['data']['success']), "Response should have success field");
        $this->assert($response['data']['success'] === false, "Success should be false");
        
        echo "Circular dependency validation: " . $response['data']['message'] . "\n";
        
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
        
        // Try to get layout with invalid token
        $response = $this->request('GET', '/layout');
        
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
        echo "\n=== Running Layout API Tests ===\n";
        
        try {
            // Test getting layout structure
            $this->testGetLayout();
            
            // Test creating a layout element
            $layoutId = $this->testCreateLayoutElement();
            
            // Test getting a single layout element
            $this->testGetLayoutElement($layoutId);
            
            // Test updating a layout element
            $this->testUpdateLayoutElement($layoutId);
            
            // Test creating a child layout element
            $childLayoutId = $this->testCreateChildLayoutElement($layoutId);
            
            // Test reordering layout elements
            $this->testReorderLayoutElements();
            
            // Test deleting layout elements
            $this->testDeleteLayoutElement($childLayoutId);
            $this->testDeleteLayoutElement($layoutId);
            
            // Test validation errors
            $this->testValidationErrors();
            
            // Test authentication errors
            $this->testAuthenticationErrors();
            
            echo "\n=== Layout API Tests Completed ===\n";
        } finally {
            // Clean up test data
            $this->cleanup();
        }
    }
}

// Run the tests if this file is executed directly
if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'])) {
    $test = new LayoutApiTest();
    $test->runTests();
}