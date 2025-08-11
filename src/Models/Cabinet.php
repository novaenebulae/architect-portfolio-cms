<?php
namespace Models;

/**
 * Cabinet Model
 * 
 * Handles cabinet information stored in the User model's metadata
 */
class Cabinet extends User
{
    /**
     * Default cabinet information structure
     *
     * @var array
     */
    protected $defaultInformation = [
        'basic' => [
            'name' => '',
            'founded' => ''
        ],
        'contact' => [
            'address' => [
                'street' => '',
                'city' => '',
                'postal_code' => '',
                'country' => ''
            ],
            'phone' => '',
            'email' => ''
        ],
        'presentation' => [
            'about' => [
                'fr' => '',
                'en' => ''
            ],
            'history' => [
                'fr' => '',
                'en' => ''
            ],
            'philosophy' => [
                'fr' => '',
                'en' => ''
            ],
            'services' => [
                'fr' => '',
                'en' => ''
            ]
        ],
        'links' => [],
        'legal' => [
            'insurance' => '',
            'certifications' => []
        ],
        'references' => [
            'awards' => [],
            'publications' => [],
            'partners' => []
        ]
    ];
    
    /**
     * Constructor
     *
     * @param \Core\Database $db Database instance
     */
    public function __construct($db)
    {
        parent::__construct($db);
    }
    
    /**
     * Get cabinet information
     *
     * @param string|null $key Specific information key to retrieve
     * @return mixed Cabinet information
     */
    public function getInformation($key = null)
    {
        // Get admin user (assuming the first admin user is the cabinet)
        $admin = $this->findBy('role', 'admin', 'id ASC', 1);
        
        if (empty($admin)) {
            return null;
        }
        
        $admin = $admin[0];
        
        // Get metadata
        $metadata = isset($admin['metadata']) ? json_decode($admin['metadata'], true) : [];
        $metadata = is_array($metadata) ? $metadata : [];
        
        // Merge with default structure to ensure all fields exist
        $information = array_merge($this->defaultInformation, $metadata);
        
        // Return specific key if requested
        if ($key !== null) {
            $keys = explode('.', $key);
            $value = $information;
            
            foreach ($keys as $k) {
                if (!isset($value[$k])) {
                    return null;
                }
                $value = $value[$k];
            }
            
            return $value;
        }
        
        return $information;
    }
    
    /**
     * Get all cabinet information
     *
     * @return array All cabinet information
     */
    public function getAllInformation()
    {
        return $this->getInformation();
    }
    
    /**
     * Set cabinet information
     *
     * @param string $key Information key
     * @param mixed $value Information value
     * @return bool Whether the update was successful
     */
    public function setInformation($key, $value)
    {
        // Get admin user
        $admin = $this->findBy('role', 'admin', 'id ASC', 1);
        
        if (empty($admin)) {
            return false;
        }
        
        $admin = $admin[0];
        
        // Get current metadata
        $metadata = isset($admin['metadata']) ? json_decode($admin['metadata'], true) : [];
        $metadata = is_array($metadata) ? $metadata : [];
        
        // Merge with default structure
        $information = array_merge($this->defaultInformation, $metadata);
        
        // Set the value using dot notation
        $keys = explode('.', $key);
        $this->setNestedValue($information, $keys, $value);
        
        // Update metadata
        return $this->update($admin['id'], [
            'metadata' => json_encode($information)
        ]);
    }
    
    /**
     * Set a nested value using an array of keys
     *
     * @param array &$array Array to modify
     * @param array $keys Keys to traverse
     * @param mixed $value Value to set
     * @return void
     */
    protected function setNestedValue(&$array, $keys, $value)
    {
        $key = array_shift($keys);
        
        if (empty($keys)) {
            $array[$key] = $value;
        } else {
            if (!isset($array[$key]) || !is_array($array[$key])) {
                $array[$key] = [];
            }
            
            $this->setNestedValue($array[$key], $keys, $value);
        }
    }
    
    /**
     * Update multiple cabinet information fields
     *
     * @param array $data Data to update
     * @return bool Whether the update was successful
     */
    public function updateBatch($data)
    {
        // Get admin user
        $admin = $this->findBy('role', 'admin', 'id ASC', 1);
        
        if (empty($admin)) {
            return false;
        }
        
        $admin = $admin[0];
        
        // Get current metadata
        $metadata = isset($admin['metadata']) ? json_decode($admin['metadata'], true) : [];
        $metadata = is_array($metadata) ? $metadata : [];
        
        // Merge with default structure
        $information = array_merge($this->defaultInformation, $metadata);
        
        // Update with new data
        $information = $this->mergeArraysRecursive($information, $data);
        
        // Update metadata
        return $this->update($admin['id'], [
            'metadata' => json_encode($information)
        ]);
    }
    
    /**
     * Merge arrays recursively, preserving keys
     *
     * @param array $array1 First array
     * @param array $array2 Second array
     * @return array Merged array
     */
    protected function mergeArraysRecursive($array1, $array2)
    {
        foreach ($array2 as $key => $value) {
            if (is_array($value) && isset($array1[$key]) && is_array($array1[$key])) {
                $array1[$key] = $this->mergeArraysRecursive($array1[$key], $value);
            } else {
                $array1[$key] = $value;
            }
        }
        
        return $array1;
    }
    
    /**
     * Update contact information
     *
     * @param array $data Contact data
     * @return bool Whether the update was successful
     */
    public function updateContact($data)
    {
        // Prepare contact data
        $contactData = ['contact' => $data];
        
        // Update batch
        return $this->updateBatch($contactData);
    }
    
    /**
     * Update presentation information
     *
     * @param array $data Presentation data
     * @return bool Whether the update was successful
     */
    public function updatePresentation($data)
    {
        // Prepare presentation data
        $presentationData = ['presentation' => $data];
        
        // Update batch
        return $this->updateBatch($presentationData);
    }
    
    /**
     * Update social media information
     *
     * @param array $data Social media data
     * @return bool Whether the update was successful
     */
    public function updateSocial($data)
    {
        // Prepare social data
        $socialData = ['social' => $data];
        
        // Update batch
        return $this->updateBatch($socialData);
    }

    /**
     * Get cabinet settings (alias for getAllInformation for controller compatibility)
     *
     * @return array|null Cabinet settings
     */
    public function getSettings()
    {
        return $this->getAllInformation();
    }

    /**
     * Update cabinet settings (wrapper for updateBatch for controller compatibility)
     *
     * @param array $data Settings data
     * @return bool Whether the update was successful
     */
    public function updateSettings($data)
    {
        return $this->updateBatch($data);
    }

}