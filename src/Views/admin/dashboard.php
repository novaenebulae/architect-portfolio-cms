<div class="container-fluid">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Dashboard</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <div class="btn-group me-2">
                <a href="/admin/projects/create" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-plus"></i> New Project
                </a>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row">
        <div class="col-md-4">
            <div class="card text-white bg-primary mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Projects</h5>
                            <h2 class="display-4"><?= $projectsCount ?? 0 ?></h2>
                        </div>
                        <i class="fas fa-project-diagram fa-3x"></i>
                    </div>
                    <p class="card-text">Total projects in your portfolio</p>
                    <a href="/admin/projects" class="btn btn-light btn-sm">Manage Projects</a>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card text-white bg-success mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Layout Items</h5>
                            <h2 class="display-4"><?= $layoutCount ?? 0 ?></h2>
                        </div>
                        <i class="fas fa-th-large fa-3x"></i>
                    </div>
                    <p class="card-text">Items arranged in your layout</p>
                    <a href="/admin/layout" class="btn btn-light btn-sm">Manage Layout</a>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card text-white bg-info mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Informations cabinet</h5>
                            <h2 class="display-4"><i class="fas fa-cog"></i></h2>
                        </div>
                        <i class="fas fa-sliders-h fa-3x"></i>
                    </div>
                    <p class="card-text">Gérer les informations de votre cabinet</p>
                    <a href="/admin/cabinet" class="btn btn-light btn-sm">Gérer les informations</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="list-group">
                        <a href="/admin/projects/create" class="list-group-item list-group-item-action">
                            <i class="fas fa-plus-circle me-2"></i> Create New Project
                        </a>
                        <a href="/admin/layout" class="list-group-item list-group-item-action">
                            <i class="fas fa-th me-2"></i> Organize Layout
                        </a>
                        <a href="/" target="_blank" class="list-group-item list-group-item-action">
                            <i class="fas fa-external-link-alt me-2"></i> View Public Site
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">System Information</h5>
                </div>
                <div class="card-body">
                    <ul class="list-group">
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            PHP Version
                            <span class="badge bg-primary rounded-pill"><?= phpversion() ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            SQLite Version
                            <span class="badge bg-primary rounded-pill"><?= $this->escape(SQLite3::version()['versionString'] ?? 'Unknown') ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            CMS Version
                            <span class="badge bg-primary rounded-pill">1.0.0</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Welcome Message for First Login -->
    <?php if (($projectsCount ?? 0) === 0): ?>
    <div class="row mt-4">
        <div class="col-12">
            <div class="alert alert-info">
                <h4 class="alert-heading">Welcome to Architect Portfolio CMS!</h4>
                <p>It looks like you're just getting started. Here are some steps to help you set up your portfolio:</p>
                <ol>
                    <li>Create your first project by clicking on "New Project" button</li>
                    <li>Upload images for your project in the project gallery</li>
                    <li>Organize your projects on the home page using the Layout manager</li>
                    <li>Configure your cabinet information in the Informations section</li>
                </ol>
                <p>Need help? Check out the documentation or contact support.</p>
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
</script>