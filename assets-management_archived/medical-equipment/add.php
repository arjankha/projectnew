<?php
include '../../includes/initial.php';

$success_message = '';
$error_message = '';

// Function to get system setting
function getSystemSetting($key, $default = '') {
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetchColumn();
        return $result !== false ? $result : $default;
    } catch (Exception $e) {
        return $default;
    }
}

// Function to get department shortcode
function getDepartmentShortCode($departmentId) {
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("SELECT short_name FROM departments WHERE id = ? AND deleted_at IS NULL");
        $stmt->execute([$departmentId]);
        $result = $stmt->fetchColumn();
        return $result ? $result : 'DEPT';
    } catch (Exception $e) {
        return 'DEPT';
    }
}

// Function to generate next equipment ID with department shortcode
function generateEquipmentID($departmentId = null) {
    try {
        $pdo = getDatabaseConnection();
        
        // Get settings
        $prefix = getSystemSetting('equipment_prefix', 'EQ');
        $numberLength = (int)getSystemSetting('equipment_number_length', '4');
        
        $year = date('Y');
        $deptShort = $departmentId ? getDepartmentShortCode($departmentId) : 'DEPT';
        
        // Format: PREFIX/YEAR/DEPT_SHORT/NUMBER
        $searchPattern = $prefix . '/' . $year . '/' . $deptShort . '%';
        
        // Get the last equipment ID for this year and department
        $stmt = $pdo->prepare("
            SELECT unique_id FROM equipments 
            WHERE unique_id LIKE ? 
            AND deleted_at IS NULL 
            ORDER BY CAST(SUBSTRING_INDEX(unique_id, '/', -1) AS UNSIGNED) DESC
            LIMIT 1
        ");
        $stmt->execute([$searchPattern]);
        $lastId = $stmt->fetchColumn();
        
        if ($lastId) {
            // Extract the number part and increment by 1
            $parts = explode('/', $lastId);
            if (count($parts) >= 4) {
                $lastNumber = (int)end($parts);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }
        } else {
            // Start from 1 for the first equipment of this year/department
            $nextNumber = 1;
        }
        
        $paddedNumber = str_pad($nextNumber, $numberLength, '0', STR_PAD_LEFT);
        return $prefix . '/' . $year . '/' . $deptShort . '/' . $paddedNumber;
        
    } catch (Exception $e) {
        // Fallback using settings only
        $prefix = getSystemSetting('equipment_prefix', 'EQ');
        $numberLength = (int)getSystemSetting('equipment_number_length', '4');
        $deptShort = $departmentId ? getDepartmentShortCode($departmentId) : 'DEPT';
        return $prefix . '/' . date('Y') . '/' . $deptShort . '/' . str_pad(1, $numberLength, '0', STR_PAD_LEFT);
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $pdo = getDatabaseConnection();
        
        // Check if unique_id already exists
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM equipments WHERE unique_id = ? AND deleted_at IS NULL");
        $stmt->execute([$_POST['unique_id']]);
        if ($stmt->fetchColumn() > 0) {
            $error_message = "Equipment ID already exists!";
        } else {
            // Set qr_id to be the same as unique_id (barcode_id = equipment_id)
            $qr_id = $_POST['unique_id'];
            
            $stmt = $pdo->prepare("
                INSERT INTO equipments 
                (name, short_name, user_id, hospital_id, company, supplier, model, sr_no, unique_id, 
                 department, Room_No, order_date, date_of_purchase, date_of_installation, 
                 warranty_due_date, service_engineer_no, is_critical, notes, qr_id, 
                 working_status, purchase_price, invoice_number, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $_POST['name'], $_POST['short_name'], $_SESSION['user_id'], 1,
                $_POST['company'], $_POST['supplier'], $_POST['model'], $_POST['sr_no'], $_POST['unique_id'],
                $_POST['department'], $_POST['room_no'], 
                $_POST['order_date'] ?: null, $_POST['date_of_purchase'] ?: null,
                $_POST['date_of_installation'] ?: null, $_POST['warranty_due_date'] ?: null,
                $_POST['service_engineer_no'], isset($_POST['is_critical']) ? 1 : 0,
                $_POST['notes'], $qr_id, $_POST['working_status'],
                $_POST['purchase_price'] ?: null, $_POST['invoice_number'] ?: null
            ]);
            
            $_SESSION['success_message'] = "Medical equipment added successfully!";
            header('Location: index.php');
            exit;
        }
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}

// Fetch departments, rooms, manufacturers, and suppliers for searchable dropdowns
$departments = [];
$rooms = [];
$manufacturers = [];
$suppliers = [];
try {
    $pdo = getDatabaseConnection();
    
    $stmt = $pdo->query("
        SELECT id, name, short_name 
        FROM departments 
        WHERE deleted_at IS NULL AND type = 'department' 
        ORDER BY name
    ");
    $departments = $stmt->fetchAll();
    
    $stmt = $pdo->query("
        SELECT r.id, r.name, r.short_name, r.parent_id, d.name as department_name 
        FROM departments r 
        LEFT JOIN departments d ON r.parent_id = d.id 
        WHERE r.deleted_at IS NULL AND r.type = 'room' AND r.parent_id IS NOT NULL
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

// Generate initial equipment ID (will be updated when department is selected)
$next_id = generateEquipmentID();

// Page title for initial.php
$page_title = 'Add Medical Equipment';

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
    .equipment-preview {
        background: #f8f9fa;
        border: 1px solid #dee2e6;
        border-radius: 0.5rem;
        padding: 1rem;
        margin-bottom: 1rem;
    }
    .id-format-help {
        background: #e3f2fd;
        border-left: 4px solid #2196f3;
        padding: 0.75rem;
        margin-bottom: 1rem;
        border-radius: 0 0.25rem 0.25rem 0;
    }
    .select2-container--disabled .select2-selection {
        background-color: #e9ecef !important;
        opacity: 0.6;
    }
</style>

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-plus me-2 text-primary"></i>Add Medical Equipment
        </h3>
        <h6 class="op-7 mb-2">Add new medical equipment to the inventory</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="index.php" class="btn btn-secondary btn-round">
            <i class="fas fa-arrow-left me-2"></i>Back to List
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

                    <!-- ID Format Information -->
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <div class="id-format-help">
                                <h6 class="mb-2"><i class="fas fa-info-circle me-2 text-primary"></i>Equipment ID Format</h6>
                                <p class="mb-1">
                                    <strong>Format:</strong> 
                                    <code><?php echo getSystemSetting('equipment_prefix', 'EQ'); ?>/YEAR/DEPARTMENT_SHORT/NUMBER</code>
                                </p>
                                <p class="mb-0">
                                    <strong>Example:</strong> 
                                    <code><?php echo getSystemSetting('equipment_prefix', 'EQ'); ?>/<?php echo date('Y'); ?>/ICU/<?php echo str_pad(1, (int)getSystemSetting('equipment_number_length', '4'), '0', STR_PAD_LEFT); ?></code>
                                    <small class="text-muted ms-2">Numbers start from 1 and increment by +1 for each department</small>
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Equipment ID Preview -->
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <div class="equipment-preview">
                                <div class="row">
                                    <div class="col-md-8">
                                        <h6 class="mb-2"><i class="fas fa-tag me-2 text-primary"></i>Generated Equipment ID</h6>
                                        <p class="mb-0 fs-5 fw-bold text-primary" id="equipment-id-display"><?php echo $next_id; ?></p>
                                        <small class="text-muted">Barcode ID: <span id="barcode-id-display"><?php echo $next_id; ?></span></small>
                                    </div>
                                    <div class="col-md-4 text-end">
                                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="updateEquipmentId()">
                                            <i class="fas fa-sync me-1"></i>Update ID
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Add Equipment Form -->
                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Equipment Information</h4>
                                </div>
                                <div class="card-body">
                                    <form method="POST" id="addEquipmentForm">
                                        <div class="row">
                                            <!-- Basic Information -->
                                            <div class="col-md-6">
                                                <h5 class="mb-3 text-primary">Basic Information</h5>
                                                
                                                <div class="mb-3">
                                                    <label for="department" class="form-label">Department * <small class="text-muted">(Select first to generate correct ID)</small></label>
                                                    <select class="form-control select2" id="department" name="department" required>
                                                        <option value="">Select Department</option>
                                                        <?php foreach ($departments as $dept): ?>
                                                        <option value="<?php echo $dept['id']; ?>" data-shortname="<?php echo htmlspecialchars($dept['short_name']); ?>">
                                                            <?php echo htmlspecialchars($dept['name'] . ' (' . $dept['short_name'] . ')'); ?>
                                                        </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>

                                                <div class="mb-3">
                                                    <label for="unique_id" class="form-label">Equipment ID *</label>
                                                    <div class="input-group">
                                                        <input type="text" class="form-control" id="unique_id" name="unique_id" 
                                                               value="<?php echo $next_id; ?>" required readonly>
                                                        <button class="btn btn-outline-secondary" type="button" onclick="updateEquipmentId()">
                                                            <i class="fas fa-sync"></i>
                                                        </button>
                                                    </div>
                                                    <small class="form-text text-muted">Auto-generated based on department and settings</small>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label for="name" class="form-label">Equipment Name *</label>
                                                    <input type="text" class="form-control" id="name" name="name" required>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label for="short_name" class="form-label">Short Name *</label>
                                                    <input type="text" class="form-control" id="short_name" name="short_name" required>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label for="company" class="form-label">Manufacturer/Company</label>
                                                    <select class="form-control select2" id="company" name="company">
                                                        <option value="">Select Manufacturer</option>
                                                        <?php foreach ($manufacturers as $manufacturer): ?>
                                                        <option value="<?php echo htmlspecialchars($manufacturer['name']); ?>">
                                                            <?php echo htmlspecialchars($manufacturer['name']); ?>
                                                        </option>
                                                        <?php endforeach; ?>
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
                                                        <option value="<?php echo htmlspecialchars($supplier['name']); ?>">
                                                            <?php echo htmlspecialchars($supplier['name']); ?>
                                                        </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <small class="form-text text-muted">
                                                        <a href="../../admin/companies/add.php" target="_blank" class="text-primary">
                                                            <i class="fas fa-plus me-1"></i>Add new supplier
                                                        </a>
                                                    </small>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label for="model" class="form-label">Model</label>
                                                    <input type="text" class="form-control" id="model" name="model">
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label for="sr_no" class="form-label">Serial Number</label>
                                                    <input type="text" class="form-control" id="sr_no" name="sr_no">
                                                </div>

                                                <div class="mb-3">
                                                    <label for="qr_id" class="form-label">Barcode/QR Code ID</label>
                                                    <input type="text" class="form-control" id="qr_id" name="qr_id" 
                                                           value="<?php echo $next_id; ?>" readonly>
                                                    <small class="form-text text-muted">Same as Equipment ID</small>
                                                </div>
                                            </div>

                                            <!-- Location & Status -->
                                            <div class="col-md-6">
                                                <h5 class="mb-3 text-primary">Location & Status</h5>
                                                
                                                <div class="mb-3">
                                                    <label for="room_no" class="form-label">Room/Location</label>
                                                    <select class="form-control select2" id="room_no" name="room_no">
                                                        <option value="">Select Room</option>
                                                        <?php foreach ($rooms as $room): ?>
                                                        <option value="<?php echo htmlspecialchars($room['name']); ?>" 
                                                                data-department-id="<?php echo $room['parent_id']; ?>"
                                                                data-department="<?php echo htmlspecialchars($room['department_name']); ?>"
                                                                class="room-option">
                                                            <?php echo htmlspecialchars($room['department_name'] . ' - ' . $room['name']); ?>
                                                        </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <small class="form-text text-muted">Rooms will appear after selecting a department</small>
                                                </div>

                                                <div class="mb-3">
                                                    <label for="working_status" class="form-label">Working Status *</label>
                                                    <select class="form-control" id="working_status" name="working_status" required>
                                                        <option value="">Select Status</option>
                                                        <option value="Working">Working</option>
                                                        <option value="Not Working">Not Working</option>
                                                        <option value="Under Maintenance">Under Maintenance</option>
                                                        <option value="Under Repair">Under Repair</option>
                                                    </select>
                                                </div>

                                                <div class="mb-3">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" id="is_critical" name="is_critical">
                                                        <label class="form-check-label" for="is_critical">
                                                            Critical Equipment
                                                        </label>
                                                    </div>
                                                </div>

                                                <div class="mb-3">
                                                    <label for="service_engineer_no" class="form-label">Service Engineer Contact</label>
                                                    <input type="text" class="form-control" id="service_engineer_no" name="service_engineer_no">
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
                                                    <input type="date" class="form-control" id="order_date" name="order_date">
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="mb-3">
                                                    <label for="date_of_purchase" class="form-label">Purchase Date</label>
                                                    <input type="date" class="form-control" id="date_of_purchase" name="date_of_purchase">
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="mb-3">
                                                    <label for="date_of_installation" class="form-label">Installation Date</label>
                                                    <input type="date" class="form-control" id="date_of_installation" name="date_of_installation">
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="mb-3">
                                                    <label for="warranty_due_date" class="form-label">Warranty Due Date</label>
                                                    <input type="date" class="form-control" id="warranty_due_date" name="warranty_due_date">
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Financial Information Section -->
                                        <div class="row">
                                            <div class="col-md-12">
                                                <h5 class="mb-3 text-primary">Financial Information</h5>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="purchase_price" class="form-label">Purchase Price</label>
                                                    <div class="input-group">
                                                        <span class="input-group-text">NPR</span>
                                                        <input type="number" class="form-control" id="purchase_price" name="purchase_price" 
                                                               step="0.01" placeholder="0.00">
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="invoice_number" class="form-label">Invoice Number</label>
                                                    <input type="text" class="form-control" id="invoice_number" name="invoice_number" 
                                                           placeholder="Invoice reference number">
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Notes Section -->
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="mb-3">
                                                    <label for="notes" class="form-label">Notes</label>
                                                    <textarea class="form-control" id="notes" name="notes" rows="3" 
                                                              placeholder="Additional notes about the equipment..."></textarea>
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
                                                        <i class="fas fa-save me-2"></i>Add Equipment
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
    var allRoomOptions = []; // Store all room options globally
    
    $(document).ready(function() {
        // Store all room options before initializing Select2
        $('#room_no option.room-option').each(function() {
            allRoomOptions.push({
                value: $(this).val(),
                text: $(this).text(),
                departmentId: $(this).data('department-id')
            });
        });
        
        $('.select2').select2({
            width: '100%',
                placeholder: function() {
                    return $(this).data('placeholder') || 'Select an option';
                },
                allowClear: true
            });
            
            // Initialize room filtering on page load
            filterRoomsByDepartment();
            
            // Update equipment ID and filter rooms when department changes
            $('#department').on('change', function() {
                updateEquipmentId();
                filterRoomsByDepartment();
            });
            
            $('#unique_id').on('input', function() {
                $('#qr_id').val($(this).val());
                $('#equipment-id-display').text($(this).val());
                $('#barcode-id-display').text($(this).val());
            });
        });

        function filterRoomsByDepartment() {
            var selectedDepartmentId = $('#department').val();
            var $roomSelect = $('#room_no');
            
            console.log('Selected Department ID:', selectedDepartmentId);
            console.log('Available Room Options:', allRoomOptions);
            
            // Clear current selection
            $roomSelect.val('').trigger('change');
            
            // Clear all options except the first one
            $roomSelect.find('option:not(:first)').remove();
            
            if (selectedDepartmentId) {
                // Add only rooms that belong to the selected department
                var matchedRooms = 0;
                $.each(allRoomOptions, function(index, room) {
                    console.log('Checking room:', room.text, 'Department ID:', room.departmentId, 'Selected:', selectedDepartmentId);
                    if (room.departmentId == selectedDepartmentId) {
                        $roomSelect.append($('<option>', {
                            value: room.value,
                            text: room.text,
                            'data-department-id': room.departmentId
                        }));
                        matchedRooms++;
                    }
                });
                console.log('Matched rooms:', matchedRooms);
                $roomSelect.prop('disabled', false);
            } else {
                // If no department selected, disable room selection
                $roomSelect.prop('disabled', true);
            }
            
            // Reinitialize Select2
            $roomSelect.select2('destroy').select2({
                width: '100%',
                placeholder: selectedDepartmentId ? 'Select Room' : 'Select department first',
                allowClear: true
            });
        }

        function updateEquipmentId() {
            var departmentId = $('#department').val();
            
            if (!departmentId) {
                alert('Please select a department first');
                return;
            }
            
            $.ajax({
                url: 'generate_equipment_id.php',
                method: 'POST',
                data: { department_id: departmentId },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        $('#unique_id').val(response.equipment_id);
                        $('#qr_id').val(response.equipment_id);
                        $('#equipment-id-display').text(response.equipment_id);
                        $('#barcode-id-display').text(response.equipment_id);
                    } else {
                        alert('Error generating new ID: ' + response.message);
                    }
                },
                error: function() {
                    alert('Error generating new ID. Please try again.');
                }
            });
        }
    </script>