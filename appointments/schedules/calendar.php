<?php
require_once '../../config/config.php';
require_once '../../includes/core/auth.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: ' . url('auth/login.php'));
    exit();
}

$pageTitle = "OPD Calendar View";

try {
    $pdo = getDatabaseConnection();
    
    // Get selected month (default to current month)
    $selected_month = $_GET['month'] ?? date('Y-m');
    $month_start = $selected_month . '-01';
    $month_end = date('Y-m-t', strtotime($month_start));
    
    // Get selected department (if any)
    $selected_department = $_GET['department'] ?? '';
    
    // Get all departments for the filter
    $departments_stmt = $pdo->query("SELECT id, name FROM departments WHERE status = 'active' AND is_clinical = 1 ORDER BY name");
    $departments = $departments_stmt->fetchAll();
    
    // Build the OPD schedule query
    $schedule_query = "
        SELECT s.*, 
               CONCAT(e.first_name, ' ', e.last_name) as doctor_name,
               e.employee_id,
               d.name as department_name,
               at.name as appointment_type_name,
               (SELECT COUNT(*) FROM appointments a WHERE a.schedule_id = s.id AND a.status != 'cancelled') as booked_appointments
        FROM appointment_schedules s
        LEFT JOIN employees e ON s.doctor_id = e.id
        LEFT JOIN departments d ON s.department_id = d.id
        LEFT JOIN appointment_types at ON s.appointment_type_id = at.id
        WHERE s.status = 'active'
        AND s.schedule_date >= ?
        AND s.schedule_date <= ?
    ";
    
    $params = [$month_start, $month_end];
    
    if ($selected_department) {
        $schedule_query .= " AND s.department_id = ?";
        $params[] = $selected_department;
    }
    
    $schedule_query .= " ORDER BY s.schedule_date, s.start_time";
    
    $schedules_stmt = $pdo->prepare($schedule_query);
    $schedules_stmt->execute($params);
    $schedules = $schedules_stmt->fetchAll();
    
    // Group schedules by date
    $calendar_data = [];
    foreach ($schedules as $schedule) {
        $date = $schedule['schedule_date'];
        if (!isset($calendar_data[$date])) {
            $calendar_data[$date] = [];
        }
        $calendar_data[$date][] = $schedule;
    }
    
    // Generate calendar dates
    $start_date = new DateTime($month_start);
    $end_date = new DateTime($month_end);
    $calendar_weeks = [];
    
    // Start from the first Sunday of the month view
    $current_date = clone $start_date;
    $current_date->modify('first day of this month');
    while ($current_date->format('w') != 0) { // 0 = Sunday
        $current_date->modify('-1 day');
    }
    
    // Generate weeks
    while ($current_date <= $end_date || $current_date->format('w') != 0) {
        $week_start = clone $current_date;
        $week = [];
        
        for ($i = 0; $i < 7; $i++) {
            $week[] = [
                'date' => $current_date->format('Y-m-d'),
                'day' => $current_date->format('j'),
                'is_current_month' => $current_date->format('Y-m') === $selected_month,
                'is_today' => $current_date->format('Y-m-d') === date('Y-m-d'),
                'schedules' => $calendar_data[$current_date->format('Y-m-d')] ?? []
            ];
            $current_date->modify('+1 day');
        }
        
        $calendar_weeks[] = $week;
        
        if ($current_date > $end_date && $current_date->format('w') == 0) {
            break;
        }
    }
    
} catch (Exception $e) {
    error_log("Error in OPD calendar: " . $e->getMessage());
    $schedules = [];
    $calendar_data = [];
    $departments = [];
    $calendar_weeks = [];
}

