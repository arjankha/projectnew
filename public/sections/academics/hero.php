<?php
/**
 * Academics Hero Section - Enhanced Version
 * Modern hero with video/image background, animated stats, and glassmorphism effects
 */

// Helper to get content from CMS
if (!function_exists('getAcademicsContent')) {
    function getAcademicsContent($identifier, $default = '') {
        global $pdo;
        static $cache = [];
        if (!isset($cache[$identifier])) {
            try {
                $stmt = $pdo->prepare("SELECT content FROM website_content_sections WHERE identifier = ? AND status = 'active'");
                $stmt->execute([$identifier]);
                $result = $stmt->fetch();
                $cache[$identifier] = $result ? $result['content'] : $default;
            } catch (Exception $e) {
                $cache[$identifier] = $default;
            }
        }
        return $cache[$identifier] ?: $default;
    }
}

// Get theme colors
$theme = getThemeColors();
$hero_primary = $theme['primary_color'] ?? '#1b3062';
$hero_secondary = $theme['secondary_color'] ?? '#1b3062';

// Get college settings
$college = getCollegeSettings();
$college_name = $college['name'] ?? 'Medical College';
$college_tagline = $college['tagline'] ?? 'Excellence in Medical Education';
$college_established = $college['established_year'] ?? '2010';

// Content from database CMS or section_content fallback
$hero_title = getAcademicsContent('academics_hero_title', $section_content['hero_title'] ?? 'Shape the Future of Healthcare');
$hero_description = getAcademicsContent('academics_hero_description', $section_content['hero_description'] ?? 'Join our world-class medical education programs and become a leader in healthcare. Transform lives through medicine.');
$hero_image = getAcademicsContent('academics_hero_image', $section_content['hero_image'] ?? '');
$hero_video = getAcademicsContent('academics_hero_video', '');
$hero_cta_text = getAcademicsContent('academics_hero_cta_text', $section_content['hero_cta_text'] ?? 'Explore Programs');
$hero_cta_link = asset('pages/programs.php');
$hero_secondary_text = getAcademicsContent('academics_hero_secondary_text', $section_content['hero_secondary_text'] ?? 'Apply Now');
$hero_secondary_link = asset('pages/admissions.php');

// Quick stats for hero - pulled from database
$years_experience = date('Y') - intval($college_established);

// Fetch real stats from DB for hero
$hero_student_count = 0;
$hero_faculty_count = 0;
$hero_program_count = 0;
$hero_bed_count = 500;
try {
    $pdo_hero = getDatabaseConnection();
    $stmt = $pdo_hero->query("SELECT COUNT(*) FROM academic_students WHERE status = 'active'");
    $hero_student_count = (int)$stmt->fetchColumn() ?: 0;
    
    $stmt = $pdo_hero->query("SELECT COUNT(*) FROM users WHERE status = 'active' AND (role = 'doctor' OR role = 'faculty' OR role = 'teacher')");
    $hero_faculty_count = (int)$stmt->fetchColumn() ?: 0;
    
    $stmt = $pdo_hero->query("SELECT COUNT(*) FROM academic_programs WHERE status = 'active' AND is_active = 1");
    $hero_program_count = (int)$stmt->fetchColumn() ?: 0;
    
    $hero_bed_count = (int)(getSystemSetting('total_beds', null, '500') ?? 500);
} catch (Exception $e) {
    // Use zero fallbacks - don't fake numbers
    $hero_student_count = 0;
    $hero_faculty_count = 0;
    $hero_program_count = 0;
}

// Only show stats that have real data
$campus_video_url = getAcademicsContent('academics_campus_video', '');
?>

