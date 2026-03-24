<?php
/**
 * Edit Asset
 * /resource-management/fixed-assets/edit.php
 */
include '../../includes/initial.php';

$page_title = "Edit Asset";

try {
    $pdo = getDatabaseConnection();
} catch (PDOException $e) {
    die("Database connection failed");
}

$error = '';
$id = $_GET['id'] ?? null;

if (!$id) {
    header("Location: " . url('resource-management/fixed-assets/'));
    exit;
}

// Fetch item
$stmt = $pdo->prepare("SELECT * FROM product_items WHERE id = ? AND deleted_at IS NULL");
$stmt->execute([$id]);
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    $_SESSION['error_message'] = "Asset not found";
    header("Location: " . url('resource-management/fixed-assets/'));
    exit;
}

// Fetch reference data
$categories = $pdo->query("SELECT * FROM product_categories WHERE deleted_at IS NULL ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$products = $pdo->query("SELECT id, name, category_id, is_medical, is_it FROM products WHERE deleted_at IS NULL ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$departments = $pdo->query("SELECT * FROM departments ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$floors = $pdo->query("SELECT * FROM floors ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $stmt = $pdo->prepare("
            UPDATE product_items SET
                product_id = :product_id,
                name = :name,
                description = :description,
                serial_number = :serial_number,
                brand = :brand,
                model = :model,
                purchase_date = :purchase_date,
                purchase_price = :purchase_price,
                vendor = :vendor,
                warranty_expiry = :warranty_expiry,
                warranty_months = :warranty_months,
                department_id = :department_id,
                floor_id = :floor_id,
                room_location = :room_location,
                is_medical = :is_medical,
                is_it = :is_it,
                is_fixed_asset = :is_fixed_asset,
                status = :status,
                condition_status = :condition_status,
                notes = :notes,
                updated_at = NOW()
            WHERE id = :id
        ");
        
        $stmt->execute([
            ':id' => $id,
            ':product_id' => $_POST['product_id'] ?: null,
            ':name' => $_POST['name'],
            ':description' => $_POST['description'] ?: null,
            ':serial_number' => $_POST['serial_number'] ?: null,
            ':brand' => $_POST['brand'] ?: null,
            ':model' => $_POST['model'] ?: null,
            ':purchase_date' => $_POST['purchase_date'] ?: null,
            ':purchase_price' => $_POST['purchase_price'] ?: null,
            ':vendor' => $_POST['vendor'] ?: null,
            ':warranty_expiry' => $_POST['warranty_expiry'] ?: null,
            ':warranty_months' => $_POST['warranty_months'] ?: null,
            ':department_id' => $_POST['department_id'] ?: null,
            ':floor_id' => $_POST['floor_id'] ?: null,
            ':room_location' => $_POST['room_location'] ?: null,
            ':is_medical' => !empty($_POST['is_medical']) ? 1 : 0,
            ':is_it' => !empty($_POST['is_it']) ? 1 : 0,
            ':is_fixed_asset' => !empty($_POST['is_fixed_asset']) ? 1 : 0,
            ':status' => $_POST['status'],
            ':condition_status' => $_POST['condition_status'],
            ':notes' => $_POST['notes'] ?: null
        ]);
        
        $_SESSION['success_message'] = "Asset <strong>{$item['item_code']}</strong> updated successfully!";
        header("Location: " . url('resource-management/fixed-assets/'));
        exit;
    } catch (PDOException $e) {
        $error = "Error updating asset: " . $e->getMessage();
    }
}

$conditions = ['excellent', 'good', 'fair', 'poor', 'damaged'];
$statuses = ['in_stock', 'deployed', 'maintenance', 'repair', 'disposed', 'lost'];
?>

<!-- Page Header -->
<div class="page-header">
    <div class="row align-items-center">
        <div class="col">
            <h2 class="page-title">
                <i class="fas fa-edit me-2"></i>Edit Asset: <?= htmlspecialchars($item['item_code']) ?>
            </h2>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= url('admin/dashboard.php') ?>">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= url('resource-management/') ?>">Resource Management</a></li>
                <li class="breadcrumb-item"><a href="<?= url('resource-management/fixed-assets/') ?>">Fixed Assets</a></li>
                <li class="breadcrumb-item active">Edit</li>
            </ol>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<form method="POST" class="needs-validation" novalidate>
    <div class="row">
        <!-- Basic Information -->
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header">
                    <h4 class="card-title"><i class="fas fa-info-circle me-2"></i>Basic Information</h4>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Item Code</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($item['item_code']) ?>" readonly>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label required">Asset Name</label>
                            <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($_POST['name'] ?? $item['name']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Select Product (Optional)</label>
                            <select name="product_id" id="product_id" class="form-select">
                                <option value="">-- No Product / Custom --</option>
                                <?php foreach ($products as $p): ?>
                                <option value="<?= $p['id'] ?>" 
                                    data-medical="<?= $p['is_medical'] ?>" 
                                    data-it="<?= $p['is_it'] ?>"
                                    <?= ($_POST['product_id'] ?? $item['product_id']) == $p['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($p['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="2"><?= htmlspecialchars($_POST['description'] ?? $item['description']) ?></textarea>
                        </div>
                        
                        <div class="col-md-4">
                            <label class="form-label">Serial Number</label>
                            <input type="text" name="serial_number" class="form-control" value="<?= htmlspecialchars($_POST['serial_number'] ?? $item['serial_number']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Brand</label>
                            <input type="text" name="brand" class="form-control" value="<?= htmlspecialchars($_POST['brand'] ?? $item['brand']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Model</label>
                            <input type="text" name="model" class="form-control" value="<?= htmlspecialchars($_POST['model'] ?? $item['model']) ?>">
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Purchase & Warranty -->
            <div class="card mb-3">
                <div class="card-header">
                    <h4 class="card-title"><i class="fas fa-shopping-cart me-2"></i>Purchase & Warranty</h4>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Purchase Date</label>
                            <input type="date" name="purchase_date" class="form-control" value="<?= htmlspecialchars($_POST['purchase_date'] ?? ($item['purchase_date'] ? date('Y-m-d', strtotime($item['purchase_date'])) : '')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Purchase Price (NPR)</label>
                            <input type="number" name="purchase_price" class="form-control" step="0.01" min="0" value="<?= htmlspecialchars($_POST['purchase_price'] ?? $item['purchase_price']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Vendor</label>
                            <input type="text" name="vendor" class="form-control" value="<?= htmlspecialchars($_POST['vendor'] ?? $item['vendor']) ?>">
                        </div>
                        
                        <div class="col-md-4">
                            <label class="form-label">Warranty Months</label>
                            <input type="number" name="warranty_months" class="form-control" min="0" value="<?= htmlspecialchars($_POST['warranty_months'] ?? $item['warranty_months']) ?>" id="warranty_months">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Warranty Expiry</label>
                            <input type="date" name="warranty_expiry" class="form-control" value="<?= htmlspecialchars($_POST['warranty_expiry'] ?? ($item['warranty_expiry'] ? date('Y-m-d', strtotime($item['warranty_expiry'])) : '')) ?>" id="warranty_expiry">
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Location -->
            <div class="card mb-3">
                <div class="card-header">
                    <h4 class="card-title"><i class="fas fa-map-marker-alt me-2"></i>Location</h4>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Department</label>
                            <select name="department_id" class="form-select">
                                <option value="">-- Select Department --</option>
                                <?php foreach ($departments as $d): ?>
                                <option value="<?= $d['id'] ?>" <?= ($_POST['department_id'] ?? $item['department_id']) == $d['id'] ? 'selected' : '' ?>><?= htmlspecialchars($d['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Floor</label>
                            <select name="floor_id" class="form-select">
                                <option value="">-- Select Floor --</option>
                                <?php foreach ($floors as $f): ?>
                                <option value="<?= $f['id'] ?>" <?= ($_POST['floor_id'] ?? $item['floor_id']) == $f['id'] ? 'selected' : '' ?>><?= htmlspecialchars($f['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Room / Specific Location</label>
                            <input type="text" name="room_location" class="form-control" value="<?= htmlspecialchars($_POST['room_location'] ?? $item['room_location']) ?>" placeholder="e.g., Room 101, Lab A">
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Notes -->
            <div class="card mb-3">
                <div class="card-header">
                    <h4 class="card-title"><i class="fas fa-sticky-note me-2"></i>Notes</h4>
                </div>
                <div class="card-body">
                    <textarea name="notes" class="form-control" rows="3"><?= htmlspecialchars($_POST['notes'] ?? $item['notes']) ?></textarea>
                </div>
            </div>
        </div>
        
        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Asset Type -->
            <div class="card mb-3">
                <div class="card-header">
                    <h4 class="card-title"><i class="fas fa-tags me-2"></i>Asset Type</h4>
                </div>
                <div class="card-body">
                    <div class="form-check mb-2">
                        <input type="checkbox" name="is_medical" id="is_medical" class="form-check-input" value="1" <?= ($_POST['is_medical'] ?? $item['is_medical']) ? 'checked' : '' ?>>
                        <label for="is_medical" class="form-check-label">
                            <i class="fas fa-heartbeat text-danger me-1"></i> Medical Equipment
                        </label>
                    </div>
                    <div class="form-check mb-2">
                        <input type="checkbox" name="is_it" id="is_it" class="form-check-input" value="1" <?= ($_POST['is_it'] ?? $item['is_it']) ? 'checked' : '' ?>>
                        <label for="is_it" class="form-check-label">
                            <i class="fas fa-laptop text-info me-1"></i> IT Equipment
                        </label>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" name="is_fixed_asset" id="is_fixed_asset" class="form-check-input" value="1" <?= ($_POST['is_fixed_asset'] ?? $item['is_fixed_asset']) ? 'checked' : '' ?>>
                        <label for="is_fixed_asset" class="form-check-label">
                            <i class="fas fa-building text-secondary me-1"></i> Fixed Asset
                        </label>
                    </div>
                </div>
            </div>
            
            <!-- Status & Condition -->
            <div class="card mb-3">
                <div class="card-header">
                    <h4 class="card-title"><i class="fas fa-chart-pie me-2"></i>Status & Condition</h4>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label required">Status</label>
                        <select name="status" class="form-select" required>
                            <?php foreach ($statuses as $s): ?>
                            <option value="<?= $s ?>" <?= ($_POST['status'] ?? $item['status']) === $s ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $s)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="form-label required">Condition</label>
                        <select name="condition_status" class="form-select" required>
                            <?php foreach ($conditions as $c): ?>
                            <option value="<?= $c ?>" <?= ($_POST['condition_status'] ?? $item['condition_status']) === $c ? 'selected' : '' ?>><?= ucfirst($c) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- Info -->
            <div class="card mb-3">
                <div class="card-header">
                    <h4 class="card-title"><i class="fas fa-history me-2"></i>Record Info</h4>
                </div>
                <div class="card-body">
                    <div class="row g-2 text-muted small">
                        <div class="col-6">Created:</div>
                        <div class="col-6"><?= $item['created_at'] ? date('M d, Y', strtotime($item['created_at'])) : '-' ?></div>
                        <div class="col-6">Updated:</div>
                        <div class="col-6"><?= $item['updated_at'] ? date('M d, Y', strtotime($item['updated_at'])) : '-' ?></div>
                    </div>
                </div>
            </div>
            
            <!-- Actions -->
            <div class="card">
                <div class="card-body">
                    <button type="submit" class="btn btn-primary w-100 mb-2">
                        <i class="fas fa-save me-1"></i>Update Asset
                    </button>
                    <a href="<?= url('resource-management/fixed-assets/') ?>" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-times me-1"></i>Cancel
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
document.getElementById('product_id').addEventListener('change', function() {
    const opt = this.options[this.selectedIndex];
    if (opt.value) {
        document.getElementById('is_medical').checked = opt.dataset.medical === '1';
        document.getElementById('is_it').checked = opt.dataset.it === '1';
    }
});

(function() {
    'use strict';
    const forms = document.querySelectorAll('.needs-validation');
    forms.forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });
})();
</script>


