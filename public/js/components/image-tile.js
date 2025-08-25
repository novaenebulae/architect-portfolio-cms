/**
 * ImageTile Component
 * Handles full-screen image viewing and gallery functionality for image tiles in masonry layout
 */

class ImageTile {
    constructor(element, options = {}) {
        this.element = element;
        this.controller = options.controller;
        this.index = options.index || 0;
        
        // Component state
        this.isLoaded = false;
        this.isLoading = false;
        this.hasError = false;
        this.isHovered = false;
        
        // DOM elements
        this.imageContainer = null;
        this.image = null;
        this.overlay = null;
        this.fullscreenButton = null;
        
        // Image data
        this.imageId = null;
        this.imageData = {};
        
        // Configuration
        this.config = {
            hoverTransitionDuration: 200,
            overlayOpacity: 0.8,
            lazyLoadMargin: 50,
            activeClass: 'image-tile--active',
            hoverClass: 'image-tile--hover',
            loadingClass: 'image-tile--loading',
            loadedClass: 'image-tile--loaded',
            errorClass: 'image-tile--error',
            ...options
        };
        
        // Intersection Observer for lazy loading
        this.observer = null;
        
        this.init();
    }
    
    /**
     * Initialize the image tile component
     */
    init() {
        if (!this.element) {
            console.error('ImageTile: Element not found');
            return;
        }
        
        try {
            // Find DOM elements
            this.findElements();
            
            // Extract image data
            this.extractImageData();
            
            // Validate required elements
            if (!this.validateElements()) {
                console.warn('ImageTile: Missing required elements');
                return;
            }
            
            // Setup lazy loading
            this.setupLazyLoading();
            
            // Bind events
            this.bindEvents();
            
            // Set initial state
            this.setupInitialState();
            
            console.log(`ImageTile ${this.index}: Initialized for image ${this.imageId}`);
            
        } catch (error) {
            console.error('ImageTile: Initialization failed', error);
        }
    }
    
    /**
     * Find and cache DOM elements
     */
    findElements() {
        this.imageContainer = this.element.querySelector('.image-tile__container');
        this.image = this.element.querySelector('.image-tile__image');
        this.overlay = this.element.querySelector('.image-tile__overlay');
        this.fullscreenButton = this.element.querySelector('.image-tile__fullscreen');
    }
    
    /**
     * Extract image data from element attributes
     */
    extractImageData() {
        this.imageId = this.element.getAttribute('data-image-id');
        
        // Extract image URLs and metadata
        this.imageData = {
            id: this.imageId,
            mediumUrl: this.image ? this.image.src : null,
            fullUrl: this.element.getAttribute('data-full-image'),
            title: this.element.getAttribute('data-image-title'),
            alt: this.image ? this.image.alt : '',
            originalSrc: this.image ? this.image.getAttribute('data-src') || this.image.src : null
        };
        
        // Set up lazy loading data
        if (this.image && this.image.hasAttribute('data-src')) {
            this.imageData.isLazy = true;
            this.imageData.lazySrc = this.image.getAttribute('data-src');
        }
    }
    
    /**
     * Validate that required elements are present
     */
    validateElements() {
        return this.imageContainer && this.image;
    }
    
