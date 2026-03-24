<?php
// Load everything automatically
include '../includes/initial.php';

// Include email helper for sending status update emails
require_once __DIR__ . '/../includes/email_helper.php';

$pdo = getDatabaseConnection();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        if ($_POST['action'] === 'update_status') {
            $app_id = (int)$_POST['application_id'];
            $new_status = $_POST['status'];
            $notes = trim($_POST['notes'] ?? '');
            $send_email = isset($_POST['send_email']) && $_POST['send_email'] === '1';
            $email_notes = trim($_POST['email_notes'] ?? '');
            
            $valid_statuses = ['pending', 'reviewed', 'shortlisted', 'rejected', 'hired'];
            if (!in_array($new_status, $valid_statuses)) {
                throw new Exception('Invalid status');
            }
            
            // Get current application data before updating
            $stmt = $pdo->prepare("
                SELECT ja.*, v.title as vacancy_title, 
                       COALESCE(d1.name, d2.name) as department_name
                FROM job_applications ja
                LEFT JOIN vacancies v ON ja.vacancy_id = v.id
                LEFT JOIN departments d1 ON v.department_id = d1.id
                LEFT JOIN departments d2 ON ja.department_id = d2.id
                WHERE ja.id = ?
            ");
            $stmt->execute([$app_id]);
            $application = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$application) {
                throw new Exception('Application not found');
            }
            
            $old_status = $application['status'];
            
            // Update the status
            $stmt = $pdo->prepare("
                UPDATE job_applications 
                SET status = ?, notes = ?, reviewed_by = ?, reviewed_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$new_status, $notes, $_SESSION['user_id'] ?? null, $app_id]);
            
            // Send email notification if enabled
            $emailSent = false;
            if ($send_email && $new_status !== 'pending') {
                $emailResult = sendApplicationStatusUpdateEmail([
                    'full_name' => $application['full_name'],
                    'email' => $application['email'],
                    'position' => $application['vacancy_title'] ?? 'General Application',
                    'department' => $application['department_name'] ?? 'N/A',
                    'application_id' => $app_id,
                    'old_status' => $old_status,
                    'new_status' => $new_status,
                    'notes' => $email_notes // Use email-specific notes
                ]);
                
                $emailSent = $emailResult['success'];
                if (!$emailSent) {
                    error_log("Failed to send status update email for application #$app_id: " . $emailResult['message']);
                }
            }
            
            $_SESSION['success_message'] = 'Application status updated successfully!' . ($emailSent ? ' Email notification sent to applicant.' : '');
        }
        
        // Bulk status update with email
        if ($_POST['action'] === 'bulk_update') {
            $app_ids = $_POST['application_ids'] ?? [];
            $new_status = $_POST['bulk_status'];
            $send_email = isset($_POST['bulk_send_email']) && $_POST['bulk_send_email'] === '1';
            $email_notes = trim($_POST['bulk_email_notes'] ?? '');
            
            if (empty($app_ids)) {
                throw new Exception('No applications selected');
            }
            
            $valid_statuses = ['pending', 'reviewed', 'shortlisted', 'rejected', 'hired'];
            if (!in_array($new_status, $valid_statuses)) {
                throw new Exception('Invalid status');
            }
            
            $updated = 0;
            $emailed = 0;
            
            foreach ($app_ids as $app_id) {
                $app_id = (int)$app_id;
                
                // Get application data
                $stmt = $pdo->prepare("
                    SELECT ja.*, v.title as vacancy_title, 
                           COALESCE(d1.name, d2.name) as department_name
                    FROM job_applications ja
                    LEFT JOIN vacancies v ON ja.vacancy_id = v.id
                    LEFT JOIN departments d1 ON v.department_id = d1.id
                    LEFT JOIN departments d2 ON ja.department_id = d2.id
                    WHERE ja.id = ?
                ");
                $stmt->execute([$app_id]);
                $application = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$application) continue;
                
                $old_status = $application['status'];
                
                // Update status
                $stmt = $pdo->prepare("
                    UPDATE job_applications 
                    SET status = ?, reviewed_by = ?, reviewed_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([$new_status, $_SESSION['user_id'] ?? null, $app_id]);
                $updated++;
                
                // Send email if enabled
                if ($send_email && $new_status !== 'pending') {
                    $emailResult = sendApplicationStatusUpdateEmail([
                        'full_name' => $application['full_name'],
                        'email' => $application['email'],
                        'position' => $application['vacancy_title'] ?? 'General Application',
                        'department' => $application['department_name'] ?? 'N/A',
                        'application_id' => $app_id,
                        'old_status' => $old_status,
                        'new_status' => $new_status,
                        'notes' => $email_notes
                    ]);
                    
                    if ($emailResult['success']) {
                        $emailed++;
                    }
                }
            }
            
            $_SESSION['success_message'] = "$updated application(s) updated." . ($emailed > 0 ? " $emailed email(s) sent." : '');
        }
        
        if ($_POST['action'] === 'delete') {
            $app_id = (int)$_POST['application_id'];
            
            // Get file paths first
            $stmt = $pdo->prepare("SELECT cv_path, cover_letter_path FROM job_applications WHERE id = ?");
            $stmt->execute([$app_id]);
            $app = $stmt->fetch();
            
            // Delete files
            if ($app) {
                if ($app['cv_path'] && file_exists('../' . $app['cv_path'])) {
                    unlink('../' . $app['cv_path']);
                }
                if ($app['cover_letter_path'] && file_exists('../' . $app['cover_letter_path'])) {
                    unlink('../' . $app['cover_letter_path']);
                }
            }
            
            // Delete record
            $stmt = $pdo->prepare("DELETE FROM job_applications WHERE id = ?");
            $stmt->execute([$app_id]);
            
            $_SESSION['success_message'] = 'Application deleted successfully!';
        }
        
        header('Location: applications.php');
        exit;
        
    } catch (Exception $e) {
        $_SESSION['error_message'] = $e->getMessage();
    }
}

