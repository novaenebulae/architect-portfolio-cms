/**
 * Lazy Loading Utilities
 * Provides lazy loading functionality for images and content in masonry layout
 */

class LazyLoader {
    constructor(options = {}) {
        // Configuration
        this.config = {
            rootMargin: '50px',
            threshold: 0.1,
            imageSelector: 'img[data-src]',
            loadingClass: 'lazy-loading',
            loadedClass: 'lazy-loaded',
            errorClass: 'lazy-error',
            fadeInDuration: 300,
            retryAttempts: 3,
            retryDelay: 1000,
            ...options
        };
        
        // State
        this.observer = null;
        this.loadingImages = new Map();
        this.loadedImages = new Set();
        this.failedImages = new Set();
        
        // Statistics
        this.stats = {
            total: 0,
            loaded: 0,
            failed: 0,
            cached: 0
        };
        
        this.init();
    }
    
    /**
     * Initialize the lazy loader
     */
    init() {
        // Check for IntersectionObserver support
        if (!('IntersectionObserver' in window)) {
            console.warn('LazyLoader: IntersectionObserver not supported, loading all images immediately');
            this.loadAllImages();
            return;
        }
        
        // Create intersection observer
        this.observer = new IntersectionObserver(
            (entries) => this.handleIntersection(entries),
            {
                rootMargin: this.config.rootMargin,
                threshold: this.config.threshold
            }
        );
        
        // Start observing existing images
        this.observeImages();
        
        console.log('LazyLoader: Initialized with IntersectionObserver support');
    }
    
