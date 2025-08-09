<div class="container-fluid">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2"><?= isset($project) ? 'Edit Project' : 'Create New Project' ?></h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <div class="btn-group me-2">
                <a href="/admin/projects" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Projects
                </a>
                <?php if (isset($project) && !empty($project['id'])): ?>
                    <a href="/project/<?= $this->escape($project['id']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-eye"></i> View Project
                    </a>
                <?php endif; ?>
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

    <?php if (isset($project) && empty($project)): ?>
        <div class="alert alert-warning">
            <h4 class="alert-heading">Project Not Found</h4>
            <p>The requested project could not be found. <a href="/admin/projects">Return to projects list</a>.</p>
        </div>
    <?php else: ?>
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-body">
                        <?php
                        $isEdit = isset($project);
                        // CORRECTION: Revenir aux routes existantes
                        if ($isEdit) {
                            $formAction = "/admin/projects/{$this->escape($project['id'])}/edit";
                        } else {
                            $formAction = "/admin/projects/create";
                        }
                        ?>
                        <form action="<?= $formAction ?>" method="POST" enctype="multipart/form-data">
                            <?= $this->csrf() ?>

                            <div class="mb-3">
                                <label for="itemtype" class="form-label">Project Type</label>
                                <select class="form-select" id="itemtype" name="itemtype" required>
                                    <option value="">Select a type...</option>
                                    <option value="project" <?= ($isEdit && $project['itemtype'] === 'project') ? 'selected' : '' ?>>Project</option>
                                    <option value="event" <?= ($isEdit && $project['itemtype'] === 'event') ? 'selected' : '' ?>>Event</option>
                                    <option value="competition" <?= ($isEdit && $project['itemtype'] === 'competition') ? 'selected' : '' ?>>Competition</option>
                                    <option value="study" <?= ($isEdit && $project['itemtype'] === 'study') ? 'selected' : '' ?>>Study</option>
                                    <option value="interior" <?= ($isEdit && $project['itemtype'] === 'interior') ? 'selected' : '' ?>>Interior Design</option>
                                    <option value="urban" <?= ($isEdit && $project['itemtype'] === 'urban') ? 'selected' : '' ?>>Urban Planning</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="title" class="form-label">Title</label>
                                <input type="text" class="form-control" id="title" name="title" value="<?= $isEdit ? $this->escape($project['title']) : '' ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="subtitle" class="form-label">Subtitle</label>
                                <input type="text" class="form-control" id="subtitle" name="subtitle" value="<?= $isEdit ? $this->escape($project['subtitle'] ?? '') : '' ?>">
                            </div>

                            <div class="mb-3">
                                <label for="header" class="form-label">Header (Location, Year)</label>
                                <input type="text" class="form-control" id="header" name="header" value="<?= $isEdit ? $this->escape($project['header'] ?? '') : '' ?>">
                            </div>

                            <div class="mb-3">
                                <label for="footer" class="form-label">Footer (Additional Info)</label>
                                <input type="text" class="form-control" id="footer" name="footer" value="<?= $isEdit ? $this->escape($project['footer'] ?? '') : '' ?>">
                            </div>

                            <div class="mb-3">
                                <label for="content" class="form-label">Content</label>
                                <textarea class="form-control" id="content" name="content" rows="6"><?= $isEdit ? $this->escape($project['content'] ?? '') : '' ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="metadata" class="form-label">Metadata (JSON)</label>
                                <textarea class="form-control" id="metadata" name="metadata" rows="4" placeholder='<?= !$isEdit ? '{"client": "Example Client", "area": "1200 m²", "budget": "1.5M €"}' : '' ?>'><?= $isEdit ? $this->escape($project['metadata'] ?? '') : '' ?></textarea>
                                <div class="form-text">Enter additional project details in JSON format.</div>
                            </div>

                            <div class="mb-3">
                                <label for="coverimage" class="form-label">Cover Image</label>
                                <?php if ($isEdit && !empty($project['coverimagepath'])): ?>
                                    <div class="mb-2">
                                        <img src="<?= $this->escape($project['coverimagepath']) ?>" alt="Current cover image" class="img-thumbnail" style="max-width: 200px;">
                                        <div class="form-text">Current cover image</div>
                                    </div>
                                <?php endif; ?>
                                <input class="form-control" type="file" id="coverimage" name="coverimage" accept="image/*">
                                <div class="form-text">
                                    <?php if ($isEdit): ?>
                                        Upload a new image to replace the current one. Leave empty to keep the current image.
                                    <?php else: ?>
                                        Recommended size: 1200x800px. Will be automatically converted to WebP format.
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <?php if ($isEdit): ?>
                                    <a href="/admin/projects" class="btn btn-outline-secondary me-md-2">Cancel</a>
                                    <button type="submit" class="btn btn-primary">Update Project</button>
                                <?php else: ?>
                                    <button type="reset" class="btn btn-outline-secondary me-md-2">Reset</button>
                                    <button type="submit" class="btn btn-primary">Create Project</button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <?php if ($isEdit): ?>
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Project Details</h5>
                        </div>
                        <div class="card-body">
                            <p><strong>ID:</strong> <?= $this->escape($project['id']) ?></p>
                            <p><strong>Created:</strong> <?= $this->escape(date('Y-m-d H:i', strtotime($project['created_at']))) ?></p>
                            <p><strong>Last Updated:</strong> <?= $this->escape(date('Y-m-d H:i', strtotime($project['updated_at'] ?? $project['created_at']))) ?></p>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Help</h5>
                    </div>
                    <div class="card-body">
                        <h6>Project Types</h6>
                        <ul>
                            <li><strong>Project:</strong> Completed architectural projects</li>
                            <li><strong>Event:</strong> Exhibitions, conferences, and other events</li>
                            <li><strong>Competition:</strong> Competition entries</li>
                            <li><strong>Study:</strong> Architectural studies or research</li>
                            <li><strong>Interior:</strong> Interior design projects</li>
                            <li><strong>Urban:</strong> Urban planning projects</li>
                        </ul>

                        <h6>Metadata Format</h6>
                        <p>Use JSON format to add structured data like:</p>
                        <pre class="bg-light p-2">
{
  "client": "Client Name",
  "area": "1200 m²",
  "budget": "1.5M €",
  "status": "Completed",
  "year": "2023"
}
                        </pre>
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

    // Basic form validation
    document.querySelector('form').addEventListener('submit', function(e) {
        const title = document.getElementById('title').value.trim();
        const itemtype = document.getElementById('itemtype').value;

        if (!title || !itemtype) {
            e.preventDefault();
            alert('Please fill in all required fields.');
        }

        // Basic JSON validation for metadata
        const metadata = document.getElementById('metadata').value.trim();
        if (metadata) {
            try {
                JSON.parse(metadata);
            } catch (error) {
                e.preventDefault();
                alert('Metadata must be valid JSON. Error: ' + error.message);
            }
        }
    });
</script>