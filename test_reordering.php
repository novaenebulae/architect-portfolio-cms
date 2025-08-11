<?php
/**
 * Test script to reproduce layout reordering issues
 */

require_once 'src/Core/Config.php';
require_once 'src/Core/Database.php';
require_once 'src/Core/Model.php';
require_once 'src/Models/Layout.php';
require_once 'src/Models/Item.php';

use Core\Database;
use Models\Layout;

echo "=== Layout Reordering Test ===\n";

try {
    // Initialize database
    $db = Database::getInstance();
    
    // Initialize Layout model
    $layoutModel = new Layout();
    
    echo "1. Current homepage layout (parentitemid=0):\n";
    $homepageItems = $layoutModel->getForPage(0);
    foreach ($homepageItems as $item) {
        echo "   ID: {$item['id']}, Type: {$item['itemtype']}, ItemID: {$item['itemid']}, Sort: {$item['sortorder']}, Title: " . ($item['title'] ?? 'N/A') . "\n";
    }
    
    echo "\n2. Current project layout (checking first project if exists):\n";
    // Find first project
    $sql = "SELECT id FROM item WHERE itemtype = 'project' LIMIT 1";
    $project = $db->fetch($sql, []);
    
    if ($project) {
        $projectId = $project['id'];
        echo "   Testing with project ID: $projectId\n";
        
        $projectItems = $layoutModel->getForPage($projectId);
        foreach ($projectItems as $item) {
            echo "   ID: {$item['id']}, Type: {$item['itemtype']}, ItemID: {$item['itemid']}, Sort: {$item['sortorder']}, Title: " . ($item['title'] ?? 'N/A') . "\n";
        }
    } else {
        echo "   No projects found in database.\n";
    }
    
    // Test reorder functionality if we have items
    if (!empty($homepageItems) && count($homepageItems) >= 2) {
        echo "\n3. Testing reorder functionality on homepage:\n";
        
        // Get current order
        $currentOrder = array_map(function($item) { return $item['id']; }, $homepageItems);
        echo "   Current order: " . implode(', ', $currentOrder) . "\n";
        
        // Create reversed order for testing
        $newOrder = array_reverse($currentOrder);
        echo "   New order to test: " . implode(', ', $newOrder) . "\n";
        
        // Test the reorder method
        $result = $layoutModel->reorder(0, $newOrder);
        echo "   Reorder result: " . ($result ? 'SUCCESS' : 'FAILED') . "\n";
        
        if ($result) {
            echo "   Checking database after reorder:\n";
            $updatedItems = $layoutModel->getForPage(0);
            foreach ($updatedItems as $item) {
                echo "     ID: {$item['id']}, Sort: {$item['sortorder']}\n";
            }
            
            // Revert back to original order
            echo "   Reverting to original order...\n";
            $revertResult = $layoutModel->reorder(0, $currentOrder);
            echo "   Revert result: " . ($revertResult ? 'SUCCESS' : 'FAILED') . "\n";
        }
    } else {
        echo "\n3. Cannot test reorder - need at least 2 items in homepage layout\n";
    }
    
    echo "\n4. Checking database constraints and indexes:\n";
    $sql = "PRAGMA index_list('layout')";
    $indexes = $db->fetchAll($sql, []);
    echo "   Layout table indexes:\n";
    foreach ($indexes as $index) {
        echo "     - " . $index['name'] . "\n";
    }
    
    $sql = "PRAGMA table_info('layout')";
    $columns = $db->fetchAll($sql, []);
    echo "   Layout table columns:\n";
    foreach ($columns as $column) {
        echo "     - " . $column['name'] . " (" . $column['type'] . ", not null: " . $column['notnull'] . ")\n";
    }
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}

echo "\n=== Test Complete ===\n";