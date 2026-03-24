<?php
/**
 * Program Details Page
 * Shows detailed information about a specific academic program
 * Using centralized college layout
 */

// Include centralized college setup
include_once '../includes/college-initial.php';

// Get program ID
$program_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($program_id <= 0) {
    header('Location: ' . asset('pages/programs.php'));
    exit;
}

// Get program details
try {
    $pdo = getDatabaseConnection();
    $stmt = $pdo->prepare("
        SELECT * FROM academic_programs 
        WHERE id = :id AND status = 'active' AND is_active = 1
    ");
    $stmt->bindParam(':id', $program_id);
    $stmt->execute();
    $program = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$program) {
        header('Location: ' . asset('pages/programs.php'));
        exit;
    }
    
    // Get related programs (same type)
    $stmt2 = $pdo->prepare("
        SELECT id, program_name, program_type, duration_years 
        FROM academic_programs 
        WHERE program_type = :type AND id != :id AND status = 'active' AND is_active = 1
        LIMIT 3
    ");
    $stmt2->bindParam(':type', $program['program_type']);
    $stmt2->bindParam(':id', $program_id);
    $stmt2->execute();
    $related_programs = $stmt2->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    error_log("Program details error: " . $e->getMessage());
    header('Location: ' . asset('pages/programs.php'));
    exit;
}

// Page SEO
$page_title = $program['program_name'] . ' - ' . $college['name'];
$page_description = substr($program['description'] ?? 'Learn about our ' . $program['program_name'] . ' program.', 0, 160);

// Start college layout
startCollegeLayout();
include_once '../includes/content_helper.php';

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

$type = $program['program_type'] ?? 'Other';
$config = $program_type_config[$type] ?? $program_type_config['Other'];

// Get theme colors
$theme_colors = getThemeColors();
$primary_color = $theme_colors['primary_color'] ?? '#0056A3';
$accent_color = $theme_colors['accent_color'] ?? '#00A89D';
?>

<style>
:root {
    --primary-blue: <?= $primary_color ?>;
    --medical-teal: <?= $accent_color ?>;
    --program-color: <?= $config['color'] ?>;
    --dark-gray: #2D3748;
    --medium-gray: #718096;
    --light-gray: #F8F9FA;
    --white: #FFFFFF;
    --shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    --shadow-lg: 0 10px 25px rgba(0, 0, 0, 0.1);
    --border-radius: 8px;
}

/* Hero Section */
.program-hero {
    background: linear-gradient(135deg, var(--program-color), var(--medical-teal));
    color: var(--white);
    padding: 100px 0 80px;
    position: relative;
}

.program-hero::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    opacity: 0.3;
}

.program-hero-content {
    position: relative;
    z-index: 2;
}

.program-badge {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    background: rgba(255, 255, 255, 0.2);
    padding: 10px 20px;
    border-radius: 30px;
    margin-bottom: 20px;
    font-size: 0.9rem;
}

.program-hero h1 {
    font-size: 3rem;
    margin-bottom: 15px;
    font-weight: 700;
}

.program-hero p {
    font-size: 1.2rem;
    opacity: 0.9;
    max-width: 700px;
}

.hero-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 30px;
    margin-top: 30px;
}

.hero-meta-item {
    display: flex;
    align-items: center;
    gap: 10px;
    background: rgba(255, 255, 255, 0.15);
    padding: 12px 20px;
    border-radius: var(--border-radius);
}

.hero-meta-item i {
    font-size: 1.3rem;
}

.hero-meta-text {
    display: flex;
    flex-direction: column;
}

.hero-meta-label {
    font-size: 0.75rem;
    opacity: 0.8;
    text-transform: uppercase;
}

