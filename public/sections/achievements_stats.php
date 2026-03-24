<?php
// Achievements & Statistics Section - Corporate Professional Design
// Helper function to get content safely
function getStatsContent($key, $default = '') {
    global $section;
    $full_key = $key;
    if (strpos($key, 'achievements_') !== 0) {
        $full_key = 'achievements_' . $key;
    }
    return isset($section['content'][$full_key]) ? $section['content'][$full_key]['content'] : $default;
}

// Get theme colors for consistent styling
try {
    $theme_colors = getThemeColors();
    $primary_color = $theme_colors['primary_color'] ?? '#23458b';
    $secondary_color = $theme_colors['secondary_color'] ?? '#ca2027';
    $accent_color = $theme_colors['accent_color'] ?? '#1d9315';
} catch (Exception $e) {
    $primary_color = '#23458b';
    $secondary_color = '#ca2027';
    $accent_color = '#1d9315';
}
?>

<section class="achievements-section" id="achievements" data-aos="fade-up"
    <?php 
    $background_image = getStatsContent('background_image', '');
    if (!empty($background_image)): 
    ?>
    style="background-image: url('<?php echo asset($background_image); ?>');"
    <?php endif; ?>
>
    <?php if (!empty($background_image)): ?>
    <div class="background-overlay"></div>
    <?php endif; ?>
    <div class="container">
        <!-- Modern Section Header -->
        <div class="section-header-wrapper">
            <div class="row justify-content-center">
                <div class="col-lg-8 text-center">
                    <?php 
                    $subtitle = getStatsContent('subtitle', '');
                    $title = getStatsContent('title', 'Our Achievements');
                    // Only show badge if subtitle exists and is different from title
                    if (!empty($subtitle) && $subtitle !== $title): 
                    ?>
                    <div class="section-badge-wrapper" data-aos="fade-up" data-aos-delay="100">
                        <span class="section-badge"><?php echo $subtitle; ?></span>
                    </div>
                    <?php endif; ?>
                    <h2 class="section-title" data-aos="fade-up" data-aos-delay="200"><?php echo $title; ?></h2>
                    <div class="title-divider" data-aos="fade-up" data-aos-delay="250"></div>
                    <p class="section-description" data-aos="fade-up" data-aos-delay="300"><?php echo getStatsContent('description', 'Professional healthcare excellence backed by impressive numbers and years of dedicated service to our community.'); ?></p>
                </div>
            </div>
        </div>

        <!-- Modern Stats Grid -->
        <div class="stats-container" data-aos="fade-up" data-aos-delay="400">
            <div class="row g-4">
                <?php 
                // Get stats dynamically from database
                $stats = [];
                
                if (isset($section['content'])) {
                    foreach ($section['content'] as $content_item) {
                        $key = $content_item['identifier'];
                        if (preg_match('/achievements_stat(\d+)_number/', $key, $matches)) {
                            $stat_num = $matches[1];
                            if (!isset($stats[$stat_num])) $stats[$stat_num] = [];
                            $stats[$stat_num]['number'] = $content_item['content'];
                        } elseif (preg_match('/achievements_stat(\d+)_label/', $key, $matches)) {
                            $stat_num = $matches[1];
                            if (!isset($stats[$stat_num])) $stats[$stat_num] = [];
                            $stats[$stat_num]['label'] = $content_item['content'];
                        } elseif (preg_match('/achievements_stat(\d+)_icon/', $key, $matches)) {
                            $stat_num = $matches[1];
                            if (!isset($stats[$stat_num])) $stats[$stat_num] = [];
                            $stats[$stat_num]['icon'] = $content_item['content'];
                        }
                    }
                }
                
                ksort($stats);
                $delay = 100;
                foreach ($stats as $index => $stat):
                    if (!empty($stat['number']) && !empty($stat['label'])):
                ?>
                <div class="col-lg-3 col-md-6" data-aos="zoom-in" data-aos-delay="<?php echo $delay; ?>">
                    <div class="modern-stat-card">
                        <div class="card-background"></div>
                        <div class="card-content">
                            <?php if (!empty($stat['icon'])): ?>
                            <div class="stat-icon-wrapper">
                                <div class="stat-icon">
                                    <i class="<?php echo htmlspecialchars($stat['icon']); ?>"></i>
                                </div>
                                <div class="icon-pulse"></div>
                            </div>
                            <?php endif; ?>
                            <div class="stat-details">
                                <div class="stat-number-wrapper">
                                    <span class="stat-number" data-count="<?php echo htmlspecialchars($stat['number']); ?>"><?php echo htmlspecialchars($stat['number']); ?></span>
                                </div>
                                <div class="stat-label"><?php echo htmlspecialchars($stat['label']); ?></div>
                            </div>
                        </div>
                        <div class="card-border-effect"></div>
                    </div>
                </div>
                <?php 
                    $delay += 100;
                    endif;
                endforeach;
                ?>
            </div>
        </div>
    </div>
</section>

<style>
/* Modern Achievements Section */
.achievements-section {
    background: #e2e8f0;
    padding: 6rem 0;
    position: relative;
    overflow: hidden;
    background-size: cover;
    background-position: center;
    background-attachment: fixed;
}

/* Background overlay for image backgrounds */
.background-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(226, 232, 240, 0.9);
    backdrop-filter: blur(2px);
    z-index: 0;
}

.achievements-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grid" width="20" height="20" patternUnits="userSpaceOnUse"><path d="M 20 0 L 0 0 0 20" fill="none" stroke="rgba(<?php echo hexToRgb($primary_color); ?>,0.05)" stroke-width="1"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>');
    z-index: 0;
}

.achievements-section .container {
    position: relative;
    z-index: 1;
}

/* Modern Section Header */
.section-header-wrapper {
    margin-bottom: 4rem;
}

