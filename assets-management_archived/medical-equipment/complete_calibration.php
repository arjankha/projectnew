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

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = getDatabaseConnection();
        
        // Get form data
        $due_date = $_POST['due_date'] ?? '';
        $description = $_POST['description'] ?? '';
        $call_type = $_POST['call_type'] ?? 'internal';
        $contact_person = $_POST['contact_person'] ?? '';
        $contact_number = $_POST['contact_number'] ?? '';
        $certificate_no = $_POST['certificate_no'] ?? '';
        $calibration_agency = $_POST['calibration_agency'] ?? '';
        
        // Validate required fields
        if (empty($due_date)) {
            throw new Exception('Please select the next calibration due date.');
        }
        
        // Mark current calibration as completed and update details
        $stmt = $pdo->prepare("
            UPDATE calibrations 
            SET calibration_date = CURDATE(), 
                due_date = ?,
                description = ?,
                call_type = ?,
                contact_person = ?,
                contact_number = ?,
                certificate_no = ?,
                calibration_agency = ?,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = ? AND deleted_at IS NULL
        ");
        
        $stmt->execute([
            $due_date,
            $description,
            $call_type,
            $contact_person,
            $contact_number,
            $certificate_no,
            $calibration_agency,
            $calibration_id
        ]);
        
        $_SESSION['success_message'] = 'Calibration marked as completed successfully! Next calibration due on ' . date('F d, Y', strtotime($due_date));
        header('Location: calibration.php');
        exit;
        
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}

