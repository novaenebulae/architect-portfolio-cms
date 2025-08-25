/**
 * Masonry Controller
 * Main controller for managing the masonry layout and component interactions
 */

class MasonryController {
    constructor(container, options = {}) {
        this.container = typeof container === 'string' ? document.querySelector(container) : container;
        this.masonry = null;
        this.components = new Map();
        this.isInitialized = false;
        
        // Default options
        this.options = {
            itemSelector: '.masonry-item',
            columnWidth: '.masonry-item',
            gutter: 20,
            fitWidth: true,
            transitionDuration: '0.3s',
            ...options
        };
        
        // Component references
        this.textTiles = [];
        this.projectTiles = [];
        this.imageTiles = [];
        this.logoTile = null;
        this.imageViewer = null;
        this.contactOverlay = null;
        
        // Bind methods
        this.handleResize = this.debounce(this.handleResize.bind(this), 250);
        this.handleTextTileToggle = this.handleTextTileToggle.bind(this);
        this.handleProjectTileClick = this.handleProjectTileClick.bind(this);
        this.handleImageTileClick = this.handleImageTileClick.bind(this);
        this.handleLogoClick = this.handleLogoClick.bind(this);
        this.handleContactClick = this.handleContactClick.bind(this);
        
        this.init();
    }
    
