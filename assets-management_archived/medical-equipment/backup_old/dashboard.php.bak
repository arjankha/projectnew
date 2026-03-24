<?php
include '../../includes/initial.php';

// Fetch equipment data with advanced analytics
$equipment_list = [];
$stats = [];
$department_stats = [];
$status_breakdown = [];
$warranty_alerts = [];
$maintenance_due = [];

try {
    $pdo = getDatabaseConnection();
    
    // Apply filters
    $where_conditions = ["e.deleted_at IS NULL"];
    $params = [];
    
    // Department filter
    if (!empty($_GET['department'])) {
        $where_conditions[] = "e.department = ?";
        $params[] = $_GET['department'];
    }
    
    // Status filter
    if (!empty($_GET['status'])) {
        $where_conditions[] = "e.working_status = ?";
        $params[] = $_GET['status'];
    }
    
    // Critical filter
    if (isset($_GET['critical']) && $_GET['critical'] !== '') {
        $where_conditions[] = "e.is_critical = ?";
        $params[] = $_GET['critical'];
    }
    
    // Warranty filter
    if (!empty($_GET['warranty'])) {
        if ($_GET['warranty'] === 'expired') {
            $where_conditions[] = "e.warranty_due_date < CURDATE()";
        } elseif ($_GET['warranty'] === 'expiring') {
            $where_conditions[] = "e.warranty_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
        } elseif ($_GET['warranty'] === 'valid') {
            $where_conditions[] = "e.warranty_due_date > DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
        }
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Get equipment with department info
    $stmt = $pdo->prepare("
        SELECT e.*, d.name as department_name, d.short_name as dept_short,
               CASE 
                   WHEN e.warranty_due_date < CURDATE() THEN 'expired'
                   WHEN e.warranty_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'expiring'
                   WHEN e.warranty_due_date > DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'valid'
                   ELSE 'none'
               END as warranty_status
        FROM equipments e 
        LEFT JOIN departments d ON e.department = d.id 
        WHERE {$where_clause}
        ORDER BY e.unique_id
    ");
    $stmt->execute($params);
    $equipment_list = $stmt->fetchAll();
    


    
    // Get comprehensive statistics
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_equipment,
            SUM(CASE WHEN working_status = 'Working' THEN 1 ELSE 0 END) as working,
            SUM(CASE WHEN working_status = 'Under Maintenance' THEN 1 ELSE 0 END) as under_maintenance,
            SUM(CASE WHEN working_status = 'Not Working' THEN 1 ELSE 0 END) as not_working,
            SUM(CASE WHEN working_status = 'Under Repair' THEN 1 ELSE 0 END) as under_repair,
            SUM(CASE WHEN is_critical = 1 THEN 1 ELSE 0 END) as critical_equipment,
            SUM(CASE WHEN warranty_due_date < CURDATE() THEN 1 ELSE 0 END) as warranty_expired,
            SUM(CASE WHEN warranty_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as warranty_expiring,
            SUM(CASE WHEN warranty_due_date > DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as warranty_valid,
            AVG(CASE WHEN date_of_purchase IS NOT NULL THEN DATEDIFF(CURDATE(), date_of_purchase) / 365.25 ELSE NULL END) as avg_age_years
        FROM equipments e 
        WHERE e.deleted_at IS NULL
    ");
    $stats = $stmt->fetch();
    
    // Department-wise statistics
    $stmt = $pdo->query("
        SELECT d.name as department_name, d.short_name,
               COUNT(e.id) as equipment_count,
               SUM(CASE WHEN e.working_status = 'Working' THEN 1 ELSE 0 END) as working,
               SUM(CASE WHEN e.working_status != 'Working' THEN 1 ELSE 0 END) as not_working,
               SUM(CASE WHEN e.is_critical = 1 THEN 1 ELSE 0 END) as critical_count
        FROM departments d
        LEFT JOIN equipments e ON d.id = e.department AND e.deleted_at IS NULL
        WHERE d.deleted_at IS NULL AND d.type = 'department'
        GROUP BY d.id, d.name, d.short_name
        ORDER BY equipment_count DESC
    ");
    $department_stats = $stmt->fetchAll();
    
    // Get departments for filter dropdown
    $stmt = $pdo->query("
        SELECT id, name, short_name 
        FROM departments 
        WHERE deleted_at IS NULL AND type = 'department' 
        ORDER BY name
    ");
    $departments = $stmt->fetchAll();
    
    // Recent breakdown reports
    $stmt = $pdo->query("
        SELECT br.*, e.name as equipment_name, e.unique_id 
        FROM breakdown_reports br
        LEFT JOIN equipments e ON br.equipment_id = e.id
        WHERE br.status != 'resolved'
        ORDER BY br.reported_date DESC
        LIMIT 5
    ");
    $recent_breakdowns = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error_message = "Error: " . $e->getMessage();
}

// Check for success message
$success_message = $_SESSION['success_message'] ?? '';
if ($success_message) {
    unset($_SESSION['success_message']);
}

// Page title for initial.php
$page_title = 'Medical Equipment Management';

// Extra CSS/JS for this page
$extra_css = '
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
';
?>

<style>
    .dashboard-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border-left: 4px solid #007bff;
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
        
        .equipment-status {
            font-size: 0.8rem;
            padding: 0.25rem 0.5rem;
            border-radius: 20px;
        }
        
        .critical-badge {
            background: linear-gradient(45deg, #dc3545, #fd7e14);
            color: white;
            font-size: 0.7rem;
            padding: 0.2rem 0.4rem;
            border-radius: 10px;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.7; }
            100% { opacity: 1; }
        }
        
        .action-btn {
            margin: 0.1rem;
            padding: 0.25rem 0.5rem;
            font-size: 0.8rem;
            border-radius: 0.25rem;
            transition: all 0.2s;
        }
        .action-btn:hover {
            transform: scale(1.05);
        }
        
        .filter-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 2rem;
        }
        
        .equipment-table {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 3px 15px rgba(0,0,0,0.1);
        }
        
        .equipment-id {
            font-family: 'Courier New', monospace;
            font-weight: bold;
            color: #495057;
        }
        
        .chart-container {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 2rem;
            min-height: 350px;
        }

        .chart-container canvas {
            max-height: 280px !important;
            width: 100% !important;
        }

        .chart-wrapper {
            position: relative;
            height: 280px;
        }

        /* Responsive chart containers */
        @media (max-width: 768px) {
            .chart-container {
                min-height: 300px;
            }
            .chart-container canvas {
                max-height: 250px !important;
            }
            .chart-wrapper {
                height: 250px;
            }
        }
        
        .breakdown-alert {
            background: linear-gradient(45deg, #dc3545, #fd7e14);
            color: white;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
        }
        
        .no-data-illustration {
            opacity: 0.6;
            filter: grayscale(0.3);
        }
        
        .sticker-preview {
            background: white; 
            border: 2px solid #000; 
            border-radius: 8px; 
            padding: 15px; 
            display: inline-block; 
            width: 384px; 
            height: 192px;
            position: relative;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .export-btn-group {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .export-btn {
            border-radius: 20px;
            padding: 0.4rem 1rem;
            font-size: 0.85rem;
            transition: all 0.3s;
        }

        .export-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
    </style>

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">
            <i class="fas fa-stethoscope me-2 text-primary"></i>Medical Equipment Management
        </h3>
        <h6 class="op-7 mb-2">Comprehensive equipment tracking with analytics, QR code scanning & breakdown reporting</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="add.php" class="btn btn-primary btn-round me-2">
            <i class="fa fa-plus me-2"></i>Add Equipment
        </a>
        <a href="dashboard.php" class="btn btn-info btn-round me-2">
            <i class="fas fa-chart-pie me-2"></i>Advanced Dashboard
        </a>
        <a href="alerts.php" class="btn btn-warning btn-round me-2">
            <i class="fas fa-bell me-2"></i>Alerts
                                <?php if (!empty($recent_breakdowns)): ?>
                                <span class="badge badge-danger"><?php echo count($recent_breakdowns); ?></span>
                                <?php endif; ?>
                            </a>
                            <a href="reports.php" class="btn btn-success btn-round">
                                <i class="fas fa-chart-bar me-2"></i>Reports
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

                    <!-- Analytics Dashboard -->
                    <div class="dashboard-card">
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h4 class="mb-0"><i class="fas fa-chart-line me-2"></i>Equipment Analytics Dashboard</h4>
                                        <small class="opacity-75">Real-time insights and equipment statistics</small>
                                    </div>
                                    <div class="export-btn-group">
                                        <button class="btn btn-light btn-sm export-btn" onclick="exportDashboard('csv')">
                                            <i class="fas fa-file-csv me-1"></i>CSV
                                        </button>
                                        <button class="btn btn-light btn-sm export-btn" onclick="exportDashboard('excel')">
                                            <i class="fas fa-file-excel me-1"></i>Excel
                                        </button>
                                        <button class="btn btn-light btn-sm export-btn" onclick="exportDashboard('pdf')">
                                            <i class="fas fa-file-pdf me-1"></i>PDF
                                        </button>
                                        <button class="btn btn-light btn-sm export-btn" onclick="printDashboard()">
                                            <i class="fas fa-print me-1"></i>Print
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-2 col-sm-6">
                                <div class="text-center">
                                    <h2 class="mb-0"><?php echo $stats['total_equipment']; ?></h2>
                                    <p class="mb-0 opacity-75">Total Equipment</p>
                                </div>
                            </div>
                            <div class="col-md-2 col-sm-6">
                                <div class="text-center">
                                    <h2 class="mb-0 text-success"><?php echo $stats['working']; ?></h2>
                                    <p class="mb-0 opacity-75">Working</p>
                                    <small class="opacity-60"><?php echo $stats['total_equipment'] > 0 ? round(($stats['working'] / $stats['total_equipment']) * 100, 1) : 0; ?>%</small>
                                </div>
                            </div>
                            <div class="col-md-2 col-sm-6">
                                <div class="text-center">
                                    <h2 class="mb-0 text-warning"><?php echo $stats['under_maintenance']; ?></h2>
                                    <p class="mb-0 opacity-75">Maintenance</p>
                                    <small class="opacity-60"><?php echo $stats['total_equipment'] > 0 ? round(($stats['under_maintenance'] / $stats['total_equipment']) * 100, 1) : 0; ?>%</small>
                                </div>
                            </div>
                            <div class="col-md-2 col-sm-6">
                                <div class="text-center">
                                    <h2 class="mb-0 text-danger"><?php echo $stats['not_working']; ?></h2>
                                    <p class="mb-0 opacity-75">Not Working</p>
                                    <small class="opacity-60"><?php echo $stats['total_equipment'] > 0 ? round(($stats['not_working'] / $stats['total_equipment']) * 100, 1) : 0; ?>%</small>
                                </div>
                            </div>
                            <div class="col-md-2 col-sm-6">
                                <div class="text-center">
                                    <h2 class="mb-0 text-info"><?php echo $stats['warranty_expiring']; ?></h2>
                                    <p class="mb-0 opacity-75">Warranty Expiring</p>
                                    <small class="opacity-60">Next 30 days</small>
                                </div>
                            </div>
                            <div class="col-md-2 col-sm-6">
                                <div class="text-center">
                                    <h2 class="mb-0" style="color: #fd7e14;"><?php echo $stats['critical_equipment']; ?></h2>
                                    <p class="mb-0 opacity-75">Critical</p>
                                    <small class="opacity-60">High Priority</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Charts Row -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="chart-container">
                                <h5 class="mb-3"><i class="fas fa-chart-pie me-2 text-primary"></i>Equipment Status Distribution</h5>
                                <div class="chart-wrapper">
                                    <canvas id="statusChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="chart-container">
                                <h5 class="mb-3"><i class="fas fa-chart-bar me-2 text-success"></i>Department-wise Equipment Count</h5>
                                <div class="chart-wrapper">
                                    <canvas id="departmentChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Breakdown Alerts -->
                    <?php if (!empty($recent_breakdowns)): ?>
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="breakdown-alert">
                                <h5 class="mb-3"><i class="fas fa-exclamation-triangle me-2"></i>Recent Breakdown Reports</h5>
                                <div class="row">
                                    <?php foreach (array_slice($recent_breakdowns, 0, 3) as $breakdown): ?>
                                    <div class="col-md-4">
                                        <div class="card bg-light">
                                            <div class="card-body py-2">
                                                <h6 class="card-title mb-1"><?php echo htmlspecialchars($breakdown['equipment_name']); ?></h6>
                                                <p class="card-text small mb-1"><?php echo htmlspecialchars(substr($breakdown['issue_description'], 0, 60) . '...'); ?></p>
                                                <small class="text-muted"><?php echo date('M d, H:i', strtotime($breakdown['reported_date'])); ?></small>
                                                <span class="badge badge-<?php echo $breakdown['severity'] === 'critical' ? 'danger' : 'warning'; ?> float-end">
                                                    <?php echo ucfirst($breakdown['severity']); ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Filters -->
                    <div class="filter-card">
                        <form method="GET" id="filterForm">
                            <div class="row align-items-end">
                                <div class="col-md-2">
                                    <label class="form-label small fw-bold">Department</label>
                                    <select name="department" class="form-select form-select-sm" onchange="document.getElementById('filterForm').submit();">
                                        <option value="">All Departments</option>
                                        <?php foreach ($departments as $dept): ?>
                                        <option value="<?php echo $dept['id']; ?>" <?php echo ($_GET['department'] ?? '') == $dept['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($dept['name']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-bold">Status</label>
                                    <select name="status" class="form-select form-select-sm" onchange="document.getElementById('filterForm').submit();">
                                        <option value="">All Status</option>
                                        <option value="Working" <?php echo ($_GET['status'] ?? '') === 'Working' ? 'selected' : ''; ?>>Working</option>
                                        <option value="Under Maintenance" <?php echo ($_GET['status'] ?? '') === 'Under Maintenance' ? 'selected' : ''; ?>>Under Maintenance</option>
                                        <option value="Not Working" <?php echo ($_GET['status'] ?? '') === 'Not Working' ? 'selected' : ''; ?>>Not Working</option>
                                        <option value="Under Repair" <?php echo ($_GET['status'] ?? '') === 'Under Repair' ? 'selected' : ''; ?>>Under Repair</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-bold">Critical</label>
                                    <select name="critical" class="form-select form-select-sm" onchange="document.getElementById('filterForm').submit();">
                                        <option value="">All Equipment</option>
                                        <option value="1" <?php echo ($_GET['critical'] ?? '') === '1' ? 'selected' : ''; ?>>Critical Only</option>
                                        <option value="0" <?php echo ($_GET['critical'] ?? '') === '0' ? 'selected' : ''; ?>>Non-Critical</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-bold">Warranty</label>
                                    <select name="warranty" class="form-select form-select-sm" onchange="document.getElementById('filterForm').submit();">
                                        <option value="">All Warranty</option>
                                        <option value="valid" <?php echo ($_GET['warranty'] ?? '') === 'valid' ? 'selected' : ''; ?>>Valid</option>
                                        <option value="expiring" <?php echo ($_GET['warranty'] ?? '') === 'expiring' ? 'selected' : ''; ?>>Expiring Soon</option>
                                        <option value="expired" <?php echo ($_GET['warranty'] ?? '') === 'expired' ? 'selected' : ''; ?>>Expired</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold">Search</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                                        <input type="text" class="form-control" id="searchEquipment" placeholder="Search equipment...">
                                    </div>
                                </div>
                                <div class="col-md-1">
                                    <button type="button" class="btn btn-outline-secondary btn-sm w-100" onclick="clearFilters()">
                                        <i class="fas fa-times"></i> Clear
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Equipment List -->
                    <div class="row">
                        <div class="col-md-12">
                            <div class="card equipment-table">
                                <div class="card-header bg-primary text-white">
                                    <div class="d-flex align-items-center">
                                        <h4 class="card-title mb-0 text-white">
                                            <i class="fas fa-list me-2"></i>Equipment Inventory
                                            <span class="badge bg-light text-primary ms-2"><?php echo count($equipment_list); ?> items</span>
                                        </h4>
                                        <div class="ms-auto export-btn-group">
                                            <button class="btn btn-light btn-sm export-btn" onclick="exportToCSV()">
                                                <i class="fas fa-file-csv me-1"></i>CSV
                                            </button>
                                            <button class="btn btn-light btn-sm export-btn" onclick="exportToExcel()">
                                                <i class="fas fa-file-excel me-1"></i>Excel
                                            </button>
                                            <button class="btn btn-light btn-sm export-btn" onclick="exportToPDF()">
                                                <i class="fas fa-file-pdf me-1"></i>PDF
                                            </button>
                                            <button class="btn btn-light btn-sm export-btn" onclick="printTable()">
                                                <i class="fas fa-print me-1"></i>Print
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-hover mb-0" id="equipmentTable">
                                            <thead class="table-dark">
                                                <tr>
                                                    <th><i class="fas fa-tag me-1"></i>Equipment ID</th>
                                                    <th><i class="fas fa-stethoscope me-1"></i>Name & Model</th>
                                                    <th><i class="fas fa-building me-1"></i>Department</th>
                                                    <th><i class="fas fa-heartbeat me-1"></i>Status</th>
                                                    <th><i class="fas fa-shield-alt me-1"></i>Warranty</th>
                                                    <th><i class="fas fa-exclamation-triangle me-1"></i>Priority</th>
                                                    <th><i class="fas fa-cogs me-1"></i>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (empty($equipment_list)): ?>
                                                <tr>
                                                    <td colspan="7" class="text-center py-5">
                                                        <div class="no-data-illustration">
                                                            <i class="fas fa-stethoscope fa-4x text-muted mb-3"></i>
                                                            <h5 class="text-muted">No equipment found</h5>
                                                            <p class="text-muted">
                                                                <?php if (!empty($_GET['department']) || !empty($_GET['status']) || !empty($_GET['critical']) || !empty($_GET['warranty'])): ?>
                                                                    No equipment matches your current filters.
                                                                    <br><button class="btn btn-outline-primary btn-sm mt-2" onclick="clearFilters()">
                                                                        <i class="fas fa-times me-1"></i>Clear Filters
                                                                    </button>
                                                                <?php else: ?>
                                                                    Start by adding your first piece of equipment.
                                                                    <br><a href="add.php" class="btn btn-primary btn-sm mt-2">
                                                                        <i class="fas fa-plus me-1"></i>Add First Equipment
                                                                    </a>
                                                                <?php endif; ?>
                                                            </p>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <?php else: ?>
                                                <?php foreach ($equipment_list as $equipment): ?>
                                                <tr>
                                                    <td>
                                                        <strong class="equipment-id"><?php echo htmlspecialchars($equipment['unique_id']); ?></strong>
                                                        <br><small class="text-muted">Barcode: <?php echo htmlspecialchars($equipment['qr_id'] ?: $equipment['unique_id']); ?></small>
                                                    </td>
                                                    <td>
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($equipment['name']); ?></strong>
                                                            <?php if ($equipment['short_name']): ?>
                                                            <span class="badge badge-light ms-1"><?php echo htmlspecialchars($equipment['short_name']); ?></span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <small class="text-muted">
                                                            <?php echo htmlspecialchars(($equipment['company'] ?? 'N/A') . ' - ' . ($equipment['model'] ?? 'N/A')); ?>
                                                        </small>
                                                    </td>
                                                    <td>
                                                        <span class="badge badge-secondary">
                                                            <?php echo htmlspecialchars($equipment['department_name'] ?? 'N/A'); ?>
                                                        </span>
                                                        <?php if ($equipment['Room_No']): ?>
                                                        <br><small class="text-muted">Room: <?php echo htmlspecialchars($equipment['Room_No']); ?></small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        $status_colors = [
                                                            'Working' => 'success',
                                                            'Under Maintenance' => 'warning',
                                                            'Not Working' => 'danger',
                                                            'Under Repair' => 'info'
                                                        ];
                                                        $status = $equipment['working_status'] ?? 'Unknown';
                                                        ?>
                                                        <span class="badge badge-<?php echo $status_colors[$status] ?? 'secondary'; ?> equipment-status">
                                                            <?php echo $status; ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        if ($equipment['warranty_due_date']) {
                                                            $warranty_date = strtotime($equipment['warranty_due_date']);
                                                            $is_expired = $warranty_date < time();
                                                            $is_expiring = $warranty_date <= strtotime('+30 days');
                                                            
                                                            if ($is_expired) {
                                                                echo '<span class="badge badge-danger">Expired</span>';
                                                            } elseif ($is_expiring) {
                                                                echo '<span class="badge badge-warning">Expiring Soon</span>';
                                                            } else {
                                                                echo '<span class="badge badge-success">Valid</span>';
                                                            }
                                                            echo '<br><small class="text-muted">' . date('M d, Y', $warranty_date) . '</small>';
                                                        } else {
                                                            echo '<span class="badge badge-secondary">No Warranty</span>';
                                                        }
                                                        ?>
                                                    </td>
                                                    <td>
                                                        <?php if ($equipment['is_critical']): ?>
                                                        <span class="critical-badge">
                                                            <i class="fas fa-exclamation-triangle"></i> Critical
                                                        </span>
                                                        <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group-vertical" role="group">
                                                            <!-- View Button -->
                                                            <a href="../../public_view/equipment_view.php?id=<?php echo urlencode($equipment['unique_id']); ?>" 
   class="btn btn-info action-btn" target="_blank" 
   title="Public View">
    <i class="fas fa-eye"></i> View
</a>
                                                            
                                                            <!-- Barcode Button -->
                                                            <button type="button" class="btn btn-dark action-btn" 
                                                                    onclick="showBarcode('<?php echo htmlspecialchars($equipment['unique_id']); ?>')" 
                                                                    title="Show Barcode">
                                                                <i class="fas fa-barcode"></i> Barcode
                                                            </button>
                                                            
                                                            <!-- Edit Button -->
                                                            <a href="edit.php?id=<?php echo $equipment['id']; ?>" 
                                                               class="btn btn-warning action-btn" 
                                                               title="Edit Equipment">
                                                                <i class="fas fa-edit"></i> Edit
                                                            </a>
                                                            
                                                            <!-- Delete Button -->
                                                            <button type="button" class="btn btn-danger action-btn" 
                                                                    onclick="deleteEquipment(<?php echo $equipment['id']; ?>, '<?php echo htmlspecialchars($equipment['name']); ?>')" 
                                                                    title="Delete Equipment">
                                                                <i class="fas fa-trash"></i> Delete
                                                            </button>
                                                        </div>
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
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Barcode Modal -->
    <div class="modal fade" id="barcodeModal" tabindex="-1" aria-labelledby="barcodeModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title" id="barcodeModalLabel">
                        <i class="fas fa-barcode me-2"></i>Equipment Barcode Sticker (4×2 inch)
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center">
                    <div id="barcodeContainer">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                    <div id="equipmentInfo" class="mt-3"></div>
                    <div class="mt-3">
                        <p class="text-muted small">
                            <i class="fas fa-barcode me-1"></i>
                            This barcode contains the complete URL to the equipment's public page
                        </p>
                        <div class="alert alert-success">
                            <small>
                                <strong>How it works:</strong> 
                                <br>1. Print this 4×2 inch sticker
                                <br>2. Attach to your equipment
                                <br>3. Scan barcode → Opens equipment page directly
                                <br>4. Staff can view info and report issues instantly
                            </small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Close
                    </button>
                    <button type="button" class="btn btn-primary" onclick="printBarcode()">
                        <i class="fas fa-print me-2"></i>Print 4×2 Sticker
                    </button>
                    <button type="button" class="btn btn-success" onclick="downloadBarcode()">
                        <i class="fas fa-download me-2"></i>Download
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Core JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>
       <!-- jQuery Scrollbar -->
       <script src="<?php echo asset('js/plugin/jquery-scrollbar/jquery.scrollbar.min.js'); ?>"></script>
        <!-- Kaiadmin JS -->
        <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>


    <script>
        // Chart configurations
        document.addEventListener('DOMContentLoaded', function() {
            // Chart.js default configuration
            Chart.defaults.responsive = true;
            Chart.defaults.maintainAspectRatio = false;
            Chart.defaults.plugins.legend.position = 'bottom';
            
            // Status Distribution Chart
            const statusCtx = document.getElementById('statusChart');
            if (statusCtx) {
                const statusChart = new Chart(statusCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Working', 'Under Maintenance', 'Not Working', 'Under Repair'],
                        datasets: [{
                            data: [
                                <?php echo $stats['working']; ?>,
                                <?php echo $stats['under_maintenance']; ?>,
                                <?php echo $stats['not_working']; ?>,
                                <?php echo $stats['under_repair']; ?>
                            ],
                            backgroundColor: [
                                '#28a745',
                                '#ffc107', 
                                '#dc3545',
                                '#17a2b8'
                            ],
                            borderWidth: 2,
                            borderColor: '#fff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    padding: 20,
                                    usePointStyle: true,
                                    font: {
                                        size: 12
                                    }
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                        const percentage = ((context.parsed / total) * 100).toFixed(1);
                                        return context.label + ': ' + context.parsed + ' (' + percentage + '%)';
                                    }
                                }
                            }
                        },
                        layout: {
                            padding: 10
                        }
                    }
                });
            }

            // Department Chart
            const deptCtx = document.getElementById('departmentChart');
            if (deptCtx) {
                const departmentChart = new Chart(deptCtx, {
                    type: 'bar',
                    data: {
                        labels: [
                            <?php foreach ($department_stats as $dept): ?>
                            '<?php echo htmlspecialchars($dept['short_name'] ?? substr($dept['department_name'], 0, 8)); ?>',
                            <?php endforeach; ?>
                        ],
                        datasets: [{
                            label: 'Total Equipment',
                            data: [
                                <?php foreach ($department_stats as $dept): ?>
                                <?php echo $dept['equipment_count']; ?>,
                                <?php endforeach; ?>
                            ],
                            backgroundColor: '#007bff',
                            borderColor: '#0056b3',
                            borderWidth: 1,
                            borderRadius: 4
                        }, {
                            label: 'Working',
                            data: [
                                <?php foreach ($department_stats as $dept): ?>
                                <?php echo $dept['working']; ?>,
                                <?php endforeach; ?>
                            ],
                            backgroundColor: '#28a745',
                            borderColor: '#1e7e34',
                            borderWidth: 1,
                            borderRadius: 4
                        }, {
                            label: 'Issues',
                            data: [
                                <?php foreach ($department_stats as $dept): ?>
                                <?php echo $dept['not_working']; ?>,
                                <?php endforeach; ?>
                            ],
                            backgroundColor: '#dc3545',
                            borderColor: '#c82333',
                            borderWidth: 1,
                            borderRadius: 4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            x: {
                                beginAtZero: true,
                                grid: {
                                    display: false
                                },
                                ticks: {
                                    maxRotation: 45,
                                    font: {
                                        size: 11
                                    }
                                }
                            },
                            y: {
                                beginAtZero: true,
                                grid: {
                                    color: 'rgba(0,0,0,0.1)'
                                },
                                ticks: {
                                    stepSize: 1,
                                    font: {
                                        size: 11
                                    }
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    padding: 15,
                                    usePointStyle: true,
                                    font: {
                                        size: 11
                                    }
                                }
                            },
                            tooltip: {
                                mode: 'index',
                                intersect: false,
                            }
                        },
                        layout: {
                            padding: 10
                        },
                        interaction: {
                            mode: 'nearest',
                            axis: 'x',
                            intersect: false
                        }
                    }
                });
            }
        });

        // Search functionality
        document.getElementById('searchEquipment').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const table = document.getElementById('equipmentTable');
            const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');
            
            for (let i = 0; i < rows.length; i++) {
                const row = rows[i];
                if (row.cells.length > 1) { // Skip the "no data" row
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(searchTerm) ? '' : 'none';
                }
            }
        });

        // Show Barcode function for traditional Code 128 barcode
        function showBarcode(equipmentId) {
            const modal = new bootstrap.Modal(document.getElementById('barcodeModal'));
            const container = document.getElementById('barcodeContainer');
            const info = document.getElementById('equipmentInfo');
            
            // Reset modal content
            container.innerHTML = '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>';
            info.innerHTML = '';
            
            modal.show();
            
            // Generate barcode
            fetch('generate_barcode.php?id=' + encodeURIComponent(equipmentId))
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        container.innerHTML = `
                            <div class="text-center">
                                <div class="sticker-preview" style="
                                    background: white; 
                                    border: 2px solid #000; 
                                    border-radius: 8px; 
                                    padding: 15px; 
                                    display: inline-block; 
                                    width: 384px; 
                                    height: 192px;
                                    position: relative;
                                    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
                                ">
                                    <div style="text-align: center; margin-bottom: 10px;">
                                        <img src="${data.barcode_image}" alt="Barcode" style="max-width: 350px; max-height: 120px; object-fit: contain;" 
                                             onerror="this.src='${data.barcode_image_fallback}';">
                                    </div>
                                    <div style="text-align: center; font-family: 'Courier New', monospace; font-weight: bold; font-size: 16px; margin-top: 5px;">
                                        ${data.display_text}
                                    </div>
                                    <div style="position: absolute; top: 5px; right: 8px; font-size: 8px; color: #666;">
                                        4×2"
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <small class="text-success d-block"><i class="fas fa-check-circle"></i> Barcode contains URL to equipment page</small>
                                    <small class="text-muted d-block">Scan to open: ${data.public_url}</small>
                                </div>
                            </div>
                        `;
                        info.innerHTML = `
                            <div class="alert alert-info">
                                <h6 class="mb-2"><i class="fas fa-tag"></i> ${data.equipment_name}</h6>
                                <div class="row">
                                    <div class="col-md-6">
                                        <p class="mb-1"><strong>Equipment ID:</strong> ${data.equipment_id}</p>
                                        <p class="mb-1"><strong>Department:</strong> ${data.department}</p>
                                        <p class="mb-1"><strong>Sticker Size:</strong> ${data.sticker_format}</p>
                                    </div>
                                    <div class="col-md-6">
                                        <p class="mb-1"><strong>Barcode Type:</strong> Code 128</p>
                                        <p class="mb-1"><strong>Contains:</strong> Full URL</p>
                                        <p class="mb-1"><strong>Scannable:</strong> <span class="text-success">Yes</span></p>
                                    </div>
                                </div>
                                <hr>
                                <p class="mb-0 small"><strong>When scanned, opens:</strong></p>
                                <small class="font-monospace text-break">${data.public_url}</small>
                            </div>
                        `;
                    } else {
                        container.innerHTML = `
                            <div class="alert alert-danger">
                                <h6>Error generating barcode</h6>
                                <p>${data.message || 'Unknown error occurred'}</p>
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    container.innerHTML = `
                        <div class="alert alert-danger">
                            <h6>Network Error</h6>
                            <p>Could not generate barcode. Please check your internet connection.</p>
                            <p class="small">Equipment ID: ${equipmentId}</p>
                        </div>
                    `;
                });
        }

        // Print Barcode function for 4x2 sticker
        function printBarcode() {
            const stickerContent = document.querySelector('.sticker-preview');
            const equipmentInfo = document.getElementById('equipmentInfo');
            
            if (!stickerContent) {
                alert('No barcode sticker available to print');
                return;
            }
            
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Equipment Barcode Sticker - 4x2 inch</title>
                    <style>
                        @page {
                            size: 4in 2in;
                            margin: 0;
                        }
                        body { 
                            font-family: Arial, sans-serif; 
                            margin: 0;
                            padding: 8px;
                            width: 4in;
                            height: 2in;
                            display: flex;
                            flex-direction: column;
                            justify-content: center;
                            align-items: center;
                        }
                        .sticker-container {
                            background: white;
                            border: 1px solid #000;
                            width: 100%;
                            height: 100%;
                            display: flex;
                            flex-direction: column;
                            justify-content: center;
                            align-items: center;
                            position: relative;
                        }
                        img { 
                            max-width: 90%;
                            max-height: 70%;
                            object-fit: contain;
                        }
                        .equipment-id {
                            font-family: 'Courier New', monospace;
                            font-weight: bold;
                            font-size: 12px;
                            margin-top: 4px;
                            text-align: center;
                        }
                        .size-label {
                            position: absolute;
                            top: 2px;
                            right: 4px;
                            font-size: 6px;
                            color: #666;
                        }
                        @media print {
                            body { margin: 0; padding: 4px; }
                            .sticker-container { border: 1px solid #000; }
                        }
                    </style>
                </head>
                <body>
                    <div class="sticker-container">
                        ${stickerContent.innerHTML}
                    </div>
                </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.focus();
            setTimeout(() => {
                printWindow.print();
            }, 500);
        }

        // Download Barcode function
        function downloadBarcode() {
            const stickerContent = document.querySelector('.sticker-preview');
            if (!stickerContent) {
                alert('No barcode available to download');
                return;
            }
            
            // Create canvas and convert to image
            html2canvas(stickerContent).then(canvas => {
                const link = document.createElement('a');
                link.download = 'equipment-barcode-' + Date.now() + '.png';
                link.href = canvas.toDataURL();
                link.click();
            }).catch(error => {
                console.error('Error downloading barcode:', error);
                alert('Could not download barcode. Please try again.');
            });
        }

        // Clear Filters function
        function clearFilters() {
            window.location.href = 'index.php';
        }

        // Delete Equipment function
        function deleteEquipment(id, name) {
            if (confirm(`Are you sure you want to delete "${name}"? This action cannot be undone.`)) {
                fetch('delete.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'id=' + id
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error deleting equipment: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Network error occurred while deleting equipment');
                });
            }
        }

        // Export Functions
        function exportToCSV() {
            const table = document.getElementById('equipmentTable');
            const rows = Array.from(table.querySelectorAll('tr'));
            
            const csvContent = rows.map(row => {
                const cells = Array.from(row.querySelectorAll('th, td'));
                return cells.map(cell => {
                    // Clean the cell content
                    let content = cell.textContent.trim();
                    // Remove extra whitespace and replace with single space
                    content = content.replace(/\s+/g, ' ');
                    // Escape quotes and wrap in quotes if contains comma
                    if (content.includes(',') || content.includes('"')) {
                        content = '"' + content.replace(/"/g, '""') + '"';
                    }
                    return content;
                }).join(',');
            }).join('\n');
            
            const blob = new Blob([csvContent], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'equipment-list-' + new Date().toISOString().split('T')[0] + '.csv';
            a.click();
            window.URL.revokeObjectURL(url);
        }

        function exportToExcel() {
            // For Excel export, we'll use a simple HTML table conversion
            const table = document.getElementById('equipmentTable').outerHTML;
            const blob = new Blob([table], { type: 'application/vnd.ms-excel' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'equipment-list-' + new Date().toISOString().split('T')[0] + '.xls';
            a.click();
            window.URL.revokeObjectURL(url);
        }

        function exportToPDF() {
            window.print();
        }

        function printTable() {
            const printContent = document.getElementById('equipmentTable').outerHTML;
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Equipment List</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; }
                        table { width: 100%; border-collapse: collapse; font-size: 12px; }
                        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                        th { background-color: #f5f5f5; font-weight: bold; }
                        .equipment-id { font-family: 'Courier New', monospace; }
                        @media print {
                            body { margin: 0; }
                            table { font-size: 10px; }
                        }
                    </style>
                </head>
                <body>
                    <h2>Medical Equipment List</h2>
                    <p>Generated on: ${new Date().toLocaleString()}</p>
                    ${printContent}
                </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.focus();
            setTimeout(() => {
                printWindow.print();
            }, 500);
        }

        function exportDashboard(format) {
            if (format === 'csv') {
                const data = [
                    ['Metric', 'Count', 'Percentage'],
                    ['Total Equipment', '<?php echo $stats['total_equipment']; ?>', '100%'],
                    ['Working', '<?php echo $stats['working']; ?>', '<?php echo $stats['total_equipment'] > 0 ? round(($stats['working'] / $stats['total_equipment']) * 100, 1) : 0; ?>%'],
                    ['Under Maintenance', '<?php echo $stats['under_maintenance']; ?>', '<?php echo $stats['total_equipment'] > 0 ? round(($stats['under_maintenance'] / $stats['total_equipment']) * 100, 1) : 0; ?>%'],
                    ['Not Working', '<?php echo $stats['not_working']; ?>', '<?php echo $stats['total_equipment'] > 0 ? round(($stats['not_working'] / $stats['total_equipment']) * 100, 1) : 0; ?>%'],
                    ['Critical Equipment', '<?php echo $stats['critical_equipment']; ?>', '<?php echo $stats['total_equipment'] > 0 ? round(($stats['critical_equipment'] / $stats['total_equipment']) * 100, 1) : 0; ?>%'],
                    ['Warranty Expiring', '<?php echo $stats['warranty_expiring']; ?>', '<?php echo $stats['total_equipment'] > 0 ? round(($stats['warranty_expiring'] / $stats['total_equipment']) * 100, 1) : 0; ?>%']
                ];
                
                const csvContent = data.map(row => row.join(',')).join('\n');
                const blob = new Blob([csvContent], { type: 'text/csv' });
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = 'equipment-dashboard-' + new Date().toISOString().split('T')[0] + '.csv';
                a.click();
                window.URL.revokeObjectURL(url);
            } else if (format === 'excel') {
                exportToExcel();
            } else if (format === 'pdf') {
                window.print();
            }
        }

        function printDashboard() {
            const dashboardContent = document.querySelector('.dashboard-card').outerHTML;
            const chartsContent = document.querySelector('.row.mb-4').outerHTML;
            
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Equipment Analytics Dashboard</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; }
                        .dashboard-card { background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px; }
                        .text-center { text-align: center; }
                        h2 { margin: 0; font-size: 24px; }
                        p { margin: 5px 0; }
                        .row { display: flex; justify-content: space-around; }
                        .col-md-2 { flex: 1; padding: 10px; }
                        @media print {
                            body { margin: 0; }
                        }
                    </style>
                </head>
                <body>
                    <h1>Medical Equipment Analytics Dashboard</h1>
                    <p>Generated on: ${new Date().toLocaleString()}</p>
                    ${dashboardContent}
                </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.focus();
            setTimeout(() => {
                printWindow.print();
            }, 500);
        }
    </script>