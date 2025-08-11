<div class="container-fluid">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2"><?= $this->escape($pageTitle ?? 'Add Text Tile') ?></h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <div class="btn-group me-2">
                <a href="/admin/layout?<?= http_build_query(['page' => $currentPage ?? 'home'] + (($currentProjectId ?? 0) > 0 ? ['id' => $currentProjectId] : [])) ?>" 
                   class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Layout
                </a>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-font me-2"></i>
                        Create New Text Tile
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="/admin/layout/store-text" id="createTextForm">
                        <input type="hidden" name="parentitemid" value="<?= $parentId ?? 0 ?>">
                        <input type="hidden" name="page" value="<?= $currentPage ?? 'home' ?>">
                        
                        <div class="mb-3">
                            <label for="title" class="form-label">
                                Title <span class="text-danger">*</span>
                            </label>
                            <input type="text" 
                                   class="form-control" 
                                   id="title" 
                                   name="title" 
                                   required
                                   maxlength="255"
                                   value="">
                            <div class="form-text">
                                The main heading for your text tile
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="subtitle" class="form-label">
                                Subtitle
                            </label>
                            <input type="text" 
                                   class="form-control" 
                                   id="subtitle" 
                                   name="subtitle" 
                                   maxlength="500"
                                   value="">
                            <div class="form-text">
                                Optional subtitle or description
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="content" class="form-label">
                                Content <span class="text-danger">*</span>
                            </label>
                            
                            <!-- Editor Toolbar -->
                            <div class="editor-toolbar mb-2">
                                <div class="btn-group btn-group-sm" role="group" aria-label="Text formatting">
                                    <button type="button" class="btn btn-outline-secondary" id="boldBtn" title="Bold">
                                        <i class="fas fa-bold"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary" id="italicBtn" title="Italic">
                                        <i class="fas fa-italic"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary" id="underlineBtn" title="Underline">
                                        <i class="fas fa-underline"></i>
                                    </button>
                                </div>
                                
                                <div class="btn-group btn-group-sm ms-2" role="group" aria-label="Lists">
                                    <button type="button" class="btn btn-outline-secondary" id="ulBtn" title="Bullet List">
                                        <i class="fas fa-list-ul"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary" id="olBtn" title="Numbered List">
                                        <i class="fas fa-list-ol"></i>
                                    </button>
                                </div>
                                
                                <div class="btn-group btn-group-sm ms-2" role="group" aria-label="Format">
                                    <button type="button" class="btn btn-outline-secondary" id="h2Btn" title="Heading 2">
                                        <strong>H2</strong>
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary" id="h3Btn" title="Heading 3">
                                        <strong>H3</strong>
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary" id="pBtn" title="Paragraph">
                                        <i class="fas fa-paragraph"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="editor-container">
                                <div id="contentEditor" 
                                     class="form-control editor-content" 
                                     contenteditable="true" 
                                     style="min-height: 300px; max-height: 500px; overflow-y: auto;">
                                </div>
                                <textarea id="content" 
                                          name="content" 
                                          class="d-none" 
                                          required
                                          minlength="3"
                                          maxlength="10000"></textarea>
                            </div>
                            
                            <div class="form-text d-flex justify-content-between">
                                <span>
                                    <span id="contentLength">0</span> / 10000 characters
                                    <span class="text-muted ms-2">• Minimum 3 characters</span>
                                </span>
                                <small class="text-muted">
                                    Supports: Bold, Italic, Lists, Headings
                                </small>
                            </div>
                        </div>

                        <!-- Width Selection (Future Enhancement) -->
                        <div class="mb-4">
                            <label class="form-label">Tile Width</label>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="width" id="widthFull" value="full" checked>
                                        <label class="form-check-label" for="widthFull">
                                            <strong>Full Width</strong>
                                            <br><small class="text-muted">Spans full column width</small>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="width" id="widthHalf" value="half">
                                        <label class="form-check-label" for="widthHalf">
                                            <strong>Half Width</strong>
                                            <br><small class="text-muted">Compact tile for shorter content</small>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="/admin/layout?<?= http_build_query(['page' => $currentPage ?? 'home'] + (($currentProjectId ?? 0) > 0 ? ['id' => $currentProjectId] : [])) ?>" 
                               class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                            
                            <div>
                                <button type="button" class="btn btn-outline-primary me-2" id="previewBtn">
                                    <i class="fas fa-eye"></i> Preview
                                </button>
                                <button type="submit" class="btn btn-primary" id="submitBtn">
                                    <i class="fas fa-save"></i> Create Text Tile
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Preview Modal -->
<div class="modal fade" id="previewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Preview Text Tile</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="tile-preview">
                    <article class="tile tile-text border p-4">
                        <h5 id="previewTitle" class="mb-2"></h5>
                        <p id="previewSubtitle" class="text-muted mb-3"></p>
                        <div id="previewContent"></div>
                    </article>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close Preview</button>
            </div>
        </div>
    </div>
