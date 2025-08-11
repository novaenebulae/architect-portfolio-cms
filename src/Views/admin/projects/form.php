<div class="container-fluid">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2"><?= isset($project) ? 'Edit Project' : 'Create New Project' ?></h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <div class="btn-group me-2">
                <a href="/admin/projects" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Projects
                </a>
                <?php if (isset($project) && !empty($project['id'])): ?>
                    <a href="/project/<?= $this->escape($project['id']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-eye"></i> View Project
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>


    <?php if (isset($project) && empty($project)): ?>
        <div class="alert alert-warning">
            <h4 class="alert-heading">Project Not Found</h4>
            <p>The requested project could not be found. <a href="/admin/projects">Return to projects list</a>.</p>
        </div>
    <?php else: ?>
        <div class="row">
            <div class="col-md-8">
                <!-- Project Form -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><?= isset($project) ? 'Project Information' : 'New Project' ?></h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $isEdit = isset($project);
                        if ($isEdit) {
                            $formAction = "/admin/projects/{$this->escape($project['id'])}/edit";
                        } else {
                            $formAction = "/admin/projects/create";
                        }
                        ?>
                        <form action="<?= $formAction ?>" method="POST" enctype="multipart/form-data">
                            <?= $this->csrf() ?>

                            <div class="mb-3">
                                <label for="itemtype" class="form-label">Project Type</label>
                                <select class="form-select" id="itemtype" name="itemtype" required>
                                    <option value="">Select a type...</option>
                                    <option value="project" <?= ($isEdit && $project['itemtype'] === 'project') ? 'selected' : '' ?>>Project</option>
                                    <option value="event" <?= ($isEdit && $project['itemtype'] === 'event') ? 'selected' : '' ?>>Event</option>
                                    <option value="competition" <?= ($isEdit && $project['itemtype'] === 'competition') ? 'selected' : '' ?>>Competition</option>
                                    <option value="study" <?= ($isEdit && $project['itemtype'] === 'study') ? 'selected' : '' ?>>Study</option>
                                    <option value="interior" <?= ($isEdit && $project['itemtype'] === 'interior') ? 'selected' : '' ?>>Interior Design</option>
                                    <option value="urban" <?= ($isEdit && $project['itemtype'] === 'urban') ? 'selected' : '' ?>>Urban Planning</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="title" class="form-label">Title</label>
                                <input type="text" class="form-control" id="title" name="title" value="<?= $isEdit ? $this->escape($project['title']) : '' ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="subtitle" class="form-label">Subtitle</label>
                                <input type="text" class="form-control" id="subtitle" name="subtitle" value="<?= $isEdit ? $this->escape($project['subtitle'] ?? '') : '' ?>">
                            </div>

                            <div class="mb-3">
                                <label for="header" class="form-label">Header (Location, Year)</label>
                                <input type="text" class="form-control" id="header" name="header" value="<?= $isEdit ? $this->escape($project['header'] ?? '') : '' ?>">
                            </div>

                            <div class="mb-3">
                                <label for="footer" class="form-label">Footer (Additional Info)</label>
                                <input type="text" class="form-control" id="footer" name="footer" value="<?= $isEdit ? $this->escape($project['footer'] ?? '') : '' ?>">
                            </div>

                            <div class="mb-3">
                                <label for="content" class="form-label">Content</label>
                                <textarea class="form-control" id="content" name="content" rows="6"><?= $isEdit ? $this->escape($project['content'] ?? '') : '' ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="metadata" class="form-label">Metadata (JSON)</label>
                                <textarea class="form-control" id="metadata" name="metadata" rows="4" placeholder='<?= !$isEdit ? '{"client": "Example Client", "area": "1200 m²", "budget": "1.5M €"}' : '' ?>'><?= $isEdit ? $this->escape($project['metadata'] ?? '') : '' ?></textarea>
                                <div class="form-text">Enter additional project details in JSON format.</div>
                            </div>

                            <!-- Section d'upload d'images (pour la création uniquement) -->
                            <?php if (!$isEdit): ?>
                                <div class="mb-3">
                                    <label for="project_images" class="form-label">Project Images (Optional)</label>
                                    <input type="file" class="form-control" id="project_images" name="project_images[]" multiple accept="image/*">
                                    <div class="form-text">
                                        Sélectionnez les images pour votre projet (JPEG, PNG, GIF, WebP). La première image sera automatiquement définie comme image vedette.
                                        Vous pouvez ajouter jusqu'à 30 images d'un coup. Vous pourrez aussi ajouter d'autres images après avoir créé le projet.
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <?php if ($isEdit): ?>
                                    <a href="/admin/projects" class="btn btn-outline-secondary me-md-2">Cancel</a>
                                    <button type="submit" class="btn btn-primary">Update Project</button>
                                <?php else: ?>
                                    <button type="reset" class="btn btn-outline-secondary me-md-2">Reset</button>
                                    <button type="submit" class="btn btn-primary">Create Project</button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Gallery Section (only in edit mode) -->
                <?php if ($isEdit): ?>
                    <!-- Current Featured Image Display -->
                    <?php if (!empty($project['featured_image']) && isset($project['featured_image']['urls'])): ?>
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">Current Featured Image</h5>
                            </div>
                            <div class="card-body text-center">
                                <img src="<?= $this->escape($project['featured_image']['urls']['medium']) ?>"
                                     alt="Featured image"
                                     class="img-fluid"
                                     style="max-height: 300px;">
                                <p class="mt-2 text-muted"><?= $this->escape($project['featured_image']['original_name']) ?></p>
                            </div>
                        </div>
                    <?php endif; ?>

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
                                    <div class="form-text">Sélectionnez jusqu'à 30 images (JPEG, PNG, GIF, WebP). La première image sera définie comme image vedette automatiquement si aucune n'existe.</div>
                                </div>
                                <button type="submit" class="btn btn-primary">Upload Images</button>
                            </form>
                            <div id="upload-progress" class="mt-3" style="display: none;">
                                <div class="progress">
                                    <div class="progress-bar" role="progressbar" style="width: 0"></div>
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
                                                                onclick="toggleFeatured(<?= $image['id'] ?>, <?= $project['id'] ?>)"
                                                                title="<?= $image['is_featured'] ? 'Remove from featured' : 'Set as featured' ?>">
                                                            <i class="fas fa-star"></i>
                                                        </button>

                                                        <!-- Delete Button -->
                                                        <button class="btn btn-sm btn-danger position-absolute top-0 start-0 m-2"
                                                                onclick="deleteImage(<?= $image['id'] ?>)"
                                                                title="Delete image">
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
                                        Click the star icon to set an image as featured (main image for the project).
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-md-4">
                <?php if ($isEdit): ?>
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Project Details</h5>
                        </div>
                        <div class="card-body">
                            <p><strong>ID:</strong> <?= $this->escape($project['id']) ?></p>
                            <p><strong>Created:</strong> <?= $this->escape(date('Y-m-d H:i', strtotime($project['created_at']))) ?></p>
                            <p><strong>Last Updated:</strong> <?= $this->escape(date('Y-m-d H:i', strtotime($project['updated_at'] ?? $project['created_at']))) ?></p>
                            <?php if (!empty($images)): ?>
                                <p><strong>Images:</strong> <?= count($images) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Help</h5>
                    </div>
                    <div class="card-body">
                        <h6>Project Types</h6>
                        <ul>
                            <li><strong>Project:</strong> Completed architectural projects</li>
                            <li><strong>Event:</strong> Exhibitions, conferences, and other events</li>
                            <li><strong>Competition:</strong> Competition entries</li>
                            <li><strong>Study:</strong> Architectural studies or research</li>
                            <li><strong>Interior:</strong> Interior design projects</li>
                            <li><strong>Urban:</strong> Urban planning projects</li>
                        </ul>

                        <h6>Metadata Format</h6>
                        <p>Use JSON format to add structured data like:</p>
                        <pre class="bg-light p-2">
{
  "client": "Client Name",
  "area": "1200 m²",
  "budget": "1.5M €",
  "status": "Completed",
  "year": "2023"
}
                        </pre>

                        <?php if ($isEdit): ?>
                            <h6 class="mt-3">Gallery Tips</h6>
                            <ul>
                                <li>Upload multiple images at once (jusqu'à 30)</li>
                                <li>Click the star to set featured image</li>
                                <li>Featured image appears as project cover</li>
                                <li>First uploaded image becomes featured automatically</li>
                                <li>Images are processed automatically</li>
                            </ul>
                        <?php else: ?>
                            <h6 class="mt-3">Image Upload Tips</h6>
                            <ul>
                                <li>You can upload up to 30 images at once during project creation</li>
                                <li>The first image will automatically become the featured image</li>
                                <li>You can add more images later by editing the project</li>
                                <li>Supported formats: JPEG, PNG, GIF, WebP</li>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php if (isset($project)): ?>
    <script>
        // JavaScript pour l'upload et la gestion des images
        document.getElementById('upload-form').addEventListener('submit', async function(e) {
            e.preventDefault();

            const formData = new FormData();
            const files = document.getElementById('images').files;

            if (files.length === 0) {
                alert('Veuillez sélectionner au moins une image');
                return;
            }

            if (files.length > 30) {
                alert('Vous ne pouvez pas uploader plus de 30 images à la fois');
                return;
            }

            console.log('Upload de', files.length, 'images vers le projet <?= $project['id'] ?>');

            for (let i = 0; i < files.length; i++) {
                formData.append('images[]', files[i]);
                console.log('Ajout du fichier:', files[i].name, files[i].type, files[i].size);
            }

            // Afficher la progression
            document.getElementById('upload-progress').style.display = 'block';
            const progressBar = document.querySelector('.progress-bar');
            progressBar.style.width = '10%';

            try {
                console.log('Envoi de la requête d\'upload vers /api/images/project/<?= $project['id'] ?>');

                const response = await fetch('/api/images/project/<?= $project['id'] ?>', {
                    method: 'POST',
                    body: formData
                });

                progressBar.style.width = '75%';
                console.log('Statut de la réponse d\'upload:', response.status);

                const contentType = response.headers.get('content-type');
                console.log('Content-Type:', contentType);

                if (!contentType || !contentType.includes('application/json')) {
                    const textResponse = await response.text();
                    console.error('Réponse non-JSON reçue:', textResponse.substring(0, 500));
                    throw new Error('Le serveur a retourné une réponse non-JSON. Vérifiez les logs du serveur.');
                }

                const result = await response.json();
                progressBar.style.width = '100%';

                console.log('Résultat de l\'upload:', result);

                if (result.success) {
                    console.log('Upload réussi, rechargement de la page');
                    setTimeout(() => {
                        location.reload();
                    }, 500);
                } else {
                    console.error('Échec de l\'upload:', result);
                    let errorMessage = result.message || 'Erreur inconnue';
                    if (result.errors && Array.isArray(result.errors)) {
                        errorMessage += '\nDétails: ' + result.errors.join(', ');
                    }
                    alert('Échec de l\'upload: ' + errorMessage);
                }
            } catch (error) {
                console.error('Erreur d\'upload:', error);
                alert('Échec de l\'upload: ' + error.message);
            } finally {
                setTimeout(() => {
                    document.getElementById('upload-progress').style.display = 'none';
                    progressBar.style.width = '0%';
                }, 1000);
            }
        });

        async function deleteImage(imageId) {
            if (!confirm('Êtes-vous sûr de vouloir supprimer cette image ?')) {
                return;
            }

            try {
                const response = await fetch(`/api/images/${imageId}`, {
                    method: 'DELETE'
                });

                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    const textResponse = await response.text();
                    console.error('Réponse non-JSON reçue:', textResponse);
                    throw new Error('Le serveur a retourné une réponse non-JSON');
                }

                const result = await response.json();

                if (result.success) {
                    location.reload();
                } else {
                    alert('Échec de la suppression: ' + result.message);
                }
            } catch (error) {
                console.error('Erreur lors de la suppression:', error);
                alert('Échec de la suppression: ' + error.message);
            }
        }

        async function toggleFeatured(imageId, projectId) {
            try {
                console.log('Définition de l\'image mise en avant:', { imageId, projectId });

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

                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    const textResponse = await response.text();
                    console.error('Réponse non-JSON reçue:', textResponse);
                    throw new Error('Le serveur a retourné une réponse non-JSON');
                }

                const result = await response.json();
                console.log('Réponse image mise en avant:', result);

                if (result.success) {
                    location.reload();
                } else {
                    console.error('Échec de la définition de l\'image mise en avant:', result);
                    alert('Échec de la définition de l\'image mise en avant: ' + (result.message || 'Erreur inconnue'));
                }
            } catch (error) {
                console.error('Erreur lors de la définition de l\'image mise en avant:', error);
                alert('Échec de la définition de l\'image mise en avant: ' + error.message);
            }
        }
    </script>
<?php endif; ?>

<script>
    // Basic form validation
    document.querySelector('form[action*="projects"]').addEventListener('submit', function(e) {
        const title = document.getElementById('title').value.trim();
        const itemtype = document.getElementById('itemtype').value;

        if (!title || !itemtype) {
            e.preventDefault();
            alert('Please fill in all required fields.');
        }

        // Basic JSON validation for metadata
        const metadata = document.getElementById('metadata').value.trim();
        if (metadata) {
            try {
                JSON.parse(metadata);
            } catch (error) {
                e.preventDefault();
                alert('Metadata must be valid JSON. Error: ' + error.message);
            }
        }
    });
</script>