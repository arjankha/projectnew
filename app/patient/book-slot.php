<?php
/**
 * Patient App - Book Appointment Slot
 * Since patient is logged in, skip phone/details entry
 * Uses same API as website but simplified flow
 */
require_once __DIR__ . "/../includes/session-init.php";
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/settings_helper.php';
require_once __DIR__ . '/../../includes/helpers/booking_fee_helper.php';
require_once __DIR__ . '/../../includes/core/security.php';

if (!isset($_SESSION['patient_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$doctor_id = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 0;
if (!$doctor_id) {
    header('Location: doctors.php');
    exit;
}

$pdo = getDatabaseConnection();
$primaryColor = getSetting('primary_color', '#0f477c');
$patientId = $_SESSION['patient_id'];
$patientName = $_SESSION['patient_name'] ?? 'Patient';

// Get patient details
$patient = null;
try {
    $stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
    $stmt->execute([$patientId]);
    $patient = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Get doctor info
$doctor = null;
try {
    $stmt = $pdo->prepare("
        SELECT e.*, d.name as department_name,
               GROUP_CONCAT(DISTINCT ms.name SEPARATOR ', ') as specializations
        FROM employees e
        LEFT JOIN departments d ON e.department_id = d.id
        LEFT JOIN medical_specializations ms ON FIND_IN_SET(ms.id, e.medical_specialization) > 0
        WHERE e.id = ? AND e.is_doctor = 1 AND e.employment_status IN ('active', 'probation')
        GROUP BY e.id
    ");
    $stmt->execute([$doctor_id]);
    $doctor = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

if (!$doctor) {
    header('Location: doctors.php');
    exit;
}

// Get booking fee
$booking_fee = getBookingFee($pdo, $doctor_id, 500.00);

// Get available dates (next 30 days with slots)
$available_dates = [];
try {
    $dates_stmt = $pdo->prepare("
        SELECT DISTINCT aps.slot_date 
        FROM appointment_slots aps
        INNER JOIN doctor_schedules ds ON aps.schedule_id = ds.id
        LEFT JOIN appointments a ON aps.appointment_id = a.id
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
            (aps.status = 'available' AND (aps.patient_id IS NULL OR aps.patient_id = 0))
            OR 
            (aps.status = 'reserved' AND aps.updated_at < DATE_SUB(NOW(), INTERVAL 10 MINUTE))
            OR 
            (aps.status = 'booked' AND a.payment_status != 'paid' AND a.created_at < DATE_SUB(NOW(), INTERVAL 10 MINUTE))
            OR
            (aps.status = 'booked' AND a.status = 'cancelled')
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

$salutation = $doctor['salutation'] ?? '';
$full_name = $doctor['full_name'] ?: ($doctor['first_name'] . ' ' . $doctor['last_name']);
$doctor_name = ($salutation ? $salutation . ' ' : '') . $full_name;
$profile_image = !empty($doctor['profile_picture']) ? '../../' . $doctor['profile_picture'] : '';

// Generate CSRF token
$csrf_token = generateCSRFToken();

// Generate slot reservation token for this session (matches website logic)
if (!isset($_SESSION['slot_reservation_token'])) {
    $_SESSION['slot_reservation_token'] = bin2hex(random_bytes(16));
}

$pageTitle = "Book Appointment";
$activePage = "";
?>
<?php include __DIR__ . '/../includes/app-header.php'; ?>
<body>
    <header class="page-header">
        <div class="header-top">
            <a href="doctor-details.php?id=<?= $doctor_id ?>" class="header-back"><i class="bi bi-arrow-left"></i></a>
            <h1 class="header-title">Book Appointment</h1>
            <div class="header-action" style="visibility: hidden;"><i class="bi bi-plus"></i></div>
        </div>
    </header>
    
    <div class="content-container">
        <!-- Doctor Card -->
        <div class="doctor-card compact">
            <div class="doctor-avatar">
                <?php if ($profile_image): ?>
                    <img src="<?= htmlspecialchars($profile_image) ?>" alt="">
                <?php else: ?>
                    <i class="bi bi-person-fill"></i>
                <?php endif; ?>
            </div>
            <div class="doctor-info">
                <h3 class="doctor-name"><?= htmlspecialchars($doctor_name) ?></h3>
                <p class="doctor-specialty"><?= htmlspecialchars($doctor['specializations'] ?? $doctor['position'] ?? 'Doctor') ?></p>
                <div class="doctor-dept">
                    <i class="bi bi-hospital"></i>
                    <span><?= htmlspecialchars($doctor['department_name'] ?: 'General') ?></span>
                </div>
            </div>
        </div>
        
        <!-- Booking Fee Card -->
        <div class="fee-card">
            <div>
                <div class="fee-label">Booking Fee</div>
                <div class="fee-amount">Rs. <?= number_format($booking_fee, 2) ?></div>
            </div>
            <i class="bi bi-credit-card-2-front fee-icon"></i>
        </div>
        
        <!-- Patient Info Card -->
        <div class="section-card">
            <div class="section-title">
                <i class="bi bi-person-check"></i>
                Booking As
            </div>
            <div class="patient-info">
                <div class="patient-avatar">
                    <i class="bi bi-person-fill"></i>
                </div>
                <div>
                    <div class="patient-name"><?= htmlspecialchars($patient['first_name'] . ' ' . ($patient['last_name'] ?? '')) ?></div>
                    <div class="patient-details">
                        <?= htmlspecialchars($patient['phone'] ?? '') ?>
                        <?php if (!empty($patient['patient_id'])): ?>
                         • ID: <?= htmlspecialchars($patient['patient_id']) ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Date Selection -->
        <div class="section-card">
            <div class="section-title">
                <i class="bi bi-calendar-event"></i>
                Select Date
            </div>
            <?php if (!empty($available_dates)): ?>
            <div class="date-scroll">
                <?php foreach (array_slice($available_dates, 0, 14) as $index => $date): ?>
                <div class="date-item <?= $index === 0 ? 'selected' : '' ?>" data-date="<?= $date ?>">
                    <span class="date-day"><?= date('D', strtotime($date)) ?></span>
                    <span class="date-num"><?= date('d', strtotime($date)) ?></span>
                    <span class="date-month"><?= date('M', strtotime($date)) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="no-slots">
                <i class="bi bi-calendar-x"></i>
                <p>No available dates in the next 30 days</p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Time Slots -->
        <?php if (!empty($available_dates)): ?>
        <div class="section-card">
            <div class="section-title">
                <i class="bi bi-clock"></i>
                Select Time
            </div>
            <div id="slotsContainer">
                <div class="loading-spinner">
                    <div class="spinner"></div>
                    <p>Loading slots...</p>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Confirm Button -->
        <?php if (!empty($available_dates)): ?>
        <div class="sticky-book">
            <button type="button" class="book-btn" id="confirmBtn" disabled>
                <i class="bi bi-check-circle"></i>
                Confirm Booking
            </button>
        </div>
        <?php endif; ?>
    </div>
    
    <script>
    const doctorId = <?= $doctor_id ?>;
    const patientId = <?= $patientId ?>;
    const bookingFee = <?= $booking_fee ?>;
    const csrfToken = '<?= $csrf_token ?>';
    
    let selectedDate = '<?= $available_dates[0] ?? '' ?>';
    let selectedSlotId = null;
    let selectedSlotTime = null;
    let isProcessing = false;
    
    // Date selection
    document.querySelectorAll('.date-item').forEach(item => {
        item.addEventListener('click', function() {
            document.querySelectorAll('.date-item').forEach(d => d.classList.remove('selected'));
            this.classList.add('selected');
            selectedDate = this.dataset.date;
            selectedSlotId = null;
            selectedSlotTime = null;
            document.getElementById('confirmBtn').disabled = true;
            loadSlots();
        });
    });
    
    // Load slots on page load
    if (selectedDate) {
        loadSlots();
    }
    
    function loadSlots() {
        const container = document.getElementById('slotsContainer');
        container.innerHTML = '<div class="loading-spinner"><div class="spinner"></div><p>Loading slots...</p></div>';
        
        fetch(`../../public/ajax/get_available_slots.php?doctor_id=${doctorId}&appointment_date=${selectedDate}`)
        .then(r => r.json())
        .then(data => {
            if (data.success && data.slot_groups && data.slot_groups.length > 0) {
                let html = '';
                data.slot_groups.forEach(group => {
                    html += `
                        <div class="slot-group">
                            <div class="slot-group-title">
                                <i class="bi bi-stethoscope"></i>
                                ${group.type_name} (${group.slots.length} slots)
                            </div>
                            <div class="slots-grid">
                    `;
                    group.slots.forEach(slot => {
                        html += `
                            <button type="button" class="slot-btn" 
                                    data-slot-id="${slot.id}" 
                                    data-slot-time="${slot.slot_time}"
                                    onclick="selectSlot(this)">
                                ${slot.slot_time}
                            </button>
                        `;
                    });
                    html += '</div></div>';
                });
                container.innerHTML = html;
            } else {
                container.innerHTML = `
                    <div class="no-slots">
                        <i class="bi bi-calendar-x"></i>
                        <p>No available slots for this date</p>
                    </div>
                `;
            }
        })
        .catch(err => {
            console.error(err);
            container.innerHTML = '<div class="no-slots"><i class="bi bi-exclamation-triangle"></i><p>Failed to load slots</p></div>';
        });
    }
    
    function selectSlot(el) {
        document.querySelectorAll('.slot-btn').forEach(btn => btn.classList.remove('selected'));
        el.classList.add('selected');
        selectedSlotId = el.dataset.slotId;
        selectedSlotTime = el.dataset.slotTime;
        document.getElementById('confirmBtn').disabled = false;
    }
    
    // Confirm booking
    document.getElementById('confirmBtn')?.addEventListener('click', function() {
        if (isProcessing || !selectedSlotId || !selectedSlotTime) return;
        
        isProcessing = true;
        
        // Show processing overlay
        const overlay = document.createElement('div');
        overlay.className = 'processing-overlay';
        overlay.innerHTML = `
            <div class="spinner"></div>
            <h3>Creating Appointment</h3>
            <p>Please wait...</p>
        `;
        document.body.appendChild(overlay);
        
        // Create appointment directly since patient is logged in
        fetch('../../public/ajax/create_appointment.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },
            body: JSON.stringify({
                doctor_id: doctorId,
                patient_id: patientId,
                appointment_date: selectedDate,
                slot_id: selectedSlotId,
                slot_time: selectedSlotTime,
                booking_fee: bookingFee,
                csrf_token: csrfToken
            })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                // Redirect to payment page
                window.location.href = `booking-payment.php?appointment_id=${data.appointment_id}`;
            } else if (data.redirect_to_payment && data.existing_appointment_id) {
                // Already has pending appointment, redirect to payment
                window.location.href = `booking-payment.php?appointment_id=${data.existing_appointment_id}`;
            } else {
                isProcessing = false;
                overlay.remove();
                showAlertModal(data.message || 'Failed to create appointment', 'Booking Failed', 'warning');
                
                if (data.redirect_to_slots) {
                    loadSlots();
                }
            }
        })
        .catch(err => {
            console.error(err);
            isProcessing = false;
            overlay.remove();
            showAlertModal('An error occurred. Please try again.', 'Error', 'error');
        });
    });
    </script>
    
    <?php include __DIR__ . '/../includes/bottom-nav.php'; ?>
</body>
</html>
