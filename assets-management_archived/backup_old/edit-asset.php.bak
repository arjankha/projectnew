<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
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
            $name = $_POST['name'] ?? '';
            $category_id = $_POST['category_id'] ?? null;
            $type_id = $_POST['type_id'] ?? null;
            $brand = $_POST['brand'] ?? '';
            $model = $_POST['model'] ?? '';
            $serial_number = $_POST['serial_number'] ?? '';
            $status = $_POST['status'] ?? '';
            $condition_status = $_POST['condition_status'] ?? '';
            $department_id = $_POST['department_id'] ?? null;
            $room_no = $_POST['room_no'] ?? '';
            $location = $_POST['location'] ?? '';
            $assigned_to = $_POST['assigned_to'] ?? null;
            $description = $_POST['description'] ?? '';
            $notes = $_POST['notes'] ?? '';
            $is_it_assets = isset($_POST['is_it_assets']) ? 1 : 0;
            $purchase_date = $_POST['purchase_date'] ?? null;
            
            // Update asset
$update_stmt = $pdo->prepare("
UPDATE assets 
SET name = ?, category_id = ?, type_id = ?, brand = ?, model = ?, 
    serial_number = ?, status = ?, condition_status = ?, 
    department_id = ?, room_no = ?, location = ?, assigned_to = ?, 
    description = ?, notes = ?, purchase_date = ?, is_it_assets = ?, updated_at = NOW()
WHERE id = ?
");
            
            $result = $update_stmt->execute([
                $name, 
                empty($category_id) ? null : $category_id, 
                empty($type_id) ? null : $type_id, 
                $brand, 
                $model, 
                $serial_number,
                $status, 
                $condition_status, 
                empty($department_id) ? null : $department_id, 
                $room_no, 
                $location,
                empty($assigned_to) ? null : $assigned_to, 
                $description, 
                $notes, 
                empty($purchase_date) ? null : $purchase_date,
                $is_it_assets,
                $asset_id
            ]);
            
            if ($result) {
                echo "<script>alert('Asset updated successfully!'); window.location.href='view-asset.php?id=" . $asset_id . "';</script>";
                exit;
            } else {
                $error_message = 'Failed to update asset';
            }
        } catch (Exception $e) {
            $error_message = 'Error updating asset: ' . $e->getMessage();
        }
    }
    
    // Get asset details
$asset_stmt = $pdo->prepare("
SELECT a.* FROM assets a WHERE a.id = ?
");
$asset_stmt->execute([$asset_id]);
$asset = $asset_stmt->fetch();
    
// Get categories
$categories_stmt = $pdo->prepare("SELECT id, name FROM asset_categories WHERE is_active = 1 ORDER BY name");
$categories_stmt->execute();
$categories = $categories_stmt->fetchAll();

// Get asset types for selected category only
$asset_types = [];
if ($asset['category_id']) {
    $types_stmt = $pdo->prepare("SELECT id, name FROM asset_types WHERE category_id = ? AND is_active = 1 ORDER BY name");
    $types_stmt->execute([$asset['category_id']]);
    $asset_types = $types_stmt->fetchAll();
}

// Get companies for brand dropdown
$companies_stmt = $pdo->prepare("SELECT id, name FROM companies WHERE status = 'active' ORDER BY name");
$companies_stmt->execute();
$companies = $companies_stmt->fetchAll();

// Get departments
$departments_stmt = $pdo->prepare("SELECT id, name FROM departments WHERE type = 'department' ORDER BY name");
$departments_stmt->execute();
$departments = $departments_stmt->fetchAll();

// Get rooms for selected department
$rooms = [];
if ($asset['department_id']) {
    $rooms_stmt = $pdo->prepare("SELECT id, name FROM departments WHERE type = 'room' AND parent_id = ? ORDER BY name");
    $rooms_stmt->execute([$asset['department_id']]);
    $rooms = $rooms_stmt->fetchAll();
}

// Get users for assignment
$users_stmt = $pdo->prepare("SELECT id, full_name FROM users WHERE is_active = 1 ORDER BY full_name");
$users_stmt->execute();
$users = $users_stmt->fetchAll();
    
} catch (Exception $e) {
    echo "<script>alert('Error: " . addslashes($e->getMessage()) . "'); window.location.href='index.php';</script>";
    exit;
}