// Filters
$status_filter = $_GET['status'] ?? '';
$vacancy_filter = $_GET['vacancy'] ?? '';
$department_filter = $_GET['department'] ?? '';
$search = trim($_GET['search'] ?? '');

// Build query
$where = [];
$params = [];

if ($status_filter) {
    $where[] = "ja.status = ?";
    $params[] = $status_filter;
}

if ($vacancy_filter) {
    $where[] = "ja.vacancy_id = ?";
    $params[] = $vacancy_filter;
}

if ($department_filter) {
    $where[] = "v.department_id = ?";
    $params[] = $department_filter;
}

if ($search) {
    $where[] = "(ja.full_name LIKE ? OR ja.email LIKE ? OR ja.phone LIKE ? OR v.title LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$where_clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Get applications
$sql = "
    SELECT ja.*, v.title as vacancy_title, v.department_id as vacancy_department_id,
           COALESCE(d1.name, d2.name) as department_name, u.full_name as reviewer_name,
           p.position_name as interested_position
    FROM job_applications ja
    LEFT JOIN vacancies v ON ja.vacancy_id = v.id
    LEFT JOIN departments d1 ON v.department_id = d1.id
    LEFT JOIN departments d2 ON ja.department_id = d2.id
    LEFT JOIN users u ON ja.reviewed_by = u.id
    LEFT JOIN positions p ON ja.position_id = p.id
    $where_clause
    ORDER BY ja.created_at DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$applications = $stmt->fetchAll();

// Get vacancies for filter dropdown
$vacancies_list = $pdo->query("SELECT id, title FROM vacancies ORDER BY title")->fetchAll();

// Get departments for filter dropdown
$departments_list = $pdo->query("SELECT id, name FROM departments WHERE status = 'active' ORDER BY name")->fetchAll();

// Get stats
$stats = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'reviewed' THEN 1 ELSE 0 END) as reviewed,
        SUM(CASE WHEN status = 'shortlisted' THEN 1 ELSE 0 END) as shortlisted,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
        SUM(CASE WHEN status = 'hired' THEN 1 ELSE 0 END) as hired
    FROM job_applications
")->fetch();
?>

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">Job Applications</h3>
        <h6 class="op-7 mb-2">Review and manage candidate applications</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="<?php echo url('hr/vacancies.php'); ?>" class="btn btn-secondary btn-round me-2">
            <i class="fas fa-briefcase me-2"></i>Vacancies
        </a>
        <a href="<?php echo url('hr/index.php'); ?>" class="btn btn-primary btn-round">
            <i class="fas fa-arrow-left me-2"></i>HR Dashboard
        </a>
    </div>
</div>

