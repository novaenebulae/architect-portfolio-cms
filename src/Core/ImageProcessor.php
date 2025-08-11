<?php
namespace Core;

use Exception;

/**
 * ImageProcessor Class
 *
 * Handles image processing, resizing, and thumbnail generation
 */
class ImageProcessor
{
    /**
     * FileUpload instance
     *
     * @var FileUpload
     */
    protected $fileUpload;

    /**
     * JPEG quality
     *
     * @var int
     */
    protected $jpegQuality = 85;

    /**
     * PNG compression level
     *
     * @var int
     */
    protected $pngCompression = 9;

    /**
     * WebP quality
     *
     * @var int
     */
    protected $webpQuality = 85;

    /**
     * Thumbnail sizes configuration
     *
     * @var array
     */
    protected $thumbSizes = [
        'medium' => ['width' => 800, 'height' => 600],
        'thumb' => ['width' => 300, 'height' => 300]
    ];

    /**
     * Constructor
     *
     * @param FileUpload $fileUpload FileUpload instance
     */
    public function __construct(FileUpload $fileUpload)
    {
        $this->fileUpload = $fileUpload;

        // Load configuration
        $this->loadConfig();

        // Check if GD extension is available
        if (!extension_loaded('gd')) {
            error_log("GD extension is not available. Image processing will not work.");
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

            // Set quality settings
            if (isset($uploadConfig['image_resize']['quality'])) {
                $this->jpegQuality = $uploadConfig['image_resize']['quality'];
                $this->webpQuality = $uploadConfig['image_resize']['quality'];
            }

            // Set thumbnail sizes
            if (isset($uploadConfig['thumbnail_sizes'])) {
                foreach ($uploadConfig['thumbnail_sizes'] as $size => $dimensions) {
                    $this->thumbSizes[$size] = $dimensions;
                }
            }
        }
    }

    /**
     * Generate different sizes of an image
     *
     * @param string $imagePath Path to the original image
     * @param int $projectId Project ID
     * @param string $filename Filename
     * @return array|false Generated image paths or false on failure
     */
    public function generateSizes($imagePath, $projectId, $filename)
    {
        // Check if the original image exists
        if (!file_exists($imagePath)) {
            error_log("Original image not found: $imagePath");
            return false;
        }

        // Get image information
        $imageInfo = $this->getImageInfo($imagePath);
        if (!$imageInfo) {
            error_log("Failed to get image information: $imagePath");
            return false;
        }

        $result = [
            'original' => $imagePath,
            'medium' => false,
            'thumb' => false,
            'webp' => false,
            'medium_webp' => false,
            'thumb_webp' => false,
            'info' => $imageInfo
        ];

        // Get config for WebP conversion
        global $config;
        $convertToWebP = $config['uploads']['convert_to_webp'] ?? false;

        // Generate medium size
        if (isset($this->thumbSizes['medium'])) {
            $mediumPath = $this->fileUpload->getImagePath($projectId, $filename, 'medium');
            if ($this->resizeImage(
                $imagePath,
                $mediumPath,
                $this->thumbSizes['medium']['width'],
                $this->thumbSizes['medium']['height']
            )) {
                $result['medium'] = $mediumPath;
                
                // Generate WebP version of medium size if enabled
                if ($convertToWebP) {
                    $mediumWebpPath = $this->convertToWebP($mediumPath);
                    if ($mediumWebpPath) {
                        $result['medium_webp'] = $mediumWebpPath;
                    }
                }
            }
        }

        // Generate thumbnail (square, cropped if necessary)
        if (isset($this->thumbSizes['thumb'])) {
            $thumbPath = $this->fileUpload->getImagePath($projectId, $filename, 'thumb');
            if ($this->createSquareThumbnail(
                $imagePath,
                $thumbPath,
                $this->thumbSizes['thumb']['width']
            )) {
                $result['thumb'] = $thumbPath;
                
                // Generate WebP version of thumbnail if enabled
                if ($convertToWebP) {
                    $thumbWebpPath = $this->convertToWebP($thumbPath);
                    if ($thumbWebpPath) {
                        $result['thumb_webp'] = $thumbWebpPath;
                    }
                }
            }
        }
        
        // Generate WebP version of original image if enabled
        if ($convertToWebP) {
            $originalWebpPath = $this->convertToWebP($imagePath);
            if ($originalWebpPath) {
                $result['webp'] = $originalWebpPath;
            }
        }

        return $result;
    }