try {
    $pdo = getDatabaseConnection();
    
    // Get current calibration record with equipment details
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
    <title>Complete Calibration - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    
    <style>
        .form-section {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .equipment-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            border-left: 4px solid #667eea;
        }
        .completion-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            color: white;
        }
        .current-info {
            background: #fff3cd;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border-left: 4px solid #ffc107;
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
                                <i class="fas fa-check-circle me-2 text-success"></i>Complete Calibration
                            </h3>
                            <h6 class="op-7 mb-2">Mark calibration as completed and schedule next calibration</h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="view_calibration.php?id=<?php echo $calibration['id']; ?>" class="btn btn-info btn-round">
                                <i class="fas fa-eye me-2"></i>View Details
                            </a>
                            <a href="calibration.php" class="btn btn-secondary btn-round ms-2">
                                <i class="fas fa-arrow-left me-2"></i>Back to List
                            </a>
                        </div>
                    </div>

                    <!-- Error Message -->
                    <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong><i class="fas fa-exclamation-circle me-2"></i>Error!</strong> <?php echo htmlspecialchars($error_message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <!-- Completion Header -->
                    <div class="completion-section">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h5 class="mb-2"><i class="fas fa-balance-scale me-2"></i>Completing Calibration for:</h5>
                                <h4 class="fw-bold"><?php echo htmlspecialchars($calibration['equipment_name']); ?></h4>
                                <p class="mb-0 opacity-75">Unique ID: <?php echo htmlspecialchars($calibration['unique_id']); ?> | Department: <?php echo htmlspecialchars($calibration['department_name'] ?? 'N/A'); ?></p>
                            </div>
                            <div class="col-md-4 text-end">
                                <div class="fs-6 opacity-75">Completion Date</div>
                                <div class="fs-4 fw-bold"><?php echo date('F d, Y'); ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- Current Calibration Info -->
                    <div class="current-info">
                        <h6 class="mb-3 text-warning"><i class="fas fa-info-circle me-2"></i>Current Calibration Information</h6>
                        <div class="row">
                            <div class="col-md-4">
                                <strong>Last Calibration Date:</strong><br>
                                <?php echo $calibration['calibration_date'] ? date('F d, Y', strtotime($calibration['calibration_date'])) : 'N/A'; ?>
                            </div>
                            <div class="col-md-4">
                                <strong>Current Due Date:</strong><br>
                                <?php echo $calibration['due_date'] ? date('F d, Y', strtotime($calibration['due_date'])) : 'N/A'; ?>
                            </div>
                            <div class="col-md-4">
                                <strong>Current Call Type:</strong><br>
                                <?php echo ucfirst($calibration['call_type'] ?? 'Internal'); ?>
                            </div>
                        </div>
                        <?php if (!empty($calibration['description'])): ?>
                        <div class="row mt-2">
                            <div class="col-md-12">
                                <strong>Previous Description:</strong><br>
                                <?php echo htmlspecialchars($calibration['description']); ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Completion Form -->
                    <div class="form-section">
                        <h5 class="mb-4"><i class="fas fa-calendar-check me-2 text-primary"></i>Calibration Completion Details</h5>
                        
                        <form method="POST">
                            <!-- Next Due Date and Call Type -->
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label class="form-label">Next Calibration Due Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" name="due_date" 
                                           value="<?php echo date('Y-m-d', strtotime('+1 year')); ?>" 
                                           min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                                    <small class="form-text text-muted">Default is set to one year from today</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Call Type for Next Calibration</label>
                                    <select class="form-select" name="call_type">
                                        <option value="internal" <?php echo ($calibration['call_type'] === 'internal') ? 'selected' : ''; ?>>Internal</option>
                                        <option value="external" <?php echo ($calibration['call_type'] === 'external') ? 'selected' : ''; ?>>External</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Certificate and Agency -->
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label class="form-label">Certificate Number</label>
                                    <input type="text" class="form-control" name="certificate_no" 
                                           value="<?php echo htmlspecialchars($calibration['certificate_no'] ?? ''); ?>" 
                                           placeholder="Calibration certificate number">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Calibration Agency</label>
                                    <input type="text" class="form-control" name="calibration_agency" 
                                           value="<?php echo htmlspecialchars($calibration['calibration_agency'] ?? ''); ?>" 
                                           placeholder="Agency that performed calibration">
                                </div>
                            </div>

                            <!-- Calibration Description -->
                            <div class="row mb-4">
                                <div class="col-md-12">
                                    <label class="form-label">Calibration Work Completed</label>
                                    <textarea class="form-control" name="description" rows="4" 
                                              placeholder="Describe the calibration work that was completed today..."><?php echo htmlspecialchars($calibration['description'] ?? ''); ?></textarea>
                                    <small class="form-text text-muted">Describe what calibration work was performed</small>
                                </div>
                            </div>

                            <!-- Contact Information -->
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label class="form-label">Contact Person</label>
                                    <input type="text" class="form-control" name="contact_person" 
                                           value="<?php echo htmlspecialchars($calibration['contact_person'] ?? ''); ?>" 
                                           placeholder="Contact person for next calibration">
                                    <small class="form-text text-muted">Person to contact for next calibration</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Contact Number</label>
                                    <input type="text" class="form-control" name="contact_number" 
                                           value="<?php echo htmlspecialchars($calibration['contact_number'] ?? ''); ?>" 
                                           placeholder="Contact phone number">
                                    <small class="form-text text-muted">Phone number for next calibration contact</small>
                                </div>
                            </div>

                            <!-- Action Summary -->
                            <div class="alert alert-info">
                                <h6><i class="fas fa-info-circle me-2"></i>What will happen when you complete this calibration:</h6>
                                <ul class="mb-0">
                                    <li>Current calibration will be marked as <strong>completed today</strong> (<?php echo date('F d, Y'); ?>)</li>
                                    <li>Next calibration will be scheduled for the date you selected above</li>
                                    <li>All the details you entered will be saved for the next calibration cycle</li>
                                    <li>Equipment calibration status will be updated in the system</li>
                                </ul>
                            </div>

                            <!-- Form Actions -->
                            <div class="row">
                                <div class="col-md-12">
                                    <button type="submit" class="btn btn-success btn-lg">
                                        <i class="fas fa-check-circle me-2"></i>Complete Calibration & Schedule Next
                                    </button>
                                    <a href="calibration.php" class="btn btn-secondary btn-lg ms-2">
                                        <i class="fas fa-times me-2"></i>Cancel
                                    </a>
                                </div>
                            </div>
                        </form>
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
            // Set minimum date to tomorrow
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            const minDate = tomorrow.toISOString().split('T')[0];
            $('input[name="due_date"]').attr('min', minDate);
        });
    </script>
</body>
</html>