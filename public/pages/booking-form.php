<?php
/**
 * Booking Form Page
 * Complete appointment booking with patient info and payment
 * Follows system design patterns and theme colors
 */

// Include initial setup first (handles all includes properly)
include_once '../includes/initial.php';

// Include security functions for CSRF protection
require_once dirname(__DIR__, 2) . '/includes/core/security.php';

// Generate CSRF token for this session
$csrf_token = generateCSRFToken();

// Page specific variables
$current_page = 'book-appointment';
$page_title = 'Complete Booking - ' . getSystemSetting('hospital_name', 'hospital', 'MediQ BNH Hospital');
$page_description = 'Complete your appointment booking.';

// Initialize variables
$error_message = '';
$doctor = null;
$booking_fee = 0; // Will be set dynamically
$slot_info = null;

// Include booking fee helper
require_once dirname(__DIR__, 2) . '/includes/helpers/booking_fee_helper.php';

try {
    $pdo = getDatabaseConnection();
    
    // Get booking parameters
    $doctor_id = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : null;
    $appointment_date = isset($_GET['date']) ? $_GET['date'] : null;
    $slot_id = isset($_GET['slot_id']) ? (int)$_GET['slot_id'] : null;
    $slot_time = isset($_GET['time']) ? $_GET['time'] : null;
    
    if (!$doctor_id || !$appointment_date || !$slot_id) {
        header('Location: ' . url('find-doctors'));
        exit;
    }
    
    // ============================================
    // CHECK FOR EXISTING PENDING APPOINTMENT
    // If user already has a pending appointment for this doctor/date,
    // redirect them to payment page instead of creating a new reservation
    // This prevents duplicate appointments when user refreshes or goes back
    // ============================================
    if (isset($_SESSION['last_patient_id'])) {
        $existing_pending = $pdo->prepare("
            SELECT a.id, a.appointment_number, a.slot_id, a.created_at,
                   TIMESTAMPDIFF(MINUTE, a.created_at, NOW()) as minutes_ago
            FROM appointments a
            WHERE a.patient_id = ?
            AND a.doctor_id = ?
            AND a.appointment_date = ?
            AND a.status NOT IN ('cancelled', 'no_show')
            AND a.payment_status = 'pending'
            ORDER BY a.created_at DESC
            LIMIT 1
        ");
        $existing_pending->execute([$_SESSION['last_patient_id'], $doctor_id, $appointment_date]);
        $pending_appt = $existing_pending->fetch(PDO::FETCH_ASSOC);
        
        // If there's a pending appointment less than 15 minutes old, redirect to payment
        if ($pending_appt && $pending_appt['minutes_ago'] < 15) {
            // Redirect to payment page with existing appointment
            header('Location: ' . url('booking-payment?appointment_id=' . $pending_appt['id']));
            exit;
        }
        
        // If there's an OLD pending appointment (> 15 minutes), cancel it and its slot
        if ($pending_appt && $pending_appt['minutes_ago'] >= 15) {
            // Cancel the old pending appointment
            $cancel_old = $pdo->prepare("
                UPDATE appointments 
                SET status = 'cancelled', 
                    cancellation_reason = 'Payment timeout - new booking started',
                    cancelled_at = NOW(),
                    updated_at = NOW()
                WHERE id = ?
            ");
            $cancel_old->execute([$pending_appt['id']]);
            
            // Release the old slot if it exists
            if ($pending_appt['slot_id']) {
                $release_old = $pdo->prepare("
                    UPDATE appointment_slots 
                    SET status = 'available', 
                        appointment_id = NULL, 
                        patient_id = NULL,
                        notes = NULL,
                        updated_at = NOW()
                    WHERE id = ? AND appointment_id = ?
                ");
                $release_old->execute([$pending_appt['slot_id'], $pending_appt['id']]);
            }
            
            // Cancel related bill
            $cancel_bill = $pdo->prepare("
                UPDATE bills 
                SET status = 'cancelled', updated_at = NOW()
                WHERE appointment_id = ? AND payment_status != 'paid'
            ");
            $cancel_bill->execute([$pending_appt['id']]);
        }
    }
    
    // Generate a unique reservation token for this session
    if (!isset($_SESSION['slot_reservation_token'])) {
        $_SESSION['slot_reservation_token'] = bin2hex(random_bytes(16));
    }
    $reservation_token = $_SESSION['slot_reservation_token'];
    
    // Start transaction for slot reservation
    $pdo->beginTransaction();
    
    // Try to reserve the slot atomically with FOR UPDATE lock
    $slot_stmt = $pdo->prepare("
        SELECT aps.id, aps.status, aps.patient_id, aps.appointment_id, aps.notes,
               a.payment_status, a.created_at as appointment_created,
               TIMESTAMPDIFF(MINUTE, aps.updated_at, NOW()) as minutes_since_reserved,
               TIMESTAMPDIFF(MINUTE, a.created_at, NOW()) as minutes_since_booking
        FROM appointment_slots aps
        LEFT JOIN appointments a ON aps.appointment_id = a.id
        WHERE aps.id = ?
        FOR UPDATE
    ");
    $slot_stmt->execute([$slot_id]);
    $slot_info = $slot_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Check if slot exists
    if (!$slot_info) {
        $pdo->rollBack();
        $_SESSION['booking_error'] = 'The selected time slot does not exist or is no longer available. Please select another slot.';
        header('Location: ' . url("available-slots?doctor_id=$doctor_id&date=$appointment_date"));
        exit;
    }
    
    // Check if slot can be reserved:
    // 1. Status is 'available' with no appointment
    // 2. Status is 'reserved' but by same session token (user refreshed page)
    // 3. Status is 'reserved' but reservation expired (> 10 minutes)
    // 4. Status is 'booked' but payment is pending AND booking is older than 10 minutes
    $slot_available = false;
    $already_reserved_by_me = false;
    
    if ($slot_info) {
        // Check if already reserved by this session
        if ($slot_info['status'] === 'reserved' && 
            $slot_info['notes'] === 'token:' . $reservation_token) {
            $slot_available = true;
            $already_reserved_by_me = true;
        }
        // Available slot
        elseif ($slot_info['status'] === 'available' && 
            (empty($slot_info['patient_id']) || $slot_info['patient_id'] == 0) &&
            (empty($slot_info['appointment_id']) || $slot_info['appointment_id'] == 0)) {
            $slot_available = true;
        }
        // Expired reservation by someone else (> 10 minutes)
        elseif ($slot_info['status'] === 'reserved' && 
                $slot_info['minutes_since_reserved'] >= 10) {
            $slot_available = true;
        }
        // Expired unpaid booking (> 10 minutes)
        elseif ($slot_info['status'] === 'booked' && 
                  $slot_info['payment_status'] !== 'paid' &&
                  $slot_info['minutes_since_booking'] >= 10) {
            $slot_available = true;
        }
    }
    
    if (!$slot_available) {
        $pdo->rollBack();
        $_SESSION['booking_error'] = 'This time slot is no longer available. It may have been reserved by another patient. Please select another slot.';
        header('Location: ' . url("available-slots?doctor_id=$doctor_id&date=$appointment_date"));
        exit;
    }
    
    // Reserve the slot immediately if not already reserved by this session
    if (!$already_reserved_by_me) {
        $can_reserve = false;
        
        // If slot is available or reserved (expired), we can reserve
        if ($slot_info['status'] === 'available' || 
            ($slot_info['status'] === 'reserved' && $slot_info['minutes_since_reserved'] >= 10)) {
            $can_reserve = true;
        }
        // If there was an expired unpaid booking, try to cancel it first
        elseif ($slot_info['status'] === 'booked' && $slot_info['appointment_id']) {
            // First check if appointment is already cancelled or unpaid
            $check_appt = $pdo->prepare("
                SELECT id, status, payment_status 
                FROM appointments 
                WHERE id = ? AND payment_status != 'paid'
            ");
            $check_appt->execute([$slot_info['appointment_id']]);
            $appt_info = $check_appt->fetch(PDO::FETCH_ASSOC);
            
            if ($appt_info) {
                // If appointment is already cancelled, we can take the slot
                if ($appt_info['status'] === 'cancelled') {
                    $can_reserve = true;
                } else {
                    // Try to cancel it
                    $cancel_stmt = $pdo->prepare("
                        UPDATE appointments SET status = 'cancelled', 
                               cancellation_reason = 'Payment timeout - slot released for new booking',
                               cancelled_at = NOW(),
                               updated_at = NOW()
                        WHERE id = ? AND payment_status != 'paid' AND status != 'cancelled'
                    ");
                    $cancel_stmt->execute([$slot_info['appointment_id']]);
                    
                    // Allow reservation if cancellation was successful
                    if ($cancel_stmt->rowCount() > 0) {
                        $can_reserve = true;
                    }
                }
            }
        }
        
        if (!$can_reserve) {
            $pdo->rollBack();
            $_SESSION['booking_error'] = 'This time slot has already been booked and paid for. Please select another slot.';
            header('Location: ' . url("available-slots?doctor_id=$doctor_id&date=$appointment_date"));
            exit;
        }
        
        // Reserve the slot with session token - only update if slot matches expected state
        $reserve_stmt = $pdo->prepare("
            UPDATE appointment_slots 
            SET status = 'reserved', 
                patient_id = NULL, 
                appointment_id = NULL,
                notes = ?,
                updated_at = NOW()
            WHERE id = ? AND (status = 'available' OR status = 'reserved' OR (status = 'booked' AND appointment_id = ?))
        ");
        $reserve_stmt->execute(['token:' . $reservation_token, $slot_id, $slot_info['appointment_id'] ?? 0]);
        
        if ($reserve_stmt->rowCount() == 0) {
            $pdo->rollBack();
            $_SESSION['booking_error'] = 'Unable to reserve this slot. It may have been taken by another user. Please select another slot.';
            header('Location: ' . url("available-slots?doctor_id=$doctor_id&date=$appointment_date"));
            exit;
        }
    }
    
    $pdo->commit();
    
    // Store slot_id in session for validation during appointment creation
    $_SESSION['reserved_slot_id'] = $slot_id;
    $_SESSION['reserved_slot_time'] = time();
    
    // Get doctor info
    $doctor_stmt = $pdo->prepare("
        SELECT e.id, e.salutation, e.first_name, e.last_name, e.full_name, e.position, e.profile_picture, 
               d.name as department_name, ms.name as specialization_name
        FROM employees e
        LEFT JOIN departments d ON e.department_id = d.id
        LEFT JOIN medical_specializations ms ON e.medical_specialization = ms.id
        WHERE e.id = ? AND e.status = 'active'
    ");
    $doctor_stmt->execute([$doctor_id]);
    $doctor = $doctor_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$doctor) {
        header('Location: ' . url('find-doctors'));
        exit;
    }
    
    // Get booking fee dynamically from doctor_service_fees, doctor_fees, or system_settings
    $booking_fee = getBookingFee($pdo, $doctor_id, 500.00);
    
} catch (Exception $e) {
    error_log("Error loading booking form: " . $e->getMessage());
    // Redirect to available slots if there's an error
    $_SESSION['booking_error'] = 'Unable to load booking form. Please try again.';
    header('Location: ' . url("available-slots?doctor_id=$doctor_id&date=$appointment_date"));
    exit;
}

// Safety check - ensure doctor data is loaded
if (!$doctor) {
    $_SESSION['booking_error'] = 'Doctor information not found.';
    header('Location: ' . url('find-doctors'));
    exit;
}

// Include header
include_once '../includes/header.php';
include_once '../includes/content_helper.php';

$doctor_name = $doctor ? ($doctor['full_name'] ?? $doctor['first_name'] . ' ' . $doctor['last_name']) : '';
// Remove duplicate "Dr." if already in name
$doctor_name = preg_replace('/^Dr\.\s*/i', '', $doctor_name);
$salutation = $doctor ? ($doctor['salutation'] ?? 'Dr.') : 'Dr.';

// Hero Section Configuration
$hero_config = [
    'badge_icon' => 'fas fa-user-check',
    'badge_text' => 'Step 2 of 3',
    'title' => 'Complete Your Booking',
    'subtitle' => 'Just a few more steps to confirm your appointment with ' . $salutation . ' ' . htmlspecialchars($doctor_name),
    'show_cta' => false
];

// Include Hero Component
include_once '../includes/components/hero-section.php';
?>

<!-- Booking CSS -->
<link rel="stylesheet" href="<?php echo asset('css/booking.php'); ?>?v=<?php echo time(); ?>">

<!-- Interactive Guide Styles -->
<style>
/* Guide Tooltip - positioned near elements */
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

/* Arrow pointing down */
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

/* Instruction bar highlight text */
.highlight-text {
    background: #23458b;
    color: white;
    padding: 2px 8px;
    border-radius: 4px;
    font-weight: 600;
}

/* Enhanced instruction bar */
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
}

.booking-instructions.step-complete {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    border-color: #b1dfbb;
}

.booking-instructions::before {
    content: '';
    position: absolute;
    left: 0; top: 0; bottom: 0;
    width: 4px;
    background: linear-gradient(180deg, #23458b, #4a7cc9);
}

.instruction-icon {
    background: #23458b;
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

@media (max-width: 768px) {
    .booking-instructions {
        padding: 12px 15px;
        flex-direction: column;
        text-align: center;
        gap: 10px;
    }
    .booking-instructions::before { display: none; }
    .instruction-icon { width: 40px; height: 40px; font-size: 16px; }
    .instruction-text { font-size: 14px; }
    .guide-tooltip {
        left: 15px !important;
        right: 15px !important;
        transform: none !important;
        white-space: normal;
    }
}
</style>

<section class="booking-page-content">
    <div class="container">
        <!-- Progress Stepper -->
        <?php $current_step = 2; include_once '../includes/components/booking-progress.php'; ?>
        
        <!-- Dynamic Instruction Banner -->
        <div class="booking-instructions mb-4" id="instructionBanner">
            <div class="instruction-icon" id="instructionIcon"><i class="fas fa-mobile-alt"></i></div>
            <div class="instruction-text" id="instructionText">
                <strong>Step 1:</strong> Enter your <span class="highlight-text">mobile number</span> to find or create your patient profile
            </div>
        </div>
        
        <div class="row">
            <!-- Left Column - Doctor Info (Sticky on Desktop) -->
            <div class="col-lg-4 mb-4">
                <div class="doctor-summary-card sticky-top" style="top: 20px;">
                    <!-- Doctor Photo -->
                    <div class="doctor-photo-section">
                        <?php if (!empty($doctor['profile_picture'])): ?>
                            <img src="<?php echo asset($doctor['profile_picture']); ?>" 
                                 alt="<?php echo $salutation . ' ' . htmlspecialchars($doctor_name); ?>">
                        <?php else: ?>
                            <i class="fas fa-user-md placeholder-icon"></i>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Doctor Details -->
                    <div class="doctor-details-section">
                        <h4 class="doctor-name-title"><?php echo $salutation . ' ' . htmlspecialchars($doctor_name); ?></h4>
                        <p class="doctor-specialty">
                            <?php echo htmlspecialchars($doctor['specialization_name'] ?? $doctor['position']); ?>
                        </p>
                        
                        <div class="doctor-info-item">
                            <i class="fas fa-building"></i>
                            <span><?php echo htmlspecialchars($doctor['department_name']); ?></span>
                        </div>
                        <div class="doctor-info-item">
                            <i class="fas fa-calendar"></i>
                            <span><?php echo date('M j, Y', strtotime($appointment_date)); ?></span>
                        </div>
                        <div class="doctor-info-item">
                            <i class="fas fa-clock"></i>
                            <span><?php echo htmlspecialchars($slot_time); ?></span>
                        </div>
                        
                        <!-- Booking Fee Card -->
                        <div class="fee-card mt-3">
                            <div class="fee-label">Booking Fee</div>
                            <div class="fee-amount">
                                Rs. <?php echo number_format($booking_fee, 2); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Right Column - Form Content -->
            <div class="col-lg-8">
                <div class="booking-card p-4">
                    <!-- Step 1: Phone Number -->
                    <div id="stepPhoneNumber" class="step-content">
                        <div class="step-instruction-card mb-4">
                            <div class="step-instruction-icon"><i class="fas fa-mobile-alt"></i></div>
                            <div class="step-instruction-content">
                                <h5>Enter Your Mobile Number</h5>
                                <p>We'll search for your existing patient record. If not found, you can register as a new patient.</p>
                            </div>
                        </div>
                        
                        <div class="row justify-content-center">
                            <div class="col-md-10 col-lg-8">
                                <div class="mb-4">
                                    <label for="phoneNumber" class="form-label">Mobile Number</label>
                                    <div class="input-group input-group-lg">
                                        <span class="input-group-text" style="background: var(--db-primary, #23458b); color: white; border-color: var(--db-primary, #23458b);">
                                            <i class="fas fa-phone"></i>
                                        </span>
                                        <input type="tel" class="form-control" id="phoneNumber" 
                                               placeholder="Enter 10-digit mobile number" 
                                               pattern="[0-9]{10}" maxlength="10" required>
                                    </div>
                                    <div class="form-text">We'll use this to look up your patient record or create a new one</div>
                                </div>
                                
                                <div class="d-grid">
                                    <button type="button" class="btn btn-primary-custom" onclick="lookupPatient()">
                                        <i class="fas fa-search me-2"></i>Continue
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 2: Patient Selection/Registration -->
                    <div id="stepPatient" class="step-content" style="display: none;">
                        
                        <!-- Existing patients list -->
                        <div id="existingPatientsContainer" style="display: none;">
                            <div class="step-instruction-card mb-4">
                                <div class="step-instruction-icon"><i class="fas fa-users"></i></div>
                                <div class="step-instruction-content">
                                    <h5>Select Your Profile</h5>
                                    <p>Tap on your profile below to continue to payment, or register as a new patient.</p>
                                </div>
                            </div>
                            <div id="patientsList"></div>
                            <div class="text-center mt-4">
                                <button type="button" class="btn btn-outline-custom" onclick="showRegistrationForm()">
                                    <i class="fas fa-user-plus me-2"></i>Register as New Patient Instead
                                </button>
                            </div>
                        </div>
                        
                        <!-- New patient registration form -->
                        <div id="registrationFormContainer" style="display: none;">
                            <div class="step-instruction-card mb-4">
                                <div class="step-instruction-icon"><i class="fas fa-user-plus"></i></div>
                                <div class="step-instruction-content">
                                    <h5>New Patient Registration</h5>
                                    <p>Please fill in the required details below. Fields marked with <span class="text-danger">*</span> are mandatory.</p>
                                </div>
                            </div>
                            
                            <form id="registrationForm" class="mobile-friendly-form">
                                <input type="hidden" id="patientPhone" name="phone">
                                
                                <!-- Name Row -->
                                <div class="row g-3 mb-3">
                                    <div class="col-4 col-md-2">
                                        <label for="title" class="form-label">Title</label>
                                        <select class="form-select form-select-lg" id="title" name="title">
                                            <option value="Mr">Mr</option>
                                            <option value="Mrs">Mrs</option>
                                            <option value="Ms">Ms</option>
                                            <option value="Dr">Dr</option>
                                        </select>
                                    </div>
                                    <div class="col-8 col-md-5">
                                        <label for="firstName" class="form-label">First Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control form-control-lg" id="firstName" name="first_name" placeholder="First name" required>
                                    </div>
                                    <div class="col-12 col-md-5">
                                        <label for="lastName" class="form-label">Last Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control form-control-lg" id="lastName" name="last_name" placeholder="Last name" required>
                                    </div>
                                </div>
                                
                                <!-- Gender & Age Row -->
                                <div class="row g-3 mb-3">
                                    <div class="col-6">
                                        <label for="gender" class="form-label">Gender <span class="text-danger">*</span></label>
                                        <select class="form-select form-select-lg" id="gender" name="gender" required>
                                            <option value="">Select</option>
                                            <option value="male">Male</option>
                                            <option value="female">Female</option>
                                            <option value="other">Other</option>
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <label for="age" class="form-label">Age <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control form-control-lg" id="age" name="age" min="0" max="150" placeholder="Years" required>
                                    </div>
                                </div>
                                
                                <!-- Phone -->
                                <div class="mb-3">
                                    <label for="registrationPhone" class="form-label">Phone Number <span class="text-danger">*</span></label>
                                    <input type="tel" class="form-control form-control-lg" id="registrationPhone" name="phone_number" placeholder="Enter phone number" required>
                                </div>
                                
                                <!-- Email (Optional) -->
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email <span class="text-muted">(Optional)</span></label>
                                    <input type="email" class="form-control form-control-lg" id="email" name="email" placeholder="example@email.com">
                                </div>
                                
                                <!-- Address (Optional) -->
                                <div class="mb-4">
                                    <label for="address" class="form-label">Address <span class="text-muted">(Optional)</span></label>
                                    <input type="text" class="form-control form-control-lg" id="address" name="address" placeholder="Your address">
                                </div>
                                
                                <!-- Hidden middle name -->
                                <input type="hidden" id="middleName" name="middle_name" value="">
                                
                                <!-- Action Buttons -->
                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-success-custom btn-lg">
                                        <i class="fas fa-check me-2"></i>Register & Continue
                                    </button>
                                    <button type="button" class="btn btn-outline-custom" onclick="goToStep(1)">
                                        <i class="fas fa-arrow-left me-2"></i>Back
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Step 3: Confirmation -->
                    <div id="stepConfirmation" class="step-content" style="display: none;">
                        <div class="text-center py-4">
                            <div class="spinner-border mb-3" style="width: 3rem; height: 3rem; color: var(--db-primary, #23458b);" role="status">
                                <span class="visually-hidden">Processing...</span>
                            </div>
                            <h5 style="color: var(--db-primary, #23458b);">Creating your appointment...</h5>
                            <p class="text-muted">Please wait while we process your booking.</p>
                        </div>
                    </div>

                </div><!-- /booking-card -->
            </div><!-- /col-lg-8 -->
        </div><!-- /row -->
    </div><!-- /container -->
</section>

<script>
const doctorId = <?php echo $doctor_id; ?>;
const appointmentDate = '<?php echo $appointment_date; ?>';
const slotId = <?php echo $slot_id; ?>;
const slotTime = '<?php echo htmlspecialchars($slot_time, ENT_QUOTES); ?>';
const bookingFee = <?php echo $booking_fee; ?>;
const csrfToken = '<?php echo $csrf_token; ?>';

let currentStep = 1;
let selectedPatientId = null;
let phoneNumber = '';
let isProcessing = false; // Prevent double submissions

function goToStep(step) {
    // Hide all steps
    document.querySelectorAll('.step-content').forEach(el => el.style.display = 'none');
    
    // Update step indicators
    document.querySelectorAll('.step-dot').forEach((el, index) => {
        el.classList.remove('active');
        if (index < step) {
            el.classList.add('active');
        }
    });
    
    // Show target step
    currentStep = step;
    if (step === 1) {
        document.getElementById('stepPhoneNumber').style.display = 'block';
    } else if (step === 2) {
        document.getElementById('stepPatient').style.display = 'block';
    } else if (step === 3) {
        document.getElementById('stepConfirmation').style.display = 'block';
    }
}

function lookupPatient() {
    if (isProcessing) return;
    
    const phone = document.getElementById('phoneNumber').value.trim();
    
    if (phone.length !== 10 || !/^\d{10}$/.test(phone)) {
        alert('Please enter a valid 10-digit phone number');
        return;
    }
    
    phoneNumber = phone;
    isProcessing = true;
    
    // Show loading state on button
    const lookupBtn = document.querySelector('#stepPhoneNumber button[onclick="lookupPatient()"]');
    const originalBtnHtml = lookupBtn.innerHTML;
    lookupBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Searching...';
    lookupBtn.disabled = true;
    
    // AJAX lookup with CSRF token
    fetch('<?php echo asset('ajax/lookup_patient.php'); ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken
        },
        body: JSON.stringify({phone: phone, csrf_token: csrfToken})
    })
    .then(response => response.json())
    .then(data => {
        isProcessing = false;
        lookupBtn.innerHTML = originalBtnHtml;
        lookupBtn.disabled = false;
        
        if (data.success && data.patients && data.patients.length > 0) {
            // Show existing patients
            displayPatients(data.patients);
        } else {
            // Show registration form
            showRegistrationForm();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        isProcessing = false;
        const lookupBtn = document.querySelector('#stepPhoneNumber button[onclick="lookupPatient()"]');
        lookupBtn.innerHTML = '<i class="fas fa-search me-2"></i>Find Patient';
        lookupBtn.disabled = false;
        showRegistrationForm();
    });
}

function displayPatients(patients) {
    const container = document.getElementById('patientsList');
    let html = '';
    
    patients.forEach(patient => {
        const genderDisplay = patient.gender ? patient.gender.charAt(0).toUpperCase() + patient.gender.slice(1) : 'N/A';
        const emailDisplay = patient.email ? patient.email : 'No email';
        
        html += `
            <div class="patient-select-card mb-3" onclick="selectAndConfirmPatient(${patient.id})">
                <div class="patient-select-header">
                    <div class="patient-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="patient-name-section">
                        <h6 class="patient-name">${patient.first_name} ${patient.last_name || ''}</h6>
                        <span class="patient-id-badge">ID: ${patient.patient_id || 'N/A'}</span>
                    </div>
                    <div class="patient-select-arrow">
                        <i class="fas fa-chevron-right"></i>
                    </div>
                </div>
                <div class="patient-select-details">
                    <div class="patient-detail-item">
                        <i class="fas fa-venus-mars"></i>
                        <span>${genderDisplay}</span>
                    </div>
                    <div class="patient-detail-item">
                        <i class="fas fa-envelope"></i>
                        <span>${emailDisplay}</span>
                    </div>
                </div>
            </div>
        `;
    });
    
    container.innerHTML = html;
    document.getElementById('existingPatientsContainer').style.display = 'block';
    document.getElementById('registrationFormContainer').style.display = 'none';
    goToStep(2);
    
    // Show patient selection guide
    setTimeout(() => {
        if (typeof showPatientGuide === 'function') showPatientGuide();
    }, 600);
}

function selectAndConfirmPatient(patientId) {
    if (isProcessing) return;
    
    // Add visual feedback to clicked card
    document.querySelectorAll('.patient-select-card').forEach(card => {
        card.style.pointerEvents = 'none';
        card.style.opacity = '0.6';
    });
    
    selectedPatientId = patientId;
    proceedToPayment();
}

function selectPatient(patientId, element) {
    // Legacy function - now using selectAndConfirmPatient
    selectedPatientId = patientId;
}

function showRegistrationForm() {
    const phoneInput = document.getElementById('registrationPhone');
    if (phoneInput && phoneNumber) {
        phoneInput.value = phoneNumber;
    }
    document.getElementById('patientPhone').value = phoneNumber;
    document.getElementById('existingPatientsContainer').style.display = 'none';
    document.getElementById('registrationFormContainer').style.display = 'block';
    goToStep(2);
    
    // Update step indicator and dismiss phone guide
    if (typeof updateFormStepIndicator === 'function') updateFormStepIndicator(2);
    if (typeof dismissFormGuide === 'function') dismissFormGuide('phoneGuide');
}

// Handle registration form submission
document.getElementById('registrationForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    if (isProcessing) return;
    isProcessing = true;
    
    const formData = new FormData(this);
    formData.append('action', 'register_patient');
    formData.append('csrf_token', csrfToken);
    
    // Show loading state
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Registering...';
    submitBtn.disabled = true;
    
    fetch('<?php echo asset('ajax/register_patient.php'); ?>', {
        method: 'POST',
        headers: {'X-CSRF-Token': csrfToken},
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            selectedPatientId = data.patient_id;
            proceedToPayment();
        } else {
            isProcessing = false;
            alert(data.message || 'Registration failed. Please try again.');
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    })
    .catch(error => {
        console.error('Registration error:', error);
        isProcessing = false;
        alert('Registration failed. Please try again.');
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    });
});

function proceedToPayment() {
    if (!selectedPatientId) {
        alert('Please select or register a patient first');
        return;
    }
    
    goToStep(3);
    
    // Create appointment with CSRF token
    const paymentData = {
        doctor_id: doctorId,
        patient_id: selectedPatientId,
        appointment_date: appointmentDate,
        slot_id: slotId,
        slot_time: slotTime,
        booking_fee: bookingFee,
        csrf_token: csrfToken
    };
    
    fetch('<?php echo asset('ajax/create_appointment.php'); ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken
        },
        body: JSON.stringify(paymentData)
    })
    .then(response => response.json())
    .then(data => {
        isProcessing = false;
        if (data.success) {
            // Redirect to payment page
            window.location.href = '<?php echo url('booking-payment'); ?>?appointment_id=' + data.appointment_id;
        } else if (data.redirect_to_slots) {
            // Missing or invalid slot - redirect back to slot selection
            alert(data.message || 'Please select a time slot first.');
            window.location.href = '<?php echo url('available-slots'); ?>?doctor_id=' + data.doctor_id + '&date=' + data.date;
        } else if (data.redirect_to_doctors) {
            // Missing required info - start over
            alert(data.message || 'Please start the booking process again.');
            window.location.href = '<?php echo url('find-doctors'); ?>';
        } else if (data.already_booked) {
            // Show already booked message with special styling
            showAlreadyBookedMessage(data.message);
        } else if (data.pending_payment && data.redirect_to_payment) {
            // Auto-redirect to existing payment page
            window.location.href = '<?php echo url('booking-payment'); ?>?appointment_id=' + data.existing_appointment_id;
        } else if (data.pending_payment) {
            // Show pending payment message - let user choose
            showPendingPaymentMessage(data.message, data.existing_appointment_id);
        } else {
            alert(data.message || 'Failed to create appointment. Please try again.');
            goToStep(2);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        isProcessing = false;
        alert('An error occurred. Please try again.');
        goToStep(2);
    });
}

// Show pending payment message
function showPendingPaymentMessage(message, appointmentId) {
    const contentArea = document.querySelector('.booking-card');
    contentArea.innerHTML = `
        <div class="text-center py-5">
            <div class="mb-4">
                <i class="fas fa-clock fa-4x" style="color: #ff9800;"></i>
            </div>
            <h3 class="mb-3" style="color: var(--db-primary, #23458b);">Payment Pending</h3>
            <p class="text-muted mb-4">${message}</p>
            <div class="d-flex justify-content-center gap-3 flex-wrap">
                <a href="<?php echo url('booking-payment'); ?>?appointment_id=${appointmentId}" class="btn btn-primary-custom">
                    <i class="fas fa-credit-card me-2"></i>Complete Payment
                </a>
                <a href="<?php echo url('find-doctors'); ?>" class="btn btn-outline-secondary">
                    <i class="fas fa-search me-2"></i>Find Other Doctors
                </a>
            </div>
        </div>
    `;
}

// Show already booked message
function showAlreadyBookedMessage(message) {
    const contentArea = document.querySelector('.booking-card');
    contentArea.innerHTML = `
        <div class="text-center py-5">
            <div class="mb-4">
                <i class="fas fa-calendar-check fa-4x" style="color: var(--db-secondary, #e63946);"></i>
            </div>
            <h3 class="mb-3" style="color: var(--db-primary, #23458b);">Already Booked!</h3>
            <p class="text-muted mb-4">${message}</p>
            <div class="d-flex justify-content-center gap-3 flex-wrap">
                <a href="<?php echo url('find-doctors'); ?>" class="btn btn-outline-primary">
                    <i class="fas fa-search me-2"></i>Find Other Doctors
                </a>
                <a href="<?php echo url('available-slots'); ?>?doctor_id=<?php echo $doctor_id; ?>" class="btn btn-primary-custom">
                    <i class="fas fa-calendar-alt me-2"></i>Choose Different Date
                </a>
            </div>
        </div>
    `;
}

// Release slot reservation when user leaves the page without completing booking
let bookingCompleted = false;

function releaseSlotReservation() {
    if (bookingCompleted) return;
    
    const data = JSON.stringify({ 
        slot_id: slotId, 
        csrf_token: csrfToken 
    });
    navigator.sendBeacon('<?php echo asset("ajax/release_slot_reservation.php"); ?>', data);
}

// Release slot on page unload (close tab, navigate away, etc.)
window.addEventListener('beforeunload', releaseSlotReservation);

// Mark as completed when proceeding to payment
const originalProceedToPayment = proceedToPayment;
proceedToPayment = function() {
    // Only mark as completed after successful appointment creation
    const origFetch = window.fetch;
    window.fetch = function(url, options) {
        return origFetch(url, options).then(response => {
            return response.clone().json().then(data => {
                if (data.success) {
                    bookingCompleted = true;
                }
                // Return original response for the actual handler
                return response;
            }).catch(() => response);
        });
    };
    originalProceedToPayment();
};

// Initialize
goToStep(1);

// ============================================
// INTERACTIVE GUIDE SYSTEM FOR BOOKING FORM
// ============================================
let guideDismissed = false;
let guideStep = 1;

// Show initial phone guide after page load
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(() => {
        showGuide(1);
    }, 800);
});

function showGuide(step) {
    if (guideDismissed) return;
    
    const phoneGuide = document.getElementById('phoneGuide');
    const patientGuide = document.getElementById('patientGuide');
    const payGuide = document.getElementById('payGuide');
    const banner = document.getElementById('instructionBanner');
    const bannerIcon = document.getElementById('instructionIcon');
    const bannerText = document.getElementById('instructionText');
    
    // Hide all guides first
    [phoneGuide, patientGuide, payGuide].forEach(g => { if(g) g.classList.remove('show'); });
    
    // Position and show appropriate guide
    if (step === 1 && phoneGuide) {
        const phoneInput = document.getElementById('phoneNumber');
        if (phoneInput) {
            const rect = phoneInput.getBoundingClientRect();
            phoneGuide.style.top = (rect.top - 45) + 'px';
            phoneGuide.style.left = (rect.left + rect.width/2) + 'px';
            phoneGuide.style.transform = 'translateX(-50%)';
            phoneGuide.classList.add('show');
        }
    } else if (step === 2 && patientGuide) {
        const patientsList = document.getElementById('patientsList');
        if (patientsList) {
            const rect = patientsList.getBoundingClientRect();
            patientGuide.style.top = (rect.top - 45) + 'px';
            patientGuide.style.left = (rect.left + rect.width/2) + 'px';
            patientGuide.style.transform = 'translateX(-50%)';
            patientGuide.classList.add('show');
        }
    } else if (step === 3 && payGuide) {
        const payBtn = document.querySelector('.btn-primary-custom[onclick*="proceedToPayment"]');
        if (payBtn) {
            const rect = payBtn.getBoundingClientRect();
            payGuide.style.top = (rect.top - 45) + 'px';
            payGuide.style.left = (rect.left + rect.width/2) + 'px';
            payGuide.style.transform = 'translateX(-50%)';
            payGuide.classList.add('show');
        }
    }
    
    // Update banner
    if (banner && bannerText) {
        if (step === 1) {
            bannerIcon.innerHTML = '<i class="fas fa-mobile-alt"></i>';
            bannerText.innerHTML = '<strong>Step 1:</strong> Enter your <span class="highlight-text">mobile number</span> to find or create your patient profile';
            banner.classList.remove('step-complete');
        } else if (step === 2) {
            bannerIcon.innerHTML = '<i class="fas fa-user"></i>';
            bannerText.innerHTML = '<strong>Step 2:</strong> Select your <span class="highlight-text">patient profile</span> or register as new';
            banner.classList.remove('step-complete');
        } else if (step === 3) {
            bannerIcon.innerHTML = '<i class="fas fa-credit-card"></i>';
            bannerText.innerHTML = '<strong>Step 3:</strong> Click <span class="highlight-text">Proceed to Payment</span> to complete booking';
            banner.classList.add('step-complete');
        }
    }
    
    guideStep = step;
}

function dismissGuide() {
    guideDismissed = true;
    document.querySelectorAll('.guide-tooltip').forEach(el => el.classList.remove('show'));
}

// Reposition guides on scroll
window.addEventListener('scroll', function() {
    if (!guideDismissed && guideStep <= 3) {
        showGuide(guideStep);
    }
});

// Hook into step changes
const originalGoToStep = typeof goToStep === 'function' ? goToStep : null;
if (originalGoToStep) {
    window.goToStep = function(step) {
        originalGoToStep(step);
        setTimeout(() => showGuide(step), 500);
    };
}
</script>

<!-- Guide Tooltips (positioned with JS) -->
<div class="guide-tooltip arrow-down" id="phoneGuide">
    <span class="guide-icon">📱</span>
    <span>Enter your mobile number</span>
    <button class="guide-dismiss" onclick="dismissGuide()"><i class="fas fa-times"></i></button>
</div>
<div class="guide-tooltip arrow-down" id="patientGuide">
    <span class="guide-icon">👤</span>
    <span>Select or add patient</span>
    <button class="guide-dismiss" onclick="dismissGuide()"><i class="fas fa-times"></i></button>
</div>
<div class="guide-tooltip arrow-down" id="payGuide">
    <span class="guide-icon">💳</span>
    <span>Click to proceed to payment</span>
    <button class="guide-dismiss" onclick="dismissGuide()"><i class="fas fa-times"></i></button>
</div>

<?php include_once '../includes/footer.php'; ?>