    /**
     * Handle intersection observer entries
     * @param {Array} entries - Intersection observer entries
     */
    handleIntersection(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                this.loadImage(img);
                this.observer.unobserve(img);
            }
        });
    }
    
    /**
     * Observe all images with lazy loading attributes
     * @param {HTMLElement} container - Container to search within (defaults to document)
     */
    observeImages(container = document) {
        const images = container.querySelectorAll(this.config.imageSelector);
        
        images.forEach(img => {
            if (!this.loadedImages.has(img) && !this.loadingImages.has(img)) {
                this.observer.observe(img);
                this.stats.total++;
            }
        });
        
        console.log(`LazyLoader: Observing ${images.length} images`);
    }
    
    /**
     * Load a specific image
     * @param {HTMLImageElement} img - Image element to load
     * @returns {Promise} Promise that resolves when image loads
     */
    loadImage(img) {
        return new Promise((resolve, reject) => {
            // Skip if already loaded or loading
            if (this.loadedImages.has(img) || this.loadingImages.has(img)) {
                resolve(img);
                return;
            }
            
            const src = img.getAttribute('data-src');
            if (!src) {
                reject(new Error('No data-src attribute found'));
                return;
            }
            
            // Mark as loading
            this.loadingImages.set(img, { attempts: 0, resolve, reject });
            img.classList.add(this.config.loadingClass);
            
            // Attempt to load image
            this.attemptImageLoad(img, src);
        });
    }
    
    /**
     * Attempt to load an image with retry logic
     * @param {HTMLImageElement} img - Image element
     * @param {string} src - Image source URL
     */
    attemptImageLoad(img, src) {
        const loadingInfo = this.loadingImages.get(img);
        if (!loadingInfo) return;
        
        loadingInfo.attempts++;
        
        // Create new image for preloading
        const preloadImg = new Image();
        
        preloadImg.onload = () => {
            this.handleImageLoadSuccess(img, src);
        };
        
        preloadImg.onerror = () => {
            this.handleImageLoadError(img, src);
        };
        
        // Start loading
        preloadImg.src = src;
    }
    
    /**
     * Handle successful image load
     * @param {HTMLImageElement} img - Image element
     * @param {string} src - Image source URL
     */
    handleImageLoadSuccess(img, src) {
        const loadingInfo = this.loadingImages.get(img);
        if (!loadingInfo) return;
        
        // Update image source
        img.src = src;
        img.removeAttribute('data-src');
        
        // Update classes
        img.classList.remove(this.config.loadingClass);
        img.classList.add(this.config.loadedClass);
        
        // Add fade-in animation
        if (this.config.fadeInDuration > 0) {
            img.style.opacity = '0';
            img.style.transition = `opacity ${this.config.fadeInDuration}ms ease-in-out`;
            
            // Trigger fade-in
            requestAnimationFrame(() => {
                img.style.opacity = '1';
                
                // Clean up after animation
                setTimeout(() => {
                    img.style.transition = '';
                }, this.config.fadeInDuration);
            });
        }
        
        // Update state
        this.loadingImages.delete(img);
        this.loadedImages.add(img);
        this.stats.loaded++;
        
        // Check if image was cached
        if (img.complete && img.naturalHeight !== 0) {
            this.stats.cached++;
        }
        
        // Resolve promise
        loadingInfo.resolve(img);
        
        // Dispatch load event
        img.dispatchEvent(new CustomEvent('lazy-loaded', {
            detail: { src, attempts: loadingInfo.attempts }
        }));
        
        console.log(`LazyLoader: Successfully loaded image: ${src}`);
    }
    
    /**
     * Handle image load error
     * @param {HTMLImageElement} img - Image element
     * @param {string} src - Image source URL
     */
    handleImageLoadError(img, src) {
        const loadingInfo = this.loadingImages.get(img);
        if (!loadingInfo) return;
        
        // Retry if attempts remaining
        if (loadingInfo.attempts < this.config.retryAttempts) {
            console.warn(`LazyLoader: Retrying image load (attempt ${loadingInfo.attempts + 1}/${this.config.retryAttempts}): ${src}`);
            
            setTimeout(() => {
                this.attemptImageLoad(img, src);
            }, this.config.retryDelay * loadingInfo.attempts);
            
            return;
        }
        
        // Max retries reached - mark as failed
        img.classList.remove(this.config.loadingClass);
        img.classList.add(this.config.errorClass);
        
        // Update state
        this.loadingImages.delete(img);
        this.failedImages.add(img);
        this.stats.failed++;
        
        // Reject promise
        const error = new Error(`Failed to load image after ${this.config.retryAttempts} attempts: ${src}`);
        loadingInfo.reject(error);
        
        // Dispatch error event
        img.dispatchEvent(new CustomEvent('lazy-error', {
            detail: { src, attempts: loadingInfo.attempts, error }
        }));
        
        console.error(`LazyLoader: Failed to load image: ${src}`);
    }
    
    /**
     * Load all images immediately (fallback for no IntersectionObserver)
     */
    loadAllImages() {
        const images = document.querySelectorAll(this.config.imageSelector);
        const promises = Array.from(images).map(img => this.loadImage(img));
        
        return Promise.allSettled(promises);
    }
    
    /**
     * Refresh lazy loading for new content
     * @param {HTMLElement} container - Container with new images
     */
    refresh(container = document) {
        if (!this.observer) {
            // Fallback mode - load all new images
            const images = container.querySelectorAll(this.config.imageSelector);
            images.forEach(img => this.loadImage(img));
            return;
        }
        
        // Observe new images
        this.observeImages(container);
    }
    
    /**
     * Force load a specific image or all images in a container
     * @param {HTMLElement|string} target - Image element, selector, or container
     */
    forceLoad(target) {
        let images;
        
        if (typeof target === 'string') {
            images = document.querySelectorAll(target);
        } else if (target instanceof HTMLImageElement) {
            images = [target];
        } else if (target instanceof HTMLElement) {
            images = target.querySelectorAll(this.config.imageSelector);
        } else {
            console.error('LazyLoader: Invalid target for forceLoad');
            return Promise.resolve([]);
        }
        
        const promises = Array.from(images).map(img => {
            if (this.observer) {
                this.observer.unobserve(img);
            }
            return this.loadImage(img);
        });
        
        return Promise.allSettled(promises);
    }
    
    /**
     * Preload images that are likely to be needed soon
     * @param {Array|NodeList} images - Images to preload
     */
    preload(images) {
        const imageList = Array.isArray(images) ? images : Array.from(images);
        
        imageList.forEach(img => {
            const src = img.getAttribute('data-src') || img.src;
            if (src && !this.loadedImages.has(img)) {
                const preloadImg = new Image();
                preloadImg.src = src;
            }
        });
    }
    
    /**
     * Get loading statistics
     * @returns {Object} Loading statistics
     */
    getStats() {
        return {
            ...this.stats,
            loading: this.loadingImages.size,
            successRate: this.stats.total > 0 ? (this.stats.loaded / this.stats.total) * 100 : 0
        };
    }
    
    /**
     * Check if an image is loaded
     * @param {HTMLImageElement} img - Image element
     * @returns {boolean} True if image is loaded
     */
    isLoaded(img) {
        return this.loadedImages.has(img);
    }
    
    /**
     * Check if an image is loading
     * @param {HTMLImageElement} img - Image element
     * @returns {boolean} True if image is loading
     */
    isLoading(img) {
        return this.loadingImages.has(img);
    }
    
    /**
     * Check if an image has failed to load
     * @param {HTMLImageElement} img - Image element
     * @returns {boolean} True if image failed to load
     */
    hasFailed(img) {
        return this.failedImages.has(img);
    }
    
    /**
     * Reset failed images for retry
     */
    resetFailed() {
        this.failedImages.forEach(img => {
            img.classList.remove(this.config.errorClass);
            const src = img.getAttribute('data-src');
            if (src) {
                if (this.observer) {
                    this.observer.observe(img);
                } else {
                    this.loadImage(img);
                }
            }
        });
        
        this.failedImages.clear();
        this.stats.failed = 0;
    }
    
    /**
     * Destroy the lazy loader
     */
    destroy() {
        // Disconnect observer
        if (this.observer) {
            this.observer.disconnect();
            this.observer = null;
        }
        
        // Clear state
        this.loadingImages.clear();
        this.loadedImages.clear();
        this.failedImages.clear();
        
        // Reset statistics
        this.stats = {
            total: 0,
            loaded: 0,
            failed: 0,
            cached: 0
        };
        
        console.log('LazyLoader: Destroyed');
    }
}

