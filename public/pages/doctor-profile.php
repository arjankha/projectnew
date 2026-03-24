<?php
/**
 * Doctor Profile Page - Split Layout Design
 * Displays detailed information about a specific doctor
 */

// Include initial setup
include_once '../includes/initial.php';

// Get doctor slug or ID (for backward compatibility)
$doctor_slug = isset($_GET['doctor_slug']) ? trim($_GET['doctor_slug']) : '';
$doctor_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// DEBUG OFF
// echo "Doctor Slug: " . $doctor_slug; exit;

if (!$doctor_slug && !$doctor_id) {
    header('Location: ' . url('find-doctors'));
    exit;
}

// Fetch doctor data
try {
    $pdo = getDatabaseConnection();
    
    // Fetch doctor basic info - lookup by slug or ID
    if ($doctor_slug) {
        // Check if slug is numeric (legacy ID-based URL)
        if (is_numeric($doctor_slug)) {
            $stmt = $pdo->prepare("
                SELECT e.*, 
                       d.name as department_name,
                       GROUP_CONCAT(DISTINCT ms.name SEPARATOR ', ') as specializations
                FROM employees e
                LEFT JOIN departments d ON e.department_id = d.id
                LEFT JOIN medical_specializations ms ON FIND_IN_SET(ms.id, e.medical_specialization) > 0
                WHERE e.id = ? AND e.is_doctor = 1 AND e.status = 'active'
                GROUP BY e.id
            ");
            $stmt->execute([(int)$doctor_slug]);
        } else {
            // Slug-based lookup
            $stmt = $pdo->prepare("
                SELECT e.*, 
                       d.name as department_name,
                       GROUP_CONCAT(DISTINCT ms.name SEPARATOR ', ') as specializations
                FROM employees e
                LEFT JOIN departments d ON e.department_id = d.id
                LEFT JOIN medical_specializations ms ON FIND_IN_SET(ms.id, e.medical_specialization) > 0
                WHERE e.slug = ? AND e.is_doctor = 1 AND e.status = 'active'
                GROUP BY e.id
            ");
            $stmt->execute([$doctor_slug]);
        }
    } else {
        // Fallback to ID-based lookup (backward compatibility)
        $stmt = $pdo->prepare("
            SELECT e.*, 
                   d.name as department_name,
                   GROUP_CONCAT(DISTINCT ms.name SEPARATOR ', ') as specializations
            FROM employees e
            LEFT JOIN departments d ON e.department_id = d.id
            LEFT JOIN medical_specializations ms ON FIND_IN_SET(ms.id, e.medical_specialization) > 0
            WHERE e.id = ? AND e.is_doctor = 1 AND e.status = 'active'
            GROUP BY e.id
        ");
        $stmt->execute([$doctor_id]);
    }
    $doctor = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$doctor) {
        header('Location: ' . url('find-doctors'));
        exit;
    }
    
    // Set doctor_id from fetched data for subsequent queries
    $doctor_id = $doctor['id'];
    
    // Fetch education records
    $stmt = $pdo->prepare("
        SELECT * FROM employee_education 
        WHERE employee_id = ? 
        ORDER BY completion_year DESC, start_year DESC
    ");
    $stmt->execute([$doctor_id]);
    $education = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Fetch certifications
    $stmt = $pdo->prepare("
        SELECT * FROM employee_certifications 
        WHERE employee_id = ? 
        ORDER BY issue_date DESC
    ");
    $stmt->execute([$doctor_id]);
    $certifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Fetch employment history
    $stmt = $pdo->prepare("
        SELECT * FROM employee_employment_history 
        WHERE employee_id = ? 
        ORDER BY end_date DESC, start_date DESC
    ");
    $stmt->execute([$doctor_id]);
    $work_history = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Fetch doctor's schedules for next 30 days (respecting booking close date/time)
    $schedules = [];
    try {
        $schedule_stmt = $pdo->prepare("
            SELECT ds.*, 
                   at.name as appointment_type_name,
                   DATE_FORMAT(ds.schedule_date, '%W, %M %d, %Y') as formatted_date,
                   DAYNAME(ds.schedule_date) as day_name,
                   DATE_FORMAT(ds.start_time, '%h:%i %p') as formatted_start,
                   DATE_FORMAT(ds.end_time, '%h:%i %p') as formatted_end,
                   (SELECT COUNT(*) FROM appointment_slots aps
                    LEFT JOIN appointments a ON a.slot_id = aps.id AND a.status NOT IN ('cancelled', 'no_show')
                    WHERE aps.schedule_id = ds.id 
                    AND (
                        (aps.status = 'available' AND a.id IS NULL)
                        OR 
                        (aps.status = 'reserved' AND aps.updated_at < DATE_SUB(NOW(), INTERVAL 10 MINUTE) AND a.id IS NULL)
                        OR 
                        (a.id IS NOT NULL AND a.payment_status != 'paid' AND a.created_at < DATE_SUB(NOW(), INTERVAL 10 MINUTE))
                    )
                   ) as slots_available
            FROM doctor_schedules ds
            LEFT JOIN appointment_types at ON ds.default_appointment_type_id = at.id
            WHERE ds.doctor_id = ? 
              AND ds.status = 'active' 
              AND ds.schedule_date >= CURDATE() 
              AND ds.schedule_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
              AND (
                  ds.booking_close_date IS NULL 
                  OR ds.booking_close_time IS NULL 
                  OR TIMESTAMP(ds.booking_close_date, ds.booking_close_time) > NOW()
              )
            ORDER BY ds.schedule_date, ds.start_time
        ");
        $schedule_stmt->execute([$doctor_id]);
        $schedules = $schedule_stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        // Table may not exist
        $schedules = [];
    }
    
} catch (Exception $e) {
    // Redirect on error
    header('Location: ' . url('find-doctors'));
    exit;
}

// Prepare doctor data - use full_name which includes middle_name from database
$full_name = $doctor['full_name'] ?? trim($doctor['first_name'] . ' ' . ($doctor['middle_name'] ?? '') . ' ' . $doctor['last_name']);
// Remove duplicate "Dr." if already in name
$full_name = preg_replace('/^Dr\.\s*/i', '', $full_name);
// Use salutation from database
$salutation = !empty($doctor['salutation']) ? $doctor['salutation'] : 'Dr.';
$profile_image = !empty($doctor['profile_picture']) ? asset($doctor['profile_picture']) : '';
$specialties = !empty($doctor['specializations']) ? explode(', ', $doctor['specializations']) : [];
$years_exp = !empty($doctor['years_of_experience']) ? $doctor['years_of_experience'] : 0;

// Page specific variables
$current_page = 'find-doctors';
$page_title = $salutation . ' ' . $full_name . ' - ' . getSystemSetting('hospital_name', 'hospital', 'MediQ BNH Hospital');
$page_description = 'View profile of ' . $salutation . ' ' . $full_name . ', ' . ($doctor['position'] ?? 'Medical Professional') . ' at our hospital.';

// Set page image for social sharing (use doctor's profile picture or fallback to site logo)
$page_image = !empty($doctor['profile_picture']) ? $doctor['profile_picture'] : getSystemSetting('hospital_logo', null, '');

// Content freshness
$page_updated_at = $doctor['updated_at'] ?? date('Y-m-d H:i:s');

// Canonical URL for SEO (always use slug-based URL)
$base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
$canonical_url = $base_url . url('doctor/' . $doctor['slug']);

// Include header
include_once '../includes/header.php';
include_once '../includes/content_helper.php';
?>

<style>
/* Doctor Profile Page - Split Layout */

/* Breadcrumb */
.profile-breadcrumb {
    background: var(--db-primary);
    padding: 20px 0;
}
.profile-breadcrumb .breadcrumb {
    margin: 0;
    padding: 0;
    background: none;
}
.profile-breadcrumb .breadcrumb-item a {
    color: rgba(255,255,255,0.8);
    text-decoration: none;
}
.profile-breadcrumb .breadcrumb-item a:hover {
    color: white;
}
.profile-breadcrumb .breadcrumb-item.active {
    color: white;
}
.profile-breadcrumb .breadcrumb-item + .breadcrumb-item::before {
    color: rgba(255,255,255,0.5);
}

/* Main Profile Section */
.doctor-profile-section {
    background: #f8f9fa;
    padding: 40px 0 80px;
}
.profile-split-container {
    display: grid;
    grid-template-columns: 350px 1fr;
    gap: 30px;
}

/* Sidebar - Doctor Card */
.profile-sidebar {
    position: sticky;
    top: 100px;
    height: fit-content;
}

/* Override shared styles for profile page */
.doctor-profile-card .photo-wrapper {
    height: 320px;
}
.doctor-profile-card .photo-wrapper .placeholder-icon {
    font-size: 7rem;
}
.doctor-profile-card .card-body h2 {
    font-size: 1.5rem;
}
.spec-badge {
    background: rgba(202, 32, 39, 0.1);
    color: var(--db-secondary);
}

/* Contact Info */
.contact-info-section {
    padding: 20px 25px;
    border-top: 1px solid #f1f3f4;
}
.contact-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 12px 0;
    color: #495057;
    font-size: 14px;
}
.contact-item:not(:last-child) {
    border-bottom: 1px solid #f8f9fa;
}
.contact-item .icon {
    width: 40px;
    height: 40px;
    background: var(--primary-alpha-10);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--db-primary);
    flex-shrink: 0;
}
.contact-item .text {
    flex: 1;
    min-width: 0;
}
.contact-item .label {
    font-size: 11px;
    color: #adb5bd;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: block;
    margin-bottom: 2px;
}
.contact-item .value {
    font-weight: 600;
    color: #2d3436;
    word-break: break-word;
}

/* Book Button */
.btn-book-full {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    background: var(--db-primary);
    color: white;
    text-align: center;
    padding: 18px;
    font-weight: 600;
    font-size: 15px;
    text-decoration: none;
    transition: all 0.3s;
}
.btn-book-full:hover {
    background: var(--db-primary-dark);
    color: white;
}

/* Main Content Area */
.profile-main {
    display: flex;
    flex-direction: column;
    gap: 25px;
}

/* Content Cards */
.content-card {
    background: white;
    border-radius: 16px;
    padding: 30px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.06);
}
.content-card h3 {
    font-size: 1.1rem;
    font-weight: 700;
    color: #2d3436;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f1f3f4;
    display: flex;
    align-items: center;
    gap: 12px;
}
.content-card h3 i {
    color: var(--db-primary);
    width: 24px;
}

/* Stats Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}
.stat-box {
    text-align: center;
    padding: 25px 15px;
    background: rgba(var(--db-primary-rgb, 35, 69, 139), 0.1);
    border-radius: 16px;
    transition: all 0.3s;
}
.stat-box:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px var(--primary-alpha-20);
}
.stat-box .icon {
    width: 55px;
    height: 55px;
    background: var(--db-primary);
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.3rem;
    margin: 0 auto 15px;
}
.stat-box .value {
    font-size: 2rem;
    font-weight: 700;
    color: var(--db-primary);
    line-height: 1;
    margin-bottom: 5px;
}
.stat-box .label {
    color: #636e72;
    font-size: 13px;
    font-weight: 500;
}

/* Bio Text */
.bio-text {
    color: #495057;
    line-height: 1.9;
    font-size: 15px;
}
.bio-text.no-bio {
    color: #adb5bd;
    font-style: italic;
}

/* Specialization Tags */
.specialization-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}
.spec-tag {
    background: var(--primary-alpha-10);
    color: var(--db-primary);
    padding: 12px 22px;
    border-radius: 25px;
    font-weight: 600;
    font-size: 14px;
    transition: all 0.3s;
}
.spec-tag:hover {
    background: var(--db-primary);
    color: white;
}

/* Education Item */
.education-item {
    display: flex;
    gap: 20px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 14px;
    margin-bottom: 15px;
    transition: all 0.3s;
}
.education-item:last-child {
    margin-bottom: 0;
}
.education-item:hover {
    background: var(--primary-alpha-10);
}
.education-item .edu-icon {
    width: 45px;
    height: 45px;
    background: var(--db-primary);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    flex-shrink: 0;
}
.education-item .details h5 {
    font-weight: 700;
    color: #2d3436;
    margin-bottom: 5px;
    font-size: 15px;
}
.education-item .details p {
    color: #636e72;
    margin: 0;
    font-size: 14px;
}

/* Work History */
.work-item {
    display: flex;
    gap: 20px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 14px;
    margin-bottom: 15px;
    transition: all 0.3s;
}
.work-item:last-child {
    margin-bottom: 0;
}
.work-item:hover {
    background: var(--primary-alpha-10);
}
.work-item .work-icon {
    width: 45px;
    height: 45px;
    background: var(--db-primary);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    flex-shrink: 0;
}
.work-item .details h5 {
    font-weight: 700;
    color: #2d3436;
    margin-bottom: 5px;
    font-size: 15px;
}
.work-item .details p {
    color: #636e72;
    margin: 0;
    font-size: 14px;
}

/* Certification Item */
.cert-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 12px;
    margin-bottom: 12px;
}
.cert-item:last-child {
    margin-bottom: 0;
}
.cert-item .cert-icon {
    width: 45px;
    height: 45px;
    background: var(--db-secondary);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    flex-shrink: 0;
}
.cert-item .cert-details h5 {
    font-weight: 600;
    color: #2d3436;
    margin-bottom: 3px;
    font-size: 14px;
}
.cert-item .cert-details p {
    color: #636e72;
    margin: 0;
    font-size: 13px;
}

/* Languages */
.language-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}
.lang-tag {
    background: #f8f9fa;
    color: #495057;
    padding: 10px 18px;
    border-radius: 20px;
    font-weight: 500;
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 8px;
}
.lang-tag i {
    color: var(--db-primary);
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 30px;
    color: #adb5bd;
}
.empty-state i {
    font-size: 2.5rem;
    margin-bottom: 10px;
    display: block;
}
.empty-state small {
    display: block;
    margin-top: 8px;
    font-size: 12px;
}

