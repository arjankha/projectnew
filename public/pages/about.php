<?php
/**
 * About Page - Hospital Information
 * Clean, organized layout with consistent styling
 */

// Include initial setup for common includes and configurations
include_once '../includes/initial.php';

// Page specific variables
$current_page = 'about';

// Get SEO data from database (hospital-specific)
$page_seo = generatePageSEO('about');
$page_title = $page_seo['title'];
$page_description = $page_seo['description'];
$page_keywords = $page_seo['keywords'];
$canonical_url = $page_seo['canonical_url'];
$og_title = $page_seo['og_title'];
$og_description = $page_seo['og_description'];
$og_image = $page_seo['og_image'];
$robots_meta = $page_seo['robots_meta'];

// Include header with navigation
include_once '../includes/header.php';
include_once '../includes/content_helper.php';

// Get hospital name and settings
$hospital_name = getSystemSetting('hospital_name', 'hospital', 'MediQ BNH Hospital');

// Hero Section Configuration
$hero_config = [
    'badge_icon' => 'fas fa-hospital',
    'badge_text' => 'About Our Hospital',
    'title' => getContent('about_title') ?: 'About ' . $hospital_name,
    'subtitle' => getContent('about_hero_subtitle') ?: getContent('about_subtitle') ?: 'Committed to providing exceptional healthcare services with compassion and excellence.'
];

// Include Hero Component
include_once '../includes/components/hero-section.php';
?>

<style>
/* About Page Styles - Using System Theme Variables */
.about-section {
    padding: 80px 0;
    background: #f8f9fa;
}

.about-section .container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

.about-intro {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 60px;
    align-items: center;
    margin-bottom: 80px;
}

.about-image-wrapper {
    position: relative;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(0,0,0,0.1);
}

.about-image-wrapper img {
    width: 100%;
    height: auto;
    min-height: 400px;
    object-fit: cover;
    display: block;
}

.about-image-wrapper::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(var(--db-primary-rgb, 35, 69, 139), 0.03);
    pointer-events: none;
}

.about-text h3 {
    font-size: 2rem;
    font-weight: 700;
    color: var(--db-primary);
    margin-bottom: 25px;
    line-height: 1.3;
}

.about-text p {
    font-size: 1.1rem;
    line-height: 1.8;
    color: #555;
    margin-bottom: 20px;
}

.about-cta {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 16px 32px;
    background: var(--db-primary);
    color: white;
    text-decoration: none;
    border-radius: 50px;
    font-weight: 600;
    transition: all 0.3s ease;
    box-shadow: 0 5px 20px rgba(var(--primary-rgb), 0.3);
    margin-top: 20px;
}

.about-cta:hover {
    transform: translateY(-3px);
    box-shadow: 0 15px 35px rgba(var(--primary-rgb), 0.4);
    color: white;
}

/* Features Section */
.features-section {
    padding: 80px 0;
    background: white;
}

.section-header {
    text-align: center;
    margin-bottom: 60px;
}

.section-header h2 {
    font-size: 2.5rem;
    font-weight: 700;
    color: var(--db-primary);
    margin-bottom: 15px;
}

.section-header p {
    font-size: 1.1rem;
    color: #666;
    max-width: 700px;
    margin: 0 auto;
}

.features-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 30px;
}

.feature-card {
    background: white;
    padding: 40px 30px;
    border-radius: 20px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.08);
    border-top: 4px solid var(--db-primary);
    transition: all 0.3s ease;
    text-align: center;
}

.feature-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 20px 60px rgba(var(--primary-rgb), 0.15);
}

.feature-card:nth-child(2) {
    border-top-color: var(--db-secondary);
}

.feature-card:nth-child(3) {
    border-top-color: var(--db-accent);
}

.feature-icon {
    width: 80px;
    height: 80px;
    background: var(--db-primary);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 25px;
    color: white;
    font-size: 2rem;
}

.feature-card h4 {
    font-size: 1.3rem;
    font-weight: 700;
    color: var(--db-primary);
    margin-bottom: 15px;
}

