    <?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Load everything automatically - CSS, JS, layout, authentication, common includes
include '../includes/initial.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

// Ensure user_id is set for permissions system
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1; // Default admin user
}

$pageTitle = "Appointments List";
$error_message = '';
$success_message = '';

// Pagination and filtering
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = (int)getSetting('records_per_page', 20);
$offset = ($page - 1) * $limit;

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$date_filter = isset($_GET['date']) ? $_GET['date'] : '';
// Default to empty date range (show all) unless explicitly set in URL
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$department_filter = isset($_GET['department']) ? $_GET['department'] : '';
$doctor_filter = isset($_GET['doctor']) ? $_GET['doctor'] : '';

try {
    $pdo = getDatabaseConnection();
    
    // Get current user role and department
    $user_role = null;
    $user_department_id = null;
    $is_admin = false;
    
    if (isset($_SESSION['user_id'])) {
        $stmt = $pdo->prepare('
            SELECT u.role_id, u.department_id, r.name as role_name, d.name as department_name
            FROM users u
            LEFT JOIN roles r ON u.role_id = r.id  
            LEFT JOIN departments d ON u.department_id = d.id
            WHERE u.id = ?
        ');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            $user_role = $user['role_name'];
            $user_department_id = $user['department_id'];
            $is_admin = ($user_role && strtolower($user_role) === 'admin');
        }
    }
    
    // Build WHERE clause
    $where_conditions = [];
    $params = [];
    
    if ($search !== '') {
        $where_conditions[] = "(CONCAT(p.first_name, ' ', COALESCE(p.middle_name, ''), ' ', p.last_name) LIKE ? OR d.name LIKE ? OR doc.first_name LIKE ? OR doc.last_name LIKE ?)";
        $search_param = "%$search%";
        $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
    }
    
    if ($status_filter !== '') {
        $where_conditions[] = "a.status = ?";
        $params[] = $status_filter;
    }
    
    if ($date_filter !== '') {
        $where_conditions[] = "DATE(a.appointment_date) = ?";
        $params[] = $date_filter;
    } else {
        // Use date period filters when single date is not specified
        if ($date_from !== '') {
            $where_conditions[] = "DATE(a.appointment_date) >= ?";
            $params[] = $date_from;
        }
        if ($date_to !== '') {
            $where_conditions[] = "DATE(a.appointment_date) <= ?";
            $params[] = $date_to;
        }
    }
    
    if ($department_filter !== '') {
        $where_conditions[] = "a.department_id = ?";
        $params[] = $department_filter;
    } elseif (!$is_admin && $user_department_id) {
        // Non-admin users can only see their department appointments
        $where_conditions[] = "a.department_id = ?";
        $params[] = $user_department_id;
        $department_filter = $user_department_id; // Set for form display
    }
    
    if ($doctor_filter !== '') {
        $where_conditions[] = "a.doctor_id = ?";
        $params[] = $doctor_filter;
    }
    
    $where_clause = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
    
    // Get total count for pagination
    $count_sql = "
        SELECT COUNT(*) 
        FROM appointments a
        LEFT JOIN patients p ON a.patient_id = p.id
        LEFT JOIN departments d ON a.department_id = d.id
        LEFT JOIN employees doc ON a.doctor_id = doc.id
        $where_clause
    ";
    $stmt = $pdo->prepare($count_sql);
    $stmt->execute($params);
    $total_appointments = $stmt->fetchColumn();
    $total_pages = ceil($total_appointments / $limit);
    
    // Fetch appointments
    $sql = "
        SELECT a.*, 
               CONCAT(p.first_name, ' ', COALESCE(p.middle_name, ''), ' ', p.last_name) as patient_name, 
               p.phone as patient_phone,
               p.patient_id as patient_id,
               d.name as department_name,
               CONCAT(doc.first_name, COALESCE(CONCAT(' ', doc.middle_name), ''), ' ', doc.last_name) as doctor_name,
               at.name as appointment_type_name,
               at.color as appointment_type_color,
               aps.slot_number as slot_number,
               ds.start_time as schedule_start_time,
               ds.slot_duration as slot_duration,
               ds.display_slot_times as display_slot_times,
               a.created_at as booking_datetime
        FROM appointments a
        LEFT JOIN patients p ON a.patient_id = p.id
        LEFT JOIN departments d ON a.department_id = d.id
        LEFT JOIN employees doc ON a.doctor_id = doc.id
        LEFT JOIN appointment_types at ON a.appointment_type_id = at.id
        LEFT JOIN appointment_slots aps ON a.slot_id = aps.id
        LEFT JOIN doctor_schedules ds ON aps.schedule_id = ds.id
        $where_clause
        ORDER BY a.appointment_date DESC, aps.slot_number ASC, a.appointment_time ASC
        LIMIT $limit OFFSET $offset
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $appointments = $stmt->fetchAll();
    
    // Fetch departments for filter dropdown - only clinical departments
    $dept_stmt = $pdo->prepare("SELECT * FROM departments WHERE status = 'active' AND is_clinical = 1 ORDER BY name");
    $dept_stmt->execute();
    $departments = $dept_stmt->fetchAll();
    
    // Fetch doctors for filter dropdown - restrict to user's department if not admin
    if ($is_admin) {
        $doctors_stmt = $pdo->prepare("SELECT id, first_name, last_name, department_id FROM employees WHERE status = 'active' AND medical_license_type = 'doctor' ORDER BY first_name, last_name");
        $doctors_stmt->execute();
    } else {
        $doctors_stmt = $pdo->prepare("SELECT id, first_name, last_name, department_id FROM employees WHERE status = 'active' AND medical_license_type = 'doctor' AND department_id = ? ORDER BY first_name, last_name");
        $doctors_stmt->execute([$user_department_id]);
    }
    $doctors = $doctors_stmt->fetchAll();
    
    // Get statistics
    $stats_sql = "
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'scheduled' THEN 1 ELSE 0 END) as scheduled,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
            SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
            SUM(CASE WHEN DATE(appointment_date) = CURDATE() THEN 1 ELSE 0 END) as today,
            SUM(CASE WHEN DATE(appointment_date) >= CURDATE() AND DATE(appointment_date) <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as this_week
        FROM appointments
    ";
    $stmt = $pdo->query($stats_sql);
    $stats = $stmt->fetch();
    
} catch (Exception $e) {
    error_log("Error in appointments list: " . $e->getMessage());
    $error_message = "Database error: " . $e->getMessage();
    $appointments = [];
    $stats = ['total' => 0, 'scheduled' => 0, 'completed' => 0, 'cancelled' => 0, 'today' => 0, 'this_week' => 0];
}
?>

