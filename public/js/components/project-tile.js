/**
 * ProjectTile Component
 * Handles hover overlays and navigation for project tiles in masonry layout
 */

class ProjectTile {
    constructor(element, options = {}) {
        this.element = element;
        this.controller = options.controller;
        this.index = options.index || 0;
        
        // Component state
        this.isHovered = false;
        this.isLoading = false;
        
        // DOM elements
        this.imageContainer = null;
        this.image = null;
        this.placeholder = null;
        this.overlay = null;
        this.projectLink = null;
        this.projectInfo = null;
        
        // Project data
        this.projectId = null;
        this.projectData = {};
        
        // Configuration
        this.config = {
            hoverDelay: 150,
            overlayTransitionDuration: 300,
            imageScaleTransition: 300,
            activeClass: 'project-tile--active',
            hoverClass: 'project-tile--hover',
            loadingClass: 'project-tile--loading',
            ...options
        };
        
        // Timers
        this.hoverTimer = null;
        this.leaveTimer = null;
        
        this.init();
    }
    
    /**
     * Initialize the project tile component
     */
    init() {
        if (!this.element) {
            console.error('ProjectTile: Element not found');
            return;
        }
        
        try {
            // Find DOM elements
            this.findElements();
            
            // Extract project data
            this.extractProjectData();
            
            // Validate required elements
            if (!this.validateElements()) {
                console.warn('ProjectTile: Missing required elements');
                return;
            }
            
            // Bind events
            this.bindEvents();
            
            // Set initial state
            this.setupInitialState();
            
            console.log(`ProjectTile ${this.index}: Initialized for project ${this.projectId}`);
            
        } catch (error) {
            console.error('ProjectTile: Initialization failed', error);
        }
    }
    
    /**
     * Find and cache DOM elements
     */
    findElements() {
        this.imageContainer = this.element.querySelector('.project-tile__image-container');
        this.image = this.element.querySelector('.project-tile__image');
        this.placeholder = this.element.querySelector('.project-tile__placeholder');
        this.overlay = this.element.querySelector('.project-tile__overlay');
        this.projectLink = this.element.querySelector('.project-tile__link');
        this.projectInfo = this.element.querySelector('.project-tile__info');
    }
    
    /**
     * Extract project data from element attributes
     */
    extractProjectData() {
        this.projectId = this.element.getAttribute('data-project-id');
        
        // Extract project data from info elements if available
        if (this.projectInfo) {
            const title = this.projectInfo.querySelector('.project-tile__title');
            const subtitle = this.projectInfo.querySelector('.project-tile__subtitle');
            const category = this.projectInfo.querySelector('.project-tile__category');
            const location = this.projectInfo.querySelector('.project-tile__location');
            
            this.projectData = {
                id: this.projectId,
                title: title ? title.textContent.trim() : '',
                subtitle: subtitle ? subtitle.textContent.trim() : '',
                category: category ? category.textContent.trim() : '',
                location: location ? location.textContent.trim() : '',
                imageUrl: this.image ? this.image.src : null,
                hasImage: !!this.image
            };
        }
    }
    
    /**
     * Validate that required elements are present
     */
    validateElements() {
        return this.imageContainer && this.overlay;
    }
    
