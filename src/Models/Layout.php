<?php
namespace Models;

use Core\Model;

/**
 * Layout Model
 * 
 * Manages layout entries for pages (home and project pages)
 */
class Layout extends Model
{
    /**
     * Table name
     *
     * @var string
     */
    protected $table = 'layout';
    
    /**
     * Fillable fields
     *
     * @var array
     */
    protected $fillable = [
        'parentitemid',
        'sortorder',
        'itemtype',
        'itemid'
    ];
    
    /**
     * Validation rules
     *
     * @var array
     */
    protected $rules = [
        'itemtype' => 'required',
        'sortorder' => 'integer'
    ];
    
    /**
     * Valid item types for layout
     *
     * @var array
     */
    protected $validItemTypes = [
        'project',
        'text',
        'image'
    ];
    
    /**
     * Get layout entries for a specific page
     *
     * @param int $parentId Parent item ID (0 for homepage, project ID for project pages)
     * @return array Layout entries ordered by sortorder
     */
    public function getForPage($parentId)
    {
        $sql = "SELECT l.*, 
                       CASE 
                           WHEN l.itemtype = 'image' THEN img.original_name
                           ELSE i.title
                       END as title,
                       i.content, i.subtitle, i.header, i.footer, i.coverimagepath, i.metadata,
                       img.filename, img.project_id, img.is_featured, img.sort_order as image_sort_order
                FROM {$this->table} l
                LEFT JOIN item i ON l.itemtype IN ('project', 'text') AND l.itemid = i.id
                LEFT JOIN image img ON l.itemtype = 'image' AND l.itemid = img.id
                WHERE l.parentitemid = ?
                ORDER BY l.sortorder ";
                
        $layoutItems = $this->db->fetchAll($sql, [$parentId]);
        
        // Process each layout item
        foreach ($layoutItems as &$item) {
            if ($item['itemtype'] === 'image' && $item['filename']) {
                // For individual image tiles, add image URLs
                $item['image_urls'] = [
                    'original' => '/data/uploads/projects/' . $item['project_id'] . '/original/' . $item['filename'],
                    'medium' => '/data/uploads/projects/' . $item['project_id'] . '/medium/' . $item['filename'],
                    'thumb' => '/data/uploads/projects/' . $item['project_id'] . '/thumb/' . $item['filename']
                ];
            } elseif ($item['itemtype'] === 'project' && $item['itemid']) {
                // For homepage (parentId = 0), only fetch featured image for project tiles
                // For project pages (parentId > 0), this shouldn't happen as projects are not added to project layouts
                if ($parentId === 0) {
                    // Homepage: only show featured image
                    $imagesSql = "SELECT * FROM image WHERE project_id = ? AND is_featured = 1 LIMIT 1";
                    $featuredImages = $this->db->fetchAll($imagesSql, [$item['itemid']]);
                    
                    if (!empty($featuredImages)) {
                        $item['featured_image'] = $featuredImages[0];
                        $item['featured_image']['urls'] = [
                            'original' => '/data/uploads/projects/' . $item['itemid'] . '/original/' . $featuredImages[0]['filename'],
                            'medium' => '/data/uploads/projects/' . $item['itemid'] . '/medium/' . $featuredImages[0]['filename'],
                            'thumb' => '/data/uploads/projects/' . $item['itemid'] . '/thumb/' . $featuredImages[0]['filename']
                        ];
                    }
                } else {
                    // Project page: fetch multiple images (legacy behavior, shouldn't be used anymore)
                    $imagesSql = "SELECT * FROM image WHERE project_id = ? ORDER BY sort_order ASC LIMIT 5";
                    $item['images'] = $this->db->fetchAll($imagesSql, [$item['itemid']]);
                    
                    // Add image URLs for each image
                    foreach ($item['images'] as &$image) {
                        $image['urls'] = [
                            'original' => '/data/uploads/projects/' . $item['itemid'] . '/original/' . $image['filename'],
                            'medium' => '/data/uploads/projects/' . $item['itemid'] . '/medium/' . $image['filename'],
                            'thumb' => '/data/uploads/projects/' . $item['itemid'] . '/thumb/' . $image['filename']
                        ];
                    }
                }
            }
        }
        
        return $layoutItems;
    }
    
    /**
     * Add a new layout entry
     *
     * @param int $parentId Parent item ID
     * @param string $itemType Item type ('project' or 'text')
     * @param int $itemId Item ID
     * @return int|false Layout ID or false on failure
     */
    public function add($parentId, $itemType, $itemId)
    {
        // Get the next sort order
        $maxOrder = $this->getMaxSortOrder($parentId);
        $sortOrder = $maxOrder + 1;
        
        $data = [
            'parentitemid' => $parentId,
            'itemtype' => $itemType,
            'itemid' => $itemId,
            'sortorder' => $sortOrder
        ];
        
        return $this->create($data);
    }
    
