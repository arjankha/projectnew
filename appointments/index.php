<?php
/**
 * Appointment Management Dashboard
 */

// Load everything automatically
include '../includes/initial.php';

// Check login
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

$error_message = '';

try {
    $pdo = getDatabaseConnection();
    
    // Get user role and department
    $stmt = $pdo->prepare('
        SELECT u.role_id, u.department_id, r.name as role_name, d.name as department_name
        FROM users u
        LEFT JOIN roles r ON u.role_id = r.id
        LEFT JOIN departments d ON u.department_id = d.id
        WHERE u.id = ?
    ');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $is_admin = ($user && strtolower($user['role_name'] ?? '') === 'admin');
    $user_department_id = $user['department_id'] ?? null;
    $user_department_name = $user['department_name'] ?? null;
    
    $today = date('Y-m-d');
    
    // Department filter
    $dept_filter = '';
    $dept_params = [];
    if (!$is_admin && $user_department_id) {
        $dept_filter = ' AND a.department_id = ?';
        $dept_params = [$user_department_id];
    }
    
    // ========== TODAY'S STATS (Only Confirmed/Completed) ==========
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments a WHERE appointment_date = ? AND status IN ('confirmed', 'completed', 'in_progress')" . $dept_filter);
    $stmt->execute(array_merge([$today], $dept_params));
    $totalToday = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments a WHERE appointment_date = ? AND status = 'confirmed'" . $dept_filter);
    $stmt->execute(array_merge([$today], $dept_params));
    $confirmedToday = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments a WHERE appointment_date = ? AND status = 'completed'" . $dept_filter);
    $stmt->execute(array_merge([$today], $dept_params));
    $completedToday = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments a WHERE appointment_date = ? AND payment_status = 'paid' AND status IN ('confirmed', 'completed')" . $dept_filter);
    $stmt->execute(array_merge([$today], $dept_params));
    $paidToday = $stmt->fetchColumn();
    
    // ========== REVENUE (Only from Confirmed/Completed) ==========
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(booking_fee), 0) FROM appointments a WHERE appointment_date = ? AND payment_status = 'paid' AND status IN ('confirmed', 'completed')" . $dept_filter);
    $stmt->execute(array_merge([$today], $dept_params));
    $todayRevenue = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(booking_fee), 0) FROM appointments a WHERE appointment_date BETWEEN DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND CURDATE() AND payment_status = 'paid' AND status IN ('confirmed', 'completed')" . $dept_filter);
    $stmt->execute($dept_params);
    $weekRevenue = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(booking_fee), 0) FROM appointments a WHERE MONTH(appointment_date) = MONTH(CURDATE()) AND YEAR(appointment_date) = YEAR(CURDATE()) AND payment_status = 'paid' AND status IN ('confirmed', 'completed')" . $dept_filter);
    $stmt->execute($dept_params);
    $monthRevenue = $stmt->fetchColumn();
    
    // FonePay successful transactions
    $stmt = $pdo->prepare("SELECT COUNT(*) as cnt, COALESCE(SUM(ft.amount), 0) as amt FROM fonepay_transactions ft INNER JOIN appointments a ON ft.appointment_id = a.id WHERE ft.status = 'success' AND a.appointment_date = ? AND a.status IN ('confirmed', 'completed')" . $dept_filter);
    $stmt->execute(array_merge([$today], $dept_params));
    $fonepay = $stmt->fetch(PDO::FETCH_ASSOC);
    $fonepayCount = $fonepay['cnt'] ?? 0;
    $fonepayAmount = $fonepay['amt'] ?? 0;
    
    // ========== WEEKLY TREND (Only Confirmed/Completed) ==========
    $sql = "
        SELECT DATE(appointment_date) as date,
               SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
               SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
        FROM appointments a
        WHERE appointment_date BETWEEN DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND CURDATE()
        AND status IN ('confirmed', 'completed')
        $dept_filter
        GROUP BY DATE(appointment_date)
        ORDER BY date ASC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($dept_params);
    $weeklyStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $chartLabels = [];
    $chartConfirmed = [];
    $chartCompleted = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $chartLabels[] = date('D', strtotime($date));
        $found = false;
        foreach ($weeklyStats as $stat) {
            if ($stat['date'] == $date) {
                $chartConfirmed[] = (int)$stat['confirmed'];
                $chartCompleted[] = (int)$stat['completed'];
                $found = true;
                break;
            }
        }
        if (!$found) {
            $chartConfirmed[] = 0;
            $chartCompleted[] = 0;
        }
    }
    
    // ========== DEPARTMENT STATS (Only Confirmed/Completed) ==========
    $sql = "
        SELECT d.name as department_name,
               COUNT(a.id) as total,
               SUM(CASE WHEN a.status = 'completed' THEN 1 ELSE 0 END) as completed,
               COALESCE(SUM(CASE WHEN a.payment_status = 'paid' THEN a.booking_fee ELSE 0 END), 0) as revenue
        FROM appointments a
        LEFT JOIN departments d ON a.department_id = d.id
        WHERE a.appointment_date = ? AND a.status IN ('confirmed', 'completed')
        " . ($is_admin ? "" : " AND a.department_id = ?") . "
        GROUP BY d.id, d.name
        ORDER BY total DESC LIMIT 10
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($is_admin ? [$today] : [$today, $user_department_id]);
    $departmentStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // ========== DOCTOR STATS (Only Confirmed/Completed) ==========
    $sql = "
        SELECT CONCAT(e.first_name, ' ', e.last_name) as doctor_name,
               d.name as department_name,
               COUNT(a.id) as total,
               SUM(CASE WHEN a.status = 'completed' THEN 1 ELSE 0 END) as completed,
               COALESCE(SUM(CASE WHEN a.payment_status = 'paid' THEN a.booking_fee ELSE 0 END), 0) as revenue
        FROM appointments a
        LEFT JOIN employees e ON a.doctor_id = e.id
        LEFT JOIN departments d ON a.department_id = d.id
        WHERE a.appointment_date = ? AND a.status IN ('confirmed', 'completed')
        $dept_filter
        GROUP BY e.id, e.first_name, e.last_name, d.name
        ORDER BY total DESC LIMIT 10
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge([$today], $dept_params));
    $doctorStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // ========== UPCOMING APPOINTMENTS ==========
    $sql = "
        SELECT a.id, a.appointment_time, a.status,
               CONCAT(p.first_name, ' ', COALESCE(p.middle_name, ''), ' ', p.last_name) as patient_name,
               CONCAT(e.first_name, ' ', e.last_name) as doctor_name,
               d.name as department_name,
               aps.slot_number
        FROM appointments a
        LEFT JOIN patients p ON a.patient_id = p.id
        LEFT JOIN employees e ON a.doctor_id = e.id
        LEFT JOIN departments d ON a.department_id = d.id
        LEFT JOIN appointment_slots aps ON a.slot_id = aps.id
        WHERE a.appointment_date = ? AND a.status = 'confirmed'
        $dept_filter
        ORDER BY aps.slot_number ASC, a.appointment_time ASC
        LIMIT 8
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge([$today], $dept_params));
    $upcomingAppointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    error_log("Appointment Dashboard Error: " . $e->getMessage());
    $error_message = "Error loading data.";
    $totalToday = $confirmedToday = $completedToday = $paidToday = 0;
    $todayRevenue = $weekRevenue = $monthRevenue = 0;
    $fonepayCount = $fonepayAmount = 0;
    $departmentStats = $doctorStats = $upcomingAppointments = [];
    $chartLabels = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
    $chartConfirmed = $chartCompleted = [0,0,0,0,0,0,0];
    $today = date('Y-m-d');
    $is_admin = false;
    $user_department_name = null;
}
?>

