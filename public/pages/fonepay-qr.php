<?php
/**
 * FonePay QR Payment Page
 * Displays QR code for FonePay payment and handles verification
 * Redesigned to match system booking page style
 */

$pageTitle = "Scan to Pay";

// Include initial setup first
include_once '../includes/initial.php';

// Page specific variables
$current_page = 'book-appointment';
$page_title = 'Payment - ' . getSystemSetting('hospital_name', 'hospital', 'MediQ BNH Hospital');
$page_description = 'Complete your payment via FonePay.';

// Get parameters
$appointment_id = isset($_GET['appointment_id']) ? (int)$_GET['appointment_id'] : null;
$transaction_id = isset($_GET['transaction_id']) ? $_GET['transaction_id'] : null;

$appointment = null;
$qr_data = null;
$error_message = '';
$booking_fee = 0; // Will be set dynamically

// Include booking fee helper
require_once dirname(__DIR__, 2) . '/includes/helpers/booking_fee_helper.php';

try {
    $pdo = getDatabaseConnection();
    
    if (!$appointment_id) {
        header('Location: ' . url('find-doctors'));
        exit;
    }
    
    // Fetch appointment details with display_slot_times setting and calculate remaining time
    $stmt = $pdo->prepare("
        SELECT a.*, 
               e.first_name as doctor_first_name, e.last_name as doctor_last_name, 
               e.full_name as doctor_name, e.profile_picture as doctor_photo, e.salutation,
               d.name as department_name,
               p.first_name as patient_first_name, p.last_name as patient_last_name,
               p.phone as patient_phone,
               aps.slot_number,
               ds.display_slot_times,
               TIMESTAMPDIFF(SECOND, a.created_at, NOW()) as seconds_since_booking
        FROM appointments a
        LEFT JOIN employees e ON a.doctor_id = e.id
        LEFT JOIN departments d ON a.department_id = d.id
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
    
    // Calculate remaining reservation time (must match booking-payment.php and slot availability checks)
    $reservation_time = 600; // 10 minutes in seconds
    $seconds_elapsed = (int)($appointment['seconds_since_booking'] ?? 0);
    $seconds_remaining = max(0, $reservation_time - $seconds_elapsed);
    
    // If reservation has expired, redirect back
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
    
    // Generate FonePay QR
    require_once '../../includes/fonepay/FonePayAPI.php';
    $fonepay = getFonePayAPI();
    
    if ($fonepay->isConfigured()) {
        $payment_data = [
            'amount' => $booking_fee,
            'appointment_id' => $appointment_id,
            'transaction_id' => $transaction_id,
            'remarks1' => 'Appointment Booking',
            'remarks2' => 'APT#' . $appointment['appointment_number']
        ];
        
        $qr_response = $fonepay->generateQR($payment_data);
        
        if ($qr_response['success']) {
            $qr_data = $qr_response;
            
            // Generate QR code image from qr_message using phpqrcode
            if (!empty($qr_data['qr_message'])) {
                require_once '../../vendor/phpqrcode/qrlib.php';
                
                // Generate QR code to buffer
                ob_start();
                QRcode::png($qr_data['qr_message'], null, QR_ECLEVEL_M, 6, 2);
                $qr_image_data = ob_get_clean();
                
                // Convert to base64
                $qr_data['qr_image'] = base64_encode($qr_image_data);
            }
        } else {
            $error_message = $qr_response['message'] ?? 'Failed to generate QR code.';
        }
    } else {
        $error_message = 'Payment system is not configured.';
    }
    
} catch (Exception $e) {
    error_log("FonePay QR Error: " . $e->getMessage());
    $error_message = "Unable to generate payment QR. Please try again.";
}

// Include header
include_once '../includes/header.php';
include_once '../includes/content_helper.php';

// Get appointment display info
$doctor_name = $appointment ? ($appointment['doctor_name'] ?? $appointment['doctor_first_name'] . ' ' . $appointment['doctor_last_name']) : '';
$salutation = $appointment['salutation'] ?? 'Dr.';
$appointment_date = $appointment['appointment_date'] ?? '';
$appointment_time = $appointment['appointment_time'] ?? '';
$department_name = $appointment['department_name'] ?? '';
$patient_name = ($appointment['patient_first_name'] ?? '') . ' ' . ($appointment['patient_last_name'] ?? '');
$display_slot_times = $appointment['display_slot_times'] ?? 1; // Default to showing times
$slot_number = $appointment['slot_number'] ?? null;

// Get doctor photo (already in query now)
$doctor_photo = $appointment['doctor_photo'] ?? '';
?>

<!-- Booking CSS -->
<link rel="stylesheet" href="<?php echo asset('css/booking.php'); ?>?v=<?php echo time(); ?>">

<?php
// Hero configuration
$hero_config = [
    'badge_icon' => 'fas fa-qrcode',
    'badge_text' => 'Step 3 of 3',
    'title' => 'Complete Payment',
    'subtitle' => 'Scan the QR code or pay online to confirm your booking',
    'show_cta' => false
];
include_once '../includes/components/hero-section.php';
?>

<style>
/* Guide Tooltip */
.guide-tooltip {
    position: fixed;
    background: #23458b;
    color: white;
    padding: 10px 14px;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 500;
    box-shadow: 0 4px 15px rgba(0,0,0,0.25);
    z-index: 99999;
    display: none;
    align-items: center;
    gap: 8px;
    white-space: nowrap;
}

.guide-tooltip.show {
    display: flex;
}

.guide-tooltip .guide-icon {
    font-size: 18px;
}

.guide-tooltip.arrow-down::after {
    content: '';
    position: absolute;
    bottom: -8px;
    left: 50%;
    transform: translateX(-50%);
    border-left: 8px solid transparent;
    border-right: 8px solid transparent;
    border-top: 8px solid #23458b;
}

.guide-tooltip .guide-dismiss {
    background: rgba(255,255,255,0.3);
    border: none;
    color: white;
    width: 22px;
    height: 22px;
    border-radius: 50%;
    cursor: pointer;
    font-size: 10px;
    margin-left: 5px;
}

/* Instruction bar */
.booking-instructions {
    background: linear-gradient(135deg, #e8f0fe 0%, #d4e4fc 100%);
    border: 1px solid #b8d4f8;
    border-radius: 12px;
    padding: 16px 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    position: relative;
    overflow: hidden;
    margin-bottom: 20px;
}

.booking-instructions::before {
    content: '';
    position: absolute;
    left: 0; top: 0; bottom: 0;
    width: 4px;
    background: linear-gradient(180deg, #e31e24, #ff5722);
}

.instruction-icon {
    background: #e31e24;
    color: white;
    width: 44px; height: 44px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
}

.instruction-text {
    flex: 1;
    color: #1a3366;
    font-size: 15px;
}

.highlight-text {
    background: #e31e24;
    color: white;
    padding: 2px 8px;
    border-radius: 4px;
    font-weight: 600;
}

@media (max-width: 768px) {
    .booking-instructions {
        padding: 12px 15px;
        flex-direction: column;
        text-align: center;
        gap: 10px;
    }
    .booking-instructions::before { display: none; }
    .guide-tooltip {
        left: 15px !important;
        right: 15px !important;
        transform: none !important;
        white-space: normal;
    }
}

/* FonePay QR Payment Page - Consistent with Booking Flow */

/* Main Payment Card */
.pay-card { 
    background: white; 
    border-radius: 16px; 
    box-shadow: 0 4px 20px rgba(0,0,0,0.08); 
    overflow: hidden; 
}

/* FonePay Header */
.fp-header { 
    background: #e31e24; 
    color: white; 
    padding: 16px 24px; 
    display: flex; 
    align-items: center; 
    justify-content: space-between; 
}
.fp-header .brand { 
    display: flex; 
    align-items: center; 
    gap: 10px; 
}
.fp-header .brand span { 
    font-family: 'Arial Black', Gadget, sans-serif; 
    font-weight: 900; 
    font-size: 22px; 
    letter-spacing: -1px; 
}
.fp-header .amount { 
    background: rgba(255,255,255,0.2); 
    padding: 8px 18px; 
    border-radius: 25px; 
    font-weight: 700; 
    font-size: 16px; 
}

/* QR Content Layout */
.qr-content {
    padding: 30px;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 20px;
}

/* QR Code Section */
.qr-frame { 
    background: white; 
    padding: 15px; 
    border-radius: 14px; 
    box-shadow: 0 4px 20px rgba(0,0,0,0.1); 
    border: 3px solid #f0f0f0; 
}
.qr-frame img { 
    width: 180px; 
    height: 180px; 
    display: block; 
}
.qr-hint { 
    margin-top: 12px; 
    font-size: 13px; 
    color: #666; 
    display: flex; 
    align-items: center; 
    justify-content: center;
    gap: 8px; 
}
.qr-hint i { 
    color: #e31e24; 
}

/* Timer */
.pay-timer { 
    display: flex; 
    align-items: center; 
    gap: 12px; 
    background: #fff8e1; 
    padding: 12px 24px; 
    border-radius: 12px; 
    border: 1px solid #ffe082; 
}
.pay-timer i { 
    color: #f9a825; 
    font-size: 20px; 
}
.pay-timer .time { 
    font-size: 1.8rem; 
    font-weight: 700; 
    color: #e65100; 
    font-family: monospace; 
}
.pay-timer small { 
    font-size: 11px; 
    color: #bf360c; 
    margin-left: 4px; 
}

/* Web Login Button - FonePay Style */
.btn-fonepay { 
    background: #e31e24; 
    color: white; 
    border: none; 
    padding: 16px 32px; 
    border-radius: 12px; 
    font-weight: 600; 
    font-size: 16px; 
    width: 100%;
    max-width: 300px;
    display: flex; 
    align-items: center; 
    justify-content: center; 
    gap: 12px; 
    cursor: pointer; 
    transition: all 0.3s; 
}
.btn-fonepay:hover { 
    transform: translateY(-2px); 
    box-shadow: 0 6px 25px rgba(227, 30, 36, 0.4); 
    color: white; 
}
.btn-fonepay i { 
    font-size: 18px; 
}

/* Status */
.pay-status { 
    padding: 14px 24px; 
    border-radius: 10px; 
    display: flex; 
    align-items: center; 
    gap: 12px; 
    font-size: 14px; 
    font-weight: 600; 
    width: 100%;
    max-width: 300px;
    justify-content: center; 
}
.pay-status.waiting { 
    background: #e3f2fd; 
    color: #1565c0; 
}
.pay-status.success { 
    background: #e8f5e9; 
    color: #2e7d32; 
}
.pay-status.error { 
    background: #ffebee; 
    color: #c62828; 
}

/* Change Method Link */
.change-link { 
    font-size: 13px; 
    color: #888; 
    text-decoration: none; 
    display: flex; 
    align-items: center; 
    gap: 6px; 
}
.change-link:hover { 
    color: var(--db-primary, #0f477c); 
}

/* Cancel Button */
.btn-cancel-payment { 
    padding: 12px 24px; 
    border: 2px solid #dc3545; 
    background: transparent; 
    color: #dc3545; 
    border-radius: 12px; 
    font-size: 13px; 
    font-weight: 600;
    cursor: pointer; 
    transition: all 0.3s; 
}
.btn-cancel-payment:hover { 
    background: #dc3545; 
    color: white; 
}

/* Instructions */
.pay-instructions { 
    background: #f8f9fa; 
    padding: 24px; 
    border-top: 1px solid #eee; 
}
.pay-instructions h6 { 
    font-size: 15px; 
    font-weight: 700; 
    color: var(--db-primary, #23458b); 
    margin: 0 0 16px; 
    display: flex; 
    align-items: center; 
    gap: 8px; 
}
.pay-instructions h6 i { 
    color: var(--db-secondary, #ca2027); 
}

/* Payment Methods Section */
.payment-methods-section {
    margin-bottom: 20px;
    padding-bottom: 20px;
    border-bottom: 1px dashed #dee2e6;
}
.methods-label {
    font-size: 12px;
    font-weight: 600;
    color: #666;
    margin: 0 0 12px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.methods-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
}
.method-item {
    background: white;
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    padding: 8px 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    min-width: 70px;
    height: 36px;
}
.method-item img {
    max-height: 20px;
    max-width: 60px;
    object-fit: contain;
}
.method-item.more-apps {
    background: #e3f2fd;
    color: #1976d2;
    font-size: 11px;
    font-weight: 600;
    border-color: #bbdefb;
}
.method-fallback {
    font-size: 11px;
    font-weight: 600;
    color: #333;
}

/* Steps Section */
.steps-section {
    margin-bottom: 16px;
}
.steps-label {
    font-size: 12px;
    font-weight: 600;
    color: #666;
    margin: 0 0 12px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.steps-list {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
}
.step-item {
    display: flex;
    align-items: center;
    gap: 12px;
    background: white;
    padding: 12px 14px;
    border-radius: 10px;
    border: 1px solid #e0e0e0;
    transition: all 0.2s;
}
.step-item:hover {
    border-color: var(--db-primary, #23458b);
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}
.step-icon {
    width: 40px;
    height: 40px;
    background: var(--db-primary);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.step-icon i {
    color: white;
    font-size: 16px;
}
.step-content {
    display: flex;
    flex-direction: column;
    gap: 2px;
}
.step-num {
    font-size: 10px;
    font-weight: 700;
    color: var(--db-secondary, #ca2027);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.step-text {
    font-size: 13px;
    color: #333;
    font-weight: 500;
    line-height: 1.3;
}

/* Alternative Section */
.alternative-section {
    background: #e8f5e9;
    border: 1px solid #c8e6c9;
    border-radius: 8px;
    padding: 12px 16px;
    margin-top: 4px;
}
.alternative-section p {
    margin: 0;
    font-size: 13px;
    color: #2e7d32;
    display: flex;
    align-items: center;
    gap: 8px;
}
.alternative-section i {
    font-size: 16px;
}

/* Error State */
.error-box { 
    padding: 60px 30px; 
    text-align: center; 
}
.error-box i { 
    font-size: 48px; 
    color: #ffc107; 
    margin-bottom: 20px; 
}
.error-box h5 { 
    margin: 0 0 10px; 
    color: #333; 
    font-size: 18px; 
}
.error-box p { 
    color: #666; 
    margin: 0 0 24px; 
    font-size: 14px; 
}

/* Mobile Responsive */
@media (max-width: 991px) {
    .steps-row {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 767px) {
    .qr-content {
        padding: 24px 16px;
        gap: 16px;
    }
    
    .fp-header { 
        padding: 14px 16px; 
        flex-wrap: wrap; 
        gap: 10px; 
    }
    .fp-header .brand span { 
        font-size: 18px; 
    }
    .fp-header .amount { 
        font-size: 14px; 
        padding: 6px 14px; 
    }
    
    .qr-frame { 
        padding: 12px; 
    }
    .qr-frame img { 
        width: 160px; 
        height: 160px; 
    }
    
    .pay-timer { 
        padding: 10px 18px; 
    }
    .pay-timer .time { 
        font-size: 1.5rem; 
    }
    
    .btn-fonepay { 
        max-width: 100%; 
        padding: 14px 20px;
        font-size: 15px;
    }
    .pay-status { 
        max-width: 100%; 
    }
    
    .pay-instructions { 
        padding: 16px; 
    }
    .steps-list { 
        grid-template-columns: 1fr;
        gap: 10px;
    }
    .step-item {
        padding: 10px 12px;
    }
    .step-icon {
        width: 36px;
        height: 36px;
    }
    .step-icon i {
        font-size: 14px;
    }
    .methods-grid {
        gap: 8px;
    }
    .method-item {
        padding: 6px 10px;
        min-width: 60px;
        height: 32px;
    }
    .alternative-section {
        padding: 10px 12px;
    }
    .alternative-section p {
        font-size: 12px;
        flex-wrap: wrap;
    }
}
</style>

<section class="booking-section">
    <div class="container">
        <!-- Progress -->
        <?php $current_step = 3; include_once '../includes/components/booking-progress.php'; ?>
        
        <!-- Dynamic Instruction Banner -->
        <div class="booking-instructions mb-4" id="instructionBanner">
            <div class="instruction-icon" id="instructionIcon"><i class="fas fa-qrcode"></i></div>
            <div class="instruction-text" id="instructionText">
                <strong>Final Step:</strong> <span class="highlight-text">Scan the QR code</span> with your banking app or click "Pay via Web" button
            </div>
        </div>
        
        <?php if ($appointment): ?>
        <div class="row">
            <!-- Left Column - Doctor Info -->
            <div class="col-lg-4 mb-4">
                <div class="doctor-summary-card sticky-top" style="top: 100px; z-index: 10;">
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
                        <?php if ($display_slot_times == 1 && !empty($appointment_time)): ?>
                        <div class="doctor-info-item">
                            <i class="fas fa-clock"></i>
                            <span><?php echo date('g:i A', strtotime($appointment_time)); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if ($slot_number): ?>
                        <div class="doctor-info-item">
                            <i class="fas fa-ticket-alt"></i>
                            <span>Slot #<?php echo $slot_number; ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="doctor-info-item">
                            <i class="fas fa-user"></i>
                            <span><?php echo htmlspecialchars($patient_name); ?></span>
                        </div>
                        
                        <div class="fee-card mt-3">
                            <div class="fee-label">Amount to Pay</div>
                            <div class="fee-amount">Rs. <?php echo number_format($booking_fee, 2); ?></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Right Column - QR Payment -->
            <div class="col-lg-8">
                <div class="pay-card">
                    <?php if ($error_message): ?>
                    <!-- Error -->
                    <div class="error-box">
                        <i class="fas fa-exclamation-triangle"></i>
                        <h5>Unable to Generate QR</h5>
                        <p><?php echo htmlspecialchars($error_message); ?></p>
                        <a href="<?php echo url('booking-payment?appointment_id=' . $appointment_id); ?>" class="btn btn-outline-primary">
                            <i class="fas fa-arrow-left me-2"></i>Try Another Method
                        </a>
                    </div>
                    
                    <?php elseif ($qr_data): ?>
                    <!-- FonePay Header -->
                    <div class="fp-header">
                        <div class="brand">
                            <span>fonepay</span>
                        </div>
                        <span class="amount">Rs. <?php echo number_format($booking_fee, 2); ?></span>
                    </div>
                    
                    <!-- QR Content -->
                    <div class="qr-content">
                        <div class="qr-frame">
                            <?php if (!empty($qr_data['qr_image'])): ?>
                                <img src="data:image/png;base64,<?php echo $qr_data['qr_image']; ?>" alt="Scan to Pay" id="qrImage">
                            <?php else: ?>
                                <div style="width:180px;height:180px;display:flex;align-items:center;justify-content:center;">
                                    <i class="fas fa-qrcode fa-4x text-muted"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <p class="qr-hint"><i class="fas fa-mobile-alt"></i> Scan with any banking app</p>
                        
                        <div class="pay-timer">
                            <i class="fas fa-hourglass-half"></i>
                            <span class="time" id="countdown">05:00</span>
                            <small>remaining</small>
                        </div>
                        
                        <button type="button" class="btn-fonepay" onclick="payViaWeb()">
                            <i class="fas fa-globe"></i>
                            <span style="font-family: 'Arial Black', Gadget, sans-serif; font-weight: 900;">fonepay</span> Web Login
                        </button>
                        
                        <div class="pay-status waiting" id="statusMessage">
                            <i class="fas fa-spinner fa-spin"></i>
                            <span>Waiting for payment...</span>
                        </div>
                        
                        <a href="<?php echo url('booking-payment?appointment_id=' . $appointment_id); ?>" class="change-link">
                            <i class="fas fa-arrow-left"></i> Change payment method
                        </a>
                        
                        <button type="button" class="btn-cancel-payment" onclick="cancelPayment()">
                            <i class="fas fa-times me-2"></i>Cancel & Release Slot
                        </button>
                    </div>
                    
                    <!-- Instructions -->
                    <div class="pay-instructions">
                        <h6><i class="fas fa-info-circle"></i> How to Pay</h6>
                        
                        <!-- Payment Methods Grid -->
                        <div class="payment-methods-section">
                            <p class="methods-label">Supported Banking Apps:</p>
                            <div class="methods-grid">
                                <div class="method-item"><img src="<?php echo asset('uploads/payment-methods/esewa.png'); ?>" alt="eSewa" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';"><span style="display:none;" class="method-fallback">eSewa</span></div>
                                <div class="method-item"><img src="<?php echo asset('uploads/payment-methods/khalti.png'); ?>" alt="Khalti" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';"><span style="display:none;" class="method-fallback">Khalti</span></div>
                                <div class="method-item"><img src="<?php echo asset('uploads/payment-methods/connectips.png'); ?>" alt="ConnectIPS" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';"><span style="display:none;" class="method-fallback">ConnectIPS</span></div>
                                <div class="method-item more-apps">+20 more</div>
                            </div>
                        </div>
                        
                        <!-- Steps -->
                        <div class="steps-section">
                            <p class="steps-label">Follow these steps:</p>
                            <div class="steps-list">
                                <div class="step-item">
                                    <div class="step-icon"><i class="fas fa-mobile-alt"></i></div>
                                    <div class="step-content">
                                        <span class="step-num">Step 1</span>
                                        <span class="step-text">Open your banking/wallet app</span>
                                    </div>
                                </div>
                                <div class="step-item">
                                    <div class="step-icon"><i class="fas fa-qrcode"></i></div>
                                    <div class="step-content">
                                        <span class="step-num">Step 2</span>
                                        <span class="step-text">Tap "Scan & Pay" or "QR Payment"</span>
                                    </div>
                                </div>
                                <div class="step-item">
                                    <div class="step-icon"><i class="fas fa-camera"></i></div>
                                    <div class="step-content">
                                        <span class="step-num">Step 3</span>
                                        <span class="step-text">Point camera at QR code above</span>
                                    </div>
                                </div>
                                <div class="step-item">
                                    <div class="step-icon"><i class="fas fa-check-circle"></i></div>
                                    <div class="step-content">
                                        <span class="step-num">Step 4</span>
                                        <span class="step-text">Verify amount & confirm payment</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Alternative -->
                        <div class="alternative-section">
                            <p><i class="fas fa-laptop"></i> <strong>No mobile app?</strong> Click "fonepay Web Login" button above to pay via browser</p>
                        </div>
                    </div>
                    
                    <?php else: ?>
                    <!-- No QR -->
                    <div class="error-box">
                        <i class="fas fa-times-circle" style="color:#dc3545;"></i>
                        <h5>Payment Error</h5>
                        <p>Unable to process payment request.</p>
                        <a href="<?php echo url('booking-payment?appointment_id=' . $appointment_id); ?>" class="btn btn-outline-primary">
                            <i class="fas fa-redo me-2"></i>Try Again
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php if ($qr_data): ?>
<script>
const appointmentId = <?php echo $appointment_id; ?>;
const transactionId = '<?php echo $transaction_id; ?>';
const websocketUrl = '<?php echo $qr_data['websocket_url'] ?? ''; ?>';
let timeLeft = <?php echo $seconds_remaining; ?>; // Remaining time from appointment creation (synced with slot release)
let checkInterval;
let ws = null;
let paymentCompleted = false;

// Cancel payment and release slot
function cancelPayment() {
    if (!confirm('Are you sure you want to cancel this payment? The time slot will be released for others.')) {
        return;
    }
    
    paymentCompleted = true; // Prevent beforeunload
    clearInterval(checkInterval);
    clearInterval(countdownInterval);
    if (ws) ws.close();
    
    document.getElementById('statusMessage').innerHTML = 
        '<i class="fas fa-spinner fa-spin"></i><span>Cancelling...</span>';
    
    fetch('<?php echo asset("ajax/cancel_unpaid_appointment.php"); ?>', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ appointment_id: appointmentId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Payment cancelled. The time slot has been released.');
            window.location.href = '<?php echo url("find-doctors"); ?>';
        } else {
            alert('Could not cancel: ' + (data.message || 'Unknown error'));
            window.location.href = '<?php echo url("find-doctors"); ?>';
        }
    })
    .catch(error => {
        console.error('Cancel error:', error);
        window.location.href = '<?php echo url("find-doctors"); ?>';
    });
}

// Handle browser close - release slot automatically
window.addEventListener('beforeunload', function(e) {
    if (paymentCompleted) return; // Don't interfere if payment completed
    
    // Use sendBeacon for reliable delivery
    const data = JSON.stringify({ appointment_id: appointmentId });
    navigator.sendBeacon('<?php echo asset("ajax/cancel_unpaid_appointment.php"); ?>', data);
});

// Countdown timer
function updateCountdown() {
    const minutes = Math.floor(timeLeft / 60);
    const seconds = timeLeft % 60;
    document.getElementById('countdown').textContent = 
        String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0');
    
    if (timeLeft <= 0) {
        clearInterval(countdownInterval);
        clearInterval(checkInterval);
        if (ws) ws.close();
        
        // Auto-cancel when timer expires
        paymentCompleted = true;
        fetch('<?php echo asset("ajax/cancel_unpaid_appointment.php"); ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ appointment_id: appointmentId })
        });
        
        document.getElementById('statusMessage').innerHTML = 
            '<i class="fas fa-exclamation-circle"></i><span>Session expired. Slot released. Redirecting...</span>';
        document.getElementById('statusMessage').className = 'pay-status error';
        
        // Redirect after 3 seconds
        setTimeout(() => {
            window.location.href = '<?php echo url("find-doctors"); ?>';
        }, 3000);
        return;
    }
    timeLeft--;
}

const countdownInterval = setInterval(updateCountdown, 1000);

// Handle payment success
function handlePaymentSuccess() {
    paymentCompleted = true; // Prevent beforeunload from cancelling
    clearInterval(checkInterval);
    clearInterval(countdownInterval);
    if (ws) ws.close();
    
    document.getElementById('statusMessage').innerHTML = 
        '<i class="fas fa-check-circle"></i><span>Payment successful! Redirecting...</span>';
    document.getElementById('statusMessage').className = 'pay-status success';
    
    // Update database via AJAX first
    fetch('<?php echo asset('ajax/confirm_payment.php'); ?>', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'appointment_id=' + appointmentId + '&prn=' + transactionId
    }).finally(() => {
        // Redirect to confirmation
        setTimeout(() => {
            window.location.href = '<?php echo url('booking-confirmation'); ?>?appointment_id=' + appointmentId + '&payment=fonepay';
        }, 1500);
    });
}

// Connect to FonePay WebSocket for real-time payment notification
function connectWebSocket() {
    if (!websocketUrl) {
        console.log('No WebSocket URL available');
        return;
    }
    
    try {
        ws = new WebSocket(websocketUrl);
        
        ws.onopen = function() {
            console.log('FonePay WebSocket connected');
        };
        
        ws.onmessage = function(event) {
            console.log('FonePay message:', event.data);
            try {
                const data = JSON.parse(event.data);
                // Check for payment success indicators
                if (data.paymentSuccess === true || 
                    data.status === 'SUCCESS' || 
                    data.status === 'COMPLETED' ||
                    data.transactionStatus === 'SUCCESS') {
                    handlePaymentSuccess();
                }
            } catch (e) {
                // If not JSON, check for success string
                if (event.data.includes('SUCCESS') || event.data.includes('COMPLETED')) {
                    handlePaymentSuccess();
                }
            }
        };
        
        ws.onerror = function(error) {
            console.log('WebSocket error:', error);
        };
        
        ws.onclose = function() {
            console.log('WebSocket closed');
        };
    } catch (e) {
        console.log('WebSocket connection failed:', e);
    }
}

// Check payment status via polling (backup)
function checkPaymentStatus() {
    fetch('<?php echo asset('ajax/check_payment_status.php'); ?>?appointment_id=' + appointmentId + '&transaction_id=' + transactionId)
    .then(response => response.json())
    .then(data => {
        if (data.success && data.status === 'paid') {
            handlePaymentSuccess();
        }
    })
    .catch(error => {
        console.log('Status check error:', error);
    });
}

// Start WebSocket connection
connectWebSocket();

// Start checking payment status every 3 seconds (backup for WebSocket)
checkInterval = setInterval(checkPaymentStatus, 3000);

// Initial countdown update
updateCountdown();

// Web payment redirect function
function payViaWeb() {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '<?php echo asset('ajax/redirect_fonepay.php'); ?>';
    
    const appointmentInput = document.createElement('input');
    appointmentInput.type = 'hidden';
    appointmentInput.name = 'appointment_id';
    appointmentInput.value = appointmentId;
    form.appendChild(appointmentInput);
    
    const prnInput = document.createElement('input');
    prnInput.type = 'hidden';
    prnInput.name = 'prn';
    prnInput.value = transactionId;
    form.appendChild(prnInput);
    
    document.body.appendChild(form);
    form.submit();
}

// ============================================
// GUIDE SYSTEM
// ============================================
let guideDismissed = false;

document.addEventListener('DOMContentLoaded', function() {
    setTimeout(() => {
        showGuide();
    }, 800);
});

function showGuide() {
    if (guideDismissed) return;
    
    const qrGuide = document.getElementById('qrGuide');
    const qrFrame = document.querySelector('.qr-frame');
    
    if (qrFrame && qrGuide) {
        const rect = qrFrame.getBoundingClientRect();
        qrGuide.style.top = (rect.top - 45) + 'px';
        qrGuide.style.left = (rect.left + rect.width/2) + 'px';
        qrGuide.style.transform = 'translateX(-50%)';
        qrGuide.classList.add('show');
    }
}

function dismissGuide() {
    guideDismissed = true;
    document.querySelectorAll('.guide-tooltip').forEach(el => el.classList.remove('show'));
}

window.addEventListener('scroll', function() {
    if (!guideDismissed) showGuide();
});
</script>
<?php endif; ?>

<!-- Guide Tooltip -->
<div class="guide-tooltip arrow-down" id="qrGuide">
    <span class="guide-icon">📱</span>
    <span>Scan this QR with your bank app</span>
    <button class="guide-dismiss" onclick="dismissGuide()"><i class="fas fa-times"></i></button>
</div>

<?php include_once '../includes/footer.php'; ?>
