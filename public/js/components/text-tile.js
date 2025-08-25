/**
 * TextTile Component - Version avec extension en largeur et hauteur
 */

class TextTile {
    constructor(element, options = {}) {
        this.element = element;
        this.controller = options.controller;
        this.index = options.index || 0;

        // Component state
        this.isExpanded = false;
        this.isWidthExpanded = false;
        this.isAnimating = false;

        // DOM elements
        this.textContent = null;
        this.previewContent = null;
        this.fullContent = null;
        this.toggleButton = null;
        this.toggleText = null;
        this.toggleIcon = null;

        // Configuration
        this.config = {
            animationDuration: 300,
            expandedClass: 'text-tile--expanded',
            widthExpandedClass: 'text-tile--width-expanded',
            animatingClass: 'text-tile--animating',
            expandEnabled: true,
            widthExpandEnabled: true,
            previewLength: 150,
            ...options
        };

        this.init();
    }

    init() {
        if (!this.element) {
            console.error('TextTile: Element not found');
            return;
        }

        try {
            console.log(`TextTile ${this.index}: Starting initialization`);

            // Find DOM elements
            this.findElements();

            // Debug what we found
            console.log(`TextTile ${this.index}: Found elements:`, {
                textContent: !!this.textContent,
                textContentClass: this.textContent ? this.textContent.className : 'none',
                textContentHTML: this.textContent ? this.textContent.innerHTML.substring(0, 100) : 'none'
            });

            // Validate we have content
            if (!this.textContent) {
                console.warn(`TextTile ${this.index}: No content element found, trying to create structure`);
                this.createBasicStructure();
            }

            // Check if we have actual text content
            const hasContent = this.textContent && this.textContent.innerHTML.trim().length > 0;

            if (!hasContent) {
                console.warn(`TextTile ${this.index}: No text content found in element`);
                this.element.classList.add('text-tile--no-content');
                return;
            }

            // Setup tile structure for expand/collapse if content is long enough
            this.setupTileStructure();

            // Setup expand/collapse functionality
            this.setupExpandCollapse();

            // Bind events
            this.bindEvents();

            // Set initial state
            this.setupInitialState();

            console.log(`TextTile ${this.index}: Initialized successfully`, {
                expandEnabled: this.config.expandEnabled,
                widthExpandEnabled: this.config.widthExpandEnabled,
                hasToggle: !!this.toggleButton
            });

        } catch (error) {
            console.error(`TextTile ${this.index}: Initialization failed`, error);
            this.element.classList.add('text-tile--error');
        }
    }

    findElements() {
        // Try multiple selectors for content
        this.textContent = this.element.querySelector('.text-tile__content') ||
            this.element.querySelector('.tile-content') ||
            this.element.querySelector('.masonry-item__content') ||
            this.element.querySelector('[class*="content"]');

        // Look for existing preview/full structure
        this.previewContent = this.element.querySelector('.text-tile__preview');
        this.fullContent = this.element.querySelector('.text-tile__full');

        // Look for toggle button
        this.toggleButton = this.element.querySelector('.text-tile__toggle') ||
            this.element.querySelector('.tile-toggle') ||
            this.element.querySelector('.read-more-btn');

        if (this.toggleButton) {
            this.toggleText = this.toggleButton.querySelector('.text-tile__toggle-text') ||
                this.toggleButton.querySelector('span');
            this.toggleIcon = this.toggleButton.querySelector('i');
        }
    }

    createBasicStructure() {
        // Look for any content in the element
        const potentialContent = this.element.innerHTML.trim();

        if (!potentialContent) {
            console.warn(`TextTile ${this.index}: No content found to structure`);
            return;
        }

        // Create a content wrapper
        const contentDiv = document.createElement('div');
        contentDiv.className = 'text-tile__content';

        // If there's already a title, don't include it in content
        const existingTitle = this.element.querySelector('.text-tile__title, .tile-title, h1, h2, h3, h4, h5, h6');
        if (existingTitle) {
            // Clone all content except title
            const tempContainer = document.createElement('div');
            tempContainer.innerHTML = potentialContent;

            // Remove title from temp container
            const titleInTemp = tempContainer.querySelector('.text-tile__title, .tile-title, h1, h2, h3, h4, h5, h6');
            if (titleInTemp) {
                titleInTemp.remove();
            }

            contentDiv.innerHTML = tempContainer.innerHTML;
        } else {
            contentDiv.innerHTML = potentialContent;
        }

        // Clear element and rebuild structure
        this.element.innerHTML = '';

        // Add title back if it existed
        if (existingTitle) {
            this.element.appendChild(existingTitle.cloneNode(true));
        }

        // Add content
        this.element.appendChild(contentDiv);
        this.textContent = contentDiv;

        console.log(`TextTile ${this.index}: Created basic structure`);
    }

