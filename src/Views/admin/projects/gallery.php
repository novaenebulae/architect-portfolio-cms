<!-- Dans src/Views/admin/projects/gallery.php -->
<?php if (!empty($project)): ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><?= $this->escape($project['title']) ?></h2>
            <p class="text-muted"><?= $this->escape($project['subtitle']) ?></p>
        </div>
        <a href="/admin/projects" class="btn btn-secondary">Back to Projects</a>
    </div>

    <!-- Upload Form -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Upload Images</h5>
        </div>
        <div class="card-body">
            <form id="upload-form" enctype="multipart/form-data">
                <div class="mb-3">
                    <input type="file"
                           id="images"
                           name="images[]"
                           multiple
                           accept="image/*"
                           class="form-control">
                    <div class="form-text">Select up to 5 images (JPEG, PNG, GIF, WebP)</div>
                </div>
                <button type="submit" class="btn btn-primary">Upload Images</button>
            </form>
            <div id="upload-progress" class="mt-3" style="display: none;">
                <div class="progress">
                    <div class="progress-bar" role="progressbar" style="width: 0%"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Gallery Grid -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Gallery Images</h5>
        </div>
        <div class="card-body">
            <div id="gallery-container">
                <?php if (empty($images)): ?>
                    <p class="text-muted text-center">
                        This project doesn't have any gallery images yet. Use the form above to upload images.
                    </p>
                <?php else: ?>
                    <div class="row" id="image-grid">
                        <?php foreach ($images as $image): ?>
                            <div class="col-md-4 col-lg-3 mb-4" data-image-id="<?= $image['id'] ?>">
                                <div class="card">
                                    <div class="position-relative">
                                        <img src="<?= $image['urls']['medium'] ?>"
                                             alt="<?= $this->escape($image['original_name']) ?>"
                                             class="card-img-top"
                                             style="height: 200px; object-fit: cover;">

                                        <!-- Featured Star -->
                                        <button class="btn btn-sm position-absolute top-0 end-0 m-2 <?= $image['is_featured'] ? 'btn-warning' : 'btn-outline-warning' ?>"
                                                onclick="toggleFeatured(<?= $image['id'] ?>, <?= $project['id'] ?>)">
                                            <i class="fas fa-star"></i>
                                        </button>

                                        <!-- Delete Button -->
                                        <button class="btn btn-sm btn-danger position-absolute top-0 start-0 m-2"
                                                onclick="deleteImage(<?= $image['id'] ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>

                                    <div class="card-body p-2">
                                        <small class="text-muted">
                                            <?= $this->escape($image['original_name']) ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        Drag and drop images to reorder them. Click the star icon to set an image as featured.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // JavaScript pour l'upload et la gestion des images
        document.getElementById('upload-form').addEventListener('submit', async function(e) {
            e.preventDefault();

            const formData = new FormData();
            const files = document.getElementById('images').files;

            if (files.length === 0) {
                alert('Please select at least one image');
                return;
            }

            for (let i = 0; i < files.length; i++) {
                formData.append('images[]', files[i]);
            }

            // Show progress
            document.getElementById('upload-progress').style.display = 'block';

            try {
                const response = await fetch('/api/images/project/<?= $project['id'] ?>', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    location.reload(); // Reload page to show new images
                } else {
                    alert('Upload failed: ' + result.message);
                }
            } catch (error) {
                alert('Upload failed: ' + error.message);
            } finally {
                document.getElementById('upload-progress').style.display = 'none';
            }
        });

        async function deleteImage(imageId) {
            if (!confirm('Are you sure you want to delete this image?')) {
                return;
            }

            try {
                const response = await fetch(`/api/images/${imageId}`, {
                    method: 'DELETE'
                });

                const result = await response.json();

                if (result.success) {
                    location.reload();
                } else {
                    alert('Delete failed: ' + result.message);
                }
            } catch (error) {
                alert('Delete failed: ' + error.message);
            }
        }

        async function toggleFeatured(imageId, projectId) {
            try {
                const response = await fetch('/api/images/featured', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        image_id: imageId,
                        project_id: projectId
                    })
                });

                const result = await response.json();

                if (result.success) {
                    location.reload();
                } else {
                    alert('Failed to set featured: ' + result.message);
                }
            } catch (error) {
                alert('Failed to set featured: ' + error.message);
            }
        }
    </script>

<?php else: ?>
    <div class="alert alert-danger">
        <h4>Project Not Found</h4>
        <p>The requested project could not be found.</p>
        <a href="/admin/projects" class="btn btn-primary">Return to projects list</a>
    </div>
<?php endif; ?>
