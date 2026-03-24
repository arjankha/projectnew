<?php
/**
 * Patient App - Doctor Details with Inline Booking
 * Combined profile view and appointment booking in one page
 */
require_once __DIR__ . "/../includes/session-init.php";
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/settings_helper.php';
require_once __DIR__ . '/../../includes/helpers/booking_fee_helper.php';
require_once __DIR__ . '/../../includes/core/security.php';
require_once __DIR__ . '/../includes/department-icons.php';

if (!isset($_SESSION['patient_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$doctor_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$doctor_id) {
    header('Location: doctors.php');
    exit;
}

$pdo = getDatabaseConnection();
$primaryColor = getSetting('primary_color', '#0f477c');
$patientId = $_SESSION['patient_id'];

// Default tab
$activeTab = isset($_GET['tab']) && $_GET['tab'] === 'book' ? 'book' : 'profile';

$doctor = null;
$patient = null;
$education = [];
$specialties = [];
$available_dates = [];

try {
    // Get doctor info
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
    
    if (!$doctor) {
        header('Location: doctors.php');
        exit;
    }
    
    // Get patient info
    $stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
    $stmt->execute([$patientId]);
    $patient = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Specializations
    if (!empty($doctor['specializations'])) {
        $specialties = array_map('trim', explode(',', $doctor['specializations']));
    }
    
    // Education
    try {
        $stmt = $pdo->prepare("SELECT * FROM employee_education WHERE employee_id = ? ORDER BY completion_year DESC");
        $stmt->execute([$doctor_id]);
        $education = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}
    
    // Available dates for booking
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
            OR (aps.status = 'reserved' AND aps.updated_at < DATE_SUB(NOW(), INTERVAL 10 MINUTE))
            OR (aps.status = 'booked' AND a.payment_status != 'paid' AND a.created_at < DATE_SUB(NOW(), INTERVAL 10 MINUTE))
            OR (aps.status = 'booked' AND a.status = 'cancelled')
        )
        ORDER BY aps.slot_date
    ");
    $dates_stmt->execute([$doctor_id]);
    while ($row = $dates_stmt->fetch(PDO::FETCH_ASSOC)) {
        $available_dates[] = $row['slot_date'];
    }
    
} catch (Exception $e) {
    header('Location: doctors.php');
    exit;
}

// Doctor info
$salutation = $doctor['salutation'] ?? '';
$full_name = $doctor['full_name'] ?: ($doctor['first_name'] . ' ' . $doctor['last_name']);
$doctor_name = ($salutation ? $salutation . ' ' : '') . $full_name;
$profile_image = !empty($doctor['profile_picture']) ? '../../' . $doctor['profile_picture'] : '';
$isAvailable = count($available_dates) > 0;

// Booking fee
$booking_fee = getBookingFee($pdo, $doctor_id, 500.00);

// CSRF token
$csrf_token = generateCSRFToken();

// Slot reservation token
if (!isset($_SESSION['slot_reservation_token'])) {
    $_SESSION['slot_reservation_token'] = bin2hex(random_bytes(16));
}

$pageTitle = $doctor_name;
$activePage = "";
?>
<?php include __DIR__ . '/../includes/app-header.php'; ?>
<body>
    <header class="page-header">
        <div class="header-top">
            <a href="doctors.php" class="header-back"><i class="bi bi-arrow-left"></i></a>
            <h1 class="header-title">Doctor Profile</h1>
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
                <p class="doctor-specialty"><?= htmlspecialchars($specialties[0] ?? ($doctor['position'] ?? 'Doctor')) ?></p>
                <div class="doctor-dept">
                    <i class="bi <?= getDepartmentIcon($doctor['department_name'] ?? '') ?>"></i>
                    <span><?= htmlspecialchars($doctor['department_name'] ?: 'General') ?></span>
                </div>
                <span class="doctor-status <?= $isAvailable ? 'available' : 'unavailable' ?>">
                    <i class="bi bi-<?= $isAvailable ? 'check-circle-fill' : 'clock' ?>"></i>
                    <?= $isAvailable ? 'Available' : 'No Schedule' ?>
                </span>
            </div>
        </div>
        
        <!-- Tab Navigation -->
        <div class="detail-tabs">
            <button class="detail-tab <?= $activeTab === 'profile' ? 'active' : '' ?>" data-tab="profile" onclick="switchTab('profile')">
                <i class="bi bi-person-lines-fill"></i>
                Profile
            </button>
            <button class="detail-tab <?= $activeTab === 'book' ? 'active' : '' ?>" data-tab="book" onclick="switchTab('book')" <?= !$isAvailable ? 'disabled' : '' ?>>
                <i class="bi bi-calendar-plus"></i>
                Book
                <?php if ($isAvailable): ?>
                <span class="tab-dot"></span>
                <?php endif; ?>
            </button>
        </div>
        
        <!-- Profile Tab Content -->
        <div class="tab-content <?= $activeTab === 'profile' ? 'active' : '' ?>" id="profileTab">
            <!-- Specializations -->
            <?php if (!empty($specialties)): ?>
            <div class="section-card">
                <div class="section-title">
                    <i class="bi bi-star"></i>
                    Specializations
                </div>
                <div class="specialty-tags">
                    <?php foreach ($specialties as $spec): ?>
                    <span class="specialty-tag"><?= htmlspecialchars(trim($spec)) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- About -->
            <?php if (!empty($doctor['bio'])): ?>
            <div class="section-card">
                <div class="section-title">
                    <i class="bi bi-person-lines-fill"></i>
                    About
                </div>
                <div class="bio-text"><?= nl2br(htmlspecialchars($doctor['bio'])) ?></div>
            </div>
            <?php endif; ?>
            
            <!-- Education -->
            <?php if (!empty($education) || !empty($doctor['highest_education'])): ?>
            <div class="section-card">
                <div class="section-title">
                    <i class="bi bi-mortarboard-fill"></i>
                    Education
                </div>
                <?php if (!empty($education)): ?>
                    <?php foreach ($education as $edu): ?>
                    <div class="edu-item">
                        <div class="edu-icon"><i class="bi bi-mortarboard"></i></div>
                        <div class="edu-text">
                            <h4><?= htmlspecialchars($edu['degree_name'] ?? $edu['program_name'] ?? 'Degree') ?></h4>
                            <p><?= htmlspecialchars($edu['institution_name'] ?? 'Institution') ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php elseif (!empty($doctor['highest_education'])): ?>
                    <div class="edu-item">
                        <div class="edu-icon"><i class="bi bi-mortarboard"></i></div>
                        <div class="edu-text">
                            <h4><?= htmlspecialchars($doctor['highest_education']) ?></h4>
                            <p>Highest Qualification</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <!-- Experience -->
            <?php if (!empty($doctor['years_of_experience'])): ?>
            <div class="section-card">
                <div class="section-title">
                    <i class="bi bi-briefcase-fill"></i>
                    Experience
                </div>
                <div class="experience-badge">
                    <strong><?= (int)$doctor['years_of_experience'] ?></strong>
                    <span>Years of Experience</span>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Book Tab Content -->
        <div class="tab-content <?= $activeTab === 'book' ? 'active' : '' ?>" id="bookTab">
            <?php if ($isAvailable): ?>
            <!-- Booking Info Row (Fee + Patient) -->
            <div class="booking-info-bar">
                <div class="info-item">
                    <span class="info-label">Fee:</span>
                    <span class="info-value fee">Rs. <?= number_format($booking_fee, 0) ?></span>
                </div>
                <div class="info-divider"></div>
                <div class="info-item">
                    <span class="info-label">Patient:</span>
                    <span class="info-value"><?= htmlspecialchars($patient['first_name'] . ' ' . ($patient['last_name'] ?? '')) ?><?php if (!empty($patient['patient_id'])): ?> (<?= htmlspecialchars($patient['patient_id']) ?>)<?php endif; ?></span>
                </div>
            </div>
            
            <!-- Date Selection -->
            <div class="section-card">
                <div class="section-title">
                    <i class="bi bi-calendar-event"></i>
                    Select Date
                </div>
                <div class="date-scroll">
                    <?php foreach (array_slice($available_dates, 0, 14) as $index => $date): ?>
                    <div class="date-item <?= $index === 0 ? 'selected' : '' ?>" data-date="<?= $date ?>">
                        <span class="date-day"><?= date('D', strtotime($date)) ?></span>
                        <span class="date-num"><?= date('d', strtotime($date)) ?></span>
                        <span class="date-month"><?= date('M', strtotime($date)) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Time Slots -->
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
            <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="bi bi-calendar-x"></i>
                </div>
                <h3>No Available Slots</h3>
                <p>This doctor has no available appointments in the next 30 days.</p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Sticky Book Button -->
        <?php if ($isAvailable): ?>
        <div class="sticky-book" id="stickyBookBtn">
            <button type="button" class="book-btn" id="confirmBtn" disabled>
                <i class="bi bi-arrow-right-circle"></i>
                <span id="btnText">Proceed to Payment</span>
            </button>
        </div>
        <?php endif; ?>
    </div>
    
    <script>
    const doctorId = <?= $doctor_id ?>;
    const patientId = <?= $patientId ?>;
    const bookingFee = <?= $booking_fee ?>;
    const csrfToken = '<?= $csrf_token ?>';
    const hasAvailableDates = <?= !empty($available_dates) ? 'true' : 'false' ?>;
    
    let selectedDate = '<?= $available_dates[0] ?? '' ?>';
    let selectedSlotId = null;
    let selectedSlotTime = null;
    let isProcessing = false;
    let currentTab = '<?= $activeTab ?>';
    
    // Tab switching function (called by onclick)
    function switchTab(tabName) {
        if (!tabName) return;
        
        const tab = document.querySelector(`.detail-tab[data-tab="${tabName}"]`);
        if (tab && tab.disabled) return;
        
        currentTab = tabName;
        
        // Update tab buttons
        document.querySelectorAll('.detail-tab').forEach(t => t.classList.remove('active'));
        if (tab) tab.classList.add('active');
        
        // Update tab content
        document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
        const targetContent = document.getElementById(tabName + 'Tab');
        if (targetContent) targetContent.classList.add('active');
        
        // Show/hide confirm button
        const stickyBtn = document.getElementById('stickyBookBtn');
        if (stickyBtn) {
            stickyBtn.style.display = tabName === 'book' ? 'block' : 'none';
        }
        
        // Load slots when switching to book tab
        if (tabName === 'book' && hasAvailableDates && !document.querySelector('.slot-btn')) {
            loadSlots();
        }
        
        // Update URL without reload
        const url = new URL(window.location);
        url.searchParams.set('tab', tabName);
        window.history.replaceState({}, '', url);
    }
    
    // Tab switching (for click event listeners as fallback)
    document.querySelectorAll('.detail-tab').forEach(tab => {
        tab.addEventListener('click', function() {
            switchTab(this.dataset.tab);
        });
    });
    
    // Initialize sticky button visibility
    const stickyBtn = document.getElementById('stickyBookBtn');
    if (stickyBtn && currentTab !== 'book') {
        stickyBtn.style.display = 'none';
    }
    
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
    
    // Load slots on page load if on book tab
    if (currentTab === 'book' && hasAvailableDates) {
        loadSlots();
    }
    
    function loadSlots() {
        const container = document.getElementById('slotsContainer');
        if (!container) return;
        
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
        
        // Create appointment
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
                window.location.href = `booking-payment.php?appointment_id=${data.appointment_id}`;
            } else if (data.redirect_to_payment && data.existing_appointment_id) {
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
