<?php
session_start();
require_once '../../../config/config.php';
require_once '../../../includes/permission_check.php';

checkPagePermission('medical_equipment.view');

$pageTitle = 'Equipment Information';
$activeMenu = 'medical-equipment';

$equipment_id = $_GET['id'] ?? null;
if (!$equipment_id) {
    $_SESSION['error_message'] = "Equipment ID is required.";
    header('Location: ' . url('assets-management/medical-equipment/'));
    exit;
}

$equipment = null;
$breakdown_reports = [];

try {
    $pdo = getDatabaseConnection();
    
    $stmt = $pdo->prepare("
        SELECT e.*, d.name as department_name, d.short_name as dept_short 
        FROM equipments e 
        LEFT JOIN departments d ON e.department = d.id 
        WHERE e.unique_id = ? AND e.deleted_at IS NULL
    ");
    $stmt->execute([$equipment_id]);
    $equipment = $stmt->fetch();
    
    if (!$equipment) {
        $_SESSION['error_message'] = "Equipment not found.";
        header('Location: ' . url('assets-management/medical-equipment/'));
        exit;
    }
    
    $stmt = $pdo->prepare("
        SELECT * FROM breakdown_calls 
        WHERE equipment_unique_id = ?
        ORDER BY reported_at DESC
        LIMIT 10
    ");
    $stmt->execute([$equipment['unique_id']]);
    $breakdown_reports = $stmt->fetchAll();
    
} catch (Exception $e) {
    $_SESSION['error_message'] = "Error loading equipment data: " . $e->getMessage();
     header('Location: ' . url('assets-management/medical-equipment/'));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title><?php echo htmlspecialchars($equipment['name'] ?? 'Equipment'); ?> - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
     <style>
        .critical-badge {
            background: linear-gradient(45deg, #dc3545, #fd7e14);
            color: white;
            font-size: 0.7rem;
            padding: 0.2rem 0.4rem;
            border-radius: 10px;
            animation: pulse 2s infinite;
            display: inline-block;
        }
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.7; }
            100% { opacity: 1; }
        }
    </style>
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
                            <h3 class="fw-bold mb-3"><i class="fas fa-stethoscope me-2"></i><?php echo $pageTitle; ?></h3>
                            <h6 class="op-7 mb-2"><?php echo htmlspecialchars($equipment['name']); ?></h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="details_equipments.php?unique_id=<?php echo urlencode($equipment_id); ?>" class="btn btn-secondary btn-round">
                                <i class="fas fa-arrow-left me-2"></i>Back to Scan Details
                            </a>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <div class="d-flex justify-content-between align-items-center">
                                <h4 class="card-title text-white mb-0">
                                    <?php echo htmlspecialchars($equipment['name'] . ' - ' . $equipment['model']); ?>
                                </h4>
                                <span class="badge bg-light text-dark"><?php echo htmlspecialchars($equipment['unique_id']); ?></span>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <ul class="list-group list-group-flush">
                                        <li class="list-group-item"><strong>Status:</strong> <span class="badge bg-<?php echo strtolower($equipment['working_status']) == 'working' ? 'success' : 'danger'; ?>"><?php echo htmlspecialchars($equipment['working_status']); ?></span></li>
                                        <li class="list-group-item"><strong>Department:</strong> <?php echo htmlspecialchars($equipment['department_name'] ?? 'N/A'); ?></li>
                                        <li class="list-group-item"><strong>Room No:</strong> <?php echo htmlspecialchars($equipment['Room_No'] ?? 'N/A'); ?></li>
                                        <li class="list-group-item"><strong>Manufacturer:</strong> <?php echo htmlspecialchars($equipment['company'] ?? 'N/A'); ?></li>
                                         <?php if ($equipment['is_critical']): ?>
                                            <li class="list-group-item"><strong>Criticality:</strong> <span class="critical-badge">CRITICAL</span></li>
                                        <?php endif; ?>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <ul class="list-group list-group-flush">
                                        <li class="list-group-item"><strong>Serial Number:</strong> <?php echo htmlspecialchars($equipment['sr_no'] ?? 'N/A'); ?></li>
                                        <li class="list-group-item"><strong>Installation Date:</strong> <?php echo $equipment['date_of_installation'] ? date('d-M-Y', strtotime($equipment['date_of_installation'])) : 'N/A'; ?></li>
                                        <li class="list-group-item"><strong>Warranty End:</strong> <?php echo $equipment['warranty_end_date'] ? date('d-M-Y', strtotime($equipment['warranty_end_date'])) : 'N/A'; ?></li>
                                        <li class="list-group-item"><strong>Last Calibration:</strong> <?php echo $equipment['last_calibration_date'] ? date('d-M-Y', strtotime($equipment['last_calibration_date'])) : 'N/A'; ?></li>
                                        <li class="list-group-item"><strong>Next Calibration:</strong> <?php echo $equipment['next_calibration_date'] ? date('d-M-Y', strtotime($equipment['next_calibration_date'])) : 'N/A'; ?></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title"><i class="fas fa-history me-2"></i>Recent Breakdown History</h4>
                        </div>
                        <div class="card-body">
                             <?php if (empty($breakdown_reports)): ?>
                                <div class="alert alert-info">No breakdown history found for this equipment.</div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Call No</th>
                                                <th>Reported At</th>
                                                <th>Status</th>
                                                <th>Priority</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($breakdown_reports as $report): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($report['call_number']); ?></td>
                                                <td><?php echo date('d-M-Y h:i A', strtotime($report['reported_at'])); ?></td>
                                                <td><span class="badge bg-warning"><?php echo htmlspecialchars($report['status']); ?></span></td>
                                                <td><?php echo htmlspecialchars($report['priority']); ?></td>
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
            <?php include '../../../includes/footer.php'; ?>
        </div>
    </div>
    <!-- Core JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>
</body>
</html> 