/* Schedule List */
.schedule-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
}
.schedule-card {
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 18px;
    background: #f8f9fa;
    border-radius: 14px;
    transition: all 0.3s;
    border: 2px solid transparent;
}
.schedule-card:hover {
    background: var(--primary-alpha-10);
    border-color: var(--primary-alpha-20);
    transform: translateX(5px);
}
.schedule-date-section {
    width: 70px;
    text-align: center;
    background: var(--db-primary);
    color: white;
    padding: 12px 8px;
    border-radius: 12px;
    flex-shrink: 0;
}
.schedule-day {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 1px;
    opacity: 0.9;
}
.schedule-date-num {
    font-size: 1.8rem;
    font-weight: 700;
    line-height: 1.1;
}
.schedule-month {
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 1px;
}
.schedule-details {
    flex: 1;
    min-width: 0;
}
.schedule-full-date {
    font-weight: 600;
    color: #2d3436;
    font-size: 15px;
    margin-bottom: 6px;
}
.schedule-time {
    color: var(--db-primary);
    font-size: 14px;
    font-weight: 500;
    margin-bottom: 4px;
}
.schedule-time i {
    width: 18px;
}
.schedule-type {
    color: #636e72;
    font-size: 13px;
    margin-bottom: 4px;
}
.schedule-type i {
    width: 18px;
    color: var(--db-secondary);
}
.schedule-slots {
    font-size: 13px;
    font-weight: 600;
}
.schedule-slots i {
    width: 18px;
}
.schedule-slots.available {
    color: #00b894;
}
.schedule-slots.full {
    color: #e74c3c;
}
.schedule-action {
    flex-shrink: 0;
}
.btn-book-schedule {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: var(--db-primary);
    color: white;
    padding: 12px 22px;
    border-radius: 10px;
    font-weight: 600;
    font-size: 14px;
    text-decoration: none;
    transition: all 0.3s;
}
.btn-book-schedule:hover {
    background: var(--db-primary-dark);
    color: white;
    transform: scale(1.05);
}
.btn-book-schedule.disabled {
    background: #dfe6e9;
    color: #b2bec3;
    cursor: not-allowed;
    pointer-events: none;
}

