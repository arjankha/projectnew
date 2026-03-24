<?php
/**
 * Welcome/About Section
 * Introduction to the medical college with key highlights
 */

$college = getCollegeSettings();
$college_name = $college['name'];
$college_established = $college['established_year'] ?: '2010';
$college_about = $college['about'] ?: 'A premier institution dedicated to producing competent healthcare professionals through excellence in medical education, research, and patient care.';
$college_affiliation = $college['affiliation'] ?: 'Affiliated University';

// Get dynamic data
$bed_count = getSystemSetting('total_beds', null, '');
$bed_display = $bed_count ? $bed_count . '+ Bed Hospital' : 'Teaching Hospital';

// Get theme colors
$theme = getThemeColors();
$primary_color = $theme['primary_color'] ?? '#1b3062';

// Calculate years of excellence
$years_of_excellence = date('Y') - intval($college_established);
?>

<section class="acad-welcome" id="about">
    <div class="container">
        <div class="acad-welcome-grid">
            <!-- Left: Image Collage -->
            <div class="acad-welcome-images" data-aos="fade-right">
                <?php 
                    $welcome_image_main = getAcademicsContent('academics_welcome_image_main', '');
                    $welcome_image_secondary = getAcademicsContent('academics_welcome_image_secondary', '');
                    $welcome_image_tertiary = getAcademicsContent('academics_welcome_image_tertiary', '');
                ?>
                <div class="acad-welcome-img-main">
                    <?php if (!empty($welcome_image_main)): ?>
                    <img src="<?php echo htmlspecialchars($welcome_image_main); ?>" alt="<?php echo htmlspecialchars($college_name); ?>">
                    <?php else: ?>
                    <div class="acad-welcome-img-placeholder"><i class="fas fa-university"></i><span><?php echo htmlspecialchars($college_name); ?></span></div>
                    <?php endif; ?>
                    <div class="acad-welcome-badge">
                        <span class="acad-welcome-years"><?php echo $years_of_excellence; ?>+</span>
                        <span class="acad-welcome-years-text">Years of Excellence</span>
                    </div>
                </div>
                <?php if (!empty($welcome_image_secondary)): ?>
                <div class="acad-welcome-img-secondary">
                    <img src="<?php echo htmlspecialchars($welcome_image_secondary); ?>" alt="Campus">
                </div>
                <?php endif; ?>
                <?php if (!empty($welcome_image_tertiary)): ?>
                <div class="acad-welcome-img-tertiary">
                    <img src="<?php echo htmlspecialchars($welcome_image_tertiary); ?>" alt="Graduation">
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Right: Content -->
            <div class="acad-welcome-content" data-aos="fade-left">
                <div class="acad-section-badge">
                    <i class="fas fa-university"></i> About Our Institution
                </div>
                <h2>Welcome to <span style="color: <?php echo htmlspecialchars($primary_color); ?>"><?php echo htmlspecialchars($college_name); ?></span></h2>
                <p class="acad-welcome-lead"><?php echo htmlspecialchars($college_about); ?></p>
                
                <div class="acad-welcome-highlights">
                    <div class="acad-welcome-highlight-item">
                        <div class="acad-welcome-highlight-icon">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="acad-welcome-highlight-text">
                            <strong>Established</strong>
                            <span><?php echo htmlspecialchars($college_established); ?></span>
                        </div>
                    </div>
                    <div class="acad-welcome-highlight-item">
                        <div class="acad-welcome-highlight-icon">
                            <i class="fas fa-building-columns"></i>
                        </div>
                        <div class="acad-welcome-highlight-text">
                            <strong>Affiliated To</strong>
                            <span><?php echo htmlspecialchars($college_affiliation); ?></span>
                        </div>
                    </div>
                    <div class="acad-welcome-highlight-item">
                        <div class="acad-welcome-highlight-icon">
                            <i class="fas fa-award"></i>
                        </div>
                        <div class="acad-welcome-highlight-text">
                            <strong>Recognition</strong>
                            <span>NMC Approved</span>
                        </div>
                    </div>
                    <div class="acad-welcome-highlight-item">
                        <div class="acad-welcome-highlight-icon">
                            <i class="fas fa-hospital"></i>
                        </div>
                        <div class="acad-welcome-highlight-text">
                            <strong>Teaching Hospital</strong>
                            <span>Own <?php echo htmlspecialchars($bed_display); ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="acad-welcome-actions">
                    <a href="<?php echo asset('pages/about.php'); ?>" class="acad-btn acad-btn-primary">
                        <i class="fas fa-info-circle"></i> Learn More About Us
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
/* Welcome Section Styles */
.acad-welcome {
    padding: 100px 0;
    background: linear-gradient(180deg, #f8f9fa 0%, #ffffff 50%, #f8f9fa 100%);
    overflow: hidden;
}

.acad-welcome-grid {
    display: grid;
    grid-template-columns: 1fr 1.1fr;
    gap: 70px;
    align-items: center;
}

.acad-welcome-images {
    position: relative;
    height: 480px;
}

.acad-welcome-img-main {
    position: relative;
    width: 85%;
    height: 380px;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 25px 50px rgba(0, 0, 0, 0.12);
}

.acad-welcome-img-main img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s ease;
}

