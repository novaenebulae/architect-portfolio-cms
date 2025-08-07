<?php
namespace Core;

/**
 * Validation Engine
 * 
 * Centralized system for validating data against defined rules
 */
class ValidationEngine
{
    /**
     * Validation errors
     *
     * @var array
     */
    protected $errors = [];
    
    /**
     * Custom validation rules
     *
     * @var array
     */
    protected $customRules = [];
    
    /**
     * Constructor
     */
    public function __construct()
    {
        // Initialize with default rules
        $this->initDefaultRules();
    }
    
    /**
     * Initialize default validation rules
     *
     * @return void
     */
    protected function initDefaultRules()
    {
        // Required field
        $this->addCustomRule('required', function($value, $param = true) {
            if (!$param) {
                return true;
            }
            
            if (is_null($value)) {
                return false;
            }
            
            if (is_string($value) && trim($value) === '') {
                return false;
            }
            
            if (is_array($value) && count($value) === 0) {
                return false;
            }
            
            return true;
        }, 'The :field field is required');
        
        // Email format
        $this->addCustomRule('email', function($value) {
            if (empty($value)) {
                return true;
            }
            
            return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
        }, 'The :field field must be a valid email address');
        
        // URL format
        $this->addCustomRule('url', function($value) {
            if (empty($value)) {
                return true;
            }
            
            return filter_var($value, FILTER_VALIDATE_URL) !== false;
        }, 'The :field field must be a valid URL');
        
        // Numeric value
        $this->addCustomRule('numeric', function($value) {
            if (empty($value)) {
                return true;
            }
            
            return is_numeric($value);
        }, 'The :field field must be a number');
        
        // Integer value
        $this->addCustomRule('integer', function($value) {
            if (empty($value)) {
                return true;
            }
            
            return filter_var($value, FILTER_VALIDATE_INT) !== false;
        }, 'The :field field must be an integer');
        
        // Date format
        $this->addCustomRule('date', function($value) {
            if (empty($value)) {
                return true;
            }
            
            return strtotime($value) !== false;
        }, 'The :field field must be a valid date');
        
        // Minimum length
        $this->addCustomRule('min_length', function($value, $param) {
            if (empty($value)) {
                return true;
            }
            
            return mb_strlen($value) >= $param;
        }, 'The :field field must be at least :param characters');
        
        // Maximum length
        $this->addCustomRule('max_length', function($value, $param) {
            if (empty($value)) {
                return true;
            }
            
            return mb_strlen($value) <= $param;
        }, 'The :field field cannot exceed :param characters');
        
        // Value in list
        $this->addCustomRule('in', function($value, $param) {
            if (empty($value)) {
                return true;
            }
            
            $allowedValues = is_array($param) ? $param : explode(',', $param);
            return in_array($value, $allowedValues);
        }, 'The :field field must be one of: :param');
        
        // Minimum value
        $this->addCustomRule('min', function($value, $param) {
            if (empty($value)) {
                return true;
            }
            
            return $value >= $param;
        }, 'The :field field must be at least :param');
        
        // Maximum value
        $this->addCustomRule('max', function($value, $param) {
            if (empty($value)) {
                return true;
            }
            
            return $value <= $param;
        }, 'The :field field cannot exceed :param');
        
        // Matches another field
        $this->addCustomRule('matches', function($value, $param, $data) {
            if (empty($value)) {
                return true;
            }
            
            return isset($data[$param]) && $value === $data[$param];
        }, 'The :field field must match the :param field');
        
        // Regular expression pattern
        $this->addCustomRule('pattern', function($value, $param) {
            if (empty($value)) {
                return true;
            }
            
            return preg_match($param, $value) === 1;
        }, 'The :field field format is invalid');
        
        // Array type
        $this->addCustomRule('array', function($value) {
            if (empty($value)) {
                return true;
            }
            
            return is_array($value);
        }, 'The :field field must be an array');
        
        // Boolean type
        $this->addCustomRule('boolean', function($value) {
            if (empty($value) && $value !== false && $value !== 0) {
                return true;
            }
            
            return is_bool($value) || $value === 0 || $value === 1 || $value === '0' || $value === '1';
        }, 'The :field field must be a boolean');
        
        // Project type validation
        $this->addCustomRule('project_type', function($value) {
            if (empty($value)) {
                return true;
            }
            
            $validTypes = ['project', 'maison', 'immeuble', 'renovation', 'concours', 'urbanisme'];
            return in_array($value, $validTypes);
        }, 'The :field field must be a valid project type');
        
        // Surface value validation
        $this->addCustomRule('surface_value', function($value) {
            if (empty($value)) {
                return true;
            }
            
            return is_numeric($value) && $value >= 0;
        }, 'The :field field must be a positive number');
        
        // Cost value validation
        $this->addCustomRule('cost_value', function($value) {
            if (empty($value)) {
                return true;
            }
            
            return is_numeric($value) && $value >= 0;
        }, 'The :field field must be a positive number');
        
        // Date range validation
        $this->addCustomRule('date_range', function($value, $param, $data) {
            if (empty($value) || empty($param) || !isset($data[$param])) {
                return true;
            }
            
            $startDate = strtotime($value);
            $endDate = strtotime($data[$param]);
            
            if ($startDate === false || $endDate === false) {
                return true; // Let the date validation rule handle invalid dates
            }
            
            return $startDate <= $endDate;
        }, 'The :field date must be before or equal to the :param date');
    }
    
