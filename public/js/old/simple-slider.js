/**
 * Simple Working Hospital Slider
 */

console.log('Loading simple slider...');

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM Ready - Initializing slider');
    
    // Get slider elements
    const slides = document.querySelectorAll('.advanced-hospital-slide');
    const indicators = document.querySelectorAll('.advanced-indicator');
    const prevBtn = document.querySelector('.advanced-nav-prev');
    const nextBtn = document.querySelector('.advanced-nav-next');
    
    console.log('Elements found:', {
        slides: slides.length,
        indicators: indicators.length,
        prevBtn: !!prevBtn,
        nextBtn: !!nextBtn
    });
    
    if (slides.length === 0) {
        console.error('No slides found');
        return;
    }
    
    let currentSlide = 0;
    let autoplayTimer;
    
    // Show slide function
    function showSlide(index) {
        console.log('Showing slide:', index);
        
        // Remove active from all
        slides.forEach(slide => slide.classList.remove('active'));
        indicators.forEach(indicator => indicator.classList.remove('active'));
        
        // Add active to current
        if (slides[index]) {
            slides[index].classList.add('active');
            console.log('Added active class to slide', index);
        }
        
        if (indicators[index]) {
            indicators[index].classList.add('active');
        }
        
        currentSlide = index;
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
    
    // Auto play
    function startAutoplay() {
        stopAutoplay();
        autoplayTimer = setInterval(nextSlide, 5000);
        console.log('Autoplay started');
    }
    
    function stopAutoplay() {
        if (autoplayTimer) {
            clearInterval(autoplayTimer);
            autoplayTimer = null;
        }
    }
    
    // Event listeners
    if (nextBtn) {
        nextBtn.addEventListener('click', () => {
            stopAutoplay();
            nextSlide();
            setTimeout(startAutoplay, 1000);
        });
    }
    
    if (prevBtn) {
        prevBtn.addEventListener('click', () => {
            stopAutoplay();
            prevSlide();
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
    slides.forEach(slide => {
        slide.addEventListener('mouseenter', stopAutoplay);
        slide.addEventListener('mouseleave', startAutoplay);
    });
    
    // Initialize - show first slide immediately
    console.log('Initializing first slide...');
    showSlide(0);
    
    // Start autoplay after a short delay
    setTimeout(startAutoplay, 2000);
    
    console.log('Slider initialization complete');
});

console.log('Simple slider script loaded');