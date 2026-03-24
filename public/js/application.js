/**
 * Application JavaScript - Enhanced with Old JS Integration
 * Modern Hospital Management System
 */

console.log('Loading enhanced application scripts...');

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM Ready - Initializing application');
    
    // Simple initialization
    initializeBasicAnimations();
    initializeSimpleCounters();
    initializeBasicSlider();
    
    // Initialize hero slider
    initializeSlider();
    
    console.log('Application initialized successfully');
});

// ==================== BASIC ANIMATIONS ====================
function initializeBasicAnimations() {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animated');
            }
        });
    }, { threshold: 0.1 });

    document.querySelectorAll('.animate-on-scroll').forEach(el => {
        observer.observe(el);
    });
}

// ==================== SIMPLE COUNTERS ====================
function initializeSimpleCounters() {
    const counters = document.querySelectorAll('.stat-number[data-count]');
    const counterObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting && !entry.target.classList.contains('counted')) {
                animateSimpleCounter(entry.target);
                entry.target.classList.add('counted');
            }
        });
    }, { threshold: 0.5 });

    counters.forEach(counter => {
        counterObserver.observe(counter);
    });
}

function animateSimpleCounter(element) {
    const target = parseInt(element.getAttribute('data-count'));
    const duration = 1500;
    const steps = 50;
    const increment = target / steps;
    let current = 0;
    
    const timer = setInterval(() => {
        current += increment;
        if (current >= target) {
            current = target;
            clearInterval(timer);
        }
        element.textContent = Math.floor(current).toLocaleString();
    }, duration / steps);
}

// ==================== BASIC SLIDER ====================
function initializeBasicSlider() {
    // Simple slider functionality if needed
}

// ==================== PAGE LOADER ====================
function initializePageLoader() {
    // Show page content smoothly
    document.body.style.opacity = '0';
    document.body.style.transition = 'opacity 0.5s ease';
    
    setTimeout(() => {
        document.body.style.opacity = '1';
    }, 100);
}

function removeLoadingOverlay() {
    const loadingOverlay = document.querySelector('.loading-overlay');
    if (loadingOverlay) {
        setTimeout(() => {
            loadingOverlay.classList.add('hidden');
            setTimeout(() => {
                loadingOverlay.remove();
            }, 500);
        }, 500);
    }
}

// ==================== THIRD-PARTY LIBRARY INITIALIZATION ====================
function initializeThirdPartyLibraries() {
    // Initialize AOS if available
    if (typeof AOS !== 'undefined') {
        AOS.init({
            duration: 1000,
            easing: 'ease-out-cubic',
            once: true,
            offset: 100
        });
    }
    
    // Initialize Stellar if available
    if (typeof jQuery !== 'undefined' && jQuery.fn.stellar) {
        jQuery(window).stellar({
            responsive: true,
            parallaxBackgrounds: true,
            parallaxElements: true,
            horizontalScrolling: false,
            hideDistantElements: false,
            scrollProperty: 'scroll',
            horizontalOffset: 0,
            verticalOffset: 0
        });
    }
    
    // Initialize Scrollax if available
    if (typeof jQuery !== 'undefined' && jQuery.Scrollax) {
        jQuery.Scrollax();
    }
}

// ==================== ADVANCED SCROLL ANIMATIONS ====================
function initializeScrollAnimations() {
    const observerOptions = {
        root: null,
        rootMargin: '-20px',
        threshold: [0.1, 0.3, 0.5]
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting && entry.intersectionRatio >= 0.1) {
                // Add main animation
                entry.target.classList.add('animated');
                
                // Add staggered animation for child elements
                const children = entry.target.querySelectorAll('.animate-child');
                children.forEach((child, index) => {
                    setTimeout(() => {
                        child.classList.add('animated');
                    }, index * 150);
                });
                
                // Trigger any special animations
                triggerSpecialAnimations(entry.target);
            }
        });
    }, observerOptions);

    // Observe elements with animation classes
    document.querySelectorAll('.animate-on-scroll').forEach(el => {
        observer.observe(el);
    });
    
    // Also observe individual elements that need animation
    document.querySelectorAll('.enhanced-card, .stat-counter, .testimonial-card').forEach(el => {
        if (!el.closest('.animate-on-scroll')) {
            observer.observe(el);
        }
    });
}

