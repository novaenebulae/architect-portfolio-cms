<?php
namespace Core;

use Core\Logger;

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
            Logger::error("GD extension is not available. Image processing will not work.");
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
        Logger::info("Starting image processing for: $imagePath");

        // Check if the original image exists
        if (!file_exists($imagePath)) {
            Logger::error("Original image not found: $imagePath", ['path' => $imagePath]);
            return false;
        }

        // Get image information
        $imageInfo = $this->getImageInfo($imagePath);
        if (!$imageInfo) {
            Logger::error("Failed to get image information: $imagePath", ['path' => $imagePath]);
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
                Logger::debug("Generated medium image: $mediumPath", ['path' => $mediumPath]);
                
                // Generate WebP version of medium size if enabled
                if ($convertToWebP) {
                    $mediumWebpPath = $this->convertToWebP($mediumPath);
                    if ($mediumWebpPath) {
                        $result['medium_webp'] = $mediumWebpPath;
                        Logger::debug("Generated medium WebP image: $mediumWebpPath", ['path' => $mediumWebpPath]);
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
                Logger::debug("Generated thumbnail: $thumbPath", ['path' => $thumbPath]);
                
                // Generate WebP version of thumbnail if enabled
                if ($convertToWebP) {
                    $thumbWebpPath = $this->convertToWebP($thumbPath);
                    if ($thumbWebpPath) {
                        $result['thumb_webp'] = $thumbWebpPath;
                        Logger::debug("Generated thumbnail WebP image: $thumbWebpPath", ['path' => $thumbWebpPath]);
                    }
                }
            }
        }
        
        // Generate WebP version of original image if enabled
        if ($convertToWebP) {
            $originalWebpPath = $this->convertToWebP($imagePath);
            if ($originalWebpPath) {
                $result['webp'] = $originalWebpPath;
                Logger::debug("Generated original WebP image: $originalWebpPath", ['path' => $originalWebpPath]);
            }
        }

        Logger::info("Image processing completed for: $imagePath", ['path' => $imagePath]);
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
            Logger::error("GD extension is not available. Image resizing will not work.");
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
            Logger::error("Failed to load source image: $sourcePath", ['path' => $sourcePath]);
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
            Logger::error("GD extension is not available. Thumbnail creation will not work.");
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
            Logger::error("Failed to load source image: $sourcePath", ['path' => $sourcePath]);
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
            Logger::error("Image file not found: $imagePath", ['path' => $imagePath]);
            return false;
        }

        try {
            // Get image dimensions and type
            $imageSize = getimagesize($imagePath);
            if ($imageSize === false) {
                Logger::error("Failed to get image size for: $imagePath", ['path' => $imagePath]);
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
        } catch (\Exception $e) {
            Logger::error("Failed to get image information: " . $e->getMessage(), [
                'path' => $imagePath,
                'error' => $e->getMessage()
            ]);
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
        } catch (\Exception $e) {
            Logger::error("Error loading image: " . $e->getMessage(), [
                'path' => $imagePath,
                'extension' => $extension,
                'error' => $e->getMessage()
            ]);
        }

        Logger::error("Unsupported image format: $extension", [
            'path' => $imagePath,
            'extension' => $extension
        ]);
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
                Logger::error("Failed to create directory: $dir", ['directory' => $dir]);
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
        } catch (\Exception $e) {
            Logger::error("Error saving image: " . $e->getMessage(), [
                'path' => $imagePath,
                'extension' => $extension,
                'error' => $e->getMessage()
            ]);
            return false;
        }

        Logger::error("Unsupported image format for saving: $extension", [
            'path' => $imagePath,
            'extension' => $extension
        ]);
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
                if (@unlink($path)) {
                    Logger::debug("Cleaned up temporary file: $path", ['path' => $path]);
                } else {
                    Logger::warning("Failed to clean up temporary file: $path", ['path' => $path]);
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
            Logger::error("WebP conversion not supported by this PHP installation");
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
                Logger::error("Failed to create directory for WebP conversion", ['directory' => $dir]);
                imagedestroy($sourceImage);
                return false;
            }
        }
        
        // Convert and save as WebP
        $result = imagewebp($sourceImage, $webpPath, $quality);
        
        // Free memory
        imagedestroy($sourceImage);
        
        if (!$result) {
            Logger::error("Failed to convert image to WebP", [
                'source' => $sourcePath,
                'destination' => $webpPath
            ]);
            return false;
        }
        
        Logger::info("Image converted to WebP successfully", [
            'source' => $sourcePath,
            'destination' => $webpPath,
            'quality' => $quality
        ]);
        
        return $webpPath;
    }
}