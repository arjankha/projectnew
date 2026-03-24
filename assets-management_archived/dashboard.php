<?php
/**
 * Unified Assets Dashboard - Comprehensive View
 * Uses products & product_items tables for all asset types (Medical, IT, General)
 */
include '../includes/initial.php';

try {
    $pdo = getDatabaseConnection();
    
    // Overall Statistics
    $stats = $pdo->query("
        SELECT 
            COUNT(*) as total_assets,
            SUM(CASE WHEN status = 'deployed' THEN 1 ELSE 0 END) as deployed,
            SUM(CASE WHEN status = 'in_stock' THEN 1 ELSE 0 END) as in_stock,
            SUM(CASE WHEN status = 'maintenance' OR status = 'repair' THEN 1 ELSE 0 END) as maintenance,
            SUM(CASE WHEN status = 'disposed' THEN 1 ELSE 0 END) as disposed,
            SUM(CASE WHEN status = 'lost' THEN 1 ELSE 0 END) as lost,
            SUM(CASE WHEN is_medical = 1 THEN 1 ELSE 0 END) as medical_count,
            SUM(CASE WHEN is_it = 1 THEN 1 ELSE 0 END) as it_count,
            SUM(CASE WHEN is_medical = 0 AND is_it = 0 THEN 1 ELSE 0 END) as general_count,
            SUM(CASE WHEN is_critical = 1 THEN 1 ELSE 0 END) as critical_count,
            SUM(purchase_price) as total_value,
            SUM(CASE WHEN working_status = 'working' THEN 1 ELSE 0 END) as working,
            SUM(CASE WHEN working_status = 'not_working' THEN 1 ELSE 0 END) as not_working,
            SUM(CASE WHEN condition_status = 'good' OR condition_status = 'excellent' THEN 1 ELSE 0 END) as good_condition,
            SUM(CASE WHEN condition_status = 'fair' THEN 1 ELSE 0 END) as fair_condition,
            SUM(CASE WHEN condition_status = 'poor' OR condition_status = 'damaged' THEN 1 ELSE 0 END) as poor_condition
        FROM product_items 
        WHERE deleted_at IS NULL
    ")->fetch();
    
    // Monthly acquisition trend (last 12 months)
    $monthly_acquisition = $pdo->query("
        SELECT 
            DATE_FORMAT(created_at, '%Y-%m') as month,
            DATE_FORMAT(created_at, '%b %Y') as month_label,
            COUNT(*) as count,
            SUM(purchase_price) as value
        FROM product_items 
        WHERE deleted_at IS NULL 
          AND created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month ASC
    ")->fetchAll();
    
    // Status distribution for pie chart
    $status_distribution = $pdo->query("
        SELECT status, COUNT(*) as count
        FROM product_items 
        WHERE deleted_at IS NULL
        GROUP BY status
        ORDER BY count DESC
    ")->fetchAll();
    
    // Warranty Alerts (expiring in 30 days or expired)
    $warranty_alerts = $pdo->query("
        SELECT pi.*, d.name as department_name,
               CASE 
                   WHEN warranty_end_date < CURDATE() THEN 'expired'
                   ELSE 'expiring'
               END as alert_type,
               DATEDIFF(warranty_end_date, CURDATE()) as days_remaining
        FROM product_items pi
        LEFT JOIN departments d ON pi.department_id = d.id
        WHERE pi.deleted_at IS NULL 
          AND pi.warranty_end_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
          AND pi.warranty_end_date IS NOT NULL
        ORDER BY pi.warranty_end_date
        LIMIT 10
    ")->fetchAll();
    
    // Calibration Alerts (medical equipment)
    $calibration_alerts = $pdo->query("
        SELECT pi.*, d.name as department_name,
               CASE 
                   WHEN calibration_due_date < CURDATE() THEN 'overdue'
                   ELSE 'due_soon'
               END as alert_type,
               DATEDIFF(calibration_due_date, CURDATE()) as days_remaining
        FROM product_items pi
        LEFT JOIN departments d ON pi.department_id = d.id
        WHERE pi.deleted_at IS NULL 
          AND pi.is_medical = 1
          AND pi.calibration_due_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
          AND pi.calibration_due_date IS NOT NULL
        ORDER BY pi.calibration_due_date
        LIMIT 10
    ")->fetchAll();
    
    // AMC Alerts
    $amc_alerts = $pdo->query("
        SELECT pi.*, d.name as department_name,
               DATEDIFF(amc_end_date, CURDATE()) as days_remaining
        FROM product_items pi
        LEFT JOIN departments d ON pi.department_id = d.id
        WHERE pi.deleted_at IS NULL 
          AND pi.amc_status = 'active'
          AND pi.amc_end_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
          AND pi.amc_end_date IS NOT NULL
        ORDER BY pi.amc_end_date
        LIMIT 10
    ")->fetchAll();
    
    // Department-wise breakdown with more details
    $dept_stats = $pdo->query("
        SELECT d.name as department_name, d.short_name, d.id as dept_id,
               COUNT(pi.id) as asset_count,
               SUM(CASE WHEN pi.is_medical = 1 THEN 1 ELSE 0 END) as medical,
               SUM(CASE WHEN pi.is_it = 1 THEN 1 ELSE 0 END) as it,
               SUM(CASE WHEN pi.is_medical = 0 AND pi.is_it = 0 THEN 1 ELSE 0 END) as general,
               SUM(pi.purchase_price) as total_value,
               SUM(CASE WHEN pi.working_status = 'not_working' THEN 1 ELSE 0 END) as not_working
        FROM departments d
        LEFT JOIN product_items pi ON d.id = pi.department_id AND pi.deleted_at IS NULL
        WHERE d.deleted_at IS NULL
        GROUP BY d.id, d.name, d.short_name
        HAVING asset_count > 0
        ORDER BY asset_count DESC
        LIMIT 10
    ")->fetchAll();
    
    // Category-wise breakdown
    $category_stats = $pdo->query("
        SELECT pc.name as category_name, pc.color, pc.id as cat_id,
               COUNT(pi.id) as asset_count,
               SUM(pi.purchase_price) as total_value,
               SUM(CASE WHEN pi.status = 'deployed' THEN 1 ELSE 0 END) as deployed,
               SUM(CASE WHEN pi.working_status = 'not_working' THEN 1 ELSE 0 END) as not_working
        FROM product_categories pc
        LEFT JOIN products p ON pc.id = p.category_id
        LEFT JOIN product_items pi ON p.id = pi.product_id AND pi.deleted_at IS NULL
        WHERE pc.deleted_at IS NULL
        GROUP BY pc.id, pc.name, pc.color
        HAVING asset_count > 0
        ORDER BY asset_count DESC
    ")->fetchAll();
    
    // Assets needing attention (breakdowns)
    $attention_assets = $pdo->query("
        SELECT pi.*, d.name as department_name,
               CASE 
                   WHEN pi.working_status = 'not_working' THEN 'Not Working'
                   WHEN pi.status = 'repair' THEN 'Under Repair'
                   WHEN pi.status = 'maintenance' THEN 'Maintenance'
                   WHEN pi.condition_status = 'poor' THEN 'Poor Condition'
                   WHEN pi.condition_status = 'damaged' THEN 'Damaged'
                   ELSE 'Needs Review'
               END as attention_reason,
               CASE 
                   WHEN pi.working_status = 'not_working' THEN 'danger'
                   WHEN pi.status = 'repair' THEN 'warning'
                   WHEN pi.status = 'maintenance' THEN 'info'
                   WHEN pi.condition_status IN ('poor', 'damaged') THEN 'secondary'
                   ELSE 'dark'
               END as badge_class
        FROM product_items pi
        LEFT JOIN departments d ON pi.department_id = d.id
        WHERE pi.deleted_at IS NULL 
          AND (pi.working_status = 'not_working' 
               OR pi.status IN ('repair', 'maintenance')
               OR pi.condition_status IN ('poor', 'damaged'))
        ORDER BY 
            CASE WHEN pi.working_status = 'not_working' THEN 1
                 WHEN pi.status = 'repair' THEN 2
                 WHEN pi.status = 'maintenance' THEN 3
                 ELSE 4 END,
            pi.updated_at DESC
        LIMIT 15
    ")->fetchAll();
    
    // Value by asset type
    $value_by_type = $pdo->query("
        SELECT 
            SUM(CASE WHEN is_medical = 1 THEN purchase_price ELSE 0 END) as medical_value,
            SUM(CASE WHEN is_it = 1 THEN purchase_price ELSE 0 END) as it_value,
            SUM(CASE WHEN is_medical = 0 AND is_it = 0 THEN purchase_price ELSE 0 END) as general_value
        FROM product_items 
        WHERE deleted_at IS NULL
    ")->fetch();
    
    // Floor/Location wise distribution
    $floor_stats = $pdo->query("
        SELECT f.floor_name, f.id as floor_id, f.building,
               COUNT(pi.id) as asset_count,
               SUM(pi.purchase_price) as total_value
        FROM floors f
        LEFT JOIN product_items pi ON f.id = pi.floor_id AND pi.deleted_at IS NULL
        WHERE f.is_active = 1
        GROUP BY f.id, f.floor_name, f.building
        HAVING asset_count > 0
        ORDER BY asset_count DESC
        LIMIT 8
    ")->fetchAll();
    
    // Breakdown summary counts
    $breakdown_summary = $pdo->query("
        SELECT 
            SUM(CASE WHEN working_status = 'not_working' THEN 1 ELSE 0 END) as total_not_working,
            SUM(CASE WHEN status = 'repair' THEN 1 ELSE 0 END) as under_repair,
            SUM(CASE WHEN status = 'maintenance' THEN 1 ELSE 0 END) as under_maintenance,
            SUM(CASE WHEN condition_status IN ('poor', 'damaged') THEN 1 ELSE 0 END) as poor_condition
        FROM product_items 
        WHERE deleted_at IS NULL
    ")->fetch();
    
    // Age analysis
    $age_analysis = $pdo->query("
        SELECT 
            SUM(CASE WHEN purchase_date >= DATE_SUB(CURDATE(), INTERVAL 1 YEAR) THEN 1 ELSE 0 END) as under_1_year,
            SUM(CASE WHEN purchase_date >= DATE_SUB(CURDATE(), INTERVAL 3 YEAR) AND purchase_date < DATE_SUB(CURDATE(), INTERVAL 1 YEAR) THEN 1 ELSE 0 END) as one_to_3_years,
            SUM(CASE WHEN purchase_date >= DATE_SUB(CURDATE(), INTERVAL 5 YEAR) AND purchase_date < DATE_SUB(CURDATE(), INTERVAL 3 YEAR) THEN 1 ELSE 0 END) as three_to_5_years,
            SUM(CASE WHEN purchase_date < DATE_SUB(CURDATE(), INTERVAL 5 YEAR) THEN 1 ELSE 0 END) as over_5_years,
            SUM(CASE WHEN purchase_date IS NULL THEN 1 ELSE 0 END) as unknown_age
        FROM product_items 
        WHERE deleted_at IS NULL
    ")->fetch();
    
    // Count alerts
    $total_alerts = count($warranty_alerts) + count($calibration_alerts) + count($amc_alerts);
    
    // Total breakdowns count
    $total_breakdowns = ($breakdown_summary['total_not_working'] ?? 0) + 
                        ($breakdown_summary['under_repair'] ?? 0) + 
                        ($breakdown_summary['under_maintenance'] ?? 0);
    
} catch (Exception $e) {
    $error_message = "Error: " . $e->getMessage();
    $stats = [
        'total_assets' => 0, 'deployed' => 0, 'in_stock' => 0, 'maintenance' => 0,
        'disposed' => 0, 'lost' => 0, 'medical_count' => 0, 'it_count' => 0, 'general_count' => 0,
        'critical_count' => 0, 'total_value' => 0, 'working' => 0, 'not_working' => 0,
        'good_condition' => 0, 'fair_condition' => 0, 'poor_condition' => 0
    ];
    $warranty_alerts = $calibration_alerts = $amc_alerts = [];
    $dept_stats = $category_stats = $attention_assets = $floor_stats = [];
    $monthly_acquisition = $status_distribution = [];
    $value_by_type = ['medical_value' => 0, 'it_value' => 0, 'general_value' => 0];
    $breakdown_summary = ['total_not_working' => 0, 'under_repair' => 0, 'under_maintenance' => 0, 'poor_condition' => 0];
    $age_analysis = ['under_1_year' => 0, 'one_to_3_years' => 0, 'three_to_5_years' => 0, 'over_5_years' => 0, 'unknown_age' => 0];
    $total_alerts = $total_breakdowns = 0;
}

// Prepare chart data
$monthLabels = array_column($monthly_acquisition, 'month_label');
$monthCounts = array_column($monthly_acquisition, 'count');
$monthValues = array_map(function($v) { return round($v/1000, 1); }, array_column($monthly_acquisition, 'value'));

$statusLabels = array_map('ucfirst', array_column($status_distribution, 'status'));
$statusCounts = array_column($status_distribution, 'count');
?>

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">Assets Dashboard</h3>
        <h6 class="op-7 mb-2">Comprehensive overview of all organizational assets</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="index.php" class="btn btn-secondary btn-round me-2">
            <i class="fas fa-list me-2"></i>Asset List
        </a>
        <a href="add-asset.php" class="btn btn-primary btn-round">
            <i class="fas fa-plus me-2"></i>Add Asset
        </a>
    </div>
</div>

<?php if (isset($error_message)): ?>
<div class="alert alert-danger"><?= $error_message ?></div>
<?php endif; ?>

<!-- Primary Stats Row -->
<div class="row">
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-primary bubble-shadow-small">
                            <i class="fas fa-boxes"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Total Assets</p>
                            <h4 class="card-title"><?= number_format($stats['total_assets'] ?? 0) ?></h4>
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
                            <p class="card-category">Deployed</p>
                            <h4 class="card-title"><?= number_format($stats['deployed'] ?? 0) ?></h4>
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
                        <div class="icon-big text-center icon-danger bubble-shadow-small">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Breakdowns</p>
                            <h4 class="card-title"><?= number_format($total_breakdowns) ?></h4>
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
                        <div class="icon-big text-center icon-secondary bubble-shadow-small">
                            <i class="fas fa-rupee-sign"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Total Value</p>
                            <h4 class="card-title">₨<?= number_format($stats['total_value'] ?? 0) ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Asset Type & Status Stats -->
<div class="row">
    <div class="col-sm-6 col-md-2">
        <div class="card card-stats card-round">
            <div class="card-body py-3">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-danger bubble-shadow-small">
                            <i class="fas fa-heartbeat"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Medical</p>
                            <h4 class="card-title"><?= number_format($stats['medical_count'] ?? 0) ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-2">
        <div class="card card-stats card-round">
            <div class="card-body py-3">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-info bubble-shadow-small">
                            <i class="fas fa-laptop"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">IT Equipment</p>
                            <h4 class="card-title"><?= number_format($stats['it_count'] ?? 0) ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-2">
        <div class="card card-stats card-round">
            <div class="card-body py-3">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-dark bubble-shadow-small">
                            <i class="fas fa-building"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">General</p>
                            <h4 class="card-title"><?= number_format($stats['general_count'] ?? 0) ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-2">
        <div class="card card-stats card-round">
            <div class="card-body py-3">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-warning bubble-shadow-small">
                            <i class="fas fa-warehouse"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">In Stock</p>
                            <h4 class="card-title"><?= number_format($stats['in_stock'] ?? 0) ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-2">
        <div class="card card-stats card-round">
            <div class="card-body py-3">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-warning bubble-shadow-small">
                            <i class="fas fa-bell"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Alerts</p>
                            <h4 class="card-title"><?= number_format($total_alerts) ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-2">
        <div class="card card-stats card-round">
            <div class="card-body py-3">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-danger bubble-shadow-small">
                            <i class="fas fa-star"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Critical</p>
                            <h4 class="card-title"><?= number_format($stats['critical_count'] ?? 0) ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row">
    <!-- Asset Acquisition Trend -->
    <div class="col-md-8">
        <div class="card card-round">
            <div class="card-header">
                <div class="card-head-row">
                    <div class="card-title">
                        <i class="fas fa-chart-line me-2 text-primary"></i>Asset Acquisition Trend (Last 12 Months)
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="chart-container" style="min-height: 280px;">
                    <canvas id="acquisitionChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Asset Status Distribution -->
    <div class="col-md-4">
        <div class="card card-round">
            <div class="card-header">
                <div class="card-title">
                    <i class="fas fa-chart-pie me-2 text-info"></i>Status Distribution
                </div>
            </div>
            <div class="card-body">
                <div class="chart-container" style="min-height: 200px;">
                    <canvas id="statusChart"></canvas>
                </div>
                <div class="mt-3">
                    <?php foreach ($status_distribution as $idx => $status): ?>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span><i class="fas fa-circle me-2" style="font-size: 8px;"></i><?= ucfirst($status['status']) ?></span>
                        <span class="badge badge-secondary"><?= $status['count'] ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Breakdown Analysis Row -->
<div class="row">
    <!-- Breakdown Summary Cards -->
    <div class="col-md-3">
        <div class="card card-round bg-danger text-white">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="me-3">
                        <i class="fas fa-times-circle fa-3x opacity-75"></i>
                    </div>
                    <div>
                        <h2 class="mb-0"><?= number_format($breakdown_summary['total_not_working'] ?? 0) ?></h2>
                        <p class="mb-0 opacity-75">Not Working</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-round bg-warning">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="me-3">
                        <i class="fas fa-wrench fa-3x opacity-75"></i>
                    </div>
                    <div>
                        <h2 class="mb-0"><?= number_format($breakdown_summary['under_repair'] ?? 0) ?></h2>
                        <p class="mb-0 opacity-75">Under Repair</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-round bg-info text-white">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="me-3">
                        <i class="fas fa-tools fa-3x opacity-75"></i>
                    </div>
                    <div>
                        <h2 class="mb-0"><?= number_format($breakdown_summary['under_maintenance'] ?? 0) ?></h2>
                        <p class="mb-0 opacity-75">Maintenance</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-round bg-secondary text-white">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="me-3">
                        <i class="fas fa-exclamation fa-3x opacity-75"></i>
                    </div>
                    <div>
                        <h2 class="mb-0"><?= number_format($breakdown_summary['poor_condition'] ?? 0) ?></h2>
                        <p class="mb-0 opacity-75">Poor Condition</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Main Content Row -->
<div class="row">
    <!-- Assets Needing Attention -->
    <div class="col-md-8">
        <div class="card card-round">
            <div class="card-header">
                <div class="card-head-row">
                    <div class="card-title">
                        <i class="fas fa-exclamation-circle me-2 text-danger"></i>Assets Needing Attention
                    </div>
                    <div class="card-tools">
                        <span class="badge badge-danger"><?= count($attention_assets) ?> Issues</span>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>Asset Code</th>
                                <th>Name</th>
                                <th>Department</th>
                                <th>Type</th>
                                <th>Issue</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($attention_assets)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4">
                                    <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                    <p class="text-muted mb-0">All assets are operational</p>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($attention_assets as $asset): ?>
                            <tr>
                                <td>
                                    <a href="view-asset.php?id=<?= $asset['id'] ?>" class="fw-bold text-primary">
                                        <?= htmlspecialchars($asset['item_code']) ?>
                                    </a>
                                </td>
                                <td><?= htmlspecialchars($asset['name']) ?></td>
                                <td><small class="text-muted"><?= htmlspecialchars($asset['department_name'] ?? 'N/A') ?></small></td>
                                <td>
                                    <?php if ($asset['is_medical']): ?>
                                    <span class="badge badge-danger">Medical</span>
                                    <?php elseif ($asset['is_it']): ?>
                                    <span class="badge badge-info">IT</span>
                                    <?php else: ?>
                                    <span class="badge badge-secondary">General</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge badge-<?= $asset['badge_class'] ?>"><?= $asset['attention_reason'] ?></span></td>
                                <td class="text-center">
                                    <a href="view-asset.php?id=<?= $asset['id'] ?>" class="btn btn-primary btn-sm btn-round" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="edit-asset.php?id=<?= $asset['id'] ?>" class="btn btn-warning btn-sm btn-round" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Alerts Panel -->
    <div class="col-md-4">
        <!-- Warranty Alerts -->
        <div class="card card-round mb-3">
            <div class="card-header py-2">
                <div class="card-head-row">
                    <div class="card-title">
                        <i class="fas fa-shield-alt me-2 text-warning"></i>Warranty Alerts
                    </div>
                    <span class="badge badge-warning"><?= count($warranty_alerts) ?></span>
                </div>
            </div>
            <div class="card-body p-0" style="max-height: 180px; overflow-y: auto;">
                <ul class="list-group list-group-flush">
                    <?php if (empty($warranty_alerts)): ?>
                    <li class="list-group-item text-center py-3">
                        <i class="fas fa-check-circle text-success"></i>
                        <small class="text-muted ms-2">No warranty alerts</small>
                    </li>
                    <?php else: ?>
                    <?php foreach ($warranty_alerts as $alert): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center py-2">
                        <div>
                            <a href="view-asset.php?id=<?= $alert['id'] ?>" class="fw-bold"><?= htmlspecialchars($alert['item_code']) ?></a>
                            <br><small class="text-muted"><?= htmlspecialchars(substr($alert['name'], 0, 25)) ?><?= strlen($alert['name']) > 25 ? '...' : '' ?></small>
                        </div>
                        <span class="badge badge-<?= $alert['alert_type'] == 'expired' ? 'danger' : 'warning' ?>">
                            <?= $alert['days_remaining'] < 0 ? abs($alert['days_remaining']) . 'd ago' : $alert['days_remaining'] . 'd left' ?>
                        </span>
                    </li>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </div>

        <!-- Calibration Alerts -->
        <div class="card card-round mb-3">
            <div class="card-header py-2">
                <div class="card-head-row">
                    <div class="card-title">
                        <i class="fas fa-crosshairs me-2 text-info"></i>Calibration Due
                    </div>
                    <span class="badge badge-info"><?= count($calibration_alerts) ?></span>
                </div>
            </div>
            <div class="card-body p-0" style="max-height: 180px; overflow-y: auto;">
                <ul class="list-group list-group-flush">
                    <?php if (empty($calibration_alerts)): ?>
                    <li class="list-group-item text-center py-3">
                        <i class="fas fa-check-circle text-success"></i>
                        <small class="text-muted ms-2">No calibration due</small>
                    </li>
                    <?php else: ?>
                    <?php foreach ($calibration_alerts as $alert): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center py-2">
                        <div>
                            <a href="view-asset.php?id=<?= $alert['id'] ?>" class="fw-bold"><?= htmlspecialchars($alert['item_code']) ?></a>
                            <br><small class="text-muted"><?= htmlspecialchars(substr($alert['name'], 0, 25)) ?><?= strlen($alert['name']) > 25 ? '...' : '' ?></small>
                        </div>
                        <span class="badge badge-<?= $alert['alert_type'] == 'overdue' ? 'danger' : 'info' ?>">
                            <?= $alert['days_remaining'] < 0 ? abs($alert['days_remaining']) . 'd overdue' : $alert['days_remaining'] . 'd left' ?>
                        </span>
                    </li>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </div>

        <!-- AMC Alerts -->
        <div class="card card-round">
            <div class="card-header py-2">
                <div class="card-head-row">
                    <div class="card-title">
                        <i class="fas fa-file-contract me-2 text-success"></i>AMC Expiring
                    </div>
                    <span class="badge badge-success"><?= count($amc_alerts) ?></span>
                </div>
            </div>
            <div class="card-body p-0" style="max-height: 150px; overflow-y: auto;">
                <ul class="list-group list-group-flush">
                    <?php if (empty($amc_alerts)): ?>
                    <li class="list-group-item text-center py-3">
                        <i class="fas fa-check-circle text-success"></i>
                        <small class="text-muted ms-2">No AMC alerts</small>
                    </li>
                    <?php else: ?>
                    <?php foreach ($amc_alerts as $alert): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center py-2">
                        <div>
                            <a href="view-asset.php?id=<?= $alert['id'] ?>" class="fw-bold"><?= htmlspecialchars($alert['item_code']) ?></a>
                            <br><small class="text-muted"><?= htmlspecialchars(substr($alert['name'], 0, 25)) ?><?= strlen($alert['name']) > 25 ? '...' : '' ?></small>
                        </div>
                        <span class="badge badge-warning"><?= $alert['days_remaining'] ?>d left</span>
                    </li>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Analysis Row -->
<div class="row">
    <!-- Asset Age Analysis -->
    <div class="col-md-4">
        <div class="card card-round">
            <div class="card-header">
                <div class="card-title">
                    <i class="fas fa-calendar-alt me-2 text-primary"></i>Asset Age Analysis
                </div>
            </div>
            <div class="card-body">
                <div class="chart-container" style="min-height: 200px;">
                    <canvas id="ageChart"></canvas>
                </div>
                <div class="mt-3">
                    <div class="d-flex justify-content-between mb-2">
                        <span><span class="badge bg-success me-1">&nbsp;</span> Under 1 Year</span>
                        <span class="fw-bold"><?= $age_analysis['under_1_year'] ?? 0 ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span><span class="badge bg-info me-1">&nbsp;</span> 1-3 Years</span>
                        <span class="fw-bold"><?= $age_analysis['one_to_3_years'] ?? 0 ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span><span class="badge bg-warning me-1">&nbsp;</span> 3-5 Years</span>
                        <span class="fw-bold"><?= $age_analysis['three_to_5_years'] ?? 0 ?></span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span><span class="badge bg-danger me-1">&nbsp;</span> Over 5 Years</span>
                        <span class="fw-bold"><?= $age_analysis['over_5_years'] ?? 0 ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Asset Value by Type -->
    <div class="col-md-4">
        <div class="card card-round">
            <div class="card-header">
                <div class="card-title">
                    <i class="fas fa-rupee-sign me-2 text-success"></i>Value by Asset Type
                </div>
            </div>
            <div class="card-body">
                <div class="chart-container" style="min-height: 200px;">
                    <canvas id="valueChart"></canvas>
                </div>
                <div class="mt-3">
                    <div class="d-flex justify-content-between mb-2">
                        <span><i class="fas fa-heartbeat text-danger me-2"></i>Medical</span>
                        <span class="fw-bold">₨<?= number_format($value_by_type['medical_value'] ?? 0) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span><i class="fas fa-laptop text-info me-2"></i>IT Equipment</span>
                        <span class="fw-bold">₨<?= number_format($value_by_type['it_value'] ?? 0) ?></span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span><i class="fas fa-building text-secondary me-2"></i>General</span>
                        <span class="fw-bold">₨<?= number_format($value_by_type['general_value'] ?? 0) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Working Condition Analysis -->
    <div class="col-md-4">
        <div class="card card-round">
            <div class="card-header">
                <div class="card-title">
                    <i class="fas fa-cogs me-2 text-info"></i>Condition Analysis
                </div>
            </div>
            <div class="card-body">
                <div class="chart-container" style="min-height: 200px;">
                    <canvas id="conditionChart"></canvas>
                </div>
                <div class="mt-3">
                    <div class="d-flex justify-content-between mb-2">
                        <span><span class="badge bg-success me-1">&nbsp;</span> Good/Excellent</span>
                        <span class="fw-bold"><?= $stats['good_condition'] ?? 0 ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span><span class="badge bg-warning me-1">&nbsp;</span> Fair</span>
                        <span class="fw-bold"><?= $stats['fair_condition'] ?? 0 ?></span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span><span class="badge bg-danger me-1">&nbsp;</span> Poor/Damaged</span>
                        <span class="fw-bold"><?= $stats['poor_condition'] ?? 0 ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Department & Category Distribution -->
<div class="row">
    <!-- Department Breakdown -->
    <div class="col-md-6">
        <div class="card card-round">
            <div class="card-header">
                <div class="card-head-row">
                    <div class="card-title">
                        <i class="fas fa-building me-2 text-primary"></i>Assets by Department
                    </div>
                </div>
            </div>
            <div class="card-body">
                <?php if (!empty($dept_stats)): ?>
                <?php 
                $maxDeptCount = max(array_column($dept_stats, 'asset_count'));
                foreach ($dept_stats as $dept): 
                    $percentage = $maxDeptCount > 0 ? ($dept['asset_count'] / $maxDeptCount) * 100 : 0;
                ?>
                <div class="d-flex justify-content-between mb-1">
                    <span>
                        <a href="index.php?department=<?= $dept['dept_id'] ?>"><?= htmlspecialchars($dept['department_name']) ?></a>
                        <?php if ($dept['not_working'] > 0): ?>
                        <span class="badge badge-danger ms-1" title="Not Working"><?= $dept['not_working'] ?></span>
                        <?php endif; ?>
                    </span>
                    <span class="fw-bold"><?= $dept['asset_count'] ?></span>
                </div>
                <div class="progress mb-3" style="height: 6px;">
                    <div class="progress-bar bg-primary" style="width: <?= $percentage ?>%"></div>
                </div>
                <?php endforeach; ?>
                <?php else: ?>
                <p class="text-muted text-center">No department data</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Category Breakdown -->
    <div class="col-md-6">
        <div class="card card-round">
            <div class="card-header">
                <div class="card-head-row">
                    <div class="card-title">
                        <i class="fas fa-tags me-2 text-info"></i>Assets by Category
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if (!empty($category_stats)): ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>Category</th>
                                <th class="text-center">Count</th>
                                <th class="text-center">Deployed</th>
                                <th class="text-end">Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($category_stats as $cat): ?>
                            <tr>
                                <td>
                                    <span class="badge me-2" style="background-color: <?= $cat['color'] ?: '#6c757d' ?>">&nbsp;</span>
                                    <a href="index.php?category=<?= $cat['cat_id'] ?>"><?= htmlspecialchars($cat['category_name']) ?></a>
                                </td>
                                <td class="text-center"><span class="badge badge-secondary"><?= $cat['asset_count'] ?></span></td>
                                <td class="text-center"><span class="badge badge-success"><?= $cat['deployed'] ?? 0 ?></span></td>
                                <td class="text-end"><small>₨<?= number_format($cat['total_value'] ?? 0) ?></small></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="p-3 text-center">
                    <p class="text-muted mb-0">No category data</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Floor Distribution -->
<?php if (!empty($floor_stats)): ?>
<div class="row">
    <div class="col-12">
        <div class="card card-round">
            <div class="card-header">
                <div class="card-title">
                    <i class="fas fa-layer-group me-2 text-secondary"></i>Assets by Floor/Location
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach ($floor_stats as $floor): ?>
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="card bg-light">
                            <div class="card-body py-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-0"><?= htmlspecialchars($floor['floor_name']) ?></h6>
                                        <small class="text-muted"><?= htmlspecialchars($floor['building'] ?? 'Main Building') ?></small>
                                    </div>
                                    <div class="text-end">
                                        <h4 class="mb-0 text-primary"><?= $floor['asset_count'] ?></h4>
                                        <small class="text-muted">assets</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Chart.js Scripts -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Acquisition Trend Chart
    var acquisitionCtx = document.getElementById('acquisitionChart');
    if (acquisitionCtx) {
        new Chart(acquisitionCtx.getContext('2d'), {
            type: 'line',
            data: {
                labels: <?= json_encode($monthLabels) ?>,
                datasets: [{
                    label: 'Assets Added',
                    data: <?= json_encode($monthCounts) ?>,
                    borderColor: '#1572E8',
                    backgroundColor: 'rgba(21, 114, 232, 0.1)',
                    fill: true,
                    tension: 0.4,
                    yAxisID: 'y'
                }, {
                    label: 'Value (K)',
                    data: <?= json_encode($monthValues) ?>,
                    borderColor: '#31CE36',
                    backgroundColor: 'transparent',
                    borderDash: [5, 5],
                    tension: 0.4,
                    yAxisID: 'y1'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { intersect: false, mode: 'index' },
                plugins: { legend: { position: 'top' } },
                scales: {
                    y: { type: 'linear', display: true, position: 'left', beginAtZero: true },
                    y1: { type: 'linear', display: true, position: 'right', beginAtZero: true, grid: { drawOnChartArea: false } }
                }
            }
        });
    }
    
    // Status Distribution Chart
    var statusCtx = document.getElementById('statusChart');
    if (statusCtx) {
        new Chart(statusCtx.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($statusLabels) ?>,
                datasets: [{
                    data: <?= json_encode($statusCounts) ?>,
                    backgroundColor: ['#31CE36', '#1572E8', '#FFAD46', '#F25961', '#6861CE', '#48ABF7', '#6c757d']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } }
            }
        });
    }
    
    // Age Analysis Chart
    var ageCtx = document.getElementById('ageChart');
    if (ageCtx) {
        new Chart(ageCtx.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: ['Under 1 Year', '1-3 Years', '3-5 Years', 'Over 5 Years'],
                datasets: [{
                    data: [
                        <?= $age_analysis['under_1_year'] ?? 0 ?>,
                        <?= $age_analysis['one_to_3_years'] ?? 0 ?>,
                        <?= $age_analysis['three_to_5_years'] ?? 0 ?>,
                        <?= $age_analysis['over_5_years'] ?? 0 ?>
                    ],
                    backgroundColor: ['#31CE36', '#48ABF7', '#FFAD46', '#F25961']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } }
            }
        });
    }
    
    // Value by Type Chart
    var valueCtx = document.getElementById('valueChart');
    if (valueCtx) {
        new Chart(valueCtx.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: ['Medical', 'IT Equipment', 'General'],
                datasets: [{
                    data: [
                        <?= $value_by_type['medical_value'] ?? 0 ?>,
                        <?= $value_by_type['it_value'] ?? 0 ?>,
                        <?= $value_by_type['general_value'] ?? 0 ?>
                    ],
                    backgroundColor: ['#F25961', '#48ABF7', '#6c757d']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } }
            }
        });
    }
    
    // Condition Chart
    var conditionCtx = document.getElementById('conditionChart');
    if (conditionCtx) {
        new Chart(conditionCtx.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: ['Good/Excellent', 'Fair', 'Poor/Damaged'],
                datasets: [{
                    data: [
                        <?= $stats['good_condition'] ?? 0 ?>,
                        <?= $stats['fair_condition'] ?? 0 ?>,
                        <?= $stats['poor_condition'] ?? 0 ?>
                    ],
                    backgroundColor: ['#31CE36', '#FFAD46', '#F25961']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } }
            }
        });
    }
});
</script>