.acad-welcome-img-main:hover img {
    transform: scale(1.05);
}

.acad-welcome-img-placeholder {
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, <?php echo htmlspecialchars($primary_color); ?> 0%, #004080 100%);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: rgba(255,255,255,0.4);
    gap: 15px;
    padding: 20px;
    text-align: center;
}

.acad-welcome-img-placeholder i {
    font-size: 4rem;
}

.acad-welcome-img-placeholder span {
    font-size: 1.1rem;
    font-weight: 600;
    color: rgba(255,255,255,0.6);
    max-width: 80%;
}

.acad-welcome-badge {
    position: absolute;
    bottom: 25px;
    right: -25px;
    background: linear-gradient(135deg, <?php echo htmlspecialchars($primary_color); ?>, #004080);
    color: white;
    padding: 22px 32px;
    border-radius: 14px;
    text-align: center;
    box-shadow: 0 15px 40px rgba(0, 86, 163, 0.35);
}

.acad-welcome-years {
    display: block;
    font-size: 2.5rem;
    font-weight: 700;
    line-height: 1;
}

.acad-welcome-years-text {
    font-size: 0.8rem;
    opacity: 0.9;
    letter-spacing: 0.5px;
    text-transform: uppercase;
    margin-top: 4px;
    display: block;
}

.acad-welcome-img-secondary {
    position: absolute;
    bottom: 30px;
    left: 0;
    width: 170px;
    height: 170px;
    border-radius: 14px;
    overflow: hidden;
    border: 4px solid white;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
}

.acad-welcome-img-secondary img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.acad-welcome-img-tertiary {
    position: absolute;
    top: 0;
    right: 0;
    width: 150px;
    height: 150px;
    border-radius: 15px;
    overflow: hidden;
    border: 5px solid white;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
}

.acad-welcome-img-tertiary img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.acad-section-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(27, 48, 98, 0.1);
    color: <?php echo htmlspecialchars($primary_color); ?>;
    padding: 8px 16px;
    border-radius: 30px;
    font-size: 0.9rem;
    font-weight: 600;
    margin-bottom: 20px;
}

.acad-welcome-content h2 {
    font-size: 2.5rem;
    font-weight: 700;
    color: #1a1a2e;
    margin-bottom: 20px;
    line-height: 1.3;
}

.acad-welcome-lead {
    font-size: 1.1rem;
    color: #555;
    line-height: 1.8;
    margin-bottom: 30px;
}

.acad-welcome-highlights {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    margin-bottom: 30px;
}

.acad-welcome-highlight-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.acad-welcome-highlight-item:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
}

.acad-welcome-highlight-icon {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, <?php echo htmlspecialchars($primary_color); ?> 0%, <?php echo adjustBrightness($primary_color, 30); ?> 100%);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.2rem;
    flex-shrink: 0;
}

.acad-welcome-highlight-text strong {
    display: block;
    font-size: 0.85rem;
    color: #888;
    font-weight: 500;
}

.acad-welcome-highlight-text span {
    font-size: 1rem;
    color: #333;
    font-weight: 600;
}

.acad-welcome-actions {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
}

.acad-btn-outline-dark {
    background: transparent;
    border: 2px solid #333;
    color: #333;
}

.acad-btn-outline-dark:hover {
    background: #333;
    color: white;
}

@media (max-width: 991px) {
    .acad-welcome-grid {
        grid-template-columns: 1fr;
        gap: 40px;
    }
    
    .acad-welcome-images {
        height: 400px;
        order: -1;
    }
    
    .acad-welcome-badge {
        right: 10px;
    }
    
    .acad-welcome-content h2 {
        font-size: 2rem;
    }
}

@media (max-width: 576px) {
    .acad-welcome-highlights {
        grid-template-columns: 1fr;
    }
    
    .acad-welcome-images {
        height: 300px;
    }
    
    .acad-welcome-img-secondary,
    .acad-welcome-img-tertiary {
        display: none;
    }
    
    .acad-welcome-img-main {
        width: 100%;
    }
}
</style>
