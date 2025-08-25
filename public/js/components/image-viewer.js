/**
 * ImageViewer Component - Version corrigée
 * Full-screen image viewer with navigation for gallery functionality
 */

class ImageViewer {
    constructor(element, options = {}) {
        this.element = element;
        this.controller = options.controller;
        this.options = options;

        // Component state
        this._isVisible = false;
        this.isAnimating = false;
        this.currentIndex = 0;
        this.images = []; // Initialiser avec tableau vide

        // DOM elements
        this.backdrop = null;
        this.container = null;
        this.closeButton = null;
        this.prevButton = null;
        this.nextButton = null;
        this.imageElement = null;
        this.imageInfo = null;
        this.imageTitle = null;
        this.imageCounter = null;
        this.currentCounter = null;
        this.totalCounter = null;
        this.errorElement = null;

        // Configuration
        this.config = {
            animationDuration: 300,
            imageTransitionDuration: 400,
            backdropOpacity: 0.9,
            activeClass: 'image-viewer--active',
            animatingClass: 'image-viewer--animating',
            loadingClass: 'image-viewer--loading',
            errorClass: 'image-viewer--error',
            bodyScrollLockClass: 'body-scroll-locked',
            focusTrapEnabled: true,
            closeOnBackdropClick: true,
            closeOnEscape: true,
            keyboardNavigation: true,
            swipeNavigation: true,
            preloadAdjacent: true,
            ...options
        };

        // Touch/swipe handling
        this.touchStart = null;
        this.touchEnd = null;
        this.minSwipeDistance = 50;

        // Focus management
        this.previousFocusElement = null;
        this.focusableElements = [];

        // Preloaded images cache
        this.preloadedImages = new Map();

        this.init();
    }

    /**
     * Initialize the image viewer component
     */
    init() {
        if (!this.element) {
            console.error('ImageViewer: Element not found');
            return;
        }

        try {
            // Find DOM elements
            this.findElements();

            // Validate required elements
            if (!this.validateElements()) {
                console.warn('ImageViewer: Missing required elements');
                return;
            }

            // Bind events
            this.bindEvents();

            // Set initial state
            this.setupInitialState();

            console.log('ImageViewer: Initialized successfully');

        } catch (error) {
            console.error('ImageViewer: Initialization failed', error);
        }
    }

    /**
     * Find and cache DOM elements
     */
    findElements() {
        this.backdrop = this.element.querySelector('.image-viewer__backdrop');
        this.container = this.element.querySelector('.image-viewer__container');
        this.closeButton = this.element.querySelector('.image-viewer__close');
        this.prevButton = this.element.querySelector('.image-viewer__nav--prev');
        this.nextButton = this.element.querySelector('.image-viewer__nav--next');
        this.imageElement = this.element.querySelector('.image-viewer__image');
        this.imageInfo = this.element.querySelector('.image-viewer__info');
        this.imageTitle = this.element.querySelector('.image-viewer__title');
        this.imageCounter = this.element.querySelector('.image-viewer__counter');
        this.currentCounter = this.element.querySelector('.image-viewer__current');
        this.totalCounter = this.element.querySelector('.image-viewer__total');

        // Alternative selectors
        if (!this.backdrop) {
            this.backdrop = this.element.querySelector('[data-viewer-backdrop]');
        }

        if (!this.closeButton) {
            this.closeButton = this.element.querySelector('[data-viewer-close]');
        }
    }

    /**
     * Validate that required elements are present
     */
    validateElements() {
        const requiredElements = [this.container, this.imageElement];
        const missingElements = requiredElements.filter(el => !el);

        if (missingElements.length > 0) {
            console.error('ImageViewer: Missing required elements');
            return false;
        }

        return true;
    }

    /**
     * Setup initial state
     */
    setupInitialState() {
        // Hide viewer initially
        this.element.style.display = 'none';
        this.element.setAttribute('aria-hidden', 'true');

        // Set up accessibility
        this.setupAccessibility();

        // Create error element
        this.createErrorElement();
    }

