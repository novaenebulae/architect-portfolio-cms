<?php
namespace Models;

use Core\Model;
use Exception;

/**
 * Image Model
 * 
 * Handles image uploads, processing, and management
 * Note: This model doesn't have a corresponding table in the database
 * but extends Model for consistency and to use the database for queries
 */
class Image
{
    /**
     * Base upload directory
     *
     * @var string
     */
    protected $uploadDir;
    
    /**
     * Thumbnails directory
     *
     * @var string
     */
    protected $thumbsDir;
    
    /**
     * Temporary directory
     *
     * @var string
     */
    protected $tempDir;
    
    /**
     * Allowed image types
     *
     * @var array
     */
    protected $allowedTypes = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp'
    ];
    
    /**
     * Maximum file size in bytes (10MB)
     *
     * @var int
     */
    protected $maxFileSize = 10485760;
    
    /**
     * Thumbnail sizes
     *
     * @var array
     */
    protected $thumbSizes = [
        'small' => ['width' => 300, 'height' => 300],
        'medium' => ['width' => 600, 'height' => 600]
    ];
    
    /**
     * Convert to WebP
     *
     * @var bool
     */
    protected $convertToWebP = true;
    
    /**
     * Create thumbnails
     *
     * @var bool
     */
    protected $createThumbnails = true;
    
    /**
     * Database instance
     *
     * @var \Core\Database
     */
    protected $db;
    
    /**
     * Constructor
     *
     * @param \Core\Database $db Database instance
     */
    public function __construct(\Core\Database $db = null)
    {
        $this->db = $db;
        
        // Set directories
        $this->uploadDir = APP_ROOT . '/data/uploads/projects/';
        $this->thumbsDir = APP_ROOT . '/data/uploads/thumbs/';
        $this->tempDir = APP_ROOT . '/data/uploads/temp/';
        
        // Create directories if they don't exist
        $this->ensureDirectoriesExist();
        
        // Load configuration
        $this->loadConfig();
    }
    
    /**
     * Ensure upload directories exist
     *
     * @return void
     */
    protected function ensureDirectoriesExist()
    {
        foreach ([$this->uploadDir, $this->thumbsDir, $this->tempDir] as $dir) {
            if (!is_dir($dir)) {
                if (!mkdir($dir, 0775, true)) {
                    error_log("Failed to create directory: $dir");
                } else {
                    error_log("Successfully created directory: $dir");
                }
            } else {
                // Check if directory is writable
                if (!is_writable($dir)) {
                    error_log("Directory is not writable: $dir");
                    // Try to make it writable
                    chmod($dir, 0775);
                }
            }
        }
    }
    
    /**
     * Load configuration from app config
     *
     * @return void
     */
    protected function loadConfig()
    {
        global $config;
        
        if (isset($config['app']['uploads'])) {
            $uploadConfig = $config['app']['uploads'];
            
            // Set max file size
            if (isset($uploadConfig['max_size'])) {
                $this->maxFileSize = $uploadConfig['max_size'];
            }
            
            // Set allowed types
            if (isset($uploadConfig['allowed_types'])) {
                $this->allowedTypes = $uploadConfig['allowed_types'];
            }
            
            // Set WebP conversion
            if (isset($uploadConfig['convert_to_webp'])) {
                $this->convertToWebP = $uploadConfig['convert_to_webp'];
            }
            
            // Set thumbnail creation
            if (isset($uploadConfig['create_thumbnails'])) {
                $this->createThumbnails = $uploadConfig['create_thumbnails'];
            }
            
            // Set thumbnail sizes
            if (isset($uploadConfig['thumbnail_sizes'])) {
                $this->thumbSizes = $uploadConfig['thumbnail_sizes'];
            }
        }
    }
    
    /**
     * Upload an image
     *
     * @param array $file File data from $_FILES
     * @param string $subdir Subdirectory within uploads
     * @return array|false Image data or false on failure
     */
    public function upload($file, $subdir = '')
    {
        error_log("Starting image upload process for file: " . ($file['name'] ?? 'unknown'));
        
        // Check if file data is valid
        if (!is_array($file) || empty($file)) {
            error_log("Invalid file data provided to upload method");
            return false;
        }
        
        // Log file information
        error_log("File info - name: " . ($file['name'] ?? 'N/A') . 
                  ", type: " . ($file['type'] ?? 'N/A') . 
                  ", size: " . ($file['size'] ?? 'N/A') . 
                  ", error: " . ($file['error'] ?? 'N/A'));
        
        // Validate the file
        if (!$this->validateFile($file)) {
            error_log("File validation failed for: " . ($file['name'] ?? 'unknown'));
            return false;
        }
        
        // Generate a unique filename
        $filename = $this->generateFilename($file['name']);
        error_log("Generated filename: $filename");
        
        // Set the upload path
        $uploadPath = $this->uploadDir;
        if ($subdir) {
            $uploadPath .= trim($subdir, '/') . '/';
            if (!is_dir($uploadPath)) {
                if (!mkdir($uploadPath, 0775, true)) {
                    error_log("Failed to create upload subdirectory: $uploadPath");
                    return false;
                }
                error_log("Created upload subdirectory: $uploadPath");
            }
        }
        
        error_log("Upload path: $uploadPath");
        
        // Check if upload path is writable
        if (!is_writable($uploadPath)) {
            error_log("Upload directory is not writable: $uploadPath");
            // Try to make it writable
            chmod($uploadPath, 0775);
            if (!is_writable($uploadPath)) {
                error_log("Failed to make upload directory writable: $uploadPath");
                return false;
            }
        }
        
        // Move the uploaded file
        $filePath = $uploadPath . $filename;
        error_log("Moving uploaded file to: $filePath");
        
        if (!move_uploaded_file($file['tmp_name'], $filePath)) {
            error_log("Failed to move uploaded file from {$file['tmp_name']} to $filePath");
            return false;
        }
        
        error_log("Successfully moved uploaded file to: $filePath");
        
        // Process the image
        $imageInfo = $this->processImage($filePath, $filename, $subdir);
        
        if (!$imageInfo) {
            error_log("Failed to process image: $filePath");
            return false;
        }
        
        error_log("Image upload and processing completed successfully");
        return $imageInfo;
    }
    
    /**
     * Validate a file
     *
     * @param array $file File data from $_FILES
     * @return bool Whether the file is valid
     */
    protected function validateFile($file)
    {
        // Check if file was uploaded
        if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
            error_log("File validation failed: tmp_name is not set or empty");
            return false;
        }
        
        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errorMessages = [
                UPLOAD_ERR_INI_SIZE => "The uploaded file exceeds the upload_max_filesize directive in php.ini",
                UPLOAD_ERR_FORM_SIZE => "The uploaded file exceeds the MAX_FILE_SIZE directive in the HTML form",
                UPLOAD_ERR_PARTIAL => "The uploaded file was only partially uploaded",
                UPLOAD_ERR_NO_FILE => "No file was uploaded",
                UPLOAD_ERR_NO_TMP_DIR => "Missing a temporary folder",
                UPLOAD_ERR_CANT_WRITE => "Failed to write file to disk",
                UPLOAD_ERR_EXTENSION => "A PHP extension stopped the file upload"
            ];
            
            $errorMessage = $errorMessages[$file['error']] ?? "Unknown upload error";
            error_log("File validation failed: Upload error {$file['error']} - $errorMessage");
            return false;
        }
        
        // Check if the file exists and is readable
        if (!file_exists($file['tmp_name']) || !is_readable($file['tmp_name'])) {
            error_log("File validation failed: Temporary file does not exist or is not readable: {$file['tmp_name']}");
            return false;
        }
        
        // Check file size
        if ($file['size'] > $this->maxFileSize) {
            error_log("File validation failed: File size ({$file['size']} bytes) exceeds maximum allowed size ({$this->maxFileSize} bytes)");
            return false;
        }
        
        // Check file type
        try {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $type = $finfo->file($file['tmp_name']);
            
            error_log("File MIME type: $type");
            
            if (!in_array($type, $this->allowedTypes)) {
                error_log("File validation failed: File type '$type' is not allowed. Allowed types: " . implode(', ', $this->allowedTypes));
                return false;
            }
        } catch (\Exception $e) {
            error_log("File validation failed: Error checking file type - " . $e->getMessage());
            return false;
        }
        
        error_log("File validation passed for: " . ($file['name'] ?? 'unknown'));
        return true;
    }
    
    /**
     * Generate a unique filename
     *
     * @param string $originalName Original filename
     * @return string Generated filename
     */
    protected function generateFilename($originalName)
    {
        $extension = pathinfo($originalName, PATHINFO_EXTENSION);
        $basename = pathinfo($originalName, PATHINFO_FILENAME);
        
        // Sanitize the basename
        $basename = preg_replace('/[^a-z0-9_-]/i', '_', $basename);
        $basename = strtolower($basename);
        
        // Generate a unique filename
        $filename = $basename . '_' . uniqid() . '.' . $extension;
        
        return $filename;
    }
    
    /**
     * Process an image
     *
     * @param string $filePath Path to the image file
     * @param string $filename Filename
     * @param string $subdir Subdirectory
     * @return array Image information
     */
    protected function processImage($filePath, $filename, $subdir = '')
    {
        $imageInfo = [
            'original' => $filePath,
            'filename' => $filename,
            'subdir' => $subdir,
            'thumbnails' => []
        ];
        
        // Get image dimensions
        list($width, $height, $type) = getimagesize($filePath);
        $imageInfo['width'] = $width;
        $imageInfo['height'] = $height;
        $imageInfo['type'] = $type;
        
        // Create thumbnails
        if ($this->createThumbnails) {
            foreach ($this->thumbSizes as $size => $dimensions) {
                $thumbPath = $this->createThumbnail($filePath, $filename, $size, $dimensions);
                if ($thumbPath) {
                    $imageInfo['thumbnails'][$size] = $thumbPath;
                }
            }
        }
        
        // Convert to WebP
        if ($this->convertToWebP) {
            $webpPath = $this->convertToWebPFormat($filePath, $filename);
            if ($webpPath) {
                $imageInfo['webp'] = $webpPath;
            }
        }
        
        return $imageInfo;
    }
    
    /**
     * Create a thumbnail
     *
     * @param string $filePath Path to the original image
     * @param string $filename Original filename
     * @param string $size Thumbnail size name
     * @param array $dimensions Thumbnail dimensions
     * @return string|false Thumbnail path or false on failure
     */
    protected function createThumbnail($filePath, $filename, $size, $dimensions)
    {
        // Check if GD extension is available
        if (!extension_loaded('gd')) {
            return false;
        }
        
        // Get image info
        $info = pathinfo($filePath);
        $extension = strtolower($info['extension']);
        
        // Create thumbnail filename
        $thumbFilename = $info['filename'] . '_' . $size . '.' . $extension;
        $thumbPath = $this->thumbsDir . $thumbFilename;
        
        // Load the original image
        $sourceImage = $this->loadImage($filePath, $extension);
        if (!$sourceImage) {
            return false;
        }
        
        // Get original dimensions
        $sourceWidth = imagesx($sourceImage);
        $sourceHeight = imagesy($sourceImage);
        
        // Calculate thumbnail dimensions
        $thumbWidth = $dimensions['width'];
        $thumbHeight = $dimensions['height'];
        
        // Create thumbnail image
        $thumbImage = imagecreatetruecolor($thumbWidth, $thumbHeight);
        
        // Preserve transparency for PNG and GIF
        if ($extension == 'png' || $extension == 'gif') {
            imagealphablending($thumbImage, false);
            imagesavealpha($thumbImage, true);
            $transparent = imagecolorallocatealpha($thumbImage, 255, 255, 255, 127);
            imagefilledrectangle($thumbImage, 0, 0, $thumbWidth, $thumbHeight, $transparent);
        }
        
        // Resize the image
        imagecopyresampled(
            $thumbImage, $sourceImage,
            0, 0, 0, 0,
            $thumbWidth, $thumbHeight, $sourceWidth, $sourceHeight
        );
        
        // Save the thumbnail
        $this->saveImage($thumbImage, $thumbPath, $extension);
        
        // Free memory
        imagedestroy($sourceImage);
        imagedestroy($thumbImage);
        
        return $thumbPath;
    }
    
    /**
     * Convert an image to WebP format
     *
     * @param string $filePath Path to the original image
     * @param string $filename Original filename
     * @return string|false WebP image path or false on failure
     */
    protected function convertToWebPFormat($filePath, $filename)
    {
        // Check if GD extension is available with WebP support
        if (!extension_loaded('gd') || !function_exists('imagewebp')) {
            return false;
        }
        
        // Get image info
        $info = pathinfo($filePath);
        $extension = strtolower($info['extension']);
        
        // Create WebP filename
        $webpFilename = $info['filename'] . '.webp';
        $webpPath = $this->uploadDir . $webpFilename;
        
        // Load the original image
        $sourceImage = $this->loadImage($filePath, $extension);
        if (!$sourceImage) {
            return false;
        }
        
        // Save as WebP
        imagewebp($sourceImage, $webpPath, 85);
        
        // Free memory
        imagedestroy($sourceImage);
        
        return $webpPath;
    }
    
    /**
     * Load an image based on its type
     *
     * @param string $filePath Path to the image
     * @param string $extension File extension
     * @return resource|false Image resource or false on failure
     */
    protected function loadImage($filePath, $extension)
    {
        switch ($extension) {
            case 'jpg':
            case 'jpeg':
                return imagecreatefromjpeg($filePath);
            case 'png':
                return imagecreatefrompng($filePath);
            case 'gif':
                return imagecreatefromgif($filePath);
            case 'webp':
                return imagecreatefromwebp($filePath);
            default:
                return false;
        }
    }
    
    /**
     * Save an image based on its type
     *
     * @param resource $image Image resource
     * @param string $filePath Path to save the image
     * @param string $extension File extension
     * @return bool Whether the image was saved successfully
     */
    protected function saveImage($image, $filePath, $extension)
    {
        switch ($extension) {
            case 'jpg':
            case 'jpeg':
                return imagejpeg($image, $filePath, 85);
            case 'png':
                return imagepng($image, $filePath, 9);
            case 'gif':
                return imagegif($image, $filePath);
            case 'webp':
                return imagewebp($image, $filePath, 85);
            default:
                return false;
        }
    }
    
    /**
     * Delete an image and its thumbnails
     *
     * @param string $filename Image filename
     * @param string $subdir Subdirectory
     * @return bool Whether the deletion was successful
     */
    public function delete($filename, $subdir = '')
    {
        // Set the file path
        $filePath = $this->uploadDir;
        if ($subdir) {
            $filePath .= trim($subdir, '/') . '/';
        }
        $filePath .= $filename;
        
        // Delete the original file
        if (file_exists($filePath)) {
            unlink($filePath);
        }
        
        // Delete thumbnails
        $info = pathinfo($filename);
        $basename = $info['filename'];
        $extension = $info['extension'];
        
        foreach ($this->thumbSizes as $size => $dimensions) {
            $thumbFilename = $basename . '_' . $size . '.' . $extension;
            $thumbPath = $this->thumbsDir . $thumbFilename;
            
            if (file_exists($thumbPath)) {
                unlink($thumbPath);
            }
        }
        
        // Delete WebP version
        $webpFilename = $basename . '.webp';
        $webpPath = $this->uploadDir . $webpFilename;
        
        if (file_exists($webpPath)) {
            unlink($webpPath);
        }
        
        return true;
    }
    
    /**
     * Get image URL
     *
     * @param string $filename Image filename
     * @param string $subdir Subdirectory
     * @return string Image URL
     */
    public function getImageUrl($filename, $subdir = '')
    {
        global $config;
        
        $baseUrl = $config['app']['url'] ?? '';
        $url = $baseUrl . '/data/uploads/projects/';
        
        if ($subdir) {
            $url .= trim($subdir, '/') . '/';
        }
        
        return $url . $filename;
    }
    
    /**
     * Get thumbnail URL
     *
     * @param string $filename Image filename
     * @param string $size Thumbnail size
     * @return string Thumbnail URL
     */
    public function getThumbnailUrl($filename, $size = 'small')
    {
        global $config;
        
        $info = pathinfo($filename);
        $basename = $info['filename'];
        $extension = $info['extension'];
        
        $thumbFilename = $basename . '_' . $size . '.' . $extension;
        
        $baseUrl = $config['app']['url'] ?? '';
        return $baseUrl . '/data/uploads/thumbs/' . $thumbFilename;
    }
}