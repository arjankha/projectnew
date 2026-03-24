<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Basic Information
        $asset_tag = trim($_POST['asset_tag'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $category_id = $_POST['category_id'] ?? null;
        $type_id = $_POST['type_id'] ?? null;
        $description = trim($_POST['description'] ?? '');

        // Asset Details
        $brand_id = $_POST['brand_id'] ?? '';
        $model = trim($_POST['model'] ?? '');
        $serial_number = trim($_POST['serial_number'] ?? '');

        // Financial Information
        $purchase_price = $_POST['purchase_price'] ?? null;
        $purchase_date = $_POST['purchase_date'] ?? null;
        $warranty_expiry = $_POST['warranty_expiry'] ?? null;
        $supplier_id = $_POST['supplier_id'] ?? '';
        $invoice_number = trim($_POST['invoice_number'] ?? '');

        // Location and Assignment
        $department_id = $_POST['department_id'] ?? null;
        $room_id = $_POST['room_id'] ?? '';
        $location = trim($_POST['location'] ?? '');
        $assigned_to = $_POST['assigned_to'] ?? null;

        // Status and Condition
        $status = $_POST['status'] ?? 'Active';
        $condition_status = $_POST['condition_status'] ?? 'Good';

        // Additional Information
        $notes = trim($_POST['notes'] ?? '');
        $is_it_assets = isset($_POST['is_it_assets']) ? 1 : 0;
        $is_switch = isset($_POST['is_switch']) ? 1 : 0;
        
        // If is_switch is checked, automatically make it an IT asset
        if ($is_switch) {
            $is_it_assets = 1;
        }

        // Validate required fields
        if (empty($asset_tag)) {
            throw new Exception('Asset tag is required');
        }
        if (empty($name)) {
            throw new Exception('Asset name is required');
        }
        if (empty($category_id)) {
            throw new Exception('Category is required');
        }
        if (empty($department_id)) {
            throw new Exception('Department is required');
        }

        $pdo = getDatabaseConnection();

        // Check if asset tag already exists
        $check_stmt = $pdo->prepare("SELECT id FROM assets WHERE asset_tag = ? AND deleted_at IS NULL");
        $check_stmt->execute([$asset_tag]);
        if ($check_stmt->fetch()) {
            throw new Exception('Asset tag already exists. Please use a unique tag.');
        }

        // Get room number from selected room
        $room_no = '';
        if ($room_id) {
            $room_stmt = $pdo->prepare("SELECT name FROM departments WHERE id = ?");
            $room_stmt->execute([$room_id]);
            $room_data = $room_stmt->fetch();
            $room_no = $room_data['name'] ?? '';
        }

        // Get brand and supplier names from companies table
        $brand_name = '';
        $supplier_name = '';

        if ($brand_id) {
            $brand_stmt = $pdo->prepare("SELECT name FROM companies WHERE id = ?");
            $brand_stmt->execute([$brand_id]);
            $brand_data = $brand_stmt->fetch();
            $brand_name = $brand_data['name'] ?? '';
        }

        if ($supplier_id) {
            $supplier_stmt = $pdo->prepare("SELECT name FROM companies WHERE id = ?");
            $supplier_stmt->execute([$supplier_id]);
            $supplier_data = $supplier_stmt->fetch();
            $supplier_name = $supplier_data['name'] ?? '';
        }

        // Insert new asset
        $stmt = $pdo->prepare("INSERT INTO assets (
            asset_tag, name, description, category_id, type_id, brand, model, serial_number,
            purchase_date, purchase_price, warranty_expiry, supplier, invoice_number,
            status, condition_status, department_id, assigned_to, location, room_no,
            notes, is_it_assets, is_switch, created_by
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
        )");

        $result = $stmt->execute([
            $asset_tag, $name, $description, $category_id, $type_id, $brand_name, $model, $serial_number,
            $purchase_date, $purchase_price, $warranty_expiry, $supplier_name, $invoice_number,
            $status, $condition_status, $department_id, $assigned_to, $location, $room_no,
            $notes, $is_it_assets, $is_switch, $_SESSION['user_id'] ?? null
        ]);

        if ($result) {
            $asset_id = $pdo->lastInsertId();
            
            // If this is a switch or IT asset, create network_assets entry
            if ($is_switch || $is_it_assets) {
                try {
                    $network_stmt = $pdo->prepare("
                        INSERT INTO network_assets (
                            asset_id, 
                            is_core_switch, 
                            ping_enabled, 
                            last_ping_status, 
                            created_at
                        ) VALUES (?, ?, 1, 'Unknown', NOW())
                    ");
                    $network_stmt->execute([$asset_id, $is_switch ? 1 : 0]);
                } catch (Exception $e) {
                    // Log error but don't fail the asset creation
                    error_log("Failed to create network_assets entry: " . $e->getMessage());
                }
            }
            
            $_SESSION['success_message'] = 'Asset created successfully!' . 
                ($is_switch ? ' Network configuration can be set up in IT Dashboard.' : '');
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
    
    // Get categories - asset_categories table
    $categories_stmt = $pdo->prepare("SELECT id, name, color FROM asset_categories WHERE is_active = 1 AND deleted_at IS NULL ORDER BY name");
    $categories_stmt->execute();
    $categories = $categories_stmt->fetchAll();
    
    // Get departments - departments table (only departments, not rooms)
    $departments_stmt = $pdo->prepare("SELECT id, name, short_name FROM departments WHERE deleted_at IS NULL AND (type != 'room' OR type IS NULL) ORDER BY name");
    $departments_stmt->execute();
    $departments = $departments_stmt->fetchAll();
    
    // Get users - users table
    $users_stmt = $pdo->prepare("SELECT id, full_name FROM users WHERE is_active = 1 ORDER BY full_name");
    $users_stmt->execute();
    $users = $users_stmt->fetchAll();
    
    // Get companies - companies table
    $companies_stmt = $pdo->prepare("SELECT id, name, type FROM companies WHERE deleted_at IS NULL ORDER BY name");
    $companies_stmt->execute();
    $companies = $companies_stmt->fetchAll();
    
    // Separate brands and suppliers
    $brands = [];
    $suppliers = [];
    foreach ($companies as $company) {
        if (stripos($company['type'], 'manufacturer') !== false || stripos($company['type'], 'brand') !== false) {
            $brands[] = $company;
        }
        if (stripos($company['type'], 'supplier') !== false || stripos($company['type'], 'vendor') !== false) {
            $suppliers[] = $company;
        }
    }
    
} catch (Exception $e) {
    $error_message = "Error loading form data: " . $e->getMessage();
    $categories = [];
    $departments = [];
    $users = [];
    $brands = [];
    $suppliers = [];
}

// Page-specific CSS
add_page_css('
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
');
?>

<style>
        .form-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border-left: 4px solid #007bff;
        }
        .select2-container--bootstrap-5 .select2-selection {
            min-height: 38px;
        }
        .form-control:focus, .form-select:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 0.25rem rgba(0, 123, 255, 0.25);
        }
        .auto-generate-btn {
            border: 1px solid #007bff;
            color: #007bff;
            background: transparent;
            border-radius: 0 0.375rem 0.375rem 0;
        }
        .auto-generate-btn:hover {
            background: #007bff;
            color: white;
        }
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
                        <!-- Basic Information -->
                        <div class="form-section">
                            <h5 class="mb-3"><i class="fas fa-info-circle me-2"></i>Basic Information</h5>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Category <span class="text-danger">*</span></label>
                                    <select class="form-select select2" name="category_id" id="category_id" required>
                                        <option value="">Select Category</option>
                                        <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>" 
                                                data-color="<?php echo htmlspecialchars($category['color']); ?>">
                                            <?php echo htmlspecialchars($category['name']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Asset Type</label>
                                    <select class="form-select select2" name="type_id" id="type_id">
                                        <option value="">Select Type</option>
                                        <!-- Types will be loaded dynamically -->
                                    </select>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Department <span class="text-danger">*</span></label>
                                    <select class="form-select select2" name="department_id" id="department_id" required>
                                        <option value="">Select Department</option>
                                        <?php foreach ($departments as $department): ?>
                                        <option value="<?php echo $department['id']; ?>" 
                                                data-short="<?php echo htmlspecialchars($department['short_name']); ?>">
                                            <?php echo htmlspecialchars($department['name']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Room</label>
                                    <select class="form-select select2" name="room_id" id="room_id">
                                        <option value="">Select Room</option>
                                        <!-- Rooms will be loaded dynamically -->
                                    </select>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Asset Tag <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" name="asset_tag" id="asset_tag" 
                                               value="" required readonly>
                                        <button type="button" class="btn auto-generate-btn" id="generateTagBtn" title="Generate new tag">
                                            <i class="fas fa-sync-alt"></i>
                                        </button>
                                    </div>
                                    <small class="form-text text-muted">Select category and department first to generate asset tag</small>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Asset Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="name" required 
                                           placeholder="Enter asset name">
                                </div>
                                
                                <div class="col-md-6 mb-3">
    <div class="form-check">
        <input class="form-check-input" type="checkbox" name="is_it_assets" id="is_it_assets" value="1">
        <label class="form-check-label" for="is_it_assets">Is IT Asset?</label>
    </div>
</div>

                                <div class="col-md-6 mb-3">
    <div class="form-check">
        <input class="form-check-input" type="checkbox" name="is_switch" id="is_switch" value="1">
        <label class="form-check-label" for="is_switch">Is Network Switch?</label>
    </div>
</div>

                                <div class="col-12 mb-3">
                                    <label class="form-label">Description</label>
                                    <textarea class="form-control" name="description" rows="3" 
                                              placeholder="Brief description of the asset"></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Asset Details -->
                        <div class="form-section">
                            <h5 class="mb-3"><i class="fas fa-cogs me-2"></i>Asset Details</h5>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Brand/Manufacturer</label>
                                    <select class="form-select select2" name="brand_id" id="brand_id">
                                        <option value="">Select Brand</option>
                                        <?php foreach ($brands as $brand): ?>
                                        <option value="<?php echo $brand['id']; ?>">
                                            <?php echo htmlspecialchars($brand['name']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Model</label>
                                    <input type="text" class="form-control" name="model" 
                                           placeholder="Model number/name">
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Serial Number</label>
                                    <input type="text" class="form-control" name="serial_number" 
                                           placeholder="Serial number">
                                </div>
                            </div>
                        </div>

                        <!-- Financial Information -->
                        <div class="form-section">
                            <h5 class="mb-3"><i class="fas fa-dollar-sign me-2"></i>Financial Information</h5>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Purchase Price</label>
                                    <div class="input-group">
                                        <span class="input-group-text">NPR</span>
                                        <input type="number" class="form-control" name="purchase_price" 
                                               step="0.01" placeholder="0.00">
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Purchase Date</label>
                                    <input type="date" class="form-control" name="purchase_date">
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Warranty Expiry</label>
                                    <input type="date" class="form-control" name="warranty_expiry">
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Supplier</label>
                                    <select class="form-select select2" name="supplier_id" id="supplier_id">
                                        <option value="">Select Supplier</option>
                                        <?php foreach ($suppliers as $supplier): ?>
                                        <option value="<?php echo $supplier['id']; ?>">
                                            <?php echo htmlspecialchars($supplier['name']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Invoice Number</label>
                                    <input type="text" class="form-control" name="invoice_number" 
                                           placeholder="Invoice reference">
                                </div>
                            </div>
                        </div>

                        <!-- Location and Assignment -->
                        <div class="form-section">
                            <h5 class="mb-3"><i class="fas fa-map-marker-alt me-2"></i>Location & Assignment</h5>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Specific Location</label>
                                    <input type="text" class="form-control" name="location" 
                                           placeholder="Specific location within room">
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Assigned To</label>
                                    <select class="form-select select2" name="assigned_to" id="assigned_to">
                                        <option value="">Select User</option>
                                        <?php foreach ($users as $user): ?>
                                        <option value="<?php echo $user['id']; ?>">
                                            <?php echo htmlspecialchars($user['full_name']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Status and Condition -->
                        <div class="form-section">
                            <h5 class="mb-3"><i class="fas fa-chart-line me-2"></i>Status & Condition</h5>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Status</label>
                                    <select class="form-select" name="status">
                                        <option value="Active">Active</option>
                                        <option value="Inactive">Inactive</option>
                                        <option value="Under Maintenance">Under Maintenance</option>
                                        <option value="Retired">Retired</option>
                                        <option value="Disposed">Disposed</option>
                                    </select>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Condition</label>
                                    <select class="form-select" name="condition_status">
                                        <option value="Excellent">Excellent</option>
                                        <option value="Good" selected>Good</option>
                                        <option value="Fair">Fair</option>
                                        <option value="Poor">Poor</option>
                                        <option value="Damaged">Damaged</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Additional Information -->
                        <div class="form-section">
                            <h5 class="mb-3"><i class="fas fa-sticky-note me-2"></i>Additional Information</h5>
                            <div class="row">
                                <div class="col-12 mb-3">
                                    <label class="form-label">Notes</label>
                                    <textarea class="form-control" name="notes" rows="4" 
                                              placeholder="Additional notes or comments about this asset"></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Form Actions -->
                        <div class="text-end">
                            <a href="index.php" class="btn btn-secondary me-2">
                                <i class="fas fa-times me-2"></i>Cancel
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Create Asset
                            </button>
                        </div>
                    </form>

<!-- Select2 JS -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(document).ready(function() {
            // Initialize Select2
            $('.select2').select2({
                theme: 'bootstrap-5',
                placeholder: function() {
                    return $(this).find('option:first').text();
                },
                allowClear: true
            });

            // Load asset types when category changes
            $('#category_id').on('change', function() {
                const categoryId = $(this).val();
                $('#type_id').empty().append('<option value="">Select Type</option>');
                
                if (categoryId) {
                    $.ajax({
                        url: 'ajax/get-types.php',
                        type: 'GET',
                        data: { category_id: categoryId },
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                $.each(response.data, function(index, type) {
                                    $('#type_id').append(
                                        $('<option></option>')
                                            .attr('value', type.id)
                                            .text(type.name)
                                    );
                                });
                                // Trigger Select2 to update
                                $('#type_id').trigger('change');
                            }
                        },
                        error: function() {
                            console.error('Error loading asset types');
                        }
                    });
                }
                
                // Generate asset tag when category changes
                generateAssetTag();
            });

            // Load rooms when department changes
            $('#department_id').on('change', function() {
                const departmentId = $(this).val();
                $('#room_id').empty().append('<option value="">Select Room</option>');
                
                if (departmentId) {
                    $.ajax({
                        url: 'ajax/get-rooms.php',
                        type: 'GET',
                        data: { department_id: departmentId },
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                $.each(response.data, function(index, room) {
                                    $('#room_id').append(
                                        $('<option></option>')
                                            .attr('value', room.id)
                                            .text(room.name)
                                    );
                                });
                                // Trigger Select2 to update
                                $('#room_id').trigger('change');
                            }
                        },
                        error: function() {
                            console.error('Error loading rooms');
                        }
                    });
                }
                
                // Generate asset tag when department changes
                generateAssetTag();
            });

            // Generate asset tag button click
            $('#generateTagBtn').on('click', function() {
                generateAssetTag();
            });

            // Function to generate asset tag
            function generateAssetTag() {
                const categoryId = $('#category_id').val();
                const departmentId = $('#department_id').val();
                
                if (categoryId && departmentId) {
                    $.ajax({
                        url: 'ajax/generate-asset-tag.php',
                        type: 'GET',
                        data: { 
                            category_id: categoryId,
                            department_id: departmentId
                        },
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                $('#asset_tag').val(response.asset_tag);
                            } else {
                                console.error('Error generating asset tag:', response.message);
                            }
                        },
                        error: function() {
                            console.error('Error generating asset tag');
                        }
                    });
                } else {
                    $('#asset_tag').val('');
                }
            }

            // Handle is_switch checkbox - auto-check is_it_assets
            $('#is_switch').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#is_it_assets').prop('checked', true);
                }
            });

            // Prevent unchecking is_it_assets if is_switch is checked
            $('#is_it_assets').on('change', function() {
                if (!$(this).is(':checked') && $('#is_switch').is(':checked')) {
                    $(this).prop('checked', true);
                    alert('IT Asset must be checked for Network Switches');
                }
            });

            // Form validation before submit
            $('#assetForm').on('submit', function(e) {
                const assetTag = $('#asset_tag').val().trim();
                const assetName = $('input[name="name"]').val().trim();
                const categoryId = $('#category_id').val();
                const departmentId = $('#department_id').val();
                
                if (!assetTag) {
                    e.preventDefault();
                    alert('Please generate an asset tag');
                    return false;
                }
                
                if (!assetName) {
                    e.preventDefault();
                    alert('Please enter asset name');
                    return false;
                }
                
                if (!categoryId) {
                    e.preventDefault();
                    alert('Please select a category');
                    return false;
                }
                
                if (!departmentId) {
                    e.preventDefault();
                    alert('Please select a department');
                    return false;
                }
            });
        });
    </script>