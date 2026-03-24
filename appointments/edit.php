<?php
session_start();
require_once '../config/config.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

// Ensure user_id is set for permissions system
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1; // Default admin user
}

$pageTitle = "Edit Appointment";
$error_message = '';
$success_message = '';
$appointment_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$appointment_id) {
    header('Location: list.php');
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $patient_id = $_POST['patient_id'];
        $doctor_id = $_POST['doctor_id'];
        $department_id = $_POST['department_id'];
        $appointment_date = $_POST['appointment_date'];
        $appointment_time = $_POST['appointment_time'];
        $appointment_type_id = $_POST['appointment_type_id'];
        $priority = $_POST['priority'];
        $status = $_POST['status'];
        $notes = $_POST['notes'] ?? '';
        $chief_complaint = $_POST['chief_complaint'] ?? '';
        $symptoms = $_POST['symptoms'] ?? '';
        $booking_source = $_POST['booking_source'] ?? 'walk_in';
        $payment_status = $_POST['payment_status'] ?? 'pending';
        $follow_up_required = isset($_POST['follow_up_required']) ? 1 : 0;
        $follow_up_date = !empty($_POST['follow_up_date']) ? $_POST['follow_up_date'] : null;
        $preparation_instructions = $_POST['preparation_instructions'] ?? '';
        $referring_doctor = $_POST['referring_doctor'] ?? '';
        $cancellation_reason = $_POST['cancellation_reason'] ?? '';
        
        $stmt = $pdo->prepare("
            UPDATE appointments SET 
                patient_id = ?, doctor_id = ?, department_id = ?, 
                appointment_date = ?, appointment_time = ?, appointment_type_id = ?,
                priority = ?, status = ?, notes = ?, chief_complaint = ?, symptoms = ?,
                booking_source = ?, payment_status = ?, follow_up_required = ?, follow_up_date = ?,
                preparation_instructions = ?, referring_doctor = ?, cancellation_reason = ?,
                updated_at = NOW(), updated_by = ?
            WHERE id = ?
        ");
        
        if ($stmt->execute([$patient_id, $doctor_id, $department_id, $appointment_date, 
                           $appointment_time, $appointment_type_id, $priority, $status, 
                           $notes, $chief_complaint, $symptoms, $booking_source, $payment_status,
                           $follow_up_required, $follow_up_date, $preparation_instructions,
                           $referring_doctor, $cancellation_reason,
                           $_SESSION['user_id'], $appointment_id])) {
            $success_message = "Appointment updated successfully!";
        } else {
            $error_message = "Error updating appointment.";
        }
    }
    
    // Get appointment details
    $stmt = $pdo->prepare("
        SELECT a.*, p.full_name as patient_name, p.phone as patient_phone,
               e.first_name as doctor_first_name, e.last_name as doctor_last_name,
               d.name as department_name, at.name as appointment_type_name
        FROM appointments a
        LEFT JOIN patients p ON a.patient_id = p.id
        LEFT JOIN employees e ON a.doctor_id = e.id
        LEFT JOIN departments d ON a.department_id = d.id
        LEFT JOIN appointment_types at ON a.appointment_type_id = at.id
        WHERE a.id = ?
    ");
    $stmt->execute([$appointment_id]);
    $appointment = $stmt->fetch();
    
    if (!$appointment) {
        header('Location: list.php');
        exit;
    }
    
    // Get patients
    $stmt = $pdo->prepare("SELECT * FROM patients ORDER BY full_name");
    $stmt->execute();
    $patients = $stmt->fetchAll();
    
    // Get departments
    $stmt = $pdo->prepare("SELECT * FROM departments WHERE status = 'active' ORDER BY name");
    $stmt->execute();
    $departments = $stmt->fetchAll();
    
    // Get appointment types
    $stmt = $pdo->prepare("SELECT * FROM appointment_types WHERE status = 'active' ORDER BY name");
    $stmt->execute();
    $appointment_types = $stmt->fetchAll();
    
    // Get doctors
    $stmt = $pdo->prepare("SELECT * FROM employees WHERE department = 'doctor' ORDER BY first_name, last_name");
    $stmt->execute();
    $doctors = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Error in edit appointment: " . $e->getMessage());
    $error_message = "An error occurred while loading appointment data.";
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
</head>

<body>
    <div class="wrapper">
        <?php include '../includes/sidebar.php'; ?>

        <div class="main-panel">
            <?php include '../includes/navbar.php'; ?>

            <div class="container">
                <div class="page-inner">
                    <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
                        <div>
                            <h3 class="fw-bold mb-3">
                                <i class="fas fa-edit me-2 text-primary"></i><?php echo $pageTitle; ?>
                            </h3>
                            <h6 class="op-7 mb-2">Edit appointment details</h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="list.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Back to List
                            </a>
                        </div>
                    </div>

                    <?php if ($error_message): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($error_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($success_message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($success_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Appointment Information</h4>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="patient_id">Patient *</label>
                                                    <select class="form-select" id="patient_id" name="patient_id" required>
                                                        <option value="">Select Patient</option>
                                                        <?php foreach ($patients as $patient): ?>
                                                            <option value="<?php echo $patient['id']; ?>" 
                                                                <?php echo ($appointment['patient_id'] == $patient['id']) ? 'selected' : ''; ?>>
                                                                <?php echo htmlspecialchars($patient['full_name'] . ' - ' . $patient['phone']); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="department_id">Department *</label>
                                                    <select class="form-select" id="department_id" name="department_id" required>
                                                        <option value="">Select Department</option>
                                                        <?php foreach ($departments as $department): ?>
                                                            <option value="<?php echo $department['id']; ?>"
                                                                <?php echo ($appointment['department_id'] == $department['id']) ? 'selected' : ''; ?>>
                                                                <?php echo htmlspecialchars($department['name']); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="doctor_id">Doctor *</label>
                                                    <select class="form-select" id="doctor_id" name="doctor_id" required>
                                                        <option value="">Select Doctor</option>
                                                        <?php foreach ($doctors as $doctor): ?>
                                                            <option value="<?php echo $doctor['id']; ?>"
                                                                <?php echo ($appointment['doctor_id'] == $doctor['id']) ? 'selected' : ''; ?>>
                                                                Dr. <?php echo htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="appointment_type_id">Appointment Type *</label>
                                                    <select class="form-select" id="appointment_type_id" name="appointment_type_id" required>
                                                        <option value="">Select Type</option>
                                                        <?php foreach ($appointment_types as $type): ?>
                                                            <option value="<?php echo $type['id']; ?>"
                                                                <?php echo ($appointment['appointment_type_id'] == $type['id']) ? 'selected' : ''; ?>>
                                                                <?php echo htmlspecialchars($type['name']); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="appointment_date">Date *</label>
                                                    <input type="date" class="form-control" id="appointment_date" name="appointment_date" 
                                                           value="<?php echo $appointment['appointment_date']; ?>" required>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="appointment_time">Time *</label>
                                                    <input type="time" class="form-control" id="appointment_time" name="appointment_time" 
                                                           value="<?php echo $appointment['appointment_time']; ?>" required>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="priority">Priority</label>
                                                    <select class="form-select" id="priority" name="priority">
                                                        <option value="normal" <?php echo ($appointment['priority'] == 'normal') ? 'selected' : ''; ?>>Normal</option>
                                                        <option value="urgent" <?php echo ($appointment['priority'] == 'urgent') ? 'selected' : ''; ?>>Urgent</option>
                                                        <option value="emergency" <?php echo ($appointment['priority'] == 'emergency') ? 'selected' : ''; ?>>Emergency</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="status">Status</label>
                                                    <select class="form-select" id="status" name="status">
                                                        <option value="scheduled" <?php echo ($appointment['status'] == 'scheduled') ? 'selected' : ''; ?>>Scheduled</option>
                                                        <option value="confirmed" <?php echo ($appointment['status'] == 'confirmed') ? 'selected' : ''; ?>>Confirmed</option>
                                                        <option value="checked_in" <?php echo ($appointment['status'] == 'checked_in') ? 'selected' : ''; ?>>Checked In</option>
                                                        <option value="in_progress" <?php echo ($appointment['status'] == 'in_progress') ? 'selected' : ''; ?>>In Progress</option>
                                                        <option value="completed" <?php echo ($appointment['status'] == 'completed') ? 'selected' : ''; ?>>Completed</option>
                                                        <option value="cancelled" <?php echo ($appointment['status'] == 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                                                        <option value="no_show" <?php echo ($appointment['status'] == 'no_show') ? 'selected' : ''; ?>>No Show</option>
                                                        <option value="rescheduled" <?php echo ($appointment['status'] == 'rescheduled') ? 'selected' : ''; ?>>Rescheduled</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="booking_source">Booking Source</label>
                                                    <select class="form-select" id="booking_source" name="booking_source">
                                                        <option value="walk_in" <?php echo ($appointment['booking_source'] ?? '') == 'walk_in' ? 'selected' : ''; ?>>Walk-in</option>
                                                        <option value="phone" <?php echo ($appointment['booking_source'] ?? '') == 'phone' ? 'selected' : ''; ?>>Phone</option>
                                                        <option value="online" <?php echo ($appointment['booking_source'] ?? '') == 'online' ? 'selected' : ''; ?>>Online</option>
                                                        <option value="referral" <?php echo ($appointment['booking_source'] ?? '') == 'referral' ? 'selected' : ''; ?>>Referral</option>
                                                        <option value="emergency" <?php echo ($appointment['booking_source'] ?? '') == 'emergency' ? 'selected' : ''; ?>>Emergency</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="payment_status">Payment Status</label>
                                                    <select class="form-select" id="payment_status" name="payment_status">
                                                        <option value="pending" <?php echo ($appointment['payment_status'] ?? '') == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                        <option value="paid" <?php echo ($appointment['payment_status'] ?? '') == 'paid' ? 'selected' : ''; ?>>Paid</option>
                                                        <option value="partially_paid" <?php echo ($appointment['payment_status'] ?? '') == 'partially_paid' ? 'selected' : ''; ?>>Partially Paid</option>
                                                        <option value="waived" <?php echo ($appointment['payment_status'] ?? '') == 'waived' ? 'selected' : ''; ?>>Waived</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>

                                        <hr class="my-4">
                                        <h5 class="mb-3"><i class="fas fa-notes-medical me-2"></i>Medical Information</h5>

                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="chief_complaint">Chief Complaint</label>
                                                    <input type="text" class="form-control" id="chief_complaint" name="chief_complaint" 
                                                           value="<?php echo htmlspecialchars($appointment['chief_complaint'] ?? ''); ?>"
                                                           placeholder="Primary reason for visit">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="referring_doctor">Referring Doctor</label>
                                                    <input type="text" class="form-control" id="referring_doctor" name="referring_doctor" 
                                                           value="<?php echo htmlspecialchars($appointment['referring_doctor'] ?? ''); ?>"
                                                           placeholder="Name of referring doctor (if any)">
                                                </div>
                                            </div>
                                        </div>

                                        <div class="form-group">
                                            <label for="symptoms">Symptoms</label>
                                            <textarea class="form-control" id="symptoms" name="symptoms" rows="2" 
                                                      placeholder="List of symptoms reported by patient..."><?php echo htmlspecialchars($appointment['symptoms'] ?? ''); ?></textarea>
                                        </div>

                                        <div class="form-group">
                                            <label for="preparation_instructions">Preparation Instructions</label>
                                            <textarea class="form-control" id="preparation_instructions" name="preparation_instructions" rows="2" 
                                                      placeholder="Instructions for patient before appointment (e.g., fasting required)..."><?php echo htmlspecialchars($appointment['preparation_instructions'] ?? ''); ?></textarea>
                                        </div>

                                        <hr class="my-4">
                                        <h5 class="mb-3"><i class="fas fa-calendar-check me-2"></i>Follow-up Information</h5>

                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input" type="checkbox" id="follow_up_required" name="follow_up_required"
                                                               <?php echo ($appointment['follow_up_required'] ?? 0) ? 'checked' : ''; ?>>
                                                        <label class="form-check-label" for="follow_up_required">Follow-up Required</label>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="follow_up_date">Follow-up Date</label>
                                                    <input type="date" class="form-control" id="follow_up_date" name="follow_up_date" 
                                                           value="<?php echo $appointment['follow_up_date'] ?? ''; ?>">
                                                </div>
                                            </div>
                                        </div>

                                        <div class="form-group" id="cancellation_section" style="<?php echo $appointment['status'] != 'cancelled' ? 'display:none;' : ''; ?>">
                                            <label for="cancellation_reason">Cancellation Reason</label>
                                            <textarea class="form-control" id="cancellation_reason" name="cancellation_reason" rows="2" 
                                                      placeholder="Reason for cancellation..."><?php echo htmlspecialchars($appointment['cancellation_reason'] ?? ''); ?></textarea>
                                        </div>

                                        <hr class="my-4">

                                        <div class="form-group">
                                            <label for="notes">Additional Notes</label>
                                            <textarea class="form-control" id="notes" name="notes" rows="3" 
                                                      placeholder="Additional notes about the appointment..."><?php echo htmlspecialchars($appointment['notes'] ?? ''); ?></textarea>
                                        </div>

                                        <div class="form-group">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-save me-2"></i>Update Appointment
                                            </button>
                                            <a href="list.php" class="btn btn-secondary">
                                                <i class="fas fa-times me-2"></i>Cancel
                                            </a>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php include '../includes/footer.php'; ?>
        </div>
    </div>

    <!-- Core JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/plugin/jquery-scrollbar/jquery.scrollbar.min.js'); ?>"></script>
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>
    <script>
    $(document).ready(function() {
        // Show/hide cancellation reason based on status
        $('#status').on('change', function() {
            if ($(this).val() === 'cancelled') {
                $('#cancellation_section').slideDown();
            } else {
                $('#cancellation_section').slideUp();
            }
        });

        // Enable follow-up date when checkbox is checked
        $('#follow_up_required').on('change', function() {
            if ($(this).is(':checked')) {
                $('#follow_up_date').prop('disabled', false);
            } else {
                $('#follow_up_date').prop('disabled', true).val('');
            }
        });

        // Initial state
        if (!$('#follow_up_required').is(':checked')) {
            $('#follow_up_date').prop('disabled', true);
        }
    });
    </script>
</body>
</html>