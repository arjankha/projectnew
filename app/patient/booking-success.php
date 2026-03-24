<?php
/**
 * Patient App - Booking Success
 * Confirmation page after successful booking
 */
require_once __DIR__ . "/../includes/session-init.php";
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/settings_helper.php';
require_once __DIR__ . '/../../includes/email_helper.php';
require_once __DIR__ . '/../../includes/sms_helper.php';

if (!isset($_SESSION['patient_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$appointment_id = isset($_GET['appointment_id']) ? (int)$_GET['appointment_id'] : 0;
$payment_type = isset($_GET['payment']) ? $_GET['payment'] : 'online';

if (!$appointment_id) {
    header('Location: appointments.php');
    exit;
}

$pdo = getDatabaseConnection();
$primaryColor = getSetting('primary_color', '#0f477c');
$hospital_phone = getSetting('phone', '');
$hospital_email = getSetting('email', '');
$hospital_name = getSetting('hospital_name', 'Hospital');

$appointment = null;
$email_sent = false;

try {
    $stmt = $pdo->prepare("
        SELECT a.*, 
               e.first_name as doctor_first_name, e.last_name as doctor_last_name,
               e.full_name as doctor_name, e.profile_picture as doctor_photo,
               e.salutation,
               d.name as department_name,
               d.email as department_email,
               d.appointment_notes as department_notes,
               p.first_name as patient_first_name, p.last_name as patient_last_name,
               p.phone as patient_phone, p.patient_id as patient_code,
               p.email as patient_email,
               aps.slot_number,
               ds.start_time as schedule_start_time,
               ds.slot_duration,
               ds.display_slot_times
        FROM appointments a
        LEFT JOIN employees e ON a.doctor_id = e.id
        LEFT JOIN departments d ON a.department_id = d.id
        LEFT JOIN patients p ON a.patient_id = p.id
        LEFT JOIN appointment_slots aps ON a.slot_id = aps.id
        LEFT JOIN doctor_schedules ds ON aps.schedule_id = ds.id
        WHERE a.id = ? AND a.patient_id = ?
    ");
    $stmt->execute([$appointment_id, $_SESSION['patient_id']]);
    $appointment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$appointment) {
        header('Location: appointments.php');
        exit;
    }
    
    // Send confirmation emails for paid appointments (only once)
    if ($appointment['payment_status'] === 'paid' && empty($appointment['confirmation_email_sent'])) {
        try {
            $emailResult = sendPaymentConfirmationEmails($appointment_id);
            if ($emailResult['patient']['success'] || $emailResult['department']['success']) {
                // Mark email as sent to prevent duplicate sends
                $updateStmt = $pdo->prepare("UPDATE appointments SET confirmation_email_sent = 1 WHERE id = ?");
                $updateStmt->execute([$appointment_id]);
                $email_sent = true;
            }
        } catch (Exception $e) {
            error_log("Email send error for appointment $appointment_id: " . $e->getMessage());
        }
    }
    
    // Send SMS confirmation for PAID appointments only (once)
    if ($appointment['payment_status'] === 'paid' && empty($appointment['sms_sent']) && !empty($appointment['patient_phone'])) {
        try {
            $patient_name = trim(($appointment['patient_first_name'] ?? '') . ' ' . ($appointment['patient_last_name'] ?? ''));
            $doctor_display = ($appointment['salutation'] ?? 'Dr.') . ' ' . 
                             ($appointment['doctor_name'] ?: trim(($appointment['doctor_first_name'] ?? '') . ' ' . ($appointment['doctor_last_name'] ?? '')));
            $formatted_date = date('M j, Y', strtotime($appointment['appointment_date']));
            
            // Calculate time/slot display based on display_slot_times
            $time_display = 'Slot ' . ($appointment['slot_number'] ?? '1');
            if ($appointment['display_slot_times'] && !empty($appointment['schedule_start_time'])) {
                $start_parts = explode(':', $appointment['schedule_start_time']);
                $slot_duration = $appointment['slot_duration'] ?? 30;
                $total_minutes = ($start_parts[0] * 60) + ($start_parts[1] ?? 0) + (($appointment['slot_number'] - 1) * $slot_duration);
                $hours = floor($total_minutes / 60);
                $minutes = $total_minutes % 60;
                $period = $hours >= 12 ? 'PM' : 'AM';
                $display_hour = $hours % 12 ?: 12;
                $time_display = sprintf('%d:%02d %s', $display_hour, $minutes, $period);
            }
            
            $template_data = [
                'patient_name' => $patient_name,
                'token_no' => $appointment['slot_number'] ?? '1',
                'appointment_number' => $appointment['appointment_number'],
                'doctor_name' => $doctor_display,
                'department' => $appointment['department_name'] ?? 'OPD',
                'date' => $formatted_date,
                'time' => $time_display,
                'amount' => 'Rs. ' . number_format($appointment['booking_fee'] ?? 0, 2)
            ];
            
            // Choose template based on display_slot_times setting
            $sms_template = $appointment['display_slot_times'] ? 'appointment_confirmation_time' : 'appointment_confirmed_slot';
            
            // Force direct send - don't queue for payment confirmations
            $sms_result = sendSMSFromTemplate($appointment['patient_phone'], $sms_template, $template_data, 'appointment', ['force_direct' => true]);
            
            // Log result
            error_log("SMS attempt for appointment {$appointment_id} using template {$sms_template}: " . json_encode($sms_result));
            
            // Fallback to direct message if template not found
            if (!$sms_result['success'] && strpos($sms_result['message'] ?? '', 'Template not found') !== false) {
                $message = "Dear {$patient_name}, Your appointment (#{$appointment['appointment_number']}) with {$doctor_display} is CONFIRMED for {$formatted_date} at {$time_display}. Thank you!";
                $sms_result = sendSMS($appointment['patient_phone'], $message, 'appointment');
                error_log("SMS fallback for appointment {$appointment_id}: " . json_encode($sms_result));
            }
            
            // Mark SMS as sent only if actually sent (not just queued)
            if (($sms_result['success'] ?? false) && empty($sms_result['queued'])) {
                $updateStmt = $pdo->prepare("UPDATE appointments SET sms_sent = 1 WHERE id = ?");
                $updateStmt->execute([$appointment_id]);
            }
        } catch (Exception $sms_error) {
            error_log("SMS send error for appointment $appointment_id: " . $sms_error->getMessage());
        }
    }
    
} catch (Exception $e) {
    error_log("Booking success error: " . $e->getMessage());
}

$salutation = $appointment['salutation'] ?? 'Dr.';
$doctor_name = $appointment['doctor_name'] ?: ($appointment['doctor_first_name'] . ' ' . $appointment['doctor_last_name']);
$doctor_photo = !empty($appointment['doctor_photo']) ? '../../' . $appointment['doctor_photo'] : '';
$patient_name = $appointment['patient_first_name'] . ' ' . ($appointment['patient_last_name'] ?? '');
$is_paid = $appointment['payment_status'] === 'paid';
$show_slot_times = !empty($appointment['display_slot_times']);

// Calculate slot time (only if display_slot_times is enabled)
$slot_time_display = '';
if (!empty($appointment['slot_number']) && $show_slot_times && !empty($appointment['schedule_start_time'])) {
    $start_parts = explode(':', $appointment['schedule_start_time']);
    $slot_duration = $appointment['slot_duration'] ?? 30;
    $total_minutes = ($start_parts[0] * 60) + $start_parts[1] + (($appointment['slot_number'] - 1) * $slot_duration);
    $hours = floor($total_minutes / 60);
    $minutes = $total_minutes % 60;
    $period = $hours >= 12 ? 'PM' : 'AM';
    $display_hour = $hours % 12 ?: 12;
    $slot_time_display = sprintf('%d:%02d %s', $display_hour, $minutes, $period);
}

$pageTitle = "Booking Confirmed";
$activePage = "";
?>
<?php include __DIR__ . '/../includes/app-header.php'; ?>
<body>
    <header class="page-header">
        <div class="header-top">
            <a href="dashboard.php" class="header-back"><i class="bi bi-house"></i></a>
            <h1 class="header-title">Booking Confirmed</h1>
            <div class="header-action" style="visibility: hidden;"><i class="bi bi-plus"></i></div>
        </div>
    </header>
    
    <div class="content-container">
        <!-- Success Animation -->
        <div class="success-hero compact">
            <div class="success-icon">
                <i class="bi bi-check-circle-fill"></i>
            </div>
            <h2><?= $is_paid ? 'Confirmed!' : 'Reserved!' ?></h2>
            <p><?= $is_paid ? 'Payment received' : 'Pay at counter' ?></p>
        </div>
        
        <!-- Appointment Card - Compact -->
        <div class="booking-card">
            <div class="booking-number">
                <span class="label">Appointment #</span>
                <span class="value"><?= htmlspecialchars($appointment['appointment_number'] ?? 'APT-' . $appointment_id) ?></span>
                <button class="copy-icon" onclick="copyToClipboard('<?= htmlspecialchars($appointment['appointment_number']) ?>')">
                    <i class="bi bi-copy"></i>
                </button>
            </div>
            
            <div class="booking-details">
                <!-- Patient Info -->
                <div class="patient-row">
                    <div class="patient-info">
                        <i class="bi bi-person-badge"></i>
                        <div>
                            <strong><?= htmlspecialchars($patient_name) ?></strong>
                            <span><?= htmlspecialchars($appointment['patient_code'] ?? '-') ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-left">
                        <i class="bi bi-calendar3"></i>
                        <span><?= date('D, M d', strtotime($appointment['appointment_date'])) ?></span>
                    </div>
                    <div class="detail-right">
                        <?php if ($show_slot_times && $slot_time_display): ?>
                            <i class="bi bi-clock"></i>
                            <span><?= $slot_time_display ?></span>
                        <?php else: ?>
                            <i class="bi bi-ticket"></i>
                            <span>Slot #<?= $appointment['slot_number'] ?? '-' ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="doctor-row">
                    <div class="doctor-thumb">
                        <?php if ($doctor_photo): ?>
                            <img src="<?= htmlspecialchars($doctor_photo) ?>" alt="">
                        <?php else: ?>
                            <i class="bi bi-person-fill"></i>
                        <?php endif; ?>
                    </div>
                    <div class="doctor-details">
                        <strong><?= htmlspecialchars($salutation . ' ' . $doctor_name) ?></strong>
                        <span><?= htmlspecialchars($appointment['department_name'] ?? 'General') ?></span>
                    </div>
                </div>
                
                <div class="payment-row">
                    <span class="fee">Rs. <?= number_format($appointment['booking_fee'] ?? 0, 2) ?></span>
                    <span class="status <?= $is_paid ? 'paid' : 'pending' ?>">
                        <i class="bi bi-<?= $is_paid ? 'check-circle-fill' : 'clock' ?>"></i>
                        <?= $is_paid ? 'PAID' : 'PENDING' ?>
                    </span>
                </div>
            </div>
        </div>
        
        <!-- Department Notes -->
        <?php if (!empty($appointment['department_notes'])): ?>
        <div class="notice-card info">
            <i class="bi bi-info-circle-fill"></i>
            <div>
                <strong>Instructions</strong>
                <p><?= nl2br(htmlspecialchars($appointment['department_notes'])) ?></p>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Payment Notice -->
        <?php if (!$is_paid): ?>
        <div class="notice-card warning">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>
                <strong>Payment Required</strong>
                <p>Pay <strong>Rs. <?= number_format($appointment['booking_fee'] ?? 0, 2) ?></strong> at counter. Bring ID proof.</p>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Quick Actions - Inline -->
        <div class="quick-actions-inline">
            <button class="action-btn primary" onclick="addToCalendar()">
                <i class="bi bi-calendar-plus"></i>
                Add to Calendar
            </button>
            <button class="action-btn" onclick="window.location.href='appointments.php'">
                <i class="bi bi-list-ul"></i>
                My Appointments
            </button>
        </div>
        
        <!-- Contact -->
        <?php if ($hospital_phone || $hospital_email): ?>
        <div class="contact-bar">
            <?php if ($hospital_phone): ?>
            <a href="tel:<?= htmlspecialchars($hospital_phone) ?>" class="contact-link">
                <i class="bi bi-telephone-fill"></i>
                Call
            </a>
            <?php endif; ?>
            <?php if ($hospital_email): ?>
            <a href="mailto:<?= htmlspecialchars($hospital_email) ?>" class="contact-link">
                <i class="bi bi-envelope-fill"></i>
                Email
            </a>
            <?php endif; ?>
            <a href="dashboard.php" class="contact-link">
                <i class="bi bi-house-fill"></i>
                Home
            </a>
        </div>
        <?php endif; ?>
    </div>
    
    <?php include __DIR__ . '/../includes/bottom-nav.php'; ?>
    
    <script>
    // Copy appointment number to clipboard
    function copyToClipboard(text) {
        if (navigator.clipboard) {
            navigator.clipboard.writeText(text).then(() => {
                showToast('Appointment number copied!', 'success');
            }).catch(() => {
                fallbackCopyToClipboard(text);
            });
        } else {
            fallbackCopyToClipboard(text);
        }
    }
    
    function fallbackCopyToClipboard(text) {
        const textArea = document.createElement('textarea');
        textArea.value = text;
        textArea.style.position = 'fixed';
        textArea.style.left = '-999999px';
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        try {
            document.execCommand('copy');
            showToast('Appointment number copied!', 'success');
        } catch (err) {
            showToast('Failed to copy', 'error');
        }
        document.body.removeChild(textArea);
    }
    
    // Add to calendar - native experience on mobile
    function addToCalendar() {
        const title = 'Doctor Appointment - <?= htmlspecialchars($salutation . ' ' . $doctor_name, ENT_QUOTES) ?>';
        const description = 'Appointment #<?= htmlspecialchars($appointment['appointment_number'], ENT_QUOTES) ?> | Slot #<?= $appointment['slot_number'] ?? '-' ?> | <?= htmlspecialchars($appointment['department_name'] ?? 'General', ENT_QUOTES) ?>';
        const location = '<?= htmlspecialchars($hospital_name, ENT_QUOTES) ?>';
        
        <?php
        $appointment_date = $appointment['appointment_date'];
        $date_only = date('Ymd', strtotime($appointment_date));
        $next_day = date('Ymd', strtotime($appointment_date . ' +1 day'));
        
        if ($show_slot_times) {
            $start_hour = 9;
            $start_minute = 0;
            $slot_duration = $appointment['slot_duration'] ?? 30;
            
            if (!empty($appointment['slot_number']) && !empty($appointment['schedule_start_time'])) {
                $start_parts = explode(':', $appointment['schedule_start_time']);
                $total_minutes = ($start_parts[0] * 60) + $start_parts[1] + (($appointment['slot_number'] - 1) * $slot_duration);
                $start_hour = floor($total_minutes / 60);
                $start_minute = $total_minutes % 60;
            }
            
            $end_hour = floor(($start_hour * 60 + $start_minute + $slot_duration) / 60);
            $end_minute = ($start_hour * 60 + $start_minute + $slot_duration) % 60;
            
            // For Google Calendar URL (timed event)
            $gcal_dates = $date_only . 'T' . sprintf('%02d%02d00', $start_hour, $start_minute) . '/' . 
                          $date_only . 'T' . sprintf('%02d%02d00', $end_hour, $end_minute);
            
            // For ICS file
            $ics_dtstart = "DTSTART:{$date_only}T" . sprintf('%02d%02d00', $start_hour, $start_minute);
            $ics_dtend = "DTEND:{$date_only}T" . sprintf('%02d%02d00', $end_hour, $end_minute);
        } else {
            // All-day event
            $gcal_dates = $date_only . '/' . $next_day;
            $ics_dtstart = "DTSTART;VALUE=DATE:{$date_only}";
            $ics_dtend = "DTEND;VALUE=DATE:{$next_day}";
        }
        ?>
        
        const isAndroid = /android/i.test(navigator.userAgent);
        const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent);
        
        if (isAndroid) {
            // Android: Open Google Calendar directly
            const gcalUrl = 'https://calendar.google.com/calendar/render?action=TEMPLATE' +
                '&text=' + encodeURIComponent(title) +
                '&dates=<?= $gcal_dates ?>' +
                '&details=' + encodeURIComponent(description) +
                '&location=' + encodeURIComponent(location);
            window.open(gcalUrl, '_blank');
            showToast('Opening Google Calendar...', 'success');
        } else {
            // iOS & Desktop: Use ICS file (iOS Safari prompts to add directly)
            const icsContent = 
                'BEGIN:VCALENDAR\r\n' +
                'VERSION:2.0\r\n' +
                'PRODID:-//MyMediq//Appointment//EN\r\n' +
                'BEGIN:VEVENT\r\n' +
                '<?= $ics_dtstart ?>\r\n' +
                '<?= $ics_dtend ?>\r\n' +
                'SUMMARY:' + title + '\r\n' +
                'DESCRIPTION:' + description + '\r\n' +
                'LOCATION:' + location + '\r\n' +
                'END:VEVENT\r\n' +
                'END:VCALENDAR';
            
            const blob = new Blob([icsContent], { type: 'text/calendar;charset=utf-8' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'appointment-<?= $appointment['appointment_number'] ?>.ics';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);
            showToast(isIOS ? 'Opening Calendar...' : 'Calendar event downloaded', 'success');
        }
    }
    
    function showToast(message, type = 'info') {
        const toast = document.createElement('div');
        toast.textContent = message;
        toast.style.cssText = `
            position: fixed;
            bottom: calc(80px + env(safe-area-inset-bottom));
            left: 50%;
            transform: translateX(-50%);
            background: ${type === 'success' ? '#10B981' : type === 'error' ? '#EF4444' : '#3B82F6'};
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            z-index: 9999;
            white-space: nowrap;
            max-width: 90%;
            text-align: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            opacity: 0;
            transition: opacity 0.2s ease;
        `;
        document.body.appendChild(toast);
        
        // Fade in
        requestAnimationFrame(() => {
            toast.style.opacity = '1';
        });
        
        // Fade out after 2s
        setTimeout(() => {
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 200);
        }, 2000);
    }
    </script>
</body>
</html>
