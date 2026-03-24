<?php
/**
 * Add New Asset
 * /resource-management/fixed-assets/add.php
 */
include '../../includes/initial.php';

$page_title = "Add New Asset";

try {
    $pdo = getDatabaseConnection();
} catch (PDOException $e) {
    die("Database connection failed");
}

$error = '';

// Fetch reference data
$categories = $pdo->query("SELECT * FROM product_categories WHERE deleted_at IS NULL ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$products = $pdo->query("SELECT id, name, category_id, is_medical, is_it FROM products WHERE deleted_at IS NULL ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$departments = $pdo->query("SELECT * FROM departments ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$floors = $pdo->query("SELECT * FROM floors ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Generate item code
        $type_prefix = 'AST';
        if (!empty($_POST['is_medical'])) {
            $type_prefix = 'MED';
        } elseif (!empty($_POST['is_it'])) {
            $type_prefix = 'IT';
        }
        
        $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING(item_code, -6) AS UNSIGNED)) as max_num FROM product_items WHERE item_code LIKE '{$type_prefix}-%'");
        $max = $stmt->fetch()['max_num'] ?? 0;
        $item_code = $type_prefix . '-' . str_pad($max + 1, 6, '0', STR_PAD_LEFT);
        
        $stmt = $pdo->prepare("
            INSERT INTO product_items (
                product_id, item_code, name,
                serial_number, brand, model,
                purchase_date, purchase_price, supplier,
                warranty_end_date, warranty_months,
                department_id, floor_id, room_no,
                is_medical, is_it, is_fixed_asset,
                status, condition_status,
                notes, created_by
            ) VALUES (
                :product_id, :item_code, :name,
                :serial_number, :brand, :model,
                :purchase_date, :purchase_price, :supplier,
                :warranty_end_date, :warranty_months,
                :department_id, :floor_id, :room_no,
                :is_medical, :is_it, :is_fixed_asset,
                :status, :condition_status,
                :notes, :created_by
            )
        ");
        
        $stmt->execute([
            ':product_id' => $_POST['product_id'] ?: null,
            ':item_code' => $item_code,
            ':name' => $_POST['name'],
            ':serial_number' => $_POST['serial_number'] ?: null,
            ':brand' => $_POST['brand'] ?: null,
            ':model' => $_POST['model'] ?: null,
            ':purchase_date' => $_POST['purchase_date'] ?: null,
            ':purchase_price' => $_POST['purchase_price'] ?: null,
            ':supplier' => $_POST['vendor'] ?: null,
            ':warranty_end_date' => $_POST['warranty_expiry'] ?: null,
            ':warranty_months' => $_POST['warranty_months'] ?: null,
            ':department_id' => $_POST['department_id'] ?: null,
            ':floor_id' => $_POST['floor_id'] ?: null,
            ':room_no' => $_POST['room_location'] ?: null,
            ':is_medical' => !empty($_POST['is_medical']) ? 1 : 0,
            ':is_it' => !empty($_POST['is_it']) ? 1 : 0,
            ':is_fixed_asset' => !empty($_POST['is_fixed_asset']) ? 1 : 0,
            ':status' => $_POST['status'],
            ':condition_status' => $_POST['condition_status'],
            ':notes' => $_POST['notes'] ?: null,
            ':created_by' => $_SESSION['user_id'] ?? null
        ]);
        
        $_SESSION['success_message'] = "Asset <strong>$item_code</strong> created successfully!";
        header("Location: " . url('resource-management/fixed-assets/'));
        exit;
    } catch (PDOException $e) {
        $error = "Error creating asset: " . $e->getMessage();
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
                <i class="fas fa-plus-circle me-2"></i>Add New Asset
            </h2>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= url('admin/dashboard.php') ?>">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= url('resource-management/') ?>">Resource Management</a></li>
                <li class="breadcrumb-item"><a href="<?= url('resource-management/fixed-assets/') ?>">Fixed Assets</a></li>
                <li class="breadcrumb-item active">Add New</li>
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
                        <div class="col-md-6">
                            <label class="form-label required">Asset Name</label>
                            <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
                            <div class="invalid-feedback">Please enter asset name</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Select Product (Optional)</label>
                            <select name="product_id" id="product_id" class="form-select">
                                <option value="">-- No Product / Custom --</option>
                                <?php foreach ($products as $p): ?>
                                <option value="<?= $p['id'] ?>" 
                                    data-medical="<?= $p['is_medical'] ?>" 
                                    data-it="<?= $p['is_it'] ?>"
                                    <?= ($_POST['product_id'] ?? '') == $p['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($p['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="form-text text-muted">Link to a product from catalog or leave empty for custom item</small>
                        </div>
                        
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="2"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                        </div>
                        
                        <div class="col-md-4">
                            <label class="form-label">Serial Number</label>
                            <input type="text" name="serial_number" class="form-control" value="<?= htmlspecialchars($_POST['serial_number'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Brand</label>
                            <input type="text" name="brand" class="form-control" value="<?= htmlspecialchars($_POST['brand'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Model</label>
                            <input type="text" name="model" class="form-control" value="<?= htmlspecialchars($_POST['model'] ?? '') ?>">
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
                            <input type="date" name="purchase_date" class="form-control" value="<?= htmlspecialchars($_POST['purchase_date'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Purchase Price (NPR)</label>
                            <input type="number" name="purchase_price" class="form-control" step="0.01" min="0" value="<?= htmlspecialchars($_POST['purchase_price'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Vendor</label>
                            <input type="text" name="vendor" class="form-control" value="<?= htmlspecialchars($_POST['vendor'] ?? '') ?>">
                        </div>
                        
                        <div class="col-md-4">
                            <label class="form-label">Warranty Months</label>
                            <input type="number" name="warranty_months" class="form-control" min="0" value="<?= htmlspecialchars($_POST['warranty_months'] ?? '') ?>" id="warranty_months">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Warranty Expiry</label>
                            <input type="date" name="warranty_expiry" class="form-control" value="<?= htmlspecialchars($_POST['warranty_expiry'] ?? '') ?>" id="warranty_expiry">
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
                                <option value="<?= $d['id'] ?>" <?= ($_POST['department_id'] ?? '') == $d['id'] ? 'selected' : '' ?>><?= htmlspecialchars($d['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Floor</label>
                            <select name="floor_id" class="form-select">
                                <option value="">-- Select Floor --</option>
                                <?php foreach ($floors as $f): ?>
                                <option value="<?= $f['id'] ?>" <?= ($_POST['floor_id'] ?? '') == $f['id'] ? 'selected' : '' ?>><?= htmlspecialchars($f['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Room / Specific Location</label>
                            <input type="text" name="room_location" class="form-control" value="<?= htmlspecialchars($_POST['room_location'] ?? '') ?>" placeholder="e.g., Room 101, Lab A">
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
                    <textarea name="notes" class="form-control" rows="3" placeholder="Additional notes or remarks..."><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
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
                        <input type="checkbox" name="is_medical" id="is_medical" class="form-check-input" value="1" <?= !empty($_POST['is_medical']) ? 'checked' : '' ?>>
                        <label for="is_medical" class="form-check-label">
                            <i class="fas fa-heartbeat text-danger me-1"></i> Medical Equipment
                        </label>
                        <div class="form-text">Equipment used for medical diagnosis, treatment, or patient care</div>
                    </div>
                    <div class="form-check mb-2">
                        <input type="checkbox" name="is_it" id="is_it" class="form-check-input" value="1" <?= !empty($_POST['is_it']) ? 'checked' : '' ?>>
                        <label for="is_it" class="form-check-label">
                            <i class="fas fa-laptop text-info me-1"></i> IT Equipment
                        </label>
                        <div class="form-text">Computers, printers, network equipment, etc.</div>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" name="is_fixed_asset" id="is_fixed_asset" class="form-check-input" value="1" checked>
                        <label for="is_fixed_asset" class="form-check-label">
                            <i class="fas fa-building text-secondary me-1"></i> Fixed Asset
                        </label>
                        <div class="form-text">Track as fixed asset in accounting</div>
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
                            <option value="<?= $s ?>" <?= ($_POST['status'] ?? 'in_stock') === $s ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $s)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="form-label required">Condition</label>
                        <select name="condition_status" class="form-select" required>
                            <?php foreach ($conditions as $c): ?>
                            <option value="<?= $c ?>" <?= ($_POST['condition_status'] ?? 'good') === $c ? 'selected' : '' ?>><?= ucfirst($c) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- Actions -->
            <div class="card">
                <div class="card-body">
                    <button type="submit" class="btn btn-primary w-100 mb-2">
                        <i class="fas fa-save me-1"></i>Save Asset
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
// Auto-set type flags when product is selected
document.getElementById('product_id').addEventListener('change', function() {
    const opt = this.options[this.selectedIndex];
    if (opt.value) {
        document.getElementById('is_medical').checked = opt.dataset.medical === '1';
        document.getElementById('is_it').checked = opt.dataset.it === '1';
    }
});

// Auto-calculate warranty expiry from purchase date and months
document.getElementById('warranty_months').addEventListener('change', calculateWarrantyExpiry);
document.querySelector('input[name="purchase_date"]').addEventListener('change', calculateWarrantyExpiry);

function calculateWarrantyExpiry() {
    const purchaseDate = document.querySelector('input[name="purchase_date"]').value;
    const warrantyMonths = document.getElementById('warranty_months').value;
    
    if (purchaseDate && warrantyMonths) {
        const date = new Date(purchaseDate);
        date.setMonth(date.getMonth() + parseInt(warrantyMonths));
        document.getElementById('warranty_expiry').value = date.toISOString().split('T')[0];
    }
}

// Form validation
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


