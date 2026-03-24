<?php
/**
 * Add New Asset - Simplified Form
 * Uses unified products & product_items tables
 */
include '../includes/initial.php';

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = getDatabaseConnection();
        
        // Basic Information
        $product_id = $_POST['product_id'] ?? null;

        // Asset Details
        $brand_id = $_POST['brand_id'] ?? null;
        $model = trim($_POST['model'] ?? '');
        $serial_number = trim($_POST['serial_number'] ?? '');

        // Location
        $department_id = $_POST['department_id'] ?? null;
        $room_no = trim($_POST['room_no'] ?? '');
        $location_details = trim($_POST['location_details'] ?? '');
        $assigned_to = $_POST['assigned_to'] ?? null;

        // Status - simplified (working status is auto-managed)
        $status = $_POST['status'] ?? 'deployed';
        $condition_status = $_POST['condition_status'] ?? 'good';
        
        // Type flags - auto-filled from product
        $is_medical = isset($_POST['is_medical']) ? (int)$_POST['is_medical'] : 0;
        $is_it = isset($_POST['is_it']) ? (int)$_POST['is_it'] : 0;
        $is_fixed_asset = 1; // Default to fixed asset
        $is_critical = isset($_POST['is_critical']) ? 1 : 0;
        
        // IT-specific fields
        $ip_address = trim($_POST['ip_address'] ?? '');
        $mac_address = trim($_POST['mac_address'] ?? '');
        $hostname = trim($_POST['hostname'] ?? '');

        // Medical-specific fields
        $calibration_due_date = $_POST['calibration_due_date'] ?? null;
        $last_calibration_date = $_POST['last_calibration_date'] ?? null;

        // Notes
        $notes = trim($_POST['notes'] ?? '');

        // Validate required fields
        if (empty($product_id)) {
            throw new Exception('Please select a product');
        }
        if (empty($department_id)) {
            throw new Exception('Department is required');
        }

        // Get brand name from brand_id
        $brand_name = '';
        if ($brand_id) {
            $brand_stmt = $pdo->prepare("SELECT name FROM product_brands WHERE id = ?");
            $brand_stmt->execute([$brand_id]);
            $brand_row = $brand_stmt->fetch();
            $brand_name = $brand_row['name'] ?? '';
        }

        // Get asset prefix from system settings
        $prefix_stmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'asset_prefix'");
        $prefix_row = $prefix_stmt->fetch();
        $prefix = $prefix_row['setting_value'] ?? 'AST-';
        
        // Generate item code using MAX of existing codes with same prefix
        $code_stmt = $pdo->prepare("SELECT MAX(CAST(SUBSTRING(item_code, LENGTH(?) + 1) AS UNSIGNED)) as max_num FROM product_items WHERE item_code LIKE ?");
        $code_stmt->execute([$prefix, $prefix . '%']);
        $max_num = $code_stmt->fetch()['max_num'] ?? 0;
        $item_code = $prefix . str_pad($max_num + 1, 6, '0', STR_PAD_LEFT);

        // Working status defaults to 'working' on creation
        $working_status = 'working';

        // Insert new asset
        $stmt = $pdo->prepare("INSERT INTO product_items (
            item_code, product_id, brand, model, serial_number,
            status, condition_status, working_status, department_id,
            room_no, location_details, assigned_to, assigned_date,
            is_medical, is_it, is_fixed_asset, is_critical,
            ip_address, mac_address, hostname,
            calibration_due_date, last_calibration_date,
            notes, created_by, created_at
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW()
        )");

        $result = $stmt->execute([
            $item_code, 
            $product_id, 
            $brand_name ?: null, 
            $model ?: null, 
            $serial_number ?: null,
            $status, 
            $condition_status, 
            $working_status,
            $department_id, 
            $room_no ?: null, 
            $location_details ?: null, 
            $assigned_to ?: null,
            $assigned_to ? date('Y-m-d') : null,
            $is_medical, 
            $is_it, 
            $is_fixed_asset, 
            $is_critical,
            $ip_address ?: null, 
            $mac_address ?: null, 
            $hostname ?: null,
            $calibration_due_date ?: null, 
            $last_calibration_date ?: null,
            $notes ?: null, 
            $_SESSION['user_id'] ?? null
        ]);

        if ($result) {
            $_SESSION['success_message'] = "Asset created successfully! Code: $item_code";
            header('Location: index.php');
            exit;
        } else {
            throw new Exception('Failed to create asset');
        }

    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

