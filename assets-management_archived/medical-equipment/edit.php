<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../../includes/initial.php';

$equipment_id = $_GET['id'] ?? null;
if (!$equipment_id) {
    header('Location: index.php');
    exit;
}

$success_message = '';
$error_message = '';
$equipment = null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $pdo = getDatabaseConnection();
        
        // Update equipment (excluding ID fields and other immutable fields)
        $stmt = $pdo->prepare("
            UPDATE equipments 
            SET name = ?, short_name = ?, company = ?, supplier = ?, model = ?, sr_no = ?, 
                department = ?, Room_No = ?, order_date = ?, date_of_purchase = ?, 
                date_of_installation = ?, warranty_due_date = ?, service_engineer_no = ?, 
                is_critical = ?, notes = ?, working_status = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([
            $_POST['name'], $_POST['short_name'], $_POST['company'], $_POST['supplier'], $_POST['model'], 
            $_POST['sr_no'], $_POST['department'], $_POST['room_no'], 
            $_POST['order_date'] ?: null, $_POST['date_of_purchase'] ?: null,
            $_POST['date_of_installation'] ?: null, $_POST['warranty_due_date'] ?: null,
            $_POST['service_engineer_no'], isset($_POST['is_critical']) ? 1 : 0,
            $_POST['notes'], $_POST['working_status'], $equipment_id
        ]);
        
        $_SESSION['success_message'] = "Medical equipment updated successfully!";
        header('Location: index.php');
        exit;
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}