.section-badge-wrapper {
    margin-bottom: 1rem;
}

.section-badge {
    display: inline-block;
    background: <?php echo $secondary_color; ?>;
    color: white;
    padding: 12px 24px;
    border-radius: 30px;
    font-size: 0.875rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    box-shadow: 0 8px 25px rgba(<?php echo hexToRgb($secondary_color); ?>, 0.3);
    position: relative;
    overflow: hidden;
}

.section-badge::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: rgba(255,255,255,0.2);
    transition: left 0.5s ease;
}

.section-badge:hover::before {
    left: 100%;
}

.section-title {
    font-size: 3rem;
    font-weight: 800;
    color: <?php echo $primary_color; ?>;
    margin-bottom: 1rem;
    line-height: 1.2;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
}

.title-divider {
    width: 60px;
    height: 4px;
    background: <?php echo $primary_color; ?>;
    border-radius: 2px;
    margin: 1rem auto;
}

.section-description {
    font-size: 1.125rem;
    color: #64748b;
    line-height: 1.7;
    max-width: 600px;
    margin: 0 auto;
    font-weight: 400;
}

/* Modern Stats Container */
.stats-container {
    margin-top: 2rem;
}

/* Modern Stat Cards */
.modern-stat-card {
    position: relative;
    background: #f8fafc;
    border-radius: 24px;
    padding: 2.5rem 2rem;
    height: 100%;
    text-align: center;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    border: 1px solid rgba(203, 213, 225, 0.8);
    overflow: hidden;
    box-shadow: 
        0 4px 6px rgba(0, 0, 0, 0.05),
        0 10px 20px rgba(0, 0, 0, 0.08);
}

.modern-stat-card:hover {
    transform: translateY(-8px) scale(1.02);
    box-shadow: 
        0 20px 40px rgba(<?php echo hexToRgb($primary_color); ?>, 0.15),
        0 8px 16px rgba(0, 0, 0, 0.1);
    border-color: <?php echo $primary_color; ?>;
    background: white;
}

.card-background {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(<?php echo hexToRgb($primary_color); ?>, 0.05);
    opacity: 0;
    transition: opacity 0.4s ease;
}

.modern-stat-card:hover .card-background {
    opacity: 1;
}

.card-content {
    position: relative;
    z-index: 2;
}

/* Icon Styling */
.stat-icon-wrapper {
    position: relative;
    display: inline-block;
    margin-bottom: 1.5rem;
}

.stat-icon {
    width: 80px;
    height: 80px;
    background: <?php echo $primary_color; ?>;
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    color: white;
    margin: 0 auto;
    transition: all 0.4s ease;
    box-shadow: 0 8px 25px rgba(<?php echo hexToRgb($primary_color); ?>, 0.3);
}

.modern-stat-card:hover .stat-icon {
    transform: scale(1.1) rotate(-5deg);
    box-shadow: 0 12px 35px rgba(<?php echo hexToRgb($primary_color); ?>, 0.4);
}

.icon-pulse {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 80px;
    height: 80px;
    border: 2px solid <?php echo $primary_color; ?>;
    border-radius: 20px;
    opacity: 0;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% {
        opacity: 0;
        transform: translate(-50%, -50%) scale(1);
    }
    50% {
        opacity: 0.3;
        transform: translate(-50%, -50%) scale(1.1);
    }
    100% {
        opacity: 0;
        transform: translate(-50%, -50%) scale(1.2);
    }
}

/* Stats without icons */
.modern-stat-card:not(:has(.stat-icon-wrapper)) .stat-details {
    margin-top: 1rem;
}

/* Number and Label Styling */
.stat-number-wrapper {
    margin-bottom: 0.75rem;
}

.stat-number {
    font-size: 3rem;
    font-weight: 900;
    color: <?php echo $primary_color; ?>;
    line-height: 1;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
    display: block;
    transition: all 0.3s ease;
}

.modern-stat-card:hover .stat-number {
    transform: scale(1.05);
}

.stat-label {
    font-size: 1.125rem;
    font-weight: 600;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 1px;
    line-height: 1.4;
    transition: color 0.3s ease;
}

.modern-stat-card:hover .stat-label {
    color: <?php echo $primary_color; ?>;
}

/* Card Border Effect */
.card-border-effect {
    position: absolute;
    bottom: 0;
    left: 0;
    width: 100%;
    height: 4px;
    background: <?php echo $primary_color; ?>;
    transform: scaleX(0);
    transform-origin: left;
    transition: transform 0.4s ease;
}

.modern-stat-card:hover .card-border-effect {
    transform: scaleX(1);
}

/* Responsive Design */
@media (max-width: 992px) {
    .section-title {
        font-size: 2.5rem;
    }
    
    .achievements-section {
        padding: 4rem 0;
    }
}

@media (max-width: 768px) {
    .section-title {
        font-size: 2rem;
    }
    
    .modern-stat-card {
        padding: 2rem 1.5rem;
    }
    
    .stat-icon {
        width: 70px;
        height: 70px;
        font-size: 1.75rem;
    }
    
    .icon-pulse {
        width: 70px;
        height: 70px;
    }
    
    .stat-number {
        font-size: 2.5rem;
    }
    
    .stat-label {
        font-size: 1rem;
    }
}

@media (max-width: 576px) {
    .achievements-section {
        padding: 3rem 0;
    }
    
    .section-title {
        font-size: 1.75rem;
    }
    
    .modern-stat-card {
        padding: 1.5rem 1rem;
    }
    
    .stat-icon {
        width: 60px;
        height: 60px;
        font-size: 1.5rem;
    }
    
    .icon-pulse {
        width: 60px;
        height: 60px;
    }
    
    .stat-number {
        font-size: 2rem;
    }
}
</style>