    setupTileStructure() {
        if (!this.textContent) return;

        const originalContent = this.textContent.innerHTML.trim();
        if (!originalContent) return;

        // Get text length for preview decision
        const tempDiv = document.createElement('div');
        tempDiv.innerHTML = originalContent;
        const textOnly = (tempDiv.textContent || tempDiv.innerText || '').trim();

        // Only setup expand/collapse if content is long enough
        if (textOnly.length <= this.config.previewLength) {
            console.log(`TextTile ${this.index}: Content too short for expand/collapse (${textOnly.length} chars)`);
            this.config.expandEnabled = false;
            this.config.widthExpandEnabled = false;
            return;
        }

        // Enable width expansion for longer content
        if (textOnly.length > this.config.previewLength * 2) {
            this.config.widthExpandEnabled = true;
            console.log(`TextTile ${this.index}: Long content detected, enabling width expansion`);
        }

        // Create preview and full content if they don't exist
        if (!this.previewContent || !this.fullContent) {
            this.createContentStructure(originalContent);
        }

        // Create toggle button if needed
        if (!this.toggleButton && this.config.expandEnabled) {
            this.createToggleButton();
        }
    }

    createContentStructure(originalContent) {
        // Create preview content (truncated)
        const previewText = this.truncateHtml(originalContent, this.config.previewLength);

        // Create DOM elements
        this.previewContent = document.createElement('div');
        this.previewContent.className = 'text-tile__preview';
        this.previewContent.innerHTML = previewText;

        this.fullContent = document.createElement('div');
        this.fullContent.className = 'text-tile__full';
        this.fullContent.innerHTML = originalContent;
        this.fullContent.style.display = 'none';

        // Replace content
        this.textContent.innerHTML = '';
        this.textContent.appendChild(this.previewContent);
        this.textContent.appendChild(this.fullContent);

        console.log(`TextTile ${this.index}: Created preview/full content structure`);
    }


    truncateHtml(html, maxLength) {
        const tempDiv = document.createElement('div');
        tempDiv.innerHTML = html;

        const textContent = tempDiv.textContent || tempDiv.innerText || '';

        if (textContent.length <= maxLength) {
            return html;
        }

        // Simple truncation
        const truncated = textContent.substring(0, maxLength);
        const lastSpace = truncated.lastIndexOf(' ');
        const finalText = lastSpace > 0 ? truncated.substring(0, lastSpace) : truncated;

        return finalText + '...';
    }

    setupExpandCollapse() {
        if (!this.config.expandEnabled || !this.previewContent || !this.fullContent) {
            return;
        }

        if (this.textContent) {
            this.textContent.style.overflow = 'hidden';
            this.textContent.style.transition = `height ${this.config.animationDuration}ms ease-in-out`;
        }
    }

