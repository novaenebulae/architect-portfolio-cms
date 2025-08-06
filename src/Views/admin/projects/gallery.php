<div class="container-fluid">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Project Gallery</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <div class="btn-group me-2">
                <a href="/admin/projects" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Projects
                </a>
                <a href="/admin/projects/<?= $this->escape($project['id'] ?? 0) ?>/edit" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-edit"></i> Edit Project
                </a>
                <a href="/project/<?= $this->escape($project['id'] ?? 0) ?>" target="_blank" class="btn btn-sm btn-outline-success">
                    <i class="fas fa-eye"></i> View Project
                </a>
            </div>
        </div>
    </div>

    <?php if ($this->hasFlash('error')): ?>
        <div class="alert alert-danger">
            <?= $this->escape($this->flash('error')) ?>
        </div>
    <?php endif; ?>

    <?php if ($this->hasFlash('success')): ?>
        <div class="alert alert-success">
            <?= $this->escape($this->flash('success')) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($project)): ?>
        <div class="alert alert-warning">
            <h4 class="alert-heading">Project Not Found</h4>
            <p>The requested project could not be found. <a href="/admin/projects">Return to projects list</a>.</p>
        </div>
    <?php else: ?>
        <div class="row mb-4">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Upload Images</h5>
                    </div>
                    <div class="card-body">
                        <form action="/admin/projects/<?= $this->escape($project['id']) ?>/gallery/upload" method="post" enctype="multipart/form-data">
                            <?= $this->csrf() ?>
                            
                            <div class="mb-3">
                                <label for="images" class="form-label">Select Images</label>
                                <input class="form-control" type="file" id="images" name="images[]" accept="image/*" multiple required>
                                <div class="form-text">
                                    You can select multiple images at once. Supported formats: JPG, PNG, GIF, WebP.<br>
                                    Images will be automatically optimized and converted to WebP format.
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="description" class="form-label">Description (optional)</label>
                                <textarea class="form-control" id="description" name="description" rows="2" placeholder="Add a description for all uploaded images"></textarea>
                            </div>
                            
                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-upload"></i> Upload Images
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Project Information</h5>
                    </div>
                    <div class="card-body">
                        <h4><?= $this->escape($project['title']) ?></h4>
                        <?php if (!empty($project['subtitle'])): ?>
                            <p class="text-muted"><?= $this->escape($project['subtitle']) ?></p>
                        <?php endif; ?>
                        
                        <div class="mb-3">
                            <strong>Type:</strong> <?= $this->escape(ucfirst($project['itemtype'])) ?>
                        </div>
                        
                        <?php if (!empty($project['coverimagepath'])): ?>
                            <div class="mb-3">
                                <strong>Cover Image:</strong><br>
                                <img src="<?= $this->escape($project['coverimagepath']) ?>" alt="Cover" class="img-thumbnail" style="max-width: 100%;">
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Gallery Images</h5>
                <span class="badge bg-primary"><?= count($images ?? []) ?> images</span>
            </div>
            <div class="card-body">
                <?php if (empty($images)): ?>
                    <div class="alert alert-info">
                        <h4 class="alert-heading">No Images</h4>
                        <p>This project doesn't have any gallery images yet. Use the form above to upload images.</p>
                    </div>
                <?php else: ?>
                    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 row-cols-xl-4 g-4">
                        <?php foreach ($images as $image): ?>
                            <div class="col">
                                <div class="card h-100">
                                    <img src="<?= $this->escape($image['path']) ?>" class="card-img-top" alt="Gallery image">
                                    <div class="card-body">
                                        <p class="card-text small">
                                            <?php if (!empty($image['description'])): ?>
                                                <?= $this->escape($image['description']) ?>
                                            <?php else: ?>
                                                <span class="text-muted">No description</span>
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                    <div class="card-footer d-flex justify-content-between align-items-center">
                                        <small class="text-muted">
                                            <?= $this->escape(date('Y-m-d', strtotime($image['created_at']))) ?>
                                        </small>
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-primary" 
                                                    onclick="editImageDescription(<?= $image['id'] ?>, '<?= addslashes($image['description'] ?? '') ?>')">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-danger" 
                                                    onclick="confirmDeleteImage(<?= $image['id'] ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Edit Image Description Modal -->
        <div class="modal fade" id="editDescriptionModal" tabindex="-1" aria-labelledby="editDescriptionModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editDescriptionModalLabel">Edit Image Description</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form id="editDescriptionForm" action="" method="post">
                        <div class="modal-body">
                            <?= $this->csrf() ?>
                            <div class="mb-3">
                                <label for="imageDescription" class="form-label">Description</label>
                                <textarea class="form-control" id="imageDescription" name="description" rows="3"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Delete Image Confirmation Modal -->
        <div class="modal fade" id="deleteImageModal" tabindex="-1" aria-labelledby="deleteImageModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="deleteImageModalLabel">Confirm Delete</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        Are you sure you want to delete this image?
                        <p class="text-danger mt-2">This action cannot be undone.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <form id="deleteImageForm" action="" method="post">
                            <?= $this->csrf() ?>
                            <button type="submit" class="btn btn-danger">Delete</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
    // Set active menu
    document.addEventListener('DOMContentLoaded', function() {
        // This is handled by the layout using the active_menu variable
    });
    
    // Edit image description
    function editImageDescription(imageId, description) {
        document.getElementById('imageDescription').value = description;
        document.getElementById('editDescriptionForm').action = '/admin/projects/<?= $this->escape($project['id'] ?? 0) ?>/gallery/' + imageId + '/edit';
        
        var editModal = new bootstrap.Modal(document.getElementById('editDescriptionModal'));
        editModal.show();
    }
    
    // Delete image confirmation
    function confirmDeleteImage(imageId) {
        document.getElementById('deleteImageForm').action = '/admin/projects/<?= $this->escape($project['id'] ?? 0) ?>/gallery/' + imageId + '/delete';
        
        var deleteModal = new bootstrap.Modal(document.getElementById('deleteImageModal'));
        deleteModal.show();
    }
    
    // Preview images before upload
    document.getElementById('images').addEventListener('change', function(e) {
        // This could be enhanced with a preview functionality in a future update
    });
</script>