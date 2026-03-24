<?php
/**
 * About Section - Clean & Organized Hospital Design
 * Uses data from website_content_sections (section_id=3)
 */

// Helper function to get content safely
if (!function_exists('getAboutContent')) {
    function getAboutContent($key, $default = '') {
        global $section;
        $full_key = 'about_' . $key;
        return isset($section['content'][$full_key]) ? $section['content'][$full_key]['content'] : $default;
    }
}

// Get theme colors safely
try {
    $theme_colors = getThemeColors();
    $primary_color = $theme_colors['primary_color'] ?? '#23458b';
    $secondary_color = $theme_colors['secondary_color'] ?? '#ca2027';
    $accent_color = $theme_colors['accent_color'] ?? '#23a2e1';
} catch (Exception $e) {
    $primary_color = '#23458b';
    $secondary_color = '#ca2027';
    $accent_color = '#23a2e1';
}

// Get about section content from database (section_id=3)
$about_title = getAboutContent('title', 'About Us');
$about_subtitle = getAboutContent('subtitle', '');
$about_description = getAboutContent('description', '');
$about_content1 = getAboutContent('content1', '');
$about_content2 = getAboutContent('content2', '');
$about_image = getAboutContent('image', '');
$about_cta_text = getAboutContent('cta_text', '');
$about_cta_link = getAboutContent('cta_link', '');

// Features from database
$features = [];
$feature_icons = ['fa-award', 'fa-user-md', 'fa-clock', 'fa-hospital'];
for ($i = 1; $i <= 4; $i++) {
    $title = getAboutContent("feature{$i}_title", '');
    $desc = getAboutContent("feature{$i}_desc", '');
    if (!empty($title)) {
        $features[] = [
            'icon' => $feature_icons[$i - 1],
            'title' => $title,
            'desc' => $desc
        ];
    }
}
?>

<section class="about-section" id="about">
    <div class="about-container">
        <!-- Left: Image with overlay card -->
        <div class="about-image-wrapper">
            <?php if ($about_image): ?>
            <div class="about-image">
                <img src="<?php echo asset($about_image); ?>" alt="<?php echo htmlspecialchars($about_title); ?>">
            </div>
            <?php endif; ?>
            
            <!-- Experience badge -->
     
        </div>
        
        <!-- Right: Content -->
        <div class="about-content">
            <!-- Section Label -->
            <?php if ($about_subtitle): ?>
            <div class="section-label">
                <span class="label-icon"><i class="fas fa-heartbeat"></i></span>
                <span class="label-text"><?php echo htmlspecialchars($about_subtitle); ?></span>
            </div>
            <?php endif; ?>
            
            <!-- Title -->
            <h2 class="about-title"><?php echo htmlspecialchars($about_title); ?></h2>
            
            <!-- Description -->
            <?php if ($about_description): ?>
            <p class="about-lead"><?php echo htmlspecialchars($about_description); ?></p>
            <?php endif; ?>
            
            <!-- Content paragraphs -->
            <div class="about-text">
                <?php if ($about_content1): ?>
                <p><?php echo htmlspecialchars($about_content1); ?></p>
                <?php endif; ?>
                <?php if ($about_content2): ?>
                <p><?php echo htmlspecialchars($about_content2); ?></p>
                <?php endif; ?>
            </div>
            
            <!-- Feature Grid -->
            <?php if (!empty($features)): ?>
            <div class="about-features">
                <?php foreach ($features as $i => $feature): ?>
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas <?php echo $feature['icon']; ?>"></i>
                    </div>
                    <div class="feature-content">
                        <h4><?php echo htmlspecialchars($feature['title']); ?></h4>
                        <p><?php echo htmlspecialchars($feature['desc']); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <!-- CTA Button -->
            <?php if ($about_cta_text && $about_cta_link): ?>
            <div class="about-cta">
                <a href="<?php echo htmlspecialchars($about_cta_link); ?>" class="btn-primary">
                    <?php echo htmlspecialchars($about_cta_text); ?>
                    <i class="fas fa-arrow-right"></i>
                </a>
                <a href="<?php echo url('contact-us'); ?>" class="btn-secondary">
                    <i class="fas fa-phone-alt"></i>
                    Contact Us
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<style>
/* ===== About Section - Clean Hospital Design ===== */
.about-section {
    padding: 100px 0;
    background: #ffffff;
    position: relative;
}

.about-section::before {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    width: 40%;
    height: 100%;
    background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
    z-index: 0;
}

.about-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
    display: grid;
    grid-template-columns: 1fr 1.2fr;
    gap: 80px;
    align-items: center;
    position: relative;
    z-index: 1;
}

/* Image Section */
.about-image-wrapper {
    position: relative;
}

.about-image {
    position: relative;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 30px 60px rgba(0,0,0,0.12);
}

