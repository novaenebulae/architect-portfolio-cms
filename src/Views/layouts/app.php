<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Architect Portfolio' ?></title>

    <!-- SEO Meta Tags -->
    <meta name="description" content="<?= $description ?? 'Professional architect portfolio showcasing innovative design and construction projects' ?>">
    <meta name="keywords" content="architecture, design, construction, portfolio, projects">
    <meta name="author" content="<?= $architect_name ?? 'Architect' ?>">

    <!-- Open Graph Meta Tags -->
    <meta property="og:title" content="<?= $title ?? 'Architect Portfolio' ?>">
    <meta property="og:description" content="<?= $description ?? 'Professional architect portfolio' ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= $current_url ?? '' ?>">

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">

    <!-- Preconnect to external domains for performance -->
    <link rel="preconnect" href="https://unpkg.com">
    <link rel="preconnect" href="https://cdnjs.cloudflare.com">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Playfair+Display:wght@400;500;600&display=swap" rel="stylesheet">

    <!-- Masonry.js Library -->
    <script src="https://unpkg.com/masonry-layout@4.2.2/dist/masonry.pkgd.min.js" defer></script>

    <!-- Masonry CSS Files -->
    <link rel="stylesheet" href="/public/css/masonry-base.css">
    <link rel="stylesheet" href="/public/css/masonry-components.css">
    <link rel="stylesheet" href="/public/css/masonry-animations.css">
    <link rel="stylesheet" href="/public/css/masonry-responsive.css">
    <link rel="stylesheet" href="/public/css/masonry-theme.css">
</head>
<body>
<!-- Skip to main content for accessibility -->
<a href="#main-content" class="sr-only sr-only-focusable">Skip to main content</a>

<!-- Hidden admin login link for accessibility -->
<div style="position: absolute; left: -9999px;">
    <a href="/auth/login" aria-label="Admin login">Admin Login</a>
</div>

<!-- Main Content -->
<div id="main-content" role="main">
    <!-- Flash Messages -->
    <?php if (isset($this) && method_exists($this, 'hasFlash') && $this->hasFlash('success')): ?>
        <div class="alert alert-success" role="alert" aria-live="polite">
            <i class="fas fa-check-circle" aria-hidden="true"></i>
            <?= isset($this) && method_exists($this, 'escape') ? $this->escape($this->flash('success')) : htmlspecialchars($this->flash('success')) ?>
        </div>
    <?php endif; ?>

    <?php if (isset($this) && method_exists($this, 'hasFlash') && $this->hasFlash('error')): ?>
        <div class="alert alert-danger" role="alert" aria-live="assertive">
            <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
            <?= isset($this) && method_exists($this, 'escape') ? $this->escape($this->flash('error')) : htmlspecialchars($this->flash('error')) ?>
        </div>
    <?php endif; ?>

    <!-- Page Content -->
    <?= $content ?? '' ?>
</div>

<!-- Masonry JavaScript Components (load before controller) -->
<script src="/public/js/components/text-tile.js" defer></script>
<script src="/public/js/components/project-tile.js" defer></script>
<script src="/public/js/components/image-tile.js" defer></script>
<script src="/public/js/components/logo-tile.js" defer></script>
<script src="/public/js/components/image-viewer.js" defer></script>

<!-- Masonry Controller (load after components) -->
<script src="/public/js/masonry-controller.js" defer></script>

<!-- Additional Scripts -->
<?php if (isset($additional_scripts)): ?>
    <?php foreach ($additional_scripts as $script): ?>
        <script src="<?= $script ?>" defer></script>
    <?php endforeach; ?>
<?php endif; ?>

<!-- Inline Scripts -->
<?php if (isset($inline_scripts)): ?>
    <script>
        <?= $inline_scripts ?>
    </script>
<?php endif; ?>
</body>
</html>