    /**
     * Resize an image to fit within maximum dimensions
     *
     * @param string $sourcePath Source image path
     * @param string $destPath Destination image path
     * @param int $maxWidth Maximum width
     * @param int $maxHeight Maximum height
     * @return bool Whether the resize was successful
     */
    public function resizeImage($sourcePath, $destPath, $maxWidth, $maxHeight)
    {
        // Check if GD extension is available
        if (!extension_loaded('gd')) {
            error_log("GD extension is not available. Image resizing will not work.");
            return false;
        }

        // Get image information
        $imageInfo = $this->getImageInfo($sourcePath);
        if (!$imageInfo) {
            return false;
        }

        // Don't resize if image is already smaller
        if ($imageInfo['width'] <= $maxWidth && $imageInfo['height'] <= $maxHeight) {
            return copy($sourcePath, $destPath);
        }

        // Calculate new dimensions
        $dimensions = $this->calculateDimensions(
            $imageInfo['width'],
            $imageInfo['height'],
            $maxWidth,
            $maxHeight
        );

        // Load the source image
        $sourceImage = $this->loadImage($sourcePath, $imageInfo['extension']);
        if (!$sourceImage) {
            error_log("Failed to load source image: $sourcePath");
            return false;
        }

        // Create the destination image
        $destImage = imagecreatetruecolor($dimensions['width'], $dimensions['height']);

        // Preserve transparency for PNG and GIF
        $this->preserveTransparency($destImage, $imageInfo['extension']);

        // Resize the image
        imagecopyresampled(
            $destImage, $sourceImage,
            0, 0, 0, 0,
            $dimensions['width'], $dimensions['height'],
            $imageInfo['width'], $imageInfo['height']
        );

        // Save the resized image
        $result = $this->saveImage($destImage, $destPath, $imageInfo['extension']);

        // Free memory
        imagedestroy($sourceImage);
        imagedestroy($destImage);

        return $result;
    }

    /**
     * Create a square thumbnail with centered cropping if necessary
     *
     * @param string $sourcePath Source image path
     * @param string $destPath Destination image path
     * @param int $size Thumbnail size (width and height)
     * @return bool Whether the thumbnail creation was successful
     */
    public function createSquareThumbnail($sourcePath, $destPath, $size)
    {
        // Check if GD extension is available
        if (!extension_loaded('gd')) {
            error_log("GD extension is not available. Thumbnail creation will not work.");
            return false;
        }

        // Get image information
        $imageInfo = $this->getImageInfo($sourcePath);
        if (!$imageInfo) {
            return false;
        }

        // Load the source image
        $sourceImage = $this->loadImage($sourcePath, $imageInfo['extension']);
        if (!$sourceImage) {
            error_log("Failed to load source image: $sourcePath");
            return false;
        }

        // Create the destination image
        $destImage = imagecreatetruecolor($size, $size);

        // Preserve transparency for PNG and GIF
        $this->preserveTransparency($destImage, $imageInfo['extension']);

        // Calculate crop dimensions for a centered square crop
        $crop = $this->calculateCropDimensions($imageInfo['width'], $imageInfo['height'], $size);

        // Crop and resize the image
        imagecopyresampled(
            $destImage, $sourceImage,
            0, 0, $crop['x'], $crop['y'],
            $size, $size, $crop['width'], $crop['height']
        );

        // Save the thumbnail
        $result = $this->saveImage($destImage, $destPath, $imageInfo['extension']);

        // Free memory
        imagedestroy($sourceImage);
        imagedestroy($destImage);

        return $result;
    }

