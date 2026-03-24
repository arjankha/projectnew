<?php
/**
 * Dietary & Nutrition Management - Dashboard
 * Manual workflow - scalable for future automation
 */
include '../includes/initial.php';

// Check permission
if (!hasPermission('dietary.access') && !hasPermission('kitchen.access') && !hasPermission('admin.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

try {
    $pdo = getDatabaseConnection();
    
    // Check if tables exist - if not, show setup message
    $tablesExist = true;
    try {
        $pdo->query("SELECT 1 FROM diet_types LIMIT 1");
    } catch (Exception $e) {
        $tablesExist = false;
    }
    
    $stats = [];
    
    if ($tablesExist) {
        // Dietitian stats - Active diet patients
        $stmt = $pdo->query("SELECT COUNT(DISTINCT patient_id) AS count FROM patient_diets WHERE status = 'Active'");
        $stats['active_patients'] = $stmt->fetchColumn() ?: 0;
        
        // Diet type distribution
        $stmt = $pdo->query("
            SELECT dt.diet_name, COUNT(pd.id) AS patient_count
            FROM diet_types dt
            LEFT JOIN patient_diets pd ON dt.id = pd.diet_type_id AND pd.status = 'Active'
            WHERE dt.status = 1
            GROUP BY dt.id, dt.diet_name
            ORDER BY patient_count DESC
        ");
        $dietDistribution = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Kitchen stats - Today's orders
        $stmt = $pdo->query("SELECT COUNT(*) FROM diet_orders WHERE order_date = CURDATE()");
        $stats['today_orders'] = $stmt->fetchColumn() ?: 0;
        
        // Pending orders
        $stmt = $pdo->query("SELECT COUNT(*) FROM diet_orders WHERE order_date = CURDATE() AND preparation_status = 'Pending'");
        $stats['pending_orders'] = $stmt->fetchColumn() ?: 0;
        
        // Prepared orders
        $stmt = $pdo->query("SELECT COUNT(*) FROM diet_orders WHERE order_date = CURDATE() AND preparation_status = 'Prepared'");
        $stats['prepared_orders'] = $stmt->fetchColumn() ?: 0;
        
        // Delivered orders
        $stmt = $pdo->query("SELECT COUNT(*) FROM diet_orders WHERE order_date = CURDATE() AND preparation_status = 'Delivered'");
        $stats['delivered_orders'] = $stmt->fetchColumn() ?: 0;
        
        // Master data counts
        $stmt = $pdo->query("SELECT COUNT(*) FROM diet_types WHERE status = 1");
        $stats['diet_types'] = $stmt->fetchColumn() ?: 0;
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM meal_types WHERE status = 1");
        $stats['meal_types'] = $stmt->fetchColumn() ?: 0;
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM canteen_items WHERE status = 1");
        $stats['food_items'] = $stmt->fetchColumn() ?: 0;
        
        // Recent orders
        $stmt = $pdo->query("
            SELECT do.*, mt.meal_name, dt.diet_name, p.full_name, p.patient_id AS uhid
            FROM diet_orders do
            JOIN patient_diets pd ON do.patient_diet_id = pd.id
            JOIN diet_types dt ON pd.diet_type_id = dt.id
            JOIN patients p ON pd.patient_id = p.id
            JOIN meal_types mt ON do.meal_type_id = mt.id
            ORDER BY do.created_at DESC
            LIMIT 10
        ");
        $recentOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
} catch (Exception $e) {
    $error_message = 'Database error: ' . $e->getMessage();
    $tablesExist = false;
}

$pageTitle = 'Dietary Management';
?>

<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-utensils me-2 text-success"></i>Dietary & Nutrition Management
        </h3>
        <h6 class="op-7 mb-2">Manage patient diets, meal orders, and kitchen operations</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="orders/create.php" class="btn btn-success btn-round me-2">
            <i class="fa fa-plus me-2"></i>Create Order
        </a>
        <a href="patient-diets/index.php" class="btn btn-primary btn-round">
            <i class="fa fa-user-md me-2"></i>Patient Diets
        </a>
    </div>
</div>

<?php if ($success_message): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($error_message): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if (!$tablesExist): ?>
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fas fa-database fa-4x text-warning mb-4"></i>
                <h4>Database Setup Required</h4>
                <p class="text-muted mb-4">The dietary management tables need to be created before using this module.</p>
                <p>Run the SQL file: <code>database/dietary_management_setup.sql</code></p>
                <a href="#" class="btn btn-primary mt-3" onclick="alert('Please run the SQL file from phpMyAdmin or MySQL command line.')">
                    <i class="fas fa-cog me-2"></i>Setup Instructions
                </a>
            </div>
        </div>
    </div>
</div>
<?php else: ?>

<!-- Stats Cards -->
<div class="row">
    <!-- Active Diet Patients -->
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-success bubble-shadow-small">
                            <i class="fas fa-user-injured"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Active Diets</p>
                            <h4 class="card-title"><?php echo number_format($stats['active_patients']); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Today's Orders -->
    <div class="col-sm-6 col-md-3">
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
                            <p class="card-category">Today's Orders</p>
                            <h4 class="card-title"><?php echo number_format($stats['today_orders']); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Pending Orders -->
    <div class="col-sm-6 col-md-3">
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
                            <h4 class="card-title"><?php echo number_format($stats['pending_orders']); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Delivered Orders -->
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-info bubble-shadow-small">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Delivered</p>
                            <h4 class="card-title"><?php echo number_format($stats['delivered_orders']); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Access Cards -->
<div class="row">
    <!-- Master Data -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><i class="fas fa-cogs me-2"></i>Master Data</h4>
                <small class="text-muted float-end">
                    <a href="../canteen-management/index.php" class="text-info">Go to Canteen <i class="fas fa-external-link-alt"></i></a>
                </small>
            </div>
            <div class="card-body">
                <div class="list-group list-group-flush">
                    <a href="../canteen-management/diet-types/index.php" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-salad me-2 text-success"></i>Diet Types</span>
                        <span class="badge bg-success rounded-pill"><?php echo $stats['diet_types']; ?></span>
                    </a>
                    <a href="../canteen-management/meal-types/index.php" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-clock me-2 text-info"></i>Meal Types</span>
                        <span class="badge bg-info rounded-pill"><?php echo $stats['meal_types']; ?></span>
                    </a>
                    <a href="../canteen-management/food-items/index.php" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-carrot me-2 text-warning"></i>Food Items</span>
                        <span class="badge bg-warning rounded-pill"><?php echo $stats['food_items']; ?></span>
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Operations -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><i class="fas fa-tasks me-2"></i>Operations</h4>
            </div>
            <div class="card-body">
                <div class="list-group list-group-flush">
                    <a href="patient-diets/index.php" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-user-md me-2 text-primary"></i>Patient Diet Assignment</span>
                        <span class="badge bg-primary rounded-pill"><?php echo $stats['active_patients']; ?> Active</span>
                    </a>
                    <a href="orders/index.php" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-clipboard-list me-2 text-success"></i>Diet Orders</span>
                        <span class="badge bg-warning rounded-pill"><?php echo $stats['pending_orders']; ?> Pending</span>
                    </a>
                    <a href="kitchen/index.php" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-fire me-2 text-danger"></i>Kitchen View</span>
                        <i class="fas fa-chevron-right text-muted"></i>
                    </a>
                    <a href="reports/index.php" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-chart-bar me-2 text-info"></i>Reports</span>
                        <i class="fas fa-chevron-right text-muted"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Diet Distribution Chart & Recent Orders -->
<div class="row">
    <!-- Diet Distribution -->
    <div class="col-md-5">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><i class="fas fa-chart-pie me-2"></i>Diet Distribution</h4>
            </div>
            <div class="card-body">
                <?php if (!empty($dietDistribution)): ?>
                <div class="chart-container" style="height: 300px;">
                    <canvas id="dietChart"></canvas>
                </div>
                <?php else: ?>
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-chart-pie fa-3x mb-3"></i>
                    <p>No active patient diets</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Recent Orders -->
    <div class="col-md-7">
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0"><i class="fas fa-history me-2"></i>Recent Orders</h4>
                    <a href="orders/index.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if (!empty($recentOrders)): ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Patient</th>
                                <th>Diet</th>
                                <th>Meal</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentOrders as $order): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($order['full_name']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($order['uhid']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($order['diet_name']); ?></td>
                                <td><?php echo htmlspecialchars($order['meal_name']); ?></td>
                                <td><?php echo date('d M Y', strtotime($order['order_date'])); ?></td>
                                <td>
                                    <?php
                                    $statusClass = [
                                        'Pending' => 'warning',
                                        'Prepared' => 'info',
                                        'Delivered' => 'success',
                                        'Cancelled' => 'danger'
                                    ];
                                    $class = $statusClass[$order['preparation_status']] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?php echo $class; ?>"><?php echo $order['preparation_status']; ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-clipboard-list fa-3x mb-3"></i>
                    <p>No orders yet</p>
                    <a href="orders/create.php" class="btn btn-success">Create First Order</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($dietDistribution)): ?>
<script src="<?php echo asset('js/plugin/chart.js/chart.min.js'); ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var ctx = document.getElementById('dietChart').getContext('2d');
    var dietData = <?php echo json_encode($dietDistribution); ?>;
    
    var labels = dietData.map(d => d.diet_name);
    var values = dietData.map(d => parseInt(d.patient_count));
    
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: values,
                backgroundColor: [
                    '#2ecc71', '#3498db', '#f1c40f', '#e74c3c', 
                    '#9b59b6', '#1abc9c', '#e67e22', '#34495e'
                ],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 10,
                        usePointStyle: true
                    }
                }
            }
        }
    });
});
</script>
<?php endif; ?>

<?php endif; ?>
