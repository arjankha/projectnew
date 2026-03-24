<?php
// Why Choose Us Section - Glassmorphism Design (Database Driven)
require_once dirname(__DIR__) . '/includes/initial.php';

// Get theme colors from system
$theme_colors = getThemeColors();
$primary_color = $theme_colors['primary_color'] ?? '#23458b';
$secondary_color = $theme_colors['secondary_color'] ?? '#ca2027';
$accent_color = $theme_colors['accent_color'] ?? '#1d9315';

// Ensure theme colors are properly loaded
if (!$theme_colors || empty($primary_color)) {
    error_log("Warning: Theme colors not properly loaded in why_choose_us.php");
}

// Helper function to get content safely
function getChooseContent($key, $default = '') {
    global $section;
    if (isset($section['content'])) {
        foreach ($section['content'] as $content_item) {
            if ($content_item['identifier'] === $key) {
                return $content_item['content'];
            }
        }
    }
    return $default;
}

// Get reasons dynamically from database - support any number of points
$reasons = [];
if (isset($section['content'])) {
    foreach ($section['content'] as $content_item) {
        $key = $content_item['identifier'];
        // Check for both "reason" and "point" naming patterns with any number
        if (preg_match('/why_choose_(reason|point)(\d+)_title/', $key, $matches)) {
            $reason_num = $matches[2];
            if (!isset($reasons[$reason_num])) $reasons[$reason_num] = [];
            $reasons[$reason_num]['title'] = $content_item['content'];
        } elseif (preg_match('/why_choose_(reason|point)(\d+)_description/', $key, $matches)) {
            $reason_num = $matches[2];
            if (!isset($reasons[$reason_num])) $reasons[$reason_num] = [];
            $reasons[$reason_num]['description'] = $content_item['content'];
        } elseif (preg_match('/why_choose_(reason|point)(\d+)_icon/', $key, $matches)) {
            $reason_num = $matches[2];
            if (!isset($reasons[$reason_num])) $reasons[$reason_num] = [];
            $reasons[$reason_num]['icon'] = $content_item['content'];
        }
    }
}

// Sort reasons by number and filter out empty ones
ksort($reasons);
$reasons = array_filter($reasons, function($reason) {
    return !empty($reason['title']);
});
?>

<style>
/* Glassmorphism Why Choose Us Section */
.why-choose-glassmorphism {
    min-height: 100vh;
    display: flex;
    align-items: center;
    position: relative;
    padding: 80px 0;
    overflow: hidden;
}

.glassmorphism-bg {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, <?php echo $primary_color; ?>20 0%, <?php echo $accent_color; ?>20 100%);
    z-index: 1;
}

.glassmorphism-bg::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-image: <?php if (getChooseContent('why_choose_image')): ?>url('<?php echo asset(getChooseContent('why_choose_image')); ?>')<?php else: ?>linear-gradient(135deg, <?php echo $primary_color; ?>40 0%, <?php echo $accent_color; ?>40 100%)<?php endif; ?>;
    background-size: cover;
    background-position: center;
    filter: blur(0.5px);
    z-index: 1;
}

.glassmorphism-bg::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, <?php echo $primary_color; ?>30 0%, <?php echo $accent_color; ?>30 100%);
    z-index: 2;
}

.glassmorphism-content {
    position: relative;
    z-index: 3;
}

.glass-card {
    background: rgba(255, 255, 255, 0.15);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: 30px;
    padding: 60px;
    box-shadow: 0 25px 50px rgba(0, 0, 0, 0.25);
    transition: all 0.4s ease;
}

.glass-card:hover {
    background: rgba(255, 255, 255, 0.2);
    transform: translateY(-5px);
    box-shadow: 0 35px 70px rgba(0, 0, 0, 0.3);
}

.glass-title {
    color: white;
    font-size: 2.8rem;
    font-weight: 700;
    text-shadow: 0 2px 4px rgba(0,0,0,0.3);
    margin-bottom: 25px;
    line-height: 1.2;
}

.glass-text {
    color: rgba(255, 255, 255, 0.9);
    font-size: 1.2rem;
    line-height: 1.6;
    margin-bottom: 40px;
    text-shadow: 0 1px 2px rgba(0,0,0,0.2);
}

.glass-subtitle {
    color: white;
    font-weight: 600;
    font-size: 1.1rem;
    text-shadow: 0 1px 2px rgba(0,0,0,0.2);
}

.glass-text-small {
    color: rgba(255, 255, 255, 0.8);
    font-size: 0.95rem;
    line-height: 1.5;
    text-shadow: 0 1px 2px rgba(0,0,0,0.1);
}

.modern-points {
    margin-bottom: 40px;
}

.point-item {
    margin-bottom: 30px;
    transition: all 0.3s ease;
    padding: 20px;
    border-radius: 15px;
}

.point-item:hover {
    background: rgba(255, 255, 255, 0.1);
    transform: translateX(10px);
}

.point-header {
    display: flex;
    align-items: center;
    margin-bottom: 15px;
}

.point-number {
    background: linear-gradient(135deg, <?php echo $accent_color; ?>, <?php echo $primary_color; ?>);
    color: white;
    width: 50px;
    height: 50px;
    border-radius: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 1.2rem;
    margin-right: 20px;
    box-shadow: 0 10px 20px rgba(0,0,0,0.2);
    transition: all 0.3s ease;
}

.point-item:hover .point-number {
    transform: scale(1.1) rotate(5deg);
    box-shadow: 0 15px 30px rgba(0,0,0,0.3);
}

.modern-image {
    width: 100%;
    border-radius: 25px;
    box-shadow: 0 25px 50px rgba(0,0,0,0.25);
    transition: all 0.4s ease;
}

