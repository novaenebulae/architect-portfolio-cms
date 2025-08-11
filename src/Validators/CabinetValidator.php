<?php
namespace Validators;

/**
 * Cabinet Validator
 * 
 * Validates cabinet information data
 */
class CabinetValidator
{
    /**
     * Validate all cabinet information
     *
     * @param array $data Cabinet data
     * @return array Validation result with 'valid' and 'errors' keys
     */
    public function validate($data)
    {
        $errors = [];
        
        // Validate basic information if present
        if (isset($data['basic'])) {
            $basicErrors = $this->validateBasic($data['basic']);
            if (!empty($basicErrors)) {
                foreach ($basicErrors as $key => $error) {
                    $errors["basic.$key"] = $error;
                }
            }
        }
        
        // Validate contact information if present
        if (isset($data['contact'])) {
            $contactErrors = $this->validateContact($data['contact']);
            if (!empty($contactErrors)) {
                foreach ($contactErrors as $key => $error) {
                    $errors["contact.$key"] = $error;
                }
            }
        }
        
        // Validate presentation information if present
        if (isset($data['presentation'])) {
            $presentationErrors = $this->validatePresentation($data['presentation']);
            if (!empty($presentationErrors)) {
                foreach ($presentationErrors as $key => $error) {
                    $errors["presentation.$key"] = $error;
                }
            }
        }
        
        // Validate links information if present
        if (isset($data['links'])) {
            $linksErrors = $this->validateLinks($data['links']);
            if (!empty($linksErrors)) {
                foreach ($linksErrors as $key => $error) {
                    $errors["links.$key"] = $error;
                }
            }
        }
        
        // Validate legal information if present
        if (isset($data['legal'])) {
            $legalErrors = $this->validateLegal($data['legal']);
            if (!empty($legalErrors)) {
                foreach ($legalErrors as $key => $error) {
                    $errors["legal.$key"] = $error;
                }
            }
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }
    
    /**
     * Validate basic cabinet information
     *
     * @param array $data Basic cabinet data
     * @return array Validation errors
     */
    public function validateBasic($data)
    {
        $errors = [];
        
        // Validate name if present
        if (isset($data['name'])) {
            if (empty($data['name'])) {
                $errors['name'] = 'Cabinet name cannot be empty';
            } elseif (strlen($data['name']) > 255) {
                $errors['name'] = 'Cabinet name cannot exceed 255 characters';
            }
        }
        
        // Validate founded year if present
        if (isset($data['founded']) && !empty($data['founded'])) {
            if (!is_numeric($data['founded'])) {
                $errors['founded'] = 'Founded year must be a number';
            } elseif ($data['founded'] < 1800 || $data['founded'] > date('Y')) {
                $errors['founded'] = 'Founded year must be between 1800 and the current year';
            }
        }
        
        return $errors;
    }
    
    /**
     * Validate contact information
     *
     * @param array $data Contact data
     * @return array Validation errors
     */
    public function validateContact($data)
    {
        $errors = [];
        
        // Validate address if present
        if (isset($data['address'])) {
            if (isset($data['address']['street']) && strlen($data['address']['street']) > 255) {
                $errors['address.street'] = 'Street address cannot exceed 255 characters';
            }
            
            if (isset($data['address']['city']) && strlen($data['address']['city']) > 255) {
                $errors['address.city'] = 'City cannot exceed 255 characters';
            }
            
            if (isset($data['address']['postal_code']) && strlen($data['address']['postal_code']) > 20) {
                $errors['address.postal_code'] = 'Postal code cannot exceed 20 characters';
            }
            
            if (isset($data['address']['country']) && strlen($data['address']['country']) > 255) {
                $errors['address.country'] = 'Country cannot exceed 255 characters';
            }
        }
        
        // Validate phone if present
        if (isset($data['phone']) && !empty($data['phone'])) {
            // Basic phone number validation
            if (!preg_match('/^[+]?[0-9\s\-\(\)]{8,20}$/', $data['phone'])) {
                $errors['phone'] = 'Phone number must be in a valid format';
            }
        }
        
        // Validate email if present
        if (isset($data['email']) && !empty($data['email'])) {
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Email must be in a valid format';
            } elseif (strlen($data['email']) > 255) {
                $errors['email'] = 'Email cannot exceed 255 characters';
            }
        }
        
        return $errors;
    }
    