<!-- Page Header -->
<div class="page-header">
    <h3 class="fw-bold mb-3">
        <i class="fas fa-calendar-check me-2 text-primary"></i>Appointments Management
    </h3>
</div>

<!-- Messages -->
<?php if ($success_message): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($error_message): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error_message; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Statistics Cards (Split Design from admin-custom.css) -->
<div class="row mb-4">
    <div class="col-sm-6 col-md-4 col-lg-2 mb-3">
        <div class="stat-card-split">
            <div class="split-icon bg-primary"><i class="fas fa-calendar-check"></i></div>
            <div class="split-content">
                <p class="stat-label">Total</p>
                <h4 class="stat-value"><?php echo number_format($stats['total']); ?></h4>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-4 col-lg-2 mb-3">
        <div class="stat-card-split">
            <div class="split-icon bg-info"><i class="fas fa-clock"></i></div>
            <div class="split-content">
                <p class="stat-label">Scheduled</p>
                <h4 class="stat-value"><?php echo number_format($stats['scheduled']); ?></h4>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-4 col-lg-2 mb-3">
        <div class="stat-card-split">
            <div class="split-icon bg-success"><i class="fas fa-check-circle"></i></div>
            <div class="split-content">
                <p class="stat-label">Completed</p>
                <h4 class="stat-value"><?php echo number_format($stats['completed']); ?></h4>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-4 col-lg-2 mb-3">
        <div class="stat-card-split">
            <div class="split-icon bg-danger"><i class="fas fa-times-circle"></i></div>
            <div class="split-content">
                <p class="stat-label">Cancelled</p>
                <h4 class="stat-value"><?php echo number_format($stats['cancelled']); ?></h4>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-4 col-lg-2 mb-3">
        <div class="stat-card-split">
            <div class="split-icon bg-warning"><i class="fas fa-calendar-day"></i></div>
            <div class="split-content">
                <p class="stat-label">Today</p>
                <h4 class="stat-value"><?php echo number_format($stats['today']); ?></h4>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-4 col-lg-2 mb-3">
        <div class="stat-card-split">
            <div class="split-icon bg-secondary"><i class="fas fa-calendar-week"></i></div>
            <div class="split-content">
                <p class="stat-label">This Week</p>
                <h4 class="stat-value"><?php echo number_format($stats['this_week']); ?></h4>
            </div>
        </div>
    </div>
