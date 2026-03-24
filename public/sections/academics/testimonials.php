<?php
/**
 * Testimonials Section
 * Student and Alumni success stories with carousel
 * DATABASE DRIVEN via website_content_sections
 */

$theme = getThemeColors();
$primary_color = $theme['primary_color'] ?? '#1b3062';
$college = getCollegeSettings();
$college_name = $college['name'] ?? 'Medical College';

// Get section header content
$testimonials_title = getAcademicsContent('academics_testimonials_title', 'What Our Alumni Say');
$testimonials_description = getAcademicsContent('academics_testimonials_description', 'Success stories from our proud graduates working across the globe.');

// Get testimonials from website_content_sections using numbered pattern
$testimonials = [];
for ($i = 1; $i <= 6; $i++) {
    $name = getAcademicsContent("academics_testimonial{$i}_name", '');
    $quote = getAcademicsContent("academics_testimonial{$i}_quote", '');
    if (!empty($name) && !empty($quote)) {
        $testimonials[] = [
            'name' => $name,
            'batch' => getAcademicsContent("academics_testimonial{$i}_batch", ''),
            'position' => getAcademicsContent("academics_testimonial{$i}_position", ''),
            'image' => getAcademicsContent("academics_testimonial{$i}_image", ''),
            'quote' => $quote,
            'rating' => (int)getAcademicsContent("academics_testimonial{$i}_rating", '5')
        ];
    }
}

// Show placeholder if no testimonials configured
$show_placeholder = empty($testimonials);

// Get alumni stats from DB
$alumni_count = 0;
try {
    $pdo_t = getDatabaseConnection();
    $stmt = $pdo_t->query("SELECT COUNT(*) FROM academic_students WHERE status = 'graduated' OR status = 'alumni'");
    $alumni_count = (int)$stmt->fetchColumn();
} catch (Exception $e) {}
$alumni_display = $alumni_count > 0 ? $alumni_count : '';
?>

<section class="acad-testimonials" id="testimonials">
    <div class="acad-testimonials-bg"></div>
    <div class="container">
        <div class="acad-section-header text-center" data-aos="fade-up">
            <div class="acad-section-badge acad-badge-light">
                <i class="fas fa-quote-left"></i> Student Voices
            </div>
            <h2>What Our <span>Alumni Say</span></h2>
            <p>Hear from our graduates who are making a difference in healthcare worldwide.</p>
        </div>
        
        <div class="acad-testimonials-slider" data-aos="fade-up">
            <div class="acad-testimonials-track">
                <?php foreach ($testimonials as $index => $testimonial): ?>
                <div class="acad-testimonial-card">
                    <div class="acad-testimonial-card-inner">
                    <div class="acad-testimonial-quote">
                        <i class="fas fa-quote-left"></i>
                    </div>
                    <p class="acad-testimonial-text"><?php echo htmlspecialchars($testimonial['quote']); ?></p>
                    <div class="acad-testimonial-rating">
                        <?php for ($i = 0; $i < $testimonial['rating']; $i++): ?>
                        <i class="fas fa-star"></i>
                        <?php endfor; ?>
                    </div>
                    <div class="acad-testimonial-author">
                        <div class="acad-testimonial-avatar">
                            <?php if (!empty($testimonial['image'])): ?>
                            <img src="<?php echo htmlspecialchars($testimonial['image']); ?>" alt="<?php echo htmlspecialchars($testimonial['name']); ?>">
                            <?php else: ?>
                            <div class="acad-testimonial-avatar-placeholder"><i class="fas fa-user-graduate"></i></div>
                            <?php endif; ?>
                        </div>
                        <div class="acad-testimonial-info">
                            <h4><?php echo htmlspecialchars($testimonial['name']); ?></h4>
                            <span class="acad-testimonial-batch"><?php echo htmlspecialchars($testimonial['batch']); ?></span>
                            <span class="acad-testimonial-position"><?php echo htmlspecialchars($testimonial['position']); ?></span>
                        </div>
                    </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="acad-testimonials-nav">
                <button class="acad-testimonials-prev" aria-label="Previous">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <div class="acad-testimonials-dots"></div>
                <button class="acad-testimonials-next" aria-label="Next">
                    <i class="fas fa-chevron-right"></i>
                </button>
            </div>
        </div>
        
        <?php if (!$show_placeholder): ?>
        <div class="acad-testimonials-stats" data-aos="fade-up">
            <?php if ($alumni_display): ?>
            <div class="acad-testimonials-stat">
                <span class="acad-stat-number" data-count="<?php echo $alumni_display; ?>">0</span><span class="acad-stat-suffix">+</span>
                <span class="acad-stat-label">Alumni Worldwide</span>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<style>
