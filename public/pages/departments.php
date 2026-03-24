<?php
/**
 * Departments Listing Page
 * Display all clinical departments with modern professional styling
 */

// Include initial setup for common includes and configurations
include_once '../includes/initial.php';

// Page specific variables
$current_page = 'departments';

// Get SEO data from database
$page_seo = generatePageSEO('departments');
$page_title = $page_seo['title'] ?: 'Medical Departments - ' . getSystemSetting('hospital_name', 'hospital', 'MediQ BNH Hospital');
$page_description = $page_seo['description'] ?: 'Explore our comprehensive range of medical departments and specialties - Expert healthcare services across all medical disciplines.';

// Include modern header
include_once '../includes/header.php';

// Include content helper for dynamic content management
include_once '../includes/content_helper.php';

// Fetch department pages from website_pages table
try {
    $pdo = getDatabaseConnection();
    
    // Get all department pages regardless of template
    $stmt = $pdo->prepare("
        SELECT 
            wp.id,
            wp.title,
            wp.slug,
            wp.page_type,
            wp.template,
            wp.featured_image,
            wp.cover_image,
            wp.excerpt,
            wp.seo_description,
            wp.status,
            wp.created_at,
            wp.updated_at
        FROM website_pages wp
        WHERE wp.page_type = 'department'
        AND wp.status = 'active'
        ORDER BY wp.title ASC
    ");
    $stmt->execute();
    $departments = $stmt->fetchAll();
    
    // Get additional content for each department
    foreach ($departments as &$dept) {
        $content_stmt = $pdo->prepare("SELECT field_name, field_value FROM page_contents WHERE page_id = ?");
        $content_stmt->execute([$dept['id']]);
        $fields = $content_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($fields as $field) {
            $dept[$field['field_name']] = $field['field_value'];
        }
    }
    
    $total_departments = count($departments);
    
    // Get total doctor count
    $doctor_stmt = $pdo->query("SELECT COUNT(DISTINCT id) as total FROM employees WHERE status = 'active' AND is_doctor = 1");
    $total_doctors = $doctor_stmt->fetch()['total'] ?? 0;
    
} catch (Exception $e) {
    $departments = [];
    $total_departments = 0;
    $total_doctors = 0;
    error_log("Error fetching departments: " . $e->getMessage());
}

// Hero Section Configuration
$hero_config = [
    'badge_icon' => 'fas fa-hospital',
    'badge_text' => $total_departments . ' Departments',
    'title' => getContent('departments_hero_title', 'Our Medical Departments'),
    'subtitle' => getContent('departments_hero_subtitle', 'Comprehensive Healthcare Services Across All Medical Specialties')
];

// Include Hero Component
include_once '../includes/components/hero-section.php';
?>

<style>
/* Floating Elements Animation */
@keyframes float {
    0%, 100% { transform: translate(0, 0) rotate(0deg); }
    25% { transform: translate(10px, -20px) rotate(5deg); }
    50% { transform: translate(-5px, -10px) rotate(-5deg); }
    75% { transform: translate(-15px, 5px) rotate(3deg); }
}

@keyframes floatReverse {
    0%, 100% { transform: translate(0, 0) rotate(0deg); }
    25% { transform: translate(-10px, 20px) rotate(-5deg); }
    50% { transform: translate(5px, 10px) rotate(5deg); }
    75% { transform: translate(15px, -5px) rotate(-3deg); }
}

@keyframes pulse {
    0%, 100% { transform: scale(1); opacity: 0.5; }
    50% { transform: scale(1.05); opacity: 0.8; }
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes shimmer {
    0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
    100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
}

/* Departments Section Styles */
.departments-section {
    background: #f8f9fa;
    position: relative;
    overflow: hidden;
    padding: 80px 0;
}

/* Floating Background Elements */
.floating-elements {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    overflow: hidden;
    pointer-events: none;
    z-index: 0;
}

.floating-shape {
    position: absolute;
    opacity: 0.1;
}

.floating-shape.circle {
    border-radius: 50%;
    background: var(--db-primary);
}

.floating-shape.square {
    background: var(--db-secondary);
    border-radius: 20px;
}

.floating-shape.triangle {
    width: 0;
    height: 0;
    border-left: 50px solid transparent;
    border-right: 50px solid transparent;
    border-bottom: 86px solid var(--medical-accent);
    background: transparent;
}

.floating-shape.cross {
    background: var(--medical-primary);
    clip-path: polygon(40% 0%, 60% 0%, 60% 40%, 100% 40%, 100% 60%, 60% 60%, 60% 100%, 40% 100%, 40% 60%, 0% 60%, 0% 40%, 40% 40%);
}

.shape-1 { width: 100px; height: 100px; top: 10%; left: 5%; animation: float 20s infinite ease-in-out; }
.shape-2 { width: 80px; height: 80px; top: 60%; right: 8%; animation: floatReverse 15s infinite ease-in-out; }
.shape-3 { width: 60px; height: 60px; top: 30%; right: 15%; animation: float 18s infinite ease-in-out 2s; }
.shape-4 { width: 90px; height: 90px; bottom: 15%; left: 12%; animation: floatReverse 22s infinite ease-in-out 1s; }
.shape-5 { width: 70px; height: 70px; top: 50%; left: 40%; animation: pulse 10s infinite ease-in-out; }
.shape-6 { width: 100px; height: 100px; top: 20%; left: 60%; animation: float 25s infinite ease-in-out 3s; }
.shape-7 { width: 50px; height: 50px; bottom: 30%; right: 25%; animation: floatReverse 16s infinite ease-in-out 2s; }
.shape-8 { width: 85px; height: 85px; top: 70%; left: 30%; animation: float 20s infinite ease-in-out 4s; }

.departments-content {
    position: relative;
    z-index: 2;
}

.section-header {
    text-align: center;
    margin-bottom: 60px;
    animation: fadeInUp 0.8s ease;
}

.section-header h2 {
    font-size: 3.5rem;
    font-weight: 900;
    color: var(--db-primary);
    margin-bottom: 20px;
    letter-spacing: -1px;
    position: relative;
    display: inline-block;
}

.section-header h2::after {
    content: '';
    position: absolute;
    bottom: -15px;
    left: 50%;
    transform: translateX(-50%);
    width: 80px;
    height: 4px;
    background: var(--db-primary);
    border-radius: 2px;
}

.section-header p {
    font-size: 1.3rem;
    color: #555;
    max-width: 700px;
    margin: 30px auto 0;
    line-height: 1.6;
}

/* Department Grid */
.departments-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 35px;
}

/* Department Card */
.department-card {
    background: #fff;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(0,0,0,0.08);
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    position: relative;
    animation: fadeInUp 0.6s ease backwards;
    height: 100%;
    display: flex;
    flex-direction: column;
}

.department-card:nth-child(1) { animation-delay: 0.1s; }
.department-card:nth-child(2) { animation-delay: 0.2s; }
.department-card:nth-child(3) { animation-delay: 0.3s; }
.department-card:nth-child(4) { animation-delay: 0.4s; }
.department-card:nth-child(5) { animation-delay: 0.5s; }
.department-card:nth-child(6) { animation-delay: 0.6s; }
.department-card:nth-child(7) { animation-delay: 0.7s; }
.department-card:nth-child(8) { animation-delay: 0.8s; }
.department-card:nth-child(9) { animation-delay: 0.9s; }

.department-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 5px;
    background: var(--db-primary);
    transform: scaleX(0);
    transform-origin: left;
    transition: transform 0.4s ease;
}

