<?php
// Complete Mission & Vision Section - Split Layout Design
$mission_content = [];

foreach ($section['content'] as $content_item) {
    $mission_content[$content_item['identifier']] = $content_item;
}

// Helper function to get mission/vision content safely
function getMissionContent($key, $default = '') {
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

// Get theme colors
$theme_colors = getThemeColors();
$primary_color = $theme_colors['primary_color'] ?? '#23458b';
$secondary_color = $theme_colors['secondary_color'] ?? '#ca2027';
$accent_color = $theme_colors['accent_color'] ?? '#1d9315';

// Get main section info
$title = getMissionContent('missionvission_title', 'Our Mission & Vision');
$subtitle = getMissionContent('missionvission_subtitle', 'Committed to Excellence in Healthcare');
$intro_text = getMissionContent('missionvission_intro_text');

// Combined Mission Card
$mission_title = getMissionContent('missionvission_mission_title', 'Our Mission');
$mission_icon = getMissionContent('missionvission_mission_icon', 'fas fa-heartbeat');

// Collect all mission content
$all_missions = [];
// Main mission
$main_mission_content = getMissionContent('missionvission_mission_content');
if ($main_mission_content) {
    $all_missions[] = $main_mission_content;
}

// Additional missions
for ($i = 2; $i <= 5; $i++) {
    $mission_title_add = getMissionContent("missionvission_mission{$i}_title");
    $mission_content_add = getMissionContent("missionvission_mission{$i}_content");
    
    if ($mission_title_add && $mission_title_add !== '...' && trim($mission_title_add) && 
        $mission_content_add && $mission_content_add !== '...' && trim($mission_content_add)) {
        $all_missions[] = "<strong>{$mission_title_add}:</strong> {$mission_content_add}";
    }
}

// Combined mission content
$mission_content = implode('<br><br>', $all_missions);

// Combined Vision Card  
$vision_title = getMissionContent('missionvission_vision_title', 'Our Vision');
$vision_icon = getMissionContent('missionvission_vision_icon', 'fas fa-eye');

// Collect all vision content
$all_visions = [];
// Main vision
$main_vision_content = getMissionContent('missionvission_vision_content');
if ($main_vision_content) {
    $all_visions[] = $main_vision_content;
}

// Additional visions
for ($i = 2; $i <= 5; $i++) {
    $vision_title_add = getMissionContent("missionvission_vision{$i}_title");
    $vision_content_add = getMissionContent("missionvission_vision{$i}_content");
    
    if ($vision_title_add && $vision_title_add !== '...' && trim($vision_title_add) && 
        $vision_content_add && $vision_content_add !== '...' && trim($vision_content_add)) {
        $all_visions[] = "<strong>{$vision_title_add}:</strong> {$vision_content_add}";
    }
}

// Combined vision content
$vision_content = implode('<br><br>', $all_visions);

// Core Values
$values_title = getMissionContent('missionvission_values_title', 'Our Core Values');
$values = [];
for ($i = 1; $i <= 6; $i++) {
    $value_title = getMissionContent("missionvission_value{$i}_title");
    $value_content = getMissionContent("missionvission_value{$i}_content");
    $value_icon = getMissionContent("missionvission_value{$i}_icon");
    
    if ($value_title && $value_icon) {
        $values[] = [
            'title' => $value_title,
            'content' => $value_content ?: $value_title,
            'icon' => $value_icon
        ];
    }
}

// Goals
$goals = [];
$vision_goal1 = getMissionContent('missionvission_vision_goal1');
$vision_goal2 = getMissionContent('missionvission_vision_goal2');
if ($vision_goal1) $goals[] = $vision_goal1;
if ($vision_goal2) $goals[] = $vision_goal2;
?>

<section class="split-mission-vision-layout" data-aos="fade-up">
    <div class="split-floating-bg"></div>
    <div class="split-floating-bg"></div>
    
    <div class="split-content">
        <!-- Section Header -->
        <div class="split-header" data-aos="fade-down" data-aos-delay="200">
            <h2 class="split-main-title"><?php echo htmlspecialchars($title); ?></h2>
            <h2 class="split-subtitle"><?php echo htmlspecialchars($subtitle); ?></h2>
            <?php if ($intro_text): ?>
            <p class="split-intro"><?php echo htmlspecialchars($intro_text); ?></p>
            <?php endif; ?>
        </div>

        <!-- Split Layout Container -->
        <div class="split-layout-container">
            <!-- Left Side: Mission & Vision -->
            <div class="split-left-side" data-aos="fade-right" data-aos-delay="400">
                <div class="split-side-header">
                    <h3 class="split-side-title">Mission & Vision</h3>
                    <div class="split-side-divider"></div>
                </div>
                
                <!-- Combined Mission Card -->
                <?php if ($mission_content): ?>
                <div class="split-mv-card split-combined" data-aos="zoom-in" data-aos-delay="600">
                    <div class="split-mv-icon-wrapper">
                        <i class="<?php echo htmlspecialchars($mission_icon); ?>"></i>
                    </div>
                    <h4 class="split-mv-title"><?php echo htmlspecialchars($mission_title); ?></h4>
                    <div class="split-mv-content"><?php echo $mission_content; ?></div>
                </div>
                <?php endif; ?>

                <!-- Combined Vision Card -->
                <?php if ($vision_content): ?>
                <div class="split-mv-card split-combined" data-aos="zoom-in" data-aos-delay="700">
                    <div class="split-mv-icon-wrapper">
                        <i class="<?php echo htmlspecialchars($vision_icon); ?>"></i>
                    </div>
                    <h4 class="split-mv-title"><?php echo htmlspecialchars($vision_title); ?></h4>
                    <div class="split-mv-content"><?php echo $vision_content; ?></div>
                </div>
                <?php endif; ?>

                <!-- Goals Section -->
                <?php if (!empty($goals)): ?>
                <div class="split-goals-section" data-aos="fade-up" data-aos-delay="1000">
                    <h4 class="split-goals-title">Future Goals</h4>
                    <div class="split-goals-list">
                        <?php foreach ($goals as $goal): ?>
                        <div class="split-goal-item">
                            <i class="fas fa-target"></i>
                            <span><?php echo htmlspecialchars($goal); ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Right Side: Core Values -->
            <div class="split-right-side" data-aos="fade-left" data-aos-delay="500">
                <div class="split-side-header">
                    <h3 class="split-side-title"><?php echo htmlspecialchars($values_title); ?></h3>
                    <div class="split-side-divider"></div>
                </div>
                
                <div class="split-values-grid">
                    <?php foreach ($values as $index => $value): ?>
                    <div class="split-value-card" data-aos="flip-left" data-aos-delay="<?php echo 600 + ($index * 150); ?>">
                        <div class="split-value-icon-wrapper">
                            <i class="<?php echo htmlspecialchars($value['icon']); ?>"></i>
                        </div>
                        <h5 class="split-value-title"><?php echo htmlspecialchars($value['title']); ?></h5>
                        <p class="split-value-content"><?php echo htmlspecialchars($value['content']); ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>
<style>
.split-mission-vision-layout {
    background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
    padding: 120px 0;
    position: relative;
    overflow: hidden;
}

.split-floating-bg {
    position: absolute;
    width: 300px;
    height: 300px;
    background: linear-gradient(135deg, <?php echo $primary_color; ?>10, <?php echo $accent_color; ?>08);
    border-radius: 50%;
    animation: float 10s ease-in-out infinite;
}

.split-floating-bg:nth-child(1) {
    top: 20%;
    right: 5%;
    animation-delay: 0s;
}

.split-floating-bg:nth-child(2) {
    bottom: 20%;
    left: 5%;
    animation-delay: 5s;
}

@keyframes float {
    0%, 100% { transform: translateY(0px) rotate(0deg); }
    50% { transform: translateY(-20px) rotate(180deg); }
}

.split-content {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 20px;
    position: relative;
    z-index: 2;
}

.split-header {
    text-align: center;
    margin-bottom: 80px;
}

.split-main-title {
    font-size: 3.5rem;
    font-weight: 800;
    color: <?php echo $primary_color; ?>;
    margin-bottom: 20px;
    background: linear-gradient(135deg, <?php echo $primary_color; ?>, <?php echo $accent_color; ?>);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.split-subtitle {
    font-size: 1.4rem;
    color: <?php echo $secondary_color; ?>;
    font-weight: 600;
    margin-bottom: 25px;
}

.split-intro {
    font-size: 1.1rem;
    color: #64748b;
    max-width: 700px;
    margin: 0 auto;
    line-height: 1.8;
}

.split-layout-container {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 80px;
    align-items: start;
}

.split-side-header {
    text-align: center;
    margin-bottom: 50px;
}

.split-side-title {
    font-size: 2.2rem;
    font-weight: 700;
    color: <?php echo $primary_color; ?>;
    margin-bottom: 15px;
}

.split-side-divider {
    width: 60px;
    height: 4px;
    background: linear-gradient(to right, <?php echo $primary_color; ?>, <?php echo $accent_color; ?>);
    margin: 0 auto;
    border-radius: 2px;
}

/* Left Side - Mission & Vision */
.split-left-side {
    background: rgba(255, 255, 255, 0.7);
    padding: 50px 40px;
    border-radius: 25px;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.3);
    box-shadow: 0 25px 50px rgba(0, 0, 0, 0.1);
}

.split-mv-card {
    background: white;
    padding: 35px 30px;
    border-radius: 20px;
    margin-bottom: 25px;
    box-shadow: 0 15px 30px rgba(0, 0, 0, 0.08);
    transition: all 0.3s ease;
    border-left: 5px solid <?php echo $primary_color; ?>;
}

.split-mv-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
}

