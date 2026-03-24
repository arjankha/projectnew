<?php
/**
 * Patient App - Booking Payment
 * Handle payment after appointment creation
 */
require_once __DIR__ . "/../includes/session-init.php";
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/settings_helper.php';
require_once __DIR__ . '/../../includes/helpers/booking_fee_helper.php';
require_once __DIR__ . '/../../includes/core/security.php';
require_once __DIR__ . '/../../includes/sms_helper.php';

if (!isset($_SESSION['patient_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$appointment_id = isset($_GET['appointment_id']) ? (int)$_GET['appointment_id'] : 0;
if (!$appointment_id) {
    header('Location: appointments.php');
    exit;
}

$pdo = getDatabaseConnection();
$primaryColor = getSetting('primary_color', '#0f477c');
$csrf_token = generateCSRFToken();

$appointment = null;
$payment_methods = [];
$booking_fee = 0;
$error_message = '';

try {
    // Get appointment details
    $stmt = $pdo->prepare("
        SELECT a.*, 
               TIMESTAMPDIFF(SECOND, a.created_at, NOW()) as seconds_since_booking,
               e.first_name as doctor_first_name, e.last_name as doctor_last_name,
               e.full_name as doctor_name, e.profile_picture as doctor_photo,
               e.salutation, e.id as doctor_id,
               d.name as department_name,
               p.first_name as patient_first_name, p.last_name as patient_last_name,
               p.phone as patient_phone,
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
    
    // Already paid?
    if ($appointment['payment_status'] === 'paid') {
        header('Location: booking-success.php?appointment_id=' . $appointment_id);
        exit;
    }
    
    // Get booking fee
    if (!empty($appointment['booking_fee']) && floatval($appointment['booking_fee']) > 0) {
        $booking_fee = floatval($appointment['booking_fee']);
    } else {
        $booking_fee = getBookingFee($pdo, $appointment['doctor_id'], 500.00);
    }
    
    // Get payment methods
    $pm_stmt = $pdo->prepare("
        SELECT id, name, description, logo, requires_reference, is_default 
        FROM payment_methods 
        WHERE is_active = 1 
        ORDER BY is_default DESC, name ASC
    ");
    $pm_stmt->execute();
    $payment_methods = $pm_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Reservation timer (15 minutes)
    $reservation_time = 900;
    $seconds_elapsed = (int)($appointment['seconds_since_booking'] ?? 0);
    $seconds_remaining = max(0, $reservation_time - $seconds_elapsed);
    
    // If reservation expired and unpaid, cancel and redirect
    if ($seconds_remaining <= 0 && $appointment['payment_status'] !== 'paid') {
        // Cancel the expired appointment and release slot
        try {
            $pdo->beginTransaction();
            
            // Cancel appointment
            $cancel_stmt = $pdo->prepare("
                UPDATE appointments 
                SET status = 'cancelled',
                    cancellation_reason = 'Payment timeout - reservation expired',
                    cancelled_at = NOW(),
                    updated_at = NOW()
                WHERE id = ? AND payment_status != 'paid'
            ");
            $cancel_stmt->execute([$appointment_id]);
            
            // Release slot
            if (!empty($appointment['slot_id'])) {
                $release_stmt = $pdo->prepare("
                    UPDATE appointment_slots 
                    SET status = 'available',
                        appointment_id = NULL,
                        patient_id = NULL,
                        notes = NULL,
                        updated_at = NOW()
                    WHERE id = ?
                ");
                $release_stmt->execute([$appointment['slot_id']]);
            }
            
            // Cancel unpaid bills
            $bill_stmt = $pdo->prepare("
                UPDATE bills SET status = 'cancelled', updated_at = NOW()
                WHERE appointment_id = ? AND payment_status != 'paid'
            ");
            $bill_stmt->execute([$appointment_id]);
            
            $pdo->commit();
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log("Error cancelling expired appointment: " . $e->getMessage());
        }
        
        // Redirect to doctors page with message
        $_SESSION['booking_message'] = 'Your booking reservation has expired. Please try again.';
        header('Location: doctors.php');
        exit;
    }
    
} catch (Exception $e) {
    error_log("Payment page error: " . $e->getMessage());
    $error_message = "Unable to load payment information.";
}

// Handle POST submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error_message) {
    $payment_method_id = isset($_POST['payment_method_id']) ? (int)$_POST['payment_method_id'] : 0;
    
    if (!$payment_method_id) {
        $error_message = "Please select a payment method.";
    } else {
        try {
            $selected_method = null;
            foreach ($payment_methods as $pm) {
                if ($pm['id'] == $payment_method_id) {
                    $selected_method = $pm;
                    break;
                }
            }
            
            if ($selected_method) {
                $method_name = strtolower($selected_method['name']);
                
                if (strpos($method_name, 'fonepay') !== false || strpos($method_name, 'qr') !== false || strpos($method_name, 'online') !== false) {
                    // FonePay / Online payment
                    require_once __DIR__ . '/../../includes/fonepay/FonePayAPI.php';
                    $fonepay = getFonePayAPI();
                    
                    if ($fonepay->isConfigured()) {
                        // Use APPMOB_ prefix so callback knows to redirect to app
                        $transaction_id = 'APPMOB_' . $appointment_id . '_' . time();
                        
                        $trans_stmt = $pdo->prepare("
                            INSERT INTO fonepay_transactions (
                                transaction_id, appointment_id, patient_id, amount, 
                                status, created_at
                            ) VALUES (?, ?, ?, ?, 'pending', NOW())
                        ");
                        $trans_stmt->execute([
                            $transaction_id,
                            $appointment_id,
                            $appointment['patient_id'],
                            $booking_fee
                        ]);
                        
                        // Redirect to app's FonePay page
                        header('Location: fonepay-qr.php?appointment_id=' . $appointment_id . '&transaction_id=' . $transaction_id);
                        exit;
                    } else {
                        $error_message = "Online payment is not available. Please try another method.";
                    }
                } else {
                    // Cash / Pay at counter
                    $update_stmt = $pdo->prepare("
                        UPDATE appointments 
                        SET payment_status = 'pending', 
                            payment_method = ?,
                            payment_method_id = ?,
                            updated_at = NOW()
                        WHERE id = ?
                    ");
                    $update_stmt->execute([$method_name, $payment_method_id, $appointment_id]);
                    
                    header('Location: booking-success.php?appointment_id=' . $appointment_id . '&payment=cash');
                    exit;
                }
            }
        } catch (Exception $e) {
            error_log("Payment processing error: " . $e->getMessage());
            $error_message = "Payment processing failed. Please try again.";
        }
    }
}

$salutation = $appointment['salutation'] ?? 'Dr.';
$doctor_name = $appointment['doctor_name'] ?: ($appointment['doctor_first_name'] . ' ' . $appointment['doctor_last_name']);
$doctor_photo = !empty($appointment['doctor_photo']) ? '../../' . $appointment['doctor_photo'] : '';
$patient_name = $appointment['patient_first_name'] . ' ' . ($appointment['patient_last_name'] ?? '');

// Calculate slot time if display_slot_times enabled
$slot_time_display = '';
if (!empty($appointment['slot_number']) && $appointment['display_slot_times'] && !empty($appointment['schedule_start_time'])) {
    $start_parts = explode(':', $appointment['schedule_start_time']);
    $slot_duration = $appointment['slot_duration'] ?? 30;
    $total_minutes = ($start_parts[0] * 60) + $start_parts[1] + (($appointment['slot_number'] - 1) * $slot_duration);
    $hours = floor($total_minutes / 60);
    $minutes = $total_minutes % 60;
    $period = $hours >= 12 ? 'PM' : 'AM';
    $display_hour = $hours % 12 ?: 12;
    $slot_time_display = sprintf('%d:%02d %s', $display_hour, $minutes, $period);
}

$pageTitle = "Complete Payment";
$activePage = "";
?>
<?php include __DIR__ . '/../includes/app-header.php'; ?>
<body>
    <header class="page-header">
        <div class="header-top">
            <a href="book-slot.php?doctor_id=<?= $appointment['doctor_id'] ?>" class="header-back"><i class="bi bi-arrow-left"></i></a>
            <h1 class="header-title">Payment</h1>
            <div class="header-action" style="visibility: hidden;"><i class="bi bi-plus"></i></div>
        </div>
    </header>
    
    <div class="content-container">
        <?php if ($error_message): ?>
        <div class="alert-card error">
            <i class="bi bi-exclamation-circle"></i>
            <span><?= htmlspecialchars($error_message) ?></span>
        </div>
        <?php endif; ?>
        
        <!-- Timer -->
        <?php if ($seconds_remaining > 0): ?>
        <div class="timer-card">
            <div class="timer-icon"><i class="bi bi-clock"></i></div>
            <div class="timer-text">
                <span>Complete payment within</span>
                <strong id="countdown"><?= sprintf('%d:%02d', floor($seconds_remaining / 60), $seconds_remaining % 60) ?></strong>
            </div>
            <div class="timer-bar">
                <div class="timer-progress" id="timerProgress" style="width: <?= ($seconds_remaining / $reservation_time) * 100 ?>%"></div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Appointment Summary -->
        <div class="section-card">
            <div class="section-title">
                <i class="bi bi-calendar-check"></i>
                Appointment Summary
            </div>
            
            <div class="doctor-preview">
                <div class="doctor-avatar">
                    <?php if ($doctor_photo): ?>
                        <img src="<?= htmlspecialchars($doctor_photo) ?>" alt="">
                    <?php else: ?>
                        <div class="avatar-placeholder"><i class="bi bi-person-fill"></i></div>
                    <?php endif; ?>
                </div>
                <div class="doctor-info">
                    <h4><?= htmlspecialchars($salutation . ' ' . $doctor_name) ?></h4>
                    <p><?= htmlspecialchars($appointment['department_name'] ?? '') ?></p>
                </div>
            </div>
            
            <div class="summary-rows">
                <div class="summary-row">
                    <span><i class="bi bi-calendar3"></i> Date</span>
                    <strong><?= date('D, M d, Y', strtotime($appointment['appointment_date'])) ?></strong>
                </div>
                <?php if (!empty($appointment['slot_number'])): ?>
                <div class="summary-row">
                    <span><i class="bi bi-ticket-perforated"></i> Slot</span>
                    <strong>#<?= $appointment['slot_number'] ?><?= $slot_time_display ? ' (' . $slot_time_display . ')' : '' ?></strong>
                </div>
                <?php endif; ?>
                <div class="summary-row">
                    <span><i class="bi bi-person"></i> Patient</span>
                    <strong><?= htmlspecialchars($patient_name) ?></strong>
                </div>
                <div class="summary-row total">
                    <span><i class="bi bi-cash"></i> Booking Fee</span>
                    <strong>Rs. <?= number_format($booking_fee, 2) ?></strong>
                </div>
            </div>
        </div>
        
        <!-- Payment Methods -->
        <div class="section-card">
            <div class="section-title">
                <i class="bi bi-credit-card"></i>
                Select Payment Method
            </div>
            
            <form method="POST" id="paymentForm">
                <input type="hidden" name="payment_method_id" id="selectedMethodId" value="">
                
                <?php if (empty($payment_methods)): ?>
                <div class="empty-msg">
                    <i class="bi bi-exclamation-circle"></i>
                    <p>No payment methods available</p>
                </div>
                <?php else: ?>
                <div class="payment-methods">
                    <?php foreach ($payment_methods as $pm): 
                        $is_fonepay = (stripos($pm['name'], 'fonepay') !== false);
                        $is_cash = (stripos($pm['name'], 'cash') !== false || stripos($pm['name'], 'counter') !== false);
                        $has_logo = !empty($pm['logo']);
                        $logo_path = $has_logo ? '../../uploads/payment-methods/' . $pm['logo'] : '';
                        $logo_exists = $has_logo && file_exists(__DIR__ . '/../../uploads/payment-methods/' . $pm['logo']);
                    ?>
                    <div class="payment-method" data-id="<?= $pm['id'] ?>">
                        <div class="method-icon <?= $logo_exists ? 'has-logo' : '' ?>">
                            <?php if ($logo_exists): ?>
                                <img src="<?= htmlspecialchars($logo_path) ?>" alt="<?= htmlspecialchars($pm['name']) ?>">
                            <?php elseif ($is_fonepay): ?>
                                <i class="bi bi-qr-code" style="color: #FF6B00;"></i>
                            <?php elseif ($is_cash): ?>
                                <i class="bi bi-cash-stack" style="color: #28a745;"></i>
                            <?php else: ?>
                                <i class="bi bi-credit-card" style="color: var(--primary);"></i>
                            <?php endif; ?>
                        </div>
                        <div class="method-info">
                            <h4><?= htmlspecialchars($pm['name']) ?></h4>
                            <?php if (!empty($pm['description'])): ?>
                            <p><?= htmlspecialchars($pm['description']) ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="method-check">
                            <i class="bi bi-check-circle-fill"></i>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </form>
        </div>
        
        <!-- Pay Button -->
        <div class="sticky-book">
            <button type="button" class="book-btn" id="payBtn" disabled onclick="submitPayment()">
                <i class="bi bi-lock"></i>
                Pay Rs. <?= number_format($booking_fee, 2) ?>
            </button>
        </div>
    </div>
    
    <script>
    let selectedMethodId = null;
    const secondsRemaining = <?= $seconds_remaining ?>;
    const reservationTime = <?= $reservation_time ?>;
    
    // Payment method selection
    document.querySelectorAll('.payment-method').forEach(method => {
        method.addEventListener('click', function() {
            document.querySelectorAll('.payment-method').forEach(m => m.classList.remove('selected'));
            this.classList.add('selected');
            selectedMethodId = this.dataset.id;
            document.getElementById('selectedMethodId').value = selectedMethodId;
            document.getElementById('payBtn').disabled = false;
        });
    });
    
    function submitPayment() {
        if (!selectedMethodId) return;
        document.getElementById('paymentForm').submit();
    }
    
    // Countdown timer
    if (secondsRemaining > 0) {
        let remaining = secondsRemaining;
        const countdown = document.getElementById('countdown');
        const progress = document.getElementById('timerProgress');
        
        const timer = setInterval(() => {
            remaining--;
            if (remaining <= 0) {
                clearInterval(timer);
                location.reload();
                return;
            }
            
            const mins = Math.floor(remaining / 60);
            const secs = remaining % 60;
            countdown.textContent = `${mins}:${secs.toString().padStart(2, '0')}`;
            progress.style.width = `${(remaining / reservationTime) * 100}%`;
        }, 1000);
    }
    </script>
    
    <?php include __DIR__ . '/../includes/bottom-nav.php'; ?>
</body>
</html>