.about-image::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(180deg, transparent 60%, rgba(0,0,0,0.3) 100%);
    z-index: 1;
}

.about-image img {
    width: 100%;
    height: 500px;
    object-fit: cover;
    display: block;
}

.experience-badge {
    position: absolute;
    bottom: -30px;
    right: -30px;
    background: <?php echo $primary_color; ?>;
    color: white;
    padding: 25px 30px;
    border-radius: 20px;
    text-align: center;
    box-shadow: 0 20px 40px rgba(35, 69, 139, 0.3);
    z-index: 2;
}

.exp-number {
    display: block;
    font-size: 2.5rem;
    font-weight: 800;
    line-height: 1;
}

.exp-text {
    display: block;
    font-size: 0.85rem;
    font-weight: 500;
    opacity: 0.9;
    margin-top: 5px;
    line-height: 1.3;
}

/* Content Section */
.about-content {
    padding-left: 20px;
}

.section-label {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    background: rgba(35, 69, 139, 0.08);
    padding: 8px 18px;
    border-radius: 30px;
    margin-bottom: 20px;
}

.label-icon {
    color: <?php echo $secondary_color; ?>;
    font-size: 0.9rem;
}

.label-text {
    color: <?php echo $primary_color; ?>;
    font-size: 0.9rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.about-title {
    font-size: 2.8rem;
    font-weight: 800;
    color: #1e293b;
    margin-bottom: 20px;
    line-height: 1.2;
}

.about-title span {
    color: <?php echo $primary_color; ?>;
}

.about-lead {
    font-size: 1.15rem;
    color: <?php echo $primary_color; ?>;
    font-weight: 500;
    margin-bottom: 20px;
    padding-bottom: 20px;
    border-bottom: 2px solid #f1f5f9;
}

.about-text p {
    color: #64748b;
    font-size: 1rem;
    line-height: 1.8;
    margin-bottom: 15px;
}

/* Feature Grid - 2x2 */
.about-features {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin: 30px 0;
}

.feature-item {
    display: flex;
    gap: 15px;
    padding: 20px;
    background: #f8fafc;
    border-radius: 12px;
    transition: all 0.3s ease;
}

.feature-item:hover {
    background: white;
    box-shadow: 0 10px 30px rgba(0,0,0,0.08);
    transform: translateY(-3px);
}

.feature-icon {
    width: 50px;
    height: 50px;
    min-width: 50px;
    background: linear-gradient(135deg, <?php echo $primary_color; ?>, <?php echo $accent_color; ?>);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.2rem;
}

.feature-content h4 {
    font-size: 1rem;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 5px;
}

.feature-content p {
    font-size: 0.85rem;
    color: #64748b;
    line-height: 1.5;
    margin: 0;
}

/* CTA Buttons */
.about-cta {
    display: flex;
    gap: 15px;
    margin-top: 35px;
}

.btn-primary {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    background: <?php echo $secondary_color; ?>;
    color: white;
    padding: 15px 30px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 600;
    font-size: 1rem;
    transition: all 0.3s ease;
}

.btn-primary:hover {
    background: <?php echo $primary_color; ?>;
    transform: translateX(5px);
    color: white;
}

.btn-secondary {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    background: transparent;
    color: <?php echo $primary_color; ?>;
    padding: 15px 25px;
    border-radius: 10px;
    border: 2px solid <?php echo $primary_color; ?>;
    text-decoration: none;
    font-weight: 600;
    font-size: 1rem;
    transition: all 0.3s ease;
}

.btn-secondary:hover {
    background: <?php echo $primary_color; ?>;
    color: white;
}

/* Responsive */
@media (max-width: 1024px) {
    .about-container {
        grid-template-columns: 1fr;
        gap: 60px;
    }
    
    .about-section::before {
        display: none;
    }
    
    .about-content {
        padding-left: 0;
    }
    
    .about-image-wrapper {
        max-width: 600px;
        margin: 0 auto;
    }
    
    .experience-badge {
        right: 20px;
        bottom: -20px;
    }
}

@media (max-width: 768px) {
    .about-section {
        padding: 60px 0;
    }
    
    .about-title {
        font-size: 2rem;
    }
    
    .about-image img {
        height: 350px;
    }
    
    .about-features {
        grid-template-columns: 1fr;
    }
    
    .experience-badge {
        padding: 20px 25px;
    }
    
    .exp-number {
        font-size: 2rem;
    }
}

@media (max-width: 480px) {
    .about-cta {
        flex-direction: column;
    }
    
    .btn-primary,
    .btn-secondary {
        justify-content: center;
    }
    
    .about-title {
        font-size: 1.75rem;
    }
    
    .feature-item {
        flex-direction: column;
        text-align: center;
    }
    
    .feature-icon {
        margin: 0 auto;
    }
}
</style>