.hero-meta-value {
    font-weight: 600;
    font-size: 1.1rem;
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
    flex-wrap: wrap;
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

/* Content Layout */
.program-content {
    padding: 60px 0;
    background: var(--light-gray);
}

.content-grid {
    display: grid;
    grid-template-columns: 1fr 350px;
    gap: 40px;
}

/* Main Content */
.main-content {
    background: var(--white);
    border-radius: var(--border-radius);
    padding: 40px;
    box-shadow: var(--shadow);
}

.content-section {
    margin-bottom: 40px;
}

.content-section:last-child {
    margin-bottom: 0;
}

.content-section h3 {
    color: var(--program-color);
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid var(--light-gray);
    display: flex;
    align-items: center;
    gap: 10px;
}

.content-section h3 i {
    font-size: 1.2rem;
}

.content-section p {
    color: var(--dark-gray);
    line-height: 1.8;
    margin-bottom: 15px;
}

.content-section ul {
    list-style: none;
    padding: 0;
    margin: 0;
}

.content-section ul li {
    padding: 10px 0 10px 30px;
    position: relative;
    color: var(--dark-gray);
    border-bottom: 1px solid #f0f0f0;
}

.content-section ul li:last-child {
    border-bottom: none;
}

.content-section ul li::before {
    content: '\f00c';
    font-family: 'Font Awesome 6 Free';
    font-weight: 900;
    position: absolute;
    left: 0;
    color: var(--medical-teal);
}

/* Sidebar */
.sidebar {
    display: flex;
    flex-direction: column;
    gap: 25px;
}

.sidebar-card {
    background: var(--white);
    border-radius: var(--border-radius);
    padding: 30px;
    box-shadow: var(--shadow);
}

.sidebar-card h4 {
    color: var(--dark-gray);
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid var(--light-gray);
}

.apply-card {
    background: linear-gradient(135deg, var(--program-color), var(--medical-teal));
    color: var(--white);
}

.apply-card h4 {
    color: var(--white);
    border-color: rgba(255, 255, 255, 0.2);
}

.apply-card p {
    margin-bottom: 20px;
    opacity: 0.9;
}

.apply-card .btn {
    display: block;
    width: 100%;
    padding: 15px;
    text-align: center;
    background: var(--white);
    color: var(--program-color);
    border-radius: var(--border-radius);
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s ease;
}

.apply-card .btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
}

.info-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.info-list li {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 12px 0;
    border-bottom: 1px solid #f0f0f0;
}

.info-list li:last-child {
    border-bottom: none;
}

.info-list i {
    color: var(--program-color);
    margin-top: 3px;
    width: 20px;
    text-align: center;
}

.info-list span {
    color: var(--dark-gray);
}

/* Related Programs */
.related-card h4 {
    display: flex;
    align-items: center;
    gap: 10px;
}

.related-program {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px 0;
    border-bottom: 1px solid #f0f0f0;
    text-decoration: none;
    color: inherit;
    transition: all 0.3s ease;
}

.related-program:last-child {
    border-bottom: none;
}

.related-program:hover {
    padding-left: 10px;
}

.related-icon {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    background: var(--light-gray);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--program-color);
}

.related-info h5 {
    margin: 0 0 5px 0;
    color: var(--dark-gray);
    font-size: 1rem;
}

.related-info span {
    font-size: 0.85rem;
    color: var(--medium-gray);
}

/* CTA Section */
.cta-section {
    padding: 80px 0;
    background: var(--white);
}

.cta-box {
    background: linear-gradient(135deg, var(--primary-blue), var(--medical-teal));
    border-radius: var(--border-radius);
    padding: 50px;
    text-align: center;
    color: var(--white);
    max-width: 800px;
    margin: 0 auto;
}

.cta-box h3 {
    font-size: 2rem;
    margin-bottom: 15px;
}

.cta-box p {
    font-size: 1.1rem;
    opacity: 0.9;
    margin-bottom: 30px;
}

.cta-buttons {
    display: flex;
    justify-content: center;
    gap: 15px;
    flex-wrap: wrap;
}

.cta-buttons .btn {
    padding: 15px 30px;
    border-radius: var(--border-radius);
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s ease;
}

.btn-white {
    background: var(--white);
    color: var(--primary-blue);
}

.btn-white:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
}

.btn-outline-white {
    background: transparent;
    border: 2px solid var(--white);
    color: var(--white);
}

.btn-outline-white:hover {
    background: var(--white);
    color: var(--primary-blue);
}

/* Responsive */
@media (max-width: 1024px) {
    .content-grid {
        grid-template-columns: 1fr;
    }
    .program-hero h1 {
        font-size: 2.5rem;
    }
}

