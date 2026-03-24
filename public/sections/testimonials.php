<?php
// Get testimonials content from database
$testimonials_content = [];
if (isset($section['content'])) {
    foreach ($section['content'] as $content_item) {
        $testimonials_content[$content_item['identifier']] = $content_item['content'];
    }
}

// Helper function to get content safely
function getTestimonialsContent($key, $default = '') {
    global $testimonials_content;
    return isset($testimonials_content[$key]) ? $testimonials_content[$key] : $default;
}

// Organize testimonials data
$testimonials = [];
if (isset($section['content'])) {
    foreach ($section['content'] as $content_item) {
        $key = $content_item['identifier'];
        if (preg_match('/testimonial(\d+)_content/', $key, $matches)) {
            $testimonial_num = $matches[1];
            if (!isset($testimonials[$testimonial_num])) $testimonials[$testimonial_num] = [];
            $testimonials[$testimonial_num]['quote'] = $content_item['content'];
        } elseif (preg_match('/testimonial(\d+)_name/', $key, $matches)) {
            $testimonial_num = $matches[1];
            if (!isset($testimonials[$testimonial_num])) $testimonials[$testimonial_num] = [];
            $testimonials[$testimonial_num]['author'] = $content_item['content'];
        } elseif (preg_match('/testimonial(\d+)_designation/', $key, $matches)) {
            $testimonial_num = $matches[1];
            if (!isset($testimonials[$testimonial_num])) $testimonials[$testimonial_num] = [];
            $testimonials[$testimonial_num]['position'] = $content_item['content'];
        } elseif (preg_match('/testimonial(\d+)_rating/', $key, $matches)) {
            $testimonial_num = $matches[1];
            if (!isset($testimonials[$testimonial_num])) $testimonials[$testimonial_num] = [];
            $testimonials[$testimonial_num]['rating'] = $content_item['content'];
        } elseif (preg_match('/testimonial(\d+)_image/', $key, $matches)) {
            $testimonial_num = $matches[1];
            if (!isset($testimonials[$testimonial_num])) $testimonials[$testimonial_num] = [];
            $testimonials[$testimonial_num]['image'] = $content_item['content'];
        }
    }
}

// Sort testimonials by number
ksort($testimonials);

// Default testimonials if none in database
if (empty($testimonials)) {
    $testimonials = [
        1 => ['quote' => 'MyMediq Hospital ko cardiac department ma mero heart surgery भयो। Doctors र nurses हरु को care exceptional थियो। आज म healthy छु।', 'author' => 'Sita Sharma', 'position' => 'Cardiac Surgery Patient', 'location' => 'Kathmandu', 'date' => 'March 2024'],
        2 => ['quote' => 'Kidney transplant surgery excellent गरे। Hospital को facilities modern छ र doctors experienced छन्। अहिले म normal life जिउँदै छु।', 'author' => 'Ram Bahadur Thapa', 'position' => 'Kidney Transplant Patient', 'location' => 'Pokhara', 'date' => 'January 2024'],
        3 => ['quote' => 'Delivery यहाँ भयो। Maternity ward को environment ramro छ। Emergency cesarean बेलामा safe राख्नुभयो।', 'author' => 'Maya Gurung', 'position' => 'Maternity Patient', 'location' => 'Lalitpur', 'date' => 'February 2024'],
        4 => ['quote' => 'Spinal injury पछि orthopedic team ले excellent surgery गरे। Physical therapy ले walk गर्न सिकाए। यो hospital ले मेरो life save गर्यो।', 'author' => 'Bijay Lama', 'position' => 'Orthopedic Surgery Patient', 'location' => 'Bhaktapur', 'date' => 'December 2023']
    ];
}

$total_testimonials = count($testimonials);
?>