function triggerSpecialAnimations(element) {
    // Trigger counter animations
    const counters = element.querySelectorAll('.stat-number[data-count]');
    counters.forEach(counter => {
        if (!counter.classList.contains('counted')) {
            animateCounter(counter);
            counter.classList.add('counted');
        }
    });
    
    // Trigger icon animations
    const icons = element.querySelectorAll('.interactive-icon');
    icons.forEach((icon, index) => {
        setTimeout(() => {
            icon.style.animation = 'pulse 0.6s ease';
            setTimeout(() => {
                icon.style.animation = '';
            }, 600);
        }, index * 100);
    });
}

// ==================== PARALLAX EFFECTS ====================
function initializeParallaxEffects() {
    const parallaxElements = document.querySelectorAll('.parallax-element');
    
    if (parallaxElements.length > 0) {
        window.addEventListener('scroll', () => {
            const scrolled = window.pageYOffset;
            const rate = scrolled * -0.5;
            
            parallaxElements.forEach(element => {
                const speed = element.dataset.speed || 0.5;
                const yPos = -(scrolled * speed);
                element.style.transform = `translateY(${yPos}px)`;
            });
        });
    }
}

// ==================== ENHANCED COUNTERS ====================
function initializeAdvancedCounters() {
    const counters = document.querySelectorAll('.stat-number');
    const observerOptions = {
        threshold: 0.5,
        rootMargin: '0px'
    };

    const counterObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting && !entry.target.classList.contains('counted')) {
                animateCounter(entry.target);
                entry.target.classList.add('counted');
            }
        });
    }, observerOptions);

    counters.forEach(counter => {
        counterObserver.observe(counter);
    });
}

function animateCounter(element) {
    const target = parseInt(element.getAttribute('data-count') || element.textContent.replace(/,/g, ''));
    const duration = 2500; // 2.5 seconds
    const steps = 80; // Higher step count for smoother animation
    const increment = target / steps;
    let current = 0;
    
    // Start from 0
    element.textContent = '0';
    
    const timer = setInterval(() => {
        current += increment;
        if (current >= target) {
            current = target;
            clearInterval(timer);
        }
        
        // Add easing effect
        const progress = current / target;
        const eased = easeOutQuart(progress) * target;
        const displayValue = Math.floor(eased);
        
        // Format number with commas
        element.textContent = displayValue.toLocaleString();
        
        if (current >= target) {
            element.textContent = target.toLocaleString();
            
            // Add completion effects
            element.classList.add('glow-animation');
            element.style.transform = 'scale(1.1)';
            
            setTimeout(() => {
                element.classList.remove('glow-animation');
                element.style.transform = 'scale(1)';
            }, 1000);
        }
    }, duration / steps);
}

function easeOutQuart(t) {
    return 1 - Math.pow(1 - t, 4);
}

// ==================== TYPEWRITER EFFECT ====================
function initializeTypewriterEffect() {
    const typewriterElements = document.querySelectorAll('.typewriter');
    
    typewriterElements.forEach(element => {
        const text = element.textContent;
        element.textContent = '';
        element.style.borderRight = '2px solid var(--medical-primary)';
        
        let i = 0;
        const typeInterval = setInterval(() => {
            if (i < text.length) {
                element.textContent += text.charAt(i);
                i++;
            } else {
                clearInterval(typeInterval);
                // Blink cursor for a bit then hide it
                setTimeout(() => {
                    element.style.borderRight = 'none';
                }, 2000);
            }
        }, 100);
    });
}

// ==================== SMOOTH SCROLLING ====================
function initializeSmoothScrolling() {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                const headerHeight = document.querySelector('.navbar')?.offsetHeight || 0;
                const targetPosition = target.offsetTop - headerHeight - 20;
                
                window.scrollTo({
                    top: targetPosition,
                    behavior: 'smooth'
                });
            }
        });
    });
}

// ==================== LOADING ANIMATION ====================
function initializeLoadingAnimation() {
    // Create loading overlay
    const loadingOverlay = document.createElement('div');
    loadingOverlay.className = 'loading-overlay';
    loadingOverlay.innerHTML = '<div class="loading-spinner"></div>';
    document.body.appendChild(loadingOverlay);
    
    // Hide loading overlay when page is fully loaded
    window.addEventListener('load', () => {
        setTimeout(() => {
            loadingOverlay.classList.add('hidden');
            setTimeout(() => {
                loadingOverlay.remove();
            }, 500);
        }, 1000);
    });
}

