<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';

$message = '';
$error = '';

// Handle file upload
function uploadFeatureImage($file) {
    if ($file['error'] !== UPLOAD_ERR_OK || empty($file['tmp_name'])) {
        return null;
    }
    
    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowed)) {
        return null;
    }
    
    $uploadDir = '../uploads/vacancies/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'vacancy_' . time() . '_' . uniqid() . '.' . $ext;
    $destination = $uploadDir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return 'uploads/vacancies/' . $filename;
    }
    
    return null;
}

try {
    $pdo = getDatabaseConnection();
    
    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'add') {
            // Handle image upload
            $featureImage = null;
            if (isset($_FILES['feature_image']) && $_FILES['feature_image']['error'] === UPLOAD_ERR_OK) {
                $featureImage = uploadFeatureImage($_FILES['feature_image']);
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO vacancies (title, position_id, department_id, location, employment_type, 
                    vacancies_count, starting_salary, salary_negotiable, feature_image, description, requirements, benefits, 
                    application_deadline, priority, is_active, created_by) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $_POST['title'],
                $_POST['position_id'] ?: null,
                $_POST['department_id'] ?: null,
                $_POST['location'] ?: null,
                $_POST['employment_type'] ?: 'full_time',
                $_POST['vacancies_count'] ?: 1,
                isset($_POST['salary_negotiable']) ? null : ($_POST['starting_salary'] ?: null),
                isset($_POST['salary_negotiable']) ? 1 : 0,
                $featureImage,
                $_POST['description'] ?: null,
                $_POST['requirements'] ?: null,
                $_POST['benefits'] ?: null,
                $_POST['application_deadline'] ?: null,
                $_POST['priority'] ?: 'normal',
                isset($_POST['is_active']) ? 1 : 0,
                $_SESSION['user_id'] ?? null
            ]);
            $message = 'Vacancy posted successfully!';
        } elseif ($action === 'edit') {
            // Handle image upload
            $featureImage = $_POST['existing_feature_image'] ?: null;
            if (isset($_FILES['feature_image']) && $_FILES['feature_image']['error'] === UPLOAD_ERR_OK) {
                $newImage = uploadFeatureImage($_FILES['feature_image']);
                if ($newImage) {
                    // Delete old image if exists
                    if ($featureImage && file_exists('../' . $featureImage)) {
                        unlink('../' . $featureImage);
                    }
                    $featureImage = $newImage;
                }
            }
            
            $stmt = $pdo->prepare("
                UPDATE vacancies 
                SET title = ?, position_id = ?, department_id = ?, location = ?, employment_type = ?,
                    vacancies_count = ?, starting_salary = ?, salary_negotiable = ?, feature_image = ?, description = ?, 
                    requirements = ?, benefits = ?, application_deadline = ?, priority = ?, 
                    is_active = ?, updated_by = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $_POST['title'],
                $_POST['position_id'] ?: null,
                $_POST['department_id'] ?: null,
                $_POST['location'] ?: null,
                $_POST['employment_type'] ?: 'full_time',
                $_POST['vacancies_count'] ?: 1,
                isset($_POST['salary_negotiable']) ? null : ($_POST['starting_salary'] ?: null),
                isset($_POST['salary_negotiable']) ? 1 : 0,
                $featureImage,
                $_POST['description'] ?: null,
                $_POST['requirements'] ?: null,
                $_POST['benefits'] ?: null,
                $_POST['application_deadline'] ?: null,
                $_POST['priority'] ?: 'normal',
                isset($_POST['is_active']) ? 1 : 0,
                $_SESSION['user_id'] ?? null,
                $_POST['vacancy_id']
            ]);
            $message = 'Vacancy updated successfully!';
        } elseif ($action === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM vacancies WHERE id = ?");
            $stmt->execute([$_POST['vacancy_id']]);
            $message = 'Vacancy deleted successfully!';
        } elseif ($action === 'toggle_status') {
            $stmt = $pdo->prepare("UPDATE vacancies SET is_active = NOT is_active WHERE id = ?");
            $stmt->execute([$_POST['vacancy_id']]);
            $message = 'Vacancy status updated successfully!';
        }
    }
    
    // Get all vacancies with related info and application count
    $vacancies_sql = "
        SELECT v.*, d.name as department_name, p.position_name,
               DATEDIFF(v.application_deadline, CURDATE()) as days_remaining,
               (SELECT COUNT(*) FROM job_applications ja WHERE ja.vacancy_id = v.id) as application_count
        FROM vacancies v
        LEFT JOIN departments d ON v.department_id = d.id
        LEFT JOIN positions p ON v.position_id = p.id
        ORDER BY 
            CASE v.priority 
                WHEN 'urgent' THEN 1 
                WHEN 'high' THEN 2 
                WHEN 'normal' THEN 3 
                WHEN 'low' THEN 4 
            END,
            v.created_at DESC
    ";
    $stmt = $pdo->query($vacancies_sql);
    $vacancies = $stmt->fetchAll();
    
    // Get all departments for the dropdown
    $stmt = $pdo->query("SELECT id, name FROM departments WHERE status = 'active' ORDER BY name");
    $departments = $stmt->fetchAll();
    
    // Get all positions for the dropdown
    $stmt = $pdo->query("SELECT id, position_name FROM positions WHERE is_active = 1 ORDER BY position_name");
    $positions = $stmt->fetchAll();
    
    // Statistics
    $active_vacancies = count(array_filter($vacancies, fn($v) => $v['is_active']));
    $urgent_vacancies = count(array_filter($vacancies, fn($v) => $v['priority'] === 'urgent' && $v['is_active']));
    $total_openings = array_sum(array_map(fn($v) => $v['is_active'] ? $v['vacancies_count'] : 0, $vacancies));
    $expiring_soon = count(array_filter($vacancies, fn($v) => $v['is_active'] && $v['days_remaining'] !== null && $v['days_remaining'] <= 7 && $v['days_remaining'] >= 0));
    
} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
    $vacancies = [];
    $departments = [];
    $positions = [];
    $active_vacancies = $urgent_vacancies = $total_openings = $expiring_soon = 0;
}
?>

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3"><i class="fas fa-briefcase me-2"></i>Vacancy Management</h3>
        <h6 class="op-7 mb-2">Post and manage job vacancies for recruitment</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="<?php echo url('hr/index.php'); ?>" class="btn btn-secondary btn-round me-2">
            <i class="fa fa-arrow-left me-2"></i>Back to HR
        </a>
        <button type="button" class="btn btn-primary btn-round" data-bs-toggle="modal" data-bs-target="#addVacancyModal">
            <i class="fa fa-plus me-2"></i>Post Vacancy
        </button>
    </div>