    /**
     * Create error display element
     */
    createErrorElement() {
        this.errorElement = document.createElement('div');
        this.errorElement.className = 'image-viewer__error';
        this.errorElement.style.display = 'none';
        this.errorElement.innerHTML = `
            <div class="image-viewer__error-content">
                <i class="fas fa-exclamation-triangle"></i>
                <h3>Impossible de charger l'image</h3>
                <p>L'image demandée n'a pas pu être chargée.</p>
                <button class="btn btn--secondary image-viewer__error-close">
                    Fermer
                </button>
            </div>
        `;

        this.container.appendChild(this.errorElement);

        // Bind error close button
        const errorCloseBtn = this.errorElement.querySelector('.image-viewer__error-close');
        if (errorCloseBtn) {
            errorCloseBtn.addEventListener('click', () => this.hide());
        }
    }

    /**
     * Setup accessibility attributes
     */
    setupAccessibility() {
        this.element.setAttribute('role', 'dialog');
        this.element.setAttribute('aria-modal', 'true');
        this.element.setAttribute('aria-label', 'Visionneuse d\'images');

        if (this.prevButton) {
            this.prevButton.setAttribute('aria-label', 'Image précédente');
        }

        if (this.nextButton) {
            this.nextButton.setAttribute('aria-label', 'Image suivante');
        }

        if (this.closeButton) {
            this.closeButton.setAttribute('aria-label', 'Fermer la visionneuse');
        }
    }

    /**
     * Update images for the viewer
     */
    updateImages(images) {
        // Validate and filter images
        this.images = Array.isArray(images) ? images.filter(img => this.validateImageData(img)) : [];
        console.log(`ImageViewer: Updated with ${this.images.length} valid images`);
    }

    /**
     * Show the image viewer with specific image
     */
    show(imageIndex = 0) {
        if (this._isVisible || this.isAnimating) {
            console.warn('ImageViewer: Already visible or animating');
            return;
        }

        // Get images from controller if not already set
        if (this.images.length === 0 && this.controller) {
            const controllerImages = this.getImagesFromController();
            this.updateImages(controllerImages);
        }

        if (this.images.length === 0) {
            console.warn('ImageViewer: No images available to display');
            this.showError('Aucune image disponible');
            return;
        }

        // Validate image index
        this.currentIndex = Math.max(0, Math.min(imageIndex, this.images.length - 1));

        this.isAnimating = true;

        // Store previous focus element
        this.previousFocusElement = document.activeElement;

        // Show viewer
        this.element.style.display = 'block';
        this.element.setAttribute('aria-hidden', 'false');

        // Lock body scroll
        document.body.classList.add(this.config.bodyScrollLockClass);

        // Load and display current image
        this.loadCurrentImage();

        // Force reflow and add active class
        this.element.offsetHeight;
        this.element.classList.add(this.config.activeClass, this.config.animatingClass);

        // Setup focus trap
        this.setupFocusTrap();

        // Focus close button
        setTimeout(() => {
            if (this.closeButton) {
                this.closeButton.focus();
            }
        }, 50);

        // Complete animation
        setTimeout(() => {
            this.isAnimating = false;
            this._isVisible = true;
            this.element.classList.remove(this.config.animatingClass);

            // Preload adjacent images
            if (this.config.preloadAdjacent) {
                this.preloadAdjacentImages();
            }

            // Dispatch event
            this.element.dispatchEvent(new CustomEvent('image-viewer:shown', {
                detail: {
                    viewer: this,
                    currentIndex: this.currentIndex,
                    totalImages: this.images.length,
                    controller: this.controller
                }
            }));

        }, this.config.animationDuration);

        console.log(`ImageViewer: Showing image ${this.currentIndex + 1} of ${this.images.length}`);
    }

    /**
     * Get images from controller
     */
    getImagesFromController() {
        const images = [];

        if (!this.controller) {
            console.warn('ImageViewer: No controller available');
            return images;
        }

        // Get images from image tiles
        if (this.controller.imageTiles && Array.isArray(this.controller.imageTiles)) {
            this.controller.imageTiles.forEach(tile => {
                const imageData = tile.getImageData ? tile.getImageData() : null;
                if (this.validateImageData(imageData)) {
                    images.push(imageData);
                }
            });
        }

        // Get images from project tiles
        if (this.controller.projectTiles && Array.isArray(this.controller.projectTiles)) {
            this.controller.projectTiles.forEach(tile => {
                const state = tile.getState ? tile.getState() : null;
                const projectData = state && state.projectData ? state.projectData : null;

                if (projectData && projectData.imageUrl && this.validateImageUrl(projectData.imageUrl)) {
                    images.push({
                        id: `project-${projectData.id}`,
                        src: projectData.imageUrl,
                        title: projectData.title || 'Projet',
                        alt: projectData.title || 'Image de projet'
                    });
                }
            });
        }

        console.log(`ImageViewer: Found ${images.length} images from controller`);
        return images;
    }

