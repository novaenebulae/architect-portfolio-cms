<div class="container-fluid">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Create New Project</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <div class="btn-group me-2">
                <a href="/admin/projects" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Projects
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

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    <form action="/admin/projects/create" method="post" enctype="multipart/form-data">
                        <?= $this->csrf() ?>
                        
                        <div class="mb-3">
                            <label for="itemtype" class="form-label">Project Type</label>
                            <select class="form-select" id="itemtype" name="itemtype" required>
                                <option value="">Select a type...</option>
                                <option value="project">Project</option>
                                <option value="competition">Competition</option>
                                <option value="study">Study</option>
                                <option value="interior">Interior Design</option>
                                <option value="urban">Urban Planning</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="title" class="form-label">Title</label>
                            <input type="text" class="form-control" id="title" name="title" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="subtitle" class="form-label">Subtitle</label>
                            <input type="text" class="form-control" id="subtitle" name="subtitle">
                        </div>
                        
                        <div class="mb-3">
                            <label for="header" class="form-label">Header (Location, Year)</label>
                            <input type="text" class="form-control" id="header" name="header">
                        </div>
                        
                        <div class="mb-3">
                            <label for="footer" class="form-label">Footer (Additional Info)</label>
                            <input type="text" class="form-control" id="footer" name="footer">
                        </div>
                        
                        <div class="mb-3">
                            <label for="content" class="form-label">Content</label>
                            <textarea class="form-control" id="content" name="content" rows="6"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="metadata" class="form-label">Metadata (JSON)</label>
                            <textarea class="form-control" id="metadata" name="metadata" rows="4" placeholder='{"client": "Example Client", "area": "1200 m²", "budget": "1.5M €"}'></textarea>
                            <div class="form-text">Enter additional project details in JSON format.</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="coverimage" class="form-label">Cover Image</label>
                            <input class="form-control" type="file" id="coverimage" name="coverimage" accept="image/*">
                            <div class="form-text">Recommended size: 1200x800px. Will be automatically converted to WebP format.</div>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="reset" class="btn btn-outline-secondary me-md-2">Reset</button>
                            <button type="submit" class="btn btn-primary">Create Project</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Help</h5>
                </div>
                <div class="card-body">
                    <h6>Project Types</h6>
                    <ul>
                        <li><strong>Project:</strong> Completed architectural projects</li>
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
    });
</script>