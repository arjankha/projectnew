<?php
/**
 * Dietary Management - Reports
 * Dashboard summaries and reports
 */
include '../../includes/initial.php';

if (!hasPermission('dietary.access') && !hasPermission('dietary.manage') && !hasPermission('admin.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$error_message = '';
$date_from = $_GET['from'] ?? date('Y-m-01');
$date_to = $_GET['to'] ?? date('Y-m-d');

try {
    $pdo = getDatabaseConnection();
    
    // ========================================
    // Dietitian Dashboard Queries
    // ========================================
    
    // Total Active Diet Patients
    $stmt = $pdo->query("
        SELECT COUNT(DISTINCT patient_id) AS count
        FROM patient_diets
        WHERE status = 'Active'
    ");
    $activeDietPatients = $stmt->fetchColumn() ?: 0;
    
    // Diet Type Distribution
    $stmt = $pdo->query("
        SELECT 
            dt.diet_name,
            dt.is_chargeable,
            dt.charge_amount,
            COUNT(pd.id) AS patient_count
        FROM diet_types dt
        LEFT JOIN patient_diets pd ON dt.id = pd.diet_type_id AND pd.status = 'Active'
        WHERE dt.status = 1
        GROUP BY dt.id, dt.diet_name, dt.is_chargeable, dt.charge_amount
        ORDER BY patient_count DESC
    ");
    $dietDistribution = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // ========================================
    // Kitchen Dashboard Queries
    // ========================================
    
    // Today's Orders Summary
    $stmt = $pdo->query("
        SELECT 
            preparation_status,
            COUNT(*) AS order_count
        FROM diet_orders
        WHERE order_date = CURDATE()
        GROUP BY preparation_status
    ");
    $todayOrders = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $todayOrders[$row['preparation_status']] = $row['order_count'];
    }
    
    $todayTotal = array_sum($todayOrders);
    $todayPending = $todayOrders['Pending'] ?? 0;
    $todayPrepared = $todayOrders['Prepared'] ?? 0;
    $todayDelivered = $todayOrders['Delivered'] ?? 0;
    $todayCancelled = $todayOrders['Cancelled'] ?? 0;
    
    // ========================================
    // Period Reports
    // ========================================
    
    // Orders by Date Range
    $stmt = $pdo->prepare("
        SELECT 
            order_date,
            COUNT(*) AS total_orders,
            SUM(CASE WHEN preparation_status = 'Delivered' THEN 1 ELSE 0 END) AS delivered,
            SUM(CASE WHEN preparation_status = 'Cancelled' THEN 1 ELSE 0 END) AS cancelled
        FROM diet_orders
        WHERE order_date BETWEEN ? AND ?
        GROUP BY order_date
        ORDER BY order_date DESC
    ");
    $stmt->execute([$date_from, $date_to]);
    $ordersByDate = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Orders by Ward
    $stmt = $pdo->prepare("
        SELECT 
            COALESCE(d.name, 'Unknown') AS ward_name,
            COUNT(*) AS order_count
        FROM diet_orders do
        JOIN patient_diets pd ON do.patient_diet_id = pd.id
        LEFT JOIN patient_admissions pa ON pd.admission_id = pa.id
        LEFT JOIN departments d ON pa.ward_id = d.id
        WHERE do.order_date BETWEEN ? AND ?
        GROUP BY d.id, d.name
        ORDER BY order_count DESC
    ");
    $stmt->execute([$date_from, $date_to]);
    $ordersByWard = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Orders by Diet Type
    $stmt = $pdo->prepare("
        SELECT 
            dt.diet_name,
            dt.is_chargeable,
            dt.charge_amount,
            COUNT(*) AS order_count,
            SUM(CASE WHEN dt.is_chargeable = 1 THEN dt.charge_amount ELSE 0 END) AS total_charges
        FROM diet_orders do
        JOIN patient_diets pd ON do.patient_diet_id = pd.id
        JOIN diet_types dt ON pd.diet_type_id = dt.id
        WHERE do.order_date BETWEEN ? AND ?
        GROUP BY dt.id, dt.diet_name, dt.is_chargeable, dt.charge_amount
        ORDER BY order_count DESC
    ");
    $stmt->execute([$date_from, $date_to]);
    $ordersByDiet = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Orders by Meal Type
    $stmt = $pdo->prepare("
        SELECT 
            mt.meal_name,
            COUNT(*) AS order_count
        FROM diet_orders do
        JOIN meal_types mt ON do.meal_type_id = mt.id
        WHERE do.order_date BETWEEN ? AND ?
        GROUP BY mt.id, mt.meal_name
        ORDER BY mt.meal_time
    ");
    $stmt->execute([$date_from, $date_to]);
    $ordersByMeal = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $error_message = 'Database error: ' . $e->getMessage();
    $dietDistribution = [];
    $ordersByDate = [];
    $ordersByWard = [];
    $ordersByDiet = [];
    $ordersByMeal = [];
}

$pageTitle = 'Dietary Reports';
?>

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-chart-bar me-2 text-info"></i>Dietary Reports
        </h3>
        <h6 class="op-7 mb-2">Dashboard summaries and analytics</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="../index.php" class="btn btn-secondary btn-round">
            <i class="fa fa-arrow-left me-2"></i>Back
        </a>
    </div>
</div>

<?php if ($error_message): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Today's Summary -->
<div class="row mb-4">
    <div class="col-12">
        <h5 class="text-muted mb-3"><i class="fas fa-calendar-day me-2"></i>Today's Summary (<?php echo date('d M Y'); ?>)</h5>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-primary bubble-shadow-small">
                            <i class="fas fa-clipboard-list"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Total Orders</p>
                            <h4 class="card-title"><?php echo number_format($todayTotal); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-warning bubble-shadow-small">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Pending</p>
                            <h4 class="card-title"><?php echo number_format($todayPending); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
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
                            <p class="card-category">Delivered</p>
                            <h4 class="card-title"><?php echo number_format($todayDelivered); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-secondary bubble-shadow-small">
                            <i class="fas fa-user-injured"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Active Diets</p>
                            <h4 class="card-title"><?php echo number_format($activeDietPatients); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Date Range Filter -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">From Date</label>
                <input type="date" name="from" class="form-control" value="<?php echo $date_from; ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">To Date</label>
                <input type="date" name="to" class="form-control" value="<?php echo $date_to; ?>">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary">
                    <i class="fa fa-filter me-1"></i>Apply Filter
                </button>
            </div>
        </form>
    </div>
</div>

<div class="row">
    <!-- Diet Type Distribution -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><i class="fas fa-chart-pie me-2"></i>Diet Type Distribution</h4>
            </div>
            <div class="card-body">
                <?php if (!empty($dietDistribution)): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Diet Type</th>
                                <th>Patients</th>
                                <th>Charge/Day</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($dietDistribution as $diet): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($diet['diet_name']); ?></td>
                                <td>
                                    <span class="badge bg-primary"><?php echo $diet['patient_count']; ?></span>
                                </td>
                                <td>
                                    <?php if ($diet['is_chargeable']): ?>
                                    Rs. <?php echo number_format($diet['charge_amount'], 2); ?>
                                    <?php else: ?>
                                    <span class="text-muted">Free</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="text-muted text-center">No data available</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Orders by Meal -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><i class="fas fa-utensils me-2"></i>Orders by Meal Type</h4>
            </div>
            <div class="card-body">
                <?php if (!empty($ordersByMeal)): ?>
                <div class="chart-container" style="height: 250px;">
                    <canvas id="mealChart"></canvas>
                </div>
                <?php else: ?>
                <p class="text-muted text-center">No data available</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <!-- Orders by Ward -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><i class="fas fa-building me-2"></i>Orders by Ward</h4>
            </div>
            <div class="card-body">
                <?php if (!empty($ordersByWard)): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Ward</th>
                                <th>Orders</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ordersByWard as $ward): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ward['ward_name']); ?></td>
                                <td>
                                    <div class="progress" style="height: 20px;">
                                        <?php 
                                        $maxOrders = max(array_column($ordersByWard, 'order_count'));
                                        $percentage = $maxOrders > 0 ? ($ward['order_count'] / $maxOrders) * 100 : 0;
                                        ?>
                                        <div class="progress-bar bg-info" style="width: <?php echo $percentage; ?>%">
                                            <?php echo $ward['order_count']; ?>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="text-muted text-center">No data available</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Orders by Diet Type -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><i class="fas fa-salad me-2"></i>Orders by Diet Type</h4>
            </div>
            <div class="card-body">
                <?php if (!empty($ordersByDiet)): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Diet Type</th>
                                <th>Orders</th>
                                <th>Charges</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $totalCharges = 0;
                            foreach ($ordersByDiet as $diet): 
                                $totalCharges += $diet['total_charges'];
                            ?>
                            <tr>
                                <td>
                                    <?php echo htmlspecialchars($diet['diet_name']); ?>
                                    <?php if ($diet['is_chargeable']): ?>
                                    <span class="badge bg-success ms-1"><i class="fas fa-rupee-sign"></i></span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $diet['order_count']; ?></td>
                                <td>Rs. <?php echo number_format($diet['total_charges'], 2); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th colspan="2">Total Charges</th>
                                <th>Rs. <?php echo number_format($totalCharges, 2); ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <?php else: ?>
                <p class="text-muted text-center">No data available</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Daily Orders Table -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><i class="fas fa-calendar-alt me-2"></i>Daily Orders Summary</h4>
            </div>
            <div class="card-body">
                <?php if (!empty($ordersByDate)): ?>
                <div class="table-responsive">
                    <table class="table table-hover" id="dailyOrdersTable">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Total Orders</th>
                                <th>Delivered</th>
                                <th>Cancelled</th>
                                <th>Delivery Rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ordersByDate as $day): ?>
                            <tr>
                                <td><?php echo date('d M Y (D)', strtotime($day['order_date'])); ?></td>
                                <td><?php echo $day['total_orders']; ?></td>
                                <td><span class="text-success"><?php echo $day['delivered']; ?></span></td>
                                <td><span class="text-danger"><?php echo $day['cancelled']; ?></span></td>
                                <td>
                                    <?php 
                                    $rate = $day['total_orders'] > 0 ? ($day['delivered'] / $day['total_orders']) * 100 : 0;
                                    ?>
                                    <div class="progress" style="height: 20px; width: 100px;">
                                        <div class="progress-bar bg-success" style="width: <?php echo $rate; ?>%">
                                            <?php echo number_format($rate, 0); ?>%
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="text-muted text-center">No orders in selected date range</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($ordersByMeal)): ?>
<script src="<?php echo asset('js/plugin/chart.js/chart.min.js'); ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Meal Chart
    var mealData = <?php echo json_encode($ordersByMeal); ?>;
    var ctx = document.getElementById('mealChart').getContext('2d');
    
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: mealData.map(m => m.meal_name),
            datasets: [{
                label: 'Orders',
                data: mealData.map(m => parseInt(m.order_count)),
                backgroundColor: ['#3498db', '#2ecc71', '#f1c40f', '#e74c3c'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });
    
    // Initialize DataTable
    if ($('#dailyOrdersTable tbody tr').length > 0) {
        $('#dailyOrdersTable').DataTable({
            pageLength: 10,
            order: [[0, 'desc']]
        });
    }
});
</script>
<?php endif; ?>
