<?php
session_start();
require_once '../../../config/config.php';

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    http_response_code(403);
    exit('Unauthorized');
}

$equipment_id = $_GET['equipment_id'] ?? '';
if (empty($equipment_id)) {
    http_response_code(400);
    exit('Invalid equipment ID');
}

try {
    $pdo = getDatabaseConnection();
    
    // Get equipment details
    $equipment_stmt = $pdo->prepare("
        SELECT e.name as equipment_name, e.unique_id, d.name as department_name
        FROM equipments e
        LEFT JOIN departments d ON e.department = d.id
        WHERE e.id = ? AND e.deleted_at IS NULL
    ");
    $equipment_stmt->execute([$equipment_id]);
    $equipment = $equipment_stmt->fetch();
    
    if (!$equipment) {
        http_response_code(404);
        exit('Equipment not found');
    }
    
    // Get calibration history
    $history_stmt = $pdo->prepare("
        SELECT c.*, 
               CASE 
                   WHEN c.due_date < CURDATE() THEN 'overdue'
                   WHEN c.due_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'due_soon'
                   ELSE 'current'
               END as calibration_status
        FROM calibrations c
        WHERE c.equip_id = ? AND c.deleted_at IS NULL
        ORDER BY c.calibration_date DESC
    ");
    $history_stmt->execute([$equipment_id]);
    $calibrations = $history_stmt->fetchAll();
    
} catch (Exception $e) {
    http_response_code(500);
    exit('Database error');
}
?>

<div class="equipment-info mb-4 p-3 bg-light rounded">
    <h6 class="mb-2"><i class="fas fa-desktop me-2"></i>Equipment Details</h6>
    <div class="row">
        <div class="col-md-4">
            <strong>Name:</strong> <?php echo htmlspecialchars($equipment['equipment_name']); ?>
        </div>
        <div class="col-md-4">
            <strong>Unique ID:</strong> <?php echo htmlspecialchars($equipment['unique_id']); ?>
        </div>
        <div class="col-md-4">
            <strong>Department:</strong> <?php echo htmlspecialchars($equipment['department_name'] ?? 'N/A'); ?>
        </div>
    </div>
</div>

<?php if (empty($calibrations)): ?>
<div class="text-center p-4">
    <i class="fas fa-balance-scale fa-3x text-muted mb-3"></i>
    <h5 class="text-muted">No Calibration History</h5>
    <p class="text-muted">This equipment has no calibration records yet.</p>
    <button class="btn btn-success" onclick="addCalibration(<?php echo $equipment_id; ?>)">
        <i class="fas fa-plus me-2"></i>Add First Calibration
    </button>
</div>
<?php else: ?>
<div class="table-responsive">
    <table class="table table-hover">
        <thead class="table-primary">
            <tr>
                <th>Calibration Date</th>
                <th>Due Date</th>
                <th>Status</th>
                <th>Certificate No.</th>
                <th>Agency</th>
                <th>Call Type</th>
                <th>Contact</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($calibrations as $calibration): ?>
            <tr>
                <td><?php echo $calibration['calibration_date'] ? date('M d, Y', strtotime($calibration['calibration_date'])) : 'N/A'; ?></td>
                <td>
                    <span class="<?php echo $calibration['calibration_status'] == 'overdue' ? 'text-danger fw-bold' : ($calibration['calibration_status'] == 'due_soon' ? 'text-warning fw-bold' : 'text-success'); ?>">
                        <?php echo $calibration['due_date'] ? date('M d, Y', strtotime($calibration['due_date'])) : 'N/A'; ?>
                    </span>
                </td>
                <td>
                    <span class="badge bg-<?php echo $calibration['calibration_status'] == 'overdue' ? 'danger' : ($calibration['calibration_status'] == 'due_soon' ? 'warning' : 'success'); ?>">
                        <?php 
                        switch($calibration['calibration_status']) {
                            case 'overdue': echo 'Overdue'; break;
                            case 'due_soon': echo 'Due Soon'; break;
                            default: echo 'Current'; break;
                        }
                        ?>
                    </span>
                </td>
                <td><?php echo htmlspecialchars($calibration['certificate_no'] ?? 'N/A'); ?></td>
                <td><?php echo htmlspecialchars($calibration['calibration_agency'] ?? 'N/A'); ?></td>
                <td>
                    <span class="badge bg-<?php echo $calibration['call_type'] == 'external' ? 'warning' : 'info'; ?>">
                        <?php echo ucfirst($calibration['call_type'] ?? 'Internal'); ?>
                    </span>
                </td>
                <td>
                    <?php if ($calibration['contact_person']): ?>
                        <?php echo htmlspecialchars($calibration['contact_person']); ?><br>
                        <small class="text-muted"><?php echo htmlspecialchars($calibration['contact_number'] ?? ''); ?></small>
                    <?php else: ?>
                        <span class="text-muted">N/A</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="btn-group" role="group">
                        <button class="btn btn-sm btn-outline-primary" onclick="viewCalibration(<?php echo $calibration['id']; ?>)" title="View">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-warning" onclick="editCalibration(<?php echo $calibration['id']; ?>)" title="Edit">
                            <i class="fas fa-edit"></i>
                        </button>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="text-center mt-3">
    <button class="btn btn-success" onclick="addCalibration(<?php echo $equipment_id; ?>)">
        <i class="fas fa-plus me-2"></i>Add New Calibration
    </button>
</div>
<?php endif; ?>