    /**
     * Add a custom validation rule
     *
     * @param string $name Rule name
     * @param callable $callback Validation callback
     * @param string $message Error message
     * @return self
     */
    public function addCustomRule($name, callable $callback, $message)
    {
        $this->customRules[$name] = [
            'callback' => $callback,
            'message' => $message
        ];
        
        return $this;
    }
    
    /**
     * Validate data against rules
     *
     * @param array $data Data to validate
     * @param array $rules Validation rules
     * @return bool Whether validation passed
     */
    public function validate($data, $rules)
    {
        $this->errors = [];
        
        foreach ($rules as $field => $fieldRules) {
            // Get the field value
            $value = isset($data[$field]) ? $data[$field] : null;
            
            // Process each rule for the field
            $fieldRules = is_string($fieldRules) ? explode('|', $fieldRules) : $fieldRules;
            
            foreach ($fieldRules as $rule) {
                $param = null;
                
                // Check if rule has parameters
                if (is_string($rule) && strpos($rule, ':') !== false) {
                    list($rule, $param) = explode(':', $rule, 2);
                }
                
                // Handle rule
                if (isset($this->customRules[$rule])) {
                    $callback = $this->customRules[$rule]['callback'];
                    $valid = $callback($value, $param, $data);
                    
                    if (!$valid) {
                        $message = $this->customRules[$rule]['message'];
                        $message = str_replace(':field', $field, $message);
                        $message = str_replace(':param', $param, $message);
                        
                        $this->errors[$field][] = $message;
                        break; // Stop validating this field after first error
                    }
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
        $formattedErrors = [];
        
        foreach ($this->errors as $field => $messages) {
            $formattedErrors[$field] = $messages[0]; // Just return the first error for each field
        }
        
        return $formattedErrors;
    }
    
    /**
     * Sanitize data according to rules
     *
     * @param array $data Data to sanitize
     * @param array $rules Sanitization rules
     * @return array Sanitized data
     */
    public function sanitize($data, $rules)
    {
        $sanitized = $data;
        
        foreach ($rules as $field => $rule) {
            if (!isset($sanitized[$field])) {
                continue;
            }
            
            switch ($rule) {
                case 'string':
                    $sanitized[$field] = filter_var($sanitized[$field], FILTER_SANITIZE_STRING);
                    break;
                    
                case 'email':
                    $sanitized[$field] = filter_var($sanitized[$field], FILTER_SANITIZE_EMAIL);
                    break;
                    
                case 'url':
                    $sanitized[$field] = filter_var($sanitized[$field], FILTER_SANITIZE_URL);
                    break;
                    
                case 'int':
                case 'integer':
                    $sanitized[$field] = filter_var($sanitized[$field], FILTER_SANITIZE_NUMBER_INT);
                    break;
                    
                case 'float':
                case 'number':
                    $sanitized[$field] = filter_var($sanitized[$field], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
                    break;
                    
                case 'boolean':
                case 'bool':
                    $sanitized[$field] = filter_var($sanitized[$field], FILTER_VALIDATE_BOOLEAN);
                    break;
                    
                case 'html':
                    // This is a placeholder - actual HTML sanitization should be more robust
                    $sanitized[$field] = htmlspecialchars($sanitized[$field]);
                    break;
            }
        }
        
        return $sanitized;
    }
}