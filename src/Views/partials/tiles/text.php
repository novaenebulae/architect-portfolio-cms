<?php
/**
 * Text Tile Partial for Masonry Layout
 * Displays text content with expand/collapse functionality
 *
 * Expected variables:
 * - $item: Array with text tile data (id, title, subtitle, content, etc.)
 */

// Ensure we have required data
if (!isset($item) || empty($item)) {
    echo '<div class="masonry-item masonry-item--text"><p>Erreur: Aucune donnée fournie</p></div>';
    return;
}

// Extract item data
$itemId = $item['id'] ?? 'unknown';
$title = $item['title'] ?? '';
$content = $item['content'] ?? '';

// Helper function to truncate text
if (!function_exists('truncateText')) {
    function truncateText($text, $length = 150, $suffix = '...') {
        if (strlen($text) <= $length) {
            return $text;
        }
        return substr($text, 0, $length) . $suffix;
    }
}

// Prepare content
$tileId = $item['id'] ?? uniqid('tile_');
$subtitle = $item['subtitle'] ?? '';

$processedContent = '';
if (!empty($content)) {
    // Get processed content from markdown partial
    $processedContent = $this->partial('partials/markdown', ['content' => $content]);

    if (empty($processedContent)) {
        // Fallback if markdown processing fails
        $processedContent = nl2br(htmlspecialchars($content, ENT_QUOTES, 'UTF-8'));
    }
} else {
    $processedContent = '<p><em>Aucun contenu disponible</em></p>';
}

$previewContent = truncateText(strip_tags($processedContent), 150);
$hasExpandableContent = strlen(strip_tags($processedContent)) > 150;
?>

<div class="masonry-item masonry-item--text"
     data-tile-type="text"
     data-tile-id="<?= $this->escape($tileId) ?>">
    <article class="text-tile">
        <?php if (!empty($title) || !empty($subtitle)): ?>
            <header class="text-tile__header">
                <?php if (!empty($title)): ?>
                    <h3 class="text-tile__title"><?= $this->escape($title) ?></h3>
                <?php endif; ?>

                <?php if (!empty($subtitle)): ?>
                    <p class="text-tile__subtitle"><?= $this->escape($subtitle) ?></p>
                <?php endif; ?>
            </header>
        <?php endif; ?>

        <div class="text-tile__content">
            <?php if ($hasExpandableContent): ?>
                <!-- Preview content (truncated) -->
                <div class="text-tile__preview">
                    <?= $previewContent ?>
                </div>

                <!-- Full content (hidden by default) -->
                <div class="text-tile__full" style="display: none;">
                    <?= $processedContent ?>
                </div>
            <?php else: ?>
                <!-- Short content displayed directly -->
                <div class="text-tile__full">
                    <?= $processedContent ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($hasExpandableContent): ?>
            <button class="text-tile__toggle"
                    data-action="expand"
                    aria-expanded="false"
                    aria-label="Lire plus"
                    aria-controls="tile-content-<?= $this->escape($tileId) ?>">
                <i class="fas fa-chevron-down" aria-hidden="true"></i>
            </button>
        <?php endif; ?>
    </article>
</div>