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

$pageTitle = "View Appointment";
$error_message = '';
$appointment_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$appointment_id) {
    header('Location: list.php');
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Handle status update
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
        $new_status = $_POST['status'];
        $notes = $_POST['notes'] ?? '';
        
        $stmt = $pdo->prepare("
            UPDATE appointments SET 
                status = ?, notes = ?, updated_at = NOW()
            WHERE id = ?
        ");
        
        if ($stmt->execute([$new_status, $notes, $appointment_id])) {
            $success_message = "Appointment status updated successfully!";
        } else {
            $error_message = "Error updating appointment status.";
        }
    }
    
    // Get appointment details with all relevant information
    $stmt = $pdo->prepare("
        SELECT a.*, 
               CONCAT(p.first_name, ' ', COALESCE(p.middle_name, ''), ' ', p.last_name) as patient_name,
               p.patient_id as patient_code,
               p.phone as patient_phone, 
               p.email as patient_email,
               p.date_of_birth, 
               p.age as patient_age,
               p.gender, 
               p.address, 
               p.blood_group,
               p.allergies,
               p.current_medications,
               p.chronic_conditions,
               p.emergency_contact_name,
               p.emergency_contact_phone,
               p.emergency_contact_relationship,
               p.health_insurance_number,
               p.health_insurance_provider,
               e.first_name as doctor_first_name, 
               e.last_name as doctor_last_name, 
               e.phone as doctor_phone,
               e.medical_specialization,
               e.position as doctor_position,
               d.name as department_name, 
               d.short_name as department_short_name,
               at.name as appointment_type_name, 
               at.duration_minutes, 
               at.color as type_color,
               at.description as type_description,
               aps.slot_number,
               ds.start_time as schedule_start_time,
               ds.slot_duration,
               ds.display_slot_times,
               u_created.username as created_by_name,
               u_updated.username as updated_by_name,
               u_cancelled.username as cancelled_by_name
        FROM appointments a
        LEFT JOIN patients p ON a.patient_id = p.id
        LEFT JOIN employees e ON a.doctor_id = e.id
        LEFT JOIN departments d ON a.department_id = d.id
        LEFT JOIN appointment_types at ON a.appointment_type_id = at.id
        LEFT JOIN appointment_slots aps ON a.slot_id = aps.id
        LEFT JOIN doctor_schedules ds ON aps.schedule_id = ds.id
        LEFT JOIN users u_created ON a.created_by = u_created.id
        LEFT JOIN users u_updated ON a.updated_by = u_updated.id
        LEFT JOIN users u_cancelled ON a.cancelled_by = u_cancelled.id
        WHERE a.id = ?
    ");
    $stmt->execute([$appointment_id]);
    $appointment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Calculate slot time if available
    $slot_time = null;
    if ($appointment && $appointment['slot_number'] && $appointment['schedule_start_time'] && $appointment['slot_duration']) {
        $start = strtotime($appointment['schedule_start_time']);
        $slot_time = date('h:i A', $start + (($appointment['slot_number'] - 1) * $appointment['slot_duration'] * 60));
    }
    
    if (!$appointment) {
        header('Location: list.php');
        exit;
    }
    
} catch (Exception $e) {
    error_log("Error in view appointment: " . $e->getMessage());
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
    
    <style>
        .appointment-card {
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 25px;
            font-size: 0.9rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .status-scheduled { background: #e3f2fd; color: #1976d2; }
        .status-confirmed { background: #e8f5e8; color: #2e7d32; }
        .status-in_progress { background: #fff8e1; color: #f57c00; }
        .status-completed { background: #f3e5f5; color: #7b1fa2; }
        .status-cancelled { background: #ffebee; color: #c62828; }
        .status-no_show { background: #fff3e0; color: #ef6c00; }
        .status-rescheduled { background: #e0f2f1; color: #00897b; }
        .priority-urgent { border-left: 4px solid #ff9800; }
        .priority-emergency { border-left: 4px solid #f44336; }
        .info-item {
            padding: 0.75rem;
            border-radius: 8px;
            background: #f8f9fa;
            margin-bottom: 0.75rem;
        }
        .info-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 0.25rem;
            font-size: 0.85rem;
        }
        .info-value {
            color: #212529;
        }
        .avatar-circle {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            font-weight: 600;
        }
    </style>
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
                                <i class="fas fa-eye me-2 text-primary"></i><?php echo $pageTitle; ?>
                            </h3>
                            <h6 class="op-7 mb-2">View detailed appointment information</h6>
                        </div>
                        <div class="ms-md-auto py-2 py-md-0">
                            <a href="list.php" class="btn btn-secondary me-2">
                                <i class="fas fa-arrow-left me-2"></i>Back to List
                            </a>
                            <a href="edit.php?id=<?php echo $appointment_id; ?>" class="btn btn-primary">
                                <i class="fas fa-edit me-2"></i>Edit Appointment
                            </a>
                        </div>
                    </div>

                    <?php if ($error_message): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($error_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($success_message)): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($success_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <div class="row">
                        <!-- Appointment Details -->
                        <div class="col-lg-8">
                            <div class="card appointment-card <?php echo $appointment['priority'] != 'normal' ? 'priority-' . $appointment['priority'] : ''; ?>">
                                <div class="card-header">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <h4 class="card-title mb-0">
                                            <i class="fas fa-calendar-check me-2"></i>Appointment Details
                                        </h4>
                                        <span class="status-badge status-<?php echo $appointment['status']; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $appointment['status'])); ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="info-item">
                                                <div class="info-label">Appointment ID</div>
                                                <div class="info-value fw-bold"><?php echo htmlspecialchars($appointment['appointment_id'] ?? '#' . str_pad($appointment['id'], 6, '0', STR_PAD_LEFT)); ?></div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="info-item">
                                                <div class="info-label">Queue / Slot</div>
                                                <div class="info-value">
                                                    <?php if ($appointment['slot_number']): ?>
                                                        <span class="badge bg-info fs-6">#<?php echo $appointment['slot_number']; ?></span>
                                                        <?php if ($slot_time && $appointment['display_slot_times']): ?>
                                                            <span class="ms-2"><?php echo $slot_time; ?></span>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">N/A</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="info-item">
                                                <div class="info-label">Booking Source</div>
                                                <div class="info-value">
                                                    <?php 
                                                    $source_icons = [
                                                        'walk_in' => 'fa-walking',
                                                        'phone' => 'fa-phone',
                                                        'online' => 'fa-globe',
                                                        'referral' => 'fa-user-friends',
                                                        'emergency' => 'fa-ambulance'
                                                    ];
                                                    $icon = $source_icons[$appointment['booking_source']] ?? 'fa-question';
                                                    ?>
                                                    <i class="fas <?php echo $icon; ?> me-1"></i>
                                                    <?php echo ucfirst(str_replace('_', ' ', $appointment['booking_source'] ?? 'Unknown')); ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="info-item">
                                                <div class="info-label"><i class="fas fa-calendar me-1"></i> Date & Time</div>
                                                <div class="info-value">
                                                    <strong><?php echo date('l, F j, Y', strtotime($appointment['appointment_date'])); ?></strong>
                                                    <br><?php echo date('h:i A', strtotime($appointment['appointment_time'])); ?>
                                                    <?php if ($appointment['duration_minutes']): ?>
                                                        <small class="text-muted">(<?php echo $appointment['duration_minutes']; ?> min)</small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="info-item">
                                                <div class="info-label"><i class="fas fa-hospital me-1"></i> Department</div>
                                                <div class="info-value">
                                                    <?php echo htmlspecialchars($appointment['department_name']); ?>
                                                    <?php if ($appointment['department_short_name']): ?>
                                                        <small class="text-muted">(<?php echo htmlspecialchars($appointment['department_short_name']); ?>)</small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="info-item">
                                                <div class="info-label"><i class="fas fa-user-md me-1"></i> Doctor</div>
                                                <div class="info-value">
                                                    <strong>Dr. <?php echo htmlspecialchars($appointment['doctor_first_name'] . ' ' . $appointment['doctor_last_name']); ?></strong>
                                                    <?php if ($appointment['medical_specialization']): ?>
                                                        <br><small class="text-muted"><?php echo htmlspecialchars($appointment['medical_specialization']); ?></small>
                                                    <?php endif; ?>
                                                    <?php if ($appointment['doctor_phone']): ?>
                                                        <br><small><i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($appointment['doctor_phone']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="info-item">
                                                <div class="info-label"><i class="fas fa-tag me-1"></i> Appointment Type</div>
                                                <div class="info-value">
                                                    <span class="badge" style="background-color: <?php echo $appointment['type_color'] ?? '#007bff'; ?>; color: white;">
                                                        <?php echo htmlspecialchars($appointment['appointment_type_name']); ?>
                                                    </span>
                                                    <?php 
                                                    $priority_colors = [
                                                        'normal' => 'secondary',
                                                        'urgent' => 'warning', 
                                                        'emergency' => 'danger'
                                                    ];
                                                    $priority_color = $priority_colors[$appointment['priority']] ?? 'secondary';
                                                    ?>
                                                    <span class="badge bg-<?php echo $priority_color; ?> ms-1">
                                                        <?php echo ucfirst($appointment['priority']); ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Chief Complaint & Symptoms -->
                                    <?php if ($appointment['chief_complaint'] || $appointment['symptoms']): ?>
                                    <div class="row">
                                        <?php if ($appointment['chief_complaint']): ?>
                                        <div class="col-md-6">
                                            <div class="info-item">
                                                <div class="info-label"><i class="fas fa-comment-medical me-1"></i> Chief Complaint</div>
                                                <div class="info-value"><?php echo nl2br(htmlspecialchars($appointment['chief_complaint'])); ?></div>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                        <?php if ($appointment['symptoms']): ?>
                                        <div class="col-md-6">
                                            <div class="info-item">
                                                <div class="info-label"><i class="fas fa-notes-medical me-1"></i> Symptoms</div>
                                                <div class="info-value"><?php echo nl2br(htmlspecialchars($appointment['symptoms'])); ?></div>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <?php endif; ?>

                                    <?php if ($appointment['notes']): ?>
                                    <div class="info-item">
                                        <div class="info-label"><i class="fas fa-sticky-note me-1"></i> Notes</div>
                                        <div class="info-value"><?php echo nl2br(htmlspecialchars($appointment['notes'])); ?></div>
                                    </div>
                                    <?php endif; ?>

                                    <?php if ($appointment['preparation_instructions']): ?>
                                    <div class="info-item" style="background: #fff3cd;">
                                        <div class="info-label"><i class="fas fa-clipboard-list me-1"></i> Preparation Instructions</div>
                                        <div class="info-value"><?php echo nl2br(htmlspecialchars($appointment['preparation_instructions'])); ?></div>
                                    </div>
                                    <?php endif; ?>

                                    <?php if ($appointment['referring_doctor']): ?>
                                    <div class="info-item">
                                        <div class="info-label"><i class="fas fa-user-md me-1"></i> Referred By</div>
                                        <div class="info-value"><?php echo htmlspecialchars($appointment['referring_doctor']); ?></div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Payment & Billing Card -->
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title mb-0">
                                        <i class="fas fa-credit-card me-2"></i>Payment Information
                                    </h4>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-3">
                                            <div class="info-item">
                                                <div class="info-label">Payment Status</div>
                                                <div class="info-value">
                                                    <?php 
                                                    $payment_colors = [
                                                        'pending' => 'warning',
                                                        'paid' => 'success',
                                                        'partially_paid' => 'info',
                                                        'waived' => 'secondary'
                                                    ];
                                                    $pay_color = $payment_colors[$appointment['payment_status']] ?? 'secondary';
                                                    ?>
                                                    <span class="badge bg-<?php echo $pay_color; ?>">
                                                        <?php echo ucfirst(str_replace('_', ' ', $appointment['payment_status'] ?? 'Pending')); ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="info-item">
                                                <div class="info-label">Consultation Fee</div>
                                                <div class="info-value fw-bold">रू <?php echo number_format($appointment['cost'] ?? 0, 2); ?></div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="info-item">
                                                <div class="info-label">Booking Fee</div>
                                                <div class="info-value">रू <?php echo number_format($appointment['booking_fee'] ?? 0, 2); ?></div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="info-item">
                                                <div class="info-label">Payment Method</div>
                                                <div class="info-value"><?php echo ucfirst(str_replace('_', ' ', $appointment['payment_method'] ?? 'N/A')); ?></div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php if ($appointment['insurance_claim_number']): ?>
                                    <div class="row">
                                        <div class="col-12">
                                            <div class="info-item">
                                                <div class="info-label"><i class="fas fa-id-card me-1"></i> Insurance Claim Number</div>
                                                <div class="info-value"><?php echo htmlspecialchars($appointment['insurance_claim_number']); ?></div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Timeline / Status History Card -->
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title mb-0">
                                        <i class="fas fa-history me-2"></i>Appointment Timeline
                                    </h4>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-3">
                                            <div class="info-item text-center">
                                                <div class="info-label">Booked</div>
                                                <div class="info-value">
                                                    <i class="fas fa-calendar-plus text-primary fa-2x mb-2"></i><br>
                                                    <?php echo date('M j, Y', strtotime($appointment['created_at'])); ?>
                                                    <br><small class="text-muted"><?php echo date('h:i A', strtotime($appointment['created_at'])); ?></small>
                                                    <?php if ($appointment['created_by_name']): ?>
                                                        <br><small>by <?php echo htmlspecialchars($appointment['created_by_name']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="info-item text-center">
                                                <div class="info-label">Checked In</div>
                                                <div class="info-value">
                                                    <?php if ($appointment['checked_in_at']): ?>
                                                        <i class="fas fa-user-check text-success fa-2x mb-2"></i><br>
                                                        <?php echo date('M j, Y', strtotime($appointment['checked_in_at'])); ?>
                                                        <br><small class="text-muted"><?php echo date('h:i A', strtotime($appointment['checked_in_at'])); ?></small>
                                                    <?php else: ?>
                                                        <i class="fas fa-clock text-muted fa-2x mb-2"></i><br>
                                                        <span class="text-muted">Pending</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="info-item text-center">
                                                <div class="info-label">Consultation</div>
                                                <div class="info-value">
                                                    <?php if ($appointment['consultation_started_at']): ?>
                                                        <i class="fas fa-stethoscope text-info fa-2x mb-2"></i><br>
                                                        Started: <?php echo date('h:i A', strtotime($appointment['consultation_started_at'])); ?>
                                                        <?php if ($appointment['consultation_completed_at']): ?>
                                                            <br>Ended: <?php echo date('h:i A', strtotime($appointment['consultation_completed_at'])); ?>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <i class="fas fa-hourglass-half text-muted fa-2x mb-2"></i><br>
                                                        <span class="text-muted">Not Started</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="info-item text-center">
                                                <div class="info-label">Completed</div>
                                                <div class="info-value">
                                                    <?php if ($appointment['status'] == 'completed'): ?>
                                                        <i class="fas fa-check-circle text-success fa-2x mb-2"></i><br>
                                                        <?php echo date('M j, Y', strtotime($appointment['updated_at'])); ?>
                                                    <?php elseif ($appointment['status'] == 'cancelled'): ?>
                                                        <i class="fas fa-times-circle text-danger fa-2x mb-2"></i><br>
                                                        Cancelled
                                                        <?php if ($appointment['cancelled_at']): ?>
                                                            <br><small><?php echo date('M j h:i A', strtotime($appointment['cancelled_at'])); ?></small>
                                                        <?php endif; ?>
                                                    <?php elseif ($appointment['status'] == 'no_show'): ?>
                                                        <i class="fas fa-user-times text-warning fa-2x mb-2"></i><br>
                                                        No Show
                                                    <?php else: ?>
                                                        <i class="fas fa-ellipsis-h text-muted fa-2x mb-2"></i><br>
                                                        <span class="text-muted">In Progress</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php if ($appointment['cancellation_reason']): ?>
                                    <div class="alert alert-danger mt-3 mb-0">
                                        <strong><i class="fas fa-exclamation-triangle me-1"></i> Cancellation Reason:</strong><br>
                                        <?php echo nl2br(htmlspecialchars($appointment['cancellation_reason'])); ?>
                                        <?php if ($appointment['cancelled_by_name']): ?>
                                            <br><small>Cancelled by: <?php echo htmlspecialchars($appointment['cancelled_by_name']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Follow-up Section -->
                            <?php if ($appointment['follow_up_required'] || $appointment['follow_up_date']): ?>
                            <div class="card border-info">
                                <div class="card-header bg-info text-white">
                                    <h4 class="card-title mb-0 text-white">
                                        <i class="fas fa-redo me-2"></i>Follow-up Information
                                    </h4>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <p><strong>Follow-up Required:</strong> 
                                                <?php echo $appointment['follow_up_required'] ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-secondary">No</span>'; ?>
                                            </p>
                                        </div>
                                        <?php if ($appointment['follow_up_date']): ?>
                                        <div class="col-md-6">
                                            <p><strong>Scheduled Date:</strong> 
                                                <?php echo date('l, F j, Y', strtotime($appointment['follow_up_date'])); ?>
                                            </p>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>

                        <!-- Patient Information & Actions Sidebar -->
                        <div class="col-lg-4">
                            <!-- Patient Information -->
                            <div class="card">
                                <div class="card-header bg-primary text-white">
                                    <h4 class="card-title mb-0 text-white">
                                        <i class="fas fa-user me-2"></i>Patient Information
                                    </h4>
                                </div>
                                <div class="card-body">
                                    <div class="text-center mb-3">
                                        <div class="avatar-circle bg-primary text-white mx-auto" style="width:80px;height:80px;font-size:2rem;display:flex;align-items:center;justify-content:center;border-radius:50%;">
                                            <?php echo strtoupper(substr($appointment['patient_name'] ?? 'U', 0, 1)); ?>
                                        </div>
                                        <h5 class="mt-2 mb-0"><?php echo htmlspecialchars($appointment['patient_name']); ?></h5>
                                        <small class="text-muted"><?php echo htmlspecialchars($appointment['patient_code'] ?? ''); ?></small>
                                    </div>
                                    
                                    <div class="info-item">
                                        <div class="info-label">Contact</div>
                                        <div class="info-value">
                                            <i class="fas fa-phone me-2"></i><?php echo htmlspecialchars($appointment['patient_phone']); ?>
                                            <?php if ($appointment['patient_email']): ?>
                                                <br><i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($appointment['patient_email']); ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="info-item">
                                        <div class="info-label">Age & Gender</div>
                                        <div class="info-value">
                                            <?php 
                                            if ($appointment['patient_age']) {
                                                echo $appointment['patient_age'] . ' years';
                                            } elseif ($appointment['date_of_birth']) {
                                                $age = date_diff(date_create($appointment['date_of_birth']), date_create('today'))->y;
                                                echo $age . ' years';
                                            } else {
                                                echo 'N/A';
                                            }
                                            if ($appointment['gender']) {
                                                echo ' • ' . ucfirst($appointment['gender']);
                                            }
                                            ?>
                                            <?php if ($appointment['blood_group'] && $appointment['blood_group'] != 'Unknown'): ?>
                                                <span class="badge bg-danger ms-2"><?php echo $appointment['blood_group']; ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <?php if ($appointment['address']): ?>
                                    <div class="info-item">
                                        <div class="info-label">Address</div>
                                        <div class="info-value">
                                            <i class="fas fa-map-marker-alt me-2"></i><?php echo htmlspecialchars($appointment['address']); ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>

                                    <?php if ($appointment['allergies']): ?>
                                    <div class="info-item" style="background: #ffebee;">
                                        <div class="info-label text-danger"><i class="fas fa-exclamation-triangle me-1"></i> Allergies</div>
                                        <div class="info-value text-danger"><?php echo htmlspecialchars($appointment['allergies']); ?></div>
                                    </div>
                                    <?php endif; ?>

                                    <?php if ($appointment['current_medications']): ?>
                                    <div class="info-item">
                                        <div class="info-label"><i class="fas fa-pills me-1"></i> Current Medications</div>
                                        <div class="info-value"><?php echo htmlspecialchars($appointment['current_medications']); ?></div>
                                    </div>
                                    <?php endif; ?>

                                    <?php if ($appointment['chronic_conditions']): ?>
                                    <div class="info-item">
                                        <div class="info-label"><i class="fas fa-heartbeat me-1"></i> Chronic Conditions</div>
                                        <div class="info-value"><?php echo htmlspecialchars($appointment['chronic_conditions']); ?></div>
                                    </div>
                                    <?php endif; ?>

                                    <?php if ($appointment['emergency_contact_name']): ?>
                                    <div class="info-item">
                                        <div class="info-label"><i class="fas fa-phone-alt me-1"></i> Emergency Contact</div>
                                        <div class="info-value">
                                            <?php echo htmlspecialchars($appointment['emergency_contact_name']); ?>
                                            <?php if ($appointment['emergency_contact_relationship']): ?>
                                                (<?php echo htmlspecialchars($appointment['emergency_contact_relationship']); ?>)
                                            <?php endif; ?>
                                            <?php if ($appointment['emergency_contact_phone']): ?>
                                                <br><i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($appointment['emergency_contact_phone']); ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>

                                    <?php if ($appointment['health_insurance_provider']): ?>
                                    <div class="info-item">
                                        <div class="info-label"><i class="fas fa-id-card me-1"></i> Insurance</div>
                                        <div class="info-value">
                                            <?php echo htmlspecialchars($appointment['health_insurance_provider']); ?>
                                            <?php if ($appointment['health_insurance_number']): ?>
                                                <br><small class="text-muted">#<?php echo htmlspecialchars($appointment['health_insurance_number']); ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>

                                    <div class="d-grid gap-2 mt-3">
                                        <a href="../patients/view.php?id=<?php echo $appointment['patient_id']; ?>" class="btn btn-outline-primary">
                                            <i class="fas fa-user me-2"></i>View Full Profile
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <!-- Quick Actions -->
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title mb-0">
                                        <i class="fas fa-tasks me-2"></i>Quick Actions
                                    </h4>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <div class="form-group">
                                            <label for="status">Update Status</label>
                                            <select class="form-select" id="status" name="status">
                                                <option value="scheduled" <?php echo ($appointment['status'] == 'scheduled') ? 'selected' : ''; ?>>Scheduled</option>
                                                <option value="confirmed" <?php echo ($appointment['status'] == 'confirmed') ? 'selected' : ''; ?>>Confirmed</option>
                                                <option value="in_progress" <?php echo ($appointment['status'] == 'in_progress') ? 'selected' : ''; ?>>In Progress</option>
                                                <option value="completed" <?php echo ($appointment['status'] == 'completed') ? 'selected' : ''; ?>>Completed</option>
                                                <option value="cancelled" <?php echo ($appointment['status'] == 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                                                <option value="no_show" <?php echo ($appointment['status'] == 'no_show') ? 'selected' : ''; ?>>No Show</option>
                                                <option value="rescheduled" <?php echo ($appointment['status'] == 'rescheduled') ? 'selected' : ''; ?>>Rescheduled</option>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label for="notes">Add Note</label>
                                            <textarea class="form-control" id="notes" name="notes" rows="2" placeholder="Add status update note..."></textarea>
                                        </div>
                                        <button type="submit" name="update_status" class="btn btn-primary btn-sm w-100">
                                            <i class="fas fa-save me-2"></i>Update Status
                                        </button>
                                    </form>
                                    
                                    <hr>
                                    
                                    <div class="d-grid gap-2">
                                        <a href="edit.php?id=<?php echo $appointment_id; ?>" class="btn btn-outline-success btn-sm">
                                            <i class="fas fa-edit me-2"></i>Edit Details
                                        </a>
                                        <a href="appointment_slip.php?appointment_id=<?php echo $appointment_id; ?>" class="btn btn-outline-info btn-sm" target="_blank">
                                            <i class="fas fa-print me-2"></i>Print Slip
                                        </a>
                                        <?php if ($appointment['status'] == 'scheduled'): ?>
                                        <button class="btn btn-success btn-sm" onclick="checkIn(<?php echo $appointment_id; ?>)">
                                            <i class="fas fa-user-check me-2"></i>Check In Patient
                                        </button>
                                        <?php endif; ?>
                                        <?php if (in_array($appointment['status'], ['scheduled', 'confirmed'])): ?>
                                        <button class="btn btn-outline-danger btn-sm" onclick="cancelAppointment(<?php echo $appointment_id; ?>)">
                                            <i class="fas fa-times me-2"></i>Cancel Appointment
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Notifications Card -->
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title mb-0">
                                        <i class="fas fa-bell me-2"></i>Notifications
                                    </h4>
                                </div>
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span>Confirmation Sent</span>
                                        <?php if ($appointment['confirmation_sent']): ?>
                                            <span class="badge bg-success"><i class="fas fa-check"></i> Yes</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">No</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span>Reminder Sent</span>
                                        <?php if ($appointment['reminder_sent']): ?>
                                            <span class="badge bg-success"><i class="fas fa-check"></i> Yes</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">No</span>
                                        <?php endif; ?>
                                    </div>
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
    function checkIn(appointmentId) {
        if (confirm('Check in this patient?')) {
            $.ajax({
                url: 'checkin.php',
                type: 'POST',
                data: { appointment_id: appointmentId, action: 'checkin' },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + (response.message || 'Failed to check in'));
                    }
                },
                error: function() {
                    alert('Error processing request');
                }
            });
        }
    }
    
    function cancelAppointment(appointmentId) {
        var reason = prompt('Please enter cancellation reason:');
        if (reason !== null && reason.trim() !== '') {
            $.ajax({
                url: 'api/cancel.php',
                type: 'POST',
                data: { 
                    appointment_id: appointmentId, 
                    reason: reason 
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + (response.message || 'Failed to cancel appointment'));
                    }
                },
                error: function() {
                    // Fallback - submit form
                    if (confirm('Cancel this appointment?')) {
                        var form = document.createElement('form');
                        form.method = 'POST';
                        form.innerHTML = '<input type="hidden" name="status" value="cancelled"><input type="hidden" name="notes" value="' + reason + '"><input type="hidden" name="update_status" value="1">';
                        document.body.appendChild(form);
                        form.submit();
                    }
                }
            });
        }
    }
    </script>
</body>
</html>