<section class="acad-hero-enhanced" id="hero">
    <!-- Background -->
    <div class="acad-hero-bg">
        <?php if ($hero_video): ?>
        <video autoplay muted loop playsinline class="acad-hero-video">
            <source src="<?php echo htmlspecialchars($hero_video); ?>" type="video/mp4">
        </video>
        <?php elseif (!empty($hero_image)): ?>
        <div class="acad-hero-image" style="background-image: url('<?php echo htmlspecialchars($hero_image); ?>');"></div>
        <?php else: ?>
        <div class="acad-hero-image acad-hero-gradient"></div>
        <?php endif; ?>
        <div class="acad-hero-overlay"></div>
        <div class="acad-hero-particles" id="particles-hero"></div>
    </div>
    
    <div class="container">
        <div class="acad-hero-grid">
            <!-- Left: Main Content -->
            <div class="acad-hero-main">
                <div class="acad-hero-badge-new" data-aos="fade-right" data-aos-delay="100">
                    <span class="acad-badge-dot"></span>
                    <span><?php echo htmlspecialchars($college_tagline); ?></span>
                </div>
                
                <h1 class="acad-hero-title" data-aos="fade-right" data-aos-delay="200">
                    <span class="acad-hero-college-name"><?php echo htmlspecialchars($college_name); ?></span>
                    <span class="acad-hero-title-line"><?php echo htmlspecialchars($hero_title); ?></span>
                </h1>
                
                <p class="acad-hero-desc" data-aos="fade-right" data-aos-delay="300">
                    <?php echo htmlspecialchars($hero_description); ?>
                </p>
                
                <div class="acad-hero-cta" data-aos="fade-right" data-aos-delay="400">
                    <a href="<?php echo htmlspecialchars($hero_cta_link); ?>" class="acad-btn acad-btn-primary acad-btn-lg acad-btn-glow">
                        <i class="fas fa-book-open"></i> <?php echo htmlspecialchars($hero_cta_text); ?>
                    </a>
                    <a href="<?php echo htmlspecialchars($hero_secondary_link); ?>" class="acad-btn acad-btn-glass">
                        <i class="fas fa-paper-plane"></i> <?php echo htmlspecialchars($hero_secondary_text); ?>
                    </a>
                    <?php if (!empty($campus_video_url)): ?>
                    <a href="#" class="acad-btn-play acad-video-trigger" data-video="<?php echo htmlspecialchars($campus_video_url); ?>" data-aos="zoom-in" data-aos-delay="500">
                        <span class="acad-play-icon"><i class="fas fa-play"></i></span>
                        <span class="acad-play-text">Watch Tour</span>
                    </a>
                    <?php endif; ?>
                </div>
                
                <!-- Trust Badges -->
                <div class="acad-hero-trust" data-aos="fade-up" data-aos-delay="500">
                    <div class="acad-trust-item">
                        <i class="fas fa-check-circle"></i>
                        <span>NMC Recognized</span>
                    </div>
                    <?php if ($hero_bed_count > 0): ?>
                    <div class="acad-trust-item">
                        <i class="fas fa-hospital"></i>
                        <span><?php echo $hero_bed_count; ?>+ Bed Teaching Hospital</span>
                    </div>
                    <?php endif; ?>
                    <?php if ($hero_program_count > 0): ?>
                    <div class="acad-trust-item">
                        <i class="fas fa-award"></i>
                        <span><?php echo $hero_program_count; ?>+ Academic Programs</span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Right: Stats Cards (Floating) - DB-driven -->
            <div class="acad-hero-stats" data-aos="fade-left" data-aos-delay="300">
                <?php if ($hero_student_count > 0): ?>
                <div class="acad-stat-card acad-stat-card-1">
                    <div class="acad-stat-icon"><i class="fas fa-user-graduate"></i></div>
                    <div class="acad-stat-number" data-count="<?php echo $hero_student_count; ?>">0</div>
                    <div class="acad-stat-label">Students Enrolled</div>
                </div>
                <?php endif; ?>
                <?php if ($hero_faculty_count > 0): ?>
                <div class="acad-stat-card acad-stat-card-2">
                    <div class="acad-stat-icon"><i class="fas fa-chalkboard-teacher"></i></div>
                    <div class="acad-stat-number" data-count="<?php echo $hero_faculty_count; ?>">0</div>
                    <div class="acad-stat-label">Expert Faculty</div>
                </div>
                <?php endif; ?>
                <?php if ($years_experience > 0): ?>
                <div class="acad-stat-card acad-stat-card-3">
                    <div class="acad-stat-icon"><i class="fas fa-calendar-check"></i></div>
                    <div class="acad-stat-number" data-count="<?php echo $years_experience; ?>">0</div>
                    <div class="acad-stat-label">Years of Excellence</div>
                </div>
                <?php endif; ?>
                <?php if ($hero_program_count > 0): ?>
                <div class="acad-stat-card acad-stat-card-4">
                    <div class="acad-stat-icon"><i class="fas fa-book-medical"></i></div>
                    <div class="acad-stat-number" data-count="<?php echo $hero_program_count; ?>">0</div>
                    <div class="acad-stat-label">Academic Programs</div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Scroll Indicator -->
    <div class="acad-hero-scroll-new">
        <a href="#about" class="acad-scroll-mouse">
            <span class="acad-scroll-wheel"></span>
        </a>
        <span class="acad-scroll-text">Scroll Down</span>
    </div>
    
    <!-- Decorative Elements -->
    <div class="acad-hero-shape acad-hero-shape-1"></div>
    <div class="acad-hero-shape acad-hero-shape-2"></div>