    /**
     * Load current image
     */
    loadCurrentImage() {
        if (this.currentIndex < 0 || this.currentIndex >= this.images.length) {
            console.error('ImageViewer: Invalid current index');
            this.showError('Index d\'image invalide');
            return;
        }

        const currentImage = this.images[this.currentIndex];

        // Hide error display
        this.hideError();

        // Show loading state
        this.element.classList.add(this.config.loadingClass);

        // Clear any existing image error handlers
        if (this.imageElement) {
            // Clone the image element to remove all event listeners
            const newImageElement = this.imageElement.cloneNode(true);
            this.imageElement.parentNode.replaceChild(newImageElement, this.imageElement);
            this.imageElement = newImageElement;
        }

        // Set up new load handlers
        const handleLoad = () => {
            this.element.classList.remove(this.config.loadingClass);
            this.element.classList.remove(this.config.errorClass);
            this.updateImageInfo(currentImage);
            this.updateNavigationButtons();

            console.log(`ImageViewer: Successfully loaded image ${this.currentIndex + 1}`);

            // Dispatch load event
            this.element.dispatchEvent(new CustomEvent('image-viewer:image-loaded', {
                detail: {
                    viewer: this,
                    currentIndex: this.currentIndex,
                    controller: this.controller
                }
            }));
        };

        const handleError = () => {
            this.element.classList.remove(this.config.loadingClass);
            console.error(`ImageViewer: Failed to load image at index ${this.currentIndex}:`, currentImage.src);
            this.showError(`Impossible de charger l'image`);
        };

        // Bind events
        this.imageElement.addEventListener('load', handleLoad, { once: true });
        this.imageElement.addEventListener('error', handleError, { once: true });

        // Start loading
        this.imageElement.src = currentImage.src;
        this.imageElement.alt = currentImage.alt || currentImage.title || '';
        this.imageElement.style.display = 'block';
    }

    /**
     * Update image info display
     */
    updateImageInfo(imageData) {
        // Update title
        if (this.imageTitle) {
            this.imageTitle.textContent = imageData.title || imageData.alt || '';
        }

        // Update counter
        if (this.currentCounter) {
            this.currentCounter.textContent = (this.currentIndex + 1).toString();
        }

        if (this.totalCounter) {
            this.totalCounter.textContent = this.images.length.toString();
        }

        // Update ARIA label
        this.element.setAttribute('aria-label',
            `Visionneuse d'images: ${imageData.title || 'Image'} (${this.currentIndex + 1} sur ${this.images.length})`
        );
    }

    /**
     * Update navigation buttons
     */
    updateNavigationButtons() {
        const hasMultipleImages = this.images.length > 1;

        if (this.prevButton) {
            this.prevButton.style.display = hasMultipleImages ? 'flex' : 'none';
        }

        if (this.nextButton) {
            this.nextButton.style.display = hasMultipleImages ? 'flex' : 'none';
        }

        if (this.imageCounter) {
            this.imageCounter.style.display = hasMultipleImages ? 'block' : 'none';
        }
    }

    /**
     * Show error message
     */
    showError(message) {
        if (this.imageElement) {
            this.imageElement.style.display = 'none';
        }

        if (this.errorElement) {
            const errorContent = this.errorElement.querySelector('.image-viewer__error-content p');
            if (errorContent) {
                errorContent.textContent = message;
            }
            this.errorElement.style.display = 'flex';
        }

        this.element.classList.add(this.config.errorClass);
        this.updateNavigationButtons();
    }

    /**
     * Hide error message
     */
    hideError() {
        if (this.errorElement) {
            this.errorElement.style.display = 'none';
        }
        this.element.classList.remove(this.config.errorClass);
    }

