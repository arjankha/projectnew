<?php
/**
 * Available Slots Page
 * Allows patients to select a date and time slot for appointment booking
 * Follows system design patterns and theme colors
 */

// Include initial setup first (handles all includes properly)
include_once '../includes/initial.php';

// Page specific variables
$current_page = 'book-appointment';
$page_title = 'Select Time Slot - ' . getSystemSetting('hospital_name', 'hospital', 'MediQ BNH Hospital');
$page_description = 'Choose your appointment date and time.';

// Initialize variables
$error_message = '';
// Check for booking-specific error messages
if (!empty($_SESSION['booking_error'])) {
    $error_message = $_SESSION['booking_error'];
    unset($_SESSION['booking_error']);
}
$doctor = null;
$booking_fee = 0; // Will be set dynamically
$available_dates = [];
$preselected_date = null;
$preselected_schedule_id = null;

// Include booking fee helper
require_once dirname(__DIR__, 2) . '/includes/helpers/booking_fee_helper.php';

try {
    $pdo = getDatabaseConnection();
    
    // Get doctor and schedule info from parameters
    $doctor_id = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : null;
    $schedule_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
    $preselected_date = isset($_GET['date']) ? $_GET['date'] : null;
    $preselected_schedule_id = isset($_GET['schedule_id']) ? (int)$_GET['schedule_id'] : null;
    
    if (!$doctor_id) {
        header('Location: ' . url('find-doctors'));
        exit;
    }
    
    // Get doctor info
    $doctor_stmt = $pdo->prepare("
        SELECT e.id, e.slug, e.salutation, e.first_name, e.last_name, e.full_name, e.position, e.profile_picture, 
               d.name as department_name, ms.name as specialization_name
        FROM employees e
        LEFT JOIN departments d ON e.department_id = d.id
        LEFT JOIN medical_specializations ms ON e.medical_specialization = ms.id
        WHERE e.id = ? AND e.status = 'active' AND e.is_doctor = 1
    ");
    $doctor_stmt->execute([$doctor_id]);
    $doctor = $doctor_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$doctor) {
        header('Location: ' . url('find-doctors'));
        exit;
    }
    
    // Get booking fee dynamically from doctor_service_fees, doctor_fees, or system_settings
    $booking_fee = getBookingFee($pdo, $doctor_id, 500.00);
    
    // Get available dates (next 30 days with schedules, respecting booking close date/time)
    // Include: available slots, expired reservations, unpaid bookings older than 10 minutes
    // Exclude: active reservations (< 10 min), paid appointments, pending payments (< 10 min)
    $available_dates = [];
    try {
        $dates_stmt = $pdo->prepare("
            SELECT DISTINCT aps.slot_date 
            FROM appointment_slots aps
            INNER JOIN doctor_schedules ds ON aps.schedule_id = ds.id
            LEFT JOIN appointments a ON a.slot_id = aps.id AND a.status NOT IN ('cancelled', 'no_show')
            WHERE aps.doctor_id = ? 
            AND aps.slot_date >= CURDATE() 
            AND aps.slot_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
            AND ds.status = 'active'
            AND (
                ds.booking_close_date IS NULL 
                OR ds.booking_close_time IS NULL 
                OR TIMESTAMP(ds.booking_close_date, ds.booking_close_time) > NOW()
            )
            AND (
                -- Slot is available (no reservation, no appointment)
                (aps.status = 'available' AND a.id IS NULL)
                OR 
                -- Slot is reserved but reservation expired (> 10 minutes)
                (aps.status = 'reserved' AND aps.updated_at < DATE_SUB(NOW(), INTERVAL 10 MINUTE) AND a.id IS NULL)
                OR 
                -- Appointment exists but unpaid and expired (> 10 minutes)
                (a.id IS NOT NULL AND a.payment_status != 'paid' AND a.created_at < DATE_SUB(NOW(), INTERVAL 10 MINUTE))
            )
            ORDER BY aps.slot_date
        ");
        $dates_stmt->execute([$doctor_id]);
        while ($row = $dates_stmt->fetch(PDO::FETCH_ASSOC)) {
            $available_dates[] = $row['slot_date'];
        }
    } catch (Exception $e) {
        error_log("Error fetching dates: " . $e->getMessage());
    }
    
} catch (Exception $e) {
    error_log("Error loading slots page: " . $e->getMessage());
    $error_message = "Unable to load doctor information.";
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
    'badge_icon' => 'fas fa-calendar-check',
    'badge_text' => 'Step 1 of 3',
    'title' => 'Select Your Appointment Time',
    'subtitle' => 'Choose a convenient date and time slot for your consultation with ' . $salutation . ' ' . htmlspecialchars($doctor_name),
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
    transition: all 0.3s ease;
    overflow: hidden;
}

.booking-instructions.step-complete {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    border-color: #b1dfbb;
}

.booking-instructions::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: linear-gradient(180deg, #23458b, #4a7cc9);
}

.instruction-icon {
    background: #23458b;
    color: white;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
    animation: iconPulse 2s ease-in-out infinite;
}

@keyframes iconPulse {
    0%, 100% { box-shadow: 0 0 0 0 rgba(35, 69, 139, 0.4); }
    50% { box-shadow: 0 0 0 10px rgba(35, 69, 139, 0); }
}

.instruction-text {
    flex: 1;
    color: #1a3366;
    font-size: 15px;
}

.instruction-steps {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}

.instruction-step {
    display: flex;
    align-items: center;
    gap: 8px;
}

.step-number {
    background: #23458b;
    color: white;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: 700;
}

.step-number.completed {
    background: #28a745;
}

.step-arrow {
    color: #23458b;
    font-size: 12px;
}

/* Mobile floating guide button */
.mobile-guide-btn {
    display: none;
    position: fixed;
    bottom: 20px;
    right: 20px;
    background: linear-gradient(135deg, #23458b, #1a3366);
    color: white;
    border: none;
    width: 56px;
    height: 56px;
    border-radius: 50%;
    font-size: 24px;
    box-shadow: 0 4px 15px rgba(35, 69, 139, 0.4);
    z-index: 999;
    cursor: pointer;
    animation: floatBtn 3s ease-in-out infinite;
}

@keyframes floatBtn {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-8px); }
}