    bindEvents() {
        if (!this.config.expandEnabled || !this.toggleButton) return;

        this.boundToggleClick = (e) => {
            e.preventDefault();
            this.toggle();
        };

        this.toggleButton.addEventListener('click', this.boundToggleClick);

        this.toggleButton.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                this.toggle();
            }
        });
    }

    setupInitialState() {
        if (!this.config.expandEnabled) return;

        if (this.previewContent) {
            this.previewContent.style.display = 'block';
        }
        if (this.fullContent) {
            this.fullContent.style.display = 'none';
        }

        this.updateToggleButton();
    }

    toggle() {
        if (!this.config.expandEnabled || this.isAnimating) return;

        if (this.isExpanded) {
            this.collapse();
        } else {
            this.expand();
        }
    }

    expand() {
        if (this.isAnimating || this.isExpanded || !this.config.expandEnabled) return;

        this.isAnimating = true;
        this.element.classList.add(this.config.animatingClass);
        this.element.classList.add('masonry-item--expanding');

        // Add width expansion class if content is long enough
        if (this.config.widthExpandEnabled) {
            this.isWidthExpanded = true;
            this.element.classList.add(this.config.widthExpandedClass);
            this.element.classList.add('masonry-item--width-2');
        }

        const currentHeight = this.textContent.offsetHeight;
        this.textContent.style.height = currentHeight + 'px';

        this.previewContent.style.display = 'none';
        this.fullContent.style.display = 'block';

        // Force layout recalculation
        requestAnimationFrame(() => {
            const expandedHeight = this.textContent.scrollHeight;
            this.textContent.style.height = expandedHeight + 'px';

            setTimeout(() => {
                this.textContent.style.height = 'auto';
                this.isAnimating = false;
                this.isExpanded = true;
                this.element.classList.remove(this.config.animatingClass);
                this.element.classList.remove('masonry-item--expanding');
                this.element.classList.add(this.config.expandedClass);

                this.updateToggleButton();

                // Trigger masonry relayout
                if (this.controller && this.controller.relayout) {
                    setTimeout(() => {
                        this.controller.relayout();
                    }, 50);
                }

                this.element.dispatchEvent(new CustomEvent('text-tile:expanded', {
                    detail: {
                        tile: this,
                        widthExpanded: this.isWidthExpanded
                    }
                }));

            }, this.config.animationDuration);
        });
    }

    collapse() {
        if (this.isAnimating || !this.isExpanded || !this.config.expandEnabled) return;

        this.isAnimating = true;
        this.element.classList.add(this.config.animatingClass);
        this.element.classList.add('masonry-item--expanding');

        const currentHeight = this.textContent.offsetHeight;
        this.textContent.style.height = currentHeight + 'px';

        this.fullContent.style.display = 'none';
        this.previewContent.style.display = 'block';

        // Remove width expansion
        if (this.isWidthExpanded) {
            this.isWidthExpanded = false;
            this.element.classList.remove(this.config.widthExpandedClass);
            this.element.classList.remove('masonry-item--width-2');
        }

        requestAnimationFrame(() => {
            const collapsedHeight = this.textContent.scrollHeight;
            this.textContent.style.height = collapsedHeight + 'px';

            setTimeout(() => {
                this.textContent.style.height = 'auto';
                this.isAnimating = false;
                this.isExpanded = false;
                this.element.classList.remove(this.config.animatingClass);
                this.element.classList.remove('masonry-item--expanding');
                this.element.classList.remove(this.config.expandedClass);

                this.updateToggleButton();

                // Trigger masonry relayout
                if (this.controller && this.controller.relayout) {
                    setTimeout(() => {
                        this.controller.relayout();
                    }, 50);
                }

                this.element.dispatchEvent(new CustomEvent('text-tile:collapsed', {
                    detail: {
                        tile: this,
                        widthExpanded: this.isWidthExpanded
                    }
                }));

            }, this.config.animationDuration);
        });
    }
    createToggleButton() {
        this.toggleButton = document.createElement('button');
        this.toggleButton.className = 'text-tile__toggle';
        this.toggleButton.setAttribute('aria-expanded', 'false');

        // Créer uniquement l'icône de flèche
        this.toggleIcon = document.createElement('i');
        this.toggleIcon.className = 'fas fa-chevron-down';
        this.toggleIcon.setAttribute('aria-hidden', 'true');

        this.toggleButton.appendChild(this.toggleIcon);

        // Insérer inline dans le contenu, en bas à droite
        const textContainer = this.previewContent || this.textContent;
        if (textContainer) {
            // Créer un wrapper pour positionner le bouton en inline
            const toggleWrapper = document.createElement('span');
            toggleWrapper.className = 'text-tile__toggle-wrapper';
            toggleWrapper.appendChild(this.toggleButton);

            textContainer.appendChild(toggleWrapper);
        }

        console.log(`TextTile ${this.index}: Created inline toggle button`);
    }

    updateToggleButton() {
        if (!this.toggleButton || !this.toggleIcon) return;

        // Mise à jour explicite de la classe CSS pour l'état
        if (this.isExpanded) {
            this.element.classList.add('text-tile--expanded');
            this.toggleIcon.className = 'fas fa-chevron-up';
        } else {
            this.element.classList.remove('text-tile--expanded');
            this.toggleIcon.className = 'fas fa-chevron-down';
        }

        this.toggleButton.setAttribute('aria-expanded', this.isExpanded.toString());
        this.toggleButton.setAttribute('aria-label', this.isExpanded ? 'Lire moins' : 'Lire plus');

        console.log(`TextTile ${this.index}: Updated toggle button - expanded: ${this.isExpanded}`);
    }

    getState() {
        return {
            isExpanded: this.isExpanded,
            isWidthExpanded: this.isWidthExpanded,
            isAnimating: this.isAnimating,
            expandEnabled: this.config.expandEnabled,
            widthExpandEnabled: this.config.widthExpandEnabled,
            element: this.element,
            index: this.index
        };
    }

    destroy() {
        if (this.toggleButton && this.boundToggleClick) {
            this.toggleButton.removeEventListener('click', this.boundToggleClick);
        }

        // Clear references
        this.element = null;
        this.controller = null;
        this.textContent = null;
        this.previewContent = null;
        this.fullContent = null;
        this.toggleButton = null;
        this.toggleText = null;
        this.toggleIcon = null;
        this.boundToggleClick = null;

        console.log(`TextTile ${this.index}: Destroyed`);
    }
}

// Expose to global scope
window.TextTile = TextTile;