// ==================== ENHANCED SLIDER FUNCTIONALITY ====================
function initializeAdvancedSlider() {
    const slider = document.querySelector('.advanced-slider-container');
    if (!slider) return;
    
    const slides = slider.querySelectorAll('.advanced-hospital-slide');
    if (slides.length === 0) return;
    
    let currentSlide = 0;
    const slideCount = slides.length;
    
    // Create navigation dots
    const dotsContainer = document.createElement('div');
    dotsContainer.className = 'slider-dots';
    slides[0].parentElement.appendChild(dotsContainer);
    
    for (let i = 0; i < slideCount; i++) {
        const dot = document.createElement('button');
        dot.className = `slider-dot ${i === 0 ? 'active' : ''}`;
        dot.addEventListener('click', () => goToSlide(i));
        dotsContainer.appendChild(dot);
    }
    
    // Create navigation arrows
    const prevButton = document.createElement('button');
    prevButton.className = 'slider-arrow slider-prev';
    prevButton.innerHTML = '❮';
    prevButton.addEventListener('click', prevSlide);
    
    const nextButton = document.createElement('button');
    nextButton.className = 'slider-arrow slider-next';
    nextButton.innerHTML = '❯';
    nextButton.addEventListener('click', nextSlide);
    
    slider.appendChild(prevButton);
    slider.appendChild(nextButton);
    
    function goToSlide(index) {
        // Hide current slide
        slides[currentSlide].style.opacity = '0';
        slides[currentSlide].style.transform = 'translateX(-100%)';
        
        // Update dots
        dotsContainer.children[currentSlide].classList.remove('active');
        dotsContainer.children[index].classList.add('active');
        
        // Show new slide
        currentSlide = index;
        slides[currentSlide].style.opacity = '1';
        slides[currentSlide].style.transform = 'translateX(0)';
        
        // Add slide-in animation to content
        const slideContent = slides[currentSlide].querySelector('.advanced-slide-content');
        if (slideContent) {
            slideContent.style.animation = 'none';
            slideContent.offsetHeight; // Trigger reflow
            slideContent.style.animation = 'fadeInUp 0.8s ease-out';
        }
    }
    
    function nextSlide() {
        const nextIndex = (currentSlide + 1) % slideCount;
        goToSlide(nextIndex);
    }
    
    function prevSlide() {
        const prevIndex = (currentSlide - 1 + slideCount) % slideCount;
        goToSlide(prevIndex);
    }
    
    // Auto-advance slides
    setInterval(nextSlide, 6000);
    
    // Initialize slides
    slides.forEach((slide, index) => {
        if (index !== 0) {
            slide.style.opacity = '0';
            slide.style.transform = 'translateX(100%)';
        }
        slide.style.transition = 'all 0.8s cubic-bezier(0.25, 0.46, 0.45, 0.94)';
    });
}

// ==================== ENHANCED TESTIMONIAL CAROUSEL ====================
function initializeTestimonialCarousel() {
    const carousel = document.querySelector('.testimonials-carousel');
    if (!carousel) return;
    
    const testimonials = carousel.querySelectorAll('.testimonial-card');
    if (testimonials.length === 0) return;
    
    let currentTestimonial = 0;
    
    function showTestimonial(index) {
        testimonials.forEach((testimonial, i) => {
            testimonial.style.opacity = i === index ? '1' : '0.3';
            testimonial.style.transform = i === index ? 'scale(1)' : 'scale(0.8)';
        });
    }
    
    function nextTestimonial() {
        currentTestimonial = (currentTestimonial + 1) % testimonials.length;
        showTestimonial(currentTestimonial);
    }
    
    // Auto-advance testimonials
    setInterval(nextTestimonial, 4000);
    
    // Initialize
    showTestimonial(0);
    testimonials.forEach(testimonial => {
        testimonial.style.transition = 'all 0.5s ease';
    });
}

