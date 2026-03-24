<?php
session_start();
require_once '../../config/config.php';

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Get calibrations with equipment details - using ONLY existing columns
    $stmt = $pdo->prepare("
        SELECT c.*, e.name as equipment_name, e.unique_id, e.company as equipment_company, 
               e.model, d.name as department_name,
               CASE 
                   WHEN c.due_date < CURDATE() THEN 'overdue'
                   WHEN c.due_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'due_soon'
                   ELSE 'current'
               END as calibration_status
        FROM calibrations c
        LEFT JOIN equipments e ON c.equip_id = e.id
        LEFT JOIN departments d ON e.department = d.id
        WHERE c.deleted_at IS NULL
        ORDER BY c.due_date ASC, c.created_at DESC
    ");
    $stmt->execute();
    $calibrations = $stmt->fetchAll();
    
    // Get summary statistics
    $stats_stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_calibrations,
            SUM(CASE WHEN due_date < CURDATE() THEN 1 ELSE 0 END) as overdue_count,
            SUM(CASE WHEN due_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) AND due_date >= CURDATE() THEN 1 ELSE 0 END) as due_soon_count,
            SUM(CASE WHEN due_date > DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as current_count
        FROM calibrations 
        WHERE deleted_at IS NULL
    ");
    $stats_stmt->execute();
    $stats = $stats_stmt->fetch();
    
} catch (Exception $e) {
    $error_message = "Database error: " . $e->getMessage();
    $calibrations = [];
    $stats = ['total_calibrations' => 0, 'overdue_count' => 0, 'due_soon_count' => 0, 'current_count' => 0];
}

// Handle success message
$success_message = '';
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

