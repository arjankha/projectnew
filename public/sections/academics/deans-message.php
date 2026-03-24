<?php
/**
 * Dean/Principal's Message Section
 * Builds credibility and trust with a personal message from the head of institution
 */

$theme = getThemeColors();
$primary_color = $theme['primary_color'] ?? '#1b3062';

// Get Dean's message content from CMS or defaults
$dean_name = getAcademicsContent('academics_dean_name', 'Prof. Dr. Principal');
$dean_designation = getAcademicsContent('academics_dean_designation', 'Principal & Dean');
$dean_qualifications = getAcademicsContent('academics_dean_qualifications', 'MBBS, MD, FRCS');
$dean_image = getAcademicsContent('academics_dean_image', '');
$dean_message = getAcademicsContent('academics_dean_message', '');

$college = getCollegeSettings();

// Default message if not set in CMS
if (empty($dean_message)) {
    $dean_message = "Welcome to " . htmlspecialchars($college['name']) . ". Our institution stands as a beacon of excellence in medical education, dedicated to nurturing the next generation of healthcare professionals.\n\nWith a strong foundation in evidence-based learning, state-of-the-art facilities, and a commitment to holistic development, we provide our students with an environment that fosters academic excellence, clinical competence, and compassionate patient care.\n\nOur experienced faculty, modern infrastructure, and integrated teaching hospital create a unique ecosystem where theoretical knowledge seamlessly translates into practical skills. I invite you to be part of this transformative journey in healthcare education.";
}

$message_paragraphs = explode("\n", trim($dean_message));
?>

<section class="acad-dean-section" id="deans-message">
    <div class="container">
        <div class="acad-section-title" data-aos="fade-up">
            <h2>Message from the Principal</h2>
            <p>A word of welcome from our institutional leader</p>
        </div>
        
        <div class="acad-dean-wrapper" data-aos="fade-up" data-aos-delay="100">
            <div class="acad-dean-image-col">
                <div class="acad-dean-image-frame">
                    <?php if (!empty($dean_image)): ?>
                    <img src="<?php echo htmlspecialchars($dean_image); ?>" alt="<?php echo htmlspecialchars($dean_name); ?>" loading="lazy">
                    <?php else: ?>
                    <div class="acad-dean-avatar-placeholder"><i class="fas fa-user-tie"></i></div>
                    <?php endif; ?>
                    <div class="acad-dean-pattern"></div>
                </div>
                <div class="acad-dean-info">
                    <h4><?php echo htmlspecialchars($dean_name); ?></h4>
                    <p class="acad-dean-designation"><?php echo htmlspecialchars($dean_designation); ?></p>
                    <p class="acad-dean-quals"><?php echo htmlspecialchars($dean_qualifications); ?></p>
                </div>
            </div>
            
            <div class="acad-dean-content-col">
                <div class="acad-dean-quote-icon">
                    <i class="fas fa-quote-left"></i>
                </div>
                <div class="acad-dean-message">
                    <?php foreach ($message_paragraphs as $para): ?>
                        <?php if (!empty(trim($para))): ?>
                        <p><?php echo htmlspecialchars(trim($para)); ?></p>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <div class="acad-dean-signature">
                    <div class="acad-dean-sign-line"></div>
                    <span><?php echo htmlspecialchars($dean_name); ?></span>
                    <small><?php echo htmlspecialchars($dean_designation); ?>, <?php echo htmlspecialchars($college['name']); ?></small>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
.acad-dean-section {
    padding: 80px 0;
    background: #f8fafc;
}

.acad-dean-wrapper {
    display: grid;
    grid-template-columns: 300px 1fr;
    gap: 50px;
    align-items: start;
    max-width: 1000px;
    margin: 0 auto;
    background: white;
    border-radius: 20px;
    padding: 50px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.06);
    border: 1px solid rgba(0,0,0,0.05);
}

.acad-dean-image-col {
    text-align: center;
}

