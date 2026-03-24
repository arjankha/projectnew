<?php
/**
 * Manage Ambulances
 */
include '../includes/initial.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

require_once __DIR__ . '/../includes/permission_check.php';
if (!checkUserPermission('emergency.access')) {
    include '../403.php';
    exit;
}

$pdo = getDatabaseConnection();
$pageTitle = "Manage Ambulances";

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $stmt = $pdo->prepare("INSERT INTO ambulances (vehicle_number, driver_id, status) VALUES (?, ?, ?)");
            $stmt->execute([$_POST['vehicle_number'], $_POST['driver_id'] ?: null, $_POST['status']]);
            $message = "Ambulance added successfully";
        } elseif ($_POST['action'] === 'update') {
            $stmt = $pdo->prepare("UPDATE ambulances SET vehicle_number = ?, driver_id = ?, status = ? WHERE id = ?");
            $stmt->execute([$_POST['vehicle_number'], $_POST['driver_id'] ?: null, $_POST['status'], $_POST['id']]);
            $message = "Ambulance updated successfully";
        } elseif ($_POST['action'] === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM ambulances WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            $message = "Ambulance deleted successfully";
        }
        header('Location: ambulances.php');
        exit;
    }
}

// Get ambulances
$ambulances = $pdo->query("
    SELECT a.*, e.first_name, e.last_name, e.phone
    FROM ambulances a
    LEFT JOIN employees e ON a.driver_id = e.id
    ORDER BY a.vehicle_number
")->fetchAll(PDO::FETCH_ASSOC);

// Get available drivers
$drivers = $pdo->query("
    SELECT id, first_name, last_name, phone 
    FROM employees 
    WHERE status = 'active' 
    ORDER BY first_name, last_name
")->fetchAll(PDO::FETCH_ASSOC);
?>

    <div class="page-header">
        <h4 class="page-title">Manage Ambulances</h4>
        <ul class="breadcrumbs">
            <li class="nav-home"><a href="../index.php"><i class="flaticon-home"></i></a></li>
            <li class="separator"><i class="flaticon-right-arrow"></i></li>
            <li class="nav-item"><a href="index.php">Emergency Management</a></li>
            <li class="separator"><i class="flaticon-right-arrow"></i></li>
            <li class="nav-item"><a href="#">Ambulances</a></li>
        </ul>
    </div>

    <!-- Add New Ambulance -->
    <div class="card card-round">
        <div class="card-header">
            <div class="card-head-row">
                <div class="card-title">Add New Ambulance</div>
            </div>
        </div>
        <div class="card-body">
            <form method="POST" class="row g-3">
                <input type="hidden" name="action" value="add">
                <div class="col-md-4">
                    <label class="form-label">Vehicle Number *</label>
                    <input type="text" name="vehicle_number" class="form-control" placeholder="e.g. BA 1 JA 1234" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Driver</label>
                    <select name="driver_id" class="form-select select2">
                        <option value="">-- No Driver Assigned --</option>
                        <?php foreach ($drivers as $driver): ?>
                        <option value="<?= $driver['id'] ?>">
                            <?= htmlspecialchars($driver['first_name'] . ' ' . $driver['last_name']) ?> 
                            (<?= htmlspecialchars($driver['phone']) ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status *</label>
                    <select name="status" class="form-select" required>
                        <option value="available">Available</option>
                        <option value="on_route">On Route</option>
                        <option value="busy">Busy</option>
                        <option value="maintenance">Maintenance</option>
                    </select>
                </div>
                <div class="col-md-1 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-plus"></i></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Ambulances List -->
    <div class="card card-round">
        <div class="card-header">
            <div class="card-head-row">
                <div class="card-title">Ambulances</div>
                <div class="card-tools">
                    <span class="badge bg-primary"><?= count($ambulances) ?> Total</span>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="ambulancesTable" class="table table-hover table-striped">
                    <thead>
                        <tr>
                            <th>Vehicle Number</th>
                            <th>Driver</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th width="150">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ambulances as $amb): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($amb['vehicle_number']) ?></strong></td>
                            <td>
                                <?php if ($amb['first_name']): ?>
                                    <?= htmlspecialchars($amb['first_name'] . ' ' . $amb['last_name']) ?>
                                <?php else: ?>
                                    <span class="text-muted">No driver assigned</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($amb['phone'] ?? '-') ?></td>
                            <td>
                                <?php
                                $badge = ['available' => 'success', 'on_route' => 'warning', 'busy' => 'danger', 'maintenance' => 'secondary'];
                                ?>
                                <span class="badge bg-<?= $badge[$amb['status']] ?? 'secondary' ?>">
                                    <?= ucfirst(str_replace('_', ' ', $amb['status'])) ?>
                                </span>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-info" onclick="editAmbulance(<?= htmlspecialchars(json_encode($amb)) ?>)" title="Edit"><i class="fas fa-edit"></i></button>
                                <form method="POST" style="display:inline" onsubmit="return confirm('Delete this ambulance?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $amb['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger" title="Delete"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Ambulance</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Vehicle Number *</label>
                        <input type="text" name="vehicle_number" id="edit_vehicle_number" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Driver</label>
                        <select name="driver_id" id="edit_driver_id" class="form-select">
                            <option value="">-- No Driver Assigned --</option>
                            <?php foreach ($drivers as $driver): ?>
                            <option value="<?= $driver['id'] ?>">
                                <?= htmlspecialchars($driver['first_name'] . ' ' . $driver['last_name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status *</label>
                        <select name="status" id="edit_status" class="form-select" required>
                            <option value="available">Available</option>
                            <option value="on_route">On Route</option>
                            <option value="busy">Busy</option>
                            <option value="maintenance">Maintenance</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#ambulancesTable').DataTable({
        responsive: true,
        pageLength: 10,
        language: { emptyTable: "No ambulances added yet" }
    });
});

function editAmbulance(data) {
    document.getElementById('edit_id').value = data.id;
    document.getElementById('edit_vehicle_number').value = data.vehicle_number;
    document.getElementById('edit_driver_id').value = data.driver_id || '';
    document.getElementById('edit_status').value = data.status;
    new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>
