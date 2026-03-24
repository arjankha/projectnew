<?php
/**
 * Programs Listing Page
 * Lists all academic programs with filtering
 * Using centralized college layout
 */

// Include centralized college setup
include_once '../includes/college-initial.php';

// Page specific variables
$current_page = 'programs';

// Get filter from URL
$type_filter = $_GET['type'] ?? '';

// Get SEO data
$page_seo = generatePageSEO('programs');
$page_title = $page_seo['title'] ?: 'Academic Programs - ' . $college['name'];
$page_description = $page_seo['description'] ?: 'Browse our comprehensive range of medical and healthcare education programs.';
$page_keywords = $page_seo['keywords'] ?: 'medical programs, MBBS, nursing, healthcare courses';
$canonical_url = $page_seo['canonical_url'];
$og_title = $page_seo['og_title'];
$og_description = $page_seo['og_description'];
$og_image = $page_seo['og_image'];
$robots_meta = $page_seo['robots_meta'];

// Start college layout
startCollegeLayout();
include_once '../includes/content_helper.php';

// Hero Configuration
$hero_config = [
    'badge_icon' => 'fas fa-graduation-cap',
    'badge_text' => 'Explore Programs',
    'title' => 'Academic Programs',
    'subtitle' => 'Choose your path in medical education from our diverse range of programs.'
];

// Include Hero Component
include_once '../includes/components/hero-section.php';

// Get academic programs
try {
    $pdo = getDatabaseConnection();
    $sql = "
        SELECT id, program_code, program_name, program_type, duration_years, 
               department, description, seats, eligibility, status
        FROM academic_programs 
        WHERE status = 'active' AND is_active = 1
    ";
    if (!empty($type_filter)) {
        $sql .= " AND program_type = :type";
    }
    $sql .= " ORDER BY program_type ASC, program_name ASC";
    
    $stmt = $pdo->prepare($sql);
    if (!empty($type_filter)) {
        $stmt->bindParam(':type', $type_filter);
    }
    $stmt->execute();
    $programs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get all types for filter
    $stmt2 = $pdo->query("SELECT DISTINCT program_type FROM academic_programs WHERE status = 'active' ORDER BY program_type");
    $all_types = $stmt2->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    error_log("Programs page error: " . $e->getMessage());
    $programs = [];
    $all_types = [];
}

// Program type configuration
$program_type_config = [
    'MBBS' => ['icon' => 'fa-user-doctor', 'color' => '#0056A3', 'label' => 'MBBS'],
    'BDS' => ['icon' => 'fa-tooth', 'color' => '#00A89D', 'label' => 'BDS'],
    'BSc Nursing' => ['icon' => 'fa-heart-pulse', 'color' => '#e91e63', 'label' => 'BSc Nursing'],
    'BPH' => ['icon' => 'fa-shield-virus', 'color' => '#27ae60', 'label' => 'Bachelor of Public Health'],
    'MSc' => ['icon' => 'fa-flask', 'color' => '#9b59b6', 'label' => 'Master of Science'],
    'MD' => ['icon' => 'fa-stethoscope', 'color' => '#f39c12', 'label' => 'Doctor of Medicine'],
    'MS' => ['icon' => 'fa-syringe', 'color' => '#1abc9c', 'label' => 'Master of Surgery'],
    'Certificate' => ['icon' => 'fa-certificate', 'color' => '#34495e', 'label' => 'Certificate'],
    'Diploma' => ['icon' => 'fa-award', 'color' => '#16a085', 'label' => 'Diploma'],
    'Other' => ['icon' => 'fa-graduation-cap', 'color' => '#718096', 'label' => 'Other Programs']
];

// Get theme colors
$theme_colors = getThemeColors();
$primary_color = $theme_colors['primary_color'] ?? '#0056A3';
$accent_color = $theme_colors['accent_color'] ?? '#00A89D';
?>

<style>
:root {
    --primary-blue: <?= $primary_color ?>;
    --medical-teal: <?= $accent_color ?>;
    --dark-gray: #2D3748;
    --medium-gray: #718096;
    --light-gray: #F8F9FA;
    --white: #FFFFFF;
    --shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    --shadow-lg: 0 10px 25px rgba(0, 0, 0, 0.1);
    --border-radius: 8px;
}

.programs-page {
    padding: 80px 0;
    background: var(--light-gray);
}

