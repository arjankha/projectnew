/**
 * Scrollbar Fix - Prevents kaiadmin.min.js from throwing errors
 * when jQuery scrollbar plugin is not loaded or loaded incorrectly
 * 
 * This fix handles duplicate jQuery loading and missing scrollbar plugins
 */
(function($) {
    'use strict';
    
    // Debug flag
    const DEBUG = false;
    
    if (DEBUG) console.log('Scrollbar fix initializing...');
    
    // Function to add scrollbar functionality
    function addScrollbarFix() {
        // Check if scrollbar plugin is available
        if (typeof $.fn.scrollbar === 'undefined') {
            if (DEBUG) console.warn('jQuery scrollbar plugin not found. Adding fallback...');
            
            // Add fallback scrollbar function to prevent errors
            $.fn.scrollbar = function(options) {
                // Return this for chaining
                return this.each(function() {
                    var $this = $(this);
                    
                    // Apply basic overflow styles as fallback
                    $this.css({
                        'overflow-y': 'auto',
                        'overflow-x': 'hidden'
                    });
                    
                    // Add custom scrollbar class for styling
                    $this.addClass('custom-scrollbar');
                    
                    if (DEBUG) console.log('Applied scrollbar fallback to:', this);
                });
            };
            
            // Add CSS for custom scrollbar styling if not already added
            if (!$('#scrollbar-fallback-styles').length) {
                $('head').append(`
                    <style id="scrollbar-fallback-styles">
                        .custom-scrollbar {
                            scrollbar-width: thin;
                            scrollbar-color: #c1c1c1 #f1f1f1;
                        }
                        .custom-scrollbar::-webkit-scrollbar {
                            width: 6px;
                        }
                        .custom-scrollbar::-webkit-scrollbar-track {
                            background: #f1f1f1;
                            border-radius: 10px;
                        }
                        .custom-scrollbar::-webkit-scrollbar-thumb {
                            background: #c1c1c1;
                            border-radius: 10px;
                        }
                        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
                            background: #a8a8a8;
                        }
                        /* Hide scrollbar for Firefox */
                        .custom-scrollbar {
                            scrollbar-width: thin;
                        }
                    </style>
                `);
            }
            
            if (DEBUG) console.log('Scrollbar fallback function added');
        } else {
            if (DEBUG) console.log('jQuery scrollbar plugin is already available');
        }
    }
    
    // Run immediately
    addScrollbarFix();
    
    // Also run when document is ready (in case of timing issues)
    $(document).ready(function() {
        if (DEBUG) console.log('Document ready - checking scrollbar again...');
        addScrollbarFix();
        
        // Test scrollbar function after everything loads
        setTimeout(function() {
            if (typeof $.fn.scrollbar === 'function') {
                if (DEBUG) console.log('✅ Scrollbar function is working');
            } else {
                console.error('❌ Scrollbar function still not available');
            }
        }, 500);
    });
    
    // Handle duplicate jQuery issues
    if (window.jQuery && window.jQuery.fn && window.jQuery.fn.jquery) {
        var jqVersion = window.jQuery.fn.jquery;
        if (DEBUG) console.log('jQuery version detected:', jqVersion);
        
        // If we detect a newer version loading, preserve our scrollbar function
        var originalScrollbar = $.fn.scrollbar;
        
        // Watch for jQuery changes
        var checkInterval = setInterval(function() {
            if (window.jQuery && window.jQuery.fn.jquery !== jqVersion) {
                if (DEBUG) console.log('jQuery version changed, re-applying scrollbar fix');
                // Re-apply our fix
                window.jQuery.fn.scrollbar = originalScrollbar || addScrollbarFix;
                clearInterval(checkInterval);
            }
        }, 100);
        
        // Stop checking after 5 seconds
        setTimeout(function() {
            clearInterval(checkInterval);
        }, 5000);
    }
    
})(jQuery);
