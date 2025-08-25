<?php
/**
 * Project Tile Partial
 *
 * Renders a project tile for masonry layout
 * Expected variables: $project (array with project data)
 */

// Ensure we have the required data
if (!isset($project) || empty($project)) {
    return;
}

// Extract project data
$title = $project['title'] ?? '';
$subtitle = $project['subtitle'] ?? '';
$imageUrl = $project['image_url'] ?? $project['coverimagepath'] ?? null;
$projectId = $project['id'] ?? '';
?>

<article class="masonry-item masonry-item--project" data-project-id="<?= $projectId ?>">
    <div class="project-tile">
        <div class="project-tile__image-container">
            <?php if ($imageUrl): ?>
                <img src="<?= htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') ?>"
                     alt="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>"
                     class="project-tile__image"
                     loading="lazy">
            <?php else: ?>
                <div class="project-tile__placeholder">
                    <i class="fas fa-image"></i>
                </div>
            <?php endif; ?>

            <div class="project-tile__overlay">
                <div class="project-tile__info">
                    <h3 class="project-tile__title"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h3>
                    <?php if (!empty($subtitle)): ?>
                        <p class="project-tile__subtitle"><?= htmlspecialchars($subtitle, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if ($projectId): ?>
            <a href="/project/<?= $projectId ?>" class="project-tile__link" aria-label="View project: <?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>"></a>
        <?php endif; ?>
    </div>
</article>