</div>

<!-- Filters Card -->
<div class="card mb-4">
    <div class="card-header">
        <h4 class="card-title mb-0"><i class="fas fa-filter me-2"></i>Filters</h4>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Search</label>
                <input type="text" class="form-control" name="search" value="<?php echo htmlspecialchars($search ?? ''); ?>" placeholder="Patient, ID, doctor...">
            </div>
            
            <div class="col-md-2">
                <label class="form-label">Status</label>
                <select id="status_filter" class="form-select select2-filter" name="status" data-placeholder="All Status">
                    <option value="">All Status</option>
                    <option value="scheduled" <?php echo $status_filter === 'scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                    <option value="confirmed" <?php echo $status_filter === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                    <option value="in_progress" <?php echo $status_filter === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                    <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                    <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    <option value="no_show" <?php echo $status_filter === 'no_show' ? 'selected' : ''; ?>>No Show</option>
                </select>
            </div>
            
            <div class="col-md-2">
                <label class="form-label">
                    Department
                    <?php if (!$is_admin): ?><i class="fas fa-lock text-warning ms-1" title="Restricted"></i><?php endif; ?>
                </label>
                <select id="department_filter" class="form-select select2-filter" name="department" data-placeholder="All Departments" <?php echo !$is_admin ? 'disabled' : ''; ?>>
                    <option value="">All Departments</option>
                    <?php foreach ($departments as $dept): ?>
                    <option value="<?php echo $dept['id']; ?>" <?php echo $department_filter == $dept['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($dept['name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-2">
                <label class="form-label">Doctor</label>
                <select id="doctor_filter" class="form-select select2-filter" name="doctor" data-placeholder="All Doctors">
                    <option value="">All Doctors</option>
                    <?php foreach ($doctors as $doctor): ?>
                    <option value="<?php echo $doctor['id']; ?>" data-department="<?php echo $doctor['department_id'] ?? ''; ?>" <?php echo $doctor_filter == $doctor['id'] ? 'selected' : ''; ?>>
                        Dr. <?php echo htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-3 d-flex align-items-end gap-2">
                <div class="flex-grow-1">
                    <label class="form-label">Date Range</label>
                    <div class="input-group">
                        <input type="date" class="form-control" name="date_from" value="<?php echo htmlspecialchars($date_from ?? ''); ?>">
                        <span class="input-group-text">to</span>
                        <input type="date" class="form-control" name="date_to" value="<?php echo htmlspecialchars($date_to ?? ''); ?>">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i>
                </button>
                <a href="list.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Appointments Table -->
<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h4 class="card-title mb-0">
                <i class="fas fa-list me-2"></i>Appointments List
                <span class="badge bg-primary ms-2"><?php echo number_format($total_appointments); ?></span>
            </h4>
            <div class="d-flex gap-2">
                <a href="book.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus me-1"></i>New Appointment
                </a>
                <div class="btn-group">
                    <button type="button" class="btn btn-success btn-sm btn-export-excel" data-table="appointmentsTable" data-filename="appointments_<?php echo date('Y-m-d'); ?>" title="Export to Excel">
                        <i class="fas fa-file-excel me-1"></i>Excel
                    </button>
                    <button type="button" class="btn btn-danger btn-sm btn-export-pdf" data-table="appointmentsTable" data-title="Appointments List - <?php echo date('M d, Y'); ?>" title="Export to PDF">
                        <i class="fas fa-file-pdf me-1"></i>PDF
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm btn-export-print" data-table="appointmentsTable" data-title="Appointments List - <?php echo date('M d, Y'); ?>" title="Print">
                        <i class="fas fa-print"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover table-striped mb-0" id="appointmentsTable">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 60px;">Slot</th>
                        <th style="width: 100px;">Date</th>
                        <th style="min-width: 180px;">Patient</th>
                        <th style="min-width: 180px;">Department / Doctor</th>
                        <th class="text-center" style="width: 80px;">Type</th>
                        <th class="text-center" style="width: 90px;">Status</th>
                        <th class="text-center" style="width: 70px;">Payment</th>
                        <th class="text-center" style="width: 60px;">Source</th>
                        <th class="text-center" style="width: 90px;">Booked</th>
                        <th class="text-center" style="width: 100px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($appointments)): ?>
                        <?php foreach ($appointments as $appointment): 
                            // Check display_slot_times setting (1 = show time, 0 = show slot number only)
                            $display_slot_times = isset($appointment['display_slot_times']) ? (int)$appointment['display_slot_times'] : 1;
                            
                            // Calculate slot time from schedule start time and slot number
                            $slot_time = null;
                            if (!empty($appointment['schedule_start_time']) && !empty($appointment['slot_number']) && !empty($appointment['slot_duration'])) {
                                $start = strtotime($appointment['schedule_start_time']);
                                $offset_minutes = ($appointment['slot_number'] - 1) * $appointment['slot_duration'];
                                $slot_time = date('h:i A', $start + ($offset_minutes * 60));
                            }
                        ?>
                        <tr>
                            <!-- Slot Column -->
                            <td class="text-center">
                                <?php if (isset($appointment['slot_number']) && $appointment['slot_number']): ?>
                                    <span class="badge bg-info">#<?php echo $appointment['slot_number']; ?></span>
                                    <?php if ($display_slot_times == 1 && $slot_time): ?>
                                        <div class="small text-muted"><?php echo $slot_time; ?></div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            
                            <!-- Date/Time -->
                            <td>
                                <div class="fw-bold text-primary"><?php echo date('M d, Y', strtotime($appointment['appointment_date'])); ?></div>
                                <?php if ($display_slot_times == 1): ?>
                                    <small class="text-muted"><?php echo date('h:i A', strtotime($appointment['appointment_time'])); ?></small>
                                <?php endif; ?>
                            </td>
                            
                            <!-- Patient Info -->
                            <td class="patient-info">
                                <div class="d-flex align-items-center">
                                    <div class="avatar avatar-sm me-2">
                                        <div class="avatar-title rounded-circle bg-primary">
                                            <?php echo strtoupper(substr($appointment['patient_name'] ?? 'N', 0, 1)); ?>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="fw-bold"><?php echo htmlspecialchars($appointment['patient_name'] ?? 'N/A'); ?></div>
                                        <small class="text-muted"><?php echo htmlspecialchars($appointment['patient_id'] ?? 'N/A'); ?></small>
                                    </div>
                                </div>
                            </td>
                            
                            <!-- Department / Doctor -->
                            <td>
                                <div>
                                    <span class="badge bg-light text-dark mb-1"><?php echo htmlspecialchars($appointment['department_name'] ?? 'N/A'); ?></span>
                                </div>
                                <?php if ($appointment['doctor_name']): ?>
                                    <small><i class="fas fa-user-md text-info me-1"></i>Dr. <?php echo htmlspecialchars($appointment['doctor_name']); ?></small>
                                <?php else: ?>
                                    <small class="text-muted"><i>Not assigned</i></small>
                                <?php endif; ?>
                            </td>
                            
                            <!-- Type -->
                            <td class="text-center">
                                <?php if ($appointment['appointment_type_name']): ?>
                                    <span class="badge" style="background-color: <?php echo $appointment['appointment_type_color'] ?: '#6c757d'; ?>; font-size: 0.7rem;">
                                        <?php echo htmlspecialchars($appointment['appointment_type_name']); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-secondary" style="font-size: 0.7rem;">Standard</span>
                                <?php endif; ?>
                            </td>
                            
                            <!-- Status -->
                            <td class="text-center">
                                <?php
                                $status_config = [
                                    'scheduled' => ['class' => 'bg-info', 'icon' => 'fa-clock'],
                                    'confirmed' => ['class' => 'bg-primary', 'icon' => 'fa-check'],
                                    'in_progress' => ['class' => 'bg-warning text-dark', 'icon' => 'fa-spinner'],
                                    'completed' => ['class' => 'bg-success', 'icon' => 'fa-check-circle'],
                                    'cancelled' => ['class' => 'bg-danger', 'icon' => 'fa-times-circle'],
                                    'no_show' => ['class' => 'bg-warning text-dark', 'icon' => 'fa-user-times'],
                                    'rescheduled' => ['class' => 'bg-secondary', 'icon' => 'fa-calendar-alt'],
                                    'no_arrived' => ['class' => 'bg-warning text-dark', 'icon' => 'fa-exclamation-triangle']
                                ];
                                $status = $appointment['status'];
                                $config = $status_config[$status] ?? ['class' => 'bg-secondary', 'icon' => 'fa-question'];
                                ?>
                                <span class="badge <?php echo $config['class']; ?>" style="font-size:0.7rem;">
                                    <i class="fas <?php echo $config['icon']; ?> me-1"></i><?php echo ucfirst(str_replace('_', ' ', $status)); ?>
                                </span>
                            </td>
                            
                            <!-- Payment Status -->
                            <td class="text-center">
                                <?php
                                $payment_config = [
                                    'pending' => ['class' => 'bg-warning text-dark', 'icon' => 'fa-clock', 'label' => 'Pending'],
                                    'paid' => ['class' => 'bg-success', 'icon' => 'fa-check', 'label' => 'Paid'],
                                    'partially_paid' => ['class' => 'bg-info', 'icon' => 'fa-adjust', 'label' => 'Partial'],
                                    'waived' => ['class' => 'bg-secondary', 'icon' => 'fa-ban', 'label' => 'Waived']
                                ];
                                $payment = $appointment['payment_status'] ?? 'pending';
                                $pay_config = $payment_config[$payment] ?? ['class' => 'bg-secondary', 'icon' => 'fa-question', 'label' => 'Unknown'];
                                ?>
                                <span class="badge <?php echo $pay_config['class']; ?>" style="font-size:0.65rem;" title="<?php echo $pay_config['label']; ?>">
                                    <i class="fas <?php echo $pay_config['icon']; ?>"></i>
                                </span>
                            </td>
                            
                            <!-- Booking Source -->
                            <td class="text-center">
                                <?php
                                $source_config = [
                                    'walk_in' => ['icon' => 'fa-walking', 'color' => 'text-primary', 'label' => 'Walk-in'],
                                    'phone' => ['icon' => 'fa-phone', 'color' => 'text-success', 'label' => 'Phone'],
                                    'online' => ['icon' => 'fa-globe', 'color' => 'text-info', 'label' => 'Online'],
                                    'referral' => ['icon' => 'fa-user-friends', 'color' => 'text-warning', 'label' => 'Referral'],
                                    'emergency' => ['icon' => 'fa-ambulance', 'color' => 'text-danger', 'label' => 'Emergency']
                                ];
                                $source = $appointment['booking_source'] ?? 'walk_in';
                                $src_config = $source_config[$source] ?? ['icon' => 'fa-question', 'color' => 'text-muted', 'label' => 'Unknown'];
                                ?>
                                <i class="fas <?php echo $src_config['icon']; ?> <?php echo $src_config['color']; ?>" title="<?php echo $src_config['label']; ?>"></i>
                            </td>
                            
                            <!-- Booked On -->
                            <td class="text-center">
                                <?php if (!empty($appointment['booking_datetime'])): ?>
                                    <div class="small text-muted"><?php echo date('M d', strtotime($appointment['booking_datetime'])); ?></div>
                                    <div class="small text-muted"><?php echo date('h:i A', strtotime($appointment['booking_datetime'])); ?></div>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            
                            <!-- Actions -->
                            <td class="text-center">
                                <div class="btn-group btn-group-sm" role="group">
                                    <button class="btn btn-info btn-sm" onclick="viewAppointmentDetails(<?php echo $appointment['id']; ?>)" title="View">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    
                                    <?php if ($appointment['status'] === 'scheduled'): ?>
                                        <button class="btn btn-success btn-sm" onclick="checkInAppointment(<?php echo $appointment['id']; ?>)" title="Check In">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    <?php endif; ?>
                                    
                                    <?php if ($appointment['status'] === 'confirmed'): ?>
                                        <button class="btn btn-primary btn-sm" onclick="markCompleted(<?php echo $appointment['id']; ?>)" title="Complete">
                                            <i class="fas fa-check-circle"></i>
                                        </button>
                                        <button class="btn btn-warning btn-sm" onclick="markNoShow(<?php echo $appointment['id']; ?>)" title="No Show">
                                            <i class="fas fa-user-times"></i>
                                        </button>
                                    <?php endif; ?>
                                    
                                    <?php if (in_array($appointment['status'], ['scheduled', 'confirmed'])): ?>
                                        <a href="edit.php?id=<?php echo $appointment['id']; ?>" class="btn btn-secondary btn-sm" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="text-center py-5">
                                <div class="empty-state">
                                    <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">No appointments found</h5>
                                    <p class="text-muted mb-0">Try adjusting your filters or search criteria.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<!-- Pagination -->
<?php if ($total_pages > 1): ?>
<div class="d-flex justify-content-between align-items-center mt-3">
    <div class="text-muted">
        <small>
            Showing <?php echo (($page - 1) * $limit) + 1; ?> 
            to <?php echo min($page * $limit, $total_appointments); ?> 
            of <?php echo number_format($total_appointments); ?> appointments
        </small>
    </div>
    <nav aria-label="Appointments pagination">
        <ul class="pagination pagination-sm mb-0">
            <?php if ($page > 1): ?>
            <li class="page-item">
                <a class="page-link" href="?page=1&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>&department=<?php echo urlencode($department_filter); ?>&doctor=<?php echo urlencode($doctor_filter); ?>">
                    <i class="fas fa-angle-double-left"></i>
                </a>
            </li>
            <li class="page-item">
                <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>&department=<?php echo urlencode($department_filter); ?>&doctor=<?php echo urlencode($doctor_filter); ?>">
                    <i class="fas fa-angle-left"></i>
                </a>
            </li>
            <?php endif; ?>
            
            <?php 
            $start_page = max(1, $page - 2);
            $end_page = min($total_pages, $page + 2);
            
            if ($start_page > 1): ?>
                <li class="page-item disabled"><span class="page-link">...</span></li>
            <?php endif; ?>
            
            <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>&department=<?php echo urlencode($department_filter); ?>&doctor=<?php echo urlencode($doctor_filter); ?>">
                    <?php echo $i; ?>
                </a>
            </li>
            <?php endfor; ?>
            
            <?php if ($end_page < $total_pages): ?>
                <li class="page-item disabled"><span class="page-link">...</span></li>
            <?php endif; ?>
            
            <?php if ($page < $total_pages): ?>
            <li class="page-item">
                <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>&department=<?php echo urlencode($department_filter); ?>&doctor=<?php echo urlencode($doctor_filter); ?>">
                    <i class="fas fa-angle-right"></i>
                </a>
            </li>
            <li class="page-item">
                <a class="page-link" href="?page=<?php echo $total_pages; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>&department=<?php echo urlencode($department_filter); ?>&doctor=<?php echo urlencode($doctor_filter); ?>">
                    <i class="fas fa-angle-double-right"></i>
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </nav>
</div>
<?php endif; ?>

<!-- Appointment Details Modal -->
<div class="modal fade" id="appointmentDetailsModal" tabindex="-1" aria-labelledby="appointmentDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="appointmentDetailsModalLabel">
                    <i class="fas fa-calendar-check me-2"></i>Appointment Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="appointmentDetailsContent">
                <div class="text-center py-3">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" onclick="printAppointmentDetails()">
                    <i class="fas fa-print me-2"></i>Print
                </button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
let currentAppointmentId = null;

function viewAppointmentDetails(appointmentId) {
    currentAppointmentId = appointmentId;
    $('#appointmentDetailsModal').modal('show');
    
    $.ajax({
        url: 'view_details.php',
        type: 'GET',
        data: { id: appointmentId },
        success: function(response) {
            $('#appointmentDetailsContent').html(response);
        },
        error: function() {
            $('#appointmentDetailsContent').html(
                '<div class="alert alert-danger">' +
                '<i class="fas fa-exclamation-triangle me-2"></i>' +
                'Error loading appointment details. Please try again.' +
                '</div>'
            );
        }
    });
}

function printAppointmentDetails() {
    if (currentAppointmentId) {
        window.open('appointment_slip.php?appointment_id=' + currentAppointmentId, '_blank');
    }
}

function checkInAppointment(appointmentId) {
    if (confirm('Check in this appointment? This will change status from Scheduled to Confirmed.')) {
        $.ajax({
            url: 'checkin.php',
            type: 'POST',
            data: { appointment_id: appointmentId, action: 'checkin' },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert('Error: ' + (response.message || 'Failed to check in appointment'));
                }
            },
            error: function() {
                alert('Error: Failed to process check-in request');
            }
        });
    }
}

