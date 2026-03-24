<?php
/**
 * Academic Programs Section
 * Database-driven program listing with tabs and detailed cards
 */

// Program type labels and icons
$type_labels = [
    'undergraduate' => ['label' => 'Undergraduate', 'icon' => 'fa-user-graduate', 'color' => 'primary'],
    'postgraduate' => ['label' => 'Postgraduate', 'icon' => 'fa-graduation-cap', 'color' => 'secondary'],
    'diploma' => ['label' => 'Diploma', 'icon' => 'fa-award', 'color' => 'accent'],
    'certificate' => ['label' => 'Certificate & Fellowship', 'icon' => 'fa-certificate', 'color' => 'accent']
];

// Program icons mapping
$program_icons = [
    'MBBS' => 'fa-user-doctor',
    'BDS' => 'fa-tooth',
    'BscN' => 'fa-heart-pulse',
    'bpt' => 'fa-person-walking',
    'bsclab' => 'fa-flask-vial',
    'BMIT' => 'fa-laptop-medical',
    'MDMS' => 'fa-stethoscope',
    'dmfellowhips' => 'fa-award',
    'MD' => 'fa-stethoscope',
    'MS' => 'fa-syringe',
    'MN' => 'fa-heart-pulse',
    'MSc' => 'fa-microscope',
    'PhD' => 'fa-flask',
    'default' => 'fa-book-medical'
];

// Check if we have programs from database
$has_programs = !empty($programs) && count($programs) > 0;

// Get section content from CMS
$programs_title = getAcademicsContent('academics_programs_title', 'Our Academic Programs');
$programs_description = getAcademicsContent('academics_programs_description', 'Explore our comprehensive range of medical education programs designed to produce competent healthcare professionals.');
?>

<section class="acad-programs-section" id="programs-list">
    <div class="container">
        <div class="acad-section-title" data-aos="fade-up">
            <h2><?php echo htmlspecialchars($programs_title); ?></h2>
            <p><?php echo htmlspecialchars($programs_description); ?></p>
        </div>
        
        <?php if ($has_programs): ?>
        <!-- Program Type Tabs -->
        <div class="acad-program-tabs" data-aos="fade-up" data-aos-delay="100">
            <button class="acad-tab-btn active" data-tab="all">
                <i class="fas fa-th-large"></i> All Programs
                <span class="acad-tab-count"><?php echo count($programs); ?></span>
            </button>
            <?php foreach ($grouped_programs as $type => $type_programs): ?>
            <?php $type_info = $type_labels[$type] ?? ['label' => ucfirst($type), 'icon' => 'fa-folder', 'color' => 'primary']; ?>
            <button class="acad-tab-btn" data-tab="<?php echo htmlspecialchars($type); ?>">
                <i class="fas <?php echo $type_info['icon']; ?>"></i> <?php echo htmlspecialchars($type_info['label']); ?>
                <span class="acad-tab-count"><?php echo count($type_programs); ?></span>
            </button>
            <?php endforeach; ?>
        </div>
        
        <!-- Programs Grid -->
        <div class="acad-programs-grid" id="programsGrid">
            <?php 
            $delay = 0;
            foreach ($programs as $program): 
                $icon = $program_icons[$program['program_code']] ?? $program_icons['default'];
                $type_info = $type_labels[$program['program_type']] ?? ['label' => ucfirst($program['program_type']), 'color' => 'primary'];
            ?>
            <div class="acad-program-card" 
                 data-type="<?php echo htmlspecialchars($program['program_type']); ?>"
                 data-aos="fade-up" 
                 data-aos-delay="<?php echo $delay; ?>">
                <div class="acad-program-header">
                    <div class="acad-program-icon">
                        <i class="fas <?php echo $icon; ?>"></i>
                    </div>
                    <span class="acad-program-type-badge <?php echo $type_info['color']; ?>">
                        <?php echo htmlspecialchars($type_info['label']); ?>
                    </span>
                </div>
                <div class="acad-program-body">
                    <h3 class="acad-program-name"><?php echo htmlspecialchars($program['program_name']); ?></h3>
                    <div class="acad-program-code"><?php echo htmlspecialchars($program['program_code']); ?></div>
                    <?php if (!empty($program['description'])): ?>
                    <p class="acad-program-desc"><?php echo htmlspecialchars(substr($program['description'], 0, 120)) . (strlen($program['description']) > 120 ? '...' : ''); ?></p>
                    <?php endif; ?>
                </div>
                <div class="acad-program-footer">
                    <div class="acad-program-meta">
                        <span class="acad-program-duration">
                            <i class="fas fa-clock"></i> <?php echo number_format((float)$program['duration_years'], $program['duration_years'] == floor($program['duration_years']) ? 0 : 1); ?> Years
                        </span>
                        <?php if (!empty($program['seats'])): ?>
                        <span class="acad-program-seats">
                            <i class="fas fa-users"></i> <?php echo $program['seats']; ?> Seats
                        </span>
                        <?php endif; ?>
                    </div>
                    <a href="<?php echo asset('pages/program-details.php?id=' . $program['id']); ?>" class="acad-program-link">
                        View Details <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
            <?php 
                $delay += 50;
                if ($delay > 300) $delay = 0;
            endforeach; 
            ?>
        </div>
        
        <!-- Quick Facts -->
        <div class="acad-program-facts" data-aos="fade-up">
            <div class="acad-fact-item">
                <div class="acad-fact-icon"><i class="fas fa-check-circle"></i></div>
                <div class="acad-fact-text">
                    <strong>NMC Recognized</strong>
                    <span>All programs recognized by Nepal Medical Council</span>
                </div>
            </div>
            <div class="acad-fact-item">
                <div class="acad-fact-icon"><i class="fas fa-hospital"></i></div>
                <div class="acad-fact-text">
                    <strong>Clinical Training</strong>
                    <span>Attached teaching hospital for hands-on experience</span>
                </div>
            </div>
            <div class="acad-fact-item">
                <div class="acad-fact-icon"><i class="fas fa-globe"></i></div>
                <div class="acad-fact-text">
                    <strong>International Standards</strong>
                    <span>Curriculum aligned with global medical education</span>
                </div>
            </div>
        </div>
        
        <?php else: ?>
        <!-- No Programs Message -->
        <div class="acad-no-programs" data-aos="fade-up">
            <i class="fas fa-info-circle"></i>
            <h3>Programs Coming Soon</h3>
            <p>Our academic programs are being updated. Please check back soon or contact admissions for more information.</p>
            <a href="<?php echo asset('pages/contact-us.php'); ?>" class="acad-btn acad-btn-primary">Contact Admissions</a>
        </div>
        <?php endif; ?>
    </div>
</section>
