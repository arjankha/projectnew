<?php
/**
 * Resource Management - Edit Calibration Record
 */
include '../../includes/initial.php';

$pdo = getDatabaseConnection();

// Check permission
if (!hasPermission('resource_management.access') && !hasPermission('admin.access')) {
    http_response_code(403);
    include '../../403.php';
    exit;
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) {
    header('Location: index.php');
    exit;
}

$message = '';
$messageType = '';

// Get calibration record
$stmt = $pdo->prepare("
    SELECT c.*, 
           pi.item_code, pi.serial_number as item_serial, p.name as item_name, d.name as item_department,
           e.unique_id as equip_code, e.name as equip_name, e.sr_no as equip_serial
    FROM calibrations c
    LEFT JOIN product_items pi ON c.item_id = pi.id
    LEFT JOIN products p ON pi.product_id = p.id
    LEFT JOIN departments d ON pi.department_id = d.id
    LEFT JOIN equipments e ON c.equip_id = e.id
    WHERE c.id = ? AND c.deleted_at IS NULL
");
$stmt->execute([$id]);
$calibration = $stmt->fetch();

if (!$calibration) {
    header('Location: index.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $calibration_date = $_POST['date_of_calibration'] ?? '';
        $due_date = $_POST['due_date'] ?? '';
        $certificate_no = $_POST['certificate_no'] ?? '';
        $company = $_POST['company'] ?? '';
        $contact_person = $_POST['contact_person'] ?? '';
        $contact_person_no = $_POST['contact_person_no'] ?? '';
        $engineer_no = $_POST['engineer_no'] ?? '';
        $traceability_certificate_no = $_POST['traceability_certificate_no'] ?? '';
        
        // Validate required fields
        if (empty($calibration_date) || empty($due_date)) {
            throw new Exception('Calibration date and due date are required');
        }
        
        // Handle file upload
        $certificate_file = $calibration['calibration_certificate'];
        if (isset($_FILES['calibration_certificate']) && $_FILES['calibration_certificate']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../../uploads/calibrations/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            // Validate file type
            $allowed_types = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
            $file_extension = strtolower(pathinfo($_FILES['calibration_certificate']['name'], PATHINFO_EXTENSION));
            
            if (!in_array($file_extension, $allowed_types)) {
                throw new Exception('Invalid file type. Allowed: PDF, JPG, PNG, DOC, DOCX');
            }
            
            // Validate file size (max 10MB)
            if ($_FILES['calibration_certificate']['size'] > 10 * 1024 * 1024) {
                throw new Exception('File size too large. Maximum 10MB allowed');
            }
            
            // Delete old file
            if ($certificate_file && file_exists($upload_dir . $certificate_file)) {
                unlink($upload_dir . $certificate_file);
            }
            
            $certificate_file = 'cal_' . date('Ymd') . '_' . time() . '_' . rand(1000, 9999) . '.' . $file_extension;
            $upload_path = $upload_dir . $certificate_file;
            
            if (!move_uploaded_file($_FILES['calibration_certificate']['tmp_name'], $upload_path)) {
                throw new Exception('Failed to upload calibration certificate');
            }
        }
        
        // Update calibration record
        $stmt = $pdo->prepare("
            UPDATE calibrations SET 
                date_of_calibration = ?,
                due_date = ?,
                certificate_no = ?,
                company = ?,
                contact_person = ?,
                contact_person_no = ?,
                engineer_no = ?,
                traceability_certificate_no = ?,
                calibration_certificate = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        
        $stmt->execute([
            $calibration_date,
            $due_date,
            $certificate_no,
            $company,
            $contact_person,
            $contact_person_no,
            $engineer_no,
            $traceability_certificate_no,
            $certificate_file,
            $id
        ]);
        
        // Update item's calibration dates
        if ($calibration['item_id']) {
            $pdo->prepare("UPDATE product_items SET last_calibration_date = ?, calibration_due_date = ? WHERE id = ?")
                ->execute([$calibration_date, $due_date, $calibration['item_id']]);
        }
        
        $_SESSION['flash_message'] = 'Calibration record updated successfully!';
        $_SESSION['flash_type'] = 'success';
        header('Location: index.php');
        exit;
        
    } catch (Exception $e) {
        $message = $e->getMessage();
        $messageType = 'danger';
    }
}

// Get companies for dropdown
$companies = $pdo->query("SELECT id, name FROM companies WHERE deleted_at IS NULL ORDER BY name")->fetchAll();
?>

<style>
    .form-section { background: white; border-radius: 12px; padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    .form-section-header { font-weight: 600; color: #667eea; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 2px solid #f0f0f0; }
    .required-label::after { content: ' *'; color: #dc3545; }
    .item-info { background: #f8f9fa; border-radius: 8px; padding: 1rem; border-left: 4px solid #667eea; }
    .file-upload-area { border: 2px dashed #dee2e6; border-radius: 8px; padding: 2rem; text-align: center; cursor: pointer; transition: all 0.3s; }
    .file-upload-area:hover { border-color: #667eea; background: #f8f9ff; }
    .file-upload-area.has-file { border-color: #28a745; background: #f0fff4; }
    .current-file { background: #e3f2fd; border-radius: 8px; padding: 0.75rem; margin-bottom: 1rem; }
</style>

<!-- Page Header -->
<div class="d-flex align-items-center justify-content-between flex-wrap pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fas fa-edit me-2 text-primary"></i>Edit Calibration Record</h3>
        <p class="text-muted mb-0">Update calibration details</p>
    </div>
    <div>
        <a href="index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to List
        </a>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-<?= $messageType ?> alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($message) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
    <div class="row">
        <div class="col-lg-8">
            <!-- Equipment Info (Read-only) -->
            <div class="form-section">
                <div class="form-section-header"><i class="fas fa-box me-2"></i>Equipment Information</div>
                
                <div class="item-info">
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Code:</strong> 
                            <?= htmlspecialchars($calibration['item_code'] ?? $calibration['equip_code'] ?? '-') ?>
                        </div>
                        <div class="col-md-6">
                            <strong>Name:</strong> 
                            <?= htmlspecialchars($calibration['item_name'] ?? $calibration['equip_name'] ?? '-') ?>
                        </div>
                        <div class="col-md-6 mt-2">
                            <strong>Serial Number:</strong> 
                            <?= htmlspecialchars($calibration['item_serial'] ?? $calibration['equip_serial'] ?? '-') ?>
                        </div>
                        <div class="col-md-6 mt-2">
                            <strong>Department:</strong> 
                            <?= htmlspecialchars($calibration['item_department'] ?? '-') ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Calibration Details -->
            <div class="form-section">
                <div class="form-section-header"><i class="fas fa-calendar-check me-2"></i>Calibration Details</div>
                
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label required-label">Date of Calibration</label>
                        <input type="date" name="date_of_calibration" class="form-control" required 
                               value="<?= htmlspecialchars($calibration['date_of_calibration']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required-label">Due Date (Next Calibration)</label>
                        <input type="date" name="due_date" class="form-control" required 
                               value="<?= htmlspecialchars($calibration['due_date']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Certificate Number</label>
                        <input type="text" name="certificate_no" class="form-control" 
                               value="<?= htmlspecialchars($calibration['certificate_no'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Traceability Certificate No.</label>
                        <input type="text" name="traceability_certificate_no" class="form-control" 
                               value="<?= htmlspecialchars($calibration['traceability_certificate_no'] ?? '') ?>">
                    </div>
                </div>
            </div>

            <!-- Service Provider -->
            <div class="form-section">
                <div class="form-section-header"><i class="fas fa-building me-2"></i>Service Provider</div>
                
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Calibration Company</label>
                        <select name="company" class="form-select" id="companySelect">
                            <option value="">-- Select or type company name --</option>
                            <?php foreach ($companies as $co): ?>
                            <option value="<?= htmlspecialchars($co['name']) ?>" 
                                    <?= ($calibration['company'] ?? '') === $co['name'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($co['name']) ?>
                            </option>
                            <?php endforeach; ?>
                            <?php 
                            // Add current value if not in list
                            $in_list = false;
                            foreach ($companies as $co) {
                                if ($co['name'] === ($calibration['company'] ?? '')) {
                                    $in_list = true;
                                    break;
                                }
                            }
                            if (!$in_list && !empty($calibration['company'])): ?>
                            <option value="<?= htmlspecialchars($calibration['company']) ?>" selected>
                                <?= htmlspecialchars($calibration['company']) ?>
                            </option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Contact Person</label>
                        <input type="text" name="contact_person" class="form-control" 
                               value="<?= htmlspecialchars($calibration['contact_person'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Contact Person Phone</label>
                        <input type="text" name="contact_person_no" class="form-control" 
                               value="<?= htmlspecialchars($calibration['contact_person_no'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Engineer Phone</label>
                        <input type="text" name="engineer_no" class="form-control" 
                               value="<?= htmlspecialchars($calibration['engineer_no'] ?? '') ?>">
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <!-- Certificate Upload -->
            <div class="form-section">
                <div class="form-section-header"><i class="fas fa-file-upload me-2"></i>Certificate Upload</div>
                
                <?php if ($calibration['calibration_certificate']): ?>
                <div class="current-file">
                    <i class="fas fa-file-pdf me-2"></i>
                    <strong>Current file:</strong>
                    <a href="../../uploads/calibrations/<?= htmlspecialchars($calibration['calibration_certificate']) ?>" target="_blank">
                        <?= htmlspecialchars($calibration['calibration_certificate']) ?>
                    </a>
                </div>
                <?php endif; ?>
                
                <div class="file-upload-area <?= $calibration['calibration_certificate'] ? '' : '' ?>" 
                     id="fileUploadArea" onclick="document.getElementById('certificateFile').click()">
                    <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                    <p class="mb-1"><?= $calibration['calibration_certificate'] ? 'Upload new certificate to replace' : 'Click to upload certificate' ?></p>
                    <small class="text-muted">PDF, JPG, PNG, DOC (Max 10MB)</small>
                    <div id="fileName" class="text-success fw-bold mt-2" style="display: none;"></div>
                </div>
                <input type="file" name="calibration_certificate" id="certificateFile" class="d-none" 
                       accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
            </div>

            <!-- Submit -->
            <div class="form-section">
                <button type="submit" class="btn btn-primary btn-lg w-100">
                    <i class="fas fa-save me-2"></i>Update Calibration
                </button>
                <a href="index.php" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
            </div>
            
            <!-- Record Info -->
            <div class="form-section">
                <div class="form-section-header"><i class="fas fa-info-circle me-2"></i>Record Info</div>
                <small class="text-muted">
                    <div>Created: <?= $calibration['created_at'] ? date('M d, Y h:i A', strtotime($calibration['created_at'])) : '-' ?></div>
                    <?php if ($calibration['updated_at']): ?>
                    <div>Updated: <?= date('M d, Y h:i A', strtotime($calibration['updated_at'])) ?></div>
                    <?php endif; ?>
                </small>
            </div>
        </div>
    </div>
</form>

<!-- Select2 -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    $('#companySelect').select2({
        theme: 'bootstrap-5',
        tags: true,
        placeholder: 'Select or type company name',
        allowClear: true,
        width: '100%'
    });
    
    // File upload preview
    $('#certificateFile').on('change', function() {
        var file = this.files[0];
        if (file) {
            $('#fileName').text(file.name).show();
            $('#fileUploadArea').addClass('has-file');
        } else {
            $('#fileName').hide();
            $('#fileUploadArea').removeClass('has-file');
        }
    });
});
</script>

<?php include '../../includes/footer.php'; ?>
