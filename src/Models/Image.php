<?php
namespace Models;

use Core\Model;
use Exception;

/**
 * Image Model
 *
 * Gère uniquement les opérations de base de données pour les images
 * Les fonctionnalités d'upload et de traitement d'images sont déléguées aux classes spécialisées
 */
class Image extends Model
{
    /**
     * Table name
     *
     * @var string
     */
    protected $table = 'image';

    /**
     * Constructor
     *
     * @param \Core\Database $db Database instance
     */
    public function __construct(\Core\Database $db = null)
    {
        parent::__construct($db);
    }

    /**
     * Save image record to database
     *
     * @param int $projectId Project ID
     * @param string $filename Filename
     * @param string $originalName Original filename
     * @param int $sortOrder Sort order (optional)
     * @param bool $isFeatured Whether this is the featured image (optional)
     * @return int|false The ID of the new record or false on failure
     */
    public function saveImageRecord($projectId, $filename, $originalName, $sortOrder = null, $isFeatured = false)
    {
        try {
            // Get next sort order if not provided
            if ($sortOrder === null) {
                $sortOrder = $this->getNextSortOrder($projectId);
            }

            // If this is set as featured, un-feature any existing featured images
            if ($isFeatured) {
                $this->unfeatureAllImages($projectId);
            }

            $data = [
                'project_id' => $projectId,
                'filename' => $filename,
                'original_name' => $originalName,
                'sort_order' => $sortOrder,
                'is_featured' => $isFeatured ? 1 : 0,
                'created_at' => date('Y-m-d H:i:s')
            ];

            // CORRECTION : Utiliser directement le retour de insert()
            $insertId = $this->db->insert($this->table, $data);

            if (!$insertId) {
                error_log("Failed to insert image record: " . print_r($data, true));
                return false;
            }

            error_log("Image record inserted successfully with ID: " . $insertId);
            return $insertId;

        } catch (\PDOException $e) {
            error_log("Failed to save image record: " . $e->getMessage());
            error_log("Data: " . print_r($data ?? [], true));
            return false;
        }
    }

