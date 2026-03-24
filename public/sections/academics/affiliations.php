<?php
/**
 * Affiliations & Accreditations Section - DATABASE DRIVEN via website_content_sections
 * Display partner universities, regulatory bodies, and accreditations
 */

$theme = getThemeColors();
$primary_color = $theme['primary_color'] ?? '#1b3062';
$college = getCollegeSettings();

// Get section header content
$affiliations_title = getAcademicsContent('academics_affiliations_title', 'Affiliations & Accreditations');
$affiliations_description = getAcademicsContent('academics_affiliations_description', 'Recognized by leading regulatory bodies and affiliated with prestigious institutions worldwide.');

// Get affiliations from website_content_sections using numbered pattern
$accreditations = [];
for ($i = 1; $i <= 6; $i++) {
    $name = getAcademicsContent("academics_affiliation{$i}_name", '');
    if (!empty($name)) {
        $accreditations[] = [
            'name' => $name,
            'short' => getAcademicsContent("academics_affiliation{$i}_short", ''),
            'icon' => getAcademicsContent("academics_affiliation{$i}_icon", 'fas fa-certificate'),
            'logo' => getAcademicsContent("academics_affiliation{$i}_logo", '')
        ];
    }
}

// Empty partners array - add partner fields if needed
$partners = [];
?>

<section class="acad-affiliations" id="affiliations">
    <div class="container">
        <div class="acad-section-header text-center" data-aos="fade-up">
            <div class="acad-section-badge">
                <i class="fas fa-handshake"></i> Recognition & Partnerships
            </div>
            <h2>Affiliations & <span style="color: <?php echo htmlspecialchars($primary_color); ?>">Accreditations</span></h2>
            <p>Recognized by leading regulatory bodies and affiliated with prestigious institutions worldwide.</p>
        </div>
        
        <!-- Main Accreditations -->
        <div class="acad-accreditations-grid" data-aos="fade-up">
            <?php foreach ($accreditations as $acc): ?>
            <div class="acad-accreditation-card">
                <div class="acad-accreditation-logo">
                    <?php if (!empty($acc['logo'])): ?>
                    <img src="<?php echo htmlspecialchars($acc['logo']); ?>" alt="<?php echo htmlspecialchars($acc['name']); ?>">
                    <?php else: ?>
                    <i class="<?php echo htmlspecialchars($acc['icon'] ?? 'fas fa-certificate'); ?>" style="font-size: 2.5rem; color: <?php echo htmlspecialchars($primary_color); ?>;"></i>
                    <?php endif; ?>
                </div>
                <div class="acad-accreditation-info">
                    <span class="acad-accreditation-type"><?php echo ucfirst($acc['type']); ?></span>
                    <h4><?php echo htmlspecialchars($acc['name']); ?></h4>
                </div>
                <div class="acad-accreditation-badge">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Partner Logos Marquee -->
        <div class="acad-partners-section" data-aos="fade-up">
            <h4>Our Partners & Collaborations</h4>
            <div class="acad-partners-marquee">
                <div class="acad-partners-track">
                    <?php foreach ($partners as $partner): ?>
                    <div class="acad-partner-logo">
                        <?php if (!empty($partner['logo'])): ?>
                        <img src="<?php echo htmlspecialchars($partner['logo']); ?>" alt="<?php echo htmlspecialchars($partner['name']); ?>">
                        <?php else: ?>
                        <div class="acad-partner-icon-placeholder">
                            <i class="<?php echo htmlspecialchars($partner['icon'] ?? 'fas fa-building'); ?>"></i>
                            <span><?php echo htmlspecialchars($partner['name']); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                    <!-- Duplicate for seamless loop -->
                    <?php foreach ($partners as $partner): ?>
                    <div class="acad-partner-logo">
                        <?php if (!empty($partner['logo'])): ?>
                        <img src="<?php echo htmlspecialchars($partner['logo']); ?>" alt="<?php echo htmlspecialchars($partner['name']); ?>">
                        <?php else: ?>
                        <div class="acad-partner-icon-placeholder">
                            <i class="<?php echo htmlspecialchars($partner['icon'] ?? 'fas fa-building'); ?>"></i>
                            <span><?php echo htmlspecialchars($partner['name']); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
