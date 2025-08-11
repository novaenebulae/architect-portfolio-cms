<?php
namespace Utils;

use DOMDocument;

/**
 * Data Sanitizer
 * 
 * Provides advanced sanitization methods for different types of data
 */
class DataSanitizer
{
    /**
     * Allowed HTML tags for content
     *
     * @var string
     */
    protected $allowedHtmlTags = '<p><br><h1><h2><h3><h4><h5><h6><ul><ol><li><strong><em><b><i><a><img><blockquote><pre><code><table><tr><td><th>';
    
    /**
     * Allowed HTML attributes
     *
     * @var array
     */
    protected $allowedHtmlAttributes = [
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'width', 'height'],
        'table' => ['class', 'border', 'cellspacing', 'cellpadding'],
        'th' => ['colspan', 'rowspan'],
        'td' => ['colspan', 'rowspan'],
        'blockquote' => ['cite'],
        'code' => ['class'],
        'pre' => ['class']
    ];
    
    /**
     * Constructor
     *
     * @param string|null $allowedTags Custom allowed HTML tags
     * @param array|null $allowedAttributes Custom allowed HTML attributes
     */
    public function __construct($allowedTags = null, $allowedAttributes = null)
    {
        if ($allowedTags !== null) {
            $this->allowedHtmlTags = $allowedTags;
        }
        
        if ($allowedAttributes !== null) {
            $this->allowedHtmlAttributes = $allowedAttributes;
        }
    }
    
    /**
     * Sanitize HTML content
     *
     * @param string $content HTML content
     * @return string Sanitized HTML content
     */
    public function sanitizeHtml($content)
    {
        if (empty($content)) {
            return '';
        }
        
        // First, strip all tags except allowed ones
        $sanitized = strip_tags($content, $this->allowedHtmlTags);
        
        // Remove potentially dangerous attributes
        $sanitized = $this->removeXssVectors($sanitized);
        
        return $sanitized;
    }
    
    /**
     * Remove XSS vectors from HTML
     *
     * @param string $html HTML content
     * @return string Sanitized HTML content
     */
    public function removeXssVectors($html)
    {
        // Remove on* attributes (event handlers)
        $html = preg_replace('/<([^>]*)\s+on\w+\s*=\s*["\'][^"\']*["\']([^>]*)>/i', '<$1$2>', $html);
        
        // Remove javascript: URLs
        $html = preg_replace('/<([^>]*)\s+href\s*=\s*["\']javascript:[^"\']*["\']([^>]*)>/i', '<$1$2>', $html);
        
        // Remove data: URLs
        $html = preg_replace('/<([^>]*)\s+src\s*=\s*["\']data:[^"\']*["\']([^>]*)>/i', '<$1$2>', $html);
        
        // Remove style attributes (can contain JavaScript)
        $html = preg_replace('/<([^>]*)\s+style\s*=\s*["\'][^"\']*["\']([^>]*)>/i', '<$1$2>', $html);
        
        // Process each tag to only allow specific attributes
        $dom = new DOMDocument();
        
        // Suppress errors for malformed HTML
        libxml_use_internal_errors(true);
        
        // Load HTML with UTF-8 encoding
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        
        // Process each element
        $this->processElements($dom);
        
        // Save HTML
        $sanitized = $dom->saveHTML();
        
        // Remove the XML declaration
        $sanitized = preg_replace('/<\?xml encoding="UTF-8"\?>/', '', $sanitized);
        
        // Restore UTF-8 characters
        $sanitized = html_entity_decode($sanitized, ENT_QUOTES, 'UTF-8');
        
        return trim($sanitized);
    }
    
    /**
     * Process DOM elements to remove disallowed attributes
     *
     * @param DOMDocument $dom DOM document
     * @return void
     */
    protected function processElements($dom)
    {
        $elements = $dom->getElementsByTagName('*');
        
        for ($i = $elements->length - 1; $i >= 0; $i--) {
            $element = $elements->item($i);
            $tagName = strtolower($element->tagName);
            
            // Check if tag is allowed
            if (!preg_match('/<' . preg_quote($tagName, '/') . '[\s>]/i', $this->allowedHtmlTags)) {
                $element->parentNode->removeChild($element);
                continue;
            }
            
            // Process attributes
            if ($element->hasAttributes()) {
                $allowedAttrs = isset($this->allowedHtmlAttributes[$tagName]) 
                    ? $this->allowedHtmlAttributes[$tagName] 
                    : [];
                
                $attrs = $element->attributes;
                
                for ($j = $attrs->length - 1; $j >= 0; $j--) {
                    $attr = $attrs->item($j);
                    $attrName = strtolower($attr->name);
                    
                    // Remove attribute if not allowed
                    if (!in_array($attrName, $allowedAttrs)) {
                        $element->removeAttribute($attrName);
                    }
                    // Special handling for href attributes
                    elseif ($attrName === 'href') {
                        $value = $attr->value;
                        
                        // Check for dangerous URLs
                        if (preg_match('/^(javascript|data|vbscript):/i', $value)) {
                            $element->removeAttribute($attrName);
                        }
                    }
                    // Special handling for src attributes
                    elseif ($attrName === 'src') {
                        $value = $attr->value;
                        
                        // Check for dangerous URLs
                        if (preg_match('/^(javascript|data|vbscript):/i', $value)) {
                            $element->removeAttribute($attrName);
                        }
                    }
                }
            }
        }
    }
    
    /**
     * Sanitize JSON data
     *
     * @param string $json JSON string
     * @return string|null Sanitized JSON string or null if invalid
     */
    public function sanitizeJson($json)
    {
        if (empty($json)) {
            return null;
        }
        
        // Decode JSON
        $data = json_decode($json, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return null;
        }
        
        // Sanitize each value in the array
        $sanitized = $this->sanitizeArray($data);
        
        // Encode back to JSON
        return json_encode($sanitized);
    }
    
    /**
     * Recursively sanitize an array
     *
     * @param array $array Array to sanitize
     * @return array Sanitized array
     */
    protected function sanitizeArray($array)
    {
        if (!is_array($array)) {
            return $this->sanitizeValue($array);
        }
        
        $sanitized = [];
        
        foreach ($array as $key => $value) {
            // Sanitize key
            $key = $this->sanitizeKey($key);
            
            // Sanitize value
            if (is_array($value)) {
                $sanitized[$key] = $this->sanitizeArray($value);
            } else {
                $sanitized[$key] = $this->sanitizeValue($value);
            }
        }
        
        return $sanitized;
    }
    
    /**
     * Sanitize a single value
     *
     * @param mixed $value Value to sanitize
     * @return mixed Sanitized value
     */
    protected function sanitizeValue($value)
    {
        if (is_string($value)) {
            // Check if it looks like HTML
            if (preg_match('/<[^>]+>/', $value)) {
                return $this->sanitizeHtml($value);
            }
            
            // Regular string
            return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        }
        
        // Numbers, booleans, null
        return $value;
    }
    
    /**
     * Sanitize an array key
     *
     * @param string $key Key to sanitize
     * @return string Sanitized key
     */
    protected function sanitizeKey($key)
    {
        if (!is_string($key)) {
            return $key;
        }
        
        // Remove potentially dangerous characters from keys
        return preg_replace('/[^a-zA-Z0-9_\-\.]/', '', $key);
    }
    
    /**
     * Sanitize a file name
     *
     * @param string $filename File name to sanitize
     * @return string Sanitized file name
     */
    public function sanitizeFileName($filename)
    {
        if (empty($filename)) {
            return '';
        }
        
        // Get file extension
        $extension = pathinfo($filename, PATHINFO_EXTENSION);
        
        // Get file name without extension
        $name = pathinfo($filename, PATHINFO_FILENAME);
        
        // Remove special characters
        $name = preg_replace('/[^a-zA-Z0-9_\-\.]/', '', $name);
        
        // Ensure the name is not empty
        if (empty($name)) {
            $name = 'file';
        }
        
        // Return sanitized name with extension
        return $name . ($extension ? '.' . $extension : '');
    }
    
    /**
     * Sanitize a URL
     *
     * @param string $url URL to sanitize
     * @return string Sanitized URL
     */
    public function sanitizeUrl($url)
    {
        if (empty($url)) {
            return '';
        }
        
        // Basic URL sanitization
        $url = filter_var($url, FILTER_SANITIZE_URL);
        
        // Check if URL is valid
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return '';
        }
        
        // Check for dangerous protocols
        $parsedUrl = parse_url($url);
        
        if (isset($parsedUrl['scheme']) && !in_array($parsedUrl['scheme'], ['http', 'https', 'ftp'])) {
            return '';
        }
        
        return $url;
    }
}