// ==================== FLOATING ACTION BUTTONS ====================
function initializeFloatingButtons() {
    // Create floating appointment button
    const floatingBtn = document.createElement('div');
    floatingBtn.className = 'floating-appointment-btn float-animation';
    floatingBtn.innerHTML = `
        <i class="fas fa-calendar-plus"></i>
        <span>Book Appointment</span>
    `;
    floatingBtn.addEventListener('click', () => {
        window.location.href = 'appointments/book.php';
    });
    document.body.appendChild(floatingBtn);
    
    // Create scroll to top button
    const scrollTopBtn = document.createElement('div');
    scrollTopBtn.className = 'scroll-top-btn';
    scrollTopBtn.innerHTML = '<i class="fas fa-arrow-up"></i>';
    scrollTopBtn.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
    document.body.appendChild(scrollTopBtn);
    
    // Show/hide scroll to top button
    window.addEventListener('scroll', () => {
        if (window.pageYOffset > 500) {
            scrollTopBtn.classList.add('visible');
        } else {
            scrollTopBtn.classList.remove('visible');
        }
    });
}

// Override the original slider initialization with enhanced version
function initializeSlider() {
    initializeAdvancedSlider();
}

// Add enhanced carousel initialization
function initializeCarousels() {
    initializeTestimonialCarousel();
    initializeFloatingButtons();
}

// ==================== ADVANCED NAVBAR EFFECTS ====================
function initializeEnhancedNavigation() {
    const navbar = document.querySelector('.navbar');
    if (!navbar) return;
    
    let lastScrollTop = 0;
    
    window.addEventListener('scroll', () => {
        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        
        // Add/remove scrolled class for styling
        if (scrollTop > 100) {
            navbar.classList.add('navbar-scrolled');
        } else {
            navbar.classList.remove('navbar-scrolled');
        }
        
        // Hide/show navbar on scroll
        if (scrollTop > lastScrollTop && scrollTop > 500) {
            navbar.style.transform = 'translateY(-100%)';
        } else {
            navbar.style.transform = 'translateY(0)';
        }
        
        lastScrollTop = scrollTop;
    });
}

// Override navigation initialization
function initializeNavigation() {
    initializeEnhancedNavigation();
}

// ==================== UTILITY FUNCTIONS ====================
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

function throttle(func, limit) {
    let inThrottle;
    return function() {
        const args = arguments;
        const context = this;
        if (!inThrottle) {
            func.apply(context, args);
            inThrottle = true;
            setTimeout(() => inThrottle = false, limit);
        }
    };
}

console.log('Enhanced application scripts loaded successfully');

// Page loader
function initializePageLoader() {
    setTimeout(function() { 
        const loader = document.getElementById('ftco-loader');
        if (loader) {
            loader.classList.remove('show');
        }
    }, 1);
}

// Full height elements
function initializeFullHeight() {
    function setFullHeight() {
        const elements = document.querySelectorAll('.js-fullheight');
        elements.forEach(element => {
            element.style.height = window.innerHeight + 'px';
        });
    }
    
    setFullHeight();
    window.addEventListener('resize', setFullHeight);
}

// Call these immediately
initializePageLoader();
initializeFullHeight();

/**
 * Enhanced Hospital Slider with Old JS Integration
 */
