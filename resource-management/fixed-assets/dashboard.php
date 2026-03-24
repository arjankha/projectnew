<?php
/**
 * Fixed Assets Dashboard
 * /resource-management/fixed-assets/dashboard.php
 */
include '../../includes/initial.php';

if (!hasPermission('resource_management.access')) {
    header('Location: ' . url('403.php'));
    exit;
}

$pdo = getDatabaseConnection();

try {
    // Total Statistics
    $stats = $pdo->query("
        SELECT 
            COUNT(*) as total_items,
            SUM(CASE WHEN status = 'deployed' THEN 1 ELSE 0 END) as deployed,
            SUM(CASE WHEN status = 'in_stock' THEN 1 ELSE 0 END) as in_stock,
            SUM(CASE WHEN status = 'maintenance' THEN 1 ELSE 0 END) as in_maintenance,
            SUM(CASE WHEN status = 'repair' THEN 1 ELSE 0 END) as in_repair,
            SUM(CASE WHEN status = 'disposed' THEN 1 ELSE 0 END) as disposed,
            SUM(CASE WHEN status = 'lost' THEN 1 ELSE 0 END) as lost,
            SUM(CASE WHEN working_status = 'working' THEN 1 ELSE 0 END) as working,
            SUM(CASE WHEN working_status = 'not_working' THEN 1 ELSE 0 END) as not_working,
            SUM(CASE WHEN is_critical = 1 THEN 1 ELSE 0 END) as critical_items,
            SUM(CASE WHEN is_medical = 1 THEN 1 ELSE 0 END) as medical_items,
            SUM(CASE WHEN is_it = 1 THEN 1 ELSE 0 END) as it_items,
            SUM(CASE WHEN is_fixed_asset = 1 AND is_medical = 0 AND is_it = 0 THEN 1 ELSE 0 END) as general_assets,
            SUM(COALESCE(purchase_price, 0)) as total_value,
            SUM(COALESCE(book_value, 0)) as total_book_value
        FROM product_items WHERE deleted_at IS NULL
    ")->fetch();

    // Warranty Alerts
    $warrantyAlerts = $pdo->query("
        SELECT 
            SUM(CASE WHEN warranty_end_date < CURDATE() THEN 1 ELSE 0 END) as expired,
            SUM(CASE WHEN warranty_end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as expiring_30,
            SUM(CASE WHEN warranty_end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 90 DAY) THEN 1 ELSE 0 END) as expiring_90
        FROM product_items WHERE deleted_at IS NULL AND warranty_end_date IS NOT NULL
    ")->fetch();

    // Calibration Alerts
    $calibrationAlerts = $pdo->query("
        SELECT 
            SUM(CASE WHEN calibration_due_date < CURDATE() THEN 1 ELSE 0 END) as overdue,
            SUM(CASE WHEN calibration_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as due_30,
            SUM(CASE WHEN calibration_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 90 DAY) THEN 1 ELSE 0 END) as due_90
        FROM product_items WHERE deleted_at IS NULL AND calibration_due_date IS NOT NULL
    ")->fetch();

    // AMC Alerts
    $amcAlerts = $pdo->query("
        SELECT 
            SUM(CASE WHEN amc_end_date < CURDATE() THEN 1 ELSE 0 END) as expired,
            SUM(CASE WHEN amc_end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as expiring_30
        FROM product_items WHERE deleted_at IS NULL AND amc_end_date IS NOT NULL
    ")->fetch();

    // Condition Summary
    $conditionStats = $pdo->query("
        SELECT 
            condition_status,
            COUNT(*) as count
        FROM product_items 
        WHERE deleted_at IS NULL AND condition_status IS NOT NULL
        GROUP BY condition_status
    ")->fetchAll(PDO::FETCH_KEY_PAIR);

    // Items by Department (Top 10)
    $deptStats = $pdo->query("
        SELECT d.name as department, d.short_name,
               COUNT(pi.id) as item_count,
               SUM(COALESCE(pi.purchase_price, 0)) as total_value,
               SUM(CASE WHEN pi.working_status = 'working' THEN 1 ELSE 0 END) as working,
               SUM(CASE WHEN pi.is_critical = 1 THEN 1 ELSE 0 END) as critical
        FROM departments d
        LEFT JOIN product_items pi ON d.id = pi.department_id AND pi.deleted_at IS NULL
        WHERE d.deleted_at IS NULL
        GROUP BY d.id, d.name, d.short_name
        HAVING item_count > 0
        ORDER BY item_count DESC
        LIMIT 10
    ")->fetchAll();

    // Items by Category (Top 10)
    $categoryStats = $pdo->query("
        SELECT pc.name as category, pc.icon, pc.color, COUNT(pi.id) as item_count,
               SUM(COALESCE(pi.purchase_price, 0)) as total_value
        FROM product_categories pc
        LEFT JOIN products p ON pc.id = p.category_id
        LEFT JOIN product_items pi ON p.id = pi.product_id AND pi.deleted_at IS NULL
        WHERE pc.deleted_at IS NULL
        GROUP BY pc.id, pc.name, pc.icon, pc.color
        HAVING item_count > 0
        ORDER BY item_count DESC
        LIMIT 10
    ")->fetchAll();

    // Recent Items Added
    $recentItems = $pdo->query("
        SELECT pi.*, p.name as product_name, d.name as department_name
        FROM product_items pi
        LEFT JOIN products p ON pi.product_id = p.id
        LEFT JOIN departments d ON pi.department_id = d.id
        WHERE pi.deleted_at IS NULL
        ORDER BY pi.created_at DESC
        LIMIT 5
    ")->fetchAll();

    // Items Needing Attention
    $attentionItems = $pdo->query("
        SELECT pi.*, p.name as product_name, d.name as department_name,
            CASE 
                WHEN calibration_due_date < CURDATE() THEN 'Calibration Overdue'
                WHEN warranty_end_date < CURDATE() THEN 'Warranty Expired'
                WHEN amc_end_date < CURDATE() THEN 'AMC Expired'
                WHEN calibration_due_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'Calibration Due Soon'
                WHEN warranty_end_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'Warranty Expiring'
                WHEN amc_end_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'AMC Expiring'
                ELSE 'Attention Needed'
            END as alert_reason
        FROM product_items pi
        LEFT JOIN products p ON pi.product_id = p.id
        LEFT JOIN departments d ON pi.department_id = d.id
        WHERE pi.deleted_at IS NULL
        AND (
            calibration_due_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
            OR warranty_end_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
            OR amc_end_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
            OR working_status = 'not_working'
        )
        ORDER BY 
            CASE 
                WHEN working_status = 'not_working' THEN 0
                WHEN calibration_due_date < CURDATE() THEN 1
                WHEN warranty_end_date < CURDATE() THEN 2
                WHEN amc_end_date < CURDATE() THEN 3
                ELSE 4
            END,
            pi.created_at DESC
        LIMIT 10
    ")->fetchAll();

} catch (Exception $e) {
    $error_message = "Error loading dashboard: " . $e->getMessage();
    $stats = ['total_items' => 0];
}
?>

<style>
.stat-card-split {
    display: flex;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
    background: white;
    height: 100%;
}
.split-icon {
    width: 70px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.5rem;
}
.split-content {
    flex: 1;
    padding: 1rem;
}
.stat-label { font-size: 0.75rem; color: #6c757d; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 0.25rem; }
.stat-value { font-size: 1.5rem; font-weight: 700; color: #2c3e50; line-height: 1.2; }

.alert-badge { 
    display: inline-flex; 
    align-items: center; 
    gap: 0.5rem; 
    padding: 0.5rem 1rem; 
    border-radius: 50px; 
    font-size: 0.85rem; 
    font-weight: 500;
}
.alert-badge.danger { background: #ffe0e3; color: #dc3545; }
.alert-badge.warning { background: #fff3cd; color: #856404; }
.alert-badge.info { background: #d1ecf1; color: #0c5460; }

.quick-link {
    display: flex;
    align-items: center;
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 10px;
    transition: all 0.2s;
    text-decoration: none;
    color: inherit;
}
.quick-link:hover {
    background: #e9ecef;
    transform: translateX(5px);
}
.quick-link i {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    margin-right: 1rem;
    font-size: 1.2rem;
}
</style>

<!-- Page Header -->
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h3 class="fw-bold mb-1">
                <i class="fas fa-building me-2 text-primary"></i>Fixed Assets Dashboard
            </h3>
            <p class="text-muted mb-0">Overview of all fixed assets across departments</p>
        </div>
        <div class="btn-group">
            <a href="<?= url('resource-management/fixed-assets/') ?>" class="btn btn-outline-primary">
                <i class="fas fa-list me-1"></i>View All Assets
            </a>
            <a href="<?= url('resource-management/fixed-assets/add.php') ?>" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i>Add Asset
            </a>
        </div>
    </div>
</div>

<!-- Main Stats -->
<div class="row mb-4">
    <div class="col-sm-6 col-lg-3 mb-3">
        <div class="stat-card-split">
            <div class="split-icon bg-primary"><i class="fas fa-boxes"></i></div>
            <div class="split-content">
                <p class="stat-label">Total Assets</p>
                <h4 class="stat-value"><?= number_format($stats['total_items'] ?? 0) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3 mb-3">
        <div class="stat-card-split">
            <div class="split-icon bg-success"><i class="fas fa-check-circle"></i></div>
            <div class="split-content">
                <p class="stat-label">Deployed</p>
                <h4 class="stat-value"><?= number_format($stats['deployed'] ?? 0) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3 mb-3">
        <div class="stat-card-split">
            <div class="split-icon bg-info"><i class="fas fa-warehouse"></i></div>
            <div class="split-content">
                <p class="stat-label">In Stock</p>
                <h4 class="stat-value"><?= number_format($stats['in_stock'] ?? 0) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3 mb-3">
        <div class="stat-card-split">
            <div class="split-icon bg-warning"><i class="fas fa-tools"></i></div>
            <div class="split-content">
                <p class="stat-label">Maintenance/Repair</p>
                <h4 class="stat-value"><?= number_format(($stats['in_maintenance'] ?? 0) + ($stats['in_repair'] ?? 0)) ?></h4>
            </div>
        </div>
    </div>
</div>

<!-- Type Stats & Value -->
<div class="row mb-4">
    <div class="col-md-8">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-chart-pie me-2"></i>Assets by Type</h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-md-4 mb-3">
                        <a href="<?= url('resource-management/fixed-assets/?type=medical') ?>" class="text-decoration-none">
                            <div class="p-3 bg-danger bg-opacity-10 rounded-3">
                                <i class="fas fa-heartbeat fa-2x text-danger mb-2"></i>
                                <h3 class="mb-0 text-danger"><?= number_format($stats['medical_items'] ?? 0) ?></h3>
                                <p class="text-muted mb-0">Medical Equipment</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4 mb-3">
                        <a href="<?= url('resource-management/fixed-assets/?type=it') ?>" class="text-decoration-none">
                            <div class="p-3 bg-info bg-opacity-10 rounded-3">
                                <i class="fas fa-laptop fa-2x text-info mb-2"></i>
                                <h3 class="mb-0 text-info"><?= number_format($stats['it_items'] ?? 0) ?></h3>
                                <p class="text-muted mb-0">IT Equipment</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4 mb-3">
                        <a href="<?= url('resource-management/fixed-assets/?type=general') ?>" class="text-decoration-none">
                            <div class="p-3 bg-secondary bg-opacity-10 rounded-3">
                                <i class="fas fa-building fa-2x text-secondary mb-2"></i>
                                <h3 class="mb-0 text-secondary"><?= number_format($stats['general_assets'] ?? 0) ?></h3>
                                <p class="text-muted mb-0">General Assets</p>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-rupee-sign me-2"></i>Asset Value</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <p class="text-muted mb-1">Total Purchase Value</p>
                    <h4 class="text-primary mb-0">₹ <?= number_format($stats['total_value'] ?? 0, 2) ?></h4>
                </div>
                <div>
                    <p class="text-muted mb-1">Current Book Value</p>
                    <h4 class="text-success mb-0">₹ <?= number_format($stats['total_book_value'] ?? 0, 2) ?></h4>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Alerts Row -->
<div class="row mb-4">
    <div class="col-md-4 mb-3">
        <div class="card h-100 border-danger">
            <div class="card-header bg-danger text-white">
                <h5 class="card-title mb-0"><i class="fas fa-shield-alt me-2"></i>Warranty Alerts</h5>
            </div>
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2">
                    <span class="alert-badge danger">
                        <i class="fas fa-exclamation-circle"></i>
                        <?= $warrantyAlerts['expired'] ?? 0 ?> Expired
                    </span>
                    <span class="alert-badge warning">
                        <i class="fas fa-clock"></i>
                        <?= $warrantyAlerts['expiring_30'] ?? 0 ?> in 30 days
                    </span>
                </div>
                <a href="<?= url('resource-management/fixed-assets/?warranty=expiring') ?>" class="btn btn-sm btn-outline-danger mt-3">
                    View All <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card h-100 border-warning">
            <div class="card-header bg-warning">
                <h5 class="card-title mb-0"><i class="fas fa-sliders-h me-2"></i>Calibration Alerts</h5>
            </div>
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2">
                    <span class="alert-badge danger">
                        <i class="fas fa-exclamation-circle"></i>
                        <?= $calibrationAlerts['overdue'] ?? 0 ?> Overdue
                    </span>
                    <span class="alert-badge warning">
                        <i class="fas fa-clock"></i>
                        <?= $calibrationAlerts['due_30'] ?? 0 ?> Due in 30 days
                    </span>
                </div>
                <a href="<?= url('resource-management/fixed-assets/?calibration=due') ?>" class="btn btn-sm btn-outline-warning mt-3">
                    View All <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card h-100 border-info">
            <div class="card-header bg-info text-white">
                <h5 class="card-title mb-0"><i class="fas fa-file-contract me-2"></i>AMC Alerts</h5>
            </div>
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2">
                    <span class="alert-badge danger">
                        <i class="fas fa-exclamation-circle"></i>
                        <?= $amcAlerts['expired'] ?? 0 ?> Expired
                    </span>
                    <span class="alert-badge warning">
                        <i class="fas fa-clock"></i>
                        <?= $amcAlerts['expiring_30'] ?? 0 ?> in 30 days
                    </span>
                </div>
                <a href="<?= url('resource-management/fixed-assets/?amc=expiring') ?>" class="btn btn-sm btn-outline-info mt-3">
                    View All <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Items by Department & Category -->
<div class="row mb-4">
    <div class="col-md-6 mb-3">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-sitemap me-2"></i>Assets by Department</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Department</th>
                                <th class="text-center">Items</th>
                                <th class="text-end">Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($deptStats as $dept): ?>
                            <tr>
                                <td>
                                    <a href="<?= url('resource-management/fixed-assets/?department=' . $dept['department']) ?>" class="text-decoration-none">
                                        <?= htmlspecialchars($dept['short_name'] ?? $dept['department']) ?>
                                    </a>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-primary"><?= $dept['item_count'] ?></span>
                                    <?php if ($dept['critical'] > 0): ?>
                                    <span class="badge bg-danger" title="Critical Items"><?= $dept['critical'] ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">₹ <?= number_format($dept['total_value'], 0) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($deptStats)): ?>
                            <tr><td colspan="3" class="text-center text-muted py-3">No data available</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 mb-3">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-tags me-2"></i>Assets by Category</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Category</th>
                                <th class="text-center">Items</th>
                                <th class="text-end">Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categoryStats as $cat): ?>
                            <tr>
                                <td>
                                    <span class="badge me-1" style="background-color: <?= $cat['color'] ?? '#6c757d' ?>">
                                        <i class="<?= $cat['icon'] ?? 'fas fa-box' ?>"></i>
                                    </span>
                                    <?= htmlspecialchars($cat['category']) ?>
                                </td>
                                <td class="text-center"><span class="badge bg-primary"><?= $cat['item_count'] ?></span></td>
                                <td class="text-end">₹ <?= number_format($cat['total_value'], 0) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($categoryStats)): ?>
                            <tr><td colspan="3" class="text-center text-muted py-3">No data available</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Items & Attention Needed -->
<div class="row mb-4">
    <div class="col-md-6 mb-3">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0"><i class="fas fa-clock me-2"></i>Recently Added</h5>
                <a href="<?= url('resource-management/fixed-assets/') ?>" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php foreach ($recentItems as $item): ?>
                    <a href="<?= url('resource-management/fixed-assets/view.php?id=' . $item['id']) ?>" class="list-group-item list-group-item-action">
                        <div class="d-flex w-100 justify-content-between">
                            <h6 class="mb-1"><?= htmlspecialchars($item['item_code']) ?></h6>
                            <small class="text-muted"><?= date('M d', strtotime($item['created_at'])) ?></small>
                        </div>
                        <p class="mb-1 small"><?= htmlspecialchars($item['name'] ?? $item['product_name']) ?></p>
                        <small class="text-muted"><?= htmlspecialchars($item['department_name'] ?? 'Unassigned') ?></small>
                    </a>
                    <?php endforeach; ?>
                    <?php if (empty($recentItems)): ?>
                    <div class="list-group-item text-center text-muted py-4">No recent items</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 mb-3">
        <div class="card h-100 border-warning">
            <div class="card-header bg-warning bg-opacity-10 d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0"><i class="fas fa-exclamation-triangle me-2 text-warning"></i>Attention Needed</h5>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php foreach ($attentionItems as $item): ?>
                    <a href="<?= url('resource-management/fixed-assets/view.php?id=' . $item['id']) ?>" class="list-group-item list-group-item-action">
                        <div class="d-flex w-100 justify-content-between">
                            <h6 class="mb-1"><?= htmlspecialchars($item['item_code']) ?></h6>
                            <span class="badge bg-<?= strpos($item['alert_reason'], 'Overdue') !== false || strpos($item['alert_reason'], 'Expired') !== false ? 'danger' : 'warning' ?>">
                                <?= $item['alert_reason'] ?>
                            </span>
                        </div>
                        <p class="mb-1 small"><?= htmlspecialchars($item['name'] ?? $item['product_name']) ?></p>
                        <small class="text-muted"><?= htmlspecialchars($item['department_name'] ?? 'Unassigned') ?></small>
                    </a>
                    <?php endforeach; ?>
                    <?php if (empty($attentionItems)): ?>
                    <div class="list-group-item text-center text-muted py-4">
                        <i class="fas fa-check-circle fa-2x text-success mb-2 d-block"></i>
                        All assets are in good standing!
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Links -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-2">
                        <a href="<?= url('resource-management/fixed-assets/add.php') ?>" class="quick-link">
                            <i class="fas fa-plus bg-primary text-white"></i>
                            <div>
                                <strong>Add New Asset</strong>
                                <small class="d-block text-muted">Register a new fixed asset</small>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="<?= url('resource-management/breakdowns/') ?>" class="quick-link">
                            <i class="fas fa-exclamation-triangle bg-danger text-white"></i>
                            <div>
                                <strong>Report Breakdown</strong>
                                <small class="d-block text-muted">Log equipment issues</small>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="<?= url('resource-management/maintenance/') ?>" class="quick-link">
                            <i class="fas fa-tools bg-warning text-white"></i>
                            <div>
                                <strong>Maintenance</strong>
                                <small class="d-block text-muted">Schedule maintenance</small>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="<?= url('resource-management/reports/') ?>" class="quick-link">
                            <i class="fas fa-chart-bar bg-info text-white"></i>
                            <div>
                                <strong>Reports</strong>
                                <small class="d-block text-muted">Generate asset reports</small>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
