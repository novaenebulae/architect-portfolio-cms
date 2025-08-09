<div class="container">
    <div class="row mb-4">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="/">Home</a></li>
                    <li class="breadcrumb-item"><a href="/project/<?= $project['id'] ?>"><?= $this->escape($project['title']) ?></a></li>
                    <li class="breadcrumb-item active" aria-current="page">Gallery</li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-12">
            <h1><?= $this->escape($project['title']) ?> - Gallery</h1>
            <p class="lead">Browse through the images of this project.</p>
        </div>
    </div>

    <?php if (empty($images)): ?>
        <div class="row">
            <div class="col-12">
                <div class="alert alert-info">
                    <p>No images available for this project yet.</p>
                </div>
                <a href="/project/<?= $project['id'] ?>" class="btn btn-primary">Back to Project</a>
            </div>
        </div>
    <?php else: ?>
        <!-- Gallery grid -->
        <div class="row gallery-grid">
            <?php foreach ($images as $image): ?>
                <div class="col-sm-6 col-md-4 col-lg-3 mb-4">
                    <div class="gallery-item">
                        <a href="#" data-bs-toggle="modal" data-bs-target="#imageModal"
                           data-image="<?= $this->escape($image['path']) ?>"
                           data-title="<?= $this->escape($project['title']) ?>">
                            <!-- Use thumbnail if available, otherwise use main image -->
                            <?php 
                            // Remove leading slash for file_exists check
                            $thumbnailPath = ltrim($image['thumbnail'], '/');
                            $displayImage = file_exists(APP_ROOT . '/' . $thumbnailPath) ? $image['thumbnail'] : $image['path'];
                            $webpImage = null;
                            
                            // Check if we have a WebP version of the image
                            if (isset($image['urls']['thumb_webp']) && $image['urls']['thumb_webp']) {
                                $webpThumbPath = ltrim($image['urls']['thumb_webp'], '/');
                                if (file_exists(APP_ROOT . '/' . $webpThumbPath)) {
                                    $webpImage = $image['urls']['thumb_webp'];
                                }
                            } elseif (isset($image['urls']['medium_webp']) && $image['urls']['medium_webp']) {
                                $webpMediumPath = ltrim($image['urls']['medium_webp'], '/');
                                if (file_exists(APP_ROOT . '/' . $webpMediumPath)) {
                                    $webpImage = $image['urls']['medium_webp'];
                                }
                            }
                            
                            if ($webpImage) {
                                // Use picture element with WebP support
                                echo '<picture>';
                                echo '<source srcset="' . $this->escape($webpImage) . '" type="image/webp">';
                                echo '<img src="' . $this->escape($displayImage) . '" class="img-fluid rounded" alt="' . $this->escape($project['title']) . '" onerror="this.onerror=null; this.src=\'' . $this->escape($image['path']) . '\';">';
                                echo '</picture>';
                            } else {
                                // Fallback to regular img tag
                                echo '<img src="' . $this->escape($displayImage) . '" class="img-fluid rounded" alt="' . $this->escape($project['title']) . '" onerror="this.onerror=null; this.src=\'' . $this->escape($image['path']) . '\';">';
                            }
                            ?>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="row mt-4">
            <div class="col-12">
                <a href="/project/<?= $project['id'] ?>" class="btn btn-primary">Back to Project</a>
            </div>
        </div>

        <!-- Image Modal -->
        <div class="modal fade" id="imageModal" tabindex="-1" aria-labelledby="imageModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="imageModalLabel"><?= $this->escape($project['title']) ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body text-center">
                        <img src="" class="img-fluid" id="modalImage" alt="<?= $this->escape($project['title']) ?>">
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
    .gallery-item {
        transition: transform 0.3s ease;
        cursor: pointer;
    }

    .gallery-item:hover {
        transform: scale(1.05);
    }

    .gallery-item img {
        width: 100%;
        height: 200px;
        object-fit: cover;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Handle image modal
        const imageModal = document.getElementById('imageModal');
        if (imageModal) {
            imageModal.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;
                const imagePath = button.getAttribute('data-image');
                const imageTitle = button.getAttribute('data-title');

                const modalImage = document.getElementById('modalImage');
                const modalTitle = document.getElementById('imageModalLabel');

                if (modalImage && imagePath) {
                    modalImage.src = imagePath;
                }
                if (modalTitle && imageTitle) {
                    modalTitle.textContent = imageTitle;
                }
            });
        }
    });
</script>