.acad-dean-image-frame {
    position: relative;
    display: inline-block;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}

.acad-dean-image-frame img {
    width: 260px;
    height: 320px;
    object-fit: cover;
    display: block;
}

.acad-dean-avatar-placeholder {
    width: 260px;
    height: 320px;
    background: linear-gradient(135deg, <?php echo htmlspecialchars($primary_color); ?> 0%, #004080 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: rgba(255,255,255,0.3);
    font-size: 5rem;
}

.acad-dean-pattern {
    position: absolute;
    bottom: -10px;
    right: -10px;
    width: 80px;
    height: 80px;
    background: <?php echo htmlspecialchars($primary_color); ?>;
    opacity: 0.1;
    border-radius: 12px;
    z-index: -1;
}

.acad-dean-info {
    margin-top: 20px;
}

.acad-dean-info h4 {
    font-size: 1.2rem;
    font-weight: 700;
    color: <?php echo htmlspecialchars($primary_color); ?>;
    margin-bottom: 4px;
}

.acad-dean-designation {
    font-size: 0.95rem;
    color: #555;
    font-weight: 600;
    margin-bottom: 2px;
}

.acad-dean-quals {
    font-size: 0.85rem;
    color: #888;
}

.acad-dean-content-col {
    position: relative;
}

.acad-dean-quote-icon {
    font-size: 3rem;
    color: <?php echo htmlspecialchars($primary_color); ?>;
    opacity: 0.15;
    margin-bottom: 10px;
    line-height: 1;
}

.acad-dean-message p {
    font-size: 1.05rem;
    line-height: 1.85;
    color: #444;
    margin-bottom: 15px;
}

.acad-dean-message p:first-child {
    font-size: 1.1rem;
    font-weight: 500;
    color: #333;
}

.acad-dean-signature {
    margin-top: 25px;
    padding-top: 20px;
    border-top: 1px solid #eee;
}

.acad-dean-sign-line {
    width: 80px;
    height: 3px;
    background: <?php echo htmlspecialchars($primary_color); ?>;
    margin-bottom: 10px;
    border-radius: 2px;
}

.acad-dean-signature span {
    display: block;
    font-weight: 700;
    font-size: 1.1rem;
    color: #333;
}

.acad-dean-signature small {
    display: block;
    color: #777;
    font-size: 0.85rem;
    margin-top: 2px;
}

@media (max-width: 991px) {
    .acad-dean-wrapper {
        grid-template-columns: 1fr;
        padding: 35px;
        gap: 30px;
    }
    .acad-dean-image-col {
        display: flex;
        align-items: center;
        gap: 25px;
        text-align: left;
    }
    .acad-dean-image-frame img,
    .acad-dean-avatar-placeholder {
        width: 180px;
        height: 220px;
    }
}

@media (max-width: 768px) {
    .acad-dean-section {
        padding: 45px 0;
    }
    .acad-dean-wrapper {
        padding: 25px;
    }
    .acad-dean-image-col {
        flex-direction: column;
        text-align: center;
    }
    .acad-dean-image-frame img,
    .acad-dean-avatar-placeholder {
        width: 200px;
        height: 250px;
    }
    .acad-dean-message p {
        font-size: 0.95rem;
    }
    .acad-dean-quote-icon {
        font-size: 2rem;
    }
}

@media (max-width: 576px) {
    .acad-dean-wrapper {
        padding: 20px;
        gap: 20px;
    }
    .acad-dean-image-frame img,
    .acad-dean-avatar-placeholder {
        width: 160px;
        height: 200px;
    }
    .acad-dean-avatar-placeholder {
        font-size: 3.5rem;
    }
    .acad-dean-message p {
        font-size: 0.9rem;
        line-height: 1.7;
    }
    .acad-dean-message p:first-child {
        font-size: 0.95rem;
    }
    .acad-dean-info h4 {
        font-size: 1.05rem;
    }
    .acad-dean-signature span {
        font-size: 1rem;
    }
}
</style>