// Page-specific CSS
add_page_css('
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
');
?>

<style>
        .form-group {
            margin-bottom: 1rem;
        }
        .card {
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            border-radius: 10px;
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px 10px 0 0;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
        }
</style>

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
                        <div>
                            <h3 class="fw-bold mb-3">
                                <i class="fas fa-edit me-2 text-warning"></i>Edit Asset
                            </h3>
                            <h6 class="op-7 mb-2">Asset Tag: <?php echo htmlspecialchars($asset['asset_tag']); ?></h6>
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
                    <div class="card">
                        <div class="card-header">
                            <div class="card-title">
                                <i class="fas fa-edit me-2"></i>Edit Asset Information
                            </div>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="name" class="form-label">Asset Name *</label>
                                            <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($asset['name']); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="category_id" class="form-label">Category</label>
                                            <select class="form-control select2" id="category_id" name="category_id">
                                                <option value="">Select Category</option>
                                                <?php foreach ($categories as $category): ?>
                                                <option value="<?php echo $category['id']; ?>" <?php echo $asset['category_id'] == $category['id'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($category['name']); ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="type_id" class="form-label">Asset Type</label>
                                            <select class="form-control select2" id="type_id" name="type_id">
                                                <option value="">Select Type</option>
                                                <?php foreach ($asset_types as $type): ?>
                                                <option value="<?php echo $type['id']; ?>" <?php echo $asset['type_id'] == $type['id'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($type['name']); ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="brand" class="form-label">Brand</label>
                                            <select class="form-control select2" id="brand" name="brand">
                                                <option value="">Select Brand</option>
                                                <?php foreach ($companies as $company): ?>
                                                <option value="<?php echo htmlspecialchars($company['name']); ?>" <?php echo $asset['brand'] == $company['name'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($company['name']); ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="model" class="form-label">Model</label>
                                            <input type="text" class="form-control" id="model" name="model" value="<?php echo htmlspecialchars($asset['model']); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="serial_number" class="form-label">Serial Number</label>
                                            <input type="text" class="form-control" id="serial_number" name="serial_number" value="<?php echo htmlspecialchars($asset['serial_number']); ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="status" class="form-label">Status *</label>
                                            <select class="form-control select2" id="status" name="status" required>
                                                <option value="Active" <?php echo $asset['status'] == 'Active' ? 'selected' : ''; ?>>Active</option>
                                                <option value="Inactive" <?php echo $asset['status'] == 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                                                <option value="Under Maintenance" <?php echo $asset['status'] == 'Under Maintenance' ? 'selected' : ''; ?>>Under Maintenance</option>
                                                <option value="Retired" <?php echo $asset['status'] == 'Retired' ? 'selected' : ''; ?>>Retired</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="condition_status" class="form-label">Condition</label>
                                            <select class="form-control select2" id="condition_status" name="condition_status">
                                                <option value="">Select Condition</option>
                                                <option value="Excellent" <?php echo $asset['condition_status'] == 'Excellent' ? 'selected' : ''; ?>>Excellent</option>
                                                <option value="Good" <?php echo $asset['condition_status'] == 'Good' ? 'selected' : ''; ?>>Good</option>
                                                <option value="Fair" <?php echo $asset['condition_status'] == 'Fair' ? 'selected' : ''; ?>>Fair</option>
                                                <option value="Poor" <?php echo $asset['condition_status'] == 'Poor' ? 'selected' : ''; ?>>Poor</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="department_id" class="form-label">Department</label>
                                            <select class="form-control select2" id="department_id" name="department_id">
                                                <option value="">Select Department</option>
                                                <?php foreach ($departments as $dept): ?>
                                                <option value="<?php echo $dept['id']; ?>" <?php echo $asset['department_id'] == $dept['id'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($dept['name']); ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="room_no" class="form-label">Room</label>
                                            <select class="form-control select2" id="room_no" name="room_no">
                                                <option value="">Select Room</option>
                                                <?php foreach ($rooms as $room): ?>
                                                <option value="<?php echo htmlspecialchars($room['name']); ?>" <?php echo $asset['room_no'] == $room['name'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($room['name']); ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="location" class="form-label">Location</label>
                                            <input type="text" class="form-control" id="location" name="location" value="<?php echo htmlspecialchars($asset['location']); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="assigned_to" class="form-label">Assigned To</label>
                                            <select class="form-control select2" id="assigned_to" name="assigned_to">
                                                <option value="">Not Assigned</option>
                                                <?php foreach ($users as $user): ?>
                                                <option value="<?php echo $user['id']; ?>" <?php echo $asset['assigned_to'] == $user['id'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($user['full_name']); ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="purchase_date" class="form-label">Purchase Date</label>
                                            <input type="date" class="form-control" id="purchase_date" name="purchase_date" value="<?php echo $asset['purchase_date']; ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="description" class="form-label">Description</label>
                                    <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($asset['description']); ?></textarea>
                                </div>

                                <div class="form-group">
                                    <label for="notes" class="form-label">Notes</label>
                                    <textarea class="form-control" id="notes" name="notes" rows="3"><?php echo htmlspecialchars($asset['notes']); ?></textarea>
                                </div>
                                <div class="form-group">
    <div class="form-check">
        <input class="form-check-input" type="checkbox" name="is_it_assets" id="is_it_assets" value="1"
            <?php echo $asset['is_it_assets'] ? 'checked' : ''; ?>>
        <label class="form-check-label" for="is_it_assets">
            Is IT Asset?
        </label>
    </div>
</div>


                                <div class="form-group mt-4">
                                    <button type="submit" class="btn btn-primary me-2">
                                        <i class="fas fa-save me-2"></i>Update Asset
                                    </button>
                                    <a href="view-asset.php?id=<?php echo $asset['id']; ?>" class="btn btn-secondary">
                                        <i class="fas fa-times me-2"></i>Cancel
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>

<!-- Select2 JS -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    
    <script>
        $(document).ready(function() {
            // Initialize Select2 for all dropdown fields
            $('.select2').select2({
                theme: 'bootstrap-5',
                allowClear: true
            });

            // Category change event - Load asset types using ajax/get-types.php
            $('#category_id').on('change', function() {
                var categoryId = $(this).val();
                var typeSelect = $('#type_id');
                
                typeSelect.empty().append('<option value="">Loading...</option>').prop('disabled', true);
                
                if (categoryId) {
                    $.ajax({
                        url: 'ajax/get-types.php',
                        type: 'GET',
                        data: { category_id: categoryId },
                        dataType: 'json',
                        success: function(response) {
                            typeSelect.empty().append('<option value="">Select Type</option>');
                            
                            if (response.success && response.data && response.data.length > 0) {
                                $.each(response.data, function(index, type) {
                                    typeSelect.append('<option value="' + type.id + '">' + type.name + '</option>');
                                });
                            }
                            
                            typeSelect.prop('disabled', false);
                            typeSelect.select2({
                                theme: 'bootstrap-5',
                                allowClear: true
                            });
                        },
                        error: function() {
                            typeSelect.empty().append('<option value="">Error loading types</option>');
                            typeSelect.prop('disabled', false);
                            typeSelect.select2({
                                theme: 'bootstrap-5',
                                allowClear: true
                            });
                        }
                    });
                } else {
                    typeSelect.empty().append('<option value="">Select Type</option>');
                    typeSelect.prop('disabled', false).select2({
                        theme: 'bootstrap-5',
                        allowClear: true
                    });
                }
            });

            // Department change event - Load rooms using ajax/get-rooms.php
            $('#department_id').on('change', function() {
                var departmentId = $(this).val();
                var roomSelect = $('#room_no');
                
                roomSelect.empty().append('<option value="">Loading...</option>').prop('disabled', true);
                
                if (departmentId) {
                    $.ajax({
                        url: 'ajax/get-rooms.php',
                        type: 'GET',
                        data: { department_id: departmentId },
                        dataType: 'json',
                        success: function(response) {
                            roomSelect.empty().append('<option value="">Select Room</option>');
                            
                            if (response.success && response.data && response.data.length > 0) {
                                $.each(response.data, function(index, room) {
                                    roomSelect.append('<option value="' + room.name + '">' + room.name + '</option>');
                                });
                            }
                            
                            roomSelect.prop('disabled', false);
                            roomSelect.select2({
                                theme: 'bootstrap-5',
                                allowClear: true
                            });
                        },
                        error: function() {
                            roomSelect.empty().append('<option value="">Error loading rooms</option>');
                            roomSelect.prop('disabled', false);
                            roomSelect.select2({
                                theme: 'bootstrap-5',
                                allowClear: true
                            });
                        }
                    });
                } else {
                    roomSelect.empty().append('<option value="">Select Room</option>');
                    roomSelect.prop('disabled', false).select2({
                        theme: 'bootstrap-5',
                        allowClear: true
                    });
                }
            });
        });
    </script>