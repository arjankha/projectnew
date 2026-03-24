<?php
session_start();
require_once '../../config/config.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

// Ensure user_id is set for permissions system
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1; // Default admin user
}

$pageTitle = "View Patient";
$error_message = '';
$patient_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$patient_id) {
    header('Location: list.php');
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Get patient details
    $stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
    $stmt->execute([$patient_id]);
    $patient = $stmt->fetch();
    
    if (!$patient) {
        header('Location: list.php');
        exit;
    }
    
    // Get patient's recent appointments
    $stmt = $pdo->prepare("
        SELECT a.*, 
               e.first_name as doctor_first_name, e.last_name as doctor_last_name,
               d.name as department_name, at.name as appointment_type_name, at.color
        FROM appointments a
        LEFT JOIN employees e ON a.doctor_id = e.id
        LEFT JOIN departments d ON a.department_id = d.id
        LEFT JOIN appointment_types at ON a.appointment_type_id = at.id
        WHERE a.patient_id = ?
        ORDER BY a.appointment_date DESC, a.appointment_time DESC
        LIMIT 10
    ");
    $stmt->execute([$patient_id]);
    $appointments = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Error in view patient: " . $e->getMessage());
    $error_message = "An error occurred while loading patient data.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <title><?php echo $pageTitle; ?> - <?php echo APP_NAME; ?></title>
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />

    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    
    <style>
        .patient-card {
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .info-item {
            padding: 1rem;
            border-radius: 10px;
            background: #f8f9fa;
            margin-bottom: 1rem;
        }
        .info-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 0.25rem;
        }
        .info-value {
            color: #212529;
        }
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 25px;
            font-size: 0.9rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .status-active { background: #e8f5e8; color: #2e7d32; }
        .status-inactive { background: #ffebee; color: #c62828; }
    </style>
</head>

<body>
    <div class="wrapper">
        <?php include '../../includes/sidebar.php'; ?>

        <div class="main-panel">
            <?php include '../../includes/navbar.php'; ?>

            <div class="container">
                <div class="page-inner">
                    <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
                        <div>
                            <h3 class="fw-bold mb-3">
                                <i class="fas fa-user me-2 text-primary"></i><?php echo $pageTitle; ?>
                            </h3>
                            <h6 class="op-7 mb-2">View detailed patient information</h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="list.php" class="btn btn-secondary me-2">
                                <i class="fas fa-arrow-left me-2"></i>Back to List
                            </a>
                            <a href="edit.php?id=<?php echo $patient_id; ?>" class="btn btn-primary me-2">
                                <i class="fas fa-edit me-2"></i>Edit Patient
                            </a>
                            <a href="../book.php?patient_id=<?php echo $patient_id; ?>" class="btn btn-success">
                                <i class="fas fa-calendar-plus me-2"></i>Book Appointment
                            </a>
                        </div>
                    </div>

                    <?php if ($error_message): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($error_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <div class="row">
                        <!-- Patient Information -->
                        <div class="col-lg-8">
                            <div class="card patient-card">
                                <div class="card-header">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <h4 class="card-title mb-0">
                                            <i class="fas fa-user me-2"></i>Patient Details
                                        </h4>
                                        <span class="status-badge status-<?php echo $patient['status']; ?>">
                                            <?php echo ucfirst($patient['status']); ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="info-item">
                                                <div class="info-label">Patient ID</div>
                                                <div class="info-value"><?php echo htmlspecialchars($patient['patient_id'] ?? 'N/A'); ?></div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="info-item">
                                                <div class="info-label">Full Name</div>
                                                <div class="info-value"><?php echo htmlspecialchars($patient['full_name']); ?></div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="info-item">
                                                <div class="info-label">Contact Information</div>
                                                <div class="info-value">
                                                    <i class="fas fa-phone me-2"></i><?php echo htmlspecialchars($patient['phone']); ?>
                                                    <?php if ($patient['email']): ?>
                                                        <br><i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($patient['email']); ?>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="info-item">
                                                <div class="info-label">Age & Gender</div>
                                                <div class="info-value">
                                                    <?php if ($patient['date_of_birth']): ?>
                                                        <?php 
                                                        $age = date_diff(date_create($patient['date_of_birth']), date_create('today'))->y;
                                                        echo $age . ' years';
                                                        ?>
                                                    <?php endif; ?>
                                                    <?php if ($patient['gender']): ?>
                                                        • <?php echo ucfirst($patient['gender']); ?>
                                                    <?php endif; ?>
                                                    <?php if ($patient['blood_group']): ?>
                                                        • <?php echo htmlspecialchars($patient['blood_group']); ?>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <?php if ($patient['current_address'] || $patient['address']): ?>
                                        <div class="info-item">
                                            <div class="info-label">Address</div>
                                            <div class="info-value">
                                                <i class="fas fa-map-marker-alt me-2"></i>
                                                <?php echo htmlspecialchars($patient['current_address'] ?: $patient['address']); ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($patient['emergency_contact_name']): ?>
                                        <div class="info-item">
                                            <div class="info-label">Emergency Contact</div>
                                            <div class="info-value">
                                                <strong><?php echo htmlspecialchars($patient['emergency_contact_name']); ?></strong>
                                                <?php if ($patient['emergency_contact_relationship']): ?>
                                                    (<?php echo htmlspecialchars($patient['emergency_contact_relationship']); ?>)
                                                <?php endif; ?>
                                                <?php if ($patient['emergency_contact_phone']): ?>
                                                    <br><i class="fas fa-phone me-2"></i><?php echo htmlspecialchars($patient['emergency_contact_phone']); ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($patient['medical_history'] || $patient['allergies'] || $patient['current_medications']): ?>
                                        <div class="row">
                                            <?php if ($patient['medical_history']): ?>
                                                <div class="col-md-12">
                                                    <div class="info-item">
                                                        <div class="info-label">Medical History</div>
                                                        <div class="info-value"><?php echo nl2br(htmlspecialchars($patient['medical_history'])); ?></div>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <?php if ($patient['allergies']): ?>
                                                <div class="col-md-6">
                                                    <div class="info-item">
                                                        <div class="info-label">Allergies</div>
                                                        <div class="info-value"><?php echo nl2br(htmlspecialchars($patient['allergies'])); ?></div>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <?php if ($patient['current_medications']): ?>
                                                <div class="col-md-6">
                                                    <div class="info-item">
                                                        <div class="info-label">Current Medications</div>
                                                        <div class="info-value"><?php echo nl2br(htmlspecialchars($patient['current_medications'])); ?></div>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="info-item">
                                                <div class="info-label">Registration Date</div>
                                                <div class="info-value">
                                                    <i class="fas fa-calendar me-2"></i>
                                                    <?php echo date('F j, Y', strtotime($patient['registration_date'])); ?>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="info-item">
                                                <div class="info-label">Last Updated</div>
                                                <div class="info-value">
                                                    <i class="fas fa-clock me-2"></i>
                                                    <?php echo date('F j, Y g:i A', strtotime($patient['updated_at'])); ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Appointment History -->
                        <div class="col-lg-4">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title mb-0">
                                        <i class="fas fa-history me-2"></i>Recent Appointments
                                    </h4>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($appointments)): ?>
                                        <div class="text-center py-4">
                                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                            <h6 class="text-muted">No appointments found</h6>
                                            <a href="../book.php?patient_id=<?php echo $patient_id; ?>" class="btn btn-primary btn-sm">
                                                <i class="fas fa-calendar-plus me-2"></i>Book First Appointment
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($appointments as $appointment): ?>
                                            <div class="d-flex mb-3 p-3 border rounded">
                                                <div class="flex-1">
                                                    <div class="fw-bold">
                                                        <?php echo date('M j, Y', strtotime($appointment['appointment_date'])); ?>
                                                        <small class="text-muted">at <?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></small>
                                                    </div>
                                                    <div class="text-muted">
                                                        Dr. <?php echo htmlspecialchars($appointment['doctor_first_name'] . ' ' . $appointment['doctor_last_name']); ?>
                                                    </div>
                                                    <div class="text-muted small">
                                                        <?php echo htmlspecialchars($appointment['department_name']); ?>
                                                    </div>
                                                    <span class="badge badge-<?php echo $appointment['status'] == 'completed' ? 'success' : ($appointment['status'] == 'cancelled' ? 'danger' : 'primary'); ?> badge-sm">
                                                        <?php echo ucfirst($appointment['status']); ?>
                                                    </span>
                                                </div>
                                                <div class="ms-2">
                                                    <button type="button" class="btn btn-link btn-sm" onclick="viewAppointmentDetails(<?php echo $appointment['id']; ?>)">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                        <div class="text-center mt-3">
                                            <a href="../book.php?patient_id=<?php echo $patient_id; ?>" class="btn btn-primary btn-sm">
                                                <i class="fas fa-calendar-plus me-2"></i>Book New Appointment
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php include '../../includes/footer.php'; ?>
        </div>
    </div>

    <!-- Appointment Details Modal -->
    <div class="modal fade" id="appointmentDetailsModal" tabindex="-1" aria-labelledby="appointmentDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="appointmentDetailsModalLabel">
                        <i class="fas fa-calendar-check me-2"></i>Appointment Details
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="appointmentDetailsContent">
                    <div class="text-center py-3">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" onclick="printAppointmentDetails()">
                        <i class="fas fa-print me-2"></i>Print
                    </button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Core JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/plugin/jquery-scrollbar/jquery.scrollbar.min.js'); ?>"></script>
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>

    <script>
    let currentAppointmentId = null;

    function viewAppointmentDetails(appointmentId) {
        currentAppointmentId = appointmentId;
        $('#appointmentDetailsModal').modal('show');
        
        // Load appointment details via AJAX
        $.ajax({
            url: '../view_details.php',
            type: 'GET',
            data: { id: appointmentId },
            success: function(response) {
                $('#appointmentDetailsContent').html(response);
            },
            error: function() {
                $('#appointmentDetailsContent').html(
                    '<div class="alert alert-danger">' +
                    '<i class="fas fa-exclamation-triangle me-2"></i>' +
                    'Error loading appointment details. Please try again.' +
                    '</div>'
                );
            }
        });
    }

    function printAppointmentDetails() {
        if (currentAppointmentId) {
            // Open appointment slip in new window for printing
            window.open('../appointment_slip.php?appointment_id=' + currentAppointmentId, '_blank');
        }
    }
    </script>
</body>
</html>