// Handle error message
$error_message = '';
if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Calibration Management - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    
    <style>
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 15px;
            color: white;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        .stat-item {
            text-align: center;
            padding: 1rem;
        }
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            display: block;
        }
        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        .filter-section {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .table-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .table th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            font-weight: 600;
            padding: 1rem 0.75rem;
        }
        .table td {
            padding: 0.75rem;
            vertical-align: middle;
            border-bottom: 1px solid #e9ecef;
        }
        .table tbody tr:hover {
            background-color: #f8f9fa;
        }
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
        }
        .status-current {
            background-color: #d4edda;
            color: #155724;
        }
        .status-due-soon {
            background-color: #fff3cd;
            color: #856404;
        }
        .status-overdue {
            background-color: #f8d7da;
            color: #721c24;
        }
        .action-buttons {
            display: flex;
            gap: 0.25rem;
            flex-wrap: wrap;
        }
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
        }
        .equipment-name {
            font-weight: 600;
            color: #333;
        }
        .unique-id {
            font-size: 0.85rem;
            color: #666;
        }
        .call-type-internal {
            background-color: #e3f2fd;
            color: #1976d2;
        }
        .call-type-external {
            background-color: #fff3e0;
            color: #f57c00;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include '../../includes/sidebar.php'; ?>

        <div class="main-panel">
            <?php include '../../includes/navbar.php'; ?>

            <div class="container">
                <div class="page-inner">
                    <!-- Page Header -->
                    <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
                        <div>
                            <h3 class="fw-bold mb-3">
                                <i class="fas fa-balance-scale me-2 text-primary"></i>Calibration Management
                            </h3>
                            <h6 class="op-7 mb-2">Track and manage equipment calibrations</h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="create_calibration.php" class="btn btn-primary btn-round">
                                <i class="fas fa-plus me-2"></i>Add Calibration
                            </a>
                            <button class="btn btn-info btn-round ms-2" onclick="window.print()">
                                <i class="fas fa-print me-2"></i>Print Report
                            </button>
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
                    <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong><i class="fas fa-exclamation-circle me-2"></i>Error!</strong> <?php echo htmlspecialchars($error_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <!-- Statistics Cards -->
                    <div class="stats-card">
                        <div class="row">
                            <div class="col-md-3 stat-item">
                                <span class="stat-number"><?php echo $stats['total_calibrations']; ?></span>
                                <span class="stat-label">Total Calibrations</span>
                            </div>
                            <div class="col-md-3 stat-item">
                                <span class="stat-number text-danger"><?php echo $stats['overdue_count']; ?></span>
                                <span class="stat-label">Overdue</span>
                            </div>
                            <div class="col-md-3 stat-item">
                                <span class="stat-number text-warning"><?php echo $stats['due_soon_count']; ?></span>
                                <span class="stat-label">Due Soon (30 days)</span>
                            </div>
                            <div class="col-md-3 stat-item">
                                <span class="stat-number text-success"><?php echo $stats['current_count']; ?></span>
                                <span class="stat-label">Current</span>
                            </div>
                        </div>
                    </div>

                    <!-- Simplified Filter Section - Only 3 Searchable Fields -->
                    <div class="filter-section">
                        <h6 class="mb-3"><i class="fas fa-filter me-2"></i>Filter & Search</h6>
                        <div class="row align-items-end">
                            <div class="col-md-3">
                                <label class="form-label">Department</label>
                                <input type="text" class="form-control" id="search_department" placeholder="Search by department name">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Equipment</label>
                                <input type="text" class="form-control" id="search_equipment" placeholder="Search by equipment name or unique ID">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Call Type</label>
                                <select class="form-select" id="call_type_filter">
                                    <option value="">All Types</option>
                                    <option value="internal">Internal</option>
                                    <option value="external">External</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="button" class="btn btn-secondary w-100" onclick="clearFilters()">
                                    <i class="fas fa-times me-1"></i>Clear All
                                </button>
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-md-12">
                                <small class="text-muted">Total Records: <span id="record_count"><?php echo count($calibrations); ?></span></small>
                            </div>
                        </div>
                    </div>

                    <!-- Calibration Table -->
                    <div class="table-container">
                        <?php if (empty($calibrations)): ?>
                        <div class="p-5 text-center">
                            <i class="fas fa-balance-scale fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No calibration records found</h5>
                            <p class="text-muted">Start by adding your first equipment calibration record.</p>
                            <a href="create_calibration.php" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>Add First Calibration
                            </a>
                        </div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th style="width: 15%;">Equipment</th>
                                        <th style="width: 10%;">Department</th>
                                        <th style="width: 10%;">Company/Model</th>
                                        <th style="width: 8%;">Call Type</th>
                                        <th style="width: 8%;">Status</th>
                                        <th style="width: 10%;">Last Calibration</th>
                                        <th style="width: 10%;">Due Date</th>
                                        <th style="width: 12%;">Contact Info</th>
                                        <th style="width: 17%;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="calibration_tbody">
                                    <?php foreach ($calibrations as $calibration): ?>
                                    <tr class="calibration-row" 
                                        data-department="<?php echo htmlspecialchars(strtolower($calibration['department_name'] ?? '')); ?>"
                                        data-equipment="<?php echo htmlspecialchars(strtolower($calibration['equipment_name'] . ' ' . $calibration['unique_id'])); ?>"
                                        data-call-type="<?php echo htmlspecialchars(strtolower($calibration['call_type'] ?? '')); ?>">
                                        
                                        <!-- Equipment Column -->
                                        <td>
                                            <div class="equipment-name"><?php echo htmlspecialchars($calibration['equipment_name'] ?? 'N/A'); ?></div>
                                            <div class="unique-id"><?php echo htmlspecialchars($calibration['unique_id'] ?? 'N/A'); ?></div>
                                        </td>
                                        
                                        <!-- Department Column -->
                                        <td>
                                            <span class="badge bg-light text-dark"><?php echo htmlspecialchars($calibration['department_name'] ?? 'N/A'); ?></span>
                                        </td>
                                        
                                        <!-- Company/Model Column -->
                                        <td>
                                            <div style="font-size: 0.9rem;">
                                                <strong><?php echo htmlspecialchars($calibration['equipment_company'] ?? 'N/A'); ?></strong><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($calibration['model'] ?? 'N/A'); ?></small>
                                            </div>
                                        </td>
                                        
                                        <!-- Call Type Column -->
                                        <td>
                                            <span class="badge call-type-<?php echo strtolower($calibration['call_type'] ?? 'internal'); ?>">
                                                <?php echo ucfirst($calibration['call_type'] ?? 'Internal'); ?>
                                            </span>
                                        </td>
                                        
                                        <!-- Status Column -->
                                        <td>
                                            <span class="status-badge status-<?php echo $calibration['calibration_status']; ?>">
                                                <?php 
                                                switch($calibration['calibration_status']) {
                                                    case 'overdue': echo 'Overdue'; break;
                                                    case 'due_soon': echo 'Due Soon'; break;
                                                    default: echo 'Current'; break;
                                                }
                                                ?>
                                            </span>
                                        </td>
                                        
                                        <!-- Last Calibration Column -->
                                        <td>
                                            <?php echo $calibration['calibration_date'] ? date('M d, Y', strtotime($calibration['calibration_date'])) : 'N/A'; ?>
                                        </td>
                                        
                                        <!-- Due Date Column -->
                                        <td>
                                            <span class="<?php echo $calibration['calibration_status'] == 'overdue' ? 'text-danger fw-bold' : ($calibration['calibration_status'] == 'due_soon' ? 'text-warning fw-bold' : 'text-success'); ?>">
                                                <?php echo $calibration['due_date'] ? date('M d, Y', strtotime($calibration['due_date'])) : 'N/A'; ?>
                                            </span>
                                        </td>
                                        
                                        <!-- Contact Info Column -->
                                        <td>
                                            <div style="font-size: 0.85rem;">
                                                <?php echo htmlspecialchars($calibration['contact_person'] ?? 'N/A'); ?><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($calibration['contact_number'] ?? 'N/A'); ?></small>
                                            </div>
                                        </td>
                                        
                                        <!-- Actions Column (No Delete Button) -->
                                        <td>
                                            <div class="action-buttons">
                                                <button class="btn btn-sm btn-outline-primary" onclick="viewCalibration(<?php echo $calibration['id']; ?>)" title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-warning" onclick="editCalibration(<?php echo $calibration['id']; ?>)" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-success" onclick="completeCalibration(<?php echo $calibration['id']; ?>)" title="Mark Complete">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
        <!-- Kaiadmin JS -->
        <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>
               <!-- jQuery Scrollbar -->
       <script src="<?php echo asset('js/plugin/jquery-scrollbar/jquery.scrollbar.min.js'); ?>"></script>

    
    <script>
        $(document).ready(function() {
            // All 3 filter fields functionality
            $('#call_type_filter').change(function() {
                filterCalibrations();
            });
            
            // Real-time searchable inputs
            $('#search_department, #search_equipment').on('input', function() {
                filterCalibrations();
            });
        });
        
        function filterCalibrations() {
            const searchDepartment = $('#search_department').val().toLowerCase();
            const callTypeFilter = $('#call_type_filter').val().toLowerCase();
            const searchEquipment = $('#search_equipment').val().toLowerCase();
            
            let visibleCount = 0;
            
            $('.calibration-row').each(function() {
                const row = $(this);
                const department = row.data('department');
                const equipment = row.data('equipment');
                const callType = row.data('call-type');
                
                let show = true;
                
                // Department search
                if (searchDepartment && department.indexOf(searchDepartment) === -1) {
                    show = false;
                }
                
                // Call type filter
                if (callTypeFilter && callType !== callTypeFilter) {
                    show = false;
                }
                
                // Equipment search
                if (searchEquipment && equipment.indexOf(searchEquipment) === -1) {
                    show = false;
                }
                
                if (show) {
                    row.show();
                    visibleCount++;
                } else {
                    row.hide();
                }
            });
            
            // Update record count
            $('#record_count').text(visibleCount);
        }
        
        function clearFilters() {
            $('#search_department').val('');
            $('#call_type_filter').val('');
            $('#search_equipment').val('');
            $('.calibration-row').show();
            $('#record_count').text($('.calibration-row').length);
        }
        
        function viewCalibration(id) {
            window.location.href = 'view_calibration.php?id=' + id;
        }
        
        function editCalibration(id) {
            window.location.href = 'edit_calibration.php?id=' + id;
        }
        
        function completeCalibration(id) {
            if (confirm('Mark this calibration as complete and schedule next calibration for one year from now?')) {
                window.location.href = 'complete_calibration.php?id=' + id;
            }
        }
    </script>
</body>
</html>