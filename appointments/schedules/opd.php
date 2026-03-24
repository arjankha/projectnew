<?php
session_start();
require_once '../../config/config.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

// Ensure user_id is set for permissions system
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

$pageTitle = "OPD Schedule Calendar";

// Get filter parameters
$selected_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$selected_doctor = isset($_GET['doctor']) ? $_GET['doctor'] : '';
$selected_department = isset($_GET['department']) ? $_GET['department'] : '';
$view_type = isset($_GET['view']) ? $_GET['view'] : 'week'; // week or month

try {
    $pdo = getDatabaseConnection();
    
    // Get current user role and department
    $user_role = null;
    $user_department_id = null;
    $is_admin = false;
    
    if (isset($_SESSION['user_id'])) {
        $stmt = $pdo->prepare('
            SELECT u.role_id, u.department_id, r.name as role_name
            FROM users u
            LEFT JOIN roles r ON u.role_id = r.id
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
    
    // Calculate date range based on view type
    if ($view_type === 'month') {
        $start_date = date('Y-m-01', strtotime($selected_date));
        $end_date = date('Y-m-t', strtotime($selected_date));
    } else {
        // Week view - get start of week (Monday)
        $start_date = date('Y-m-d', strtotime('monday this week', strtotime($selected_date)));
        $end_date = date('Y-m-d', strtotime('sunday this week', strtotime($selected_date)));
    }
    
    // Build WHERE clause for date range and filters
    $where_conditions = [];
    $params = [];
    
    $where_conditions[] = "s.schedule_date BETWEEN ? AND ?";
    $params[] = $start_date;
    $params[] = $end_date;
    
    $where_conditions[] = "s.status = 'active'";
    
    if ($selected_doctor) {
        $where_conditions[] = "s.doctor_id = ?";
        $params[] = $selected_doctor;
    }
    
    if ($selected_department) {
        $where_conditions[] = "s.department_id = ?";
        $params[] = $selected_department;
    } elseif (!$is_admin && $user_department_id) {
        $where_conditions[] = "s.department_id = ?";
        $params[] = $user_department_id;
    }
    
    
    // Get doctors for filter dropdown (department-filtered for non-admin users)
    if ($is_admin) {
        $doctors_stmt = $pdo->query("
            SELECT e.id, e.first_name, e.last_name, d.name as department_name 
            FROM employees e 
            LEFT JOIN departments d ON e.department_id = d.id
            WHERE e.status = 'active' 
            AND (e.medical_license_number IS NOT NULL AND e.medical_license_number != '')
            ORDER BY e.first_name, e.last_name
        ");
    } else {
        $doctors_stmt = $pdo->prepare("
            SELECT e.id, e.first_name, e.last_name, d.name as department_name 
            FROM employees e 
            LEFT JOIN departments d ON e.department_id = d.id
            WHERE e.status = 'active' 
            AND (e.medical_license_number IS NOT NULL AND e.medical_license_number != '')
            AND e.department_id = ?
            ORDER BY e.first_name, e.last_name
        ");
        $doctors_stmt->execute([$user_department_id]);
    }
    $doctors = $doctors_stmt->fetchAll();
    
    // Get departments for filter dropdown (filtered for non-admin users)
    if ($is_admin) {
        $departments_stmt = $pdo->query("SELECT id, name FROM departments WHERE status = 'active' AND is_clinical = 1 ORDER BY name");
    } else {
        $departments_stmt = $pdo->prepare("SELECT id, name FROM departments WHERE status = 'active' AND is_clinical = 1 AND id = ? ORDER BY name");
        $departments_stmt->execute([$user_department_id]);
    }
    $departments = $departments_stmt->fetchAll();
    
    // Get OPD schedules for the selected period
    $schedules_stmt = $pdo->prepare("
        SELECT s.*, 
               CONCAT(e.first_name, ' ', e.last_name) as doctor_name,
               e.employee_id,
               d.name as department_name,
               (SELECT COUNT(*) FROM appointments a 
                WHERE a.doctor_id = s.doctor_id 
                AND DATE(a.appointment_date) = s.schedule_date 
                AND a.status != 'cancelled') as booked_appointments
        FROM appointment_schedules s
        LEFT JOIN employees e ON s.doctor_id = e.id
        LEFT JOIN departments d ON s.department_id = d.id
        $where_clause
        ORDER BY s.schedule_date ASC, s.start_time ASC
    ");
    $schedules_stmt->execute($params);
    $schedules = $schedules_stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Error in OPD schedule calendar: " . $e->getMessage());
    $doctors = [];
    $departments = [];
    $schedules = [];
}

// Organize schedules by date for calendar display
$calendar_schedules = [];
foreach ($schedules as $schedule) {
    $date = $schedule['schedule_date'];
    if (!isset($calendar_schedules[$date])) {
        $calendar_schedules[$date] = [];
    }
}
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
        /* Schedule Calendar Styles */
        .schedule-week-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 1px;
            background: #dee2e6;
            border-radius: 8px;
            overflow: hidden;
            margin-bottom: 2rem;
        }
        
        .schedule-day-column {
            background: white;
            min-height: 300px;
            display: flex;
            flex-direction: column;
        }
        
        .schedule-day-column.today {
            background: #e3f2fd;
        }
        
        .day-header {
            background: #f8f9fa;
            padding: 12px 8px;
            text-align: center;
            border-bottom: 1px solid #dee2e6;
            position: relative;
        }
        
        .today .day-header {
            background: #2196f3;
            color: white;
        }
        
        .day-name {
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .day-date {
            font-size: 0.8rem;
            margin-top: 2px;
        }
        
        .today-indicator {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #ff9800;
            color: white;
            font-size: 0.6rem;
            padding: 2px 6px;
            border-radius: 10px;
        }
        
        .day-schedules {
            flex: 1;
            padding: 8px;
            overflow-y: auto;
        }
        
        .no-schedules {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
            min-height: 120px;
            color: #999;
            font-size: 0.85rem;
        }
        
        .schedule-item {
            background: #fff;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            padding: 8px;
            margin-bottom: 6px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            transition: all 0.2s ease;
        }
        
        .schedule-item:hover {
            box-shadow: 0 2px 6px rgba(0,0,0,0.15);
            transform: translateY(-1px);
        }
        
        .schedule-time {
            font-weight: 600;
            color: #2196f3;
            font-size: 0.75rem;
            margin-bottom: 2px;
        }
        
        .schedule-doctor {
            font-weight: 500;
            font-size: 0.8rem;
            margin-bottom: 2px;
            color: #333;
        }
        
        .schedule-department {
            font-size: 0.7rem;
            color: #666;
            margin-bottom: 4px;
        }
        
        .schedule-booking {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 4px;
        }
        
        .booking-indicator {
            flex: 1;
            height: 4px;
            background: #f0f0f0;
            border-radius: 2px;
            overflow: hidden;
        }
        
        .booking-fill {
            height: 100%;
            background: linear-gradient(90deg, #4caf50, #ff9800, #f44336);
            transition: width 0.3s ease;
        }
        
        .schedule-booking small {
            font-size: 0.65rem;
            color: #666;
            white-space: nowrap;
        }
        
        .view-toggle {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 4px;
            display: inline-flex;
            margin-bottom: 1rem;
        }
        
        .view-toggle .btn {
            border: none;
            background: transparent;
            padding: 8px 16px;
            border-radius: 4px;
            font-size: 0.875rem;
            transition: all 0.2s ease;
        }
        
        .view-toggle .btn.active {
            background: white;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        @media (max-width: 768px) {
            .schedule-week-grid {
                grid-template-columns: 1fr;
                gap: 8px;
                background: transparent;
            }
            
            .schedule-day-column {
                border: 1px solid #dee2e6;
                border-radius: 8px;
                margin-bottom: 8px;
                min-height: auto;
            }
            
            .day-header {
                border-radius: 8px 8px 0 0;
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
                            <i class="fas fa-calendar-plus me-2 text-primary"></i><?php echo $pageTitle; ?>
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
                            <li class="nav-item active">
                                OPD Schedule
                            </li>
                        </ul>
                    </div>

                    <?php if ($error_message): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error_message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($success_message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Calendar View Controls -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <!-- Filters Row -->
                            <div class="row align-items-end mb-3">
                                <div class="col-md-3">
                                    <label class="form-label">Department</label>
                                    <select class="form-select" id="filter_department">
                                        <option value="">All Departments</option>
                                        <?php foreach ($departments as $department): ?>
                                            <option value="<?php echo $department['id']; ?>" <?php echo isset($_GET['department']) && $_GET['department'] == $department['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($department['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Doctor</label>
                                    <select class="form-select" id="filter_doctor">
                                        <option value="">All Doctors</option>
                                        <?php foreach ($doctors as $doctor): ?>
                                            <option value="<?php echo $doctor['id']; ?>" <?php echo isset($_GET['doctor']) && $_GET['doctor'] == $doctor['id'] ? 'selected' : ''; ?>>
                                                Dr. <?php echo htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Date From</label>
                                    <input type="date" class="form-control" id="filter_date_from" value="<?php echo $start_date; ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Date To</label>
                                    <input type="date" class="form-control" id="filter_date_to" value="<?php echo $end_date; ?>">
                                </div>
                            </div>
                            
                            <!-- View Toggle and Navigation -->
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="view-toggle">
                                    <button type="button" class="btn active" data-view="week">
                                        <i class="fas fa-calendar-week me-1"></i>Week View
                                    </button>
                                    <button type="button" class="btn" data-view="month">
                                        <i class="fas fa-calendar-alt me-1"></i>Month View
                                    </button>
                                </div>
                                
                                <div class="d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-outline-primary btn-sm" id="prev-period">
                                        <i class="fas fa-chevron-left"></i>
                                    </button>
                                    <span class="fw-bold" id="current-period"><?php echo date('M d', strtotime($start_date)) . ' - ' . date('M d, Y', strtotime($end_date)); ?></span>
                                    <button type="button" class="btn btn-outline-primary btn-sm" id="next-period">
                                        <i class="fas fa-chevron-right"></i>
                                    </button>
                                    <button type="button" class="btn btn-primary btn-sm" id="today-btn">Today</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Schedule Calendar -->
                    <div class="card">
                        <div class="card-body">
                            <div id="schedule-calendar">
                                <!-- Week View -->
                                <div id="week-view" class="schedule-view active">
                                    <div class="schedule-week-grid">
                                        <?php
                                        $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                                        $today = date('Y-m-d');
                                        
                                        for ($i = 0; $i < 7; $i++) {
                                            $current_date = date('Y-m-d', strtotime($start_date . " +{$i} days"));
                                            $is_today = $current_date === $today;
                                            $day_schedules = isset($calendar_schedules[$current_date]) ? $calendar_schedules[$current_date] : [];
                                            ?>
                                            <div class="schedule-day-column <?php echo $is_today ? 'today' : ''; ?>">
                                                <div class="day-header">
                                                    <?php if ($is_today): ?>
                                                        <div class="today-indicator">TODAY</div>
                                                    <?php endif; ?>
                                                    <div class="day-name"><?php echo $days[date('w', strtotime($current_date))]; ?></div>
                                                    <div class="day-date"><?php echo date('M j', strtotime($current_date)); ?></div>
                                                </div>
                                                <div class="day-schedules">
                                                    <?php if (empty($day_schedules)): ?>
                                                        <div class="no-schedules">
                                                            <div class="text-center">
                                                                <i class="fas fa-calendar-times fa-2x mb-2 text-muted"></i>
                                                                <div>No schedules</div>
                                                            </div>
                                                        </div>
                                                    <?php else: ?>
                                                        <?php foreach ($day_schedules as $schedule): ?>
                                                            <div class="schedule-item">
                                                                <div class="schedule-time">
                                                                    <?php echo date('h:i A', strtotime($schedule['start_time'])); ?> - 
                                                                    <?php echo date('h:i A', strtotime($schedule['end_time'])); ?>
                                                                </div>
                                                                <div class="schedule-doctor">
                                                                    <?php echo htmlspecialchars($schedule['doctor_name']); ?>
                                                                </div>
                                                                <div class="schedule-department">
                                                                    <?php echo htmlspecialchars($schedule['department_name']); ?>
                                                                </div>
                                                                <div class="schedule-booking">
                                                                    <div class="booking-indicator">
                                                                        <?php 
                                                                        $booking_percentage = $schedule['total_slots'] > 0 ? ($schedule['booked_appointments'] / $schedule['total_slots']) * 100 : 0;
                                                                        ?>
                                                                        <div class="booking-fill" style="width: <?php echo min(100, $booking_percentage); ?>%"></div>
                                                                    </div>
                                                                    <small><?php echo $schedule['booked_appointments']; ?>/<?php echo $schedule['total_slots']; ?></small>
                                                                </div>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <?php
                                        }
                                        ?>
                                    </div>
                                </div>

                                <!-- Month View (Placeholder for future implementation) -->
                                <div id="month-view" class="schedule-view" style="display: none;">
                                    <div class="text-center text-muted py-5">
                                        <i class="fas fa-calendar-alt fa-3x mb-3"></i>
                                        <h5>Month View</h5>
                                        <p>Month view implementation coming soon...</p>
                                    </div>
                                </div>
                </div>
            </div>
        </div>

        <?php include '../../includes/footer.php'; ?>
    </div>
    
    <!-- Core JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
    
    <!-- jQuery Scrollbar -->
    <script src="<?php echo asset('js/plugin/jquery-scrollbar/jquery.scrollbar.min.js'); ?>"></script>
    
    <!-- Chart JS -->
    <script src="<?php echo asset('js/plugin/chart.js/chart.min.js'); ?>"></script>
    
    <!-- Kaiadmin JS -->
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>
    
    <script>
        $(document).ready(function() {
            // View toggle functionality
            $('.view-toggle .btn').click(function() {
                $('.view-toggle .btn').removeClass('active');
                $(this).addClass('active');
                
                const view = $(this).data('view');
                $('.schedule-view').removeClass('active').hide();
                $('#' + view + '-view').addClass('active').show();
            });
            
            // Filter functionality
            $('#filter_department, #filter_doctor, #filter_date_from, #filter_date_to').change(function() {
                applyFilters();
            });
            
            function applyFilters() {
                const department = $('#filter_department').val();
                const doctor = $('#filter_doctor').val();
                const dateFrom = $('#filter_date_from').val();
                const dateTo = $('#filter_date_to').val();
                
                // Build URL with parameters
                const params = new URLSearchParams();
                if (department) params.append('department', department);
                if (doctor) params.append('doctor', doctor);
                if (dateFrom) params.append('date_from', dateFrom);
                if (dateTo) params.append('date_to', dateTo);
                
                // Reload page with filters
                window.location.href = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
            }
            
            // Navigation functionality
            let currentStartDate = new Date('<?php echo $start_date; ?>');
            
            $('#prev-period').click(function() {
                currentStartDate.setDate(currentStartDate.getDate() - 7);
                navigateToWeek(currentStartDate);
            });
            
            $('#next-period').click(function() {
                currentStartDate.setDate(currentStartDate.getDate() + 7);
                navigateToWeek(currentStartDate);
            });
            
            $('#today-btn').click(function() {
                currentStartDate = new Date();
                // Get start of week (Sunday)
                const day = currentStartDate.getDay();
                currentStartDate.setDate(currentStartDate.getDate() - day);
                navigateToWeek(currentStartDate);
            });
            
            function navigateToWeek(startDate) {
                const endDate = new Date(startDate);
                endDate.setDate(endDate.getDate() + 6);
                
                const params = new URLSearchParams(window.location.search);
                params.set('date_from', startDate.toISOString().split('T')[0]);
                params.set('date_to', endDate.toISOString().split('T')[0]);
                
                window.location.href = window.location.pathname + '?' + params.toString();
            }
            
            // Update period display
            function updatePeriodDisplay() {
                const startDate = new Date('<?php echo $start_date; ?>');
                const endDate = new Date('<?php echo $end_date; ?>');
                
                const options = { month: 'short', day: 'numeric' };
                const startFormatted = startDate.toLocaleDateString('en-US', options);
                const endFormatted = endDate.toLocaleDateString('en-US', { ...options, year: 'numeric' });
                
                $('#current-period').text(startFormatted + ' - ' + endFormatted);
            }
        });
    </script>
</body>
</html>