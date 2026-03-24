/**
 * Cinematic Hero Slider - Premium Interactive Slider
 * Features: Ken Burns, Progress bars, Smooth transitions
 * Version: 3.0
 */

document.addEventListener('DOMContentLoaded', function() {
    const slider = document.getElementById('heroSlider');
    if (!slider || !slider.classList.contains('cinematic-slider')) return;

    const slides = slider.querySelectorAll('.cinematic-slide');
    const progressItems = slider.querySelectorAll('.progress-item');
    const prevBtn = slider.querySelector('.cinematic-nav-btn.prev');
    const nextBtn = slider.querySelector('.cinematic-nav-btn.next');

    if (slides.length === 0) return;

    let currentSlide = 0;
    let autoplayTimer = null;
    let isTransitioning = false;
    const slideDuration = 6000; // 6 seconds per slide

    // Initialize
    function init() {
        showSlide(0);
        if (slides.length > 1) {
            startAutoplay();
            bindEvents();
        }
    }

    // Show specific slide
    function showSlide(index) {
        if (isTransitioning && index !== currentSlide) return;
        
        isTransitioning = true;
        
        // Reset all progress fills immediately
        progressItems.forEach(item => {
            const fill = item.querySelector('.progress-fill');
            if (fill) {
                fill.style.transition = 'none';
                fill.style.height = '0%';
            }
        });

        // Remove active from all slides and progress items
        slides.forEach(slide => slide.classList.remove('active'));
        progressItems.forEach(item => item.classList.remove('active'));

        // Update current slide
        currentSlide = index;

        // Add active class
        slides[currentSlide].classList.add('active');
        if (progressItems[currentSlide]) {
            progressItems[currentSlide].classList.add('active');
            
            // Animate progress fill
            setTimeout(() => {
                const fill = progressItems[currentSlide].querySelector('.progress-fill');
                if (fill) {
                    fill.style.transition = `height ${slideDuration}ms linear`;
                    fill.style.height = '100%';
                }
            }, 50);
        }

        // Reset transition flag
        setTimeout(() => {
            isTransitioning = false;
        }, 1200);
    }

    // Next slide
    function nextSlide() {
        const next = (currentSlide + 1) % slides.length;
        showSlide(next);
    }

    // Previous slide
    function prevSlide() {
        const prev = (currentSlide - 1 + slides.length) % slides.length;
        showSlide(prev);
    }

    // Start autoplay
    function startAutoplay() {
        stopAutoplay();
        autoplayTimer = setInterval(nextSlide, slideDuration);
    }

    // Stop autoplay
    function stopAutoplay() {
        if (autoplayTimer) {
            clearInterval(autoplayTimer);
            autoplayTimer = null;
        }
    }

    // Bind events
    function bindEvents() {
        // Navigation buttons
        if (prevBtn) {
            prevBtn.addEventListener('click', () => {
                stopAutoplay();
                prevSlide();
                setTimeout(startAutoplay, 3000);
            });
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', () => {
                stopAutoplay();
                nextSlide();
                setTimeout(startAutoplay, 3000);
            });
        }

        // Progress item clicks
        progressItems.forEach((item, index) => {
            item.addEventListener('click', () => {
                if (index !== currentSlide) {
                    stopAutoplay();
                    showSlide(index);
                    setTimeout(startAutoplay, 3000);
                }
            });
        });

        // Pause on hover
        slider.addEventListener('mouseenter', stopAutoplay);
        slider.addEventListener('mouseleave', startAutoplay);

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
            }
        });

        // Touch/swipe support
        let touchStartX = 0;
        let touchStartY = 0;

        slider.addEventListener('touchstart', (e) => {
            touchStartX = e.changedTouches[0].screenX;
            touchStartY = e.changedTouches[0].screenY;
            stopAutoplay();
        }, { passive: true });

        slider.addEventListener('touchend', (e) => {
            const touchEndX = e.changedTouches[0].screenX;
            const touchEndY = e.changedTouches[0].screenY;
            
            const diffX = touchStartX - touchEndX;
            const diffY = touchStartY - touchEndY;
            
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

        // Scroll indicator click
        const scrollIndicator = slider.querySelector('.scroll-indicator');
        if (scrollIndicator) {
            scrollIndicator.addEventListener('click', () => {
                const sliderHeight = slider.offsetHeight;
                window.scrollTo({
                    top: sliderHeight,
                    behavior: 'smooth'
                });
            });
            scrollIndicator.style.cursor = 'pointer';
        }
    }

    // Check if slider is in viewport
    function isSliderInView() {
        const rect = slider.getBoundingClientRect();
        return rect.top < window.innerHeight && rect.bottom > 0;
    }

    // Initialize the slider
    init();
    console.log('Cinematic Slider initialized with', slides.length, 'slides');
});
