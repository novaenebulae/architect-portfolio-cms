<?php
namespace Validators;

use Models\Item;

/**
 * Project Validator
 * 
 * Validates project data for creation and updates
 */
class ProjectValidator
{
    /**
     * Valid project types
     *
     * @var array
     */
    protected $validProjectTypes = [
        'project',
        'maison',
        'immeuble',
        'renovation',
        'concours',
        'urbanisme'
    ];
    
    /**
     * Allowed HTML tags for content
     *
     * @var string
     */
    protected $allowedHtmlTags = '<p><br><h1><h2><h3><h4><h5><h6><ul><ol><li><strong><em><b><i><a><img><blockquote><pre><code><table><tr><td><th>';
    
    /**
     * Validate project data for creation
     *
     * @param array $data Project data
     * @return array Validation result with 'valid' and 'errors' keys
     */
    public function validateCreate($data)
    {
        $errors = [];
        
        // Check required fields
        if (!isset($data['title']) || empty($data['title'])) {
            $errors['title'] = 'Title is required';
        } elseif (strlen($data['title']) > 255) {
            $errors['title'] = 'Title cannot exceed 255 characters';
        }
        
        // Validate item type
        if (!isset($data['itemtype']) || empty($data['itemtype'])) {
            $errors['itemtype'] = 'Item type is required';
        } elseif (!in_array($data['itemtype'], $this->validProjectTypes)) {
            $errors['itemtype'] = 'Invalid item type. Allowed types: ' . implode(', ', $this->validProjectTypes);
        }
        
        // Validate subtitle length if present
        if (isset($data['subtitle']) && strlen($data['subtitle']) > 255) {
            $errors['subtitle'] = 'Subtitle cannot exceed 255 characters';
        }
        
        // Validate header length if present
        if (isset($data['header']) && strlen($data['header']) > 255) {
            $errors['header'] = 'Header cannot exceed 255 characters';
        }
        
        // Validate footer length if present
        if (isset($data['footer']) && strlen($data['footer']) > 255) {
            $errors['footer'] = 'Footer cannot exceed 255 characters';
        }
        
        // Validate cover image path if present
        if (isset($data['coverimagepath']) && !empty($data['coverimagepath'])) {
            if (!file_exists($_SERVER['DOCUMENT_ROOT'] . $data['coverimagepath'])) {
                $errors['coverimagepath'] = 'Cover image file does not exist';
            }
            
            $extension = strtolower(pathinfo($data['coverimagepath'], PATHINFO_EXTENSION));
            $validExtensions = ['jpg', 'jpeg', 'png', 'webp'];
            
            if (!in_array($extension, $validExtensions)) {
                $errors['coverimagepath'] = 'Invalid image format. Allowed formats: ' . implode(', ', $validExtensions);
            }
        }
        
        // Validate metadata if present
        if (isset($data['metadata']) && !empty($data['metadata'])) {
            $metadataErrors = $this->validateMetadata($data['metadata']);
            
            if (!empty($metadataErrors)) {
                foreach ($metadataErrors as $key => $error) {
                    $errors['metadata.' . $key] = $error;
                }
            }
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }
    
    /**
     * Validate project data for update
     *
     * @param array $data Project data
     * @param int $projectId Project ID
     * @return array Validation result with 'valid' and 'errors' keys
     */
    public function validateUpdate($data, $projectId)
    {
        $errors = [];
        
        // Check if project exists
        $itemModel = new Item();
        $project = $itemModel->getProject($projectId);
        
        if (!$project) {
            $errors['id'] = 'Project not found';
            return [
                'valid' => false,
                'errors' => $errors
            ];
        }
        
        // Validate title if present
        if (isset($data['title'])) {
            if (empty($data['title'])) {
                $errors['title'] = 'Title cannot be empty';
            } elseif (strlen($data['title']) > 255) {
                $errors['title'] = 'Title cannot exceed 255 characters';
            }
        }
        
        // Validate item type if present
        if (isset($data['itemtype'])) {
            if (empty($data['itemtype'])) {
                $errors['itemtype'] = 'Item type cannot be empty';
            } elseif (!in_array($data['itemtype'], $this->validProjectTypes)) {
                $errors['itemtype'] = 'Invalid item type. Allowed types: ' . implode(', ', $this->validProjectTypes);
            }
        }
        
        // Validate subtitle length if present
        if (isset($data['subtitle']) && strlen($data['subtitle']) > 255) {
            $errors['subtitle'] = 'Subtitle cannot exceed 255 characters';
        }
        
        // Validate header length if present
        if (isset($data['header']) && strlen($data['header']) > 255) {
            $errors['header'] = 'Header cannot exceed 255 characters';
        }
        
        // Validate footer length if present
        if (isset($data['footer']) && strlen($data['footer']) > 255) {
            $errors['footer'] = 'Footer cannot exceed 255 characters';
        }
        
        // Validate cover image path if present
        if (isset($data['coverimagepath']) && !empty($data['coverimagepath'])) {
            if (!file_exists($_SERVER['DOCUMENT_ROOT'] . $data['coverimagepath'])) {
                $errors['coverimagepath'] = 'Cover image file does not exist';
            }
            
            $extension = strtolower(pathinfo($data['coverimagepath'], PATHINFO_EXTENSION));
            $validExtensions = ['jpg', 'jpeg', 'png', 'webp'];
            
            if (!in_array($extension, $validExtensions)) {
                $errors['coverimagepath'] = 'Invalid image format. Allowed formats: ' . implode(', ', $validExtensions);
            }
        }
        
        // Validate metadata if present
        if (isset($data['metadata']) && !empty($data['metadata'])) {
            $metadataErrors = $this->validateMetadata($data['metadata']);
            
            if (!empty($metadataErrors)) {
                foreach ($metadataErrors as $key => $error) {
                    $errors['metadata.' . $key] = $error;
                }
            }
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }
    
    /**
     * Validate metadata
     *
     * @param array|string $metadata Metadata to validate
     * @return array Validation errors
     */
    public function validateMetadata($metadata)
    {
        $errors = [];
        
        // Parse metadata if it's a string
        if (is_string($metadata)) {
            $decoded = json_decode($metadata, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                $errors['format'] = 'Invalid JSON format: ' . json_last_error_msg();
                return $errors;
            }
            
            $metadata = $decoded;
        }
        
        if (!is_array($metadata)) {
            $errors['format'] = 'Metadata must be an array or valid JSON string';
            return $errors;
        }
        
        // Validate numerical values
        if (isset($metadata['surface'])) {
            if (!is_numeric($metadata['surface'])) {
                $errors['surface'] = 'Surface must be a number';
            } elseif ($metadata['surface'] < 0) {
                $errors['surface'] = 'Surface cannot be negative';
            }
        }
        
        if (isset($metadata['volume'])) {
            if (!is_numeric($metadata['volume'])) {
                $errors['volume'] = 'Volume must be a number';
            } elseif ($metadata['volume'] < 0) {
                $errors['volume'] = 'Volume cannot be negative';
            }
        }
        
        if (isset($metadata['cost'])) {
            if (!is_numeric($metadata['cost'])) {
                $errors['cost'] = 'Cost must be a number';
            } elseif ($metadata['cost'] < 0) {
                $errors['cost'] = 'Cost cannot be negative';
            }
        }
        
        // Validate dates
        if (isset($metadata['start_date'])) {
            if (!strtotime($metadata['start_date'])) {
                $errors['start_date'] = 'Invalid start date format';
            }
        }
        
        if (isset($metadata['end_date'])) {
            if (!strtotime($metadata['end_date'])) {
                $errors['end_date'] = 'Invalid end date format';
            }
        }
        
        // Validate date range
        if (isset($metadata['start_date']) && isset($metadata['end_date'])) {
            $start = strtotime($metadata['start_date']);
            $end = strtotime($metadata['end_date']);
            
            if ($start && $end && $start > $end) {
                $errors['date_range'] = 'Start date cannot be after end date';
            }
        }
        
        // Validate client name if present
        if (isset($metadata['client']) && strlen($metadata['client']) > 255) {
            $errors['client'] = 'Client name cannot exceed 255 characters';
        }
        
        // Validate location if present
        if (isset($metadata['location']) && strlen($metadata['location']) > 255) {
            $errors['location'] = 'Location cannot exceed 255 characters';
        }
        
        return $errors;
    }
    
    /**
     * Sanitize HTML content
     *
     * @param string $content HTML content
     * @return string Sanitized HTML content
     */
    public function sanitizeContent($content)
    {
        if (empty($content)) {
            return '';
        }
        
        // Remove all HTML tags except allowed ones
        $sanitized = strip_tags($content, $this->allowedHtmlTags);
        
        // Remove potentially dangerous attributes
        $sanitized = preg_replace('/<(.*?)[\s|>].*?on\w+=["\'].*?["\'].*?>/i', '<$1>', $sanitized);
        $sanitized = preg_replace('/<(.*?)[\s|>].*?javascript:["\'].*?["\'].*?>/i', '<$1>', $sanitized);
        
        return $sanitized;
    }
}