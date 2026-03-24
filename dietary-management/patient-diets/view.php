<?php
/**
 * Patient Diet View & History
 */
include '../../includes/initial.php';

if (!hasPermission('dietary.manage') && !hasPermission('dietary.access') && !hasPermission('admin.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$diet_id = $_GET['id'] ?? 0;

if (!$diet_id) {
    $_SESSION['error_message'] = 'Invalid diet ID.';
    header('Location: index.php');
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Get current diet details
    $stmt = $pdo->prepare("
        SELECT pd.*, 
               dt.diet_name, dt.is_chargeable, dt.charge_amount, dt.description as diet_description,
               p.full_name, p.patient_id AS uhid, p.phone, p.date_of_birth, p.gender,
               pa.ip_number, pa.admission_date, pa.admission_status,
               d.name AS ward_name,
               wb.bed_number,
               u.full_name AS assigned_by_name
        FROM patient_diets pd
        JOIN diet_types dt ON pd.diet_type_id = dt.id
        JOIN patients p ON pd.patient_id = p.id
        LEFT JOIN patient_admissions pa ON pd.admission_id = pa.id
        LEFT JOIN departments d ON pa.ward_id = d.id
        LEFT JOIN ward_beds wb ON pa.bed_id = wb.id
        LEFT JOIN users u ON pd.assigned_by = u.id
        WHERE pd.id = ?
    ");
    $stmt->execute([$diet_id]);
    $diet = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$diet) {
        $_SESSION['error_message'] = 'Diet assignment not found.';
        header('Location: index.php');
        exit;
    }
    
    // Get complete diet history for this admission
    $stmt = $pdo->prepare("
        SELECT pd.*, 
               dt.diet_name, dt.is_chargeable, dt.charge_amount,
               u.full_name AS assigned_by_name
        FROM patient_diets pd
        JOIN diet_types dt ON pd.diet_type_id = dt.id
        LEFT JOIN users u ON pd.assigned_by = u.id
        WHERE pd.admission_id = ?
        ORDER BY pd.created_at DESC
    ");
    $stmt->execute([$diet['admission_id']]);
    $dietHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate total charges
    $totalCharges = 0;
    foreach ($dietHistory as $historyItem) {
        if ($historyItem['is_chargeable']) {
            $startDate = new DateTime($historyItem['start_date']);
            $endDate = $historyItem['end_date'] ? new DateTime($historyItem['end_date']) : new DateTime();
            $days = $startDate->diff($endDate)->days + 1;
            $totalCharges += $days * $historyItem['charge_amount'];
        }
    }
    
    // Get meal delivery orders for this diet assignment
    $stmt = $pdo->prepare("
        SELECT do.*, 
               mt.meal_name, mt.meal_time,
               u1.full_name AS prepared_by_name,
               u2.full_name AS delivered_by_name,
               u3.full_name AS created_by_name
        FROM diet_orders do
        JOIN meal_types mt ON do.meal_type_id = mt.id
        LEFT JOIN users u1 ON do.prepared_by = u1.id
        LEFT JOIN users u2 ON do.delivered_by = u2.id
        LEFT JOIN users u3 ON do.created_by = u3.id
        WHERE do.patient_diet_id = ?
        ORDER BY do.order_date DESC, mt.meal_time DESC
    ");
    $stmt->execute([$diet_id]);
    $mealOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get food items for each order
    $orderItems = [];
    if (!empty($mealOrders)) {
        $orderIds = array_column($mealOrders, 'id');
        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
        $stmt = $pdo->prepare("
            SELECT doi.order_id, doi.quantity, ci.item_name, ci.unit
            FROM diet_order_items doi
            JOIN canteen_items ci ON doi.food_item_id = ci.id
            WHERE doi.order_id IN ($placeholders)
            ORDER BY ci.item_name
        ");
        $stmt->execute($orderIds);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($items as $item) {
            $orderItems[$item['order_id']][] = $item;
        }
    }
    
    // Get meal counts by status
    $mealStats = [
        'total' => count($mealOrders),
        'delivered' => 0,
        'pending' => 0,
        'prepared' => 0,
        'cancelled' => 0
    ];
    foreach ($mealOrders as $order) {
        $status = strtolower($order['preparation_status']);
        if (isset($mealStats[$status])) {
            $mealStats[$status]++;
        }
    }
    
} catch (Exception $e) {
    $_SESSION['error_message'] = 'Database error: ' . $e->getMessage();
    header('Location: index.php');
    exit;
}

$pageTitle = 'Diet Details - ' . $diet['full_name'];
?>

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fas fa-utensils text-success me-2"></i><?php echo htmlspecialchars($diet['full_name']); ?></h3>
        <p class="text-muted mb-0">
            UHID: <?php echo htmlspecialchars($diet['uhid']); ?> | 
            IP: <?php echo htmlspecialchars($diet['ip_number']); ?>
        </p>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-1"></i> Back to List
        </a>
        <?php if ($diet['status'] === 'Active'): ?>
        <a href="../orders/create.php?patient_diet_id=<?php echo $diet['id']; ?>&date=<?php echo date('Y-m-d'); ?>" class="btn btn-success">
            <i class="fas fa-plus me-1"></i> Create Order
        </a>
        <a href="edit.php?id=<?php echo $diet['id']; ?>" class="btn btn-primary">
            <i class="fas fa-edit me-1"></i> Edit
        </a>
        <?php endif; ?>
    </div>
</div>

<div class="row">
    <!-- Patient & Admission Info -->
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-user me-2"></i>Patient Information</h5>
            </div>
            <div class="card-body">
                <table class="table table-borderless mb-0">
                    <tr>
                        <th width="40%">Name:</th>
                        <td><?php echo htmlspecialchars($diet['full_name']); ?></td>
                    </tr>
                    <tr>
                        <th>UHID:</th>
                        <td><?php echo htmlspecialchars($diet['uhid']); ?></td>
                    </tr>
                    <tr>
                        <th>IP Number:</th>
                        <td><span class="badge bg-info"><?php echo htmlspecialchars($diet['ip_number']); ?></span></td>
                    </tr>
                    <tr>
                        <th>Ward/Bed:</th>
                        <td><?php echo htmlspecialchars($diet['ward_name'] ?? 'N/A'); ?> / <?php echo htmlspecialchars($diet['bed_number'] ?? 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <th>Phone:</th>
                        <td><?php echo htmlspecialchars($diet['phone'] ?? 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <th>Admitted:</th>
                        <td><?php echo $diet['admission_date'] ? date('d M Y', strtotime($diet['admission_date'])) : 'N/A'; ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Current Diet Info -->
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-utensils me-2"></i>Current Diet Assignment</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <th width="40%">Diet Type:</th>
                                <td><span class="badge bg-primary fs-6"><?php echo htmlspecialchars($diet['diet_name']); ?></span></td>
                            </tr>
                            <tr>
                                <th>Status:</th>
                                <td>
                                    <?php if ($diet['status'] === 'Active'): ?>
                                    <span class="badge bg-success fs-6">Active</span>
                                    <?php else: ?>
                                    <span class="badge bg-secondary fs-6">Stopped</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <th>Start Date:</th>
                                <td><?php echo date('d M Y', strtotime($diet['start_date'])); ?></td>
                            </tr>
                            <tr>
                                <th>End Date:</th>
                                <td><?php echo $diet['end_date'] ? date('d M Y', strtotime($diet['end_date'])) : '<span class="text-muted">Ongoing</span>'; ?></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <th width="40%">Chargeable:</th>
                                <td>
                                    <?php if ($diet['is_chargeable']): ?>
                                    <span class="badge bg-warning text-dark">Yes - Rs. <?php echo number_format($diet['charge_amount'], 2); ?>/day</span>
                                    <?php else: ?>
                                    <span class="badge bg-secondary">No</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <th>Assigned By:</th>
                                <td><?php echo htmlspecialchars($diet['assigned_by_name'] ?? 'N/A'); ?></td>
                            </tr>
                            <tr>
                                <th>Assigned On:</th>
                                <td><?php echo date('d M Y H:i', strtotime($diet['created_at'])); ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
                <?php if (!empty($diet['remarks'])): ?>
                <hr>
                <p class="mb-0"><strong>Remarks:</strong> <?php echo htmlspecialchars($diet['remarks']); ?></p>
                <?php endif; ?>
                <?php if (!empty($diet['diet_description'])): ?>
                <p class="mb-0 mt-2"><strong>Diet Description:</strong> <?php echo htmlspecialchars($diet['diet_description']); ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Diet History -->
<div class="card mb-4">
    <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-history me-2"></i>Diet History (This Admission)</h5>
        <span class="badge bg-light text-dark"><?php echo count($dietHistory); ?> record(s)</span>
    </div>
    <div class="card-body">
        <?php if (!empty($dietHistory)): ?>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Diet Type</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Duration</th>
                        <th>Charge</th>
                        <th>Status</th>
                        <th>Assigned By</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $rowNum = count($dietHistory);
                    foreach ($dietHistory as $history): 
                        $startDate = new DateTime($history['start_date']);
                        $endDate = $history['end_date'] ? new DateTime($history['end_date']) : new DateTime();
                        $days = $startDate->diff($endDate)->days + 1;
                        $charge = $history['is_chargeable'] ? $days * $history['charge_amount'] : 0;
                        $isCurrent = ($history['id'] == $diet_id);
                    ?>
                    <tr class="<?php echo $isCurrent ? 'table-primary' : ''; ?>">
                        <td><?php echo $rowNum--; ?></td>
                        <td>
                            <span class="badge bg-primary"><?php echo htmlspecialchars($history['diet_name']); ?></span>
                            <?php if ($isCurrent): ?>
                            <span class="badge bg-dark">Current View</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('d M Y', strtotime($history['start_date'])); ?></td>
                        <td><?php echo $history['end_date'] ? date('d M Y', strtotime($history['end_date'])) : '<span class="text-muted">Ongoing</span>'; ?></td>
                        <td><span class="badge bg-secondary"><?php echo $days; ?> day(s)</span></td>
                        <td>
                            <?php if ($history['is_chargeable']): ?>
                            <span class="text-success fw-bold">Rs. <?php echo number_format($charge, 2); ?></span>
                            <?php else: ?>
                            <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($history['status'] === 'Active'): ?>
                            <span class="badge bg-success">Active</span>
                            <?php else: ?>
                            <span class="badge bg-secondary">Stopped</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($history['assigned_by_name'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($history['remarks'] ?? '-'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="table-warning">
                    <tr>
                        <th colspan="5" class="text-end">Total Charges:</th>
                        <th colspan="4"><span class="text-success fw-bold fs-5">Rs. <?php echo number_format($totalCharges, 2); ?></span></th>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php else: ?>
        <p class="text-muted text-center mb-0">No diet history found.</p>
        <?php endif; ?>
    </div>
</div>

<!-- Meal Delivery History -->
<div class="card mb-4">
    <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-utensils me-2"></i>Meal Delivery History</h5>
        <div>
            <?php if ($diet['status'] === 'Active'): ?>
            <a href="../orders/create.php?patient_diet_id=<?php echo $diet_id; ?>&date=<?php echo date('Y-m-d'); ?>" class="btn btn-sm btn-success me-2">
                <i class="fa fa-plus me-1"></i> Create Order
            </a>
            <?php endif; ?>
            <span class="badge bg-success me-1" title="Delivered"><?php echo $mealStats['delivered']; ?> Delivered</span>
            <span class="badge bg-info me-1" title="Prepared"><?php echo $mealStats['prepared']; ?> Prepared</span>
            <span class="badge bg-secondary me-1" title="Pending"><?php echo $mealStats['pending']; ?> Pending</span>
            <span class="badge bg-danger" title="Cancelled"><?php echo $mealStats['cancelled']; ?> Cancelled</span>
        </div>
    </div>
    <div class="card-body">
        <?php if (!empty($mealOrders)): ?>
        <div class="table-responsive">
            <table class="table table-striped table-hover table-sm">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Meal</th>
                        <th>Time</th>
                        <th>Food Items</th>
                        <th>Status</th>
                        <th>Prepared By</th>
                        <th>Delivered By</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($mealOrders as $order): ?>
                    <tr>
                        <td><?php echo date('d M Y', strtotime($order['order_date'])); ?></td>
                        <td><span class="badge bg-primary"><?php echo htmlspecialchars($order['meal_name']); ?></span></td>
                        <td><?php echo date('h:i A', strtotime($order['meal_time'])); ?></td>
                        <td>
                            <?php if (!empty($orderItems[$order['id']])): ?>
                            <small>
                                <?php 
                                $itemList = array_map(function($item) {
                                    return htmlspecialchars($item['item_name']) . ' (' . $item['quantity'] . ' ' . htmlspecialchars($item['unit'] ?? '') . ')';
                                }, $orderItems[$order['id']]);
                                echo implode(', ', $itemList);
                                ?>
                            </small>
                            <?php else: ?>
                            <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php 
                            $statusClass = match($order['preparation_status']) {
                                'Delivered' => 'bg-success',
                                'Prepared' => 'bg-info',
                                'Pending' => 'bg-secondary',
                                'Cancelled' => 'bg-danger',
                                default => 'bg-secondary'
                            };
                            ?>
                            <span class="badge <?php echo $statusClass; ?>"><?php echo $order['preparation_status']; ?></span>
                        </td>
                        <td>
                            <?php echo htmlspecialchars($order['prepared_by_name'] ?? '-'); ?>
                            <?php if ($order['prepared_at']): ?>
                            <br><small class="text-muted"><?php echo date('d M h:i A', strtotime($order['prepared_at'])); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php echo htmlspecialchars($order['delivered_by_name'] ?? '-'); ?>
                            <?php if ($order['delivered_at']): ?>
                            <br><small class="text-muted"><?php echo date('d M h:i A', strtotime($order['delivered_at'])); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($order['preparation_status'] === 'Cancelled' && $order['cancel_reason']): ?>
                            <span class="text-danger" title="<?php echo htmlspecialchars($order['cancel_reason']); ?>">
                                <i class="fa fa-info-circle"></i> <?php echo htmlspecialchars(substr($order['cancel_reason'], 0, 20)); ?>...
                            </span>
                            <?php elseif ($order['special_instructions']): ?>
                            <small><?php echo htmlspecialchars($order['special_instructions']); ?></small>
                            <?php else: ?>
                            -
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="text-center py-4 text-muted">
            <i class="fas fa-bowl-food fa-3x mb-3"></i>
            <p class="mb-0">No meal orders recorded yet for this diet assignment.</p>
            <a href="../orders/create.php?patient_diet_id=<?php echo $diet_id; ?>&date=<?php echo date('Y-m-d'); ?>" class="btn btn-sm btn-primary mt-2">
                <i class="fa fa-plus me-1"></i> Create Meal Order
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Actions -->
<div class="card mb-4">
    <div class="card-body text-center">
        <a href="index.php" class="btn btn-secondary btn-lg me-2">
            <i class="fas fa-arrow-left me-1"></i> Back to List
        </a>
        <?php if ($diet['status'] === 'Active'): ?>
        <a href="../orders/create.php?patient_diet_id=<?php echo $diet['id']; ?>&date=<?php echo date('Y-m-d'); ?>" class="btn btn-success btn-lg me-2">
            <i class="fas fa-plus me-1"></i> Create Order
        </a>
        <a href="edit.php?id=<?php echo $diet['id']; ?>" class="btn btn-primary btn-lg me-2">
            <i class="fas fa-edit me-1"></i> Edit Diet
        </a>
        <?php endif; ?>
        <a href="print_report.php?admission_id=<?php echo $diet['admission_id']; ?>" class="btn btn-info btn-lg" target="_blank">
            <i class="fas fa-print me-1"></i> Print Report
        </a>
    </div>
</div>
