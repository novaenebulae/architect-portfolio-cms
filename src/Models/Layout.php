<?php
namespace Models;

use Core\Model;
use Exception;

/**
 * Layout Model
 * 
 * Handles the organization and arrangement of items on the home page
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
        'itemid',
        'created_at'
    ];
    
    /**
     * Validation rules
     *
     * @var array
     */
    protected $rules = [
        'itemtype' => 'required',
        'itemid' => 'required|integer'
    ];
    
    /**
     * Get the home page layout
     *
     * @return array Layout items
     */
    public function getHomeLayout()
    {
        return $this->findBy('parentitemid', 0, 'sortorder ASC');
    }
    
    /**
     * Get layout items with their associated content
     *
     * @param int $parentItemId Parent item ID (0 for home page)
     * @return array Layout items with content
     */
    public function getLayoutWithContent($parentItemId = 0)
    {
        $sql = "SELECT l.*, i.* 
                FROM {$this->table} l
                JOIN item i ON l.itemid = i.id
                WHERE l.parentitemid = ?
                ORDER BY l.sortorder ASC";
        
        return $this->db->fetchAll($sql, [$parentItemId]);
    }
    
    /**
     * Add an item to the layout
     *
     * @param int $itemId Item ID
     * @param string $itemType Item type
     * @param int $parentItemId Parent item ID (0 for home page)
     * @param int|null $sortOrder Sort order (null for last position)
     * @return int|false Layout item ID or false on failure
     */
    public function addToLayout($itemId, $itemType, $parentItemId = 0, $sortOrder = null)
    {
        // If sort order is not specified, place at the end
        if ($sortOrder === null) {
            $maxOrder = $this->getMaxSortOrder($parentItemId);
            $sortOrder = $maxOrder + 1;
        }
        
        return $this->create([
            'parentitemid' => $parentItemId,
            'sortorder' => $sortOrder,
            'itemtype' => $itemType,
            'itemid' => $itemId
        ]);
    }
    
    /**
     * Remove an item from the layout
     *
     * @param int $layoutId Layout item ID
     * @return int|false Number of affected rows or false on failure
     */
    public function removeFromLayout($layoutId)
    {
        return $this->delete($layoutId);
    }
    
    /**
     * Update the sort order of a layout item
     *
     * @param int $layoutId Layout item ID
     * @param int $sortOrder New sort order
     * @return int|false Number of affected rows or false on failure
     */
    public function updateSortOrder($layoutId, $sortOrder)
    {
        return $this->update($layoutId, [
            'sortorder' => $sortOrder
        ]);
    }
    
    /**
     * Reorder all items in a parent
     *
     * @param int $parentItemId Parent item ID
     * @param array $itemOrder Array of layout IDs in the desired order
     * @return bool Whether the reordering was successful
     */
    public function reorderItems($parentItemId, array $itemOrder)
    {
        $this->db->beginTransaction();
        
        try {
            foreach ($itemOrder as $index => $layoutId) {
                $this->update($layoutId, [
                    'sortorder' => $index + 1
                ]);
            }
            
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollback();
            return false;
        }
    }
    
    /**
     * Get the maximum sort order for a parent
     *
     * @param int $parentItemId Parent item ID
     * @return int Maximum sort order
     */
    public function getMaxSortOrder($parentItemId)
    {
        $sql = "SELECT MAX(sortorder) FROM {$this->table} WHERE parentitemid = ?";
        $maxOrder = $this->db->fetchColumn($sql, [$parentItemId]);
        
        return $maxOrder ? (int) $maxOrder : 0;
    }
    
    /**
     * Get layout items for a specific item
     *
     * @param int $itemId Item ID
     * @return array Layout items
     */
    public function getLayoutForItem($itemId)
    {
        return $this->findBy('itemid', $itemId);
    }
    
    /**
     * Check if an item is in the layout
     *
     * @param int $itemId Item ID
     * @param int $parentItemId Parent item ID (0 for home page)
     * @return bool Whether the item is in the layout
     */
    public function isItemInLayout($itemId, $parentItemId = 0)
    {
        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE itemid = ? AND parentitemid = ?";
        $count = $this->db->fetchColumn($sql, [$itemId, $parentItemId]);
        
        return $count > 0;
    }
    
    /**
     * Get the complete hierarchy of layout items
     *
     * @param int $parentItemId Parent item ID (0 for home page)
     * @return array Hierarchical layout structure
     */
    public function getHierarchy($parentItemId = 0)
    {
        // Get all items at this level
        $items = $this->findBy('parentitemid', $parentItemId, 'sortorder ASC');
        
        // If no items, return empty array
        if (empty($items)) {
            return [];
        }
        
        // Process each item to add content and children
        $itemModel = new Item();
        
        foreach ($items as &$item) {
            // Add content if it's a project
            if ($item['itemtype'] === 'project' && $item['itemid']) {
                $project = $itemModel->getProject($item['itemid']);
                if ($project) {
                    $project = $itemModel->parseMetadata($project);
                    $item['content'] = $project;
                }
            }
            
            // Add children recursively
            $children = $this->getHierarchy($item['id']);
            if (!empty($children)) {
                $item['children'] = $children;
            }
        }
        
        return $items;
    }
    
    /**
     * Get children of a layout item
     *
     * @param int $parentId Parent layout item ID
     * @return array Children layout items
     */
    public function getChildrenOf($parentId)
    {
        return $this->findBy('parentitemid', $parentId, 'sortorder ASC');
    }
    
    /**
     * Move a layout item to a new parent
     *
     * @param int $itemId Layout item ID
     * @param int $newParentId New parent layout item ID
     * @param int|null $position Position in the new parent (null for last)
     * @return bool Whether the move was successful
     */
    public function moveItem($itemId, $newParentId, $position = null)
    {
        // Get the item
        $item = $this->find($itemId);
        
        if (!$item) {
            return false;
        }
        
        // Check if the new parent exists (unless it's the root)
        if ($newParentId > 0) {
            $parent = $this->find($newParentId);
            
            if (!$parent) {
                return false;
            }
            
            // Check for circular dependency
            if ($this->isDescendantOf($newParentId, $itemId)) {
                return false;
            }
        }
        
        // If position is not specified, place at the end
        if ($position === null) {
            $maxOrder = $this->getMaxSortOrder($newParentId);
            $position = $maxOrder + 1;
        }
        
        // Update the item
        return $this->update($itemId, [
            'parentitemid' => $newParentId,
            'sortorder' => $position
        ]);
    }
    
    /**
     * Check if an item is a descendant of another item
     *
     * @param int $itemId Item ID
     * @param int $potentialAncestorId Potential ancestor ID
     * @return bool Whether the item is a descendant of the potential ancestor
     */
    public function isDescendantOf($itemId, $potentialAncestorId)
    {
        // If they're the same, it's not a descendant
        if ($itemId == $potentialAncestorId) {
            return false;
        }
        
        // Get the item
        $item = $this->find($itemId);
        
        if (!$item) {
            return false;
        }
        
        // If the item is at the root level, it's not a descendant
        if ($item['parentitemid'] == 0) {
            return false;
        }
        
        // If the item's parent is the potential ancestor, it's a descendant
        if ($item['parentitemid'] == $potentialAncestorId) {
            return true;
        }
        
        // Check if the item's parent is a descendant of the potential ancestor
        return $this->isDescendantOf($item['parentitemid'], $potentialAncestorId);
    }
    
    /**
     * Validate the hierarchy to ensure there are no circular dependencies
     *
     * @return array Validation result with 'valid' and 'errors' keys
     */
    public function validateHierarchy()
    {
        $errors = [];
        
        // Get all layout items
        $items = $this->findAll();
        
        // Check each item
        foreach ($items as $item) {
            // Skip root items
            if ($item['parentitemid'] == 0) {
                continue;
            }
            
            // Check if parent exists
            $parent = $this->find($item['parentitemid']);
            
            if (!$parent) {
                $errors[] = "Item {$item['id']} has non-existent parent {$item['parentitemid']}";
                continue;
            }
            
            // Check for circular dependency
            if ($this->isDescendantOf($item['parentitemid'], $item['id'])) {
                $errors[] = "Circular dependency detected: item {$item['id']} is an ancestor of its parent {$item['parentitemid']}";
            }
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }
    
    /**
     * Clean up orphaned layout items
     *
     * @return int Number of orphaned items removed
     */
    public function cleanOrphans()
    {
        $count = 0;
        
        // Get all layout items
        $items = $this->findAll();
        
        // Check each item
        foreach ($items as $item) {
            // Skip root items
            if ($item['parentitemid'] == 0) {
                continue;
            }
            
            // Check if parent exists
            $parent = $this->find($item['parentitemid']);
            
            if (!$parent) {
                // Parent doesn't exist, move to root
                $this->update($item['id'], [
                    'parentitemid' => 0
                ]);
                $count++;
            }
        }
        
        return $count;
    }
    
    /**
     * Recalculate sort order for all items
     *
     * @return bool Whether the recalculation was successful
     */
    public function recalculateOrder()
    {
        $this->db->beginTransaction();
        
        try {
            // Get all parent IDs
            $sql = "SELECT DISTINCT parentitemid FROM {$this->table}";
            $parentIds = $this->db->fetchColumn($sql, [], true);
            
            // For each parent, reorder its children
            foreach ($parentIds as $parentId) {
                $children = $this->findBy('parentitemid', $parentId, 'sortorder ASC');
                
                foreach ($children as $index => $child) {
                    $this->update($child['id'], [
                        'sortorder' => $index + 1
                    ]);
                }
            }
            
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollback();
            return false;
        }
    }
}