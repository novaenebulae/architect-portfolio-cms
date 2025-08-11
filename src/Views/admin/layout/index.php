<div class="container-fluid">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2"><?= $this->escape($pageTitle ?? 'Layout Management') ?></h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <div class="btn-group me-2">
                <button type="button" class="btn btn-sm btn-outline-primary" id="addTextTile">
                    <i class="fas fa-plus"></i> Add Text Tile
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="addProject">
                    <i class="fas fa-project-diagram"></i> Add Project
                </button>
            </div>
        </div>
    </div>

    <!-- Page Navigation -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Page Selection</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <a href="/admin/layout?page=home" 
                               class="btn btn-<?= ($currentPage ?? '') === 'home' ? 'primary' : 'outline-primary' ?> w-100 mb-2">
                                <i class="fas fa-home"></i> Home Page
                            </a>
                        </div>
                        <div class="col-md-6">
                            <div class="dropdown">
                                <button class="btn btn-<?= ($currentPage ?? '') === 'project' ? 'primary' : 'outline-primary' ?> dropdown-toggle w-100" 
                                        type="button" id="projectsDropdown" data-bs-toggle="dropdown">
                                    <i class="fas fa-project-diagram"></i> Projects
                                </button>
                                <ul class="dropdown-menu w-100" aria-labelledby="projectsDropdown">
                                    <?php if (!empty($projects)): ?>
                                        <?php foreach ($projects as $project): ?>
                                            <li>
                                                <a class="dropdown-item <?= ($currentProjectId ?? 0) == $project['id'] ? 'active' : '' ?>" 
                                                   href="/admin/layout?page=project&id=<?= $project['id'] ?>">
                                                    <?= $this->escape($project['title']) ?>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <li><span class="dropdown-item text-muted">No projects available</span></li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Layout Statistics</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-4">
                            <div class="text-center">
                                <h3 class="text-primary"><?= count(array_filter($layoutItems ?? [], fn($item) => $item['itemtype'] === 'text')) ?></h3>
                                <small class="text-muted">Text Tiles</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="text-center">
                                <h3 class="text-success"><?= count(array_filter($layoutItems ?? [], fn($item) => $item['itemtype'] === 'project')) ?></h3>
                                <small class="text-muted">Projects</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="text-center">
                                <h3 class="text-info"><?= count(array_filter($layoutItems ?? [], fn($item) => $item['itemtype'] === 'image')) ?></h3>
                                <small class="text-muted">Images</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Layout Grid -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Layout Grid</h5>
                    <small class="text-muted">Drag and drop to reorder</small>
                </div>
                <div class="card-body">
                    <?php if (empty($layoutItems)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-th-large fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No items in layout</h5>
                            <p class="text-muted">Start by adding a text tile or project to this page.</p>
                            <button type="button" class="btn btn-primary" onclick="document.getElementById('addTextTile').click()">
                                <i class="fas fa-plus"></i> Add Text Tile
                            </button>
                        </div>
                    <?php else: ?>
                        <div id="layoutGrid" class="masonry-grid" data-parent-id="<?= $currentProjectId ?? 0 ?>">
                            <?php foreach ($layoutItems as $item): ?>
                                <div class="grid-item tile tile-<?= $this->escape($item['itemtype']) ?>" 
                                     data-layout-id="<?= $item['id'] ?>" 
                                     data-item-type="<?= $this->escape($item['itemtype']) ?>">
                                     
                                    <!-- Tile Header -->
                                    <div class="tile-header">
                                        <div class="tile-type-badge">
                                            <i class="fas fa-<?= $item['itemtype'] === 'text' ? 'font' : ($item['itemtype'] === 'image' ? 'image' : 'project-diagram') ?>"></i>
                                            <?= ucfirst($this->escape($item['itemtype'])) ?>
                                        </div>
                                        <div class="tile-actions">
                                            <?php if ($item['itemtype'] === 'text'): ?>
                                                <button type="button" class="btn btn-sm btn-outline-primary edit-text" 
                                                        data-layout-id="<?= $item['id'] ?>" 
                                                        data-item-id="<?= $item['itemid'] ?>"
                                                        title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                            <?php endif; ?>
                                            <button type="button" class="btn btn-sm btn-outline-danger remove-item" 
                                                    data-layout-id="<?= $item['id'] ?>"
                                                    title="Remove">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                            <span class="drag-handle" title="Drag to reorder">
                                                <i class="fas fa-grip-vertical"></i>
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Tile Content -->
                                    <div class="tile-content">
                                        <?php if ($item['itemtype'] === 'text'): ?>
                                            <h6 class="tile-title"><?= $this->escape($item['title'] ?? 'Untitled') ?></h6>
                                            <?php if (!empty($item['subtitle'])): ?>
                                                <p class="tile-subtitle text-muted"><?= $this->escape($item['subtitle']) ?></p>
                                            <?php endif; ?>
                                            <div class="tile-text-preview">
                                                <?= $this->escape(substr(strip_tags($item['content'] ?? ''), 0, 150)) ?>
                                                <?php if (strlen(strip_tags($item['content'] ?? '')) > 150): ?>...<?php endif; ?>
                                            </div>
                                        <?php elseif ($item['itemtype'] === 'image'): ?>
                                            <h6 class="tile-title"><?= $this->escape($item['title'] ?? 'Untitled Image') ?></h6>
                                            <?php if (!empty($item['image_urls'])): ?>
                                                <div class="tile-image-single">
                                                    <img src="<?= $this->escape($item['image_urls']['medium']) ?>" 
                                                         alt="<?= $this->escape($item['title']) ?>" 
                                                         class="img-fluid">
                                                </div>
                                            <?php endif; ?>
                                            <div class="tile-image-info">
                                                <small class="text-muted">
                                                    Image tile • <?= $this->escape($item['filename'] ?? '') ?>
                                                    <?php if ($item['is_featured']): ?>
                                                        <span class="badge bg-primary ms-1">Featured</span>
                                                    <?php endif; ?>
                                                </small>
                                            </div>
                                        <?php else: ?>
                                            <h6 class="tile-title"><?= $this->escape($item['title'] ?? 'Untitled Project') ?></h6>
                                            <?php if (!empty($item['subtitle'])): ?>
                                                <p class="tile-subtitle text-muted"><?= $this->escape($item['subtitle']) ?></p>
                                            <?php endif; ?>
                                            
                                            <!-- Project Featured Image -->
                                            <?php if (!empty($item['featured_image'])): ?>
                                                <div class="tile-image">
                                                    <img src="<?= $this->escape($item['featured_image']['urls']['medium']) ?>" 
                                                         alt="<?= $this->escape($item['title']) ?>" 
                                                         class="img-fluid">
                                                </div>
                                            <?php elseif (!empty($item['images'])): ?>
                                                <!-- Fallback for legacy project layouts with multiple images -->
                                                <div class="tile-images-gallery">
                                                    <?php foreach (array_slice($item['images'], 0, 3) as $index => $image): ?>
                                                        <div class="tile-gallery-image <?= $index === 0 ? 'main-image' : 'thumb-image' ?>">
                                                            <img src="<?= $this->escape($image['urls']['medium']) ?>" 
                                                                 alt="<?= $this->escape($item['title']) ?> - Image <?= $index + 1 ?>" 
                                                                 class="img-fluid">
                                                        </div>
                                                    <?php endforeach; ?>
                                                    <?php if (count($item['images']) > 3): ?>
                                                        <div class="more-images-indicator">
                                                            <small class="text-muted">+<?= count($item['images']) - 3 ?> more</small>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            <?php elseif (!empty($item['coverimagepath'])): ?>
                                                <div class="tile-image">
                                                    <img src="<?= $this->escape($item['coverimagepath']) ?>" 
                                                         alt="<?= $this->escape($item['title']) ?>" 
                                                         class="img-fluid">
                                                </div>
                                            <?php endif; ?>
                                            
                                            <div class="tile-project-info">
                                                <small class="text-muted">Project tile • 
                                                <?php if (!empty($item['featured_image'])): ?>
                                                    Featured image preview
                                                <?php else: ?>
                                                    <?= count($item['images'] ?? []) ?> images
                                                <?php endif; ?>
                                                </small>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Project Modal -->
<div class="modal fade" id="addProjectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Project to Layout</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="/admin/layout/add-project">
                <div class="modal-body">
                    <input type="hidden" name="parentitemid" value="<?= $currentProjectId ?? 0 ?>">
                    
                    <div class="mb-3">
                        <label for="project_id" class="form-label">Select Project</label>
                        <select class="form-select" id="project_id" name="project_id" required>
                            <option value="">Choose a project...</option>
                            <?php if (!empty($projects)): ?>
                                <?php foreach ($projects as $project): ?>
                                    <?php
                                    // Check if project is already in current layout
                                    $alreadyInLayout = false;
                                    if (!empty($layoutItems)) {
                                        foreach ($layoutItems as $layoutItem) {
                                            if ($layoutItem['itemtype'] === 'project' && $layoutItem['itemid'] == $project['id']) {
                                                $alreadyInLayout = true;
                                                break;
                                            }
                                        }
                                    }
                                    ?>
                                    <option value="<?= $project['id'] ?>" <?= $alreadyInLayout ? 'disabled' : '' ?>>
                                        <?= $this->escape($project['title']) ?>
                                        <?= $alreadyInLayout ? ' (already in layout)' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Project</button>
                </div>
            </form>
        </div>
    </div>
</div>


<!-- Edit Text Modal -->
<div class="modal fade" id="editTextModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Text Tile</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="editTextForm">
                    <input type="hidden" id="editLayoutId" name="layout_id">
                    <input type="hidden" id="editItemId" name="item_id">
                    
                    <div class="mb-3">
                        <label for="editTitle" class="form-label">Title</label>
                        <input type="text" class="form-control" id="editTitle" name="title" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="editContent" class="form-label">Content</label>
                        <textarea class="form-control" id="editContent" name="content" rows="10" 
                                  minlength="3" maxlength="10000" required></textarea>
                        <div class="form-text">
                            <span id="contentLength">0</span> / 10000 characters
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveTextChanges">Save Changes</button>
            </div>
        </div>
    </div>
</div>

<style>
/* Layout Grid Styles - Flexbox for drag and drop compatibility */
.masonry-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 1rem;
    align-items: flex-start;
}