    /**
     * Get the next available sort order for a project
     *
     * @param int $projectId Project ID
     * @return int Next sort order
     */
    protected function getNextSortOrder($projectId)
    {
        try {
            $sql = "SELECT MAX(sort_order) as max_order FROM {$this->table} WHERE project_id = ?";
            $result = $this->db->fetch($sql, [$projectId]);

            return ($result && $result['max_order'] !== null) ? $result['max_order'] + 1 : 0;
        } catch (\PDOException $e) {
            error_log("Failed to get next sort order: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Un-feature all images for a project
     *
     * @param int $projectId Project ID
     * @return bool Whether the operation was successful
     */
    protected function unfeatureAllImages($projectId)
    {
        try {
            $sql = "UPDATE {$this->table} SET is_featured = 0 WHERE project_id = ?";
            return $this->db->execute($sql, [$projectId]) >= 0;
        } catch (\PDOException $e) {
            error_log("Failed to un-feature all images: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all images for a project
     *
     * @param int $projectId Project ID
     * @return array|false Array of image records or false on failure
     */
    public function getProjectImages($projectId)
    {
        try {
            $sql = "SELECT * FROM {$this->table} WHERE project_id = ? ORDER BY sort_order ASC";
            return $this->db->fetchAll($sql, [$projectId]);
        } catch (\PDOException $e) {
            error_log("Failed to get project images: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get the featured image for a project
     *
     * @param int $projectId Project ID
     * @return array|false Featured image record or false if none exists
     */
    public function getFeaturedImage($projectId)
    {
        try {
            $sql = "SELECT * FROM {$this->table} WHERE project_id = ? AND is_featured = 1 LIMIT 1";
            return $this->db->fetch($sql, [$projectId]);
        } catch (\PDOException $e) {
            error_log("Failed to get featured image: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Set an image as the featured image for a project
     *
     * @param int $projectId Project ID
     * @param int $imageId Image ID
     * @return bool Whether the operation was successful
     */
    public function setFeaturedImage($projectId, $imageId)
    {
        try {
            // Start a transaction
            $this->db->beginTransaction();

            // Un-feature all images for the project
            $this->unfeatureAllImages($projectId);

            // Set the specified image as featured
            $sql = "UPDATE {$this->table} SET is_featured = 1 WHERE id = ? AND project_id = ?";
            $result = $this->db->execute($sql, [$imageId, $projectId]) > 0;

            // Commit the transaction
            $this->db->commit();

            return $result;
        } catch (\Exception $e) {
            // Rollback the transaction on error
            if ($this->db->getPdo()->inTransaction()) {
                $this->db->rollback();
            }
            error_log("Failed to set featured image: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Update the order of images for a project
     *
     * @param int $projectId Project ID
     * @param array $imageIds Ordered array of image IDs
     * @return bool Whether the operation was successful
     */
    public function updateImageOrder($projectId, $imageIds)
    {
        try {
            // Start a transaction
            $this->db->beginTransaction();

            // Update the sort order for each image
            $sql = "UPDATE {$this->table} SET sort_order = ? WHERE id = ? AND project_id = ?";

            foreach ($imageIds as $index => $imageId) {
                $this->db->execute($sql, [$index, $imageId, $projectId]);
            }

            // Commit the transaction
            $this->db->commit();

            return true;
        } catch (\Exception $e) {
            // Rollback the transaction on error
            if ($this->db->getPdo()->inTransaction()) {
                $this->db->rollback();
            }
            error_log("Failed to update image order: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Delete an image record from the database
     *
     * @param int $imageId Image ID
     * @return bool Whether the operation was successful
     */
    public function deleteImageRecord($imageId)
    {
        try {
            // Get the image record first to get the filename and project_id
            $sql = "SELECT * FROM {$this->table} WHERE id = ?";
            $image = $this->db->fetch($sql, [$imageId]);

            if (!$image) {
                return false;
            }

            // Delete the database record using Database.php method
            return $this->db->delete($this->table, 'id = ?', [$imageId]) > 0;
        } catch (\PDOException $e) {
            error_log("Failed to delete image record: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get the number of images for a project
     *
     * @param int $projectId Project ID
     * @return int Number of images
     */
    public function getImageCount($projectId)
    {
        try {
            $sql = "SELECT COUNT(*) FROM {$this->table} WHERE project_id = ?";
            $count = $this->db->fetchColumn($sql, [$projectId]);

            return (int)$count;
        } catch (\PDOException $e) {
            error_log("Failed to get image count: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Duplicate all images from one project to another
     *
     * @param int $sourceProjectId Source project ID
     * @param int $targetProjectId Target project ID
     * @return bool Whether the operation was successful
     */
    public function duplicateProjectImages($sourceProjectId, $targetProjectId)
    {
        try {
            // Get all images for the source project
            $images = $this->getProjectImages($sourceProjectId);

            if (!$images) {
                return true; // No images to duplicate
            }

            // Start a transaction
            $this->db->beginTransaction();

            foreach ($images as $image) {
                // Create a new image record (files should be handled by FileUpload service)
                $this->saveImageRecord(
                    $targetProjectId,
                    $image['filename'],
                    $image['original_name'],
                    $image['sort_order'],
                    $image['is_featured']
                );
            }

            // Commit the transaction
            $this->db->commit();

            return true;
        } catch (\Exception $e) {
            // Rollback the transaction on error
            if ($this->db->getPdo()->inTransaction()) {
                $this->db->rollback();
            }
            error_log("Failed to duplicate project images: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get image by ID
     *
     * @param int $imageId Image ID
     * @return array|false Image record or false if not found
     */
    public function getImageById($imageId)
    {
        try {
            $sql = "SELECT * FROM {$this->table} WHERE id = ?";
            return $this->db->fetch($sql, [$imageId]);
        } catch (\PDOException $e) {
            error_log("Failed to get image by ID: " . $e->getMessage());
            return false;
        }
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
        // Construct the path that matches the route pattern in routes.php
        $path = 'projects/';
        
        if ($subdir) {
            $path .= trim($subdir, '/') . '/';
        }
        
        $path .= $filename;
        
        // Use the route pattern that matches FileController::serveUploadedFile
        // Use relative URL instead of absolute URL to ensure proper routing
        return '/data/uploads/' . $path;
    }
    
    /**
     * Get image URL with WebP support
     *
     * @param string $filename Image filename
     * @param string $subdir Subdirectory
     * @return array URLs for both original and WebP versions
     */
    public function getImageUrlWithWebP($filename, $subdir = '')
    {
        $originalUrl = $this->getImageUrl($filename, $subdir);
        
        // Generate WebP URL by changing the extension
        $pathInfo = pathinfo($filename);
        $webpFilename = $pathInfo['filename'] . '.webp';
        $webpUrl = $this->getImageUrl($webpFilename, $subdir);
        
        return [
            'original' => $originalUrl,
            'webp' => $webpUrl
        ];
    }
    
    /**
     * Generate HTML for responsive image with WebP support
     *
     * @param string $filename Image filename
     * @param string $subdir Subdirectory
     * @param string $alt Alt text
     * @param string $class CSS class
     * @param array $attributes Additional HTML attributes
     * @return string HTML for picture element
     */
    public function getPictureHtml($filename, $subdir = '', $alt = '', $class = '', $attributes = [])
    {
        $urls = $this->getImageUrlWithWebP($filename, $subdir);
        
        // Build attributes string
        $attributesStr = '';
        foreach ($attributes as $key => $value) {
            $attributesStr .= ' ' . $key . '="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '"';
        }
        
        // Add class if provided
        $classAttr = $class ? ' class="' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '"' : '';
        
        // Build picture element
        $html = '<picture>';
        $html .= '<source srcset="' . htmlspecialchars($urls['webp'], ENT_QUOTES, 'UTF-8') . '" type="image/webp">';
        $html .= '<img src="' . htmlspecialchars($urls['original'], ENT_QUOTES, 'UTF-8') . '" alt="' . htmlspecialchars($alt, ENT_QUOTES, 'UTF-8') . '"' . $classAttr . $attributesStr . '>';
        $html .= '</picture>';
        
        return $html;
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
        $info = pathinfo($filename);
        $basename = $info['filename'];
        $extension = $info['extension'];

        $thumbFilename = $basename . '_' . $size . '.' . $extension;

        // Use relative URL instead of absolute URL to ensure proper routing
        return '/data/uploads/thumbs/' . $thumbFilename;
    }
}