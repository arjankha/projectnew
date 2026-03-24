<?php
// How It Works Section - Hospital Pathway Map (Database Driven)
require_once dirname(__DIR__) . '/includes/initial.php';

// Get theme colors from system
$theme_colors = getThemeColors();
$primary_color = $theme_colors['primary_color'] ?? '#23458b';
$secondary_color = $theme_colors['secondary_color'] ?? '#ca2027';
$accent_color = $theme_colors['accent_color'] ?? '#1d9315';

// Ensure theme colors are properly loaded
if (!$theme_colors || empty($primary_color)) {
    error_log("Warning: Theme colors not properly loaded in how_it_works.php");
}

// Helper function to get content safely
function getWorksContent($key, $default = '') {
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

// Get steps dynamically from database - support any number of steps
$steps = [];
if (isset($section['content'])) {
    foreach ($section['content'] as $content_item) {
        $key = $content_item['identifier'];
        if (preg_match('/how_it_works_step(\d+)_title/', $key, $matches)) {
            $step_num = $matches[1];
            if (!isset($steps[$step_num])) $steps[$step_num] = [];
            $steps[$step_num]['title'] = $content_item['content'];
        } elseif (preg_match('/how_it_works_step(\d+)_description/', $key, $matches)) {
            $step_num = $matches[1];
            if (!isset($steps[$step_num])) $steps[$step_num] = [];
            $steps[$step_num]['description'] = $content_item['content'];
        } elseif (preg_match('/how_it_works_step(\d+)_icon/', $key, $matches)) {
            $step_num = $matches[1];
            if (!isset($steps[$step_num])) $steps[$step_num] = [];
            $steps[$step_num]['icon'] = $content_item['content'];
        }
    }
}

// Sort steps by number and filter out empty ones
ksort($steps);
$steps = array_filter($steps, function($step) {
    return !empty($step['title']);
});

// If no database steps, use default medical steps
if (empty($steps)) {
    $steps = [
        1 => ['title' => 'Book Appointment', 'description' => 'Book your appointment online or by phone', 'icon' => 'fas fa-book'],
        2 => ['title' => 'Visit Hospital', 'description' => 'Arrive at the hospital on your scheduled date and time', 'icon' => 'fas fa-hospital'],
        3 => ['title' => 'Consultation & Diagnosis', 'description' => 'Meet our specialists for consultation and necessary investigations', 'icon' => 'fas fa-user-md'],
        4 => ['title' => 'Treatment & Care', 'description' => 'Receive quality treatment with proper follow-up care', 'icon' => 'fas fa-heartbeat']
    ];
}
?>

<style>
/* Split Screen Layout with Featured Image - Hospital Design */
.split-screen-layout {
    min-height: 100vh;
    background: white;
}

.split-container {
    display: grid;
    grid-template-columns: 1fr 1fr;
    min-height: 100vh;
}

.split-left {
    background: linear-gradient(135deg, <?php echo $primary_color; ?>15, <?php echo $accent_color; ?>10);
    padding: 80px 40px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.split-right {
    background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
    padding: 80px 40px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    position: relative;
    overflow: hidden;
}

.split-right::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-image: 
        radial-gradient(circle at 20% 30%, <?php echo $primary_color; ?>08 0%, transparent 50%),
        radial-gradient(circle at 80% 70%, <?php echo $accent_color; ?>06 0%, transparent 50%),
        radial-gradient(circle at 60% 20%, <?php echo $secondary_color; ?>04 0%, transparent 50%);
    z-index: 1;
}

.split-right::after {
    content: '';
    position: absolute;
    top: -10%;
    right: -15%;
    width: 250px;
    height: 250px;
    background: linear-gradient(135deg, <?php echo $primary_color; ?>12, <?php echo $accent_color; ?>08);
    border-radius: 50%;
    z-index: 1;
    animation: float 6s ease-in-out infinite;
}

@keyframes float {
    0%, 100% { transform: translateY(0px) rotate(0deg); }
    50% { transform: translateY(-20px) rotate(180deg); }
}

.split-header h2 {
    color: <?php echo $primary_color; ?>;
    font-size: 3rem;
    font-weight: 700;
    margin-bottom: 30px;
    line-height: 1.2;
}

.split-description {
    font-size: 1.3rem;
    color: #666;
    margin-bottom: 40px;
    line-height: 1.7;
}

.featured-image {
    width: 100%;
    height: 300px;
    object-fit: cover;
    border-radius: 20px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.15);
    margin-bottom: 30px;
    border: 3px solid <?php echo $primary_color; ?>20;
    transition: all 0.3s ease;
}

.featured-image:hover {
    transform: translateY(-5px);
    box-shadow: 0 30px 60px rgba(0,0,0,0.2);
    border-color: <?php echo $accent_color; ?>50;
}

.cta-button {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    background: linear-gradient(135deg, <?php echo $primary_color; ?>, <?php echo $accent_color; ?>);
    color: white;
    padding: 18px 35px;
    border-radius: 50px;
    text-decoration: none;
    font-weight: 600;
    font-size: 1.1rem;
    transition: all 0.3s ease;
    margin-top: 20px;
    align-self: flex-start;
    box-shadow: 0 8px 20px rgba(35, 69, 139, 0.3);
}

.cta-button:hover {
    transform: translateY(-3px);
    box-shadow: 0 15px 35px rgba(0,0,0,0.25);
    color: white;
    text-decoration: none;
    background: linear-gradient(135deg, <?php echo $accent_color; ?>, <?php echo $secondary_color; ?>);
}