</section>

<style>
/* Enhanced Hero Section - Compact */
.acad-hero-enhanced {
    position: relative;
    min-height: calc(100vh - 64px);
    display: flex;
    align-items: center;
    overflow: hidden;
    padding: 80px 0 70px;
}

.acad-hero-bg {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    z-index: -1;
}

.acad-hero-image {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-size: cover;
    background-position: center;
    background-attachment: scroll;
}

.acad-hero-gradient {
    background: linear-gradient(135deg, <?php echo htmlspecialchars($hero_primary); ?> 0%, #001a3a 50%, #002855 100%) !important;
}

.acad-hero-video {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.acad-hero-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(135deg, 
        rgba(27, 48, 98, 0.92) 0%, 
        rgba(27, 48, 98, 0.85) 50%, 
        rgba(0, 86, 163, 0.75) 100%);
}

.acad-hero-particles {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    overflow: hidden;
    pointer-events: none;
}

/* Floating particles animation */
.acad-hero-particles::before,
.acad-hero-particles::after {
    content: '';
    position: absolute;
    width: 300px;
    height: 300px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(255,255,255,0.08) 0%, transparent 70%);
    animation: floatParticle 20s ease-in-out infinite;
}

.acad-hero-particles::before {
    top: 10%;
    right: 10%;
    animation-delay: 0s;
}

.acad-hero-particles::after {
    bottom: 20%;
    left: 5%;
    width: 200px;
    height: 200px;
    animation-delay: 7s;
}

@keyframes floatParticle {
    0%, 100% { transform: translate(0, 0) scale(1); opacity: 0.4; }
    50% { transform: translate(30px, -30px) scale(1.15); opacity: 0.7; }
}

.acad-hero-grid {
    display: grid;
    grid-template-columns: 1.2fr 1fr;
    gap: 50px;
    align-items: center;
}

/* Main Content */
.acad-hero-main {
    color: white;
}

.acad-hero-badge-new {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    background: rgba(255, 255, 255, 0.12);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    padding: 10px 20px;
    border-radius: 50px;
    margin-bottom: 24px;
    border: 1px solid rgba(255, 255, 255, 0.15);
    font-size: 0.9rem;
}

.acad-badge-dot {
    width: 8px;
    height: 8px;
    background: #4ade80;
    border-radius: 50%;
    animation: pulse 2s ease-in-out infinite;
}

@keyframes pulse {
    0%, 100% { transform: scale(1); opacity: 1; }
    50% { transform: scale(1.5); opacity: 0.5; }
}

.acad-hero-title {
    font-size: 3.5rem;
    font-weight: 800;
    line-height: 1.2;
    margin-bottom: 25px;
    text-shadow: 0 4px 30px rgba(0, 0, 0, 0.3);
}

.acad-hero-college-name {
    display: block;
    font-size: 1.1rem;
    font-weight: 600;
    letter-spacing: 3px;
    text-transform: uppercase;
    color: rgba(255, 255, 255, 0.85);
    margin-bottom: 10px;
    -webkit-text-fill-color: unset;
    background: none;
}