.feature-card p {
    color: #666;
    line-height: 1.7;
    margin: 0;
}

/* Responsive */
@media (max-width: 992px) {
    .about-intro {
        grid-template-columns: 1fr;
        gap: 40px;
    }
}

@media (max-width: 768px) {
    .about-section, .features-section {
        padding: 50px 0;
    }
    
    .about-section .container {
        padding: 0 15px;
    }
    
    .section-header {
        margin-bottom: 40px;
    }
    
    .section-header h2 {
        font-size: 1.75rem;
    }
    
    .section-header p {
        font-size: 1rem;
    }
    
    .about-intro {
        gap: 30px;
    }
    
    .about-image-wrapper img {
        min-height: 280px;
    }
    
    .about-text h3 {
        font-size: 1.5rem;
        margin-bottom: 20px;
    }
    
    .about-text p {
        font-size: 1rem;
        line-height: 1.7;
    }
    
    .about-cta {
        padding: 14px 28px;
        font-size: 0.95rem;
        width: 100%;
        justify-content: center;
    }
    
    .features-grid {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    
    .feature-card {
        padding: 30px 25px;
    }
    
    .feature-icon {
        width: 65px;
        height: 65px;
        font-size: 1.5rem;
    }
    
    .feature-card h4 {
        font-size: 1.15rem;
    }
    
    .feature-card p {
        font-size: 0.95rem;
    }
}

@media (max-width: 480px) {
    .about-section, .features-section {
        padding: 40px 0;
    }
    
    .section-header h2 {
        font-size: 1.5rem;
    }
    
    .about-text h3 {
        font-size: 1.35rem;
    }
    
    .about-image-wrapper img {
        min-height: 220px;
    }
    
    .feature-card {
        padding: 25px 20px;
    }
    
    .feature-icon {
        width: 55px;
        height: 55px;
        font-size: 1.3rem;
        margin-bottom: 20px;
    }
}
</style>

<!-- About Introduction Section -->
<section class="about-section">
    <div class="container">
        <div class="about-intro">
            <?php if (getContent('about_image')): ?>
            <div class="about-image-wrapper">
                <img src="<?php echo asset(getContent('about_image')); ?>" 
                     alt="<?php echo $hospital_name; ?>">
            </div>
            <?php endif; ?>
            
            <div class="about-text">
                <?php if (getContent('about_subtitle')): ?>
                <h3><?php echo getContent('about_subtitle'); ?></h3>
                <?php endif; ?>
                
                <?php if (getContent('about_content1')): ?>
                <p><?php echo getContent('about_content1'); ?></p>
                <?php endif; ?>
                
                <?php if (getContent('about_content2')): ?>
                <p><?php echo getContent('about_content2'); ?></p>
                <?php endif; ?>
                
                <?php if (getContent('about_cta_link')): ?>
                <a href="<?php echo getContent('about_cta_link'); ?>" class="about-cta">
                    <?php echo getContent('about_cta_text') ?: 'Learn More'; ?>
                    <i class="fas fa-arrow-right"></i>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<?php if (getContent('about_feature1_title') || getContent('about_feature2_title') || getContent('about_feature3_title')): ?>
<section class="features-section">
    <div class="container">
        <div class="section-header">
            <h2>Why Choose Us</h2>
            <p>We are committed to providing the highest quality healthcare services with state-of-the-art facilities and compassionate care.</p>
        </div>
        
        <div class="features-grid">
            <?php if (getContent('about_feature1_title')): ?>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-award"></i>
                </div>
                <h4><?php echo getContent('about_feature1_title'); ?></h4>
                <p><?php echo getContent('about_feature1_desc'); ?></p>
            </div>
            <?php endif; ?>
            
            <?php if (getContent('about_feature2_title')): ?>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-user-md"></i>
                </div>
                <h4><?php echo getContent('about_feature2_title'); ?></h4>
                <p><?php echo getContent('about_feature2_content') ?: getContent('about_feature2_desc'); ?></p>
            </div>
            <?php endif; ?>
            
            <?php if (getContent('about_feature3_title')): ?>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-heartbeat"></i>
                </div>
                <h4><?php echo getContent('about_feature3_title'); ?></h4>
                <p><?php echo getContent('about_feature3_desc'); ?></p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Mission, Vision & Values Section -->
<?php 
$mv_title = getContent('missionvission_title', 'Our Mission & Vision');
$mv_subtitle = getContent('missionvission_subtitle', 'Committed to Excellence in Healthcare');
$mv_intro = getContent('missionvission_intro_text');

// Get mission content
$mission_title = getContent('missionvission_mission_title', 'Our Mission');
$mission_content = getContent('missionvission_mission_content');
$mission_icon = getContent('missionvission_mission_icon', 'fas fa-heartbeat');

// Get vision content
$vision_title = getContent('missionvission_vision_title', 'Our Vision');
$vision_content = getContent('missionvission_vision_content');
$vision_icon = getContent('missionvission_vision_icon', 'fas fa-eye');

// Get values
$values_title = getContent('missionvission_values_title', 'Our Core Values');
$values = [];
for ($i = 1; $i <= 6; $i++) {
    $v_title = getContent("missionvission_value{$i}_title");
    $v_content = getContent("missionvission_value{$i}_content");
    $v_icon = getContent("missionvission_value{$i}_icon", 'fas fa-check-circle');
    if ($v_title) {
        $values[] = ['title' => $v_title, 'content' => $v_content, 'icon' => $v_icon];
    }
}

if ($mission_content || $vision_content):
?>
<section class="split-mission-vision-layout">
    <div class="split-floating-bg"></div>
    <div class="split-floating-bg"></div>
    
    <div class="split-content">
        <!-- Section Header -->
        <div class="split-header">
            <h1 class="split-main-title"><?php echo htmlspecialchars($mv_title); ?></h1>
            <h2 class="split-subtitle"><?php echo htmlspecialchars($mv_subtitle); ?></h2>
            <?php if ($mv_intro): ?>
            <p class="split-intro"><?php echo htmlspecialchars($mv_intro); ?></p>
            <?php endif; ?>
        </div>

        <!-- Split Layout Container -->
        <div class="split-layout-container">
            <!-- Left Side: Mission & Vision -->
            <div class="split-left-side">
                <div class="split-side-header">
                    <h3 class="split-side-title">Mission & Vision</h3>
                    <div class="split-side-divider"></div>
                </div>
                
                <?php if ($mission_content): ?>
                <div class="split-mv-card split-combined">
                    <div class="split-mv-icon-wrapper">
                        <i class="<?php echo htmlspecialchars($mission_icon); ?>"></i>
                    </div>
                    <h4 class="split-mv-title"><?php echo htmlspecialchars($mission_title); ?></h4>
                    <div class="split-mv-content"><?php echo $mission_content; ?></div>
                </div>
                <?php endif; ?>

                <?php if ($vision_content): ?>
                <div class="split-mv-card split-combined">
                    <div class="split-mv-icon-wrapper">
                        <i class="<?php echo htmlspecialchars($vision_icon); ?>"></i>
                    </div>
                    <h4 class="split-mv-title"><?php echo htmlspecialchars($vision_title); ?></h4>
                    <div class="split-mv-content"><?php echo $vision_content; ?></div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Right Side: Core Values -->
            <?php if (!empty($values)): ?>
            <div class="split-right-side">
                <div class="split-side-header">
                    <h3 class="split-side-title"><?php echo htmlspecialchars($values_title); ?></h3>
                    <div class="split-side-divider"></div>
                </div>
                
                <div class="split-values-grid">
                    <?php foreach ($values as $value): ?>
                    <div class="split-value-card">
                        <div class="split-value-icon-wrapper">
                            <i class="<?php echo htmlspecialchars($value['icon']); ?>"></i>
                        </div>
                        <h5 class="split-value-title"><?php echo htmlspecialchars($value['title']); ?></h5>
                        <p class="split-value-content"><?php echo htmlspecialchars($value['content']); ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php
// Include footer
include_once '../includes/footer.php';
?>