.steps-timeline {
    position: relative;
    z-index: 2;
}

.timeline-line {
    position: absolute;
    left: 30px;
    top: 0;
    bottom: 0;
    width: 4px;
    background: linear-gradient(to bottom, <?php echo $primary_color; ?>60, <?php echo $accent_color; ?>30);
    border-radius: 2px;
}

.timeline-step {
    display: flex;
    align-items: flex-start;
    margin-bottom: 50px;
    position: relative;
    z-index: 2;
}

.step-icon-wrapper {
    width: 60px;
    height: 60px;
    background: white;
    border: 4px solid <?php echo $primary_color; ?>;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 25px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
    position: relative;
}

.timeline-step:hover .step-icon-wrapper {
    border-color: <?php echo $accent_color; ?>;
    background: <?php echo $accent_color; ?>10;
    transform: scale(1.1);
}

.step-number {
    position: absolute;
    top: -15px;
    right: -15px;
    background: <?php echo $secondary_color; ?>;
    color: white;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 0.9rem;
    border: 3px solid white;
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
}

.step-icon {
    color: <?php echo $primary_color; ?>;
    font-size: 1.5rem;
    transition: all 0.3s ease;
}

.timeline-step:hover .step-icon {
    color: <?php echo $accent_color; ?>;
    transform: scale(1.1);
}

.step-content {
    flex: 1;
    padding-top: 5px;
}

.step-content h4 {
    color: <?php echo $primary_color; ?>;
    font-size: 1.3rem;
    font-weight: 600;
    margin-bottom: 10px;
    transition: all 0.3s ease;
}

.timeline-step:hover .step-content h4 {
    color: <?php echo $accent_color; ?>;
    transform: translateX(5px);
}

.step-content p {
    color: #666;
    margin: 0;
    line-height: 1.6;
    font-size: 1rem;
}

/* Responsive Design */
@media (max-width: 992px) {
    .split-container {
        grid-template-columns: 1fr;
    }
    
    .split-left, .split-right {
        padding: 60px 30px;
        min-height: auto;
    }
    
    .split-left {
        order: 1;
    }
    
    .split-right {
        order: 2;
    }
}

@media (max-width: 768px) {
    .split-header h2 {
        font-size: 2.5rem;
    }
    
    .split-description {
        font-size: 1.2rem;
    }
    
    .split-left, .split-right {
        padding: 40px 20px;
    }
    
    .featured-image {
        height: 250px;
    }
    
    .timeline-step {
        margin-bottom: 40px;
    }
    
    .step-icon-wrapper {
        width: 50px;
        height: 50px;
        margin-right: 20px;
    }
    
    .step-icon {
        font-size: 1.3rem;
    }
    
    .step-number {
        width: 25px;
        height: 25px;
        font-size: 0.8rem;
        top: -12px;
        right: -12px;
    }
}

@media (max-width: 576px) {
    .split-header h2 {
        font-size: 2rem;
    }
    
    .cta-button {
        padding: 15px 25px;
        font-size: 1rem;
    }
    
    .step-content h4 {
        font-size: 1.2rem;
    }
    
    .step-content p {
        font-size: 0.95rem;
    }
}
</style>

<section class="split-screen-layout">
    <div class="split-container">
        <div class="split-left" data-aos="fade-right">
            <div class="split-header">
                <h2><?php echo htmlspecialchars(getWorksContent('how_it_works_title', 'How It Works')); ?></h2>
                <p class="split-description"><?php echo htmlspecialchars(getWorksContent('how_it_works_description', 'A simple and seamless process designed for your convenience.')); ?></p>
            </div>
            
            <?php 
            $section_image = getWorksContent('how_it_works_image');
            if (!empty($section_image)): 
            ?>
            <img src="<?php echo htmlspecialchars($section_image); ?>" alt="How It Works" class="featured-image" data-aos="zoom-in" data-aos-delay="200">
            <?php endif; ?>
            
            <?php 
            $section_link = getWorksContent('how_it_works_link');
            if (!empty($section_link)): 
            ?>
            <a href="<?php echo htmlspecialchars($section_link); ?>" class="cta-button" data-aos="fade-up" data-aos-delay="300">
                <i class="fas fa-arrow-right"></i>
                Learn More Details
            </a>
            <?php endif; ?>
        </div>
        
        <div class="split-right" data-aos="fade-left">
            <?php if (!empty($steps)): ?>
            <div class="steps-timeline">
                <div class="timeline-line"></div>
                <?php 
                $step_counter = 1;
                foreach ($steps as $step_num => $step):
                    if (!empty($step['title'])):
                ?>
                <div class="timeline-step" data-aos="fade-left" data-aos-delay="<?php echo $step_counter * 200 + 200; ?>">
                    <div class="step-icon-wrapper">
                        <div class="step-number"><?php echo $step_counter; ?></div>
                        <?php if (!empty($step['icon'])): ?>
                        <i class="<?php echo htmlspecialchars($step['icon']); ?> step-icon"></i>
                        <?php else: ?>
                        <i class="fas fa-medical-kit step-icon"></i>
                        <?php endif; ?>
                    </div>
                    <div class="step-content">
                        <h4><?php echo htmlspecialchars($step['title']); ?></h4>
                        <?php if (!empty($step['description'])): ?>
                        <p><?php echo htmlspecialchars($step['description']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php 
                    $step_counter++;
                    endif;
                endforeach; 
                ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>