function markCompleted(appointmentId) {
    if (confirm('Mark this appointment as completed?')) {
        $.ajax({
            url: 'checkin.php',
            type: 'POST',
            data: { appointment_id: appointmentId, action: 'mark_completed' },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert('Error: ' + (response.message || 'Failed to mark appointment as completed'));
                }
            },
            error: function() {
                alert('Error: Failed to process completion request');
            }
        });
    }
}

function markNoShow(appointmentId) {
    if (confirm('Mark this appointment as "No Show"?')) {
        $.ajax({
            url: 'checkin.php',
            type: 'POST',
            data: { appointment_id: appointmentId, action: 'mark_no_show' },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert('Error: ' + (response.message || 'Failed to mark appointment as no show'));
                }
            },
            error: function() {
                alert('Error: Failed to process no show request');
            }
        });
    }
}

$(document).ready(function() {
    // Select2 is initialized globally in initial.php
    
    // Initialize DataTable (uses system DataTables from footer.php)
    if ($('#appointmentsTable tbody tr').length > 0 && !$('#appointmentsTable tbody tr td[colspan]').length) {
        $('#appointmentsTable').DataTable({
            pageLength: 25,
            ordering: true,
            searching: false,
            paging: false,
            info: false,
            columnDefs: [
                { orderable: false, targets: [9] }
            ],
            order: [[1, 'desc'], [0, 'asc']],
            responsive: true
        });
    }
    
    // Handle department change to filter doctors
    $('#department_filter').on('change', function() {
        const departmentId = $(this).val();
        const doctorFilter = $('#doctor_filter');
        
        // Destroy and reinitialize Select2 for doctor filter
        doctorFilter.select2('destroy');
        
        if (departmentId) {
            doctorFilter.find('option').each(function() {
                const $option = $(this);
                const doctorDept = $option.data('department');
                
                if ($option.val() === '' || doctorDept == departmentId) {
                    $option.prop('disabled', false);
                } else {
                    $option.prop('disabled', true);
                    if ($option.is(':selected')) {
                        doctorFilter.val('');
                    }
                }
            });
        } else {
            doctorFilter.find('option').prop('disabled', false);
        }
        
        // Reinitialize Select2
        doctorFilter.select2({
            theme: 'bootstrap-5',
            width: '100%',
            allowClear: true,
            placeholder: 'All Doctors'
        });
    });
    
});
</script>