.acad-hero-title-line {
    display: block;
    background: linear-gradient(135deg, #ffffff 0%, #e0e0e0 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.acad-hero-desc {
    font-size: 1.2rem;
    line-height: 1.8;
    color: rgba(255, 255, 255, 0.9);
    margin-bottom: 35px;
    max-width: 550px;
}

.acad-hero-cta {
    display: flex;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;
    margin-bottom: 40px;
}

.acad-btn-lg {
    padding: 16px 35px;
    font-size: 1.05rem;
}

.acad-btn-glow {
    box-shadow: 0 0 30px rgba(255, 255, 255, 0.3);
    animation: glowPulse 3s ease-in-out infinite;
}

@keyframes glowPulse {
    0%, 100% { box-shadow: 0 0 20px rgba(255, 255, 255, 0.2); }
    50% { box-shadow: 0 0 40px rgba(255, 255, 255, 0.4); }
}

.acad-btn-glass {
    background: rgba(255, 255, 255, 0.15);
    backdrop-filter: blur(10px);
    color: white;
    border: 1px solid rgba(255, 255, 255, 0.3);
    padding: 14px 30px;
}

.acad-btn-glass:hover {
    background: rgba(255, 255, 255, 0.25);
    color: white;
    transform: translateY(-2px);
}

.acad-btn-play {
    display: flex;
    align-items: center;
    gap: 12px;
    color: white;
    text-decoration: none;
    cursor: pointer;
}

.acad-play-icon {
    width: 55px;
    height: 55px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    transition: all 0.3s ease;
}

.acad-play-icon::before {
    content: '';
    position: absolute;
    width: 100%;
    height: 100%;
    border: 2px solid rgba(255, 255, 255, 0.4);
    border-radius: 50%;
    animation: playPulse 2s ease-out infinite;
}

@keyframes playPulse {
    0% { transform: scale(1); opacity: 1; }
    100% { transform: scale(1.5); opacity: 0; }
}

.acad-btn-play:hover .acad-play-icon {
    background: white;
    color: <?php echo htmlspecialchars($hero_primary); ?>;
}

.acad-btn-play:hover .acad-play-icon i {
    color: <?php echo htmlspecialchars($hero_primary); ?>;
}

.acad-play-text {
    font-weight: 600;
    font-size: 0.95rem;
}

/* Trust Badges */
.acad-hero-trust {
    display: flex;
    gap: 30px;
    flex-wrap: wrap;
}

.acad-trust-item {
    display: flex;
    align-items: center;
    gap: 8px;
    color: rgba(255, 255, 255, 0.85);
    font-size: 0.95rem;
}

.acad-trust-item i {
    color: #4ade80;
}

/* Stats Cards */
.acad-hero-stats {
    position: relative;
    height: 400px;
}

.acad-stat-card {
    position: absolute;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    border-radius: 16px;
    padding: 25px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
    text-align: center;
    min-width: 160px;
    transition: all 0.4s ease;
    animation: floatCard 6s ease-in-out infinite;
}

.acad-stat-card:hover {
    transform: translateY(-10px) scale(1.05);
    box-shadow: 0 30px 80px rgba(0, 0, 0, 0.3);
}

.acad-stat-card-1 { top: 0; left: 20%; animation-delay: 0s; }
.acad-stat-card-2 { top: 30%; right: 10%; animation-delay: 1.5s; }
.acad-stat-card-3 { bottom: 20%; left: 10%; animation-delay: 3s; }
.acad-stat-card-4 { bottom: 0; right: 25%; animation-delay: 4.5s; }

@keyframes floatCard {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-15px); }
}

.acad-stat-icon {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, <?php echo htmlspecialchars($hero_primary); ?> 0%, <?php echo adjustBrightness($hero_primary, 30); ?> 100%);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 12px;
    color: white;
    font-size: 1.3rem;
}

.acad-stat-card .acad-stat-number {
    font-size: 2.2rem;
    font-weight: 800;
    color: <?php echo htmlspecialchars($hero_primary); ?>;
    line-height: 1;
    margin-bottom: 5px;
}

.acad-stat-card .acad-stat-label {
    font-size: 0.85rem;
    color: #666;
    font-weight: 500;
}

/* Scroll Indicator */
.acad-hero-scroll-new {
    position: absolute;
    bottom: 30px;
    left: 50%;
    transform: translateX(-50%);
    text-align: center;
}

.acad-scroll-mouse {
    display: block;
    width: 30px;
    height: 50px;
    border: 2px solid rgba(255, 255, 255, 0.5);
    border-radius: 20px;
    margin: 0 auto 10px;
    position: relative;
}

.acad-scroll-wheel {
    position: absolute;
    top: 8px;
    left: 50%;
    transform: translateX(-50%);
    width: 4px;
    height: 10px;
    background: white;
    border-radius: 2px;
    animation: scrollWheel 2s ease-in-out infinite;
}

@keyframes scrollWheel {
    0%, 100% { top: 8px; opacity: 1; }
    50% { top: 20px; opacity: 0.3; }
}

.acad-scroll-text {
    color: rgba(255, 255, 255, 0.7);
    font-size: 0.8rem;
    letter-spacing: 1px;
    text-transform: uppercase;
}

/* Decorative Shapes */
.acad-hero-shape {
    position: absolute;
    background: linear-gradient(135deg, rgba(255,255,255,0.1) 0%, transparent 100%);
    border-radius: 50%;
    pointer-events: none;
}

.acad-hero-shape-1 {
    width: 500px;
    height: 500px;
    top: -100px;
    right: -100px;
}

.acad-hero-shape-2 {
    width: 300px;
    height: 300px;
    bottom: -50px;
    left: -50px;
}