<!-- Testimonials Section -->
<section id="testimonials" class="py-5" style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);">
    <div class="container">
        <!-- Section Header -->
        <div class="row justify-content-center text-center mb-5" data-aos="fade-up">
            <div class="col-lg-8">
                <div class="section-title">
                    <h2 class="display-4 fw-bold mb-3" style="color: #23458b;">
                        <i class="fas fa-heart me-3" style="color: #ca2027;"></i><?php echo getTestimonialsContent('testimonials_title', 'Patient Stories'); ?>
                    </h2>
                    <div class="title-divider mx-auto mb-4" style="width: 80px; height: 4px; background: linear-gradient(90deg, #ca2027, #23458b); border-radius: 2px;"></div>
                    <p class="lead text-muted fs-5">
                        <?php echo getTestimonialsContent('testimonials_description', 'Real stories from real patients who found hope, healing, and happiness at MyMediq Hospital'); ?>
                    </p>
                </div>
            </div>
        </div>

        <!-- Manual Scrolling Carousel -->
        <div class="row justify-content-center">
            <div class="col-lg-12">
                <div class="carousel-container position-relative" data-aos="fade-up">
                    <button class="carousel-nav prev btn" onclick="scrollTestimonialsCarousel(-1)">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <button class="carousel-nav next btn" onclick="scrollTestimonialsCarousel(1)">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                    
                    <div class="carousel-track-container" style="overflow: hidden; padding: 20px 0;">
                        <div class="carousel-track d-flex" id="testimonialsCarouselTrack" style="transition: transform 0.5s ease-in-out; gap: 30px;">
                            <?php foreach ($testimonials as $index => $testimonial): 
                                if (!empty($testimonial['quote']) && !empty($testimonial['author'])): 
                                    $initials = strtoupper(substr($testimonial['author'], 0, 1) . (strpos($testimonial['author'], ' ') !== false ? substr($testimonial['author'], strpos($testimonial['author'], ' ') + 1, 1) : ''));
                                    $colors = ['#23458b', '#ca2027', '#1d9315'];
                                    $color = $colors[($index - 1) % count($colors)];
                            ?>
                            <div class="testimonial-card-carousel flex-shrink-0" style="min-width: 350px; max-width: 350px;">
                                <div class="card h-100 border-0 shadow" style="border-radius: 20px; overflow: hidden;">
                                    <div class="card-body p-4" style="background: white;">
                                        <div class="d-flex align-items-center mb-4">
                                            <?php 
                                            $image_file = "uploads/testimonials/patient{$index}.jpg";
                                            $image_path = defined('ROOT_PATH') ? ROOT_PATH . '/' . $image_file : $_SERVER['DOCUMENT_ROOT'] . '/' . $image_file;
                                            $image_exists = file_exists($image_path);
                                            $image_url = url($image_file);
                                            ?>
                                            
                                            <?php if ($image_exists): ?>
                                                <img src="<?php echo $image_url; ?>" 
                                                     alt="<?php echo htmlspecialchars($testimonial['author']); ?>" 
                                                     class="rounded-circle me-3" 
                                                     style="width: 60px; height: 60px; object-fit: cover; border: 3px solid <?php echo $color; ?>;">
                                            <?php else: ?>
                                                <div class="avatar-placeholder rounded-circle me-3 d-flex align-items-center justify-content-center text-white fw-bold" 
                                                     style="width: 60px; height: 60px; background: <?php echo $color; ?>; border: 3px solid <?php echo $color; ?>;">
                                                    <?php echo $initials; ?>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <div>
                                                <h5 class="mb-1 fw-bold" style="color: #23458b;"><?php echo htmlspecialchars($testimonial['author']); ?></h5>
                                                <small class="text-muted"><?php echo htmlspecialchars($testimonial['position'] ?? 'Patient'); ?></small>
                                                <div class="rating mt-1">
                                                    <?php 
                                                    $rating = isset($testimonial['rating']) ? (int)$testimonial['rating'] : 5;
                                                    for ($i = 1; $i <= 5; $i++): 
                                                    ?>
                                                        <i class="fas fa-star" style="color: <?php echo $i <= $rating ? '#ffd700' : '#ddd'; ?>;"></i>
                                                    <?php endfor; ?>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <blockquote class="mb-3" style="position: relative; padding-left: 30px;">
                                            <i class="fas fa-quote-left position-absolute" style="left: 0; top: 0; color: #ca2027; font-size: 20px; opacity: 0.7;"></i>
                                            <p class="mb-0 text-dark lh-base"><?php echo htmlspecialchars($testimonial['quote']); ?></p>
                                        </blockquote>
                                        
                                        <?php if (!empty($testimonial['location']) || !empty($testimonial['date'])): ?>
                                        <div class="text-muted small mt-auto">
                                            <?php if (!empty($testimonial['location'])): ?>
                                                <i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars($testimonial['location']); ?>
                                            <?php endif; ?>
                                            <?php if (!empty($testimonial['location']) && !empty($testimonial['date'])): ?>
                                                <span class="mx-2">•</span>
                                            <?php endif; ?>
                                            <?php if (!empty($testimonial['date'])): ?>
                                                <i class="fas fa-calendar me-1"></i><?php echo htmlspecialchars($testimonial['date']); ?>
                                            <?php endif; ?>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php 
                                endif;
                            endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Carousel Indicators -->
                    <div class="carousel-indicators d-flex justify-content-center gap-2" style="margin-top: 30px;">
                        <?php for ($i = 1; $i <= $total_testimonials; $i++): ?>
                            <button type="button" 
                                    class="carousel-indicator border-0 rounded-circle <?php echo $i === 1 ? 'active' : ''; ?>" 
                                    style="width: 12px; height: 12px; background: <?php echo $i === 1 ? '#23458b' : '#ddd'; ?>; transition: all 0.3s ease;"
                                    onclick="goToTestimonialSlide(<?php echo $i - 1; ?>)"></button>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
