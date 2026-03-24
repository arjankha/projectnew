<?php
/**
 * Patient Diet Report (Printable)
 */
include '../../includes/initial.php';

if (!hasPermission('dietary.manage') && !hasPermission('dietary.access') && !hasPermission('admin.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$admission_id = $_GET['admission_id'] ?? 0;

if (!$admission_id) {
    $_SESSION['error_message'] = 'Invalid admission ID.';
    header('Location: index.php');
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Get admission details
    $stmt = $pdo->prepare("
        SELECT pa.*,
               p.full_name, p.patient_id AS uhid, p.phone, p.date_of_birth, p.gender, p.address,
               d.name AS ward_name,
               wb.bed_number
        FROM patient_admissions pa
        JOIN patients p ON pa.patient_id = p.id
        LEFT JOIN departments d ON pa.ward_id = d.id
        LEFT JOIN ward_beds wb ON pa.bed_id = wb.id
        WHERE pa.id = ?
    ");
    $stmt->execute([$admission_id]);
    $admission = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$admission) {
        $_SESSION['error_message'] = 'Admission not found.';
        header('Location: index.php');
        exit;
    }
    
    // Get all diet history for this admission
    $stmt = $pdo->prepare("
        SELECT pd.*, 
               dt.diet_name, dt.is_chargeable, dt.charge_amount, dt.description as diet_description,
               u.full_name AS assigned_by_name
        FROM patient_diets pd
        JOIN diet_types dt ON pd.diet_type_id = dt.id
        LEFT JOIN users u ON pd.assigned_by = u.id
        WHERE pd.admission_id = ?
        ORDER BY pd.start_date ASC, pd.created_at ASC
    ");
    $stmt->execute([$admission_id]);
    $dietHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate totals
    $totalDays = 0;
    $totalCharges = 0;
    $chargeableDetails = [];
    
    foreach ($dietHistory as $diet) {
        $startDate = new DateTime($diet['start_date']);
        $endDate = $diet['end_date'] ? new DateTime($diet['end_date']) : new DateTime();
        $days = $startDate->diff($endDate)->days + 1;
        $totalDays += $days;
        
        if ($diet['is_chargeable']) {
            $charge = $days * $diet['charge_amount'];
            $totalCharges += $charge;
            $chargeableDetails[] = [
                'diet_name' => $diet['diet_name'],
                'days' => $days,
                'rate' => $diet['charge_amount'],
                'amount' => $charge
            ];
        }
    }
    
    // Get hospital settings
    $hospitalName = getSetting('hospital_name', 'MyMediq Hospital');
    $hospitalAddress = getSetting('hospital_address', '');
    $hospitalPhone = getSetting('hospital_phone', '');
    
    // Get all meal orders for this admission
    $stmt = $pdo->prepare("
        SELECT do.*, 
               mt.meal_name, mt.meal_time,
               dt.diet_name,
               u1.full_name AS delivered_by_name
        FROM diet_orders do
        JOIN patient_diets pd ON do.patient_diet_id = pd.id
        JOIN meal_types mt ON do.meal_type_id = mt.id
        JOIN diet_types dt ON pd.diet_type_id = dt.id
        LEFT JOIN users u1 ON do.delivered_by = u1.id
        WHERE pd.admission_id = ?
        ORDER BY do.order_date DESC, mt.meal_time DESC
    ");
    $stmt->execute([$admission_id]);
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
    
    // Count meals by status
    $mealStats = ['total' => count($mealOrders), 'delivered' => 0, 'pending' => 0, 'prepared' => 0, 'cancelled' => 0];
    foreach ($mealOrders as $m) {
        $mealStats[strtolower($m['preparation_status'])]++;
    }
    
} catch (Exception $e) {
    $_SESSION['error_message'] = 'Database error: ' . $e->getMessage();
    header('Location: index.php');
    exit;
}

$pageTitle = 'Diet Report - ' . $admission['full_name'];
?>

<style>
@media print {
    /* Hide all navigation elements */
    .no-print, 
    .sidebar, 
    .main-header, 
    .logo-header,
    .nav-toggle,
    .topbar-toggler,
    .sidebar-logo { display: none !important; }
    
    /* Reset layout for print */
    body { background: white !important; margin: 0; padding: 0; }
    .wrapper { display: block !important; }
    .main-panel { 
        width: 100% !important; 
        margin: 0 !important; 
        padding: 0 !important;
        float: none !important;
    }
    .container, .container-fluid { 
        width: 100% !important; 
        max-width: 100% !important;
        padding: 0 !important; 
        margin: 0 !important;
    }
    
    /* Card styling */
    .card { 
        border: 1px solid #000 !important; 
        box-shadow: none !important;
        margin: 0 !important;
    }
    .table { font-size: 11px; }
    .table th, .table td { padding: 4px 8px !important; }
    
    /* Page settings */
    @page { margin: 10mm; }
}

@media screen {
    .print-only { display: none; }
}
</style>

<div class="d-flex align-items-center justify-content-between pt-2 pb-4 no-print">
    <div>
        <h3 class="fw-bold mb-1"><i class="fas fa-file-medical text-info me-2"></i>Diet Report</h3>
        <p class="text-muted mb-0"><?php echo htmlspecialchars($admission['full_name']); ?> - <?php echo htmlspecialchars($admission['ip_number']); ?></p>
    </div>
    <div>
        <a href="index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-1"></i> Back
        </a>
        <button onclick="window.print()" class="btn btn-primary">
            <i class="fas fa-print me-1"></i> Print Report
        </button>
    </div>
</div>

<!-- Report Content -->
<div class="card mb-4">
    <div class="card-body">
        <!-- Header -->
        <div class="text-center mb-4">
            <h2 class="mb-1"><?php echo htmlspecialchars($hospitalName); ?></h2>
            <?php if ($hospitalAddress): ?>
            <p class="mb-0"><?php echo htmlspecialchars($hospitalAddress); ?></p>
            <?php endif; ?>
            <?php if ($hospitalPhone): ?>
            <p class="mb-2">Phone: <?php echo htmlspecialchars($hospitalPhone); ?></p>
            <?php endif; ?>
            <h4 class="text-primary mt-3 mb-0"><u>PATIENT DIET REPORT</u></h4>
        </div>
        
        <!-- Patient Info -->
        <div class="row mb-4">
            <div class="col-md-6">
                <table class="table table-sm table-borderless">
                    <tr><th width="35%">Patient Name:</th><td><?php echo htmlspecialchars($admission['full_name']); ?></td></tr>
                    <tr><th>UHID:</th><td><?php echo htmlspecialchars($admission['uhid']); ?></td></tr>
                    <tr><th>IP Number:</th><td><strong><?php echo htmlspecialchars($admission['ip_number']); ?></strong></td></tr>
                    <tr><th>Gender / Age:</th><td><?php echo htmlspecialchars($admission['gender'] ?? 'N/A'); ?> / <?php 
                        if ($admission['date_of_birth']) {
                            $dob = new DateTime($admission['date_of_birth']);
                            echo $dob->diff(new DateTime())->y . ' years';
                        } else {
                            echo 'N/A';
                        }
                    ?></td></tr>
                </table>
            </div>
            <div class="col-md-6">
                <table class="table table-sm table-borderless">
                    <tr><th width="35%">Ward / Bed:</th><td><?php echo htmlspecialchars($admission['ward_name'] ?? 'N/A'); ?> / <?php echo htmlspecialchars($admission['bed_number'] ?? 'N/A'); ?></td></tr>
                    <tr><th>Admission Date:</th><td><?php echo date('d M Y', strtotime($admission['admission_date'])); ?></td></tr>
                    <tr><th>Phone:</th><td><?php echo htmlspecialchars($admission['phone'] ?? 'N/A'); ?></td></tr>
                    <tr><th>Report Date:</th><td><?php echo date('d M Y H:i'); ?></td></tr>
                </table>
            </div>
        </div>
        
        <hr>
        
        <!-- Diet History Table -->
        <h5 class="mb-3"><i class="fas fa-history me-2"></i>Diet Assignment History</h5>
        <?php if (!empty($dietHistory)): ?>
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>Diet Type</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Duration</th>
                        <th>Rate/Day</th>
                        <th>Total Charge</th>
                        <th>Status</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $rowNum = 1;
                    foreach ($dietHistory as $diet): 
                        $startDate = new DateTime($diet['start_date']);
                        $endDate = $diet['end_date'] ? new DateTime($diet['end_date']) : new DateTime();
                        $days = $startDate->diff($endDate)->days + 1;
                        $charge = $diet['is_chargeable'] ? $days * $diet['charge_amount'] : 0;
                    ?>
                    <tr>
                        <td><?php echo $rowNum++; ?></td>
                        <td><strong><?php echo htmlspecialchars($diet['diet_name']); ?></strong></td>
                        <td><?php echo date('d M Y', strtotime($diet['start_date'])); ?></td>
                        <td><?php echo $diet['end_date'] ? date('d M Y', strtotime($diet['end_date'])) : '<em>Ongoing</em>'; ?></td>
                        <td class="text-center"><?php echo $days; ?> day(s)</td>
                        <td class="text-end">
                            <?php if ($diet['is_chargeable']): ?>
                            Rs. <?php echo number_format($diet['charge_amount'], 2); ?>
                            <?php else: ?>
                            <span class="text-muted">Free</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <?php if ($diet['is_chargeable']): ?>
                            <strong>Rs. <?php echo number_format($charge, 2); ?></strong>
                            <?php else: ?>
                            <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($diet['status'] === 'Active'): ?>
                            <span class="badge bg-success">Active</span>
                            <?php else: ?>
                            <span class="badge bg-secondary">Stopped</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($diet['remarks'] ?? '-'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i>No diet assignments found for this admission.
        </div>
        <?php endif; ?>
        
        <hr>
        
        <!-- Billing Summary -->
        <h5 class="mb-3"><i class="fas fa-receipt me-2"></i>Billing Summary</h5>
        <div class="row">
            <div class="col-md-6">
                <table class="table table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th>Diet Type</th>
                            <th class="text-center">Days</th>
                            <th class="text-end">Rate</th>
                            <th class="text-end">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($chargeableDetails)): ?>
                        <?php foreach ($chargeableDetails as $detail): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($detail['diet_name']); ?></td>
                            <td class="text-center"><?php echo $detail['days']; ?></td>
                            <td class="text-end">Rs. <?php echo number_format($detail['rate'], 2); ?></td>
                            <td class="text-end">Rs. <?php echo number_format($detail['amount'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted">No chargeable diets</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                    <tfoot class="table-warning">
                        <tr>
                            <th colspan="3" class="text-end">Total Diet Charges:</th>
                            <th class="text-end fs-5">Rs. <?php echo number_format($totalCharges, 2); ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="col-md-6">
                <div class="card bg-light">
                    <div class="card-body">
                        <h6 class="card-title">Summary Statistics</h6>
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <td>Total Diet Assignments:</td>
                                <td class="text-end"><strong><?php echo count($dietHistory); ?></strong></td>
                            </tr>
                            <tr>
                                <td>Total Days:</td>
                                <td class="text-end"><strong><?php echo $totalDays; ?> days</strong></td>
                            </tr>
                            <tr>
                                <td>Chargeable Days:</td>
                                <td class="text-end"><strong><?php 
                                    $chargeableDays = 0;
                                    foreach ($chargeableDetails as $d) $chargeableDays += $d['days'];
                                    echo $chargeableDays;
                                ?> days</strong></td>
                            </tr>
                            <tr class="border-top">
                                <td class="fs-5">Total Amount:</td>
                                <td class="text-end fs-5 text-success"><strong>Rs. <?php echo number_format($totalCharges, 2); ?></strong></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <hr>
        
        <!-- Meal Delivery Summary -->
        <h5 class="mb-3"><i class="fas fa-utensils me-2"></i>Meal Delivery Summary</h5>
        <div class="row mb-3">
            <div class="col-12">
                <span class="badge bg-dark me-2">Total: <?php echo $mealStats['total']; ?> meals</span>
                <span class="badge bg-success me-2">Delivered: <?php echo $mealStats['delivered']; ?></span>
                <span class="badge bg-info me-2">Prepared: <?php echo $mealStats['prepared']; ?></span>
                <span class="badge bg-secondary me-2">Pending: <?php echo $mealStats['pending']; ?></span>
                <span class="badge bg-danger">Cancelled: <?php echo $mealStats['cancelled']; ?></span>
            </div>
        </div>
        <?php if (!empty($mealOrders)): ?>
        <div class="table-responsive">
            <table class="table table-bordered table-sm">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Meal</th>
                        <th>Food Items</th>
                        <th>Diet Type</th>
                        <th>Status</th>
                        <th>Delivered By</th>
                        <th>Delivered At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $mealNum = 1; foreach ($mealOrders as $order): ?>
                    <tr>
                        <td><?php echo $mealNum++; ?></td>
                        <td><?php echo date('d M Y', strtotime($order['order_date'])); ?></td>
                        <td><?php echo htmlspecialchars($order['meal_name']); ?> (<?php echo date('h:i A', strtotime($order['meal_time'])); ?>)</td>
                        <td>
                            <?php if (!empty($orderItems[$order['id']])): ?>
                            <small>
                                <?php 
                                $itemList = array_map(function($item) {
                                    return htmlspecialchars($item['item_name']) . ' (' . $item['quantity'] . ')';
                                }, $orderItems[$order['id']]);
                                echo implode(', ', $itemList);
                                ?>
                            </small>
                            <?php else: ?>
                            -
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($order['diet_name']); ?></td>
                        <td>
                            <?php if ($order['preparation_status'] === 'Delivered'): ?>
                            <span class="text-success">✓ Delivered</span>
                            <?php elseif ($order['preparation_status'] === 'Cancelled'): ?>
                            <span class="text-danger">✗ Cancelled</span>
                            <?php else: ?>
                            <?php echo $order['preparation_status']; ?>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($order['delivered_by_name'] ?? '-'); ?></td>
                        <td><?php echo $order['delivered_at'] ? date('d M h:i A', strtotime($order['delivered_at'])) : '-'; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <p class="text-muted">No meal orders recorded for this admission.</p>
        <?php endif; ?>
        
        <hr>
        
        <!-- Footer -->
        <div class="row mt-5">
            <div class="col-md-6">
                <p class="mb-0"><small>Generated on: <?php echo date('d M Y H:i:s'); ?></small></p>
                <p class="mb-0"><small>Generated by: <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'System'); ?></small></p>
            </div>
            <div class="col-md-6 text-end">
                <div style="border-top: 1px solid #000; width: 200px; display: inline-block; margin-top: 40px;">
                    <p class="mb-0 mt-2"><small>Authorized Signature</small></p>
                </div>
            </div>
        </div>
    </div>
</div>
