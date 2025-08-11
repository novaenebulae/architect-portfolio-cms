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
                                            <?php elseif ($item['itemtype'] === 'project'): ?>
                                                <button type="button" class="btn btn-sm btn-outline-info edit-layout" 
                                                        data-project-id="<?= $item['itemid'] ?>"
                                                        title="Edit Layout">
                                                    <i class="fas fa-th-large"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-secondary edit-info" 
                                                        data-project-id="<?= $item['itemid'] ?>"
                                                        title="Edit Info">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                            <?php endif; ?>
                                            <?php if ($item['itemtype'] === 'text'): ?>
                                                <button type="button" class="btn btn-sm btn-outline-danger remove-item" 
                                                        data-layout-id="<?= $item['id'] ?>"
                                                        title="Remove">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            <?php endif; ?>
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
                        
                        <!-- Editor Toolbar -->
                        <div class="editor-toolbar mb-2">
                            <div class="btn-group btn-group-sm" role="group" aria-label="Text formatting">
                                <button type="button" class="btn btn-outline-secondary" id="modalBoldBtn" title="Bold">
                                    <i class="fas fa-bold"></i>
                                </button>
                                <button type="button" class="btn btn-outline-secondary" id="modalItalicBtn" title="Italic">
                                    <i class="fas fa-italic"></i>
                                </button>
                                <button type="button" class="btn btn-outline-secondary" id="modalUnderlineBtn" title="Underline">
                                    <i class="fas fa-underline"></i>
                                </button>
                            </div>
                            
                            <div class="btn-group btn-group-sm ms-2" role="group" aria-label="Lists">
                                <button type="button" class="btn btn-outline-secondary" id="modalUlBtn" title="Bullet List">
                                    <i class="fas fa-list-ul"></i>
                                </button>
                                <button type="button" class="btn btn-outline-secondary" id="modalOlBtn" title="Numbered List">
                                    <i class="fas fa-list-ol"></i>
                                </button>
                            </div>
                            
                            <div class="btn-group btn-group-sm ms-2" role="group" aria-label="Format">
                                <button type="button" class="btn btn-outline-secondary" id="modalH2Btn" title="Heading 2">
                                    <strong>H2</strong>
                                </button>
                                <button type="button" class="btn btn-outline-secondary" id="modalH3Btn" title="Heading 3">
                                    <strong>H3</strong>
                                </button>
                                <button type="button" class="btn btn-outline-secondary" id="modalPBtn" title="Paragraph">
                                    <i class="fas fa-paragraph"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="editor-container">
                            <div id="editContentEditor" 
                                 class="form-control editor-content" 
                                 contenteditable="true" 
                                 style="min-height: 200px; max-height: 400px; overflow-y: auto;">
                            </div>
                            <textarea id="editContent" 
                                      name="content" 
                                      class="d-none" 
                                      required
                                      minlength="3"
                                      maxlength="10000"></textarea>
                        </div>
                        
                        <div class="form-text d-flex justify-content-between">
                            <span>
                                <span id="contentLength">0</span> / 10000 characters
                                <span class="text-muted ms-2">• Minimum 3 characters</span>
                            </span>
                            <small class="text-muted">
                                Supports: Bold, Italic, Lists, Headings
                            </small>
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

/* Modal Editor Styles */
.editor-toolbar {
    border-bottom: 1px solid #dee2e6;
    padding-bottom: 0.5rem;
}

.editor-container {
    border: 1px solid #ced4da;
    border-radius: 0.375rem;
}

.editor-content {
    border: none !important;
    box-shadow: none !important;
    resize: none;
}

.editor-content:focus {
    border: none !important;
    box-shadow: inset 0 0 0 0.125rem rgba(13, 110, 253, 0.25) !important;
}

.editor-content p {
    margin-bottom: 1rem;
}

.editor-content h2, .editor-content h3 {
    margin-top: 1.5rem;
    margin-bottom: 1rem;
}

.editor-content ul, .editor-content ol {
    margin-bottom: 1rem;
    padding-left: 2rem;
}

.editor-content strong {
    font-weight: 600;
}

