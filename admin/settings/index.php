<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../../includes/initial.php';

$pdo = getDatabaseConnection();
$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'save_settings') {
        try {
            $settings = $_POST['settings'] ?? [];
            
            foreach ($settings as $key => $value) {
                $stmt = $pdo->prepare("
                    INSERT INTO system_settings (setting_key, setting_value) 
                    VALUES (?, ?) 
                    ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
                ");
                $stmt->execute([$key, $value]);
            }
            
            $message = "Settings saved successfully!";
        } catch (Exception $e) {
            $error = "Error saving settings: " . $e->getMessage();
        }
    }
}

// Fetch all settings
$settings = [];
$stmt = $pdo->query("SELECT setting_key, setting_value, setting_group, description FROM system_settings ORDER BY setting_group, setting_key");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row;
}

// Get setting value helper
function getSetting($settings, $key, $default = '') {
    return $settings[$key]['setting_value'] ?? $default;
}
?>

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-cogs me-2 text-primary"></i>System Settings
        </h3>
        <h6 class="op-7 mb-2">Configure system preferences and options</h6>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($message) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<form method="POST">
    <input type="hidden" name="action" value="save_settings">
    
    <div class="row">
        <!-- Hospital/Organization Settings -->
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-hospital me-2"></i>Organization Settings</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Hospital/Organization Name</label>
                        <input type="text" name="settings[hospital_name]" class="form-control" 
                               value="<?= htmlspecialchars(getSetting($settings, 'hospital_name')) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <input type="text" name="settings[hospital_address]" class="form-control" 
                               value="<?= htmlspecialchars(getSetting($settings, 'hospital_address')) ?>">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone</label>
                            <input type="text" name="settings[hospital_phone]" class="form-control" 
                                   value="<?= htmlspecialchars(getSetting($settings, 'hospital_phone')) ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="settings[hospital_email]" class="form-control" 
                                   value="<?= htmlspecialchars(getSetting($settings, 'hospital_email')) ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Website</label>
                        <input type="url" name="settings[hospital_website]" class="form-control" 
                               value="<?= htmlspecialchars(getSetting($settings, 'hospital_website')) ?>">
                    </div>
                    <div class="mb-0">
                        <label class="form-label">License Number</label>
                        <input type="text" name="settings[hospital_license]" class="form-control" 
                               value="<?= htmlspecialchars(getSetting($settings, 'hospital_license')) ?>">
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Number Prefixes -->
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="fas fa-hashtag me-2"></i>Number Prefixes</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Patient Prefix</label>
                            <input type="text" name="settings[patient_prefix]" class="form-control" 
                                   value="<?= htmlspecialchars(getSetting($settings, 'patient_prefix', 'PT-')) ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Invoice Prefix</label>
                            <input type="text" name="settings[invoice_prefix]" class="form-control" 
                                   value="<?= htmlspecialchars(getSetting($settings, 'invoice_prefix', 'INV-')) ?>">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Appointment Prefix</label>
                            <input type="text" name="settings[appointment_prefix]" class="form-control" 
                                   value="<?= htmlspecialchars(getSetting($settings, 'appointment_prefix', 'AP-')) ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Equipment Prefix</label>
                            <input type="text" name="settings[equipment_prefix]" class="form-control" 
                                   value="<?= htmlspecialchars(getSetting($settings, 'equipment_prefix', 'ME-')) ?>">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Calibration Prefix</label>
                            <input type="text" name="settings[calibration_prefix]" class="form-control" 
                                   value="<?= htmlspecialchars(getSetting($settings, 'calibration_prefix', 'CAL-')) ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Loan Prefix</label>
                            <input type="text" name="settings[loan_prefix]" class="form-control" 
                                   value="<?= htmlspecialchars(getSetting($settings, 'loan_prefix', 'EL-')) ?>">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-0">
                            <label class="form-label">Supplier Prefix</label>
                            <input type="text" name="settings[supplier_prefix]" class="form-control" 
                                   value="<?= htmlspecialchars(getSetting($settings, 'supplier_prefix', 'SP-')) ?>">
                        </div>
                        <div class="col-md-6 mb-0">
                            <label class="form-label">Department Prefix</label>
                            <input type="text" name="settings[department_prefix]" class="form-control" 
                                   value="<?= htmlspecialchars(getSetting($settings, 'department_prefix', 'DEPT-')) ?>">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Procurement Settings -->
    <div class="row">
        <div class="col-lg-12 mb-4">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="fas fa-shopping-cart me-2"></i>Procurement Settings</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Purchase Order Prefix</label>
                            <input type="text" name="settings[po_prefix]" class="form-control" 
                                   value="<?= htmlspecialchars(getSetting($settings, 'po_prefix', 'PO-')) ?>"
                                   placeholder="PO-">
                            <small class="text-muted">e.g., PO-202601-00001</small>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">PO Number Length</label>
                            <input type="number" name="settings[po_number_length]" class="form-control" 
                                   value="<?= htmlspecialchars(getSetting($settings, 'po_number_length', '5')) ?>"
                                   min="3" max="10">
                            <small class="text-muted">Number of digits</small>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">GRN Prefix</label>
                            <input type="text" name="settings[grn_prefix]" class="form-control" 
                                   value="<?= htmlspecialchars(getSetting($settings, 'grn_prefix', 'GRN-')) ?>"
                                   placeholder="GRN-">
                            <small class="text-muted">Goods Received Note prefix</small>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">PO Approval Threshold (Rs.)</label>
                            <input type="number" name="settings[po_approval_threshold]" class="form-control" 
                                   value="<?= htmlspecialchars(getSetting($settings, 'po_approval_threshold', '0')) ?>"
                                   min="0" step="100">
                            <small class="text-muted">0 = always require</small>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-check form-switch mb-3">
                                <input type="hidden" name="settings[require_po_approval]" value="0">
                                <input type="checkbox" class="form-check-input" id="require_po_approval" 
                                       name="settings[require_po_approval]" value="1"
                                       <?= getSetting($settings, 'require_po_approval', '0') == '1' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="require_po_approval">
                                    <strong>Require Purchase Order Approval</strong>
                                </label>
                            </div>
                            <p class="text-muted small mb-0">
                                <i class="fas fa-info-circle me-1"></i>
                                When enabled, all purchases must go through PO approval workflow before GRN can be created.<br>
                                When disabled, direct purchase entry (GRN without PO) is allowed.
                            </p>
                        </div>
                        <div class="col-md-6">
                            <div class="alert alert-info mb-0">
                                <h6 class="alert-heading"><i class="fas fa-lightbulb me-2"></i>Workflow Options</h6>
                                <ul class="mb-0 small">
                                    <li><strong>With Approval:</strong> Create PO → Submit for Approval → Approve/Reject → Create GRN</li>
                                    <li><strong>Direct Purchase:</strong> Create GRN directly (skips PO and approval)</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Save Button -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-save me-2"></i>Save All Settings
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>