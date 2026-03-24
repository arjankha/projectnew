<?php
/**
 * Patient App - My Appointments
 * Modern mobile-first appointments page using centralized CSS
 */
require_once __DIR__ . "/../includes/session-init.php";

if (!isset($_SESSION['patient_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/settings_helper.php';

$pdo = getDatabaseConnection();

// Get hospital settings
$hospitalName = getSetting('hospital_name', 'Hospital');
$hospitalDisplayName = getSetting('hospital_display_name', $hospitalName);
$hospitalFavicon = getSetting('hospital_favicon', '');
$primaryColor = getSetting('primary_color', '#0f477c');

// Get filter
$filter = $_GET['filter'] ?? 'upcoming';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = ($filter === 'all') ? 10 : 50;
$offset = ($page - 1) * $perPage;

// Get appointments based on filter
$whereClause = "WHERE a.patient_id = ?";
$params = [$_SESSION['patient_id']];

if ($filter === 'upcoming') {
    // Upcoming: confirmed appointments from today onwards
    $whereClause .= " AND a.appointment_date >= CURDATE() AND a.status = 'confirmed'";
    $orderBy = "ORDER BY a.appointment_date ASC, a.appointment_time ASC";
} elseif ($filter === 'past') {
    // Past: confirmed/completed appointments before today
    $whereClause .= " AND a.appointment_date < CURDATE() AND a.status IN ('confirmed', 'completed', 'checked_in')";
    $orderBy = "ORDER BY a.appointment_date DESC, a.appointment_time DESC";
} elseif ($filter === 'pending') {
    // Pending payment: scheduled appointments awaiting payment (within 15 min window)
    $whereClause .= " AND a.status = 'scheduled' AND a.payment_status != 'paid' 
                      AND a.created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)
                      AND a.appointment_date >= CURDATE()";
    $orderBy = "ORDER BY a.created_at DESC";
} else {
    // All: show all statuses
    $orderBy = "ORDER BY a.appointment_date DESC, a.appointment_time DESC";
}

// Get total count for "All" tab pagination
$totalCount = 0;
$hasMore = false;
if ($filter === 'all') {
    $countStmt = $pdo->prepare("SELECT COUNT(*) as total FROM appointments a $whereClause");
    $countStmt->execute($params);
    $totalCount = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
    $hasMore = ($offset + $perPage) < $totalCount;
}

$stmt = $pdo->prepare("
    SELECT a.*, a.appointment_number, a.booking_fee, a.payment_status,
           TRIM(CONCAT(COALESCE(e.salutation, ''), ' ', e.first_name, ' ', e.last_name)) as doctor_name,
           e.salutation as doctor_salutation,
           e.medical_specialization as specialization,
           d.name as department_name,
           aps.slot_number,
           ds.start_time as schedule_start_time,
           ds.slot_duration,
           ds.display_slot_times,
           TIMESTAMPDIFF(SECOND, a.created_at, NOW()) as seconds_since_created
    FROM appointments a
    LEFT JOIN employees e ON a.doctor_id = e.id
    LEFT JOIN departments d ON a.department_id = d.id
    LEFT JOIN appointment_slots aps ON a.slot_id = aps.id
    LEFT JOIN doctor_schedules ds ON aps.schedule_id = ds.id
    $whereClause
    $orderBy
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Helper function to calculate slot time
function calculateSlotTime($apt) {
    if (empty($apt['slot_number']) || empty($apt['display_slot_times']) || empty($apt['schedule_start_time'])) {
        return '';
    }
    $start_parts = explode(':', $apt['schedule_start_time']);
    $slot_duration = $apt['slot_duration'] ?? 30;
    $total_minutes = ($start_parts[0] * 60) + $start_parts[1] + (($apt['slot_number'] - 1) * $slot_duration);
    $hours = floor($total_minutes / 60);
    $minutes = $total_minutes % 60;
    $period = $hours >= 12 ? 'PM' : 'AM';
    $display_hour = $hours % 12 ?: 12;
    return sprintf('%d:%02d %s', $display_hour, $minutes, $period);
}

// Count pending payments for badge
$pendingStmt = $pdo->prepare("
    SELECT COUNT(*) as count FROM appointments 
    WHERE patient_id = ? 
    AND status = 'scheduled' 
    AND payment_status != 'paid' 
    AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)
    AND appointment_date >= CURDATE()
");
$pendingStmt->execute([$_SESSION['patient_id']]);
$pendingCount = $pendingStmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;

function getStatusBadge($status, $payment_status = null) {
    $status = strtolower($status ?? 'pending');
    $badges = [
        'confirmed' => ['class' => 'badge-success', 'icon' => 'check-circle-fill', 'label' => 'Confirmed'],
        'completed' => ['class' => 'badge-info', 'icon' => 'check-all', 'label' => 'Completed'],
        'pending' => ['class' => 'badge-warning', 'icon' => 'clock', 'label' => 'Pending'],
        'scheduled' => ['class' => 'badge-warning', 'icon' => 'hourglass-split', 'label' => 'Awaiting Payment'],
        'cancelled' => ['class' => 'badge-danger', 'icon' => 'x-circle', 'label' => 'Cancelled'],
        'checked_in' => ['class' => 'badge-success', 'icon' => 'person-check', 'label' => 'Checked In'],
        'in_progress' => ['class' => 'badge-primary', 'icon' => 'activity', 'label' => 'In Progress'],
        'no_show' => ['class' => 'badge-secondary', 'icon' => 'person-x', 'label' => 'No Show'],
        'rescheduled' => ['class' => 'badge-info', 'icon' => 'calendar2-week', 'label' => 'Rescheduled'],
    ];
    $badge = $badges[$status] ?? $badges['pending'];
    
    // Special label for scheduled with payment pending
    if ($status === 'scheduled' && $payment_status !== 'paid') {
        $badge['label'] = 'Awaiting Payment';
    }
    
    return $badge;
}

// Set page variables for includes
$pageTitle = "My Appointments";
$activePage = "appointments";
?>
<?php 
// Include centralized header
include __DIR__ . '/../includes/app-header.php'; 
?>
<body>
    <!-- Header -->
    <header class="page-header">
        <div class="header-top">
            <a href="dashboard.php" class="header-back">
                <i class="bi bi-arrow-left"></i>
            </a>
            <h1 class="header-title">My Appointments</h1>
            <a href="doctors.php" class="header-action">
                <i class="bi bi-plus-lg"></i>
            </a>
        </div>
    </header>

    <!-- Content -->
    <div class="content-container">
        <!-- Filter Tabs -->
        <div class="filter-tabs">
            <a href="?filter=upcoming" class="filter-tab <?= $filter === 'upcoming' ? 'active' : '' ?>">Upcoming</a>
            <a href="?filter=pending" class="filter-tab <?= $filter === 'pending' ? 'active' : '' ?>">
                Pending
                <?php if ($pendingCount > 0): ?>
                    <span class="tab-badge"><?= $pendingCount ?></span>
                <?php endif; ?>
            </a>
            <a href="?filter=past" class="filter-tab <?= $filter === 'past' ? 'active' : '' ?>">Past</a>
            <a href="?filter=all" class="filter-tab <?= $filter === 'all' ? 'active' : '' ?>">All</a>
        </div>

        <?php if (empty($appointments)): ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="bi bi-calendar-x"></i>
                </div>
                <h3>No Appointments</h3>
                <p>
                    <?php if ($filter === 'upcoming'): ?>
                        You don't have any confirmed upcoming appointments
                    <?php elseif ($filter === 'pending'): ?>
                        No pending payments - all caught up!
                    <?php elseif ($filter === 'past'): ?>
                        No past appointments found
                    <?php else: ?>
                        No appointments found
                    <?php endif; ?>
                </p>
                <a href="doctors.php" class="btn-compact-book">
                    <i class="bi bi-plus-lg"></i> Book
                </a>
            </div>
        <?php else: ?>
            <?php foreach ($appointments as $apt): 
                $badge = getStatusBadge($apt['status'], $apt['payment_status']);
                $isScheduled = strtolower($apt['status'] ?? '') === 'scheduled';
                $isPendingPayment = $isScheduled && strtolower($apt['payment_status'] ?? '') !== 'paid';
                $secondsSinceCreated = (int)($apt['seconds_since_created'] ?? 0);
                $paymentTimeRemaining = max(0, 900 - $secondsSinceCreated); // 15 min = 900 sec
                $canPay = $isPendingPayment && $paymentTimeRemaining > 0;
                $showSlotTimes = !empty($apt['display_slot_times']);
                $slotTimeDisplay = calculateSlotTime($apt);
            ?>
                <div class="appointment-card" onclick="showAppointmentDetails(<?= $apt['id'] ?>)">
                    <div class="appointment-date-box">
                        <div class="day"><?= date('d', strtotime($apt['appointment_date'])) ?></div>
                        <div class="month"><?= date('M', strtotime($apt['appointment_date'])) ?></div>
                    </div>
                    <div class="appointment-info">
                        <h3 class="appointment-title">
                            <?= htmlspecialchars($apt['doctor_name'] ?: 'Doctor') ?>
                        </h3>
                        <p class="appointment-dept">
                            <i class="bi bi-hospital"></i> 
                            <?= htmlspecialchars($apt['department_name'] ?: $apt['specialization'] ?: 'General') ?>
                        </p>
                        <div class="appointment-meta">
                            <?php if ($showSlotTimes && $slotTimeDisplay): ?>
                            <span class="appointment-time">
                                <i class="bi bi-clock"></i>
                                <?= $slotTimeDisplay ?>
                            </span>
                            <?php else: ?>
                            <span class="appointment-slot">
                                <i class="bi bi-ticket-perforated"></i>
                                Slot #<?= $apt['slot_number'] ?? '-' ?>
                            </span>
                            <?php endif; ?>
                            <span class="badge <?= $badge['class'] ?>">
                                <i class="bi bi-<?= $badge['icon'] ?>"></i>
                                <?= $badge['label'] ?>
                            </span>
                        </div>
                        <?php if ($canPay): ?>
                        <div class="appointment-actions">
                            <div class="payment-timer">
                                <i class="bi bi-clock-history"></i>
                                <span class="timer-text" data-seconds="<?= $paymentTimeRemaining ?>">
                                    <?= floor($paymentTimeRemaining / 60) ?>:<?= str_pad($paymentTimeRemaining % 60, 2, '0', STR_PAD_LEFT) ?> left
                                </span>
                            </div>
                            <a href="booking-payment.php?appointment_id=<?= $apt['id'] ?>" class="action-btn pay" onclick="event.stopPropagation();">
                                <i class="bi bi-credit-card"></i> Pay Now
                            </a>
                        </div>
                        <?php elseif ($isPendingPayment && $paymentTimeRemaining <= 0): ?>
                        <div class="appointment-actions">
                            <span class="expired-text"><i class="bi bi-exclamation-circle"></i> Payment Expired</span>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="appointment-arrow">
                        <i class="bi bi-chevron-right"></i>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <?php if ($filter === 'all' && $hasMore): ?>
            <div class="load-more-container">
                <a href="?filter=all&page=<?= $page + 1 ?>" class="btn-load-more" id="loadMoreBtn">
                    <i class="bi bi-arrow-down-circle"></i>
                    Load More
                    <span class="load-count">(<?= min($perPage, $totalCount - $offset - $perPage) ?> more)</span>
                </a>
            </div>
            <?php endif; ?>
            
            <?php if ($filter === 'all' && $page > 1): ?>
            <div class="pagination-info">
                Showing <?= $offset + 1 ?> - <?= min($offset + $perPage, $totalCount) ?> of <?= $totalCount ?> appointments
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <?php include __DIR__ . '/../includes/bottom-nav.php'; ?>
    
    <!-- Appointment Details Modal -->
    <div class="modal-overlay" id="detailsModal">
        <div class="modal-sheet">
            <div class="modal-handle"></div>
            <div class="modal-header">
                <h3>Appointment Details</h3>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body" id="modalBody">
                Loading...
            </div>
        </div>
    </div>
    
    <!-- Cancel Confirmation Modal -->
    <div class="modal-overlay" id="cancelModal">
        <div class="modal-sheet">
            <div class="modal-handle"></div>
            <div class="modal-header">
                <h3>Cancel Appointment</h3>
                <button class="modal-close" onclick="closeCancelModal()">&times;</button>
            </div>
            <div class="modal-body">
                <p style="text-align: center; color: var(--text-muted);">
                    Are you sure you want to cancel this appointment? This action cannot be undone.
                </p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeCancelModal()">Keep It</button>
                <button class="btn btn-danger" id="confirmCancelBtn">Yes, Cancel</button>
            </div>
        </div>
    </div>
    
    <script>
    // Store appointments data for modal
    const appointments = <?= json_encode($appointments) ?>;
    let cancelAppointmentId = null;
    
    // Calculate slot time from schedule data
    function calculateSlotTimeJS(apt) {
        if (!apt.slot_number || !apt.display_slot_times || !apt.schedule_start_time) {
            return null;
        }
        const startParts = apt.schedule_start_time.split(':');
        const slotDuration = apt.slot_duration || 30;
        const totalMinutes = (parseInt(startParts[0]) * 60) + parseInt(startParts[1]) + ((apt.slot_number - 1) * slotDuration);
        const hours = Math.floor(totalMinutes / 60);
        const minutes = totalMinutes % 60;
        const period = hours >= 12 ? 'PM' : 'AM';
        const displayHour = hours % 12 || 12;
        return `${displayHour}:${minutes.toString().padStart(2, '0')} ${period}`;
    }
    
    function showAppointmentDetails(id) {
        const apt = appointments.find(a => a.id == id);
        if (!apt) return;
        
        const isPaid = (apt.payment_status || '').toLowerCase() === 'paid';
        const isPending = ['pending', 'scheduled'].includes((apt.status || '').toLowerCase());
        const canPay = isPending && !isPaid;
        const canCancel = isPending && new Date(apt.appointment_date) >= new Date().setHours(0,0,0,0);
        
        // Calculate slot time if available
        const slotTime = calculateSlotTimeJS(apt);
        const showSlotTime = apt.display_slot_times == 1 && slotTime;
        
        let html = `
            <div class="detail-row">
                <span class="detail-label">Appointment #</span>
                <span class="detail-value">${apt.appointment_number || 'APT-' + apt.id}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Doctor</span>
                <span class="detail-value">${apt.doctor_name || 'Doctor'}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Department</span>
                <span class="detail-value">${apt.department_name || apt.specialization || 'General'}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Date</span>
                <span class="detail-value">${formatDate(apt.appointment_date)}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Slot #</span>
                <span class="detail-value">${apt.slot_number || '-'}</span>
            </div>
            ${showSlotTime ? `
            <div class="detail-row">
                <span class="detail-label">Estimated Time</span>
                <span class="detail-value">${slotTime}</span>
            </div>
            ` : ''}
            <div class="detail-row">
                <span class="detail-label">Status</span>
                <span class="detail-value">${ucfirst(apt.status || 'Pending')}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Payment</span>
                <span class="detail-value">${isPaid ? '✓ Paid' : 'Pending'}</span>
            </div>
            ${apt.booking_fee ? `
            <div class="detail-row">
                <span class="detail-label">Fee</span>
                <span class="detail-value">Rs. ${parseFloat(apt.booking_fee).toFixed(2)}</span>
            </div>
            ` : ''}
        `;
        
        if (canPay || canCancel) {
            html += '<div style="margin-top: 20px; display: flex; gap: 10px;">';
            if (canPay) {
                html += `<a href="booking-payment.php?appointment_id=${apt.id}" class="action-btn pay" style="flex: 1; justify-content: center;"><i class="bi bi-credit-card"></i> Pay Now</a>`;
            }
            if (canCancel) {
                html += `<button onclick="closeModal(); cancelAppointment(${apt.id})" class="action-btn cancel" style="flex: 1; justify-content: center;"><i class="bi bi-x-circle"></i> Cancel</button>`;
            }
            html += '</div>';
        }
        
        document.getElementById('modalBody').innerHTML = html;
        document.getElementById('detailsModal').classList.add('show');
    }
    
    function closeModal() {
        document.getElementById('detailsModal').classList.remove('show');
    }
    
    function cancelAppointment(id) {
        cancelAppointmentId = id;
        document.getElementById('cancelModal').classList.add('show');
    }
    
    function closeCancelModal() {
        document.getElementById('cancelModal').classList.remove('show');
        cancelAppointmentId = null;
    }
    
    document.getElementById('confirmCancelBtn').addEventListener('click', function() {
        if (!cancelAppointmentId) return;
        
        this.disabled = true;
        this.innerHTML = '<i class="bi bi-hourglass"></i> Cancelling...';
        
        fetch('ajax/cancel-appointment.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ appointment_id: cancelAppointmentId })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || 'Failed to cancel appointment');
                this.disabled = false;
                this.innerHTML = 'Yes, Cancel';
            }
        })
        .catch(err => {
            alert('An error occurred');
            this.disabled = false;
            this.innerHTML = 'Yes, Cancel';
        });
    });
    
    // Close modal on overlay click
    document.querySelectorAll('.modal-overlay').forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('show');
            }
        });
    });
    
    function formatDate(dateStr) {
        const d = new Date(dateStr + 'T00:00:00');
        return d.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' });
    }
    
    function formatTime(timeStr) {
        const [h, m] = timeStr.split(':');
        const hour = parseInt(h);
        const ampm = hour >= 12 ? 'PM' : 'AM';
        const h12 = hour % 12 || 12;
        return `${h12}:${m} ${ampm}`;
    }
    
    function ucfirst(str) {
        return str.charAt(0).toUpperCase() + str.slice(1);
    }
    
    // Live countdown for pending payments
    function updatePaymentTimers() {
        document.querySelectorAll('.timer-text').forEach(timer => {
            let seconds = parseInt(timer.dataset.seconds);
            if (seconds > 0) {
                seconds--;
                timer.dataset.seconds = seconds;
                const mins = Math.floor(seconds / 60);
                const secs = seconds % 60;
                timer.textContent = `${mins}:${secs.toString().padStart(2, '0')} left`;
                
                // Change color when low on time
                if (seconds < 60) {
                    timer.closest('.payment-timer').style.color = '#dc2626';
                    timer.closest('.payment-timer').style.background = '#fee2e2';
                }
            } else {
                // Time expired - reload to update status
                timer.textContent = 'Expired';
                timer.closest('.payment-timer').style.color = '#dc2626';
                timer.closest('.payment-timer').style.background = '#fee2e2';
                setTimeout(() => location.reload(), 2000);
            }
        });
    }
    
    // Update timers every second
    setInterval(updatePaymentTimers, 1000);
    
    // Prevent browser scroll restoration and force scroll to top
    if ('scrollRestoration' in history) {
        history.scrollRestoration = 'manual';
    }
    
    // Immediate scroll to top - before page fully loads
    window.scrollTo(0, 0);
    
    // Also scroll on load as backup
    window.addEventListener('load', function() {
        window.scrollTo(0, 0);
    });
    </script>
</body>
</html>