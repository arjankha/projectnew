<?php
session_start();
require_once '../config/config.php';
require_once '../includes/session.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

$pageTitle = "Appointment Confirmation";
$appointment_data = null;
$error_message = '';

try {
    $pdo = getDatabaseConnection();
    
    // Get appointment ID from URL or session
    $appointment_id = $_GET['appointment_id'] ?? null;
    
    if ($appointment_id) {
        // Fetch appointment details
        $stmt = $pdo->prepare("
            SELECT 
                a.*,
                p.patient_id, p.first_name as patient_first_name, p.last_name as patient_last_name,
                p.phone as patient_phone, p.email as patient_email, p.date_of_birth, p.age as patient_age, p.gender as patient_gender,
                CONCAT(e.first_name, ' ', e.last_name) as doctor_name,
                e.medical_specialization, e.position as doctor_position,
                d.name as department_name,
                at.name as appointment_type_name, at.color as appointment_type_color,
                b.bill_number, b.total_amount, b.payment_status, b.status as bill_status, b.created_at as bill_created_at,
                pm.name as payment_method_name,
                u.username as booked_by_username
            FROM appointments a
            LEFT JOIN patients p ON a.patient_id = p.id
            LEFT JOIN employees e ON a.doctor_id = e.id
            LEFT JOIN departments d ON a.department_id = d.id
            LEFT JOIN appointment_types at ON a.appointment_type_id = at.id
            LEFT JOIN bills b ON a.id = b.appointment_id
            LEFT JOIN payment_methods pm ON b.payment_method_id = pm.id
            LEFT JOIN users u ON a.created_by = u.id
            WHERE a.id = ?
        ");
        $stmt->execute([$appointment_id]);
        $appointment_data = $stmt->fetch();
        
        if (!$appointment_data) {
            $error_message = "Appointment not found.";
        }
    } else {
        $error_message = "No appointment ID provided.";
    }
    
} catch (Exception $e) {
    $error_message = "Database error: " . $e->getMessage();
}

// Fetch hospital information from system_settings
try {
    $settings_stmt = $pdo->query("
        SELECT setting_key, setting_value 
        FROM system_settings 
        WHERE setting_key IN ('hospital_name','hospital_address','hospital_phone','hospital_email','hospital_website','hospital_license', 'hospital_logo')
    ");
    $hospital_settings = [];
    while ($row = $settings_stmt->fetch(PDO::FETCH_ASSOC)) {
        $hospital_settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (Exception $e) {
    // Silently fail on settings fetch, as they are not critical
    $hospital_settings = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title><?php echo $pageTitle; ?> - MyMediQ</title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />

    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
</head>

<body>
    <div class="wrapper">
        <?php include '../includes/sidebar.php'; ?>

        <div class="main-panel">
            <?php include '../includes/navbar.php'; ?>

            <div class="container">
                <div class="page-inner">
                    <div class="page-header no-print">
                        <h3 class="fw-bold mb-3"><?php echo $pageTitle; ?></h3>
                        <ul class="breadcrumbs mb-3">
                            <li class="nav-home">
                                <a href="<?php echo url('dashboard.php'); ?>">
                                    <i class="icon-home"></i>
                                </a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="<?php echo url('appointments/'); ?>">Appointments</a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="#">Confirmation</a>
                            </li>
                        </ul>
                    </div>

                    <?php if ($error_message): ?>
                        <div class="alert alert-danger">
                            <strong>Error!</strong> <?php echo htmlspecialchars($error_message); ?>
                        </div>
                    <?php else: ?>
                        <div class="card">
                            <div class="card-body text-center">
                                <i class="fas fa-check-circle fa-5x text-success mb-3"></i>
                                <h2 class="fw-bold">Appointment Confirmed!</h2>
                                <p class="lead">Your appointment has been successfully booked.</p>
                                <p><strong>Appointment ID:</strong> <?php echo htmlspecialchars($appointment_data['appointment_id']); ?></p>
                                <hr>
                                <p>A confirmation slip has been generated. You can print it or book another appointment.</p>
                                
                                <!-- Action Buttons -->
                                <div class="text-center mt-4">
                                    <a href="appointment_slip.php?appointment_id=<?php echo $appointment_id; ?>" target="_blank" class="btn btn-primary btn-lg me-2">
                                        <i class="fas fa-print"></i> View & Print Slip
                                    </a>
                                    <a href="book.php" class="btn btn-success btn-lg">
                                        <i class="fas fa-plus"></i> Book Another Appointment
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php include '../includes/footer.php'; ?>
        </div>
    </div>
</body>
</html>