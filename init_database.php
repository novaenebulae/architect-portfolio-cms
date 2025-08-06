<?php
/**
 * Database Initialization Script
 * 
 * This script initializes the SQLite database with the required tables
 * by executing the SQL commands in the init.sql file.
 */

try {
    echo "Initializing database...\n";
    
    // Database file path
    $dbFile = __DIR__ . '/data/cms_portfolio.sqlite';
    
    // SQL script path
    $sqlFile = __DIR__ . '/data/init.sql';
    
    // Check if the SQL file exists
    if (!file_exists($sqlFile)) {
        throw new Exception("SQL file not found: $sqlFile");
    }
    
    // Read SQL commands from file
    $sql = file_get_contents($sqlFile);
    if ($sql === false) {
        throw new Exception("Failed to read SQL file");
    }
    
    // Connect to SQLite database
    $db = new PDO("sqlite:$dbFile");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Execute SQL commands
    $result = $db->exec($sql);
    
    echo "Database initialized successfully.\n";
    echo "Tables created and test data inserted.\n";
    
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage() . "\n";
    exit(1);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}