<?php if (isset($_SESSION['success_message'])): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fas fa-check-circle me-2"></i><?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if (isset($_SESSION['error_message'])): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="fas fa-exclamation-circle me-2"></i><?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Stats Cards -->
<div class="row">
    <div class="col-sm-6 col-md-2">
        <a href="applications.php" class="card card-stats card-round <?php echo !$status_filter ? 'border border-primary' : ''; ?>">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-primary bubble-shadow-small">
                            <i class="fas fa-inbox"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Total</p>
                            <h4 class="card-title"><?php echo $stats['total']; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-sm-6 col-md-2">
        <a href="applications.php?status=pending" class="card card-stats card-round <?php echo $status_filter === 'pending' ? 'border border-warning' : ''; ?>">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-warning bubble-shadow-small">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Pending</p>
                            <h4 class="card-title"><?php echo $stats['pending']; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-sm-6 col-md-2">
        <a href="applications.php?status=reviewed" class="card card-stats card-round <?php echo $status_filter === 'reviewed' ? 'border border-info' : ''; ?>">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-info bubble-shadow-small">
                            <i class="fas fa-eye"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Reviewed</p>
                            <h4 class="card-title"><?php echo $stats['reviewed']; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-sm-6 col-md-2">
        <a href="applications.php?status=shortlisted" class="card card-stats card-round <?php echo $status_filter === 'shortlisted' ? 'border border-success' : ''; ?>">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-success bubble-shadow-small">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Shortlisted</p>
                            <h4 class="card-title"><?php echo $stats['shortlisted']; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-sm-6 col-md-2">
        <a href="applications.php?status=rejected" class="card card-stats card-round <?php echo $status_filter === 'rejected' ? 'border border-danger' : ''; ?>">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-danger bubble-shadow-small">
                            <i class="fas fa-times-circle"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Rejected</p>
                            <h4 class="card-title"><?php echo $stats['rejected']; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-sm-6 col-md-2">
        <a href="applications.php?status=hired" class="card card-stats card-round <?php echo $status_filter === 'hired' ? 'border border-success' : ''; ?>">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-success bubble-shadow-small">
                            <i class="fas fa-user-check"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Hired</p>
                            <h4 class="card-title"><?php echo $stats['hired']; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- Filters -->
