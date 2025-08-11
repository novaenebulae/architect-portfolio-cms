<?php
namespace Models;

use Core\Model;

/**
 * Item Model
 * 
 * Represents projects and other content items in the CMS
 */
class Item extends Model
{
    /**
     * Table name
     *
     * @var string
     */
    protected $table = 'item';
    
    /**
     * Fillable fields
     *
     * @var array
     */
    protected $fillable = [
        'itemtype',
        'header',
        'title',
        'subtitle',
        'footer',
        'content',
        'metadata',
        'created_at',
        'updated_at'
    ];
    
    /**
     * Validation rules
     *
     * @var array
     */
    protected $rules = [
        'itemtype' => 'required',
        'title' => 'required'
    ];
    
    /**
     * Valid project types
     *
     * @var array
     */
    protected $validProjectTypes = [
        'project',
        'maison',
        'immeuble',
        'renovation',
        'concours',
        'urbanisme',
        'event',
        'text'
    ];
    
    /**
     * Get projects
     *
     * @param string|null $orderBy Order by clause
     * @param int|null $limit Limit
     * @param int|null $offset Offset
     * @param bool $includeEvents Whether to include events
     * @return array Projects
     */
    public function getProjects($orderBy = 'created_at DESC', $limit = null, $offset = null, $includeEvents = false)
    {
        if ($includeEvents) {
            // Get both projects and events
            $sql = "SELECT * FROM {$this->table} WHERE itemtype IN ('project', 'event')";
            
            if ($orderBy) {
                $sql .= " ORDER BY $orderBy";
            }
            
            if ($limit) {
                $sql .= " LIMIT $limit";
                
                if ($offset) {
                    $sql .= " OFFSET $offset";
                }
            }
            
            return $this->db->fetchAll($sql);
        } else {
            // Get only projects
            return $this->findBy('itemtype', 'project', $orderBy);
        }
    }
    
    /**
     * Get events
     *
     * @param string|null $orderBy Order by clause
     * @param int|null $limit Limit
     * @param int|null $offset Offset
     * @return array Events
     */
    public function getEvents($orderBy = 'created_at DESC', $limit = null, $offset = null)
    {
        return $this->findBy('itemtype', 'event', $orderBy);
    }
    
    /**
     * Get a project or event by ID
     *
     * @param int $id Item ID
     * @return array|null Item data or null if not found
     */
    public function getProject($id)
    {
        $project = $this->find($id);
        
        if ($project && ($project['itemtype'] === 'project' || $project['itemtype'] === 'event')) {
            return $project;
        }
        
        return null;
    }
    
    /**
     * Create a new project
     *
     * @param array $data Project data
     * @return int|false Project ID or false on failure
     */
    public function createProject(array $data)
    {
        // Only set default itemtype if not provided
        if (!isset($data['itemtype']) || empty($data['itemtype'])) {
            $data['itemtype'] = 'project';
        }
        return $this->create($data);
    }
    
    /**
     * Create a new text item
     *
     * @param array $data Text data
     * @return int|false Text ID or false on failure
     */
    public function createText(array $data)
    {
        // Force itemtype to text
        $data['itemtype'] = 'text';
        
        // Validate content length as specified in documentation
        if (isset($data['content'])) {
            $contentLength = strlen($data['content']);
            if ($contentLength < 3) {
                $this->errors[] = 'Content must be at least 3 characters long';
                return false;
            }
            if ($contentLength > 10000) {
                $this->errors[] = 'Content must not exceed 10000 characters';
                return false;
            }
        } else {
            $this->errors[] = 'Content is required for text items';
            return false;
        }
        
        return $this->create($data);
    }
    