.grid-item {
    flex: 0 0 calc(33.333% - 0.67rem);
    margin-bottom: 0;
    border: 1px solid #ddd;
    border-radius: 0.5rem;
    background: white;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    transition: transform 0.2s, box-shadow 0.2s;
}

@media (max-width: 768px) {
    .grid-item {
        flex: 0 0 100%;
    }
}

@media (max-width: 1200px) and (min-width: 769px) {
    .grid-item {
        flex: 0 0 calc(50% - 0.5rem);
    }
}

.grid-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
}

.grid-item.sortable-ghost {
    opacity: 0.5;
}

.tile-header {
    padding: 0.75rem;
    background: #f8f9fa;
    border-bottom: 1px solid #ddd;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-radius: 0.5rem 0.5rem 0 0;
}

.tile-type-badge {
    font-size: 0.875rem;
    font-weight: 500;
    color: #495057;
}

.tile-actions {
    display: flex;
    align-items: center;
    gap: 0.25rem;
}

.drag-handle {
    cursor: grab;
    color: #6c757d;
    padding: 0.25rem;
}

.drag-handle:active {
    cursor: grabbing;
}

.tile-content {
    padding: 1rem;
}

.tile-title {
    margin-bottom: 0.5rem;
    font-weight: 600;
}

.tile-subtitle {
    margin-bottom: 0.75rem;
    font-size: 0.9rem;
}

