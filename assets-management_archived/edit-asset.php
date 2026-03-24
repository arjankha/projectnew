<?php
/**
 * Edit Asset
 * Uses unified products & product_items tables
 */
include '../includes/initial.php';

$asset_id = $_GET['id'] ?? 0;

if (!$asset_id) {
    echo "<script>alert('Invalid asset ID'); window.location.href='index.php';</script>";
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            // Basic Information
            $product_id = $_POST['product_id'] ?? null;
            $name = trim($_POST['name'] ?? '');
            $brand = trim($_POST['brand'] ?? '');
            $model = trim($_POST['model'] ?? '');
            $serial_number = trim($_POST['serial_number'] ?? '');
            
            // Location
            $department_id = $_POST['department_id'] ?? null;
            $floor_id = $_POST['floor_id'] ?? null;
            $room_no = trim($_POST['room_no'] ?? '');
            $location_details = trim($_POST['location_details'] ?? '');
            $assigned_to = $_POST['assigned_to'] ?? null;
            
            // Status
            $status = $_POST['status'] ?? 'deployed';
            $condition_status = $_POST['condition_status'] ?? 'good';
            $working_status = $_POST['working_status'] ?? 'working';
            
            // Financial
            $purchase_date = $_POST['purchase_date'] ?? null;
            $purchase_price = $_POST['purchase_price'] ?? null;
            $warranty_end_date = $_POST['warranty_end_date'] ?? null;
            $supplier = trim($_POST['supplier'] ?? '');
            $invoice_number = trim($_POST['invoice_number'] ?? '');
            
            // Type flags
            $is_medical = isset($_POST['is_medical']) ? 1 : 0;
            $is_it = isset($_POST['is_it']) ? 1 : 0;
            $is_fixed_asset = isset($_POST['is_fixed_asset']) ? 1 : 0;
            $is_critical = isset($_POST['is_critical']) ? 1 : 0;
            
            // IT fields
            $ip_address = trim($_POST['ip_address'] ?? '');
            $mac_address = trim($_POST['mac_address'] ?? '');
            $hostname = trim($_POST['hostname'] ?? '');
            $network_segment = trim($_POST['network_segment'] ?? '');
            $ping_enabled = isset($_POST['ping_enabled']) ? 1 : 0;
            
            // Medical fields
            $calibration_due_date = $_POST['calibration_due_date'] ?? null;
            $last_calibration_date = $_POST['last_calibration_date'] ?? null;
            
            // AMC
            $amc_status = $_POST['amc_status'] ?? 'none';
            $amc_end_date = $_POST['amc_end_date'] ?? null;
            
            // Notes
            $notes = trim($_POST['notes'] ?? '');
            
            // Update asset
            $update_stmt = $pdo->prepare("
                UPDATE product_items SET
                    product_id = ?, name = ?, brand = ?, model = ?, serial_number = ?,
                    department_id = ?, floor_id = ?, room_no = ?, location_details = ?, assigned_to = ?,
                    status = ?, condition_status = ?, working_status = ?,
                    purchase_date = ?, purchase_price = ?, warranty_end_date = ?, supplier = ?, invoice_number = ?,
                    is_medical = ?, is_it = ?, is_fixed_asset = ?, is_critical = ?,
                    ip_address = ?, mac_address = ?, hostname = ?, network_segment = ?, ping_enabled = ?,
                    calibration_due_date = ?, last_calibration_date = ?,
                    amc_status = ?, amc_end_date = ?, notes = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            
            $result = $update_stmt->execute([
                $product_id ?: null, $name ?: null, $brand ?: null, $model ?: null, $serial_number ?: null,
                $department_id ?: null, $floor_id ?: null, $room_no ?: null, $location_details ?: null, $assigned_to ?: null,
                $status, $condition_status, $working_status,
                $purchase_date ?: null, $purchase_price ?: null, $warranty_end_date ?: null, $supplier ?: null, $invoice_number ?: null,
                $is_medical, $is_it, $is_fixed_asset, $is_critical,
                $ip_address ?: null, $mac_address ?: null, $hostname ?: null, $network_segment ?: null, $ping_enabled,
                $calibration_due_date ?: null, $last_calibration_date ?: null,
                $amc_status, $amc_end_date ?: null, $notes ?: null,
                $asset_id
            ]);
            
            if ($result) {
                $_SESSION['success_message'] = 'Asset updated successfully!';
                header('Location: view-asset.php?id=' . $asset_id);
                exit;
            } else {
                $error_message = 'Failed to update asset';
            }
        } catch (Exception $e) {
            $error_message = 'Error updating asset: ' . $e->getMessage();
        }
    }
    
    // Get asset details
    $asset_stmt = $pdo->prepare("SELECT * FROM product_items WHERE id = ? AND deleted_at IS NULL");
    $asset_stmt->execute([$asset_id]);
    $asset = $asset_stmt->fetch();
    
    if (!$asset) {
        echo "<script>alert('Asset not found'); window.location.href='index.php';</script>";
        exit;
    }
    
    // Get products
    $products_stmt = $pdo->prepare("SELECT id, name, product_code, brand, model FROM products WHERE deleted_at IS NULL AND is_active = 1 ORDER BY name");
    $products_stmt->execute();
    $products = $products_stmt->fetchAll();
    
    // Get departments
    $departments_stmt = $pdo->prepare("SELECT id, name FROM departments WHERE deleted_at IS NULL ORDER BY name");
    $departments_stmt->execute();
    $departments = $departments_stmt->fetchAll();
    
    // Get floors
    $floors_stmt = $pdo->prepare("SELECT id, name FROM floors WHERE deleted_at IS NULL ORDER BY name");
    $floors_stmt->execute();
    $floors = $floors_stmt->fetchAll();
    
    // Get users
    $users_stmt = $pdo->prepare("SELECT id, full_name FROM users WHERE is_active = 1 ORDER BY full_name");
    $users_stmt->execute();
    $users = $users_stmt->fetchAll();
    
} catch (Exception $e) {
    echo "<script>alert('Error: " . addslashes($e->getMessage()) . "'); window.location.href='index.php';</script>";
    exit;
}
?>

