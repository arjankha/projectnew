<?php
session_start();
require_once '../../../config/config.php';
require_once '../../../includes/permission_check.php';

// Check if user is logged in and has permission
checkPagePermission('medical_equipment.view');

$pageTitle = 'Equipment Details';
$activeMenu = 'assets-management';

$equipment_unique_id = $_GET['id'] ?? null;
if (!$equipment_unique_id) {
    $_SESSION['error_message'] = "No equipment ID provided.";
    header('Location: ' . url('assets-management/medical-equipment/scan/'));
    exit;
}

$equipment = null;
$breakdown_reports = [];
$pm_history = [];
$calibration_history = [];

try {
    $pdo = getDatabaseConnection();
    
    // Get equipment details
    $stmt = $pdo->prepare("
        SELECT e.*, d.name as department_name, d.short_name as dept_short 
        FROM equipments e 
        LEFT JOIN departments d ON e.department = d.id 
        WHERE e.unique_id = ? AND e.deleted_at IS NULL
    ");
    $stmt->execute([$equipment_unique_id]);
    $equipment = $stmt->fetch();
    
    if (!$equipment) {
        $_SESSION['error_message'] = "Equipment with ID {$equipment_unique_id} not found.";
        header('Location: ' . url('assets-management/medical-equipment/scan/'));
        exit;
    }
    
    $equipment_id = $equipment['id'];

    // Get breakdown reports from master breakdown_calls table
    $stmt = $pdo->prepare("
        SELECT * FROM breakdown_calls 
        WHERE equipment_unique_id = ?
        ORDER BY reported_at DESC
        LIMIT 10
    ");
    $stmt->execute([$equipment['unique_id']]);
    $breakdown_reports = $stmt->fetchAll();

    // Get Preventive Maintenance history
    $stmt = $pdo->prepare("
        SELECT * FROM preventive_maintenance 
        WHERE equipment_id = ? 
        ORDER BY maintenance_date DESC 
        LIMIT 10
    ");
    $stmt->execute([$equipment_id]);
    $pm_history = $stmt->fetchAll();
    
    // Get Calibration history
    $stmt = $pdo->prepare("
        SELECT * FROM calibrations 
        WHERE equip_id = ? 
        ORDER BY date_of_calibration DESC 
        LIMIT 10
    ");
    $stmt->execute([$equipment_id]);
    $calibration_history = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error_message = "Error loading equipment data: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title><?php echo $pageTitle; ?> - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />

    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/fonts.min.css'); ?>" />
</head>
<body>
    <div class="wrapper">
        <?php include '../../../includes/sidebar.php'; ?>
        <div class="main-panel">
            <?php include '../../../includes/navbar.php'; ?>
            <div class="container">
                <div class="page-inner">
                    <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
                        <div>
                            <h3 class="fw-bold mb-3">Equipment Details</h3>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                             <a href="equipment_view.php?id=<?php echo urlencode($equipment_unique_id); ?>" class="btn btn-primary btn-round">
                                <i class="fas fa-eye me-2"></i>Full Details
                            </a>
                            <a href="report_breakdown.php?id=<?php echo urlencode($equipment_unique_id); ?>" class="btn btn-warning btn-round">
                                <i class="fas fa-exclamation-triangle me-2"></i>Report Breakdown
                            </a>
                            <a href="request_loan.php?id=<?php echo urlencode($equipment_unique_id); ?>" class="btn btn-info btn-round">
                                <i class="fas fa-hand-holding me-2"></i>Request Loan
                            </a>
                            <a href="index.php" class="btn btn-secondary btn-round">
                                <i class="fas fa-arrow-left me-2"></i>Back to Search
                            </a>
                        </div>
                    </div>

                    <?php if (isset($error_message)): ?>
                        <div class="alert alert-danger"><?php echo $error_message; ?></div>
                    <?php endif; ?>

                    <!-- Success Message -->
                    <?php if (isset($_SESSION['success_message'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong><i class="fas fa-check-circle me-2"></i>Success!</strong> 
                            <?php 
                                echo $_SESSION['success_message']; 
                                unset($_SESSION['success_message']); // Clear the message after displaying
                            ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (!isset($error_message)): ?>
                    <div class="row">
                        <div class="col-md-12">
                                    <div class="card">
                                        <div class="card-header">
                                    <div class="d-flex align-items-center">
                                        <h4 class="card-title">
                                            <i class="fas fa-stethoscope"></i> 
                                            <?php echo htmlspecialchars($equipment['name']); ?> 
                                            (<span class="text-muted"><?php echo htmlspecialchars($equipment['unique_id']); ?></span>)
                                        </h4>
                                        <div class="ms-auto">
                                            <span class="badge bg-<?php 
                                                echo match($equipment['working_status']) {
                                                    'Working' => 'success',
                                                    'Under Maintenance' => 'warning',
                                                    'Under Repair' => 'info',
                                                    'Not Working' => 'danger',
                                                    default => 'secondary'
                                                };
                                            ?>">
                                                <?php echo htmlspecialchars($equipment['working_status'] ?? 'Unknown'); ?>
                                            </span>
                                             <?php if ($equipment['is_critical']): ?>
                                                <span class="badge bg-danger ms-2">
                                                    <i class="fas fa-exclamation-triangle"></i> CRITICAL
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-md-6">
                                            <h5><i class="fas fa-info-circle text-primary"></i> Basic Information</h5>
                                            <table class="table table-sm table-striped">
                                                <tr><th>Short Name</th><td><?php echo htmlspecialchars($equipment['short_name'] ?? 'N/A'); ?></td></tr>
                                                <tr><th>Manufacturer</th><td><?php echo htmlspecialchars($equipment['company'] ?? 'N/A'); ?></td></tr>
                                                <tr><th>Model</th><td><?php echo htmlspecialchars($equipment['model'] ?? 'N/A'); ?></td></tr>
                                                <tr><th>Serial Number</th><td><?php echo htmlspecialchars($equipment['sr_no'] ?? 'N/A'); ?></td></tr>
                                            </table>
                                                </div>
                                                <div class="col-md-6">
                                            <h5><i class="fas fa-map-marker-alt text-success"></i> Location & Dates</h5>
                                            <table class="table table-sm table-striped">
                                                <tr><th>Department</th><td><span class="badge bg-primary"><?php echo htmlspecialchars($equipment['department_name'] ?? 'N/A'); ?></span></td></tr>
                                                <tr><th>Room</th><td><?php echo htmlspecialchars($equipment['Room_No'] ?? 'N/A'); ?></td></tr>
                                                <tr><th>Installation Date</th><td><?php echo $equipment['date_of_installation'] ? date('M d, Y', strtotime($equipment['date_of_installation'])) : 'N/A'; ?></td></tr>
                                                <tr>
                                                    <th>Warranty</th>
                                                    <td>
                                                    <?php 
                                                        if ($equipment['warranty_due_date']) {
                                                            $warranty_date = strtotime($equipment['warranty_due_date']);
                                                            $current_date = time();
                                                            $days_diff = floor(($warranty_date - $current_date) / (60 * 60 * 24));
                                                            
                                                            if ($days_diff < 0) {
                                                                echo '<span class="badge bg-danger">Expired</span>';
                                                            } elseif ($days_diff <= 30) {
                                                                echo '<span class="badge bg-warning">Expiring Soon</span>';
                                                            } else {
                                                                echo '<span class="badge bg-success">Valid</span>';
                                                            }
                                                            echo ' <small class="text-muted">(' . date('M d, Y', $warranty_date) . ')</small>';
                                                        } else {
                                                            echo '<span class="badge bg-secondary">N/A</span>';
                                                        }
                                                    ?>
                                                    </td>
                                                </tr>
                                            </table>
                                                </div>
                                            </div>
                                            <hr>
                                     <div class="row">
                                        <div class="col-12">
                                            <h5><i class="fas fa-cogs text-info"></i> Description & Specifications</h5>
                                            <p><strong>Description:</strong> <?php echo nl2br(htmlspecialchars($equipment['notes'] ?? 'N/A')); ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <!-- Breakdown History -->
                        <div class="col-lg-6">
                            <div class="card">
                                <div class="card-header"><h4 class="card-title"><i class="fas fa-exclamation-triangle text-danger"></i> Breakdown History</h4></div>
                                <div class="card-body">
                                    <?php if (empty($breakdown_reports)): ?>
                                        <p class="text-muted text-center">No breakdown history found.</p>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table class="table table-sm table-hover">
                                                <thead><tr><th>Call #</th><th>Reported On</th><th>Status</th><th>Priority</th></tr></thead>
                                                <tbody>
                                                <?php foreach($breakdown_reports as $report): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($report['call_number']); ?></td>
                                                        <td><?php echo date('d M, Y H:i', strtotime($report['reported_at'])); ?></td>
                                                        <td><span class="badge bg-info"><?php echo ucfirst(str_replace('_', ' ', $report['call_status'])); ?></span></td>
                                                        <td><span class="badge bg-warning"><?php echo ucfirst($report['priority']); ?></span></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Preventive Maintenance -->
                        <div class="col-lg-6">
                            <div class="card">
                                <div class="card-header"><h4 class="card-title"><i class="fas fa-tools text-success"></i> Preventive Maintenance</h4></div>
                                <div class="card-body">
                                     <?php if (empty($pm_history)): ?>
                                        <p class="text-muted text-center">No preventive maintenance history found.</p>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table class="table table-sm table-hover">
                                                <thead><tr><th>Date</th><th>Next Due</th><th>Type</th></tr></thead>
                                                <tbody>
                                                <?php foreach($pm_history as $pm): ?>
                                                    <tr>
                                                        <td><?php echo date('d M, Y', strtotime($pm['maintenance_date'])); ?></td>
                                                        <td><?php echo date('d M, Y', strtotime($pm['next_maintenance_date'])); ?></td>
                                                        <td><span class="badge bg-primary"><?php echo htmlspecialchars($pm['call_type']); ?></span></td>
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

                    <div class="row">
                        <!-- Calibration History -->
                        <div class="col-lg-6">
                            <div class="card">
                                <div class="card-header"><h4 class="card-title"><i class="fas fa-balance-scale text-primary"></i> Calibration History</h4></div>
                                <div class="card-body">
                                    <?php if (empty($calibration_history)): ?>
                                        <p class="text-muted text-center">No calibration history found.</p>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table class="table table-sm table-hover">
                                                <thead><tr><th>Date</th><th>Next Due</th><th>Company</th><th>Certificate</th></tr></thead>
                                                <tbody>
                                                <?php foreach($calibration_history as $cal): ?>
                                                    <tr>
                                                        <td><?php echo date('d M, Y', strtotime($cal['date_of_calibration'])); ?></td>
                                                        <td><?php echo date('d M, Y', strtotime($cal['due_date'])); ?></td>
                                                        <td><?php echo htmlspecialchars($cal['company']); ?></td>
                                                        <td><?php echo htmlspecialchars($cal['certificate_no']); ?></td>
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

                    <?php endif; ?>
                </div>
            </div>
            <?php include '../../../includes/footer.php'; ?>
        </div>
    </div>

    <!-- Core JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/plugin/jquery-scrollbar/jquery.scrollbar.min.js'); ?>"></script>
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>
</body>
</html>