.tile-text-preview {
    font-size: 0.9rem;
    line-height: 1.4;
    color: #6c757d;
}

.tile-image img {
    border-radius: 0.25rem;
    max-height: 150px;
    width: 100%;
    object-fit: cover;
}

/* Individual Image Tile Styles */
.tile-image-single {
    margin-bottom: 0.75rem;
}

.tile-image-single img {
    border-radius: 0.25rem;
    width: 100%;
    height: 180px;
    object-fit: cover;
}

.tile-image-info {
    margin-top: 0.5rem;
    font-style: italic;
}

.tile-image {
    border: 2px solid #17a2b8;
    background: rgba(23, 162, 184, 0.05);
}

.tile-image .tile-header {
    background: #e1f5fe;
    border-bottom: 1px solid #17a2b8;
}

/* Project Image Gallery Styles */
.tile-images-gallery {
    display: grid;
    grid-template-columns: 2fr 1fr;
    grid-template-rows: auto auto;
    gap: 0.5rem;
    margin-bottom: 0.75rem;
}

.tile-gallery-image.main-image {
    grid-row: 1 / 3;
    grid-column: 1;
}

.tile-gallery-image.thumb-image {
    grid-column: 2;
}

.tile-gallery-image img {
    border-radius: 0.25rem;
    width: 100%;
    height: 80px;
    object-fit: cover;
}

.tile-gallery-image.main-image img {
    height: 120px;
}

.more-images-indicator {
    grid-column: 2;
    display: flex;
    align-items: center;
    justify-content: center;
    background-color: #f8f9fa;
    border-radius: 0.25rem;
    min-height: 30px;
}

@media (max-width: 768px) {
    .tile-images-gallery {
        grid-template-columns: 1fr;
        grid-template-rows: auto;
    }
    
    .tile-gallery-image.main-image {
        grid-row: 1;
        grid-column: 1;
    }
    
    .tile-gallery-image.thumb-image {
        grid-column: 1;
    }
    
    .tile-gallery-image img {
        height: 60px;
    }
    
    .tile-gallery-image.main-image img {
        height: 100px;
    }
}

