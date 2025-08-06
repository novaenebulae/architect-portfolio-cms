<?php
// Test SQLite functionality
echo "Testing SQLite functionality...\n";

try {
    // Create a new PDO instance
    $db = new PDO('sqlite::memory:');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create a test table
    $db->exec("CREATE TABLE test (id INTEGER PRIMARY KEY, name TEXT)");
    
    // Insert a test record
    $db->exec("INSERT INTO test (name) VALUES ('Test Record')");
    
    // Query the test record
    $stmt = $db->query("SELECT * FROM test");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Output the result
    echo "SQLite test successful!\n";
    echo "Retrieved record: ID = {$result['id']}, Name = {$result['name']}\n";
    
    echo "PDO drivers available: " . implode(', ', PDO::getAvailableDrivers()) . "\n";
    
} catch (PDOException $e) {
    echo "SQLite test failed: " . $e->getMessage() . "\n";
}
?>