    /**
     * Validate presentation information
     *
     * @param array $data Presentation data
     * @return array Validation errors
     */
    public function validatePresentation($data)
    {
        $errors = [];
        
        // Validate about text if present
        if (isset($data['about'])) {
            if (isset($data['about']['fr']) && strlen($data['about']['fr']) > 10000) {
                $errors['about.fr'] = 'About text (French) cannot exceed 10000 characters';
            }
            
            if (isset($data['about']['en']) && strlen($data['about']['en']) > 10000) {
                $errors['about.en'] = 'About text (English) cannot exceed 10000 characters';
            }
        }
        
        // Validate history text if present
        if (isset($data['history'])) {
            if (isset($data['history']['fr']) && strlen($data['history']['fr']) > 10000) {
                $errors['history.fr'] = 'History text (French) cannot exceed 10000 characters';
            }
            
            if (isset($data['history']['en']) && strlen($data['history']['en']) > 10000) {
                $errors['history.en'] = 'History text (English) cannot exceed 10000 characters';
            }
        }
        
        // Validate philosophy text if present
        if (isset($data['philosophy'])) {
            if (isset($data['philosophy']['fr']) && strlen($data['philosophy']['fr']) > 10000) {
                $errors['philosophy.fr'] = 'Philosophy text (French) cannot exceed 10000 characters';
            }
            
            if (isset($data['philosophy']['en']) && strlen($data['philosophy']['en']) > 10000) {
                $errors['philosophy.en'] = 'Philosophy text (English) cannot exceed 10000 characters';
            }
        }
        
        // Validate services text if present
        if (isset($data['services'])) {
            if (isset($data['services']['fr']) && strlen($data['services']['fr']) > 10000) {
                $errors['services.fr'] = 'Services text (French) cannot exceed 10000 characters';
            }
            
            if (isset($data['services']['en']) && strlen($data['services']['en']) > 10000) {
                $errors['services.en'] = 'Services text (English) cannot exceed 10000 characters';
            }
        }
        
        return $errors;
    }
    
    /**
     * Validate links information
     *
     * @param array $data Links data (array of links with url and label)
     * @return array Validation errors
     */
    public function validateLinks($data)
    {
        $errors = [];
        
        // Validate that data is an array
        if (!is_array($data)) {
            $errors['format'] = 'Links must be an array';
            return $errors;
        }
        
        // Validate each link in the array
        foreach ($data as $index => $link) {
            if (!is_array($link)) {
                $errors["$index.format"] = 'Each link must be an array with url and label';
                continue;
            }
            
            // Validate URL field
            if (!isset($link['url']) || empty($link['url'])) {
                $errors["$index.url"] = 'URL is required for each link';
            } else {
                if (!filter_var($link['url'], FILTER_VALIDATE_URL)) {
                    $errors["$index.url"] = 'URL must be valid';
                } elseif (strlen($link['url']) > 255) {
                    $errors["$index.url"] = 'URL cannot exceed 255 characters';
                }
            }
            
            // Validate Label field
            if (!isset($link['label']) || empty($link['label'])) {
                $errors["$index.label"] = 'Label is required for each link';
            } else {
                if (strlen($link['label']) > 100) {
                    $errors["$index.label"] = 'Label cannot exceed 100 characters';
                }
            }
        }
        
        return $errors;
    }
    
    /**
     * Validate legal information
     *
     * @param array $data Legal data
     * @return array Validation errors
     */
    public function validateLegal($data)
    {
        $errors = [];
        
        // Validate insurance if present
        if (isset($data['insurance']) && strlen($data['insurance']) > 1000) {
            $errors['insurance'] = 'Insurance information cannot exceed 1000 characters';
        }
        
        // Validate certifications if present
        if (isset($data['certifications']) && !is_array($data['certifications'])) {
            $errors['certifications'] = 'Certifications must be an array';
        } elseif (isset($data['certifications'])) {
            foreach ($data['certifications'] as $index => $certification) {
                if (strlen($certification) > 255) {
                    $errors["certifications.$index"] = 'Certification cannot exceed 255 characters';
                }
            }
        }
        
        return $errors;
    }
}