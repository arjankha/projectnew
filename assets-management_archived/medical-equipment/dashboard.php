<?php
/**
 * Medical Equipment Dashboard
 * Uses unified products & product_items tables (is_medical = 1)
 */
include '../../includes/initial.php';

// Fetch equipment data with advanced analytics
$equipment_list = [];
$stats = [];
$department_stats = [];
$warranty_alerts = [];

try {
    $pdo = getDatabaseConnection();
    
    // Apply filters
    $where_conditions = ["pi.deleted_at IS NULL", "pi.is_medical = 1"];
    $params = [];
    
    // Department filter
    if (!empty($_GET['department'])) {
        $where_conditions[] = "pi.department_id = ?";
        $params[] = $_GET['department'];
    }
    
    // Status filter (working_status)
    if (!empty($_GET['status'])) {
        $where_conditions[] = "pi.working_status = ?";
        $params[] = $_GET['status'];
    }
    
    // Critical filter
    if (isset($_GET['critical']) && $_GET['critical'] !== '') {
        $where_conditions[] = "pi.is_critical = ?";
        $params[] = $_GET['critical'];
    }
    
    // Warranty filter
    if (!empty($_GET['warranty'])) {
        if ($_GET['warranty'] === 'expired') {
            $where_conditions[] = "pi.warranty_end_date < CURDATE()";
        } elseif ($_GET['warranty'] === 'expiring') {
            $where_conditions[] = "pi.warranty_end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
        } elseif ($_GET['warranty'] === 'valid') {
            $where_conditions[] = "pi.warranty_end_date > DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
        }
    }
    
    // Calibration filter
    if (!empty($_GET['calibration'])) {
        if ($_GET['calibration'] === 'overdue') {
            $where_conditions[] = "pi.calibration_due_date < CURDATE()";
        } elseif ($_GET['calibration'] === 'due_soon') {
            $where_conditions[] = "pi.calibration_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
        }
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Get equipment with department info
    $stmt = $pdo->prepare("
        SELECT pi.*, 
               p.name as product_name, p.product_code,
               pc.name as category_name, pc.color as category_color,
               d.name as department_name, d.short_name as dept_short,
               CASE 
                   WHEN pi.warranty_end_date < CURDATE() THEN 'expired'
                   WHEN pi.warranty_end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'expiring'
                   WHEN pi.warranty_end_date > DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'valid'
                   ELSE 'none'
               END as warranty_status,
               CASE 
                   WHEN pi.calibration_due_date < CURDATE() THEN 'overdue'
                   WHEN pi.calibration_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'due_soon'
                   ELSE 'ok'
               END as calibration_status
        FROM product_items pi 
        LEFT JOIN products p ON pi.product_id = p.id
        LEFT JOIN product_categories pc ON p.category_id = pc.id
        LEFT JOIN departments d ON pi.department_id = d.id 
        WHERE {$where_clause}
        ORDER BY pi.item_code
    ");
    $stmt->execute($params);
    $equipment_list = $stmt->fetchAll();
    
    // Get comprehensive statistics
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_equipment,
            SUM(CASE WHEN working_status = 'working' THEN 1 ELSE 0 END) as working,
            SUM(CASE WHEN status = 'maintenance' THEN 1 ELSE 0 END) as under_maintenance,
            SUM(CASE WHEN working_status = 'not_working' THEN 1 ELSE 0 END) as not_working,
            SUM(CASE WHEN status = 'repair' THEN 1 ELSE 0 END) as under_repair,
            SUM(CASE WHEN is_critical = 1 THEN 1 ELSE 0 END) as critical_equipment,
            SUM(CASE WHEN warranty_end_date < CURDATE() THEN 1 ELSE 0 END) as warranty_expired,
            SUM(CASE WHEN warranty_end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as warranty_expiring,
            SUM(CASE WHEN warranty_end_date > DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as warranty_valid,
            SUM(CASE WHEN calibration_due_date < CURDATE() THEN 1 ELSE 0 END) as calibration_overdue,
            SUM(CASE WHEN calibration_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as calibration_due_soon,
            SUM(purchase_price) as total_value,
            AVG(CASE WHEN purchase_date IS NOT NULL THEN DATEDIFF(CURDATE(), purchase_date) / 365.25 ELSE NULL END) as avg_age_years
        FROM product_items
        WHERE deleted_at IS NULL AND is_medical = 1
    ");
    $stats = $stmt->fetch();
    
    // Department-wise statistics
    $stmt = $pdo->query("
        SELECT d.name as department_name, d.short_name,
               COUNT(pi.id) as equipment_count,
               SUM(CASE WHEN pi.working_status = 'working' THEN 1 ELSE 0 END) as working,
               SUM(CASE WHEN pi.working_status != 'working' THEN 1 ELSE 0 END) as not_working,
               SUM(CASE WHEN pi.is_critical = 1 THEN 1 ELSE 0 END) as critical_count,
               SUM(pi.purchase_price) as total_value
        FROM departments d
        LEFT JOIN product_items pi ON d.id = pi.department_id AND pi.deleted_at IS NULL AND pi.is_medical = 1
        WHERE d.deleted_at IS NULL
        GROUP BY d.id, d.name, d.short_name
        HAVING equipment_count > 0
        ORDER BY equipment_count DESC
    ");
    $department_stats = $stmt->fetchAll();
    
    // Get departments for filter dropdown
    $stmt = $pdo->query("
        SELECT id, name, short_name 
        FROM departments 
        WHERE deleted_at IS NULL 
        ORDER BY name
    ");
    $departments = $stmt->fetchAll();
    
    // Warranty alerts - equipment with warranty expiring in 30 days
    $stmt = $pdo->query("
        SELECT pi.*, d.name as department_name
        FROM product_items pi
        LEFT JOIN departments d ON pi.department_id = d.id
        WHERE pi.deleted_at IS NULL 
          AND pi.is_medical = 1
          AND pi.warranty_end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
        ORDER BY pi.warranty_end_date
        LIMIT 10
    ");
    $warranty_alerts = $stmt->fetchAll();
    
    // Calibration alerts
    $stmt = $pdo->query("
        SELECT pi.*, d.name as department_name
        FROM product_items pi
        LEFT JOIN departments d ON pi.department_id = d.id
        WHERE pi.deleted_at IS NULL 
          AND pi.is_medical = 1
          AND pi.calibration_due_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
        ORDER BY pi.calibration_due_date
        LIMIT 10
    ");
    $calibration_alerts = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error_message = "Error: " . $e->getMessage();
    $stats = [
        'total_equipment' => 0, 'working' => 0, 'under_maintenance' => 0, 'not_working' => 0,
        'critical_equipment' => 0, 'warranty_expired' => 0, 'warranty_expiring' => 0,
        'calibration_overdue' => 0, 'calibration_due_soon' => 0, 'total_value' => 0
    ];
}

// Check for success message
$success_message = $_SESSION['success_message'] ?? '';
if ($success_message) {
    unset($_SESSION['success_message']);
}
?>

<style>
    .dashboard-card {
        background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
        color: white;
        border-radius: 15px;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        transition: all 0.3s ease;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }
    
    .stat-card {
        background: white;
        border-radius: 12px;
        padding: 1.5rem;
        box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        transition: all 0.3s ease;
        border-left: 4px solid #dc3545;
        margin-bottom: 1rem;
    }
    .stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 5px 20px rgba(0,0,0,0.12);
    }
    
    .stat-card.working { border-left-color: #28a745; }
    .stat-card.maintenance { border-left-color: #ffc107; }
    .stat-card.not-working { border-left-color: #dc3545; }
    .stat-card.critical { border-left-color: #fd7e14; }
    .stat-card.warranty { border-left-color: #6f42c1; }
    .stat-card.calibration { border-left-color: #17a2b8; }
    
    .stat-number {
        font-size: 2.5rem;
        font-weight: bold;
        line-height: 1;
    }
    
    .stat-label {
        color: #6c757d;
        font-size: 0.9rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .alert-card {
        background: linear-gradient(45deg, #dc3545, #fd7e14);
        color: white;
        border-radius: 10px;
        padding: 1rem;
        margin-bottom: 0.5rem;
    }
    
    .alert-card.warning {
        background: linear-gradient(45deg, #ffc107, #fd7e14);
    }
    
    .alert-card.info {
        background: linear-gradient(45deg, #17a2b8, #138496);
    }
    
    .equipment-table {
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 3px 15px rgba(0,0,0,0.1);
    }
    
    .filter-card {
        background: #f8f9fa;
        border-radius: 10px;
        padding: 1rem;
        margin-bottom: 2rem;
    }
    
    .critical-badge {
        background: linear-gradient(45deg, #dc3545, #fd7e14);
        color: white;
        font-size: 0.7rem;
        padding: 0.2rem 0.4rem;
        border-radius: 10px;
    }
    
    .action-btn {
        margin: 0.1rem;
        padding: 0.25rem 0.5rem;
        font-size: 0.8rem;
    }
</style>

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-heartbeat me-2 text-danger"></i>Medical Equipment Dashboard
        </h3>
        <h6 class="op-7 mb-2">Comprehensive medical equipment tracking and analytics</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="../index.php" class="btn btn-secondary btn-round me-2">
            <i class="fas fa-arrow-left me-2"></i>Back to Assets
        </a>
        <a href="../add-asset.php?type=medical" class="btn btn-danger btn-round">
            <i class="fas fa-plus me-2"></i>Add Medical Equipment
        </a>
    </div>
</div>

<!-- Success/Error Messages -->
<?php if ($success_message): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <strong><i class="fas fa-check-circle me-2"></i>Success!</strong> <?php echo $success_message; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if (isset($error_message)): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <strong><i class="fas fa-exclamation-triangle me-2"></i>Error!</strong> <?php echo $error_message; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Main Dashboard Header -->
<div class="dashboard-card">
    <div class="row">
        <div class="col-md-12 mb-3">
            <h4 class="mb-0"><i class="fas fa-chart-line me-2"></i>Medical Equipment Analytics</h4>
            <small class="opacity-75">Real-time insights and equipment statistics</small>
        </div>
    </div>
    <div class="row text-center">
        <div class="col-md-2 col-sm-4 mb-3">
            <h2 class="mb-0"><?= number_format($stats['total_equipment'] ?? 0) ?></h2>
            <p class="mb-0 opacity-75">Total Equipment</p>
        </div>
        <div class="col-md-2 col-sm-4 mb-3">
            <h2 class="mb-0"><?= number_format($stats['working'] ?? 0) ?></h2>
            <p class="mb-0 opacity-75">Working</p>
            <small class="opacity-60"><?= $stats['total_equipment'] > 0 ? round(($stats['working'] / $stats['total_equipment']) * 100, 1) : 0 ?>%</small>
        </div>
        <div class="col-md-2 col-sm-4 mb-3">
            <h2 class="mb-0"><?= number_format($stats['under_maintenance'] ?? 0) ?></h2>
            <p class="mb-0 opacity-75">Maintenance</p>
        </div>
        <div class="col-md-2 col-sm-4 mb-3">
            <h2 class="mb-0"><?= number_format($stats['critical_equipment'] ?? 0) ?></h2>
            <p class="mb-0 opacity-75">Critical</p>
        </div>
        <div class="col-md-2 col-sm-4 mb-3">
            <h2 class="mb-0"><?= number_format($stats['calibration_overdue'] ?? 0) ?></h2>
            <p class="mb-0 opacity-75">Calibration Due</p>
        </div>
        <div class="col-md-2 col-sm-4 mb-3">
            <h2 class="mb-0">Rs. <?= number_format($stats['total_value'] ?? 0) ?></h2>
            <p class="mb-0 opacity-75">Total Value</p>
        </div>
    </div>
</div>

<!-- Stats Cards Row -->
<div class="row mb-4">
    <div class="col-md-3 col-sm-6">
        <div class="stat-card working">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-number text-success"><?= $stats['working'] ?? 0 ?></div>
                    <div class="stat-label">Working</div>
                </div>
                <i class="fas fa-check-circle fa-3x text-success opacity-25"></i>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="stat-card maintenance">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-number text-warning"><?= $stats['under_maintenance'] ?? 0 ?></div>
                    <div class="stat-label">Under Maintenance</div>
                </div>
                <i class="fas fa-tools fa-3x text-warning opacity-25"></i>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="stat-card calibration">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-number text-info"><?= ($stats['calibration_overdue'] ?? 0) + ($stats['calibration_due_soon'] ?? 0) ?></div>
                    <div class="stat-label">Calibration Alerts</div>
                </div>
                <i class="fas fa-sliders-h fa-3x text-info opacity-25"></i>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="stat-card warranty">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-number text-purple"><?= ($stats['warranty_expired'] ?? 0) + ($stats['warranty_expiring'] ?? 0) ?></div>
                    <div class="stat-label">Warranty Alerts</div>
                </div>
                <i class="fas fa-shield-alt fa-3x text-purple opacity-25"></i>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Alerts Column -->
    <div class="col-md-4">
        <!-- Calibration Alerts -->
        <div class="card mb-4">
            <div class="card-header bg-info text-white">
                <h5 class="card-title mb-0"><i class="fas fa-sliders-h me-2"></i>Calibration Alerts</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($calibration_alerts)): ?>
                    <?php foreach ($calibration_alerts as $alert): ?>
                    <div class="alert-card info mb-2">
                        <div class="d-flex justify-content-between">
                            <div>
                                <strong><?= htmlspecialchars($alert['item_code']) ?></strong>
                                <br><small><?= htmlspecialchars($alert['name']) ?></small>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-white text-info">
                                    <?= date('M d', strtotime($alert['calibration_due_date'])) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted text-center mb-0">No calibration alerts</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Warranty Alerts -->
        <div class="card mb-4">
            <div class="card-header bg-warning text-dark">
                <h5 class="card-title mb-0"><i class="fas fa-shield-alt me-2"></i>Warranty Expiring</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($warranty_alerts)): ?>
                    <?php foreach ($warranty_alerts as $alert): ?>
                    <div class="alert-card warning mb-2">
                        <div class="d-flex justify-content-between">
                            <div>
                                <strong><?= htmlspecialchars($alert['item_code']) ?></strong>
                                <br><small><?= htmlspecialchars($alert['name']) ?></small>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-white text-warning">
                                    <?= date('M d', strtotime($alert['warranty_end_date'])) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted text-center mb-0">No warranty alerts</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Department Stats -->
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-building me-2"></i>Equipment by Department</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Department</th>
                                <th class="text-center">Total</th>
                                <th class="text-center">Working</th>
                                <th class="text-center">Issues</th>
                                <th class="text-center">Critical</th>
                                <th class="text-end">Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($department_stats)): ?>
                                <?php foreach ($department_stats as $dept): ?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars($dept['department_name']) ?>
                                        <?php if ($dept['short_name']): ?>
                                        <small class="text-muted">(<?= $dept['short_name'] ?>)</small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center"><span class="badge bg-primary"><?= $dept['equipment_count'] ?></span></td>
                                    <td class="text-center"><span class="badge bg-success"><?= $dept['working'] ?></span></td>
                                    <td class="text-center"><span class="badge bg-danger"><?= $dept['not_working'] ?></span></td>
                                    <td class="text-center">
                                        <?php if ($dept['critical_count'] > 0): ?>
                                        <span class="critical-badge"><?= $dept['critical_count'] ?></span>
                                        <?php else: ?>
                                        -
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">Rs. <?= number_format($dept['total_value'] ?? 0) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted">No department data</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="filter-card">
    <form method="GET" class="row g-3">
        <div class="col-md-3">
            <label class="form-label">Department</label>
            <select class="form-select" name="department">
                <option value="">All Departments</option>
                <?php foreach ($departments as $dept): ?>
                <option value="<?= $dept['id'] ?>" <?= ($_GET['department'] ?? '') == $dept['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($dept['name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Working Status</label>
            <select class="form-select" name="status">
                <option value="">All Status</option>
                <option value="working" <?= ($_GET['status'] ?? '') == 'working' ? 'selected' : '' ?>>Working</option>
                <option value="not_working" <?= ($_GET['status'] ?? '') == 'not_working' ? 'selected' : '' ?>>Not Working</option>
                <option value="partial" <?= ($_GET['status'] ?? '') == 'partial' ? 'selected' : '' ?>>Partial</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Warranty</label>
            <select class="form-select" name="warranty">
                <option value="">All</option>
                <option value="expired" <?= ($_GET['warranty'] ?? '') == 'expired' ? 'selected' : '' ?>>Expired</option>
                <option value="expiring" <?= ($_GET['warranty'] ?? '') == 'expiring' ? 'selected' : '' ?>>Expiring Soon</option>
                <option value="valid" <?= ($_GET['warranty'] ?? '') == 'valid' ? 'selected' : '' ?>>Valid</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Calibration</label>
            <select class="form-select" name="calibration">
                <option value="">All</option>
                <option value="overdue" <?= ($_GET['calibration'] ?? '') == 'overdue' ? 'selected' : '' ?>>Overdue</option>
                <option value="due_soon" <?= ($_GET['calibration'] ?? '') == 'due_soon' ? 'selected' : '' ?>>Due Soon</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Critical</label>
            <select class="form-select" name="critical">
                <option value="">All</option>
                <option value="1" <?= ($_GET['critical'] ?? '') === '1' ? 'selected' : '' ?>>Critical Only</option>
                <option value="0" <?= ($_GET['critical'] ?? '') === '0' ? 'selected' : '' ?>>Non-Critical</option>
            </select>
        </div>
        <div class="col-md-1 d-flex align-items-end">
            <button type="submit" class="btn btn-danger w-100"><i class="fas fa-filter"></i></button>
        </div>
    </form>
</div>

<!-- Equipment List -->
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0"><i class="fas fa-list me-2"></i>Medical Equipment List</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive equipment-table">
            <table class="table table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Department</th>
                        <th>Status</th>
                        <th>Calibration</th>
                        <th>Warranty</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($equipment_list)): ?>
                        <?php foreach ($equipment_list as $equipment): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($equipment['item_code']) ?></strong>
                                <?php if ($equipment['is_critical']): ?>
                                <span class="critical-badge ms-1">CRITICAL</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($equipment['name'] ?: $equipment['product_name']) ?>
                                <br><small class="text-muted"><?= htmlspecialchars($equipment['brand'] . ' ' . $equipment['model']) ?></small>
                            </td>
                            <td><?= htmlspecialchars($equipment['department_name'] ?? 'N/A') ?></td>
                            <td>
                                <?php
                                $status_colors = ['working' => 'success', 'not_working' => 'danger', 'partial' => 'warning'];
                                $status_color = $status_colors[$equipment['working_status']] ?? 'secondary';
                                ?>
                                <span class="badge bg-<?= $status_color ?>"><?= ucfirst(str_replace('_', ' ', $equipment['working_status'])) ?></span>
                            </td>
                            <td>
                                <?php if ($equipment['calibration_due_date']): ?>
                                    <?php if ($equipment['calibration_status'] == 'overdue'): ?>
                                    <span class="badge bg-danger"><?= date('M d, Y', strtotime($equipment['calibration_due_date'])) ?></span>
                                    <?php elseif ($equipment['calibration_status'] == 'due_soon'): ?>
                                    <span class="badge bg-warning"><?= date('M d, Y', strtotime($equipment['calibration_due_date'])) ?></span>
                                    <?php else: ?>
                                    <span class="text-muted"><?= date('M d, Y', strtotime($equipment['calibration_due_date'])) ?></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($equipment['warranty_end_date']): ?>
                                    <?php if ($equipment['warranty_status'] == 'expired'): ?>
                                    <span class="badge bg-danger">Expired</span>
                                    <?php elseif ($equipment['warranty_status'] == 'expiring'): ?>
                                    <span class="badge bg-warning"><?= date('M d', strtotime($equipment['warranty_end_date'])) ?></span>
                                    <?php else: ?>
                                    <span class="badge bg-success">Valid</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="../view-asset.php?id=<?= $equipment['id'] ?>" class="btn btn-info btn-sm action-btn" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="../edit-asset.php?id=<?= $equipment['id'] ?>" class="btn btn-warning btn-sm action-btn" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="../qrcode-asset.php?id=<?= $equipment['id'] ?>" class="btn btn-secondary btn-sm action-btn" title="QR">
                                    <i class="fas fa-qrcode"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-4">
                                <i class="fas fa-stethoscope fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No medical equipment found</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