    /**
     * Bind event listeners
     */
    bindEvents() {
        // Mouse events for hover effects
        this.element.addEventListener('mouseenter', (e) => {
            this.handleMouseEnter(e);
        });
        
        this.element.addEventListener('mouseleave', (e) => {
            this.handleMouseLeave(e);
        });
        
        // Click events for navigation
        if (this.projectLink) {
            this.projectLink.addEventListener('click', (e) => {
                this.handleProjectClick(e);
            });
        }
        
        // Fallback click on entire tile
        this.element.addEventListener('click', (e) => {
            // Only handle if click wasn't on the project link
            if (!this.projectLink || !this.projectLink.contains(e.target)) {
                this.handleProjectClick(e);
            }
        });
        
        // Keyboard navigation
        this.element.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                this.handleProjectClick(e);
            }
        });
        
        // Image loading events
        if (this.image) {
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
        // Ensure overlay is hidden initially
        if (this.overlay) {
            this.overlay.style.opacity = '0';
            this.overlay.style.pointerEvents = 'none';
        }
        
        // Set up accessibility
        this.setupAccessibility();
        
        // Check image loading state
        if (this.image && !this.image.complete) {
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
        if (this.projectData.title) {
            this.element.setAttribute('aria-label', `View project: ${this.projectData.title}`);
        }
        
        // Add role
        this.element.setAttribute('role', 'button');
    }
    
    /**
     * Handle mouse enter event
     */
    handleMouseEnter(e) {
        // Clear any pending leave timer
        if (this.leaveTimer) {
            clearTimeout(this.leaveTimer);
            this.leaveTimer = null;
        }
        
        // Set hover timer for delayed hover effect
        this.hoverTimer = setTimeout(() => {
            this.showHoverState();
        }, this.config.hoverDelay);
    }
    
    /**
     * Handle mouse leave event
     */
    handleMouseLeave(e) {
        // Clear hover timer
        if (this.hoverTimer) {
            clearTimeout(this.hoverTimer);
            this.hoverTimer = null;
        }
        
        // Immediate hide or delayed based on current state
        if (this.isHovered) {
            this.leaveTimer = setTimeout(() => {
                this.hideHoverState();
            }, 50); // Small delay to prevent flickering
        }
    }
    
    /**
     * Show hover state
     */
    showHoverState() {
        if (this.isHovered) return;
        
        this.isHovered = true;
        this.element.classList.add(this.config.hoverClass);
        
        // Show overlay with fade-in
        if (this.overlay) {
            this.overlay.style.transition = `opacity ${this.config.overlayTransitionDuration}ms ease`;
            this.overlay.style.opacity = '1';
            this.overlay.style.pointerEvents = 'auto';
        }
        
        // Scale image if present
        if (this.image) {
            this.image.style.transition = `transform ${this.config.imageScaleTransition}ms ease`;
            this.image.style.transform = 'scale(1.05)';
        }
        
        // Dispatch custom event
        this.element.dispatchEvent(new CustomEvent('project-tile:hover-enter', {
            detail: { 
                tile: this, 
                projectData: this.projectData,
                controller: this.controller 
            }
        }));
    }
    
    /**
     * Hide hover state
     */
    hideHoverState() {
        if (!this.isHovered) return;
        
        this.isHovered = false;
        this.element.classList.remove(this.config.hoverClass);
        
        // Hide overlay with fade-out
        if (this.overlay) {
            this.overlay.style.opacity = '0';
            this.overlay.style.pointerEvents = 'none';
        }
        
        // Reset image scale
        if (this.image) {
            this.image.style.transform = 'scale(1)';
        }
        
        // Dispatch custom event
        this.element.dispatchEvent(new CustomEvent('project-tile:hover-leave', {
            detail: { 
                tile: this, 
                projectData: this.projectData,
                controller: this.controller 
            }
        }));
    }
    
    /**
     * Handle project click/navigation
     */
    handleProjectClick(e) {
        if (!this.projectId) {
            console.warn('ProjectTile: No project ID found for navigation');
            return;
        }
        
        // Add active state temporarily
        this.element.classList.add(this.config.activeClass);
        
        // Dispatch custom event before navigation
        const navigationEvent = new CustomEvent('project-tile:navigate', {
            detail: { 
                tile: this,
                projectId: this.projectId, 
                projectData: this.projectData,
                controller: this.controller,
                originalEvent: e
            },
            cancelable: true
        });
        
        this.element.dispatchEvent(navigationEvent);
        
        // If event wasn't cancelled, navigate
        if (!navigationEvent.defaultPrevented) {
            // Allow some time for visual feedback
            setTimeout(() => {
                this.navigateToProject();
            }, 100);
        }
    }
    
    /**
     * Navigate to project page
     */
    navigateToProject() {
        const projectUrl = `/project/${this.projectId}`;
        
        // Use existing link if available
        if (this.projectLink && this.projectLink.href) {
            window.location.href = this.projectLink.href;
        } else {
            window.location.href = projectUrl;
        }
    }
    
    /**
     * Handle image load success
     */
    handleImageLoad() {
        this.element.classList.remove(this.config.loadingClass);
        
        // Dispatch image loaded event
        this.element.dispatchEvent(new CustomEvent('project-tile:image-loaded', {
            detail: { 
                tile: this,
                projectData: this.projectData,
                controller: this.controller 
            }
        }));
    }
    
    /**
     * Handle image load error
     */
    handleImageError() {
        this.element.classList.remove(this.config.loadingClass);
        this.element.classList.add('project-tile--image-error');
        
        console.warn(`ProjectTile ${this.index}: Image failed to load for project ${this.projectId}`);
        
        // Show placeholder if available
        if (this.placeholder) {
            this.placeholder.style.display = 'flex';
        }
        
        // Dispatch image error event
        this.element.dispatchEvent(new CustomEvent('project-tile:image-error', {
            detail: { 
                tile: this,
                projectData: this.projectData,
                controller: this.controller 
            }
        }));
    }
    
    /**
     * Update project data
     */
    updateProjectData(newData) {
        this.projectData = { ...this.projectData, ...newData };
        
        // Update accessibility label
        if (this.projectData.title) {
            this.element.setAttribute('aria-label', `View project: ${this.projectData.title}`);
        }
    }
    
    /**
     * Get current state
     */
    getState() {
        return {
            isHovered: this.isHovered,
            isLoading: this.isLoading,
            projectId: this.projectId,
            projectData: this.projectData,
            element: this.element,
            index: this.index
        };
    }
    
    /**
     * Destroy the component
     */
    destroy() {
        // Clear timers
        if (this.hoverTimer) {
            clearTimeout(this.hoverTimer);
            this.hoverTimer = null;
        }
        
        if (this.leaveTimer) {
            clearTimeout(this.leaveTimer);
            this.leaveTimer = null;
        }
        
        // Remove event listeners would be handled by element removal
        
        // Clear references
        this.element = null;
        this.controller = null;
        this.imageContainer = null;
        this.image = null;
        this.placeholder = null;
        this.overlay = null;
        this.projectLink = null;
        this.projectInfo = null;
        this.projectData = null;
        
        console.log(`ProjectTile ${this.index}: Destroyed`);
    }
}

// Export for module systems
if (typeof module !== 'undefined' && module.exports) {
    module.exports = ProjectTile;
}

// Make available globally
if (typeof window !== 'undefined') {
    window.ProjectTile = ProjectTile;
}