.editor-content em {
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
            // Clear modal form for creation
            document.getElementById('editLayoutId').value = '';
            document.getElementById('editItemId').value = '';
            document.getElementById('editTitle').value = '';
            document.getElementById('editContent').value = '';
            
            // Change modal title for creation
            document.querySelector('#editTextModal .modal-title').textContent = 'Create Text Tile';
            
            // updateContentLength();
            const modal = new bootstrap.Modal(document.getElementById('editTextModal'));
            modal.show();
        });
    }

    // Add Project button
    const addProjectBtn = document.getElementById('addProject');
    if (addProjectBtn) {
        addProjectBtn.addEventListener('click', function() {
            // Redirect to project creation form instead of showing modal
            window.location.href = '/admin/projects/create';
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
            
            // Get current item data - need to fetch full HTML content via API
            const tile = this.closest('.grid-item');
            const title = tile.querySelector('.tile-title').textContent.trim();
            
            // Populate modal
            document.getElementById('editLayoutId').value = layoutId;
            document.getElementById('editItemId').value = itemId;
            document.getElementById('editTitle').value = title;
            
            // Change modal title for editing
            document.querySelector('#editTextModal .modal-title').textContent = 'Edit Text Tile';
            
            // Fetch full HTML content from API
            if (itemId) {
                fetch('/api/layout/' + layoutId)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.data && data.data.content) {
                            document.getElementById('editContentEditor').innerHTML = data.data.content;
                        } else {
                            // Fallback to text content from preview
                            const textContent = tile.querySelector('.tile-text-preview').textContent.trim();
                            document.getElementById('editContentEditor').innerHTML = '<p>' + textContent + '</p>';
                        }
                        updateModalContentLength();
                    })
                    .catch(error => {
                        console.error('Error fetching content:', error);
                        // Fallback to text content from preview
                        const textContent = tile.querySelector('.tile-text-preview').textContent.trim();
                        document.getElementById('editContentEditor').innerHTML = '<p>' + textContent + '</p>';
                        updateModalContentLength();
                    });
            } else {
                // Creating new tile
                document.getElementById('editContentEditor').innerHTML = '';
                updateModalContentLength();
            }
            
            const modal = new bootstrap.Modal(document.getElementById('editTextModal'));
            modal.show();
        });
    });

    // Edit layout buttons for projects
    document.querySelectorAll('.edit-layout').forEach(button => {
        button.addEventListener('click', function() {
            const projectId = this.getAttribute('data-project-id');
            window.location.href = '/admin/layout?page=project&id=' + projectId;
        });
    });

    // Edit info buttons for projects
    document.querySelectorAll('.edit-info').forEach(button => {
        button.addEventListener('click', function() {
            const projectId = this.getAttribute('data-project-id');
            window.location.href = '/admin/projects/' + projectId + '/edit';
        });
    });

    // HTML Editor functionality for modal
    const modalEditor = document.getElementById('editContentEditor');
    const modalHiddenTextarea = document.getElementById('editContent');
    const modalLengthCounter = document.getElementById('contentLength');
    
    // Toolbar buttons
    const modalBoldBtn = document.getElementById('modalBoldBtn');
    const modalItalicBtn = document.getElementById('modalItalicBtn');
    const modalUnderlineBtn = document.getElementById('modalUnderlineBtn');
    const modalUlBtn = document.getElementById('modalUlBtn');
    const modalOlBtn = document.getElementById('modalOlBtn');
    const modalH2Btn = document.getElementById('modalH2Btn');
    const modalH3Btn = document.getElementById('modalH3Btn');
    const modalPBtn = document.getElementById('modalPBtn');
    
    // Modal editor functionality
    function updateModalHiddenField() {
        if (modalEditor && modalHiddenTextarea && modalLengthCounter) {
            modalHiddenTextarea.value = modalEditor.innerHTML;
            
            // Update character counter (count text only, not HTML)
            const textContent = modalEditor.textContent || '';
            modalLengthCounter.textContent = textContent.length.toString();
        }
    }
    
    function updateModalContentLength() {
        updateModalHiddenField();
    }
    
    // Modal editor event handlers
    if (modalEditor) {
        modalEditor.addEventListener('input', updateModalHiddenField);
        modalEditor.addEventListener('paste', function(e) {
            e.preventDefault();
            const text = e.clipboardData.getData('text/plain');
            document.execCommand('insertText', false, text);
        });
    }
    
    // Modal toolbar functionality
    function execModalCommand(command, value = null) {
        document.execCommand(command, false, value);
        modalEditor.focus();
        updateModalHiddenField();
    }
    
    if (modalBoldBtn) modalBoldBtn.addEventListener('click', () => execModalCommand('bold'));
    if (modalItalicBtn) modalItalicBtn.addEventListener('click', () => execModalCommand('italic'));
    if (modalUnderlineBtn) modalUnderlineBtn.addEventListener('click', () => execModalCommand('underline'));
    if (modalUlBtn) modalUlBtn.addEventListener('click', () => execModalCommand('insertUnorderedList'));
    if (modalOlBtn) modalOlBtn.addEventListener('click', () => execModalCommand('insertOrderedList'));
    if (modalH2Btn) modalH2Btn.addEventListener('click', () => execModalCommand('formatBlock', '<h2>'));
    if (modalH3Btn) modalH3Btn.addEventListener('click', () => execModalCommand('formatBlock', '<h3>'));
    if (modalPBtn) modalPBtn.addEventListener('click', () => execModalCommand('formatBlock', '<p>'));
    
    // Keyboard shortcuts for modal editor
    if (modalEditor) {
        modalEditor.addEventListener('keydown', function(e) {
            if (e.ctrlKey || e.metaKey) {
                switch (e.key) {
                    case 'b':
                        e.preventDefault();
                        execModalCommand('bold');
                        break;
                    case 'i':
                        e.preventDefault();
                        execModalCommand('italic');
                        break;
                    case 'u':
                        e.preventDefault();
                        execModalCommand('underline');
                        break;
                }
            }
        });
    }

    // Save text changes
    const saveTextChangesBtn = document.getElementById('saveTextChanges');
    if (saveTextChangesBtn) {
        saveTextChangesBtn.addEventListener('click', function() {
            const layoutIdField = document.getElementById('editLayoutId');
            const itemIdField = document.getElementById('editItemId');
            const titleField = document.getElementById('editTitle');
            const contentEditor = document.getElementById('editContentEditor');
            const contentField = document.getElementById('editContent');
            
            if (!layoutIdField || !titleField || !contentEditor || !contentField) {
                console.error('Required form fields not found');
                return;
            }
            
            // Update hidden field with HTML content
            updateModalHiddenField();
            
            const layoutId = layoutIdField.value;
            const itemId = itemIdField.value;
            const title = titleField.value;
            const htmlContent = contentEditor.innerHTML;
            const textContent = contentEditor.textContent || contentEditor.innerText || '';
            
            if (!title.trim()) {
                alert('Title is required');
                return;
            }
            
            if (textContent.length < 3) {
                alert('Content must be at least 3 characters long');
                return;
            }
            
            if (textContent.length > 10000) {
                alert('Content must not exceed 10000 characters');
                return;
            }
            
            const isCreating = !layoutId || layoutId === '';
            const currentPage = '<?= $currentPage ?? 'home' ?>';
            const currentProjectId = '<?= $currentProjectId ?? 0 ?>';
            
            if (isCreating) {
                // Create new text tile
                const createData = {
                    title: title,
                    content: htmlContent,
                    page: currentPage,
                    parentitemid: currentProjectId
                };
                
                fetch('/admin/layout/store-text', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(createData)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error creating text tile: ' + (data.message || 'Unknown error'));
                    }
                })
                .catch(error => {
                    console.error('Error creating text tile:', error);
                    alert('Error creating text tile');
                });
            } else {
                // Update existing text tile
                fetch('/api/layout/' + layoutId, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                body: JSON.stringify({
                    title: title,
                    content: htmlContent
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
            }
        });
    }
});
</script>