.split-mv-card.split-additional {
    border-left: 5px solid <?php echo $accent_color; ?>;
    background: <?php echo $accent_color; ?>02;
}

.split-mv-card.split-combined {
    padding: 40px 35px;
    min-height: 280px;
}

.split-mv-card.split-combined .split-mv-content {
    line-height: 1.8;
}

.split-mv-card.split-combined .split-mv-content strong {
    color: <?php echo $primary_color; ?>;
    font-weight: 600;
}

.split-mv-icon-wrapper {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, <?php echo $primary_color; ?>, <?php echo $accent_color; ?>);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 20px;
}

.split-mv-icon-wrapper i {
    font-size: 1.4rem;
    color: white;
}

.split-mv-title {
    font-size: 1.3rem;
    font-weight: 700;
    color: <?php echo $primary_color; ?>;
    margin-bottom: 15px;
}

.split-mv-content {
    font-size: 0.95rem;
    line-height: 1.6;
    color: #555;
    margin: 0;
}

/* Goals Section */
.split-goals-section {
    background: <?php echo $primary_color; ?>05;
    padding: 30px;
    border-radius: 15px;
    margin-top: 30px;
}

.split-goals-title {
    font-size: 1.4rem;
    font-weight: 700;
    color: <?php echo $primary_color; ?>;
    margin-bottom: 20px;
    text-align: center;
}