@media (max-width: 768px) {
    .program-hero {
        padding: 80px 0 60px;
    }
    .program-hero h1 {
        font-size: 2rem;
    }
    .hero-meta {
        gap: 15px;
    }
    .hero-meta-item {
        padding: 10px 15px;
    }
    .main-content {
        padding: 25px;
    }
    .sidebar-card {
        padding: 25px;
    }
}
</style>

<!-- Breadcrumb -->
<section class="breadcrumb-section">
    <div class="container">
        <ul class="breadcrumb">
            <li><a href="<?= asset('') ?>">Home</a> <i class="fas fa-chevron-right" style="font-size: 0.7rem; color: #cbd5e1;"></i></li>
            <li><a href="<?= asset('pages/academics.php') ?>">Academics</a> <i class="fas fa-chevron-right" style="font-size: 0.7rem; color: #cbd5e1;"></i></li>
            <li><a href="<?= asset('pages/programs.php') ?>">Programs</a> <i class="fas fa-chevron-right" style="font-size: 0.7rem; color: #cbd5e1;"></i></li>
            <li><?= htmlspecialchars($program['program_name']) ?></li>
        </ul>
    </div>
</section>

<!-- Program Hero -->
<section class="program-hero">
    <div class="container">
        <div class="program-hero-content">
            <div class="program-badge">
                <i class="fas <?= $config['icon'] ?>"></i>
                <span><?= htmlspecialchars($config['label'] ?? $type) ?></span>
            </div>
            <h1><?= htmlspecialchars($program['program_name']) ?></h1>
            <p><?= htmlspecialchars(substr($program['description'] ?? 'Comprehensive medical education program designed for excellence.', 0, 200)) ?></p>
            
            <div class="hero-meta">
                <?php if (!empty($program['duration_years'])): ?>
                <div class="hero-meta-item">
                    <i class="fas fa-clock"></i>
                    <div class="hero-meta-text">
                        <span class="hero-meta-label">Duration</span>
                        <span class="hero-meta-value"><?= htmlspecialchars($program['duration_years']) ?> Years</span>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($program['seats'])): ?>
                <div class="hero-meta-item">
                    <i class="fas fa-users"></i>
                    <div class="hero-meta-text">
                        <span class="hero-meta-label">Total Seats</span>
                        <span class="hero-meta-value"><?= htmlspecialchars($program['seats']) ?></span>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($program['department'])): ?>
                <div class="hero-meta-item">
                    <i class="fas fa-building"></i>
                    <div class="hero-meta-text">
                        <span class="hero-meta-label">Department</span>
                        <span class="hero-meta-value"><?= htmlspecialchars($program['department']) ?></span>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($program['program_code'])): ?>
                <div class="hero-meta-item">
                    <i class="fas fa-tag"></i>
                    <div class="hero-meta-text">
                        <span class="hero-meta-label">Program Code</span>
                        <span class="hero-meta-value"><?= htmlspecialchars($program['program_code']) ?></span>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Program Content -->
