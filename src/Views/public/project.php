<div class="masonry-page masonry-page--project">
    <!-- Logo Tile (for navigation) -->
    <?= $this->partial('partials/tiles/logo', ['cabinet' => $cabinet ?? []]) ?>

    <!-- Project Images as Tiles -->
    <?php if (!empty($projectImages)): ?>
        <?php foreach ($projectImages as $image): ?>
            <?= $this->partial('partials/tiles/image-masonry', ['image' => $image]) ?>
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- Layout Items (text tiles, etc.) -->
    <?php if (!empty($layoutItems)): ?>
        <?php foreach ($layoutItems as $layoutItem): ?>
            <?php if ($layoutItem['itemtype'] === 'text'): ?>
                <?= $this->partial('partials/tiles/text-masonry', ['item' => $layoutItem]) ?>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Image Viewer -->
<?= $this->partial('partials/image-viewer', ['projectImages' => $projectImages ?? []]) ?>

<!-- Initialize Masonry -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const container = document.querySelector('.masonry-page');
        if (container) {
            window.masonryController = new MasonryController(container, {
                projectMode: true,
                images: <?= json_encode($projectImages ?? []) ?>
            });
        }
    });
</script>