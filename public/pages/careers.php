<?php
/**
 * Careers Page - Job Vacancies Listing
 * Public facing career/vacancy page with Hero Banner + List Style design
 */

// Include initial setup for common includes and configurations
include_once '../includes/initial.php';

// Include email helper for sending confirmation emails
require_once __DIR__ . '/../../includes/email_helper.php';

// Page specific variables
$current_page = 'careers';

// Handle resume submission form
$resume_success = '';
$resume_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_resume'])) {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $department = trim($_POST['department_id'] ?? '');
    $position = trim($_POST['position_id'] ?? '');
    $cover_message = trim($_POST['cover_message'] ?? '');
    
    if (!empty($full_name) && !empty($email) && !empty($phone) && !empty($department)) {
        try {
            $pdo = getDatabaseConnection();
            
            // Handle CV upload
            $cv_path = null;
            if (isset($_FILES['cv_file']) && $_FILES['cv_file']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = '../../uploads/resumes/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                $file_ext = pathinfo($_FILES['cv_file']['name'], PATHINFO_EXTENSION);
                $cv_filename = 'cv_' . time() . '_' . uniqid() . '.' . $file_ext;
                if (move_uploaded_file($_FILES['cv_file']['tmp_name'], $upload_dir . $cv_filename)) {
                    $cv_path = 'uploads/resumes/' . $cv_filename;
                }
            }
            
            // Handle Cover Letter upload
            $cover_letter_path = null;
            if (isset($_FILES['cover_letter']) && $_FILES['cover_letter']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = '../../uploads/resumes/';
                $file_ext = pathinfo($_FILES['cover_letter']['name'], PATHINFO_EXTENSION);
                $cl_filename = 'cl_' . time() . '_' . uniqid() . '.' . $file_ext;
                if (move_uploaded_file($_FILES['cover_letter']['tmp_name'], $upload_dir . $cl_filename)) {
                    $cover_letter_path = 'uploads/resumes/' . $cl_filename;
                }
            }
            
            // Get department ID from name
            $dept_id = null;
            if ($department !== 'other') {
                $deptStmt = $pdo->prepare("SELECT id FROM departments WHERE name = ?");
                $deptStmt->execute([$department]);
                $dept_id = $deptStmt->fetchColumn();
            }
            
            // Get position ID from name
            $pos_id = null;
            if ($position && $position !== 'other') {
                $posStmt = $pdo->prepare("SELECT id FROM positions WHERE position_name = ?");
                $posStmt->execute([$position]);
                $pos_id = $posStmt->fetchColumn();
            }
            
            // Insert into job_applications
            $stmt = $pdo->prepare("
                INSERT INTO job_applications (vacancy_id, department_id, position_id, full_name, email, phone, cv_path, cover_letter_path, cover_message, status, created_at)
                VALUES (NULL, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
            ");
            $stmt->execute([$dept_id, $pos_id, $full_name, $email, $phone, $cv_path, $cover_letter_path, $cover_message]);
            
            // Get the new application ID
            $applicationId = $pdo->lastInsertId();
            
            // Get department name for email
            $deptName = $department;
            if ($dept_id) {
                $deptStmt = $pdo->prepare("SELECT name FROM departments WHERE id = ?");
                $deptStmt->execute([$dept_id]);
                $deptName = $deptStmt->fetchColumn() ?: $department;
            }
            
            // Send confirmation email to applicant
            $emailResult = sendResumeSubmissionConfirmation([
                'full_name' => $full_name,
                'email' => $email,
                'department' => $deptName,
                'application_id' => $applicationId
            ]);
            
            // Log email result but don't fail if email fails
            if (!$emailResult['success']) {
                error_log("Failed to send resume confirmation email: " . $emailResult['message']);
            }
            
            $resume_success = 'Thank you! Your resume has been submitted successfully. We will contact you if there is a suitable opportunity.';
            
            // Add email confirmation note if email was sent
            if ($emailResult['success']) {
                $resume_success .= ' A confirmation email has been sent to your email address.';
            }
        } catch (Exception $e) {
            error_log('Resume submission error: ' . $e->getMessage());
            $resume_error = 'An error occurred while submitting your resume. Please try again.';
        }
    } else {
        $resume_error = 'Please fill in all required fields.';
    }
}

// Get SEO data from database
$page_seo = generatePageSEO('careers');
$page_title = $page_seo['title'] ?: 'Careers - Join Our Team';
$page_description = $page_seo['description'] ?: 'Explore career opportunities at our hospital. Join our team of dedicated healthcare professionals.';
$page_keywords = $page_seo['keywords'] ?: 'careers, jobs, healthcare jobs, hospital jobs, medical careers';
$canonical_url = $page_seo['canonical_url'];
$og_title = $page_seo['og_title'];
$og_description = $page_seo['og_description'];
$og_image = $page_seo['og_image'];
$robots_meta = $page_seo['robots_meta'];

// Include header with navigation
include_once '../includes/header.php';

// Fetch active vacancies from database
try {
    $pdo = getDatabaseConnection();
    
    // Fetch active vacancies with department and position info
    $stmt = $pdo->query("
        SELECT v.*, 
               d.name as department_name,
               p.position_name,
               (SELECT COUNT(*) FROM job_applications ja WHERE ja.vacancy_id = v.id) as applicants_count
        FROM vacancies v
        LEFT JOIN departments d ON v.department_id = d.id
        LEFT JOIN positions p ON v.position_id = p.id
        WHERE v.is_active = 1
        ORDER BY v.priority DESC, v.created_at DESC
    ");
    $vacancies = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get stats
    $totalOpenings = array_sum(array_column($vacancies, 'vacancies_count'));
    $totalPositions = count($vacancies);
    
    // Get unique departments for filter (from vacancies)
    $departments = array_unique(array_filter(array_column($vacancies, 'department_name')));
    
    // Get all departments from database for resume submission form
    $deptStmt = $pdo->query("SELECT name FROM departments ORDER BY name ASC");
    $allDepartments = $deptStmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Get all positions from database for resume submission form
    $posStmt = $pdo->query("SELECT position_name FROM positions WHERE is_active = 1 ORDER BY position_name ASC");
    $allPositions = $posStmt->fetchAll(PDO::FETCH_COLUMN);
    
} catch (Exception $e) {
    $vacancies = [];
    $totalOpenings = 0;
    $totalPositions = 0;
    $departments = [];
    $allDepartments = [];
    $allPositions = [];
    error_log("Error fetching vacancies: " . $e->getMessage());
}

// Helper functions
function formatEmploymentType($type) {
    $types = [
        'full_time' => 'Full Time',
        'part_time' => 'Part Time',
        'contract' => 'Contract',
        'temporary' => 'Temporary',
        'intern' => 'Internship'
    ];
    return $types[$type] ?? ucfirst(str_replace('_', ' ', $type));
}

function formatSalary($salary, $negotiable) {
    if ($negotiable) return 'Negotiable';
    if (!$salary) return 'Competitive';
    return 'Rs. ' . number_format($salary) . '/month';
}

function daysUntilDeadline($deadline) {
    if (!$deadline) return null;
    $now = new DateTime('today');
    $deadlineDate = new DateTime($deadline);
    $deadlineDate->setTime(23, 59, 59);
    
    if ($deadlineDate < $now) {
        return -1;
    }
    
    $diff = $now->diff($deadlineDate);
    return $diff->days;
}

// Get hospital settings for stats
$hospital_name = getSystemSetting('hospital_name', 'hospital', 'MediQ BNH Hospital');

// Hero Section Configuration
$hero_config = [
    'badge_icon' => 'fas fa-star',
    'badge_text' => 'Join Our Team',
    'title' => getContent('careers_hero_title', 'Build Your Career With Us'),
    'subtitle' => getContent('careers_hero_subtitle', 'Join our team of dedicated healthcare professionals. We offer competitive compensation, career growth opportunities, and a supportive work environment.'),
    'show_cta' => true,
    'cta_text' => 'Explore ' . $totalPositions . ' Position' . ($totalPositions != 1 ? 's' : ''),
    'cta_link' => '#jobListings',
    'cta_icon' => 'fas fa-briefcase'
];

// Include Hero Component
include_once '../includes/components/hero-section.php';
?>

<!-- Select2 CSS -->
<link rel="stylesheet" href="<?php echo asset('assets/css/select2.min.css'); ?>">

<style>
/* Career Page Specific Styles */

/* Select2 in Modal Fix */
.select2-container {
    width: 100% !important;
    z-index: 9999 !important;
}
.select2-container .select2-selection--single {
    height: 48px !important;
    border: 2px solid #e2e8f0 !important;
    border-radius: 10px !important;
    padding: 8px 12px !important;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 28px !important;
    color: #333 !important;
}
.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 46px !important;
}
.select2-container--default .select2-selection--single:focus,
.select2-container--default.select2-container--focus .select2-selection--single {
    border-color: var(--db-primary, #23458b) !important;
    box-shadow: 0 0 0 3px rgba(35, 69, 139, 0.1) !important;
}
.select2-dropdown {
    border: 2px solid #e2e8f0 !important;
    border-radius: 10px !important;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1) !important;
    z-index: 99999 !important;
}
.select2-container--default .select2-results__option--highlighted[aria-selected] {
    background-color: var(--db-primary, #23458b) !important;
}
.select2-search--dropdown .select2-search__field {
    padding: 8px 12px !important;
    border: 2px solid #e2e8f0 !important;
    border-radius: 8px !important;
}

/* Main Content Area - Fixed spacing */
.careers-page-content {
    padding: 40px 0 80px;
    background: #f8f9fa;
}

/* Search Bar Section */
.search-bar-section {
    background: white;
    padding: 25px 30px;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.06);
    margin-bottom: 30px;
}
.search-bar-section .search-input-wrapper {
    position: relative;
}
.search-bar-section .search-input-wrapper i {
    position: absolute;
    left: 20px;
    top: 50%;
    transform: translateY(-50%);
    color: #adb5bd;
    font-size: 18px;
}
.search-bar-section input[type="text"] {
    width: 100%;
    padding: 16px 20px 16px 55px;
    border: 2px solid #e9ecef;
    border-radius: 12px;
    font-size: 16px;
    transition: all 0.3s;
}
.search-bar-section input[type="text"]:focus {
    outline: none;
    border-color: var(--db-primary, #23458b);
    box-shadow: 0 0 0 4px rgba(35, 69, 139, 0.1);
}
.search-bar-section input[type="text"]::placeholder {
    color: #adb5bd;
}

/* Filter Sidebar */
.filter-sidebar {
    background: white;
    border-radius: 16px;
    padding: 25px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.06);
    position: sticky;
    top: 100px;
}
.filter-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-bottom: 20px;
    margin-bottom: 20px;
    border-bottom: 2px solid #f1f3f4;
}
.filter-header h5 {
    font-size: 1.1rem;
    font-weight: 700;
    color: #2d3436;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}
.filter-header h5 i {
    color: var(--db-primary, #23458b);
}
.clear-all-btn {
    color: var(--db-secondary, #ca2027);
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 5px;
    cursor: pointer;
}
.clear-all-btn:hover {
    text-decoration: underline;
    color: var(--db-secondary, #ca2027);
}

/* Filter Groups */
.filter-group {
    margin-bottom: 25px;
}
.filter-group-title {
    font-weight: 700;
    color: #2d3436;
    font-size: 14px;
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    gap: 8px;
}
.filter-group-title i {
    color: var(--db-primary, #23458b);
    width: 18px;
}

/* Checkbox List */
.checkbox-list {
    max-height: 220px;
    overflow-y: auto;
    padding-right: 10px;
}
.checkbox-list::-webkit-scrollbar {
    width: 5px;
}
.checkbox-list::-webkit-scrollbar-track {
    background: #f1f3f4;
    border-radius: 10px;
}
.checkbox-list::-webkit-scrollbar-thumb {
    background: var(--db-primary, #23458b);
    border-radius: 10px;
}
.checkbox-item {
    display: flex;
    align-items: center;
    padding: 10px 12px;
    margin-bottom: 6px;
    border-radius: 10px;
    cursor: pointer;
    transition: all 0.2s;
    background: #f8f9fa;
}
.checkbox-item:hover {
    background: rgba(35, 69, 139, 0.08);
}
.checkbox-item.checked {
    background: rgba(35, 69, 139, 0.12);
    border-left: 3px solid var(--db-primary, #23458b);
}
.checkbox-item input[type="checkbox"] {
    width: 18px;
    height: 18px;
    margin-right: 12px;
    accent-color: var(--db-primary, #23458b);
    cursor: pointer;
    flex-shrink: 0;
}
.checkbox-item label {
    margin: 0;
    font-size: 14px;
    color: #495057;
    cursor: pointer;
    flex: 1;
    font-weight: 500;
}
.checkbox-item.checked label {
    color: var(--db-primary, #23458b);
    font-weight: 600;
}

/* Results Header */
.results-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    flex-wrap: wrap;
    gap: 15px;
}
.results-header h4 {
    font-size: 1.4rem;
    font-weight: 700;
    color: #2d3436;
    margin: 0;
}
.results-count {
    background: var(--db-primary, #23458b);
    color: white;
    padding: 8px 18px;
    border-radius: 20px;
    font-size: 14px;
    font-weight: 600;
}

/* Mobile Toggle */
.mobile-filter-btn {
    display: none;
    width: 100%;
    background: var(--db-primary, #23458b);
    color: white;
    padding: 14px 25px;
    border-radius: 12px;
    font-weight: 600;
    border: none;
    margin-bottom: 20px;
    align-items: center;
    justify-content: center;
    gap: 10px;
}

.btn-career-search {
    background: var(--db-primary, var(--primary-color, #23458b));
    color: white;
    padding: 12px 35px;
    border-radius: 12px;
    font-weight: 600;
    border: none;
    transition: all 0.3s;
}
.btn-career-search:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(var(--primary-rgb, 35, 69, 139), 0.4);
    color: white;
}

/* Jobs Section - removed padding top since main section handles it */
.jobs-section {
    padding: 0 0 40px;
    background: transparent;
}
.section-header {
    margin-bottom: 40px;
}
.section-header h2 {
    font-size: 2rem;
    font-weight: 700;
    color: #2d3436;
    margin-bottom: 10px;
}
.section-header p {
    color: #636e72;
    font-size: 1.1rem;
}

/* Job Item - List Style with Image */
.job-item {
    background: white;
    border-radius: 16px;
    margin-bottom: 20px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    transition: all 0.3s ease;
    border-left: 5px solid transparent;
    overflow: hidden;
    display: flex;
    flex-direction: row;
}
.job-item:hover {
    border-left-color: var(--db-secondary, var(--secondary-color, #ca2027));
    transform: translateX(10px);
    box-shadow: 0 10px 40px rgba(0,0,0,0.1);
}
.job-image {
    width: 200px;
    min-height: 200px;
    flex-shrink: 0;
    background: var(--db-primary, var(--primary-color, #23458b));
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
.job-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s;
}
.job-item:hover .job-image img {
    transform: scale(1.1);
}
.job-image-placeholder {
    font-size: 4rem;
    color: rgba(255,255,255,0.3);
}
.job-content {
    flex: 1;
    padding: 25px 30px;
    display: flex;
    flex-direction: column;
}
.job-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 15px;
}
.job-title {
    font-size: 1.4rem;
    font-weight: 700;
    color: #2d3436;
    margin: 0 0 8px 0;
    transition: color 0.3s;
}
.job-item:hover .job-title {
    color: var(--db-primary, var(--primary-color, #23458b));
}
.job-department {
    font-size: 14px;
    color: var(--db-primary, var(--primary-color, #23458b));
    font-weight: 500;
}
.job-department i {
    margin-right: 6px;
}
.job-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.job-tag {
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.tag-urgent {
    background: rgba(202, 32, 39, 0.1);
    color: var(--db-secondary, var(--secondary-color, #ca2027));
}
.tag-type {
    background: rgba(35, 69, 139, 0.1);
    color: var(--db-primary, var(--primary-color, #23458b));
}
.tag-openings {
    background: rgba(29, 147, 21, 0.1);
    color: #1d9315;
}
.tag-salary {
    background: #fff3cd;
    color: #856404;
}
.job-description {
    color: #636e72;
    line-height: 1.7;
    margin-bottom: 15px;
    flex: 1;
}
.job-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 15px;
    border-top: 1px solid #eee;
    flex-wrap: nowrap;
    gap: 15px;
}
.job-deadline {
    font-size: 14px;
    color: #636e72;
    white-space: nowrap;
}
.job-deadline i {
    margin-right: 6px;
    color: var(--db-primary, var(--primary-color, #23458b));
}
.job-deadline.urgent {
    color: var(--db-secondary, var(--secondary-color, #ca2027));
    font-weight: 600;
}
.job-deadline.closed {
    color: #fff;
    background: #dc3545;
    padding: 4px 12px;
    border-radius: 20px;
    font-weight: 600;
}
.job-deadline.closed i {
    color: #fff;
}
.job-deadline.urgent i {
    color: var(--db-secondary, var(--secondary-color, #ca2027));
}
.apply-link {
    color: var(--db-primary, var(--primary-color, #23458b));
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s;
}
.apply-link:hover {
    color: var(--db-secondary, var(--secondary-color, #ca2027));
    gap: 12px;
}

/* No Jobs */
.no-jobs {
    text-align: center;
    padding: 80px 40px;
    background: white;
    border-radius: 20px;
    box-shadow: 0 5px 30px rgba(0,0,0,0.08);
}
.no-jobs i {
    font-size: 4rem;
    color: #dfe6e9;
    margin-bottom: 20px;
}
.no-jobs h3 {
    font-size: 1.5rem;
    color: #2d3436;
    margin-bottom: 10px;
}
.no-jobs p {
    color: #636e72;
    max-width: 400px;
    margin: 0 auto;
}

/* Why Join Section */
.why-join {
    padding: 80px 0;
    background: white;
}
.why-join h2 {
    text-align: center;
    font-size: 2rem;
    font-weight: 700;
    color: #2d3436;
    margin-bottom: 50px;
}
.benefit-card {
    text-align: center;
    padding: 35px 25px;
    border-radius: 20px;
    background: #f8f9fa;
    transition: all 0.3s;
    height: 100%;
}
.benefit-card:hover {
    background: var(--db-primary, var(--primary-color, #23458b));
    transform: translateY(-10px);
    box-shadow: 0 20px 40px rgba(35, 69, 139, 0.2);
}
.benefit-card .icon {
    width: 70px;
    height: 70px;
    margin: 0 auto 20px;
    background: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
}
.benefit-card .icon i {
    font-size: 1.8rem;
    color: var(--db-primary, var(--primary-color, #23458b));
}
.benefit-card:hover .icon {
    background: white;
}
.benefit-card h4 {
    font-size: 1.1rem;
    font-weight: 700;
    color: #2d3436;
    margin-bottom: 12px;
}
.benefit-card:hover h4 {
    color: white;
}
.benefit-card p {
    font-size: 14px;
    color: #636e72;
    line-height: 1.6;
    margin: 0;
}
.benefit-card:hover p {
    color: rgba(255,255,255,0.9);
}

/* Submit Resume CTA Section */
.submit-resume-cta {
    padding: 60px 0;
    background: var(--db-primary);
    color: white;
}

.submit-resume-cta h2 {
    font-size: 2.2rem;
    font-weight: 700;
    color: white !important;
    margin-bottom: 15px;
}

.submit-resume-cta p {
    font-size: 1.2rem;
    color: rgba(255,255,255,0.95) !important;
    margin-bottom: 30px;
}

.btn-submit-resume-modal {
    background: white;
    color: var(--db-primary, #23458b) !important;
    padding: 16px 40px;
    border: none;
    border-radius: 50px;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
}

.btn-submit-resume-modal:hover {
    transform: translateY(-3px);
    box-shadow: 0 15px 40px rgba(0,0,0,0.3);
}

/* Modal Styling */
.modal-content {
    border-radius: 20px;
    border: none;
}

.modal-header {
    background: var(--db-primary, #23458b);
    color: white;
    border-top-left-radius: 20px;
    border-top-right-radius: 20px;
    padding: 20px 30px;
}

.modal-header .modal-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: white !important;
}

.modal-header .close {
    color: white;
    opacity: 1;
    text-shadow: none;
    font-size: 1.5rem;
}

.modal-body {
    padding: 30px;
}

.resume-form .form-group {
    margin-bottom: 20px;
}

.resume-form label {
    display: block;
    font-weight: 600;
    color: #333;
    margin-bottom: 8px;
}

.resume-form .required {
    color: #dc3545;
}

.resume-form .form-control,
.resume-form .form-select {
    width: 100%;
    padding: 12px 16px;
    border: 2px solid #e2e8f0;
    border-radius: 10px;
    font-size: 1rem;
    transition: all 0.3s ease;
}

.resume-form .form-control:focus,
.resume-form .form-select:focus {
    border-color: var(--db-primary, #23458b);
    outline: none;
    box-shadow: 0 0 0 3px rgba(35, 69, 139, 0.1);
}

.resume-form textarea.form-control {
    resize: vertical;
    min-height: 100px;
}

.resume-form .form-text {
    font-size: 0.85rem;
    color: #6c757d;
    margin-top: 5px;
}

.modal-footer {
    padding: 20px 30px;
    border-top: 1px solid #e9ecef;
}

.modal-footer .btn-primary {
    background: var(--db-primary, #23458b);
    border: none;
    padding: 12px 30px;
    border-radius: 10px;
    font-weight: 600;
}

.modal-footer .btn-primary:hover {
    background: var(--db-secondary, #ca2027);
}

.modal-footer .btn-secondary {
    padding: 12px 30px;
    border-radius: 10px;
}

/* Responsive */
@media (max-width: 991px) {
    .mobile-filter-btn {
        display: flex;
    }
    .filter-sidebar {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 1050;
        border-radius: 0;
        overflow-y: auto;
        padding: 20px;
    }
    .filter-sidebar.show {
        display: block;
    }
    .close-mobile-filter {
        display: block;
        position: absolute;
        top: 15px;
        right: 20px;
        font-size: 28px;
        color: #636e72;
        background: none;
        border: none;
        cursor: pointer;
    }
    .submit-resume-cta h2 { font-size: 1.8rem; }
}
@media (max-width: 767px) {
    .job-item { flex-direction: row; }
    .job-image { width: 100px; min-height: 100px; max-height: none; min-width: 100px; }
    .job-image-placeholder { font-size: 2rem; }
    .job-content { padding: 12px; }
    .job-header { flex-direction: column; gap: 8px; margin-bottom: 8px; }
    .job-title { font-size: 0.95rem; margin-bottom: 2px; }
    .job-department { font-size: 11px; }
    .job-tags { gap: 4px; flex-wrap: wrap; }
    .job-tag { padding: 2px 6px; font-size: 9px; gap: 2px; }
    .job-description { display: none; }
    .job-footer { flex-direction: row; align-items: center; justify-content: space-between; padding-top: 8px; gap: 8px; }
    .job-deadline { font-size: 10px; }
    .apply-link { font-size: 11px; padding: 5px 10px; }
    .submit-resume-cta { padding: 40px 20px; }
    .submit-resume-cta h2 { font-size: 1.5rem; }
    .submit-resume-cta p { font-size: 1rem; }
    .careers-page-content { padding: 20px 0 40px; }
    .search-bar-section { padding: 15px; margin-bottom: 20px; }
}
</style>

<!-- Main Content Section -->
<section class="careers-page-content">
    <div class="container">
        <!-- Search Bar at Top -->
        <div class="search-bar-section">
            <div class="row align-items-center">
                <div class="col-12">
                    <div class="search-input-wrapper">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchInput" placeholder="Search jobs by title, keywords..." autocomplete="off">
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <!-- Left Sidebar - Filters -->
            <div class="col-lg-3">
                <!-- Mobile Toggle -->
                <button class="mobile-filter-btn" type="button" onclick="toggleMobileFilter()">
                    <i class="fas fa-filter"></i> Filter Options
                </button>
                
                <div class="filter-sidebar" id="filterSidebar">
                    <button class="close-mobile-filter d-lg-none" onclick="toggleMobileFilter()">&times;</button>
                    
                    <div class="filter-header">
                        <h5><i class="fas fa-sliders-h"></i> Filters</h5>
                        <a href="javascript:void(0)" class="clear-all-btn" onclick="clearAllFilters()">
                            <i class="fas fa-times"></i> Clear All
                        </a>
                    </div>
                    
                    <!-- Departments Filter -->
                    <div class="filter-group">
                        <div class="filter-group-title">
                            <i class="fas fa-building"></i> Departments
                        </div>
                        <div class="checkbox-list" id="deptList">
                            <?php foreach ($departments as $dept): ?>
                            <div class="checkbox-item" onclick="toggleCheckbox(this)">
                                <input type="checkbox" name="department[]" id="dept_<?php echo htmlspecialchars(str_replace(' ', '_', $dept)); ?>" 
                                       value="<?php echo htmlspecialchars($dept); ?>">
                                <label for="dept_<?php echo htmlspecialchars(str_replace(' ', '_', $dept)); ?>"><?php echo htmlspecialchars($dept); ?></label>
                            </div>
                            <?php endforeach; ?>
                            <?php if (empty($departments)): ?>
                            <p class="text-muted small mb-0">No departments available</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Job Type Filter -->
                    <div class="filter-group">
                        <div class="filter-group-title">
                            <i class="fas fa-clock"></i> Job Type
                        </div>
                        <div class="checkbox-list">
                            <div class="checkbox-item" onclick="toggleCheckbox(this)">
                                <input type="checkbox" name="type[]" id="type_full_time" value="full_time">
                                <label for="type_full_time">Full Time</label>
                            </div>
                            <div class="checkbox-item" onclick="toggleCheckbox(this)">
                                <input type="checkbox" name="type[]" id="type_part_time" value="part_time">
                                <label for="type_part_time">Part Time</label>
                            </div>
                            <div class="checkbox-item" onclick="toggleCheckbox(this)">
                                <input type="checkbox" name="type[]" id="type_contract" value="contract">
                                <label for="type_contract">Contract</label>
                            </div>
                            <div class="checkbox-item" onclick="toggleCheckbox(this)">
                                <input type="checkbox" name="type[]" id="type_intern" value="intern">
                                <label for="type_intern">Internship</label>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Priority Filter -->
                    <div class="filter-group">
                        <div class="filter-group-title">
                            <i class="fas fa-fire"></i> Priority
                        </div>
                        <div class="checkbox-list">
                            <div class="checkbox-item" onclick="toggleCheckbox(this)">
                                <input type="checkbox" name="priority[]" id="priority_urgent" value="urgent">
                                <label for="priority_urgent">Urgent Hiring</label>
                            </div>
                            <div class="checkbox-item" onclick="toggleCheckbox(this)">
                                <input type="checkbox" name="priority[]" id="priority_high" value="high">
                                <label for="priority_high">High Priority</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Right - Job Listings -->
            <div class="col-lg-9">
                <!-- Results Header -->
                <div class="results-header">
                    <h4><i class="fas fa-briefcase me-2"></i><?php echo getContent('careers_section_title', 'Current Openings'); ?></h4>
                    <span class="results-count" id="resultsCount">
                        <i class="fas fa-briefcase me-1"></i> <span id="jobCount"><?php echo $totalPositions; ?></span> Position<?php echo $totalPositions != 1 ? 's' : ''; ?>
                    </span>
                </div>

                <!-- Job Listings -->
                <div id="jobListingsContainer">
            <!-- Careers Page Updated: <?php echo date('Y-m-d H:i:s'); ?> - Vacancies Count: <?php echo count($vacancies); ?> -->
            <?php if (empty($vacancies)): ?>
                <div class="no-jobs">
                    <i class="fas fa-search"></i>
                    <h3>No Openings Currently</h3>
                    <p>We don't have any open positions at the moment. Please check back later or send us your CV for future opportunities!</p>
                    <a href="<?php echo url('contact-us'); ?>" class="btn btn-career-search mt-3">
                        <i class="fas fa-envelope me-2"></i>Contact Us
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($vacancies as $vacancy): 
                    $daysLeft = daysUntilDeadline($vacancy['application_deadline']);
                    $isUrgent = $vacancy['priority'] === 'high' || $vacancy['priority'] === 'urgent';
                ?>
                <div class="job-item <?php echo $isUrgent ? 'urgent' : ''; ?>" 
                     data-title="<?php echo strtolower(htmlspecialchars($vacancy['title'])); ?>"
                     data-department="<?php echo htmlspecialchars($vacancy['department_name'] ?? ''); ?>"
                     data-type="<?php echo $vacancy['employment_type']; ?>"
                     data-priority="<?php echo $vacancy['priority']; ?>">
                    <div class="job-image">
                        <?php if (!empty($vacancy['feature_image'])): ?>
                            <img src="<?php echo url($vacancy['feature_image']); ?>" alt="<?php echo htmlspecialchars($vacancy['title']); ?>">
                        <?php else: ?>
                            <i class="fas fa-briefcase-medical job-image-placeholder"></i>
                        <?php endif; ?>
                    </div>
                    <div class="job-content">
                        <div class="job-header">
                            <div>
                                <h3 class="job-title"><?php echo htmlspecialchars($vacancy['title']); ?></h3>
                                <span class="job-department">
                                    <i class="fas fa-building"></i>
                                    <?php echo htmlspecialchars($vacancy['department_name'] ?? 'General Department'); ?>
                                </span>
                            </div>
                            <div class="job-tags">
                                <?php if ($isUrgent): ?>
                                    <span class="job-tag tag-urgent"><i class="fas fa-fire"></i>Urgent</span>
                                <?php endif; ?>
                                <span class="job-tag tag-type"><i class="fas fa-clock"></i><?php echo formatEmploymentType($vacancy['employment_type']); ?></span>
                                <span class="job-tag tag-openings"><i class="fas fa-users"></i><?php echo $vacancy['vacancies_count']; ?> Opening<?php echo $vacancy['vacancies_count'] > 1 ? 's' : ''; ?></span>
                                <span class="job-tag tag-applicants"><i class="fas fa-user-check"></i><?php echo $vacancy['applicants_count']; ?> Applied</span>
                                <span class="job-tag tag-salary"><i class="fas fa-money-bill-wave"></i><?php echo formatSalary($vacancy['starting_salary'], $vacancy['salary_negotiable']); ?></span>
                            </div>
                        </div>
                        <p class="job-description"><?php echo htmlspecialchars(substr($vacancy['description'] ?? '', 0, 250)); ?>...</p>
                        <div class="job-footer">
                            <span class="job-deadline <?php echo ($daysLeft !== null && $daysLeft < 0) ? 'closed' : (($daysLeft !== null && $daysLeft >= 0 && $daysLeft <= 7) ? 'urgent' : ''); ?>">
                                <?php if ($daysLeft !== null): ?>
                                    <?php if ($daysLeft < 0): ?>
                                        <i class="fas fa-times-circle"></i> Closed on <?php echo date('M j, Y', strtotime($vacancy['application_deadline'])); ?>
                                    <?php elseif ($daysLeft === 0): ?>
                                        Last day to apply!
                                    <?php elseif ($daysLeft === 1): ?>
                                        Only 1 day left to apply!
                                    <?php elseif ($daysLeft <= 7): ?>
                                        Only <?php echo $daysLeft; ?> days left to apply!
                                    <?php else: ?>
                                        <?php echo $daysLeft; ?> days left to apply
                                    <?php endif; ?>
                                <?php else: ?>
                                    Open until filled
                                <?php endif; ?>
                            </span>
                            <a href="<?php echo url('careers/' . $vacancy['id']); ?>" class="apply-link">
                                View Details <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Submit Resume CTA Section -->
<section class="submit-resume-cta">
    <div class="container text-center">
        <h2>Still Searching for the Right Position?</h2>
        <p>Let's Find Your Fit!</p>
        <button type="button" class="btn-submit-resume-modal" data-toggle="modal" data-target="#resumeSubmitModal">
            <i class="fas fa-paper-plane"></i>
            Submit Your Resume
        </button>
    </div>
</section>

<!-- Why Join Us Section -->
<section class="why-join">
    <div class="container">
        <h2><?php echo getContent('careers_benefits_title', 'Why Join Our Team?'); ?></h2>
        <div class="row g-4">
            <div class="col-lg-3 col-md-6">
                <div class="benefit-card">
                    <div class="icon"><i class="fas fa-graduation-cap"></i></div>
                    <h4><?php echo getContent('careers_benefit1_title', 'Career Growth'); ?></h4>
                    <p><?php echo getContent('careers_benefit1_desc', 'Continuous learning and professional development opportunities'); ?></p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="benefit-card">
                    <div class="icon"><i class="fas fa-hand-holding-heart"></i></div>
                    <h4><?php echo getContent('careers_benefit2_title', 'Health Benefits'); ?></h4>
                    <p><?php echo getContent('careers_benefit2_desc', 'Comprehensive health insurance for you and your family'); ?></p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="benefit-card">
                    <div class="icon"><i class="fas fa-balance-scale"></i></div>
                    <h4><?php echo getContent('careers_benefit3_title', 'Work-Life Balance'); ?></h4>
                    <p><?php echo getContent('careers_benefit3_desc', 'Flexible schedules and paid time off to maintain balance'); ?></p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="benefit-card">
                    <div class="icon"><i class="fas fa-users"></i></div>
                    <h4><?php echo getContent('careers_benefit4_title', 'Great Team'); ?></h4>
                    <p><?php echo getContent('careers_benefit4_desc', 'Work with passionate professionals in a supportive environment'); ?></p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Resume Submit Modal -->
<div class="modal fade <?php echo ($resume_success || $resume_error) ? 'show-modal' : ''; ?>" id="resumeSubmitModal" tabindex="-1" aria-labelledby="resumeSubmitModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="resumeSubmitModalLabel">Submit Your Resume</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <?php if ($resume_success): ?>
                <div class="alert alert-success" style="display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-check-circle"></i> <?php echo $resume_success; ?>
                </div>
                <?php endif; ?>
                
                <?php if ($resume_error): ?>
                <div class="alert alert-danger" style="display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $resume_error; ?>
                </div>
                <?php endif; ?>
                
                <?php if (!$resume_success): ?>
                <form class="resume-form" id="resumeSubmitForm" method="POST" enctype="multipart/form-data">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Full Name <span class="required">*</span></label>
                                <input type="text" name="full_name" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Email Address <span class="required">*</span></label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Phone Number <span class="required">*</span></label>
                                <input type="tel" name="phone" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Upload CV <span class="required">*</span></label>
                                <input type="file" name="cv_file" class="form-control" accept=".pdf,.doc,.docx" required>
                                <small class="form-text text-muted">Accepted formats: PDF, DOC, DOCX (Max 5MB)</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Upload Cover Letter <small>(Optional)</small></label>
                                <input type="file" name="cover_letter" class="form-control" accept=".pdf,.doc,.docx">
                                <small class="form-text text-muted">Accepted formats: PDF, DOC, DOCX (Max 5MB)</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Interested Department <span class="required">*</span></label>
                                <select name="department_id" class="form-control" id="departmentSelect" required>
                                    <option value="">Select Department</option>
                                    <?php foreach ($allDepartments as $dept): ?>
                                        <option value="<?php echo htmlspecialchars($dept); ?>">
                                            <?php echo htmlspecialchars($dept); ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <option value="other">Other - Not Listed</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Interested Position <small>(Optional)</small></label>
                                <select name="position_id" class="form-control" id="positionSelect">
                                    <option value="">Select Position</option>
                                    <?php foreach ($allPositions as $pos): ?>
                                        <option value="<?php echo htmlspecialchars($pos); ?>">
                                            <?php echo htmlspecialchars($pos); ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <option value="other">Other - Not Listed</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-group">
                                <label>Cover Message <small>(Optional)</small></label>
                                <textarea name="cover_message" class="form-control" rows="4" placeholder="Tell us why you'd be a great fit for our team..."></textarea>
                            </div>
                        </div>
                    </div>
                </form>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo $resume_success ? 'Close' : 'Cancel'; ?></button>
                <?php if (!$resume_success): ?>
                <button type="submit" form="resumeSubmitForm" name="submit_resume" class="btn btn-primary" id="submitResumeBtn">
                    <span class="btn-text"><i class="fas fa-paper-plane"></i> Submit Resume</span>
                    <span class="btn-loading" style="display: none;">
                        <i class="fas fa-spinner fa-spin"></i> Submitting...
                    </span>
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Resume Submission Progress Overlay -->
<div id="resumeProgressOverlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 9999; justify-content: center; align-items: center;">
    <div style="background: white; border-radius: 16px; padding: 40px 50px; text-align: center; max-width: 400px; box-shadow: 0 20px 60px rgba(0,0,0,0.3);">
        <div class="progress-animation" style="margin-bottom: 25px;">
            <div style="width: 80px; height: 80px; margin: 0 auto; border: 4px solid #e0e0e0; border-top: 4px solid var(--db-primary); border-radius: 50%; animation: spin 1s linear infinite;"></div>
        </div>
        <h4 style="margin: 0 0 10px 0; color: #333; font-weight: 600;">Submitting Your Resume</h4>
        <p class="progress-text" style="margin: 0; color: #666; font-size: 14px;">Uploading files...</p>
        <div style="margin-top: 20px;">
            <div class="progress" style="height: 8px; border-radius: 4px; overflow: hidden; background: #e0e0e0;">
                <div class="progress-bar" style="width: 0%; height: 100%; background: var(--db-primary); transition: width 0.3s ease;"></div>
            </div>
        </div>
    </div>
</div>

<style>
@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
#submitResumeBtn:disabled {
    opacity: 0.7;
    cursor: not-allowed;
}
</style>

<script>
// Mobile filter toggle
function toggleMobileFilter() {
    const sidebar = document.getElementById('filterSidebar');
    sidebar.classList.toggle('show');
    document.body.style.overflow = sidebar.classList.contains('show') ? 'hidden' : '';
}

// Toggle checkbox styling
function toggleCheckbox(item) {
    const checkbox = item.querySelector('input[type="checkbox"]');
    checkbox.checked = !checkbox.checked;
    item.classList.toggle('checked', checkbox.checked);
    filterJobs();
}

// Clear all filters
function clearAllFilters() {
    document.querySelectorAll('.checkbox-item input[type="checkbox"]').forEach(cb => {
        cb.checked = false;
        cb.closest('.checkbox-item').classList.remove('checked');
    });
    document.getElementById('searchInput').value = '';
    filterJobs();
}

// Filter functionality
document.getElementById('searchInput').addEventListener('input', filterJobs);

function filterJobs() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    
    // Get selected departments
    const selectedDepts = [];
    document.querySelectorAll('input[name="department[]"]:checked').forEach(cb => {
        selectedDepts.push(cb.value.toLowerCase());
    });
    
    // Get selected job types
    const selectedTypes = [];
    document.querySelectorAll('input[name="type[]"]:checked').forEach(cb => {
        selectedTypes.push(cb.value);
    });
    
    // Get selected priorities
    const selectedPriorities = [];
    document.querySelectorAll('input[name="priority[]"]:checked').forEach(cb => {
        selectedPriorities.push(cb.value);
    });
    
    const jobs = document.querySelectorAll('.job-item');
    let visibleCount = 0;
    
    jobs.forEach(job => {
        const title = job.dataset.title || '';
        const jobDept = (job.dataset.department || '').toLowerCase();
        const jobType = job.dataset.type || '';
        const jobPriority = job.dataset.priority || '';
        
        const matchesSearch = title.includes(searchTerm);
        const matchesDept = selectedDepts.length === 0 || selectedDepts.includes(jobDept);
        const matchesType = selectedTypes.length === 0 || selectedTypes.includes(jobType);
        const matchesPriority = selectedPriorities.length === 0 || selectedPriorities.includes(jobPriority);
        
        if (matchesSearch && matchesDept && matchesType && matchesPriority) {
            job.style.display = 'flex';
            visibleCount++;
        } else {
            job.style.display = 'none';
        }
    });
    
    // Update count
    document.getElementById('jobCount').textContent = visibleCount;
    
    // Show no results message if needed
    if (visibleCount === 0 && jobs.length > 0) {
        if (!document.getElementById('noResultsMsg')) {
            const msg = document.createElement('div');
            msg.id = 'noResultsMsg';
            msg.className = 'no-jobs';
            msg.innerHTML = '<i class="fas fa-search"></i><h3>No Matching Jobs</h3><p>No jobs match your search criteria. Try adjusting your filters.</p>';
            document.getElementById('jobListingsContainer').appendChild(msg);
        }
    } else {
        const existingMsg = document.getElementById('noResultsMsg');
        if (existingMsg) existingMsg.remove();
    }
}
</script>

<?php include_once '../includes/footer.php'; ?>

<!-- Select2 JS - Must be after jQuery in footer -->
<script src="<?php echo asset('assets/js/plugin/select2/select2.min.js'); ?>"></script>
<script>
$(document).ready(function() {
    // Initialize Select2 for department dropdown in modal
    $('#departmentSelect').select2({
        placeholder: 'Search and select department...',
        allowClear: true,
        dropdownParent: $('#resumeSubmitModal .modal-body'),
        width: '100%'
    });
    
    // Initialize Select2 for position dropdown in modal
    $('#positionSelect').select2({
        placeholder: 'Search and select position...',
        allowClear: true,
        dropdownParent: $('#resumeSubmitModal .modal-body'),
        width: '100%'
    });
    
    // Handle resume form submission with AJAX and progress indicator
    $('#resumeSubmitForm').on('submit', function(e) {
        e.preventDefault(); // Prevent normal form submission
        
        var form = $(this);
        var submitBtn = $('#submitResumeBtn');
        var overlay = $('#resumeProgressOverlay');
        var progressText = overlay.find('.progress-text');
        var progressBar = overlay.find('.progress-bar');
        
        // Validate form
        if (!form[0].checkValidity()) {
            form[0].reportValidity();
            return false;
        }
        
        // Show progress overlay and disable button
        overlay.css('display', 'flex');
        submitBtn.prop('disabled', true);
        submitBtn.find('.btn-text').hide();
        submitBtn.find('.btn-loading').show();
        
        // Create FormData for file upload
        var formData = new FormData(form[0]);
        
        // Submit via AJAX
        $.ajax({
            url: '<?php echo asset("ajax/submit_resume.php"); ?>',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            xhr: function() {
                var xhr = new window.XMLHttpRequest();
                // Upload progress
                xhr.upload.addEventListener('progress', function(e) {
                    if (e.lengthComputable) {
                        var percent = Math.round((e.loaded / e.total) * 100);
                        progressBar.css('width', percent + '%');
                        if (percent < 100) {
                            progressText.text('Uploading files... ' + percent + '%');
                        } else {
                            progressText.text('Processing your application...');
                        }
                    }
                }, false);
                return xhr;
            },
            success: function(response) {
                overlay.hide();
                submitBtn.prop('disabled', false);
                submitBtn.find('.btn-text').show();
                submitBtn.find('.btn-loading').hide();
                
                if (response.success) {
                    // Show success message
                    form.hide();
                    $('.modal-body .alert').remove();
                    form.before('<div class="alert alert-success" style="display: flex; align-items: flex-start; gap: 10px;"><i class="fas fa-check-circle" style="margin-top: 3px;"></i><div>' + response.message + '</div></div>');
                    
                    // Update footer buttons
                    submitBtn.hide();
                    $('.modal-footer .btn-secondary').text('Close');
                } else {
                    // Show error message
                    $('.modal-body .alert').remove();
                    form.before('<div class="alert alert-danger" style="display: flex; align-items: flex-start; gap: 10px;"><i class="fas fa-exclamation-circle" style="margin-top: 3px;"></i><div>' + response.message + '</div></div>');
                }
            },
            error: function(xhr, status, error) {
                overlay.hide();
                submitBtn.prop('disabled', false);
                submitBtn.find('.btn-text').show();
                submitBtn.find('.btn-loading').hide();
                
                // Show error message
                $('.modal-body .alert').remove();
                form.before('<div class="alert alert-danger" style="display: flex; align-items: flex-start; gap: 10px;"><i class="fas fa-exclamation-circle" style="margin-top: 3px;"></i><div>An error occurred while submitting. Please try again.</div></div>');
            }
        });
        
        return false;
    });
});
</script>

<?php if ($resume_success || $resume_error): ?>
<script>
    $(document).ready(function() {
        $('#resumeSubmitModal').modal('show');
    });
</script>
<?php endif; ?>