    /**
     * Preserve transparency for PNG and GIF images
     *
     * @param resource $image Image resource
     * @param string $extension File extension
     * @return void
     */
    protected function preserveTransparency($image, $extension)
    {
        if ($extension === 'png' || $extension === 'gif') {
            imagealphablending($image, false);
            imagesavealpha($image, true);
            $transparent = imagecolorallocatealpha($image, 255, 255, 255, 127);
            imagefill($image, 0, 0, $transparent);
        }
    }

    /**
     * Calculate proportional dimensions to fit within maximum dimensions
     *
     * @param int $sourceWidth Source width
     * @param int $sourceHeight Source height
     * @param int $maxWidth Maximum width
     * @param int $maxHeight Maximum height
     * @return array New dimensions
     */
    protected function calculateDimensions($sourceWidth, $sourceHeight, $maxWidth, $maxHeight)
    {
        $ratio = min($maxWidth / $sourceWidth, $maxHeight / $sourceHeight);

        return [
            'width' => round($sourceWidth * $ratio),
            'height' => round($sourceHeight * $ratio)
        ];
    }

    /**
     * Calculate crop dimensions for a centered square crop
     *
     * @param int $sourceWidth Source width
     * @param int $sourceHeight Source height
     * @param int $targetSize Target size
     * @return array Crop dimensions
     */
    protected function calculateCropDimensions($sourceWidth, $sourceHeight, $targetSize)
    {
        if ($sourceWidth > $sourceHeight) {
            // Landscape image - crop horizontally
            $cropWidth = $sourceHeight;
            $cropHeight = $sourceHeight;
            $cropX = floor(($sourceWidth - $sourceHeight) / 2);
            $cropY = 0;
        } else {
            // Portrait or square image - crop vertically
            $cropWidth = $sourceWidth;
            $cropHeight = $sourceWidth;
            $cropX = 0;
            $cropY = floor(($sourceHeight - $sourceWidth) / 2);
        }

        return [
            'x' => $cropX,
            'y' => $cropY,
            'width' => $cropWidth,
            'height' => $cropHeight
        ];
    }

    /**
     * Get image information
     *
     * @param string $imagePath Path to the image
     * @return array|false Image information or false on failure
     */
    public function getImageInfo($imagePath)
    {
        if (!file_exists($imagePath)) {
            error_log("Image file not found: $imagePath");
            return false;
        }

        try {
            // Get image dimensions and type
            $imageSize = getimagesize($imagePath);
            if ($imageSize === false) {
                error_log("Failed to get image size for: $imagePath");
                return false;
            }

            list($width, $height, $type) = $imageSize;

            // Get file extension
            $extension = strtolower(pathinfo($imagePath, PATHINFO_EXTENSION));

            return [
                'width' => $width,
                'height' => $height,
                'type' => $type,
                'extension' => $extension,
                'size' => filesize($imagePath),
                'mime' => $imageSize['mime'] ?? null
            ];
        } catch (Exception $e) {
            error_log("Failed to get image information: " . $e->getMessage() . " for " . $imagePath);
            return false;
        }
    }

    /**
     * Check if a file is a valid image
     *
     * @param string $imagePath Path to the image
     * @return bool Whether the file is a valid image
     */
    public function isValidImage($imagePath)
    {
        if (!file_exists($imagePath)) {
            return false;
        }

        $imageInfo = @getimagesize($imagePath);
        return $imageInfo !== false;
    }