    /**
     * Setup lazy loading if needed
     */
    setupLazyLoading() {
        if (!this.imageData.isLazy) {
            // Image is already loaded or doesn't need lazy loading
            this.checkImageLoadState();
            return;
        }
        
        // Setup intersection observer for lazy loading
        if ('IntersectionObserver' in window) {
            this.observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        this.loadImage();
                        this.observer.unobserve(this.element);
                    }
                });
            }, {
                rootMargin: `${this.config.lazyLoadMargin}px`
            });
            
            this.observer.observe(this.element);
        } else {
            // Fallback: load immediately if IntersectionObserver not supported
            this.loadImage();
        }
    }
    
    /**
     * Load the image (for lazy loading)
     */
    loadImage() {
        if (this.isLoading || this.isLoaded || !this.imageData.lazySrc) {
            return;
        }
        
        this.isLoading = true;
        this.element.classList.add(this.config.loadingClass);
        
        // Create new image to preload
        const img = new Image();
        
        img.onload = () => {
            // Replace src with actual image
            this.image.src = this.imageData.lazySrc;
            this.imageData.mediumUrl = this.imageData.lazySrc;
            this.handleImageLoad();
        };
        
        img.onerror = () => {
            this.handleImageError();
        };
        
        img.src = this.imageData.lazySrc;
    }
    
    /**
     * Check current image load state
     */
    checkImageLoadState() {
        if (this.image.complete) {
            if (this.image.naturalWidth === 0) {
                this.handleImageError();
            } else {
                this.handleImageLoad();
            }
        }
    }
    
    /**
     * Bind event listeners
     */
    bindEvents() {
        // Click events for full-screen viewing
        this.element.addEventListener('click', (e) => {
            this.handleImageClick(e);
        });
        
        // Fullscreen button click
        if (this.fullscreenButton) {
            this.fullscreenButton.addEventListener('click', (e) => {
                e.stopPropagation();
                this.openFullscreen();
            });
        }
        
        // Hover events for overlay
        this.element.addEventListener('mouseenter', () => {
            this.showHoverState();
        });
        
        this.element.addEventListener('mouseleave', () => {
            this.hideHoverState();
        });
        
        // Keyboard events
        this.element.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                this.openFullscreen();
            }
        });
        
        // Image load events (if not lazy loaded)
        if (!this.imageData.isLazy && this.image) {
            this.image.addEventListener('load', () => {
                this.handleImageLoad();
            });
            
            this.image.addEventListener('error', () => {
                this.handleImageError();
            });
        }
    }
    
    /**
     * Setup initial state
     */
    setupInitialState() {
        // Hide overlay initially
        if (this.overlay) {
            this.overlay.style.opacity = '0';
            this.overlay.style.visibility = 'hidden';
        }
        
        // Set up accessibility
        this.setupAccessibility();
        
        // Set loading state if needed
        if (this.imageData.isLazy) {
            this.element.classList.add(this.config.loadingClass);
        }
    }
    
    /**
     * Setup accessibility attributes
     */
    setupAccessibility() {
        // Make tile focusable
        if (!this.element.hasAttribute('tabindex')) {
            this.element.setAttribute('tabindex', '0');
        }
        
        // Add ARIA labels
        const title = this.imageData.title || this.imageData.alt || 'Image';
        this.element.setAttribute('aria-label', `View ${title} in full screen`);
        this.element.setAttribute('role', 'button');
        
        // Fullscreen button accessibility
        if (this.fullscreenButton) {
            this.fullscreenButton.setAttribute('aria-label', `View ${title} in full screen`);
        }
    }
    
    /**
     * Handle image click
     */
    handleImageClick(e) {
        // Don't trigger if click was on fullscreen button
        if (this.fullscreenButton && this.fullscreenButton.contains(e.target)) {
            return;
        }
        
        this.openFullscreen();
    }
    
    /**
     * Open full-screen image viewer
     */
    openFullscreen() {
        if (!this.isLoaded && !this.imageData.fullUrl) {
            console.warn('ImageTile: Cannot open fullscreen - image not loaded or no full URL');
            return;
        }
        
        // Add active state
        this.element.classList.add(this.config.activeClass);
        
        // Prepare image data for viewer
        const viewerData = {
            id: this.imageData.id,
            src: this.imageData.fullUrl || this.imageData.mediumUrl,
            title: this.imageData.title,
            alt: this.imageData.alt,
            index: this.index
        };
        
        // Dispatch event to controller/viewer
        const fullscreenEvent = new CustomEvent('image-tile:fullscreen', {
            detail: {
                tile: this,
                imageData: viewerData,
                controller: this.controller
            }
        });
        
        this.element.dispatchEvent(fullscreenEvent);
        
        // If controller has image viewer, use it
        if (this.controller && this.controller.imageViewer) {
            this.controller.imageViewer.show(viewerData, this.index);
        }
        
        console.log(`ImageTile ${this.index}: Opening fullscreen for image ${this.imageId}`);
    }
    
    /**
     * Show hover state
     */
    showHoverState() {
        if (this.isHovered || !this.isLoaded) return;
        
        this.isHovered = true;
        this.element.classList.add(this.config.hoverClass);
        
        if (this.overlay) {
            this.overlay.style.transition = `opacity ${this.config.hoverTransitionDuration}ms ease, visibility ${this.config.hoverTransitionDuration}ms ease`;
            this.overlay.style.opacity = '1';
            this.overlay.style.visibility = 'visible';
        }
        
        // Dispatch hover event
        this.element.dispatchEvent(new CustomEvent('image-tile:hover-enter', {
            detail: { tile: this, imageData: this.imageData, controller: this.controller }
        }));
    }
    
    /**
     * Hide hover state
     */
    hideHoverState() {
        if (!this.isHovered) return;
        
        this.isHovered = false;
        this.element.classList.remove(this.config.hoverClass);
        
        if (this.overlay) {
            this.overlay.style.opacity = '0';
            this.overlay.style.visibility = 'hidden';
        }
        
        // Dispatch hover event
        this.element.dispatchEvent(new CustomEvent('image-tile:hover-leave', {
            detail: { tile: this, imageData: this.imageData, controller: this.controller }
        }));
    }
    
    /**
     * Handle image load success
     */
    handleImageLoad() {
        this.isLoading = false;
        this.isLoaded = true;
        this.hasError = false;
        
        this.element.classList.remove(this.config.loadingClass);
        this.element.classList.add(this.config.loadedClass);
        
        // Update accessibility
        this.setupAccessibility();
        
        // Dispatch load event
        this.element.dispatchEvent(new CustomEvent('image-tile:loaded', {
            detail: { tile: this, imageData: this.imageData, controller: this.controller }
        }));
        
        // Trigger masonry relayout if needed
        if (this.controller && this.controller.relayout) {
            this.controller.relayout();
        }
        
        console.log(`ImageTile ${this.index}: Image loaded successfully`);
    }
    
    /**
     * Handle image load error
     */
    handleImageError() {
        this.isLoading = false;
        this.isLoaded = false;
        this.hasError = true;
        
        this.element.classList.remove(this.config.loadingClass);
        this.element.classList.add(this.config.errorClass);
        
        // Show error placeholder or hide fullscreen functionality
        if (this.fullscreenButton) {
            this.fullscreenButton.style.display = 'none';
        }
        
        // Dispatch error event
        this.element.dispatchEvent(new CustomEvent('image-tile:error', {
            detail: { tile: this, imageData: this.imageData, controller: this.controller }
        }));
        
        console.warn(`ImageTile ${this.index}: Image failed to load for ${this.imageId}`);
    }
    
    /**
     * Update image data
     */
    updateImageData(newData) {
        this.imageData = { ...this.imageData, ...newData };
        
        // Update accessibility
        this.setupAccessibility();
    }
    
    /**
     * Get image data for the image viewer
     */
    getImageData() {
        if (!this.imageData) {
            return null;
        }
        
        return {
            id: this.imageId,
            src: this.imageData.mediumUrl || this.imageData.src,
            fullSrc: this.imageData.fullUrl || this.imageData.originalUrl || this.imageData.src,
            alt: this.imageData.alt || this.imageData.title || '',
            title: this.imageData.title || '',
            index: this.index
        };
    }
    
    /**
     * Get current state
     */
    getState() {
        return {
            isLoaded: this.isLoaded,
            isLoading: this.isLoading,
            hasError: this.hasError,
            isHovered: this.isHovered,
            imageId: this.imageId,
            imageData: this.imageData,
            element: this.element,
            index: this.index
        };
    }
    
    /**
     * Preload full-size image
     */
    preloadFullImage() {
        if (!this.imageData.fullUrl || this.imageData.fullUrl === this.imageData.mediumUrl) {
            return Promise.resolve();
        }
        
        return new Promise((resolve, reject) => {
            const img = new Image();
            img.onload = resolve;
            img.onerror = reject;
            img.src = this.imageData.fullUrl;
        });
    }
    
    /**
     * Destroy the component
     */
    destroy() {
        // Disconnect intersection observer
        if (this.observer) {
            this.observer.disconnect();
            this.observer = null;
        }
        
        // Remove active state
        this.element.classList.remove(this.config.activeClass);
        
        // Clear references
        this.element = null;
        this.controller = null;
        this.imageContainer = null;
        this.image = null;
        this.overlay = null;
        this.fullscreenButton = null;
        this.imageData = null;
        
        console.log(`ImageTile ${this.index}: Destroyed`);
    }
}

// Export for module systems
if (typeof module !== 'undefined' && module.exports) {
    module.exports = ImageTile;
}

// Make available globally
if (typeof window !== 'undefined') {
    window.ImageTile = ImageTile;
}