<div class="card card-round mb-4">
    <div class="card-header">
        <div class="card-head-row">
            <div class="card-title"><i class="fas fa-filter me-2"></i>Filters</div>
            <?php if ($status_filter || $vacancy_filter || $department_filter || $search): ?>
            <div class="card-tools">
                <a href="applications.php" class="btn btn-sm btn-outline-secondary btn-round">
                    <i class="fas fa-times me-1"></i>Clear Filters
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Search</label>
                <input type="text" name="search" class="form-control" placeholder="Name, email, phone, vacancy..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Vacancy</label>
                <select name="vacancy" id="filter_vacancy" class="form-select">
                    <option value="">All Vacancies</option>
                    <?php foreach ($vacancies_list as $v): ?>
                    <option value="<?php echo $v['id']; ?>" <?php echo $vacancy_filter == $v['id'] ? 'selected' : ''; ?>>
                        #<?php echo $v['id']; ?> - <?php echo htmlspecialchars($v['title']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Department</label>
                <select name="department" id="filter_department" class="form-select">
                    <option value="">All Departments</option>
                    <?php foreach ($departments_list as $dept): ?>
                    <option value="<?php echo $dept['id']; ?>" <?php echo $department_filter == $dept['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($dept['name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Status</label>
                <select name="status" id="filter_status" class="form-select">
                    <option value="">All Status</option>
                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="reviewed" <?php echo $status_filter === 'reviewed' ? 'selected' : ''; ?>>Reviewed</option>
                    <option value="shortlisted" <?php echo $status_filter === 'shortlisted' ? 'selected' : ''; ?>>Shortlisted</option>
                    <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    <option value="hired" <?php echo $status_filter === 'hired' ? 'selected' : ''; ?>>Hired</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-round w-100">
                    <i class="fas fa-search me-1"></i>Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Applications Table -->
<div class="card card-round">
    <div class="card-header">
        <div class="card-head-row">
            <div class="card-title">Applications List</div>
            <div class="card-tools">
                <button type="button" class="btn btn-sm btn-primary btn-round me-2" id="bulkActionBtn" style="display: none;" data-bs-toggle="modal" data-bs-target="#bulkActionModal">
                    <i class="fas fa-tasks me-1"></i>Bulk Action (<span id="selectedCount">0</span>)
                </button>
                <span class="badge badge-info"><?php echo count($applications); ?> results</span>
            </div>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($applications)): ?>
        <div class="text-center py-5">
            <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
            <h5>No Applications Found</h5>
            <p class="text-muted">No job applications match your criteria.</p>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table id="applicationsTable" class="table table-hover">
                <thead>
                    <tr>
                        <th style="width: 40px;">
                            <input type="checkbox" id="selectAll" class="form-check-input">
                        </th>
                        <th>Applicant</th>
                        <th>Position</th>
                        <th>Contact</th>
                        <th>Applied</th>
                        <th>Status</th>
                        <th>Documents</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($applications as $app): ?>
                    <tr>
                        <td>
                            <input type="checkbox" class="form-check-input app-checkbox" value="<?php echo $app['id']; ?>" 
                                   data-name="<?php echo htmlspecialchars($app['full_name']); ?>"
                                   data-email="<?php echo htmlspecialchars($app['email']); ?>">
                        </td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="avatar avatar-sm me-3">
                                    <span class="avatar-title rounded-circle bg-primary">
                                        <?php echo strtoupper(substr($app['full_name'], 0, 2)); ?>
                                    </span>
                                </div>
                                <strong><?php echo htmlspecialchars($app['full_name']); ?></strong>
                            </div>
                        </td>
                        <td>
                            <?php if ($app['vacancy_title']): ?>
                                <span><?php echo htmlspecialchars($app['vacancy_title']); ?></span>
                            <?php elseif ($app['interested_position']): ?>
                                <span><?php echo htmlspecialchars($app['interested_position']); ?></span>
                                <br><small class="text-info"><i class="fas fa-info-circle"></i> General Application</small>
                            <?php else: ?>
                                <span class="text-muted">Not Specified</span>
                            <?php endif; ?>
                            <?php if ($app['department_name']): ?>
                            <br><small class="text-muted"><?php echo htmlspecialchars($app['department_name']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <small>
                                <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($app['email']); ?><br>
                                <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($app['phone']); ?>
                            </small>
                        </td>
                        <td><?php echo date('M j, Y', strtotime($app['created_at'])); ?></td>
                        <td>
                            <?php
                            $badge_class = match($app['status']) {
                                'pending' => 'badge-warning',
                                'reviewed' => 'badge-info',
                                'shortlisted' => 'badge-success',
                                'rejected' => 'badge-danger',
                                'hired' => 'badge-primary',
                                default => 'badge-secondary'
                            };
                            ?>
                            <span class="badge <?php echo $badge_class; ?>"><?php echo ucfirst($app['status']); ?></span>
                        </td>
                        <td>
                            <?php if ($app['cv_path']): ?>
                            <a href="<?php echo url($app['cv_path']); ?>" target="_blank" class="btn btn-link btn-sm p-0" title="Download CV">
                                <i class="fas fa-file-pdf text-danger"></i> CV
                            </a>
                            <?php endif; ?>
                            <?php if ($app['cover_letter_path']): ?>
                            <a href="<?php echo url($app['cover_letter_path']); ?>" target="_blank" class="btn btn-link btn-sm p-0 ms-2" title="Cover Letter">
                                <i class="fas fa-file-alt text-info"></i> Letter
                            </a>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <button type="button" class="btn btn-info btn-sm btn-round" data-bs-toggle="modal" data-bs-target="#viewModal<?php echo $app['id']; ?>" title="View">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button type="button" class="btn btn-success btn-sm btn-round" data-bs-toggle="modal" data-bs-target="#statusModal<?php echo $app['id']; ?>" title="Update Status">
                                <i class="fas fa-edit"></i>
                            </button>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Delete this application?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                                <button type="submit" class="btn btn-danger btn-sm btn-round" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modals -->
<?php foreach ($applications as $app): ?>
<!-- View Modal -->
<div class="modal fade" id="viewModal<?php echo $app['id']; ?>" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user me-2"></i>Application Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <h6 class="text-muted mb-3">Applicant Information</h6>
                        <p class="mb-2"><strong>Name:</strong> <?php echo htmlspecialchars($app['full_name']); ?></p>
                        <p class="mb-2"><strong>Email:</strong> <?php echo htmlspecialchars($app['email']); ?></p>
                        <p class="mb-2"><strong>Phone:</strong> <?php echo htmlspecialchars($app['phone']); ?></p>
                        <p class="mb-2"><strong>Applied:</strong> <?php echo date('F j, Y g:i A', strtotime($app['created_at'])); ?></p>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted mb-3">Position Details</h6>
                        <p class="mb-2"><strong>Position:</strong> <?php echo htmlspecialchars($app['vacancy_title'] ?? 'Unknown'); ?></p>
                        <p class="mb-2"><strong>Department:</strong> <?php echo htmlspecialchars($app['department_name'] ?? 'N/A'); ?></p>
                        <p class="mb-2"><strong>Status:</strong> <span class="badge <?php echo $badge_class; ?>"><?php echo ucfirst($app['status']); ?></span></p>
                        <?php if ($app['reviewed_by']): ?>
                        <p class="mb-2"><strong>Reviewed by:</strong> <?php echo htmlspecialchars($app['reviewer_name'] ?? 'Unknown'); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if ($app['cover_message']): ?>
                <div class="mb-4">
                    <h6 class="text-muted mb-2">Cover Message</h6>
                    <div class="p-3 bg-light rounded"><?php echo nl2br(htmlspecialchars($app['cover_message'])); ?></div>
                </div>
                <?php endif; ?>
                
                <?php if ($app['notes']): ?>
                <div class="mb-4">
                    <h6 class="text-muted mb-2">HR Notes</h6>
                    <div class="p-3 bg-warning bg-opacity-10 rounded"><?php echo nl2br(htmlspecialchars($app['notes'])); ?></div>
                </div>
                <?php endif; ?>
                
                <div class="d-flex gap-2">
                    <?php if ($app['cv_path']): ?>
                    <a href="<?php echo url($app['cv_path']); ?>" target="_blank" class="btn btn-outline-primary btn-round">
                        <i class="fas fa-file-pdf me-2"></i>Download CV
                    </a>
                    <?php endif; ?>
                    <?php if ($app['cover_letter_path']): ?>
                    <a href="<?php echo url($app['cover_letter_path']); ?>" target="_blank" class="btn btn-outline-info btn-round">
                        <i class="fas fa-file-alt me-2"></i>Download Cover Letter
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-round" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Status Update Modal -->
<div class="modal fade" id="statusModal<?php echo $app['id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Update Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Applicant</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($app['full_name']); ?>" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select" required>
                            <option value="pending" <?php echo $app['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="reviewed" <?php echo $app['status'] === 'reviewed' ? 'selected' : ''; ?>>Reviewed</option>
                            <option value="shortlisted" <?php echo $app['status'] === 'shortlisted' ? 'selected' : ''; ?>>Shortlisted</option>
                            <option value="rejected" <?php echo $app['status'] === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                            <option value="hired" <?php echo $app['status'] === 'hired' ? 'selected' : ''; ?>>Hired</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Internal Notes (not sent to applicant)</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Internal notes..."><?php echo htmlspecialchars($app['notes'] ?? ''); ?></textarea>
                    </div>
                    
                    <hr>
                    <h6 class="mb-3"><i class="fas fa-envelope me-2"></i>Email Notification</h6>
                    
                    <div class="form-check mb-3">
                        <input type="checkbox" name="send_email" value="1" class="form-check-input" id="sendEmail<?php echo $app['id']; ?>" checked>
                        <label class="form-check-label" for="sendEmail<?php echo $app['id']; ?>">
                            Send email notification to applicant
                        </label>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Message to Applicant (optional)</label>
                        <textarea name="email_notes" class="form-control" rows="3" placeholder="e.g., Please come for interview on Monday at 10 AM..."></textarea>
                        <small class="text-muted">This message will be included in the email sent to the applicant.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-round" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-round">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>

<!-- DataTables Initialization -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof jQuery === 'undefined') {
        console.error('jQuery not loaded');
        return;
    }
    
    var table = $('#applicationsTable').DataTable({
        "pageLength": <?php echo (int)getSetting('records_per_page', 25); ?>,
        "order": [[4, "desc"]],
        "columnDefs": [
            { "orderable": false, "targets": [0, 6, 7] }
        ],
        "responsive": true,
        "language": {
            "search": "Search:",
            "lengthMenu": "Show _MENU_ entries",
            "info": "Showing _START_ to _END_ of _TOTAL_ applications",
            "infoEmpty": "No applications found",
            "infoFiltered": "(filtered from _MAX_ total)",
            "paginate": {
                "first": "First",
                "last": "Last",
                "next": "Next",
                "previous": "Previous"
            }
        }
    });
    
    // Store selected IDs (persists across pagination)
    var selectedIds = new Set();
    
    // Select all checkbox - only selects visible rows on current page
    $('#selectAll').on('change', function() {
        var isChecked = this.checked;
        // Get all checkboxes on current page
        table.rows({page: 'current'}).nodes().each(function() {
            var checkbox = $(this).find('.app-checkbox');
            checkbox.prop('checked', isChecked);
            var id = checkbox.val();
            if (isChecked) {
                selectedIds.add(id);
            } else {
                selectedIds.delete(id);
            }
        });
        updateBulkButton();
    });
    
    // Individual checkbox change
    $(document).on('change', '.app-checkbox', function() {
        var id = $(this).val();
        if (this.checked) {
            selectedIds.add(id);
        } else {
            selectedIds.delete(id);
        }
        updateBulkButton();
        updateSelectAllState();
    });
    
    // Update select all checkbox state based on current page
    function updateSelectAllState() {
        var pageCheckboxes = table.rows({page: 'current'}).nodes().find('.app-checkbox');
        var total = pageCheckboxes.length;
        var checked = pageCheckboxes.filter(':checked').length;
        $('#selectAll').prop('checked', total > 0 && total === checked);
        $('#selectAll').prop('indeterminate', checked > 0 && checked < total);
    }
    
    // Restore checkbox state when page changes
    table.on('draw', function() {
        table.rows().nodes().each(function() {
            var checkbox = $(this).find('.app-checkbox');
            var id = checkbox.val();
            checkbox.prop('checked', selectedIds.has(id));
        });
        updateSelectAllState();
        updateBulkButton();
    });
    
    function updateBulkButton() {
        var count = selectedIds.size;
        $('#selectedCount').text(count);
        if (count > 0) {
            $('#bulkActionBtn').fadeIn();
        } else {
            $('#bulkActionBtn').fadeOut();
        }
    }
    
    // Prepare bulk action modal
    $('#bulkActionModal').on('show.bs.modal', function() {
        var selected = [];
        
        // Get data for all selected IDs
        table.rows().every(function() {
            var checkbox = $(this.node()).find('.app-checkbox');
            var id = checkbox.val();
            if (selectedIds.has(id)) {
                selected.push({
                    id: id,
                    name: checkbox.data('name'),
                    email: checkbox.data('email')
                });
            }
        });
        
        // Update selected list
        var html = '<ul class="list-unstyled mb-0" style="max-height: 150px; overflow-y: auto;">';
        selected.forEach(function(app) {
            html += '<li><i class="fas fa-user me-2"></i>' + app.name + ' <small class="text-muted">(' + app.email + ')</small></li>';
        });
        html += '</ul>';
        $('#selectedApplicantsList').html(html);
        
        // Add hidden inputs for selected IDs
        $('#bulkAppIds').empty();
        selected.forEach(function(app) {
            $('#bulkAppIds').append('<input type="hidden" name="application_ids[]" value="' + app.id + '">');
        });
    });
});
</script>

