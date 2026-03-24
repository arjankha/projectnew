<?php
session_start();
require_once '../../config/config.php';

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

$maintenance_id = $_GET['id'] ?? '';
if (empty($maintenance_id)) {
    $_SESSION['error_message'] = 'Invalid maintenance ID';
    header('Location: preventive_maintenance.php');
    exit;
}

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = getDatabaseConnection();
        
        // Get form data
        $next_maintenance_date = $_POST['next_maintenance_date'] ?? '';
        $maintenance_description = $_POST['maintenance_description'] ?? '';
        $call_type = $_POST['call_type'] ?? 'internal';
        $contact_person = $_POST['contact_person'] ?? '';
        $contact_number = $_POST['contact_number'] ?? '';
        
        // Validate required fields
        if (empty($next_maintenance_date)) {
            throw new Exception('Please select the next maintenance date.');
        }
        
        // Get user_id from session (or set to NULL if not available)
        $user_id = $_SESSION['user_id'] ?? null;
        
        // Mark current maintenance as completed and update details
        $stmt = $pdo->prepare("
            UPDATE preventive_maintenance 
            SET maintenance_date = CURDATE(), 
                next_maintenance_date = ?,
                maintenance_description = ?,
                call_type = ?,
                contact_person = ?,
                contact_number = ?,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = ? AND deleted_at IS NULL
        ");
        
        $stmt->execute([
            $next_maintenance_date,
            $maintenance_description,
            $call_type,
            $contact_person,
            $contact_number,
            $maintenance_id
        ]);
        
        $_SESSION['success_message'] = 'Maintenance marked as completed successfully! Next maintenance scheduled for ' . date('F d, Y', strtotime($next_maintenance_date));
        header('Location: preventive_maintenance.php');
        exit;
        
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}

