<?php
/**
 * Text Tile Partial
 * 
 * Renders a text tile with safe HTML content
 * Expected variables: $item (array with title, subtitle, content, etc.)
 */

// Ensure we have the required data
if (!isset($item) || empty($item)) {
    return;
}

// Extract tile data
$title = $item['title'] ?? '';
$subtitle = $item['subtitle'] ?? '';
$content = $item['content'] ?? '';
$width = $item['width'] ?? 'full'; // For future enhancement

// Additional CSS classes based on width
$widthClass = $width === 'half' ? 'tile-half-width' : 'tile-full-width';
?>

<article class="tile tile-text <?= $widthClass ?>" data-tile-id="<?= $item['id'] ?? '' ?>">
    <?php if (!empty($title)): ?>
        <header class="tile-header">
            <h3 class="tile-title"><?= $this->escape($title) ?></h3>
            <?php if (!empty($subtitle)): ?>
                <p class="tile-subtitle"><?= $this->escape($subtitle) ?></p>
            <?php endif; ?>
        </header>
    <?php endif; ?>

    <?php if (!empty($content)): ?>
        <div class="tile-content">
            <?= $this->partial('markdown', ['content' => $content]) ?>
        </div>
    <?php endif; ?>
</article>