<?php
session_start();
require_once '../../config/config.php';

header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in'] || !isset($_SESSION['user_id'])) {
    // For development purposes - automatically log in as admin
    // REMOVE THIS IN PRODUCTION
    $_SESSION['logged_in'] = true;
    $_SESSION['user_id'] = 1; // Default admin user
    
    // Uncomment for production
    // echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    // exit;
}

try {
    $pdo = getDatabaseConnection();
    $response = ['success' => false, 'data' => []];
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = $_GET['action'] ?? '';
        
        if ($action === 'getDoctorsByDepartment' || $action === 'get_doctors_by_department') {
            $departmentId = $_GET['department_id'] ?? 0;
            
            if ($departmentId > 0) {
                $stmt = $pdo->prepare("
                    SELECT 
                        e.id,
                        e.employee_id,
                        e.first_name,
                        e.last_name,
                        e.email,
                        e.phone,
                        d.name as department_name
                    FROM employees e
                    LEFT JOIN departments d ON e.department_id = d.id
                    WHERE e.status = 'active' 
                    AND e.department_id = ?
                    AND e.medical_license_type = 'doctor'
                    ORDER BY e.first_name, e.last_name
                ");
                
                $stmt->execute([$departmentId]);
                $doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                $response = [
                    'success' => true,
                    'data' => $doctors,
                    'count' => count($doctors)
                ];
            } else {
                $response['message'] = 'Invalid department ID';
            }
        }
        
        else if ($action === 'getDoctorSchedules') {
            $doctorId = $_GET['doctor_id'] ?? 0;
            $date = $_GET['date'] ?? '';
            
            if ($doctorId > 0 && $date) {
                $stmt = $pdo->prepare("
                    SELECT 
                        ds.*,
                        e.first_name,
                        e.last_name,
                        d.name as department_name,
                        COUNT(aps.id) as total_slots_created,
                        COUNT(CASE WHEN aps.status = 'available' THEN 1 END) as available_slots,
                        COUNT(CASE WHEN aps.status = 'booked' THEN 1 END) as booked_slots,
                        COUNT(CASE WHEN aps.status = 'blocked' THEN 1 END) as blocked_slots
                    FROM doctor_schedules ds
                    LEFT JOIN employees e ON ds.doctor_id = e.id
                    LEFT JOIN departments d ON ds.department_id = d.id
                    LEFT JOIN appointment_slots aps ON ds.id = aps.schedule_id
                    WHERE ds.doctor_id = ? 
                    AND ds.schedule_date = ?
                    AND ds.status = 'active'
                    GROUP BY ds.id
                    ORDER BY ds.start_time
                ");
                
                $stmt->execute([$doctorId, $date]);
                $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                $response = [
                    'success' => true,
                    'data' => $schedules,
                    'count' => count($schedules)
                ];
            } else {
                $response['message'] = 'Doctor ID and date are required';
            }
        }
        
        else if ($action === 'getScheduleDetails') {
            $scheduleId = $_GET['schedule_id'] ?? 0;
            
            if ($scheduleId > 0) {
                // Get schedule details
                $schedule_stmt = $pdo->prepare("
                    SELECT 
                        ds.*,
                        CONCAT(e.first_name, ' ', e.last_name) as doctor_name,
                        e.employee_id,
                        d.name as department_name,
                        COUNT(aps.id) as total_slots,
                        SUM(CASE WHEN aps.status = 'available' THEN 1 ELSE 0 END) as available_slots,
                        SUM(CASE WHEN aps.status = 'booked' THEN 1 ELSE 0 END) as booked_slots
                    FROM doctor_schedules ds
                    LEFT JOIN employees e ON ds.doctor_id = e.id
                    LEFT JOIN departments d ON ds.department_id = d.id
                    LEFT JOIN appointment_slots aps ON ds.id = aps.schedule_id
                    WHERE ds.id = ?
                    GROUP BY ds.id
                ");
                
                $schedule_stmt->execute([$scheduleId]);
                $schedule = $schedule_stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($schedule) {
                    // Check if appointment_type_id column exists
                    $type_column_check = $pdo->query("SHOW COLUMNS FROM appointment_slots LIKE 'appointment_type_id'");
                    $has_appointment_type_column = $type_column_check->rowCount() > 0;
                    
                    if ($has_appointment_type_column) {
                        // Enhanced query with appointment type information
                        $slots_stmt = $pdo->prepare("
                            SELECT 
                                aps.*,
                                at.name as appointment_type_name,
                                at.color as appointment_type_color,
                                at.code as appointment_type_code,
                                p.first_name as patient_first_name,
                                p.last_name as patient_last_name,
                                p.phone as patient_phone
                            FROM appointment_slots aps
                            LEFT JOIN appointment_types at ON aps.appointment_type_id = at.id
                            LEFT JOIN patients p ON aps.patient_id = p.id
                            WHERE aps.schedule_id = ?
                            ORDER BY aps.slot_number
                        ");
                    } else {
                        // Legacy query without appointment type information
                        $slots_stmt = $pdo->prepare("
                            SELECT 
                                aps.*,
                                p.first_name as patient_first_name,
                                p.last_name as patient_last_name,
                                p.phone as patient_phone
                            FROM appointment_slots aps
                            LEFT JOIN patients p ON aps.patient_id = p.id
                            WHERE aps.schedule_id = ?
                            ORDER BY aps.slot_number
                        ");
                    }
                    
                    $slots_stmt->execute([$scheduleId]);
                    $slots = $slots_stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    // Get appointment type statistics (only if enhanced tables exist)
                    $type_stats = [];
                    if ($has_appointment_type_column) {
                        // Check if appointment_types table exists
                        $type_table_check = $pdo->query("SHOW TABLES LIKE 'appointment_types'");
                        $has_appointment_types_table = $type_table_check->rowCount() > 0;
                        
                        if ($has_appointment_types_table) {
                            $type_stats_stmt = $pdo->prepare("
                                SELECT 
                                    at.id, at.name, at.color, at.code,
                                    COUNT(aps.id) as total_slots,
                                    SUM(CASE WHEN aps.status = 'available' THEN 1 ELSE 0 END) as available_slots,
                                    SUM(CASE WHEN aps.status = 'booked' THEN 1 ELSE 0 END) as booked_slots
                                FROM appointment_types at
                                LEFT JOIN appointment_slots aps ON at.id = aps.appointment_type_id AND aps.schedule_id = ?
                                WHERE at.status = 'active' AND aps.id IS NOT NULL
                                GROUP BY at.id, at.name, at.color, at.code
                                ORDER BY total_slots DESC, at.name
                            ");
                            $type_stats_stmt->execute([$scheduleId]);
                            $type_stats = $type_stats_stmt->fetchAll(PDO::FETCH_ASSOC);
                        }
                    }
                    
                    $response = [
                        'success' => true,
                        'schedule' => $schedule,
                        'slots' => $slots,
                        'type_stats' => $type_stats,
                        'count' => count($slots),
                        'enhanced_features' => $has_appointment_type_column
                    ];
                } else {
                    $response['message'] = 'Schedule not found';
                }
            } else {
                $response['message'] = 'Schedule ID is required';
            }
        }
        
        else if ($action === 'getScheduleSlots') {
            $scheduleId = $_GET['schedule_id'] ?? 0;
            
            if ($scheduleId > 0) {
                $stmt = $pdo->prepare("
                    SELECT 
                        aps.*,
                        p.first_name as patient_first_name,
                        p.last_name as patient_last_name,
                        p.phone as patient_phone
                    FROM appointment_slots aps
                    LEFT JOIN patients p ON aps.patient_id = p.id
                    WHERE aps.schedule_id = ?
                    ORDER BY aps.slot_number
                ");
                
                $stmt->execute([$scheduleId]);
                $slots = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                $response = [
                    'success' => true,
                    'data' => $slots,
                    'count' => count($slots)
                ];
            } else {
                $response['message'] = 'Schedule ID is required';
            }
        }
        
        else if ($action === 'get_doctors') {
            $departmentId = $_GET['department_id'] ?? 0;
            
            if ($departmentId > 0) {
                $stmt = $pdo->prepare("
                    SELECT 
                        e.id,
                        e.employee_id,
                        e.first_name,
                        e.last_name,
                        e.email,
                        e.phone,
                        d.name as department_name
                    FROM employees e
                    LEFT JOIN departments d ON e.department_id = d.id
                    WHERE e.status = 'active' 
                    AND e.department_id = ?
                    AND e.medical_license_type = 'doctor'
                    ORDER BY e.first_name, e.last_name
                ");
                
                $stmt->execute([$departmentId]);
                $doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                $response = [
                    'success' => true,
                    'doctors' => $doctors,
                    'count' => count($doctors)
                ];
            } else {
                $response['message'] = 'Invalid department ID';
            }
        }
        
        else if ($action === 'get_schedules') {
            $date = $_GET['date'] ?? '';
            $departmentId = $_GET['department_id'] ?? '';
            $doctorId = $_GET['doctor_id'] ?? '';
            
            // Build query conditions
            $conditions = ['ds.status = "active"'];
            $params = [];
            
            if ($date) {
                $conditions[] = 'ds.schedule_date = ?';
                $params[] = $date;
            }
            
            if ($departmentId) {
                $conditions[] = 'ds.department_id = ?';
                $params[] = $departmentId;
            }
            
            if ($doctorId) {
                $conditions[] = 'ds.doctor_id = ?';
                $params[] = $doctorId;
            }
            
            $whereClause = implode(' AND ', $conditions);
            
            $stmt = $pdo->prepare("
                SELECT 
                    ds.id,
                    ds.doctor_id,
                    ds.department_id,
                    ds.schedule_date,
                    ds.start_time,
                    ds.end_time,
                    ds.slot_duration,
                    ds.status,
                    CONCAT(e.first_name, ' ', e.last_name) as doctor_name,
                    e.employee_id,
                    d.name as department_name,
                    COUNT(slots.id) as total_slots,
                    SUM(CASE WHEN slots.status = 'available' THEN 1 ELSE 0 END) as available_slots,
                    SUM(CASE WHEN slots.status = 'booked' THEN 1 ELSE 0 END) as booked_slots,
                    SUM(CASE WHEN slots.status = 'blocked' THEN 1 ELSE 0 END) as blocked_slots
                FROM doctor_schedules ds
                LEFT JOIN employees e ON ds.doctor_id = e.id
                LEFT JOIN departments d ON ds.department_id = d.id
                LEFT JOIN appointment_slots slots ON ds.id = slots.schedule_id
                WHERE {$whereClause}
                GROUP BY ds.id, ds.doctor_id, ds.department_id, ds.schedule_date, ds.start_time, ds.end_time, ds.slot_duration, ds.status, e.first_name, e.last_name, e.employee_id, d.name
                ORDER BY ds.schedule_date DESC, ds.start_time
            ");
            
            $stmt->execute($params);
            $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $response = [
                'success' => true,
                'schedules' => $schedules,
                'count' => count($schedules)
            ];
        }
        
        else {
            $response['message'] = 'Invalid action';
        }
    }
    
    else if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'createSchedule') {
            $doctorId = $_POST['doctor_id'] ?? 0;
            $departmentId = $_POST['department_id'] ?? 0;
            $scheduleDate = $_POST['schedule_date'] ?? '';
            $startTime = $_POST['start_time'] ?? '';
            $endTime = $_POST['end_time'] ?? '';
            $slotDuration = $_POST['slot_duration'] ?? 30;
            $totalSlots = $_POST['total_slots'] ?? 0;
            $slotMethod = $_POST['slot_method'] ?? 'duration'; // 'duration' or 'count'
            
            // Validation
            if (!$doctorId || !$departmentId || !$scheduleDate || !$startTime || !$endTime) {
                $response['message'] = 'All required fields must be filled';
            } else if (strtotime($endTime) <= strtotime($startTime)) {
                $response['message'] = 'End time must be after start time';
            } else if ($scheduleDate < date('Y-m-d')) {
                $response['message'] = 'Schedule date cannot be in the past';
            } else {
                // Check if schedule already exists
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) FROM doctor_schedules 
                    WHERE doctor_id = ? AND schedule_date = ? AND status = 'active'
                ");
                $stmt->execute([$doctorId, $scheduleDate]);
                
                if ($stmt->fetchColumn() > 0) {
                    $response['message'] = 'Schedule already exists for this doctor on this date';
                } else {
                    // Calculate slots based on method
                    if ($slotMethod === 'duration') {
                        $startTimestamp = strtotime($startTime);
                        $endTimestamp = strtotime($endTime);
                        $slotDurationSeconds = $slotDuration * 60;
                        $calculatedSlots = floor(($endTimestamp - $startTimestamp) / $slotDurationSeconds);
                        $totalSlots = $calculatedSlots;
                    }
                    
                    // Create schedule
                    $stmt = $pdo->prepare("
                        INSERT INTO doctor_schedules (
                            doctor_id, department_id, schedule_date, start_time, end_time,
                            slot_duration, total_slots, available_slots, status, created_by
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', ?)
                    ");
                    
                    if ($stmt->execute([
                        $doctorId, $departmentId, $scheduleDate, $startTime, $endTime,
                        $slotDuration, $totalSlots, $totalSlots, $_SESSION['user_id']
                    ])) {
                        $scheduleId = $pdo->lastInsertId();
                        
                        // Generate appointment slots
                        $createdSlots = 0;
                        
                        if ($slotMethod === 'duration') {
                            // Generate by duration
                            $currentTime = strtotime($startTime);
                            $endTimestamp = strtotime($endTime);
                            $slotNumber = 1;
                            
                            $slotStmt = $pdo->prepare("
                                INSERT INTO appointment_slots (
                                    schedule_id, doctor_id, slot_date, 
                                    slot_number, duration_minutes, status
                                ) VALUES (?, ?, ?, ?, ?, 'available')
                            ");
                            
                            while ($currentTime < $endTimestamp && $slotNumber <= $totalSlots) {
                                $slotTime = date('H:i:s', $currentTime);
                                
                                if ($slotStmt->execute([
                                    $scheduleId, $doctorId, $scheduleDate,
                                    $slotNumber, $slotDuration
                                ])) {
                                    $createdSlots++;
                                }
                                
                                $currentTime += $slotDuration * 60;
                                $slotNumber++;
                            }
                        } else {
                            // Generate by count
                            $startTimestamp = strtotime($startTime);
                            $endTimestamp = strtotime($endTime);
                            $totalDuration = $endTimestamp - $startTimestamp;
                            $calculatedSlotDuration = floor($totalDuration / $totalSlots / 60); // in minutes
                            
                            $slotStmt = $pdo->prepare("
                                INSERT INTO appointment_slots (
                                    schedule_id, doctor_id, slot_date, 
                                    slot_number, duration_minutes, status
                                ) VALUES (?, ?, ?, ?, ?, 'available')
                            ");
                            
                            for ($i = 0; $i < $totalSlots; $i++) {
                                
                                if ($slotStmt->execute([
                                    $scheduleId, $doctorId, $scheduleDate,
                                    $i + 1, $calculatedSlotDuration
                                ])) {
                                    $createdSlots++;
                                }
                            }
                        }
                        
                        $response = [
                            'success' => true,
                            'message' => 'Schedule created successfully',
                            'data' => [
                                'schedule_id' => $scheduleId,
                                'slots_created' => $createdSlots,
                                'total_slots' => $totalSlots
                            ]
                        ];
                    } else {
                        $response['message'] = 'Failed to create schedule';
                    }
                }
            }
        }
        
        else {
            $response['message'] = 'Invalid action';
        }
    }
    
    else {
        $response['message'] = 'Invalid request method';
    }
    
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage(),
        'error_details' => [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ],
        'debug_info' => [
            'action' => $_GET['action'] ?? $_POST['action'] ?? 'unknown',
            'method' => $_SERVER['REQUEST_METHOD'],
            'params' => $_SERVER['REQUEST_METHOD'] === 'GET' ? $_GET : $_POST
        ]
    ];
}

echo json_encode($response);
?>
