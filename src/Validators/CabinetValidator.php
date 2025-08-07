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
        
        // Validate social media information if present
        if (isset($data['social'])) {
            $socialErrors = $this->validateSocial($data['social']);
            if (!empty($socialErrors)) {
                foreach ($socialErrors as $key => $error) {
                    $errors["social.$key"] = $error;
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
        
        // Validate director if present
        if (isset($data['director']) && strlen($data['director']) > 255) {
            $errors['director'] = 'Director name cannot exceed 255 characters';
        }
        
        // Validate founded year if present
        if (isset($data['founded']) && !empty($data['founded'])) {
            if (!is_numeric($data['founded'])) {
                $errors['founded'] = 'Founded year must be a number';
            } elseif ($data['founded'] < 1800 || $data['founded'] > date('Y')) {
                $errors['founded'] = 'Founded year must be between 1800 and the current year';
            }
        }
        
        // Validate SIRET if present
        if (isset($data['siret']) && !empty($data['siret'])) {
            // SIRET is a 14-digit number in France
            if (!preg_match('/^[0-9]{14}$/', $data['siret'])) {
                $errors['siret'] = 'SIRET must be a 14-digit number';
            }
        }
        
        // Validate VAT if present
        if (isset($data['vat']) && !empty($data['vat'])) {
            // VAT number format varies by country, but typically starts with country code
            if (!preg_match('/^[A-Z]{2}[0-9A-Z]{2,12}$/', $data['vat'])) {
                $errors['vat'] = 'VAT number must be in a valid format (e.g., FR12345678901)';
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
        
        // Validate fax if present
        if (isset($data['fax']) && !empty($data['fax'])) {
            // Basic fax number validation
            if (!preg_match('/^[+]?[0-9\s\-\(\)]{8,20}$/', $data['fax'])) {
                $errors['fax'] = 'Fax number must be in a valid format';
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
        
        // Validate website if present
        if (isset($data['website']) && !empty($data['website'])) {
            if (!filter_var($data['website'], FILTER_VALIDATE_URL)) {
                $errors['website'] = 'Website must be a valid URL';
            } elseif (strlen($data['website']) > 255) {
                $errors['website'] = 'Website URL cannot exceed 255 characters';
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
     * Validate social media information
     *
     * @param array $data Social media data
     * @return array Validation errors
     */
    public function validateSocial($data)
    {
        $errors = [];
        
        // Validate LinkedIn URL if present
        if (isset($data['linkedin']) && !empty($data['linkedin'])) {
            if (!filter_var($data['linkedin'], FILTER_VALIDATE_URL)) {
                $errors['linkedin'] = 'LinkedIn URL must be valid';
            } elseif (!preg_match('/^https?:\/\/(www\.)?linkedin\.com\//', $data['linkedin'])) {
                $errors['linkedin'] = 'LinkedIn URL must be from linkedin.com domain';
            } elseif (strlen($data['linkedin']) > 255) {
                $errors['linkedin'] = 'LinkedIn URL cannot exceed 255 characters';
            }
        }
        
        // Validate Instagram URL if present
        if (isset($data['instagram']) && !empty($data['instagram'])) {
            if (!filter_var($data['instagram'], FILTER_VALIDATE_URL)) {
                $errors['instagram'] = 'Instagram URL must be valid';
            } elseif (!preg_match('/^https?:\/\/(www\.)?instagram\.com\//', $data['instagram'])) {
                $errors['instagram'] = 'Instagram URL must be from instagram.com domain';
            } elseif (strlen($data['instagram']) > 255) {
                $errors['instagram'] = 'Instagram URL cannot exceed 255 characters';
            }
        }
        
        // Validate Facebook URL if present
        if (isset($data['facebook']) && !empty($data['facebook'])) {
            if (!filter_var($data['facebook'], FILTER_VALIDATE_URL)) {
                $errors['facebook'] = 'Facebook URL must be valid';
            } elseif (!preg_match('/^https?:\/\/(www\.)?facebook\.com\//', $data['facebook'])) {
                $errors['facebook'] = 'Facebook URL must be from facebook.com domain';
            } elseif (strlen($data['facebook']) > 255) {
                $errors['facebook'] = 'Facebook URL cannot exceed 255 characters';
            }
        }
        
        // Validate Twitter URL if present
        if (isset($data['twitter']) && !empty($data['twitter'])) {
            if (!filter_var($data['twitter'], FILTER_VALIDATE_URL)) {
                $errors['twitter'] = 'Twitter URL must be valid';
            } elseif (!preg_match('/^https?:\/\/(www\.)?(twitter\.com|x\.com)\//', $data['twitter'])) {
                $errors['twitter'] = 'Twitter URL must be from twitter.com or x.com domain';
            } elseif (strlen($data['twitter']) > 255) {
                $errors['twitter'] = 'Twitter URL cannot exceed 255 characters';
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