<section class="program-content">
    <div class="container">
        <div class="content-grid">
            <!-- Main Content -->
            <div class="main-content">
                <!-- About Program -->
                <div class="content-section">
                    <h3><i class="fas fa-info-circle"></i> About This Program</h3>
                    <p><?= nl2br(htmlspecialchars($program['description'] ?? 'This comprehensive program provides students with the knowledge and practical skills needed for a successful career in healthcare. Our experienced faculty and state-of-the-art facilities ensure that graduates are well-prepared to meet the challenges of modern medicine.')) ?></p>
                </div>
                
                <!-- Eligibility -->
                <?php if (!empty($program['eligibility'])): ?>
                <div class="content-section">
                    <h3><i class="fas fa-user-check"></i> Eligibility Criteria</h3>
                    <p><?= nl2br(htmlspecialchars($program['eligibility'])) ?></p>
                </div>
                <?php else: ?>
                <div class="content-section">
                    <h3><i class="fas fa-user-check"></i> Eligibility Criteria</h3>
                    <ul>
                        <li>Completed higher secondary education (10+2) with Science stream</li>
                        <li>Minimum 50% aggregate marks in Physics, Chemistry, and Biology</li>
                        <li>Valid entrance exam score (as per regulations)</li>
                        <li>Age requirement as per university guidelines</li>
                        <li>Medical fitness certificate</li>
                    </ul>
                </div>
                <?php endif; ?>
                
                <!-- Key Features -->
                <div class="content-section">
                    <h3><i class="fas fa-star"></i> Key Features</h3>
                    <ul>
                        <li>Integrated curriculum with early clinical exposure</li>
                        <li>Experienced faculty from leading medical institutions</li>
                        <li>State-of-the-art simulation labs and modern equipment</li>
                        <li>Hands-on training at affiliated teaching hospital</li>
                        <li>Research opportunities and publication support</li>
                        <li>International exchange programs and collaborations</li>
                        <li>Career counseling and placement assistance</li>
                    </ul>
                </div>
                
                <!-- Career Opportunities -->
                <div class="content-section">
                    <h3><i class="fas fa-briefcase"></i> Career Opportunities</h3>
                    <ul>
                        <li>Clinical practice in hospitals and healthcare facilities</li>
                        <li>Specialization and super-specialization opportunities</li>
                        <li>Research and academic positions</li>
                        <li>Healthcare administration and management</li>
                        <li>Public health and policy roles</li>
                        <li>Medical consulting and advisory positions</li>
                    </ul>
                </div>
            </div>
            
            <!-- Sidebar -->
            <div class="sidebar">
                <!-- Apply Card -->
                <div class="sidebar-card apply-card">
                    <h4>Ready to Apply?</h4>
                    <p>Begin your journey in medical education. Apply now for the upcoming academic session.</p>
                    <a href="<?= asset('pages/admissions.php?program=' . $program['id']) ?>" class="btn">Apply Now</a>
                </div>
                
                <!-- Quick Info -->
                <div class="sidebar-card">
                    <h4>Quick Information</h4>
                    <ul class="info-list">
                        <li><i class="fas fa-calendar-alt"></i> <span>Academic Year: 2024-25</span></li>
                        <li><i class="fas fa-file-alt"></i> <span>Application Status: Open</span></li>
                        <li><i class="fas fa-calendar-check"></i> <span>Classes Start: August 2024</span></li>
                        <li><i class="fas fa-globe"></i> <span>Mode: Full-time On-campus</span></li>
                        <li><i class="fas fa-certificate"></i> <span>Recognition: NMC/University Approved</span></li>
                    </ul>
                </div>
                
                <!-- Related Programs -->
                <?php if (count($related_programs) > 0): ?>
                <div class="sidebar-card related-card">
                    <h4><i class="fas fa-graduation-cap"></i> Related Programs</h4>
                    <?php foreach ($related_programs as $rel): 
                        $rel_config = $program_type_config[$rel['program_type']] ?? $program_type_config['Other'];
                    ?>
                    <a href="<?= asset('pages/program-details.php?id=' . $rel['id']) ?>" class="related-program">
                        <div class="related-icon">
                            <i class="fas <?= $rel_config['icon'] ?>"></i>
                        </div>
                        <div class="related-info">
                            <h5><?= htmlspecialchars($rel['program_name']) ?></h5>
                            <span><?= htmlspecialchars($rel['duration_years'] ?? '') ?> Years</span>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <!-- Contact -->
                <div class="sidebar-card">
                    <h4>Have Questions?</h4>
                    <ul class="info-list">
                        <li><i class="fas fa-phone"></i> <span>+977-XX-XXXXXXX</span></li>
                        <li><i class="fas fa-envelope"></i> <span>admissions@example.com</span></li>
                        <li><i class="fas fa-clock"></i> <span>Mon-Fri: 9AM-5PM</span></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="cta-section">
    <div class="container">
        <div class="cta-box">
            <h3>Start Your Medical Journey Today</h3>
            <p>Join thousands of successful healthcare professionals who began their careers here.</p>
            <div class="cta-buttons">
                <a href="<?= asset('pages/admissions.php?program=' . $program['id']) ?>" class="btn btn-white">Apply Now</a>
                <a href="<?= asset('pages/contact-us.php') ?>" class="btn btn-outline-white">Contact Us</a>
            </div>
        </div>
    </div>
</section>

<?php
// End college layout
endCollegeLayout();
?>
