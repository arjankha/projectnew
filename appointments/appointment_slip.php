<?php
session_start();
require_once '../config/config.php';

// Check if user is logged in - optional for a direct link, but good for security
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

$pageTitle = "Appointment Slip";
$appointment_data = null;
$error_message = '';

$appointment_id = $_GET['appointment_id'] ?? null;
if (!$appointment_id) {
    die("No appointment ID provided.");
}

try {
    $pdo = getDatabaseConnection();
    
    // Fetch appointment details with slot and schedule info
    $stmt = $pdo->prepare("
        SELECT 
            a.*,
            p.patient_id, p.first_name as patient_first_name, p.last_name as patient_last_name,
            p.phone as patient_phone, p.email as patient_email, p.date_of_birth, p.age as patient_age, p.gender as patient_gender,
            p.blood_group, p.allergies,
            CONCAT(e.first_name, ' ', e.last_name) as doctor_name,
            e.medical_specialization, e.position as doctor_position,
            d.name as department_name, d.floor_number, d.room_number,
            at.name as appointment_type_name, at.color as appointment_type_color,
            b.bill_number, b.total_amount, b.payment_status, b.status as bill_status, b.created_at as bill_created_at,
            pm.name as payment_method_name,
            u.username as booked_by_username,
            slot.slot_number,
            ds.display_slot_times
        FROM appointments a
        LEFT JOIN patients p ON a.patient_id = p.id
        LEFT JOIN employees e ON a.doctor_id = e.id
        LEFT JOIN departments d ON a.department_id = d.id
        LEFT JOIN appointment_types at ON a.appointment_type_id = at.id
        LEFT JOIN bills b ON a.id = b.appointment_id
        LEFT JOIN payment_methods pm ON b.payment_method_id = pm.id
        LEFT JOIN users u ON a.created_by = u.id
        LEFT JOIN appointment_slots slot ON a.slot_id = slot.id
        LEFT JOIN doctor_schedules ds ON slot.schedule_id = ds.id
        WHERE a.id = ?
    ");
    $stmt->execute([$appointment_id]);
    $appointment_data = $stmt->fetch();
    
    if (!$appointment_data) {
        $error_message = "Appointment not found.";
    }

    // Fetch hospital information from system_settings
    $settings_stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('hospital_name','hospital_address','hospital_phone','hospital_email','hospital_website','hospital_license', 'hospital_logo')");
    $hospital_settings = $settings_stmt->fetchAll(PDO::FETCH_KEY_PAIR);

} catch (Exception $e) {
    $error_message = "Database error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo htmlspecialchars($appointment_data['appointment_id'] ?? ''); ?></title>
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <style>
        body {
            background-color: #f4f6f9;
        }
        .receipt-container {
            max-width: 800px;
            margin: 20px auto;
            padding: 25px;
            border: 1px solid #ccc;
            border-radius: 10px;
            background: white;
            box-shadow: 0 0 15px rgba(0,0,0,0.05);
        }
        .receipt-header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 15px; margin-bottom: 20px; }
        .receipt-header img { max-height: 80px; margin-bottom: 10px; }
        .receipt-header h2 { margin: 0; font-weight: 700; }
        .receipt-details-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin: 20px 0; }
        .detail-box { background: #f8f9fa; padding: 15px; border-radius: 8px; border: 1px solid #e9ecef; }
        .detail-box h6 { font-weight: 700; color: #007bff; margin-bottom: 10px; border-bottom: 1px solid #dee2e6; padding-bottom: 5px; }
        .detail-box p { margin-bottom: 5px; }
        .detail-box strong { color: #343a40; }
        .appointment-main-details { text-align: center; margin: 25px 0; }
        .appointment-main-details .display-4 { font-weight: 700; color: #28a745; }
        .receipt-footer { border-top: 1px solid #ccc; padding-top: 15px; margin-top: 25px; text-align: center; font-size: 0.9em; color: #666; }
        .qr-code { width: 100px; height: 100px; } /* Further reduced size */
        
        @page {
            size: auto;
            margin: 5mm; /* Minimal margins */
        }

        @media print {
            .no-print { display: none !important; }
            body { 
                margin: 0; 
                padding: 0;
                font-size: 10px; /* Smaller base font */
                background: #fff; 
            }
            .receipt-container { 
                width: 100%;
                margin: 0; 
                padding: 0; 
                border: none; 
                box-shadow: none; 
            }
            .receipt-header img { max-height: 50px; margin-bottom: 5px; }
            .receipt-header h2 { font-size: 1.4rem; }
            .receipt-header { padding-bottom: 8px; margin-bottom: 10px; }
            
            .receipt-details-grid {
                display: grid;
                grid-template-columns: 1fr 1fr; /* Force two columns to save vertical space */
                gap: 10px;
                margin: 10px 0;
            }
            .detail-box {
                padding: 8px; /* Reduced padding */
                break-inside: avoid; /* Try to prevent breaking inside a box */
            }
            .detail-box p { margin-bottom: 3px; }

            .appointment-main-details { margin: 10px 0; }
            .appointment-main-details .display-4 {
                font-size: 1.8rem; /* Significantly smaller time */
                font-weight: 700;
            }
            .receipt-footer {
                margin-top: 10px;
                padding-top: 8px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="text-center my-3 no-print">
            <button onclick="window.print()" class="btn btn-primary"><i class="fas fa-print"></i> Print</button>
            <a href="javascript:window.close();" class="btn btn-secondary">Close</a>
        </div>

        <?php if ($error_message): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
        <?php elseif ($appointment_data): ?>
            <div class="receipt-container" id="appointmentSlip">
                <div class="receipt-header">
                    <?php if (!empty($hospital_settings['hospital_logo'])): ?>
                        <img src="<?php echo url($hospital_settings['hospital_logo']); ?>" alt="Logo">
                    <?php endif; ?>
                    <h2 class="mb-1"><?php echo htmlspecialchars($hospital_settings['hospital_name'] ?? APP_NAME); ?></h2>
                    <?php if (!empty($hospital_settings['hospital_address'])): ?>
                        <p class="mb-1"><?php echo nl2br(htmlspecialchars($hospital_settings['hospital_address'])); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($hospital_settings['hospital_phone'])): ?>
                        <p class="mb-0"><strong>Phone:</strong> <?php echo htmlspecialchars($hospital_settings['hospital_phone']); ?></p>
                    <?php endif; ?>
                    <hr>
                    <h4 class="text-primary mb-0">APPOINTMENT SLIP</h4>
                </div>

                <div class="row mb-3">
                    <div class="col-6">
                        <strong>Appointment ID:</strong> <?php echo htmlspecialchars($appointment_data['appointment_id']); ?><br>
                        <strong>Booked By:</strong> <?php echo htmlspecialchars($appointment_data['booked_by_username']); ?>
                    </div>
                    <div class="col-6 text-end">
                        <strong>Bill No:</strong> <?php echo htmlspecialchars($appointment_data['bill_number']); ?><br>
                        <strong>Date:</strong> <?php echo date('F j, Y', strtotime($appointment_data['bill_created_at'])); ?><br>
                        <strong>Time:</strong> <?php echo date('g:i A', strtotime($appointment_data['bill_created_at'])); ?>
                    </div>
                </div>

                <div class="receipt-details-grid">
                    <div class="detail-box">
                        <h6><i class="fas fa-user-injured"></i> Patient Information</h6>
                        <p><strong>Name:</strong> <?php echo htmlspecialchars($appointment_data['patient_first_name'] . ' ' . $appointment_data['patient_last_name']); ?></p>
                        <p><strong>Patient ID:</strong> <?php echo htmlspecialchars($appointment_data['patient_id']); ?></p>
                        <p><strong>Age / Gender:</strong> <?php echo htmlspecialchars($appointment_data['patient_age'] ?? 'N/A'); ?> / <?php echo htmlspecialchars(ucfirst($appointment_data['patient_gender'] ?? 'N/A')); ?></p>
                        <p><strong>Phone:</strong> <?php echo htmlspecialchars($appointment_data['patient_phone']); ?></p>
                        <?php if($appointment_data['patient_email']): ?>
                            <p><strong>Email:</strong> <?php echo htmlspecialchars($appointment_data['patient_email']); ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="detail-box">
                        <h6><i class="fas fa-user-md"></i> Doctor Information</h6>
                        <p><strong>Doctor:</strong> Dr. <?php echo htmlspecialchars($appointment_data['doctor_name']); ?></p>
                        <p><strong>Department:</strong> <?php echo htmlspecialchars($appointment_data['department_name']); ?></p>
                        <?php if($appointment_data['doctor_position']): ?>
                            <p><strong>Designation:</strong> <?php echo htmlspecialchars($appointment_data['doctor_position']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="detail-box text-center" style="background: #e9f5ff;">
                    <h6 class="text-dark"><i class="fas fa-calendar-alt"></i> Appointment Schedule</h6>
                    <div class="appointment-main-details">
                        <p class="lead mb-1">
                            <strong><?php echo date('l, F j, Y', strtotime($appointment_data['appointment_date'])); ?></strong>
                        </p>
                        <p class="display-4">
                            <?php echo date('g:i A', strtotime($appointment_data['appointment_time'])); ?>
                        </p>
                        <?php if ($appointment_data['slot_number']): ?>
                            <span class="badge bg-primary fs-5">Token #<?php echo $appointment_data['slot_number']; ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($appointment_data['floor_number'] || $appointment_data['room_number']): ?>
                        <p class="mt-2 mb-0">
                            <i class="fas fa-map-marker-alt text-danger"></i>
                            <strong>Location:</strong>
                            <?php 
                            $location_parts = [];
                            if ($appointment_data['floor_number']) $location_parts[] = 'Floor ' . $appointment_data['floor_number'];
                            if ($appointment_data['room_number']) $location_parts[] = 'Room ' . $appointment_data['room_number'];
                            echo implode(', ', $location_parts);
                            ?>
                        </p>
                    <?php endif; ?>
                </div>

                <?php if (!empty($appointment_data['preparation_instructions'])): ?>
                <div class="detail-box" style="background: #fff3cd; border-color: #ffc107;">
                    <h6 class="text-warning"><i class="fas fa-exclamation-triangle"></i> Preparation Instructions</h6>
                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($appointment_data['preparation_instructions'])); ?></p>
                </div>
                <?php endif; ?>

                <?php if (!empty($appointment_data['blood_group']) || !empty($appointment_data['allergies'])): ?>
                <div class="detail-box" style="background: #f8d7da; border-color: #f5c6cb;">
                    <h6 class="text-danger"><i class="fas fa-heart"></i> Important Medical Info</h6>
                    <?php if (!empty($appointment_data['blood_group'])): ?>
                        <p class="mb-1"><strong>Blood Group:</strong> <?php echo htmlspecialchars($appointment_data['blood_group']); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($appointment_data['allergies'])): ?>
                        <p class="mb-0"><strong>Known Allergies:</strong> <?php echo htmlspecialchars($appointment_data['allergies']); ?></p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <div class="receipt-details-grid">
                    <div class="detail-box">
                        <h6><i class="fas fa-file-invoice-dollar"></i> Billing Details</h6>
                        <?php if ($appointment_data['bill_number']): ?>
                            <p><strong>Bill Number:</strong> <?php echo htmlspecialchars($appointment_data['bill_number']); ?></p>
                            <p><strong>Amount:</strong> रू <?php echo number_format($appointment_data['total_amount'], 2); ?></p>
                            <p><strong>Payment Status:</strong> <span class="badge bg-<?php echo $appointment_data['payment_status'] === 'paid' ? 'success' : 'warning'; ?>"><?php echo ucfirst($appointment_data['payment_status']); ?></span></p>
                            <?php if ($appointment_data['payment_method_name']): ?>
                                <p><strong>Payment Mode:</strong> <?php echo htmlspecialchars($appointment_data['payment_method_name']); ?></p>
                            <?php endif; ?>
                        <?php else: ?>
                            <p>No bill generated for this appointment.</p>
                        <?php endif; ?>
                    </div>
                    <div class="detail-box text-center">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=<?php echo urlencode($appointment_data['patient_id']); ?>" 
                             alt="QR Code" class="qr-code">
                        <p class="mt-2 mb-0"><small>Scan for Patient ID</small></p>
                    </div>
                </div>

                <div class="receipt-footer">
                    <p>Please arrive 15 minutes before your scheduled appointment time.</p>
                    <p><strong>Thank you for choosing <?php echo htmlspecialchars($hospital_settings['hospital_name'] ?? APP_NAME); ?>!</strong></p>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
</body>
</html>