    /**
     * Initialize the masonry controller
     */
    init() {
        if (!this.container) {
            console.error('MasonryController: Container not found');
            return;
        }
        
        // Wait for DOM content and images to load
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.setupMasonry());
        } else {
            this.setupMasonry();
        }
    }
    
    /**
     * Setup masonry layout and components
     */
    setupMasonry() {
        try {
            // Initialize Masonry.js
            this.initMasonry();
            
            // Initialize components
            this.initComponents();
            
            // Bind events
            this.bindEvents();
            
            // Set initialized flag
            this.isInitialized = true;
            
            // Trigger custom event
            this.container.dispatchEvent(new CustomEvent('masonry:initialized', {
                detail: { controller: this }
            }));
            
            console.log('MasonryController: Initialized successfully');
            
        } catch (error) {
            console.error('MasonryController: Initialization failed', error);
        }
    }
    
    /**
     * Initialize Masonry.js library
     */
    initMasonry() {
        if (typeof Masonry === 'undefined') {
            console.error('MasonryController: Masonry.js library not loaded');
            return;
        }
        
        // Wait for images to load before initializing
        this.waitForImages().then(() => {
            this.masonry = new Masonry(this.container, this.options);
            
            // Add entrance animations
            this.animateItemsEntrance();
            
            console.log('MasonryController: Masonry layout initialized');
        });
    }
    
    /**
     * Wait for all images in the container to load
     */
    waitForImages() {
        const images = Array.from(this.container.querySelectorAll('img'));
        
        if (images.length === 0) {
            return Promise.resolve();
        }
        
        const imagePromises = images.map(img => {
            return new Promise((resolve) => {
                if (img.complete) {
                    resolve();
                } else {
                    img.addEventListener('load', resolve);
                    img.addEventListener('error', resolve); // Resolve even on error
                }
            });
        });
        
        return Promise.all(imagePromises);
    }
    
    /**
     * Initialize all tile components
     */
    initComponents() {
        // Initialize text tiles
        this.initTextTiles();
        
        // Initialize project tiles
        this.initProjectTiles();
        
        // Initialize image tiles
        this.initImageTiles();
        
        // Initialize logo tile
        this.initLogoTile();
        
        // Initialize overlay components
        this.initOverlays();
    }
    
    /**
     * Initialize text tile components
     */
    /**
     * Initialize text tile components with error handling
     */
    initTextTiles() {
        const textTiles = this.container.querySelectorAll('.masonry-item--text');
        let successfulInitializations = 0;

        textTiles.forEach((tile, index) => {
            try {
                const component = new TextTile(tile, {
                    controller: this,
                    index: index
                });

                // Vérifier si l'initialisation a réussi
                if (component.element && !component.element.classList.contains('text-tile--init-failed')) {
                    this.textTiles.push(component);
                    this.components.set(tile, component);
                    successfulInitializations++;
                } else {
                    console.warn(`TextTile ${index}: Initialization failed - marking as simple text`);
                    tile.classList.add('text-tile--simple');
                }
            } catch (error) {
                console.error(`TextTile ${index}: Initialization error`, error);
                tile.classList.add('text-tile--error');
            }
        });

        console.log(`MasonryController: Initialized ${successfulInitializations} text tiles (${textTiles.length} total)`);
    }

    /**
     * Get all project images for the image viewer with validation
     */
    getProjectImages() {
        const images = [];

        // Depuis les image tiles
        this.imageTiles.forEach(tile => {
            const imageData = tile.getImageData();
            if (imageData && this.validateImageData(imageData)) {
                images.push(imageData);
            }
        });

        // Depuis les project tiles qui contiennent des images
        this.projectTiles.forEach(tile => {
            const projectData = tile.getState().projectData;
            if (projectData && projectData.imageUrl && this.validateImageUrl(projectData.imageUrl)) {
                images.push({
                    id: `project-${projectData.id}`,
                    src: projectData.imageUrl,
                    title: projectData.title,
                    alt: projectData.title || 'Project Image'
                });
            }
        });

        return images;
    }

    /**
     * Validate image data
     */
    validateImageData(imageData) {
        if (!imageData || typeof imageData !== 'object') {
            return false;
        }

        const url = imageData.src || imageData.fullUrl || imageData.mediumUrl;
        return this.validateImageUrl(url);
    }

    /**
     * Validate image URL
     */
    validateImageUrl(url) {
        if (!url || typeof url !== 'string' || url.trim() === '') {
            return false;
        }

        try {
            new URL(url, window.location.origin);
            return true;
        } catch (e) {
            return false;
        }
    }
    
    /**
     * Initialize project tile components
     */
    initProjectTiles() {
        const projectTiles = this.container.querySelectorAll('.masonry-item--project');
        
        projectTiles.forEach((tile, index) => {
            const component = new ProjectTile(tile, {
                controller: this,
                index: index
            });
            
            this.projectTiles.push(component);
            this.components.set(tile, component);
        });
        
        console.log(`MasonryController: Initialized ${projectTiles.length} project tiles`);
    }
    
    /**
     * Initialize image tile components
     */
    initImageTiles() {
        const imageTiles = this.container.querySelectorAll('.masonry-item--image');
        
        imageTiles.forEach((tile, index) => {
            const component = new ImageTile(tile, {
                controller: this,
                index: index
            });
            
            this.imageTiles.push(component);
            this.components.set(tile, component);
        });
        
        console.log(`MasonryController: Initialized ${imageTiles.length} image tiles`);
    }
    
    /**
     * Initialize logo tile component
     */
    initLogoTile() {
        const logoTile = this.container.querySelector('.masonry-item--logo');
        
        if (logoTile) {
            // Get cabinet data from data attribute
            let cabinetData = {};
            try {
                const cabinetDataAttr = logoTile.getAttribute('data-cabinet-info');
                if (cabinetDataAttr) {
                    cabinetData = JSON.parse(cabinetDataAttr);
                }
            } catch (error) {
                console.warn('MasonryController: Failed to parse cabinet data', error);
                cabinetData = {};
            }
            
            this.logoTile = new LogoTile(logoTile, {
                controller: this,
                cabinetData: cabinetData
            });
            
            this.components.set(logoTile, this.logoTile);
            console.log('MasonryController: Initialized logo tile with cabinet data', cabinetData);
        }
    }

    /**
     * Initialize overlay components
     */
    initOverlays() {
        // Initialize image viewer
        let imageViewerElement = document.getElementById('image-viewer');
        if (!imageViewerElement) {
            // Create image viewer if it doesn't exist
            imageViewerElement = this.createImageViewer();
        }

        // Ne pas passer les images lors de l'initialisation - elles seront chargées à la demande
        this.imageViewer = new ImageViewer(imageViewerElement, {
            controller: this
            // Suppression de: images: this.getProjectImages()
        });


        console.log('MasonryController: Initialized overlay components');
    }

    /**
     * Bind global events
     */
    bindEvents() {
        // Window resize
        window.addEventListener('resize', this.handleResize);
        
        // Keyboard events
        document.addEventListener('keydown', this.handleKeydown.bind(this));
        
        // Custom events from components
        this.container.addEventListener('textTile:toggle', this.handleTextTileToggle);
        this.container.addEventListener('projectTile:click', this.handleProjectTileClick);
        this.container.addEventListener('imageTile:click', this.handleImageTileClick);
        this.container.addEventListener('logoTile:click', this.handleLogoClick);
        this.container.addEventListener('logoTile:contact', this.handleContactClick);
    }
    
    /**
     * Handle window resize
     */
    handleResize() {
        if (this.masonry) {
            this.masonry.layout();
        }
        
        // Notify components about resize
        this.components.forEach(component => {
            if (typeof component.handleResize === 'function') {
                component.handleResize();
            }
        });
    }
    
    /**
     * Handle keyboard events
     */
    handleKeydown(event) {
        // Escape key - close overlays
        if (event.key === 'Escape') {
            if (this.imageViewer && this.imageViewer.isVisible()) {
                this.imageViewer.close();
                event.preventDefault();
            } else if (this.contactOverlay && this.contactOverlay.isVisible()) {
                this.contactOverlay.close();
                event.preventDefault();
            }
        }
        
        // Arrow keys in image viewer
        if (this.imageViewer && this.imageViewer.isVisible()) {
            if (event.key === 'ArrowLeft') {
                this.imageViewer.previous();
                event.preventDefault();
            } else if (event.key === 'ArrowRight') {
                this.imageViewer.next();
                event.preventDefault();
            }
        }
    }
    
    /**
     * Handle text tile toggle
     */
    handleTextTileToggle(event) {
        const { tile, expanded } = event.detail;
        
        // Re-layout masonry after expansion/collapse
        setTimeout(() => {
            this.relayout();
        }, 300); // Wait for animation to complete
    }
    
    /**
     * Handle project tile click
     */
    handleProjectTileClick(event) {
        const { projectId, tile } = event.detail;
        
        // Navigate to project page
        if (projectId) {
            window.location.href = `/project/${projectId}`;
        }
    }
    
    /**
     * Handle image tile click
     */
    handleImageTileClick(event) {
        const { imageId, imageIndex } = event.detail;
        
        // Load current project images and open image viewer
        if (this.imageViewer) {
            const projectImages = this.getProjectImages();
            if (projectImages.length > 0) {
                // Update the image viewer with current images
                this.imageViewer.updateImages(projectImages);
                this.imageViewer.show(imageIndex || 0);
            } else {
                console.warn('MasonryController: No images available for image viewer');
            }
        }
    }
    
    /**
     * Handle logo click
     */
    handleLogoClick(event) {
        // Navigate to homepage
        window.location.href = '/';
    }
    
    /**
     * Handle contact button click
     */
    handleContactClick(event) {
        // Show contact overlay
        if (this.contactOverlay) {
            this.contactOverlay.show();
        }
    }
    
    /**
     * Relayout masonry grid
     */
    relayout() {
        if (this.masonry) {
            this.masonry.layout();
        }
    }
    
    /**
     * Add entrance animations to items
     */
    animateItemsEntrance() {
        const items = this.container.querySelectorAll('.masonry-item');
        
        items.forEach((item, index) => {
            setTimeout(() => {
                item.classList.add('animate-in');
            }, index * 100);
        });
    }

    /**
     * Create image viewer element
     */
    createImageViewer() {
        const viewer = document.createElement('div');
        viewer.id = 'image-viewer';
        viewer.className = 'image-viewer';
        viewer.style.display = 'none';
        viewer.innerHTML = `
            <div class="image-viewer__backdrop"></div>
            <div class="image-viewer__container">
                <button class="image-viewer__close" aria-label="Close viewer">
                    <i class="fas fa-times"></i>
                </button>
                <button class="image-viewer__nav image-viewer__nav--prev" aria-label="Previous image">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <div class="image-viewer__content">
                    <img src="" alt="" class="image-viewer__image" />
                    <div class="image-viewer__info">
                        <h4 class="image-viewer__title"></h4>
                        <p class="image-viewer__description"></p>
                    </div>
                </div>
                <button class="image-viewer__nav image-viewer__nav--next" aria-label="Next image">
                    <i class="fas fa-chevron-right"></i>
                </button>
            </div>
        `;
        
        document.body.appendChild(viewer);
        return viewer;
    }
    
    /**
     * Create contact overlay element
     */
    createContactOverlay() {
        const overlay = document.createElement('div');
        overlay.id = 'contact-overlay';
        overlay.className = 'contact-overlay';
        overlay.style.display = 'none';
        overlay.innerHTML = `
            <div class="contact-overlay__backdrop"></div>
            <div class="contact-overlay__content">
                <button class="contact-overlay__close" aria-label="Close">
                    <i class="fas fa-times"></i>
                </button>
                <div class="contact-overlay__info">
                    <h3>Loading...</h3>
                </div>
            </div>
        `;
        
        document.body.appendChild(overlay);
        return overlay;
    }
    
    /**
     * Utility function: Debounce
     */
    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
    
    /**
     * Destroy the masonry controller
     */
    destroy() {
        // Remove event listeners
        window.removeEventListener('resize', this.handleResize);
        document.removeEventListener('keydown', this.handleKeydown);
        
        // Destroy components
        this.components.forEach(component => {
            if (typeof component.destroy === 'function') {
                component.destroy();
            }
        });
        
        // Destroy masonry
        if (this.masonry) {
            this.masonry.destroy();
        }
        
        // Clear references
        this.components.clear();
        this.textTiles = [];
        this.projectTiles = [];
        this.imageTiles = [];
        this.logoTile = null;
        this.imageViewer = null;
        this.contactOverlay = null;
        this.isInitialized = false;
        
        console.log('MasonryController: Destroyed');
    }
}

// Export for use in modules or make available globally
if (typeof module !== 'undefined' && module.exports) {
    module.exports = MasonryController;
} else {
    window.MasonryController = MasonryController;
}

// Auto-initialize if container exists
document.addEventListener('DOMContentLoaded', () => {
    const container = document.querySelector('.masonry-page');
    if (container) {
        window.masonryController = new MasonryController(container);
    }
});