.tile-project {
    opacity: 0.8;
}

.tile-project .tile-header {
    background: #e9ecef;
}

.tile-project-info {
    margin-top: 0.5rem;
    font-style: italic;
}
</style>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize Sortable for drag and drop
    const grid = document.getElementById('layoutGrid');
    if (grid) {
        const sortable = Sortable.create(grid, {
            handle: '.drag-handle',
            animation: 150,
            ghostClass: 'sortable-ghost',
            onEnd: function(evt) {
                // Get the new order
                const parentId = grid.getAttribute('data-parent-id');
                const orderedIds = Array.from(grid.children).map(item => 
                    item.getAttribute('data-layout-id')
                );
                
                // Send reorder request
                fetch('/api/layout/reorder', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        parentitemid: parseInt(parentId),
                        orderedIds: orderedIds.map(id => parseInt(id))
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (!data.success) {
                        console.error('Failed to reorder items:', data.message);
                        // Revert the order
                        location.reload();
                    }
                })
                .catch(error => {
                    console.error('Error reordering items:', error);
                    location.reload();
                });
            }
        });
    }

    // Add Text Tile button
    const addTextTileBtn = document.getElementById('addTextTile');
    if (addTextTileBtn) {
        addTextTileBtn.addEventListener('click', function() {
            const currentPage = '<?= $currentPage ?? 'home' ?>';
            const currentProjectId = '<?= $currentProjectId ?? 0 ?>';
            
            let url = '/admin/layout/create-text?page=' + currentPage;
            if (currentProjectId > 0) {
                url += '&id=' + currentProjectId;
            }
            
            window.location.href = url;
        });
    }

    // Add Project button
    const addProjectBtn = document.getElementById('addProject');
    if (addProjectBtn) {
        addProjectBtn.addEventListener('click', function() {
            const modal = new bootstrap.Modal(document.getElementById('addProjectModal'));
            modal.show();
        });
    }


    // Remove item buttons
    document.querySelectorAll('.remove-item').forEach(button => {
        button.addEventListener('click', function() {
            if (confirm('Are you sure you want to remove this item from the layout?')) {
                const layoutId = this.getAttribute('data-layout-id');
                
                // Create form and submit
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '/admin/layout/remove/' + layoutId;
                document.body.appendChild(form);
                form.submit();
            }
        });
    });

    // Edit text buttons
    document.querySelectorAll('.edit-text').forEach(button => {
        button.addEventListener('click', function() {
            const layoutId = this.getAttribute('data-layout-id');
            const itemId = this.getAttribute('data-item-id');
            
            // Get current item data
            const tile = this.closest('.grid-item');
            const title = tile.querySelector('.tile-title').textContent.trim();
            const content = tile.querySelector('.tile-text-preview').textContent.trim();
            
            // Populate modal
            document.getElementById('editLayoutId').value = layoutId;
            document.getElementById('editItemId').value = itemId;
            document.getElementById('editTitle').value = title;
            document.getElementById('editContent').value = content;
            
            updateContentLength();
            const modal = new bootstrap.Modal(document.getElementById('editTextModal'));
            modal.show();
        });
    });

    // Content length counter
    const contentField = document.getElementById('editContent');
    const lengthCounter = document.getElementById('contentLength');
    
    function updateContentLength() {
        if (contentField && lengthCounter) {
            lengthCounter.textContent = contentField.value.length;
        }
    }
    
    if (contentField) {
        contentField.addEventListener('input', updateContentLength);
    }

    // Save text changes
    const saveTextChangesBtn = document.getElementById('saveTextChanges');
    if (saveTextChangesBtn) {
        saveTextChangesBtn.addEventListener('click', function() {
            const layoutIdField = document.getElementById('editLayoutId');
            const titleField = document.getElementById('editTitle');
            const contentField = document.getElementById('editContent');
            
            if (!layoutIdField || !titleField || !contentField) {
                console.error('Required form fields not found');
                return;
            }
            
            const layoutId = layoutIdField.value;
            const title = titleField.value;
            const content = contentField.value;
            
            if (content.length < 3) {
                alert('Content must be at least 3 characters long');
                return;
            }
            
            if (content.length > 10000) {
                alert('Content must not exceed 10000 characters');
                return;
            }
            
            // Send update request
            fetch('/api/layout/' + layoutId, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    title: title,
                    content: content
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const modal = bootstrap.Modal.getInstance(document.getElementById('editTextModal'));
                    if (modal) {
                        modal.hide();
                    }
                    location.reload();
                } else {
                    alert('Failed to update text: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Error updating text:', error);
                alert('An error occurred while updating the text');
            });
        });
    }
});
</script>