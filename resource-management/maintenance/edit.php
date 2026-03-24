<?php
/**
 * Resource Management - Edit Preventive Maintenance Record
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
    header('Location: index.php?tab=preventive');
    exit;
}

$message = '';
$messageType = '';

// Get maintenance record
$stmt = $pdo->prepare("
    SELECT pm.*, 
           pi.item_code, pi.serial_number as item_serial, p.name as item_name, d.name as item_department,
           e.unique_id as equip_code, e.name as equip_name, e.sr_no as equip_serial
    FROM preventive_maintenance pm
    LEFT JOIN product_items pi ON pm.item_id = pi.id
    LEFT JOIN products p ON pi.product_id = p.id
    LEFT JOIN departments d ON pi.department_id = d.id
    LEFT JOIN equipments e ON pm.equipment_id = e.id
    WHERE pm.id = ? AND pm.deleted_at IS NULL
");
$stmt->execute([$id]);
$maintenance = $stmt->fetch();

if (!$maintenance) {
    header('Location: index.php?tab=preventive');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $maintenance_date = $_POST['maintenance_date'] ?? '';
        $next_maintenance_date = $_POST['next_maintenance_date'] ?? '';
        $maintenance_description = $_POST['maintenance_description'] ?? '';
        $call_type = $_POST['call_type'] ?? 'internal';
        $contact_person = $_POST['contact_person'] ?? '';
        $contact_number = $_POST['contact_number'] ?? '';
        
        // Validate required fields
        if (empty($maintenance_date) || empty($next_maintenance_date)) {
            throw new Exception('Maintenance date and next maintenance date are required');
        }
        
        // Update maintenance record
        $stmt = $pdo->prepare("
            UPDATE preventive_maintenance SET 
                maintenance_date = ?,
                next_maintenance_date = ?,
                maintenance_description = ?,
                call_type = ?,
                contact_person = ?,
                contact_number = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        
        $stmt->execute([
            $maintenance_date,
            $next_maintenance_date,
            $maintenance_description,
            $call_type,
            $contact_person,
            $contact_number,
            $id
        ]);
        
        // Update item's maintenance dates
        if ($maintenance['item_id']) {
            $pdo->prepare("UPDATE product_items SET last_maintenance_date = ?, next_maintenance_date = ? WHERE id = ?")
                ->execute([$maintenance_date, $next_maintenance_date, $maintenance['item_id']]);
        }
        
        $_SESSION['flash_message'] = 'Preventive maintenance record updated successfully!';
        $_SESSION['flash_type'] = 'success';
        header('Location: index.php?tab=preventive');
        exit;
        
    } catch (Exception $e) {
        $message = $e->getMessage();
        $messageType = 'danger';
    }
}
?>

<style>
    .form-section { background: white; border-radius: 12px; padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    .form-section-header { font-weight: 600; color: #28a745; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 2px solid #f0f0f0; }
    .required-label::after { content: ' *'; color: #dc3545; }
    .item-info { background: #f8f9fa; border-radius: 8px; padding: 1rem; border-left: 4px solid #28a745; }
</style>

<!-- Page Header -->
<div class="d-flex align-items-center justify-content-between flex-wrap pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fas fa-edit me-2 text-primary"></i>Edit Preventive Maintenance</h3>
        <p class="text-muted mb-0">Update maintenance details</p>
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

<form method="POST">
    <div class="row">
        <div class="col-lg-8">
            <!-- Equipment Info (Read-only) -->
            <div class="form-section">
                <div class="form-section-header"><i class="fas fa-box me-2"></i>Equipment Information</div>
                
                <div class="item-info">
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Code:</strong> 
                            <?= htmlspecialchars($maintenance['item_code'] ?? $maintenance['equip_code'] ?? '-') ?>
                        </div>
                        <div class="col-md-6">
                            <strong>Name:</strong> 
                            <?= htmlspecialchars($maintenance['item_name'] ?? $maintenance['equip_name'] ?? '-') ?>
                        </div>
                        <div class="col-md-6 mt-2">
                            <strong>Serial Number:</strong> 
                            <?= htmlspecialchars($maintenance['item_serial'] ?? $maintenance['equip_serial'] ?? '-') ?>
                        </div>
                        <div class="col-md-6 mt-2">
                            <strong>Department:</strong> 
                            <?= htmlspecialchars($maintenance['item_department'] ?? '-') ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Maintenance Details -->
            <div class="form-section">
                <div class="form-section-header"><i class="fas fa-calendar-check me-2"></i>Maintenance Details</div>
                
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label required-label">Maintenance Date</label>
                        <input type="date" name="maintenance_date" class="form-control" required 
                               value="<?= htmlspecialchars($maintenance['maintenance_date']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required-label">Next Maintenance Date</label>
                        <input type="date" name="next_maintenance_date" class="form-control" required 
                               value="<?= htmlspecialchars($maintenance['next_maintenance_date']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Call Type</label>
                        <select name="call_type" class="form-select" id="callType">
                            <option value="internal" <?= ($maintenance['call_type'] ?? '') === 'internal' ? 'selected' : '' ?>>Internal (Own Staff)</option>
                            <option value="external" <?= ($maintenance['call_type'] ?? '') === 'external' ? 'selected' : '' ?>>External (Third Party)</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Maintenance Description</label>
                        <textarea name="maintenance_description" class="form-control" rows="4"><?= htmlspecialchars($maintenance['maintenance_description'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Service Provider (for external) -->
            <div class="form-section" id="externalSection" style="<?= ($maintenance['call_type'] ?? '') === 'external' ? '' : 'display: none;' ?>">
                <div class="form-section-header"><i class="fas fa-building me-2"></i>Service Provider</div>
                
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Contact Person</label>
                        <input type="text" name="contact_person" class="form-control" 
                               value="<?= htmlspecialchars($maintenance['contact_person'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Contact Number</label>
                        <input type="text" name="contact_number" class="form-control" 
                               value="<?= htmlspecialchars($maintenance['contact_number'] ?? '') ?>">
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <!-- Submit -->
            <div class="form-section">
                <button type="submit" class="btn btn-primary btn-lg w-100">
                    <i class="fas fa-save me-2"></i>Update Maintenance
                </button>
                <a href="index.php?tab=preventive" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
            </div>
            
            <!-- Record Info -->
            <div class="form-section">
                <div class="form-section-header"><i class="fas fa-info-circle me-2"></i>Record Info</div>
                <small class="text-muted">
                    <div>Created: <?= $maintenance['created_at'] ? date('M d, Y h:i A', strtotime($maintenance['created_at'])) : '-' ?></div>
                    <?php if ($maintenance['updated_at']): ?>
                    <div>Updated: <?= date('M d, Y h:i A', strtotime($maintenance['updated_at'])) ?></div>
                    <?php endif; ?>
                </small>
            </div>
        </div>
    </div>
</form>

<script>
$(document).ready(function() {
    // Toggle external section
    $('#callType').on('change', function() {
        if ($(this).val() === 'external') {
            $('#externalSection').slideDown();
        } else {
            $('#externalSection').slideUp();
        }
    });
});
</script>

<?php include '../../includes/footer.php'; ?>