function initializeSlider() {
    console.log('Initializing enhanced slider...');
    
    // Get slider elements
    const slides = document.querySelectorAll('.advanced-hospital-slide');
    const indicators = document.querySelectorAll('.advanced-indicator');
    const prevBtn = document.querySelector('.advanced-nav-prev');
    const nextBtn = document.querySelector('.advanced-nav-next');
    
    console.log('Slider elements found:', {
        slides: slides.length,
        indicators: indicators.length,
        prevBtn: !!prevBtn,
        nextBtn: !!nextBtn
    });
    
    if (slides.length === 0) {
        console.log('No slides found, skipping slider initialization');
        return;
    }
    
    // Set background images from data attributes with enhanced loading
    slides.forEach((slide, index) => {
        const bgImage = slide.getAttribute('data-bg');
        if (bgImage) {
            // Preload image for better performance
            const img = new Image();
            img.onload = function() {
                slide.style.backgroundImage = `url('${bgImage}')`;
                slide.classList.add('bg-loaded');
            };
            img.src = bgImage;
            
            // Add slide-specific classes for animations
            slide.classList.add(`slide-${index + 1}`);
        }
    });
    
    let currentSlide = 0;
    let autoplayTimer;
    let isTransitioning = false;
    
    // Show specific slide
    function showSlide(index) {
        console.log('Showing slide:', index);
        
        // Hide all slides
        slides.forEach((slide, i) => {
            slide.classList.remove('active');
        });
        
        // Update indicators
        indicators.forEach((indicator, i) => {
            indicator.classList.toggle('active', i === index);
        });
        
        // Show current slide
        if (slides[index]) {
            slides[index].classList.add('active');
        }
    }
    
    // Next slide
    function nextSlide() {
        currentSlide = (currentSlide + 1) % slides.length;
        showSlide(currentSlide);
    }
    
    // Previous slide
    function prevSlide() {
        currentSlide = (currentSlide - 1 + slides.length) % slides.length;
        showSlide(currentSlide);
    }
    
    // Auto-play functionality
    function startAutoplay() {
        autoplayTimer = setInterval(nextSlide, 5000);
        console.log('Autoplay started');
    }
    
    function stopAutoplay() {
        clearInterval(autoplayTimer);
        console.log('Autoplay stopped');
    }
    
    // Event listeners
    if (nextBtn) {
        nextBtn.addEventListener('click', function() {
            console.log('Next button clicked');
            stopAutoplay();
            nextSlide();
            setTimeout(startAutoplay, 1000);
        });
    }
    
    if (prevBtn) {
        prevBtn.addEventListener('click', function() {
            console.log('Previous button clicked');
            stopAutoplay();
            prevSlide();
            setTimeout(startAutoplay, 1000);
        });
    }
    
    // Indicator clicks
    indicators.forEach((indicator, index) => {
        indicator.addEventListener('click', function() {
            console.log('Indicator clicked:', index);
            stopAutoplay();
            currentSlide = index;
            showSlide(currentSlide);
            setTimeout(startAutoplay, 1000);
        });
    });
    
    // Initialize first slide and start autoplay
    showSlide(0);
    startAutoplay();
    
    console.log('Slider initialized successfully');
}

/**
 * Scroll Effects and Smooth Scrolling
 */
