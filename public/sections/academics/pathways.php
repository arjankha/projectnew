<?php
/**
 * Academic Pathways Section
 * Quick navigation cards for program categories
 */

// Program type configuration
$program_type_config = [
    'MBBS' => ['icon' => 'fa-user-doctor', 'desc' => 'Comprehensive medical degree with integrated clinical exposure'],
    'BDS' => ['icon' => 'fa-tooth', 'desc' => 'Professional dental surgery program'],
    'BSc Nursing' => ['icon' => 'fa-heart-pulse', 'desc' => 'Bachelor program in nursing sciences'],
    'BPH' => ['icon' => 'fa-shield-virus', 'desc' => 'Public health bachelor program'],
    'MSc' => ['icon' => 'fa-flask', 'desc' => 'Master of Science programs'],
    'MD' => ['icon' => 'fa-stethoscope', 'desc' => 'Doctor of Medicine specializations'],
    'MS' => ['icon' => 'fa-syringe', 'desc' => 'Master of Surgery programs'],
    'PhD' => ['icon' => 'fa-microscope', 'desc' => 'Doctoral research programs'],
    'Certificate' => ['icon' => 'fa-certificate', 'desc' => 'Short-term certificate courses'],
    'Diploma' => ['icon' => 'fa-award', 'desc' => 'Diploma programs in healthcare'],
    'Other' => ['icon' => 'fa-graduation-cap', 'desc' => 'Other academic programs']
];

// Default cards if no programs
$default_cards = [
    ['icon' => 'fa-user-graduate', 'title' => 'Undergraduate', 'desc' => 'Comprehensive medical degree with integrated clinical exposure from year one.'],
    ['icon' => 'fa-book-medical', 'title' => 'Postgraduate', 'desc' => 'Specializations in clinical disciplines with hands-on residency training.'],
    ['icon' => 'fa-flask', 'title' => 'Research', 'desc' => 'Doctoral programs in medical sciences with cutting-edge research opportunities.'],
    ['icon' => 'fa-hospital-user', 'title' => 'Continuing Education', 'desc' => 'CME workshops, certifications, and short-term courses for practicing physicians.']
];
?>

<section class="acad-quick-nav" id="programs">
    <div class="container">
        <div class="acad-section-title">
            <h2>Academic Pathways</h2>
            <p>Choose your path in medical education with our comprehensive programs designed for excellence at every level.</p>
        </div>
        
        <div class="acad-cards-container">
            <?php 
            $card_count = 0;
            if (!empty($grouped_programs)):
                foreach ($grouped_programs as $type => $type_programs): 
                    if ($card_count >= 4) break;
                    $config = $program_type_config[$type] ?? $program_type_config['Other'];
                    $card_count++;
            ?>
            <div class="acad-nav-card">
                <div class="acad-nav-card-icon"><i class="fas <?php echo $config['icon']; ?>"></i></div>
                <h3><?php echo htmlspecialchars($type); ?> Programs</h3>
                <p><?php echo htmlspecialchars($config['desc']); ?></p>
                <a href="<?php echo asset('pages/programs.php?type=' . urlencode($type)); ?>" class="acad-card-link">View <?php echo count($type_programs); ?> Programs <i class="fas fa-arrow-right"></i></a>
            </div>
            <?php 
                endforeach;
            endif;
            
            // Fill with defaults if needed
            if ($card_count < 4):
                foreach ($default_cards as $card):
                    if ($card_count >= 4) break;
                    $card_count++;
            ?>
            <div class="acad-nav-card">
                <div class="acad-nav-card-icon"><i class="fas <?php echo $card['icon']; ?>"></i></div>
                <h3><?php echo htmlspecialchars($card['title']); ?></h3>
                <p><?php echo htmlspecialchars($card['desc']); ?></p>
                <a href="<?php echo asset('pages/programs.php'); ?>" class="acad-card-link">Learn More <i class="fas fa-arrow-right"></i></a>
            </div>
            <?php 
                endforeach;
            endif;
            ?>
        </div>
        
        <div class="acad-quick-links">
            <a href="#" class="acad-card-link">Academic Calendar <i class="fas fa-calendar-alt"></i></a>
            <a href="<?php echo asset('pages/programs.php'); ?>" class="acad-card-link">Course Catalog <i class="fas fa-book-open"></i></a>
        </div>
    </div>
</section>