<!-- Bulk Action Modal -->
<div class="modal fade" id="bulkActionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="bulk_update">
                <div id="bulkAppIds"></div>
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-tasks me-2"></i>Bulk Action</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Selected Applicants</label>
                        <div id="selectedApplicantsList" class="p-2 bg-light rounded"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Change Status To</label>
                        <select name="bulk_status" class="form-select" required>
                            <option value="">-- Select Status --</option>
                            <option value="reviewed">Reviewed</option>
                            <option value="shortlisted">Shortlisted</option>
                            <option value="rejected">Rejected</option>
                            <option value="hired">Hired</option>
                        </select>
                    </div>
                    
                    <hr>
                    <h6 class="mb-3"><i class="fas fa-envelope me-2"></i>Email Notification</h6>
                    
                    <div class="form-check mb-3">
                        <input type="checkbox" name="bulk_send_email" value="1" class="form-check-input" id="bulkSendEmail" checked>
                        <label class="form-check-label" for="bulkSendEmail">
                            Send email notification to all selected applicants
                        </label>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Message to Applicants (optional)</label>
                        <textarea name="bulk_email_notes" class="form-control" rows="3" placeholder="e.g., Please come for interview on Monday at 10 AM..."></textarea>
                        <small class="text-muted">This message will be included in all emails sent.</small>
                    </div>
                    
                    <div class="alert alert-warning mb-0">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Warning:</strong> This action will update all selected applications and send emails if enabled.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-round" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-round">
                        <i class="fas fa-check me-1"></i>Apply to All
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