/* Testimonials Carousel Custom Styles */
.carousel-nav {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    background: #23458b;
    color: white;
    border: none;
    border-radius: 50%;
    width: 50px;
    height: 50px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    z-index: 10;
    box-shadow: 0 4px 15px rgba(35, 69, 139, 0.3);
}

.carousel-nav:hover {
    background: #ca2027;
    transform: translateY(-50%) scale(1.1);
    box-shadow: 0 6px 20px rgba(202, 32, 39, 0.4);
}

.carousel-nav.prev {
    left: -25px;
}

.carousel-nav.next {
    right: -25px;
}

.testimonial-card-carousel .card {
    transition: all 0.3s ease;
    border: 1px solid rgba(35, 69, 139, 0.1) !important;
}

.testimonial-card-carousel .card:hover {
    transform: translateY(-10px);
    box-shadow: 0 25px 50px rgba(0,0,0,0.15) !important;
}

.carousel-indicator:hover {
    background: #ca2027 !important;
    transform: scale(1.2);
}

.rating i {
    font-size: 14px;
}

@media (max-width: 768px) {
    .carousel-nav {
        display: none;
    }
    
    .testimonial-card-carousel {
        min-width: 280px !important;
        max-width: 280px !important;
    }
    
    .carousel-track-container {
        padding: 10px 0 !important;
    }
    
    .display-4 {
        font-size: 2rem !important;
    }
}
</style>

<script>
// Testimonials Carousel JavaScript
let currentTestimonialSlide = 0;
const totalTestimonialSlides = <?php echo $total_testimonials; ?>;
const testimonialSlideWidth = 380; // 350px + 30px gap

function scrollTestimonialsCarousel(direction) {
    currentTestimonialSlide += direction;
    
    // Loop around
    if (currentTestimonialSlide >= totalTestimonialSlides) {
        currentTestimonialSlide = 0;
    } else if (currentTestimonialSlide < 0) {
        currentTestimonialSlide = totalTestimonialSlides - 1;
    }
    
    updateTestimonialCarousel();
}

function goToTestimonialSlide(slideIndex) {
    currentTestimonialSlide = slideIndex;
    updateTestimonialCarousel();
}

function updateTestimonialCarousel() {
    const track = document.getElementById('testimonialsCarouselTrack');
    const indicators = document.querySelectorAll('.carousel-indicator');
    
    if (track) {
        const translateX = -currentTestimonialSlide * testimonialSlideWidth;
        track.style.transform = `translateX(${translateX}px)`;
    }
    
    // Update indicators
    indicators.forEach((indicator, index) => {
        if (index === currentTestimonialSlide) {
            indicator.style.background = '#23458b';
            indicator.classList.add('active');
        } else {
            indicator.style.background = '#ddd';
            indicator.classList.remove('active');
        }
    });
}

// Auto-advance carousel
setInterval(() => {
    scrollTestimonialsCarousel(1);
}, 6000);

// Initialize carousel
document.addEventListener('DOMContentLoaded', function() {
    updateTestimonialCarousel();
});
</script>