<!-- Page Header -->
<div class="page-header">
    <h3 class="fw-bold mb-3">Appointment Dashboard</h3>
    <ul class="breadcrumbs mb-3">
        <li class="nav-home"><a href="<?php echo url('index.php'); ?>"><i class="icon-home"></i></a></li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item"><a href="#">Appointments</a></li>
    </ul>
</div>

<?php if ($error_message): ?>
<div class="alert alert-danger"><?php echo $error_message; ?></div>
<?php endif; ?>

<?php if (!$is_admin && $user_department_name): ?>
<div class="alert alert-info mb-3">
    <i class="fas fa-info-circle me-2"></i>Showing data for: <strong><?php echo htmlspecialchars($user_department_name); ?></strong>
</div>
<?php endif; ?>

<!-- Stats Row 1 -->
<div class="row">
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-primary bubble-shadow-small">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Today's Total</p>
                            <h4 class="card-title"><?php echo $totalToday; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-info bubble-shadow-small">
                            <i class="fas fa-user-check"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Confirmed</p>
                            <h4 class="card-title"><?php echo $confirmedToday; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-success bubble-shadow-small">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Completed</p>
                            <h4 class="card-title"><?php echo $completedToday; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-warning bubble-shadow-small">
                            <i class="fas fa-credit-card"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Paid</p>
                            <h4 class="card-title"><?php echo $paidToday; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Stats Row 2 - Revenue -->
<div class="row">
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-secondary bubble-shadow-small">
                            <i class="fas fa-rupee-sign"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Today's Revenue</p>
                            <h4 class="card-title">Rs. <?php echo number_format($todayRevenue); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-primary bubble-shadow-small">
                            <i class="fas fa-chart-line"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Weekly Revenue</p>
                            <h4 class="card-title">Rs. <?php echo number_format($weekRevenue); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-info bubble-shadow-small">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Monthly Revenue</p>
                            <h4 class="card-title">Rs. <?php echo number_format($monthRevenue); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-success bubble-shadow-small">
                            <i class="fas fa-mobile-alt"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">FonePay (<?php echo $fonepayCount; ?>)</p>
                            <h4 class="card-title">Rs. <?php echo number_format($fonepayAmount); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Main Content -->
