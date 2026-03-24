/**
 * Modern Hero Slider - Interactive & Engaging
 * Features: Auto-play, Swipe, Keyboard, Progress bar, Parallax, Animations
 */

document.addEventListener('DOMContentLoaded', function() {
    const slider = document.getElementById('heroSlider');
    if (!slider) return;

    const slides = slider.querySelectorAll('.hero-slide');
    const indicators = slider.querySelectorAll('.hero-indicator');
    const prevBtn = slider.querySelector('.hero-nav-btn.prev');
    const nextBtn = slider.querySelector('.hero-nav-btn.next');

    if (slides.length <= 1) return;

    let currentSlide = 0;
    let autoplayTimer;
    let progressTimer;
    let isTransitioning = false;
    let isPaused = false;
    const slideDuration = 6000; // 6 seconds per slide
    const transitionDuration = 800;

    // Create progress bar
    function createProgressBar() {
        const progressContainer = document.createElement('div');
        progressContainer.className = 'hero-progress-container';
        progressContainer.innerHTML = '<div class="hero-progress-bar"></div>';
        slider.appendChild(progressContainer);
    }

    // Initialize slider
    function init() {
        createProgressBar();
        addContentAnimations();
        showSlide(0);
        startAutoplay();
        bindEvents();
        initParallax();
    }

    // Add animation classes to content elements
    function addContentAnimations() {
        slides.forEach(slide => {
            const tag = slide.querySelector('.hero-tag');
            const title = slide.querySelector('.hero-title');
            const desc = slide.querySelector('.hero-description');
            const cta = slide.querySelector('.hero-cta');
            
            if (tag) tag.classList.add('animate-item');
            if (title) title.classList.add('animate-item');
            if (desc) desc.classList.add('animate-item');
            if (cta) cta.classList.add('animate-item');
        });
    }

    // Show specific slide with animations
    function showSlide(index) {
        if (isTransitioning) return;
        
        isTransitioning = true;
        const oldSlide = currentSlide;
        currentSlide = index;
        
        // Animate out old slide content
        const oldContent = slides[oldSlide].querySelectorAll('.animate-item');
        oldContent.forEach((item, i) => {
            item.style.transitionDelay = `${i * 50}ms`;
            item.classList.add('animate-out');
        });

        // Update slides
        setTimeout(() => {
            slides.forEach(slide => slide.classList.remove('active'));
            indicators.forEach(indicator => indicator.classList.remove('active'));
            
            slides[currentSlide].classList.add('active');
            if (indicators[currentSlide]) {
                indicators[currentSlide].classList.add('active');
            }

            // Animate in new slide content
            const newContent = slides[currentSlide].querySelectorAll('.animate-item');
            newContent.forEach((item, i) => {
                item.classList.remove('animate-out');
                item.style.transitionDelay = `${200 + i * 100}ms`;
            });

            // Reset progress bar
            resetProgress();
        }, 300);

        setTimeout(() => {
            isTransitioning = false;
            // Clean up old slide animations
            oldContent.forEach(item => {
                item.classList.remove('animate-out');
                item.style.transitionDelay = '';
            });
        }, transitionDuration);
    }

    // Progress bar animation
    function resetProgress() {
        const progressBar = slider.querySelector('.hero-progress-bar');
        if (progressBar) {
            progressBar.style.transition = 'none';
            progressBar.style.width = '0%';
            
            setTimeout(() => {
                progressBar.style.transition = `width ${slideDuration}ms linear`;
                progressBar.style.width = '100%';
            }, 50);
        }
    }

    // Go to next/previous slide
    function nextSlide() {
        showSlide((currentSlide + 1) % slides.length);
    }

    function prevSlide() {
        showSlide((currentSlide - 1 + slides.length) % slides.length);
    }

    // Autoplay controls
    function startAutoplay() {
        stopAutoplay();
        isPaused = false;
        resetProgress();
        autoplayTimer = setInterval(nextSlide, slideDuration);
        slider.classList.remove('paused');
    }

    function stopAutoplay() {
        if (autoplayTimer) {
            clearInterval(autoplayTimer);
            autoplayTimer = null;
        }
        isPaused = true;
        slider.classList.add('paused');
        
        // Pause progress bar
        const progressBar = slider.querySelector('.hero-progress-bar');
        if (progressBar) {
            const computedWidth = getComputedStyle(progressBar).width;
            progressBar.style.transition = 'none';
            progressBar.style.width = computedWidth;
        }
    }

    // Parallax effect on mouse move
    function initParallax() {
        slider.addEventListener('mousemove', (e) => {
            if (window.innerWidth < 768) return; // Disable on mobile
            
            const rect = slider.getBoundingClientRect();
            const x = (e.clientX - rect.left) / rect.width - 0.5;
            const y = (e.clientY - rect.top) / rect.height - 0.5;
            
            const activeSlide = slides[currentSlide];
            const content = activeSlide.querySelector('.hero-content');
            
            if (content) {
                content.style.transform = `translate(${x * 20}px, ${y * 10}px)`;
            }
            
            // Subtle background movement
            activeSlide.style.backgroundPosition = `calc(50% + ${x * 30}px) calc(50% + ${y * 20}px)`;
        });

        slider.addEventListener('mouseleave', () => {
            const activeSlide = slides[currentSlide];
            const content = activeSlide.querySelector('.hero-content');
            
            if (content) {
                content.style.transform = '';
            }
            activeSlide.style.backgroundPosition = 'center center';
        });
    }

    // Event bindings
    function bindEvents() {
        // Navigation buttons with ripple effect
        [prevBtn, nextBtn].forEach(btn => {
            if (!btn) return;
            
            btn.addEventListener('click', function(e) {
                createRipple(e, this);
                stopAutoplay();
                this === nextBtn ? nextSlide() : prevSlide();
                setTimeout(startAutoplay, 3000);
            });
        });

        // Indicators
        indicators.forEach((indicator, index) => {
            indicator.addEventListener('click', () => {
                if (index !== currentSlide) {
                    stopAutoplay();
                    showSlide(index);
                    setTimeout(startAutoplay, 3000);
                }
            });
            
            // Hover preview effect
            indicator.addEventListener('mouseenter', () => {
                indicator.style.transform = 'scale(1.3)';
            });
            indicator.addEventListener('mouseleave', () => {
                indicator.style.transform = '';
            });
        });

        // Pause on hover
        slider.addEventListener('mouseenter', stopAutoplay);
        slider.addEventListener('mouseleave', () => {
            if (!isTransitioning) startAutoplay();
        });

        // Keyboard navigation
        document.addEventListener('keydown', (e) => {
            if (!isSliderInView()) return;
            
            if (e.key === 'ArrowLeft') {
                stopAutoplay();
                prevSlide();
                setTimeout(startAutoplay, 3000);
            } else if (e.key === 'ArrowRight') {
                stopAutoplay();
                nextSlide();
                setTimeout(startAutoplay, 3000);
            } else if (e.key === ' ') {
                e.preventDefault();
                isPaused ? startAutoplay() : stopAutoplay();
            }
        });

        // Touch/swipe support with velocity
        let touchStartX = 0;
        let touchStartY = 0;
        let touchStartTime = 0;

        slider.addEventListener('touchstart', (e) => {
            touchStartX = e.changedTouches[0].screenX;
            touchStartY = e.changedTouches[0].screenY;
            touchStartTime = Date.now();
            stopAutoplay();
        }, { passive: true });

        slider.addEventListener('touchend', (e) => {
            const touchEndX = e.changedTouches[0].screenX;
            const touchEndY = e.changedTouches[0].screenY;
            const touchEndTime = Date.now();
            
            const diffX = touchStartX - touchEndX;
            const diffY = touchStartY - touchEndY;
            const velocity = Math.abs(diffX) / (touchEndTime - touchStartTime);
            
            // Only handle horizontal swipes
            if (Math.abs(diffX) > Math.abs(diffY) && Math.abs(diffX) > 50) {
                if (diffX > 0) {
                    nextSlide();
                } else {
                    prevSlide();
                }
            }
            
            setTimeout(startAutoplay, 3000);
        }, { passive: true });

        // Visibility change - pause when tab not visible
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                stopAutoplay();
            } else {
                startAutoplay();
            }
        });
    }

    // Ripple effect for buttons
    function createRipple(event, element) {
        const ripple = document.createElement('span');
        ripple.className = 'btn-ripple';
        
        const rect = element.getBoundingClientRect();
        const size = Math.max(rect.width, rect.height);
        
        ripple.style.width = ripple.style.height = `${size}px`;
        ripple.style.left = `${event.clientX - rect.left - size / 2}px`;
        ripple.style.top = `${event.clientY - rect.top - size / 2}px`;
        
        element.appendChild(ripple);
        
        setTimeout(() => ripple.remove(), 600);
    }

    // Check if slider is in viewport
    function isSliderInView() {
        const rect = slider.getBoundingClientRect();
        return rect.top < window.innerHeight && rect.bottom > 0;
    }

    // Initialize
    init();
    console.log('Interactive Hero Slider initialized with', slides.length, 'slides');
});