try {
    $pdo = getDatabaseConnection();
    
    // Get current maintenance record with equipment details
    $stmt = $pdo->prepare("
        SELECT pm.*, e.name as equipment_name, e.unique_id, e.company as equipment_company, 
               e.model, d.name as department_name
        FROM preventive_maintenance pm
        LEFT JOIN equipments e ON pm.equipment_id = e.id
        LEFT JOIN departments d ON e.department = d.id
        WHERE pm.id = ? AND pm.deleted_at IS NULL
    ");
    $stmt->execute([$maintenance_id]);
    $maintenance = $stmt->fetch();
    
    if (!$maintenance) {
        $_SESSION['error_message'] = 'Maintenance record not found';
        header('Location: preventive_maintenance.php');
        exit;
    }
    
} catch (Exception $e) {
    $_SESSION['error_message'] = 'Database error: ' . $e->getMessage();
    header('Location: preventive_maintenance.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Complete Maintenance - <?php echo APP_NAME; ?></title>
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
            border-left: 4px solid #28a745;
        }
        .completion-section {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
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
                                <i class="fas fa-check-circle me-2 text-success"></i>Complete Maintenance
                            </h3>
                            <h6 class="op-7 mb-2">Mark maintenance as completed and schedule next maintenance</h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="view_preventive_maintenance.php?id=<?php echo $maintenance['id']; ?>" class="btn btn-info btn-round">
                                <i class="fas fa-eye me-2"></i>View Details
                            </a>
                            <a href="preventive_maintenance.php" class="btn btn-secondary btn-round ms-2">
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
                                <h5 class="mb-2"><i class="fas fa-tools me-2"></i>Completing Maintenance for:</h5>
                                <h4 class="fw-bold"><?php echo htmlspecialchars($maintenance['equipment_name']); ?></h4>
                                <p class="mb-0 opacity-75">Unique ID: <?php echo htmlspecialchars($maintenance['unique_id']); ?> | Department: <?php echo htmlspecialchars($maintenance['department_name'] ?? 'N/A'); ?></p>
                            </div>
                            <div class="col-md-4 text-end">
                                <div class="fs-6 opacity-75">Completion Date</div>
                                <div class="fs-4 fw-bold"><?php echo date('F d, Y'); ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- Current Maintenance Info -->
                    <div class="current-info">
                        <h6 class="mb-3 text-warning"><i class="fas fa-info-circle me-2"></i>Current Maintenance Information</h6>
                        <div class="row">
                            <div class="col-md-4">
                                <strong>Last Maintenance Date:</strong><br>
                                <?php echo $maintenance['maintenance_date'] ? date('F d, Y', strtotime($maintenance['maintenance_date'])) : 'N/A'; ?>
                            </div>
                            <div class="col-md-4">
                                <strong>Next Due Date:</strong><br>
                                <?php echo $maintenance['next_maintenance_date'] ? date('F d, Y', strtotime($maintenance['next_maintenance_date'])) : 'N/A'; ?>
                            </div>
                            <div class="col-md-4">
                                <strong>Current Call Type:</strong><br>
                                <?php echo ucfirst($maintenance['call_type'] ?? 'Internal'); ?>
                            </div>
                        </div>
                        <?php if (!empty($maintenance['maintenance_description'])): ?>
                        <div class="row mt-2">
                            <div class="col-md-12">
                                <strong>Previous Description:</strong><br>
                                <?php echo htmlspecialchars($maintenance['maintenance_description']); ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Completion Form -->
                    <div class="form-section">
                        <h5 class="mb-4"><i class="fas fa-calendar-check me-2 text-success"></i>Maintenance Completion Details</h5>
                        
                        <form method="POST">
                            <!-- Next Maintenance Date -->
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label class="form-label">Next Maintenance Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" name="next_maintenance_date" 
                                           value="<?php echo date('Y-m-d', strtotime('+1 year')); ?>" 
                                           min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                                    <small class="form-text text-muted">Default is set to one year from today</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Call Type for Next Maintenance</label>
                                    <select class="form-select" name="call_type">
                                        <option value="internal" <?php echo ($maintenance['call_type'] === 'internal') ? 'selected' : ''; ?>>Internal</option>
                                        <option value="external" <?php echo ($maintenance['call_type'] === 'external') ? 'selected' : ''; ?>>External</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Maintenance Description -->
                            <div class="row mb-4">
                                <div class="col-md-12">
                                    <label class="form-label">Maintenance Work Completed</label>
                                    <textarea class="form-control" name="maintenance_description" rows="4" 
                                              placeholder="Describe the maintenance work that was completed today..."><?php echo htmlspecialchars($maintenance['maintenance_description'] ?? ''); ?></textarea>
                                    <small class="form-text text-muted">Describe what maintenance work was performed</small>
                                </div>
                            </div>

                            <!-- Contact Information -->
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label class="form-label">Contact Person</label>
                                    <input type="text" class="form-control" name="contact_person" 
                                           value="<?php echo htmlspecialchars($maintenance['contact_person'] ?? ''); ?>" 
                                           placeholder="Contact person for next maintenance">
                                    <small class="form-text text-muted">Person to contact for next maintenance</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Contact Number</label>
                                    <input type="text" class="form-control" name="contact_number" 
                                           value="<?php echo htmlspecialchars($maintenance['contact_number'] ?? ''); ?>" 
                                           placeholder="Contact phone number">
                                    <small class="form-text text-muted">Phone number for next maintenance contact</small>
                                </div>
                            </div>

                            <!-- Action Summary -->
                            <div class="alert alert-info">
                                <h6><i class="fas fa-info-circle me-2"></i>What will happen when you complete this maintenance:</h6>
                                <ul class="mb-0">
                                    <li>Current maintenance will be marked as <strong>completed today</strong> (<?php echo date('F d, Y'); ?>)</li>
                                    <li>Next maintenance will be scheduled for the date you selected above</li>
                                    <li>All the details you entered will be saved for the next maintenance cycle</li>
                                    <li>Equipment status will be updated in the system</li>
                                </ul>
                            </div>

                            <!-- Form Actions -->
                            <div class="row">
                                <div class="col-md-12">
                                    <button type="submit" class="btn btn-success btn-lg">
                                        <i class="fas fa-check-circle me-2"></i>Complete Maintenance & Schedule Next
                                    </button>
                                    <a href="preventive_maintenance.php" class="btn btn-secondary btn-lg ms-2">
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
            $('input[name="next_maintenance_date"]').attr('min', minDate);
        });
    </script>
</body>
</html>