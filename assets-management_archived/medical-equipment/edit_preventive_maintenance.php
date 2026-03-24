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
        $maintenance_date = $_POST['maintenance_date'] ?? '';
        $next_maintenance_date = $_POST['next_maintenance_date'] ?? '';
        $maintenance_description = $_POST['maintenance_description'] ?? '';
        $call_type = $_POST['call_type'] ?? 'internal';
        $contact_person = $_POST['contact_person'] ?? '';
        $contact_number = $_POST['contact_number'] ?? '';
        
        // Validate required fields
        if (empty($maintenance_date) || empty($next_maintenance_date)) {
            throw new Exception('Please fill in all required fields.');
        }
        
        // Update maintenance record
        $stmt = $pdo->prepare("
            UPDATE preventive_maintenance 
            SET maintenance_date = ?, next_maintenance_date = ?, maintenance_description = ?, 
                call_type = ?, contact_person = ?, contact_number = ?, updated_at = CURRENT_TIMESTAMP
            WHERE id = ? AND deleted_at IS NULL
        ");
        
        $stmt->execute([
            $maintenance_date,
            $next_maintenance_date,
            $maintenance_description,
            $call_type,
            $contact_person,
            $contact_number,
            $maintenance_id
        ]);
        
        $_SESSION['success_message'] = 'Preventive maintenance record updated successfully!';
        header('Location: preventive_maintenance.php');
        exit;
        
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}

try {
    $pdo = getDatabaseConnection();
    
    // Get maintenance details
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
    <title>Edit Maintenance - <?php echo APP_NAME; ?></title>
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
                                <i class="fas fa-edit me-2 text-warning"></i>Edit Maintenance Record
                            </h3>
                            <h6 class="op-7 mb-2">Update maintenance details for <?php echo htmlspecialchars($maintenance['equipment_name']); ?></h6>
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

                    <!-- Equipment Information (Read Only) -->
                    <div class="form-section">
                        <div class="equipment-info mb-4">
                            <h6 class="mb-3"><i class="fas fa-desktop me-2"></i>Equipment Information</h6>
                            <div class="row">
                                <div class="col-md-4">
                                    <strong>Equipment Name:</strong>
                                    <div class="text-primary fw-bold"><?php echo htmlspecialchars($maintenance['equipment_name']); ?></div>
                                </div>
                                <div class="col-md-4">
                                    <strong>Unique ID:</strong>
                                    <div class="text-muted"><?php echo htmlspecialchars($maintenance['unique_id']); ?></div>
                                </div>
                                <div class="col-md-4">
                                    <strong>Department:</strong>
                                    <div class="text-muted"><?php echo htmlspecialchars($maintenance['department_name'] ?? 'N/A'); ?></div>
                                </div>
                            </div>
                        </div>

                        <!-- Edit Form -->
                        <form method="POST">
                            <!-- Maintenance Details -->
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label class="form-label">Maintenance Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" name="maintenance_date" value="<?php echo htmlspecialchars($maintenance['maintenance_date']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Next Maintenance Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" name="next_maintenance_date" value="<?php echo htmlspecialchars($maintenance['next_maintenance_date']); ?>" required>
                                </div>
                            </div>

                            <div class="row mb-4">
                                <div class="col-md-12">
                                    <label class="form-label">Maintenance Description</label>
                                    <textarea class="form-control" name="maintenance_description" rows="4" placeholder="Describe the maintenance work performed..."><?php echo htmlspecialchars($maintenance['maintenance_description']); ?></textarea>
                                </div>
                            </div>

                            <div class="row mb-4">
                                <div class="col-md-4">
                                    <label class="form-label">Call Type</label>
                                    <select class="form-select" name="call_type">
                                        <option value="internal" <?php echo $maintenance['call_type'] === 'internal' ? 'selected' : ''; ?>>Internal</option>
                                        <option value="external" <?php echo $maintenance['call_type'] === 'external' ? 'selected' : ''; ?>>External</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Contact Person</label>
                                    <input type="text" class="form-control" name="contact_person" value="<?php echo htmlspecialchars($maintenance['contact_person']); ?>" placeholder="Contact person name">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Contact Number</label>
                                    <input type="text" class="form-control" name="contact_number" value="<?php echo htmlspecialchars($maintenance['contact_number']); ?>" placeholder="Contact phone number">
                                </div>
                            </div>

                            <!-- Form Actions -->
                            <div class="row">
                                <div class="col-md-12">
                                    <button type="submit" class="btn btn-warning">
                                        <i class="fas fa-save me-2"></i>Update Maintenance Record
                                    </button>
                                    <a href="preventive_maintenance.php" class="btn btn-secondary ms-2">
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

</body>
</html>