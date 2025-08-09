<!-- Dans src/Views/public/home.php -->
<div class="hero-section bg-light py-5">
    <div class="container">
        <div class="row">
            <div class="col-lg-8 mx-auto text-center">
                <h1 class="display-4">Architecture Portfolio</h1>
                <p class="lead">Discover our architectural projects showcasing innovation, sustainability, and timeless design.</p>
            </div>
        </div>
    </div>
</div>

<div class="container my-5">
    <?php if (empty($projects)): ?>
        <div class="text-center">
            <h3>No projects available yet. Check back soon!</h3>
        </div>
    <?php else: ?>
        <div class="row">
            <?php foreach ($projects as $project): ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card h-100">
                        <?php if (!empty($project['image_url'])): ?>
                            <img src="<?= $project['image_url'] ?>"
                                 class="card-img-top"
                                 alt="<?= $this->escape($project['title']) ?>"
                                 style="height: 250px; object-fit: cover;">
                        <?php else: ?>
                            <div class="card-img-top bg-light d-flex align-items-center justify-content-center"
                                 style="height: 250px;">
                                <span class="text-muted">No Image</span>
                            </div>
                        <?php endif; ?>

                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?= $this->escape($project['title']) ?></h5>

                            <?php if (!empty($project['subtitle'])): ?>
                                <p class="card-text text-muted"><?= $this->escape($project['subtitle']) ?></p>
                            <?php endif; ?>

                            <?php if (!empty($project['header'])): ?>
                                <p class="card-text small">
                                    <strong>Category:</strong> <?= $this->escape($project['header']) ?>
                                </p>
                            <?php endif; ?>

                            <div class="mt-auto">
                                <a href="/project/<?= $project['id'] ?>" class="btn btn-primary">View Project</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Additional info section -->
<div class="bg-light py-5">
    <div class="container">
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <h2 class="text-center mb-4">About This Portfolio</h2>
                <p class="text-center">
                    This is a custom CMS designed specifically for architect portfolios.
                    It allows you to showcase your architectural projects in a beautiful masonry layout.
                </p>

                <?php if (empty($projects)): ?>
                    <div class="alert alert-info">
                        <h5>To start adding projects, you need to:</h5>
                        <ol>
                            <li>Log in to the admin panel</li>
                            <li>Create your first project</li>
                            <li>Upload images to showcase your work</li>
                        </ol>
                        <a href="/auth/login" class="btn btn-primary">Go to Admin Panel</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
