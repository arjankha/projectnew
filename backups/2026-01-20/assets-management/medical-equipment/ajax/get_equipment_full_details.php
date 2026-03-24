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
    exit('Equipment ID required');
}

try {
    $pdo = getDatabaseConnection();
    
    // Get equipment details with department and room info
    $stmt = $pdo->prepare("
        SELECT e.*, 
               d.name as department_name, 
               r.name as room_name,
               CASE 
                   WHEN e.warranty_due_date < CURDATE() THEN 'expired'
                   WHEN e.warranty_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'expiring'
                   WHEN e.warranty_due_date > DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'valid'
                   ELSE 'none'
               END as warranty_status
        FROM equipments e 
        LEFT JOIN departments d ON e.department = d.id 
        LEFT JOIN departments r ON e.room = r.id 
        WHERE e.id = ? AND e.deleted_at IS NULL
    ");
    $stmt->execute([$equipment_id]);
    $equipment = $stmt->fetch();
    
    if (!$equipment) {
        http_response_code(404);
        exit('Equipment not found');
    }
    
    // Get maintenance history
    $stmt = $pdo->prepare("
        SELECT pm.*, u.name as technician_name
        FROM preventive_maintenance pm
        LEFT JOIN users u ON pm.technician_id = u.id
        WHERE pm.equipment_id = ?
        ORDER BY pm.maintenance_date DESC
        LIMIT 5
    ");
    $stmt->execute([$equipment_id]);
    $maintenance_history = $stmt->fetchAll();
    
    // Get calibration history  
    $stmt = $pdo->prepare("
        SELECT c.*, u.name as technician_name
        FROM calibration c
        LEFT JOIN users u ON c.technician_id = u.id
        WHERE c.equipment_id = ?
        ORDER BY c.calibration_date DESC
        LIMIT 5
    ");
    $stmt->execute([$equipment_id]);
    $calibration_history = $stmt->fetchAll();
    
    // Get breakdown history
    $stmt = $pdo->prepare("
        SELECT br.*, u.name as reported_by_name
        FROM breakdown_reports br
        LEFT JOIN users u ON br.reported_by = u.id
        WHERE br.equipment_id = ?
        ORDER BY br.reported_date DESC
        LIMIT 5
    ");
    $stmt->execute([$equipment_id]);
    $breakdown_history = $stmt->fetchAll();
    
    // Get transfer history
    $stmt = $pdo->prepare("
        SELECT th.*, 
               d1.name as from_department, 
               d2.name as to_department,
               r1.name as from_room,
               r2.name as to_room,
               u.name as transferred_by_name
        FROM transfer_history th
        LEFT JOIN departments d1 ON th.from_department = d1.id
        LEFT JOIN departments d2 ON th.to_department = d2.id
        LEFT JOIN departments r1 ON th.from_room = r1.id
        LEFT JOIN departments r2 ON th.to_room = r2.id
        LEFT JOIN users u ON th.transferred_by = u.id
        WHERE th.equipment_id = ?
        ORDER BY th.transfer_date DESC
        LIMIT 5
    ");
    $stmt->execute([$equipment_id]);
    $transfer_history = $stmt->fetchAll();
    
} catch (Exception $e) {
    http_response_code(500);
    exit('Database error: ' . $e->getMessage());
}
?>

<div class="container-fluid">
    <!-- Equipment Basic Info -->
    <div class="row">
        <div class="col-md-6">
            <div class="card mb-3">
                <div class="card-header">
                    <h6><i class="fas fa-info-circle me-2"></i>Basic Information</h6>
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <td><strong>Equipment ID:</strong></td>
                            <td class="equipment-id"><?php echo htmlspecialchars($equipment['unique_id']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Name:</strong></td>
                            <td><?php echo htmlspecialchars($equipment['name']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Department:</strong></td>
                            <td><?php echo htmlspecialchars($equipment['department_name'] ?? 'N/A'); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Room:</strong></td>
                            <td><?php echo htmlspecialchars($equipment['room_name'] ?? 'N/A'); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Company:</strong></td>
                            <td><?php echo htmlspecialchars($equipment['company'] ?? 'N/A'); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Model:</strong></td>
                            <td><?php echo htmlspecialchars($equipment['model'] ?? 'N/A'); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Status:</strong></td>
                            <td>
                                <span class="badge bg-<?php 
                                    switch($equipment['working_status']) {
                                        case 'Working': echo 'success'; break;
                                        case 'Under Maintenance': echo 'warning'; break;
                                        case 'Under Repair': echo 'info'; break;
                                        case 'Not Working': echo 'danger'; break;
                                        default: echo 'secondary';
                                    } 
                                ?>">
                                    <?php echo htmlspecialchars($equipment['working_status']); ?>
                                </span>
                                <?php if ($equipment['is_critical']): ?>
                                <span class="badge bg-danger ms-2">CRITICAL</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card mb-3">
                <div class="card-header">
                    <h6><i class="fas fa-calendar-alt me-2"></i>Warranty & Dates</h6>
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <td><strong>Purchase Date:</strong></td>
                            <td><?php echo $equipment['date_of_purchase'] ? date('M d, Y', strtotime($equipment['date_of_purchase'])) : 'N/A'; ?></td>
                        </tr>
                        <tr>
                            <td><strong>Warranty Expiry:</strong></td>
                            <td>
                                <?php if ($equipment['warranty_due_date']): ?>
                                    <span class="badge bg-<?php 
                                        switch($equipment['warranty_status']) {
                                            case 'valid': echo 'success'; break;
                                            case 'expiring': echo 'warning'; break;
                                            case 'expired': echo 'danger'; break;
                                            default: echo 'secondary';
                                        } 
                                    ?>">
                                        <?php echo date('M d, Y', strtotime($equipment['warranty_due_date'])); ?>
                                    </span>
                                <?php else: ?>
                                    N/A
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <td><strong>Cost:</strong></td>
                            <td><?php echo $equipment['cost'] ? number_format($equipment['cost'], 2) : 'N/A'; ?></td>
                        </tr>
                        <tr>
                            <td><strong>Added:</strong></td>
                            <td><?php echo date('M d, Y', strtotime($equipment['created_at'])); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Last Updated:</strong></td>
                            <td><?php echo date('M d, Y', strtotime($equipment['updated_at'])); ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- History Tabs -->
    <ul class="nav nav-tabs" id="historyTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="maintenance-tab" data-bs-toggle="tab" data-bs-target="#maintenance" type="button" role="tab">
                <i class="fas fa-tools me-2"></i>Maintenance (<?php echo count($maintenance_history); ?>)
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="calibration-tab" data-bs-toggle="tab" data-bs-target="#calibration" type="button" role="tab">
                <i class="fas fa-balance-scale me-2"></i>Calibration (<?php echo count($calibration_history); ?>)
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="breakdown-tab" data-bs-toggle="tab" data-bs-target="#breakdown" type="button" role="tab">
                <i class="fas fa-exclamation-triangle me-2"></i>Breakdowns (<?php echo count($breakdown_history); ?>)
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="transfer-tab" data-bs-toggle="tab" data-bs-target="#transfer" type="button" role="tab">
                <i class="fas fa-exchange-alt me-2"></i>Transfers (<?php echo count($transfer_history); ?>)
            </button>
        </li>
    </ul>

    <div class="tab-content mt-3" id="historyTabContent">
        <!-- Maintenance History -->
        <div class="tab-pane fade show active" id="maintenance" role="tabpanel">
            <?php if (!empty($maintenance_history)): ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Technician</th>
                                <th>Description</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($maintenance_history as $maintenance): ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($maintenance['maintenance_date'])); ?></td>
                                <td><?php echo htmlspecialchars($maintenance['call_type'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($maintenance['technician_name'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars(substr($maintenance['description'] ?? '', 0, 50)) . '...'; ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $maintenance['status'] == 'completed' ? 'success' : 'warning'; ?>">
                                        <?php echo ucfirst($maintenance['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center text-muted py-4">
                    <i class="fas fa-tools fa-3x mb-3"></i>
                    <p>No maintenance records found</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Calibration History -->
        <div class="tab-pane fade" id="calibration" role="tabpanel">
            <?php if (!empty($calibration_history)): ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Technician</th>
                                <th>Description</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($calibration_history as $calibration): ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($calibration['calibration_date'])); ?></td>
                                <td><?php echo htmlspecialchars($calibration['call_type'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($calibration['technician_name'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars(substr($calibration['description'] ?? '', 0, 50)) . '...'; ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $calibration['status'] == 'completed' ? 'success' : 'warning'; ?>">
                                        <?php echo ucfirst($calibration['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center text-muted py-4">
                    <i class="fas fa-balance-scale fa-3x mb-3"></i>
                    <p>No calibration records found</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Breakdown History -->
        <div class="tab-pane fade" id="breakdown" role="tabpanel">
            <?php if (!empty($breakdown_history)): ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Reported By</th>
                                <th>Description</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($breakdown_history as $breakdown): ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($breakdown['reported_date'])); ?></td>
                                <td><?php echo htmlspecialchars($breakdown['reported_by_name'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars(substr($breakdown['description'] ?? '', 0, 50)) . '...'; ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $breakdown['status'] == 'resolved' ? 'success' : 'danger'; ?>">
                                        <?php echo ucfirst($breakdown['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center text-muted py-4">
                    <i class="fas fa-exclamation-triangle fa-3x mb-3"></i>
                    <p>No breakdown reports found</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Transfer History -->
        <div class="tab-pane fade" id="transfer" role="tabpanel">
            <?php if (!empty($transfer_history)): ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>From</th>
                                <th>To</th>
                                <th>Transferred By</th>
                                <th>Reason</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transfer_history as $transfer): ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($transfer['transfer_date'])); ?></td>
                                <td>
                                    <?php echo htmlspecialchars($transfer['from_department'] ?? 'N/A'); ?>
                                    <?php if ($transfer['from_room']): ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($transfer['from_room']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($transfer['to_department'] ?? 'N/A'); ?>
                                    <?php if ($transfer['to_room']): ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($transfer['to_room']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($transfer['transferred_by_name'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars(substr($transfer['reason'] ?? '', 0, 30)) . '...'; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center text-muted py-4">
                    <i class="fas fa-exchange-alt fa-3x mb-3"></i>
                    <p>No transfer records found</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.equipment-id {
    font-family: 'Courier New', monospace;
    font-weight: bold;
    color: #495057;
}
</style>