function initializeScrollEffects() {
    // Smooth scrolling for anchor links
    const anchorLinks = document.querySelectorAll('a[href^="#"]');
    
    anchorLinks.forEach(link => {
        link.addEventListener('click', function(e) {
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
    
    // Scroll to top button
    const scrollTopBtn = document.querySelector('.scroll-top');
    if (scrollTopBtn) {
        window.addEventListener('scroll', function() {
            if (window.pageYOffset > 300) {
                scrollTopBtn.style.display = 'block';
            } else {
                scrollTopBtn.style.display = 'none';
            }
        });
        
        scrollTopBtn.addEventListener('click', function() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    }
}

/**
 * Navigation Enhancements
 */
function initializeNavigation() {
    // Mobile menu toggle
    const mobileToggle = document.querySelector('.navbar-toggler');
    const navbarCollapse = document.querySelector('.navbar-collapse');
    
    if (mobileToggle && navbarCollapse) {
        mobileToggle.addEventListener('click', function() {
            navbarCollapse.classList.toggle('show');
        });
    }
    
    // Close mobile menu when clicking on links
    const navLinks = document.querySelectorAll('.navbar-nav a');
    navLinks.forEach(link => {
        link.addEventListener('click', function() {
            if (navbarCollapse && navbarCollapse.classList.contains('show')) {
                navbarCollapse.classList.remove('show');
            }
        });
    });
    
    // Highlight current page in navigation
    const currentPath = window.location.pathname;
    navLinks.forEach(link => {
        const linkPath = new URL(link.href).pathname;
        if (linkPath === currentPath) {
            link.classList.add('active');
        }
    });
}

/**
 * Form Validations and Enhancements
 */
function initializeForms() {
    const forms = document.querySelectorAll('form');
    
    forms.forEach(form => {
        // Add Bootstrap validation classes
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });
}

/**
 * Utility Functions
 */
function showNotification(message, type = 'info') {
    // Simple notification system
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} position-fixed`;
    notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    notification.innerHTML = `
        ${message}
        <button type="button" class="btn-close" onclick="this.parentElement.remove()"></button>
    `;
    
    document.body.appendChild(notification);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        if (notification.parentElement) {
            notification.remove();
        }
    }, 5000);
}

// Make utility functions globally available
window.showNotification = showNotification;

console.log('Application scripts loaded successfully');

/**
 * Enhanced Carousel Initialization (from main.js)
 */
function initializeCarousels() {
    console.log('Initializing carousels...');
    
    if (typeof jQuery !== 'undefined' && jQuery.fn.owlCarousel) {
        // Home slider carousel
        jQuery('.home-slider').owlCarousel({
            loop: true,
            autoplay: true,
            margin: 0,
            animateOut: 'fadeOut',
            animateIn: 'fadeIn',
            nav: false,
            autoplayHoverPause: false,
            items: 1,
            navText: ["<span class='ion-md-arrow-back'></span>", "<span class='ion-chevron-right'></span>"],
            responsive: {
                0: { items: 1, nav: false },
                600: { items: 1, nav: false },
                1000: { items: 1, nav: false }
            }
        });
        
        // Testimony carousel
        jQuery('.carousel-testimony').owlCarousel({
            center: true,
            loop: true,
            items: 1,
            margin: 30,
            stagePadding: 0,
            nav: true,
            navText: ['<span class="ion-ios-arrow-back">', '<span class="ion-ios-arrow-forward">'],
            responsive: {
                0: { items: 1 },
                600: { items: 1 },
                1000: { items: 1 }
            }
        });
    }
}

/**
 * Enhanced Dropdown Navigation (from main.js)
 */
function initializeDropdowns() {
    console.log('Initializing enhanced dropdowns...');
    
    if (typeof jQuery !== 'undefined') {
        jQuery('nav .dropdown').hover(function() {
            const $this = jQuery(this);
            $this.addClass('show');
            $this.find('> a').attr('aria-expanded', true);
            $this.find('.dropdown-menu').addClass('show');
        }, function() {
            const $this = jQuery(this);
            $this.removeClass('show');
            $this.find('> a').attr('aria-expanded', false);
            $this.find('.dropdown-menu').removeClass('show');
        });
    }
    
    // Bootstrap dropdown events
    const dropdown = document.getElementById('dropdown04');
    if (dropdown) {
        dropdown.addEventListener('show.bs.dropdown', function() {
            console.log('Bootstrap dropdown show');
        });
    }
}

/**
 * Enhanced Counter Animation (from main.js)
 */
function initializeCounters() {
    console.log('Initializing counters...');
    
    if (typeof jQuery !== 'undefined' && jQuery.fn.waypoint && jQuery.fn.animateNumber) {
        jQuery('#section-counter').waypoint(function(direction) {
            if (direction === 'down' && !jQuery(this.element).hasClass('ftco-animated')) {
                const comma_separator_number_step = jQuery.animateNumber.numberStepFactories.separator(',');
                
                jQuery('.number').each(function() {
                    const $this = jQuery(this);
                    const num = $this.data('number');
                    console.log('Animating counter:', num);
                    
                    $this.animateNumber({
                        number: num,
                        numberStep: comma_separator_number_step
                    }, 7000);
                });
            }
        }, { offset: '95%' });
    } else {
        // Fallback counter animation with vanilla JS
        const counterSection = document.getElementById('section-counter');
        if (counterSection && 'IntersectionObserver' in window) {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        animateCounters();
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.5 });
            
            observer.observe(counterSection);
        }
    }
}

/**
 * Vanilla JS Counter Animation Fallback
 */
function animateCounters() {
    const counters = document.querySelectorAll('.number');
    
    counters.forEach(counter => {
        const target = parseInt(counter.getAttribute('data-number'));
        const duration = 2000;
        const step = target / (duration / 16);
        let current = 0;
        
        const timer = setInterval(() => {
            current += step;
            if (current >= target) {
                current = target;
                clearInterval(timer);
            }
            counter.textContent = Math.floor(current).toLocaleString();
        }, 16);
    });
}

/**
 * Enhanced Content Waypoints (from main.js)
 */
function initializeAnimations() {
    console.log('Initializing waypoint animations...');
    
    if (typeof jQuery !== 'undefined' && jQuery.fn.waypoint) {
        let i = 0;
        jQuery('.ftco-animate').waypoint(function(direction) {
            if (direction === 'down' && !jQuery(this.element).hasClass('ftco-animated')) {
                i++;
                jQuery(this.element).addClass('item-animate');
                
                setTimeout(function() {
                    jQuery('body .ftco-animate.item-animate').each(function(k) {
                        const el = jQuery(this);
                        setTimeout(function() {
                            const effect = el.data('animate-effect');
                            if (effect === 'fadeIn') {
                                el.addClass('fadeIn ftco-animated');
                            } else if (effect === 'fadeInLeft') {
                                el.addClass('fadeInLeft ftco-animated');
                            } else if (effect === 'fadeInRight') {
                                el.addClass('fadeInRight ftco-animated');
                            } else {
                                el.addClass('fadeInUp ftco-animated');
                            }
                            el.removeClass('item-animate');
                        }, k * 50, 'easeInOutExpo');
                    });
                }, 100);
            }
        }, { offset: '95%' });
    } else {
        // Fallback with Intersection Observer
        if ('IntersectionObserver' in window) {
            const animateElements = document.querySelectorAll('.ftco-animate');
            
            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry, index) => {
                    if (entry.isIntersecting) {
                        setTimeout(() => {
                            entry.target.classList.add('animate-in');
                        }, index * 100);
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.1 });
            
            animateElements.forEach(el => observer.observe(el));
        }
    }
}

/**
 * Enhanced Magnific Popup (from main.js)
 */
function initializeMagnificPopup() {
    console.log('Initializing Magnific Popup...');
    
    if (typeof jQuery !== 'undefined' && jQuery.fn.magnificPopup) {
        // Image popup
        jQuery('.image-popup').magnificPopup({
            type: 'image',
            closeOnContentClick: true,
            closeBtnInside: false,
            fixedContentPos: true,
            mainClass: 'mfp-no-margins mfp-with-zoom',
            gallery: {
                enabled: true,
                navigateByImgClick: true,
                preload: [0, 1]
            },
            image: { verticalFit: true },
            zoom: { enabled: true, duration: 300 }
        });
        
        // Video popup
        jQuery('.popup-youtube, .popup-vimeo, .popup-gmaps').magnificPopup({
            disableOn: 700,
            type: 'iframe',
            mainClass: 'mfp-fade',
            removalDelay: 160,
            preloader: false,
            fixedContentPos: false
        });
    }
}

/**
 * Enhanced Date/Time Pickers (from main.js)
 */
function initializeDateTimePickers() {
    console.log('Initializing date/time pickers...');
    
    if (typeof jQuery !== 'undefined') {
        // Date picker
        if (jQuery.fn.datepicker) {
            jQuery('.appointment_date').datepicker({
                format: 'm/d/yyyy',
                autoclose: true,
                todayHighlight: true,
                startDate: new Date()
            });
        }
        
        // Time picker
        if (jQuery.fn.timepicker) {
            jQuery('.appointment_time').timepicker({
                timeFormat: 'h:mm p',
                interval: 15,
                minTime: '09:00am',
                maxTime: '6:00pm',
                defaultTime: '11:00am',
                startTime: '09:00am',
                dynamic: false,
                dropdown: true,
                scrollbar: true
            });
        }
    }
}

/**
 * Enhanced One Page Navigation (from main.js)
 */
function initializeOnePageNav() {
    console.log('Initializing one page navigation...');
    
    if (typeof jQuery !== 'undefined') {
        jQuery(".smoothscroll[href^='#'], #ftco-nav ul li a[href^='#']").on('click', function(e) {
            e.preventDefault();
            
            const hash = this.hash;
            const navToggler = jQuery('.navbar-toggler');
            
            jQuery('html, body').animate({
                scrollTop: jQuery(hash).offset().top - 70 // Account for fixed header
            }, 700, 'easeInOutExpo', function() {
                window.location.hash = hash;
            });
            
            if (navToggler.is(':visible')) {
                navToggler.click();
            }
        });
        
        // Scroll spy
        jQuery('body').on('activate.bs.scrollspy', function() {
            console.log('ScrollSpy activated');
        });
    }
    
    // Vanilla JS fallback
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            if (href !== '#' && href.length > 1) {
                e.preventDefault();
                const target = document.querySelector(href);
                if (target) {
                    const offsetTop = target.offsetTop - 70;
                    window.scrollTo({
                        top: offsetTop,
                        behavior: 'smooth'
                    });
                }
            }
        });
    });
}