/**
 * Lazy Loading Utilities - Static methods
 */
let LazyLoadingUtils = {
    
    /**
     * Create a lazy loading setup for images
     * @param {string} selector - Image selector
     * @param {Object} options - Lazy loading options
     * @returns {LazyLoader} Lazy loader instance
     */
    createImageLoader(selector = 'img[data-src]', options = {}) {
        return new LazyLoader({
            imageSelector: selector,
            ...options
        });
    },
    
    /**
     * Setup responsive lazy loading with different sources for different screen sizes
     * @param {HTMLImageElement} img - Image element
     * @param {Object} sources - Source URLs for different breakpoints
     */
    setupResponsiveImage(img, sources) {
        if (!img || !sources) return;
        
        const updateImageSource = () => {
            const viewport = MasonryUtils ? MasonryUtils.getViewportSize() : 
                { width: window.innerWidth, height: window.innerHeight };
            
            let selectedSource = sources.default;
            
            if (viewport.width <= 767 && sources.mobile) {
                selectedSource = sources.mobile;
            } else if (viewport.width <= 1199 && sources.tablet) {
                selectedSource = sources.tablet;
            } else if (sources.desktop) {
                selectedSource = sources.desktop;
            }
            
            if (selectedSource && img.getAttribute('data-src') !== selectedSource) {
                img.setAttribute('data-src', selectedSource);
            }
        };
        
        // Initial setup
        updateImageSource();
        
        // Update on resize (debounced)
        const debouncedUpdate = MasonryUtils ? 
            MasonryUtils.debounce(updateImageSource, 250) :
            updateImageSource;
        
        window.addEventListener('resize', debouncedUpdate);
        
        // Store cleanup function
        img._responsiveCleanup = () => {
            window.removeEventListener('resize', debouncedUpdate);
        };
    },
    
    /**
     * Convert regular images to lazy loading images
     * @param {HTMLElement} container - Container to convert images in
     * @param {Object} options - Conversion options
     */
    convertToLazy(container = document, options = {}) {
        const images = container.querySelectorAll('img:not([data-src])');
        
        images.forEach(img => {
            if (img.src && !img.hasAttribute('data-src')) {
                img.setAttribute('data-src', img.src);
                
                if (options.placeholder) {
                    img.src = options.placeholder;
                } else {
                    img.removeAttribute('src');
                }
                
                img.classList.add('lazy-image');
            }
        });
        
        return images.length;
    },
    
    /**
     * Create a loading placeholder for images
     * @param {number} width - Placeholder width
     * @param {number} height - Placeholder height
     * @param {string} color - Placeholder color
     * @returns {string} Data URL for placeholder
     */
    createPlaceholder(width = 300, height = 200, color = '#f0f0f0') {
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d');
        
        canvas.width = width;
        canvas.height = height;
        
        // Fill background
        ctx.fillStyle = color;
        ctx.fillRect(0, 0, width, height);
        
        // Add loading text (optional)
        ctx.fillStyle = '#999';
        ctx.font = '14px Arial';
        ctx.textAlign = 'center';
        ctx.fillText('Loading...', width / 2, height / 2);
        
        return canvas.toDataURL();
    },
    
    /**
     * Check browser support for lazy loading features
     * @returns {Object} Support information
     */
    checkSupport() {
        return {
            intersectionObserver: 'IntersectionObserver' in window,
            nativeLazyLoading: 'loading' in HTMLImageElement.prototype,
            webp: this.supportsWebP(),
            avif: this.supportsAvif()
        };
    },
    
    /**
     * Check WebP support
     * @returns {Promise<boolean>} True if WebP is supported
     */
    supportsWebP() {
        return new Promise(resolve => {
            const webP = new Image();
            webP.onload = webP.onerror = () => {
                resolve(webP.height === 2);
            };
            webP.src = 'data:image/webp;base64,UklGRjoAAABXRUJQVlA4IC4AAACyAgCdASoCAAIALmk0mk0iIiIiIgBoSygABc6WWgAA/veff/0PP8bA//LwYAAA';
        });
    },
    
    /**
     * Check AVIF support
     * @returns {Promise<boolean>} True if AVIF is supported
     */
    supportsAvif() {
        return new Promise(resolve => {
            const avif = new Image();
            avif.onload = avif.onerror = () => {
                resolve(avif.height === 2);
            };
            avif.src = 'data:image/avif;base64,AAAAIGZ0eXBhdmlmAAAAAGF2aWZtaWYxbWlhZk1BMUIAAADybWV0YQAAAAAAAAAoaGRscgAAAAAAAAAAcGljdAAAAAAAAAAAAAAAAGxpYmF2aWYAAAAADnBpdG0AAAAAAAEAAAAeaWxvYwAAAABEAAABAAEAAAABAAABGgAAABcAAAAoaWluZgAAAAAAAQAAABppbmZlAgAAAAABAABhdjAxQ29sb3IAAAAAamlwcnAAAABLaXBjbwAAABRpc3BlAAAAAAAAAAEAAAABAAAAEHBpeGkAAAAAAwgICAAAAAxhdjFDgQAMAAAAABNjb2xybmNseAACAAIABoAAAAAXaXBtYQAAAAAAAAABAAEEAQKDBAAAAB9tZGF0EgAKCBgABogQEDQgMgkQAAAAB8dSLfI=';
        });
    }
};

// Export for module systems
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { LazyLoader, LazyLoadingUtils };
}

// Make available globally
if (typeof window !== 'undefined') {
    window.LazyLoader = LazyLoader;
    window.LazyLoadingUtils = LazyLoadingUtils;
}