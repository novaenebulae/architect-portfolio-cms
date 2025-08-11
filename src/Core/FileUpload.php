<?php
namespace Core;

use Exception;
use finfo;

/**
 * FileUpload Class
 *
 * Handles file uploads, validation, and directory management for project images
 */
class FileUpload
{
    /**
     * Base upload directory
     *
     * @var string
     */
    protected $baseUploadDir;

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
     * Constructor
     */
    public function __construct()
    {
        $this->baseUploadDir = APP_ROOT . '/data/uploads/projects/';

        // Load configuration from app config
        $this->loadConfig();

        // Ensure the base upload directory exists
        if (!is_dir($this->baseUploadDir)) {
            if (!mkdir($this->baseUploadDir, 0755, true)) {
                error_log("Failed to create base upload directory: {$this->baseUploadDir}");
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

        if (isset($config['uploads'])) {
            $uploadConfig = $config['uploads'];

            // Set max file size
            if (isset($uploadConfig['max_size'])) {
                $this->maxFileSize = $uploadConfig['max_size'];
            }

            // Set allowed types
            if (isset($uploadConfig['allowed_types'])) {
                $this->allowedTypes = $uploadConfig['allowed_types'];
            }
        }
    }

    /**
     * Upload a file to a project directory
     *
     * @param array $file File data from $_FILES
     * @param int $projectId Project ID
     * @return array|false File information or false on failure
     */
    public function upload($file, $projectId)
    {
        error_log("Starting file upload process for " . ($file['name'] ?? 'unknown') . " to project " . $projectId);

        // Validate the file
        if (!$this->validateImageFile($file)) {
            error_log("File validation failed for " . ($file['name'] ?? 'unknown'));
            return false;
        }

        // Create project directory if it doesn't exist
        $projectDir = $this->createProjectDirectory($projectId);
        if (!$projectDir) {
            error_log("Failed to create project directory for project " . $projectId);
            return false;
        }

        // Generate a unique filename
        $filename = $this->generateFileName($file['name']);

        // Set the destination path for original image
        $originalPath = $projectDir . 'original/' . $filename;

        // Move the uploaded file to the original directory
        if (!$this->moveUploadedFile($file['tmp_name'], $originalPath)) {
            error_log("Failed to move uploaded file from " . $file['tmp_name'] . " to " . $originalPath);
            return false;
        }

        // Return file information
        return [
            'filename' => $filename,
            'original_name' => $file['name'],
            'path' => $originalPath,
            'project_id' => $projectId,
            'size' => $file['size'],
            'type' => $file['type']
        ];
    }

    /**
     * Validate an image file
     *
     * @param array $file File data from $_FILES
     * @return bool Whether the file is valid
     */
    public function validateImageFile($file)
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
            error_log("File validation failed: " . $errorMessage);
            return false;
        }

        // Check if the file exists and is readable
        if (!file_exists($file['tmp_name']) || !is_readable($file['tmp_name'])) {
            error_log("File validation failed: Temporary file issue with " . $file['tmp_name']);
            return false;
        }

        // Check file size
        if ($file['size'] > $this->maxFileSize) {
            error_log("File validation failed: File too large (" . $file['size'] . " bytes, max is " . $this->maxFileSize . " bytes)");
            return false;
        }

        // Check file type using finfo
        try {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $type = $finfo->file($file['tmp_name']);

            if (!in_array($type, $this->allowedTypes)) {
                error_log("File validation failed: Invalid file type " . $type);
                return false;
            }
        } catch (Exception $e) {
            error_log("File validation failed: Error checking file type - " . $e->getMessage());
            return false;
        }

        // Verify that the file is actually an image
        if (!getimagesize($file['tmp_name'])) {
            error_log("File validation failed: File is not a valid image");
            return false;
        }

        return true;
    }

    /**
     * Generate a unique filename
     *
     * @param string $originalName Original filename
     * @return string Generated filename
     */
    public function generateFileName($originalName)
    {
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $basename = pathinfo($originalName, PATHINFO_FILENAME);

        // Sanitize the basename
        $basename = preg_replace('/[^a-z0-9_-]/i', '_', $basename);
        $basename = strtolower($basename);

        // Limit basename length
        if (strlen($basename) > 30) {
            $basename = substr($basename, 0, 30);
        }

        // Generate a unique filename with timestamp and uniqid
        $timestamp = time();
        $filename = $basename . '_' . $timestamp . '_' . uniqid() . '.' . $extension;

        return $filename;
    }

    /**
     * Create project directory structure
     *
     * @param int $projectId Project ID
     * @return string|false Project directory path or false on failure
     */
    public function createProjectDirectory($projectId)
    {
        $projectDir = $this->baseUploadDir . $projectId . '/';

        // Create project directory if it doesn't exist
        if (!is_dir($projectDir)) {
            if (!mkdir($projectDir, 0755, true)) {
                error_log("Failed to create project directory: " . $projectDir);
                return false;
            }
        }

        // Create subdirectories for different image sizes
        $subdirs = ['original', 'medium', 'thumb'];
        foreach ($subdirs as $subdir) {
            $path = $projectDir . $subdir . '/';
            if (!is_dir($path)) {
                if (!mkdir($path, 0755, true)) {
                    error_log("Failed to create subdirectory: " . $path);
                    return false;
                }
            }
        }

        return $projectDir;
    }