.section-header {
    text-align: center;
    margin-bottom: 50px;
}

.section-header h2 {
    font-size: 2.5rem;
    color: var(--primary-blue);
    margin-bottom: 15px;
}

.section-header p {
    color: var(--medium-gray);
    font-size: 1.1rem;
    max-width: 600px;
    margin: 0 auto;
}

/* Filters */
.filter-section {
    background: var(--white);
    padding: 25px;
    border-radius: var(--border-radius);
    margin-bottom: 40px;
    box-shadow: var(--shadow);
}

.filter-section h4 {
    margin-bottom: 15px;
    color: var(--dark-gray);
}

.filter-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.filter-chip {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 20px;
    background: var(--light-gray);
    border: 2px solid transparent;
    border-radius: 25px;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    color: var(--dark-gray);
    font-weight: 500;
}

.filter-chip:hover,
.filter-chip.active {
    background: var(--primary-blue);
    color: var(--white);
}

.filter-chip i {
    font-size: 0.9rem;
}

/* Programs Grid */
.programs-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 30px;
}

.program-card {
    background: var(--white);
    border-radius: var(--border-radius);
    overflow: hidden;
    box-shadow: var(--shadow);
    transition: all 0.3s ease;
    border: 1px solid #e2e8f0;
}

.program-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-lg);
}

.program-header {
    padding: 30px;
    color: var(--white);
    display: flex;
    align-items: center;
    gap: 20px;
}

.program-header i {
    font-size: 2.5rem;
    opacity: 0.9;
}

.program-header-text h3 {
    margin: 0 0 5px 0;
    font-size: 1.3rem;
    color: var(--white);
}

.program-header-text span {
    font-size: 0.9rem;
    opacity: 0.9;
}

.program-body {
    padding: 30px;
}

.program-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    margin-bottom: 20px;
    padding-bottom: 20px;
    border-bottom: 1px solid #e2e8f0;
}

.meta-item {
    display: flex;
    align-items: center;
    gap: 8px;
}

.meta-item i {
    color: var(--primary-blue);
}

.meta-item span {
    color: var(--medium-gray);
    font-size: 0.9rem;
}

