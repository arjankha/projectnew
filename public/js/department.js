/**
 * Department Page JavaScript
 * Interactive functionality for department pages
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // Initialize department page
    initDepartmentPage();
    
    /**
     * Initialize all department page functionality
     */
    function initDepartmentPage() {
        initFAQAccordion();
        initSmoothScrolling();
        initServiceCardAnimations();
        initContactAnimations();
    }
    
    /**
     * FAQ Accordion functionality
     */
    function initFAQAccordion() {
        const faqQuestions = document.querySelectorAll('.faq-question');
        
        faqQuestions.forEach(question => {
            question.addEventListener('click', function() {
                const faqItem = this.parentElement;
                const isActive = faqItem.classList.contains('active');
                
                // Close all other FAQs
                document.querySelectorAll('.faq-item').forEach(item => {
                    if (item !== faqItem) {
                        item.classList.remove('active');
                    }
                });
                
                // Toggle current FAQ
                if (!isActive) {
                    faqItem.classList.add('active');
                } else {
                    faqItem.classList.remove('active');
                }
            });
        });
    }
    
    /**
     * Smooth scrolling for anchor links
     */
    function initSmoothScrolling() {
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    }
    
    /**
     * Service card hover animations
     */
    function initServiceCardAnimations() {
        const serviceCards = document.querySelectorAll('.service-card');
        
        serviceCards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-8px)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(-5px)';
            });
        });
    }
    
    /**
     * Contact section animations
     */
    function initContactAnimations() {
        const contactItems = document.querySelectorAll('.contact-item');
        
        // Animate contact items on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };
        
        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);
        
        contactItems.forEach((item, index) => {
            item.style.opacity = '0';
            item.style.transform = 'translateY(20px)';
            item.style.transition = `opacity 0.6s ease ${index * 0.1}s, transform 0.6s ease ${index * 0.1}s`;
            observer.observe(item);
        });
    }
    
    /**
     * Phone number click tracking (optional)
     */
    function trackPhoneClick(phoneNumber) {
        // Add analytics tracking if needed
        if (typeof gtag !== 'undefined') {
            gtag('event', 'phone_click', {
                'phone_number': phoneNumber,
                'page_location': window.location.href
            });
        }
    }
    
    // Add phone click tracking to phone links
    document.querySelectorAll('a[href^="tel:"]').forEach(link => {
        link.addEventListener('click', function() {
            const phoneNumber = this.href.replace('tel:', '');
            trackPhoneClick(phoneNumber);
        });
    });
});

/**
 * Utility function to handle mobile menu if needed
 */
function handleMobileInteractions() {
    const isMobile = window.innerWidth <= 768;
    
    if (isMobile) {
        // Add mobile-specific interactions
        document.querySelectorAll('.service-card').forEach(card => {
            card.addEventListener('touchstart', function() {
                this.classList.add('touch-active');
            });
            
            card.addEventListener('touchend', function() {
                setTimeout(() => {
                    this.classList.remove('touch-active');
                }, 300);
            });
        });
    }
}

// Handle responsive interactions
window.addEventListener('resize', handleMobileInteractions);
handleMobileInteractions();