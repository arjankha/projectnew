<?php
/**
 * Booking Payment Page
 * Handle payment for appointment booking using active payment methods
 * Follows system design patterns and theme colors
 */

// Include initial setup first
include_once '../includes/initial.php';

// Include security functions for CSRF protection
require_once dirname(__DIR__, 2) . '/includes/core/security.php';

// Generate CSRF token for this session
$csrf_token = generateCSRFToken();

// Page specific variables
$current_page = 'book-appointment';
$page_title = 'Complete Payment - ' . getSystemSetting('hospital_name', 'hospital', 'MediQ BNH Hospital');
$page_description = 'Complete your appointment payment.';

// Get appointment info from URL
$appointment_id = isset($_GET['appointment_id']) ? (int)$_GET['appointment_id'] : null;

$appointment = null;
$doctor = null;
$patient = null;
$booking_fee = 0; // Will be set dynamically
$payment_methods = [];
$error_message = '';

// Include booking fee helper
require_once dirname(__DIR__, 2) . '/includes/helpers/booking_fee_helper.php';

try {
    $pdo = getDatabaseConnection();
    
    if (!$appointment_id) {
        header('Location: ' . url('find-doctors'));
        exit;
    }
    
    // Fetch appointment details with slot information
    $stmt = $pdo->prepare("
        SELECT a.*, a.created_at as appointment_created,
               TIMESTAMPDIFF(SECOND, a.created_at, NOW()) as seconds_since_booking,
               e.first_name as doctor_first_name, e.last_name as doctor_last_name, 
               e.full_name as doctor_name, e.profile_picture as doctor_photo,
               e.position as doctor_position, e.id as doctor_id, e.salutation,
               d.name as department_name,
               ms.name as specialization_name,
               p.first_name as patient_first_name, p.last_name as patient_last_name,
               p.phone as patient_phone, p.email as patient_email, p.patient_id as patient_code,
               aps.slot_number,
               ds.start_time as schedule_start_time,
               ds.slot_duration,
               ds.display_slot_times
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
    
    if (!$appointment) {
        $_SESSION['error_message'] = 'Appointment not found.';
        header('Location: ' . url('find-doctors'));
        exit;
    }
    
    // Check if already paid
    if ($appointment['payment_status'] === 'paid') {
        header('Location: ' . url('booking-confirmation?appointment_id=' . $appointment_id));
        exit;
    }
    
    // ============================================
    // SLOT INTEGRITY CHECK
    // Ensure the appointment's slot is properly linked
    // This fixes cases where slot linkage was broken
    // ============================================
    if (!empty($appointment['slot_id'])) {
        $slot_check = $pdo->prepare("
            SELECT id, status, appointment_id 
            FROM appointment_slots 
            WHERE id = ?
        ");
        $slot_check->execute([$appointment['slot_id']]);
        $slot_data = $slot_check->fetch(PDO::FETCH_ASSOC);
        
        // If slot exists but isn't linked to this appointment, fix it
        if ($slot_data && ($slot_data['appointment_id'] != $appointment_id || $slot_data['status'] !== 'booked')) {
            $fix_slot = $pdo->prepare("
                UPDATE appointment_slots 
                SET status = 'booked', 
                    appointment_id = ?,
                    patient_id = ?,
                    notes = NULL,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $fix_slot->execute([$appointment_id, $appointment['patient_id'], $appointment['slot_id']]);
            error_log("Fixed slot linkage: slot {$appointment['slot_id']} now linked to appointment {$appointment_id}");
        }
    }
    
    // Calculate remaining reservation time (10 minutes = 600 seconds for payment)
    // IMPORTANT: Must match the timeout in get_available_slots.php and available-slots.php
    $reservation_time = 600; // 10 minutes in seconds
    $seconds_elapsed = (int)($appointment['seconds_since_booking'] ?? 0);
    $seconds_remaining = max(0, $reservation_time - $seconds_elapsed);
    
    // If reservation has expired and payment not made, redirect back
    if ($seconds_remaining <= 0 && $appointment['payment_status'] !== 'paid') {
        $_SESSION['booking_error'] = 'Your booking reservation has expired. Please select a new time slot.';
        header('Location: ' . url('find-doctors'));
        exit;
    }

    // Get booking fee - use stored value if > 0, otherwise fetch dynamically
    if (!empty($appointment['booking_fee']) && floatval($appointment['booking_fee']) > 0) {
        $booking_fee = floatval($appointment['booking_fee']);
    } else {
        $booking_fee = getBookingFee($pdo, $appointment['doctor_id'], 500.00);
    }
    
    // Get ACTIVE payment methods from database
    $pm_stmt = $pdo->prepare("
        SELECT id, name, description, logo, requires_reference, is_default 
        FROM payment_methods 
        WHERE is_active = 1 
        ORDER BY is_default DESC, name ASC
    ");
    $pm_stmt->execute();
    $payment_methods = $pm_stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    error_log("Error loading payment page: " . $e->getMessage());
    $error_message = "Unable to load payment information.";
}

// Handle payment method selection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method = $_POST['payment_method'] ?? '';
    $payment_method_id = isset($_POST['payment_method_id']) ? (int)$_POST['payment_method_id'] : 0;
    
    // FIRST: Re-check if reservation has expired
    if ($seconds_remaining <= 0) {
        $error_message = "Your slot reservation has expired. Please select a new time slot.";
        $_SESSION['booking_error'] = $error_message;
        header('Location: ' . url('find-doctors'));
        exit;
    }
    
    // SECOND: Check if slot is still available (not taken by another paid booking)
    if (!empty($appointment['slot_id'])) {
        $slot_check = $pdo->prepare("
            SELECT a.id, a.appointment_number, a.payment_status
            FROM appointments a
            WHERE a.slot_id = ?
              AND a.payment_status = 'paid'
              AND a.status NOT IN ('cancelled', 'no_show')
              AND a.id != ?
            LIMIT 1
        ");
        $slot_check->execute([$appointment['slot_id'], $appointment_id]);
        $conflicting_booking = $slot_check->fetch(PDO::FETCH_ASSOC);
        
        if ($conflicting_booking) {
            // Slot has been taken by another paid booking
            $error_message = "Sorry, this time slot has been booked by another patient. Please select a different slot.";
            $_SESSION['booking_error'] = $error_message;
            
            // Cancel this appointment since slot is no longer available
            $cancel_stmt = $pdo->prepare("
                UPDATE appointments 
                SET status = 'cancelled', 
                    cancellation_reason = 'Slot taken by another booking',
                    cancelled_at = NOW(),
                    updated_at = NOW()
                WHERE id = ?
            ");
            $cancel_stmt->execute([$appointment_id]);
            
            header('Location: ' . url('find-doctors'));
            exit;
        }
    }
    
    if (!$payment_method_id) {
        $error_message = "Please select a payment method.";
    } else {
        try {
            // Get the selected payment method details
            $selected_method = null;
            foreach ($payment_methods as $pm) {
                if ($pm['id'] == $payment_method_id) {
                    $selected_method = $pm;
                    break;
                }
            }
            
            if (!$selected_method) {
                $error_message = "Invalid payment method selected.";
            } else {
                $method_name = strtolower($selected_method['name'] ?? $payment_method);
        
                // Check if it's FonePay type
                if (strpos($method_name, 'fonepay') !== false || strpos($method_name, 'qr') !== false || strpos($method_name, 'online') !== false) {
                    // Check if FonePay is configured
                    require_once '../../includes/fonepay/FonePayAPI.php';
                    $fonepay = getFonePayAPI();
                    
                    if ($fonepay->isConfigured()) {
                        // Create transaction record
                        $trans_stmt = $pdo->prepare("
                            INSERT INTO fonepay_transactions (
                                transaction_id, appointment_id, patient_id, amount, 
                                status, created_at
                            ) VALUES (?, ?, ?, ?, 'pending', NOW())
                        ");
                        $transaction_id = 'APT_' . $appointment_id . '_' . time();
                        $trans_stmt->execute([
                            $transaction_id,
                            $appointment_id,
                            $appointment['patient_id'],
                            $booking_fee
                        ]);
                        
                        $_SESSION['payment_transaction'] = [
                            'transaction_id' => $transaction_id,
                            'appointment_id' => $appointment_id,
                            'amount' => $booking_fee
                        ];
                        
                        header('Location: ' . url('fonepay-qr?appointment_id=' . $appointment_id . '&transaction_id=' . $transaction_id));
                        exit;
                    } else {
                        $error_message = "Online payment is not configured. Please choose another method.";
                    }
                } else {
                    // Cash or other payment methods - pay at counter
                    $update_stmt = $pdo->prepare("
                        UPDATE appointments 
                        SET payment_status = 'pending', 
                            payment_method = ?,
                            payment_method_id = ?,
                            notes = CONCAT(IFNULL(notes, ''), '\nPayment: " . htmlspecialchars($selected_method['name'] ?? 'Cash') . " at counter'),
                            updated_at = NOW()
                        WHERE id = ?
                    ");
                    $update_stmt->execute([$method_name, $payment_method_id, $appointment_id]);
                    
                    header('Location: ' . url('booking-confirmation?appointment_id=' . $appointment_id . '&payment=cash'));
                    exit;
                }
            }
        } catch (Exception $e) {
            error_log("Payment error: " . $e->getMessage());
            $error_message = "Payment processing failed. Please try again.";
        }
    }
}

// Include header
include_once '../includes/header.php';
include_once '../includes/content_helper.php';

$doctor_name = $appointment ? ($appointment['doctor_name'] ?? $appointment['doctor_first_name'] . ' ' . $appointment['doctor_last_name']) : '';
$salutation = $appointment['salutation'] ?? 'Dr.';
$doctor_photo = $appointment['doctor_photo'] ?? '';
$appointment_date = $appointment['appointment_date'] ?? '';
$appointment_time = $appointment['appointment_time'] ?? '';
$department_name = $appointment['department_name'] ?? '';
$patient_name = ($appointment['patient_first_name'] ?? '') . ' ' . ($appointment['patient_last_name'] ?? '');

// Calculate slot time display from schedule start time and slot number
// Only show time if display_slot_times is enabled (1)
$slot_time_display = '';
$display_slot_times = $appointment['display_slot_times'] ?? 0;

if (!empty($appointment['slot_number'])) {
    if ($display_slot_times && !empty($appointment['schedule_start_time'])) {
        // Calculate actual time based on slot number
        $start_time_parts = explode(':', $appointment['schedule_start_time']);
        $start_hour = (int)$start_time_parts[0];
        $start_minute = (int)$start_time_parts[1];
        $slot_duration = $appointment['slot_duration'] ?? 30;
        
        $total_minutes = ($start_hour * 60) + $start_minute + (($appointment['slot_number'] - 1) * $slot_duration);
        $hours = floor($total_minutes / 60);
        $minutes = $total_minutes % 60;
        
        // Format time (12-hour format)
        $period = $hours >= 12 ? 'PM' : 'AM';
        $display_hour = $hours % 12;
        if ($display_hour == 0) $display_hour = 12;
        $slot_time_display = sprintf('%d:%02d %s', $display_hour, $minutes, $period);
    } else {
        // Just show slot number when display_slot_times is disabled
        $slot_time_display = '';
    }
}
?>

<!-- Booking CSS -->
<link rel="stylesheet" href="<?php echo asset('css/booking.php'); ?>?v=<?php echo time(); ?>">

<?php
// Hero configuration
$hero_config = [
    'badge_icon' => 'fas fa-credit-card',
    'badge_text' => 'Step 3 of 3',
    'title' => 'Complete Payment',
    'subtitle' => 'Choose your payment method to confirm your appointment',
    'show_cta' => false
];
include_once '../includes/components/hero-section.php';
?>

<section class="booking-section">
    <div class="container">
        <!-- Progress Stepper -->
        <?php $current_step = 3; include_once '../includes/components/booking-progress.php'; ?>
        
        <!-- Step Instructions -->
        <div class="booking-instructions mb-4">
            <div class="instruction-icon"><i class="fas fa-credit-card"></i></div>
            <div class="instruction-text">
                <strong>Step 3:</strong> Select your preferred payment method below. Choose online payment for instant confirmation or pay at counter during your visit.
            </div>
        </div>
        
        <!-- Reservation Timer Warning -->
        <div class="reservation-timer-alert mb-4" id="reservationTimer">
            <div class="timer-content">
                <i class="fas fa-clock timer-icon"></i>
                <div class="timer-text">
                    <strong>Slot Reserved</strong>
                    <span>Complete payment within <span id="countdown" class="countdown-value"><?php echo sprintf('%d:%02d', floor($seconds_remaining / 60), $seconds_remaining % 60); ?></span></span>
                </div>
            </div>
            <div class="timer-progress">
                <div class="timer-progress-bar" id="timerProgressBar" style="width: <?php echo ($seconds_remaining / $reservation_time) * 100; ?>%"></div>
            </div>
        </div>
        
        <?php if ($error_message): ?>
        <div class="alert alert-danger mb-3">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?>
        </div>
        <?php endif; ?>
        
        <div class="row">
            <!-- Left Column - Doctor Info -->
            <div class="col-lg-4 mb-4">
                <!-- Doctor Summary Card -->
                <div class="doctor-summary-card sticky-top" style="top: 20px;">
                    <div class="doctor-photo-section">
                        <?php if (!empty($doctor_photo)): ?>
                            <img src="<?php echo asset($doctor_photo); ?>" alt="<?php echo $salutation . ' ' . htmlspecialchars($doctor_name); ?>">
                        <?php else: ?>
                            <i class="fas fa-user-md placeholder-icon"></i>
                        <?php endif; ?>
                    </div>
                    <div class="doctor-details-section">
                        <h4 class="doctor-name-title"><?php echo $salutation . ' ' . htmlspecialchars($doctor_name); ?></h4>
                        <p class="doctor-specialty"><?php echo htmlspecialchars($department_name); ?></p>
                        
                        <div class="doctor-info-item">
                            <i class="fas fa-calendar"></i>
                            <span><?php echo date('D, M j, Y', strtotime($appointment_date)); ?></span>
                        </div>
                        <?php if ($display_slot_times && !empty($appointment_time)): ?>
                        <div class="doctor-info-item">
                            <i class="fas fa-clock"></i>
                            <span><?php echo date('g:i A', strtotime($appointment_time)); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($appointment['slot_number'])): ?>
                        <div class="doctor-info-item">
                            <i class="fas fa-ticket-alt"></i>
                            <span>Slot #<?php echo $appointment['slot_number']; ?><?php echo !empty($slot_time_display) ? ' (' . $slot_time_display . ')' : ''; ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="doctor-info-item">
                            <i class="fas fa-user"></i>
                            <span><?php echo htmlspecialchars($patient_name); ?></span>
                        </div>
                        
                        <div class="fee-card mt-3">
                            <div class="fee-label">Booking Fee</div>
                            <div class="fee-amount">Rs. <?php echo number_format($booking_fee, 2); ?></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Right Column - Payment Methods -->
            <div class="col-lg-8">
                <div class="payment-section">
                    <h6 class="section-label"><i class="fas fa-credit-card"></i> Choose Payment Method</h6>
                    
                    <form method="POST" id="paymentForm">
                        <input type="hidden" name="payment_method" id="selectedPaymentMethod" value="">
                        <input type="hidden" name="payment_method_id" id="selectedPaymentMethodId" value="">
                        
                        <?php if (empty($payment_methods)): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            No payment methods available. Please contact the hospital.
                        </div>
                        <?php else: ?>
                        <div class="payment-options">
                            <?php foreach ($payment_methods as $method): 
                                $method_slug = strtolower(str_replace(' ', '-', $method['name']));
                                $is_fonepay = (stripos($method['name'], 'fonepay') !== false);
                                $is_cash = (stripos($method['name'], 'cash') !== false || stripos($method['name'], 'counter') !== false);
                                
                                if ($is_fonepay) {
                                    $icon = 'fa-qrcode';
                                    $color = '#FF6B00';
                                } elseif ($is_cash) {
                                    $icon = 'fa-money-bill-wave';
                                    $color = '#28a745';
                                } else {
                                    $icon = 'fa-credit-card';
                                    $color = 'var(--db-primary, #23458b)';
                        }
                        
                        $logo_path = '';
                        $has_logo = false;
                        if (!empty($method['logo'])) {
                            $logo_path = (strpos($method['logo'], '/') !== false || strpos($method['logo'], 'http') === 0) 
                                ? $method['logo'] 
                                : url('uploads/payment-methods/' . $method['logo']);
                            $has_logo = true;
                        }
                    ?>
                    <div class="pay-option <?php echo $method['is_default'] ? 'recommended' : ''; ?>" 
                         onclick="selectPayment(<?php echo $method['id']; ?>, '<?php echo $method_slug; ?>', this)"
                         data-method-name="<?php echo htmlspecialchars($method['name']); ?>">
                        
                        <div class="pay-icon" style="background: <?php echo $has_logo ? '#fff' : $color; ?>">
                            <?php if ($has_logo): ?>
                                <img src="<?php echo htmlspecialchars($logo_path); ?>" alt="" 
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='block'; this.parentElement.style.background='<?php echo $color; ?>';">
                                <i class="fas <?php echo $icon; ?>" style="display:none; color: #fff;"></i>
                            <?php else: ?>
                                <i class="fas <?php echo $icon; ?>"></i>
                            <?php endif; ?>
                        </div>
                        
                        <div class="pay-info">
                            <span class="pay-name"><?php echo htmlspecialchars($method['name']); ?></span>
                            <span class="pay-desc">
                                <?php if ($is_fonepay): ?>
                                    Scan & pay instantly
                                <?php elseif ($is_cash): ?>
                                    Pay when you arrive
                                <?php else: ?>
                                    <?php echo htmlspecialchars($method['description'] ?? 'Select this option'); ?>
                                <?php endif; ?>
                            </span>
                        </div>
                            
                            <div class="pay-check">
                                <i class="fas fa-check"></i>
                            </div>
                            
                            <?php if ($method['is_default']): ?>
                            <span class="rec-tag">Best</span>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Submit Button -->
                    <div class="submit-area">
                        <button type="submit" id="proceedBtn" class="btn-book" disabled>
                            <span class="btn-text"><i class="fas fa-lock me-2"></i>Select a payment method</span>
                        </button>
                        <button type="button" id="cancelBtn" class="btn-cancel" onclick="cancelBooking()">
                            <i class="fas fa-times me-2"></i>Cancel Booking
                        </button>
                        <p class="secure-note"><i class="fas fa-shield-alt"></i> Secure & encrypted</p>
                    </div>
                    </form>
                </div><!-- /payment-section -->
            </div><!-- /col-lg-8 -->
        </div><!-- /row -->
    </div><!-- /container -->
</section>

<style>
/* Payment Page Specific Styles */

/* Payment Section Card */
.payment-section {
    background: #fff;
    border-radius: 16px;
    padding: 24px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.08);
}

.section-label {
    font-size: 15px;
    font-weight: 700;
    color: var(--db-primary, #23458b);
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.section-label i {
    color: var(--db-secondary, #ca2027);
}

/* Payment Options */
.payment-options {
    display: flex;
    flex-direction: column;
    gap: 12px;
    margin-bottom: 24px;
}

.pay-option {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px;
    border: 2px solid #e9ecef;
    border-radius: 14px;
    cursor: pointer;
    transition: all 0.25s ease;
    position: relative;
    background: #fff;
}

.pay-option:hover {
    border-color: var(--db-primary, #23458b);
    box-shadow: 0 4px 15px rgba(35, 69, 139, 0.1);
    transform: translateY(-2px);
}

.pay-option:active {
    transform: translateY(0);
}

.pay-option.selected {
    border-color: var(--db-primary, #23458b);
    background: rgba(35, 69, 139, 0.04);
    box-shadow: 0 4px 20px rgba(35, 69, 139, 0.15);
}

.pay-option.selected .pay-check {
    opacity: 1;
    transform: scale(1);
}

.pay-icon {
    width: 52px;
    height: 52px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.pay-icon i {
    color: #fff;
    font-size: 22px;
}

.pay-icon img {
    max-width: 36px;
    max-height: 36px;
    object-fit: contain;
}

.pay-info {
    flex: 1;
    min-width: 0;
}

.pay-name {
    display: block;
    font-weight: 700;
    font-size: 16px;
    color: #333;
}

.pay-desc {
    display: block;
    font-size: 13px;
    color: #777;
    margin-top: 3px;
}

.pay-check {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: var(--db-primary, #23458b);
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transform: scale(0.5);
    transition: all 0.25s ease;
}

.pay-check i {
    color: #fff;
    font-size: 13px;
}

.rec-tag {
    position: absolute;
    top: -10px;
    right: 14px;
    background: var(--db-accent, #28a745);
    color: #fff;
    font-size: 10px;
    font-weight: 700;
    padding: 4px 10px;
    border-radius: 12px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Submit Area */
.submit-area {
    text-align: center;
    padding-top: 10px;
}

.btn-book {
    width: 100%;
    padding: 16px 24px;
    border: none;
    border-radius: 14px;
    font-size: 16px;
    font-weight: 700;
    background: #ccc;
    color: #fff;
    transition: all 0.3s ease;
    cursor: not-allowed;
}

.btn-book:not(:disabled) {
    background: var(--db-primary);
    cursor: pointer;
    box-shadow: 0 4px 15px rgba(var(--db-primary-rgb, 35, 69, 139), 0.3);
}

.btn-book:not(:disabled):hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(35, 69, 139, 0.4);
}

.btn-book:not(:disabled):active {
    transform: translateY(0);
}

.btn-cancel {
    width: 100%;
    padding: 14px 24px;
    margin-top: 12px;
    border: 2px solid #dc3545;
    border-radius: 14px;
    font-size: 14px;
    font-weight: 600;
    background: transparent;
    color: #dc3545;
    transition: all 0.3s ease;
    cursor: pointer;
}

.btn-cancel:hover {
    background: #dc3545;
    color: #fff;
}

.secure-note {
    margin: 14px 0 0;
    font-size: 12px;
    color: #888;
}

.secure-note i {
    color: #28a745;
    margin-right: 4px;
}

/* Mobile Responsive */
@media (max-width: 767px) {
    .payment-section {
        padding: 18px;
        border-radius: 14px;
    }
    
    .pay-option {
        padding: 14px;
        gap: 12px;
    }
    
    .pay-icon {
        width: 46px;
        height: 46px;
    }
    
    .pay-icon i {
        font-size: 18px;
    }
    
    .pay-name {
        font-size: 14px;
    }
    
    .pay-desc {
        font-size: 12px;
    }
    
    .btn-book, .btn-cancel {
        padding: 14px 20px;
        font-size: 14px;
    }
}

/* Reservation Timer Alert */
.reservation-timer-alert {
    background: #fff8e1;
    border: 2px solid #ffc107;
    border-radius: 12px;
    padding: 16px;
    box-shadow: 0 2px 8px rgba(255, 193, 7, 0.2);
}

.reservation-timer-alert.warning {
    background: #fff3e0;
    border-color: #ff9800;
}

.reservation-timer-alert.critical {
    background: #ffebee;
    border-color: #f44336;
    animation: pulse-critical 1s infinite;
}

@keyframes pulse-critical {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.01); }
}

.timer-content {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 10px;
}

.timer-icon {
    font-size: 24px;
    color: #f57c00;
}

.reservation-timer-alert.critical .timer-icon {
    color: #d32f2f;
    animation: shake 0.5s infinite;
}

@keyframes shake {
    0%, 100% { transform: rotate(0deg); }
    25% { transform: rotate(-5deg); }
    75% { transform: rotate(5deg); }
}

.timer-text {
    flex: 1;
}

.timer-text strong {
    display: block;
    font-size: 14px;
    color: #333;
    margin-bottom: 2px;
}

.timer-text span {
    font-size: 13px;
    color: #666;
}

.countdown-value {
    font-weight: 700;
    font-size: 16px;
    color: #f57c00;
    font-family: 'Courier New', monospace;
}

.reservation-timer-alert.critical .countdown-value {
    color: #d32f2f;
}

.timer-progress {
    height: 6px;
    background: rgba(0, 0, 0, 0.1);
    border-radius: 3px;
    overflow: hidden;
}

.timer-progress-bar {
    height: 100%;
    background: #4caf50;
    border-radius: 3px;
    transition: width 1s linear, background 0.3s ease;
}

.reservation-timer-alert.warning .timer-progress-bar {
    background: #ff9800;
}

.reservation-timer-alert.critical .timer-progress-bar {
    background: #f44336;
}
</style>

<script>
const appointmentId = <?php echo json_encode($appointment_id); ?>;
const csrfToken = '<?php echo $csrf_token; ?>';
let paymentSubmitted = false;

// Reservation countdown timer
const totalReservationTime = <?php echo $reservation_time; ?>; // 10 minutes in seconds
let secondsRemaining = <?php echo $seconds_remaining; ?>;

function updateCountdown() {
    if (secondsRemaining <= 0) {
        // Reservation expired
        document.getElementById('countdown').textContent = '0:00';
        document.getElementById('timerProgressBar').style.width = '0%';
        
        // DISABLE all payment buttons and form submission
        document.querySelectorAll('.pay-option').forEach(btn => {
            btn.style.pointerEvents = 'none';
            btn.style.opacity = '0.5';
        });
        document.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(btn => {
            btn.disabled = true;
            btn.style.opacity = '0.5';
        });
        
        // Also disable the payment form
        const paymentForm = document.querySelector('form');
        if (paymentForm) {
            paymentForm.onsubmit = function(e) {
                e.preventDefault();
                alert('Your reservation has expired. Please select a new time slot.');
                return false;
            };
        }
        
        // Show expiration message and redirect
        const timerAlert = document.getElementById('reservationTimer');
        timerAlert.innerHTML = `
            <div class="timer-content">
                <i class="fas fa-exclamation-triangle timer-icon" style="color: #d32f2f;"></i>
                <div class="timer-text">
                    <strong style="color: #d32f2f;">Reservation Expired</strong>
                    <span>Your slot reservation has expired. Redirecting...</span>
                </div>
            </div>
        `;
        timerAlert.className = 'reservation-timer-alert critical mb-4';
        
        // Redirect after 3 seconds
        setTimeout(() => {
            window.location.href = '<?php echo url("find-doctors"); ?>';
        }, 3000);
        return;
    }
    
    // Update countdown display
    const minutes = Math.floor(secondsRemaining / 60);
    const seconds = secondsRemaining % 60;
    document.getElementById('countdown').textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
    
    // Update progress bar
    const progressPercent = (secondsRemaining / totalReservationTime) * 100;
    document.getElementById('timerProgressBar').style.width = progressPercent + '%';
    
    // Update styling based on time remaining
    const timerAlert = document.getElementById('reservationTimer');
    if (secondsRemaining <= 60) {
        // Critical - under 1 minute
        timerAlert.className = 'reservation-timer-alert critical mb-4';
    } else if (secondsRemaining <= 180) {
        // Warning - under 3 minutes
        timerAlert.className = 'reservation-timer-alert warning mb-4';
    } else {
        timerAlert.className = 'reservation-timer-alert mb-4';
    }
    
    secondsRemaining--;
}

// Start countdown timer
updateCountdown();
const countdownInterval = setInterval(updateCountdown, 1000);

function selectPayment(methodId, methodSlug, element) {
    // Clear all selections
    document.querySelectorAll('.pay-option').forEach(opt => opt.classList.remove('selected'));
    
    // Select this one
    element.classList.add('selected');
    
    // Set form values
    document.getElementById('selectedPaymentMethod').value = methodSlug;
    document.getElementById('selectedPaymentMethodId').value = methodId;
    
    // Enable and update button
    const btn = document.getElementById('proceedBtn');
    btn.disabled = false;
    
    const methodName = element.dataset.methodName.toLowerCase();
    if (methodName.includes('fonepay') || methodName.includes('qr')) {
        btn.innerHTML = '<i class="fas fa-qrcode me-2"></i>Pay Rs. <?php echo number_format($booking_fee, 0); ?> with QR';
    } else if (methodName.includes('cash') || methodName.includes('counter')) {
        btn.innerHTML = '<i class="fas fa-check me-2"></i>Confirm Booking';
    } else {
        btn.innerHTML = '<i class="fas fa-arrow-right me-2"></i>Continue to Pay';
    }
}

// Cancel booking function
function cancelBooking() {
    if (!confirm('Are you sure you want to cancel this booking? The time slot will be released for others.')) {
        return;
    }
    
    paymentSubmitted = true; // Prevent beforeunload from firing
    
    fetch('<?php echo asset("ajax/cancel_unpaid_appointment.php"); ?>', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ appointment_id: appointmentId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Booking cancelled. The time slot has been released.');
            window.location.href = '<?php echo url("find-doctors"); ?>';
        } else {
            alert('Could not cancel: ' + (data.message || 'Unknown error'));
        }
    })
    .catch(error => {
        console.error('Cancel error:', error);
        window.location.href = '<?php echo url("find-doctors"); ?>';
    });
}

// Handle browser close/navigation - release slot automatically
window.addEventListener('beforeunload', function(e) {
    if (paymentSubmitted) return; // Don't interfere if payment was submitted
    
    // Use sendBeacon for reliable delivery even when page is closing
    const data = JSON.stringify({ appointment_id: appointmentId });
    navigator.sendBeacon('<?php echo asset("ajax/cancel_unpaid_appointment.php"); ?>', data);
});

// Mark payment as submitted when form is submitted
document.getElementById('paymentForm').addEventListener('submit', function(e) {
    if (!document.getElementById('selectedPaymentMethodId').value) {
        e.preventDefault();
        alert('Please select a payment method');
        return;
    }
    
    // Prevent double submission
    if (paymentSubmitted) {
        e.preventDefault();
        return;
    }
    
    paymentSubmitted = true;
    clearInterval(countdownInterval); // Stop countdown
    
    // Show loading state on button
    const btn = document.getElementById('proceedBtn');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
    btn.disabled = true;
    
    // Disable cancel button
    document.getElementById('cancelBtn').disabled = true;
});
</script>

<?php include_once '../includes/footer.php'; ?>
