<?php
// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../../includes/initial.php';

// Try to load permission check, but don't fail if it's not available
try {
    require_once '../../includes/permission_check.php';
    // Check permission for viewing medical equipment (if permission system is available)
    if (function_exists('checkPagePermission')) {
        checkPagePermission('medical_equipment.view');
    }
} catch (Exception $e) {
    // If permission system is not available, just ensure user is logged in
    error_log("Permission check not available: " . $e->getMessage());
}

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
    
    // Search filter
    if (!empty($_GET['search'])) {
        $search = '%' . $_GET['search'] . '%';
        $where_conditions[] = "(e.name LIKE ? OR e.unique_id LIKE ? OR e.sr_no LIKE ? OR e.model LIKE ? OR e.company LIKE ?)";
        $params = array_merge($params, [$search, $search, $search, $search, $search]);
    }
    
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
    
    // Loan status filter
    if (!empty($_GET['loan_status'])) {
        if ($_GET['loan_status'] === 'on_loan') {
            $where_conditions[] = "el.loan_status = 'approved' AND (el.actual_return_date IS NULL OR el.actual_return_date = '0000-00-00 00:00:00')";
        } elseif ($_GET['loan_status'] === 'available') {
            $where_conditions[] = "(el.id IS NULL OR el.loan_status != 'approved' OR el.actual_return_date IS NOT NULL)";
        }
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Debug output (remove in production)
    if (!empty($_GET)) {
        error_log("Filter Debug - GET parameters: " . print_r($_GET, true));
        error_log("Filter Debug - WHERE clause: " . $where_clause);
        error_log("Filter Debug - Parameters: " . print_r($params, true));
    }
    
    // Get equipment with department info, scheduled dates, and loan status
    $stmt = $pdo->prepare("
        SELECT e.*, d.name as department_name, d.short_name as dept_short,
               CASE 
                   WHEN e.warranty_due_date < CURDATE() THEN 'expired'
                   WHEN e.warranty_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'expiring'
                   WHEN e.warranty_due_date > DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'valid'
                   ELSE 'none'
               END as warranty_status,
               CONCAT(
                   COALESCE(d.name, 'Unassigned'),
                   CASE 
                       WHEN e.Room_No IS NOT NULL AND e.Room_No != '' THEN CONCAT(' > ', e.Room_No)
                       ELSE ''
                   END
               ) as location_display,
               pm.next_maintenance_date,
               c.due_date as calibration_due_date,
               -- Current loan information
               el.id as current_loan_id,
               el.loan_status,
               el.loan_to_person,
               el.loan_to_department,
               el.expected_return_date,
               el.approved_date as loan_approved_date,
               el.loan_by,
               el.loan_number
        FROM equipments e 
        LEFT JOIN departments d ON e.department = d.id 
        LEFT JOIN preventive_maintenance pm ON e.id = pm.equipment_id 
        LEFT JOIN calibrations c ON e.id = c.equip_id
        LEFT JOIN equipment_loans el ON e.unique_id = el.equipment_id 
            AND el.loan_status = 'approved' 
            AND (el.actual_return_date IS NULL OR el.actual_return_date = '0000-00-00 00:00:00')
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
?>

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

                    <!-- Success Message -->
                    <?php if ($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <strong><i class="fas fa-check-circle me-2"></i>Success!</strong> <?php echo htmlspecialchars($success_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <!-- Error Message -->
                    <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong><i class="fas fa-exclamation-triangle me-2"></i>Error!</strong> <?php echo htmlspecialchars($error_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <!-- Equipment Statistics -->
                    <div class="row">
                        <div class="col-md-3">
                            <div class="stat-card">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="stat-number text-primary"><?php echo $stats['total_equipment'] ?? 0; ?></div>
                                        <div class="stat-label">Total Equipment</div>
                                    </div>
                                    <i class="fas fa-stethoscope fa-2x text-primary opacity-50"></i>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="stat-card working">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="stat-number text-success"><?php echo $stats['working'] ?? 0; ?></div>
                                        <div class="stat-label">Working</div>
                                    </div>
                                    <i class="fas fa-check-circle fa-2x text-success opacity-50"></i>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="stat-card maintenance">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="stat-number text-warning"><?php echo $stats['under_maintenance'] ?? 0; ?></div>
                                        <div class="stat-label">Under Maintenance</div>
                                    </div>
                                    <i class="fas fa-tools fa-2x text-warning opacity-50"></i>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="stat-card critical">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="stat-number text-danger"><?php echo $stats['critical_equipment'] ?? 0; ?></div>
                                        <div class="stat-label">Critical Equipment</div>
                                    </div>
                                    <i class="fas fa-exclamation-triangle fa-2x text-danger opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Search and Filters -->
                    <div class="card mb-4" style="background: #f8f9fa; border-radius: 10px; padding: 1.5rem;">
                        <form method="GET" class="row g-3">
                            <div class="col-md-3">
                                <label for="search" class="form-label">Search Equipment</label>
                                <input type="text" class="form-control" id="search" name="search" 
                                       placeholder="Name, ID, serial no, model..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                            </div>
                            <div class="col-md-2">
                                <label for="department" class="form-label">Department</label>
                                <select class="form-select select2" name="department" data-placeholder="All Departments">
                                    <option value="">All Departments</option>
                                    <?php foreach ($departments as $dept): ?>
                                    <option value="<?php echo $dept['id']; ?>" 
                                            <?php echo ($_GET['department'] ?? '') == $dept['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($dept['name']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select select2" name="status" data-placeholder="All Status">
                                    <option value="">All Status</option>
                                    <option value="Working" <?php echo ($_GET['status'] ?? '') === 'Working' ? 'selected' : ''; ?>>Working</option>
                                    <option value="Under Maintenance" <?php echo ($_GET['status'] ?? '') === 'Under Maintenance' ? 'selected' : ''; ?>>Under Maintenance</option>
                                    <option value="Under Repair" <?php echo ($_GET['status'] ?? '') === 'Under Repair' ? 'selected' : ''; ?>>Under Repair</option>
                                    <option value="Not Working" <?php echo ($_GET['status'] ?? '') === 'Not Working' ? 'selected' : ''; ?>>Not Working</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="critical" class="form-label">Critical</label>
                                <select class="form-select select2" name="critical" data-placeholder="All Equipment">
                                    <option value="">All Equipment</option>
                                    <option value="1" <?php echo ($_GET['critical'] ?? '') === '1' ? 'selected' : ''; ?>>Critical Only</option>
                                    <option value="0" <?php echo ($_GET['critical'] ?? '') === '0' ? 'selected' : ''; ?>>Non-Critical</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="warranty" class="form-label">Warranty</label>
                                <select class="form-select select2" name="warranty" data-placeholder="All">
                                    <option value="">All</option>
                                    <option value="valid" <?php echo ($_GET['warranty'] ?? '') === 'valid' ? 'selected' : ''; ?>>Valid</option>
                                    <option value="expiring" <?php echo ($_GET['warranty'] ?? '') === 'expiring' ? 'selected' : ''; ?>>Expiring Soon</option>
                                    <option value="expired" <?php echo ($_GET['warranty'] ?? '') === 'expired' ? 'selected' : ''; ?>>Expired</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="loan_status" class="form-label">Loan Status</label>
                                <select class="form-select select2" name="loan_status" data-placeholder="All">
                                    <option value="">All Equipment</option>
                                    <option value="on_loan" <?php echo ($_GET['loan_status'] ?? '') === 'on_loan' ? 'selected' : ''; ?>>Currently On Loan</option>
                                    <option value="available" <?php echo ($_GET['loan_status'] ?? '') === 'available' ? 'selected' : ''; ?>>Available (Not Loaned)</option>
                                </select>
                            </div>
                            <div class="col-md-1 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-search me-1"></i>Filter
                                </button>
                                <a href="index.php" class="btn btn-secondary">
                                    <i class="fas fa-times"></i>
                                </a>
                            </div>
                        </form>
                    </div>

                    <!-- Equipment List -->
                    <div class="equipment-table">
                        <?php if (empty($equipment_list)): ?>
                        <div class="card">
                            <div class="card-body text-center py-5">
                                <i class="fas fa-stethoscope fa-5x text-muted mb-4"></i>
                                <h5 class="text-muted">No Equipment Found</h5>
                                <p class="text-muted">No medical equipment matches your search criteria.</p>
                                <a href="add.php" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Add Equipment
                                </a>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">
                                    <i class="fas fa-list me-2"></i>Equipment List
                                    <small class="text-muted ms-2">(<?php echo count($equipment_list); ?> items)</small>
                                </h6>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead>
                                            <tr>
                                                <th>Equipment ID</th>
                                                <th>Name & Details</th>
                                                <th>Location</th>
                                                <th>Status</th>
                                                <th>Warranty</th>
                                                <th>Scheduled Dates</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($equipment_list as $equipment): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <span class="equipment-id"><?php echo htmlspecialchars($equipment['unique_id'] ?? ''); ?></span>
                                                        <?php if ($equipment['is_critical']): ?>
                                                        <span class="critical-badge ms-2">CRITICAL</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($equipment['name'] ?? ''); ?></strong><br>
                                                        <small class="text-muted">
                                                            <i class="fas fa-industry me-1"></i><?php echo htmlspecialchars($equipment['company'] ?? 'N/A'); ?><br>
                                                            <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($equipment['model'] ?? 'N/A'); ?><br>
                                                            <?php if (!empty($equipment['sr_no'])): ?>
                                                            <i class="fas fa-barcode me-1"></i><?php echo htmlspecialchars($equipment['sr_no']); ?>
                                                            <?php endif; ?>
                                                        </small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="location-display">
                                                        <?php echo htmlspecialchars($equipment['location_display']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php 
                                                    $status_class = '';
                                                    switch($equipment['working_status']) {
                                                        case 'Working': $status_class = 'working-status'; break;
                                                        case 'Under Maintenance': $status_class = 'maintenance-status'; break;
                                                        case 'Under Repair': $status_class = 'repair-status'; break;
                                                        default: $status_class = 'not-working-status'; break;
                                                    }
                                                    ?>
                                                    <div class="status-container">
                                                        <span class="equipment-status <?php echo $status_class; ?>">
                                                            <?php echo htmlspecialchars($equipment['working_status'] ?? 'Unknown'); ?>
                                                        </span>
                                                        
                                                        <?php if (!empty($equipment['current_loan_id']) && $equipment['loan_status'] === 'approved'): ?>
                                                        <div class="loan-status mt-1">
                                                            <span class="badge bg-warning text-dark">
                                                                <i class="fas fa-handshake me-1"></i>On Loan
                                                            </span>
                                                            <div class="loan-details mt-1">
                                                                <small class="text-muted d-block">
                                                                    <i class="fas fa-user me-1"></i>
                                                                    <strong>To:</strong> <?php echo htmlspecialchars($equipment['loan_to_person']); ?>
                                                                </small>
                                                                <small class="text-muted d-block">
                                                                    <i class="fas fa-building me-1"></i>
                                                                    <strong>Dept:</strong> <?php echo htmlspecialchars($equipment['loan_to_department']); ?>
                                                                </small>
                                                                <?php if ($equipment['expected_return_date']): ?>
                                                                <small class="text-muted d-block">
                                                                    <i class="fas fa-calendar me-1"></i>
                                                                    <strong>Due:</strong> <?php echo date('M d, Y', strtotime($equipment['expected_return_date'])); ?>
                                                                    <?php 
                                                                    $days_until_return = floor((strtotime($equipment['expected_return_date']) - time()) / (60 * 60 * 24));
                                                                    if ($days_until_return < 0) {
                                                                        echo '<span class="badge bg-danger ms-1">Overdue</span>';
                                                                    } elseif ($days_until_return <= 3) {
                                                                        echo '<span class="badge bg-warning ms-1">Due Soon</span>';
                                                                    }
                                                                    ?>
                                                                </small>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?php if (!empty($equipment['warranty_due_date'])): ?>
                                                        <?php 
                                                        $warranty_class = 'warranty-' . $equipment['warranty_status'];
                                                        $warranty_text = ucfirst($equipment['warranty_status']);
                                                        ?>
                                                        <span class="equipment-status <?php echo $warranty_class; ?>">
                                                            <?php echo $warranty_text; ?>
                                                        </span><br>
                                                        <small class="text-muted"><?php echo date('Y-m-d', strtotime($equipment['warranty_due_date'])); ?></small>
                                                    <?php else: ?>
                                                        <span class="equipment-status warranty-none">No Warranty</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="d-flex flex-column">
                                                        <?php if (!empty($equipment['next_maintenance_date'])): ?>
                                                        <span class="scheduled-date-badge maintenance-scheduled">
                                                            <i class="fas fa-tools me-1"></i>Maintenance<br>
                                                            <small><?php echo date('M d, Y', strtotime($equipment['next_maintenance_date'])); ?></small>
                                                        </span>
                                                        <?php endif; ?>
                                                        
                                                        <?php if (!empty($equipment['calibration_due_date'])): ?>
                                                        <span class="scheduled-date-badge calibration-scheduled">
                                                            <i class="fas fa-cogs me-1"></i>Calibration<br>
                                                            <small><?php echo date('M d, Y', strtotime($equipment['calibration_due_date'])); ?></small>
                                                        </span>
                                                        <?php endif; ?>
                                                        
                                                        <?php if (empty($equipment['next_maintenance_date']) && empty($equipment['calibration_due_date'])): ?>
                                                        <span class="scheduled-date-badge no-scheduled">
                                                            <i class="fas fa-calendar-times me-1"></i>No Schedule
                                                        </span>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td>
    <div class="btn-group" role="group">
        <!-- View Button -->
        <a href="../../public_view/equipment_view.php?id=<?php echo urlencode($equipment['unique_id']); ?>" class="btn btn-info action-btn" title="View Details">
            <i class="fas fa-eye"></i>
        </a>
        
        <!-- Edit Button -->
        <a href="edit.php?id=<?php echo $equipment['id']; ?>" class="btn btn-warning action-btn" title="Edit Equipment">
            <i class="fas fa-edit"></i>
        </a>
        
        <!-- QR Code Button -->
        <button type="button" class="btn btn-secondary action-btn" title="Generate QR Code" onclick="generateQRCode('<?php echo htmlspecialchars($equipment['unique_id']); ?>')">
            <i class="fas fa-qrcode"></i>
        </button>
        
        <!-- Breakdown Report Button -->
        <a href="breakdown.php?equipment_id=<?php echo $equipment['id']; ?>" class="btn btn-danger action-btn" title="Report Breakdown">
            <i class="fas fa-exclamation-triangle"></i>
        </a>
        
        <!-- Transfer Equipment Button -->
        <a href="transfer_equipment.php?id=<?php echo $equipment['id']; ?>" 
   class="btn btn-success action-btn" 
   title="Transfer Equipment"
   onclick="console.log('Transfer button clicked for equipment ID: <?php echo $equipment['id']; ?>'); return true;">
    <i class="fas fa-exchange-alt"></i>
</a>
    </div>
</td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                     </table>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- QR Code Modal -->
    <div class="modal fade qr-modal" id="qrCodeModal" tabindex="-1" aria-labelledby="qrCodeModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="qrCodeModalLabel">
                        <i class="fas fa-qrcode me-2"></i>Equipment QR Code
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="qrCodeContent">
                    <div class="qr-loading">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Generating QR Code...</span>
                        </div>
                        <p class="mt-3">Generating QR Code...</p>
                    </div>
                </div>
                <div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
    <button type="button" class="btn btn-primary" id="downloadQRCode" style="display: none;">
        <i class="fas fa-download me-1"></i>Download QR Code
    </button>
    <button type="button" class="btn btn-success" id="printQRCode" style="display: none;">
        <i class="fas fa-print me-1"></i>Print QR Code
    </button>
</div>

                    
                </div>
            </div>
        </div>
    </div>

    <!-- Core JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
    
    <!-- jQuery Scrollbar -->
    <script src="<?php echo asset('js/plugin/jquery-scrollbar/jquery.scrollbar.min.js'); ?>"></script>
    
    <!-- Kaiadmin JS -->
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>

    <!-- Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            // MyMediQ Standard Select2 - Always Searchable
            $('.select2').select2({
                theme: 'bootstrap-5',
                width: '100%',
                allowClear: true,
                minimumResultsForSearch: 0, // Always enable search
                placeholder: 'Search and select option'
            });

            // Auto-submit form when filter changes
            $('.select2').on('change', function() {
                $('#filterForm').submit();
            });
            
            // Search input with debounce
            let searchTimeout;
            $('#searchInput').on('input', function() {
                clearTimeout(searchTimeout);
                const searchValue = $(this).val();
                
                // Show/hide clear button
                if (searchValue.length > 0) {
                    $('#clearSearch').show();
                } else {
                    $('#clearSearch').hide();
                }
                
                searchTimeout = setTimeout(function() {
                    if (searchValue.length === 0 || searchValue.length >= 2) {
                        console.log('Search changed:', searchValue);
                        showLoadingState();
                        $('#filterForm').submit();
                    }
                }, 500); // 500ms delay
            });
            
            // Show clear button if search has value on page load
            if ($('#searchInput').val().length > 0) {
                $('#clearSearch').show();
            }
            
            // Clear search button
            $('#clearSearch').on('click', function() {
                $('#searchInput').val('');
                $(this).hide();
                showLoadingState();
                $('#filterForm').submit();
            });
            
            // Clear search on Escape key
            $('#searchInput').on('keydown', function(e) {
                if (e.key === 'Escape') {
                    $(this).val('');
                    $('#clearSearch').hide();
                    showLoadingState();
                    $('#filterForm').submit();
                }
            });
            
            // Manual form submit
            $('#filterForm').on('submit', function(e) {
                showLoadingState();
            });
            
            function showLoadingState() {
                const submitBtn = $('#filterForm button[type="submit"]');
                if (!submitBtn.prop('disabled')) {
                    submitBtn.html('<i class="fas fa-spinner fa-spin me-1"></i>Loading...');
                    submitBtn.prop('disabled', true);
                }
                
                // Show loading overlay on dropdown elements
                $('.searchable-select input').addClass('opacity-50');
                $('#searchInput').addClass('opacity-50');
            }
            
            function initSearchableDropdowns() {
                $('.searchable-select').each(function() {
                    const $wrapper = $(this);
                    const $input = $wrapper.find('input[type="text"]');
                    const $dropdown = $wrapper.find('.dropdown-menu');
                    const $hiddenInput = $wrapper.find('input[type="hidden"]');
                    const $items = $dropdown.find('.dropdown-item');
                    
                    // Toggle dropdown on input click
                    $input.on('click', function(e) {
                        e.stopPropagation();
                        closeAllDropdowns();
                        $dropdown.addClass('show');
                        $input.removeAttr('readonly');
                        $input.focus();
                    });
                    
                    // Filter items on input
                    $input.on('input', function() {
                        const searchTerm = $(this).val().toLowerCase();
                        let hasVisibleItems = false;
                        
                        $items.each(function() {
                            const itemText = $(this).text().toLowerCase();
                            if (itemText.includes(searchTerm) || $(this).data('value') === '') {
                                $(this).show();
                                hasVisibleItems = true;
                            } else {
                                $(this).hide();
                            }
                        });
                        
                        // Show "no results" if needed
                        if (!hasVisibleItems && searchTerm.length > 0) {
                            if ($dropdown.find('.no-results').length === 0) {
                                $dropdown.append('<div class="no-results">No results found</div>');
                            }
                        } else {
                            $dropdown.find('.no-results').remove();
                        }
                    });
                    
                    // Handle item selection
                    $items.on('click', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        
                        const value = $(this).data('value');
                        const text = $(this).text();
                        
                        // Update hidden input
                        $hiddenInput.val(value);
                        
                        // Update display input
                        $input.val(text);
                        $input.attr('readonly', true);
                        
                        // Update selected state
                        $items.removeClass('selected');
                        if (value) {
                            $(this).addClass('selected');
                        }
                        
                        // Close dropdown
                        $dropdown.removeClass('show');
                        
                        // Trigger form submission
                        console.log('Filter changed:', $hiddenInput.attr('name'), '=', value);
                        showLoadingState();
                        setTimeout(function() {
                            $('#filterForm').submit();
                        }, 100);
                    });
                    
                    // Handle keyboard navigation
                    $input.on('keydown', function(e) {
                        const $visibleItems = $items.filter(':visible');
                        let $activeItem = $visibleItems.filter('.active');
                        
                        if (e.key === 'ArrowDown') {
                            e.preventDefault();
                            if ($activeItem.length === 0) {
                                $visibleItems.first().addClass('active');
                            } else {
                                $activeItem.removeClass('active');
                                const nextIndex = $visibleItems.index($activeItem) + 1;
                                if (nextIndex < $visibleItems.length) {
                                    $visibleItems.eq(nextIndex).addClass('active');
                                } else {
                                    $visibleItems.first().addClass('active');
                                }
                            }
                        } else if (e.key === 'ArrowUp') {
                            e.preventDefault();
                            if ($activeItem.length === 0) {
                                $visibleItems.last().addClass('active');
                            } else {
                                $activeItem.removeClass('active');
                                const prevIndex = $visibleItems.index($activeItem) - 1;
                                if (prevIndex >= 0) {
                                    $visibleItems.eq(prevIndex).addClass('active');
                                } else {
                                    $visibleItems.last().addClass('active');
                                }
                            }
                        } else if (e.key === 'Enter') {
                            e.preventDefault();
                            if ($activeItem.length > 0) {
                                $activeItem.click();
                            }
                        } else if (e.key === 'Escape') {
                            $dropdown.removeClass('show');
                            $input.attr('readonly', true);
                        }
                    });
                });
            }
            
            function closeAllDropdowns() {
                $('.dropdown-menu').removeClass('show');
                $('.searchable-select input[type="text"]').attr('readonly', true);
                $('.dropdown-item').removeClass('active');
            }
            
            function setInitialValues() {
                $('.searchable-select').each(function() {
                    const $wrapper = $(this);
                    const $input = $wrapper.find('input[type="text"]');
                    const $hiddenInput = $wrapper.find('input[type="hidden"]');
                    const $selectedItem = $wrapper.find('.dropdown-item.selected');
                    
                    if ($selectedItem.length > 0) {
                        $input.val($selectedItem.text());
                    } else if ($hiddenInput.val() === '') {
                        $input.val($wrapper.find('.dropdown-item[data-value=""]').text());
                    }
                });
            }
            
            // Close dropdowns when clicking outside
            $(document).on('click', function() {
                closeAllDropdowns();
            });
            
            // Focus search input with Ctrl+F
            $(document).on('keydown', function(e) {
                if (e.ctrlKey && e.key === 'f') {
                    e.preventDefault();
                    $('#searchInput').focus();
                }
            });
            
            // Debug: Show current filter values
            console.log('Current filters:', {
                search: '<?php echo $_GET['search'] ?? ''; ?>',
                department: '<?php echo $_GET['department'] ?? ''; ?>',
                status: '<?php echo $_GET['status'] ?? ''; ?>',
                critical: '<?php echo $_GET['critical'] ?? ''; ?>',
                warranty: '<?php echo $_GET['warranty'] ?? ''; ?>'
            });
        });

        // QR Code Generation Function
function generateQRCode(equipmentId) {
    $('#qrCodeModal').modal('show');
    $('#qrCodeContent').html(`
        <div class="qr-loading">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Generating QR Code...</span>
            </div>
            <p class="mt-3">Generating QR Code...</p>
        </div>
    `);
    $('#downloadQRCode').hide();
    $('#printQRCode').hide(); // Hide print button initially
    
    $.ajax({
        url: 'generate_qrcode.php',
        method: 'GET',
        data: { equipment_id: equipmentId },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                $('#qrCodeContent').html(`
                    <h6>${response.equipment_name}</h6>
                    <p class="text-muted">Equipment ID: ${response.equipment_id}</p>
                    <div class="qr-code-container">
                        <img src="${response.qr_image}" alt="QR Code" class="img-fluid">
                    </div>
                    <small class="text-muted">Scan this QR code to view equipment details</small>
                `);
                
                // Show and handle download button
                $('#downloadQRCode').show().off('click').on('click', function() {
                    const link = document.createElement('a');
                    link.href = response.qr_image;
                    link.download = `qr_code_${response.equipment_id}.png`;
                    link.click();
                });

                // Show and handle print button
$('#printQRCode').show().off('click').on('click', function() {
    const printWindow = window.open('', '_blank', 'width=800,height=600');
    printWindow.document.write(`
        <html>
        <head>
            <title>Print QR Code - ${response.equipment_name}</title>
            <style>
                body { margin: 0; padding: 20px; text-align: center; }
                img { max-width: 100%; height: auto; }
                @media print { body { padding: 0; } }
            </style>
        </head>
        <body>
            <div>
                <img src="${response.qr_image}" onload="setTimeout(function(){ window.print(); }, 500);">
            </div>
        </body>
        </html>
    `);
    printWindow.document.close();
});
            } else {
                $('#qrCodeContent').html(`
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Error generating QR code: ${response.error}
                    </div>
                `);
            }
        },
        error: function() {
            $('#qrCodeContent').html(`
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Failed to generate QR code. Please try again.
                </div>
            `);
        }
    });
}
        // Export function placeholder
        function exportData() {
            alert('Export functionality will be implemented soon!');
        }
    </script>