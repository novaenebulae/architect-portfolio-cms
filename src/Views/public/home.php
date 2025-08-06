<div class="container">
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="display-4">Architect Portfolio</h1>
            <p class="lead">Discover our architectural projects showcasing innovation, sustainability, and timeless design.</p>
        </div>
    </div>

    <?php if (empty($projects)): ?>
        <div class="row">
            <div class="col-12">
                <div class="alert alert-info">
                    <p>No projects available yet. Check back soon!</p>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- Masonry grid -->
        <div class="row masonry-grid">
            <!-- Grid sizer for Masonry -->
            <div class="col-sm-6 col-md-4 col-lg-3 grid-sizer"></div>
            
            <?php foreach ($projects as $project): ?>
                <div class="col-sm-6 col-md-4 col-lg-3 grid-item">
                    <div class="card">
                        <?php if (!empty($project['coverimagepath'])): ?>
                            <img src="<?= $this->escape($project['coverimagepath']) ?>" class="card-img-top" alt="<?= $this->escape($project['title']) ?>">
                        <?php else: ?>
                            <div class="card-img-top bg-light d-flex align-items-center justify-content-center">
                                <span class="text-muted">No image</span>
                            </div>
                        <?php endif; ?>
                        
                        <div class="card-body">
                            <h5 class="card-title"><?= $this->escape($project['title']) ?></h5>
                            
                            <?php if (!empty($project['subtitle'])): ?>
                                <h6 class="card-subtitle mb-2 text-muted"><?= $this->escape($project['subtitle']) ?></h6>
                            <?php endif; ?>
                            
                            <?php if (!empty($project['header'])): ?>
                                <p class="card-text small"><?= $this->escape($project['header']) ?></p>
                            <?php endif; ?>
                            
                            <a href="/project/<?= $project['id'] ?>" class="btn btn-sm btn-outline-primary">View Project</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Welcome message for initial setup -->
<?php if (empty($projects)): ?>
<div class="container mt-5">
    <div class="row">
        <div class="col-md-8 offset-md-2">
            <div class="card">
                <div class="card-body">
                    <h2 class="card-title">Welcome to Architect Portfolio CMS</h2>
                    <p class="card-text">
                        This is a custom CMS designed specifically for architect portfolios. It allows you to showcase your architectural projects in a beautiful masonry layout.
                    </p>
                    <h3>Getting Started</h3>
                    <p>To start adding projects, you need to:</p>
                    <ol>
                        <li>Log in to the admin panel</li>
                        <li>Create your first project</li>
                        <li>Upload images for your project</li>
                        <li>Organize your projects on the home page</li>
                    </ol>
                    <p>
                        <a href="/auth/login" class="btn btn-primary">Go to Admin Panel</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>