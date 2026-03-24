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
            $new_department_id = $_POST['new_department_id'] ?? null;
            $new_room_no = $_POST['new_room_no'] ?? '';
            $new_location = $_POST['new_location'] ?? '';
            $new_assigned_to = $_POST['new_assigned_to'] ?? null;
            $transfer_reason = $_POST['transfer_reason'] ?? '';
            $transfer_date = $_POST['transfer_date'] ?? date('Y-m-d');

            // Update asset location
            $update_stmt = $pdo->prepare("
                UPDATE assets 
                SET department_id = ?, room_no = ?, location = ?, assigned_to = ?, updated_at = NOW()
                WHERE id = ? AND deleted_at IS NULL
            ");

            $result = $update_stmt->execute([
                empty($new_department_id) ? null : $new_department_id,
                $new_room_no,
                $new_location,
                empty($new_assigned_to) ? null : $new_assigned_to,
                $asset_id
            ]);

            if ($result) {
                try {
                    $log_stmt = $pdo->prepare("
                        INSERT INTO asset_transfers (asset_id, new_department_id, new_room_no, new_location, new_assigned_to, transfer_reason, transfer_date, transferred_by, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
                    ");
                    $log_stmt->execute([
                        $asset_id,
                        empty($new_department_id) ? null : $new_department_id,
                        $new_room_no,
                        $new_location,
                        empty($new_assigned_to) ? null : $new_assigned_to,
                        $transfer_reason,
                        $transfer_date,
                        $_SESSION['user_id'] ?? null
                    ]);
                } catch (Exception $e) {
                    // Optional log failure
                }

                echo "<script>alert('Asset transferred successfully!'); window.location.href='view-asset.php?id=" . $asset_id . "';</script>";
                exit;
            } else {
                $error_message = 'Failed to transfer asset';
            }
        } catch (Exception $e) {
            $error_message = 'Error transferring asset: ' . $e->getMessage();
        }
    }

    // Get asset details
    $asset_stmt = $pdo->prepare("
        SELECT a.*, ac.name as category_name, d.name as current_department_name
        FROM assets a
        LEFT JOIN asset_categories ac ON a.category_id = ac.id
        LEFT JOIN departments d ON a.department_id = d.id
        WHERE a.id = ? AND a.deleted_at IS NULL
    ");
    $asset_stmt->execute([$asset_id]);
    $asset = $asset_stmt->fetch();

    if (!$asset) {
        echo "<script>alert('Asset not found'); window.location.href='index.php';</script>";
        exit;
    }

    // Get departments
    $departments_stmt = $pdo->prepare("SELECT id, name FROM departments WHERE type = 'department' AND status = 'active' ORDER BY name");
    $departments_stmt->execute();
    $departments = $departments_stmt->fetchAll();

    // Get rooms
    $rooms_stmt = $pdo->prepare("SELECT name FROM departments WHERE type = 'room' AND status = 'active' ORDER BY name");
    $rooms_stmt->execute();
    $rooms = $rooms_stmt->fetchAll();

    // Get users
    $users_stmt = $pdo->prepare("SELECT id, full_name FROM users WHERE is_active = 1 ORDER BY full_name");
    $users_stmt->execute();
    $users = $users_stmt->fetchAll();

} catch (Exception $e) {
    echo "<script>alert('Error: " . addslashes($e->getMessage()) . "'); window.location.href='index.php';</script>";
    exit;
}

// Page-specific CSS
add_page_css('
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" />
');
?>

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
                    <div>
                        <h3 class="fw-bold mb-3">
                            <i class="fas fa-exchange-alt me-2 text-primary"></i>Transfer Asset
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

                <?php if (isset($error_message)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong><i class="fas fa-exclamation-circle me-2"></i>Error!</strong> <?php echo htmlspecialchars($error_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header"><div class="card-title"><i class="fas fa-info-circle me-2"></i>Current Asset Information</div></div>
                            <div class="card-body">
                                <table class="table table-borderless">
                                    <tr><td><strong>Asset Tag:</strong></td><td><?php echo htmlspecialchars($asset['asset_tag']); ?></td></tr>
                                    <tr><td><strong>Name:</strong></td><td><?php echo htmlspecialchars($asset['name']); ?></td></tr>
                                    <tr><td><strong>Current Department:</strong></td><td><?php echo htmlspecialchars($asset['current_department_name'] ?? 'Not Assigned'); ?></td></tr>
                                    <tr><td><strong>Current Room:</strong></td><td><?php echo htmlspecialchars($asset['room_no'] ?? 'Not Assigned'); ?></td></tr>
                                    <tr><td><strong>Current Location:</strong></td><td><?php echo htmlspecialchars($asset['location'] ?? 'Not Assigned'); ?></td></tr>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header"><div class="card-title"><i class="fas fa-exchange-alt me-2"></i>Transfer To New Location</div></div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="form-group mb-3">
                                        <label for="new_department_id" class="form-label">New Department</label>
                                        <select class="form-control" id="new_department_id" name="new_department_id">
                                            <option value="">Select Department</option>
                                            <?php foreach ($departments as $dept): ?>
                                            <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="form-group mb-3">
                                        <label for="new_room_no" class="form-label">New Room</label>
                                        <select class="form-control" id="new_room_no" name="new_room_no">
                                            <option value="">Select Room</option>
                                            <?php foreach ($rooms as $room): ?>
                                            <option value="<?php echo htmlspecialchars($room['name']); ?>"><?php echo htmlspecialchars($room['name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="form-group mb-3">
                                        <label for="new_location" class="form-label">New Location</label>
                                        <input type="text" class="form-control" id="new_location" name="new_location" placeholder="Enter specific location">
                                    </div>

                                    <div class="form-group mb-3">
                                        <label for="new_assigned_to" class="form-label">Assign To User</label>
                                        <select class="form-control" id="new_assigned_to" name="new_assigned_to">
                                            <option value="">Not Assigned</option>
                                            <?php foreach ($users as $user): ?>
                                            <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['full_name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="form-group mb-3">
                                        <label for="transfer_date" class="form-label">Transfer Date</label>
                                        <input type="date" class="form-control" id="transfer_date" name="transfer_date" value="<?php echo date('Y-m-d'); ?>">
                                    </div>

                                    <div class="form-group mb-3">
                                        <label for="transfer_reason" class="form-label">Transfer Reason</label>
                                        <textarea class="form-control" id="transfer_reason" name="transfer_reason" rows="3" placeholder="Enter reason for transfer..."></textarea>
                                    </div>

                                    <div class="form-group mt-4">
                                        <button type="submit" class="btn btn-primary me-2">
                                            <i class="fas fa-exchange-alt me-2"></i>Transfer Asset
                                        </button>
                                        <a href="view-asset.php?id=<?php echo $asset['id']; ?>" class="btn btn-secondary">
                                            <i class="fas fa-times me-2"></i>Cancel
                                        </a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function () {
    // Apply Select2 to all dropdowns
    $('#new_department_id, #new_room_no, #new_assigned_to').select2({
        placeholder: "Select option",
        allowClear: true,
        width: '100%'
    });

    // Load rooms on department change
    $('#new_department_id').on('change', function () {
        const deptId = $(this).val();
        const roomDropdown = $('#new_room_no');

        roomDropdown.html('<option value="">Loading...</option>').trigger('change');

        if (deptId) {
            $.ajax({
                url: '../assets-management/ajax/get-rooms.php',
                type: 'GET',
                data: { department_id: deptId },
                dataType: 'json',
                success: function (res) {
                    if (res.success && Array.isArray(res.data)) {
                        let options = '<option value="">Select Room</option>';
                        res.data.forEach(room => {
                            options += `<option value="${room.name}">${room.name}</option>`;
                        });
                        roomDropdown.html(options).trigger('change');
                    } else {
                        roomDropdown.html('<option value="">No rooms found</option>').trigger('change');
                    }
                },
                error: function () {
                    roomDropdown.html('<option value="">Failed to load rooms</option>').trigger('change');
                }
            });
        } else {
            roomDropdown.html('<option value="">Select Department First</option>').trigger('change');
        }
    });
});
</script>