</div>

<style>
.editor-toolbar {
    border-bottom: 1px solid #dee2e6;
    padding-bottom: 0.5rem;
}

.editor-container {
    border: 1px solid #ced4da;
    border-radius: 0.375rem;
}

.editor-content {
    border: none !important;
    box-shadow: none !important;
    resize: none;
}

.editor-content:focus {
    border: none !important;
    box-shadow: inset 0 0 0 0.125rem rgba(13, 110, 253, 0.25) !important;
}

.editor-content p {
    margin-bottom: 1rem;
}

.editor-content h2, .editor-content h3 {
    margin-top: 1.5rem;
    margin-bottom: 1rem;
}

.editor-content ul, .editor-content ol {
    margin-bottom: 1rem;
    padding-left: 2rem;
}

.editor-content strong {
    font-weight: 600;
}

.editor-content em {
    font-style: italic;
}

.tile-preview {
    background-color: #f8f9fa;
    padding: 2rem;
    border-radius: 0.5rem;
}

.tile-text {
    background: white;
    border-radius: 0.5rem;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const editor = document.getElementById('contentEditor');
    const hiddenTextarea = document.getElementById('content');
    const lengthCounter = document.getElementById('contentLength');
    const submitBtn = document.getElementById('submitBtn');
    const previewBtn = document.getElementById('previewBtn');
    
    // Toolbar buttons
    const boldBtn = document.getElementById('boldBtn');
    const italicBtn = document.getElementById('italicBtn');
    const underlineBtn = document.getElementById('underlineBtn');
    const ulBtn = document.getElementById('ulBtn');
    const olBtn = document.getElementById('olBtn');
    const h2Btn = document.getElementById('h2Btn');
    const h3Btn = document.getElementById('h3Btn');
    const pBtn = document.getElementById('pBtn');
    
    // Initialize editor content
    function updateHiddenField() {
        hiddenTextarea.value = editor.innerHTML;
        
        // Update character counter (count text only, not HTML)
        const textContent = editor.textContent || '';
        lengthCounter.textContent = textContent.length.toString();
        
        // Update submit button state
        const isValid = textContent.length >= 3 && textContent.length <= 10000;
        submitBtn.disabled = !isValid;
        
        if (textContent.length < 3) {
            lengthCounter.className = 'text-danger';
        } else if (textContent.length > 9500) {
            lengthCounter.className = 'text-warning';
        } else {
            lengthCounter.className = '';
        }
    }
    
    // Handle editor input
    editor.addEventListener('input', updateHiddenField);
    editor.addEventListener('paste', function(e) {
        e.preventDefault();
        const text = e.clipboardData.getData('text/plain');
        document.execCommand('insertText', false, text);
    });
    
    // Initialize
    updateHiddenField();
    
    // Toolbar functionality
    function execCommand(command, value = null) {
        document.execCommand(command, false, value);
        editor.focus();
        updateHiddenField();
    }
    
    boldBtn.addEventListener('click', () => execCommand('bold'));
    italicBtn.addEventListener('click', () => execCommand('italic'));
    underlineBtn.addEventListener('click', () => execCommand('underline'));
    ulBtn.addEventListener('click', () => execCommand('insertUnorderedList'));
    olBtn.addEventListener('click', () => execCommand('insertOrderedList'));
    h2Btn.addEventListener('click', () => execCommand('formatBlock', '<h2>'));
    h3Btn.addEventListener('click', () => execCommand('formatBlock', '<h3>'));
    pBtn.addEventListener('click', () => execCommand('formatBlock', '<p>'));
    
    // Preview functionality
    previewBtn.addEventListener('click', function() {
        const title = document.getElementById('title').value || 'Untitled';
        const subtitle = document.getElementById('subtitle').value;
        const content = editor.innerHTML;
        
        document.getElementById('previewTitle').textContent = title;
        document.getElementById('previewSubtitle').textContent = subtitle;
        document.getElementById('previewSubtitle').style.display = subtitle ? 'block' : 'none';
        document.getElementById('previewContent').innerHTML = content;
        
        const modal = new bootstrap.Modal(document.getElementById('previewModal'));
        modal.show();
    });
    
    // Form validation
    document.getElementById('createTextForm').addEventListener('submit', function(e) {
        const title = document.getElementById('title').value.trim();
        const textContent = editor.textContent || editor.innerText || '';
        
        if (!title) {
            e.preventDefault();
            alert('Please enter a title for the text tile');
            document.getElementById('title').focus();
            return;
        }
        
        if (textContent.length < 3) {
            e.preventDefault();
            alert('Content must be at least 3 characters long');
            editor.focus();
            return;
        }
        
        if (textContent.length > 10000) {
            e.preventDefault();
            alert('Content must not exceed 10000 characters');
            editor.focus();
            return;
        }
        
        // Final update of hidden field
        updateHiddenField();
    });
    
    // Keyboard shortcuts
    editor.addEventListener('keydown', function(e) {
        if (e.ctrlKey || e.metaKey) {
            switch (e.key) {
                case 'b':
                    e.preventDefault();
                    execCommand('bold');
                    break;
                case 'i':
                    e.preventDefault();
                    execCommand('italic');
                    break;
                case 'u':
                    e.preventDefault();
                    execCommand('underline');
                    break;
            }
        }
    });
    
    // Auto-save to localStorage (draft functionality)
    let autoSaveTimer;
    function autoSave() {
        clearTimeout(autoSaveTimer);
        autoSaveTimer = setTimeout(() => {
            const draftData = {
                title: document.getElementById('title').value,
                subtitle: document.getElementById('subtitle').value,
                content: editor.innerHTML,
                timestamp: new Date().toISOString()
            };
            localStorage.setItem('textTileDraft', JSON.stringify(draftData));
        }, 2000);
    }
    
    // Load draft if available
    const draft = localStorage.getItem('textTileDraft');
    if (draft) {
        try {
            const draftData = JSON.parse(draft);
            if (draftData.title && !document.getElementById('title').value) {
                if (confirm('A draft was found. Would you like to restore it?')) {
                    document.getElementById('title').value = draftData.title || '';
                    document.getElementById('subtitle').value = draftData.subtitle || '';
                    editor.innerHTML = draftData.content || '';
                    updateHiddenField();
                }
            }
        } catch (e) {
            console.error('Error loading draft:', e);
        }
    }
    
    // Auto-save on changes
    document.getElementById('title').addEventListener('input', autoSave);
    document.getElementById('subtitle').addEventListener('input', autoSave);
    editor.addEventListener('input', autoSave);
    
    // Clear draft on successful submit
    document.getElementById('createTextForm').addEventListener('submit', function() {
        localStorage.removeItem('textTileDraft');
    });
});
</script>