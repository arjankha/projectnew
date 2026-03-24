<?php
/**
 * Resource Management - Create Calibration Record
 */
include '../../includes/initial.php';

$pdo = getDatabaseConnection();

// Check permission
if (!hasPermission('resource_management.access') && !hasPermission('admin.access')) {
    http_response_code(403);
    include '../../403.php';
    exit;
}

$message = '';
$messageType = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Get form data
        $item_id = !empty($_POST['item_id']) ? intval($_POST['item_id']) : null;
        $equip_id = !empty($_POST['equip_id']) ? intval($_POST['equip_id']) : null;
        $calibration_date = $_POST['date_of_calibration'] ?? '';
        $due_date = $_POST['due_date'] ?? '';
        $certificate_no = $_POST['certificate_no'] ?? '';
        $company = $_POST['company'] ?? '';
        $contact_person = $_POST['contact_person'] ?? '';
        $contact_person_no = $_POST['contact_person_no'] ?? '';
        $engineer_no = $_POST['engineer_no'] ?? '';
        $traceability_certificate_no = $_POST['traceability_certificate_no'] ?? '';
        $user_id = $_SESSION['user_id'] ?? null;
        
        // Validate required fields
        if (!$item_id && !$equip_id) {
            throw new Exception('Please select an item/equipment');
        }
        if (empty($calibration_date) || empty($due_date)) {
            throw new Exception('Calibration date and due date are required');
        }
        
        // Handle file upload
        $certificate_file = null;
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
            
            $certificate_file = 'cal_' . date('Ymd') . '_' . time() . '_' . rand(1000, 9999) . '.' . $file_extension;
            $upload_path = $upload_dir . $certificate_file;
            
            if (!move_uploaded_file($_FILES['calibration_certificate']['tmp_name'], $upload_path)) {
                throw new Exception('Failed to upload calibration certificate');
            }
        }
        
        // Insert calibration record
        $stmt = $pdo->prepare("
            INSERT INTO calibrations 
            (item_id, equip_id, user_id, date_of_calibration, due_date, certificate_no, company, 
             contact_person, contact_person_no, engineer_no, traceability_certificate_no, 
             calibration_certificate, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $item_id,
            $equip_id,
            $user_id,
            $calibration_date,
            $due_date,
            $certificate_no,
            $company,
            $contact_person,
            $contact_person_no,
            $engineer_no,
            $traceability_certificate_no,
            $certificate_file
        ]);
        
        // Update item's calibration dates
        if ($item_id) {
            $pdo->prepare("UPDATE product_items SET last_calibration_date = ?, calibration_due_date = ? WHERE id = ?")
                ->execute([$calibration_date, $due_date, $item_id]);
        }
        
        $_SESSION['flash_message'] = 'Calibration record created successfully!';
        $_SESSION['flash_type'] = 'success';
        header('Location: index.php');
        exit;
        
    } catch (Exception $e) {
        $message = $e->getMessage();
        $messageType = 'danger';
    }
}