<style>
    .form-section {
        background: #f8f9fa;
        border-radius: 10px;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        border-left: 4px solid #007bff;
    }
    .form-section.medical { border-left-color: #dc3545; }
    .form-section.it { border-left-color: #17a2b8; }
    .form-section.amc { border-left-color: #28a745; }
    .type-switch {
        padding: 0.5rem 1rem;
        border-radius: 8px;
        background: white;
        border: 1px solid #dee2e6;
    }
</style>

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-edit me-2 text-warning"></i>Edit Asset
        </h3>
        <h6 class="op-7 mb-2">Asset Code: <?php echo htmlspecialchars($asset['item_code']); ?></h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="view-asset.php?id=<?php echo $asset['id']; ?>" class="btn btn-info btn-round me-2">
            <i class="fas fa-eye me-2"></i>View Asset
        </a>
        <a href="index.php" class="btn btn-secondary btn-round">
            <i class="fas fa-arrow-left me-2"></i>Back to Assets
        </a>
    </div>
</div>

<!-- Error Message -->
<?php if (isset($error_message)): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <strong><i class="fas fa-exclamation-circle me-2"></i>Error!</strong> <?php echo htmlspecialchars($error_message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Edit Form -->
<form method="POST" id="assetForm">
    <div class="row">
        <div class="col-md-8">
            <!-- Basic Information -->
            <div class="form-section">
                <h5 class="mb-3"><i class="fas fa-info-circle me-2"></i>Basic Information</h5>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Product</label>
                        <select class="form-select" name="product_id" id="product_id">
                            <option value="">-- No Product --</option>
                            <?php foreach ($products as $product): ?>
                            <option value="<?= $product['id'] ?>" <?= $asset['product_id'] == $product['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($product['name']) ?>
                                <?php if ($product['product_code']): ?>(<?= $product['product_code'] ?>)<?php endif; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Asset Name</label>
                        <input type="text" class="form-control" name="name" value="<?= htmlspecialchars($asset['name']) ?>">
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Brand</label>
                        <input type="text" class="form-control" name="brand" value="<?= htmlspecialchars($asset['brand']) ?>">
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Model</label>
                        <input type="text" class="form-control" name="model" value="<?= htmlspecialchars($asset['model']) ?>">
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Serial Number</label>
                        <input type="text" class="form-control" name="serial_number" value="<?= htmlspecialchars($asset['serial_number']) ?>">
                    </div>
                </div>
            </div>
            
            <!-- Location -->
            <div class="form-section">
                <h5 class="mb-3"><i class="fas fa-map-marker-alt me-2"></i>Location & Assignment</h5>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Department</label>
                        <select class="form-select" name="department_id">
                            <option value="">Select Department</option>
                            <?php foreach ($departments as $dept): ?>
                            <option value="<?= $dept['id'] ?>" <?= $asset['department_id'] == $dept['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($dept['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Floor</label>
                        <select class="form-select" name="floor_id">
                            <option value="">Select Floor</option>
                            <?php foreach ($floors as $floor): ?>
                            <option value="<?= $floor['id'] ?>" <?= $asset['floor_id'] == $floor['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($floor['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Room No.</label>
                        <input type="text" class="form-control" name="room_no" value="<?= htmlspecialchars($asset['room_no']) ?>">
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Location Details</label>
                        <input type="text" class="form-control" name="location_details" value="<?= htmlspecialchars($asset['location_details']) ?>">
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Assigned To</label>
                        <select class="form-select" name="assigned_to">
                            <option value="">Not Assigned</option>
                            <?php foreach ($users as $user): ?>
                            <option value="<?= $user['id'] ?>" <?= $asset['assigned_to'] == $user['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($user['full_name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- Status -->
            <div class="form-section">
                <h5 class="mb-3"><i class="fas fa-toggle-on me-2"></i>Status</h5>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status">
                            <option value="deployed" <?= $asset['status'] == 'deployed' ? 'selected' : '' ?>>Deployed</option>
                            <option value="in_stock" <?= $asset['status'] == 'in_stock' ? 'selected' : '' ?>>In Stock</option>
                            <option value="maintenance" <?= $asset['status'] == 'maintenance' ? 'selected' : '' ?>>Under Maintenance</option>
                            <option value="repair" <?= $asset['status'] == 'repair' ? 'selected' : '' ?>>Under Repair</option>
                            <option value="disposed" <?= $asset['status'] == 'disposed' ? 'selected' : '' ?>>Disposed</option>
                            <option value="lost" <?= $asset['status'] == 'lost' ? 'selected' : '' ?>>Lost</option>
                        </select>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Condition</label>
                        <select class="form-select" name="condition_status">
                            <option value="excellent" <?= $asset['condition_status'] == 'excellent' ? 'selected' : '' ?>>Excellent</option>
                            <option value="good" <?= $asset['condition_status'] == 'good' ? 'selected' : '' ?>>Good</option>
                            <option value="fair" <?= $asset['condition_status'] == 'fair' ? 'selected' : '' ?>>Fair</option>
                            <option value="poor" <?= $asset['condition_status'] == 'poor' ? 'selected' : '' ?>>Poor</option>
                            <option value="damaged" <?= $asset['condition_status'] == 'damaged' ? 'selected' : '' ?>>Damaged</option>
                        </select>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Working Status</label>
                        <select class="form-select" name="working_status">
                            <option value="working" <?= $asset['working_status'] == 'working' ? 'selected' : '' ?>>Working</option>
                            <option value="not_working" <?= $asset['working_status'] == 'not_working' ? 'selected' : '' ?>>Not Working</option>
                            <option value="partial" <?= $asset['working_status'] == 'partial' ? 'selected' : '' ?>>Partial</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- Financial -->
            <div class="form-section">
                <h5 class="mb-3"><i class="fas fa-dollar-sign me-2"></i>Financial Information</h5>
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Purchase Date</label>
                        <input type="date" class="form-control" name="purchase_date" value="<?= $asset['purchase_date'] ?>">
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Purchase Price</label>
                        <input type="number" step="0.01" class="form-control" name="purchase_price" value="<?= $asset['purchase_price'] ?>">
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Warranty End Date</label>
                        <input type="date" class="form-control" name="warranty_end_date" value="<?= $asset['warranty_end_date'] ?>">
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Invoice Number</label>
                        <input type="text" class="form-control" name="invoice_number" value="<?= htmlspecialchars($asset['invoice_number']) ?>">
                    </div>
                    
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Supplier</label>
                        <input type="text" class="form-control" name="supplier" value="<?= htmlspecialchars($asset['supplier']) ?>">
                    </div>
                </div>
            </div>
            
            <!-- IT Fields -->
            <div class="form-section it" id="it_fields" style="display: <?= $asset['is_it'] ? 'block' : 'none' ?>;">
                <h5 class="mb-3"><i class="fas fa-network-wired me-2 text-info"></i>IT Configuration</h5>
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label">IP Address</label>
                        <input type="text" class="form-control" name="ip_address" value="<?= htmlspecialchars($asset['ip_address']) ?>">
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <label class="form-label">MAC Address</label>
                        <input type="text" class="form-control" name="mac_address" value="<?= htmlspecialchars($asset['mac_address']) ?>">
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Hostname</label>
                        <input type="text" class="form-control" name="hostname" value="<?= htmlspecialchars($asset['hostname']) ?>">
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Network Segment</label>
                        <input type="text" class="form-control" name="network_segment" value="<?= htmlspecialchars($asset['network_segment']) ?>">
                    </div>
                    
                    <div class="col-md-12">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" name="ping_enabled" id="ping_enabled" value="1" <?= $asset['ping_enabled'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="ping_enabled">Enable network ping monitoring</label>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Medical Fields -->
            <div class="form-section medical" id="medical_fields" style="display: <?= $asset['is_medical'] ? 'block' : 'none' ?>;">
                <h5 class="mb-3"><i class="fas fa-heartbeat me-2 text-danger"></i>Medical Equipment</h5>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Calibration Due Date</label>
                        <input type="date" class="form-control" name="calibration_due_date" value="<?= $asset['calibration_due_date'] ?>">
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Last Calibration Date</label>
                        <input type="date" class="form-control" name="last_calibration_date" value="<?= $asset['last_calibration_date'] ?>">
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <div class="form-check mt-4">
                            <input type="checkbox" class="form-check-input" name="is_critical" id="is_critical" value="1" <?= $asset['is_critical'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="is_critical">Critical Equipment</label>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- AMC -->
            <div class="form-section amc">
                <h5 class="mb-3"><i class="fas fa-file-contract me-2 text-success"></i>AMC Information</h5>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">AMC Status</label>
                        <select class="form-select" name="amc_status">
                            <option value="none" <?= $asset['amc_status'] == 'none' ? 'selected' : '' ?>>No AMC</option>
                            <option value="active" <?= $asset['amc_status'] == 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="expired" <?= $asset['amc_status'] == 'expired' ? 'selected' : '' ?>>Expired</option>
                        </select>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">AMC End Date</label>
                        <input type="date" class="form-control" name="amc_end_date" value="<?= $asset['amc_end_date'] ?>">
                    </div>
                </div>
            </div>
            
            <!-- Notes -->
            <div class="form-section">
                <h5 class="mb-3"><i class="fas fa-sticky-note me-2"></i>Notes</h5>
                <textarea class="form-control" name="notes" rows="3"><?= htmlspecialchars($asset['notes']) ?></textarea>
            </div>
        </div>
        
        <div class="col-md-4">
            <!-- Asset Type -->
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="fas fa-tags me-2"></i>Asset Type</h5>
                </div>
                <div class="card-body">
                    <div class="type-switch mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_medical" id="is_medical" value="1" <?= $asset['is_medical'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="is_medical">
                                <i class="fas fa-heartbeat text-danger me-2"></i>Medical Equipment
                            </label>
                        </div>
                    </div>
                    
                    <div class="type-switch mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_it" id="is_it" value="1" <?= $asset['is_it'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="is_it">
                                <i class="fas fa-laptop text-info me-2"></i>IT Equipment
                            </label>
                        </div>
                    </div>
                    
                    <div class="type-switch">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_fixed_asset" id="is_fixed_asset" value="1" <?= $asset['is_fixed_asset'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="is_fixed_asset">
                                <i class="fas fa-building text-secondary me-2"></i>Fixed Asset
                            </label>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Submit -->
            <div class="card">
                <div class="card-body">
                    <button type="submit" class="btn btn-warning btn-lg w-100 mb-2">
                        <i class="fas fa-save me-2"></i>Update Asset
                    </button>
                    <a href="view-asset.php?id=<?= $asset['id'] ?>" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-times me-2"></i>Cancel
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const isMedical = document.getElementById('is_medical');
    const isIt = document.getElementById('is_it');
    const itFields = document.getElementById('it_fields');
    const medicalFields = document.getElementById('medical_fields');
    
    isIt.addEventListener('change', function() {
        itFields.style.display = this.checked ? 'block' : 'none';
    });
    
    isMedical.addEventListener('change', function() {
        medicalFields.style.display = this.checked ? 'block' : 'none';
    });
});
</script>