    /**
     * Update a project or event
     *
     * @param int $id Item ID
     * @param array $data Item data
     * @return int|false Number of affected rows or false on failure
     */
    public function updateProject($id, array $data)
    {
        error_log("Updating project {$id} with data: " . json_encode($data));
        
        $project = $this->find($id);
        
        if (!$project) {
            error_log("Project {$id} not found");
            return false;
        }
        
        if ($project['itemtype'] !== 'project' && $project['itemtype'] !== 'event') {
            error_log("Item {$id} is not a project or event, it's a {$project['itemtype']}");
            return false;
        }
        
        // Ensure coverimagepath is properly formatted if present
        if (isset($data['coverimagepath'])) {
            // Make sure the path is properly formatted
            $data['coverimagepath'] = trim($data['coverimagepath']);
            error_log("Cover image path for project {$id}: {$data['coverimagepath']}");
        }
        
        $result = $this->update($id, $data);
        error_log("Update result for project {$id}: " . var_export($result, true));
        
        return $result;
    }
    
    /**
     * Delete a project or event
     *
     * @param int $id Item ID
     * @return int|false Number of affected rows or false on failure
     */
    public function deleteProject($id)
    {
        $project = $this->find($id);
        
        if (!$project || ($project['itemtype'] !== 'project' && $project['itemtype'] !== 'event')) {
            return false;
        }
        
        return $this->delete($id);
    }
    
    /**
     * Parse JSON metadata
     *
     * @param array $item Item with metadata
     * @return array Item with parsed metadata
     */
    public function parseMetadata($item)
    {
        if (isset($item['metadata']) && !empty($item['metadata'])) {
            $item['metadata'] = json_decode($item['metadata'], true);
        } else {
            $item['metadata'] = [];
        }
        
        return $item;
    }
    
    /**
     * Search items by title or content
     *
     * @param string $query Search query
     * @param string|null $itemtype Item type filter
     * @return array Matching items
     */
    public function search($query, $itemtype = null)
    {
        $sql = "SELECT * FROM {$this->table} WHERE (title LIKE ? OR subtitle LIKE ? OR content LIKE ?)";
        $params = ["%$query%", "%$query%", "%$query%"];
        
        if ($itemtype) {
            $sql .= " AND itemtype = ?";
            $params[] = $itemtype;
        }
        
        $sql .= " ORDER BY created_at DESC";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Find items by type
     *
     * @param string $type Item type
     * @param string|null $orderBy Order by clause
     * @param int|null $limit Limit
     * @param int|null $offset Offset
     * @return array Items of the specified type
     */
    public function findByType($type, $orderBy = 'created_at DESC', $limit = null, $offset = null)
    {
        return $this->findBy('itemtype', $type, $orderBy, $limit, $offset);
    }
    
//    /**
//     * Get metadata as array
//     *
//     * @param array|null $metadata JSON metadata string or null
//     * @return array Parsed metadata
//     */
//    public function getMetadata($metadata = null)
//    {
//        if ($metadata === null) {
//            return [];
//        }
//
//        if (is_string($metadata)) {
//            $decoded = json_decode($metadata, true);
//            return $decoded ?: [];
//        }
//
//        return is_array($metadata) ? $metadata : [];
//    }
//
//    /**
//     * Set metadata from array
//     *
//     * @param array $data Metadata array
//     * @return string JSON encoded metadata
//     */
//    public function setMetadata($data)
//    {
//        if (!is_array($data)) {
//            return json_encode([]);
//        }
//
//        return json_encode($data);
//    }
//
    /**
     * Get layout entries for an item
     *
     * @param int $itemId Item ID
     * @return array Layout entries
     */
    public function getLayoutEntries($itemId)
    {
        $layoutModel = new Layout();
        return $layoutModel->getLayoutForItem($itemId);
    }
    
    /**
     * Update sort order for an item in the layout
     *
     * @param int $itemId Item ID
     * @param int $sortOrder New sort order
     * @return bool Whether the update was successful
     */
    public function updateSortOrder($itemId, $sortOrder)
    {
        $layoutModel = new Layout();
        $layoutItems = $layoutModel->getLayoutForItem($itemId);
        
        if (empty($layoutItems)) {
            return false;
        }
        
        $success = true;
        foreach ($layoutItems as $layoutItem) {
            $result = $layoutModel->updateSortOrder($layoutItem['id'], $sortOrder);
            if (!$result) {
                $success = false;
            }
        }
        
        return $success;
    }


}