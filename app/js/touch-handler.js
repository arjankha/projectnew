/**
 * Touch Handler - Universal Touch/Click Event Handler for Mobile
 * Ensures all clickable elements work properly on mobile devices
 * Automatically applied to all buttons, links, and clickable elements
 */

(function() {
    'use strict';
    
    // Wait for DOM to be ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initTouchHandler);
    } else {
        initTouchHandler();
    }
    
    function initTouchHandler() {
        console.log('TouchHandler: Initializing...');
        
        // Add touch event handlers to all interactive elements
        enhanceClickableElements();
        
        // Set up mutation observer to handle dynamically added elements
        observeDynamicElements();
        
        // Add active state feedback
        addActiveFeedback();
        
        console.log('TouchHandler: Initialized');
    }
    
    /**
     * Enhance all clickable elements with touch events
     */
    function enhanceClickableElements() {
        // Selectors for all clickable elements
        const selectors = [
            'button:not([data-touch-enhanced])',
            'a[href]:not([data-touch-enhanced])',
            '[onclick]:not([data-touch-enhanced])',
            '[role="button"]:not([data-touch-enhanced])',
            '.btn:not([data-touch-enhanced])',
            '.card:not([data-touch-enhanced])',
            '.action-btn:not([data-touch-enhanced])',
            '.quick-action-btn:not([data-touch-enhanced])',
            '.filter-tab:not([data-touch-enhanced])',
            '.detail-tab:not([data-touch-enhanced])',
            '.date-item:not([data-touch-enhanced])',
            '.slot-item:not([data-touch-enhanced])',
            '.slot-btn:not([data-touch-enhanced])',
            '.appointment-card:not([data-touch-enhanced])',
            '.doctor-card:not([data-touch-enhanced])',
            '.dept-card:not([data-touch-enhanced])',
            '.department-card:not([data-touch-enhanced])',
            '.service-card:not([data-touch-enhanced])',
            '.action-item:not([data-touch-enhanced])',
            '.header-back:not([data-touch-enhanced])',
            '.header-action:not([data-touch-enhanced])',
            '.header-btn:not([data-touch-enhanced])',
            '.copy-btn:not([data-touch-enhanced])',
            '.method-card:not([data-touch-enhanced])',
            '.family-member-item:not([data-touch-enhanced])',
            '.switch-patient-text-btn:not([data-touch-enhanced])',
            '.book-btn:not([data-touch-enhanced])',
            '#cameraBtn:not([data-touch-enhanced])',
            '#switchPatientBtn:not([data-touch-enhanced])',
            '#confirmBtn:not([data-touch-enhanced])'
        ];
        
        const elements = document.querySelectorAll(selectors.join(','));
        
        console.log(`TouchHandler: Enhancing ${elements.length} elements`);
        
        elements.forEach(element => {
            enhanceElement(element);
        });
    }
    
    /**
     * Enhance a single element
     */
    function enhanceElement(element) {
        // Skip if already enhanced
        if (element.hasAttribute('data-touch-enhanced')) {
            return;
        }
        
        // Skip disabled elements
        if (element.disabled || element.hasAttribute('disabled')) {
            return;
        }
        
        // Mark as enhanced
        element.setAttribute('data-touch-enhanced', 'true');
        
        // Store touch state
        let touchStartTime = 0;
        let touchStartX = 0;
        let touchStartY = 0;
        let touchMoved = false;
        
        // Add touchstart handler for immediate feedback
        element.addEventListener('touchstart', function(e) {
            // Add active class for visual feedback
            element.classList.add('touch-active');
            
            // Store touch start position and time
            const touch = e.touches[0];
            touchStartX = touch.clientX;
            touchStartY = touch.clientY;
            touchStartTime = Date.now();
            touchMoved = false;
        }, { passive: true });
        
        // Track touch move to detect swipes
        element.addEventListener('touchmove', function(e) {
            const touch = e.touches[0];
            const deltaX = Math.abs(touch.clientX - touchStartX);
            const deltaY = Math.abs(touch.clientY - touchStartY);
            
            // If moved more than 10px, it's not a tap
            if (deltaX > 10 || deltaY > 10) {
                touchMoved = true;
                element.classList.remove('touch-active');
            }
        }, { passive: true });
        
        // Add touchend handler
        element.addEventListener('touchend', function(e) {
            // Remove active class
            setTimeout(() => {
                element.classList.remove('touch-active');
            }, 150);
            
            // Check if it's a tap (not a swipe)
            const deltaTime = Date.now() - touchStartTime;
            
            // Only trigger if:
            // 1. Not a swipe (touchMoved is false)
            // 2. Duration less than 500ms
            // 3. Element is still enabled
            if (!touchMoved && deltaTime < 500 && !element.disabled) {
                // Prevent ghost click
                e.preventDefault();
                e.stopPropagation();
                
                // Trigger click after short delay
                setTimeout(() => {
                    handleElementClick(element, e);
                }, 50);
            }
        }, { passive: false });
        
        // Add touchcancel handler (for when touch is interrupted)
        element.addEventListener('touchcancel', function(e) {
            element.classList.remove('touch-active');
            touchMoved = false;
        }, { passive: true });
        
        // Ensure click events work on non-touch devices
        if (!element.onclick && element.hasAttribute('onclick')) {
            const onclickAttr = element.getAttribute('onclick');
            element.onclick = function(e) {
                // Prevent default if it's a link to nowhere
                if (element.tagName === 'A' && (element.getAttribute('href') === '#' || element.getAttribute('href') === 'javascript:void(0)')) {
                    e.preventDefault();
                }
                // Execute the onclick attribute
                try {
                    // Using Function constructor is safer than eval
                    const func = new Function('event', onclickAttr);
                    func.call(element, e);
                } catch (err) {
                    console.error('Error executing onclick:', err);
                }
            };
        }
    }
    
    /**
     * Handle element click action
     */
    function handleElementClick(element, originalEvent) {
        // If element has onclick, trigger it
        if (element.onclick) {
            element.onclick.call(element, originalEvent);
            return;
        }
        
        // If it's a link, navigate
        if (element.tagName === 'A' && element.href) {
            const href = element.getAttribute('href');
            if (href && href !== '#' && href !== 'javascript:void(0)') {
                window.location.href = href;
            }
            return;
        }
        
        // If it's a button inside a form, submit
        if (element.tagName === 'BUTTON' && element.type === 'submit') {
            const form = element.closest('form');
            if (form) {
                form.requestSubmit();
            }
            return;
        }
        
        // Trigger native click event
        element.click();
    }
    
    /**
     * Observe DOM for dynamically added elements
     */
    function observeDynamicElements() {
        const observer = new MutationObserver(mutations => {
            let needsEnhancement = false;
            
            mutations.forEach(mutation => {
                mutation.addedNodes.forEach(node => {
                    if (node.nodeType === 1) { // Element node
                        // Check if the node itself is clickable
                        if (isClickableElement(node)) {
                            enhanceElement(node);
                            needsEnhancement = true;
                        }
                        // Check for clickable children
                        const clickableChildren = node.querySelectorAll([
                            'button', 'a[href]', '[onclick]', '[role="button"]',
                            '.btn', '.card', '.action-btn', '.quick-action-btn',
                            '.slot-btn', '.date-item', '.family-member-item'
                        ].join(','));
                        
                        if (clickableChildren.length > 0) {
                            console.log(`TouchHandler: Found ${clickableChildren.length} new clickable elements`);
                            clickableChildren.forEach(child => {
                                if (!child.hasAttribute('data-touch-enhanced')) {
                                    enhanceElement(child);
                                    needsEnhancement = true;
                                }
                            });
                        }
                    }
                });
            });
            
            if (needsEnhancement) {
                console.log('TouchHandler: Enhanced dynamically added elements');
            }
        });
        
        observer.observe(document.body, {
            childList: true,
            subtree: true
        });
        
        console.log('TouchHandler: MutationObserver active');
    }
    
    /**
     * Check if element is clickable
     */
    function isClickableElement(element) {
        return element.tagName === 'BUTTON' ||
               element.tagName === 'A' ||
               element.hasAttribute('onclick') ||
               element.getAttribute('role') === 'button' ||
               element.classList.contains('btn') ||
               element.classList.contains('card') ||
               element.classList.contains('action-btn');
    }
    
    /**
     * Add active state CSS feedback
     */
    function addActiveFeedback() {
        // Check if style already exists
        if (document.getElementById('touch-handler-styles')) {
            return;
        }
        
        const style = document.createElement('style');
        style.id = 'touch-handler-styles';
        style.textContent = `
            /* Touch active states - immediate visual feedback */
            .touch-active {
                opacity: 0.7 !important;
                transform: scale(0.98) !important;
                transition: opacity 0.1s ease, transform 0.1s ease !important;
            }
            
            /* Prevent text selection during touch */
            button, a, [onclick], [role="button"],
            .btn, .card, .action-btn, .quick-action-btn,
            .service-card, .dept-card, .department-card, .doctor-card,
            .slot-btn, .date-item, .family-member-item, .book-btn {
                -webkit-tap-highlight-color: transparent;
                -webkit-touch-callout: none;
                -webkit-user-select: none;
                user-select: none;
            }
            
            /* Allow text selection for inputs */
            input, textarea, [contenteditable] {
                -webkit-user-select: text !important;
                user-select: text !important;
            }
            
            /* Ensure minimum touch target size (44x44px) */
            button:not(.quick-action-btn):not(.service-card):not(.dept-card), 
            .btn:not(.quick-action-btn):not(.service-card), 
            .slot-btn, .book-btn {
                min-height: 44px;
            }
            
            /* Only add inline-flex to buttons that need it */
            button:not([class*="card"]):not([class*="item"]), 
            .btn:not([class*="card"]):not([class*="item"]) {
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }
            
            /* Prevent double-tap zoom on interactive elements */
            button, .btn, [role="button"], .slot-btn,
            .date-item, .family-member-item, .book-btn {
                touch-action: manipulation;
            }
            
            /* Ensure slot buttons are clickable */
            .slot-btn {
                cursor: pointer !important;
                pointer-events: auto !important;
            }
        `;
        document.head.appendChild(style);
    }
    
    // Expose to global scope for manual enhancement if needed
    window.TouchHandler = {
        enhance: enhanceElement,
        enhanceAll: enhanceClickableElements
    };
})();
