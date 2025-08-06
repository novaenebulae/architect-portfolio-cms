<div class="container">
    <div class="row mb-4">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="/">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= $this->escape($project['title']) ?></li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <!-- Project main image -->
            <?php if (!empty($project['coverimagepath'])): ?>
                <div class="project-image mb-4">
                    <img src="<?= $this->escape($project['coverimagepath']) ?>" class="img-fluid rounded" alt="<?= $this->escape($project['title']) ?>">
                </div>
            <?php endif; ?>

            <!-- Project title and subtitle -->
            <h1 class="project-title"><?= $this->escape($project['title']) ?></h1>
            
            <?php if (!empty($project['subtitle'])): ?>
                <h2 class="project-subtitle text-muted mb-4"><?= $this->escape($project['subtitle']) ?></h2>
            <?php endif; ?>

            <!-- Project content -->
            <?php if (!empty($project['content'])): ?>
                <div class="project-content mb-4">
                    <?= $project['content'] ?>
                </div>
            <?php endif; ?>

            <!-- Project gallery link -->
            <div class="mb-5">
                <a href="/project/<?= $project['id'] ?>/gallery" class="btn btn-outline-primary">View Gallery</a>
            </div>
        </div>

        <div class="col-md-4">
            <!-- Project metadata -->
            <div class="card mb-4">
                <div class="card-header">
                    Project Details
                </div>
                <div class="card-body">
                    <?php if (!empty($project['header'])): ?>
                        <p class="card-text"><strong>Category:</strong> <?= $this->escape($project['header']) ?></p>
                    <?php endif; ?>

                    <?php if (!empty($project['footer'])): ?>
                        <p class="card-text"><strong>Location:</strong> <?= $this->escape($project['footer']) ?></p>
                    <?php endif; ?>

                    <?php if (!empty($project['metadata'])): ?>
                        <?php foreach ($project['metadata'] as $key => $value): ?>
                            <?php if (!empty($value)): ?>
                                <p class="card-text"><strong><?= $this->escape(ucfirst($key)) ?>:</strong> <?= $this->escape($value) ?></p>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Related projects -->
            <?php if (!empty($relatedProjects)): ?>
                <div class="card">
                    <div class="card-header">
                        Related Projects
                    </div>
                    <div class="card-body">
                        <div class="list-group">
                            <?php foreach ($relatedProjects as $relatedProject): ?>
                                <a href="/project/<?= $relatedProject['id'] ?>" class="list-group-item list-group-item-action">
                                    <?= $this->escape($relatedProject['title']) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
    .project-title {
        font-size: 2.5rem;
        margin-bottom: 0.5rem;
    }
    
    .project-subtitle {
        font-size: 1.5rem;
        font-weight: 300;
    }
    
    .project-content {
        line-height: 1.8;
    }
    
    .project-image img {
        max-height: 500px;
        width: auto;
        object-fit: cover;
    }
</style>