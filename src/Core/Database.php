<?php
namespace Core;

use PDO;
use PDOException;
use Exception;

/**
 * Database Class
 * 
 * Handles database connections and queries using PDO for SQLite
 */
class Database
{
    /**
     * PDO instance
     *
     * @var PDO
     */
    private $pdo;
    
    /**
     * Database configuration
     *
     * @var array
     */
    private $config;
    
    /**
     * Whether a transaction is active
     *
     * @var bool
     */
    private $transactionActive = false;
    
    /**
     * Constructor
     *
     * @param array $config Database configuration
     * @throws PDOException If connection fails
     */
    public function __construct(array $config)
    {
        $this->config = $config;
        $this->connect();
        $this->setPragmas();
    }
    
    /**
     * Connect to the SQLite database
     *
     * @throws PDOException If connection fails
     * @return void
     */
    private function connect()
    {
        try {
            // Create PDO instance
            $this->pdo = new PDO('sqlite:' . $this->config['file_path'], null, null, $this->config['options']);
            
        } catch (PDOException $e) {
            throw new PDOException("Database connection failed: " . $e->getMessage());
        }
    }
    
    /**
     * Set SQLite pragmas for performance and security
     *
     * @return void
     */
    private function setPragmas()
    {
        if (isset($this->config['pragmas']) && is_array($this->config['pragmas'])) {
            foreach ($this->config['pragmas'] as $pragma => $value) {
                $this->pdo->exec("PRAGMA $pragma = $value;");
            }
        }
    }
    
    /**
     * Get the PDO instance
     *
     * @return PDO
     */
    public function getPdo()
    {
        return $this->pdo;
    }
    
    /**
     * Execute a query and return the statement
     *
     * @param string $sql SQL query
     * @param array $params Parameters for the query
     * @throws PDOException If query fails
     * @return \PDOStatement
     */
    public function query($sql, $params = [])
    {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            throw new PDOException("Query failed: " . $e->getMessage());
        }
    }
    
    /**
     * Execute a query and return all rows
     *
     * @param string $sql SQL query
     * @param array $params Parameters for the query
     * @throws PDOException If query fails
     * @return array
     */
    public function fetchAll($sql, $params = [])
    {
        return $this->query($sql, $params)->fetchAll();
    }
    
    /**
     * Execute a query and return a single row
     *
     * @param string $sql SQL query
     * @param array $params Parameters for the query
     * @throws PDOException If query fails
     * @return array|false
     */
    public function fetch($sql, $params = [])
    {
        return $this->query($sql, $params)->fetch();
    }
    
    /**
     * Execute a query and return a single value
     *
     * @param string $sql SQL query
     * @param array $params Parameters for the query
     * @throws PDOException If query fails
     * @return mixed
     */
    public function fetchColumn($sql, $params = [])
    {
        return $this->query($sql, $params)->fetchColumn();
    }
    
    /**
     * Execute a query and return the number of affected rows
     *
     * @param string $sql SQL query
     * @param array $params Parameters for the query
     * @throws PDOException If query fails
     * @return int
     */
    public function execute($sql, $params = [])
    {
        return $this->query($sql, $params)->rowCount();
    }
    
    /**
     * Insert a record and return the last insert ID
     *
     * @param string $table Table name
     * @param array $data Associative array of column => value
     * @throws PDOException If query fails
     * @return int Last insert ID
     */
    public function insert($table, $data)
    {
        // Build column and placeholder lists
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        
        // Build SQL query
        $sql = "INSERT INTO $table ($columns) VALUES ($placeholders)";
        
        // Execute query
        $this->query($sql, array_values($data));
        
        // Return last insert ID
        return $this->pdo->lastInsertId();
    }
    
    /**
     * Update a record
     *
     * @param string $table Table name
     * @param array $data Associative array of column => value
     * @param string $where Where clause
     * @param array $params Parameters for the where clause
     * @throws PDOException If query fails
     * @return int Number of affected rows
     */
    public function update($table, $data, $where, $params = [])
    {
        // Build set clause
        $set = [];
        foreach ($data as $column => $value) {
            $set[] = "$column = ?";
        }
        $set = implode(', ', $set);
        
        // Build SQL query
        $sql = "UPDATE $table SET $set WHERE $where";
        
        // Combine data and where parameters
        $params = array_merge(array_values($data), $params);
        
        // Execute query
        return $this->execute($sql, $params);
    }
    
    /**
     * Delete a record
     *
     * @param string $table Table name
     * @param string $where Where clause
     * @param array $params Parameters for the where clause
     * @throws PDOException If query fails
     * @return int Number of affected rows
     */
    public function delete($table, $where, $params = [])
    {
        // Build SQL query
        $sql = "DELETE FROM $table WHERE $where";
        
        // Execute query
        return $this->execute($sql, $params);
    }
    
    /**
     * Begin a transaction
     *
     * @throws Exception If a transaction is already active
     * @return bool
     */
    public function beginTransaction()
    {
        if ($this->transactionActive) {
            throw new Exception("Transaction already active");
        }
        
        $this->transactionActive = $this->pdo->beginTransaction();
        return $this->transactionActive;
    }
    
    /**
     * Commit a transaction
     *
     * @throws Exception If no transaction is active
     * @return bool
     */
    public function commit()
    {
        if (!$this->transactionActive) {
            throw new Exception("No active transaction to commit");
        }
        
        $this->transactionActive = false;
        return $this->pdo->commit();
    }
    
    /**
     * Rollback a transaction
     *
     * @throws Exception If no transaction is active
     * @return bool
     */
    public function rollback()
    {
        if (!$this->transactionActive) {
            throw new Exception("No active transaction to rollback");
        }
        
        $this->transactionActive = false;
        return $this->pdo->rollBack();
    }
    
    /**
     * Create a backup of the database
     *
     * @param string $backupPath Path to save the backup
     * @throws Exception If backup fails
     * @return bool
     */
    public function backup($backupPath = null)
    {
        // If no backup path provided, use the default from config
        if ($backupPath === null) {
            if (!isset($this->config['backup']['directory'])) {
                throw new Exception("No backup directory specified");
            }
            
            // Create backup directory if it doesn't exist
            if (!is_dir($this->config['backup']['directory'])) {
                if (!mkdir($this->config['backup']['directory'], 0775, true)) {
                    throw new Exception("Failed to create backup directory");
                }
            }
            
            // Generate backup filename with timestamp
            $backupPath = $this->config['backup']['directory'] . '/backup_' . date('Y-m-d_H-i-s') . '.sqlite';
        }
        
        // Create a backup using SQLite's backup API via PDO
        try {
            // Close any open transactions
            if ($this->transactionActive) {
                $this->rollback();
            }
            
            // Copy the database file
            if (!copy($this->config['file_path'], $backupPath)) {
                throw new Exception("Failed to create backup");
            }
            
            return true;
        } catch (Exception $e) {
            throw new Exception("Backup failed: " . $e->getMessage());
        }
    }
}