    /**
     * Load an image based on its extension
     *
     * @param string $imagePath Path to the image
     * @param string $extension File extension
     * @return resource|false Image resource or false on failure
     */
    protected function loadImage($imagePath, $extension)
    {
        try {
            switch ($extension) {
                case 'jpg':
                case 'jpeg':
                    return imagecreatefromjpeg($imagePath);
                case 'png':
                    return imagecreatefrompng($imagePath);
                case 'gif':
                    return imagecreatefromgif($imagePath);
                case 'webp':
                    if (function_exists('imagecreatefromwebp')) {
                        return imagecreatefromwebp($imagePath);
                    }
                    break;
            }
        } catch (Exception $e) {
            error_log("Error loading image: " . $e->getMessage() . " for " . $imagePath);
        }

        error_log("Unsupported image format: $extension for $imagePath");
        return false;
    }

    /**
     * Save an image based on its extension
     *
     * @param resource $image Image resource
     * @param string $imagePath Path to save the image
     * @param string $extension File extension
     * @return bool Whether the save was successful
     */
    protected function saveImage($image, $imagePath, $extension)
    {
        // Ensure the destination directory exists
        $dir = dirname($imagePath);
        if (!is_dir($dir)) {
            if (!mkdir($dir, 0755, true)) {
                error_log("Failed to create directory: $dir");
                return false;
            }
        }

        try {
            switch ($extension) {
                case 'jpg':
                case 'jpeg':
                    return imagejpeg($image, $imagePath, $this->jpegQuality);
                case 'png':
                    return imagepng($image, $imagePath, $this->pngCompression);
                case 'gif':
                    return imagegif($image, $imagePath);
                case 'webp':
                    if (function_exists('imagewebp')) {
                        return imagewebp($image, $imagePath, $this->webpQuality);
                    }
                    break;
            }
        } catch (Exception $e) {
            error_log("Error saving image: " . $e->getMessage() . " for " . $imagePath);
            return false;
        }

        error_log("Unsupported image format for saving: $extension for $imagePath");
        return false;
    }

    /**
     * Clean up temporary files
     *
     * @param array $paths Paths to clean up
     * @return void
     */
    public function cleanupTempFiles($paths)
    {
        foreach ($paths as $path) {
            if (file_exists($path) && is_file($path)) {
                if (!@unlink($path)) {
                    error_log("Failed to clean up temporary file: $path");
                }
            }
        }
    }
    
    /**
     * Convert an image to WebP format
     *
     * @param string $sourcePath Source image path
     * @param string $destPath Destination path (without extension)
     * @param int $quality WebP quality (0-100)
     * @return string|false Path to the WebP image or false on failure
     */
    public function convertToWebP($sourcePath, $destPath = null, $quality = null)
    {
        // Check if WebP conversion is supported
        if (!function_exists('imagewebp')) {
            error_log("WebP conversion not supported by this PHP installation");
            return false;
        }
        
        // Use default quality if not specified
        if ($quality === null) {
            $quality = $this->webpQuality;
        }
        
        // Get image information
        $imageInfo = $this->getImageInfo($sourcePath);
        if (!$imageInfo) {
            return false;
        }
        
        // Load the source image
        $sourceImage = $this->loadImage($sourcePath, $imageInfo['extension']);
        if (!$sourceImage) {
            return false;
        }
        
        // If no destination path is provided, create one based on the source path
        if ($destPath === null) {
            $destPath = pathinfo($sourcePath, PATHINFO_DIRNAME) . '/' . 
                        pathinfo($sourcePath, PATHINFO_FILENAME);
        }
        
        // Add WebP extension
        $webpPath = $destPath . '.webp';
        
        // Ensure the destination directory exists
        $dir = dirname($webpPath);
        if (!is_dir($dir)) {
            if (!mkdir($dir, 0755, true)) {
                error_log("Failed to create directory for WebP conversion: $dir");
                imagedestroy($sourceImage);
                return false;
            }
        }
        
        // Convert and save as WebP
        $result = imagewebp($sourceImage, $webpPath, $quality);
        
        // Free memory
        imagedestroy($sourceImage);
        
        if (!$result) {
            error_log("Failed to convert image to WebP: $sourcePath to $webpPath");
            return false;
        }
        
        return $webpPath;
    }
}