<?php
/**
 * Hero Slider Section - Fullscreen Cinematic Design
 * Premium cinematic slider with Ken Burns effect
 * Version: 3.0
 */

$hero_content = [];

foreach ($section['content'] as $content_item) {
    $hero_content[$content_item['identifier']] = $content_item;
}

// Get hero slides from content
$slide_numbers = [];
foreach ($hero_content as $key => $content) {
    if (preg_match('/hero_slide(\d+)_/', $content['identifier'], $matches)) {
        $slide_numbers[] = $matches[1];
    }
}
$slide_numbers = array_unique($slide_numbers);
sort($slide_numbers);

// Theme colors
$primary_color = '#23458b';
$secondary_color = '#ca2027';
$accent_color = '#23a2e1';
?>

<!-- Cinematic Hero Slider CSS -->
<link rel="stylesheet" href="<?php echo asset('css/hero-slider.css'); ?>?v=<?php echo time(); ?>">

<div class="cinematic-slider" id="heroSlider" role="banner" aria-label="Hospital Services Hero Slider">
    <?php
    if (!empty($slide_numbers)):
        $slideIndex = 1;
        foreach ($slide_numbers as $index => $slide_num):
            $slide_prefix = "hero_slide{$slide_num}_";
            
            // Get slide data from content
            $slide_data = [
                'image' => isset($hero_content[$slide_prefix . 'image']) ? $hero_content[$slide_prefix . 'image']['content'] : '',
                'title' => isset($hero_content[$slide_prefix . 'title']) ? $hero_content[$slide_prefix . 'title']['content'] : '',
                'tag' => isset($hero_content[$slide_prefix . 'tag']) ? $hero_content[$slide_prefix . 'tag']['content'] : '',
                'description' => isset($hero_content[$slide_prefix . 'description']) ? $hero_content[$slide_prefix . 'description']['content'] : '',
                'cta_text' => isset($hero_content[$slide_prefix . 'cta_text']) ? $hero_content[$slide_prefix . 'cta_text']['content'] : '',
                'cta_link' => isset($hero_content[$slide_prefix . 'cta_link']) ? $hero_content[$slide_prefix . 'cta_link']['content'] : '',
                'secondary_cta_text' => isset($hero_content[$slide_prefix . 'secondary_cta_text']) ? $hero_content[$slide_prefix . 'secondary_cta_text']['content'] : '',
                'secondary_cta_link' => isset($hero_content[$slide_prefix . 'secondary_cta_link']) ? $hero_content[$slide_prefix . 'secondary_cta_link']['content'] : '',
                'secondary_text' => isset($hero_content[$slide_prefix . 'secondary_text']) ? $hero_content[$slide_prefix . 'secondary_text']['content'] : '',
                'secondary_link' => isset($hero_content[$slide_prefix . 'secondary_link']) ? $hero_content[$slide_prefix . 'secondary_link']['content'] : ''
            ];
            
            if (!empty($slide_data['title']) || !empty($slide_data['image'])):
                $bgImage = !empty($slide_data['image']) ? asset($slide_data['image']) : '';
    ?>
    <div class="cinematic-slide <?php echo $index === 0 ? 'active' : ''; ?>" data-index="<?php echo $index; ?>">
        <!-- Background Image with Ken Burns Effect -->
        <div class="cinematic-bg">
            <?php if ($bgImage): ?>
            <img src="<?php echo $bgImage; ?>" alt="<?php echo htmlspecialchars($slide_data['title']); ?>">
            <?php endif; ?>
        </div>
        
        <!-- Gradient Overlay -->
        <div class="cinematic-overlay"></div>
        
        <!-- Content -->
        <div class="cinematic-content">
            <span class="slide-number">0<?php echo $slideIndex; ?></span>
            
            <?php if (!empty($slide_data['tag'])): ?>
            <span class="cinematic-tag">
                <?php echo htmlspecialchars($slide_data['tag']); ?>
            </span>
            <?php endif; ?>
            
            <?php if (!empty($slide_data['title'])): ?>
            <h1 class="cinematic-title"><?php echo htmlspecialchars($slide_data['title']); ?></h1>
            <?php endif; ?>
            
            <?php if (!empty($slide_data['description'])): ?>
            <p class="cinematic-description"><?php echo htmlspecialchars($slide_data['description']); ?></p>
            <?php endif; ?>
            
            <?php 
            $has_primary_cta = !empty($slide_data['cta_text']) && !empty($slide_data['cta_link']);
            $secondary_text = !empty($slide_data['secondary_cta_text']) ? $slide_data['secondary_cta_text'] : $slide_data['secondary_text'];
            $secondary_link = !empty($slide_data['secondary_cta_link']) ? $slide_data['secondary_cta_link'] : $slide_data['secondary_link'];
            $has_secondary_cta = !empty($secondary_text) && !empty($secondary_link);
            
            if ($has_primary_cta || $has_secondary_cta):
            ?>
            <div class="cinematic-cta">
                <?php if ($has_primary_cta): ?>
                <a href="<?php echo htmlspecialchars($slide_data['cta_link']); ?>" class="btn-cinematic-primary">
                    <span><?php echo htmlspecialchars($slide_data['cta_text']); ?></span>
                    <i class="fas fa-long-arrow-alt-right"></i>
                </a>
                <?php endif; ?>
                
                <?php if ($has_secondary_cta): ?>
                <a href="<?php echo htmlspecialchars($secondary_link); ?>" class="btn-cinematic-secondary">
                    <span class="btn-icon"><i class="fas fa-play"></i></span>
                    <span><?php echo htmlspecialchars($secondary_text); ?></span>
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php
            $slideIndex++;
            endif;
        endforeach;
    else:
    ?>
    <!-- Fallback - No slides configured -->
    <div class="cinematic-slide active">
        <div class="cinematic-overlay"></div>
        <div class="cinematic-content">
            <span class="slide-number">01</span>
            <span class="cinematic-tag">Welcome</span>
            <h1 class="cinematic-title">Excellence in Healthcare</h1>
            <p class="cinematic-description">Please configure hero slider content in the admin panel to customize this section.</p>
        </div>
    </div>
    <?php endif; ?>

    <!-- Side Progress Indicator -->
    <?php if (count($slide_numbers) > 1): ?>
    <div class="cinematic-progress">
        <?php 
        $progIndex = 1;
        foreach ($slide_numbers as $index => $slide_num): 
        ?>
        <div class="progress-item <?php echo $index === 0 ? 'active' : ''; ?>" data-index="<?php echo $index; ?>">
            <div class="progress-line">
                <div class="progress-fill"></div>
            </div>
            <span class="progress-num">0<?php echo $progIndex; ?></span>
        </div>
        <?php 
        $progIndex++;
        endforeach; 
        ?>
    </div>

    <!-- Bottom Navigation -->
    <div class="cinematic-nav">
        <button class="cinematic-nav-btn prev" aria-label="Previous slide">
            <i class="fas fa-arrow-left"></i>
        </button>
        <button class="cinematic-nav-btn next" aria-label="Next slide">
            <i class="fas fa-arrow-right"></i>
        </button>
    </div>
    <?php endif; ?>
    
    <!-- Scroll Indicator -->
    <div class="scroll-indicator">
        <span>Scroll Down</span>
        <div class="scroll-line"></div>
    </div>
</div>

<!-- Cinematic Slider JavaScript -->
<script src="<?php echo asset('js/cinematic-slider.js'); ?>?v=<?php echo time(); ?>"></script>