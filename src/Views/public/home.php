<main class="masonry-page">
    <div class="masonry-container">

        <!-- Logo Tile -->
        <?= $this->partial('partials/tiles/logo', ['cabinet' => $cabinet_info ?? []]) ?>

        <!-- Layout Tiles (all homepage content) -->
        <?php if (!empty($layout_tiles)): ?>
            <?php foreach ($layout_tiles as $layoutTile): ?>
                <?php if (!empty($layoutTile['item_data'])): ?>
                    <?php if ($layoutTile['itemtype'] === 'text'): ?>
                        <?= $this->partial('partials/tiles/text', ['item' => $layoutTile['item_data']]) ?>
                    <?php elseif ($layoutTile['itemtype'] === 'project'): ?>
                        <?= $this->partial('partials/tiles/project', ['project' => $layoutTile['item_data']]) ?>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="masonry-item">
                <p>No content configured for homepage. Please add layout items in admin.</p>
            </div>
        <?php endif; ?>

    </div>
</main>

<!-- Debug information (remove in production) -->
<?php if (defined('APP_DEBUG') && APP_DEBUG): ?>
    <div style="position: fixed; bottom: 10px; right: 10px; background: rgba(0,0,0,0.8); color: white; padding: 10px; border-radius: 5px; font-size: 12px; max-width: 300px; z-index: 9999;">
        <strong>Debug Info:</strong><br>
        Layout tiles: <?= count($layout_tiles ?? []) ?><br>
        Projects: <?= count($projects ?? []) ?><br>
        Text items: <?= count($text_items ?? []) ?><br>
        Cabinet info: <?= !empty($cabinet_info) ? 'Available' : 'None' ?><br>
        <?php if (!empty($cabinet_info)): ?>
            Cabinet name: <?= $cabinet_info['basic']['name'] ?? 'N/A' ?><br>
            Logo URL: <?= $cabinet_info['logo_url'] ?? 'Default' ?><br>
        <?php endif; ?>
    </div>
<?php endif; ?>

<script>
    // Initialize masonry when DOM is ready
    document.addEventListener('DOMContentLoaded', function() {
        console.log('DOM loaded, initializing masonry...');

        const container = document.querySelector('.masonry-container');
        if (container) {
            // Initialize masonry controller first
            if (typeof MasonryController !== 'undefined') {
                window.masonryController = new MasonryController(container);

                // Wait for masonry to be initialized, then setup logo tile integration
                container.addEventListener('masonry:initialized', function() {
                    console.log('Masonry initialized, setting up logo tile integration');

                });
            } else {
                console.error('MasonryController not found');
            }
        } else {
            console.error('Masonry container not found');
        }
    });
</script>