<?php
/**
 * Resource Management - Create Preventive Maintenance Record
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
        $equipment_id = !empty($_POST['equipment_id']) ? intval($_POST['equipment_id']) : null;
        $maintenance_date = $_POST['maintenance_date'] ?? '';
        $next_maintenance_date = $_POST['next_maintenance_date'] ?? '';
        $maintenance_description = $_POST['maintenance_description'] ?? '';
        $call_type = $_POST['call_type'] ?? 'internal';
        $contact_person = $_POST['contact_person'] ?? '';
        $contact_number = $_POST['contact_number'] ?? '';
        $user_id = $_SESSION['user_id'] ?? null;
        
        // Validate required fields
        if (!$item_id && !$equipment_id) {
            throw new Exception('Please select an item/equipment');
        }
        if (empty($maintenance_date) || empty($next_maintenance_date)) {
            throw new Exception('Maintenance date and next maintenance date are required');
        }
        
        // Insert preventive maintenance record
        $stmt = $pdo->prepare("
            INSERT INTO preventive_maintenance 
            (item_id, equipment_id, user_id, maintenance_date, next_maintenance_date, 
             maintenance_description, call_type, contact_person, contact_number, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $item_id,
            $equipment_id,
            $user_id,
            $maintenance_date,
            $next_maintenance_date,
            $maintenance_description,
            $call_type,
            $contact_person,
            $contact_number
        ]);
        
        // Update item's maintenance dates
        if ($item_id) {
            $pdo->prepare("UPDATE product_items SET last_maintenance_date = ?, next_maintenance_date = ? WHERE id = ?")
                ->execute([$maintenance_date, $next_maintenance_date, $item_id]);
        }
        
        $_SESSION['flash_message'] = 'Preventive maintenance record created successfully!';
        $_SESSION['flash_type'] = 'success';
        header('Location: index.php?tab=preventive');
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

// Pre-select item if provided
$selected_item = isset($_GET['item_id']) ? intval($_GET['item_id']) : null;
?>

<style>
    .form-section { background: white; border-radius: 12px; padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    .form-section-header { font-weight: 600; color: #28a745; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 2px solid #f0f0f0; }
    .required-label::after { content: ' *'; color: #dc3545; }
    .item-preview { background: #f8f9fa; border-radius: 8px; padding: 1rem; border-left: 4px solid #28a745; }
</style>

<!-- Page Header -->
<div class="d-flex align-items-center justify-content-between flex-wrap pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fas fa-tools me-2 text-success"></i>Create Preventive Maintenance</h3>
        <p class="text-muted mb-0">Add a new preventive maintenance record</p>
    </div>
    <div>
        <a href="index.php?tab=preventive" class="btn btn-secondary">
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

<form method="POST" id="maintenanceForm">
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
                        <select name="equipment_id" id="equipSelect" class="form-select">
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

            <!-- Maintenance Details -->
            <div class="form-section">
                <div class="form-section-header"><i class="fas fa-calendar-check me-2"></i>Maintenance Details</div>
                
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label required-label">Maintenance Date</label>
                        <input type="date" name="maintenance_date" class="form-control" required value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required-label">Next Maintenance Date</label>
                        <input type="date" name="next_maintenance_date" class="form-control" required value="<?= date('Y-m-d', strtotime('+3 months')) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Call Type</label>
                        <select name="call_type" class="form-select">
                            <option value="internal">Internal (Own Staff)</option>
                            <option value="external">External (Third Party)</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Maintenance Description</label>
                        <textarea name="maintenance_description" class="form-control" rows="4" 
                                  placeholder="Describe the maintenance work performed..."></textarea>
                    </div>
                </div>
            </div>

            <!-- Service Provider (for external) -->
            <div class="form-section" id="externalSection" style="display: none;">
                <div class="form-section-header"><i class="fas fa-building me-2"></i>Service Provider</div>
                
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Contact Person</label>
                        <input type="text" name="contact_person" class="form-control" placeholder="Technician/Engineer name">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Contact Number</label>
                        <input type="text" name="contact_number" class="form-control" placeholder="e.g., +977-9800000000">
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <!-- Quick Info -->
            <div class="form-section">
                <div class="form-section-header"><i class="fas fa-info-circle me-2"></i>Quick Info</div>
                <ul class="list-unstyled mb-0">
                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Regular maintenance prevents breakdowns</li>
                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Standard interval: 3-6 months</li>
                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Document all work performed</li>
                </ul>
            </div>

            <!-- Submit -->
            <div class="form-section">
                <button type="submit" class="btn btn-success btn-lg w-100">
                    <i class="fas fa-save me-2"></i>Save Maintenance Record
                </button>
                <a href="index.php?tab=preventive" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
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
    
    // Toggle external section
    $('select[name="call_type"]').on('change', function() {
        if ($(this).val() === 'external') {
            $('#externalSection').slideDown();
        } else {
            $('#externalSection').slideUp();
        }
    });
});
</script>

<?php include '../../includes/footer.php'; ?>
