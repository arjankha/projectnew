<?php
/**
 * Booking Confirmation Page
 * Shows appointment confirmation details after successful booking
 * Features: Print, PDF Download, JPG Save, QR Code, Department Notes
 */

$pageTitle = "Booking Confirmed";

// Include initial setup first (handles all includes properly)
include_once '../includes/initial.php';

// Get appointment info from URL or session
$appointment_id = isset($_GET['appointment_id']) ? (int)$_GET['appointment_id'] : null;
$appointment_number = isset($_GET['number']) ? $_GET['number'] : null;
$payment_method = isset($_GET['payment']) ? $_GET['payment'] : null;
$prn = isset($_GET['prn']) ? $_GET['prn'] : null;
$status = isset($_GET['status']) ? $_GET['status'] : null;

$appointment = null;
$payment = null;

// Get all system settings
try {
    $pdo = getDatabaseConnection();
    
    $settings_stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings");
    $settings = [];
    while ($row = $settings_stmt->fetch(PDO::FETCH_ASSOC)) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    
    // Theme colors
    $primary_color = $settings['primary_color'] ?? '#007bff';
    $secondary_color = $settings['secondary_color'] ?? '#6c757d';
    $accent_color = $settings['accent_color'] ?? '#28a745';
    $text_color = $settings['text_color'] ?? '#333333';
    $background_color = $settings['background_color'] ?? '#ffffff';
    $border_color = $settings['border_color'] ?? '#dee2e6';
    $link_color = $settings['link_color'] ?? '#1f4970';
    
    // Hospital info
    $hospital_name = $settings['hospital_name'] ?? 'Hospital';
    $hospital_address = $settings['hospital_address'] ?? '';
    $hospital_phone = $settings['hospital_phone'] ?? '';
    $hospital_email = $settings['hospital_email'] ?? '';
    $hospital_logo = $settings['hospital_logo'] ?? '';
    $hospital_logo_white = $settings['hospital_logo_white'] ?? '';
    $hospital_appointment_phone = $settings['hospital_appointment_phone'] ?? $hospital_phone;
    
    // If we have PRN but no appointment_id, look up from transaction
    if (!$appointment_id && $prn) {
        $trans_stmt = $pdo->prepare("SELECT * FROM fonepay_transactions WHERE transaction_id = ?");
        $trans_stmt->execute([$prn]);
        $payment = $trans_stmt->fetch(PDO::FETCH_ASSOC);
        if ($payment) {
            $appointment_id = $payment['appointment_id'];
            $payment_method = 'online';
        }
    }
    
    if ($appointment_id) {
        // Fetch appointment details with department notes
        $stmt = $pdo->prepare("
            SELECT a.*, 
                   e.first_name as doctor_first_name, e.last_name as doctor_last_name, 
                   e.full_name as doctor_name, e.profile_picture as doctor_photo,
                   e.position as doctor_position, e.salutation,
                   d.name as department_name,
                   d.appointment_notes as department_appointment_notes,
                   ms.name as specialization_name,
                   p.first_name as patient_first_name, p.last_name as patient_last_name,
                   p.phone as patient_phone, p.email as patient_email, p.patient_id as patient_code,
                   aps.slot_number,
                   ds.start_time, ds.slot_duration, ds.display_slot_times
            FROM appointments a
            LEFT JOIN employees e ON a.doctor_id = e.id
            LEFT JOIN departments d ON a.department_id = d.id
            LEFT JOIN medical_specializations ms ON e.medical_specialization = ms.id
            LEFT JOIN patients p ON a.patient_id = p.id
            LEFT JOIN appointment_slots aps ON a.slot_id = aps.id
            LEFT JOIN doctor_schedules ds ON aps.schedule_id = ds.id
            WHERE a.id = ?
        ");
        $stmt->execute([$appointment_id]);
        $appointment = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get payment if not already fetched
        if (!$payment && $appointment) {
            $pay_stmt = $pdo->prepare("
                SELECT * FROM fonepay_transactions 
                WHERE appointment_id = ? 
                ORDER BY CASE WHEN status = 'success' THEN 0 ELSE 1 END, created_at DESC 
                LIMIT 1
            ");
            $pay_stmt->execute([$appointment_id]);
            $payment = $pay_stmt->fetch(PDO::FETCH_ASSOC);
        }
        
        // Calculate correct appointment time if needed
        if ($appointment && !empty($appointment['slot_number']) && !empty($appointment['start_time']) && !empty($appointment['slot_duration'])) {
            $start_time = new DateTime($appointment['start_time']);
            $slot_offset_minutes = ($appointment['slot_number'] - 1) * $appointment['slot_duration'];
            $calculated_time = clone $start_time;
            $calculated_time->add(new DateInterval('PT' . $slot_offset_minutes . 'M'));
            
            if (empty($appointment['appointment_time']) || $appointment['appointment_time'] === '00:00:00') {
                $appointment['appointment_time'] = $calculated_time->format('H:i:s');
            }
        }
    }
    
    if (!$appointment && isset($_SESSION['last_appointment'])) {
        $last = $_SESSION['last_appointment'];
        $appointment_id = $last['appointment_id'];
        
        $stmt = $pdo->prepare("
            SELECT a.*, 
                   e.first_name as doctor_first_name, e.last_name as doctor_last_name, 
                   e.full_name as doctor_name, e.profile_picture as doctor_photo,
                   e.position as doctor_position, e.salutation,
                   d.name as department_name,
                   d.appointment_notes as department_appointment_notes,
                   ms.name as specialization_name,
                   p.first_name as patient_first_name, p.last_name as patient_last_name,
                   p.phone as patient_phone, p.email as patient_email, p.patient_id as patient_code,
                   aslot.slot_number,
                   ds.display_slot_times
            FROM appointments a
            LEFT JOIN employees e ON a.doctor_id = e.id
            LEFT JOIN departments d ON a.department_id = d.id
            LEFT JOIN medical_specializations ms ON e.medical_specialization = ms.id
            LEFT JOIN patients p ON a.patient_id = p.id
            LEFT JOIN appointment_slots aslot ON a.slot_id = aslot.id
            LEFT JOIN doctor_schedules ds ON aslot.schedule_id = ds.id
            WHERE a.id = ?
        ");
        $stmt->execute([$appointment_id]);
        $appointment = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
} catch (Exception $e) {
    error_log("Error loading confirmation: " . $e->getMessage());
}

// Determine payment status
$is_paid = ($payment && $payment['status'] === 'success') || ($appointment && $appointment['payment_status'] === 'paid');
$is_pending = !$is_paid && ($payment && $payment['status'] === 'pending');
$is_failed = $payment && $payment['status'] === 'failed';

// Send confirmation email if paid and not already sent
if ($is_paid && $appointment && !empty($appointment['patient_email'])) {
    try {
        // Check if email was already sent for this appointment
        $email_check = $pdo->prepare("
            SELECT id FROM email_queue 
            WHERE to_email = ? 
            AND subject LIKE ? 
            AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
            LIMIT 1
        ");
        $email_check->execute([
            $appointment['patient_email'],
            '%' . ($appointment['appointment_number'] ?? $appointment_id) . '%'
        ]);
        
        if (!$email_check->fetch()) {
            // Include email helper if not already included
            require_once __DIR__ . '/../../includes/email_helper.php';
            
            // Get doctor name properly
            $doctor_name = $appointment['doctor_name'] ?? 
                          ($appointment['doctor_first_name'] . ' ' . $appointment['doctor_last_name']);
            
            // Build transaction reference
            $txn_reference = '';
            if ($payment) {
                $txn_reference = $payment['transaction_id'] ?? '';
                if (!empty($payment['fonepay_trace_id'])) {
                    $txn_reference .= ' | Trace: ' . $payment['fonepay_trace_id'];
                }
            }
            
            $emailData = [
                'patient_name' => $appointment['patient_first_name'] . ' ' . $appointment['patient_last_name'],
                'patient_email' => $appointment['patient_email'],
                'patient_phone' => $appointment['patient_phone'] ?? '',
                'patient_id' => $appointment['patient_code'] ?? '',
                'doctor_name' => $doctor_name,
                'department_name' => $appointment['department_name'] ?? '',
                'specialization_name' => $appointment['specialization_name'] ?? '',
                'appointment_number' => $appointment['appointment_number'] ?? '',
                'appointment_date' => $appointment['appointment_date'] ?? '',
                'appointment_time' => $appointment['appointment_time'] ?? '',
                'slot_number' => $appointment['slot_number'] ?? '',
                'show_time' => !isset($appointment['display_slot_times']) || $appointment['display_slot_times'] != 0,
                'payment_status' => 'paid',
                'payment_amount' => $payment['amount'] ?? ($appointment['booking_fee'] ?? 0),
                'transaction_id' => $txn_reference,
                'department_notes' => $appointment['department_appointment_notes'] ?? ''
            ];
            sendAppointmentConfirmationEmail($emailData);
            // Send department notification if department email exists
            if (!empty($appointment['department_email'])) {
                require_once __DIR__ . '/../../includes/email_helper.php';
                sendDepartmentAppointmentNotificationEmail($appointment['department_email'], $appointment['department_name'], $emailData);
            }
        }
    } catch (Exception $email_error) {
        error_log("Confirmation page email error: " . $email_error->getMessage());
    }
}

// Include header
include_once '../includes/header.php';
?>

<!-- Booking CSS -->
<link rel="stylesheet" href="<?php echo asset('css/booking.php'); ?>?v=<?php echo time(); ?>">

<?php
// Hero configuration - dynamic based on payment status
$hero_config = [
    'badge_icon' => 'fas fa-' . ($is_paid ? 'check-circle' : ($is_failed ? 'times-circle' : 'clock')),
    'badge_text' => $is_paid ? 'Confirmed' : ($is_failed ? 'Failed' : 'Pending'),
    'title' => $is_paid ? 'Booking Confirmed!' : ($is_failed ? 'Payment Failed' : 'Booking Complete'),
    'subtitle' => $is_paid ? 'Your appointment has been successfully booked' : ($is_failed ? 'Please try again or contact the hospital' : 'Please complete payment at the hospital'),
    'show_cta' => false
];
include_once '../includes/components/hero-section.php';
?>

<!-- PDF and Image generation libraries -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

<style>
/* Minimal styles - using existing booking.php classes */
.confirmation-slip {
    max-width: 650px;
    margin: 0 auto;
}
.slip-header-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 20px;
    background: var(--db-primary);
    color: white;
}
.slip-header-bar img { height: 40px; }
.slip-header-bar h4 { margin: 0; font-size: 1rem; }
.slip-status { padding: 5px 12px; border-radius: 20px; font-size: 11px; font-weight: 700; }
.slip-status.paid { background: #28a745; }
.slip-status.pending { background: #ffc107; color: #333; }
.slip-ref { background: #f8f9fa; padding: 10px 20px; font-size: 12px; display: flex; justify-content: space-between; border-bottom: 1px solid #eee; }
.slip-ref strong { color: var(--db-primary); }
.slip-body { padding: 20px; }
.schedule-row { display: flex; align-items: center; justify-content: space-between; background: rgba(var(--db-primary-rgb, 15, 71, 124), 0.06); border-radius: 12px; padding: 15px 20px; margin-bottom: 15px; }
.schedule-row .date-time { font-weight: 600; color: var(--db-primary); }
.schedule-row .date-time .date { font-size: 0.95rem; }
.schedule-row .date-time .time { font-size: 1.4rem; font-weight: 700; }
.slot-pill { background: var(--db-primary); color: white; padding: 10px 20px; border-radius: 10px; text-align: center; }
.slot-pill small { font-size: 10px; opacity: 0.85; display: block; }
.slot-pill strong { font-size: 1.3rem; }
.info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px; }
.info-block { background: #f8f9fa; border-radius: 10px; padding: 12px 15px; }
.info-block h6 { font-size: 12px; color: var(--db-primary); margin: 0 0 8px; font-weight: 700; display: flex; align-items: center; gap: 6px; }
.info-block h6 i { font-size: 11px; }
.info-block p { margin: 0; font-size: 12px; color: #555; line-height: 1.6; }
.info-block p strong { color: #333; }
.payment-row { display: flex; gap: 15px; align-items: stretch; }
.payment-info { flex: 1; background: #f8f9fa; border-radius: 10px; padding: 12px 15px; }
.payment-info .amount { font-size: 1.3rem; font-weight: 700; color: #28a745; }
.payment-info .meta { font-size: 11px; color: #666; margin-top: 5px; }
.payment-info .status { display: inline-block; padding: 3px 10px; border-radius: 15px; font-size: 10px; font-weight: 700; margin-top: 8px; }
.payment-info .status.paid { background: #d4edda; color: #155724; }
.payment-info .status.pending { background: #fff3cd; color: #856404; }
.qr-mini { width: 90px; background: white; border: 1px dashed #ddd; border-radius: 10px; padding: 8px; text-align: center; }
.qr-mini img { width: 70px; height: 70px; }
.qr-mini span { font-size: 9px; color: #888; display: block; margin-top: 4px; }
.dept-notes { background: #fffbeb; border-left: 3px solid #f59e0b; border-radius: 8px; padding: 10px 12px; margin-top: 15px; font-size: 12px; }
.dept-notes h6 { color: #d97706; font-size: 11px; margin: 0 0 5px; }
.dept-notes p { margin: 0; color: #92400e; line-height: 1.5; }
.slip-footer { background: #f8f9fa; padding: 12px 20px; text-align: center; font-size: 11px; color: #666; border-top: 1px solid #eee; }
.slip-footer strong { color: var(--db-primary); }
@media (max-width: 576px) {
    .info-grid { grid-template-columns: 1fr; }
    .schedule-row { flex-direction: column; gap: 10px; text-align: center; }
    .payment-row { flex-direction: column; }
    .qr-mini { width: 100%; display: flex; align-items: center; gap: 10px; justify-content: center; }
}
@media print {
    .no-print { display: none !important; }
    body { background: white !important; }
}
</style>

<?php if ($appointment): ?>
<section class="confirmation-page-content">
    <div class="container">
        <?php $current_step = 4; include_once '../includes/components/booking-progress.php'; ?>
        
        <!-- Step Instructions -->
        <div class="booking-instructions mb-3 no-print">
            <div class="instruction-icon"><i class="fas fa-<?php echo $is_paid ? 'check-circle' : ($is_failed ? 'times-circle' : 'info-circle'); ?>"></i></div>
            <div class="instruction-text">
                <?php if ($is_paid): ?>
                <strong>Booking Complete!</strong> Save or print this slip. Please arrive 15 minutes before your appointment time and present this confirmation at the reception.
                <?php elseif ($is_failed): ?>
                <strong>Payment Failed!</strong> Your appointment is not confirmed. Please try booking again or contact the hospital for assistance.
                <?php else: ?>
                <strong>Almost Done!</strong> Your appointment is booked but payment is pending. Please pay at the counter when you arrive for your appointment.
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Status Alert -->
        <div class="alert <?php echo $is_paid ? 'alert-success' : ($is_failed ? 'alert-danger' : 'alert-warning'); ?> text-center mb-3 no-print">
            <i class="fas <?php echo $is_paid ? 'fa-check-circle' : ($is_failed ? 'fa-times-circle' : 'fa-clock'); ?> me-2"></i>
            <strong><?php echo $is_paid ? 'Appointment Confirmed!' : ($is_failed ? 'Payment Failed' : 'Appointment Booked - Payment Pending'); ?></strong>
        </div>
        
        <!-- Quick Actions -->
        <div class="d-flex gap-2 justify-content-center mb-3 no-print">
            <button onclick="window.print()" class="btn btn-sm btn-primary"><i class="fas fa-print me-1"></i>Print</button>
            <button onclick="downloadPDF()" class="btn btn-sm btn-danger"><i class="fas fa-file-pdf me-1"></i>PDF</button>
            <button onclick="saveAsJPG()" class="btn btn-sm btn-success"><i class="fas fa-image me-1"></i>Image</button>
        </div>
        
        <?php if (!$is_failed): ?>
        <!-- Appointment Slip -->
        <div class="confirmation-slip booking-card" id="appointmentSlip">
            <!-- Header -->
            <div class="slip-header-bar">
                <div class="d-flex align-items-center gap-2">
                    <?php 
                    // Use white logo for dark header background, fallback to regular logo
                    $slip_logo = !empty($hospital_logo_white) ? $hospital_logo_white : $hospital_logo;
                    if (!empty($slip_logo) && file_exists('../../' . $slip_logo)): 
                    ?>
                    <img src="<?php echo url($slip_logo); ?>" alt="" style="<?php echo empty($hospital_logo_white) ? 'filter: brightness(0) invert(1);' : ''; ?>">
                    <?php endif; ?>
                    <h4><?php echo htmlspecialchars($hospital_name); ?></h4>
                </div>
                <span class="slip-status <?php echo $is_paid ? 'paid' : 'pending'; ?>">
                    <?php echo $is_paid ? '✓ PAID' : '⏱ PENDING'; ?>
                </span>
            </div>
            
            <!-- Reference -->
            <div class="slip-ref">
                <span>Appt: <strong><?php echo htmlspecialchars($appointment['appointment_number'] ?? 'N/A'); ?></strong></span>
                <span><?php echo date('M j, Y h:i A', strtotime($appointment['created_at'] ?? 'now')); ?></span>
            </div>
            
            <!-- Body -->
            <div class="slip-body">
                <!-- Schedule -->
                <div class="schedule-row">
                    <div class="date-time">
                        <div class="date"><i class="fas fa-calendar-alt me-2"></i><?php echo date('l, M j, Y', strtotime($appointment['appointment_date'])); ?></div>
                        <?php 
                        $show_time = !isset($appointment['display_slot_times']) || $appointment['display_slot_times'] != 0;
                        if ($show_time && !empty($appointment['appointment_time']) && $appointment['appointment_time'] !== '00:00:00'): 
                        ?>
                        <div class="time"><i class="far fa-clock me-2"></i><?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></div>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($appointment['slot_number'])): ?>
                    <div class="slot-pill">
                        <small>SLOT</small>
                        <strong>#<?php echo $appointment['slot_number']; ?></strong>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Patient & Doctor -->
                <div class="info-grid">
                    <div class="info-block">
                        <h6><i class="fas fa-user"></i> Patient</h6>
                        <p>
                            <strong><?php echo htmlspecialchars($appointment['patient_first_name'] . ' ' . $appointment['patient_last_name']); ?></strong><br>
                            ID: <?php echo htmlspecialchars($appointment['patient_code'] ?? 'N/A'); ?><br>
                            <?php echo htmlspecialchars($appointment['patient_phone'] ?? ''); ?>
                        </p>
                    </div>
                    <div class="info-block">
                        <h6><i class="fas fa-user-md"></i> Doctor</h6>
                        <p>
                            <strong><?php echo ($appointment['salutation'] ?? 'Dr.') . ' ' . htmlspecialchars($appointment['doctor_name'] ?? $appointment['doctor_first_name'] . ' ' . $appointment['doctor_last_name']); ?></strong><br>
                            <?php echo htmlspecialchars($appointment['department_name']); ?>
                            <?php if (!empty($appointment['specialization_name'])): ?><br><?php echo htmlspecialchars($appointment['specialization_name']); ?><?php endif; ?>
                        </p>
                    </div>
                </div>
                
                <!-- Payment & QR -->
                <div class="payment-row">
                    <div class="payment-info">
                        <?php if ($payment): ?>
                        <div class="amount">NPR <?php echo number_format($payment['amount'], 2); ?></div>
                        <div class="meta">
                            <?php 
                            $trace_id = $payment['fonepay_trace_id'] ?? '';
                            if (!$trace_id && !empty($payment['fonepay_response'])) {
                                $response_data = json_decode($payment['fonepay_response'], true);
                                $trace_id = $response_data['UID'] ?? '';
                            }
                            ?>
                            TXN: <?php echo htmlspecialchars($payment['transaction_id']); ?>
                            <?php if ($trace_id): ?> | Trace: <?php echo htmlspecialchars($trace_id); ?><?php endif; ?>
                        </div>
                        <span class="status <?php echo $is_paid ? 'paid' : 'pending'; ?>"><?php echo $is_paid ? '✓ Paid' : 'Pending'; ?></span>
                        <?php else: ?>
                        <div class="meta">Pay at hospital counter</div>
                        <?php if (!empty($appointment['booking_fee'])): ?>
                        <div class="amount">NPR <?php echo number_format($appointment['booking_fee'], 2); ?></div>
                        <?php endif; ?>
                        <span class="status pending">Pay at Counter</span>
                        <?php endif; ?>
                    </div>
                    <div class="qr-mini">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=<?php echo urlencode($appointment['appointment_number'] ?? $appointment_id); ?>" alt="QR">
                        <span>Scan at reception</span>
                    </div>
                </div>
                
                <!-- Department Notes -->
                <?php if (!empty($appointment['department_appointment_notes'])): ?>
                <div class="dept-notes">
                    <h6><i class="fas fa-exclamation-triangle me-1"></i><?php echo htmlspecialchars($appointment['department_name']); ?> Instructions</h6>
                    <p><?php echo nl2br(htmlspecialchars($appointment['department_appointment_notes'])); ?></p>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Footer -->
            <div class="slip-footer">
                <strong>Thank you for choosing <?php echo htmlspecialchars($hospital_name); ?>!</strong>
                <?php if (!empty($hospital_appointment_phone)): ?> | <i class="fas fa-phone-alt"></i> <?php echo htmlspecialchars($hospital_appointment_phone); ?><?php endif; ?>
                <br><small>Generated: <?php echo date('M j, Y h:i A'); ?></small>
                <br><small style="color: #6c757d;">Powered by <?php echo defined('APP_NAME') ? APP_NAME : 'MyMediQ HMIS'; ?></small>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Bottom Actions -->
        <div class="d-flex gap-3 justify-content-center mt-4 no-print">
            <a href="<?php echo url('find-doctors'); ?>" class="btn-outline-custom">
                <i class="fas fa-calendar-plus"></i> Book Another
            </a>
            <a href="<?php echo url('public/'); ?>" class="btn-outline-custom" style="border-color: #6c757d; color: #6c757d;">
                <i class="fas fa-home"></i> Home
            </a>
        </div>
    </div>
</section>

<?php else: ?>
<!-- No Appointment Found -->
<section class="confirmation-page-content">
    <div class="container">
        <div class="booking-card text-center p-5" style="max-width: 500px; margin: 0 auto;">
            <i class="fas fa-exclamation-circle fa-3x text-warning mb-3"></i>
            <h5>Appointment Not Found</h5>
            <p class="text-muted mb-3">We couldn't find the appointment details.</p>
            <?php if (!empty($hospital_appointment_phone)): ?>
            <p class="small"><i class="fas fa-phone-alt me-1"></i> Contact: <?php echo htmlspecialchars($hospital_appointment_phone); ?></p>
            <?php endif; ?>
            <a href="<?php echo url('find-doctors'); ?>" class="btn-primary-custom mt-3">
                <i class="fas fa-search me-1"></i> Find a Doctor
            </a>
        </div>
    </div>
</section>
<?php endif; ?>

<script>
// Check if libraries are loaded
function checkLibraries() {
    if (typeof html2canvas === 'undefined') {
        alert('Download libraries are still loading. Please wait a moment and try again.');
        return false;
    }
    if (typeof jspdf === 'undefined' && typeof jsPDF === 'undefined' && typeof window.jsPDF === 'undefined') {
        alert('PDF library is not loaded. Please refresh the page and try again.');
        return false;
    }
    return true;
}

// Download appointment slip as PDF
function downloadPDF() {
    if (!checkLibraries()) return;
    
    const element = document.getElementById('appointmentSlip');
    if (!element) {
        alert('Appointment slip not found. Please refresh the page.');
        return;
    }
    
    const btn = document.querySelector('[onclick="downloadPDF()"]');
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Generating...';
    btn.disabled = true;
    
    const originalStyle = element.style.cssText;
    element.style.width = '794px';
    element.style.minWidth = '794px';
    element.style.maxWidth = '794px';
    
    html2canvas(element, {
        scale: 2.5,
        useCORS: true,
        allowTaint: false,
        backgroundColor: '#ffffff',
        logging: false,
        width: 794,
        height: element.scrollHeight
    }).then(function(canvas) {
        try {
            const imgData = canvas.toDataURL('image/png');
            const pdf = new jspdf.jsPDF('p', 'mm', 'a4');
            
            const pdfWidth = 210;
            const pdfHeight = 297;
            const margin = 10;
            const maxWidth = pdfWidth - (2 * margin);
            const maxHeight = pdfHeight - (2 * margin);
            
            const canvasAspectRatio = canvas.width / canvas.height;
            const maxAspectRatio = maxWidth / maxHeight;
            
            let imgWidth, imgHeight;
            if (canvasAspectRatio > maxAspectRatio) {
                imgWidth = maxWidth;
                imgHeight = maxWidth / canvasAspectRatio;
            } else {
                imgHeight = maxHeight;
                imgWidth = maxHeight * canvasAspectRatio;
            }
            
            const x = (pdfWidth - imgWidth) / 2;
            const y = margin;
            
            pdf.addImage(imgData, 'PNG', x, y, imgWidth, imgHeight);
            pdf.save('appointment-slip-<?php echo htmlspecialchars($appointment['appointment_number'] ?? 'unknown'); ?>.pdf');
            
        } catch (error) {
            console.error('Error creating PDF:', error);
            alert('Error creating PDF. Please try the print option.');
        }
        
        element.style.cssText = originalStyle;
        btn.innerHTML = originalText;
        btn.disabled = false;
    }).catch(function(error) {
        console.error('html2canvas error:', error);
        alert('Error generating PDF. Please try again.');
        element.style.cssText = originalStyle;
        btn.innerHTML = originalText;
        btn.disabled = false;
    });
}

// Save appointment slip as JPG
function saveAsJPG() {
    if (!checkLibraries()) return;
    
    const element = document.getElementById('appointmentSlip');
    if (!element) {
        alert('Appointment slip not found. Please refresh the page.');
        return;
    }
    
    const btn = document.querySelector('[onclick="saveAsJPG()"]');
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Generating...';
    btn.disabled = true;
    
    const originalStyle = element.style.cssText;
    element.style.width = '794px';
    element.style.minWidth = '794px';
    element.style.maxWidth = '794px';
    
    html2canvas(element, {
        scale: 3,
        useCORS: true,
        allowTaint: false,
        backgroundColor: '#ffffff',
        logging: false,
        width: 794,
        height: element.scrollHeight
    }).then(function(canvas) {
        try {
            canvas.toBlob(function(blob) {
                if (blob) {
                    const url = URL.createObjectURL(blob);
                    const link = document.createElement('a');
                    link.href = url;
                    link.download = 'appointment-slip-<?php echo htmlspecialchars($appointment['appointment_number'] ?? 'unknown'); ?>.jpg';
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    URL.revokeObjectURL(url);
                }
                element.style.cssText = originalStyle;
                btn.innerHTML = originalText;
                btn.disabled = false;
            }, 'image/jpeg', 0.95);
        } catch (error) {
            console.error('Error saving image:', error);
            alert('Error saving image. Please try the print option.');
            element.style.cssText = originalStyle;
            btn.innerHTML = originalText;
            btn.disabled = false;
        }
    }).catch(function(error) {
        console.error('html2canvas error:', error);
        alert('Error generating image. Please try again.');
        element.style.cssText = originalStyle;
        btn.innerHTML = originalText;
        btn.disabled = false;
    });
}
</script>

<?php include_once '../includes/footer.php'; ?>
