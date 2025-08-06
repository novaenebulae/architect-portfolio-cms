<?php
/**
 * Test Database Connection
 * 
 * This script tests the database connection and basic CRUD operations
 * using the Database class from the application.
 */

// Define the application root directory
define('APP_ROOT', dirname(__DIR__));

// Load the database configuration
$config = require APP_ROOT . '/config/database.php';

// Include the Database class
require_once APP_ROOT . '/src/Core/Database.php';

echo "Testing database connection and CRUD operations...\n";

try {
    // Create a new Database instance
    $db = new Core\Database($config);
    echo "Database connection successful!\n";
    
    // Test SELECT operation
    echo "\nTesting SELECT operation:\n";
    $users = $db->fetchAll("SELECT * FROM user");
    echo "Found " . count($users) . " user(s):\n";
    foreach ($users as $user) {
        echo "- ID: {$user['id']}, Email: {$user['email']}, Role: {$user['role']}\n";
    }
    
    // Test INSERT operation
    echo "\nTesting INSERT operation:\n";
    $testItemId = $db->insert('item', [
        'itemtype' => 'test',
        'title' => 'Test Item',
        'subtitle' => 'Created by test script',
        'content' => 'This is a test item created by the test_database_connection.php script.'
    ]);
    echo "Inserted new item with ID: $testItemId\n";
    
    // Test SELECT on the newly inserted item
    $testItem = $db->fetch("SELECT * FROM item WHERE id = ?", [$testItemId]);
    echo "Retrieved test item: Title = {$testItem['title']}, Type = {$testItem['itemtype']}\n";
    
    // Test UPDATE operation
    echo "\nTesting UPDATE operation:\n";
    $updated = $db->update('item', 
        ['subtitle' => 'Updated by test script'], 
        'id = ?', 
        [$testItemId]
    );
    echo "Updated $updated row(s)\n";
    
    // Verify the update
    $updatedItem = $db->fetch("SELECT * FROM item WHERE id = ?", [$testItemId]);
    echo "Retrieved updated item: Title = {$updatedItem['title']}, Subtitle = {$updatedItem['subtitle']}\n";
    
    // Test DELETE operation
    echo "\nTesting DELETE operation:\n";
    $deleted = $db->delete('item', 'id = ?', [$testItemId]);
    echo "Deleted $deleted row(s)\n";
    
    // Verify the delete
    $count = $db->fetchColumn("SELECT COUNT(*) FROM item WHERE id = ?", [$testItemId]);
    echo "Items with ID $testItemId remaining: $count\n";
    
    echo "\nAll database operations completed successfully!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>