@media (max-width: 768px) {
    .mobile-guide-btn {
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    /* Mobile: Show guide popup prominently */
    .guide-popup {
        bottom: 15px !important;
        left: 15px !important;
        right: 15px !important;
        transform: none !important;
        max-width: none;
        padding: 12px 16px;
        font-size: 14px;
        border-radius: 16px;
        gap: 10px;
    }
    
    .guide-popup .guide-icon {
        font-size: 20px;
    }
    
    .guide-popup .guide-dismiss {
        width: 24px;
        height: 24px;
    }
    
    /* Mobile: Instruction banner adjustments */
    .booking-instructions {
        padding: 12px 15px;
        flex-direction: column;
        text-align: center;
        gap: 10px;
    }
    
    .booking-instructions::before {
        display: none;
    }
    
    .instruction-icon {
        width: 40px;
        height: 40px;
        font-size: 16px;
    }
    
    .instruction-text {
        font-size: 14px;
        line-height: 1.5;
    }
    
    .highlight-text {
        padding: 1px 6px;
        font-size: 13px;
    }
    
    .instruction-steps {
        flex-direction: column;
        gap: 8px;
    }
    
    .guide-tooltip {
        max-width: 220px;
        font-size: 13px;
        padding: 10px 14px;
    }
}
</style>

<section class="slots-page-content">
    <div class="container">
        <!-- Progress Stepper -->
        <?php $current_step = 1; include_once '../includes/components/booking-progress.php'; ?>
        
        <!-- Dynamic Instruction Banner -->
        <div class="booking-instructions mb-3" id="instructionBanner">
            <div class="instruction-icon" id="instructionIcon"><i class="fas fa-hand-pointer"></i></div>
            <div class="instruction-text" id="instructionText">
                <strong>Step 1:</strong> Tap on a <span class="highlight-text">date</span> below to select your appointment day
            </div>
        </div>
        
        <div class="row">
            <!-- Left Column - Doctor Info -->
            <div class="col-lg-4 mb-4">
                <div class="doctor-summary-card">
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
                            <i class="fas fa-clock"></i>
                            <span>Consultation Duration: 15-20 mins</span>
                        </div>
                        
                        <!-- Booking Fee Card -->
                        <div class="fee-card mt-4">
                            <div class="fee-label">Booking Fee</div>
                            <div class="fee-amount">
                                Rs. <?php echo number_format($booking_fee, 2); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Right Column - Date & Slot Selection -->
            <div class="col-lg-8">
                <!-- Date Selection Card -->
                <div class="selection-card mb-4">
                    <div class="selection-card-header">
                        <h5 class="section-title">
                            <i class="fas fa-calendar-alt"></i>Select Date
                        </h5>
                        <span class="selected-info" id="selectedDateDisplay">
                            <i class="fas fa-check-circle me-1"></i><?php echo date('D, M j', strtotime($schedule_date)); ?>
                        </span>
                    </div>
                    <div class="selection-card-body">
                        <?php if (!empty($available_dates)): ?>
                        <div class="date-scroll-container" id="dateSelector">
                            <?php foreach (array_slice($available_dates, 0, 14) as $date): ?>
                            <button type="button" class="date-btn <?php echo ($date == $schedule_date) ? 'selected' : ''; ?>" 
                                    data-date="<?php echo $date; ?>" onclick="selectDate('<?php echo $date; ?>', this)">
                                <div class="day-name"><?php echo date('D', strtotime($date)); ?></div>
                                <div class="day-num"><?php echo date('d', strtotime($date)); ?></div>
                                <div class="month-name"><?php echo date('M', strtotime($date)); ?></div>
                            </button>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <div class="no-data-message">
                            <i class="fas fa-calendar-times fa-3x"></i>
                            <h6>No Available Dates</h6>
                            <p class="text-muted mb-0">This doctor doesn't have any available slots in the next 30 days.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Time Slots Card -->
                <?php if (!empty($available_dates)): ?>
                <div class="selection-card">
                    <div class="selection-card-header">
                        <h5 class="section-title">
                            <i class="fas fa-clock"></i>Available Time Slots
                        </h5>
                    </div>
                    <div class="selection-card-body">
                        <div id="timeSlotsContainer">
                            <div class="text-center py-5">
                                <div class="spinner-border mb-3" style="width: 3rem; height: 3rem; color: var(--db-primary, #23458b);" role="status">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                                <p class="text-muted">Loading available time slots...</p>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<script>
const doctorId = <?php echo $doctor_id; ?>;
let appointmentDate = '<?php echo $schedule_date; ?>';
let selectedSlotId = null;
let selectedSlotTime = null;

// ============================================
// INTERACTIVE GUIDE SYSTEM
// ============================================
let guideStep = 1;
let guideDismissed = false;

function showGuide(step) {
    if (guideDismissed) return;
    
    const dateGuide = document.getElementById('dateGuide');
    const slotGuide = document.getElementById('slotGuide');
    const banner = document.getElementById('instructionBanner');
    const bannerIcon = document.getElementById('instructionIcon');
    const bannerText = document.getElementById('instructionText');
    
    // Hide all guides first
    if (dateGuide) dateGuide.classList.remove('show');
    if (slotGuide) slotGuide.classList.remove('show');
    
    // Position and show appropriate guide (fixed position = viewport coordinates)
    if (step === 1 && dateGuide) {
        const dateSelector = document.getElementById('dateSelector');
        if (dateSelector) {
            const rect = dateSelector.getBoundingClientRect();
            dateGuide.style.top = (rect.top - 45) + 'px';
            dateGuide.style.left = (rect.left + rect.width/2) + 'px';
            dateGuide.style.transform = 'translateX(-50%)';
            dateGuide.classList.add('show');
        }
    } else if (step === 2 && slotGuide) {
        const slotsContainer = document.getElementById('timeSlotsContainer');
        if (slotsContainer) {
            const rect = slotsContainer.getBoundingClientRect();
            slotGuide.style.top = (rect.top - 45) + 'px';
            slotGuide.style.left = (rect.left + rect.width/2) + 'px';
            slotGuide.style.transform = 'translateX(-50%)';
            slotGuide.classList.add('show');
        }
    }
    
    // Update banner
    if (banner && bannerText) {
        if (step === 1) {
            bannerIcon.innerHTML = '<i class="fas fa-hand-pointer"></i>';
            bannerText.innerHTML = '<strong>Step 1:</strong> Tap on a <span class="highlight-text">date</span> below to select your appointment day';
            banner.classList.remove('step-complete');
        } else if (step === 2) {
            bannerIcon.innerHTML = '<i class="fas fa-clock"></i>';
            bannerText.innerHTML = '<strong>Step 2:</strong> Great! Now tap on a <span class="highlight-text">time slot</span> that works for you';
            banner.classList.remove('step-complete');
        } else if (step === 3) {
            bannerIcon.innerHTML = '<i class="fas fa-check-circle"></i>';
            bannerText.innerHTML = '<strong>Step 3:</strong> Perfect! Click the <span class="highlight-text">Continue</span> button to proceed';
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
    if (!guideDismissed && guideStep <= 2) {
        showGuide(guideStep);
    }
});

// Load slots on page load
document.addEventListener('DOMContentLoaded', function() {
    <?php if (!empty($available_dates)): ?>
    loadAvailableSlots();
    // Show initial guide after a short delay
    setTimeout(() => {
        showGuide(1);
    }, 800);
    <?php endif; ?>
});

function selectDate(date, element) {
    // Update selected date
    appointmentDate = date;
    
    // Update UI
    document.querySelectorAll('.date-btn').forEach(btn => btn.classList.remove('selected'));
    element.classList.add('selected');
    
    // Update date display badge
    const dateObj = new Date(date + 'T00:00:00');
    const options = { weekday: 'short', month: 'short', day: 'numeric' };
    document.getElementById('selectedDateDisplay').innerHTML = '<i class="fas fa-check-circle me-1"></i>' + dateObj.toLocaleDateString('en-US', options);
    
    // Clear slot selection
    selectedSlotId = null;
    selectedSlotTime = null;
    
    // Load new slots
    loadAvailableSlots();
    
    // Update guide to step 2
    setTimeout(() => {
        showGuide(2);
    }, 600);
}

function loadAvailableSlots() {
    const container = document.getElementById('timeSlotsContainer');
    container.innerHTML = `
        <div class="text-center py-5">
            <div class="spinner-border mb-3" style="width: 3rem; height: 3rem; color: var(--db-primary, #23458b);" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="text-muted">Loading available time slots...</p>
        </div>
    `;
    
    fetch(`<?php echo asset('ajax/get_available_slots.php'); ?>?doctor_id=${doctorId}&appointment_date=${appointmentDate}`)
    .then(response => response.json())
    .then(data => {
        if (data.success && data.slot_groups && data.slot_groups.length > 0) {
            let html = '';
            
            data.slot_groups.forEach(function(group) {
                html += `
                    <div class="appointment-type-section">
                        <div class="type-header">
                            <h6><i class="fas fa-stethoscope me-2"></i>${group.type_name}</h6>
                            <span class="slot-count">${group.slots.length} slots</span>
                        </div>
                        <div class="slots-grid">
                `;
                
                group.slots.forEach(function(slot) {
                    html += `
                        <button type="button" class="slot-btn" 
                                data-slot-id="${slot.id}"
                                data-slot-time="${slot.slot_time}"
                                onclick="selectSlot(this, ${slot.id}, '${slot.slot_time}')">
                            ${slot.slot_time}
                        </button>
                    `;
                });
                
                html += `
                        </div>
                    </div>
                `;
            });
            
            html += `
                <div class="text-center mt-4 pt-4" style="border-top: 1px solid #f0f0f0;">
                    <a href="<?php echo url('doctor/' . (!empty($doctor['slug']) ? $doctor['slug'] : $doctor_id)); ?>" class="btn btn-outline-custom me-2">
                        <i class="fas fa-arrow-left"></i>Back
                    </a>
                    <button type="button" id="continueBtn" class="btn btn-primary-custom" disabled onclick="proceedToBooking()">
                        Continue<i class="fas fa-arrow-right ms-2"></i>
                    </button>
                </div>
            `;
            
            container.innerHTML = html;
        } else {
            container.innerHTML = `
                <div class="no-data-message py-5">
                    <i class="fas fa-calendar-times fa-4x mb-3"></i>
                    <h5 class="mb-3">No Available Slots</h5>
                    <p class="text-muted mb-4">There are no available time slots for this date. Please select another date.</p>
                </div>
            `;
        }
    })
    .catch(error => {
        console.error('Error loading time slots:', error);
        container.innerHTML = `
            <div class="no-data-message py-5">
                <i class="fas fa-exclamation-triangle fa-4x mb-3"></i>
                <h5 class="mb-3">Error Loading Slots</h5>
                <p class="text-muted mb-4">Unable to load time slots. Please try again later.</p>
            </div>
        `;
    });
}

function selectSlot(element, slotId, slotTime) {
    // Remove selection from all slots
    document.querySelectorAll('.slot-btn').forEach(btn => {
        btn.classList.remove('selected');
    });
    
    // Highlight selected slot
    element.classList.add('selected');
    
    // Store values
    selectedSlotId = slotId;
    selectedSlotTime = slotTime;
    
    // Enable continue button
    const continueBtn = document.getElementById('continueBtn');
    continueBtn.disabled = false;
    
    // Update guide to step 3
    setTimeout(() => {
        showGuide(3);
        // Scroll to continue button
        continueBtn.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }, 300);
}

function proceedToBooking() {
    if (!selectedSlotId || !selectedSlotTime) {
        alert('Please select a time slot');
        return;
    }
    
    // Redirect to booking form
    window.location.href = `<?php echo url('booking-form'); ?>?doctor_id=${doctorId}&date=${appointmentDate}&slot_id=${selectedSlotId}&time=${encodeURIComponent(selectedSlotTime)}`;
}
</script>

<!-- Guide Tooltips (positioned with JS) -->
<div class="guide-tooltip arrow-down" id="dateGuide">
    <span class="guide-icon">👇</span>
    <span>Tap a date below</span>
    <button class="guide-dismiss" onclick="dismissGuide()"><i class="fas fa-times"></i></button>
</div>
<div class="guide-tooltip arrow-down" id="slotGuide">
    <span class="guide-icon">👇</span>
    <span>Now pick a time</span>
    <button class="guide-dismiss" onclick="dismissGuide()"><i class="fas fa-times"></i></button>
</div>

<?php include_once '../includes/footer.php'; ?>
