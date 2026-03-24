<?php
require_once '../../config/config.php';
require_once '../../includes/core/auth.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: ' . url('auth/login.php'));
    exit();
}

$pageTitle = "Weekly Schedule Overview";

try {
    $pdo = getDatabaseConnection();
    
    // Get selected week (default to current week)
    $week_start = $_GET['week'] ?? date('Y-m-d', strtotime('monday this week'));
    $week_end = date('Y-m-d', strtotime($week_start . ' +6 days'));
    
    // Get selected doctor (if any)
    $selected_doctor = $_GET['doctor'] ?? '';
    
    // Get all doctors for the filter
    $doctors_stmt = $pdo->query("
        SELECT e.id, e.first_name, e.last_name, e.employee_id
        FROM employees e 
        WHERE e.status = 'active' 
        AND (e.medical_license_number IS NOT NULL AND e.medical_license_number != '')
        ORDER BY e.first_name, e.last_name
    ");
    $doctors = $doctors_stmt->fetchAll();
    
    // Build the schedule query
    $schedule_query = "
        SELECT s.*, 
               CONCAT(e.first_name, ' ', e.last_name) as doctor_name,
               e.employee_id,
               d.name as department_name,
               at.name as appointment_type_name,
               at.code as appointment_type_code
        FROM appointment_schedules s
        LEFT JOIN employees e ON s.doctor_id = e.id
        LEFT JOIN departments d ON s.department_id = d.id
        LEFT JOIN appointment_types at ON s.appointment_type_id = at.id
        WHERE s.status = 'active'
        AND s.effective_from <= ?
        AND (s.effective_to IS NULL OR s.effective_to >= ?)
    ";
    
    $params = [$week_end, $week_start];
    
    if ($selected_doctor) {
        $schedule_query .= " AND s.doctor_id = ?";
        $params[] = $selected_doctor;
    }
    
    $schedule_query .= " ORDER BY e.first_name, e.last_name, 
                        FIELD(s.day_of_week, 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'),
                        s.start_time";
    
    $schedules_stmt = $pdo->prepare($schedule_query);
    $schedules_stmt->execute($params);
    $schedules = $schedules_stmt->fetchAll();
    
    // Group schedules by doctor and day
    $weekly_schedule = [];
    foreach ($schedules as $schedule) {
        $doctor_id = $schedule['doctor_id'];
        $day = $schedule['day_of_week'];
        
        if (!isset($weekly_schedule[$doctor_id])) {
            $weekly_schedule[$doctor_id] = [
                'doctor_name' => $schedule['doctor_name'],
                'employee_id' => $schedule['employee_id'],
                'department_name' => $schedule['department_name'],
                'days' => []
            ];
        }
        
        if (!isset($weekly_schedule[$doctor_id]['days'][$day])) {
            $weekly_schedule[$doctor_id]['days'][$day] = [];
        }
        
        $weekly_schedule[$doctor_id]['days'][$day][] = $schedule;
    }
    
} catch (Exception $e) {
    error_log("Error in weekly schedule: " . $e->getMessage());
    $schedules = [];
    $weekly_schedule = [];
    $doctors = [];
}

// Days of week for display
$days_of_week = [
    'monday' => 'Monday',
    'tuesday' => 'Tuesday', 
    'wednesday' => 'Wednesday',
    'thursday' => 'Thursday',
    'friday' => 'Friday',
    'saturday' => 'Saturday',
    'sunday' => 'Sunday'
];

// Get week navigation
$prev_week = date('Y-m-d', strtotime($week_start . ' -7 days'));
$next_week = date('Y-m-d', strtotime($week_start . ' +7 days'));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <title><?php echo $pageTitle; ?> - <?php echo APP_NAME; ?></title>
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />

    <!-- Fonts and icons -->
    <script src="<?php echo asset('js/plugin/webfont/webfont.min.js'); ?>"></script>
    <script>
        WebFont.load({
            google: { families: ["Public Sans:300,400,500,600,700"] },
            custom: {
                families: ["Font Awesome 5 Solid", "Font Awesome 5 Regular", "Font Awesome 5 Brands", "simple-line-icons"],
                urls: ["<?php echo asset('css/fonts.min.css'); ?>"],
            },
            active: function () {
                sessionStorage.fonts = true;
            },
        });
    </script>

    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    
    <style>
        .schedule-grid {
            display: grid;
            grid-template-columns: 200px repeat(7, 1fr);
            gap: 1px;
            background: #dee2e6;
            border: 1px solid #dee2e6;
        }
        .schedule-header {
            background: #007bff;
            color: white;
            padding: 1rem;
            font-weight: 600;
            text-align: center;
        }
        .schedule-doctor {
            background: #f8f9fa;
            padding: 1rem;
            font-weight: 600;
            border-right: 2px solid #dee2e6;
        }
        .schedule-cell {
            background: white;
            padding: 0.5rem;
            min-height: 120px;
            position: relative;
        }
        .schedule-slot {
            background: #e3f2fd;
            border: 1px solid #1976d2;
            border-radius: 4px;
            padding: 0.25rem 0.5rem;
            margin: 0.25rem 0;
            font-size: 0.8rem;
        }
        .emergency-slot {
            background: #ffebee;
            border-color: #d32f2f;
        }
        .week-nav {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 1rem;
        }
        .filter-card {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 10px;
            padding: 1rem;
        }
        @media (max-width: 768px) {
            .schedule-grid {
                display: block;
            }
            .schedule-header, .schedule-doctor, .schedule-cell {
                border: 1px solid #dee2e6;
                margin-bottom: 1px;
            }
        }
    </style>
</head>

<body>
    <div class="wrapper">
        <?php include '../../includes/sidebar.php'; ?>

        <div class="main-panel">
            <?php include '../../includes/navbar.php'; ?>

            <div class="container">
                <div class="page-inner">
                    <!-- Page Header -->
                    <div class="page-header">
                        <h3 class="fw-bold mb-3">
                            <i class="fas fa-calendar-week me-2 text-primary"></i><?php echo $pageTitle; ?>
                        </h3>
                        <ul class="breadcrumbs mb-3">
                            <li class="nav-home">
                                <a href="<?php echo url('index.php'); ?>">
                                    <i class="icon-home"></i>
                                </a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="<?php echo url('appointments/index.php'); ?>">Appointments</a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="<?php echo url('appointments/schedules/index.php'); ?>">Schedules</a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item active">
                                Weekly Overview
                            </li>
                        </ul>
                    </div>

                    <!-- Week Navigation and Filters -->
                    <div class="row mb-4">
                        <div class="col-md-8">
                            <div class="week-nav">
                                <div class="d-flex justify-content-between align-items-center">
                                    <a href="?week=<?php echo $prev_week; ?><?php echo $selected_doctor ? '&doctor=' . $selected_doctor : ''; ?>" 
                                       class="btn btn-light btn-sm">
                                        <i class="fas fa-chevron-left me-1"></i>Previous Week
                                    </a>
                                    <div class="text-center">
                                        <h5 class="mb-0">
                                            <?php echo date('M d', strtotime($week_start)); ?> - 
                                            <?php echo date('M d, Y', strtotime($week_end)); ?>
                                        </h5>
                                        <small class="opacity-75">Week of <?php echo date('F d, Y', strtotime($week_start)); ?></small>
                                    </div>
                                    <a href="?week=<?php echo $next_week; ?><?php echo $selected_doctor ? '&doctor=' . $selected_doctor : ''; ?>" 
                                       class="btn btn-light btn-sm">
                                        Next Week<i class="fas fa-chevron-right ms-1"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="filter-card">
                                <form method="GET" class="d-flex">
                                    <input type="hidden" name="week" value="<?php echo $week_start; ?>">
                                    <select name="doctor" class="form-select me-2">
                                        <option value="">All Doctors</option>
                                        <?php foreach ($doctors as $doctor): ?>
                                            <option value="<?php echo $doctor['id']; ?>" <?php echo $selected_doctor == $doctor['id'] ? 'selected' : ''; ?>>
                                                Dr. <?php echo htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-filter"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="d-flex gap-2 flex-wrap">
                                <a href="<?php echo url('appointments/schedules/index.php'); ?>" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Add New Schedule
                                </a>
                                <a href="?week=<?php echo date('Y-m-d', strtotime('monday this week')); ?><?php echo $selected_doctor ? '&doctor=' . $selected_doctor : ''; ?>" 
                                   class="btn btn-outline-primary">
                                    <i class="fas fa-calendar-day me-2"></i>Current Week
                                </a>
                                <button class="btn btn-outline-success" onclick="window.print()">
                                    <i class="fas fa-print me-2"></i>Print Schedule
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Weekly Schedule Grid -->
                    <div class="card">
                        <div class="card-body p-0">
                            <?php if (empty($weekly_schedule)): ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-calendar-times fa-4x text-muted mb-3"></i>
                                    <h5 class="text-muted">No schedules found for this week</h5>
                                    <p class="text-muted">
                                        <?php if ($selected_doctor): ?>
                                            The selected doctor has no active schedules for this week.
                                        <?php else: ?>
                                            No doctors have active schedules for this week.
                                        <?php endif; ?>
                                    </p>
                                </div>
                            <?php else: ?>
                                <div class="schedule-grid">
                                    <!-- Header Row -->
                                    <div class="schedule-header">Doctor</div>
                                    <?php foreach ($days_of_week as $day_key => $day_name): ?>
                                        <div class="schedule-header">
                                            <?php echo $day_name; ?>
                                            <br><small><?php echo date('M d', strtotime($week_start . ' +' . (array_search($day_key, array_keys($days_of_week))) . ' days')); ?></small>
                                        </div>
                                    <?php endforeach; ?>
                                    
                                    <!-- Doctor Rows -->
                                    <?php foreach ($weekly_schedule as $doctor_id => $doctor_data): ?>
                                        <div class="schedule-doctor">
                                            <div class="fw-bold">Dr. <?php echo htmlspecialchars($doctor_data['doctor_name']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($doctor_data['employee_id']); ?></small>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($doctor_data['department_name']); ?></small>
                                        </div>
                                        
                                        <?php foreach ($days_of_week as $day_key => $day_name): ?>
                                            <div class="schedule-cell">
                                                <?php if (isset($doctor_data['days'][$day_key])): ?>
                                                    <?php foreach ($doctor_data['days'][$day_key] as $schedule): ?>
                                                        <div class="schedule-slot <?php echo $schedule['is_emergency_slot'] ? 'emergency-slot' : ''; ?>">
                                                            <div class="fw-bold">
                                                                <?php echo date('H:i', strtotime($schedule['start_time'])); ?> - 
                                                                <?php echo date('H:i', strtotime($schedule['end_time'])); ?>
                                                            </div>
                                                            <div style="font-size: 0.7rem;">
                                                                <?php echo $schedule['slot_duration']; ?>min | 
                                                                Max <?php echo $schedule['max_patients']; ?>
                                                                <?php if ($schedule['is_emergency_slot']): ?>
                                                                    <br><span class="text-danger">Emergency</span>
                                                                <?php endif; ?>
                                                                <?php if ($schedule['appointment_type_name']): ?>
                                                                    <br><span class="text-info"><?php echo htmlspecialchars($schedule['appointment_type_code']); ?></span>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <div class="text-muted text-center" style="font-size: 0.8rem; padding-top: 2rem;">
                                                        No schedule
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Schedule Statistics -->
                    <?php if (!empty($weekly_schedule)): ?>
                        <div class="row mt-4">
                            <div class="col-md-3">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <div class="avatar avatar-xl bg-primary mb-3">
                                            <i class="fas fa-user-md text-white"></i>
                                        </div>
                                        <h5 class="fw-bold"><?php echo count($weekly_schedule); ?></h5>
                                        <p class="text-muted mb-0">Active Doctors</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <div class="avatar avatar-xl bg-success mb-3">
                                            <i class="fas fa-calendar-check text-white"></i>
                                        </div>
                                        <h5 class="fw-bold"><?php echo count($schedules); ?></h5>
                                        <p class="text-muted mb-0">Total Schedules</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <div class="avatar avatar-xl bg-warning mb-3">
                                            <i class="fas fa-exclamation-triangle text-white"></i>
                                        </div>
                                        <h5 class="fw-bold">
                                            <?php echo count(array_filter($schedules, function($s) { return $s['is_emergency_slot']; })); ?>
                                        </h5>
                                        <p class="text-muted mb-0">Emergency Slots</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <div class="avatar avatar-xl bg-info mb-3">
                                            <i class="fas fa-clock text-white"></i>
                                        </div>
                                        <h5 class="fw-bold">
                                            <?php 
                                            $total_hours = 0;
                                            foreach ($schedules as $schedule) {
                                                $start = new DateTime($schedule['start_time']);
                                                $end = new DateTime($schedule['end_time']);
                                                $diff = $start->diff($end);
                                                $total_hours += $diff->h + ($diff->i / 60);
                                            }
                                            echo round($total_hours, 1);
                                            ?>
                                        </h5>
                                        <p class="text-muted mb-0">Total Hours</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php include '../../includes/footer.php'; ?>
        </div>
    </div>

    <!-- Core JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>

    <!-- jQuery Scrollbar -->
    <script src="<?php echo asset('js/plugin/jquery-scrollbar/jquery.scrollbar.min.js'); ?>"></script>

    <!-- Kaiadmin JS -->
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>

    <script>
        // Auto-refresh every 5 minutes
        setTimeout(function() {
            location.reload();
        }, 300000);

        // Print styles
        window.addEventListener('beforeprint', function() {
            document.body.classList.add('printing');
        });

        window.addEventListener('afterprint', function() {
            document.body.classList.remove('printing');
        });
    </script>

    <style>
        @media print {
            .sidebar, .navbar, .page-header, .btn, .card-header {
                display: none !important;
            }
            .main-panel {
                margin-left: 0 !important;
            }
            .schedule-grid {
                break-inside: avoid;
            }
            .schedule-slot {
                border: 1px solid #000 !important;
                background: #f0f0f0 !important;
            }
        }
    </style>
</body>
</html>
