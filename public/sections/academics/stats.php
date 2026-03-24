<?php
/**
 * Stats Section
 * DATABASE DRIVEN via website_content_sections
 */

// Get section content from CMS
$stats_title = getAcademicsContent('academics_stats_title', 'Our Impact in Numbers');
$stats_description = getAcademicsContent('academics_stats_description', 'A legacy of excellence in medical education and healthcare');

// Get stats from website_content_sections using numbered pattern
$stats = [];
for ($i = 1; $i <= 6; $i++) {
    $label = getAcademicsContent("academics_stat{$i}_label", '');
    $count = getAcademicsContent("academics_stat{$i}_count", '');
    if (!empty($label) && !empty($count)) {
        $stats[] = [
            'icon' => getAcademicsContent("academics_stat{$i}_icon", 'fa-star'),
            'count' => $count,
            'label' => $label,
            'suffix' => getAcademicsContent("academics_stat{$i}_suffix", '')
        ];
    }
}
?>

<?php if (!empty($stats)): ?>
<section class="acad-stats" id="statistics">
    <div class="container">
        <div class="acad-stats-header" data-aos="fade-up">
            <h2><?php echo htmlspecialchars($stats_title); ?></h2>
            <p><?php echo htmlspecialchars($stats_description); ?></p>
        </div>
        <div class="acad-stats-grid">
            <?php 
            $delay = 0;
            foreach ($stats as $stat): 
            ?>
            <div class="acad-stat-box" data-aos="zoom-in" data-aos-delay="<?php echo $delay; ?>">
                <div class="acad-stat-icon"><i class="fas <?php echo $stat['icon']; ?>"></i></div>
                <div class="acad-stat-count" data-target="<?php echo $stat['count']; ?>" data-suffix="<?php echo $stat['suffix'] ?? ''; ?>">0</div>
                <div class="acad-stat-label"><?php echo htmlspecialchars($stat['label']); ?></div>
            </div>
            <?php 
                $delay += 100;
            endforeach; 
            ?>
        </div>
    </div>
</section><?php endif; ?>