/* Testimonials Section Styles */
.acad-testimonials {
    position: relative;
    padding: 100px 0;
    background: linear-gradient(135deg, <?php echo htmlspecialchars($primary_color); ?> 0%, #004080 100%);
    overflow: hidden;
}

.acad-testimonials-bg {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.04'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    opacity: 0.6;
}

.acad-testimonials .acad-section-header h2,
.acad-testimonials .acad-section-header p {
    color: white;
}

.acad-testimonials .acad-section-header h2 span {
    color: rgba(255, 255, 255, 0.85);
}

.acad-testimonials-slider {
    max-width: 900px;
    margin: 0 auto 50px;
    overflow: hidden;
    position: relative;
}

.acad-testimonials-track {
    display: flex;
    transition: transform 0.5s ease;
}

.acad-testimonial-card {
    flex: 0 0 100%;
    padding: 0 15px;
}

.acad-testimonial-card-inner {
    background: white;
    border-radius: 16px;
    padding: 36px 40px;
    position: relative;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.15);
}

.acad-testimonial-quote {
    position: absolute;
    top: -18px;
    left: 35px;
    width: 48px;
    height: 48px;
    background: linear-gradient(135deg, var(--acad-secondary, #00A89D), #00857a);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.1rem;
    box-shadow: 0 6px 20px rgba(0, 168, 157, 0.4);
}

.acad-testimonial-text {
    font-size: 1.1rem;
    line-height: 1.8;
    color: var(--acad-dark, #2D3748);
    margin-bottom: 24px;
    font-style: italic;
}

.acad-testimonial-rating {
    color: #ffc107;
    margin-bottom: 20px;
    font-size: 0.95rem;
}

.acad-testimonial-rating i {
    margin-right: 2px;
}

.acad-testimonial-author {
    display: flex;
    align-items: center;
    gap: 16px;
}

.acad-testimonial-avatar {
    width: 65px;
    height: 65px;
    border-radius: 50%;
    overflow: hidden;
    border: 3px solid <?php echo htmlspecialchars($primary_color); ?>;
}

.acad-testimonial-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.acad-testimonial-info h4 {
    font-size: 1.05rem;
    font-weight: 600;
    color: var(--acad-dark, #2D3748);
    margin-bottom: 6px;
}

.acad-testimonial-batch {
    display: inline-block;
    background: linear-gradient(135deg, <?php echo htmlspecialchars($primary_color); ?>, #004080);
    color: white;
    padding: 3px 12px;
    border-radius: 15px;
    font-size: 0.7rem;
    font-weight: 600;
    margin-right: 10px;
}

.acad-testimonial-position {
    color: var(--acad-gray, #718096);
    font-size: 0.85rem;
}

.acad-testimonials-nav {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 20px;
    margin-top: 30px;
}

.acad-testimonials-prev,
.acad-testimonials-next {
    width: 50px;
    height: 50px;
    border: 2px solid rgba(255, 255, 255, 0.3);
    background: transparent;
    color: white;
    border-radius: 50%;
    cursor: pointer;
    transition: all 0.3s ease;
}

.acad-testimonials-prev:hover,
.acad-testimonials-next:hover {
    background: white;
    color: <?php echo htmlspecialchars($primary_color); ?>;
    border-color: white;
}

.acad-testimonials-dots {
    display: flex;
    gap: 10px;
}

.acad-testimonials-dot {
    width: 12px;
    height: 12px;
    background: rgba(255, 255, 255, 0.3);
    border-radius: 50%;
    cursor: pointer;
    transition: all 0.3s ease;
}

.acad-testimonials-dot.active {
    background: white;
    transform: scale(1.2);
}

.acad-testimonials-stats {
    display: flex;
    justify-content: center;
    gap: 60px;
    flex-wrap: wrap;
}

.acad-testimonials-stat {
    text-align: center;
    color: white;
}

.acad-stat-number {
    font-size: 3rem;
    font-weight: 700;
    display: inline;
}

.acad-stat-suffix {
    font-size: 2rem;
    font-weight: 700;
}

.acad-stat-label {
    display: block;
    font-size: 0.95rem;
    opacity: 0.9;
    margin-top: 5px;
}

@media (max-width: 768px) {
    .acad-testimonial-card-inner {
        padding: 30px 20px;
    }
    
    .acad-testimonial-text {
        font-size: 1rem;
    }
    
    .acad-testimonials-stats {
        gap: 30px;
    }
    
    .acad-stat-number {
        font-size: 2.5rem;
    }
}

@media (max-width: 576px) {
    .acad-testimonials {
        padding: 35px 0;
    }
    .acad-testimonials-slider {
        max-width: 100%;
        margin: 0 0 30px 0;
    }
    .acad-testimonial-card-inner {
        padding: 20px 15px;
    }
    .acad-testimonial-text {
        font-size: 0.95rem;
        margin-bottom: 16px;
    }
    .acad-testimonial-author {
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
    }
    .acad-testimonial-avatar {
        width: 48px;
        height: 48px;
        border-width: 2px;
    }
    .acad-testimonial-info h4 {
        font-size: 0.95rem;
    }
    .acad-testimonial-batch {
        font-size: 0.65rem;
        padding: 2px 8px;
        margin-right: 5px;
    }
    .acad-testimonial-position {
        font-size: 0.75rem;
    }
    .acad-testimonials-stats {
        flex-direction: column;
        gap: 18px;
    }
    .acad-stat-number {
        font-size: 1.7rem;
    }
    .acad-stat-suffix {
        font-size: 1.1rem;
    }
    .acad-testimonials-nav {
        gap: 10px;
        margin-top: 18px;
    }
    .acad-testimonials-prev,
    .acad-testimonials-next {
        width: 36px;
        height: 36px;
        font-size: 1rem;
    }
    .acad-testimonials-dot {
        width: 8px;
        height: 8px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const track = document.querySelector('.acad-testimonials-track');
    const cards = document.querySelectorAll('.acad-testimonial-card');
    const prevBtn = document.querySelector('.acad-testimonials-prev');
    const nextBtn = document.querySelector('.acad-testimonials-next');
    const dotsContainer = document.querySelector('.acad-testimonials-dots');
    
    if (!track || cards.length === 0) return;
    
    let currentIndex = 0;
    const totalCards = cards.length;
    
    // Create dots
    cards.forEach((_, i) => {
        const dot = document.createElement('span');
        dot.className = 'acad-testimonials-dot' + (i === 0 ? ' active' : '');
        dot.addEventListener('click', () => goToSlide(i));
        dotsContainer.appendChild(dot);
    });
    
    const dots = document.querySelectorAll('.acad-testimonials-dot');
    
    function goToSlide(index) {
        currentIndex = index;
        track.style.transform = `translateX(-${index * 100}%)`;
        dots.forEach((dot, i) => {
            dot.classList.toggle('active', i === index);
        });
    }
    
    prevBtn?.addEventListener('click', () => {
        currentIndex = (currentIndex - 1 + totalCards) % totalCards;
        goToSlide(currentIndex);
    });
    
    nextBtn?.addEventListener('click', () => {
        currentIndex = (currentIndex + 1) % totalCards;
        goToSlide(currentIndex);
    });
    
    // Auto-slide
    setInterval(() => {
        currentIndex = (currentIndex + 1) % totalCards;
        goToSlide(currentIndex);
    }, 6000);
    
    // Animate numbers
    const statNumbers = document.querySelectorAll('.acad-stat-number[data-count]');
    const animateNumbers = () => {
        statNumbers.forEach(num => {
            const target = parseInt(num.dataset.count);
            const duration = 2000;
            const increment = target / (duration / 16);
            let current = 0;
            
            const timer = setInterval(() => {
                current += increment;
                if (current >= target) {
                    num.textContent = target;
                    clearInterval(timer);
                } else {
                    num.textContent = Math.floor(current);
                }
            }, 16);
        });
    };
    
    // Intersection Observer for animation
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                animateNumbers();
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.5 });
    
    const statsSection = document.querySelector('.acad-testimonials-stats');
    if (statsSection) observer.observe(statsSection);
});
</script>