.program-description {
    color: var(--medium-gray);
    line-height: 1.7;
    margin-bottom: 20px;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.program-actions {
    display: flex;
    gap: 10px;
}

.program-actions .btn {
    flex: 1;
    padding: 12px 20px;
    text-align: center;
    border-radius: var(--border-radius);
    font-weight: 600;
    transition: all 0.3s ease;
    text-decoration: none;
}

.btn-primary {
    background: var(--primary-blue);
    color: var(--white);
    border: none;
}

.btn-primary:hover {
    background: #004080;
    transform: translateY(-2px);
}

.btn-outline {
    background: transparent;
    color: var(--primary-blue);
    border: 2px solid var(--primary-blue);
}

.btn-outline:hover {
    background: var(--primary-blue);
    color: var(--white);
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 80px 20px;
    background: var(--white);
    border-radius: var(--border-radius);
}

.empty-state i {
    font-size: 64px;
    color: #cbd5e1;
    margin-bottom: 20px;
}

.empty-state h3 {
    color: #64748b;
    margin-bottom: 10px;
}

.empty-state p {
    color: #94a3b8;
}

/* Breadcrumb */
.breadcrumb-section {
    background: var(--white);
    padding: 20px 0;
    border-bottom: 1px solid #e2e8f0;
}

.breadcrumb {
    display: flex;
    align-items: center;
    gap: 10px;
    list-style: none;
    margin: 0;
    padding: 0;
}

.breadcrumb li {
    display: flex;
    align-items: center;
    gap: 10px;
}

.breadcrumb a {
    color: var(--primary-blue);
    text-decoration: none;
}

.breadcrumb a:hover {
    text-decoration: underline;
}

.breadcrumb li:last-child {
    color: var(--medium-gray);
}

/* Responsive */
@media (max-width: 768px) {
    .programs-grid {
        grid-template-columns: 1fr;
    }
    .section-header h2 {
        font-size: 2rem;
    }
}
</style>

<!-- Breadcrumb -->
<section class="breadcrumb-section">
    <div class="container">
        <ul class="breadcrumb">
            <li><a href="<?= asset('') ?>">Home</a> <i class="fas fa-chevron-right" style="font-size: 0.7rem; color: #cbd5e1;"></i></li>
            <li><a href="<?= asset('pages/academics.php') ?>">Academics</a> <i class="fas fa-chevron-right" style="font-size: 0.7rem; color: #cbd5e1;"></i></li>
            <li>Programs<?= !empty($type_filter) ? ' - ' . htmlspecialchars($type_filter) : '' ?></li>
        </ul>
    </div>
</section>

<!-- Programs Section -->
<section class="programs-page">
    <div class="container">
        <div class="section-header">
            <h2><?= !empty($type_filter) ? htmlspecialchars($program_type_config[$type_filter]['label'] ?? $type_filter) . ' Programs' : 'All Academic Programs' ?></h2>
            <p>Choose from our comprehensive range of medical and healthcare education programs.</p>
        </div>
        
        <!-- Filter Section -->
        <div class="filter-section">
            <h4><i class="fas fa-filter"></i> Filter by Program Type</h4>
            <div class="filter-chips">
                <a href="<?= asset('pages/programs.php') ?>" class="filter-chip <?= empty($type_filter) ? 'active' : '' ?>">
                    <i class="fas fa-th-large"></i> All Programs
                </a>
                <?php foreach ($all_types as $type): 
                    $config = $program_type_config[$type] ?? $program_type_config['Other'];
                ?>
                <a href="<?= asset('pages/programs.php?type=' . urlencode($type)) ?>" 
                   class="filter-chip <?= $type_filter === $type ? 'active' : '' ?>">
                    <i class="fas <?= $config['icon'] ?>"></i> <?= htmlspecialchars($config['label'] ?? $type) ?>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Programs Grid -->
        <?php if (count($programs) > 0): ?>
        <div class="programs-grid">
            <?php foreach ($programs as $program): 
                $type = $program['program_type'] ?? 'Other';
                $config = $program_type_config[$type] ?? $program_type_config['Other'];
            ?>
            <div class="program-card" data-aos="fade-up">
                <div class="program-header" style="background: linear-gradient(135deg, <?= $config['color'] ?>, <?= adjustBrightness($config['color'], 30) ?>);">
                    <i class="fas <?= $config['icon'] ?>"></i>
                    <div class="program-header-text">
                        <h3><?= htmlspecialchars($program['program_name']) ?></h3>
                        <span><?= htmlspecialchars($config['label'] ?? $type) ?></span>
                    </div>
                </div>
                <div class="program-body">
                    <div class="program-meta">
                        <?php if (!empty($program['duration_years'])): ?>
                        <div class="meta-item">
                            <i class="fas fa-clock"></i>
                            <span><?= htmlspecialchars($program['duration_years']) ?> Years</span>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($program['seats'])): ?>
                        <div class="meta-item">
                            <i class="fas fa-users"></i>
                            <span><?= htmlspecialchars($program['seats']) ?> Seats</span>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($program['department'])): ?>
                        <div class="meta-item">
                            <i class="fas fa-building"></i>
                            <span><?= htmlspecialchars($program['department']) ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <p class="program-description">
                        <?= htmlspecialchars($program['description'] ?? 'Comprehensive curriculum designed to provide theoretical knowledge and practical skills for healthcare excellence.') ?>
                    </p>
                    
                    <div class="program-actions">
                        <a href="<?= asset('pages/program-details.php?id=' . $program['id']) ?>" class="btn btn-outline">View Details</a>
                        <a href="<?= asset('pages/admissions.php?program=' . $program['id']) ?>" class="btn btn-primary">Apply Now</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-graduation-cap"></i>
            <h3>No Programs Found</h3>
            <p><?= !empty($type_filter) ? 'No programs found for the selected type.' : 'Academic programs will be displayed here once added.' ?></p>
            <?php if (!empty($type_filter)): ?>
            <a href="<?= asset('pages/programs.php') ?>" class="btn btn-outline" style="margin-top: 20px;">View All Programs</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php
// Helper function for adjusting color brightness
function adjustBrightness($hex, $steps) {
    $hex = str_replace('#', '', $hex);
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    
    $r = max(0, min(255, $r + $steps));
    $g = max(0, min(255, $g + $steps));
    $b = max(0, min(255, $b + $steps));
    
    return '#' . sprintf('%02x%02x%02x', $r, $g, $b);
}

// End college layout
endCollegeLayout();
?>
