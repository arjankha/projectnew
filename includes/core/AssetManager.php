<?php
/**
 * Asset management helpers for optimized loading
 */

/**
 * Load optimized CSS bundles
 */
function loadOptimizedCSS($bundle = 'core') {
    $assetBase = asset('');
    $version = ASSET_VERSION ?? '1.0.0';
    
    switch ($bundle) {
        case 'core':
            echo "<link rel=\"stylesheet\" href=\"{$assetBase}bundles/core.min.css?v={$version}\">\n";
            break;
        case 'datatables':
            echo "<link rel=\"stylesheet\" href=\"https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css\">\n";
            break;
        default:
            echo "<link rel=\"stylesheet\" href=\"{$assetBase}bundles/{$bundle}.min.css?v={$version}\">\n";
    }
}

/**
 * Load optimized JavaScript bundles
 */
function loadOptimizedJS($bundle = 'core') {
    $assetBase = asset('');
    $version = ASSET_VERSION ?? '1.0.0';
    
    switch ($bundle) {
        case 'core':
            echo "<script src=\"{$assetBase}bundles/core.min.js?v={$version}\"></script>\n";
            break;
        case 'plugins':
            echo "<script src=\"{$assetBase}bundles/plugins.min.js?v={$version}\"></script>\n";
            break;
        case 'datatables':
            echo "<script src=\"https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js\"></script>\n";
            echo "<script src=\"https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js\"></script>\n";
            break;
        case 'select2':
            echo "<script src=\"https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js\"></script>\n";
            break;
        default:
            echo "<script src=\"{$assetBase}bundles/{$bundle}.min.js?v={$version}\"></script>\n";
    }
}

/**
 * Load CSS with lazy loading for non-critical styles
 */
function loadLazyCSS($href, $media = 'all') {
    $version = ASSET_VERSION ?? '1.0.0';
    echo "<link rel=\"preload\" href=\"{$href}?v={$version}\" as=\"style\" onload=\"this.onload=null;this.rel='stylesheet'\">\n";
    echo "<noscript><link rel=\"stylesheet\" href=\"{$href}?v={$version}\"></noscript>\n";
}

/**
 * Preload critical resources
 */
function preloadCriticalAssets() {
    $assetBase = asset('');
    $version = ASSET_VERSION ?? '1.0.0';
    
    // Preload critical CSS
    echo "<link rel=\"preload\" href=\"{$assetBase}bundles/core.min.css?v={$version}\" as=\"style\">\n";
    
    // Preload critical JS
    echo "<link rel=\"preload\" href=\"{$assetBase}bundles/core.min.js?v={$version}\" as=\"script\">\n";
    
    // Preload critical fonts
    echo "<link rel=\"preload\" href=\"{$assetBase}css/fonts.min.css?v={$version}\" as=\"style\">\n";
}

/**
 * Generate optimized image tag with lazy loading
 */
function optimizedImage($src, $alt = '', $class = '', $lazy = true) {
    $assetBase = asset('');
    $version = ASSET_VERSION ?? '1.0.0';
    
    if ($lazy) {
        return "<img src=\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1 1'%3E%3C/svg%3E\" data-src=\"{$assetBase}{$src}?v={$version}\" alt=\"{$alt}\" class=\"{$class} lazy-load\" loading=\"lazy\">";
    } else {
        return "<img src=\"{$assetBase}{$src}?v={$version}\" alt=\"{$alt}\" class=\"{$class}\">";
    }
}

/**
 * Generate critical CSS inline for above-the-fold content
 */
function inlineCriticalCSS() {
    $criticalCSS = "
        .header{position:fixed;top:0;left:0;right:0;z-index:1000;background:#fff;box-shadow:0 2px 4px rgba(0,0,0,0.1)}
        .sidebar{position:fixed;left:0;top:60px;bottom:0;width:250px;background:#2c3e50;overflow-y:auto}
        .main-content{margin-left:250px;margin-top:60px;padding:20px}
        .loading{display:flex;justify-content:center;align-items:center;min-height:200px}
        @media(max-width:768px){.sidebar{transform:translateX(-100%)}.main-content{margin-left:0}}
    ";
    echo "<style>{$criticalCSS}</style>\n";
}

/**
 * Initialize lazy loading script
 */
function initLazyLoading() {
    echo "<script>
        // Lazy loading for images
        document.addEventListener('DOMContentLoaded', function() {
            const lazyImages = document.querySelectorAll('.lazy-load');
            
            if ('IntersectionObserver' in window) {
                const imageObserver = new IntersectionObserver((entries, observer) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            const img = entry.target;
                            img.src = img.dataset.src;
                            img.classList.remove('lazy-load');
                            imageObserver.unobserve(img);
                        }
                    });
                });
                
                lazyImages.forEach(img => imageObserver.observe(img));
            } else {
                // Fallback for older browsers
                lazyImages.forEach(img => {
                    img.src = img.dataset.src;
                    img.classList.remove('lazy-load');
                });
            }
        });
    </script>\n";
}
?>
