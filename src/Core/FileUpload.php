<?php
namespace Core;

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
                Logger::error("Failed to create base upload directory: {$this->baseUploadDir}");
            } else {
                Logger::info("Created base upload directory: {$this->baseUploadDir}");
            }
        }

        Logger::debug("FileUpload initialized", [
            'baseUploadDir' => $this->baseUploadDir,
            'maxFileSize' => $this->maxFileSize,
            'allowedTypes' => $this->allowedTypes
        ]);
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
                Logger::debug("Max file size set from config: {$this->maxFileSize}");
            }

            // Set allowed types
            if (isset($uploadConfig['allowed_types'])) {
                $this->allowedTypes = $uploadConfig['allowed_types'];
                Logger::debug("Allowed types set from config", $this->allowedTypes);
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
        Logger::info("Starting file upload process", [
            'projectId' => $projectId,
            'fileName' => $file['name'] ?? 'unknown'
        ]);

        // Validate the file
        if (!$this->validateImageFile($file)) {
            Logger::error("File validation failed", [
                'fileName' => $file['name'] ?? 'unknown',
                'projectId' => $projectId
            ]);
            return false;
        }

        // Create project directory if it doesn't exist
        $projectDir = $this->createProjectDirectory($projectId);
        if (!$projectDir) {
            Logger::error("Failed to create project directory", ['projectId' => $projectId]);
            return false;
        }

        // Generate a unique filename
        $filename = $this->generateFileName($file['name']);
        Logger::debug("Generated filename", ['original' => $file['name'], 'generated' => $filename]);

        // Set the destination path for original image
        $originalPath = $projectDir . 'original/' . $filename;

        // Move the uploaded file to the original directory
        if (!$this->moveUploadedFile($file['tmp_name'], $originalPath)) {
            Logger::error("Failed to move uploaded file", [
                'from' => $file['tmp_name'],
                'to' => $originalPath
            ]);
            return false;
        }

        Logger::info("File uploaded successfully", [
            'path' => $originalPath,
            'size' => $file['size'],
            'type' => $file['type']
        ]);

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
        Logger::debug("Starting file validation", ['fileName' => $file['name'] ?? 'unknown']);

        // Check if file was uploaded
        if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
            Logger::error("File validation failed: tmp_name is not set or empty");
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
            Logger::error("File validation failed: Upload error", [
                'errorCode' => $file['error'],
                'errorMessage' => $errorMessage
            ]);
            return false;
        }

        // Check if the file exists and is readable
        if (!file_exists($file['tmp_name']) || !is_readable($file['tmp_name'])) {
            Logger::error("File validation failed: Temporary file issue", [
                'tmpName' => $file['tmp_name'],
                'exists' => file_exists($file['tmp_name']),
                'readable' => is_readable($file['tmp_name'])
            ]);
            return false;
        }

        // Check file size
        if ($file['size'] > $this->maxFileSize) {
            Logger::error("File validation failed: File too large", [
                'fileSize' => $file['size'],
                'maxSize' => $this->maxFileSize
            ]);
            return false;
        }

        // Check file type using finfo
        try {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $type = $finfo->file($file['tmp_name']);

            Logger::debug("File MIME type detected", ['type' => $type]);

            if (!in_array($type, $this->allowedTypes)) {
                Logger::error("File validation failed: Invalid file type", [
                    'detectedType' => $type,
                    'allowedTypes' => $this->allowedTypes
                ]);
                return false;
            }
        } catch (\Exception $e) {
            Logger::error("File validation failed: Error checking file type", [
                'error' => $e->getMessage()
            ]);
            return false;
        }

        // Verify that the file is actually an image
        if (!getimagesize($file['tmp_name'])) {
            Logger::error("File validation failed: File is not a valid image");
            return false;
        }

        Logger::debug("File validation passed", ['fileName' => $file['name'] ?? 'unknown']);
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

        Logger::debug("Generated unique filename", [
            'original' => $originalName,
            'generated' => $filename
        ]);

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

        Logger::debug("Creating project directory structure", ['projectId' => $projectId, 'path' => $projectDir]);

        // Create project directory if it doesn't exist
        if (!is_dir($projectDir)) {
            if (!mkdir($projectDir, 0755, true)) {
                Logger::error("Failed to create project directory", ['path' => $projectDir]);
                return false;
            }
            Logger::info("Created project directory", ['path' => $projectDir]);
        }

        // Create subdirectories for different image sizes
        $subdirs = ['original', 'medium', 'thumb'];
        foreach ($subdirs as $subdir) {
            $path = $projectDir . $subdir . '/';
            if (!is_dir($path)) {
                if (!mkdir($path, 0755, true)) {
                    Logger::error("Failed to create subdirectory", ['path' => $path]);
                    return false;
                }
                Logger::debug("Created subdirectory", ['path' => $path]);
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
        Logger::debug("Moving uploaded file", ['from' => $tmpPath, 'to' => $finalPath]);

        // Ensure the destination directory exists
        $dir = dirname($finalPath);
        if (!is_dir($dir)) {
            if (!mkdir($dir, 0755, true)) {
                Logger::error("Failed to create destination directory", ['path' => $dir]);
                return false;
            }
        }

        // Move the file
        if (!move_uploaded_file($tmpPath, $finalPath)) {
            Logger::error("Failed to move uploaded file", ['from' => $tmpPath, 'to' => $finalPath]);
            return false;
        }

        // Set file permissions
        chmod($finalPath, 0644);

        Logger::info("File moved successfully", ['path' => $finalPath]);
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
        Logger::info("Deleting image files", ['projectId' => $projectId, 'filename' => $filename]);

        $success = true;

        // Delete all sizes
        $sizes = ['original', 'medium', 'thumb'];
        foreach ($sizes as $size) {
            $path = $this->getImagePath($projectId, $filename, $size);
            if (file_exists($path)) {
                if (!unlink($path)) {
                    Logger::error("Failed to delete image file", ['path' => $path]);
                    $success = false;
                } else {
                    Logger::debug("Deleted image file", ['path' => $path]);
                }
            }
        }

        if ($success) {
            Logger::info("All image files deleted successfully", ['projectId' => $projectId, 'filename' => $filename]);
        }

        return $success;
    }

}