    /**
     * Move an uploaded file to its final destination
     *
     * @param string $tmpPath Temporary file path
     * @param string $finalPath Final file path
     * @return bool Whether the move was successful
     */
    public function moveUploadedFile($tmpPath, $finalPath)
    {
        // Ensure the destination directory exists
        $dir = dirname($finalPath);
        if (!is_dir($dir)) {
            if (!mkdir($dir, 0755, true)) {
                error_log("Failed to create destination directory: " . $dir);
                return false;
            }
        }

        // Move the file
        if (!move_uploaded_file($tmpPath, $finalPath)) {
            error_log("Failed to move uploaded file from " . $tmpPath . " to " . $finalPath);
            return false;
        }

        // Set file permissions
        chmod($finalPath, 0644);

        return true;
    }

    /**
     * Get the path to a project directory
     *
     * @param int $projectId Project ID
     * @return string Project directory path
     */
    public function getProjectDirectory($projectId)
    {
        return $this->baseUploadDir . $projectId . '/';
    }

    /**
     * Get the path to an image size directory
     *
     * @param int $projectId Project ID
     * @param string $size Image size (original, medium, thumb)
     * @return string Image size directory path
     */
    public function getImageSizeDirectory($projectId, $size)
    {
        return $this->getProjectDirectory($projectId) . $size . '/';
    }

    /**
     * Get the full path to an image
     *
     * @param int $projectId Project ID
     * @param string $filename Filename
     * @param string $size Image size (original, medium, thumb)
     * @return string Full image path
     */
    public function getImagePath($projectId, $filename, $size = 'original')
    {
        return $this->getImageSizeDirectory($projectId, $size) . $filename;
    }

    /**
     * Delete an image and all its sizes
     *
     * @param int $projectId Project ID
     * @param string $filename Filename
     * @return bool Whether the deletion was successful
     */
    public function deleteImage($projectId, $filename)
    {
        $success = true;

        // Delete all sizes
        $sizes = ['original', 'medium', 'thumb'];
        foreach ($sizes as $size) {
            $path = $this->getImagePath($projectId, $filename, $size);
            if (file_exists($path)) {
                if (!unlink($path)) {
                    error_log("Failed to delete image file: " . $path);
                    $success = false;
                }
            }
        }

        return $success;
    }

    /**
     * Delete entire project directory and all its contents
     *
     * @param int $projectId Project ID
     * @return bool Whether the deletion was successful
     */
    public function deleteProjectDirectory($projectId)
    {
        $projectDir = $this->getProjectDirectory($projectId);

        if (!is_dir($projectDir)) {
            error_log("Project directory does not exist: " . $projectDir);
            return true; // Consider it successful if directory doesn't exist
        }

        error_log("Deleting project directory: " . $projectDir);

        return $this->recursiveRemoveDirectory($projectDir);
    }

    /**
     * Recursively remove a directory and all its contents
     *
     * @param string $dir Directory path
     * @return bool Whether the removal was successful
     */
    protected function recursiveRemoveDirectory($dir)
    {
        if (!is_dir($dir)) {
            return false;
        }

        try {
            // Get all files and directories
            $items = array_diff(scandir($dir), ['.', '..']);

            foreach ($items as $item) {
                $path = $dir . DIRECTORY_SEPARATOR . $item;

                if (is_dir($path)) {
                    // Recursively delete subdirectory
                    if (!$this->recursiveRemoveDirectory($path)) {
                        error_log("Failed to remove subdirectory: " . $path);
                        return false;
                    }
                } else {
                    // Delete file
                    if (!unlink($path)) {
                        error_log("Failed to delete file: " . $path);
                        return false;
                    }
                }
            }

            // Finally, remove the directory itself
            if (!rmdir($dir)) {
                error_log("Failed to remove directory: " . $dir);
                return false;
            }

            error_log("Successfully removed directory: " . $dir);
            return true;

        } catch (Exception $e) {
            error_log("Exception while removing directory " . $dir . ": " . $e->getMessage());
            return false;
        }
    }

    /**
     * Clean up empty directories in the project directory
     *
     * @param int $projectId Project ID
     * @return bool Whether the cleanup was successful
     */
    public function cleanupEmptyDirectories($projectId)
    {
        $projectDir = $this->getProjectDirectory($projectId);

        if (!is_dir($projectDir)) {
            return true;
        }

        $success = true;
        $subdirs = ['thumb', 'medium', 'original']; // Reverse order to clean from deepest to shallowest

        foreach ($subdirs as $subdir) {
            $path = $projectDir . $subdir;
            if (is_dir($path) && $this->isDirectoryEmpty($path)) {
                if (!rmdir($path)) {
                    error_log("Failed to remove empty directory: " . $path);
                    $success = false;
                } else {
                    error_log("Removed empty directory: " . $path);
                }
            }
        }

        // Finally, check if the project directory itself is empty and remove it
        if (is_dir($projectDir) && $this->isDirectoryEmpty($projectDir)) {
            if (!rmdir($projectDir)) {
                error_log("Failed to remove empty project directory: " . $projectDir);
                $success = false;
            } else {
                error_log("Removed empty project directory: " . $projectDir);
            }
        }

        return $success;
    }

    /**
     * Check if a directory is empty
     *
     * @param string $dir Directory path
     * @return bool Whether the directory is empty
     */
    protected function isDirectoryEmpty($dir)
    {
        if (!is_dir($dir)) {
            return true;
        }

        $items = array_diff(scandir($dir), ['.', '..']);
        return empty($items);
    }
}