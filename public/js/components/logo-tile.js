/**
 * LogoTile Component
 * Handles logo navigation and contact functionality for the logo tile in masonry layout
 */

class LogoTile {
    constructor(element, options = {}) {
        this.element = element;
        this.controller = options.controller;
        this.index = options.index || 0;

        // Component state
        this.isContactVisible = false;
        this.isLogoLoaded = false;
        this.isWidthExpanded = false;
        
        // DOM elements
        this.logoLink = null;
        this.logoImage = null;
        this.contactButton = null;
        
        // Cabinet data
        this.cabinetData = options.cabinetData || {};
        
        // Configuration
        this.config = {
            hoverTransitionDuration: 200,
            contactTransitionDuration: 300,
            activeClass: 'logo-tile--active',
            contactActiveClass: 'logo-tile--contact-active',
            widthExpandedClass: 'logo-tile--width-expanded',
            loadingClass: 'logo-tile--loading',
            loadedClass: 'logo-tile--loaded',
            errorClass: 'logo-tile--error',
            ...options
        };
        
        this.init();
    }
    
    /**
     * Initialize the logo tile component
     */
    init() {
        if (!this.element) {
            console.error('LogoTile: Element not found');
            return;
        }
        
        try {
            // Find DOM elements
            this.findElements();
            
            // Validate required elements
            if (!this.validateElements()) {
                console.warn('LogoTile: Missing required elements');
                return;
            }
            
            // Bind events
            this.bindEvents();
            
            // Set initial state
            this.setupInitialState();
            
            console.log(`LogoTile ${this.index}: Initialized`);
            
        } catch (error) {
            console.error('LogoTile: Initialization failed', error);
        }
    }

    findElements() {
        // Structure complexe home.php (priorité)
        this.logoLink = this.element.querySelector('.logo-tile__logo-section .logo-tile__link') ||
            this.element.querySelector('.logo-tile__link');

        this.logoImage = this.element.querySelector('.logo-tile__logo-section .logo-tile__image img') ||
            this.element.querySelector('.logo-tile__image img');

        this.contactTrigger = this.element.querySelector('.logo-tile__contact-trigger');

        // Section de contact (pour l'expansion inline)
        this.contactSection = this.element.querySelector('.logo-tile__contact-section');

        // Alternative selectors
        if (!this.logoLink) {
            this.logoLink = this.element.querySelector('a');
        }

        if (!this.logoImage) {
            this.logoImage = this.element.querySelector('img');
        }

        if (!this.contactTrigger) {
            this.contactTrigger = this.element.querySelector('[data-action="toggle-contact"]') ||
                this.element.querySelector('[data-contact-trigger]');
        }
    }

    /**
     * Validate that required elements are present
     */
    validateElements() {
        // At minimum, we need either a logo image or contact trigger
        return this.logoImage || this.contactTrigger;
    }

    /**
     * Bind event listeners
     */
    bindEvents() {
        // Logo click for homepage navigation
        if (this.logoLink) {
            this.logoLink.addEventListener('click', (e) => {
                this.handleLogoClick(e);
            });
        }

        // Fallback: click on logo image
        if (this.logoImage && !this.logoLink) {
            this.logoImage.addEventListener('click', (e) => {
                this.handleLogoClick(e);
            });
        }

        // Contact trigger click
        if (this.contactTrigger) {
            this.contactTrigger.addEventListener('click', (e) => {
                e.stopPropagation();
                this.handleContactClick(e);
            });
        }

        // Keyboard navigation
        this.element.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                if (e.target === this.contactTrigger) {
                    e.preventDefault();
                    this.handleContactClick(e);
                } else if (e.target === this.logoLink || e.target === this.logoImage) {
                    e.preventDefault();
                    this.handleLogoClick(e);
                }
            }