// Get items for dropdown
$items = $pdo->query("
    SELECT pi.id, pi.item_code, pi.serial_number, p.name, d.name as department_name
    FROM product_items pi
    LEFT JOIN products p ON pi.product_id = p.id
    LEFT JOIN departments d ON pi.department_id = d.id
    WHERE pi.deleted_at IS NULL 
    ORDER BY p.name, pi.item_code
")->fetchAll();

// Get equipments for dropdown (legacy medical equipment)
$equipments = [];
try {
    $equipments = $pdo->query("
        SELECT id, unique_id, name, sr_no, d.name as department_name
        FROM equipments e
        LEFT JOIN departments d ON e.department = d.id
        WHERE e.deleted_at IS NULL 
        ORDER BY e.name
    ")->fetchAll();
} catch (Exception $e) {
    // equipments table may not exist
}

// Get companies for dropdown
$companies = $pdo->query("SELECT id, name FROM companies WHERE deleted_at IS NULL ORDER BY name")->fetchAll();

// Pre-select item if provided
$selected_item = isset($_GET['item_id']) ? intval($_GET['item_id']) : null;
?>

<style>
    .form-section { background: white; border-radius: 12px; padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    .form-section-header { font-weight: 600; color: #667eea; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 2px solid #f0f0f0; }
    .required-label::after { content: ' *'; color: #dc3545; }
    .item-preview { background: #f8f9fa; border-radius: 8px; padding: 1rem; border-left: 4px solid #667eea; }
    .file-upload-area { border: 2px dashed #dee2e6; border-radius: 8px; padding: 2rem; text-align: center; cursor: pointer; transition: all 0.3s; }
    .file-upload-area:hover { border-color: #667eea; background: #f8f9ff; }
    .file-upload-area.has-file { border-color: #28a745; background: #f0fff4; }
</style>

<!-- Page Header -->
<div class="d-flex align-items-center justify-content-between flex-wrap pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fas fa-microscope me-2 text-success"></i>Create Calibration Record</h3>
        <p class="text-muted mb-0">Add a new calibration entry for equipment</p>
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

<form method="POST" enctype="multipart/form-data" id="calibrationForm">
    <div class="row">
        <div class="col-lg-8">
            <!-- Item Selection -->
            <div class="form-section">
                <div class="form-section-header"><i class="fas fa-box me-2"></i>Select Equipment</div>
                
                <ul class="nav nav-tabs mb-3" id="itemTabs">
                    <li class="nav-item">
                        <a class="nav-link active" data-bs-toggle="tab" href="#productItems">Product Items</a>
                    </li>
                    <?php if (!empty($equipments)): ?>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#legacyEquipments">Legacy Equipment</a>
                    </li>
                    <?php endif; ?>
                </ul>
                
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="productItems">
                        <select name="item_id" id="itemSelect" class="form-select">
                            <option value="">-- Search and select item --</option>
                            <?php foreach ($items as $item): ?>
                            <option value="<?= $item['id'] ?>" 
                                    data-name="<?= htmlspecialchars($item['name']) ?>"
                                    data-serial="<?= htmlspecialchars($item['serial_number'] ?? '') ?>"
                                    data-department="<?= htmlspecialchars($item['department_name'] ?? '') ?>"
                                    <?= $selected_item == $item['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($item['item_code'] . ' - ' . $item['name']) ?>
                                <?= $item['serial_number'] ? ' (S/N: ' . $item['serial_number'] . ')' : '' ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <?php if (!empty($equipments)): ?>
                    <div class="tab-pane fade" id="legacyEquipments">
                        <select name="equip_id" id="equipSelect" class="form-select">
                            <option value="">-- Search and select equipment --</option>
                            <?php foreach ($equipments as $eq): ?>
                            <option value="<?= $eq['id'] ?>"
                                    data-name="<?= htmlspecialchars($eq['name']) ?>"
                                    data-serial="<?= htmlspecialchars($eq['sr_no'] ?? '') ?>"
                                    data-department="<?= htmlspecialchars($eq['department_name'] ?? '') ?>">
                                <?= htmlspecialchars($eq['unique_id'] . ' - ' . $eq['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div id="itemPreview" class="item-preview mt-3" style="display: none;">
                    <div class="row">
                        <div class="col-md-4"><strong>Name:</strong> <span id="previewName">-</span></div>
                        <div class="col-md-4"><strong>Serial:</strong> <span id="previewSerial">-</span></div>
                        <div class="col-md-4"><strong>Department:</strong> <span id="previewDept">-</span></div>
                    </div>
                </div>
            </div>

            <!-- Calibration Details -->
            <div class="form-section">
                <div class="form-section-header"><i class="fas fa-calendar-check me-2"></i>Calibration Details</div>
                
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label required-label">Date of Calibration</label>
                        <input type="date" name="date_of_calibration" class="form-control" required value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required-label">Due Date (Next Calibration)</label>
                        <input type="date" name="due_date" class="form-control" required value="<?= date('Y-m-d', strtotime('+1 year')) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Certificate Number</label>
                        <input type="text" name="certificate_no" class="form-control" placeholder="e.g., CAL-2024-001">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Traceability Certificate No.</label>
                        <input type="text" name="traceability_certificate_no" class="form-control" placeholder="Traceability reference">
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
                            <option value="<?= htmlspecialchars($co['name']) ?>"><?= htmlspecialchars($co['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Contact Person</label>
                        <input type="text" name="contact_person" class="form-control" placeholder="Engineer/Technician name">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Contact Person Phone</label>
                        <input type="text" name="contact_person_no" class="form-control" placeholder="e.g., +977-9800000000">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Engineer Phone</label>
                        <input type="text" name="engineer_no" class="form-control" placeholder="e.g., +977-9800000000">
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <!-- Certificate Upload -->
            <div class="form-section">
                <div class="form-section-header"><i class="fas fa-file-upload me-2"></i>Certificate Upload</div>
                
                <div class="file-upload-area" id="fileUploadArea" onclick="document.getElementById('certificateFile').click()">
                    <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                    <p class="mb-1">Click to upload certificate</p>
                    <small class="text-muted">PDF, JPG, PNG, DOC (Max 10MB)</small>
                    <div id="fileName" class="text-success fw-bold mt-2" style="display: none;"></div>
                </div>
                <input type="file" name="calibration_certificate" id="certificateFile" class="d-none" 
                       accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
            </div>

            <!-- Quick Info -->
            <div class="form-section">
                <div class="form-section-header"><i class="fas fa-info-circle me-2"></i>Quick Info</div>
                <ul class="list-unstyled mb-0">
                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Standard calibration interval: 1 year</li>
                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Keep certificate for records</li>
                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Verify traceability to standards</li>
                </ul>
            </div>

            <!-- Submit -->
            <div class="form-section">
                <button type="submit" class="btn btn-success btn-lg w-100">
                    <i class="fas fa-save me-2"></i>Save Calibration Record
                </button>
                <a href="index.php" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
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
    // Initialize Select2
    $('#itemSelect, #equipSelect').select2({
        theme: 'bootstrap-5',
        placeholder: 'Search items...',
        allowClear: true,
        width: '100%'
    });
    
    $('#companySelect').select2({
        theme: 'bootstrap-5',
        tags: true,
        placeholder: 'Select or type company name',
        allowClear: true,
        width: '100%'
    });
    
    // Item preview
    function updatePreview(select) {
        var $opt = $(select).find(':selected');
        if ($opt.val()) {
            $('#previewName').text($opt.data('name') || '-');
            $('#previewSerial').text($opt.data('serial') || '-');
            $('#previewDept').text($opt.data('department') || '-');
            $('#itemPreview').slideDown();
        } else {
            $('#itemPreview').slideUp();
        }
    }
    
    $('#itemSelect, #equipSelect').on('change', function() {
        updatePreview(this);
        // Clear the other select
        if (this.id === 'itemSelect') {
            $('#equipSelect').val('').trigger('change.select2');
        } else {
            $('#itemSelect').val('').trigger('change.select2');
        }
    });
    
    // Trigger on page load if pre-selected
    if ($('#itemSelect').val()) {
        updatePreview('#itemSelect');
    }
    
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
