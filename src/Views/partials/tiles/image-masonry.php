<?php
/**
 * Image Tile Partial for Masonry Layout
 * Displays project images with full-screen capability
 * 
 * Expected variables:
 * - $image: Array with image data (id, filename, urls, description, etc.)
 * - $imageIndex: Integer index for gallery navigation (optional)
 */

// Ensure we have required data
if (!isset($image) || empty($image)) {
    return;
}

// Prepare image data
$imageId = $image['id'] ?? uniqid('img_');
$filename = $image['filename'] ?? '';
$imageIndex = $imageIndex ?? 0;
$description = $image['description'] ?? '';
$alt = $image['alt'] ?? $description ?? $filename;

// Get image URLs with fallbacks
$mediumUrl = $image['urls']['medium'] ?? $image['medium_url'] ?? $image['path'] ?? '';
$originalUrl = $image['urls']['original'] ?? $image['original_url'] ?? $image['path'] ?? '';
$thumbUrl = $image['urls']['thumb'] ?? $image['thumbnail'] ?? $mediumUrl;

// Use WebP if available
$webpMediumUrl = $image['urls']['medium_webp'] ?? null;
$webpOriginalUrl = $image['urls']['original_webp'] ?? null;

// Determine tile height - make images more dynamic
$heightClass = 'masonry-item--height-medium';
if (isset($image['height']) && isset($image['width'])) {
    $aspectRatio = $image['height'] / $image['width'];
    if ($aspectRatio > 1.5) {
        $heightClass = 'masonry-item--height-large';
    } elseif ($aspectRatio < 0.75) {
        $heightClass = 'masonry-item--height-small';
    }
}
?>

<div class="masonry-item masonry-item--image <?= $heightClass ?>" 
     data-tile-type="image" 
     data-image-id="<?= $this->escape($imageId) ?>"
     data-image-index="<?= $imageIndex ?>">
    <div class="image-tile">
        <div class="image-tile__container">
            <?php if (!empty($mediumUrl)): ?>
                <picture>
                    <?php if ($webpMediumUrl): ?>
                        <source srcset="<?= $this->escape($webpMediumUrl) ?>" type="image/webp">
                    <?php endif; ?>
                    <img src="<?= $this->escape($mediumUrl) ?>" 
                         alt="<?= $this->escape($alt) ?>"
                         class="image-tile__image"
                         loading="lazy"
                         data-original="<?= $this->escape($originalUrl) ?>"
                         data-original-webp="<?= $this->escape($webpOriginalUrl) ?>" />
                </picture>
            <?php else: ?>
                <!-- Fallback placeholder -->
                <div class="image-tile__placeholder">
                    <i class="fas fa-image" aria-hidden="true"></i>
                    <span class="sr-only">Image not available</span>
                </div>
            <?php endif; ?>
            
            <div class="image-tile__overlay">
                <button class="image-tile__fullscreen" 
                        aria-label="View full size image"
                        title="Click to view full size">
                    <i class="fas fa-expand" aria-hidden="true"></i>
                </button>
            </div>
        </div>
        
        <?php if (!empty($description)): ?>
            <div class="image-tile__info" style="display: none;">
                <h4 class="image-tile__title"><?= $this->escape($filename) ?></h4>
                <p class="image-tile__description"><?= $this->escape($description) ?></p>
            </div>
        <?php endif; ?>
    </div>
</div>