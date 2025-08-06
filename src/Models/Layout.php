<?php
namespace Models;

use Core\Model;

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
        } catch (\Exception $e) {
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
}