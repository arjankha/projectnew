<?php
/**
 * Resource Management Dashboard
 * Comprehensive overview with stats, charts, alerts
 */
include '../../includes/initial.php';

$pdo = getDatabaseConnection();

// Check permission
if (!hasPermission('resource_management.access') && !hasPermission('admin.access')) {
    http_response_code(403);
    include '../../403.php';
    exit;
}

// Get comprehensive statistics
try {
    // Total Items Statistics
    $stats = $pdo->query("
        SELECT 
            COUNT(*) as total_items,
            SUM(CASE WHEN pi.status = 'deployed' THEN 1 ELSE 0 END) as deployed,
            SUM(CASE WHEN pi.status = 'in_stock' THEN 1 ELSE 0 END) as in_stock,
            SUM(CASE WHEN pi.status = 'maintenance' THEN 1 ELSE 0 END) as in_maintenance,
            SUM(CASE WHEN pi.status = 'repair' THEN 1 ELSE 0 END) as in_repair,
            SUM(CASE WHEN pi.status = 'disposed' THEN 1 ELSE 0 END) as disposed,
            SUM(CASE WHEN pi.working_status = 'working' THEN 1 ELSE 0 END) as working,
            SUM(CASE WHEN pi.working_status = 'not_working' THEN 1 ELSE 0 END) as not_working,
            SUM(CASE WHEN pi.is_critical = 1 THEN 1 ELSE 0 END) as critical_items,
            SUM(CASE WHEN p.is_medical = 1 THEN 1 ELSE 0 END) as medical_items,
            SUM(CASE WHEN p.is_it = 1 THEN 1 ELSE 0 END) as it_items,
            SUM(CASE WHEN p.is_fixed_asset = 1 THEN 1 ELSE 0 END) as fixed_assets,
            SUM(COALESCE(pi.purchase_price, 0)) as total_value,
            SUM(COALESCE(pi.book_value, 0)) as total_book_value
        FROM product_items pi
        LEFT JOIN products p ON pi.product_id = p.id
        WHERE pi.deleted_at IS NULL
    ")->fetch();

    // Warranty Alerts
    $warrantyAlerts = $pdo->query("
        SELECT 
            SUM(CASE WHEN warranty_end_date < CURDATE() THEN 1 ELSE 0 END) as expired,
            SUM(CASE WHEN warranty_end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as expiring_30
        FROM product_items WHERE deleted_at IS NULL AND warranty_end_date IS NOT NULL
    ")->fetch();

    // Calibration Alerts
    $calibrationAlerts = $pdo->query("
        SELECT 
            SUM(CASE WHEN calibration_due_date < CURDATE() THEN 1 ELSE 0 END) as overdue,
            SUM(CASE WHEN calibration_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as due_30
        FROM product_items WHERE deleted_at IS NULL AND calibration_due_date IS NOT NULL
    ")->fetch();

    // AMC Alerts
    $amcAlerts = $pdo->query("
        SELECT 
            SUM(CASE WHEN amc_end_date < CURDATE() THEN 1 ELSE 0 END) as expired,
            SUM(CASE WHEN amc_end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as expiring_30
        FROM product_items WHERE deleted_at IS NULL AND amc_end_date IS NOT NULL
    ")->fetch();

    // Active Breakdowns
    $breakdownStats = $pdo->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) as reported,
            SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
            SUM(CASE WHEN priority = 'critical' AND status NOT IN ('resolved', 'cancelled') THEN 1 ELSE 0 END) as critical
        FROM product_breakdowns
    ")->fetch();

    // Active Loans
    $loanStats = $pdo->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN loan_status = 'requested' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN loan_status = 'approved' THEN 1 ELSE 0 END) as active,
            SUM(CASE WHEN loan_status = 'approved' AND expected_return_date < CURDATE() THEN 1 ELSE 0 END) as overdue
        FROM product_loans
    ")->fetch();

    // Pending Maintenance
    $maintenanceStats = $pdo->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN next_maintenance_date >= CURDATE() THEN 1 ELSE 0 END) as scheduled,
            SUM(CASE WHEN next_maintenance_date < CURDATE() THEN 1 ELSE 0 END) as overdue
        FROM preventive_maintenance WHERE deleted_at IS NULL
    ")->fetch();

    // Items by Department (Top 10)
    $deptStats = $pdo->query("
        SELECT d.name as department, d.short_name,
               COUNT(pi.id) as item_count,
               SUM(COALESCE(pi.purchase_price, 0)) as total_value,
               SUM(CASE WHEN pi.working_status = 'working' THEN 1 ELSE 0 END) as working,
               SUM(CASE WHEN pi.is_critical = 1 THEN 1 ELSE 0 END) as critical
        FROM departments d
        LEFT JOIN product_items pi ON d.id = pi.department_id AND pi.deleted_at IS NULL
        WHERE d.deleted_at IS NULL AND d.type = 'department'
        GROUP BY d.id, d.name, d.short_name
        HAVING item_count > 0
        ORDER BY item_count DESC
        LIMIT 10
    ")->fetchAll();

    // Items by Category (Top 10)
    $categoryStats = $pdo->query("
        SELECT pc.name as category, COUNT(pi.id) as item_count
        FROM product_categories pc
        LEFT JOIN products p ON pc.id = p.category_id
        LEFT JOIN product_items pi ON p.id = pi.product_id AND pi.deleted_at IS NULL
        WHERE pc.deleted_at IS NULL
        GROUP BY pc.id, pc.name
        HAVING item_count > 0
        ORDER BY item_count DESC
        LIMIT 10
    ")->fetchAll();

    // Recent Breakdowns
    $recentBreakdowns = $pdo->query("
        SELECT pb.*, pi.item_code, p.name as item_name
        FROM product_breakdowns pb
        LEFT JOIN product_items pi ON pb.item_id = pi.id
        LEFT JOIN products p ON pi.product_id = p.id
        WHERE pb.status NOT IN ('resolved', 'cancelled')
        ORDER BY 
            FIELD(pb.priority, 'critical', 'high', 'medium', 'low'),
            pb.reported_at DESC
        LIMIT 5
    ")->fetchAll();

    // Items needing attention
    $attentionItems = $pdo->query("
        SELECT pi.*, p.name as product_name, d.name as department_name,
            CASE 
                WHEN calibration_due_date < CURDATE() THEN 'Calibration Overdue'
                WHEN warranty_end_date < CURDATE() THEN 'Warranty Expired'
                WHEN amc_end_date < CURDATE() THEN 'AMC Expired'
                WHEN calibration_due_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'Calibration Due'
                WHEN warranty_end_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'Warranty Expiring'
                ELSE 'Needs Attention'
            END as alert_reason
        FROM product_items pi
        LEFT JOIN products p ON pi.product_id = p.id
        LEFT JOIN departments d ON pi.department_id = d.id
        WHERE pi.deleted_at IS NULL
        AND (
            calibration_due_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
            OR warranty_end_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
            OR amc_end_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
        )
        ORDER BY 
            CASE 
                WHEN calibration_due_date < CURDATE() THEN 1
                WHEN warranty_end_date < CURDATE() THEN 2
                WHEN amc_end_date < CURDATE() THEN 3
                ELSE 4
            END
        LIMIT 8
    ")->fetchAll();

} catch (Exception $e) {
    $error_message = "Error loading dashboard: " . $e->getMessage();
}
?>

<!-- Page Header -->
<div class="d-flex align-items-center justify-content-between flex-wrap pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fas fa-boxes me-2 text-primary"></i>Resource Management</h3>
        <p class="text-muted mb-0">Overview of all assets, equipment, and resources</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= url('resource-management/items/') ?>" class="btn btn-label-info">
            <span class="btn-label"><i class="fas fa-list"></i></span> All Items
        </a>
        <a href="<?= url('resource-management/items/add.php') ?>" class="btn btn-primary">
            <span class="btn-label"><i class="fas fa-plus"></i></span> Add Item
        </a>
    </div>
</div>

<?php if (isset($error_message)): ?>
<div class="alert alert-danger"><?= $error_message ?></div>
<?php else: ?>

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
                            <p class="card-category">Total Items</p>
                            <h4 class="card-title"><?= number_format($stats['total_items'] ?? 0) ?></h4>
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
                            <p class="card-category">Working</p>
                            <h4 class="card-title"><?= number_format($stats['working'] ?? 0) ?></h4>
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
                        <div class="icon-big text-center icon-info bubble-shadow-small">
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
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-warning bubble-shadow-small">
                            <i class="fas fa-tools"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Under Service</p>
                            <h4 class="card-title"><?= number_format(($stats['in_maintenance'] ?? 0) + ($stats['in_repair'] ?? 0)) ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Secondary Stats Row -->
<div class="row">
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-danger bubble-shadow-small">
                            <i class="fas fa-heartbeat"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Medical Equipment</p>
                            <h4 class="card-title"><?= number_format($stats['medical_items'] ?? 0) ?></h4>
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
                        <div class="icon-big text-center icon-info bubble-shadow-small">
                            <i class="fas fa-laptop"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">IT Equipment</p>
                            <h4 class="card-title"><?= number_format($stats['it_items'] ?? 0) ?></h4>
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
                            <i class="fas fa-building"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Fixed Assets</p>
                            <h4 class="card-title"><?= number_format($stats['fixed_assets'] ?? 0) ?></h4>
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
                            <i class="fas fa-rupee-sign"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Total Value</p>
                            <h4 class="card-title">₹<?= number_format($stats['total_value'] ?? 0) ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Alerts Row -->
<div class="row">
    <div class="col-md-3 col-sm-6">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-warning bubble-shadow-small">
                            <i class="fas fa-sliders-h"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Calibration Due</p>
                            <h4 class="card-title">
                                <span class="text-danger"><?= $calibrationAlerts['overdue'] ?? 0 ?></span> / 
                                <span class="text-warning"><?= $calibrationAlerts['due_30'] ?? 0 ?></span>
                            </h4>
                            <small class="text-muted">Overdue / Due 30d</small>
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
                        <div class="icon-big text-center icon-danger bubble-shadow-small">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Warranty</p>
                            <h4 class="card-title">
                                <span class="text-danger"><?= $warrantyAlerts['expired'] ?? 0 ?></span> / 
                                <span class="text-warning"><?= $warrantyAlerts['expiring_30'] ?? 0 ?></span>
                            </h4>
                            <small class="text-muted">Expired / Expiring</small>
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
                        <div class="icon-big text-center icon-info bubble-shadow-small">
                            <i class="fas fa-file-contract"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">AMC/CMC</p>
                            <h4 class="card-title">
                                <span class="text-danger"><?= $amcAlerts['expired'] ?? 0 ?></span> / 
                                <span class="text-warning"><?= $amcAlerts['expiring_30'] ?? 0 ?></span>
                            </h4>
                            <small class="text-muted">Expired / Expiring</small>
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
                        <div class="icon-big text-center icon-danger bubble-shadow-small">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Breakdowns</p>
                            <h4 class="card-title">
                                <span class="text-danger"><?= $breakdownStats['critical'] ?? 0 ?></span> Critical
                            </h4>
                            <small class="text-muted"><?= ($breakdownStats['reported'] ?? 0) + ($breakdownStats['in_progress'] ?? 0) ?> open tickets</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Main Content Row -->
<div class="row">
    <!-- Items Needing Attention -->
    <div class="col-md-8">
        <div class="card card-round">
            <div class="card-header">
                <div class="card-head-row">
                    <div class="card-title"><i class="fas fa-bell text-warning me-2"></i>Items Needing Attention</div>
                    <div class="card-tools">
                        <a href="<?= url('resource-management/items/?attention=1') ?>" class="btn btn-label-warning btn-round btn-sm">
                            View All
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-head-bg-warning mb-0">
                        <thead>
                            <tr>
                                <th>Item Code</th>
                                <th>Product</th>
                                <th>Department</th>
                                <th>Alert</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($attentionItems)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-4">
                                    <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                    <p class="text-muted mb-0">All items are up to date!</p>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($attentionItems as $item): 
                                $isOverdue = strpos($item['alert_reason'], 'Overdue') !== false || strpos($item['alert_reason'], 'Expired') !== false;
                            ?>
                            <tr>
                                <td><code><?= htmlspecialchars($item['item_code'] ?? '') ?></code></td>
                                <td><?= htmlspecialchars($item['product_name'] ?? '') ?></td>
                                <td><?= htmlspecialchars($item['department_name'] ?? '-') ?></td>
                                <td>
                                    <span class="badge <?= $isOverdue ? 'badge-danger' : 'badge-warning' ?>">
                                        <?= $item['alert_reason'] ?>
                                    </span>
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

    <!-- Quick Links -->
    <div class="col-md-4">
        <div class="card card-round">
            <div class="card-header">
                <div class="card-title"><i class="fas fa-bolt text-primary me-2"></i>Quick Actions</div>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="<?= url('resource-management/items/') ?>" class="btn btn-light text-start">
                        <i class="fas fa-barcode text-primary me-2"></i>
                        All Items <span class="badge bg-primary float-end"><?= $stats['total_items'] ?? 0 ?></span>
                    </a>
                    <a href="<?= url('resource-management/calibrations/') ?>" class="btn btn-light text-start">
                        <i class="fas fa-microscope text-success me-2"></i>
                        Calibrations <span class="badge bg-warning float-end"><?= ($calibrationAlerts['overdue'] ?? 0) + ($calibrationAlerts['due_30'] ?? 0) ?></span>
                    </a>
                    <a href="<?= url('resource-management/maintenance/') ?>" class="btn btn-light text-start">
                        <i class="fas fa-wrench text-warning me-2"></i>
                        Maintenance <span class="badge bg-info float-end"><?= $maintenanceStats['scheduled'] ?? 0 ?></span>
                    </a>
                    <a href="<?= url('resource-management/loans/') ?>" class="btn btn-light text-start">
                        <i class="fas fa-handshake text-info me-2"></i>
                        Loans <span class="badge bg-success float-end"><?= $loanStats['active'] ?? 0 ?></span>
                    </a>
                    <a href="<?= url('resource-management/transfers/') ?>" class="btn btn-light text-start">
                        <i class="fas fa-exchange-alt text-secondary me-2"></i>
                        Transfers
                    </a>
                    <a href="<?= url('resource-management/breakdowns/') ?>" class="btn btn-light text-start">
                        <i class="fas fa-exclamation-triangle text-danger me-2"></i>
                        Breakdowns <span class="badge bg-danger float-end"><?= $breakdownStats['total'] ?? 0 ?></span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tables Row -->
<div class="row">
    <!-- Active Breakdowns -->
    <div class="col-md-6">
        <div class="card card-round">
            <div class="card-header">
                <div class="card-head-row">
                    <div class="card-title"><i class="fas fa-exclamation-triangle text-danger me-2"></i>Active Breakdowns</div>
                    <div class="card-tools">
                        <a href="<?= url('resource-management/breakdowns/') ?>" class="btn btn-label-danger btn-round btn-sm">
                            View All
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-head-bg-danger mb-0">
                        <thead>
                            <tr>
                                <th>Ticket</th>
                                <th>Item</th>
                                <th>Priority</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentBreakdowns)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-4">
                                    <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                    <p class="text-muted mb-0">No active breakdowns!</p>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($recentBreakdowns as $bd): ?>
                            <tr>
                                <td><code><?= htmlspecialchars($bd['call_number'] ?? '#'.$bd['id']) ?></code></td>
                                <td><?= htmlspecialchars($bd['item_code'] ?? $bd['item_name'] ?? '') ?></td>
                                <td>
                                    <span class="badge badge-<?= $bd['priority'] === 'critical' ? 'danger' : 
                                        ($bd['priority'] === 'high' ? 'warning' : 
                                        ($bd['priority'] === 'medium' ? 'info' : 'secondary')) ?>">
                                        <?= ucfirst($bd['priority']) ?>
                                    </span>
                                </td>
                                <td><span class="badge badge-secondary"><?= ucfirst(str_replace('_', ' ', $bd['status'])) ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Items by Department -->
    <div class="col-md-6">
        <div class="card card-round">
            <div class="card-header">
                <div class="card-head-row">
                    <div class="card-title"><i class="fas fa-sitemap text-info me-2"></i>Items by Department</div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-head-bg-info mb-0">
                        <thead>
                            <tr>
                                <th>Department</th>
                                <th class="text-center">Items</th>
                                <th class="text-center">Working</th>
                                <th class="text-end">Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($deptStats)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">No data available</td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($deptStats as $dept): 
                                $health = $dept['item_count'] > 0 ? round(($dept['working'] / $dept['item_count']) * 100) : 100;
                            ?>
                            <tr>
                                <td>
                                    <?= htmlspecialchars($dept['short_name'] ?? $dept['department']) ?>
                                    <?php if ($dept['critical'] > 0): ?>
                                    <span class="badge badge-danger ms-1"><?= $dept['critical'] ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center"><?= $dept['item_count'] ?></td>
                                <td class="text-center">
                                    <span class="text-<?= $health >= 90 ? 'success' : ($health >= 70 ? 'warning' : 'danger') ?>">
                                        <?= $dept['working'] ?> (<?= $health ?>%)
                                    </span>
                                </td>
                                <td class="text-end">₹<?= number_format($dept['total_value'], 0) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row">
    <div class="col-md-6">
        <div class="card card-round">
            <div class="card-header">
                <div class="card-title"><i class="fas fa-chart-pie text-primary me-2"></i>Status Distribution</div>
            </div>
            <div class="card-body">
                <div style="height: 280px;">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card card-round">
            <div class="card-header">
                <div class="card-title"><i class="fas fa-chart-bar text-success me-2"></i>Top Categories</div>
            </div>
            <div class="card-body">
                <div style="height: 280px;">
                    <canvas id="categoryChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Status Distribution Chart
    new Chart(document.getElementById('statusChart'), {
        type: 'doughnut',
        data: {
            labels: ['Deployed', 'In Stock', 'Maintenance', 'Repair', 'Disposed'],
            datasets: [{
                data: [
                    <?= $stats['deployed'] ?? 0 ?>,
                    <?= $stats['in_stock'] ?? 0 ?>,
                    <?= $stats['in_maintenance'] ?? 0 ?>,
                    <?= $stats['in_repair'] ?? 0 ?>,
                    <?= $stats['disposed'] ?? 0 ?>
                ],
                backgroundColor: ['#31CE36', '#48ABF7', '#FFAD46', '#F25961', '#6c757d']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'right' }
            }
        }
    });

    // Category Chart
    new Chart(document.getElementById('categoryChart'), {
        type: 'bar',
        data: {
            labels: [<?= implode(',', array_map(fn($c) => "'" . addslashes($c['category']) . "'", $categoryStats)) ?>],
            datasets: [{
                label: 'Items',
                data: [<?= implode(',', array_column($categoryStats, 'item_count')) ?>],
                backgroundColor: '#1572E8'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: 'y',
            plugins: {
                legend: { display: false }
            },
            scales: {
                x: { beginAtZero: true }
            }
        }
    });
});
</script>