<div class="row">
    <!-- Left Column -->
    <div class="col-md-8">
        <!-- Weekly Trend Chart -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">Weekly Appointments (Confirmed & Completed Only)</div>
            </div>
            <div class="card-body">
                <canvas id="weeklyChart" height="100"></canvas>
            </div>
        </div>
        
        <!-- Department Performance -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">Department Performance (Today)</div>
            </div>
            <div class="card-body p-0">
                <?php if (empty($departmentStats)): ?>
                <div class="text-center py-4 text-muted">No data available</div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Department</th>
                                <th class="text-center">Total</th>
                                <th class="text-center">Completed</th>
                                <th class="text-end">Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($departmentStats as $row): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['department_name'] ?? 'N/A'); ?></td>
                                <td class="text-center"><span class="badge bg-primary"><?php echo $row['total']; ?></span></td>
                                <td class="text-center"><span class="badge bg-success"><?php echo $row['completed']; ?></span></td>
                                <td class="text-end fw-bold text-success">Rs. <?php echo number_format($row['revenue']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Doctor Performance -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">Doctor Performance (Today)</div>
            </div>
            <div class="card-body p-0">
                <?php if (empty($doctorStats)): ?>
                <div class="text-center py-4 text-muted">No data available</div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Doctor</th>
                                <th class="text-center">Total</th>
                                <th class="text-center">Completed</th>
                                <th class="text-end">Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($doctorStats as $row): ?>
                            <tr>
                                <td>
                                    <strong>Dr. <?php echo htmlspecialchars($row['doctor_name']); ?></strong>
                                    <br><small class="text-muted"><?php echo htmlspecialchars($row['department_name'] ?? ''); ?></small>
                                </td>
                                <td class="text-center"><span class="badge bg-primary"><?php echo $row['total']; ?></span></td>
                                <td class="text-center"><span class="badge bg-success"><?php echo $row['completed']; ?></span></td>
                                <td class="text-end fw-bold text-success">Rs. <?php echo number_format($row['revenue']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Right Column -->
    <div class="col-md-4">
        <!-- Upcoming Appointments -->
        <div class="card card-round">
            <div class="card-header">
                <div class="card-head-row card-tools-still-right">
                    <div class="card-title">Upcoming Today</div>
                    <div class="card-tools">
                        <a href="list.php?date_from=<?php echo $today; ?>&status=confirmed" class="btn btn-sm btn-primary">View All</a>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if (empty($upcomingAppointments)): ?>
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-calendar-check fa-2x mb-2 opacity-50"></i>
                    <p class="mb-0">No upcoming appointments</p>
                </div>
                <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($upcomingAppointments as $apt): ?>
                    <a href="view.php?id=<?php echo $apt['id']; ?>" class="list-group-item list-group-item-action">
                        <div class="d-flex align-items-center">
                            <?php if (!empty($apt['slot_number'])): ?>
                            <span class="badge bg-info me-2">#<?php echo $apt['slot_number']; ?></span>
                            <?php endif; ?>
                            <div class="flex-grow-1">
                                <div class="fw-bold"><?php echo htmlspecialchars($apt['patient_name']); ?></div>
                                <small class="text-muted">Dr. <?php echo htmlspecialchars($apt['doctor_name']); ?></small>
                            </div>
                            <i class="fas fa-chevron-right text-muted"></i>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">Quick Actions</div>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="book.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>New Appointment
                    </a>
                    <a href="list.php" class="btn btn-outline-primary">
                        <i class="fas fa-list me-2"></i>View All Appointments
                    </a>
                    <a href="schedules/" class="btn btn-outline-secondary">
                        <i class="fas fa-calendar-alt me-2"></i>Manage Schedules
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?php echo asset('js/plugin/chart.js/chart.min.js'); ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var ctx = document.getElementById('weeklyChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($chartLabels); ?>,
            datasets: [{
                label: 'Confirmed',
                data: <?php echo json_encode($chartConfirmed); ?>,
                backgroundColor: 'rgba(23, 162, 184, 0.8)',
                borderColor: 'rgba(23, 162, 184, 1)',
                borderWidth: 1
            }, {
                label: 'Completed',
                data: <?php echo json_encode($chartCompleted); ?>,
                backgroundColor: 'rgba(40, 167, 69, 0.8)',
                borderColor: 'rgba(40, 167, 69, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom' } },
            scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
        }
    });
});

// Auto refresh every 3 minutes
setTimeout(function() { location.reload(); }, 180000);
</script>