    /**
     * Reorder layout entries
     *
     * @param int $parentId Parent item ID
     * @param array $orderedIds Array of layout IDs in new order
     * @return bool Success status
     */
    public function reorder($parentId, $orderedIds)
    {
        try {
            $sortOrder = 1;
            foreach ($orderedIds as $layoutId) {
                $sql = "UPDATE {$this->table} 
                        SET sortorder = ? 
                        WHERE id = ? AND parentitemid = ?";
                        
                $result = $this->db->execute($sql, [$sortOrder, $layoutId, $parentId]);
                
                if (!$result) {
                    return false;
                }
                
                $sortOrder++;
            }
            
            return true;
            
        } catch (\Exception $e) {
            error_log("Layout reorder error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete a layout entry
     *
     * @param int $layoutId Layout entry ID
     * @return int|false Number of affected rows or false on failure
     */
    public function deleteLayoutEntry($layoutId)
    {
        return $this->delete($layoutId);
    }
    
    /**
     * Get maximum sort order for a parent
     *
     * @param int $parentId Parent item ID
     * @return int Maximum sort order
     */
    private function getMaxSortOrder($parentId)
    {
        $sql = "SELECT MAX(sortorder) as max_order FROM {$this->table} WHERE parentitemid = ?";
        $result = $this->db->fetch($sql, [$parentId]);
        
        return $result['max_order'] ?? 0;
    }
    
    /**
     * Update sort order for a specific layout entry
     *
     * @param int $layoutId Layout entry ID
     * @param int $sortOrder New sort order
     * @return int|false Number of affected rows or false on failure
     */
    public function updateSortOrder($layoutId, $sortOrder)
    {
        return $this->update($layoutId, ['sortorder' => $sortOrder]);
    }
    
    /**
     * Get layout entries by parent and item type
     *
     * @param int $parentId Parent item ID
     * @param string $itemType Item type
     * @return array Layout entries
     */
    public function getByParentAndType($parentId, $itemType)
    {
        $sql = "SELECT * FROM {$this->table} 
                WHERE parentitemid = ? AND itemtype = ?
                ORDER BY sortorder ";
                
        return $this->db->fetchAll($sql, [$parentId, $itemType]);
    }
    
    /**
     * Check if an item is already in layout
     *
     * @param int $parentId Parent item ID
     * @param int $itemId Item ID
     * @param string $itemType Item type
     * @return bool True if item exists in layout
     */
    public function itemExistsInLayout($parentId, $itemId, $itemType)
    {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} 
                WHERE parentitemid = ? AND itemid = ? AND itemtype = ?";
                
        $result = $this->db->fetch($sql, [$parentId, $itemId, $itemType]);
        
        return ($result['count'] ?? 0) > 0;
    }
    
    /**
     * Get layout entries for a specific item
     *
     * @param int $itemId Item ID
     * @return array Layout entries containing this item
     */
    public function getLayoutForItem($itemId)
    {
        $sql = "SELECT * FROM {$this->table} 
                WHERE itemid = ?
                ORDER BY sortorder ASC";
                
        return $this->db->fetchAll($sql, [$itemId]);
    }
    
    /**
     * Add all images from a project as individual tiles to the layout
     *
     * @param int $parentId Parent item ID
     * @param int $projectId Project ID whose images to add
     * @return array Array of created layout IDs
     */
    public function addProjectImagesAsTiles($parentId, $projectId)
    {
        // Get all images for the project
        $imagesSql = "SELECT * FROM image WHERE project_id = ? ORDER BY sort_order ASC";
        $images = $this->db->fetchAll($imagesSql, [$projectId]);
        
        $layoutIds = [];
        foreach ($images as $image) {
            $layoutId = $this->add($parentId, 'image', $image['id']);
            if ($layoutId) {
                $layoutIds[] = $layoutId;
            }
        }
        
        return $layoutIds;
    }
    
    /**
     * Remove all image tiles for a specific project from layout
     *
     * @param int $parentId Parent item ID
     * @param int $projectId Project ID
     * @return bool Success status
     */
    public function removeProjectImageTiles($parentId, $projectId)
    {
        try {
            // Find all image tiles for this project in the layout
            $sql = "SELECT l.id FROM {$this->table} l
                    LEFT JOIN image img ON l.itemtype = 'image' AND l.itemid = img.id
                    WHERE l.parentitemid = ? AND l.itemtype = 'image' AND img.project_id = ?";
            
            $layoutItems = $this->db->fetchAll($sql, [$parentId, $projectId]);
            
            foreach ($layoutItems as $layoutItem) {
                $this->deleteLayoutEntry($layoutItem['id']);
            }
            
            return true;
            
        } catch (\Exception $e) {
            error_log("Remove project image tiles error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Remove layout entries for a specific image
     *
     * @param int $imageId Image ID
     * @return bool Success status
     */
    public function removeImageTiles($imageId)
    {
        try {
            // Find all layout entries for this specific image
            $sql = "SELECT id FROM {$this->table} 
                    WHERE itemtype = 'image' AND itemid = ?";
            
            $layoutItems = $this->db->fetchAll($sql, [$imageId]);
            
            foreach ($layoutItems as $layoutItem) {
                $this->deleteLayoutEntry($layoutItem['id']);
            }
            
            return true;
            
        } catch (\Exception $e) {
            error_log("Remove image tiles error: " . $e->getMessage());
            return false;
        }
    }
}