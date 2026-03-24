<?php
session_start();
require_once '../../config/config.php';

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

$calibration_id = $_GET['id'] ?? '';
if (empty($calibration_id)) {
    $_SESSION['error_message'] = 'Invalid calibration ID';
    header('Location: calibration.php');
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Get calibration details with equipment information
    $stmt = $pdo->prepare("
        SELECT c.*, e.name as equipment_name, e.unique_id, e.company as equipment_company, 
               e.model, d.name as department_name
        FROM calibrations c
        LEFT JOIN equipments e ON c.equip_id = e.id
        LEFT JOIN departments d ON e.department = d.id
        WHERE c.id = ? AND c.deleted_at IS NULL
    ");
    $stmt->execute([$calibration_id]);
    $calibration = $stmt->fetch();
    
    if (!$calibration) {
        $_SESSION['error_message'] = 'Calibration record not found';
        header('Location: calibration.php');
        exit;
    }
    
} catch (Exception $e) {
    $_SESSION['error_message'] = 'Database error: ' . $e->getMessage();
    header('Location: calibration.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>View Calibration - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    
    <style>
        .detail-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .detail-row {
            padding: 0.75rem 0;
            border-bottom: 1px solid #f1f1f1;
        }
        .detail-row:last-child {
            border-bottom: none;
        }
        .detail-label {
            font-weight: 600;
            color: #666;
            margin-bottom: 0.25rem;
        }
        .detail-value {
            color: #333;
            font-size: 1.1rem;
        }
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 25px;
            font-weight: 600;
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
                                <i class="fas fa-eye me-2 text-primary"></i>View Calibration Details
                            </h3>
                            <h6 class="op-7 mb-2">Calibration record for <?php echo htmlspecialchars($calibration['equipment_name']); ?></h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="edit_calibration.php?id=<?php echo $calibration['id']; ?>" class="btn btn-warning btn-round">
                                <i class="fas fa-edit me-2"></i>Edit
                            </a>
                            <a href="calibration.php" class="btn btn-secondary btn-round ms-2">
                                <i class="fas fa-arrow-left me-2"></i>Back to List
                            </a>
                        </div>
                    </div>

                    <!-- Equipment Information -->
                    <div class="detail-card">
                        <h5 class="mb-4"><i class="fas fa-desktop me-2 text-primary"></i>Equipment Information</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="detail-row">
                                    <div class="detail-label">Equipment Name</div>
                                    <div class="detail-value text-primary fw-bold"><?php echo htmlspecialchars($calibration['equipment_name']); ?></div>
                                </div>
                                <div class="detail-row">
                                    <div class="detail-label">Unique ID</div>
                                    <div class="detail-value"><?php echo htmlspecialchars($calibration['unique_id']); ?></div>
                                </div>
                                <div class="detail-row">
                                    <div class="detail-label">Department</div>
                                    <div class="detail-value"><?php echo htmlspecialchars($calibration['department_name'] ?? 'N/A'); ?></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="detail-row">
                                    <div class="detail-label">Company</div>
                                    <div class="detail-value"><?php echo htmlspecialchars($calibration['equipment_company'] ?? 'N/A'); ?></div>
                                </div>
                                <div class="detail-row">
                                    <div class="detail-label">Model</div>
                                    <div class="detail-value"><?php echo htmlspecialchars($calibration['model'] ?? 'N/A'); ?></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Calibration Details -->
                    <div class="detail-card">
                        <h5 class="mb-4"><i class="fas fa-balance-scale me-2 text-primary"></i>Calibration Details</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="detail-row">
                                    <div class="detail-label">Calibration Date</div>
                                    <div class="detail-value"><?php echo $calibration['calibration_date'] ? date('F d, Y', strtotime($calibration['calibration_date'])) : 'N/A'; ?></div>
                                </div>
                                <div class="detail-row">
                                    <div class="detail-label">Due Date</div>
                                    <div class="detail-value text-warning fw-bold"><?php echo $calibration['due_date'] ? date('F d, Y', strtotime($calibration['due_date'])) : 'N/A'; ?></div>
                                </div>
                                <div class="detail-row">
                                    <div class="detail-label">Certificate Number</div>
                                    <div class="detail-value"><?php echo htmlspecialchars($calibration['certificate_no'] ?? 'N/A'); ?></div>
                                </div>
                                <div class="detail-row">
                                    <div class="detail-label">Call Type</div>
                                    <div class="detail-value">
                                        <span class="status-badge call-type-<?php echo strtolower($calibration['call_type'] ?? 'internal'); ?>">
                                            <?php echo ucfirst($calibration['call_type'] ?? 'Internal'); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="detail-row">
                                    <div class="detail-label">Calibration Agency</div>
                                    <div class="detail-value"><?php echo htmlspecialchars($calibration['calibration_agency'] ?? 'N/A'); ?></div>
                                </div>
                                <div class="detail-row">
                                    <div class="detail-label">Contact Person</div>
                                    <div class="detail-value"><?php echo htmlspecialchars($calibration['contact_person'] ?? 'N/A'); ?></div>
                                </div>
                                <div class="detail-row">
                                    <div class="detail-label">Contact Number</div>
                                    <div class="detail-value"><?php echo htmlspecialchars($calibration['contact_number'] ?? 'N/A'); ?></div>
                                </div>
                                <div class="detail-row">
                                    <div class="detail-label">Created Date</div>
                                    <div class="detail-value"><?php echo $calibration['created_at'] ? date('F d, Y H:i', strtotime($calibration['created_at'])) : 'N/A'; ?></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Description -->
                    <?php if (!empty($calibration['description'])): ?>
                    <div class="detail-card">
                        <h5 class="mb-4"><i class="fas fa-file-alt me-2 text-primary"></i>Description</h5>
                        <div class="detail-value">
                            <?php echo nl2br(htmlspecialchars($calibration['description'])); ?>
                        </div>
                    </div>
                    <?php endif; ?>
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

</body>
</html>