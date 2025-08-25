<div id="image-viewer" class="image-viewer" style="display: none;" aria-hidden="true">
    <div class="image-viewer__backdrop" data-viewer-close></div>
    
    <div class="image-viewer__container">
        <button class="image-viewer__close" data-viewer-close aria-label="Close viewer">
            <i class="fas fa-times"></i>
        </button>
        
        <button class="image-viewer__nav image-viewer__nav--prev" data-viewer-prev aria-label="Previous image">
            <i class="fas fa-chevron-left"></i>
        </button>
        
        <div class="image-viewer__content">
            <img src="" alt="" class="image-viewer__image" />
            <div class="image-viewer__info">
                <h4 class="image-viewer__title"></h4>
                <p class="image-viewer__counter">
                    <span class="image-viewer__current">1</span> / <span class="image-viewer__total">1</span>
                </p>
            </div>
        </div>
        
        <button class="image-viewer__nav image-viewer__nav--next" data-viewer-next aria-label="Next image">
            <i class="fas fa-chevron-right"></i>
        </button>
    </div>
</div>