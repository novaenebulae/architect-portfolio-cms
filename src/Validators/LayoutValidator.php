<?php
namespace Validators;

use Models\Item;
use Models\Layout;

/**
 * Layout Validator
 * 
 * Validates layout data for creation, updates, and reordering
 */
class LayoutValidator
{
    /**
     * Valid layout item types
     *
     * @var array
     */
    protected $validItemTypes = [
        'project',
        'separator',
        'text',
        'spacer'
    ];
    
    /**
     * Layout model
     *
     * @var Layout
     */
    protected $layoutModel;
    
    /**
     * Item model
     *
     * @var Item
     */
    protected $itemModel;
    
    /**
     * Constructor
     */
    public function __construct()
    {
        $this->layoutModel = new Layout();
        $this->itemModel = new Item();
    }
    
    /**
     * Validate layout data for creation
     *
     * @param array $data Layout data
     * @return array Validation result with 'valid' and 'errors' keys
     */
    public function validateCreate($data)
    {
        $errors = [];
        
        // Validate item type
        if (!isset($data['itemtype']) || empty($data['itemtype'])) {
            $errors['itemtype'] = 'Item type is required';
        } elseif (!in_array($data['itemtype'], $this->validItemTypes)) {
            $errors['itemtype'] = 'Invalid item type. Allowed types: ' . implode(', ', $this->validItemTypes);
        }
        
        // Validate parent item ID
        if (isset($data['parentitemid']) && $data['parentitemid'] > 0) {
            $parent = $this->layoutModel->find($data['parentitemid']);
            
            if (!$parent) {
                $errors['parentitemid'] = 'Parent item does not exist';
            }
        }
        
        // Validate item ID if it's a project
        if (isset($data['itemtype']) && $data['itemtype'] === 'project') {
            if (!isset($data['itemid']) || empty($data['itemid'])) {
                $errors['itemid'] = 'Item ID is required for project type';
            } else {
                $project = $this->itemModel->getProject($data['itemid']);
                
                if (!$project) {
                    $errors['itemid'] = 'Project does not exist';
                }
            }
        }
        
        // Validate sort order
        if (isset($data['sortorder']) && !is_numeric($data['sortorder'])) {
            $errors['sortorder'] = 'Sort order must be a number';
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }
    
    /**
     * Validate layout data for update
     *
     * @param array $data Layout data
     * @param int $layoutId Layout ID
     * @return array Validation result with 'valid' and 'errors' keys
     */
    public function validateUpdate($data, $layoutId)
    {
        $errors = [];
        
        // Check if layout item exists
        $layoutItem = $this->layoutModel->find($layoutId);
        
        if (!$layoutItem) {
            $errors['id'] = 'Layout item not found';
            return [
                'valid' => false,
                'errors' => $errors
            ];
        }
        
        // Validate item type if present
        if (isset($data['itemtype'])) {
            if (empty($data['itemtype'])) {
                $errors['itemtype'] = 'Item type cannot be empty';
            } elseif (!in_array($data['itemtype'], $this->validItemTypes)) {
                $errors['itemtype'] = 'Invalid item type. Allowed types: ' . implode(', ', $this->validItemTypes);
            }
        }
        
        // Validate parent item ID if present
        if (isset($data['parentitemid'])) {
            // Can't set parent to self
            if ($data['parentitemid'] == $layoutId) {
                $errors['parentitemid'] = 'Item cannot be its own parent';
            } 
            // If not root, check if parent exists
            elseif ($data['parentitemid'] > 0) {
                $parent = $this->layoutModel->find($data['parentitemid']);
                
                if (!$parent) {
                    $errors['parentitemid'] = 'Parent item does not exist';
                }
            }
        }
        
        // Validate item ID if it's a project and itemid is present
        if (isset($data['itemid']) && 
            ((isset($data['itemtype']) && $data['itemtype'] === 'project') || 
             (!isset($data['itemtype']) && $layoutItem['itemtype'] === 'project'))) {
            
            $project = $this->itemModel->getProject($data['itemid']);
            
            if (!$project) {
                $errors['itemid'] = 'Project does not exist';
            }
        }
        
        // Validate sort order if present
        if (isset($data['sortorder']) && !is_numeric($data['sortorder'])) {
            $errors['sortorder'] = 'Sort order must be a number';
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }
    
    /**
     * Validate reorder data
     *
     * @param array $items Array of layout IDs in the desired order
     * @param int $parentItemId Parent item ID
     * @return array Validation result with 'valid' and 'errors' keys
     */
    public function validateReorder($items, $parentItemId)
    {
        $errors = [];
        
        // Check if items is an array
        if (!is_array($items)) {
            $errors['items'] = 'Items must be an array';
            return [
                'valid' => false,
                'errors' => $errors
            ];
        }
        
        // Check if items is empty
        if (empty($items)) {
            $errors['items'] = 'Items array cannot be empty';
            return [
                'valid' => false,
                'errors' => $errors
            ];
        }
        
        // Get all items for the parent
        $existingItems = $this->layoutModel->findBy('parentitemid', $parentItemId);
        $existingIds = array_column($existingItems, 'id');
        
        // Check if all items in the array exist and belong to the parent
        foreach ($items as $index => $itemId) {
            if (!in_array($itemId, $existingIds)) {
                $errors["items.$index"] = "Item $itemId does not exist or does not belong to parent $parentItemId";
            }
        }
        
        // Check if all existing items are included in the array
        foreach ($existingIds as $existingId) {
            if (!in_array($existingId, $items)) {
                $errors['items'] = "Not all items of parent $parentItemId are included in the reorder array";
                break;
            }
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }
    
    /**
     * Check for circular dependency
     *
     * @param int $itemId Item ID
     * @param int $parentId Parent ID
     * @return array Validation result with 'valid' and 'errors' keys
     */
    public function checkCircularDependency($itemId, $parentId)
    {
        // If they're the same, it's a circular dependency
        if ($itemId == $parentId) {
            return [
                'valid' => false,
                'errors' => [
                    'circular' => 'Item cannot be its own parent'
                ]
            ];
        }
        
        // Check if the parent is a descendant of the item
        if ($this->layoutModel->isDescendantOf($parentId, $itemId)) {
            return [
                'valid' => false,
                'errors' => [
                    'circular' => 'Circular dependency detected: the parent is a descendant of the item'
                ]
            ];
        }
        
        return [
            'valid' => true,
            'errors' => []
        ];
    }
    
    /**
     * Validate item type in context
     *
     * @param string $type Item type
     * @param array $context Context information (parent, siblings, etc.)
     * @return array Validation result with 'valid' and 'errors' keys
     */
    public function validateItemType($type, $context)
    {
        $errors = [];
        
        // Check if type is valid
        if (!in_array($type, $this->validItemTypes)) {
            $errors['type'] = 'Invalid item type. Allowed types: ' . implode(', ', $this->validItemTypes);
            return [
                'valid' => false,
                'errors' => $errors
            ];
        }
        
        // Special rules for root items (parentitemid = 0)
        if (isset($context['parentitemid']) && $context['parentitemid'] == 0) {
            // Root items can only be projects or separators
            if (!in_array($type, ['project', 'separator'])) {
                $errors['type'] = 'Root items can only be projects or separators';
            }
        }
        
        // Special rules for children of separators
        if (isset($context['parent']) && $context['parent']['itemtype'] === 'separator') {
            // Children of separators can only be projects
            if ($type !== 'project') {
                $errors['type'] = 'Children of separators can only be projects';
            }
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }
}