/* Back Button */
.back-to-doctors {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: var(--db-primary);
    font-weight: 600;
    text-decoration: none;
    margin-bottom: 25px;
    padding: 10px 20px;
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.06);
    transition: all 0.3s;
}
.back-to-doctors:hover {
    background: var(--db-primary);
    color: white;
    transform: translateX(-5px);
}

/* Responsive */
@media (max-width: 991px) {
    .profile-split-container {
        grid-template-columns: 1fr;
    }
    .profile-sidebar {
        position: static;
    }
    .doctor-profile-card .photo-wrapper {
        height: 280px;
    }
    .stats-grid {
        grid-template-columns: repeat(3, 1fr);
    }
}
@media (max-width: 767px) {
    .doctor-profile-section {
        padding: 20px 0;
    }
    .doctor-profile-card {
        display: flex;
        flex-wrap: wrap;
        padding: 0;
    }
    .doctor-profile-card .photo-wrapper {
        width: 100px;
        min-width: 100px;
        height: auto;
        min-height: 130px;
        border-radius: 20px 0 0 0;
    }
    .doctor-profile-card .photo-wrapper .placeholder-icon {
        font-size: 2.5rem;
    }
    .doctor-profile-card .photo-wrapper .status-badge {
        top: 8px;
        right: 8px;
        padding: 4px 8px;
        font-size: 9px;
    }
    .doctor-profile-card .card-body {
        padding: 12px;
        text-align: left;
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }
    .doctor-profile-card h2 {
        font-size: 1rem;
        margin-bottom: 4px;
    }
    .doctor-profile-card .position {
        font-size: 11px;
        margin-bottom: 8px;
    }
    .doctor-profile-card .department {
        padding: 5px 10px;
        font-size: 10px;
    }
    .card-specializations {
        margin-top: 8px;
        gap: 4px;
        justify-content: flex-start;
    }
    .spec-badge {
        padding: 3px 8px;
        font-size: 9px;
    }
    .card-contact-info {
        margin-top: 10px;
        padding-top: 10px;
        text-align: left;
    }
    .contact-row {
        font-size: 11px;
        gap: 6px;
        margin-bottom: 5px;
    }
    .contact-row i {
        font-size: 10px;
        width: 14px;
    }
    .btn-book-full {
        display: none;
    }
    .profile-main {
        gap: 15px;
    }
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }
    .stat-box {
        padding: 15px 10px;
    }
    .stat-box .icon {
        width: 40px;
        height: 40px;
        font-size: 1rem;
        margin-bottom: 10px;
    }
    .stat-box .value {
        font-size: 1.4rem;
    }
    .stat-box .label {
        font-size: 11px;
    }
    .content-card {
        padding: 15px;
        border-radius: 12px;
    }
    .content-card h3 {
        font-size: 0.95rem;
        margin-bottom: 12px;
        padding-bottom: 10px;
        gap: 8px;
    }
    .content-card h3 i {
        width: 18px;
        font-size: 14px;
    }
    .bio-text {
        font-size: 13px;
        line-height: 1.7;
    }
    .education-item, .work-item {
        padding: 12px;
        gap: 12px;
    }
    .education-item .edu-icon, .work-item .work-icon {
        width: 36px;
        height: 36px;
        font-size: 14px;
    }
    .education-item .details h5, .work-item .details h5 {
        font-size: 13px;
        margin-bottom: 3px;
    }
    .education-item .details p, .work-item .details p {
        font-size: 12px;
    }
    .cert-item {
        padding: 10px;
        gap: 10px;
    }
    .cert-item .cert-icon {
        width: 34px;
        height: 34px;
        font-size: 12px;
    }
    .cert-item .cert-details h5 {
        font-size: 12px;
    }
    .cert-item .cert-details p {
        font-size: 11px;
    }
    .language-tags {
        gap: 6px;
    }
    .lang-tag {
        padding: 6px 12px;
        font-size: 12px;
        gap: 5px;
    }
    .schedule-card {
        flex-wrap: wrap;
        gap: 10px;
        padding: 12px;
    }
    .schedule-date-section {
        width: 50px;
        padding: 6px 4px;
    }
    .schedule-date-num {
        font-size: 1.2rem;
    }
    .schedule-day, .schedule-month {
        font-size: 9px;
    }
    .schedule-details {
        flex: 1;
        min-width: 0;
    }
    .schedule-full-date {
        font-size: 12px;
    }
    .schedule-time {
        font-size: 12px;
    }
    .schedule-type, .schedule-slots {
        font-size: 11px;
    }
    .schedule-action {
        width: 100%;
    }
    .btn-book-schedule {
        width: 100%;
        justify-content: center;
        padding: 10px;
        font-size: 12px;
    }
    .empty-state {
        padding: 20px;
    }
    .empty-state i {
        font-size: 2rem;
    }
    .empty-state p {
        font-size: 13px;
    }
    .empty-state small {
        font-size: 11px;
    }
    .back-to-doctors {
        font-size: 13px;
        margin-bottom: 15px;
    }
    .profile-breadcrumb {
        padding: 10px 0;
    }
    .profile-breadcrumb .breadcrumb {
        font-size: 12px;
    }
}
</style>

