<?php
/**
 * Career Details Page - View Job Vacancy and Apply
 */

// Include initial setup
include_once '../includes/initial.php';

// Include email helper for sending confirmation emails
require_once __DIR__ . '/../../includes/email_helper.php';

// Get vacancy ID from URL
$vacancy_id = $_GET['id'] ?? null;

if (!$vacancy_id || !is_numeric($vacancy_id)) {
    header('Location: ' . url('careers'));
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Fetch vacancy details
    $stmt = $pdo->prepare("
        SELECT v.*, 
               d.name as department_name,
               p.position_name,
               (SELECT COUNT(*) FROM job_applications ja WHERE ja.vacancy_id = v.id) as applicants_count
        FROM vacancies v
        LEFT JOIN departments d ON v.department_id = d.id
        LEFT JOIN positions p ON v.position_id = p.id
        WHERE v.id = ? AND v.is_active = 1
    ");
    $stmt->execute([$vacancy_id]);
    $vacancy = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$vacancy) {
        header('Location: ' . url('careers'));
        exit;
    }
    
} catch (Exception $e) {
    error_log("Error fetching vacancy: " . $e->getMessage());
    header('Location: ' . url('careers'));
    exit;
}

// Handle application submission
$applicationMessage = '';
$applicationError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'apply') {
    try {
        // Validate required fields
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $coverMessage = trim($_POST['cover_message'] ?? '');
        
        if (empty($fullName) || empty($email) || empty($phone)) {
            throw new Exception('Please fill in all required fields.');
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Please enter a valid email address.');
        }
        
        // Handle CV upload
        $cvPath = null;
        if (isset($_FILES['cv']) && $_FILES['cv']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
            if (!in_array($_FILES['cv']['type'], $allowed)) {
                throw new Exception('Please upload a PDF or DOC/DOCX file for your CV.');
            }
            
            $maxSize = 5 * 1024 * 1024; // 5MB
            if ($_FILES['cv']['size'] > $maxSize) {
                throw new Exception('CV file size must be less than 5MB.');
            }
            
            $uploadDir = '../../uploads/applications/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $ext = pathinfo($_FILES['cv']['name'], PATHINFO_EXTENSION);
            $cvFilename = 'cv_' . time() . '_' . uniqid() . '.' . $ext;
            $cvDestination = $uploadDir . $cvFilename;
            
            if (move_uploaded_file($_FILES['cv']['tmp_name'], $cvDestination)) {
                $cvPath = 'uploads/applications/' . $cvFilename;
            }
        }
        
        // Handle Cover Letter upload (optional)
        $coverLetterPath = null;
        if (isset($_FILES['cover_letter']) && $_FILES['cover_letter']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
            if (!in_array($_FILES['cover_letter']['type'], $allowed)) {
                throw new Exception('Please upload a PDF or DOC/DOCX file for your Cover Letter.');
            }
            
            $maxSize = 5 * 1024 * 1024; // 5MB
            if ($_FILES['cover_letter']['size'] > $maxSize) {
                throw new Exception('Cover Letter file size must be less than 5MB.');
            }
            
            $uploadDir = '../../uploads/applications/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $ext = pathinfo($_FILES['cover_letter']['name'], PATHINFO_EXTENSION);
            $clFilename = 'cover_letter_' . time() . '_' . uniqid() . '.' . $ext;
            $clDestination = $uploadDir . $clFilename;
            
            if (move_uploaded_file($_FILES['cover_letter']['tmp_name'], $clDestination)) {
                $coverLetterPath = 'uploads/applications/' . $clFilename;
            }
        }
        
        // Insert application into database
        $stmt = $pdo->prepare("
            INSERT INTO job_applications (vacancy_id, full_name, email, phone, cv_path, cover_letter_path, cover_message, status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
        ");
        $stmt->execute([
            $vacancy_id,
            $fullName,
            $email,
            $phone,
            $cvPath,
            $coverLetterPath,
            $coverMessage
        ]);
        
        // Get the new application ID
        $applicationId = $pdo->lastInsertId();
        
        // Send confirmation email to applicant
        $emailResult = sendJobApplicationConfirmation([
            'full_name' => $fullName,
            'email' => $email,
            'position' => $vacancy['title'],
            'department' => $vacancy['department_name'] ?? 'N/A',
            'application_id' => $applicationId
        ]);
        
        // Log email result but don't fail the application if email fails
        if (!$emailResult['success']) {
            error_log("Failed to send job application confirmation email: " . $emailResult['message']);
        }
        
        $applicationMessage = 'Your application has been submitted successfully! We will contact you soon.';
        
        // Add email confirmation note if email was sent
        if ($emailResult['success']) {
            $applicationMessage .= ' A confirmation email has been sent to your email address.';
        }
        
    } catch (Exception $e) {
        $applicationError = $e->getMessage();
    }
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

// SEO data
$page_title = $vacancy['title'] . ' - Career Opportunity';
$page_description = substr(strip_tags($vacancy['description'] ?? ''), 0, 160);

// Include header
include_once '../includes/header.php';

$hospital_name = getSystemSetting('hospital_name', 'hospital', 'MediQ BNH Hospital');
?>

<style>
/* Career Details Page Styles */
.career-detail-hero {
    background: var(--db-primary);
    padding: 60px 0;
    color: white;
    position: relative;
}
.career-detail-hero::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="50" cy="50" r="40" fill="rgba(255,255,255,0.03)"/></svg>');
    background-size: 200px;
}
.breadcrumb-nav {
    margin-bottom: 20px;
}
.breadcrumb-nav a {
    color: rgba(255,255,255,0.8);
    text-decoration: none;
    transition: color 0.3s;
}
.breadcrumb-nav a:hover {
    color: white;
}
.breadcrumb-nav span {
    color: rgba(255,255,255,0.6);
    margin: 0 10px;
}
.job-title-hero {
    font-size: 2.5rem;
    font-weight: 800;
    margin-bottom: 15px;
    color: #ffffff !important;
}
.job-meta-hero {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    margin-top: 20px;
}
.job-meta-item {
    display: flex;
    align-items: center;
    gap: 8px;
    color: rgba(255,255,255,0.9);
    font-size: 15px;
}
.job-meta-item i {
    width: 35px;
    height: 35px;
    background: rgba(255,255,255,0.15);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.priority-badge {
    display: inline-block;
    padding: 6px 15px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.priority-urgent {
    background: #ff4757;
    color: white;
}
.priority-high {
    background: #ffa502;
    color: white;
}

/* Main Content */
.career-detail-content {
    padding: 50px 0 80px;
    background: #f8f9fa;
}
.detail-card {
    background: white;
    border-radius: 20px;
    padding: 35px;
    box-shadow: 0 5px 30px rgba(0,0,0,0.08);
    margin-bottom: 30px;
}
.detail-card h3 {
    font-size: 1.3rem;
    font-weight: 700;
    color: #2d3436;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 12px;
}
.detail-card h3 i {
    width: 40px;
    height: 40px;
    background: var(--db-primary);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1rem;
}
.detail-card p, .detail-card ul {
    color: #636e72;
    line-height: 1.8;
    font-size: 15px;
}
.detail-card ul {
    padding-left: 20px;
}
.detail-card ul li {
    margin-bottom: 10px;
}

/* Feature Image */
.feature-image-container {
    border-radius: 20px;
    overflow: hidden;
    margin-bottom: 30px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.1);
}
.feature-image-container img {
    width: 100%;
    max-height: 400px;
    object-fit: cover;
}

/* Application Form */
.apply-card {
    background: white;
    border-radius: 20px;
    padding: 35px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.1);
    position: sticky;
    top: 100px;
}
.apply-card h3 {
    font-size: 1.5rem;
    font-weight: 700;
    color: #2d3436;
    margin-bottom: 25px;
    text-align: center;
}
.apply-card .form-label {
    font-weight: 600;
    color: #2d3436;
    margin-bottom: 8px;
}
.apply-card .form-control {
    border: 2px solid #e9ecef;
    border-radius: 12px;
    padding: 12px 18px;
    font-size: 15px;
    transition: all 0.3s;
}
.apply-card .form-control:focus {
    border-color: var(--db-primary, var(--primary-color, #1e3c72));
    box-shadow: 0 0 0 4px rgba(var(--primary-rgb, 30, 60, 114), 0.1);
}
.apply-card textarea.form-control {
    min-height: 100px;
    resize: vertical;
}
.btn-apply-now {
    background: var(--db-primary);
    color: white;
    padding: 15px 30px;
    border: none;
    border-radius: 12px;
    font-weight: 600;
    font-size: 16px;
    width: 100%;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}
.btn-apply-now:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 30px rgba(var(--primary-rgb, 30, 60, 114), 0.4);
    color: white;
}
.file-upload-info {
    font-size: 13px;
    color: #636e72;
    margin-top: 5px;
}
.required-star {
    color: #ff4757;
}
.deadline-alert {
    background: var(--db-secondary, #ff4757);
    color: white;
    padding: 15px 20px;
    border-radius: 12px;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 12px;
}
.deadline-alert i {
    font-size: 1.5rem;
}
.position-info {
    background: #f8f9fa;
    border-radius: 12px;
    padding: 15px;
    margin-bottom: 20px;
    text-align: center;
}
.position-info small {
    color: #636e72;
    display: block;
    margin-bottom: 5px;
}
.position-info strong {
    color: var(--db-primary, var(--primary-color, #1e3c72));
    font-size: 1.1rem;
}

/* Success/Error Messages */
.alert-success-custom {
    background: var(--db-accent, #00b894);
    color: white;
    border: none;
    border-radius: 15px;
    padding: 20px 25px;
    margin-bottom: 25px;
}
.alert-error-custom {
    background: var(--db-secondary, #ff4757);
    color: white;
    border: none;
    border-radius: 15px;
    padding: 20px 25px;
    margin-bottom: 25px;
}

/* Related Jobs */
.related-jobs {
    padding: 60px 0;
    background: white;
}
.related-jobs h2 {
    font-size: 2rem;
    font-weight: 700;
    text-align: center;
    margin-bottom: 40px;
    color: #2d3436;
}

/* Responsive */
@media (max-width: 991px) {
    .job-title-hero {
        font-size: 2rem;
    }
    .apply-card {
        position: relative;
        top: 0;
        margin-top: 30px;
    }
}
@media (max-width: 767px) {
    .job-title-hero {
        font-size: 1.75rem;
    }
    .job-meta-hero {
        flex-direction: column;
        gap: 15px;
    }
}
</style>

<?php
// Hero configuration
$priority_text = in_array($vacancy['priority'], ['urgent', 'high']) ? ucfirst($vacancy['priority']) . ' Hiring - ' : '';
$hero_config = [
    'badge_icon' => 'fas fa-briefcase',
    'badge_text' => $priority_text . formatEmploymentType($vacancy['employment_type']),
    'title' => htmlspecialchars($vacancy['title']),
    'subtitle' => ($vacancy['department_name'] ?? 'General Department') . ' • ' . $vacancy['vacancies_count'] . ' Opening' . ($vacancy['vacancies_count'] > 1 ? 's' : '') . ' • ' . formatSalary($vacancy['starting_salary'], $vacancy['salary_negotiable']),
    'show_cta' => true,
    'cta_text' => 'Apply Now',
    'cta_link' => '#apply-form',
    'cta_icon' => 'fas fa-paper-plane'
];
include_once '../includes/components/hero-section.php';
?>

<!-- Main Content -->
<section class="career-detail-content">
    <div class="container">
        <div class="row">
            <!-- Left Column - Job Details -->
            <div class="col-lg-7">
                <?php if (!empty($vacancy['feature_image'])): ?>
                <div class="feature-image-container">
                    <img src="<?php echo url($vacancy['feature_image']); ?>" alt="<?php echo htmlspecialchars($vacancy['title']); ?>">
                </div>
                <?php endif; ?>
                
                <!-- Description -->
                <div class="detail-card">
                    <h3><i class="fas fa-info-circle"></i>Job Description</h3>
                    <div class="content">
                        <?php echo nl2br(htmlspecialchars($vacancy['description'] ?? 'No description available.')); ?>
                    </div>
                </div>
                
                <!-- Requirements -->
                <?php if (!empty($vacancy['requirements'])): ?>
                <div class="detail-card">
                    <h3><i class="fas fa-check-circle"></i>Requirements</h3>
                    <div class="content">
                        <?php 
                        $requirements = $vacancy['requirements'];
                        $reqLines = array_filter(explode("\n", $requirements));
                        if (count($reqLines) > 1): ?>
                            <ul>
                                <?php foreach ($reqLines as $line): 
                                    $line = trim(preg_replace('/^[\s•\-\*]+/', '', $line));
                                    if ($line): ?>
                                    <li><?php echo htmlspecialchars($line); ?></li>
                                <?php endif; endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p><?php echo nl2br(htmlspecialchars($requirements)); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Benefits -->
                <?php if (!empty($vacancy['benefits'])): ?>
                <div class="detail-card">
                    <h3><i class="fas fa-gift"></i>Benefits</h3>
                    <div class="content">
                        <?php 
                        $benefits = $vacancy['benefits'];
                        $benLines = array_filter(explode("\n", $benefits));
                        if (count($benLines) > 1): ?>
                            <ul>
                                <?php foreach ($benLines as $line): 
                                    $line = trim(preg_replace('/^[\s•\-\*]+/', '', $line));
                                    if ($line): ?>
                                    <li><?php echo htmlspecialchars($line); ?></li>
                                <?php endif; endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p><?php echo nl2br(htmlspecialchars($benefits)); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Right Column - Application Form -->
            <div class="col-lg-5">
                <div class="apply-card">
                    <h3><i class="fas fa-paper-plane me-2"></i>Apply Now</h3>
                    
                    <?php if ($applicationMessage): ?>
                        <div class="alert-success-custom">
                            <i class="fas fa-check-circle me-2"></i><?php echo $applicationMessage; ?>
                        </div>
                    <?php elseif ($applicationError): ?>
                        <div class="alert-error-custom">
                            <i class="fas fa-exclamation-circle me-2"></i><?php echo $applicationError; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php 
                    $deadline = $vacancy['application_deadline'] ? new DateTime($vacancy['application_deadline']) : null;
                    $now = new DateTime('today');
                    
                    // Check if deadline has passed (deadline day is still valid)
                    $isExpired = false;
                    $daysLeft = null;
                    
                    if ($deadline) {
                        $deadlineEndOfDay = clone $deadline;
                        $deadlineEndOfDay->setTime(23, 59, 59);
                        $isExpired = $deadlineEndOfDay < $now;
                        
                        if (!$isExpired) {
                            $diff = $now->diff($deadline);
                            $daysLeft = $diff->days;
                        }
                    }
                    ?>
                    
                    <?php if ($deadline && !$isExpired && $daysLeft !== null && $daysLeft <= 7): ?>
                    <div class="deadline-alert">
                        <i class="fas fa-clock"></i>
                        <div>
                            <?php if ($daysLeft === 0): ?>
                                <strong>Last Day!</strong> Today is the last day to apply.<br>
                            <?php else: ?>
                                <strong>Hurry!</strong> Only <?php echo $daysLeft; ?> day<?php echo $daysLeft > 1 ? 's' : ''; ?> left to apply.<br>
                            <?php endif; ?>
                            <small>Deadline: <?php echo $deadline->format('M j, Y'); ?></small>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($isExpired): ?>
                        <div class="alert-error-custom">
                            <i class="fas fa-calendar-times me-2"></i>
                            Applications for this position have closed on <?php echo $deadline->format('M j, Y'); ?>.
                        </div>
                        <a href="<?php echo url('careers'); ?>" class="btn btn-outline-primary w-100">
                            <i class="fas fa-arrow-left me-2"></i>View Other Openings
                        </a>
                    <?php elseif (!$applicationMessage): ?>
                    
                    <div class="position-info">
                        <small>Position Applied For</small>
                        <strong><?php echo htmlspecialchars($vacancy['title']); ?></strong>
                    </div>
                    
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="apply">
                        
                        <div class="mb-3">
                            <label class="form-label">Full Name <span class="required-star">*</span></label>
                            <input type="text" class="form-control" name="full_name" required placeholder="Enter your full name">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Email Address <span class="required-star">*</span></label>
                            <input type="email" class="form-control" name="email" required placeholder="Enter your email">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Phone Number <span class="required-star">*</span></label>
                            <input type="tel" class="form-control" name="phone" required placeholder="Enter your phone number">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Upload CV</label>
                            <input type="file" class="form-control" name="cv" accept=".pdf,.doc,.docx">
                            <p class="file-upload-info">
                                <i class="fas fa-info-circle me-1"></i>Accepted formats: PDF, DOC, DOCX (Max 5MB)
                            </p>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Upload Cover Letter <span class="text-muted">(Optional)</span></label>
                            <input type="file" class="form-control" name="cover_letter" accept=".pdf,.doc,.docx">
                            <p class="file-upload-info">
                                <i class="fas fa-info-circle me-1"></i>Accepted formats: PDF, DOC, DOCX (Max 5MB)
                            </p>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label">Cover Message <span class="text-muted">(Optional)</span></label>
                            <textarea class="form-control" name="cover_message" rows="4" placeholder="Tell us why you're interested in this position..."></textarea>
                        </div>
                        
                        <!-- Submit Button with Loading State -->
                        <button type="submit" class="btn-apply-now" id="submitBtn">
                            <span class="btn-text">
                                <i class="fas fa-paper-plane"></i>Submit Application
                            </span>
                            <span class="btn-loading" style="display: none;">
                                <i class="fas fa-spinner fa-spin"></i>Submitting...
                            </span>
                        </button>
                        
                        <!-- Loading Overlay -->
                        <div id="loadingOverlay" style="display: none;">
                            <div class="loading-content">
                                <div class="loading-spinner">
                                    <i class="fas fa-circle-notch fa-spin fa-3x text-primary"></i>
                                </div>
                                <h5 class="mt-3 mb-2">Submitting Your Application</h5>
                                <p class="text-muted mb-3">Please wait while we process your application...</p>
                                <div class="progress" style="height: 8px; width: 100%; max-width: 300px;">
                                    <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" id="uploadProgress" style="width: 0%"></div>
                                </div>
                                <small class="text-muted mt-2" id="progressText">Uploading documents...</small>
                            </div>
                        </div>
                    </form>
                    
                    <style>
                    #loadingOverlay {
                        position: fixed;
                        top: 0;
                        left: 0;
                        width: 100%;
                        height: 100%;
                        background: rgba(255, 255, 255, 0.95);
                        z-index: 9999;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                    }
                    .loading-content {
                        text-align: center;
                        padding: 40px;
                        background: white;
                        border-radius: 16px;
                        box-shadow: 0 10px 40px rgba(0,0,0,0.1);
                        max-width: 400px;
                    }
                    .loading-spinner {
                        margin-bottom: 10px;
                    }
                    .btn-apply-now:disabled {
                        opacity: 0.7;
                        cursor: not-allowed;
                    }
                    </style>
                    
                    <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        const form = document.querySelector('form[enctype="multipart/form-data"]');
                        const submitBtn = document.getElementById('submitBtn');
                        const btnText = submitBtn.querySelector('.btn-text');
                        const btnLoading = submitBtn.querySelector('.btn-loading');
                        const loadingOverlay = document.getElementById('loadingOverlay');
                        const progressBar = document.getElementById('uploadProgress');
                        const progressText = document.getElementById('progressText');
                        
                        form.addEventListener('submit', function(e) {
                            // Show loading state
                            btnText.style.display = 'none';
                            btnLoading.style.display = 'inline';
                            submitBtn.disabled = true;
                            loadingOverlay.style.display = 'flex';
                            
                            // Simulate progress animation
                            let progress = 0;
                            const messages = [
                                'Uploading documents...',
                                'Validating information...',
                                'Processing application...',
                                'Almost done...'
                            ];
                            let msgIndex = 0;
                            
                            const progressInterval = setInterval(function() {
                                if (progress < 90) {
                                    progress += Math.random() * 15;
                                    if (progress > 90) progress = 90;
                                    progressBar.style.width = progress + '%';
                                    
                                    // Update message
                                    if (progress > 25 && msgIndex < 1) {
                                        msgIndex = 1;
                                        progressText.textContent = messages[msgIndex];
                                    } else if (progress > 50 && msgIndex < 2) {
                                        msgIndex = 2;
                                        progressText.textContent = messages[msgIndex];
                                    } else if (progress > 75 && msgIndex < 3) {
                                        msgIndex = 3;
                                        progressText.textContent = messages[msgIndex];
                                    }
                                }
                            }, 300);
                            
                            // Form will submit normally
                        });
                    });
                    </script>
                    
                    <?php else: ?>
                    <div class="text-center mt-3">
                        <a href="<?php echo url('careers'); ?>" class="btn btn-outline-primary">
                            <i class="fas fa-arrow-left me-2"></i>View More Openings
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php
// Include footer
include_once '../includes/footer.php';
?>
