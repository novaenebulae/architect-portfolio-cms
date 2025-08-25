<main class="masonry-page">
    <div class="masonry-container">

        <!-- Logo Tile -->
        <?php if (!empty($cabinet_info)): ?>
            <article class="masonry-item masonry-item--logo" data-cabinet-info="<?= $this->escape(json_encode($cabinet_info)) ?>">
                <div class="logo-tile">
                    <div class="logo-tile__content">
                        <div class="logo-tile__logo-section">
                            <a href="/" class="logo-tile__link">
                                <div class="logo-tile__image">
                                    <?php if (!empty($cabinet_info['logo_url'])): ?>
                                        <img src="<?= $this->escape($cabinet_info['logo_url']) ?>" alt="<?= $this->escape($cabinet_info['name'] ?? 'Logo') ?>">
                                    <?php else: ?>
                                        <img src="/public/assets/logo.png" alt="<?= $this->escape($cabinet_info['name'] ?? 'Logo') ?>" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                        <div class="logo-tile__placeholder" style="display: none;">
                                            <i class="fas fa-building"></i>
                                            <span><?= $this->escape($cabinet_info['name'] ?? 'Architecture Studio') ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </a>
                        </div>

                        <div class="logo-tile__contact-section" style="display: none;">
                            <div class="logo-tile__contact-info">
                                <?php if (!empty($cabinet_info['basic']['name'])): ?>
                                    <h3 class="contact-info__name"><?= $this->escape($cabinet_info['basic']['name']) ?></h3>
                                <?php endif; ?>

                                <?php if (!empty($cabinet_info['contact']['address'])): ?>
                                    <p class="contact-info__address">
                                        <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
                                        <?php if (is_array($cabinet_info['contact']['address'])): ?>
                                            <?= $this->escape(implode(', ', array_filter([
                                                    $cabinet_info['contact']['address']['street'] ?? '',
                                                    $cabinet_info['contact']['address']['city'] ?? '',
                                                    $cabinet_info['contact']['address']['postal_code'] ?? ''
                                            ]))) ?>
                                        <?php else: ?>
                                            <?= $this->escape($cabinet_info['contact']['address']) ?>
                                        <?php endif; ?>
                                    </p>
                                <?php endif; ?>

                                <?php if (!empty($cabinet_info['contact']['phone'])): ?>
                                    <p class="contact-info__phone">
                                        <i class="fas fa-phone" aria-hidden="true"></i>
                                        <a href="tel:<?= $this->escape($cabinet_info['contact']['phone']) ?>"><?= $this->escape($cabinet_info['contact']['phone']) ?></a>
                                    </p>
                                <?php endif; ?>

                                <?php if (!empty($cabinet_info['contact']['email'])): ?>
                                    <p class="contact-info__email">
                                        <i class="fas fa-envelope" aria-hidden="true"></i>
                                        <a href="mailto:<?= $this->escape($cabinet_info['contact']['email']) ?>"><?= $this->escape($cabinet_info['contact']['email']) ?></a>
                                    </p>
                                <?php endif; ?>

                                <?php if (!empty($cabinet_info['presentation']['about']['fr'])): ?>
                                    <div class="contact-info__description">
                                        <?= nl2br($this->escape($cabinet_info['presentation']['about']['fr'])) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="logo-tile__contact-trigger" data-action="toggle-contact">
                        CONTACT
                    </div>
                </div>
            </article>
        <?php endif; ?>

        <!-- Layout Tiles (from database layout table) -->
        <?php if (!empty($layout_tiles)): ?>
            <?php foreach ($layout_tiles as $layoutTile): ?>
                <?php if ($layoutTile['itemtype'] === 'text' && !empty($layoutTile['item_data'])): ?>
                    <?= $this->partial('partials/tiles/text', ['item' => $layoutTile['item_data']]) ?>

                <?php elseif ($layoutTile['itemtype'] === 'project' && !empty($layoutTile['item_data'])): ?>
                    <?= $this->partial('partials/tiles/project', ['project' => $layoutTile['item_data']]) ?>

                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>

        <!-- Additional Projects (not in specific layout) -->
        <?php if (!empty($projects)): ?>
            <?php foreach ($projects as $project): ?>
                <!-- Check if this project is already displayed via layout -->
                <?php
                $alreadyDisplayed = false;
                if (!empty($layout_tiles)) {
                    foreach ($layout_tiles as $layoutTile) {
                        if ($layoutTile['itemtype'] === 'project' &&
                                !empty($layoutTile['itemid']) &&
                                $layoutTile['itemid'] == $project['id']) {
                            $alreadyDisplayed = true;
                            break;
                        }
                    }
                }
                ?>

                <?php if (!$alreadyDisplayed): ?>
                    <?= $this->partial('partials/tiles/project', ['project' => $project]) ?>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>

        <!-- Additional Text Items (not in specific layout) -->
        <?php if (!empty($text_items)): ?>
            <?php foreach ($text_items as $textItem): ?>
                <!-- Check if this text item is already displayed via layout -->
                <?php
                $alreadyDisplayed = false;
                if (!empty($layout_tiles)) {
                    foreach ($layout_tiles as $layoutTile) {
                        if ($layoutTile['itemtype'] === 'text' &&
                                !empty($layoutTile['itemid']) &&
                                $layoutTile['itemid'] == $textItem['id']) {
                            $alreadyDisplayed = true;
                            break;
                        }
                    }
                }
                ?>

                <?php if (!$alreadyDisplayed): ?>
                    <?= $this->partial('partials/tiles/text', ['item' => $textItem]) ?>
                <?php endif; ?>
            <?php endforeach; ?>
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

                    // Logo tile contact functionality is now handled by LogoTile component
                    // Remove custom logic as it's now integrated with masonry system
                });
            } else {
                console.error('MasonryController not found');
            }
        } else {
            console.error('Masonry container not found');
        }
    });
</script>