.split-goal-item {
    display: flex;
    align-items: center;
    padding: 15px 0;
    border-bottom: 1px solid <?php echo $primary_color; ?>10;
}

.split-goal-item:last-child {
    border-bottom: none;
}

.split-goal-item i {
    color: <?php echo $accent_color; ?>;
    margin-right: 15px;
    font-size: 1.1rem;
}

.split-goal-item span {
    color: #555;
    font-size: 0.95rem;
}

/* Right Side - Core Values */
.split-right-side {
    background: rgba(255, 255, 255, 0.7);
    padding: 50px 40px;
    border-radius: 25px;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.3);
    box-shadow: 0 25px 50px rgba(0, 0, 0, 0.1);
}

.split-values-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 25px;
}

.split-value-card {
    background: white;
    padding: 30px 25px;
    border-radius: 18px;
    text-align: center;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
    transition: all 0.3s ease;
    border-top: 4px solid <?php echo $accent_color; ?>;
}

.split-value-card:hover {
    transform: translateY(-8px) scale(1.02);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
}

.split-value-icon-wrapper {
    width: 45px;
    height: 45px;
    background: linear-gradient(135deg, <?php echo $primary_color; ?>15, <?php echo $accent_color; ?>15);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 18px;
    transition: all 0.3s ease;
}

.split-value-card:hover .split-value-icon-wrapper {
    background: linear-gradient(135deg, <?php echo $primary_color; ?>, <?php echo $accent_color; ?>);
    transform: rotate(360deg);
}

.split-value-icon-wrapper i {
    font-size: 1.1rem;
    color: <?php echo $primary_color; ?>;
    transition: all 0.3s ease;
}

.split-value-card:hover .split-value-icon-wrapper i {
    color: white;
}

.split-value-title {
    font-size: 1.1rem;
    font-weight: 700;
    color: <?php echo $primary_color; ?>;
    margin-bottom: 12px;
}

.split-value-content {
    font-size: 0.85rem;
    line-height: 1.5;
    color: #666;
    margin: 0;
}

/* Responsive Design */
@media (max-width: 1024px) {
    .split-layout-container {
        grid-template-columns: 1fr;
        gap: 60px;
    }
    
    .split-values-grid {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 768px) {
    .split-main-title {
        font-size: 2.8rem;
    }
    
    .split-left-side,
    .split-right-side {
        padding: 40px 30px;
    }
    
    .split-values-grid {
        grid-template-columns: 1fr;
    }
    
    .split-layout-container {
        gap: 40px;
    }
}

@media (max-width: 480px) {
    .split-main-title {
        font-size: 2.2rem;
    }
    
    .split-left-side,
    .split-right-side {
        padding: 30px 20px;
    }
    
    .split-mv-card {
        padding: 25px 20px;
    }
}
</style>