<?php
// Hero configuration
$hero_config = [
    'badge_icon' => 'fas fa-user-md',
    'badge_text' => $doctor['department_name'] ?? 'Medical Professional',
    'title' => $salutation . ' ' . htmlspecialchars($full_name),
    'subtitle' => $doctor['position'] ?? ($doctor['specializations'] ?? 'Healthcare Specialist'),
    'show_cta' => true,
    'cta_text' => 'Book Appointment',
    'cta_link' => url('find-doctors') . '?doctor=' . $doctor_id,
    'cta_icon' => 'fas fa-calendar-check'
];
include_once '../includes/components/hero-section.php';
?>

<!-- Main Profile Section -->
<section class="doctor-profile-section">
    <div class="container">
        <!-- Back Button -->
        <a href="<?php echo url('find-doctors'); ?>" class="back-to-doctors">
            <i class="fas fa-arrow-left"></i> Back to Doctors
        </a>
        
        <div class="profile-split-container">
            <!-- Sidebar - Doctor Card -->
            <div class="profile-sidebar">
                <div class="doctor-profile-card">
                    <div class="photo-wrapper">
                        <?php if ($profile_image): ?>
                        <img src="<?php echo htmlspecialchars($profile_image); ?>" alt="<?php echo $salutation . ' ' . htmlspecialchars($full_name); ?>">
                        <?php else: ?>
                        <i class="fas fa-user-md placeholder-icon"></i>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <h2><?php echo $salutation . ' ' . htmlspecialchars($full_name); ?></h2>
                        <?php if (!empty($doctor['position'])): ?>
                        <div class="position"><?php echo htmlspecialchars($doctor['position']); ?></div>
                        <?php endif; ?>
                        <?php if (!empty($doctor['department_name'])): ?>
                        <span class="department">
                            <i class="fas fa-hospital"></i> <?php echo htmlspecialchars($doctor['department_name']); ?>
                        </span>
                        <?php endif; ?>
                        <?php if (!empty($specialties)): ?>
                        <div class="card-specializations">
                            <?php foreach (array_slice($specialties, 0, 3) as $spec): ?>
                            <span class="spec-badge"><?php echo htmlspecialchars($spec); ?></span>
                            <?php endforeach; ?>
                            <?php if (count($specialties) > 3): ?>
                            <span class="spec-badge">+<?php echo count($specialties) - 3; ?> more</span>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                        
                        <div class="card-contact-info">
                            <?php if (!empty($doctor['phone'])): ?>
                            <div class="contact-row">
                                <i class="fas fa-phone"></i>
                                <span><?php echo htmlspecialchars($doctor['phone']); ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($doctor['email'])): ?>
                            <div class="contact-row">
                                <i class="fas fa-envelope"></i>
                                <span><?php echo htmlspecialchars($doctor['email']); ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($doctor['medical_license_number'])): ?>
                            <div class="contact-row">
                                <i class="fas fa-id-card"></i>
                                <span>NMC: <?php echo htmlspecialchars($doctor['medical_license_number']); ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="profile-main">
                <!-- Available Schedules - FIRST -->
                <div class="content-card">
                    <h3><i class="fas fa-calendar-alt"></i> Available Schedules</h3>
                    <?php if (!empty($schedules)): ?>
                    <div class="schedule-list">
                        <?php foreach ($schedules as $schedule): ?>
                        <div class="schedule-card">
                            <div class="schedule-date-section">
                                <div class="schedule-day"><?php echo date('D', strtotime($schedule['schedule_date'])); ?></div>
                                <div class="schedule-date-num"><?php echo date('d', strtotime($schedule['schedule_date'])); ?></div>
                                <div class="schedule-month"><?php echo date('M', strtotime($schedule['schedule_date'])); ?></div>
                            </div>
                            <div class="schedule-details">
                                <div class="schedule-full-date"><?php echo $schedule['formatted_date']; ?></div>
                                <div class="schedule-time">
                                    <i class="far fa-clock"></i> 
                                    <?php echo $schedule['formatted_start']; ?> - <?php echo $schedule['formatted_end']; ?>
                                </div>
                                <?php if (!empty($schedule['appointment_type_name'])): ?>
                                <div class="schedule-type">
                                    <i class="fas fa-tag"></i> <?php echo htmlspecialchars($schedule['appointment_type_name']); ?>
                                </div>
                                <?php endif; ?>
                                <div class="schedule-slots <?php echo ($schedule['slots_available'] > 0) ? 'available' : 'full'; ?>">
                                    <i class="fas fa-users"></i> 
                                    <?php if ($schedule['slots_available'] > 0): ?>
                                        <?php echo $schedule['slots_available']; ?> slot<?php echo $schedule['slots_available'] > 1 ? 's' : ''; ?> available
                                    <?php else: ?>
                                        Fully Booked
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="schedule-action">
                                <?php if ($schedule['slots_available'] > 0): ?>
                                <a href="<?php echo url('available-slots?doctor_id=' . $doctor['id'] . '&date=' . $schedule['schedule_date'] . '&schedule_id=' . $schedule['id']); ?>" class="btn-book-schedule">
                                    <i class="fas fa-calendar-check"></i> Book
                                </a>
                                <?php else: ?>
                                <span class="btn-book-schedule disabled">
                                    <i class="fas fa-times-circle"></i> Full
                                </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-calendar-times"></i>
                        <p>No schedules available for the next 30 days</p>
                        <small>Please check back later or contact us for appointments</small>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- About -->
                <div class="content-card">
                    <h3><i class="fas fa-user"></i> About Doctor</h3>
                    <?php if (!empty($doctor['bio'])): ?>
                    <p class="bio-text"><?php echo nl2br(htmlspecialchars($doctor['bio'])); ?></p>
                    <?php else: ?>
                    <p class="bio-text no-bio"><?php echo $salutation . ' ' . htmlspecialchars($full_name); ?> is a dedicated medical professional at our hospital, committed to providing excellent healthcare services to all patients.</p>
                    <?php endif; ?>
                </div>

                <!-- Education -->
                <div class="content-card">
                    <h3><i class="fas fa-graduation-cap"></i> Education</h3>
                    <?php if (!empty($education)): ?>
                        <?php foreach ($education as $edu): ?>
                        <div class="education-item">
                            <div class="edu-icon"><i class="fas fa-graduation-cap"></i></div>
                            <div class="details">
                                <h5><?php echo htmlspecialchars($edu['degree_name'] ?? $edu['program_name'] ?? 'Degree'); ?></h5>
                                <p><i class="fas fa-university me-1"></i> <?php echo htmlspecialchars($edu['institution_name'] ?? 'Institution'); ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php elseif (!empty($doctor['highest_education'])): ?>
                        <div class="education-item">
                            <div class="edu-icon"><i class="fas fa-graduation-cap"></i></div>
                            <div class="details">
                                <h5><?php echo htmlspecialchars($doctor['highest_education']); ?></h5>
                                <p>Highest Education Qualification</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-graduation-cap"></i>
                            <p>Education details not available</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Work Experience -->
                <div class="content-card">
                    <h3><i class="fas fa-briefcase-medical"></i> Work Experience</h3>
                    <?php if (!empty($work_history)): ?>
                        <?php foreach ($work_history as $work): ?>
                        <div class="work-item">
                            <div class="work-icon"><i class="fas fa-briefcase-medical"></i></div>
                            <div class="details">
                                <h5><?php echo htmlspecialchars($work['position'] ?? 'Position'); ?></h5>
                                <p><i class="fas fa-hospital me-1"></i> <?php echo htmlspecialchars($work['hospital_institution'] ?? 'Organization'); ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php elseif (!empty($doctor['previous_hospital']) || !empty($doctor['previous_position'])): ?>
                        <div class="work-item">
                            <div class="work-icon"><i class="fas fa-briefcase-medical"></i></div>
                            <div class="details">
                                <h5><?php echo htmlspecialchars($doctor['previous_position'] ?? 'Medical Professional'); ?></h5>
                                <p><i class="fas fa-hospital me-1"></i> <?php echo htmlspecialchars($doctor['previous_hospital'] ?? 'Previous Hospital'); ?></p>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-briefcase-medical"></i>
                            <p>Work experience details not available</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Certifications -->
                <?php if (!empty($certifications)): ?>
                <div class="content-card">
                    <h3><i class="fas fa-certificate"></i> Certifications</h3>
                    <?php foreach ($certifications as $cert): ?>
                    <div class="cert-item">
                        <div class="cert-icon"><i class="fas fa-award"></i></div>
                        <div class="cert-details">
                            <h5><?php echo htmlspecialchars($cert['name'] ?? $cert['certification_name'] ?? 'Certification'); ?></h5>
                            <p>
                                <?php if (!empty($cert['issuing_organization'])): ?>
                                    <?php echo htmlspecialchars($cert['issuing_organization']); ?>
                                <?php endif; ?>
                                <?php if (!empty($cert['issue_date'])): ?>
                                    &bull; Issued <?php echo date('M Y', strtotime($cert['issue_date'])); ?>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Languages -->
                <?php 
                $languages = [];
                if (!empty($doctor['languages_spoken'])) {
                    $languages = array_map('trim', explode(',', $doctor['languages_spoken']));
                }
                if (!empty($languages)): 
                ?>
                <div class="content-card">
                    <h3><i class="fas fa-language"></i> Languages</h3>
                    <div class="language-tags">
                        <?php foreach ($languages as $lang): ?>
                        <span class="lang-tag"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($lang); ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php include_once '../includes/footer.php'; ?>
