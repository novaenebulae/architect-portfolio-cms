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
    return;
}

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
$title = $item['title'] ?? '';
$subtitle = $item['subtitle'] ?? '';
$content = $item['content'] ?? '';
$previewContent = truncateText(strip_tags($content), 150);
$hasExpandableContent = strlen(strip_tags($content)) > 150;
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
                    <?= $this->escape($previewContent) ?>
                </div>

                <!-- Full content (hidden by default) -->
                <div class="text-tile__full" style="display: none;">
                    <?php
                    // Try to use markdown partial, fall back to simple HTML output
                    try {
                        echo $this->partial('partials/markdown', ['content' => $content]);
                    } catch (Exception $e) {
                        // Fallback: output content with basic HTML processing
                        echo nl2br($this->escape($content));
                    }
                    ?>
                </div>
            <?php else: ?>
                <!-- Short content displayed directly -->
                <div class="text-tile__full">
                    <?php
                    // Try to use markdown partial, fall back to simple HTML output
                    try {
                        echo $this->partial('partials/markdown', ['content' => $content]);
                    } catch (Exception $e) {
                        // Fallback: output content with basic HTML processing
                        echo nl2br($this->escape($content));
                    }
                    ?>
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