.modern-image:hover {
    transform: scale(1.02);
    box-shadow: 0 35px 70px rgba(0,0,0,0.35);
}

.modern-btn {
    background: linear-gradient(135deg, <?php echo $accent_color; ?>, <?php echo $primary_color; ?>);
    color: white;
    padding: 18px 35px;
    border-radius: 50px;
    text-decoration: none;
    font-weight: 600;
    font-size: 1.1rem;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s ease;
    box-shadow: 0 15px 30px rgba(0,0,0,0.2);
    position: relative;
    overflow: hidden;
}

.modern-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
    transition: left 0.6s ease;
}

.modern-btn:hover::before {
    left: 100%;
}

.modern-btn:hover {
    transform: translateY(-3px);
    color: white;
    box-shadow: 0 20px 40px rgba(0,0,0,0.3);
    background: linear-gradient(135deg, <?php echo $primary_color; ?>, <?php echo $accent_color; ?>);
}

.image-container {
    position: relative;
}

.image-container::before {
    content: '';
    position: absolute;
    top: -20px;
    left: -20px;
    right: -20px;
    bottom: -20px;
    background: linear-gradient(45deg, <?php echo $accent_color; ?>40, <?php echo $primary_color; ?>40);
    border-radius: 30px;
    z-index: -1;
    animation: rotate 20s linear infinite;
}

/* Floating animation elements */
.floating-element {
    position: absolute;
    width: 20px;
    height: 20px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 50%;
    animation: float 6s ease-in-out infinite;
}

.floating-element:nth-child(1) {
    top: 10%;
    left: 10%;
    animation-delay: 0s;
}

.floating-element:nth-child(2) {
    top: 20%;
    right: 20%;
    width: 15px;
    height: 15px;
    animation-delay: 2s;
}

.floating-element:nth-child(3) {
    bottom: 30%;
    left: 15%;
    width: 25px;
    height: 25px;
    animation-delay: 4s;
}

@keyframes rotate {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

@keyframes float {
    0%, 100% { transform: translateY(0px) rotate(0deg); }
    25% { transform: translateY(-20px) rotate(90deg); }
    50% { transform: translateY(-10px) rotate(180deg); }
    75% { transform: translateY(-15px) rotate(270deg); }
}

/* Responsive Design */
@media (max-width: 768px) {
    .why-choose-glassmorphism {
        min-height: auto;
        padding: 60px 0;
    }
    
    .glass-card {
        padding: 40px 30px;
        margin: 20px 0;
    }
    
    .glass-title {
        font-size: 2.2rem;
    }
    
    .glass-text {
        font-size: 1.1rem;
    }
    
    .point-number {
        width: 45px;
        height: 45px;
        font-size: 1.1rem;
    }
    
    .modern-btn {
        padding: 15px 30px;
        font-size: 1rem;
    }
    
    .image-container::before {
        top: -15px;
        left: -15px;
        right: -15px;
        bottom: -15px;
    }
}

@media (max-width: 576px) {
    .glass-card {
        padding: 30px 20px;
    }
    
    .glass-title {
        font-size: 1.8rem;
    }
    
    .point-item:hover {
        transform: none;
    }
}
</style>

<section class="why-choose-glassmorphism">
    <!-- Background with floating elements -->
    <div class="glassmorphism-bg">
        <div class="floating-element"></div>
        <div class="floating-element"></div>
        <div class="floating-element"></div>
    </div>
    
    <div class="glassmorphism-content">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-11 col-xl-10">
                    <!-- Glassmorphism Card -->
                    <div class="glass-card" data-aos="fade-up">
                        <div class="row align-items-center">
                            <div class="col-lg-6 mb-4 mb-lg-0">
                                <div class="content-section">
                                    <h3 class="glass-title"><?php echo getChooseContent('why_choose_title', 'Why Choose Our Hospital?'); ?></h3>
                                    <p class="glass-text"><?php echo getChooseContent('why_choose_description', 'Your journey to better health starts with these advantages.'); ?></p>
                                    
                                    <?php if (!empty($reasons)): ?>
                                    <!-- Modern Points -->
                                    <div class="modern-points">
                                        <?php $point_counter = 1; ?>
                                        <?php foreach ($reasons as $reason_num => $reason): ?>
                                            <?php if (!empty($reason['title'])): ?>
                                            <div class="point-item" data-aos="fade-right" data-aos-delay="<?php echo $point_counter * 100; ?>">
                                                <div class="point-header">
                                                    <div class="point-number"><?php echo sprintf('%02d', $point_counter); ?></div>
                                                    <h6 class="glass-subtitle"><?php echo htmlspecialchars($reason['title']); ?></h6>
                                                </div>
                                                <?php if (!empty($reason['description'])): ?>
                                                <p class="glass-text-small"><?php echo htmlspecialchars($reason['description']); ?></p>
                                                <?php endif; ?>
                                            </div>
                                            <?php $point_counter++; ?>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if (getChooseContent('why_choose_link')): ?>
                                    <a href="<?php echo getChooseContent('why_choose_link'); ?>" class="modern-btn" target="_blank" data-aos="fade-up" data-aos-delay="400">
                                        <span>Explore More</span>
                                        <i class="fas fa-arrow-right"></i>
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <?php if (getChooseContent('why_choose_image')): ?>
                            <div class="col-lg-6">
                                <div class="image-container" data-aos="fade-left" data-aos-delay="200">
                                    <img src="<?php echo asset(getChooseContent('why_choose_image')); ?>" 
                                         alt="Modern Healthcare" 
                                         class="modern-image">
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>