    /**
     * Validate image data
     */
    validateImageData(imageData) {
        if (!imageData || typeof imageData !== 'object') {
            return false;
        }

        const url = imageData.src || imageData.fullUrl || imageData.mediumUrl || imageData.url;
        return this.validateImageUrl(url);
    }

    /**
     * Validate image URL
     */
    validateImageUrl(url) {
        if (!url || typeof url !== 'string' || url.trim() === '') {
            return false;
        }

        url = url.trim();

        // Accept data URLs
        if (url.startsWith('data:image/')) {
            return true;
        }

        // Accept blob URLs
        if (url.startsWith('blob:')) {
            return true;
        }

        // Check for common image extensions
        const imageExtensions = ['.jpg', '.jpeg', '.png', '.gif', '.webp', '.svg', '.bmp'];
        const lowerUrl = url.toLowerCase();
        const hasImageExtension = imageExtensions.some(ext => lowerUrl.includes(ext));

        // Try to create URL - this validates both absolute and relative URLs
        try {
            new URL(url, window.location.origin);
            return true;
        } catch (e) {
            // For relative URLs without extension, be more permissive
            if (url.startsWith('/') && hasImageExtension) {
                return true;
            }

            console.warn('ImageViewer: Invalid URL:', url);
            return false;
        }
    }

    /**
     * Navigation methods
     */
    prev() {
        if (!this._isVisible || this.isAnimating || this.images.length <= 1) return;

        const newIndex = this.currentIndex > 0 ? this.currentIndex - 1 : this.images.length - 1;
        this.goToImage(newIndex);
    }

    next() {
        if (!this._isVisible || this.isAnimating || this.images.length <= 1) return;

        const newIndex = this.currentIndex < this.images.length - 1 ? this.currentIndex + 1 : 0;
        this.goToImage(newIndex);
    }

    goToImage(index) {
        if (!this._isVisible || this.isAnimating || index === this.currentIndex) return;

        if (index < 0 || index >= this.images.length) return;

        this.isAnimating = true;
        this.currentIndex = index;
        this.element.classList.add(this.config.animatingClass);

        this.loadCurrentImage();

        setTimeout(() => {
            this.isAnimating = false;
            this.element.classList.remove(this.config.animatingClass);

            if (this.config.preloadAdjacent) {
                this.preloadAdjacentImages();
            }

            this.element.dispatchEvent(new CustomEvent('image-viewer:navigate', {
                detail: {
                    viewer: this,
                    currentIndex: this.currentIndex,
                    totalImages: this.images.length,
                    controller: this.controller
                }
            }));

        }, this.config.imageTransitionDuration);
    }

    /**
     * Preload adjacent images
     */
    preloadAdjacentImages() {
        if (this.images.length <= 1) return;

        const preloadIndexes = [];

        // Previous image
        const prevIndex = this.currentIndex > 0 ? this.currentIndex - 1 : this.images.length - 1;
        preloadIndexes.push(prevIndex);

        // Next image
        const nextIndex = this.currentIndex < this.images.length - 1 ? this.currentIndex + 1 : 0;
        preloadIndexes.push(nextIndex);

        preloadIndexes.forEach(index => {
            const image = this.images[index];
            if (image && image.src && !this.preloadedImages.has(image.src)) {
                const img = new Image();
                img.onload = () => console.log(`ImageViewer: Preloaded image ${index + 1}`);
                img.onerror = () => console.warn(`ImageViewer: Failed to preload image ${index + 1}`);
                img.src = image.src;
                this.preloadedImages.set(image.src, img);
            }
        });
    }

    /**
     * Hide the viewer
     */
    hide() {
        if (!this._isVisible || this.isAnimating) return;

        this.isAnimating = true;

        this.element.classList.remove(this.config.activeClass);
        this.element.classList.add(this.config.animatingClass);

        setTimeout(() => {
            this.element.style.display = 'none';
            this.element.setAttribute('aria-hidden', 'true');
            this.element.classList.remove(this.config.animatingClass);

            document.body.classList.remove(this.config.bodyScrollLockClass);

            if (this.previousFocusElement) {
                this.previousFocusElement.focus();
                this.previousFocusElement = null;
            }

            this.isAnimating = false;
            this._isVisible = false;

            // Clear current image to free memory
            if (this.imageElement) {
                this.imageElement.src = '';
            }

            this.element.dispatchEvent(new CustomEvent('image-viewer:hidden', {
                detail: { viewer: this, controller: this.controller }
            }));

        }, this.config.animationDuration);
    }