/* Affiliations Section Styles */
.acad-affiliations {
    padding: 100px 0;
    background: linear-gradient(180deg, #ffffff 0%, #f8f9fa 50%, #ffffff 100%);
}

.acad-accreditations-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 24px;
    margin-bottom: 60px;
}

.acad-accreditation-card {
    background: white;
    border-radius: 14px;
    padding: 28px 22px;
    text-align: center;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
    position: relative;
    transition: all 0.4s ease;
    border: 1px solid rgba(0, 0, 0, 0.04);
}

.acad-accreditation-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 20px 45px rgba(0, 0, 0, 0.1);
    border-color: <?php echo htmlspecialchars($primary_color); ?>;
}

.acad-accreditation-logo {
    width: 70px;
    height: 70px;
    margin: 0 auto 18px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.acad-accreditation-logo img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
    filter: grayscale(20%);
    transition: filter 0.3s ease;
}

.acad-accreditation-card:hover .acad-accreditation-logo img {
    filter: grayscale(0%);
}

.acad-accreditation-type {
    display: inline-block;
    font-size: 0.65rem;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    color: <?php echo htmlspecialchars($primary_color); ?>;
    background: rgba(0, 86, 163, 0.08);
    padding: 4px 12px;
    border-radius: 20px;
    margin-bottom: 10px;
    font-weight: 600;
}

.acad-accreditation-info h4 {
    font-size: 0.95rem;
    font-weight: 600;
    color: var(--acad-dark, #2D3748);
    margin: 0;
    line-height: 1.4;
}

.acad-accreditation-badge {
    position: absolute;
    top: 14px;
    right: 14px;
    width: 26px;
    height: 26px;
    background: linear-gradient(135deg, #4ade80, #22c55e);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 0.7rem;
}

/* Partners Marquee */
.acad-partners-section {
    text-align: center;
}

.acad-partners-section h4 {
    font-size: 0.85rem;
    color: var(--acad-gray, #718096);
    font-weight: 500;
    margin-bottom: 28px;
    text-transform: uppercase;
    letter-spacing: 2px;
}

.acad-partners-marquee {
    overflow: hidden;
    position: relative;
    padding: 20px 0;
}

.acad-partners-marquee::before,
.acad-partners-marquee::after {
    content: '';
    position: absolute;
    top: 0;
    bottom: 0;
    width: 100px;
    z-index: 2;
    pointer-events: none;
}

.acad-partners-marquee::before {
    left: 0;
    background: linear-gradient(90deg, #f8f9fa 0%, transparent 100%);
}

.acad-partners-marquee::after {
    right: 0;
    background: linear-gradient(-90deg, #f8f9fa 0%, transparent 100%);
}

.acad-partners-track {
    display: flex;
    animation: marquee 30s linear infinite;
    gap: 50px;
}

@keyframes marquee {
    0% { transform: translateX(0); }
    100% { transform: translateX(-50%); }
}

.acad-partners-track:hover {
    animation-play-state: paused;
}

.acad-partner-logo {
    width: 120px;
    height: 60px;
    background: white;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 15px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
    flex-shrink: 0;
    transition: all 0.3s ease;
}

.acad-partner-logo:hover {
    transform: scale(1.1);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
}

.acad-partner-logo img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
    filter: grayscale(100%);
    opacity: 0.7;
    transition: all 0.3s ease;
}

.acad-partner-logo:hover img {
    filter: grayscale(0%);
    opacity: 1;
}

.acad-partner-icon-placeholder {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
    color: #718096;
    transition: all 0.3s ease;
}

.acad-partner-icon-placeholder i {
    font-size: 1.4rem;
}

.acad-partner-icon-placeholder span {
    font-size: 0.6rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    text-align: center;
    line-height: 1.2;
}

.acad-partner-logo:hover .acad-partner-icon-placeholder {
    color: <?php echo htmlspecialchars($primary_color); ?>;
}

.acad-testimonial-avatar-placeholder {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, <?php echo htmlspecialchars($primary_color); ?>, #004080);
    color: white;
    font-size: 1.5rem;
    border-radius: 50%;
}

@media (max-width: 991px) {
    .acad-accreditations-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 576px) {
    .acad-accreditations-grid {
        grid-template-columns: 1fr;
    }
    
    .acad-partner-logo {
        width: 100px;
    }
}
</style>
