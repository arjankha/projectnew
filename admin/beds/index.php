<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../../includes/initial.php';

// Check permission for bed management
checkPagePermission('admin.access');

// Permission flag for bed management
$canManageBeds = checkUserPermission('departments.manage_beds') || checkUserPermission('admin.access');

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

// Initialize variables
$wards = [];
$beds = [];
$selectedWardId = isset($_GET['ward_id']) ? (int)$_GET['ward_id'] : 0;

try {
    $pdo = getDatabaseConnection();
    
    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canManageBeds) {
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'add_bed':
                $stmt = $pdo->prepare("
                    INSERT INTO ward_beds (department_id, bed_number, bed_type, room_number, floor_number, 
                                          has_oxygen, has_suction, has_monitor, has_ventilator, daily_rate, notes, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'available')
                ");
                $stmt->execute([
                    $_POST['ward_id'],
                    $_POST['bed_number'],
                    $_POST['bed_type'],
                    $_POST['room_number'] ?: null,
                    $_POST['floor_number'] ?: null,
                    isset($_POST['has_oxygen']) ? 1 : 0,
                    isset($_POST['has_suction']) ? 1 : 0,
                    isset($_POST['has_monitor']) ? 1 : 0,
                    isset($_POST['has_ventilator']) ? 1 : 0,
                    $_POST['daily_rate'] ?: null,
                    $_POST['notes'] ?: null
                ]);
                $_SESSION['success_message'] = "Bed added successfully!";
                header('Location: index.php?ward_id=' . $_POST['ward_id']);
                exit;
                
            case 'update_bed':
                $stmt = $pdo->prepare("
                    UPDATE ward_beds 
                    SET department_id = ?, bed_number = ?, bed_type = ?, room_number = ?, floor_number = ?,
                        has_oxygen = ?, has_suction = ?, has_monitor = ?, has_ventilator = ?,
                        daily_rate = ?, notes = ?, status = ?, updated_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([
                    $_POST['ward_id'],
                    $_POST['bed_number'],
                    $_POST['bed_type'],
                    $_POST['room_number'] ?: null,
                    $_POST['floor_number'] ?: null,
                    isset($_POST['has_oxygen']) ? 1 : 0,
                    isset($_POST['has_suction']) ? 1 : 0,
                    isset($_POST['has_monitor']) ? 1 : 0,
                    isset($_POST['has_ventilator']) ? 1 : 0,
                    $_POST['daily_rate'] ?: null,
                    $_POST['notes'] ?: null,
                    $_POST['bed_status'],
                    $_POST['bed_id']
                ]);
                $_SESSION['success_message'] = "Bed updated successfully!";
                header('Location: index.php?ward_id=' . $_POST['ward_id']);
                exit;
                
            case 'delete_bed':
                $stmt = $pdo->prepare("SELECT department_id FROM ward_beds WHERE id = ?");
                $stmt->execute([$_POST['bed_id']]);
                $bed = $stmt->fetch();
                $wardId = $bed ? $bed['department_id'] : 0;
                
                $stmt = $pdo->prepare("UPDATE ward_beds SET deleted_at = NOW(), is_active = 0 WHERE id = ?");
                $stmt->execute([$_POST['bed_id']]);
                $_SESSION['success_message'] = "Bed deleted successfully!";
                header('Location: index.php?ward_id=' . $wardId);
                exit;
        }
    }
    
    // Get all wards (departments where is_ward = 1)
    $stmt = $pdo->query("
        SELECT d.id, d.name, d.short_name,
               (SELECT COUNT(*) FROM ward_beds wb WHERE wb.department_id = d.id AND wb.deleted_at IS NULL AND wb.is_active = 1) as total_beds,
               (SELECT COUNT(*) FROM ward_beds wb WHERE wb.department_id = d.id AND wb.deleted_at IS NULL AND wb.is_active = 1 AND wb.status = 'available') as available_beds
        FROM departments d
        WHERE d.is_ward = 1 AND d.deleted_at IS NULL
        ORDER BY d.name
    ");
    $wards = $stmt->fetchAll();
    
    // If a ward is selected, get its beds
    if ($selectedWardId > 0) {
        $stmt = $pdo->prepare("
            SELECT wb.*, d.name as ward_name
            FROM ward_beds wb
            JOIN departments d ON wb.department_id = d.id
            WHERE wb.department_id = ? AND wb.deleted_at IS NULL AND wb.is_active = 1
            ORDER BY wb.bed_number
        ");
        $stmt->execute([$selectedWardId]);
        $beds = $stmt->fetchAll();
    }
    
} catch (Exception $e) {
    $error_message = 'Error: ' . $e->getMessage();
}

// Get bed statistics
$totalBeds = array_sum(array_column($wards, 'total_beds'));
$availableBeds = array_sum(array_column($wards, 'available_beds'));
$occupiedBeds = $totalBeds - $availableBeds;
?>

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-bed me-2 text-info"></i>Bed Management
        </h3>
        <h6 class="op-7 mb-2">Manage hospital beds across all wards</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <?php if ($canManageBeds): ?>
        <button class="btn btn-primary btn-round" data-bs-toggle="modal" data-bs-target="#addBedModal">
            <i class="fa fa-plus me-2"></i>Add Bed
        </button>
        <?php endif; ?>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-info bubble-shadow-small">
                            <i class="fas fa-bed"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Total Beds</p>
                            <h4 class="card-title"><?php echo $totalBeds; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-success bubble-shadow-small">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Available</p>
                            <h4 class="card-title"><?php echo $availableBeds; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-warning bubble-shadow-small">
                            <i class="fas fa-user-injured"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Occupied</p>
                            <h4 class="card-title"><?php echo $occupiedBeds; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-primary bubble-shadow-small">
                            <i class="fas fa-hospital"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Total Wards</p>
                            <h4 class="card-title"><?php echo count($wards); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Wards List -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><i class="fas fa-hospital me-2"></i>Wards</h4>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php if (empty($wards)): ?>
                        <div class="list-group-item text-center text-muted py-4">
                            <i class="fas fa-info-circle me-2"></i>No wards found. 
                            <a href="<?php echo url('admin/departments/index.php'); ?>">Create a ward</a> first.
                        </div>
                    <?php else: ?>
                        <?php foreach ($wards as $ward): ?>
                            <a href="?ward_id=<?php echo $ward['id']; ?>" 
                               class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?php echo $selectedWardId == $ward['id'] ? 'active' : ''; ?>">
                                <div>
                                    <strong><?php echo htmlspecialchars($ward['name']); ?></strong>
                                    <br><small class="<?php echo $selectedWardId == $ward['id'] ? 'text-white-50' : 'text-muted'; ?>"><?php echo htmlspecialchars($ward['short_name']); ?></small>
                                </div>
                                <div class="text-end">
                                    <span class="badge <?php echo $selectedWardId == $ward['id'] ? 'bg-light text-dark' : 'bg-success'; ?>">
                                        <?php echo $ward['available_beds']; ?>/<?php echo $ward['total_beds']; ?>
                                    </span>
                                    <br><small class="<?php echo $selectedWardId == $ward['id'] ? 'text-white-50' : 'text-muted'; ?>">available</small>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Beds List -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">
                        <i class="fas fa-bed me-2"></i>
                        <?php if ($selectedWardId > 0): ?>
                            Beds in <?php echo htmlspecialchars($beds[0]['ward_name'] ?? 'Selected Ward'); ?>
                        <?php else: ?>
                            Select a Ward
                        <?php endif; ?>
                    </h4>
                    <?php if ($selectedWardId > 0): ?>
                        <div>
                            <span class="badge bg-success me-1"><?php echo count(array_filter($beds, fn($b) => $b['status'] === 'available')); ?> Available</span>
                            <span class="badge bg-warning me-1"><?php echo count(array_filter($beds, fn($b) => $b['status'] === 'occupied')); ?> Occupied</span>
                            <span class="badge bg-secondary"><?php echo count($beds); ?> Total</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-body">
                <?php if ($selectedWardId == 0): ?>
                    <div class="text-center text-muted py-5">
                        <i class="fas fa-hand-point-left fa-3x mb-3"></i>
                        <p>Please select a ward from the list to view and manage its beds.</p>
                    </div>
                <?php elseif (empty($beds)): ?>
                    <div class="text-center text-muted py-5">
                        <i class="fas fa-bed fa-3x mb-3"></i>
                        <p>No beds found in this ward.</p>
                        <?php if ($canManageBeds): ?>
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addBedModal">
                                <i class="fas fa-plus me-1"></i>Add First Bed
                            </button>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover" id="bedsTable">
                            <thead>
                                <tr>
                                    <th>Bed #</th>
                                    <th>Facilities</th>
                                    <th>Rate/Day</th>
                                    <th>Status</th>
                                    <?php if ($canManageBeds): ?>
                                    <th class="no-export">Actions</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($beds as $bed): ?>
                                    <?php
                                    $statusClass = [
                                        'available' => 'success',
                                        'occupied' => 'warning',
                                        'reserved' => 'info',
                                        'maintenance' => 'secondary',
                                        'cleaning' => 'light'
                                    ][$bed['status']] ?? 'secondary';
                                    ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($bed['bed_number']); ?></strong></td>
                                        <td>
                                            <?php if ($bed['has_oxygen']): ?><i class="fas fa-wind text-info me-1" title="Oxygen"></i><?php endif; ?>
                                            <?php if ($bed['has_suction']): ?><i class="fas fa-pump-medical text-warning me-1" title="Suction"></i><?php endif; ?>
                                            <?php if ($bed['has_monitor']): ?><i class="fas fa-heartbeat text-danger me-1" title="Monitor"></i><?php endif; ?>
                                            <?php if ($bed['has_ventilator']): ?><i class="fas fa-lungs text-success me-1" title="Ventilator"></i><?php endif; ?>
                                            <?php if (!$bed['has_oxygen'] && !$bed['has_suction'] && !$bed['has_monitor'] && !$bed['has_ventilator']): ?>
                                                <span class="text-muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $bed['daily_rate'] ? 'Rs. ' . number_format($bed['daily_rate'], 2) : '<span class="text-muted">—</span>'; ?></td>
                                        <td><span class="badge bg-<?php echo $statusClass; ?>"><?php echo ucfirst($bed['status']); ?></span></td>
                                        <?php if ($canManageBeds): ?>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-primary btn-edit-bed" 
                                                    data-bed='<?php echo htmlspecialchars(json_encode($bed), ENT_QUOTES, 'UTF-8'); ?>' 
                                                    title="Edit">
                                                    <i class="fa fa-edit"></i>
                                                </button>
                                                <button class="btn btn-danger btn-delete-bed" data-id="<?php echo $bed['id']; ?>" data-number="<?php echo htmlspecialchars($bed['bed_number']); ?>" title="Delete">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if ($canManageBeds): ?>
<!-- Add Bed Modal -->
<div class="modal fade" id="addBedModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-bed me-2"></i>Add New Bed</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="addBedForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_bed">
                    
                    <div class="mb-3">
                        <label class="form-label">Ward <span class="text-danger">*</span></label>
                        <select class="form-select select2-ward" name="ward_id" id="add_ward_id" required data-placeholder="Search and select ward...">
                            <option value=""></option>
                            <?php foreach ($wards as $ward): ?>
                                <option value="<?php echo $ward['id']; ?>" <?php echo $selectedWardId == $ward['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($ward['name']); ?> (<?php echo htmlspecialchars($ward['short_name']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <input type="hidden" name="bed_type" value="standard">
                    <input type="hidden" name="room_number" value="">
                    <input type="hidden" name="floor_number" value="">
                    
                    <div class="mb-3">
                        <label class="form-label">Bed Number <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="bed_number" required placeholder="e.g., BED-001">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Daily Rate (Rs.)</label>
                        <input type="number" class="form-control" name="daily_rate" step="0.01" placeholder="0.00">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Facilities</label>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="has_oxygen" id="add_has_oxygen" value="1">
                                    <label class="form-check-label" for="add_has_oxygen"><i class="fas fa-wind text-info me-1"></i>Oxygen Supply</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="has_suction" id="add_has_suction" value="1">
                                    <label class="form-check-label" for="add_has_suction"><i class="fas fa-pump-medical text-warning me-1"></i>Suction</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="has_monitor" id="add_has_monitor" value="1">
                                    <label class="form-check-label" for="add_has_monitor"><i class="fas fa-heartbeat text-danger me-1"></i>Patient Monitor</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="has_ventilator" id="add_has_ventilator" value="1">
                                    <label class="form-check-label" for="add_has_ventilator"><i class="fas fa-lungs text-success me-1"></i>Ventilator</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <textarea class="form-control" name="notes" rows="2" placeholder="Optional notes"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Add Bed</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Bed Modal -->
<div class="modal fade" id="editBedModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-bed me-2"></i>Edit Bed</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="editBedForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_bed">
                    <input type="hidden" name="bed_id" id="edit_bed_id">
                    
                    <div class="mb-3">
                        <label class="form-label">Ward <span class="text-danger">*</span></label>
                        <select class="form-select select2-ward" name="ward_id" id="edit_ward_id" required data-placeholder="Search and select ward...">
                            <option value=""></option>
                            <?php foreach ($wards as $ward): ?>
                                <option value="<?php echo $ward['id']; ?>">
                                    <?php echo htmlspecialchars($ward['name']); ?> (<?php echo htmlspecialchars($ward['short_name']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <input type="hidden" name="bed_type" id="edit_bed_type" value="standard">
                    <input type="hidden" name="room_number" id="edit_room_number" value="">
                    <input type="hidden" name="floor_number" id="edit_floor_number" value="">
                    
                    <div class="mb-3">
                        <label class="form-label">Bed Number <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="bed_number" id="edit_bed_number" required>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Daily Rate (Rs.)</label>
                            <input type="number" class="form-control" name="daily_rate" id="edit_daily_rate" step="0.01">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="bed_status" id="edit_bed_status">
                                <option value="available">Available</option>
                                <option value="occupied">Occupied</option>
                                <option value="reserved">Reserved</option>
                                <option value="maintenance">Maintenance</option>
                                <option value="cleaning">Cleaning</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Facilities</label>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="has_oxygen" id="edit_has_oxygen" value="1">
                                    <label class="form-check-label" for="edit_has_oxygen"><i class="fas fa-wind text-info me-1"></i>Oxygen Supply</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="has_suction" id="edit_has_suction" value="1">
                                    <label class="form-check-label" for="edit_has_suction"><i class="fas fa-pump-medical text-warning me-1"></i>Suction</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="has_monitor" id="edit_has_monitor" value="1">
                                    <label class="form-check-label" for="edit_has_monitor"><i class="fas fa-heartbeat text-danger me-1"></i>Patient Monitor</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="has_ventilator" id="edit_has_ventilator" value="1">
                                    <label class="form-check-label" for="edit_has_ventilator"><i class="fas fa-lungs text-success me-1"></i>Ventilator</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <textarea class="form-control" name="notes" id="edit_notes" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Update Bed</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Hidden delete form -->
<form id="deleteBedForm" method="POST" style="display: none;">
    <input type="hidden" name="action" value="delete_bed">
    <input type="hidden" name="bed_id" id="delete_bed_id">
</form>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize Select2 for ward dropdowns only when modals open (prevents double search box)
    $('#addBedModal').on('shown.bs.modal', function() {
        // Destroy existing instance if any
        if ($('#add_ward_id').hasClass('select2-hidden-accessible')) {
            $('#add_ward_id').select2('destroy');
        }
        $('#add_ward_id').select2({
            theme: 'bootstrap-5',
            width: '100%',
            placeholder: 'Search and select ward...',
            allowClear: true,
            dropdownParent: $('#addBedModal .modal-body')
        });
    });
    
    $('#editBedModal').on('shown.bs.modal', function() {
        // Destroy existing instance if any
        if ($('#edit_ward_id').hasClass('select2-hidden-accessible')) {
            $('#edit_ward_id').select2('destroy');
        }
        $('#edit_ward_id').select2({
            theme: 'bootstrap-5',
            width: '100%',
            placeholder: 'Search and select ward...',
            allowClear: true,
            dropdownParent: $('#editBedModal .modal-body')
        });
    });
    
    // Initialize DataTable if beds exist
    if (document.getElementById('bedsTable')) {
        $('#bedsTable').DataTable({
            pageLength: <?php echo (int)getSetting('records_per_page', 25); ?>,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
            order: [[0, 'asc']],
            columnDefs: [
                { targets: -1, orderable: false }
            ],
            language: {
                search: "",
                searchPlaceholder: "Search beds...",
                lengthMenu: "_MENU_ per page"
            }
        });
    }
    
    // Edit bed handler
    $(document).on('click', '.btn-edit-bed', function(e) {
        e.preventDefault();
        var bed = $(this).data('bed');
        if (typeof bed === 'string') {
            bed = JSON.parse(bed);
        }
        editBed(bed);
        var editModal = new bootstrap.Modal(document.getElementById('editBedModal'));
        editModal.show();
    });
    
    // Delete bed handler
    $(document).on('click', '.btn-delete-bed', function(e) {
        e.preventDefault();
        var id = $(this).data('id');
        var number = $(this).data('number');
        
        swal({
            title: 'Delete Bed?',
            text: 'Are you sure you want to delete bed "' + number + '"? This cannot be undone!',
            icon: 'warning',
            buttons: {
                cancel: { text: 'Cancel', value: null, visible: true, className: 'btn btn-secondary' },
                confirm: { text: 'Yes, delete it!', value: true, visible: true, className: 'btn btn-danger' }
            },
            dangerMode: true
        }).then(function(willDelete) {
            if (willDelete) {
                document.getElementById('delete_bed_id').value = id;
                document.getElementById('deleteBedForm').submit();
            }
        });
    });
    
    // Show success/error notifications
    <?php if ($success_message): ?>
    $.notify({
        icon: 'fas fa-check-circle',
        message: '<?php echo addslashes($success_message); ?>'
    }, { type: 'success', placement: { from: 'top', align: 'right' }, delay: 4000 });
    <?php endif; ?>
    
    <?php if ($error_message): ?>
    $.notify({
        icon: 'fas fa-exclamation-circle',
        message: '<?php echo addslashes($error_message); ?>'
    }, { type: 'danger', placement: { from: 'top', align: 'right' }, delay: 5000 });
    <?php endif; ?>
});

function editBed(bed) {
    document.getElementById('edit_bed_id').value = bed.id;
    // Set Select2 value for ward
    $('#edit_ward_id').val(bed.department_id).trigger('change');
    document.getElementById('edit_bed_number').value = bed.bed_number;
    document.getElementById('edit_bed_type').value = bed.bed_type || 'standard';
    document.getElementById('edit_room_number').value = bed.room_number || '';
    document.getElementById('edit_floor_number').value = bed.floor_number || '';
    document.getElementById('edit_daily_rate').value = bed.daily_rate || '';
    document.getElementById('edit_bed_status').value = bed.status;
    document.getElementById('edit_notes').value = bed.notes || '';
    
    document.getElementById('edit_has_oxygen').checked = bed.has_oxygen == 1;
    document.getElementById('edit_has_suction').checked = bed.has_suction == 1;
    document.getElementById('edit_has_monitor').checked = bed.has_monitor == 1;
    document.getElementById('edit_has_ventilator').checked = bed.has_ventilator == 1;
}
</script>
