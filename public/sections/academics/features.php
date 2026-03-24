<?php
/**
 * Why Choose Us Section
 * Key features and benefits of the medical college - DATABASE DRIVEN
 */

// Get section content from CMS
$features_title = getAcademicsContent('academics_features_title', 'Why Choose Us');
$features_description = getAcademicsContent('academics_features_description', 'Discover what makes our medical education program stand out from the rest');

// Build features array from database content fields
$features = [];
for ($i = 1; $i <= 6; $i++) {
    $title = getAcademicsContent("academics_feature{$i}_title", '');
    if (!empty($title)) {
        $features[] = [
            'icon' => getAcademicsContent("academics_feature{$i}_icon", 'fa-star'),
            'title' => $title,
            'desc' => getAcademicsContent("academics_feature{$i}_description", ''),
            'highlight' => getAcademicsContent("academics_feature{$i}_highlight", '')
        ];
    }
}
?>

<section class="acad-features" id="why-choose-us">
    <div class="container">
        <div class="acad-section-title" data-aos="fade-up">
            <h2><?php echo htmlspecialchars($features_title); ?></h2>
            <p><?php echo htmlspecialchars($features_description); ?></p>
        </div>
        
        <div class="acad-features-grid">
            <?php 
            $delay = 0;
            foreach ($features as $feature): 
            ?>
            <div class="acad-feature-card" data-aos="fade-up" data-aos-delay="<?php echo $delay; ?>">
                <div class="acad-feature-icon">
                    <i class="fas <?php echo $feature['icon']; ?>"></i>
                </div>
                <div class="acad-feature-content">
                    <span class="acad-feature-highlight"><?php echo htmlspecialchars($feature['highlight']); ?></span>
                    <h3><?php echo htmlspecialchars($feature['title']); ?></h3>
                    <p><?php echo htmlspecialchars($feature['desc']); ?></p>
                </div>
            </div>
            <?php 
                $delay += 100;
            endforeach; 
            ?>
        </div>
    </div>
</section>