// Load form data
try {
    $pdo = getDatabaseConnection();
    
    // Get products (select2 searchable)
    $products_stmt = $pdo->prepare("
        SELECT p.id, p.name, p.product_code, p.brand, p.model, p.brand_id,
               p.is_medical, p.is_it, p.is_fixed_asset,
               pc.name as category_name
        FROM products p
        LEFT JOIN product_categories pc ON p.category_id = pc.id
        WHERE p.deleted_at IS NULL AND p.is_active = 1 
        ORDER BY p.name
    ");
    $products_stmt->execute();
    $products = $products_stmt->fetchAll();
    
    // Get departments (select2 searchable)
    $departments_stmt = $pdo->prepare("SELECT id, name, short_name FROM departments WHERE deleted_at IS NULL ORDER BY name");
    $departments_stmt->execute();
    $departments = $departments_stmt->fetchAll();
    
    // Get brands (select2 searchable)
    $brands_stmt = $pdo->prepare("SELECT id, name FROM product_brands WHERE deleted_at IS NULL ORDER BY name");
    $brands_stmt->execute();
    $brands = $brands_stmt->fetchAll();
    
    // Get users for assignment
    $users_stmt = $pdo->prepare("SELECT id, full_name FROM users WHERE is_active = 1 ORDER BY full_name");
    $users_stmt->execute();
    $users = $users_stmt->fetchAll();
    
} catch (Exception $e) {
    $error_message = "Error loading form data: " . $e->getMessage();
    $products = [];
    $departments = [];
    $brands = [];
    $users = [];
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
    .type-badge {
        display: inline-block;
        padding: 0.25rem 0.5rem;
        border-radius: 4px;
        font-size: 0.75rem;
        font-weight: 600;
    }
    .type-badge.medical { background: #dc3545; color: white; }
    .type-badge.it { background: #17a2b8; color: white; }
    .type-badge.general { background: #6c757d; color: white; }
</style>

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-plus me-2 text-primary"></i>Add New Asset
        </h3>
        <h6 class="op-7 mb-2">Create a new asset record</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="index.php" class="btn btn-secondary btn-round">
            <i class="fas fa-arrow-left me-2"></i>Back to Assets
        </a>
    </div>
</div>

<!-- Error Message -->
<?php if ($error_message): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <strong><i class="fas fa-exclamation-circle me-2"></i>Error!</strong> <?php echo htmlspecialchars($error_message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Asset Form -->
<form method="POST" id="assetForm">
    <div class="row">
        <div class="col-md-8">
            <!-- Product Selection -->
            <div class="form-section">
                <h5 class="mb-3"><i class="fas fa-box me-2"></i>Product Selection</h5>
                <div class="row">
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Product <span class="text-danger">*</span></label>
                        <select class="form-select select2" name="product_id" id="product_id" required>
                            <option value="">Search and select product...</option>
                            <?php foreach ($products as $product): ?>
                            <option value="<?= $product['id'] ?>" 
                                    data-brand="<?= htmlspecialchars($product['brand'] ?? '') ?>"
                                    data-brand-id="<?= $product['brand_id'] ?? '' ?>"
                                    data-model="<?= htmlspecialchars($product['model'] ?? '') ?>"
                                    data-medical="<?= $product['is_medical'] ?>"
                                    data-it="<?= $product['is_it'] ?>"
                                    data-category="<?= htmlspecialchars($product['category_name'] ?? '') ?>">
                                <?= htmlspecialchars($product['name']) ?> 
                                <?php if ($product['product_code']): ?>(<?= $product['product_code'] ?>)<?php endif; ?>
                                <?php if ($product['category_name']): ?> - <?= $product['category_name'] ?><?php endif; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Select from registered products. Product type determines asset category (Medical/IT/General).</small>
                    </div>
                    
                    <!-- Product Info Display -->
                    <div class="col-md-12" id="product_info" style="display: none;">
                        <div class="alert alert-info mb-0">
                            <div class="d-flex align-items-center">
                                <span id="product_type_badge" class="type-badge me-2"></span>
                                <strong id="product_display_name"></strong>
                                <span class="ms-2 text-muted" id="product_category"></span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Hidden type fields (auto-set from product) -->
                <input type="hidden" name="is_medical" id="is_medical" value="0">
                <input type="hidden" name="is_it" id="is_it" value="0">
            </div>
            
            <!-- Location & Assignment -->
            <div class="form-section">
                <h5 class="mb-3"><i class="fas fa-map-marker-alt me-2"></i>Location & Assignment</h5>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Department <span class="text-danger">*</span></label>
                        <select class="form-select select2" name="department_id" id="department_id" required>
                            <option value="">Search department...</option>
                            <?php foreach ($departments as $dept): ?>
                            <option value="<?= $dept['id'] ?>">
                                <?= htmlspecialchars($dept['name']) ?>
                                <?php if ($dept['short_name']): ?>(<?= $dept['short_name'] ?>)<?php endif; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Room No.</label>
                        <input type="text" class="form-control" name="room_no" placeholder="e.g., 101">
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Assigned To</label>
                        <select class="form-select select2" name="assigned_to">
                            <option value="">Not Assigned</option>
                            <?php foreach ($users as $user): ?>
                            <option value="<?= $user['id'] ?>"><?= htmlspecialchars($user['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Location Details</label>
                        <input type="text" class="form-control" name="location_details" placeholder="e.g., Near window, Left side of reception desk">
                    </div>
                </div>
            </div>
            
            <!-- Asset Details -->
            <div class="form-section">
                <h5 class="mb-3"><i class="fas fa-cog me-2"></i>Asset Details</h5>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Brand</label>
                        <select class="form-select select2" name="brand_id" id="brand_id">
                            <option value="">Select brand...</option>
                            <?php foreach ($brands as $brand): ?>
                            <option value="<?= $brand['id'] ?>"><?= htmlspecialchars($brand['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Model</label>
                        <input type="text" class="form-control" name="model" id="model" placeholder="Model number">
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Serial Number</label>
                        <input type="text" class="form-control" name="serial_number" placeholder="Serial number">
                    </div>
                </div>
            </div>
            
            <!-- Status -->
            <div class="form-section">
                <h5 class="mb-3"><i class="fas fa-check-circle me-2"></i>Initial Status</h5>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status">
                            <option value="working" selected>Working</option>
                            <option value="idle">Idle / Available</option>
                            <option value="out_of_service">Out of Service</option>
                            <option value="disposed">Disposed</option>
                        </select>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Condition</label>
                        <select class="form-select" name="condition_status">
                            <option value="excellent">Excellent (New/Like New)</option>
                            <option value="good" selected>Good (Normal Wear)</option>
                            <option value="fair">Fair (Some Issues)</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- IT Fields (Hidden by default) -->
            <div class="form-section it" id="it_fields" style="display: none;">
                <h5 class="mb-3"><i class="fas fa-network-wired me-2 text-info"></i>IT Configuration</h5>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">IP Address</label>
                        <input type="text" class="form-control" name="ip_address" placeholder="192.168.1.x">
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label">MAC Address</label>
                        <input type="text" class="form-control" name="mac_address" placeholder="00:1A:2B:3C:4D:5E">
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Hostname</label>
                        <input type="text" class="form-control" name="hostname" placeholder="DESKTOP-001">
                    </div>
                </div>
            </div>
            
            <!-- Medical Fields (Hidden by default) -->
            <div class="form-section medical" id="medical_fields" style="display: none;">
                <h5 class="mb-3"><i class="fas fa-heartbeat me-2 text-danger"></i>Medical Equipment</h5>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Last Calibration Date</label>
                        <input type="date" class="form-control" name="last_calibration_date">
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Calibration Due Date</label>
                        <input type="date" class="form-control" name="calibration_due_date">
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <div class="form-check mt-4">
                            <input type="checkbox" class="form-check-input" name="is_critical" id="is_critical" value="1">
                            <label class="form-check-label" for="is_critical">
                                <i class="fas fa-exclamation-triangle text-warning me-1"></i>Critical Equipment
                            </label>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Notes -->
            <div class="form-section">
                <h5 class="mb-3"><i class="fas fa-sticky-note me-2"></i>Notes</h5>
                <div class="row">
                    <div class="col-md-12 mb-3">
                        <textarea class="form-control" name="notes" rows="3" placeholder="Additional notes about this asset..."></textarea>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <!-- Submit Card -->
            <div class="card card-round">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="fas fa-save me-2"></i>Save Asset</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-3">
                        Asset code will be generated automatically based on the product type (MED-, IT-, AST-).
                    </p>
                    <button type="submit" class="btn btn-primary btn-lg w-100 mb-2">
                        <i class="fas fa-check me-2"></i>Create Asset
                    </button>
                    <a href="index.php" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-times me-2"></i>Cancel
                    </a>
                </div>
            </div>
            
            <!-- Help Card -->
            <div class="card card-round mt-3">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="fas fa-info-circle me-2"></i>How it works</h5>
                </div>
                <div class="card-body">
                    <ul class="small mb-0">
                        <li class="mb-2"><strong>Product:</strong> Determines asset type (Medical/IT/General) automatically.</li>
                        <li class="mb-2"><strong>Department:</strong> Where the asset will be located.</li>
                        <li class="mb-2"><strong>Status:</strong> Deployed = In use, In Stock = Available.</li>
                        <li class="mb-2"><strong>Working Status:</strong> Auto-set to "Working". Changes to "Under Maintenance" when breakdown is reported.</li>
                        <li><strong>Condition:</strong> Physical state of the asset.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
$(document).ready(function() {
    // Initialize Select2 for all select2 fields
    $('.select2').select2({
        theme: 'bootstrap-5',
        width: '100%',
        allowClear: true,
        placeholder: function() {
            return $(this).data('placeholder') || 'Select...';
        }
    });
    
    const itFields = document.getElementById('it_fields');
    const medicalFields = document.getElementById('medical_fields');
    const productInfo = document.getElementById('product_info');
    const isMedicalInput = document.getElementById('is_medical');
    const isItInput = document.getElementById('is_it');
    
    // Product selection change
    $('#product_id').on('change', function() {
        const option = this.options[this.selectedIndex];
        
        if (option.value) {
            const isMedical = option.dataset.medical === '1';
            const isIt = option.dataset.it === '1';
            const brandId = option.dataset.brandId;
            const model = option.dataset.model;
            const category = option.dataset.category;
            
            // Set hidden type fields
            isMedicalInput.value = isMedical ? '1' : '0';
            isItInput.value = isIt ? '1' : '0';
            
            // Show/hide type-specific fields
            itFields.style.display = isIt ? 'block' : 'none';
            medicalFields.style.display = isMedical ? 'block' : 'none';
            
            // Auto-fill brand and model
            if (brandId) {
                $('#brand_id').val(brandId).trigger('change');
            }
            if (model) {
                document.getElementById('model').value = model;
            }
            
            // Show product info
            productInfo.style.display = 'block';
            document.getElementById('product_display_name').textContent = option.text.split(' - ')[0];
            document.getElementById('product_category').textContent = category ? '(' + category + ')' : '';
            
            // Set type badge
            const badge = document.getElementById('product_type_badge');
            if (isMedical) {
                badge.className = 'type-badge medical';
                badge.textContent = 'Medical';
            } else if (isIt) {
                badge.className = 'type-badge it';
                badge.textContent = 'IT';
            } else {
                badge.className = 'type-badge general';
                badge.textContent = 'General';
            }
        } else {
            // Reset when no product selected
            isMedicalInput.value = '0';
            isItInput.value = '0';
            itFields.style.display = 'none';
            medicalFields.style.display = 'none';
            productInfo.style.display = 'none';
        }
    });
});
</script>
