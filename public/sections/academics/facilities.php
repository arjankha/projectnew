<?php
/**
 * Campus Facilities Section
 * Showcase modern facilities with hover effects - DATABASE DRIVEN via website_content_sections
 */

$theme = getThemeColors();
$primary_color = $theme['primary_color'] ?? '#1b3062';

// Get section header content
$facilities_title = getAcademicsContent('academics_facilities_title', 'World-Class Facilities');
$facilities_description = getAcademicsContent('academics_facilities_description', 'Our campus is equipped with modern infrastructure to provide the best learning environment for future healthcare professionals.');

// Get facilities from website_content_sections using numbered pattern
$facilities = [];
for ($i = 1; $i <= 6; $i++) {
    $title = getAcademicsContent("academics_facility{$i}_title", '');
    if (!empty($title)) {
        $facilities[] = [
            'icon' => getAcademicsContent("academics_facility{$i}_icon", 'fas fa-building'),
            'title' => $title,
            'description' => getAcademicsContent("academics_facility{$i}_description", ''),
            'image' => getAcademicsContent("academics_facility{$i}_image", '')
        ];
    }
}
?>

<section class="acad-facilities" id="facilities">
    <div class="container">
        <div class="acad-section-header text-center" data-aos="fade-up">
            <div class="acad-section-badge">
                <i class="fas fa-building"></i> Campus & Infrastructure
            </div>
            <h2>World-Class <span style="color: <?php echo htmlspecialchars($primary_color); ?>">Facilities</span></h2>
            <p>Our campus is equipped with modern infrastructure to provide the best learning environment for future healthcare professionals.</p>
        </div>
        
        <div class="acad-facilities-grid">
            <?php foreach ($facilities as $index => $facility): ?>
            <div class="acad-facility-card" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                <div class="acad-facility-image">
                    <?php if (!empty($facility['image'])): ?>
                    <img src="<?php echo htmlspecialchars($facility['image']); ?>" alt="<?php echo htmlspecialchars($facility['title']); ?>">
                    <?php else: ?>
                    <div class="acad-facility-icon-bg">
                        <i class="<?php echo htmlspecialchars($facility['icon']); ?>"></i>
                    </div>
                    <?php endif; ?>
                    <div class="acad-facility-overlay">
                        <div class="acad-facility-icon">
                            <i class="<?php echo htmlspecialchars($facility['icon']); ?>"></i>
                        </div>
                    </div>
                </div>
                <div class="acad-facility-content">
                    <h3><?php echo htmlspecialchars($facility['title']); ?></h3>
                    <p><?php echo htmlspecialchars($facility['description']); ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="acad-facilities-cta text-center" data-aos="fade-up">
            <a href="#" class="acad-btn acad-btn-primary">
                <i class="fas fa-images"></i> View Campus Gallery
            </a>
        </div>
    </div>
</section>

<style>
/* Facilities Section Styles */
.acad-facilities {
    padding: 100px 0;
    background: #ffffff;
}

.acad-facilities-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 28px;
    margin-bottom: 50px;
}

.acad-facility-card {
    background: #fff;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
    transition: all 0.4s ease;
    border: 1px solid rgba(0, 0, 0, 0.04);
}

.acad-facility-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.12);
    border-color: transparent;
}

.acad-facility-image {
    position: relative;
    height: 190px;
    overflow: hidden;
}

.acad-facility-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s ease;
}

.acad-facility-icon-bg {
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, <?php echo htmlspecialchars($primary_color); ?> 0%, #004080 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: rgba(255,255,255,0.3);
    font-size: 3.5rem;
}

.acad-facility-card:hover .acad-facility-image img {
    transform: scale(1.08);
}

.acad-facility-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(135deg, rgba(0, 86, 163, 0.85) 0%, rgba(0, 168, 157, 0.7) 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.4s ease;
}

.acad-facility-card:hover .acad-facility-overlay {
    opacity: 1;
}

.acad-facility-icon {
    width: 70px;
    height: 70px;
    background: rgba(255, 255, 255, 0.2);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.75rem;
    transform: scale(0.5);
    transition: transform 0.4s ease;
}

.acad-facility-card:hover .acad-facility-icon {
    transform: scale(1);
}

.acad-facility-content {
    padding: 24px;
}

.acad-facility-content h3 {
    font-size: 1.15rem;
    font-weight: 600;
    color: var(--acad-dark, #2D3748);
    margin-bottom: 10px;
}

.acad-facility-content p {
    color: var(--acad-gray, #718096);
    font-size: 0.9rem;
    line-height: 1.65;
    margin: 0;
}

.acad-facilities-cta {
    display: flex;
    justify-content: center;
    gap: 16px;
    flex-wrap: wrap;
}

@media (max-width: 991px) {
    .acad-facilities-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 24px;
    }
}

@media (max-width: 576px) {
    .acad-facilities {
        padding: 35px 0;
    }
    
    .acad-facilities-grid {
        grid-template-columns: 1fr;
        gap: 20px;
    }
}
</style>