.department-card:hover::before {
    transform: scaleX(1);
}

.department-card:hover {
    box-shadow: 0 25px 60px rgba(0,0,0,0.15);
    transform: translateY(-10px);
}

/* Department Image */
.department-image {
    width: 100%;
    height: 280px;
    position: relative;
    overflow: hidden;
    background: #f0f2f5;
}

.department-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: all 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    filter: grayscale(0%);
}

.department-card:hover .department-image img {
    transform: scale(1.15) rotate(2deg);
    filter: brightness(1.1);
}

.department-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(var(--db-primary-rgb, 15, 71, 124), 0.9);
    opacity: 0;
    transition: all 0.4s ease;
    display: flex;
    align-items: flex-end;
    padding: 30px;
}

.department-card:hover .department-overlay {
    opacity: 1;
}

.overlay-content {
    width: 100%;
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.overlay-title {
    color: white;
    font-size: 1.4rem;
    font-weight: 800;
    margin: 0;
    transform: translateY(20px);
    transition: transform 0.4s ease;
}

.department-card:hover .overlay-title {
    transform: translateY(0);
}

/* Department Icon (fallback when no image) */
.department-icon {
    width: 100%;
    height: 280px;
    background: var(--db-primary);
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: hidden;
}

.department-icon::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 200%;
    height: 200%;
    background: rgba(255,255,255,0.1);
    transform: rotate(45deg);
    animation: shimmer 3s infinite;
}