    /**
     * Event binding
     */
    bindEvents() {
        // Close button
        if (this.closeButton) {
            this.closeButton.addEventListener('click', (e) => {
                e.preventDefault();
                this.hide();
            });
        }

        // Backdrop click
        if (this.backdrop && this.config.closeOnBackdropClick) {
            this.backdrop.addEventListener('click', (e) => {
                if (e.target === this.backdrop) {
                    this.hide();
                }
            });
        }

        // Navigation buttons
        if (this.prevButton) {
            this.prevButton.addEventListener('click', (e) => {
                e.preventDefault();
                this.prev();
            });
        }

        if (this.nextButton) {
            this.nextButton.addEventListener('click', (e) => {
                e.preventDefault();
                this.next();
            });
        }

        // Keyboard events
        this.element.addEventListener('keydown', (e) => {
            if (!this._isVisible) return;

            switch (e.key) {
                case 'Escape':
                    if (this.config.closeOnEscape) {
                        e.preventDefault();
                        this.hide();
                    }
                    break;
                case 'ArrowLeft':
                    if (this.config.keyboardNavigation) {
                        e.preventDefault();
                        this.prev();
                    }
                    break;
                case 'ArrowRight':
                    if (this.config.keyboardNavigation) {
                        e.preventDefault();
                        this.next();
                    }
                    break;
                case 'Tab':
                    if (this.config.focusTrapEnabled) {
                        this.handleTabKey(e);
                    }
                    break;
            }
        });

        // Touch events for mobile
        if (this.config.swipeNavigation && this.container) {
            this.container.addEventListener('touchstart', (e) => {
                this.touchStart = e.touches[0].clientX;
            }, { passive: true });

            this.container.addEventListener('touchend', (e) => {
                if (!this.touchStart) return;

                this.touchEnd = e.changedTouches[0].clientX;
                const swipeDistance = this.touchStart - this.touchEnd;

                if (Math.abs(swipeDistance) > this.minSwipeDistance) {
                    if (swipeDistance > 0) {
                        this.next(); // Swipe left = next
                    } else {
                        this.prev(); // Swipe right = prev
                    }
                }

                this.touchStart = null;
                this.touchEnd = null;
            }, { passive: true });
        }
    }

    /**
     * Setup focus trap
     */
    setupFocusTrap() {
        const focusableSelectors = [
            'button:not([disabled])',
            'a[href]',
            'input:not([disabled])',
            'select:not([disabled])',
            'textarea:not([disabled])',
            '[tabindex]:not([tabindex="-1"])'
        ];

        this.focusableElements = Array.from(
            this.element.querySelectorAll(focusableSelectors.join(', '))
        ).filter(el => {
            return el.offsetWidth > 0 && el.offsetHeight > 0 && !el.hidden;
        });
    }

    /**
     * Handle tab key for focus trap
     */
    handleTabKey(e) {
        if (this.focusableElements.length === 0) return;

        const firstElement = this.focusableElements[0];
        const lastElement = this.focusableElements[this.focusableElements.length - 1];

        if (e.shiftKey) {
            if (document.activeElement === firstElement) {
                e.preventDefault();
                lastElement.focus();
            }
        } else {
            if (document.activeElement === lastElement) {
                e.preventDefault();
                firstElement.focus();
            }
        }
    }

    /**
     * Public API methods
     */
    isVisible() {
        return this._isVisible === true;
    }

    getState() {
        return {
            isVisible: this._isVisible,
            isAnimating: this.isAnimating,
            currentIndex: this.currentIndex,
            totalImages: this.images.length,
            images: this.images,
            element: this.element
        };
    }

    /**
     * Destroy the component
     */
    destroy() {
        if (this._isVisible) {
            this.hide();
        }

        this.preloadedImages.clear();
        document.body.classList.remove(this.config.bodyScrollLockClass);

        // Clear references
        this.element = null;
        this.controller = null;
        this.images = [];
        this.preloadedImages = null;
        this.previousFocusElement = null;
        this.focusableElements = [];

        console.log('ImageViewer: Destroyed');
    }
}

// Expose to global scope
window.ImageViewer = ImageViewer;