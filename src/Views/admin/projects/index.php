<div class="container-fluid">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Projects</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <div class="btn-group me-2">
                <a href="/admin/projects/create" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-plus"></i> New Project
                </a>
            </div>
        </div>
    </div>

    <?php if (empty($projects)): ?>
        <div class="alert alert-info">
            <h4 class="alert-heading">No Projects Found</h4>
            <p>You haven't created any projects yet. Click the "New Project" button to get started.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Cover Image</th>
                        <th>Title</th>
                        <th>Subtitle</th>
                        <th>Created</th>
                        <th>Updated</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($projects as $project): ?>
                        <tr>
                            <td><?= $this->escape($project['id']) ?></td>
                            <td>
                                <?php if (!empty($project['coverimagepath'])): ?>
                                    <img src="<?= $this->escape($project['coverimagepath']) ?>" alt="Cover" class="img-thumbnail" style="max-width: 100px; max-height: 60px;">
                                <?php else: ?>
                                    <span class="badge bg-secondary">No Image</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $this->escape($project['title']) ?></td>
                            <td><?= $this->escape($project['subtitle'] ?? '') ?></td>
                            <td><?= $this->escape(date('Y-m-d', strtotime($project['created_at']))) ?></td>
                            <td><?= $this->escape(date('Y-m-d', strtotime($project['updated_at'] ?? $project['created_at']))) ?></td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="/admin/projects/<?= $project['id'] ?>/edit" class="btn btn-outline-primary" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="/admin/projects/<?= $project['id'] ?>/gallery" class="btn btn-outline-info" title="Gallery">
                                        <i class="fas fa-images"></i>
                                    </a>
                                    <a href="/project/<?= $project['id'] ?>" target="_blank" class="btn btn-outline-success" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <button type="button" class="btn btn-outline-danger" title="Delete" 
                                            onclick="confirmDelete(<?= $project['id'] ?>, '<?= addslashes($project['title']) ?>')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Delete Confirmation Modal -->
        <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="deleteModalLabel">Confirm Delete</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        Are you sure you want to delete the project "<span id="projectTitle"></span>"?
                        <p class="text-danger mt-2">This action cannot be undone.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <form id="deleteForm" action="" method="post">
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
    
    // Delete confirmation
    function confirmDelete(id, title) {
        document.getElementById('projectTitle').textContent = title;
        document.getElementById('deleteForm').action = '/admin/projects/' + id + '/delete';
        
        var deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
        deleteModal.show();
    }
</script>