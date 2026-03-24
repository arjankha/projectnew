<?php
/**
 * Patient Diet Report - Standalone Print Version
 * Opens directly for printing without navigation/sidebar
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load only essential includes (no layout)
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/core/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/settings_helper.php';

if (!isLoggedIn()) {
    header('Location: ../../auth/login.php');
    exit;
}

if (!hasPermission('dietary.manage') && !hasPermission('dietary.access') && !hasPermission('admin.access')) {
    die('Access denied');
}

$admission_id = $_GET['admission_id'] ?? 0;

if (!$admission_id) {
    die('Invalid admission ID');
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
        die('Admission not found');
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
    $hospitalLogo = getSetting('hospital_logo', '');
    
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
        LIMIT 50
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
    $stmt = $pdo->prepare("
        SELECT do.preparation_status, COUNT(*) as cnt
        FROM diet_orders do
        JOIN patient_diets pd ON do.patient_diet_id = pd.id
        WHERE pd.admission_id = ?
        GROUP BY do.preparation_status
    ");
    $stmt->execute([$admission_id]);
    $statusCounts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    $mealStats = [
        'total' => array_sum($statusCounts),
        'delivered' => $statusCounts['Delivered'] ?? 0,
        'prepared' => $statusCounts['Prepared'] ?? 0,
        'pending' => $statusCounts['Pending'] ?? 0,
        'cancelled' => $statusCounts['Cancelled'] ?? 0
    ];

} catch (Exception $e) {
    die('Database error: ' . $e->getMessage());
}

// Calculate patient age
$patientAge = 'N/A';
if ($admission['date_of_birth']) {
    $dob = new DateTime($admission['date_of_birth']);
    $patientAge = $dob->diff(new DateTime())->y . ' yrs';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diet Report - <?php echo htmlspecialchars($admission['full_name']); ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: Arial, sans-serif; 
            font-size: 11px; 
            line-height: 1.4;
            color: #333;
            background: #fff;
        }
        .report-container {
            max-width: 210mm;
            margin: 0 auto;
            padding: 10mm;
        }
        
        /* Header */
        .report-header {
            text-align: center;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .hospital-name { font-size: 20px; font-weight: bold; margin-bottom: 3px; }
        .hospital-info { font-size: 10px; color: #555; }
        .report-title { 
            font-size: 16px; 
            font-weight: bold; 
            margin-top: 10px;
            text-decoration: underline;
        }
        
        /* Patient Info Box */
        .patient-info-box {
            display: flex;
            border: 1px solid #333;
            margin-bottom: 15px;
        }
        .patient-info-box .left, .patient-info-box .right {
            flex: 1;
            padding: 8px 12px;
        }
        .patient-info-box .left { border-right: 1px solid #333; }
        .info-row { display: flex; margin-bottom: 3px; }
        .info-label { width: 100px; font-weight: bold; }
        .info-value { flex: 1; }
        .ip-badge { 
            background: #333; 
            color: #fff; 
            padding: 2px 8px; 
            font-weight: bold;
        }
        
        /* Section Headers */
        .section-header {
            background: #333;
            color: #fff;
            padding: 5px 10px;
            font-weight: bold;
            margin: 15px 0 8px 0;
        }
        
        /* Tables */
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #999; padding: 4px 6px; text-align: left; }
        th { background: #f0f0f0; font-weight: bold; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-success { color: #198754; }
        .text-danger { color: #dc3545; }
        .text-muted { color: #6c757d; }
        
        /* Summary Box */
        .summary-box {
            display: flex;
            gap: 20px;
            margin-bottom: 15px;
        }
        .summary-table { flex: 1; }
        .summary-card {
            flex: 1;
            border: 1px solid #333;
            padding: 10px;
        }
        .summary-card h4 { margin-bottom: 8px; border-bottom: 1px solid #ccc; padding-bottom: 5px; }
        .total-row { background: #fff3cd; font-weight: bold; }
        .grand-total { font-size: 14px; color: #198754; }
        
        /* Stats Row */
        .meal-stats {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
        }
        .stat-badge {
            padding: 3px 10px;
            border: 1px solid #333;
            font-size: 10px;
        }
        .stat-badge.total { background: #333; color: #fff; }
        .stat-badge.delivered { background: #d4edda; }
        .stat-badge.pending { background: #e2e3e5; }
        .stat-badge.cancelled { background: #f8d7da; }
        
        /* Footer */
        .report-footer {
            margin-top: 30px;
            display: flex;
            justify-content: space-between;
            font-size: 10px;
        }
        .signature-line {
            width: 150px;
            border-top: 1px solid #333;
            text-align: center;
            padding-top: 5px;
            margin-top: 30px;
        }
        
        /* Print controls */
        .print-controls {
            position: fixed;
            top: 10px;
            right: 10px;
            z-index: 1000;
        }
        .print-controls button {
            padding: 10px 20px;
            font-size: 14px;
            cursor: pointer;
            border: none;
            border-radius: 4px;
            margin-left: 5px;
        }
        .btn-print { background: #0d6efd; color: #fff; }
        .btn-close { background: #6c757d; color: #fff; }
        
        /* Print styles */
        @media print {
            .print-controls { display: none !important; }
            body { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .report-container { padding: 0; max-width: 100%; }
            @page { margin: 10mm; size: A4 portrait; }
        }
    </style>
</head>
<body>
    <div class="print-controls">
        <button class="btn-print" onclick="window.print()">🖨 Print Report</button>
        <button class="btn-close" onclick="window.close()">✕ Close</button>
    </div>

    <div class="report-container">
        <!-- Header -->
        <div class="report-header">
            <div class="hospital-name"><?php echo htmlspecialchars($hospitalName); ?></div>
            <?php if ($hospitalAddress): ?>
            <div class="hospital-info"><?php echo htmlspecialchars($hospitalAddress); ?></div>
            <?php endif; ?>
            <?php if ($hospitalPhone): ?>
            <div class="hospital-info">Phone: <?php echo htmlspecialchars($hospitalPhone); ?></div>
            <?php endif; ?>
            <div class="report-title">PATIENT DIET REPORT</div>
        </div>
        
        <!-- Patient Information -->
        <div class="patient-info-box">
            <div class="left">
                <div class="info-row">
                    <span class="info-label">Patient Name:</span>
                    <span class="info-value"><strong><?php echo htmlspecialchars($admission['full_name']); ?></strong></span>
                </div>
                <div class="info-row">
                    <span class="info-label">UHID:</span>
                    <span class="info-value"><?php echo htmlspecialchars($admission['uhid']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">IP Number:</span>
                    <span class="info-value"><span class="ip-badge"><?php echo htmlspecialchars($admission['ip_number']); ?></span></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Gender / Age:</span>
                    <span class="info-value"><?php echo htmlspecialchars($admission['gender'] ?? 'N/A'); ?> / <?php echo $patientAge; ?></span>
                </div>
            </div>
            <div class="right">
                <div class="info-row">
                    <span class="info-label">Ward / Bed:</span>
                    <span class="info-value"><?php echo htmlspecialchars($admission['ward_name'] ?? 'N/A'); ?> / <?php echo htmlspecialchars($admission['bed_number'] ?? 'N/A'); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Admission:</span>
                    <span class="info-value"><?php echo date('d M Y', strtotime($admission['admission_date'])); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Phone:</span>
                    <span class="info-value"><?php echo htmlspecialchars($admission['phone'] ?? 'N/A'); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Report Date:</span>
                    <span class="info-value"><?php echo date('d M Y, h:i A'); ?></span>
                </div>
            </div>
        </div>
        
        <!-- Diet Assignment History -->
        <div class="section-header">📋 Diet Assignment History</div>
        <?php if (!empty($dietHistory)): ?>
        <table>
            <thead>
                <tr>
                    <th width="5%">#</th>
                    <th width="18%">Diet Type</th>
                    <th width="12%">Start Date</th>
                    <th width="12%">End Date</th>
                    <th width="10%" class="text-center">Days</th>
                    <th width="12%" class="text-right">Rate/Day</th>
                    <th width="12%" class="text-right">Amount</th>
                    <th width="8%">Status</th>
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
                    <td class="text-center"><?php echo $rowNum++; ?></td>
                    <td><strong><?php echo htmlspecialchars($diet['diet_name']); ?></strong></td>
                    <td><?php echo date('d M Y', strtotime($diet['start_date'])); ?></td>
                    <td><?php echo $diet['end_date'] ? date('d M Y', strtotime($diet['end_date'])) : '<em>Ongoing</em>'; ?></td>
                    <td class="text-center"><?php echo $days; ?></td>
                    <td class="text-right">
                        <?php echo $diet['is_chargeable'] ? 'Rs. ' . number_format($diet['charge_amount'], 2) : '<span class="text-muted">Free</span>'; ?>
                    </td>
                    <td class="text-right">
                        <?php echo $diet['is_chargeable'] ? '<strong>Rs. ' . number_format($charge, 2) . '</strong>' : '-'; ?>
                    </td>
                    <td><?php echo $diet['status'] === 'Active' ? '<span class="text-success">Active</span>' : 'Stopped'; ?></td>
                    <td><?php echo htmlspecialchars($diet['remarks'] ?? '-'); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p class="text-muted">No diet assignments found.</p>
        <?php endif; ?>
        
        <!-- Billing Summary -->
        <div class="section-header">💰 Billing Summary</div>
        <div class="summary-box">
            <div class="summary-table">
                <table>
                    <thead>
                        <tr>
                            <th>Diet Type</th>
                            <th class="text-center">Days</th>
                            <th class="text-right">Rate</th>
                            <th class="text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($chargeableDetails)): ?>
                        <?php foreach ($chargeableDetails as $detail): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($detail['diet_name']); ?></td>
                            <td class="text-center"><?php echo $detail['days']; ?></td>
                            <td class="text-right">Rs. <?php echo number_format($detail['rate'], 2); ?></td>
                            <td class="text-right">Rs. <?php echo number_format($detail['amount'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <tr><td colspan="4" class="text-center text-muted">No chargeable diets</td></tr>
                        <?php endif; ?>
                    </tbody>
                    <tfoot>
                        <tr class="total-row">
                            <th colspan="3" class="text-right">TOTAL DIET CHARGES:</th>
                            <th class="text-right grand-total">Rs. <?php echo number_format($totalCharges, 2); ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="summary-card">
                <h4>Summary Statistics</h4>
                <div class="info-row">
                    <span class="info-label">Diet Assignments:</span>
                    <span class="info-value"><strong><?php echo count($dietHistory); ?></strong></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Total Days:</span>
                    <span class="info-value"><strong><?php echo $totalDays; ?> days</strong></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Chargeable Days:</span>
                    <span class="info-value"><strong><?php 
                        $chargeableDays = 0;
                        foreach ($chargeableDetails as $d) $chargeableDays += $d['days'];
                        echo $chargeableDays;
                    ?> days</strong></span>
                </div>
                <hr style="margin: 8px 0;">
                <div class="info-row">
                    <span class="info-label">Total Amount:</span>
                    <span class="info-value grand-total"><strong>Rs. <?php echo number_format($totalCharges, 2); ?></strong></span>
                </div>
            </div>
        </div>
        
        <!-- Meal Delivery Summary -->
        <div class="section-header">🍽 Meal Delivery Summary</div>
        <div class="meal-stats">
            <span class="stat-badge total">Total: <?php echo $mealStats['total']; ?> meals</span>
            <span class="stat-badge delivered">✓ Delivered: <?php echo $mealStats['delivered']; ?></span>
            <span class="stat-badge">Prepared: <?php echo $mealStats['prepared']; ?></span>
            <span class="stat-badge pending">Pending: <?php echo $mealStats['pending']; ?></span>
            <span class="stat-badge cancelled">✗ Cancelled: <?php echo $mealStats['cancelled']; ?></span>
        </div>
        
        <?php if (!empty($mealOrders)): ?>
        <table>
            <thead>
                <tr>
                    <th width="4%">#</th>
                    <th width="10%">Date</th>
                    <th width="12%">Meal</th>
                    <th width="10%">Diet Type</th>
                    <th width="25%">Food Items</th>
                    <th width="10%">Status</th>
                    <th width="12%">Delivered By</th>
                    <th width="12%">Delivered At</th>
                </tr>
            </thead>
            <tbody>
                <?php $mealNum = 1; foreach ($mealOrders as $order): ?>
                <tr>
                    <td class="text-center"><?php echo $mealNum++; ?></td>
                    <td><?php echo date('d M Y', strtotime($order['order_date'])); ?></td>
                    <td><?php echo htmlspecialchars($order['meal_name']); ?> (<?php echo date('h:i A', strtotime($order['meal_time'])); ?>)</td>
                    <td><?php echo htmlspecialchars($order['diet_name']); ?></td>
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
                        <span style="color: #999;">Standard diet</span>
                        <?php endif; ?>
                    </td>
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
                    <td><?php echo $order['delivered_at'] ? date('d M, h:i A', strtotime($order['delivered_at'])) : '-'; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php if ($mealStats['total'] > 50): ?>
        <p class="text-muted" style="font-style: italic;">Showing latest 50 meals. Total meals: <?php echo $mealStats['total']; ?></p>
        <?php endif; ?>
        <?php else: ?>
        <p class="text-muted">No meal orders recorded.</p>
        <?php endif; ?>
        
        <!-- Footer -->
        <div class="report-footer">
            <div>
                <div>Generated on: <?php echo date('d M Y, h:i:s A'); ?></div>
                <div>Generated by: <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'System'); ?></div>
            </div>
            <div class="signature-line">
                Authorized Signature
            </div>
        </div>
    </div>
    
    <script>
        // Auto-print on load (optional - uncomment if desired)
        // window.onload = function() { window.print(); };
    </script>
</body>
</html>