.department-icon i {
    font-size: 4rem;
    color: white;
    z-index: 1;
}

/* Department Body */
.department-body {
    padding: 30px;
    flex: 1;
    display: flex;
    flex-direction: column;
}

/* Department Info */
.department-info {
    flex: 1;
    display: flex;
    flex-direction: column;
}

.department-info h3 {
    font-size: 1.5rem;
    font-weight: 800;
    margin-bottom: 15px;
    line-height: 1.3;
}

.department-title-link {
    color: #1a1a1a;
    text-decoration: none;
    transition: color 0.3s ease;
}

.department-title-link:hover {
    color: var(--medical-primary);
    text-decoration: none;
}

.department-short-name {
    display: inline-block;
    font-size: 0.85rem;
    font-weight: 500;
    color: var(--medical-secondary);
    background: var(--medical-primary-light);
    padding: 4px 12px;
    border-radius: 20px;
    margin-bottom: 15px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.department-description {
    color: var(--text-secondary);
    font-size: 0.95rem;
    line-height: 1.7;
    margin-bottom: 20px;
    min-height: 60px;
}

/* Department Stats */
.department-stats {
    display: flex;
    gap: 20px;
    padding: 15px 0;
    border-top: 1px solid var(--border-light);
    margin-top: 20px;
}

.stat-item {
    display: flex;
    align-items: center;
    gap: 8px;
    color: var(--text-secondary);
    font-size: 0.9rem;
}

.stat-item i {
    color: var(--medical-primary);
    font-size: 1rem;
}

.stat-value {
    font-weight: 600;
    color: var(--medical-primary);
}

/* Department Actions */
.department-actions {
    display: flex;
    gap: 10px;
    margin-top: 20px;
}

.btn-view-dept {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: white;
    background: rgba(255, 255, 255, 0.2);
    padding: 10px 24px;
    border-radius: 30px;
    text-decoration: none;
    font-weight: 700;
    font-size: 0.85rem;
    transition: all 0.4s ease;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.3);
    align-self: flex-start;
    opacity: 0;
    transform: translateY(20px);
}

.department-card:hover .btn-view-dept {
    opacity: 1;
    transform: translateY(0);
}

.btn-view-dept:hover {
    gap: 12px;
    background: rgba(255, 255, 255, 0.3);
    color: white;
    text-decoration: none;
}

.btn-view-dept i {
    transition: transform 0.3s ease;
}

.btn-view-dept:hover i {
    transform: translateX(5px);
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 80px 20px;
}

.empty-state i {
    font-size: 4rem;
    color: var(--border-light);
    margin-bottom: 20px;
    opacity: 0.5;
}

.empty-state h3 {
    font-size: 1.5rem;
    color: var(--text-secondary);
    margin-bottom: 10px;
}

.empty-state p {
    color: var(--text-secondary);
    opaci15px;
    right: 15px;
    font-size: 0.75rem;
    padding: 6px 14px;
    border-radius: 20px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    background: rgba(255, 255, 255, 0.95);
    color: var(--medical-primary);
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
    z-index: 2;
}

.dept-type-clinical {
    background: rgba(255, 255, 255, 0.95);
    color: var(--medical-primary);
}

.dept-type-ward {
    background: rgba(255, 255, 255, 0.95);
    color: var(--medical-secondaryvar(--success-rgb), 0.1);
    color: var(--success);
}

.dept-type-ward {
    background: rgba(var(--info-rgb), 0.1);
    color: var(--info);
}