// Fetch equipment details, departments, rooms, manufacturers, and suppliers
$departments = [];
$rooms = [];
$manufacturers = [];
$suppliers = [];
try {
    $pdo = getDatabaseConnection();
    
    // Get equipment details
    $stmt = $pdo->prepare("
        SELECT e.*, d.name as department_name 
        FROM equipments e 
        LEFT JOIN departments d ON e.department = d.id 
        WHERE e.id = ? AND e.deleted_at IS NULL
    ");
    $stmt->execute([$equipment_id]);
    $equipment = $stmt->fetch();
    
    if (!$equipment) {
        header('Location: index.php');
        exit;
    }
    
    // Get departments
    $stmt = $pdo->query("
        SELECT id, name, short_name 
        FROM departments 
        WHERE deleted_at IS NULL AND type = 'department' 
        ORDER BY name
    ");
    $departments = $stmt->fetchAll();
    
    // Get rooms
    $stmt = $pdo->query("
        SELECT r.id, r.name, r.short_name, d.name as department_name 
        FROM departments r 
        LEFT JOIN departments d ON r.parent_id = d.id 
        WHERE r.deleted_at IS NULL AND r.type = 'room' 
        ORDER BY d.name, r.name
    ");
    $rooms = $stmt->fetchAll();
    
    // Get manufacturers from companies table
    $stmt = $pdo->query("
        SELECT id, name 
        FROM companies 
        WHERE deleted_at IS NULL AND type = 'manufacturer' AND status = 'active'
        ORDER BY name
    ");
    $manufacturers = $stmt->fetchAll();
    
    // Get suppliers from companies table
    $stmt = $pdo->query("
        SELECT id, name 
        FROM companies 
        WHERE deleted_at IS NULL AND type = 'supplier' AND status = 'active'
        ORDER BY name
    ");
    $suppliers = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error_message = "Could not fetch data: " . $e->getMessage();
}

// Page title for initial.php
$page_title = 'Edit Medical Equipment';

// Extra CSS for this page
$extra_css = '
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
';
?>

<style>
    .select2-container--default .select2-selection--single {
        height: 38px;
        border: 1px solid #ced4da;
        border-radius: 0.375rem;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 36px;
        padding-left: 12px;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px;
    }
    .readonly-field {
        background-color: #f8f9fa;
        cursor: not-allowed;
    }
    .readonly-info {
        background: #e3f2fd;
        border-left: 4px solid #2196f3;
        padding: 0.75rem;
        margin-bottom: 1rem;
        border-radius: 0 0.25rem 0.25rem 0;
    }
</style>

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-edit me-2 text-primary"></i>Edit Medical Equipment
        </h3>
        <h6 class="op-7 mb-2">Update equipment information: <?php echo htmlspecialchars($equipment['name'] ?? ''); ?></h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="index.php" class="btn btn-secondary btn-round me-2">
                                <i class="fas fa-arrow-left me-2"></i>Back to List
                            </a>
                            <a href="view.php?id=<?php echo $equipment_id; ?>" class="btn btn-info btn-round">
                                <i class="fas fa-eye me-2"></i>View Details
                            </a>
                        </div>
                    </div>

                    <!-- Messages -->
                    <?php if ($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <strong>Success!</strong> <?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong>Error!</strong> <?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <!-- Read-only Fields Information -->
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <div class="readonly-info">
                                <h6 class="mb-2"><i class="fas fa-info-circle me-2 text-primary"></i>Protected Fields</h6>
                                <p class="mb-0">
                                    <strong>Equipment ID and Barcode ID</strong> cannot be changed once equipment is added to maintain system integrity and tracking consistency.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Edit Equipment Form -->
                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Equipment Information</h4>
                                </div>
                                <div class="card-body">
                                    <form method="POST" id="editEquipmentForm">
                                        <div class="row">
                                            <!-- Basic Information -->
                                            <div class="col-md-6">
                                                <h5 class="mb-3 text-primary">Basic Information</h5>
                                                
                                                <div class="mb-3">
                                                    <label for="unique_id" class="form-label">Equipment ID *</label>
                                                    <input type="text" class="form-control readonly-field" id="unique_id" name="unique_id" 
                                                           value="<?php echo htmlspecialchars($equipment['unique_id']); ?>" readonly>
                                                    <small class="form-text text-muted">
                                                        <i class="fas fa-lock me-1"></i>This field cannot be changed once equipment is added
                                                    </small>
                                                </div>

                                                <div class="mb-3">
                                                    <label for="qr_id" class="form-label">Barcode/QR Code ID</label>
                                                    <input type="text" class="form-control readonly-field" id="qr_id" name="qr_id" 
                                                           value="<?php echo htmlspecialchars($equipment['qr_id']); ?>" readonly>
                                                    <small class="form-text text-muted">
                                                        <i class="fas fa-lock me-1"></i>Automatically matches Equipment ID
                                                    </small>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label for="name" class="form-label">Equipment Name *</label>
                                                    <input type="text" class="form-control" id="name" name="name" 
                                                           value="<?php echo htmlspecialchars($equipment['name']); ?>" required>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label for="short_name" class="form-label">Short Name *</label>
                                                    <input type="text" class="form-control" id="short_name" name="short_name" 
                                                           value="<?php echo htmlspecialchars($equipment['short_name']); ?>" required>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label for="company" class="form-label">Manufacturer/Company</label>
                                                    <select class="form-control select2" id="company" name="company">
                                                        <option value="">Select Manufacturer</option>
                                                        <?php foreach ($manufacturers as $manufacturer): ?>
                                                        <option value="<?php echo htmlspecialchars($manufacturer['name']); ?>"
                                                                <?php echo ($equipment['company'] === $manufacturer['name']) ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($manufacturer['name']); ?>
                                                        </option>
                                                        <?php endforeach; ?>
                                                        <?php if ($equipment['company'] && !in_array($equipment['company'], array_column($manufacturers, 'name'))): ?>
                                                        <option value="<?php echo htmlspecialchars($equipment['company']); ?>" selected>
                                                            <?php echo htmlspecialchars($equipment['company']); ?> (Current)
                                                        </option>
                                                        <?php endif; ?>
                                                    </select>
                                                    <small class="form-text text-muted">
                                                        <a href="../../admin/companies/add.php" target="_blank" class="text-primary">
                                                            <i class="fas fa-plus me-1"></i>Add new manufacturer
                                                        </a>
                                                    </small>
                                                </div>

                                                <div class="mb-3">
                                                    <label for="supplier" class="form-label">Supplier</label>
                                                    <select class="form-control select2" id="supplier" name="supplier">
                                                        <option value="">Select Supplier</option>
                                                        <?php foreach ($suppliers as $supplier): ?>
                                                        <option value="<?php echo htmlspecialchars($supplier['name']); ?>"
                                                                <?php echo ($equipment['supplier'] === $supplier['name']) ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($supplier['name']); ?>
                                                        </option>
                                                        <?php endforeach; ?>
                                                        <?php if ($equipment['supplier'] && !in_array($equipment['supplier'], array_column($suppliers, 'name'))): ?>
                                                        <option value="<?php echo htmlspecialchars($equipment['supplier']); ?>" selected>
                                                            <?php echo htmlspecialchars($equipment['supplier']); ?> (Current)
                                                        </option>
                                                        <?php endif; ?>
                                                    </select>
                                                    <small class="form-text text-muted">
                                                        <a href="../../admin/companies/add.php" target="_blank" class="text-primary">
                                                            <i class="fas fa-plus me-1"></i>Add new supplier
                                                        </a>
                                                    </small>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label for="model" class="form-label">Model</label>
                                                    <input type="text" class="form-control" id="model" name="model" 
                                                           value="<?php echo htmlspecialchars($equipment['model']); ?>">
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label for="sr_no" class="form-label">Serial Number</label>
                                                    <input type="text" class="form-control" id="sr_no" name="sr_no" 
                                                           value="<?php echo htmlspecialchars($equipment['sr_no']); ?>">
                                                </div>
                                            </div>

                                            <!-- Location & Department -->
                                            <div class="col-md-6">
                                                <h5 class="mb-3 text-primary">Location & Department</h5>
                                                
                                                <div class="mb-3">
                                                    <label for="department" class="form-label">Department *</label>
                                                    <select class="form-control select2" id="department" name="department" required>
                                                        <option value="">Select Department</option>
                                                        <?php foreach ($departments as $dept): ?>
                                                        <option value="<?php echo $dept['id']; ?>" 
                                                                <?php echo ($equipment['department'] == $dept['id']) ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($dept['name'] . ' (' . $dept['short_name'] . ')'); ?>
                                                        </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label for="room_no" class="form-label">Room/Location</label>
                                                    <select class="form-control select2" id="room_no" name="room_no">
                                                        <option value="">Select Room</option>
                                                        <?php foreach ($rooms as $room): ?>
                                                        <option value="<?php echo htmlspecialchars($room['name']); ?>" 
                                                                <?php echo ($equipment['Room_No'] === $room['name']) ? 'selected' : ''; ?>
                                                                data-department="<?php echo htmlspecialchars($room['department_name']); ?>">
                                                            <?php echo htmlspecialchars($room['department_name'] . ' - ' . $room['name']); ?>
                                                        </option>
                                                        <?php endforeach; ?>
                                                        <?php if ($equipment['Room_No'] && !in_array($equipment['Room_No'], array_column($rooms, 'name'))): ?>
                                                        <option value="<?php echo htmlspecialchars($equipment['Room_No']); ?>" selected>
                                                            <?php echo htmlspecialchars($equipment['Room_No']); ?> (Current)
                                                        </option>
                                                        <?php endif; ?>
                                                    </select>
                                                </div>

                                                <div class="mb-3">
                                                    <label for="working_status" class="form-label">Working Status *</label>
                                                    <select class="form-control" id="working_status" name="working_status" required>
                                                        <option value="">Select Status</option>
                                                        <option value="Working" <?php echo ($equipment['working_status'] === 'Working') ? 'selected' : ''; ?>>Working</option>
                                                        <option value="Not Working" <?php echo ($equipment['working_status'] === 'Not Working') ? 'selected' : ''; ?>>Not Working</option>
                                                        <option value="Under Maintenance" <?php echo ($equipment['working_status'] === 'Under Maintenance') ? 'selected' : ''; ?>>Under Maintenance</option>
                                                        <option value="Under Repair" <?php echo ($equipment['working_status'] === 'Under Repair') ? 'selected' : ''; ?>>Under Repair</option>
                                                    </select>
                                                </div>

                                                <div class="mb-3">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" id="is_critical" name="is_critical" 
                                                               <?php echo ($equipment['is_critical']) ? 'checked' : ''; ?>>
                                                        <label class="form-check-label" for="is_critical">
                                                            Critical Equipment
                                                        </label>
                                                    </div>
                                                </div>

                                                <div class="mb-3">
                                                    <label for="service_engineer_no" class="form-label">Service Engineer Contact</label>
                                                    <input type="text" class="form-control" id="service_engineer_no" name="service_engineer_no" 
                                                           value="<?php echo htmlspecialchars($equipment['service_engineer_no']); ?>">
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Dates Section -->
                                        <div class="row">
                                            <div class="col-md-12">
                                                <h5 class="mb-3 text-primary">Important Dates</h5>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="mb-3">
                                                    <label for="order_date" class="form-label">Order Date</label>
                                                    <input type="date" class="form-control" id="order_date" name="order_date" 
                                                           value="<?php echo $equipment['order_date']; ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="mb-3">
                                                    <label for="date_of_purchase" class="form-label">Purchase Date</label>
                                                    <input type="date" class="form-control" id="date_of_purchase" name="date_of_purchase" 
                                                           value="<?php echo $equipment['date_of_purchase']; ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="mb-3">
                                                    <label for="date_of_installation" class="form-label">Installation Date</label>
                                                    <input type="date" class="form-control" id="date_of_installation" name="date_of_installation" 
                                                           value="<?php echo $equipment['date_of_installation']; ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="mb-3">
                                                    <label for="warranty_due_date" class="form-label">Warranty Due Date</label>
                                                    <input type="date" class="form-control" id="warranty_due_date" name="warranty_due_date" 
                                                           value="<?php echo $equipment['warranty_due_date']; ?>">
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Notes Section -->
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="mb-3">
                                                    <label for="notes" class="form-label">Notes</label>
                                                    <textarea class="form-control" id="notes" name="notes" rows="3" 
                                                              placeholder="Additional notes about the equipment..."><?php echo htmlspecialchars($equipment['notes']); ?></textarea>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Submit Button -->
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                                    <a href="index.php" class="btn btn-secondary me-md-2">
                                                        <i class="fas fa-times me-2"></i>Cancel
                                                    </a>
                                                    <button type="submit" class="btn btn-primary">
                                                        <i class="fas fa-save me-2"></i>Update Equipment
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
    $(document).ready(function() {
        $('.select2').select2({
            width: '100%',
            placeholder: function() {
                return $(this).data('placeholder') || 'Select an option';
            }
        });
        
        // Prevent form submission if trying to modify protected fields
        $('#editEquipmentForm').on('submit', function(e) {
            // Additional validation can be added here
            var confirmation = confirm('Are you sure you want to update this equipment?');
            if (!confirmation) {
                e.preventDefault();
            }
        });
    });
</script>