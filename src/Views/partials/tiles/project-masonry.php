<?php
/**
 * Project Tile Partial for Masonry Layout
 * Displays project with hover information and navigation
 * 
 * Expected variables:
 * - $project: Array with project data (id, title, subtitle, image_url, etc.)
 */

// Ensure we have required data
if (!isset($project) || empty($project)) {
    return;
}

// Prepare project data
$projectId = $project['id'] ?? '';
$title = $project['title'] ?? 'Untitled Project';
$subtitle = $project['subtitle'] ?? '';
$imageUrl = $project['image_url'] ?? null;
$header = $project['header'] ?? '';
$footer = $project['footer'] ?? '';
$description = $project['description'] ?? '';

// Determine tile height based on content
$heightClass = 'masonry-item--height-medium';
if (!empty($imageUrl)) {
    $heightClass = 'masonry-item--height-large';
} elseif (strlen($title . $subtitle . $description) > 200) {
    $heightClass = 'masonry-item--height-large';
}
?>

<div class="masonry-item masonry-item--project <?= $heightClass ?>" 
     data-tile-type="project" 
     data-project-id="<?= $this->escape($projectId) ?>">
    <article class="project-tile">
        <div class="project-tile__image-container">
            <?php if (!empty($imageUrl)): ?>
                <img src="<?= $this->escape($imageUrl) ?>" 
                     alt="<?= $this->escape($title) ?>" 
                     class="project-tile__image"
                     loading="lazy" />
            <?php else: ?>
                <div class="project-tile__placeholder">
                    <i class="fas fa-image" aria-hidden="true"></i>
                </div>
            <?php endif; ?>
            
            <div class="project-tile__overlay">
                <div class="project-tile__info">
                    <h4 class="project-tile__title"><?= $this->escape($title) ?></h4>
                    
                    <?php if (!empty($subtitle)): ?>
                        <p class="project-tile__subtitle"><?= $this->escape($subtitle) ?></p>
                    <?php endif; ?>
                    
                    <?php if (!empty($header)): ?>
                        <p class="project-tile__category"><?= $this->escape($header) ?></p>
                    <?php endif; ?>
                    
                    <?php if (!empty($footer)): ?>
                        <p class="project-tile__location"><?= $this->escape($footer) ?></p>
                    <?php endif; ?>
                    
                    <?php if (!empty($description)): ?>
                        <p class="project-tile__description">
                            <?= $this->escape(substr($description, 0, 100)) ?><?= strlen($description) > 100 ? '...' : '' ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <a href="/project/<?= $this->escape($projectId) ?>" 
           class="project-tile__link" 
           aria-label="View project: <?= $this->escape($title) ?>">
        </a>
    </article>
</div>