            // Escape key to close contact if open
            if (e.key === 'Escape' && this.isContactVisible) {
                this.hideContact();
            }
        });

        // Logo image loading events
        if (this.logoImage) {
            this.logoImage.addEventListener('load', () => {
                this.handleLogoLoad();
            });

            this.logoImage.addEventListener('error', () => {
                this.handleLogoError();
            });
        }

        // Global click to close contact overlay
        document.addEventListener('click', (e) => {
            if (this.isContactVisible && !this.element.contains(e.target)) {
                this.hideContact();
            }
        });

        // Listen for contact overlay events
        document.addEventListener('contact-overlay:closed', () => {
            this.isContactVisible = false;
            this.element.classList.remove(this.config.contactActiveClass);
        });
    }

    
    /**
     * Setup initial state
     */
    setupInitialState() {
        // Set up accessibility
        this.setupAccessibility();
        
        // Check logo loading state
        if (this.logoImage) {
            if (this.logoImage.complete) {
                if (this.logoImage.naturalWidth === 0) {
                    this.handleLogoError();
                } else {
                    this.handleLogoLoad();
                }
            } else {
                this.element.classList.add(this.config.loadingClass);
            }
        }
    }

    /**
     * Setup accessibility attributes
     */
    setupAccessibility() {
        // Logo link accessibility
        if (this.logoLink) {
            if (!this.logoLink.hasAttribute('aria-label')) {
                this.logoLink.setAttribute('aria-label', 'Retourner à l\'accueil');
            }
        }

        // Contact trigger accessibility
        if (this.contactTrigger) {
            if (!this.contactTrigger.hasAttribute('aria-label')) {
                this.contactTrigger.setAttribute('aria-label', 'Afficher les informations de contact');
            }

            this.contactTrigger.setAttribute('aria-expanded', 'false');
            this.contactTrigger.setAttribute('aria-haspopup', 'dialog');
        }

        // Logo image accessibility
        if (this.logoImage) {
            if (!this.logoImage.hasAttribute('alt')) {
                const architectName = this.cabinetData.name || 'Studio d\'architecture';
                this.logoImage.setAttribute('alt', architectName);
            }
        }
    }
    
    /**
     * Handle logo click for homepage navigation
     */
    handleLogoClick(e) {
        // Prevent default link behavior if exists
        if (e) {
            e.preventDefault();
        }
        
        // Add active state temporarily
        this.element.classList.add(this.config.activeClass);
        
        // Dispatch custom event before navigation
        const navigationEvent = new CustomEvent('logo-tile:navigate', {
            detail: { 
                tile: this,
                controller: this.controller,
                originalEvent: e
            },
            cancelable: true
        });
        
        this.element.dispatchEvent(navigationEvent);
        
        // Check if we're already on homepage (handle different homepage patterns)
        const currentPath = window.location.pathname;
        const isHomepage = currentPath === '/' || 
                          currentPath === '/home' || 
                          currentPath === '/index.php' || 
                          currentPath === '' ||
                          currentPath.match(/^\/(index\.php)?(\?.*)?$/);
        
        console.log(`LogoTile: Current path: ${currentPath}, Is homepage: ${isHomepage}`);
        
        // If event wasn't cancelled and we're not already on homepage
        if (!navigationEvent.defaultPrevented && !isHomepage) {
            // Allow some time for visual feedback
            setTimeout(() => {
                this.navigateToHome();
            }, 100);
        } else {
            // Remove active state if navigation was cancelled or we're already home
            console.log('LogoTile: Navigation cancelled or already on homepage');
            setTimeout(() => {
                this.element.classList.remove(this.config.activeClass);
            }, 200);
        }
    }
    
    /**
     * Navigate to homepage
     */
    navigateToHome() {
        try {
            // Remove active class after navigation starts
            setTimeout(() => {
                this.element.classList.remove(this.config.activeClass);
            }, 300);
            
            // Priority 1: Use existing link href if available and valid
            if (this.logoLink && this.logoLink.href) {
                const linkHref = this.logoLink.href;
                console.log(`LogoTile: Navigating via logo link: ${linkHref}`);
                window.location.href = linkHref;
                return;
            }
            
            // Priority 2: Try to determine homepage from current URL
            const protocol = window.location.protocol;
            const hostname = window.location.hostname;
            const port = window.location.port ? `:${window.location.port}` : '';
            
            // Try different homepage variations
            const homepageOptions = [
                '/', // Most common
                '/home',
                '/index.php',
                `${protocol}//${hostname}${port}/`,
                `${protocol}//${hostname}${port}/home`,
                `${protocol}//${hostname}${port}/index.php`
            ];
            
            // Use the first option (most common case)
            const homepageUrl = homepageOptions[0];
            console.log(`LogoTile: Navigating to homepage: ${homepageUrl}`);
            window.location.href = homepageUrl;
            
        } catch (error) {
            console.error('LogoTile: Navigation failed', error);
            
            // Fallback: try simple root navigation
            try {
                window.location.href = '/';
            } catch (fallbackError) {
                console.error('LogoTile: Fallback navigation also failed', fallbackError);
                
                // Final fallback: reload the page if we can't navigate
                window.location.reload();
            }
        }
    }

    /**
     * Handle contact button click
     */
    handleContactClick(e) {
        if (this.isContactVisible) {
            this.hideContact();
        } else {
            this.showContact();
        }
    }

    /**
     * Show contact information with width expansion
     */
    showContact() {
        if (this.isContactVisible) return;

        this.isContactVisible = true;
        this.isWidthExpanded = true;

        // Afficher la section contact
        if (this.contactSection) {
            this.contactSection.style.display = 'block';
        }

        // Add expanding state
        this.element.classList.add('masonry-item--expanding');
        this.element.classList.add(this.config.contactActiveClass);
        this.element.classList.add(this.config.widthExpandedClass);
        this.element.classList.add('masonry-item--width-2');

        // Update contact trigger ARIA state
        if (this.contactTrigger) {
            this.contactTrigger.setAttribute('aria-expanded', 'true');
        }

        // Force masonry relayout after expansion
        setTimeout(() => {
            this.element.classList.remove('masonry-item--expanding');

            if (this.controller && this.controller.relayout) {
                this.controller.relayout();
            }
        }, this.config.contactTransitionDuration);

        // Dispatch event to show contact overlay
        const contactEvent = new CustomEvent('logo-tile:show-contact', {
            detail: {
                tile: this,
                cabinetData: this.cabinetData,
                controller: this.controller,
                widthExpanded: this.isWidthExpanded
            }
        });

        this.element.dispatchEvent(contactEvent);

        console.log('LogoTile: Showing contact information with width expansion');
    }

    /**
     * Hide contact information and collapse width
     */
    hideContact() {
        if (!this.isContactVisible) return;

        this.isContactVisible = false;
        this.isWidthExpanded = false;

        // Cacher la section contact
        if (this.contactSection) {
            this.contactSection.style.display = 'none';
        }

        // Add expanding state for animation
        this.element.classList.add('masonry-item--expanding');
        this.element.classList.remove(this.config.contactActiveClass);
        this.element.classList.remove(this.config.widthExpandedClass);
        this.element.classList.remove('masonry-item--width-2');

        // Update contact trigger ARIA state
        if (this.contactTrigger) {
            this.contactTrigger.setAttribute('aria-expanded', 'false');
        }

        // Force masonry relayout after collapse
        setTimeout(() => {
            this.element.classList.remove('masonry-item--expanding');

            if (this.controller && this.controller.relayout) {
                this.controller.relayout();
            }
        }, this.config.contactTransitionDuration);

        // Dispatch event to hide contact overlay
        const contactEvent = new CustomEvent('logo-tile:hide-contact', {
            detail: {
                tile: this,
                controller: this.controller,
                widthExpanded: this.isWidthExpanded
            }
        });

        this.element.dispatchEvent(contactEvent);

        console.log('LogoTile: Hiding contact information and collapsing width');
    }
    
    /**
     * Handle logo image load success
     */
    handleLogoLoad() {
        this.isLogoLoaded = true;
        
        this.element.classList.remove(this.config.loadingClass);
        this.element.classList.add(this.config.loadedClass);
        
        // Dispatch load event
        this.element.dispatchEvent(new CustomEvent('logo-tile:logo-loaded', {
            detail: { tile: this, controller: this.controller }
        }));
        
        console.log('LogoTile: Logo image loaded successfully');
    }
    
    /**
     * Handle logo image load error
     */
    handleLogoError() {
        this.isLogoLoaded = false;
        
        this.element.classList.remove(this.config.loadingClass);
        this.element.classList.add(this.config.errorClass);
        
        // Show fallback text or hide logo functionality
        if (this.logoImage) {
            this.logoImage.style.display = 'none';
            
            // Create fallback text if needed
            const fallbackText = this.cabinetData.name || 'Home';
            const fallbackElement = document.createElement('div');
            fallbackElement.className = 'logo-tile__fallback';
            fallbackElement.textContent = fallbackText;
            
            const imageContainer = this.logoImage.parentElement;
            if (imageContainer) {
                imageContainer.appendChild(fallbackElement);
            }
        }
        
        // Dispatch error event
        this.element.dispatchEvent(new CustomEvent('logo-tile:logo-error', {
            detail: { tile: this, controller: this.controller }
        }));
        
        console.warn('LogoTile: Logo image failed to load');
    }
    
    /**
     * Update cabinet data
     */
    updateCabinetData(newData) {
        this.cabinetData = { ...this.cabinetData, ...newData };
        
        // Update accessibility
        this.setupAccessibility();
    }

    /**
     * Get current state
     */
    getState() {
        return {
            isContactVisible: this.isContactVisible,
            isWidthExpanded: this.isWidthExpanded,
            isLogoLoaded: this.isLogoLoaded,
            cabinetData: this.cabinetData,
            element: this.element,
            index: this.index
        };
    }
    
    /**
     * Focus the contact button (for keyboard navigation)
     */
    focusContactButton() {
        if (this.contactButton) {
            this.contactButton.focus();
        }
    }
    
    /**
     * Focus the logo link (for keyboard navigation)
     */
    focusLogoLink() {
        if (this.logoLink) {
            this.logoLink.focus();
        } else if (this.logoImage) {
            this.logoImage.focus();
        }
    }
    
    /**
     * Destroy the component
     */
    destroy() {
        // Hide contact if visible
        if (this.isContactVisible) {
            this.hideContact();
        }
        
        // Remove active state
        this.element.classList.remove(this.config.activeClass, this.config.contactActiveClass);
        
        // Clear references
        this.element = null;
        this.controller = null;
        this.logoLink = null;
        this.logoImage = null;
        this.contactButton = null;
        this.cabinetData = null;
        
        console.log(`LogoTile ${this.index}: Destroyed`);
    }
}

// Export for module systems
if (typeof module !== 'undefined' && module.exports) {
    module.exports = LogoTile;
}

// Make available globally
if (typeof window !== 'undefined') {
    window.LogoTile = LogoTile;
}