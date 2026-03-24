<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../../includes/initial.php';

// Get equipment ID from URL parameter
$equipment_id = $_GET['id'] ?? '';

if (empty($equipment_id)) {
    $_SESSION['error_message'] = 'Equipment ID is required for transfer';
    header('Location: index.php');
    exit;
}

$success_message = '';
$error_message = '';

try {
    $pdo = getDatabaseConnection();
    
    // First, check what columns exist in equipments table
    $columns_stmt = $pdo->prepare("SHOW COLUMNS FROM equipments");
    $columns_stmt->execute();
    $columns = $columns_stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $has_room_no = in_array('room_no', $columns);
    $has_room = in_array('room', $columns);
    
    // Get equipment details
    $equipment_stmt = $pdo->prepare("
        SELECT e.*, d.name as current_department_name 
        FROM equipments e 
        LEFT JOIN departments d ON e.department = d.id 
        WHERE e.id = ? AND e.deleted_at IS NULL
    ");
    $equipment_stmt->execute([$equipment_id]);
    $equipment = $equipment_stmt->fetch();
    
    if (!$equipment) {
        $_SESSION['error_message'] = 'Equipment not found';
        header('Location: index.php');
        exit;
    }
    
    // Get all departments (excluding rooms, only departments)
    $dept_stmt = $pdo->prepare("
        SELECT id, name 
        FROM departments 
        WHERE deleted_at IS NULL AND (type IS NULL OR type != 'room')
        ORDER BY name
    ");
    $dept_stmt->execute();
    $departments = $dept_stmt->fetchAll();
    
    // Get all rooms for JavaScript
    $rooms_stmt = $pdo->prepare("
        SELECT id, name, parent_id 
        FROM departments 
        WHERE deleted_at IS NULL AND type = 'room'
        ORDER BY name
    ");
    $rooms_stmt->execute();
    $rooms = $rooms_stmt->fetchAll();
    
} catch (Exception $e) {
    $error_message = 'Error loading equipment details: ' . $e->getMessage();
    $departments = [];
    $rooms = [];
    $equipment = null;
    $has_room_no = false;
    $has_room = false;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $new_dept_id = $_POST['new_dept_id'] ?? '';
        $new_room_no = $_POST['new_room_no'] ?? '';
        $transfer_date = $_POST['transfer_date'] ?? '';
        $transfer_reason = $_POST['transfer_reason'] ?? '';
        $transferred_by = $_POST['transferred_by'] ?? '';
        $notes = $_POST['notes'] ?? '';
        
        // Validate required fields
        if (empty($new_dept_id) || empty($transfer_date)) {
            throw new Exception('Department and transfer date are required');
        }
        
        if ($equipment['department'] == $new_dept_id) {
            throw new Exception('Equipment is already in the selected department');
        }
        
        // Get fresh PDO connection
        $pdo = getDatabaseConnection();
        
        // Step 1: Create transfer_history table if it doesn't exist
        $create_table_sql = "
            CREATE TABLE IF NOT EXISTS transfer_history (
                id INT AUTO_INCREMENT PRIMARY KEY,
                equipment_id INT NOT NULL,
                equipment_unique_id VARCHAR(255),
                old_dept_id INT,
                new_dept_id INT NOT NULL,
                old_room_no VARCHAR(255),
                new_room_no VARCHAR(255),
                transfer_date DATE NOT NULL,
                transfer_reason TEXT,
                transferred_by VARCHAR(255),
                notes TEXT,
                created_by INT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX(equipment_id),
                INDEX(old_dept_id),
                INDEX(new_dept_id)
            )
        ";
        
        $table_created = $pdo->exec($create_table_sql);
        
        // Step 2: Get old room value based on what columns exist
        $old_room_value = '';
        if ($has_room_no && isset($equipment['room_no'])) {
            $old_room_value = $equipment['room_no'];
        } elseif ($has_room && isset($equipment['room'])) {
            $old_room_value = $equipment['room'];
        }
        
        // Step 3: Insert into transfer_history
        $history_stmt = $pdo->prepare("
            INSERT INTO transfer_history 
            (equipment_id, equipment_unique_id, old_dept_id, new_dept_id, old_room_no, new_room_no,
             transfer_date, transfer_reason, transferred_by, notes, created_by, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $history_result = $history_stmt->execute([
            $equipment['id'],
            $equipment['unique_id'],
            $equipment['department'], // old_dept_id
            $new_dept_id,             // new_dept_id
            $old_room_value,          // old_room_no
            $new_room_no,             // new_room_no
            $transfer_date,
            $transfer_reason,
            $transferred_by,
            $notes,
            $_SESSION['user_id'] ?? null
        ]);
        
        if (!$history_result) {
            throw new Exception('Failed to create transfer history record');
        }
        
        // Step 4: Update equipment table - use appropriate column
        if ($has_room_no) {
            // If room_no column exists, update it
            $update_sql = "UPDATE equipments SET department = ?, room_no = ? WHERE id = ?";
            $update_params = [$new_dept_id, $new_room_no, $equipment['id']];
        } elseif ($has_room) {
            // If room column exists, update it instead
            $update_sql = "UPDATE equipments SET department = ?, room = ? WHERE id = ?";
            $update_params = [$new_dept_id, $new_room_no, $equipment['id']];
        } else {
            // Only update department if no room column exists
            $update_sql = "UPDATE equipments SET department = ? WHERE id = ?";
            $update_params = [$new_dept_id, $equipment['id']];
        }
        
        $update_stmt = $pdo->prepare($update_sql);
        $update_result = $update_stmt->execute($update_params);
        
        if (!$update_result) {
            throw new Exception('Failed to update equipment location');
        }
        
        // Check if update actually affected any rows
        if ($update_stmt->rowCount() === 0) {
            throw new Exception('Equipment not found or no changes made');
        }
        
        $_SESSION['success_message'] = 'Equipment transferred successfully!';
        header('Location: index.php');
        exit;
        
    } catch (Exception $e) {
        $error_message = "Transfer failed: " . $e->getMessage();
    }
}
?>

<?php
// Page title for initial.php
$page_title = 'Transfer Equipment';

// Extra CSS for this page
$extra_css = '
<!-- Select2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
';
?>

<style>
    .equipment-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 15px;
        padding: 2rem;
        margin-bottom: 2rem;
    }
    .transfer-form {
        background: white;
        border-radius: 15px;
        padding: 2rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }
    .form-section {
        background: #f8f9fa;
        border-radius: 10px;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        border-left: 4px solid #667eea;
    }
    .select2-container--bootstrap-5 .select2-selection {
        min-height: 38px;
    }
</style>

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-exchange-alt me-2 text-primary"></i>Transfer Equipment
        </h3>
        <h6 class="op-7 mb-2">Transfer equipment to different department/room</h6>
    </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="index.php" class="btn btn-secondary btn-round">
                                <i class="fas fa-arrow-left me-2"></i>Back to Equipment List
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

                    <?php if ($equipment): ?>
                    <!-- Equipment Information -->
                    <div class="equipment-card">
                        <div class="row">
                            <div class="col-md-8">
                                <h4 class="mb-3"><i class="fas fa-desktop me-2"></i><?php echo htmlspecialchars($equipment['name']); ?></h4>
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong>Unique ID:</strong> <?php echo htmlspecialchars($equipment['unique_id']); ?></p>
                                        <p><strong>Company:</strong> <?php echo htmlspecialchars($equipment['company'] ?? 'N/A'); ?></p>
                                        <p><strong>Current Department:</strong> <?php echo htmlspecialchars($equipment['current_department_name'] ?? 'N/A'); ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong>Model:</strong> <?php echo htmlspecialchars($equipment['model'] ?? 'N/A'); ?></p>
                                        <?php if ($has_room_no): ?>
                                        <p><strong>Current Room No:</strong> <?php echo htmlspecialchars($equipment['room_no'] ?? 'Not specified'); ?></p>
                                        <?php elseif ($has_room): ?>
                                        <p><strong>Current Room:</strong> <?php echo htmlspecialchars($equipment['room'] ?? 'Not specified'); ?></p>
                                        <?php else: ?>
                                        <p><strong>Room:</strong> Not available</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 text-end">
                                <div class="badge bg-light text-dark fs-6 p-3">
                                    <i class="fas fa-map-marker-alt me-2"></i>
                                    Current Location
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Transfer Form -->
                    <div class="transfer-form">
                        <form method="POST">
                            <h5 class="mb-4"><i class="fas fa-exchange-alt me-2"></i>Transfer Details</h5>
                            
                            <div class="form-section">
                                <h6 class="mb-3">Destination Information</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Transfer To Department <span class="text-danger">*</span></label>
                                        <select class="form-select" name="new_dept_id" id="department_select" required>
                                            <option value="">Search and Select Department</option>
                                            <?php foreach ($departments as $dept): ?>
                                                <?php if ($dept['id'] != $equipment['department']): ?>
                                                <option value="<?php echo $dept['id']; ?>">
                                                    <?php echo htmlspecialchars($dept['name']); ?>
                                                </option>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">New Room Number</label>
                                        <select class="form-select" name="new_room_no" id="room_select" disabled>
                                            <option value="">Select Department First</option>
                                        </select>
                                        <div class="form-text">Room numbers will load after selecting department</div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-section">
                                <h6 class="mb-3">Transfer Information</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Transfer Date <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" name="transfer_date" value="<?php echo date('Y-m-d'); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Transferred By</label>
                                        <input type="text" class="form-control" name="transferred_by" placeholder="Name of person handling transfer">
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">Transfer Reason</label>
                                        <select class="form-select" name="transfer_reason">
                                            <option value="">Select Reason</option>
                                            <option value="Department Reorganization">Department Reorganization</option>
                                            <option value="Equipment Upgrade">Equipment Upgrade</option>
                                            <option value="Higher Demand">Higher Demand</option>
                                            <option value="Better Utilization">Better Utilization</option>
                                            <option value="Maintenance Required">Maintenance Required</option>
                                            <option value="Space Optimization">Space Optimization</option>
                                            <option value="Other">Other</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">Additional Notes</label>
                                        <textarea class="form-control" name="notes" rows="3" placeholder="Any additional notes about the transfer..."></textarea>
                                    </div>
                                </div>
                            </div>

                            <!-- Form Actions -->
                            <div class="row">
                                <div class="col-12">
                                    <div class="d-flex justify-content-end gap-2">
                                        <a href="index.php" class="btn btn-secondary">
                                            <i class="fas fa-times me-2"></i>Cancel
                                        </a>
                                        <button type="submit" class="btn btn-primary" onclick="return confirmTransfer()">
                                            <i class="fas fa-exchange-alt me-2"></i>Transfer Equipment
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                    <?php endif; ?>

<!-- Select2 JS -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
// Rooms data for JavaScript
const roomsData = <?php echo json_encode($rooms); ?>;

$(document).ready(function() {
    // Initialize Select2 for department
    $('#department_select').select2({
        theme: 'bootstrap-5',
        placeholder: 'Search and select department...',
        allowClear: true,
        width: '100%'
    });
    
    // Handle department change to load rooms
    $('#department_select').on('change', function() {
        const selectedDeptId = $(this).val();
        const roomSelect = $('#room_select');
        
        // Clear and enable room select
        roomSelect.empty().prop('disabled', false);
        roomSelect.append('<option value="">Select Room Number</option>');
        
        if (selectedDeptId) {
            // Filter rooms by parent_id (department)
            const departmentRooms = roomsData.filter(room => room.parent_id == selectedDeptId);
            
            departmentRooms.forEach(function(room) {
                roomSelect.append(`<option value="${room.name}">${room.name}</option>`);
            });
            
            // If no rooms found, add manual entry option
            if (departmentRooms.length === 0) {
                roomSelect.append('<option value="">No rooms defined for this department</option>');
            }
        }
        
        // Initialize Select2 for room select
        roomSelect.select2({
            theme: 'bootstrap-5',
            placeholder: 'Select room number...',
            allowClear: true,
            width: '100%'
        });
    });
});

function confirmTransfer() {
    const equipmentName = "<?php echo htmlspecialchars($equipment['name'] ?? ''); ?>";
    const fromDept = "<?php echo htmlspecialchars($equipment['current_department_name'] ?? 'Unknown'); ?>";
    const toDeptSelect = document.querySelector('select[name="new_dept_id"]');
    const toDept = toDeptSelect.options[toDeptSelect.selectedIndex].text;
    
    if (!toDeptSelect.value) {
        alert('Please select a destination department');
        return false;
    }
    
    return confirm(`Are you sure you want to transfer "${equipmentName}" from "${fromDept}" to "${toDept}"?`);
}
</script>