/* Responsive Design */
@media (max-width: 992px) {
    .departments-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 25px;
    }
    
    .section-header h2 {
        font-size: 2.8rem;
    }
    
    .floating-shape {
        display: none;
    }
}

@media (max-width: 768px) {
    .departments-section {
        padding: 60px 0;
    }
    
    .departments-grid {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    
    .section-header {
        margin-bottom: 40px;
    }
    
    .section-header h2 {
        font-size: 2.2rem;
        letter-spacing: -0.5px;
    }
    
    .section-header p {
        font-size: 1.1rem;
    }
    
    .department-image,
    .department-icon {
        height: 240px;
    }
    
    .department-icon i {
        font-size: 3.5rem;
    }
    
    .department-body {
        padding: 25px;
    }
    
    .department-info h3 {
        font-size: 1.3rem;
    }
    
    .department-description {
        font-size: 0.9rem;
    }
    
    .overlay-title {
        font-size: 1.2rem;
    }
    
    .btn-view-dept {
        font-size: 0.8rem;
        padding: 8px 20px;
    }
}

@media (max-width: 576px) {
    .section-header h2 {
        font-size: 1.8rem;
    }
    
    .section-header p {
        font-size: 1rem;
    }
    
    .department-image,
    .department-icon {
        height: 200px;
    }
    
    .department-icon i {
        font-size: 3rem;
    }
    
    .department-body {
        padding: 20px;
    }
    
    .department-short-name {
        font-size: 0.75rem;
        padding: 3px 10px;
    }
}
</style>

<!-- Departments Section -->
<section class="departments-section">
    <!-- Floating Elements -->
    <div class="floating-elements">
        <div class="floating-shape circle shape-1"></div>
        <div class="floating-shape square shape-2"></div>
        <div class="floating-shape triangle shape-3"></div>
        <div class="floating-shape cross shape-4"></div>
        <div class="floating-shape circle shape-5"></div>
        <div class="floating-shape square shape-6"></div>
        <div class="floating-shape triangle shape-7"></div>
        <div class="floating-shape circle shape-8"></div>
    </div>
    
    <div class="container departments-content">
        <div class="section-header">
            <h2><?php echo getContent('departments_main_title', 'Our Medical Departments'); ?></h2>
            <p><?php echo getContent('departments_main_description', 'We offer comprehensive healthcare services across multiple medical specialties, staffed by experienced healthcare professionals dedicated to providing excellent patient care.'); ?></p>
        </div>
        
        <?php if (!empty($departments)): ?>
        <div class="departments-grid">
            <?php foreach ($departments as $dept): 
                // Determine department icon based on name/type
                $icon = 'fa-hospital';
                $dept_name = $dept['dept_name'] ?? $dept['title'];
                $dept_name_lower = strtolower($dept_name);
                
                if (strpos($dept_name_lower, 'cardio') !== false) $icon = 'fa-heartbeat';
                elseif (strpos($dept_name_lower, 'neuro') !== false) $icon = 'fa-brain';
                elseif (strpos($dept_name_lower, 'ortho') !== false || strpos($dept_name_lower, 'bone') !== false) $icon = 'fa-bone';
                elseif (strpos($dept_name_lower, 'pediatric') !== false || strpos($dept_name_lower, 'child') !== false) $icon = 'fa-baby';
                elseif (strpos($dept_name_lower, 'surgery') !== false || strpos($dept_name_lower, 'surgical') !== false) $icon = 'fa-user-md';
                elseif (strpos($dept_name_lower, 'emergency') !== false) $icon = 'fa-ambulance';
                elseif (strpos($dept_name_lower, 'radiology') !== false || strpos($dept_name_lower, 'imaging') !== false) $icon = 'fa-x-ray';
                elseif (strpos($dept_name_lower, 'laboratory') !== false || strpos($dept_name_lower, 'lab') !== false) $icon = 'fa-flask';
                elseif (strpos($dept_name_lower, 'gynaec') !== false || strpos($dept_name_lower, 'obstetric') !== false) $icon = 'fa-female';
                elseif (strpos($dept_name_lower, 'dental') !== false) $icon = 'fa-tooth';
                elseif (strpos($dept_name_lower, 'eye') !== false || strpos($dept_name_lower, 'ophthalm') !== false) $icon = 'fa-eye';
                elseif (strpos($dept_name_lower, 'ent') !== false || strpos($dept_name_lower, 'ear') !== false) $icon = 'fa-ear-listen';
                elseif (strpos($dept_name_lower, 'dermat') !== false || strpos($dept_name_lower, 'skin') !== false) $icon = 'fa-hand-dots';
                elseif (strpos($dept_name_lower, 'psychiat') !== false || strpos($dept_name_lower, 'mental') !== false) $icon = 'fa-head-side-virus';
                elseif (strpos($dept_name_lower, 'oncology') !== false || strpos($dept_name_lower, 'cancer') !== false) $icon = 'fa-ribbon';
                elseif (strpos($dept_name_lower, 'urology') !== false) $icon = 'fa-kidneys';
                elseif (strpos($dept_name_lower, 'gastro') !== false || strpos($dept_name_lower, 'digest') !== false) $icon = 'fa-stomach';
                elseif (strpos($dept_name_lower, 'pulmon') !== false || strpos($dept_name_lower, 'respiratory') !== false) $icon = 'fa-lungs';
                elseif (strpos($dept_name_lower, 'endocrin') !== false) $icon = 'fa-syringe';
                elseif (strpos($dept_name_lower, 'nephro') !== false || strpos($dept_name_lower, 'kidney') !== false) $icon = 'fa-kidneys';
                elseif (strpos($dept_name_lower, 'anesthes') !== false) $icon = 'fa-vial';
                elseif (strpos($dept_name_lower, 'pathology') !== false) $icon = 'fa-microscope';
                elseif (strpos($dept_name_lower, 'icu') !== false || strpos($dept_name_lower, 'intensive') !== false) $icon = 'fa-hospital-user';
                elseif (strpos($dept_name_lower, 'physiotherapy') !== false || strpos($dept_name_lower, 'rehab') !== false) $icon = 'fa-person-walking';
                
                // Get description from excerpt, seo_description, or dept_description
                $description = $dept['excerpt'] ?? $dept['seo_description'] ?? $dept['dept_description'] ?? 'Professional medical care and treatment services';
                
                // Get department short name
                $short_name = $dept['dept_short_name'] ?? '';
                
                // Get featured image or cover image
                $dept_image = null;
                if (!empty($dept['featured_image'])) {
                    $dept_image = $dept['featured_image'];
                } elseif (!empty($dept['cover_image'])) {
                    $dept_image = $dept['cover_image'];
                }
                
                // Count services if available
                $service_count = 0;
                if (!empty($dept['service_names'])) {
                    $services = json_decode($dept['service_names'], true);
                    if (is_array($services)) {
                        $service_count = count($services);
                    }
                }
            ?>
            <div class="department-card">
                
                <?php if ($dept_image): ?>
                <div class="department-image">
                    <img src="<?php echo asset($dept_image); ?>" alt="<?php echo htmlspecialchars($dept_name); ?>">
                    <div class="department-overlay">
                        <div class="overlay-content">
                            <h3 class="overlay-title"><?php echo htmlspecialchars($dept_name); ?></h3>
                            <a href="<?php echo asset($dept['slug']); ?>" class="btn-view-dept">
                                <span>View Details</span>
                                <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="department-icon">
                    <i class="fas <?php echo $icon; ?>"></i>
                </div>
                <?php endif; ?>
                
                <div class="department-body">
                    <div class="department-info">
                        <h3>
                            <a href="<?php echo asset($dept['slug']); ?>" class="department-title-link">
                                <?php echo htmlspecialchars($dept_name); ?>
                            </a>
                        </h3>
                        
                        <?php if (!empty($short_name)): ?>
                        <span class="department-short-name"><?php echo htmlspecialchars($short_name); ?></span>
                        <?php endif; ?>
                        
                        <p class="department-description">
                            <?php echo htmlspecialchars(substr(strip_tags($description), 0, 120)) . (strlen(strip_tags($description)) > 120 ? '...' : ''); ?>
                        </p>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-hospital"></i>
            <h3>No Departments Available</h3>
            <p>We are currently updating our departments information. Please check back soon.</p>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php
// Include footer
include_once '../includes/footer.php';
?>
