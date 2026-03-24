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
    $_SESSION['user_id'] = 1; // Default admin user
}

$pageTitle = "Doctor Schedules & Slot Management";
$error_message = '';
$success_message = '';

try {
    $pdo = getDatabaseConnection();
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        if ($_POST['action'] === 'create_slots') {
            $department_id = $_POST['department_id'];
            $doctor_id = $_POST['doctor_id'];
            $schedule_date = $_POST['schedule_date'];
            $start_time = $_POST['start_time'];
            $end_time = $_POST['end_time'];
            $slot_duration = $_POST['slot_duration'];
            $slots_per_day = $_POST['slots_per_day'];
            $appointment_types = $_POST['appointment_types'] ?? [];
            $type_slots = $_POST['type_slots'] ?? [];
            $booking_close_date = !empty($_POST['booking_close_date']) ? $_POST['booking_close_date'] : null;
            $booking_close_time = !empty($_POST['booking_close_time']) ? $_POST['booking_close_time'] : null;
            $display_slot_times = isset($_POST['display_slot_times']) ? 1 : 0;
            
            // Debug logging
            error_log("=== SLOT CREATION DEBUG ===");
            error_log("Department ID: $department_id, Doctor ID: $doctor_id");
            error_log("Schedule Date: $schedule_date");
            error_log("Booking Close Date: " . ($booking_close_date ?? 'NULL'));
            error_log("Booking Close Time: " . ($booking_close_time ?? 'NULL'));
            error_log("Display Slot Times: " . ($display_slot_times ? 'YES' : 'NO'));
            error_log("Appointment types count: " . count($appointment_types));
            error_log("Slots per day: $slots_per_day");
            
            // Validation
            if (empty($department_id) || empty($doctor_id) || empty($schedule_date)) {
                $error_message = "Department, Doctor, and Date are required.";
            } elseif (strtotime($start_time) >= strtotime($end_time)) {
                $error_message = "End time must be after start time.";
            } elseif (strtotime($schedule_date) < strtotime(date('Y-m-d'))) {
                $error_message = "Schedule date cannot be in the past.";
            } else {
                // Check if appointment types are available
                $available_types_count = 0;
                if (!empty($appointment_types)) {
                    $available_types_count = count($appointment_types);
                }
                
                // If no appointment types selected but appointment types exist in system, require selection
                $system_types_stmt = $pdo->query("SELECT COUNT(*) FROM appointment_types WHERE status = 'active'");
                $system_types_count = $system_types_stmt->fetchColumn();
                
                if ($system_types_count > 0 && $available_types_count == 0) {
                    $error_message = "Please select at least one appointment type.";
                } else {
                    // Validate slot allocation if appointment types are selected
                    if ($available_types_count > 0) {
                        $total_allocated = 0;
                        foreach ($appointment_types as $type_id) {
                            $allocated = intval($type_slots[$type_id] ?? 0);
                            $total_allocated += $allocated;
                        }
                        
                        if ($total_allocated != $slots_per_day) {
                            $error_message = "Total allocated slots ($total_allocated) must equal total slots ($slots_per_day).";
                        }
                    }
                    
                    if (empty($error_message)) {
                        // Check if schedule already exists for this doctor on this date
                        $check_stmt = $pdo->prepare("
                            SELECT COUNT(*) FROM doctor_schedules 
                            WHERE doctor_id = ? AND schedule_date = ? AND status = 'active'
                        ");
                        $check_stmt->execute([$doctor_id, $schedule_date]);
                        
                        if ($check_stmt->fetchColumn() > 0) {
                            $error_message = "Schedule already exists for this doctor on the selected date.";
                        } else {
                            // Calculate total available time in minutes
                            $start_minutes = (strtotime($start_time) / 60) % (24 * 60);
                            $end_minutes = (strtotime($end_time) / 60) % (24 * 60);
                            $total_minutes = $end_minutes - $start_minutes;
                            
                            // Calculate slots based on total slots per day
                            $calculated_duration = floor($total_minutes / $slots_per_day);
                            $final_slot_duration = $calculated_duration;
                            $final_slots_count = $slots_per_day;
                            
                            // Begin transaction
                            $pdo->beginTransaction();
                            
                            try {
                                // Check if supports_multiple_types column exists
                                $column_check = $pdo->query("SHOW COLUMNS FROM doctor_schedules LIKE 'supports_multiple_types'");
                                $has_multi_types_column = $column_check->rowCount() > 0;
                                
                                // Insert main schedule record with conditional columns
                                if ($has_multi_types_column) {
                                    // Check if display_slot_times column exists
                                    $display_time_check = $pdo->query("SHOW COLUMNS FROM doctor_schedules LIKE 'display_slot_times'");
                                    $has_display_time_column = $display_time_check->rowCount() > 0;
                                    
                                    if ($has_display_time_column) {
                                        $stmt = $pdo->prepare("
                                            INSERT INTO doctor_schedules (
                                                doctor_id, department_id, schedule_date, booking_close_date, booking_close_time,
                                                start_time, end_time, slot_duration, total_slots, available_slots, 
                                                supports_multiple_types, display_slot_times, status, created_by, created_at
                                            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', ?, NOW())
                                        ");
                                        
                                        $supports_multiple_types = ($available_types_count > 1) ? 1 : 0;
                                        
                                        $stmt->execute([
                                            $doctor_id, $department_id, $schedule_date, $booking_close_date, $booking_close_time,
                                            $start_time, $end_time, $final_slot_duration, $final_slots_count, $final_slots_count, 
                                            $supports_multiple_types, $display_slot_times, $_SESSION['user_id'] ?? 1
                                        ]);
                                    } else {
                                        $stmt = $pdo->prepare("
                                            INSERT INTO doctor_schedules (
                                                doctor_id, department_id, schedule_date, booking_close_date, booking_close_time,
                                                start_time, end_time, slot_duration, total_slots, available_slots, 
                                                supports_multiple_types, status, created_by, created_at
                                            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', ?, NOW())
                                        ");
                                        
                                        $supports_multiple_types = ($available_types_count > 1) ? 1 : 0;
                                        
                                        $stmt->execute([
                                            $doctor_id, $department_id, $schedule_date, $booking_close_date, $booking_close_time,
                                            $start_time, $end_time, $final_slot_duration, $final_slots_count, $final_slots_count, 
                                            $supports_multiple_types, $_SESSION['user_id'] ?? 1
                                        ]);
                                    }
                                } else {
                                    // Fallback for legacy database structure
                                    // Check if display_slot_times column exists
                                    $display_time_check = $pdo->query("SHOW COLUMNS FROM doctor_schedules LIKE 'display_slot_times'");
                                    $has_display_time_column = $display_time_check->rowCount() > 0;
                                    
                                    if ($has_display_time_column) {
                                        $stmt = $pdo->prepare("
                                            INSERT INTO doctor_schedules (
                                                doctor_id, department_id, schedule_date, booking_close_date, booking_close_time,
                                                start_time, end_time, slot_duration, total_slots, available_slots, 
                                                display_slot_times, status, created_by, created_at
                                            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', ?, NOW())
                                        ");
                                        
                                        $stmt->execute([
                                            $doctor_id, $department_id, $schedule_date, $booking_close_date, $booking_close_time,
                                            $start_time, $end_time, $final_slot_duration, $final_slots_count, $final_slots_count, 
                                            $display_slot_times, $_SESSION['user_id'] ?? 1
                                        ]);
                                    } else {
                                        $stmt = $pdo->prepare("
                                            INSERT INTO doctor_schedules (
                                                doctor_id, department_id, schedule_date, booking_close_date, booking_close_time,
                                                start_time, end_time, slot_duration, total_slots, available_slots, 
                                                status, created_by, created_at
                                            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', ?, NOW())
                                        ");
                                        
                                        $stmt->execute([
                                            $doctor_id, $department_id, $schedule_date, $booking_close_date, $booking_close_time,
                                            $start_time, $end_time, $final_slot_duration, $final_slots_count, $final_slots_count, 
                                            $_SESSION['user_id'] ?? 1
                                        ]);
                                    }
                                }
                                
                                $schedule_id = $pdo->lastInsertId();
                                
                                // Generate individual time slots
                                $current_time = strtotime($start_time);
                                $end_timestamp = strtotime($end_time);
                                $slot_number = 1;
                                
                                // Check if appointment_type_id column exists in appointment_slots
                                $slot_column_check = $pdo->query("SHOW COLUMNS FROM appointment_slots LIKE 'appointment_type_id'");
                                $has_appointment_type_column = $slot_column_check->rowCount() > 0;
                                
                                if ($has_appointment_type_column) {
                                    $slot_stmt = $pdo->prepare("
                                        INSERT INTO appointment_slots (
                                            schedule_id, doctor_id, slot_date, slot_number, 
                                            duration_minutes, appointment_type_id, status, created_at
                                        ) VALUES (?, ?, ?, ?, ?, ?, 'available', NOW())
                                    ");
                                } else {
                                    // Fallback for legacy database structure
                                    $slot_stmt = $pdo->prepare("
                                        INSERT INTO appointment_slots (
                                            schedule_id, doctor_id, slot_date, slot_number, 
                                            duration_minutes, status, created_at
                                        ) VALUES (?, ?, ?, ?, ?, 'available', NOW())
                                    ");
                                }
                                
                                if ($available_types_count > 0 && $has_appointment_type_column) {
                                    // Create slots categorized by appointment types (enhanced mode)
                                    error_log("Creating slots in ENHANCED mode with appointment types");
                                    error_log("Available types count: $available_types_count");
                                    error_log("Has appointment_type_column: " . ($has_appointment_type_column ? 'YES' : 'NO'));
                                    
                                    // Check if appointment_schedule_types table exists
                                    $junction_table_check = $pdo->query("SHOW TABLES LIKE 'appointment_schedule_types'");
                                    $has_junction_table = $junction_table_check->rowCount() > 0;
                                    error_log("Has junction table: " . ($has_junction_table ? 'YES' : 'NO'));
                                    
                                    if ($has_junction_table) {
                                        $schedule_type_stmt = $pdo->prepare("
                                            INSERT INTO appointment_schedule_types (
                                                schedule_id, appointment_type_id, slots_allocated, slots_available, priority
                                            ) VALUES (?, ?, ?, ?, ?)
                                        ");
                                    }
                                    
                                    $priority = 1;
                                    foreach ($appointment_types as $type_id) {
                                        $type_slot_count = intval($type_slots[$type_id] ?? 0);
                                        
                                        if ($type_slot_count > 0) {
                                            error_log("Creating $type_slot_count slots for appointment type ID: $type_id");
                                            
                                            // Insert schedule type allocation if table exists
                                            if ($has_junction_table) {
                                                $schedule_type_stmt->execute([
                                                    $schedule_id, $type_id, $type_slot_count, $type_slot_count, $priority
                                                ]);
                                                error_log("Inserted allocation record for type $type_id");
                                            }
                                            
                                            // Create slots for this appointment type
                                            for ($i = 0; $i < $type_slot_count; $i++) {
                                                if ($has_appointment_type_column) {
                                                    $result = $slot_stmt->execute([
                                                        $schedule_id, $doctor_id, $schedule_date, 
                                                        $slot_number, $final_slot_duration, $type_id
                                                    ]);
                                                    error_log("Created slot $slot_number for type $type_id (no fixed time) - Success: " . ($result ? 'YES' : 'NO'));
                                                } else {
                                                    $slot_stmt->execute([
                                                        $schedule_id, $doctor_id, $schedule_date, 
                                                        $slot_number, $final_slot_duration
                                                    ]);
                                                }
                                                
                                                $slot_number++;
                                            }
                                            
                                            $priority++;
                                        }
                                    }
                                } else {
                                    // Create slots without appointment type categorization (legacy mode)
                                    error_log("Creating slots in LEGACY mode (no appointment types)");
                                    error_log("Reason - Available types: $available_types_count, Has column: " . ($has_appointment_type_column ? 'YES' : 'NO'));
                                    
                                    while ($current_time < $end_timestamp && $slot_number <= $final_slots_count) {
                                        if ($has_appointment_type_column) {
                                            $slot_stmt->execute([
                                                $schedule_id, $doctor_id, $schedule_date, 
                                                $slot_number, $final_slot_duration, null
                                            ]);
                                        } else {
                                            $slot_stmt->execute([
                                                $schedule_id, $doctor_id, $schedule_date, 
                                                $slot_number, $final_slot_duration
                                            ]);
                                        }
                                        
                                        $slot_number++;
                                    }
                                }
                                
                                $pdo->commit();
                                
                                if ($available_types_count > 0) {
                                    $success_message = "Schedule created successfully with $final_slots_count slots categorized by appointment types!";
                                } else {
                                    $success_message = "Schedule created successfully with $final_slots_count slots!";
                                }
                                
                            } catch (Exception $e) {
                                $pdo->rollBack();
                                $error_message = "Error creating schedule: " . $e->getMessage();
                                error_log("Schedule creation error: " . $e->getMessage());
                            }
                        }
                    }
                }
            }
        }
        
        elseif ($_POST['action'] === 'update_slot_status') {
            $slot_id = $_POST['slot_id'];
            $new_status = $_POST['new_status'];
            
            $stmt = $pdo->prepare("UPDATE appointment_slots SET status = ?, updated_at = NOW() WHERE id = ?");
            if ($stmt->execute([$new_status, $slot_id])) {
                $success_message = "Slot status updated successfully!";
            } else {
                $error_message = "Error updating slot status.";
            }
        }
    }
    
    // Handle AJAX requests
    if (isset($_GET['ajax'])) {
        if ($_GET['ajax'] === 'get_doctors' && isset($_GET['department_id'])) {
            $dept_id = $_GET['department_id'];
            $stmt = $pdo->prepare("
                SELECT e.id, e.first_name, e.last_name, e.employee_id, e.position, e.medical_specialization
                FROM employees e 
                WHERE e.department_id = ? AND e.status = 'active' AND e.medical_license_type = 'doctor'
                ORDER BY e.first_name, e.last_name
            ");
            $stmt->execute([$dept_id]);
            $doctors = $stmt->fetchAll();
            
            header('Content-Type: application/json');
            echo json_encode($doctors);
            exit;
        }
        
        elseif ($_GET['ajax'] === 'get_schedule_details' && isset($_GET['schedule_id'])) {
            $schedule_id = $_GET['schedule_id'];
            $stmt = $pdo->prepare("
                SELECT s.*, 
                       CONCAT(e.first_name, ' ', e.last_name) as doctor_name,
                       d.name as department_name,
                       COUNT(slots.id) as total_slots,
                       SUM(CASE WHEN slots.status = 'available' THEN 1 ELSE 0 END) as available_slots,
                       SUM(CASE WHEN slots.status = 'booked' THEN 1 ELSE 0 END) as booked_slots
                FROM doctor_schedules s
                LEFT JOIN employees e ON s.doctor_id = e.id
                LEFT JOIN departments d ON s.department_id = d.id
                LEFT JOIN appointment_slots slots ON s.id = slots.schedule_id
                WHERE s.id = ?
                GROUP BY s.id
            ");
            $stmt->execute([$schedule_id]);
            $schedule = $stmt->fetch();
            
            // Get individual slots with appointment types
            $slots_stmt = $pdo->prepare("
                SELECT slots.*, at.name as appointment_type_name, at.color as appointment_type_color, at.code as appointment_type_code
                FROM appointment_slots slots
                LEFT JOIN appointment_types at ON slots.appointment_type_id = at.id
                WHERE slots.schedule_id = ? 
                ORDER BY slots.slot_number
            ");
            $slots_stmt->execute([$schedule_id]);
            $slots = $slots_stmt->fetchAll();
            
            // Get appointment type statistics
            $type_stats_stmt = $pdo->prepare("
                SELECT 
                    at.id, at.name, at.color, at.code,
                    COUNT(slots.id) as total_slots,
                    SUM(CASE WHEN slots.status = 'available' THEN 1 ELSE 0 END) as available_slots,
                    SUM(CASE WHEN slots.status = 'booked' THEN 1 ELSE 0 END) as booked_slots
                FROM appointment_types at
                LEFT JOIN appointment_slots slots ON at.id = slots.appointment_type_id AND slots.schedule_id = ?
                WHERE at.status = 'active' AND slots.id IS NOT NULL
                GROUP BY at.id, at.name, at.color, at.code
                ORDER BY total_slots DESC, at.name
            ");
            $type_stats_stmt->execute([$schedule_id]);
            $type_stats = $type_stats_stmt->fetchAll();
            
            header('Content-Type: application/json');
            echo json_encode([
                'schedule' => $schedule, 
                'slots' => $slots, 
                'type_stats' => $type_stats
            ]);
            exit;
        }
    }
    
    // Get departments (only clinical departments for appointments)
    $departments_stmt = $pdo->query("
        SELECT id, name, short_name FROM departments 
        WHERE status = 'active' AND is_clinical = 1
        ORDER BY name
    ");
    $departments = $departments_stmt->fetchAll();
    
    // Get appointment types
    $types_stmt = $pdo->query("
        SELECT id, name, code, color FROM appointment_types 
        WHERE status = 'active' 
        ORDER BY name
    ");
    $appointment_types = $types_stmt->fetchAll();
    
} catch (Exception $e) {
    $error_message = "Database error: " . $e->getMessage();
    $departments = [];
    $appointment_types = [];
}

// Initialize schedules array (will be loaded via AJAX)
$schedules = [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <title><?php echo $pageTitle; ?> - <?php echo APP_NAME; ?></title>
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />

    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
        <!-- Font Awesome (Local) -->
    <link rel="stylesheet" href="<?php echo asset('css/font-awesome.min.css'); ?>" />
    
    <!-- Select2 CSS (Local) -->
    <link href="<?php echo asset('css/select2.min.css'); ?>" rel="stylesheet" />
    <link href="<?php echo asset('css/select2-bootstrap-5-theme.min.css'); ?>" rel="stylesheet" />
    
    <style>
        .schedule-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border-left: 4px solid #007bff;
            cursor: pointer;
        }
        .schedule-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .slot-available { background: #e8f5e8; color: #2e7d32; }
        .slot-booked { background: #fff3e0; color: #ef6c00; }
        .slot-blocked { background: #ffebee; color: #c62828; }
        .form-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        .time-badge {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 10px;
            font-size: 0.75rem;
        }
        .filter-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1rem;
        }
        .stats-card {
            border-radius: 15px;
            overflow: hidden;
            transition: transform 0.3s ease;
        }
        .stats-card:hover {
            transform: translateY(-5px);
        }
        .slot-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            gap: 0.75rem;
            margin-top: 1rem;
        }
        .slot-item {
            padding: 0.75rem;
            border-radius: 10px;
            text-align: center;
            font-size: 0.8rem;
            border: 1px solid #e0e0e0;
            background: white;
            transition: all 0.3s ease;
            position: relative;
        }
        .slot-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        /* Appointment type specific styles */
        .appointment-type-section {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            border: 1px solid #e9ecef;
        }
        .appointment-type-header {
            display: flex;
            align-items: center;
            padding: 0.5rem 0;
            border-bottom: 2px solid transparent;
            margin-bottom: 1rem;
        }
        .type-progress-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            transition: transform 0.3s ease;
            border: 1px solid #e9ecef;
        }
        .type-progress-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.1);
        }
        
        /* Enhanced slot status colors */
        .slot-available {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            border-color: #b8dacc;
            color: #155724;
        }
        .slot-booked {
            background: linear-gradient(135deg, #f8d7da 0%, #f1aeb5 100%);
            border-color: #f1aeb5;
            color: #721c24;
        }
        .slot-blocked {
            background: linear-gradient(135deg, #fff3cd 0%, #fdeaa7 100%);
            border-color: #fdeaa7;
            color: #856404;
        }
        .department-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
        }
        
        /* Custom Select2 styling */
        .select2-container--bootstrap-5 .select2-selection--single {
            height: calc(2.25rem + 2px);
            padding: 0.375rem 0.75rem;
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
        }
        
        .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
            color: #495057;
            line-height: calc(2.25rem);
        }
        
        .select2-container--bootstrap-5 .select2-selection--single .select2-selection__arrow {
            height: calc(2.25rem + 2px);
        }
        
        .select2-container--bootstrap-5.select2-container--focus .select2-selection--single {
            border-color: #80bdff;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }
        
        .select2-dropdown {
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
        }
        
        .select2-container--bootstrap-5 .select2-results__option--highlighted {
            background-color: #007bff;
            color: white;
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
                            <li class="nav-item active">
                                Doctor Schedules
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
                    
                    <!-- Enhancement Notice -->
                    <?php if (empty($appointment_types)): ?>
                        <div class="alert alert-info alert-dismissible fade show" role="alert">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Appointment Type Enhancement Available!</strong> 
                            This system now supports categorizing appointment slots by appointment types. 
                            <a href="enhance_with_appointment_types.php" target="_blank" class="alert-link">Run the enhancement script</a> 
                            and 
                            <a href="../types/index.php" target="_blank" class="alert-link">create appointment types</a> 
                            to unlock advanced scheduling features.
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Page Header with Filters -->
                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h4 class="mb-0">
                                        <i class="fas fa-calendar-alt me-2"></i>Create Doctor Schedule & Time Slots
                                    </h4>
                                    <small class="opacity-75">Manage doctor availability and appointment slots on daily basis</small>
                                </div>
                                <div class="col-md-4 text-end">
                                    <button type="button" class="btn btn-light" data-bs-toggle="modal" data-bs-target="#createScheduleModal">
                                        <i class="fas fa-plus-circle me-2"></i>Create Schedule
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <!-- Filters Row -->
                            <div class="row mb-3">
                                <div class="col-md-3">
                                    <label class="form-label fw-bold">Filter by Date</label>
                                    <input type="date" class="form-control" id="filter_date" value="<?php echo date('Y-m-d'); ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">Filter by Department</label>
                                    <select class="form-select select2" id="filter_department">
                                        <option value="">All Departments</option>
                                        <?php foreach ($departments as $dept): ?>
                                            <option value="<?php echo $dept['id']; ?>">
                                                <?php echo htmlspecialchars($dept['name']); ?>
                                                <?php if ($dept['short_name']): ?>
                                                    (<?php echo htmlspecialchars($dept['short_name']); ?>)
                                                <?php endif; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">Filter by Doctor</label>
                                    <select class="form-select select2" id="filter_doctor">
                                        <option value="">All Doctors</option>
                                    </select>
                                </div>
                                <div class="col-md-1 d-flex align-items-end">
                                    <button type="button" class="btn btn-outline-primary" id="refreshSchedules">
                                        <i class="fas fa-sync-alt"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Schedules Display Area -->
                    <div class="card">
                        <div class="card-body">
                            <div id="schedulesContainer">
                                <div class="text-center py-5">
                                    <i class="fas fa-calendar-check fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">Select filters above to view schedules</h5>
                                    <p class="text-muted">Use the date, department, and doctor filters to display existing schedules</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Create Schedule Modal -->
                    <div class="modal fade" id="createScheduleModal" tabindex="-1" aria-labelledby="createScheduleModalLabel" aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header bg-primary text-white">
                                    <h5 class="modal-title" id="createScheduleModalLabel">
                                        <i class="fas fa-plus-circle me-2"></i>Create New Schedule
                                    </h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <form method="POST" id="scheduleForm">
                                        <input type="hidden" name="action" value="create_slots">
                                        <!-- Department & Doctor Selection -->
                                        <div class="row mb-4">
                                            <div class="col-md-6">
                                                <label for="department_id" class="form-label fw-bold">Department <span class="text-danger">*</span></label>
                                                <select class="form-select select2" id="department_id" name="department_id" required>
                                                    <option value="">Select Department</option>
                                                    <?php foreach ($departments as $dept): ?>
                                                        <option value="<?php echo $dept['id']; ?>">
                                                            <?php echo htmlspecialchars($dept['name']); ?>
                                                            <?php if ($dept['short_name']): ?>
                                                                (<?php echo htmlspecialchars($dept['short_name']); ?>)
                                                            <?php endif; ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label for="doctor_id" class="form-label fw-bold">Doctor <span class="text-danger">*</span></label>
                                                <select class="form-select select2" id="doctor_id" name="doctor_id" required disabled>
                                                    <option value="">Select Department First</option>
                                                </select>
                                            </div>
                                        </div>

                                        <!-- Date & Time Configuration -->
                                        <div class="row mb-4">
                                            <div class="col-md-4">
                                                <label for="schedule_date" class="form-label fw-bold">Schedule Date <span class="text-danger">*</span></label>
                                                <input type="date" class="form-control" id="schedule_date" name="schedule_date" 
                                                       min="<?php echo date('Y-m-d'); ?>" required>
                                            </div>
                                            <div class="col-md-4">
                                                <label for="start_time" class="form-label fw-bold">Start Time <span class="text-danger">*</span></label>
                                                <input type="time" class="form-control" id="start_time" name="start_time" value="09:00" required>
                                            </div>
                                            <div class="col-md-4">
                                                <label for="end_time" class="form-label fw-bold">End Time <span class="text-danger">*</span></label>
                                                <input type="time" class="form-control" id="end_time" name="end_time" value="17:00" required>
                                            </div>
                                        </div>

                                        <!-- Booking Close Configuration -->
                                        <div class="row mb-4">
                                            <div class="col-md-12">
                                                <div class="card border-warning">
                                                    <div class="card-header bg-warning bg-opacity-10">
                                                        <h6 class="mb-0">
                                                            <i class="fas fa-clock me-2"></i>Booking Deadline Configuration
                                                        </h6>
                                                    </div>
                                                    <div class="card-body">
                                                        <div class="row">
                                                            <div class="col-md-6">
                                                                <label for="booking_close_date" class="form-label fw-bold">Booking Close Date</label>
                                                                <input type="date" class="form-control" id="booking_close_date" name="booking_close_date">
                                                                <small class="form-text text-muted">Last date for booking appointments (leave empty for same as schedule date)</small>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <label for="booking_close_time" class="form-label fw-bold">Booking Close Time</label>
                                                                <input type="time" class="form-control" id="booking_close_time" name="booking_close_time" value="23:59">
                                                                <small class="form-text text-muted">Last time for booking appointments</small>
                                                            </div>
                                                        </div>
                                                        <div class="alert alert-info mt-3 mb-0">
                                                            <i class="fas fa-info-circle me-2"></i>
                                                            <strong>Note:</strong> After the booking deadline, patients will not be able to book appointments for this schedule.
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Slot Configuration -->
                                        <div class="row mb-4">
                                            <div class="col-md-6">
                                                <label for="slots_per_day" class="form-label fw-bold">Total Slots Per Day <span class="text-danger">*</span></label>
                                                <input type="number" class="form-control" id="slots_per_day" name="slots_per_day" 
                                                       min="1" value="16" placeholder="Enter number of slots" required>
                                                <small class="form-text text-muted">Total appointment slots for the day</small>
                                                <input type="hidden" name="slot_duration" value="30">
                                            </div>
                                            <div class="col-md-6">
                                                <div class="card bg-light h-100">
                                                    <div class="card-body text-center d-flex flex-column justify-content-center">
                                                        <div class="fw-bold text-primary mb-1">Calculated Slots</div>
                                                        <div class="fs-3 fw-bold text-success" id="calculated_slots">0</div>
                                                        <small class="text-muted" id="slot_info">Configure above</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Appointment Types Selection -->
                                        <div class="row mb-4">
                                            <div class="col-12">
                                                <div class="card border-primary">
                                                    <div class="card-header bg-primary text-white">
                                                        <h6 class="mb-0">
                                                            <i class="fas fa-tags me-2"></i>Appointment Types & Slot Allocation
                                                        </h6>
                                                    </div>
                                                    <div class="card-body">
                                                        <?php if (empty($appointment_types)): ?>
                                                            <div class="alert alert-warning">
                                                                <i class="fas fa-exclamation-triangle me-2"></i>
                                                                No appointment types found. <a href="<?php echo url('appointments/types/index.php'); ?>" target="_blank">Create appointment types first</a>.
                                                            </div>
                                                        <?php else: ?>
                                                            <div class="row" id="appointment_types_container">
                                                                <?php foreach ($appointment_types as $type): ?>
                                                                    <div class="col-md-6 col-lg-4 mb-3">
                                                                        <div class="card border-2" style="border-left-color: <?php echo htmlspecialchars($type['color']); ?> !important;">
                                                                            <div class="card-body p-3">
                                                                                <div class="form-check mb-2">
                                                                                    <input class="form-check-input appointment-type-checkbox" 
                                                                                           type="checkbox" 
                                                                                           value="<?php echo $type['id']; ?>" 
                                                                                           id="type_<?php echo $type['id']; ?>"
                                                                                           name="appointment_types[]">
                                                                                    <label class="form-check-label fw-bold" for="type_<?php echo $type['id']; ?>">
                                                                                        <?php echo htmlspecialchars($type['name']); ?>
                                                                                    </label>
                                                                                    <span class="badge ms-2" style="background-color: <?php echo htmlspecialchars($type['color']); ?>; color: white;">
                                                                                        <?php echo htmlspecialchars($type['code']); ?>
                                                                                    </span>
                                                                                </div>
                                                                                
                                                                                <div class="slot-allocation" style="display: none;">
                                                                                    <label class="form-label small">Slots for this type:</label>
                                                                                    <input type="number" 
                                                                                           class="form-control form-control-sm slot-count-input" 
                                                                                           name="type_slots[<?php echo $type['id']; ?>]" 
                                                                                           min="0" 
                                                                                           value="0" 
                                                                                           placeholder="0">
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                <?php endforeach; ?>
                                                            </div>
                                                            
                                                            <div class="mt-3">
                                                                <!-- Display Slot Times Option -->
                                                                <div class="row mb-3">
                                                                    <div class="col-12">
                                                                        <div class="card bg-light border-info">
                                                                            <div class="card-body py-3">
                                                                                <div class="row align-items-center">
                                                                                    <div class="col-md-8">
                                                                                        <div class="form-check form-switch">
                                                                                            <input class="form-check-input" type="checkbox" id="display_slot_times" name="display_slot_times" value="1">
                                                                                            <label class="form-check-label fw-bold" for="display_slot_times">
                                                                                                <i class="fas fa-clock me-2 text-info"></i>Display Slot Times to Patients
                                                                                            </label>
                                                                                        </div>
                                                                                        <small class="text-muted">
                                                                                            When enabled, patients will see specific time slots during booking. When disabled, appointments use first-come-first-serve queue system.
                                                                                        </small>
                                                                                    </div>
                                                                                    <div class="col-md-4">
                                                                                        <span class="badge bg-info">Recommended: OFF</span>
                                                                                    </div>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                
                                                                <div class="row">
                                                                    <div class="col-md-6">
                                                                        <div class="alert alert-info small mb-0">
                                                                            <i class="fas fa-info-circle me-1"></i>
                                                                            <strong>Allocation Summary:</strong>
                                                                            <div id="allocation_summary">
                                                                                <span id="allocated_slots">0</span> allocated, 
                                                                                <span id="remaining_slots">0</span> remaining
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <button type="button" class="btn btn-sm btn-outline-primary" id="auto_distribute">
                                                                            <i class="fas fa-magic me-1"></i>Auto Distribute
                                                                        </button>
                                                                        <button type="button" class="btn btn-sm btn-outline-secondary" id="clear_allocation">
                                                                            <i class="fas fa-eraser me-1"></i>Clear All
                                                                        </button>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="alert alert-info">
                                            <i class="fas fa-info-circle me-2"></i>
                                            <strong>First-Come-First-Serve System:</strong> 
                                            <ul class="mb-0 mt-2">
                                                <li>Slots are categorized by appointment type but have no fixed times</li>
                                                <li>Appointment times are assigned only when booking, based on available slots</li>
                                                <li>Within each appointment type, appointments are served on first-come-first-serve basis</li>
                                                <li>The system automatically calculates appointment time based on schedule and queue position</li>
                                            </ul>
                                        </div>
                                        
                                        <!-- Troubleshooting Panel (Temporary) -->
                                        <div class="card border-warning mb-3" id="troubleshootingPanel" style="display: none;">
                                            <div class="card-header bg-warning text-dark">
                                                <h6 class="mb-0"><i class="fas fa-tools me-2"></i>Troubleshooting</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="form-check">
                                                            <span class="badge bg-secondary me-2" id="dept-status">Not Selected</span>
                                                            <label>Department</label>
                                                        </div>
                                                        <div class="form-check">
                                                            <span class="badge bg-secondary me-2" id="doctor-status">Not Selected</span>
                                                            <label>Doctor</label>
                                                        </div>
                                                        <div class="form-check">
                                                            <span class="badge bg-secondary me-2" id="date-status">Not Selected</span>
                                                            <label>Date</label>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="form-check">
                                                            <span class="badge bg-secondary me-2" id="time-status">Not Set</span>
                                                            <label>Time Range</label>
                                                        </div>
                                                        <div class="form-check">
                                                            <span class="badge bg-secondary me-2" id="types-status">Not Selected</span>
                                                            <label>Appointment Types</label>
                                                        </div>
                                                        <div class="form-check">
                                                            <span class="badge bg-secondary me-2" id="allocation-status">Not Allocated</span>
                                                            <label>Slot Allocation</label>
                                                        </div>
                                                    </div>
                                                </div>
                                                <button type="button" class="btn btn-sm btn-outline-warning mt-2" onclick="$('#troubleshootingPanel').hide();">
                                                    <i class="fas fa-eye-slash me-1"></i>Hide Troubleshooting
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                        <i class="fas fa-times me-2"></i>Cancel
                                    </button>
                                    <button type="submit" form="scheduleForm" class="btn btn-primary">
                                        <i class="fas fa-calendar-plus me-2"></i>Create Schedule & Slots
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>


                    <!-- Existing Schedules -->
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex align-items-center">
                                <h4 class="card-title">
                                    <i class="fas fa-list me-2"></i>Current Doctor Schedules
                                </h4>
                                <div class="ms-auto">
                                    <span class="badge badge-info"><?php echo count($schedules); ?> Schedules</span>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if (empty($schedules)): ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-calendar-times fa-4x text-muted mb-3"></i>
                                    <h5 class="text-muted">No schedules found</h5>
                                    <p class="text-muted">Create your first doctor schedule using the form above.</p>
                                </div>
                            <?php else: ?>
                                <div class="row">
                                    <?php foreach ($schedules as $schedule): ?>
                                        <div class="col-md-6 col-lg-4 mb-3">
                                            <div class="card schedule-card" onclick="viewScheduleDetails(<?php echo $schedule['id']; ?>)">
                                                <div class="card-body">
                                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                                        <h6 class="fw-bold mb-0">
                                                            Dr. <?php echo htmlspecialchars($schedule['doctor_name']); ?>
                                                        </h6>
                                                        <span class="time-badge">
                                                            <?php echo date('M d, Y', strtotime($schedule['schedule_date'])); ?>
                                                        </span>
                                                    </div>
                                                    
                                                    <div class="mb-2">
                                                        <div class="text-primary fw-bold">
                                                            <i class="fas fa-clock me-1"></i>
                                                            <?php echo date('h:i A', strtotime($schedule['start_time'])); ?> - 
                                                            <?php echo date('h:i A', strtotime($schedule['end_time'])); ?>
                                                        </div>
                                                        <small class="text-muted">
                                                            <i class="fas fa-building me-1"></i>
                                                            <?php echo htmlspecialchars($schedule['department_name']); ?>
                                                        </small>
                                                    </div>
                                                    
                                                    <div class="row text-center mt-3">
                                                        <div class="col-4">
                                                            <div class="fw-bold text-info"><?php echo $schedule['total_slots'] ?? 0; ?></div>
                                                            <small class="text-muted">Total</small>
                                                        </div>
                                                        <div class="col-4">
                                                            <div class="fw-bold text-success"><?php echo $schedule['available_slots'] ?? 0; ?></div>
                                                            <small class="text-muted">Available</small>
                                                        </div>
                                                        <div class="col-4">
                                                            <div class="fw-bold text-warning"><?php echo $schedule['booked_slots'] ?? 0; ?></div>
                                                            <small class="text-muted">Booked</small>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="mt-2">
                                                        <small class="text-muted">
                                                            Employee ID: <?php echo htmlspecialchars($schedule['employee_id']); ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>

    <!-- Schedule Details Modal -->
    <div class="modal fade" id="scheduleDetailsModal" tabindex="-1" aria-labelledby="scheduleDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="scheduleDetailsModalLabel">
                        <i class="fas fa-calendar-alt me-2"></i>Schedule Details
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="scheduleDetailsContent">
                    <div class="text-center">
                        <i class="fas fa-spinner fa-spin fa-2x"></i>
                        <p class="mt-2">Loading schedule details...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Core JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>
    
    <!-- Select2 JS (Local) -->
    <script src="<?php echo asset('js/plugin/select2/select2.min.js'); ?>"></script>
    
    <script>
        $(document).ready(function() {
            // Complete fix for DataTable appointmentTable error
            if (typeof $.fn.DataTable !== 'undefined') {
                // Set error mode to silent
                $.fn.dataTable.ext.errMode = 'none';
                
                // Override console.warn to suppress specific DataTable warnings
                const originalWarn = console.warn;
                console.warn = function() {
                    const message = Array.prototype.slice.call(arguments).join(' ');
                    if (message.includes('appointmentTable') || 
                        message.includes('Incorrect column count') ||
                        message.includes('DataTables warning')) {
                        return; // Suppress these warnings
                    }
                    originalWarn.apply(console, arguments);
                };
                
                // Completely prevent DataTable initialization on appointmentTable
                const originalDataTable = $.fn.DataTable;
                $.fn.DataTable = function(options) {
                    // Block any attempt to initialize appointmentTable
                    if (this.attr && this.attr('id') === 'appointmentTable') {
                        console.log('Blocked DataTable initialization on appointmentTable');
                        return this;
                    }
                    
                    if (this.length === 0) {
                        return this;
                    }
                    
                    try {
                        return originalDataTable.call(this, options);
                    } catch (e) {
                        console.log('DataTable initialization blocked due to error:', e.message);
                        return this;
                    }
                };
                
                // Copy all static properties and methods
                Object.assign($.fn.DataTable, originalDataTable);
                
                // Also handle the dataTable (lowercase) method
                if ($.fn.dataTable) {
                    const originalDataTableLower = $.fn.dataTable;
                    $.fn.dataTable = function(options) {
                        if (this.attr && this.attr('id') === 'appointmentTable') {
                            return this;
                        }
                        try {
                            return originalDataTableLower.call(this, options);
                        } catch (e) {
                            return this;
                        }
                    };
                    Object.assign($.fn.dataTable, originalDataTableLower);
                }
            }
            
            // Initialize Select2 for department and doctor dropdowns
            $('.select2').select2({
                theme: 'bootstrap-5',
                placeholder: function() {
                    return $(this).find('option:first').text();
                },
                allowClear: true,
                width: '100%'
            });
            
            // Ensure no appointmentTable exists to prevent errors
            $('#appointmentTable').remove();
            
            // Initialize Select2 specifically for modal elements when modal is shown
            $('#createScheduleModal').on('shown.bs.modal', function () {
                // Reinitialize Select2 for modal dropdowns with search enabled
                $('#department_id, #doctor_id').select2({
                    theme: 'bootstrap-5',
                    placeholder: function() {
                        return $(this).attr('placeholder') || $(this).find('option:first').text();
                    },
                    allowClear: true,
                    width: '100%',
                    dropdownParent: $('#createScheduleModal'), // Important for modals
                    minimumInputLength: 0, // Allow search from first character
                    closeOnSelect: true
                });
                
                console.log('Modal Select2 initialized for department and doctor dropdowns');
            });
            
            // Department change handler
            $('#department_id').on('change', function() {
                var departmentId = $(this).val();
                var doctorSelect = $('#doctor_id');
                
                console.log('Department selected:', departmentId);
                
                // Add visual feedback
                if (departmentId) {
                    $(this).removeClass('is-invalid').addClass('is-valid');
                } else {
                    $(this).removeClass('is-valid').addClass('is-invalid');
                }
                
                if (departmentId) {
                    doctorSelect.prop('disabled', true).html('<option value="">Loading doctors...</option>');
                    
                    $.get('ajax_handler.php', {
                        action: 'get_doctors_by_department', 
                        department_id: departmentId
                    }, function(data) {
                        console.log('Modal doctors response:', data);
                        doctorSelect.html('<option value="">Select Doctor</option>');
                        
                        if (data && data.success && data.data && data.data.length > 0) {
                            $.each(data.data, function(index, doctor) {
                                var optionText = 'Dr. ' + doctor.first_name + ' ' + doctor.last_name + 
                                               ' (' + doctor.employee_id + ')';
                                if (doctor.position) {
                                    optionText += ' - ' + doctor.position;
                                } else if (doctor.medical_specialization) {
                                    optionText += ' - ' + doctor.medical_specialization;
                                }
                                doctorSelect.append('<option value="' + doctor.id + '">' + optionText + '</option>');
                            });
                            doctorSelect.prop('disabled', false);
                        } else {
                            doctorSelect.html('<option value="">No doctors found in this department</option>');
                        }
                        
                        // Reinitialize Select2 for doctor dropdown after updating options with search enabled
                        if (doctorSelect.hasClass('select2-hidden-accessible')) {
                            doctorSelect.select2('destroy');
                        }
                        doctorSelect.select2({
                            theme: 'bootstrap-5',
                            placeholder: 'Select Doctor',
                            allowClear: true,
                            width: '100%',
                            dropdownParent: $('#createScheduleModal'),
                            minimumInputLength: 0,
                            closeOnSelect: true
                        });
                        
                    }, 'json').fail(function() {
                        doctorSelect.html('<option value="">Error loading doctors</option>');
                        // Reinitialize Select2 even on error
                        if (doctorSelect.hasClass('select2-hidden-accessible')) {
                            doctorSelect.select2('destroy');
                        }
                        doctorSelect.select2({
                            theme: 'bootstrap-5',
                            placeholder: 'Error loading doctors',
                            allowClear: true,
                            width: '100%',
                            dropdownParent: $('#createScheduleModal'),
                            minimumInputLength: 0,
                            closeOnSelect: true
                        });
                    });
                } else {
                    doctorSelect.prop('disabled', true).html('<option value="">Select Department First</option>');
                    doctorSelect.removeClass('is-valid').addClass('is-invalid');
                    // Reinitialize Select2 when no department selected
                    if (doctorSelect.hasClass('select2-hidden-accessible')) {
                        doctorSelect.select2('destroy');
                    }
                    doctorSelect.select2({
                        theme: 'bootstrap-5',
                        placeholder: 'Select Department First',
                        allowClear: true,
                        width: '100%',
                        dropdownParent: $('#createScheduleModal'),
                        minimumInputLength: 0,
                        closeOnSelect: true
                    });
                }
                
                calculateSlots();
            });
            
            // Doctor change handler
            $('#doctor_id').on('change', function() {
                var doctorId = $(this).val();
                console.log('Doctor selected:', doctorId);
                
                // Add visual feedback
                if (doctorId) {
                    $(this).removeClass('is-invalid').addClass('is-valid');
                } else {
                    $(this).removeClass('is-valid').addClass('is-invalid');
                }
            });
            
            // Date change handler
            $('#schedule_date').on('change', function() {
                var scheduleDate = $(this).val();
                console.log('Date selected:', scheduleDate);
                
                // Add visual feedback
                if (scheduleDate) {
                    $(this).removeClass('is-invalid').addClass('is-valid');
                } else {
                    $(this).removeClass('is-valid').addClass('is-invalid');
                }
            });
            
            // Time and slots change handlers
            $('#start_time, #end_time, #slots_per_day').on('change input', function() {
                calculateSlots();
                updateAllocationSummary();
                updateTroubleshootingPanel();
            });
            
            // Appointment type checkbox handlers
            $('.appointment-type-checkbox').on('change', function() {
                var typeId = $(this).val();
                var isChecked = $(this).is(':checked');
                var allocationDiv = $(this).closest('.card-body').find('.slot-allocation');
                
                if (isChecked) {
                    allocationDiv.show();
                    // Set default allocation
                    var totalSlots = parseInt($('#slots_per_day').val()) || 16;
                    var checkedTypes = $('.appointment-type-checkbox:checked').length;
                    var defaultSlots = Math.floor(totalSlots / checkedTypes);
                    allocationDiv.find('.slot-count-input').val(defaultSlots);
                } else {
                    allocationDiv.hide();
                    allocationDiv.find('.slot-count-input').val(0);
                }
                
                updateAllocationSummary();
                updateTroubleshootingPanel();
            });
            
            // Slot count input handlers
            $(document).on('input change', '.slot-count-input', function() {
                updateAllocationSummary();
                updateTroubleshootingPanel();
            });
            
            // Auto distribute button
            $('#auto_distribute').on('click', function() {
                var totalSlots = parseInt($('#slots_per_day').val()) || 16;
                var checkedTypes = $('.appointment-type-checkbox:checked').length;
                
                if (checkedTypes === 0) {
                    alert('Please select at least one appointment type first.');
                    return;
                }
                
                var slotsPerType = Math.floor(totalSlots / checkedTypes);
                var remainder = totalSlots % checkedTypes;
                
                $('.appointment-type-checkbox:checked').each(function(index) {
                    var slotInput = $(this).closest('.card-body').find('.slot-count-input');
                    var allocation = slotsPerType + (index < remainder ? 1 : 0);
                    slotInput.val(allocation);
                });
                
                updateAllocationSummary();
            });
            
            // Clear allocation button
            $('#clear_allocation').on('click', function() {
                $('.appointment-type-checkbox').prop('checked', false);
                $('.slot-allocation').hide();
                $('.slot-count-input').val(0);
                updateAllocationSummary();
            });
            
            // Update allocation summary function
            function updateAllocationSummary() {
                var totalSlots = parseInt($('#slots_per_day').val()) || 16;
                var allocatedSlots = 0;
                
                $('.slot-count-input').each(function() {
                    var parentCard = $(this).closest('.card-body');
                    var checkbox = parentCard.find('.appointment-type-checkbox');
                    if (checkbox.is(':checked')) {
                        var value = parseInt($(this).val()) || 0;
                        allocatedSlots += value;
                    }
                });
                
                var remainingSlots = totalSlots - allocatedSlots;
                
                $('#allocated_slots').text(allocatedSlots);
                $('#remaining_slots').text(remainingSlots);
                
                // Color coding
                if (remainingSlots < 0) {
                    $('#remaining_slots').parent().removeClass('alert-info alert-success').addClass('alert-danger');
                    $('#remaining_slots').text(Math.abs(remainingSlots) + ' over-allocated');
                } else if (remainingSlots === 0) {
                    $('#remaining_slots').parent().removeClass('alert-info alert-danger').addClass('alert-success');
                } else {
                    $('#remaining_slots').parent().removeClass('alert-danger alert-success').addClass('alert-info');
                }
            }
            
            // Debug function to check form values
            function debugFormValues() {
                var departmentId = $('#department_id').val();
                var doctorId = $('#doctor_id').val();
                var scheduleDate = $('#schedule_date').val();
                var startTime = $('#start_time').val();
                var endTime = $('#end_time').val();
                var slotsPerDay = $('#slots_per_day').val();
                
                console.log('=== FORM DEBUG ===');
                console.log('Department ID:', departmentId, '(type:', typeof departmentId, ')');
                console.log('Doctor ID:', doctorId, '(type:', typeof doctorId, ')');
                console.log('Schedule Date:', scheduleDate, '(type:', typeof scheduleDate, ')');
                console.log('Start Time:', startTime);
                console.log('End Time:', endTime);
                console.log('Slots Per Day:', slotsPerDay);
                
                // Check Select2 values
                console.log('Department Select2 val:', $('#department_id').select2('val'));
                console.log('Doctor Select2 val:', $('#doctor_id').select2('val'));
                
                // Check appointment types
                var checkedTypes = $('.appointment-type-checkbox:checked').length;
                console.log('Checked appointment types:', checkedTypes);
                
                $('.appointment-type-checkbox:checked').each(function() {
                    var typeId = $(this).val();
                    var slots = $(this).closest('.card-body').find('.slot-count-input').val();
                    console.log('Type', typeId, 'has', slots, 'slots allocated');
                });
                
                console.log('=== END DEBUG ===');
            }
            
            // Add debug button (temporary - remove in production)
            $('#createScheduleModal .modal-footer').prepend('<button type="button" class="btn btn-info btn-sm" onclick="debugFormValues()"><i class="fas fa-bug me-1"></i>Debug</button>');
            
            // Auto-debug on form changes
            $('#department_id, #doctor_id, #schedule_date').on('change', function() {
                setTimeout(debugFormValues, 100);
                updateTroubleshootingPanel();
            });
            
            // Show troubleshooting panel when there are issues
            function showTroubleshooting() {
                $('#troubleshootingPanel').show();
            }
            
            // Update troubleshooting panel
            function updateTroubleshootingPanel() {
                var dept = $('#department_id').val();
                var doctor = $('#doctor_id').val();
                var date = $('#schedule_date').val();
                var startTime = $('#start_time').val();
                var endTime = $('#end_time').val();
                var checkedTypes = $('.appointment-type-checkbox:checked').length;
                var totalSlots = parseInt($('#slots_per_day').val()) || 16;
                var allocatedSlots = 0;
                
                $('.slot-count-input').each(function() {
                    var parentCard = $(this).closest('.card-body');
                    var checkbox = parentCard.find('.appointment-type-checkbox');
                    if (checkbox.is(':checked')) {
                        allocatedSlots += parseInt($(this).val()) || 0;
                    }
                });
                
                // Update department status
                if (dept && dept !== '') {
                    $('#dept-status').removeClass('bg-secondary bg-danger').addClass('bg-success').text('Selected');
                } else {
                    $('#dept-status').removeClass('bg-secondary bg-success').addClass('bg-danger').text('Required');
                }
                
                // Update doctor status
                if (doctor && doctor !== '') {
                    $('#doctor-status').removeClass('bg-secondary bg-danger').addClass('bg-success').text('Selected');
                } else if (dept && dept !== '') {
                    $('#doctor-status').removeClass('bg-secondary bg-success').addClass('bg-warning').text('Select Doctor');
                } else {
                    $('#doctor-status').removeClass('bg-success bg-warning').addClass('bg-secondary').text('Waiting');
                }
                
                // Update date status
                if (date && date !== '') {
                    $('#date-status').removeClass('bg-secondary bg-danger').addClass('bg-success').text('Selected');
                } else {
                    $('#date-status').removeClass('bg-secondary bg-success').addClass('bg-danger').text('Required');
                }
                
                // Update time status
                if (startTime && endTime && startTime < endTime) {
                    $('#time-status').removeClass('bg-secondary bg-danger').addClass('bg-success').text('Valid');
                } else {
                    $('#time-status').removeClass('bg-secondary bg-success').addClass('bg-danger').text('Invalid');
                }
                
                // Update types status
                var availableTypes = $('.appointment-type-checkbox').length;
                if (availableTypes > 0) {
                    if (checkedTypes > 0) {
                        $('#types-status').removeClass('bg-secondary bg-danger').addClass('bg-success').text(checkedTypes + ' Selected');
                    } else {
                        $('#types-status').removeClass('bg-secondary bg-success').addClass('bg-danger').text('Required');
                    }
                } else {
                    $('#types-status').removeClass('bg-danger bg-success').addClass('bg-info').text('No Types Available');
                }
                
                // Update allocation status
                if (availableTypes > 0 && checkedTypes > 0) {
                    if (allocatedSlots === totalSlots) {
                        $('#allocation-status').removeClass('bg-secondary bg-danger').addClass('bg-success').text('Complete');
                    } else {
                        $('#allocation-status').removeClass('bg-secondary bg-success').addClass('bg-warning').text(allocatedSlots + '/' + totalSlots);
                    }
                } else {
                    $('#allocation-status').removeClass('bg-danger bg-warning bg-success').addClass('bg-secondary').text('N/A');
                }
            }
            
            // Add button to show troubleshooting
            $('#createScheduleModal .modal-footer').prepend('<button type="button" class="btn btn-warning btn-sm me-2" onclick="showTroubleshooting(); updateTroubleshootingPanel();"><i class="fas fa-tools me-1"></i>Troubleshoot</button>');
            
            // Calculate slots function
            function calculateSlots() {
                var startTime = $('#start_time').val();
                var endTime = $('#end_time').val();
                
                if (startTime && endTime) {
                    var start = new Date('2000-01-01 ' + startTime);
                    var end = new Date('2000-01-01 ' + endTime);
                    var totalMinutes = (end - start) / (1000 * 60);
                    
                    if (totalMinutes > 0) {
                        var slotsPerDay = parseInt($('#slots_per_day').val()) || 16;
                        var duration = Math.floor(totalMinutes / slotsPerDay);
                        
                        $('#calculated_slots').text(slotsPerDay);
                        $('#slot_info').text(duration + ' min per slot');
                        
                        if (slotsPerDay <= 0 || duration <= 0) {
                            $('#calculated_slots').text('0').parent().addClass('text-danger');
                            $('#slot_info').text('Invalid configuration');
                        } else {
                            $('#calculated_slots').parent().removeClass('text-danger');
                        }
                    } else {
                        $('#calculated_slots').text('0');
                        $('#slot_info').text('End time must be after start time');
                    }
                } else {
                    $('#calculated_slots').text('0');
                    $('#slot_info').text('Configure above');
                }
            }
            
            // Form validation and submission
            $('#scheduleForm').on('submit', function(e) {
                var departmentId = $('#department_id').val();
                var doctorId = $('#doctor_id').val();
                var scheduleDate = $('#schedule_date').val();
                var startTime = $('#start_time').val();
                var endTime = $('#end_time').val();
                
                console.log('Form submission started with:', {
                    departmentId: departmentId,
                    doctorId: doctorId,
                    scheduleDate: scheduleDate,
                    startTime: startTime,
                    endTime: endTime
                });
                
                // Basic required field validation
                if (!departmentId || departmentId === '') {
                    e.preventDefault();
                    alert('Please select a department.');
                    $('#department_id').focus();
                    return false;
                }
                
                if (!doctorId || doctorId === '') {
                    e.preventDefault();
                    alert('Please select a doctor.');
                    $('#doctor_id').focus();
                    return false;
                }
                
                if (!scheduleDate || scheduleDate === '') {
                    e.preventDefault();
                    alert('Please select a schedule date.');
                    $('#schedule_date').focus();
                    return false;
                }
                
                if (!startTime || !endTime) {
                    e.preventDefault();
                    alert('Please set both start time and end time.');
                    return false;
                }
                
                if (startTime >= endTime) {
                    e.preventDefault();
                    alert('End time must be after start time.');
                    $('#end_time').focus();
                    return false;
                }
                
                var calculatedSlots = parseInt($('#calculated_slots').text());
                if (calculatedSlots <= 0) {
                    e.preventDefault();
                    alert('Invalid time configuration. Please check your start time, end time, and slot settings.');
                    return false;
                }
                
                // Validate appointment type allocation (only if appointment types are available)
                var availableTypes = $('.appointment-type-checkbox').length;
                if (availableTypes > 0) {
                    var checkedTypes = $('.appointment-type-checkbox:checked').length;
                    if (checkedTypes === 0) {
                        e.preventDefault();
                        alert('Please select at least one appointment type.');
                        return false;
                    }
                    
                    var totalSlots = parseInt($('#slots_per_day').val()) || 16;
                    var allocatedSlots = 0;
                    $('.slot-count-input').each(function() {
                        var parentCard = $(this).closest('.card-body');
                        var checkbox = parentCard.find('.appointment-type-checkbox');
                        if (checkbox.is(':checked')) {
                            allocatedSlots += parseInt($(this).val()) || 0;
                        }
                    });
                    
                    if (allocatedSlots !== totalSlots) {
                        e.preventDefault();
                        alert('Total allocated slots (' + allocatedSlots + ') must equal total slots (' + totalSlots + '). Please adjust the allocation or use Auto Distribute.');
                        return false;
                    }
                } else {
                    // If no appointment types are available, show informational message
                    console.log('No appointment types available - creating schedule without type categorization');
                }
                
                // If validation passes, let the form submit normally and then handle success
                console.log('Form validation passed, submitting...');
                
                // Show loading state
                $(this).find('button[type="submit"]').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Creating Schedule...');
            });
            
            // Filter functionality
            $('#filter_department').on('change', function() {
                var departmentId = $(this).val();
                console.log('Department changed:', departmentId);
                
                // Update doctor filter
                var doctorSelect = $('#filter_doctor');
                
                if (departmentId) {
                    doctorSelect.prop('disabled', true).html('<option value="">Loading doctors...</option>');
                    
                    // Use the same AJAX endpoint as book.php for consistency
                    $.get('ajax_handler.php', {
                        action: 'get_doctors_by_department',
                        department_id: departmentId
                    }, function(data) {
                        console.log('Doctors response:', data);
                        
                        doctorSelect.html('<option value="">All Doctors</option>');
                        
                        if (data.success && data.data && data.data.length > 0) {
                            data.data.forEach(function(doctor) {
                                var optionText = 'Dr. ' + doctor.first_name + ' ' + doctor.last_name;
                                if (doctor.employee_id) {
                                    optionText += ' (' + doctor.employee_id + ')';
                                }
                                doctorSelect.append('<option value="' + doctor.id + '">' + optionText + '</option>');
                            });
                            doctorSelect.prop('disabled', false);
                        } else {
                            doctorSelect.html('<option value="">No doctors found</option>');
                        }
                        
                        // Reinitialize Select2 for doctor dropdown after updating options
                        if (doctorSelect.hasClass('select2-hidden-accessible')) {
                            doctorSelect.select2('destroy');
                        }
                        doctorSelect.select2({
                            theme: 'bootstrap-5',
                            placeholder: 'All Doctors',
                            allowClear: true,
                            width: '100%'
                        });
                        
                    }, 'json').fail(function(xhr, status, error) {
                        console.error('Error loading doctors:', error);
                        doctorSelect.html('<option value="">Error loading doctors</option>');
                        
                        // Reinitialize Select2 even on error
                        if (doctorSelect.hasClass('select2-hidden-accessible')) {
                            doctorSelect.select2('destroy');
                        }
                        doctorSelect.select2({
                            theme: 'bootstrap-5',
                            placeholder: 'Error loading doctors',
                            allowClear: true,
                            width: '100%'
                        });
                    });
                } else {
                    doctorSelect.prop('disabled', false).html('<option value="">All Doctors</option>');
                    
                    // Reinitialize Select2 when no department selected
                    if (doctorSelect.hasClass('select2-hidden-accessible')) {
                        doctorSelect.select2('destroy');
                    }
                    doctorSelect.select2({
                        theme: 'bootstrap-5',
                        placeholder: 'All Doctors',
                        allowClear: true,
                        width: '100%'
                    });
                }
                
                // Load schedules
                loadSchedules();
            });
            
            $('#filter_doctor, #filter_date').on('change', loadSchedules);
            $('#refreshSchedules').on('click', loadSchedules);
            
            // Load schedules function
            function loadSchedules() {
                var filterDate = $('#filter_date').val();
                var filterDepartment = $('#filter_department').val();
                var filterDoctor = $('#filter_doctor').val();
                
                console.log('Loading schedules with filters:', {
                    date: filterDate,
                    department: filterDepartment,
                    doctor: filterDoctor
                });
                
                // Show loading
                $('#schedulesContainer').html(`
                    <div class="text-center py-5">
                        <i class="fas fa-spinner fa-spin fa-3x text-primary mb-3"></i>
                        <h5 class="text-muted">Loading schedules...</h5>
                    </div>
                `);
                
                // Make AJAX request
                $.get('ajax_handler.php', {
                    action: 'get_schedules',
                    date: filterDate,
                    department_id: filterDepartment,
                    doctor_id: filterDoctor
                }, function(data) {
                    console.log('Schedules response:', data);
                    if (data.success) {
                        displaySchedules(data.schedules);
                    } else {
                        console.error('Schedule loading failed:', data.error || 'Unknown error');
                        $('#schedulesContainer').html(`
                            <div class="text-center py-5">
                                <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                                <h5 class="text-muted">Error loading schedules</h5>
                                <p class="text-muted">${data.error || 'Please try again'}</p>
                                <button class="btn btn-primary" onclick="loadSchedules()">Retry</button>
                            </div>
                        `);
                    }
                }, 'json').fail(function(xhr, status, error) {
                    console.error('AJAX error loading schedules:', xhr.responseText);
                    $('#schedulesContainer').html(`
                        <div class="text-center py-5">
                            <i class="fas fa-exclamation-triangle fa-3x text-danger mb-3"></i>
                            <h5 class="text-muted">Connection Error</h5>
                            <p class="text-muted">Failed to load schedules. Please check your connection and try again.</p>
                            <div class="mt-3">
                                <button class="btn btn-primary" onclick="loadSchedules()">Retry</button>
                                <button class="btn btn-secondary" onclick="console.log('XHR Response:', '${xhr.responseText}')">Show Debug Info</button>
                            </div>
                        </div>
                    `);
                });
            }
            
            // Display schedules function
            function displaySchedules(schedules) {
                if (!schedules || schedules.length === 0) {
                    $('#schedulesContainer').html(`
                        <div class="text-center py-5">
                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No schedules found</h5>
                            <p class="text-muted">No schedules match your filter criteria. Try adjusting the filters or create a new schedule.</p>
                        </div>
                    `);
                    return;
                }
                
                var html = '<div class="row">';
                schedules.forEach(function(schedule) {
                    // Use the actual counts from the database
                    var totalSlots = parseInt(schedule.total_slots) || 0;
                    var availableSlots = parseInt(schedule.available_slots) || 0;
                    var bookedSlots = parseInt(schedule.booked_slots) || 0;
                    var blockedSlots = parseInt(schedule.blocked_slots) || 0;
                    
                    // Calculate booking percentage for visual indicator
                    var bookingPercentage = totalSlots > 0 ? Math.round((bookedSlots / totalSlots) * 100) : 0;
                    var availabilityClass = bookingPercentage >= 80 ? 'text-danger' : bookingPercentage >= 50 ? 'text-warning' : 'text-success';
                    
                    html += `
                        <div class="col-md-6 col-lg-4 mb-3">
                            <div class="card schedule-card h-100" onclick="viewScheduleDetails(${schedule.id})">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h6 class="fw-bold mb-0">
                                            ${schedule.doctor_name}
                                        </h6>
                                        <span class="badge bg-primary">
                                            ${new Date(schedule.schedule_date).toLocaleDateString()}
                                        </span>
                                    </div>
                                    
                                    <div class="mb-2">
                                        <div class="text-primary fw-bold">
                                            <i class="fas fa-clock me-1"></i>
                                            ${formatTime(schedule.start_time)} - ${formatTime(schedule.end_time)}
                                        </div>
                                        <small class="text-muted">
                                            <i class="fas fa-building me-1"></i>
                                            ${schedule.department_name}
                                        </small>
                                    </div>
                                    
                                    <!-- Booking Progress Bar -->
                                    <div class="progress mb-2" style="height: 6px;">
                                        <div class="progress-bar bg-success" style="width: ${totalSlots > 0 ? (availableSlots/totalSlots)*100 : 0}%"></div>
                                        <div class="progress-bar bg-warning" style="width: ${totalSlots > 0 ? (bookedSlots/totalSlots)*100 : 0}%"></div>
                                        <div class="progress-bar bg-danger" style="width: ${totalSlots > 0 ? (blockedSlots/totalSlots)*100 : 0}%"></div>
                                    </div>
                                    
                                    <div class="row text-center mt-3">
                                        <div class="col-3">
                                            <div class="fw-bold text-info">${totalSlots}</div>
                                            <small class="text-muted">Total</small>
                                        </div>
                                        <div class="col-3">
                                            <div class="fw-bold text-success">${availableSlots}</div>
                                            <small class="text-muted">Available</small>
                                        </div>
                                        <div class="col-3">
                                            <div class="fw-bold text-warning">${bookedSlots}</div>
                                            <small class="text-muted">Booked</small>
                                        </div>
                                        <div class="col-3">
                                            <div class="fw-bold text-danger">${blockedSlots}</div>
                                            <small class="text-muted">Blocked</small>
                                        </div>
                                    </div>
                                    
                                    <!-- Availability Status -->
                                    <div class="text-center mt-2">
                                        <small class="${availabilityClass} fw-bold">
                                            ${bookingPercentage}% Booked
                                            ${availableSlots > 0 ? '• Available for booking' : '• Fully booked'}
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                });
                html += '</div>';
                
                $('#schedulesContainer').html(html);
            }
            
            // Format time function
            function formatTime(timeString) {
                if (!timeString) return '';
                var time = new Date('2000-01-01 ' + timeString);
                return time.toLocaleTimeString('en-US', {
                    hour: 'numeric',
                    minute: '2-digit',
                    hour12: true
                });
            }
            // Initialize
            calculateSlots();
            updateAllocationSummary();
            
            // Load schedules on page load
            loadSchedules();
            
            // Handle form submission success (if page reloads with success message)
            <?php if ($success_message): ?>
                // Close modal and refresh schedules after successful creation
                $('#createScheduleModal').modal('hide');
                setTimeout(function() {
                    loadSchedules();
                }, 500);
            <?php endif; ?>
        });
        
        // View schedule details function
        function viewScheduleDetails(scheduleId) {
            $('#scheduleDetailsModal').modal('show');
            $('#scheduleDetailsContent').html('<div class="text-center"><i class="fas fa-spinner fa-spin fa-2x"></i><p class="mt-2">Loading schedule details...</p></div>');
            
            $.get('ajax_handler.php?action=getScheduleDetails&schedule_id=' + scheduleId, function(data) {
                console.log('Schedule details response:', data); // Debug logging
                console.log('Enhanced features enabled:', data.enhanced_features);
                console.log('Type stats count:', data.type_stats ? data.type_stats.length : 0);
                console.log('Slots count:', data.slots ? data.slots.length : 0);
                console.log('Sample slot data:', data.slots && data.slots.length > 0 ? data.slots[0] : 'No slots');
                
                if (data.type_stats && data.type_stats.length > 0) {
                    console.log('Appointment types found:', data.type_stats);
                } else {
                    console.log('⚠️ No appointment type statistics found');
                }
                
                if (data.slots && data.slots.length > 0) {
                    const slotsWithTypes = data.slots.filter(slot => slot.appointment_type_id);
                    console.log(`Slots with appointment types: ${slotsWithTypes.length} of ${data.slots.length}`);
                }
                
                if (data && data.success && data.schedule) {
                    var schedule = data.schedule;
                    var slots = data.slots || [];
                    var typeStats = data.type_stats || [];
                    var hasEnhancedFeatures = data.enhanced_features || false;
                    
                    var content = `
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h5 class="text-primary">Dr. ${schedule.doctor_name}</h5>
                                <p class="mb-1"><strong>Department:</strong> ${schedule.department_name}</p>
                                <p class="mb-1"><strong>Date:</strong> ${new Date(schedule.schedule_date).toDateString()}</p>
                                <p class="mb-1"><strong>Time:</strong> ${formatTime(schedule.start_time)} - ${formatTime(schedule.end_time)}</p>
                                ${hasEnhancedFeatures ? '<span class="badge bg-success">Enhanced Features Active</span>' : '<span class="badge bg-warning">Legacy Mode</span>'}
                            </div>
                            <div class="col-md-6">
                                <div class="row text-center">
                                    <div class="col-4">
                                        <div class="bg-info text-white p-2 rounded">
                                            <div class="fs-4 fw-bold">${schedule.total_slots || 0}</div>
                                            <small>Total Slots</small>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="bg-success text-white p-2 rounded">
                                            <div class="fs-4 fw-bold">${schedule.available_slots || 0}</div>
                                            <small>Available</small>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="bg-warning text-white p-2 rounded">
                                            <div class="fs-4 fw-bold">${schedule.booked_slots || 0}</div>
                                            <small>Booked</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                    
                    // Show appointment type statistics if available
                    if (typeStats.length > 0) {
                        content += `
                            <div class="mb-4">
                                <h6 class="mb-3"><i class="fas fa-tags me-2 text-primary"></i>Appointment Types Distribution</h6>
                                <div class="row">
                        `;
                        
                        typeStats.forEach(function(type) {
                            var bookedSlots = (type.total_slots || 0) - (type.available_slots || 0);
                            var utilizationPercent = type.total_slots > 0 ? Math.round((bookedSlots / type.total_slots) * 100) : 0;
                            
                            content += `
                                <div class="col-md-6 col-lg-4 mb-3">
                                    <div class="card border-0 shadow-sm" style="border-left: 5px solid ${type.color} !important;">
                                        <div class="card-body p-3">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <div>
                                                    <h6 class="mb-1 text-dark">${type.name}</h6>
                                                    <span class="badge" style="background-color: ${type.color}20; color: ${type.color}; border: 1px solid ${type.color};">
                                                        ${type.code}
                                                    </span>
                                                </div>
                                                <div class="text-end">
                                                    <div class="fs-5 fw-bold text-primary">${type.total_slots || 0}</div>
                                                    <small class="text-muted">Total Slots</small>
                                                </div>
                                            </div>
                                            <div class="row text-center mt-2">
                                                <div class="col-4">
                                                    <div class="text-success fw-bold">${type.available_slots || 0}</div>
                                                    <small class="text-muted">Available</small>
                                                </div>
                                                <div class="col-4">
                                                    <div class="text-danger fw-bold">${bookedSlots}</div>
                                                    <small class="text-muted">Booked</small>
                                                </div>
                                                <div class="col-4">
                                                    <div class="text-info fw-bold">${utilizationPercent}%</div>
                                                    <small class="text-muted">Used</small>
                                                </div>
                                            </div>
                                            <div class="progress mt-2" style="height: 6px;">
                                                <div class="progress-bar" style="background-color: ${type.color}; width: ${utilizationPercent}%"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            `;
                        });
                        
                        content += `
                                </div>
                            </div>
                        `;
                    }
                    
                    content += `
                        <h6 class="mb-3"><i class="fas fa-list-ol me-2 text-primary"></i>Appointment Queue ${hasEnhancedFeatures ? '(Categorized by Type - First Come First Serve)' : '(First Come First Serve)'}</h6>
                    `;
                    
                    if (slots.length > 0) {
                        if (hasEnhancedFeatures && typeStats.length > 0) {
                            // Group slots by appointment type
                            var groupedSlots = {};
                            var unassignedSlots = [];
                            
                            // Initialize groups for each appointment type
                            typeStats.forEach(function(type) {
                                groupedSlots[type.id] = {
                                    type: type,
                                    slots: []
                                };
                            });
                            
                            // Group slots
                            slots.forEach(function(slot) {
                                if (slot.appointment_type_id && groupedSlots[slot.appointment_type_id]) {
                                    groupedSlots[slot.appointment_type_id].slots.push(slot);
                                } else {
                                    unassignedSlots.push(slot);
                                }
                            });
                            
                            // Display grouped slots
                            Object.values(groupedSlots).forEach(function(group) {
                                if (group.slots.length > 0) {
                                    content += `
                                        <div class="mb-4">
                                            <div class="d-flex align-items-center mb-3">
                                                <span class="badge me-2 px-3 py-2" style="background-color: ${group.type.color}; color: white; font-size: 0.9rem;">
                                                    <i class="fas fa-tag me-1"></i>${group.type.name} (${group.type.code})
                                                </span>
                                                <span class="text-muted">${group.slots.length} slots</span>
                                            </div>
                                            <div class="slot-grid mb-3">
                                    `;
                                    
                                    group.slots.forEach(function(slot) {
                                        var statusClass = 'slot-' + (slot.status || 'unknown');
                                        var statusText = slot.status ? slot.status.charAt(0).toUpperCase() + slot.status.slice(1) : 'Unknown';
                                        var patientInfo = '';
                                        
                                        if (slot.status === 'booked' && (slot.patient_first_name || slot.patient_last_name)) {
                                            patientInfo = `
                                                <div class="mt-1">
                                                    <small class="text-muted">
                                                        <i class="fas fa-user me-1"></i>
                                                        ${slot.patient_first_name || ''} ${slot.patient_last_name || ''}
                                                    </small>
                                                </div>
                                            `;
                                        }
                                        
                                        content += `
                                            <div class="slot-item ${statusClass}" style="border-left: 3px solid ${group.type.color};">
                                                <div class="fw-bold">Slot ${slot.slot_number || 'N/A'}</div>
                                                <small class="text-muted">${group.type.name}</small>
                                                <small class="text-muted">(${slot.duration_minutes || 30} min)</small>
                                                ${patientInfo}
                                                <div class="mt-1">
                                                    <span class="badge badge-sm bg-secondary">${statusText}</span>
                                                </div>
                                            </div>
                                        `;
                                    });
                                    
                                    content += `
                                            </div>
                                        </div>
                                    `;
                                }
                            });
                            
                            // Display unassigned slots if any
                            if (unassignedSlots.length > 0) {
                                content += `
                                    <div class="mb-4">
                                        <div class="d-flex align-items-center mb-3">
                                            <span class="badge bg-secondary me-2 px-3 py-2">
                                                <i class="fas fa-question me-1"></i>Unassigned Slots
                                            </span>
                                            <span class="text-muted">${unassignedSlots.length} slots</span>
                                        </div>
                                        <div class="slot-grid">
                                `;
                                
                                unassignedSlots.forEach(function(slot) {
                                    var statusClass = 'slot-' + (slot.status || 'unknown');
                                    var statusText = slot.status ? slot.status.charAt(0).toUpperCase() + slot.status.slice(1) : 'Unknown';
                                    
                                    content += `
                                        <div class="slot-item ${statusClass}">
                                            <div class="fw-bold">Slot ${slot.slot_number || 'N/A'}</div>
                                            <small class="text-muted">Queue Position</small>
                                            <div class="mt-1">
                                                <span class="badge badge-sm bg-secondary">${statusText}</span>
                                            </div>
                                        </div>
                                    `;
                                });
                                
                                content += `
                                        </div>
                                    </div>
                                `;
                            }
                        } else {
                            // Legacy display - all slots together
                            content += '<div class="slot-grid">';
                            
                            slots.forEach(function(slot) {
                                var statusClass = 'slot-' + (slot.status || 'unknown');
                                var statusText = slot.status ? slot.status.charAt(0).toUpperCase() + slot.status.slice(1) : 'Unknown';
                                var typeInfo = '';
                                var patientInfo = '';
                                
                                // Safe check for appointment type information
                                if (hasEnhancedFeatures && slot.appointment_type_name && slot.appointment_type_color && slot.appointment_type_code) {
                                    typeInfo = `
                                        <div class="mt-1">
                                            <span class="badge badge-sm" style="background-color: ${slot.appointment_type_color}; color: white;">
                                                ${slot.appointment_type_code}
                                            </span>
                                        </div>
                                    `;
                                } else if (hasEnhancedFeatures && slot.appointment_type_name) {
                                    typeInfo = `
                                        <div class="mt-1">
                                            <span class="badge badge-sm bg-info text-white">
                                                ${slot.appointment_type_name}
                                            </span>
                                        </div>
                                    `;
                                }
                                
                                if (slot.status === 'booked' && (slot.patient_first_name || slot.patient_last_name)) {
                                    patientInfo = `
                                        <div class="mt-1">
                                            <small class="text-muted">
                                                <i class="fas fa-user me-1"></i>
                                                ${slot.patient_first_name || ''} ${slot.patient_last_name || ''}
                                            </small>
                                        </div>
                                    `;
                                }
                                
                                content += `
                                    <div class="slot-item ${statusClass}">
                                        <div class="fw-bold">Slot ${slot.slot_number || 'N/A'}</div>
                                        <small class="text-muted">${slot.duration_minutes || 30} min duration</small>
                                        ${typeInfo}
                                        ${patientInfo}
                                        <div class="mt-1">
                                            <span class="badge badge-sm bg-secondary">${statusText}</span>
                                        </div>
                                    </div>
                                `;
                            });
                            
                            content += '</div>';
                        }
                    } else {
                        content += '<div class="text-center text-muted py-3">No slots available</div>';
                    }
                    
                    $('#scheduleDetailsContent').html(content);
                } else {
                    console.error('Schedule details error:', data); // Debug logging
                    var errorMsg = data && data.message ? data.message : 'Unknown error occurred';
                    var errorDetails = '';
                    
                    if (data && data.error_details) {
                        errorDetails = `<small class="text-muted mt-2 d-block">Error: ${data.error_details.file}:${data.error_details.line}</small>`;
                    }
                    
                    $('#scheduleDetailsContent').html(`
                        <div class="alert alert-danger">
                            <h6>Error loading schedule details</h6>
                            <p class="mb-1">${errorMsg}</p>
                            ${errorDetails}
                        </div>
                    `);
                }
            }).fail(function(xhr, status, error) {
                console.error('AJAX request failed:', xhr.responseText, status, error); // Debug logging
                $('#scheduleDetailsContent').html(`
                    <div class="alert alert-danger">
                        <h6>Connection Error</h6>
                        <p class="mb-1">Failed to load schedule details</p>
                        <small class="text-muted">Status: ${status}, Error: ${error}</small>
                    </div>
                `);
            });
        }
        
        // Helper function to format time
        function formatTime(timeString) {
            var time = new Date('2000-01-01 ' + timeString);
            return time.toLocaleTimeString('en-US', {hour: '2-digit', minute: '2-digit'});
        }
    </script>
</body>
</html>