// Get month navigation
$prev_month = date('Y-m', strtotime($selected_month . '-01 -1 month'));
$next_month = date('Y-m', strtotime($selected_month . '-01 +1 month'));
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
        .calendar-container {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        .calendar-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
        }
        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 1px;
            background: #e9ecef;
        }
        .calendar-day-header {
            background: #f8f9fa;
            padding: 1rem;
            text-align: center;
            font-weight: 600;
            color: #495057;
        }
        .calendar-day {
            background: white;
            min-height: 120px;
            padding: 0.5rem;
            position: relative;
            border-bottom: 1px solid #e9ecef;
        }
        .calendar-day.other-month {
            background: #f8f9fa;
            color: #6c757d;
        }
        .calendar-day.today {
            background: #fff3cd;
            border: 2px solid #ffc107;
        }
        .day-number {
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        .today .day-number {
            background: #ffc107;
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
        }
        .opd-session {
            background: #e3f2fd;
            border: 1px solid #2196f3;
            border-radius: 4px;
            padding: 0.25rem;
            margin: 0.125rem 0;
            font-size: 0.7rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .opd-session:hover {
            background: #2196f3;
            color: white;
            transform: scale(1.02);
        }
        .opd-session.emergency {
            background: #ffebee;
            border-color: #f44336;
        }
        .opd-session.emergency:hover {
            background: #f44336;
            color: white;
        }
        .opd-session.full {
            background: #ffcdd2;
            border-color: #f44336;
            opacity: 0.7;
        }
        .month-nav {
            background: white;
            border-radius: 10px;
            padding: 1rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .filter-controls {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1rem;
        }
        .stats-card {
            background: linear-gradient(135deg, #4caf50 0%, #45a049 100%);
            color: white;
            border-radius: 10px;
            padding: 1rem;
            text-align: center;
        }
        @media (max-width: 768px) {
            .calendar-grid {
                font-size: 0.8rem;
            }
            .calendar-day {
                min-height: 80px;
                padding: 0.25rem;
            }
            .opd-session {
                font-size: 0.6rem;
                padding: 0.125rem;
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
                            <i class="fas fa-calendar me-2 text-primary"></i><?php echo $pageTitle; ?>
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
                                <a href="<?php echo url('appointments/schedules/opd.php'); ?>">OPD Schedule</a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item active">
                                Calendar View
                            </li>
                        </ul>
                    </div>

                    <!-- Month Navigation and Filters -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="month-nav">
                                <div class="d-flex justify-content-between align-items-center">
                                    <a href="?month=<?php echo $prev_month; ?><?php echo $selected_department ? '&department=' . $selected_department : ''; ?>" 
                                       class="btn btn-primary btn-sm">
                                        <i class="fas fa-chevron-left me-1"></i>Previous
                                    </a>
                                    <div class="text-center">
                                        <h5 class="mb-0">
                                            <?php echo date('F Y', strtotime($selected_month . '-01')); ?>
                                        </h5>
                                    </div>
                                    <a href="?month=<?php echo $next_month; ?><?php echo $selected_department ? '&department=' . $selected_department : ''; ?>" 
                                       class="btn btn-primary btn-sm">
                                        Next<i class="fas fa-chevron-right ms-1"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="filter-controls">
                                <form method="GET">
                                    <input type="hidden" name="month" value="<?php echo $selected_month; ?>">
                                    <div class="d-flex">
                                        <select name="department" class="form-select me-2">
                                            <option value="">All Departments</option>
                                            <?php foreach ($departments as $department): ?>
                                                <option value="<?php echo $department['id']; ?>" <?php echo $selected_department == $department['id'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($department['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-filter"></i>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stats-card">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-0">OPD Sessions</h6>
                                        <small class="opacity-75">This Month</small>
                                    </div>
                                    <div class="text-end">
                                        <h4 class="mb-0"><?php echo count($schedules); ?></h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="d-flex gap-2 flex-wrap">
                                <a href="<?php echo url('appointments/schedules/opd.php'); ?>" class="btn btn-success">
                                    <i class="fas fa-plus me-2"></i>Schedule New OPD
                                </a>
                                <a href="?month=<?php echo date('Y-m'); ?><?php echo $selected_department ? '&department=' . $selected_department : ''; ?>" 
                                   class="btn btn-outline-primary">
                                    <i class="fas fa-calendar-day me-2"></i>Current Month
                                </a>
                                <button class="btn btn-outline-success" onclick="window.print()">
                                    <i class="fas fa-print me-2"></i>Print Calendar
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Calendar -->
                    <div class="calendar-container">
                        <div class="calendar-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <h4 class="mb-0">
                                    <i class="fas fa-stethoscope me-2"></i>
                                    OPD Schedule Calendar
                                </h4>
                                <div>
                                    <span class="opacity-75">
                                        <?php echo date('F Y', strtotime($selected_month . '-01')); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="calendar-grid">
                            <!-- Day Headers -->
                            <?php 
                            $day_headers = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                            foreach ($day_headers as $day): 
                            ?>
                                <div class="calendar-day-header"><?php echo $day; ?></div>
                            <?php endforeach; ?>
                            
                            <!-- Calendar Days -->
                            <?php foreach ($calendar_weeks as $week): ?>
                                <?php foreach ($week as $day): ?>
                                    <div class="calendar-day <?php echo !$day['is_current_month'] ? 'other-month' : ''; ?> <?php echo $day['is_today'] ? 'today' : ''; ?>">
                                        <div class="day-number"><?php echo $day['day']; ?></div>
                                        
                                        <?php foreach ($day['schedules'] as $schedule): ?>
                                            <?php 
                                            $is_full = $schedule['booked_appointments'] >= $schedule['total_slots'];
                                            $is_emergency = $schedule['is_emergency_slot'];
                                            $class = '';
                                            if ($is_full) $class .= ' full';
                                            if ($is_emergency) $class .= ' emergency';
                                            ?>
                                            <div class="opd-session<?php echo $class; ?>" 
                                                 title="Dr. <?php echo htmlspecialchars($schedule['doctor_name']); ?> - <?php echo htmlspecialchars($schedule['department_name']); ?>&#10;<?php echo date('h:i A', strtotime($schedule['start_time'])); ?> - <?php echo date('h:i A', strtotime($schedule['end_time'])); ?>&#10;Booked: <?php echo $schedule['booked_appointments']; ?>/<?php echo $schedule['total_slots']; ?>"
                                                 onclick="showScheduleDetails(<?php echo $schedule['id']; ?>)">
                                                <div class="fw-bold">
                                                    Dr. <?php echo htmlspecialchars(explode(' ', $schedule['doctor_name'])[0]); ?>
                                                </div>
                                                <div>
                                                    <?php echo date('H:i', strtotime($schedule['start_time'])); ?>-<?php echo date('H:i', strtotime($schedule['end_time'])); ?>
                                                </div>
                                                <div>
                                                    <?php echo $schedule['booked_appointments']; ?>/<?php echo $schedule['total_slots']; ?>
                                                    <?php if ($is_emergency): ?><i class="fas fa-exclamation-triangle ms-1"></i><?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Legend -->
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body">
                                    <h6 class="card-title">Legend</h6>
                                    <div class="d-flex flex-wrap gap-3">
                                        <div class="d-flex align-items-center">
                                            <div class="opd-session me-2" style="width: 20px; height: 20px;"></div>
                                            <span>Regular OPD Session</span>
                                        </div>
                                        <div class="d-flex align-items-center">
                                            <div class="opd-session emergency me-2" style="width: 20px; height: 20px;"></div>
                                            <span>Emergency Available</span>
                                        </div>
                                        <div class="d-flex align-items-center">
                                            <div class="opd-session full me-2" style="width: 20px; height: 20px;"></div>
                                            <span>Fully Booked</span>
                                        </div>
                                        <div class="d-flex align-items-center">
                                            <div class="calendar-day today me-2" style="width: 20px; height: 20px; min-height: 20px;"></div>
                                            <span>Today</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php include '../../includes/footer.php'; ?>
        </div>
    </div>

    <!-- Schedule Details Modal -->
    <div class="modal fade" id="scheduleDetailsModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">OPD Session Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="scheduleDetailsContent">
                    <!-- Content will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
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
        function showScheduleDetails(scheduleId) {
            // This would typically fetch schedule details via AJAX
            $('#scheduleDetailsModal').modal('show');
            $('#scheduleDetailsContent').html('<div class="text-center"><i class="fas fa-spinner fa-spin"></i> Loading...</div>');
            
            // For now, show a placeholder
            setTimeout(function() {
                $('#scheduleDetailsContent').html('<p>Schedule details for ID: ' + scheduleId + '</p><p>This would show detailed information about the OPD session, including patient list, available slots, etc.</p>');
            }, 500);
        }

        // Auto-refresh every 5 minutes to show real-time booking updates
        setTimeout(function() {
            location.reload();
        }, 300000);
    </script>

    <style>
        @media print {
            .sidebar, .navbar, .page-header, .btn, .card-header, .month-nav, .filter-controls {
                display: none !important;
            }
            .main-panel {
                margin-left: 0 !important;
            }
            .calendar-container {
                break-inside: avoid;
            }
            .opd-session {
                border: 1px solid #000 !important;
                background: #f0f0f0 !important;
            }
        }
    </style>
</body>
</html>