/* Responsive */
@media (max-width: 1200px) {
    .acad-hero-title {
        font-size: 2.8rem;
    }
    
    .acad-hero-stats {
        height: 320px;
    }
    
    .acad-stat-card {
        min-width: 130px;
        padding: 18px;
    }
}

@media (max-width: 991px) {
    .acad-hero-enhanced {
        min-height: auto;
        padding: 35px 0 25px;
        margin-top: 0;
    }
    
    .acad-hero-grid {
        grid-template-columns: 1fr;
        text-align: center;
        gap: 20px;
    }
    
    .acad-hero-main {
        max-width: 100%;
        margin: 0 auto;
        display: flex;
        flex-direction: column;
        align-items: center;
    }
    
    .acad-hero-badge-new {
        font-size: 0.82rem;
        padding: 6px 14px;
        margin-bottom: 12px;
    }
    
    .acad-hero-title {
        font-size: 2rem;
        margin-bottom: 12px;
    }
    
    .acad-hero-college-name {
        font-size: 0.95rem;
        letter-spacing: 2px;
        margin-bottom: 6px;
    }
    
    .acad-hero-desc {
        font-size: 0.95rem;
        margin-left: auto;
        margin-right: auto;
        margin-bottom: 20px;
        line-height: 1.6;
    }
    
    .acad-hero-cta {
        justify-content: center;
        align-items: center;
        gap: 10px;
        margin-bottom: 20px;
        width: 100%;
    }
    
    .acad-hero-cta .acad-btn {
        width: auto;
        min-width: 0;
        max-width: none;
    }
    
    .acad-btn-lg {
        padding: 10px 22px;
        font-size: 0.9rem;
    }
    
    .acad-btn-glass {
        padding: 10px 18px;
    }
    
    .acad-hero-trust {
        justify-content: center;
        gap: 12px;
    }
    
    .acad-trust-item {
        font-size: 0.82rem;
    }
    
    .acad-hero-stats {
        display: none;
    }
    
    .acad-hero-scroll-new {
        display: none;
    }
    
    .acad-hero-shape {
        display: none;
    }
}

@media (max-width: 576px) {
    .acad-hero-enhanced {
        padding: 20px 15px 15px;
        margin-top: 0;
    }
    
    .acad-hero-badge-new {
        font-size: 0.75rem;
        padding: 5px 10px;
        margin-bottom: 8px;
    }
    
    .acad-hero-title {
        font-size: 1.5rem;
        margin-bottom: 8px;
    }
    
    .acad-hero-college-name {
        font-size: 0.8rem;
        letter-spacing: 1.5px;
        margin-bottom: 4px;
    }
    
    .acad-hero-desc {
        font-size: 0.85rem;
        line-height: 1.5;
        margin-bottom: 15px;
    }
    
    .acad-hero-cta {
        flex-direction: column;
        align-items: center;
        width: 100%;
        gap: 8px;
        margin-bottom: 15px;
    }
    
    .acad-hero-cta .acad-btn {
        width: auto;
        min-width: 200px;
        text-align: center;
    }
    
    .acad-btn-lg {
        padding: 11px 24px;
        font-size: 0.88rem;
    }
    
    .acad-btn-glass {
        padding: 10px 20px;
    }
    
    .acad-btn-play {
        justify-content: center;
    }
    
    .acad-play-icon {
        width: 40px;
        height: 40px;
    }
    
    .acad-play-text {
        display: none;
    }
    
    .acad-hero-trust {
        flex-direction: column;
        align-items: center;
        gap: 6px;
    }
    
    .acad-trust-item {
        font-size: 0.78rem;
    }
}
</style>

<script>
// Animate stat numbers on scroll
document.addEventListener('DOMContentLoaded', function() {
    const statNumbers = document.querySelectorAll('.acad-stat-card .acad-stat-number[data-count]');
    
    const animateNumbers = (entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const num = entry.target;
                const target = parseInt(num.dataset.count);
                const duration = 2000;
                const increment = target / (duration / 16);
                let current = 0;
                
                const timer = setInterval(() => {
                    current += increment;
                    if (current >= target) {
                        num.textContent = target + (target < 100 && target > 10 ? '+' : '');
                        clearInterval(timer);
                    } else {
                        num.textContent = Math.floor(current);
                    }
                }, 16);
                
                observer.unobserve(entry.target);
            }
        });
    };
    
    const observer = new IntersectionObserver(animateNumbers, { threshold: 0.5 });
    statNumbers.forEach(num => observer.observe(num));
});
</script>
