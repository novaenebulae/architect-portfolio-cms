/**
 * Masonry Utilities
 * Helper functions for masonry layout operations and component interactions
 */

let MasonryUtils = {
    
    /**
     * Debounce function to limit function execution frequency
     * @param {Function} func - Function to debounce
     * @param {number} delay - Delay in milliseconds
     * @returns {Function} Debounced function
     */
    debounce(func, delay) {
        let timeoutId;
        return function (...args) {
            clearTimeout(timeoutId);
            timeoutId = setTimeout(() => func.apply(this, args), delay);
        };
    },
    
    /**
     * Throttle function to limit function execution frequency
     * @param {Function} func - Function to throttle
     * @param {number} delay - Delay in milliseconds
     * @returns {Function} Throttled function
     */
    throttle(func, delay) {
        let lastCall = 0;
        return function (...args) {
            const now = Date.now();
            if (now - lastCall >= delay) {
                lastCall = now;
                return func.apply(this, args);
            }
        };
    },
    
    /**
     * Wait for images to load in a container
     * @param {HTMLElement} container - Container element
     * @returns {Promise} Promise that resolves when all images are loaded
     */
    waitForImages(container) {
        if (!container) return Promise.resolve();
        
        const images = Array.from(container.querySelectorAll('img'));
        
        if (images.length === 0) {
            return Promise.resolve();
        }
        
        const imagePromises = images.map(img => {
            return new Promise((resolve) => {
                if (img.complete && img.naturalHeight !== 0) {
                    resolve();
                } else {
                    const onLoad = () => {
                        img.removeEventListener('load', onLoad);
                        img.removeEventListener('error', onLoad);
                        resolve();
                    };
                    img.addEventListener('load', onLoad);
                    img.addEventListener('error', onLoad);
                }
            });
        });
        
        return Promise.all(imagePromises);
    },
    
    /**
     * Get viewport dimensions
     * @returns {Object} Viewport width and height
     */
    getViewportSize() {
        return {
            width: window.innerWidth || document.documentElement.clientWidth,
            height: window.innerHeight || document.documentElement.clientHeight
        };
    },
    
    /**
     * Get current breakpoint based on viewport width
     * @returns {string} Current breakpoint (mobile, tablet, desktop)
     */
    getCurrentBreakpoint() {
        const width = this.getViewportSize().width;
        
        if (width <= 767) return 'mobile';
        if (width <= 1199) return 'tablet';
        return 'desktop';
    },
    
    /**
     * Get optimal column count for current viewport
     * @returns {number} Number of columns
     */
    getOptimalColumnCount() {
        const breakpoint = this.getCurrentBreakpoint();
        
        switch (breakpoint) {
            case 'mobile': return 2;
            case 'tablet': return 3;
            case 'desktop': return 4;
            default: return 4;
        }
    },
    
    /**
     * Calculate masonry item width based on column count
     * @param {HTMLElement} container - Masonry container
     * @param {number} columnCount - Number of columns
     * @param {number} gutter - Gutter size in pixels
     * @returns {number} Item width in pixels
     */
    calculateItemWidth(container, columnCount, gutter = 20) {
        if (!container) return 0;
        
        const containerWidth = container.offsetWidth;
        const totalGutter = (columnCount - 1) * gutter;
        return Math.floor((containerWidth - totalGutter) / columnCount);
    },
    
    /**
     * Get element's position relative to viewport
     * @param {HTMLElement} element - Target element
     * @returns {Object} Position coordinates and dimensions
     */
    getElementViewportPosition(element) {
        if (!element) return null;
        
        const rect = element.getBoundingClientRect();
        return {
            top: rect.top,
            left: rect.left,
            bottom: rect.bottom,
            right: rect.right,
            width: rect.width,
            height: rect.height,
            centerX: rect.left + rect.width / 2,
            centerY: rect.top + rect.height / 2
        };
    },
    
    /**
     * Check if element is in viewport
     * @param {HTMLElement} element - Target element
     * @param {number} threshold - Threshold percentage (0-1)
     * @returns {boolean} True if element is in viewport
     */
    isElementInViewport(element, threshold = 0) {
        if (!element) return false;
        
        const rect = element.getBoundingClientRect();
        const viewport = this.getViewportSize();
        
        const elementArea = rect.width * rect.height;
        const visibleArea = Math.max(0, Math.min(rect.right, viewport.width) - Math.max(rect.left, 0)) *
                           Math.max(0, Math.min(rect.bottom, viewport.height) - Math.max(rect.top, 0));
        
        return (visibleArea / elementArea) >= threshold;
    },
    
    /**
     * Animate element height change
     * @param {HTMLElement} element - Target element
     * @param {number} targetHeight - Target height in pixels
     * @param {number} duration - Animation duration in milliseconds
     * @returns {Promise} Promise that resolves when animation completes
     */
    animateHeight(element, targetHeight, duration = 300) {
        return new Promise((resolve) => {
            if (!element) {
                resolve();
                return;
            }
            
            const startHeight = element.offsetHeight;
            const startTime = performance.now();
            
            const animate = (currentTime) => {
                const elapsed = currentTime - startTime;
                const progress = Math.min(elapsed / duration, 1);
                
                // Easing function (ease-in-out)
                const easeInOut = progress < 0.5 
                    ? 2 * progress * progress 
                    : -1 + (4 - 2 * progress) * progress;
                
                const currentHeight = startHeight + (targetHeight - startHeight) * easeInOut;
                element.style.height = currentHeight + 'px';
                
                if (progress < 1) {
                    requestAnimationFrame(animate);
                } else {
                    element.style.height = targetHeight === 'auto' ? 'auto' : targetHeight + 'px';
                    resolve();
                }
            };
            
            requestAnimationFrame(animate);
        });
    },
    
    /**
     * Generate unique ID
     * @param {string} prefix - Prefix for the ID
     * @returns {string} Unique ID
     */
    generateId(prefix = 'masonry') {
        return `${prefix}-${Date.now()}-${Math.random().toString(36).substr(2, 9)}`;
    },
    
    /**
     * Deep merge objects
     * @param {Object} target - Target object
     * @param {...Object} sources - Source objects
     * @returns {Object} Merged object
     */
    deepMerge(target, ...sources) {
        if (!sources.length) return target;
        const source = sources.shift();
        
        if (this.isObject(target) && this.isObject(source)) {
            for (const key in source) {
                if (this.isObject(source[key])) {
                    if (!target[key]) Object.assign(target, { [key]: {} });
                    this.deepMerge(target[key], source[key]);
                } else {
                    Object.assign(target, { [key]: source[key] });
                }
            }
        }
        
        return this.deepMerge(target, ...sources);
    },
    
    /**
     * Check if value is an object
     * @param {*} item - Value to check
     * @returns {boolean} True if value is an object
     */
    isObject(item) {
        return item && typeof item === 'object' && !Array.isArray(item);
    },
    
    /**
     * Escape HTML to prevent XSS
     * @param {string} text - Text to escape
     * @returns {string} Escaped HTML
     */
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    },
    
    /**
     * Truncate text to specified length
     * @param {string} text - Text to truncate
     * @param {number} length - Maximum length
     * @param {string} suffix - Suffix to add when truncated
     * @returns {string} Truncated text
     */
    truncateText(text, length, suffix = '...') {
        if (!text || text.length <= length) return text;
        return text.substring(0, length).trim() + suffix;
    },
    
    /**
     * Format file size in human-readable format
     * @param {number} bytes - File size in bytes
     * @returns {string} Formatted file size
     */
    formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    },
    
    /**
     * Get optimal image dimensions for display
     * @param {number} originalWidth - Original image width
     * @param {number} originalHeight - Original image height
     * @param {number} maxWidth - Maximum display width
     * @param {number} maxHeight - Maximum display height
     * @returns {Object} Optimal dimensions
     */
    getOptimalImageDimensions(originalWidth, originalHeight, maxWidth, maxHeight) {
        const aspectRatio = originalWidth / originalHeight;
        
        let width = originalWidth;
        let height = originalHeight;
        
        // Scale down if necessary
        if (width > maxWidth) {
            width = maxWidth;
            height = width / aspectRatio;
        }
        
        if (height > maxHeight) {
            height = maxHeight;
            width = height * aspectRatio;
        }
        
        return {
            width: Math.round(width),
            height: Math.round(height),
            aspectRatio
        };
    },
    
    /**
     * Create CSS transition string
     * @param {Array} properties - CSS properties to transition
     * @param {number} duration - Duration in milliseconds
     * @param {string} easing - Easing function
     * @returns {string} CSS transition string
     */
    createTransition(properties, duration = 300, easing = 'ease') {
        const durationSeconds = duration / 1000;
        return properties.map(prop => `${prop} ${durationSeconds}s ${easing}`).join(', ');
    },
    
    /**
     * Get CSS custom property value
     * @param {string} propertyName - CSS custom property name (with or without --)
     * @param {HTMLElement} element - Element to get property from (defaults to document.documentElement)
     * @returns {string} Property value
     */
    getCSSCustomProperty(propertyName, element = document.documentElement) {
        const name = propertyName.startsWith('--') ? propertyName : `--${propertyName}`;
        return getComputedStyle(element).getPropertyValue(name).trim();
    },
    
    /**
     * Set CSS custom property value
     * @param {string} propertyName - CSS custom property name (with or without --)
     * @param {string} value - Property value
     * @param {HTMLElement} element - Element to set property on (defaults to document.documentElement)
     */
    setCSSCustomProperty(propertyName, value, element = document.documentElement) {
        const name = propertyName.startsWith('--') ? propertyName : `--${propertyName}`;
        element.style.setProperty(name, value);
    },
    
    /**
     * Convert RGB color to HSL
     * @param {number} r - Red value (0-255)
     * @param {number} g - Green value (0-255)
     * @param {number} b - Blue value (0-255)
     * @returns {Object} HSL values
     */
    rgbToHsl(r, g, b) {
        r /= 255;
        g /= 255;
        b /= 255;
        
        const max = Math.max(r, g, b);
        const min = Math.min(r, g, b);
        let h, s, l = (max + min) / 2;
        
        if (max === min) {
            h = s = 0;
        } else {
            const d = max - min;
            s = l > 0.5 ? d / (2 - max - min) : d / (max + min);
            
            switch (max) {
                case r: h = (g - b) / d + (g < b ? 6 : 0); break;
                case g: h = (b - r) / d + 2; break;
                case b: h = (r - g) / d + 4; break;
            }
            h /= 6;
        }
        
        return {
            h: Math.round(h * 360),
            s: Math.round(s * 100),
            l: Math.round(l * 100)
        };
    },
    
    /**
     * Log debug information (only in development)
     * @param {string} component - Component name
     * @param {string} message - Log message
     * @param {...*} args - Additional arguments
     */
    debug(component, message, ...args) {
        if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') {
            console.log(`[${component}] ${message}`, ...args);
        }
    },
    
    /**
     * Performance timing utility
     * @param {string} label - Performance label
     * @returns {Function} Function to end timing
     */
    startTimer(label) {
        const startTime = performance.now();
        
        return () => {
            const endTime = performance.now();
            const duration = endTime - startTime;
            this.debug('Performance', `${label}: ${duration.toFixed(2)}ms`);
            return duration;
        };
    }
};

// Export for module systems
if (typeof module !== 'undefined' && module.exports) {
    module.exports = MasonryUtils;
}

// Make available globally
if (typeof window !== 'undefined') {
    window.MasonryUtils = MasonryUtils;
}