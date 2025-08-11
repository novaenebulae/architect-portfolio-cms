<?php
namespace Core;

use PDOStatement;
use ReflectionClass;

/**
 * Model Base Class
 * 
 * Provides common functionality for all models
 */
abstract class Model
{
    /**
     * Database instance
     *
     * @var Database
     */
    protected $db;
    
    /**
     * Table name
     *
     * @var string
     */
    protected $table;
    
    /**
     * Primary key
     *
     * @var string
     */
    protected $primaryKey = 'id';
    
    /**
     * Fillable fields
     *
     * @var array
     */
    protected $fillable = [];
    
    /**
     * Validation rules
     *
     * @var array
     */
    protected $rules = [];
    
    /**
     * Validation errors
     *
     * @var array
     */
    protected $errors = [];
    
    /**
     * Constructor
     *
     * @param Database $db Database instance
     */
    public function __construct(Database $db)
    {
        $this->db = $db;
        
        // Set the table name if not set
        if (!$this->table) {
            // Get the class name without namespace
            $className = (new ReflectionClass($this))->getShortName();
            // Convert CamelCase to snake_case and pluralize
            $this->table = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $className)) . 's';
        }
    }
    
    /**
     * Find a record by ID
     *
     * @param int $id Record ID
     * @return array|null Record data or null if not found
     */
    public function find($id)
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ?";
        return $this->db->fetch($sql, [$id]);
    }
    
    /**
     * Find all records
     *
     * @param string|null $orderBy Order by clause
     * @param int|null $limit Limit
     * @param int|null $offset Offset
     * @return array Records
     */
    public function findAll($orderBy = null, $limit = null, $offset = null)
    {
        $sql = "SELECT * FROM {$this->table}";
        
        if ($orderBy) {
            $sql .= " ORDER BY $orderBy";
        }
        
        if ($limit) {
            $sql .= " LIMIT $limit";
            
            if ($offset) {
                $sql .= " OFFSET $offset";
            }
        }
        
        return $this->db->fetchAll($sql);
    }
    
    /**
     * Find records by a field
     *
     * @param string $field Field name
     * @param mixed $value Field value
     * @param string|null $orderBy Order by clause
     * @return array Records
     */
    public function findBy($field, $value, $orderBy = null)
    {
        $sql = "SELECT * FROM {$this->table} WHERE $field = ?";
        
        if ($orderBy) {
            $sql .= " ORDER BY $orderBy";
        }
        
        return $this->db->fetchAll($sql, [$value]);
    }
    
    /**
     * Find one record by a field
     *
     * @param string $field Field name
     * @param mixed $value Field value
     * @return array|null Record data or null if not found
     */
    public function findOneBy($field, $value)
    {
        $sql = "SELECT * FROM {$this->table} WHERE $field = ?";
        return $this->db->fetch($sql, [$value]);
    }
    
    /**
     * Find records by multiple fields
     *
     * @param array $criteria Field => value pairs
     * @param string|null $orderBy Order by clause
     * @return array Records
     */
    public function findByMultiple(array $criteria, $orderBy = null)
    {
        $fields = array_keys($criteria);
        $values = array_values($criteria);
        
        $conditions = implode(' AND ', array_map(function ($field) {
            return "$field = ?";
        }, $fields));
        
        $sql = "SELECT * FROM {$this->table} WHERE $conditions";
        
        if ($orderBy) {
            $sql .= " ORDER BY $orderBy";
        }
        
        return $this->db->fetchAll($sql, $values);
    }
    
    /**
     * Count records
     *
     * @param string|null $where Where clause
     * @param array $params Query parameters
     * @return int Number of records
     */
    public function count($where = null, $params = [])
    {
        $sql = "SELECT COUNT(*) FROM {$this->table}";
        
        if ($where) {
            $sql .= " WHERE $where";
        }
        
        return (int) $this->db->fetchColumn($sql, $params);
    }
    
    /**
     * Create a record
     *
     * @param array $data Record data
     * @return int|false Last insert ID or false on failure
     */
    public function create(array $data)
    {
        // Filter data to only include fillable fields
        $data = $this->filterFillable($data);
        
        // Validate data
        if (!$this->validate($data)) {
            return false;
        }
        
        // Add created_at timestamp if not set
        if (!isset($data['created_at'])) {
            $data['created_at'] = date('Y-m-d H:i:s');
        }
        
        // Add updated_at timestamp if not set and the field exists in the table
        if (!isset($data['updated_at']) && in_array('updated_at', $this->fillable)) {
            $data['updated_at'] = date('Y-m-d H:i:s');
        }
        
        // Insert the record
        return $this->db->insert($this->table, $data);
    }
    
    /**
     * Update a record
     *
     * @param int $id Record ID
     * @param array $data Record data
     * @return int|false Number of affected rows or false on failure
     */
    public function update($id, array $data)
    {
        error_log("Model::update for table {$this->table}, id {$id} with data: " . json_encode($data));
        
        // Filter data to only include fillable fields
        $filteredData = $this->filterFillable($data);
        
        // Log if any fields were filtered out
        $filteredOutKeys = array_diff_key($data, $filteredData);
        if (!empty($filteredOutKeys)) {
            error_log("Warning: The following fields were filtered out because they are not in the fillable array: " . 
                      implode(', ', array_keys($filteredOutKeys)));
            error_log("Fillable fields for {$this->table}: " . implode(', ', $this->fillable));
        }
        
        // Validate data
        if (!$this->validate($filteredData, $id)) {
            error_log("Validation failed for {$this->table} update. Errors: " . json_encode($this->errors));
            return false;
        }
        
        // Add updated_at timestamp if not set and the field exists in the table
        if (!isset($filteredData['updated_at']) && in_array('updated_at', $this->fillable)) {
            $filteredData['updated_at'] = date('Y-m-d H:i:s');
        }
        
        // Check if there's any data left to update after filtering
        if (empty($filteredData)) {
            error_log("No valid data to update for {$this->table} id {$id} after filtering");
            return false;
        }
        
        // Update the record
        try {
            $result = $this->db->update($this->table, $filteredData, "{$this->primaryKey} = ?", [$id]);
            error_log("Database update result for {$this->table} id {$id}: " . var_export($result, true));
            return $result;
        } catch (\Exception $e) {
            error_log("Database update error for {$this->table} id {$id}: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete a record
     *
     * @param int $id Record ID
     * @return int|false Number of affected rows or false on failure
     */
    public function delete($id)
    {
        return $this->db->delete($this->table, "{$this->primaryKey} = ?", [$id]);
    }
    
    /**
     * Execute a custom query
     *
     * @param string $sql SQL query
     * @param array $params Query parameters
     * @return PDOStatement
     */
    public function query($sql, $params = [])
    {
        return $this->db->query($sql, $params);
    }
    
    /**
     * Begin a transaction
     *
     * @return bool
     */
    public function beginTransaction()
    {
        return $this->db->beginTransaction();
    }
    
    /**
     * Commit a transaction
     *
     * @return bool
     */
    public function commit()
    {
        return $this->db->commit();
    }
    
    /**
     * Rollback a transaction
     *
     * @return bool
     */
    public function rollback()
    {
        return $this->db->rollback();
    }
    
    /**
     * Filter data to only include fillable fields
     *
     * @param array $data Data to filter
     * @return array Filtered data
     */
    protected function filterFillable(array $data)
    {
        if (empty($this->fillable)) {
            return $data;
        }
        
        return array_intersect_key($data, array_flip($this->fillable));
    }
    
    /**
     * Validate data
     *
     * @param array $data Data to validate
     * @param int|null $id Record ID for update validation
     * @return bool Whether the data is valid
     */
    protected function validate(array $data, $id = null)
    {
        // Reset errors
        $this->errors = [];
        
        // If no rules, validation passes
        if (empty($this->rules)) {
            return true;
        }
        
        // Validate each field
        foreach ($this->rules as $field => $rule) {
            // For updates, only validate fields that are actually being updated
            if ($id !== null && !isset($data[$field])) {
                continue;
            }
            
            // Skip if field is not in data and not required
            if (!isset($data[$field]) && strpos($rule, 'required') === false) {
                continue;
            }
            
            $value = $data[$field] ?? null;
            
            // Required rule - only apply for creates or when field is explicitly being updated
            if (strpos($rule, 'required') !== false && empty($value) && $id === null) {
                $this->errors[$field] = "The $field field is required";
                continue;
            }
            
            // Skip other validations if the field is empty and not required
            if (empty($value) && strpos($rule, 'required') === false) {
                continue;
            }
            
            // Email rule
            if (strpos($rule, 'email') !== false && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $this->errors[$field] = "The $field must be a valid email address";
            }
            
            // Min length rule
            if (preg_match('/min:(\d+)/', $rule, $matches)) {
                $min = (int) $matches[1];
                if (strlen($value) < $min) {
                    $this->errors[$field] = "The $field must be at least $min characters";
                }
            }
            
            // Max length rule
            if (preg_match('/max:(\d+)/', $rule, $matches)) {
                $max = (int) $matches[1];
                if (strlen($value) > $max) {
                    $this->errors[$field] = "The $field must not exceed $max characters";
                }
            }
            
            // Numeric rule
            if (strpos($rule, 'numeric') !== false && !is_numeric($value)) {
                $this->errors[$field] = "The $field must be numeric";
            }
            
            // Integer rule
            if (strpos($rule, 'integer') !== false && !filter_var($value, FILTER_VALIDATE_INT)) {
                $this->errors[$field] = "The $field must be an integer";
            }
            
            // Unique rule
            if (strpos($rule, 'unique') !== false) {
                $sql = "SELECT COUNT(*) FROM {$this->table} WHERE $field = ?";
                $params = [$value];
                
                // Exclude current record for updates
                if ($id !== null) {
                    $sql .= " AND {$this->primaryKey} != ?";
                    $params[] = $id;
                }
                
                $count = (int) $this->db->fetchColumn($sql, $params);
                
                if ($count > 0) {
                    $this->errors[$field] = "The $field has already been taken";
                }
            }
        }
        
        return empty($this->errors);
    }
    
    /**
     * Get validation errors
     *
     * @return array Validation errors
     */
    public function getErrors()
    {
        return $this->errors;
    }
    
    /**
     * Get the table name
     *
     * @return string
     */
    public function getTable()
    {
        return $this->table;
    }
    
    /**
     * Get the primary key
     *
     * @return string
     */
    public function getPrimaryKey()
    {
        return $this->primaryKey;
    }
    
    /**
     * Get the fillable fields
     *
     * @return array
     */
    public function getFillable()
    {
        return $this->fillable;
    }
}