<?php
namespace Core;

use Exception;
use PDO;
use PDOException;
use PDOStatement;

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
     * @return PDOStatement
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
        try {
            error_log("Database::execute SQL: {$sql}");
            error_log("Database::execute params: " . json_encode($params));
            
            $stmt = $this->query($sql, $params);
            $rowCount = $stmt->rowCount();
            
            error_log("Database::execute affected rows: {$rowCount}");
            return $rowCount;
        } catch (\PDOException $e) {
            error_log("Database::execute error: " . $e->getMessage());
            throw $e; // Re-throw to allow caller to handle it
        }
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
        try {
            error_log("Database::insert - Table: $table");
            error_log("Database::insert - Data: " . print_r($data, true));

            // Build column and placeholder lists
            $columns = implode(', ', array_keys($data));
            $placeholders = implode(', ', array_fill(0, count($data), '?'));

            // Build SQL query
            $sql = "INSERT INTO $table ($columns) VALUES ($placeholders)";
            error_log("Database::insert - SQL: $sql");
            error_log("Database::insert - Values: " . print_r(array_values($data), true));

            // Execute query
            $stmt = $this->pdo->prepare($sql);
            $result = $stmt->execute(array_values($data));

            if (!$result) {
                error_log("Database::insert - Execution failed");
                error_log("Database::insert - Error info: " . print_r($stmt->errorInfo(), true));
                error_log("Database::insert - PDO error info: " . print_r($this->pdo->errorInfo(), true));
                return false;
            }

            // Return last insert ID
            $lastId = $this->pdo->lastInsertId();
            error_log("Database::insert - Last insert ID: " . $lastId);

            // Vérifier que l'enregistrement a bien été inséré
            $checkStmt = $this->pdo->prepare("SELECT COUNT(*) FROM $table WHERE id = ?");
            $checkStmt->execute([$lastId]);
            $count = $checkStmt->fetchColumn();
            error_log("Database::insert - Verification count: " . $count);

            return $lastId;

        } catch (PDOException $e) {
            error_log("Database::insert - PDOException: " . $e->getMessage());
            error_log("Database::insert - SQL State: " . $e->errorInfo[0]);
            error_log("Database::insert - Driver code: " . $e->errorInfo[1]);
            error_log("Database::insert - Driver message: " . $e->errorInfo[2]);
            throw $e;
        }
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
        error_log("Database::update for table {$table} with data: " . json_encode($data));
        
        // Check if data is empty
        if (empty($data)) {
            error_log("Error: No data provided for update operation on table {$table}");
            return false;
        }
        
        // Build set clause
        $set = [];
        foreach ($data as $column => $value) {
            $set[] = "$column = ?";
        }
        $set = implode(', ', $set);
        
        // Build SQL query
        $sql = "UPDATE $table SET $set WHERE $where";
        error_log("SQL query: {$sql}");
        
        // Combine data and where parameters
        $combinedParams = array_merge(array_values($data), $params);
        error_log("Query parameters: " . json_encode($combinedParams));
        
        try {
            // Execute query
            $result = $this->execute($sql, $combinedParams);
            error_log("Update result for table {$table}: " . var_export($result, true));
            return $result;
        } catch (\PDOException $e) {
            error_log("Database update error for table {$table}: " . $e->getMessage());
            return false;
        }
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