</div>

<!-- Alert Messages -->
<?php if ($message): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fas fa-check-circle me-2"></i><?php echo $message; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<!-- Statistics -->
<div class="row">
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-primary bubble-shadow-small">
                            <i class="fas fa-briefcase"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Total Vacancies</p>
                            <h4 class="card-title"><?php echo count($vacancies); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-success bubble-shadow-small">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Active</p>
                            <h4 class="card-title"><?php echo $active_vacancies; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-danger bubble-shadow-small">
                            <i class="fas fa-fire"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Urgent Hiring</p>
                            <h4 class="card-title"><?php echo $urgent_vacancies; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-info bubble-shadow-small">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Total Openings</p>
                            <h4 class="card-title"><?php echo $total_openings; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($expiring_soon > 0): ?>
<div class="alert alert-warning mb-4">
    <i class="fas fa-clock me-2"></i>
    <strong><?php echo $expiring_soon; ?> vacancy(ies)</strong> have application deadlines within the next 7 days!
</div>
<?php endif; ?>

<!-- Vacancies Table -->
<div class="card card-round">
    <div class="card-header">
        <div class="card-head-row">
            <div class="card-title"><i class="fas fa-list me-2"></i>All Vacancies</div>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($vacancies)): ?>
        <div class="text-center py-5">
            <i class="fas fa-briefcase fa-4x text-muted mb-3 opacity-50"></i>
            <p class="text-muted">No vacancies found. Click "Post Vacancy" to create one.</p>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Title</th>
                        <th>Department</th>
                        <th>Type</th>
                        <th>Openings</th>
                        <th>Applications</th>
                        <th>Deadline</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($vacancies as $index => $vacancy): ?>
                    <tr>
                        <td><?php echo $index + 1; ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($vacancy['title']); ?></strong>
                            <?php if ($vacancy['position_name']): ?>
                            <br><small class="text-muted"><?php echo htmlspecialchars($vacancy['position_name']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $vacancy['department_name'] ? htmlspecialchars($vacancy['department_name']) : '<span class="text-muted">-</span>'; ?></td>
                        <td>
                            <span class="badge badge-secondary">
                                <?php echo ucfirst(str_replace('_', ' ', $vacancy['employment_type'])); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-info"><?php echo $vacancy['vacancies_count']; ?></span>
                        </td>
                        <td>
                            <?php if ($vacancy['application_count'] > 0): ?>
                            <a href="<?php echo url('hr/applications.php?vacancy_id=' . $vacancy['id']); ?>" class="badge badge-primary">
                                <?php echo $vacancy['application_count']; ?> <i class="fas fa-external-link-alt ms-1"></i>
                            </a>
                            <?php else: ?>
                            <span class="badge badge-secondary">0</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($vacancy['application_deadline']): ?>
                                <?php if ($vacancy['days_remaining'] !== null && $vacancy['days_remaining'] < 0): ?>
                                    <span class="text-danger fw-bold">
                                        <?php echo date('M j, Y', strtotime($vacancy['application_deadline'])); ?>
                                        <br><small>(Expired)</small>
                                    </span>
                                <?php elseif ($vacancy['days_remaining'] !== null && $vacancy['days_remaining'] <= 7): ?>
                                    <span class="text-warning">
                                        <?php echo date('M j, Y', strtotime($vacancy['application_deadline'])); ?>
                                        <br><small>(<?php echo $vacancy['days_remaining']; ?> days left)</small>
                                    </span>
                                <?php else: ?>
                                    <?php echo date('M j, Y', strtotime($vacancy['application_deadline'])); ?>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted">No deadline</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                            $priority_class = match($vacancy['priority']) {
                                'urgent' => 'badge-danger',
                                'high' => 'badge-warning',
                                'normal' => 'badge-info',
                                'low' => 'badge-secondary',
                                default => 'badge-secondary'
                            };
                            ?>
                            <span class="badge <?php echo $priority_class; ?>">
                                <?php echo ucfirst($vacancy['priority']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($vacancy['is_active']): ?>
                            <span class="badge badge-success">Active</span>
                            <?php else: ?>
                            <span class="badge badge-secondary">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <div class="btn-group" role="group">
                                <button type="button" class="btn btn-sm btn-info" 
                                        onclick="viewVacancy(<?php echo htmlspecialchars(json_encode($vacancy)); ?>)"
                                        title="View Details">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-primary" 
                                        onclick="editVacancy(<?php echo htmlspecialchars(json_encode($vacancy)); ?>)"
                                        title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="vacancy_id" value="<?php echo $vacancy['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-<?php echo $vacancy['is_active'] ? 'warning' : 'success'; ?>" 
                                            title="<?php echo $vacancy['is_active'] ? 'Deactivate' : 'Activate'; ?>">
                                        <i class="fas fa-<?php echo $vacancy['is_active'] ? 'pause' : 'play'; ?>"></i>
                                    </button>
                                </form>
                                <button type="button" class="btn btn-sm btn-danger" 
                                        onclick="deleteVacancy(<?php echo $vacancy['id']; ?>, '<?php echo htmlspecialchars(addslashes($vacancy['title'])); ?>')"
                                        title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Vacancy Modal -->
<div class="modal fade" id="addVacancyModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Post New Vacancy</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label class="form-label">Job Title <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="title" required placeholder="e.g., Senior Staff Nurse">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Number of Openings</label>
                                <input type="number" class="form-control" name="vacancies_count" value="1" min="1">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Department</label>
                                <select class="form-select" name="department_id" id="addDepartmentId">
                                    <option value="">Select Department</option>
                                    <?php foreach ($departments as $dept): ?>
                                    <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Position</label>
                                <select class="form-select" name="position_id" id="addPositionId">
                                    <option value="">Select Position</option>
                                    <?php foreach ($positions as $pos): ?>
                                    <option value="<?php echo $pos['id']; ?>"><?php echo htmlspecialchars($pos['position_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Employment Type</label>
                                <select class="form-control" name="employment_type">
                                    <option value="full_time">Full Time</option>
                                    <option value="part_time">Part Time</option>
                                    <option value="contract">Contract</option>
                                    <option value="temporary">Temporary</option>
                                    <option value="intern">Internship</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Application Deadline</label>
                                <input type="date" class="form-control" name="application_deadline">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Starting Salary</label>
                                <input type="number" class="form-control" name="starting_salary" id="addStartingSalary" step="0.01" min="0" placeholder="0.00">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3 d-flex align-items-end h-100">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="salary_negotiable" id="addSalaryNegotiable" value="1">
                                    <label class="form-check-label" for="addSalaryNegotiable">Salary Negotiable</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <input type="hidden" name="location" value="">
                    
                    <div class="mb-3">
                        <label class="form-label">Feature Image</label>
                        <input type="file" class="form-control" name="feature_image" id="addFeatureImage" accept="image/*">
                        <small class="text-muted">Upload an image for the vacancy (JPEG, PNG, GIF, WebP)</small>
                        <div id="addImagePreview" class="mt-2" style="display: none;">
                            <img src="" alt="Preview" class="img-thumbnail" style="max-height: 150px;">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Job Description</label>
                        <textarea class="form-control" name="description" rows="3" placeholder="Describe the role and responsibilities..."></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Requirements</label>
                        <textarea class="form-control" name="requirements" rows="3" placeholder="List qualifications, experience, and skills required..."></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Benefits</label>
                        <textarea class="form-control" name="benefits" rows="2" placeholder="List benefits offered (salary, insurance, leave, etc.)..."></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Priority</label>
                                <select class="form-control" name="priority">
                                    <option value="normal">Normal</option>
                                    <option value="low">Low</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3 d-flex align-items-end h-100">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="addIsActive" checked>
                                    <label class="form-check-label" for="addIsActive">Publish Immediately</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Post Vacancy</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Vacancy Modal -->
<div class="modal fade" id="editVacancyModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Vacancy</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="vacancy_id" id="editVacancyId">
                <input type="hidden" name="existing_feature_image" id="editExistingFeatureImage">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label class="form-label">Job Title <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="title" id="editTitle" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Number of Openings</label>
                                <input type="number" class="form-control" name="vacancies_count" id="editVacanciesCount" value="1" min="1">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Department</label>
                                <select class="form-select" name="department_id" id="editDepartmentId">
                                    <option value="">Select Department</option>
                                    <?php foreach ($departments as $dept): ?>
                                    <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Position</label>
                                <select class="form-select" name="position_id" id="editPositionId">
                                    <option value="">Select Position</option>
                                    <?php foreach ($positions as $pos): ?>
                                    <option value="<?php echo $pos['id']; ?>"><?php echo htmlspecialchars($pos['position_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Employment Type</label>
                                <select class="form-control" name="employment_type" id="editEmploymentType">
                                    <option value="full_time">Full Time</option>
                                    <option value="part_time">Part Time</option>
                                    <option value="contract">Contract</option>
                                    <option value="temporary">Temporary</option>
                                    <option value="intern">Internship</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Application Deadline</label>
                                <input type="date" class="form-control" name="application_deadline" id="editApplicationDeadline">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Starting Salary</label>
                                <input type="number" class="form-control" name="starting_salary" id="editStartingSalary" step="0.01" min="0">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3 d-flex align-items-end h-100">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="salary_negotiable" id="editSalaryNegotiable" value="1">
                                    <label class="form-check-label" for="editSalaryNegotiable">Salary Negotiable</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <input type="hidden" name="location" value="">
                    
                    <div class="mb-3">
                        <label class="form-label">Feature Image</label>
                        <input type="file" class="form-control" name="feature_image" id="editFeatureImage" accept="image/*">
                        <small class="text-muted">Upload a new image to replace the current one</small>
                        <div id="editImagePreview" class="mt-2" style="display: none;">
                            <img src="" alt="Preview" class="img-thumbnail" style="max-height: 150px;">
                            <button type="button" class="btn btn-sm btn-outline-danger ms-2" id="removeEditImage">
                                <i class="fas fa-times"></i> Remove
                            </button>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Job Description</label>
                        <textarea class="form-control" name="description" id="editDescription" rows="3"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Requirements</label>
                        <textarea class="form-control" name="requirements" id="editRequirements" rows="3"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Benefits</label>
                        <textarea class="form-control" name="benefits" id="editBenefits" rows="2"></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Priority</label>
                                <select class="form-control" name="priority" id="editPriority">
                                    <option value="normal">Normal</option>
                                    <option value="low">Low</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3 d-flex align-items-end h-100">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="editIsActive">
                                    <label class="form-check-label" for="editIsActive">Active</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button></button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Update Vacancy</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Vacancy Modal -->
<div class="modal fade" id="viewVacancyModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-eye me-2"></i>Vacancy Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="viewFeatureImage" class="mb-3 text-center" style="display: none;"></div>
                
                <div class="row mb-3">
                    <div class="col-12">
                        <h4 id="viewTitle" class="mb-2"></h4>
                        <span id="viewPriorityBadge" class="badge me-2"></span>
                        <span id="viewStatusBadge" class="badge"></span>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <p class="mb-1"><strong><i class="fas fa-building me-2"></i>Department:</strong></p>
                        <p id="viewDepartment" class="text-muted"></p>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-1"><strong><i class="fas fa-id-badge me-2"></i>Position:</strong></p>
                        <p id="viewPosition" class="text-muted"></p>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-4">
                        <p class="mb-1"><strong><i class="fas fa-clock me-2"></i>Type:</strong></p>
                        <p id="viewEmploymentType" class="text-muted"></p>
                    </div>
                    <div class="col-md-4">
                        <p class="mb-1"><strong><i class="fas fa-users me-2"></i>Openings:</strong></p>
                        <p id="viewOpenings" class="text-muted"></p>
                    </div>
                    <div class="col-md-4">
                        <p class="mb-1"><strong><i class="fas fa-file-alt me-2"></i>Applications:</strong></p>
                        <p id="viewApplications" class="text-muted"></p>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <p class="mb-1"><strong><i class="fas fa-money-bill me-2"></i>Salary:</strong></p>
                        <p id="viewSalary" class="text-muted"></p>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-1"><strong><i class="fas fa-calendar me-2"></i>Application Deadline:</strong></p>
                        <p id="viewDeadline" class="text-muted"></p>
                    </div>
                </div>
                
                <hr>
                
                <div class="mb-3">
                    <h6><i class="fas fa-file-alt me-2"></i>Job Description</h6>
                    <p id="viewDescription" class="text-muted" style="white-space: pre-line;"></p>
                </div>
                
                <div class="mb-3">
                    <h6><i class="fas fa-list-check me-2"></i>Requirements</h6>
                    <p id="viewRequirements" class="text-muted" style="white-space: pre-line;"></p>
                </div>
                
                <div class="mb-3">
                    <h6><i class="fas fa-gift me-2"></i>Benefits</h6>
                    <p id="viewBenefits" class="text-muted" style="white-space: pre-line;"></p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="viewEditBtn">
                    <i class="fas fa-edit me-2"></i>Edit
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Vacancy Modal -->
<div class="modal fade" id="deleteVacancyModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fas fa-trash me-2"></i>Delete Vacancy</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="vacancy_id" id="deleteVacancyId">
                <div class="modal-body">
                    <p>Are you sure you want to delete the vacancy "<strong id="deleteVacancyName"></strong>"?</p>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        This action cannot be undone.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger"><i class="fas fa-trash me-2"></i>Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let currentVacancy = null;

function editVacancy(vacancy) {
    document.getElementById('editVacancyId').value = vacancy.id;
    document.getElementById('editTitle').value = vacancy.title;
    document.getElementById('editVacanciesCount').value = vacancy.vacancies_count || 1;
    
    // Set Select2 values
    $('#editDepartmentId').val(vacancy.department_id || '').trigger('change');
    $('#editPositionId').val(vacancy.position_id || '').trigger('change');
    
    document.getElementById('editEmploymentType').value = vacancy.employment_type || 'full_time';
    document.getElementById('editStartingSalary').value = vacancy.starting_salary || '';
    document.getElementById('editApplicationDeadline').value = vacancy.application_deadline || '';
    document.getElementById('editDescription').value = vacancy.description || '';
    document.getElementById('editRequirements').value = vacancy.requirements || '';
    document.getElementById('editBenefits').value = vacancy.benefits || '';
    document.getElementById('editPriority').value = vacancy.priority || 'normal';
    document.getElementById('editIsActive').checked = vacancy.is_active == 1;
    document.getElementById('editExistingFeatureImage').value = vacancy.feature_image || '';
    
    // Handle salary negotiable
    const isNegotiable = vacancy.salary_negotiable == 1;
    document.getElementById('editSalaryNegotiable').checked = isNegotiable;
    document.getElementById('editStartingSalary').disabled = isNegotiable;
    
    // Show existing feature image
    const editImagePreview = document.getElementById('editImagePreview');
    if (vacancy.feature_image) {
        editImagePreview.style.display = 'block';
        editImagePreview.querySelector('img').src = '<?php echo url(''); ?>' + vacancy.feature_image;
    } else {
        editImagePreview.style.display = 'none';
    }
    
    new bootstrap.Modal(document.getElementById('editVacancyModal')).show();
}

function viewVacancy(vacancy) {
    currentVacancy = vacancy;
    
    document.getElementById('viewTitle').textContent = vacancy.title;
    
    // Priority badge
    const priorityBadge = document.getElementById('viewPriorityBadge');
    priorityBadge.textContent = vacancy.priority.charAt(0).toUpperCase() + vacancy.priority.slice(1);
    const priorityClasses = {
        'urgent': 'badge-danger',
        'high': 'badge-warning',
        'normal': 'badge-info',
        'low': 'badge-secondary'
    };
    priorityBadge.className = 'badge ' + (priorityClasses[vacancy.priority] || 'badge-secondary') + ' me-2';
    
    // Status badge
    const statusBadge = document.getElementById('viewStatusBadge');
    statusBadge.textContent = vacancy.is_active == 1 ? 'Active' : 'Inactive';
    statusBadge.className = 'badge ' + (vacancy.is_active == 1 ? 'badge-success' : 'badge-secondary');
    
    document.getElementById('viewDepartment').textContent = vacancy.department_name || 'Not specified';
    document.getElementById('viewPosition').textContent = vacancy.position_name || 'Not specified';
    document.getElementById('viewEmploymentType').textContent = (vacancy.employment_type || 'full_time').replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase());
    document.getElementById('viewOpenings').textContent = vacancy.vacancies_count || 1;
    document.getElementById('viewApplications').textContent = vacancy.application_count || 0;
    
    // Salary
    let salaryText = 'Negotiable';
    if (vacancy.salary_negotiable != 1) {
        if (vacancy.starting_salary) {
            salaryText = 'NPR ' + Number(vacancy.starting_salary).toLocaleString() + ' (Starting)';
        } else {
            salaryText = 'Not specified';
        }
    }
    document.getElementById('viewSalary').textContent = salaryText;
    
    // Feature Image
    const viewFeatureImage = document.getElementById('viewFeatureImage');
    if (vacancy.feature_image) {
        viewFeatureImage.innerHTML = '<img src="<?php echo url(''); ?>' + vacancy.feature_image + '" class="img-fluid rounded" style="max-height: 200px;">';
        viewFeatureImage.style.display = 'block';
    } else {
        viewFeatureImage.style.display = 'none';
    }
    
    // Deadline
    if (vacancy.application_deadline) {
        const date = new Date(vacancy.application_deadline);
        document.getElementById('viewDeadline').textContent = date.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
    } else {
        document.getElementById('viewDeadline').textContent = 'No deadline';
    }
    
    document.getElementById('viewDescription').textContent = vacancy.description || 'No description provided';
    document.getElementById('viewRequirements').textContent = vacancy.requirements || 'No requirements specified';
    document.getElementById('viewBenefits').textContent = vacancy.benefits || 'No benefits listed';
    
    new bootstrap.Modal(document.getElementById('viewVacancyModal')).show();
}

document.getElementById('viewEditBtn').addEventListener('click', function() {
    if (currentVacancy) {
        bootstrap.Modal.getInstance(document.getElementById('viewVacancyModal')).hide();
        setTimeout(() => editVacancy(currentVacancy), 300);
    }
});

function deleteVacancy(id, title) {
    document.getElementById('deleteVacancyId').value = id;
    document.getElementById('deleteVacancyName').textContent = title;
    
    new bootstrap.Modal(document.getElementById('deleteVacancyModal')).show();
}
</script>

<!-- Select2 JS CDN -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<!-- Select2 CSS CDN -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />

<script>
// Wait for jQuery to be ready then initialize Select2 for modals
function initVacancySelect2() {
    if (typeof jQuery === 'undefined' || typeof jQuery.fn.select2 === 'undefined') {
        setTimeout(initVacancySelect2, 100);
        return;
    }
    
    $(function() {
        // Initialize Add Modal Select2 when modal is shown
        $('#addVacancyModal').on('shown.bs.modal', function() {
            if (!$('#addDepartmentId').hasClass('select2-hidden-accessible')) {
                $('#addDepartmentId').select2({
                    theme: 'bootstrap-5',
                    placeholder: 'Search Department...',
                    allowClear: true,
                    dropdownParent: $('#addVacancyModal'),
                    width: '100%'
                });
                
                $('#addPositionId').select2({
                    theme: 'bootstrap-5',
                    placeholder: 'Search Position...',
                    allowClear: true,
                    dropdownParent: $('#addVacancyModal'),
                    width: '100%'
                });
            }
        });
        
        // Initialize Edit Modal Select2 when modal is shown
        $('#editVacancyModal').on('shown.bs.modal', function() {
            if (!$('#editDepartmentId').hasClass('select2-hidden-accessible')) {
                $('#editDepartmentId').select2({
                    theme: 'bootstrap-5',
                    placeholder: 'Search Department...',
                    allowClear: true,
                    dropdownParent: $('#editVacancyModal'),
                    width: '100%'
                });
                
                $('#editPositionId').select2({
                    theme: 'bootstrap-5',
                    placeholder: 'Search Position...',
                    allowClear: true,
                    dropdownParent: $('#editVacancyModal'),
                    width: '100%'
                });
            }
        });
        
        // Reset Add Modal on close
        $('#addVacancyModal').on('hidden.bs.modal', function() {
            if ($('#addDepartmentId').hasClass('select2-hidden-accessible')) {
                $('#addDepartmentId').val('').trigger('change');
                $('#addPositionId').val('').trigger('change');
            }
            $(this).find('form')[0].reset();
            $('#addImagePreview').hide();
        });
        
        // Salary negotiable toggle for Add form
        $('#addSalaryNegotiable').on('change', function() {
            const isNegotiable = $(this).is(':checked');
            $('#addStartingSalary').prop('disabled', isNegotiable);
            if (isNegotiable) {
                $('#addStartingSalary').val('');
            }
        });
        
        // Salary negotiable toggle for Edit form
        $('#editSalaryNegotiable').on('change', function() {
            const isNegotiable = $(this).is(':checked');
            $('#editStartingSalary').prop('disabled', isNegotiable);
            if (isNegotiable) {
                $('#editStartingSalary').val('');
            }
        });
        
        // Image preview for Add form
        $('#addFeatureImage').on('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    $('#addImagePreview').show().find('img').attr('src', e.target.result);
                };
                reader.readAsDataURL(file);
            } else {
                $('#addImagePreview').hide();
            }
        });
        
        // Image preview for Edit form
        $('#editFeatureImage').on('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    $('#editImagePreview').show().find('img').attr('src', e.target.result);
                };
                reader.readAsDataURL(file);
            }
        });
        
        // Remove image button for Edit form
        $('#removeEditImage').on('click', function() {
            $('#editFeatureImage').val('');
            $('#editExistingFeatureImage').val('');
            $('#editImagePreview').hide();
        });
    });
}

// Start initialization
initVacancySelect2();
</script>

