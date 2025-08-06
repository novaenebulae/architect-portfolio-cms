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
        'coverimagepath',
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
     * Get projects
     *
     * @param string|null $orderBy Order by clause
     * @param int|null $limit Limit
     * @param int|null $offset Offset
     * @return array Projects
     */
    public function getProjects($orderBy = 'created_at DESC', $limit = null, $offset = null)
    {
        return $this->findBy('itemtype', 'project', $orderBy);
    }
    
    /**
     * Get a project by ID
     *
     * @param int $id Project ID
     * @return array|null Project data or null if not found
     */
    public function getProject($id)
    {
        $project = $this->find($id);
        
        if ($project && $project['itemtype'] === 'project') {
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
        $data['itemtype'] = 'project';
        return $this->create($data);
    }
    
    /**
     * Update a project
     *
     * @param int $id Project ID
     * @param array $data Project data
     * @return int|false Number of affected rows or false on failure
     */
    public function updateProject($id, array $data)
    {
        $project = $this->find($id);
        
        if (!$project || $project['itemtype'] !== 'project') {
            return false;
        }
        
        return $this->update($id, $data);
    }
    
    /**
     * Delete a project
     *
     * @param int $id Project ID
     * @return int|false Number of affected rows or false on failure
     */
    public function deleteProject($id)
    {
        $project = $this->find($id);
        
        if (!$project || $project['itemtype'] !== 'project') {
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
        $sql = "SELECT * FROM {$this->table} WHERE (title LIKE ? OR content LIKE ?)";
        $params = ["%$query%", "%$query%"];
        
        if ($itemtype) {
            $sql .= " AND itemtype = ?";
            $params[] = $itemtype;
        }
        
        $sql .= " ORDER BY created_at DESC";
        
        return $this->db->fetchAll($sql, $params);
    }
}