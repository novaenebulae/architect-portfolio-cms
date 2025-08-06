<?php
/**
 * Database Configuration
 * 
 * This file contains the configuration for the SQLite database connection.
 */

return [
    // SQLite database file path
    'file_path' => __DIR__ . '/../data/cms_portfolio.sqlite',
    
    // PDO options
    'options' => [
        // Convert errors to exceptions
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        
        // Return rows as associative arrays
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        
        // Don't emulate prepared statements
        PDO::ATTR_EMULATE_PREPARES => false,
    ],
    
    // Timezone configuration
    'timezone' => 'Europe/Paris',
    
    // SQLite performance parameters
    'pragmas' => [
        // Enable foreign keys
        'foreign_keys' => 'ON',
        
        // Use memory for temporary storage
        'temp_store' => 'MEMORY',
        
        // Use Write-Ahead Logging for better concurrency
        'journal_mode' => 'WAL',
        
        // Synchronous setting (NORMAL provides good safety with better performance)
        'synchronous' => 'NORMAL',
        
        // Cache size in pages (larger cache improves performance)
        'cache_size' => '5000',
        
        // Secure delete (overwrite deleted content with zeros)
        'secure_delete' => 'OFF',
    ],
    
    // Backup settings
    'backup' => [
        'enabled' => true,
        'directory' => __DIR__ . '/../data/backups',
        'frequency' => 'daily', // daily, weekly, monthly
        'keep' => 7, // number of backups to keep
    ],
];