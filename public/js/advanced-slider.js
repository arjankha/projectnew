/**
 * Advanced Hospital Slider JavaScript
 * Works with existing HTML structure
 */

document.addEventListener('DOMContentLoaded', function() {
    const sliderContainer = document.getElementById('advancedSliderContainer');
    if (!sliderContainer) {
        console.error('Slider container not found');
        return;
    }
    
    const slides = sliderContainer.querySelectorAll('.advanced-hospital-slide');
    const indicators = document.querySelectorAll('.advanced-indicator');
    const prevBtn = document.querySelector('.advanced-nav-prev');
    const nextBtn = document.querySelector('.advanced-nav-next');
    
    console.log('Found slides:', slides.length);
    console.log('Found indicators:', indicators.length);
    
    let currentSlide = 0;
    let isAutoPlaying = true;
    let autoplayTimer = null;
    
    if (slides.length === 0) {
        console.error('No slides found');
        return;
    }
    
    // Initialize
    function init() {
        console.log('Initializing slider...');
        console.log('Total slides found:', slides.length);
        
        // Set background images from data-bg attributes
        slides.forEach((slide, index) => {
            const bgImage = slide.getAttribute('data-bg');
            if (bgImage) {
                slide.style.backgroundImage = `url(${bgImage})`;
                console.log(`Set background for slide ${index}:`, bgImage);
            }
        });
        
        // Ensure first slide is active immediately
        if (slides.length > 0) {
            slides[0].classList.add('active');
            console.log('First slide activated:', slides[0]);
        }
        
        // Ensure first indicator is active
        if (indicators.length > 0) {
            indicators[0].classList.add('active');
        }
        
        showSlide(0);
        startAutoplay();
        bindEvents();
    }
    
    // Show specific slide
    function showSlide(index) {
        console.log('Showing slide:', index); // Debug log
        
        // Remove active class from all slides
        slides.forEach((slide, i) => {
            slide.classList.remove('active');
            if (indicators[i]) {
                indicators[i].classList.remove('active');
                // Reset progress
                const progress = indicators[i].querySelector('.advanced-indicator-progress');
                if (progress) {
                    progress.style.width = '0%';
                    progress.style.transition = 'none';
                }
            }
        });
        
        // Add active class to current slide
        if (slides[index]) {
            slides[index].classList.add('active');
            if (indicators[index]) {
                indicators[index].classList.add('active');
            }
        }
        
        currentSlide = index;
        
        // Start progress animation after a small delay
        setTimeout(() => {
            updateProgress();
        }, 100);
    }
    
    // Next slide
    function nextSlide() {
        const next = (currentSlide + 1) % slides.length;
        console.log('Moving from slide', currentSlide, 'to slide', next);
        showSlide(next);
    }
    
    // Previous slide
    function prevSlide() {
        const prev = (currentSlide - 1 + slides.length) % slides.length;
        console.log('Moving from slide', currentSlide, 'to slide', prev);
        showSlide(prev);
    }
    
    // Start autoplay
    function startAutoplay() {
        if (!isAutoPlaying) return;
        
        console.log('Starting autoplay...');
        stopAutoplay(); // Clear any existing timer
        
        autoplayTimer = setInterval(() => {
            console.log('Auto advancing slide from', currentSlide);
            nextSlide();
        }, 5000);
    }
    
    // Stop autoplay
    function stopAutoplay() {
        if (autoplayTimer) {
            clearInterval(autoplayTimer);
            autoplayTimer = null;
        }
    }
    
    // Update progress bar
    function updateProgress() {
        const activeIndicator = document.querySelector('.advanced-indicator.active .advanced-indicator-progress');
        if (activeIndicator && isAutoPlaying) {
            activeIndicator.style.transition = 'width 5000ms linear';
            activeIndicator.style.width = '100%';
        }
    }
    
    // Bind events
    function bindEvents() {
        // Navigation buttons
        if (prevBtn) {
            prevBtn.addEventListener('click', () => {
                stopAutoplay();
                prevSlide();
                setTimeout(startAutoplay, 1000);
            });
        }
        
        if (nextBtn) {
            nextBtn.addEventListener('click', () => {
                stopAutoplay();
                nextSlide();
                setTimeout(startAutoplay, 1000);
            });
        }
        
        // Indicator clicks
        indicators.forEach((indicator, index) => {
            indicator.addEventListener('click', () => {
                stopAutoplay();
                showSlide(index);
                setTimeout(startAutoplay, 1000);
            });
        });
        
        // Pause on hover
        sliderContainer.addEventListener('mouseenter', () => {
            isAutoPlaying = false;
            stopAutoplay();
        });
        
        sliderContainer.addEventListener('mouseleave', () => {
            isAutoPlaying = true;
            startAutoplay();
        });
        
        // Keyboard navigation
        document.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowLeft') {
                stopAutoplay();
                prevSlide();
                setTimeout(startAutoplay, 1000);
            } else if (e.key === 'ArrowRight') {
                stopAutoplay();
                nextSlide();
                setTimeout(startAutoplay, 1000);
            }
        });
        
        // Touch support
        let touchStartX = 0;
        let touchEndX = 0;
        
        sliderContainer.addEventListener('touchstart', (e) => {
            touchStartX = e.changedTouches[0].screenX;
        });
        
        sliderContainer.addEventListener('touchend', (e) => {
            touchEndX = e.changedTouches[0].screenX;
            handleSwipe();
        });
        
        function handleSwipe() {
            const swipeThreshold = 50;
            const diff = touchStartX - touchEndX;
            
            if (Math.abs(diff) > swipeThreshold) {
                stopAutoplay();
                if (diff > 0) {
                    nextSlide();
                } else {
                    prevSlide();
                }
                setTimeout(startAutoplay, 1000);
            }
        }
    }
    
    // Initialize slider
    init();
    
    // Add smooth transition effects
    const style = document.createElement('style');
    style.textContent = `
        .advanced-hospital-slide {
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.8s ease-in-out, visibility 0.8s ease-in-out;
        }
        
        .advanced-hospital-slide.active {
            opacity: 1;
            visibility: visible;
        }
        
        .advanced-indicator-progress {
            width: 0%;
            height: 100%;
            background: rgba(255, 255, 255, 0.8);
            transition: width 100ms ease;
        }
        
        .advanced-slide-content {
            animation: slideInUp 1s ease-out;
        }
        
        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .advanced-nav-arrow:hover {
            transform: scale(1.1);
            background: rgba(255, 255, 255, 0.2);
        }
        
        .advanced-indicator:hover {
            transform: scale(1.05);
        }
    `;
    document.head.appendChild(style);
});
                <div class="slide-buttons">
                    <a href="${data.primaryBtn.link}" class="slide-btn primary">${data.primaryBtn.text}</a>
                    <a href="${data.secondaryBtn.link}" class="slide-btn secondary">${data.secondaryBtn.text}</a>
                </div>
            </div>
        `;
        return slide;
    }

    createNavigation() {
        if (!this.options.showNavigation) return;

        const prevBtn = document.createElement('button');
        prevBtn.className = 'advanced-slider-nav prev';
        prevBtn.innerHTML = '<i class="fas fa-chevron-left"></i>';
        prevBtn.addEventListener('click', () => this.prevSlide());

        const nextBtn = document.createElement('button');
        nextBtn.className = 'advanced-slider-nav next';
        nextBtn.innerHTML = '<i class="fas fa-chevron-right"></i>';
        nextBtn.addEventListener('click', () => this.nextSlide());

        this.container.appendChild(prevBtn);
        this.container.appendChild(nextBtn);
    }

    createDots() {
        if (!this.options.showDots) return;

        const dotsContainer = document.createElement('div');
        dotsContainer.className = 'advanced-slider-dots';

        this.slides.forEach((_, index) => {
            const dot = document.createElement('button');
            dot.className = 'advanced-dot';
            if (index === 0) dot.classList.add('active');
            dot.addEventListener('click', () => this.goToSlide(index));
            dotsContainer.appendChild(dot);
        });

        this.container.appendChild(dotsContainer);
        this.dots = dotsContainer.querySelectorAll('.advanced-dot');
    }

    createProgressBar() {
        if (!this.options.showProgress) return;

        const progressContainer = document.createElement('div');
        progressContainer.className = 'slider-progress';
        progressContainer.innerHTML = '<div class="slider-progress-bar"></div>';
        
        this.container.appendChild(progressContainer);
        this.progressBar = progressContainer.querySelector('.slider-progress-bar');
    }

    bindEvents() {
        // Pause on hover
        if (this.options.pauseOnHover) {
            this.container.addEventListener('mouseenter', () => this.pauseAutoplay());
            this.container.addEventListener('mouseleave', () => this.resumeAutoplay());
        }

        // Touch events
        if (this.options.touchEnabled) {
            this.container.addEventListener('touchstart', (e) => {
                this.touchStartX = e.changedTouches[0].screenX;
            }, { passive: true });

            this.container.addEventListener('touchend', (e) => {
                this.touchEndX = e.changedTouches[0].screenX;
                this.handleTouch();
            }, { passive: true });
        }

        // Keyboard events
        if (this.options.keyboardEnabled) {
            document.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowLeft') this.prevSlide();
                if (e.key === 'ArrowRight') this.nextSlide();
                if (e.key === ' ') {
                    e.preventDefault();
                    this.toggleAutoplay();
                }
            });
        }

        // Visibility change
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                this.pauseAutoplay();
            } else if (this.options.autoplay) {
                this.resumeAutoplay();
            }
        });
    }

    handleTouch() {
        const threshold = 50;
        const difference = this.touchStartX - this.touchEndX;

        if (Math.abs(difference) > threshold) {
            if (difference > 0) {
                this.nextSlide();
            } else {
                this.prevSlide();
            }
        }
    }

    showSlide(index) {
        // Remove active class from all slides and dots
        this.slides.forEach((slide, i) => {
            slide.classList.remove('active', 'prev');
            if (i < index) {
                slide.classList.add('prev');
            }
        });

        if (this.dots) {
            this.dots.forEach(dot => dot.classList.remove('active'));
        }

        // Add active class to current slide and dot
        if (this.slides[index]) {
            this.slides[index].classList.add('active');
        }
        
        if (this.dots && this.dots[index]) {
            this.dots[index].classList.add('active');
        }

        this.currentSlide = index;
        this.resetProgress();
    }

    nextSlide() {
        const next = (this.currentSlide + 1) % this.slides.length;
        this.showSlide(next);
        this.resetAutoplay();
    }

    prevSlide() {
        const prev = (this.currentSlide - 1 + this.slides.length) % this.slides.length;
        this.showSlide(prev);
        this.resetAutoplay();
    }

    goToSlide(index) {
        if (index !== this.currentSlide) {
            this.showSlide(index);
            this.resetAutoplay();
        }
    }

    startAutoplay() {
        if (!this.options.autoplay || this.isPlaying) return;
        
        this.isPlaying = true;
        this.autoplayTimer = setInterval(() => {
            this.nextSlide();
        }, this.options.autoplayDelay);
        
        this.startProgress();
    }

    pauseAutoplay() {
        this.isPlaying = false;
        if (this.autoplayTimer) {
            clearInterval(this.autoplayTimer);
            this.autoplayTimer = null;
        }
        this.pauseProgress();
    }

    resumeAutoplay() {
        if (this.options.autoplay && !this.isPlaying) {
            this.startAutoplay();
        }
    }

    resetAutoplay() {
        this.pauseAutoplay();
        if (this.options.autoplay) {
            setTimeout(() => this.startAutoplay(), 100);
        }
    }

    toggleAutoplay() {
        if (this.isPlaying) {
            this.pauseAutoplay();
        } else {
            this.startAutoplay();
        }
    }

    startProgress() {
        if (!this.progressBar) return;
        
        this.resetProgress();
        this.progressTimer = setInterval(() => {
            const currentWidth = parseFloat(this.progressBar.style.width) || 0;
            const increment = 100 / (this.options.autoplayDelay / 100);
            const newWidth = currentWidth + increment;
            
            this.progressBar.style.width = newWidth + '%';
            
            if (newWidth >= 100) {
                clearInterval(this.progressTimer);
            }
        }, 100);
    }

    pauseProgress() {
        if (this.progressTimer) {
            clearInterval(this.progressTimer);
        }
    }

    resetProgress() {
        if (this.progressBar) {
            this.progressBar.style.width = '0%';
        }
        if (this.progressTimer) {
            clearInterval(this.progressTimer);
        }
        if (this.isPlaying) {
            this.startProgress();
        }
    }

    destroy() {
        this.pauseAutoplay();
        this.resetProgress();
        // Remove event listeners and clean up
        this.container.innerHTML = '';
    }
}

// Initialize slider when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    const sliderContainer = document.getElementById('advancedSliderContainer');
    if (sliderContainer) {
        window.advancedSlider = new AdvancedSlider('#advancedSliderContainer', {
            autoplay: true,
            autoplayDelay: 6000,
            pauseOnHover: true,
            showNavigation: true,
            showDots: true,
            showProgress: true,
            touchEnabled: true,
            keyboardEnabled: true,
            parallax: true
        });
    }
});

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = AdvancedSlider;
}