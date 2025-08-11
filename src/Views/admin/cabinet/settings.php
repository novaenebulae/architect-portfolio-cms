<div class="container-fluid">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Informations Cabinet</h1>
    </div>

    <!-- Success/Error Messages -->
    <?php if ($this->flash('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= $this->escape($this->flash('success')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($this->flash('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= $this->escape($this->flash('error')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <form method="POST" action="/admin/cabinet/save" class="needs-validation" novalidate>
        <?= $this->csrf() ?>
        
        <!-- Basic Information -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Informations de base</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="basic_name" class="form-label">Nom du cabinet</label>
                            <input type="text" class="form-control" id="basic_name" name="basic_name" 
                                   value="<?= $this->escape($settings['basic']['name'] ?? '') ?>" required>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="basic_founded" class="form-label">Année de création</label>
                            <input type="number" class="form-control" id="basic_founded" name="basic_founded" 
                                   value="<?= $this->escape($settings['basic']['founded'] ?? '') ?>" min="1800" max="<?= date('Y') ?>">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contact Information -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Informations de contact</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="contact_address_street" class="form-label">Adresse</label>
                            <input type="text" class="form-control" id="contact_address_street" name="contact_address_street" 
                                   value="<?= $this->escape($settings['contact']['address']['street'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="contact_address_city" class="form-label">Ville</label>
                            <input type="text" class="form-control" id="contact_address_city" name="contact_address_city" 
                                   value="<?= $this->escape($settings['contact']['address']['city'] ?? '') ?>">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="contact_address_postal_code" class="form-label">Code postal</label>
                            <input type="text" class="form-control" id="contact_address_postal_code" name="contact_address_postal_code" 
                                   value="<?= $this->escape($settings['contact']['address']['postal_code'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="contact_address_country" class="form-label">Pays</label>
                            <input type="text" class="form-control" id="contact_address_country" name="contact_address_country" 
                                   value="<?= $this->escape($settings['contact']['address']['country'] ?? '') ?>">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="contact_phone" class="form-label">Téléphone</label>
                            <input type="tel" class="form-control" id="contact_phone" name="contact_phone" 
                                   value="<?= $this->escape($settings['contact']['phone'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="contact_email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="contact_email" name="contact_email" 
                                   value="<?= $this->escape($settings['contact']['email'] ?? '') ?>">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Links Information -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Liens</h5>
                <button type="button" class="btn btn-outline-primary btn-sm" id="add-link-btn">
                    <i class="fas fa-plus"></i> Ajouter un lien
                </button>
            </div>
            <div class="card-body">
                <div id="links-container">
                    <?php 
                    $links = $settings['links'] ?? [];
                    if (empty($links)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> Aucun lien configuré. Cliquez sur "Ajouter un lien" pour en créer un.
                        </div>
                    <?php else: ?>
                        <?php foreach ($links as $index => $link): ?>
                            <div class="link-item mb-3 border p-3 rounded">
                                <div class="row">
                                    <div class="col-md-5">
                                        <div class="mb-3">
                                            <label class="form-label">Label</label>
                                            <input type="text" class="form-control" name="links[<?= $index ?>][label]" 
                                                   value="<?= $this->escape($link['label'] ?? '') ?>" placeholder="Ex: Notre site web">
                                        </div>
                                    </div>
                                    <div class="col-md-5">
                                        <div class="mb-3">
                                            <label class="form-label">URL</label>
                                            <input type="url" class="form-control" name="links[<?= $index ?>][url]" 
                                                   value="<?= $this->escape($link['url'] ?? '') ?>" placeholder="https://exemple.com">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="mb-3">
                                            <label class="form-label">&nbsp;</label>
                                            <div>
                                                <button type="button" class="btn btn-outline-danger btn-sm remove-link-btn">
                                                    <i class="fas fa-trash"></i> Supprimer
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-primary">Enregistrer</button>
        <a href="/admin" class="btn btn-secondary">Retour</a>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let linkIndex = <?= count($settings['links'] ?? []) ?>;
    const linksContainer = document.getElementById('links-container');
    const addLinkBtn = document.getElementById('add-link-btn');
    
    // Function to create a new link item
    function createLinkItem(index) {
        return `
            <div class="link-item mb-3 border p-3 rounded">
                <div class="row">
                    <div class="col-md-5">
                        <div class="mb-3">
                            <label class="form-label">Label</label>
                            <input type="text" class="form-control" name="links[${index}][label]" 
                                   placeholder="Ex: Notre site web" required>
                        </div>
                    </div>
                    <div class="col-md-5">
                        <div class="mb-3">
                            <label class="form-label">URL</label>
                            <input type="url" class="form-control" name="links[${index}][url]" 
                                   placeholder="https://exemple.com" required>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="mb-3">
                            <label class="form-label">&nbsp;</label>
                            <div>
                                <button type="button" class="btn btn-outline-danger btn-sm remove-link-btn">
                                    <i class="fas fa-trash"></i> Supprimer
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }
    
    // Function to update the empty state
    function updateEmptyState() {
        const linkItems = linksContainer.querySelectorAll('.link-item');
        const emptyAlert = linksContainer.querySelector('.alert-info');
        
        if (linkItems.length === 0 && !emptyAlert) {
            linksContainer.innerHTML = `
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> Aucun lien configuré. Cliquez sur "Ajouter un lien" pour en créer un.
                </div>
            `;
        } else if (linkItems.length > 0 && emptyAlert) {
            emptyAlert.remove();
        }
    }
    
    // Add link button event
    addLinkBtn.addEventListener('click', function() {
        const emptyAlert = linksContainer.querySelector('.alert-info');
        if (emptyAlert) {
            emptyAlert.remove();
        }
        
        const linkItem = document.createElement('div');
        linkItem.innerHTML = createLinkItem(linkIndex);
        linksContainer.appendChild(linkItem.firstElementChild);
        linkIndex++;
    });
    
    // Remove link button events (using event delegation)
    linksContainer.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove-link-btn') || e.target.closest('.remove-link-btn')) {
            const linkItem = e.target.closest('.link-item');
            if (linkItem) {
                linkItem.remove();
                updateEmptyState();
            }
        }
    });
    
    // Initialize empty state
    updateEmptyState();
});
</script>