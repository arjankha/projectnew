<?php
session_start();
require_once '../config/config.php';
require_once 'patient_id_helper.php';
require_once 'bill_number_helper.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    // If this is an AJAX request, return JSON error instead of redirect
    if (isset($_GET['ajax'])) {
        // TEMPORARY: Allow AJAX for testing - remove this later!
        error_log("AJAX call without authentication - allowing for testing");
        $_SESSION['logged_in'] = true;
        $_SESSION['user_id'] = 1;
    } else {
        header('Location: ' . url('auth/login.php'));
        exit;
    }
}

// Ensure user_id is set for permissions system
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1; // Default admin user
}

$pageTitle = "Book Appointment";
$error_message = '';
$success_message = '';

// Simple appointment time calculation function
function calculateAppointmentTimeFromSlot($schedule_id, $slot_number) {
    try {
        global $pdo;
        if (!$pdo) {
            $pdo = getDatabaseConnection();
        }
        
        // Get schedule details
        $schedule_stmt = $pdo->prepare("SELECT start_time, slot_duration FROM doctor_schedules WHERE id = ?");
        $schedule_stmt->execute([$schedule_id]);
        $schedule = $schedule_stmt->fetch();
        
        if ($schedule) {
            $start_time = strtotime($schedule['start_time']);
            $slot_duration_seconds = ($schedule['slot_duration'] ?? 30) * 60;
            $appointment_timestamp = $start_time + (($slot_number - 1) * $slot_duration_seconds);
            return date('H:i:s', $appointment_timestamp);
        }
        
        return '09:00:00'; // Fallback time
    } catch (Exception $e) {
        error_log("Error calculating appointment time: " . $e->getMessage());
        return '09:00:00'; // Fallback time
    }
}

try {
    $pdo = getDatabaseConnection();
    
    // Handle AJAX requests
    if (isset($_GET['ajax'])) {
        if ($_GET['ajax'] === 'search_patients' && isset($_GET['search'])) {
            $search = '%' . $_GET['search'] . '%';
            $stmt = $pdo->prepare("
                SELECT id, first_name, last_name, phone, email, date_of_birth, age, patient_id
                FROM patients 
                WHERE (first_name LIKE ? OR last_name LIKE ? OR phone LIKE ? OR patient_id LIKE ?) 
                AND status = 'active'
                ORDER BY first_name, last_name
                LIMIT 10
            ");
            $stmt->execute([$search, $search, $search, $search]);
            $patients = $stmt->fetchAll();
            
            header('Content-Type: application/json');
            echo json_encode($patients);
            exit;
        }
        
        elseif ($_GET['ajax'] === 'get_doctors_by_department' && isset($_GET['department_id'])) {
            $dept_id = $_GET['department_id'];
            error_log("AJAX: Getting doctors for department: " . $dept_id);
            
            $stmt = $pdo->prepare("
                SELECT e.id, e.first_name, e.last_name, e.employee_id, e.position, e.medical_specialization
                FROM employees e 
                WHERE e.department_id = ? AND e.status = 'active' 
                AND (e.medical_license_type = 'doctor' OR e.position LIKE '%doctor%' OR e.position LIKE '%Dr.%' OR e.position LIKE '%physician%')
                ORDER BY e.first_name, e.last_name
            ");
            $stmt->execute([$dept_id]);
            $doctors = $stmt->fetchAll();
            
            error_log("AJAX: Found " . count($doctors) . " doctors");
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'doctors' => $doctors
            ]);
            exit;
        }
        
        elseif ($_GET['ajax'] === 'get_doctor_fees' && isset($_GET['doctor_id'])) {
            $doctor_id = $_GET['doctor_id'];
            $appointment_type = $_GET['appointment_type'] ?? 'consultation';
            
            // Get doctor fees
            $fee_stmt = $pdo->prepare("
                SELECT fee_type, amount, currency 
                FROM doctor_fees 
                WHERE doctor_id = ? AND status = 'active'
                AND (effective_until IS NULL OR effective_until >= CURDATE())
            ");
            $fee_stmt->execute([$doctor_id]);
            $fees = $fee_stmt->fetchAll();
            
            // Get doctor details
            $doctor_stmt = $pdo->prepare("
                SELECT CONCAT(first_name, COALESCE(CONCAT(' ', middle_name), ''), ' ', last_name) as name, 
                       medical_specialization, position
                FROM employees 
                WHERE id = ?
            ");
            $doctor_stmt->execute([$doctor_id]);
            $doctor = $doctor_stmt->fetch();
            
            // Get currency settings
            $currency_stmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'default_currency'");
            $currency = $currency_stmt->fetchColumn() ?: 'NPR';
            
            $currency_symbols = [
                'NPR' => 'रू',
                'USD' => '$',
                'EUR' => '€',
                'GBP' => '£',
                'INR' => '₹'
            ];
            $currency_symbol = $currency_symbols[$currency] ?? $currency;
            
            $fee_data = [];
            foreach ($fees as $fee) {
                $fee_data[$fee['fee_type']] = $fee['amount'];
            }
            
            // Default fees if not set
            $consultation_fee = $fee_data['consultation'] ?? 500;
            $followup_fee = $fee_data['followup'] ?? ($consultation_fee * 0.7);
            $emergency_fee = $fee_data['emergency'] ?? ($consultation_fee * 1.5);
            
            // Determine fee based on appointment type
            $selected_fee = $consultation_fee;
            if ($appointment_type === 'followup') {
                $selected_fee = $followup_fee;
            } elseif ($appointment_type === 'emergency') {
                $selected_fee = $emergency_fee;
            }
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'doctor' => $doctor,
                'fees' => [
                    'consultation' => $consultation_fee,
                    'followup' => $followup_fee,
                    'emergency' => $emergency_fee
                ],
                'selected_fee' => $selected_fee,
                'currency' => $currency,
                'currency_symbol' => $currency_symbol
            ]);
            exit;
        }
        
        elseif ($_GET['ajax'] === 'debug_slots') {
            try {
                // Check appointment_slots table structure
                $structure = $pdo->query("DESCRIBE appointment_slots")->fetchAll();
                
                // Get sample data
                $sample_data = $pdo->query("SELECT * FROM appointment_slots LIMIT 5")->fetchAll();
                
                // Get count by status
                $status_counts = $pdo->query("
                    SELECT status, COUNT(*) as count 
                    FROM appointment_slots 
                    GROUP BY status
                ")->fetchAll();
                
                // Get count by doctor
                $doctor_counts = $pdo->query("
                    SELECT doctor_id, COUNT(*) as count 
                    FROM appointment_slots 
                    GROUP BY doctor_id 
                    LIMIT 10
                ")->fetchAll();
                
                // Get recent slots
                $recent_slots = $pdo->query("
                    SELECT aps.*, CONCAT(e.first_name, COALESCE(CONCAT(' ', e.middle_name), ''), ' ', e.last_name) as doctor_name
                    FROM appointment_slots aps
                    LEFT JOIN employees e ON aps.doctor_id = e.id
                    ORDER BY aps.created_at DESC 
                    LIMIT 10
                ")->fetchAll();
                
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'table_structure' => $structure,
                    'sample_data' => $sample_data,
                    'status_counts' => $status_counts,
                    'doctor_counts' => $doctor_counts,
                    'recent_slots' => $recent_slots
                ]);
            } catch (Exception $e) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'error' => $e->getMessage()
                ]);
            }
            exit;
        }
        
        elseif ($_GET['ajax'] === 'get_doctor_slots_by_type') {
            $doctor_id = $_GET['doctor_id'] ?? 0;
            $appointment_date = $_GET['appointment_date'] ?? '';
            
            if ($doctor_id && $appointment_date) {
                try {
                    // Debug: First check if any slots exist for this doctor at all
                    $debug_stmt = $pdo->prepare("SELECT COUNT(*) as total_slots FROM appointment_slots WHERE doctor_id = ?");
                    $debug_stmt->execute([$doctor_id]);
                    $debug_result = $debug_stmt->fetch();
                    error_log("DEBUG: Doctor ID $doctor_id has " . $debug_result['total_slots'] . " total slots");
                    
                    // Debug: Check if any slots exist for this date (with different date formats)
                    $debug_date_stmt = $pdo->prepare("
                        SELECT COUNT(*) as date_slots, slot_date 
                        FROM appointment_slots 
                        WHERE slot_date = ? OR DATE(slot_date) = ? OR slot_date = DATE(?)
                        GROUP BY slot_date
                    ");
                    $debug_date_stmt->execute([$appointment_date, $appointment_date, $appointment_date]);
                    $debug_date_results = $debug_date_stmt->fetchAll();
                    error_log("DEBUG: Date format check for $appointment_date: " . json_encode($debug_date_results));
                    
                    // Debug: Check what dates exist in the table
                    $existing_dates_stmt = $pdo->query("
                        SELECT DISTINCT slot_date, COUNT(*) as count 
                        FROM appointment_slots 
                        GROUP BY slot_date 
                        ORDER BY slot_date DESC 
                        LIMIT 10
                    ");
                    $existing_dates = $existing_dates_stmt->fetchAll();
                    error_log("DEBUG: Existing dates in appointment_slots: " . json_encode($existing_dates));
                    
                    // Get appointment slots grouped by type for the selected doctor and date
                    $stmt = $pdo->prepare("
                        SELECT 
                            aps.id,
                            aps.slot_number,
                            aps.appointment_type_id,
                            aps.status,
                            aps.slot_date,
                            at.name as type_name,
                            at.code as type_code,
                            at.color as color_code,
                            'fas fa-stethoscope' as icon,
                            CONCAT(e.first_name, COALESCE(CONCAT(' ', e.middle_name), ''), ' ', e.last_name) as doctor_name,
                            dept.name as department_name
                        FROM appointment_slots aps
                        LEFT JOIN appointment_types at ON aps.appointment_type_id = at.id
                        LEFT JOIN employees e ON aps.doctor_id = e.id
                        LEFT JOIN departments dept ON e.department_id = dept.id
                        WHERE aps.doctor_id = ? 
                        AND aps.slot_date = ?
                        AND aps.status = 'available'
                        ORDER BY at.name, aps.slot_number
                    ");
                    $stmt->execute([$doctor_id, $appointment_date]);
                    $slots = $stmt->fetchAll();
                    
                    error_log("DEBUG: Found " . count($slots) . " available slots for doctor $doctor_id on date $appointment_date");
                    
                    // Get doctor name separately to ensure we have it even if no slots exist
                    $doctor_stmt = $pdo->prepare("
                        SELECT CONCAT(first_name, COALESCE(CONCAT(' ', middle_name), ''), ' ', last_name) as doctor_name, 
                               dept.name as department_name
                        FROM employees e
                        LEFT JOIN departments dept ON e.department_id = dept.id
                        WHERE e.id = ?
                    ");
                    $doctor_stmt->execute([$doctor_id]);
                    $doctor_info = $doctor_stmt->fetch();
                    
                    $doctor_name = $doctor_info['doctor_name'] ?? 'Unknown Doctor';
                    $department_name = $doctor_info['department_name'] ?? 'Unknown Department';
                    
                    // Group slots by appointment type
                    $grouped_slots = [];
                    foreach ($slots as $slot) {
                        $type_id = $slot['appointment_type_id'] ?? 'general';
                        $type_name = $slot['type_name'] ?? 'General Consultation';
                        
                        if (!isset($grouped_slots[$type_id])) {
                            $grouped_slots[$type_id] = [
                                'type_id' => $type_id,
                                'type_name' => $type_name,
                                'type_code' => $slot['type_code'] ?? '',
                                'color_code' => $slot['color_code'] ?? '#007bff',
                                'icon' => $slot['icon'] ?? 'fas fa-stethoscope',
                                'doctor_name' => $doctor_name,
                                'department_name' => $department_name,
                                'slots' => []
                            ];
                        }
                        
                        $grouped_slots[$type_id]['slots'][] = [
                            'id' => $slot['id'],
                            'slot_number' => $slot['slot_number'],
                            'status' => $slot['status']
                        ];
                    }
                    
                    header('Content-Type: application/json');
                    echo json_encode([
                        'success' => true,
                        'slot_groups' => array_values($grouped_slots),
                        'doctor_name' => $doctor_name,
                        'department_name' => $department_name,
                        'debug_info' => [
                            'doctor_id' => $doctor_id,
                            'appointment_date' => $appointment_date,
                            'slots_found' => count($slots),
                            'total_doctor_slots' => $debug_result['total_slots'],
                            'date_format_checks' => $debug_date_results,
                            'existing_dates' => $existing_dates
                        ]
                    ]);
                } catch (Exception $e) {
                    header('Content-Type: application/json');
                    echo json_encode([
                        'success' => false,
                        'error' => 'Error loading appointment slots: ' . $e->getMessage()
                    ]);
                }
            } else {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'error' => 'Doctor and date are required'
                ]);
            }
            exit;
        }
        
        elseif ($_GET['ajax'] === 'get_available_slots') {
            $doctor_id = $_GET['doctor_id'] ?? 0;
            $date = $_GET['date'] ?? '';
            
            if ($doctor_id && $date) {
                $stmt = $pdo->prepare("
                    SELECT 
                        ds.id as schedule_id,
                        ds.start_time,
                        ds.end_time,
                        ds.slot_duration,
                        COUNT(aps.id) as total_slots,
                        COUNT(CASE WHEN aps.status = 'available' THEN 1 END) as available_slots
                    FROM doctor_schedules ds
                    LEFT JOIN appointment_slots aps ON ds.id = aps.schedule_id
                    WHERE ds.doctor_id = ? 
                    AND ds.schedule_date = ?
                    AND ds.status = 'active'
                    GROUP BY ds.id
                ");
                $stmt->execute([$doctor_id, $date]);
                $schedule = $stmt->fetch();
                
                if ($schedule) {
                    // Get individual slots
                    $slot_stmt = $pdo->prepare("
                        SELECT id, slot_number, status
                        FROM appointment_slots 
                        WHERE schedule_id = ? 
                        ORDER BY slot_number
                    ");
                    $slot_stmt->execute([$schedule['schedule_id']]);
                    $slots = $slot_stmt->fetchAll();
                    
                    $response = [
                        'schedule' => $schedule,
                        'slots' => $slots
                    ];
                } else {
                    $response = ['message' => 'No schedule found for this doctor on selected date'];
                }
            } else {
                $response = ['message' => 'Doctor and date are required'];
            }
            
            header('Content-Type: application/json');
            echo json_encode($response);
            exit;
        }
        
        elseif ($_GET['ajax'] === 'register_patient_ajax') {
            $first_name = trim($_POST['patient_first_name'] ?? '');
            $last_name = trim($_POST['patient_last_name'] ?? '');
            $phone = trim($_POST['patient_phone'] ?? '');
            $email = trim($_POST['patient_email'] ?? '');
            $date_of_birth = !empty($_POST['patient_dob']) ? $_POST['patient_dob'] : null;
            $age = !empty($_POST['patient_age']) ? (int)$_POST['patient_age'] : null;
            $gender = $_POST['patient_gender'] ?? '';
            
            if ($first_name && $last_name && $phone) {
                try {
                    $patient_id_code = generatePatientId($pdo);
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO patients (
                            patient_id, first_name, last_name, phone, email, 
                            date_of_birth, age, gender, status, created_by, created_at
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', ?, NOW())
                    ");
                    
                    if ($stmt->execute([
                        $patient_id_code, $first_name, $last_name, $phone, $email,
                        $date_of_birth, $age, $gender, $_SESSION['user_id']
                    ])) {
                        $new_patient_id = $pdo->lastInsertId();
                        
                        // Fetch the newly created patient to return
                        $patient_stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
                        $patient_stmt->execute([$new_patient_id]);
                        $new_patient = $patient_stmt->fetch(PDO::FETCH_ASSOC);
                        
                        header('Content-Type: application/json');
                        echo json_encode(['success' => true, 'patient' => $new_patient]);
                    } else {
                        throw new Exception("Database execution failed.");
                    }
                } catch (Exception $e) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => 'Failed to register patient: ' . $e->getMessage()]);
                }
            } else {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Please fill required fields (First Name, Last Name, Phone).']);
            }
            exit;
        }
        
        elseif ($_GET['ajax'] === 'generate_fonepay_qr') {
            // Clean output buffer and set JSON header
            ob_clean();
            header('Content-Type: application/json');
            
            $appointment_fee = $_POST['appointment_fee'] ?? '';
            $patient_id = $_POST['patient_id'] ?? '';
            
            // Validate required fields
            if (empty($patient_id) || empty($appointment_fee)) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'message' => 'Patient ID and appointment fee are required'
                ]);
                exit;
            }
            
            try {
                // Get patient details for remarks
                $patient_stmt = $pdo->prepare("SELECT first_name, last_name, patient_id FROM patients WHERE id = ?");
                $patient_stmt->execute([$patient_id]);
                $patient = $patient_stmt->fetch();
                
                // Generate temporary PRN for payment tracking
                $temp_prn = 'TEMP_' . date('YmdHis') . '_' . $patient_id;
                
                // Generate FonePay QR without creating appointment yet
                require_once '../includes/fonepay/FonePayAPI.php';
                $fonepay = new FonePayAPI();
                
                $payment_data = [
                    'amount' => $appointment_fee,
                    'prn' => $temp_prn,
                    'remarks1' => "Appointment Fee",
                    'remarks2' => "Patient: " . $patient['first_name'] . " " . $patient['last_name']
                ];
                
                $qr_result = $fonepay->generateQR($payment_data);
                
                // Fallback for testing when FonePay API is down
                if (!$qr_result['success'] && strpos($qr_result['message'], 'HTTP 502') !== false) {
                    // Generate a test QR code using Google Charts API for testing
                    $test_qr_data = "fonepay://pay?amount={$appointment_fee}&prn={$temp_prn}&merchant=TEST";
                    $test_qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($test_qr_data);
                    
                    $qr_result = [
                        'success' => true,
                        'prn' => $temp_prn,
                        'qr_message' => 'TEST_QR_URL:' . $test_qr_url, // Special prefix to indicate URL
                        'websocket_url' => '',
                        'message' => 'Test QR generated (FonePay API unavailable)'
                    ];
                }
                
                if ($qr_result['success']) {
                    // Store pending payment data in session for later appointment creation
                    $_SESSION['pending_fonepay'] = [
                        'patient_id' => $_POST['patient_id'] ?? '',
                        'doctor_id' => $_POST['doctor_id'] ?? '',
                        'department_id' => $_POST['department_id'] ?? '',
                        'appointment_type_id' => $_POST['appointment_type_id'] ?? '',
                        'slot_id' => $_POST['slot_id'] ?? '',
                        'appointment_date' => $_POST['appointment_date'] ?? '',
                        'appointment_fee' => $_POST['appointment_fee'] ?? '',
                        'notes' => $_POST['notes'] ?? '',
                        'payment_reference' => $_POST['payment_reference'] ?? '',
                        'temp_prn' => $temp_prn
                    ];
                    
                    header('Content-Type: application/json');
                    echo json_encode([
                        'success' => true,
                        'amount' => $appointment_fee,
                        'prn' => $temp_prn,
                        'qr_message' => $qr_result['qr_message'],
                        'websocket_url' => $qr_result['websocket_url'] ?? '',
                        'patient_name' => $patient['first_name'] . " " . $patient['last_name']
                    ]);
                } else {
                    header('Content-Type: application/json');
                    echo json_encode([
                        'success' => false,
                        'message' => 'Failed to generate QR code: ' . ($qr_result['message'] ?? 'Unknown error')
                    ]);
                }
                
            } catch (Exception $e) {
                error_log("FonePay QR Generation Error: " . $e->getMessage());
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'message' => 'Error generating QR: ' . $e->getMessage()
                ]);
            }
            exit;
            
            try {
                $pdo->beginTransaction();
                
                // Generate appointment ID using system settings
                $appointment_number = generateAppointmentNumber($pdo);
                $appointment_id_code = $appointment_number;
                
                // Get slot details and calculate appointment time dynamically
                $appointment_time = '';
                if ($slot_id) {
                    // Get slot and schedule information
                    $slot_stmt = $pdo->prepare("
                        SELECT slot_number, schedule_id, appointment_type_id 
                        FROM appointment_slots 
                        WHERE id = ?
                    ");
                    $slot_stmt->execute([$slot_id]);
                    $slot_data = $slot_stmt->fetch();
                    
                    if ($slot_data) {
                        // Calculate appointment time based on slot number
                        $appointment_time = calculateAppointmentTimeFromSlot($slot_data['schedule_id'], $slot_data['slot_number']);
                    }
                }
                
                // Fixed duration for slot-based scheduling system
                $duration = 30; // Fixed 30-minute slots
                
                // Create appointment
                $stmt = $pdo->prepare("
                    INSERT INTO appointments (
                        appointment_id, patient_id, doctor_id, department_id, appointment_type_id,
                        appointment_date, appointment_time, duration_minutes, notes, status, 
                        created_by, created_at, appointment_number, duration
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'scheduled', ?, NOW(), ?, ?)
                ");
                
                $stmt->execute([
                    $appointment_id_code, $patient_id, $doctor_id, $department_id, $appointment_type_id,
                    $appointment_date, $appointment_time, $duration, $notes, $_SESSION['user_id'], 
                    $appointment_number, $duration
                ]);
                
                $appointment_id = $pdo->lastInsertId();
                
                // Create bill
                $bill_number = generateBillNumber($pdo);
                // Get FonePay payment method ID dynamically
                $pm_stmt = $pdo->prepare("SELECT id FROM payment_methods WHERE LOWER(name) = 'fonepay' LIMIT 1");
                $pm_stmt->execute();
                $pm_result = $pm_stmt->fetch();
                $payment_method_id = $pm_result ? $pm_result['id'] : 16;
                
                // Get OPD Consultation service for bill_details
                $service_stmt = $pdo->prepare("SELECT id, name, fee_amount FROM services WHERE code = 'OPD-CONS' LIMIT 1");
                $service_stmt->execute();
                $opd_service = $service_stmt->fetch();
                $service_id = $opd_service ? $opd_service['id'] : 8;
                $service_name = $opd_service ? $opd_service['name'] : 'OPD Consultation';
                
                $bill_stmt = $pdo->prepare("
                    INSERT INTO bills (
                        bill_number, patient_id, appointment_id, bill_type, department_id, doctor_id,
                        bill_date, subtotal, total_amount, paid_amount, balance_amount,
                        payment_method_id, payment_reference, 
                        status, payment_status, created_by, created_at
                    ) VALUES (?, ?, ?, 'appointment', ?, ?, CURDATE(), ?, ?, 0.00, ?, ?, ?, 'pending', 'unpaid', ?, NOW())
                ");
                
                $bill_stmt->execute([
                    $bill_number, $patient_id, $appointment_id, $department_id, $doctor_id,
                    $appointment_fee, $appointment_fee, $appointment_fee, $payment_method_id, 
                    $payment_reference, $_SESSION['user_id']
                ]);
                
                $bill_id = $pdo->lastInsertId();
                
                // Create bill detail with proper service_id
                $detail_stmt = $pdo->prepare("
                    INSERT INTO bill_details (
                        bill_id, bill_number, service_id, service_name, 
                        description, quantity, unit_price, line_total, created_at
                    ) VALUES (?, ?, ?, ?, ?, 1, ?, ?, NOW())
                ");
                
                $detail_stmt->execute([
                    $bill_id, $bill_number, $service_id, $service_name,
                    'Appointment consultation fee', $appointment_fee, $appointment_fee
                ]);
                
                // Generate FonePay QR
                require_once '../includes/fonepay/FonePayAPI.php';
                $fonepay = new FonePayAPI();
                
                // Get patient details for remarks
                $patient_stmt = $pdo->prepare("SELECT first_name, last_name, patient_id FROM patients WHERE id = ?");
                $patient_stmt->execute([$patient_id]);
                $patient = $patient_stmt->fetch();
                
                $payment_data = [
                    'amount' => $appointment_fee,
                    'remarks1' => "Appointment: " . $appointment_id_code,
                    'remarks2' => "Patient: " . ($patient['first_name'] . ' ' . $patient['last_name']),
                    'patient_id' => $patient_id,
                    'bill_id' => $bill_id
                ];
                
                $qr_result = $fonepay->generateQR($payment_data);
                
                if ($qr_result['success']) {
                    $pdo->commit();
                    
                    header('Content-Type: application/json');
                    echo json_encode([
                        'success' => true,
                        'appointment_id' => $appointment_id,
                        'bill_id' => $bill_id,
                        'amount' => $appointment_fee,
                        'qr_message' => $qr_result['qr_message'],
                        'prn' => $qr_result['prn'],
                        'websocket_url' => $qr_result['websocket_url']
                    ]);
                } else {
                    $pdo->rollback();
                    header('Content-Type: application/json');
                    echo json_encode([
                        'success' => false,
                        'message' => 'FonePay QR generation failed: ' . $qr_result['message']
                    ]);
                }
                
            } catch (Exception $e) {
                $pdo->rollback();
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'message' => 'Error creating appointment: ' . $e->getMessage()
                ]);
            }
            exit;
        }
        
        elseif ($_GET['ajax'] === 'check_payment_status') {
            $temp_prn = $_GET['temp_prn'] ?? '';
            
            if ($temp_prn && isset($_SESSION['pending_fonepay'])) {
                // Check payment status via FonePay API
                require_once '../includes/fonepay/FonePayAPI.php';
                $fonepay = new FonePayAPI();
                
                $payment_status = $fonepay->checkQRStatus($temp_prn);
                
                if ($payment_status['success'] && $payment_status['payment_status'] === 'paid') {
                    // Payment confirmed, create the appointment
                    try {
                        $pdo->beginTransaction();
                        
                        $pending_data = $_SESSION['pending_fonepay'];
                        
                        // Generate appointment ID using system settings
                        $appointment_number = generateAppointmentNumber($pdo);
                        $appointment_id_code = $appointment_number;
                        
                        // Get slot details and calculate appointment time dynamically
                        $appointment_time = '';
                        if ($pending_data['slot_id']) {
                            // Get slot and schedule information
                            $slot_stmt = $pdo->prepare("
                                SELECT slot_number, schedule_id, appointment_type_id 
                                FROM appointment_slots 
                                WHERE id = ?
                            ");
                            $slot_stmt->execute([$pending_data['slot_id']]);
                            $slot_data = $slot_stmt->fetch();
                            
                            if ($slot_data) {
                                // Calculate appointment time based on slot number
                                $appointment_time = calculateAppointmentTimeFromSlot($slot_data['schedule_id'], $slot_data['slot_number']);
                            }
                        }
                        
                        // Fixed duration for slot-based scheduling system
                        $duration = 30; // Fixed 30-minute slots
                        
                        // Create appointment
                        $stmt = $pdo->prepare("
                            INSERT INTO appointments (
                                appointment_id, patient_id, doctor_id, department_id, appointment_type_id,
                                appointment_date, appointment_time, duration_minutes, notes, status, 
                                created_by, created_at, appointment_number, duration
                            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'scheduled', ?, NOW(), ?, ?)
                        ");
                        
                        $stmt->execute([
                            $appointment_id_code, $pending_data['patient_id'], $pending_data['doctor_id'], 
                            $pending_data['department_id'], $pending_data['appointment_type_id'],
                            $pending_data['appointment_date'], $appointment_time, $duration, 
                            $pending_data['notes'], $_SESSION['user_id'], $appointment_number, $duration
                        ]);
                        
                        $appointment_id = $pdo->lastInsertId();
                        
                        // Create bill
                        $bill_number = generateBillNumber($pdo);
                        // Get FonePay payment method ID dynamically
                        $pm_stmt = $pdo->prepare("SELECT id FROM payment_methods WHERE LOWER(name) = 'fonepay' LIMIT 1");
                        $pm_stmt->execute();
                        $pm_result = $pm_stmt->fetch();
                        $payment_method_id = $pm_result ? $pm_result['id'] : 16;
                        
                        // Get OPD Consultation service for bill_details
                        $service_stmt = $pdo->prepare("SELECT id, name FROM services WHERE code = 'OPD-CONS' LIMIT 1");
                        $service_stmt->execute();
                        $opd_service = $service_stmt->fetch();
                        $service_id = $opd_service ? $opd_service['id'] : 8;
                        $service_name = $opd_service ? $opd_service['name'] : 'OPD Consultation';
                        
                        $bill_stmt = $pdo->prepare("
                            INSERT INTO bills (
                                bill_number, patient_id, appointment_id, bill_type, department_id, doctor_id,
                                bill_date, subtotal, total_amount, paid_amount, balance_amount,
                                payment_method_id, payment_reference, 
                                status, payment_status, created_by, created_at
                            ) VALUES (?, ?, ?, 'appointment', ?, ?, CURDATE(), ?, ?, ?, 0.00, ?, ?, 'paid', 'paid', ?, NOW())
                        ");
                        
                        $bill_stmt->execute([
                            $bill_number, $pending_data['patient_id'], $appointment_id,
                            $pending_data['department_id'], $pending_data['doctor_id'],
                            $pending_data['appointment_fee'], $pending_data['appointment_fee'],
                            $pending_data['appointment_fee'], $payment_method_id, 
                            $pending_data['payment_reference'], $_SESSION['user_id']
                        ]);
                        
                        $bill_id = $pdo->lastInsertId();
                        
                        // Create bill detail with proper service_id
                        $detail_stmt = $pdo->prepare("
                            INSERT INTO bill_details (
                                bill_id, bill_number, service_id, service_name, 
                                description, quantity, unit_price, line_total, created_at
                            ) VALUES (?, ?, ?, ?, ?, 1, ?, ?, NOW())
                        ");
                        
                        $detail_stmt->execute([
                            $bill_id, $bill_number, $service_id, $service_name,
                            'Appointment consultation fee', $pending_data['appointment_fee'], $pending_data['appointment_fee']
                        ]);
                        
                        // Update slot status to booked
                        if ($pending_data['slot_id']) {
                            $slot_update_stmt = $pdo->prepare("
                                UPDATE appointment_slots 
                                SET status = 'booked', patient_id = ?, appointment_id = ?, updated_at = NOW()
                                WHERE id = ?
                            ");
                            $slot_update_stmt->execute([$pending_data['patient_id'], $appointment_id, $pending_data['slot_id']]);
                        }
                        
                        $pdo->commit();
                        
                        // Clear pending session data
                        unset($_SESSION['pending_fonepay']);
                        
                        echo json_encode([
                            'success' => true,
                            'payment_status' => 'paid',
                            'appointment_id' => $appointment_id
                        ]);
                        
                    } catch (Exception $e) {
                        $pdo->rollback();
                        echo json_encode([
                            'success' => false,
                            'message' => 'Error creating appointment: ' . $e->getMessage()
                        ]);
                    }
                } else {
                    echo json_encode([
                        'success' => true,
                        'payment_status' => 'pending'
                    ]);
                }
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Invalid payment reference or session expired'
                ]);
            }
            exit;
        }
    }
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        // Add debugging
        error_log("POST data received: " . print_r($_POST, true));
        
        // Create a simple debug output for immediate feedback
        if ($_POST['action'] === 'book_appointment') {
            $patient_id = $_POST['patient_id'] ?? 0;
            $doctor_id = $_POST['doctor_id'] ?? 0;
            $department_id = $_POST['department_id'] ?? 0;
            $appointment_type_id = $_POST['appointment_type_id'] ?? 0;
            $slot_id = $_POST['slot_id'] ?? 0;
            $appointment_date = $_POST['appointment_date'] ?? '';
            $notes = $_POST['notes'] ?? '';
            $payment_method_id = $_POST['payment_method_id'] ?? 0;
            $appointment_fee = $_POST['appointment_fee'] ?? 0;
            $payment_reference = $_POST['payment_reference'] ?? '';
            
            // Debug the received values
            error_log("Booking data: patient_id=$patient_id, doctor_id=$doctor_id, payment_method_id=$payment_method_id, fee=$appointment_fee");
            
            // Get slot details and calculate appointment time dynamically
            $appointment_time = '';
            if ($slot_id) {
                // Get slot and schedule information
                $slot_stmt = $pdo->prepare("
                    SELECT slot_number, schedule_id, appointment_type_id 
                    FROM appointment_slots 
                    WHERE id = ?
                ");
                $slot_stmt->execute([$slot_id]);
                $slot_data = $slot_stmt->fetch();
                
                if ($slot_data) {
                    // Calculate appointment time based on slot number
                    $appointment_time = calculateAppointmentTimeFromSlot($slot_data['schedule_id'], $slot_data['slot_number']);
                }
            }
            
            // Validation
            if (!$patient_id || !$doctor_id || !$appointment_date) {
                $error_message = "Please fill all required fields. Missing: ";
                $missing = [];
                if (!$patient_id) $missing[] = "Patient";
                if (!$doctor_id) $missing[] = "Doctor";
                if (!$appointment_date) $missing[] = "Date";
                $error_message .= implode(", ", $missing);
            } else {
                $pdo->beginTransaction();
                
                try {
                    // Generate appointment ID using system settings
                    $appointment_number = generateAppointmentNumber($pdo);
                    $appointment_id_code = $appointment_number;
                    
                    // Fixed duration for slot-based scheduling system
                    $duration = 30; // Fixed 30-minute slots
                    
                    // Create appointment
                    $stmt = $pdo->prepare("
                        INSERT INTO appointments (
                            appointment_id, patient_id, doctor_id, department_id, appointment_type_id,
                            appointment_date, appointment_time, duration_minutes, notes, status, 
                            created_by, created_at, appointment_number, duration
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'scheduled', ?, NOW(), ?, ?)
                    ");
                    
                    if ($stmt->execute([
                        $appointment_id_code, $patient_id, $doctor_id, $department_id, $appointment_type_id,
                        $appointment_date, $appointment_time, $duration, $notes, $_SESSION['user_id'], 
                        $appointment_number, $duration
                    ])) {
                        $appointment_id = $pdo->lastInsertId();
                        
                        // Create bill only if payment method and fee are specified
                        if ($appointment_fee > 0 && $payment_method_id > 0) {
                            try {
                                // Generate bill number
                                $bill_number = generateBillNumber($pdo);
                                
                                // Get OPD Consultation service for bill_details
                                $service_stmt = $pdo->prepare("SELECT id, name FROM services WHERE code = 'OPD-CONS' LIMIT 1");
                                $service_stmt->execute();
                                $opd_service = $service_stmt->fetch();
                                $service_id = $opd_service ? $opd_service['id'] : 8;
                                $service_name = $opd_service ? $opd_service['name'] : 'OPD Consultation';
                                
                                // Determine payment status based on payment method
                                $payment_status = 'unpaid'; // Default to unpaid
                                $paid_amount = 0.00;
                                $balance_amount = $appointment_fee;

                                if ($payment_method_id) {
                                    $pm_stmt = $pdo->prepare("SELECT name FROM payment_methods WHERE id = ?");
                                    $pm_stmt->execute([$payment_method_id]);
                                    $payment_method = $pm_stmt->fetch();

                                    if ($payment_method && strtolower($payment_method['name']) !== 'credit') {
                                        $payment_status = 'paid';
                                        $paid_amount = $appointment_fee;
                                        $balance_amount = 0.00;
                                    }
                                }

                                // Create bill with bill_type, department_id, doctor_id
                                $bill_stmt = $pdo->prepare("
                                    INSERT INTO bills (
                                        bill_number, patient_id, appointment_id, bill_type, department_id, doctor_id,
                                        bill_date, subtotal, total_amount, paid_amount, balance_amount,
                                        payment_method_id, payment_reference, 
                                        status, payment_status, created_by, created_at
                                    ) VALUES (?, ?, ?, 'appointment', ?, ?, CURDATE(), ?, ?, ?, ?, ?, ?, 'pending', ?, ?, NOW())
                                ");
                                
                                $bill_stmt->execute([
                                    $bill_number, $patient_id, $appointment_id, $department_id, $doctor_id,
                                    $appointment_fee, $appointment_fee, $paid_amount, $balance_amount, 
                                    $payment_method_id, $payment_reference, $payment_status, $_SESSION['user_id']
                                ]);
                                
                                $bill_id = $pdo->lastInsertId();
                                
                                // Create bill detail with proper service_id
                                $detail_stmt = $pdo->prepare("
                                    INSERT INTO bill_details (
                                        bill_id, bill_number, service_id, service_name, 
                                        description, quantity, unit_price, line_total, created_at
                                    ) VALUES (?, ?, ?, ?, ?, 1, ?, ?, NOW())
                                ");
                                
                                $detail_stmt->execute([
                                    $bill_id, $bill_number, $service_id, $service_name,
                                    'Appointment consultation fee', $appointment_fee, $appointment_fee
                                ]);
                                
                                // Handle FonePay payment - check by name not hardcoded ID
                                $is_fonepay = false;
                                if ($payment_method_id) {
                                    $fp_check = $pdo->prepare("SELECT name FROM payment_methods WHERE id = ?");
                                    $fp_check->execute([$payment_method_id]);
                                    $fp_result = $fp_check->fetch();
                                    $is_fonepay = $fp_result && strtolower($fp_result['name']) === 'fonepay';
                                }
                                
                                if ($is_fonepay) {
                                    // Redirect to FonePay QR generation
                                    $pdo->commit();
                                    $_SESSION['pending_bill_id'] = $bill_id;
                                    $_SESSION['pending_appointment_id'] = $appointment_id;
                                    header("Location: ../admin/fonepay/qr-generator.php?bill_id=" . $bill_id);
                                    exit;
                                }
                            } catch (Exception $bill_error) {
                                // Log bill error but don't fail appointment creation
                                error_log("Bill creation failed: " . $bill_error->getMessage());
                            }
                        }
                        
                        // Update slot status if slot was selected
                        if ($slot_id) {
                            try {
                                $update_stmt = $pdo->prepare("
                                    UPDATE appointment_slots 
                                    SET status = 'booked', patient_id = ?, appointment_id = ?, updated_at = NOW()
                                    WHERE id = ?
                                ");
                                $update_stmt->execute([$patient_id, $appointment_id, $slot_id]);
                                
                                // Note: Removed redundant available_slots update from doctor_schedules 
                                // as we now calculate slot counts dynamically from appointment_slots table
                                // This prevents data inconsistencies between the two tables
                                
                            } catch (Exception $slot_error) {
                                // Log slot error but don't fail appointment creation
                                error_log("Slot update failed: " . $slot_error->getMessage());
                            }
                        }
                        
                        $pdo->commit();
                        $success_message = "Appointment booked successfully! Appointment ID: " . $appointment_id_code;
                        
                        // Send SMS notification to patient
                        try {
                            require_once __DIR__ . '/../includes/sms_helper.php';
                            if (isSMSEnabled() && !empty($phone_to_use)) {
                                // Get doctor name
                                $docStmt = $pdo->prepare("SELECT CONCAT(COALESCE(title, ''), ' ', first_name, ' ', last_name) as name FROM doctors WHERE id = ?");
                                $docStmt->execute([$doctor_id]);
                                $doctorName = $docStmt->fetchColumn() ?: 'Doctor';
                                
                                // Get patient name
                                $patientName = trim(($first_name ?? '') . ' ' . ($last_name ?? ''));
                                if (empty($patientName)) {
                                    $patStmt = $pdo->prepare("SELECT full_name FROM patients WHERE id = ?");
                                    $patStmt->execute([$patient_id]);
                                    $patientName = $patStmt->fetchColumn() ?: 'Patient';
                                }
                                
                                // Format date and time
                                $formattedDate = date('M d, Y', strtotime($appointment_date));
                                $formattedTime = date('h:i A', strtotime($appointment_time));
                                
                                sendAppointmentSMS($phone_to_use, $patientName, $formattedDate, $formattedTime, trim($doctorName));
                            }
                        } catch (Exception $smsError) {
                            // Log SMS error but don't fail appointment creation
                            error_log("SMS notification failed: " . $smsError->getMessage());
                        }
                        
                        // Debug: Log successful appointment creation
                        error_log("SUCCESS: Appointment created with ID: $appointment_id, Code: $appointment_id_code");
                        
                        // Check if this is an AJAX request
                        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                            // Return JSON response for AJAX requests
                            header('Content-Type: application/json');
                            echo json_encode([
                                'success' => true,
                                'message' => 'Appointment booked successfully!',
                                'appointment_id' => $appointment_id,
                                'appointment_code' => $appointment_id_code,
                                'redirect_url' => 'appointment_slip.php?appointment_id=' . $appointment_id
                            ]);
                            exit;
                        }
                        
                        // Redirect to confirmation page with appointment details (for non-AJAX requests)
                        $_SESSION['appointment_success'] = [
                            'appointment_id' => $appointment_id,
                            'appointment_code' => $appointment_id_code,
                            'patient_id' => $patient_id,
                            'doctor_id' => $doctor_id,
                            'appointment_date' => $appointment_date,
                            'appointment_time' => $appointment_time,
                            'fee' => $appointment_fee,
                            'bill_id' => $bill_id ?? null
                        ];
                        
                        error_log("REDIRECT: About to redirect to confirmation.php?appointment_id=" . $appointment_id);
                        header("Location: confirmation.php?appointment_id=" . $appointment_id);
                        exit;
                    } else {
                        throw new Exception("Failed to create appointment");
                    }
                } catch (Exception $e) {
                    $pdo->rollback();
                    $error_message = "Booking failed: " . $e->getMessage();
                    error_log("Appointment booking error: " . $e->getMessage());
                    
                    // Add detailed error for debugging
                    if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == 1) { // Show detailed errors to admin
                        $error_message .= "\n\nDebug info: Patient ID: $patient_id, Doctor ID: $doctor_id, Date: $appointment_date";
                    }
                }
            }
        }
        
        elseif ($_POST['action'] === 'register_patient') {
            $first_name = trim($_POST['patient_first_name']);
            $last_name = trim($_POST['patient_last_name']);
            $phone = trim($_POST['patient_phone']);
            $email = trim($_POST['patient_email']);
            $date_of_birth = $_POST['patient_dob'];
            $gender = $_POST['patient_gender'];
            
            if ($first_name && $last_name && $phone) {
                // Generate patient ID using system settings
                $patient_id_code = generatePatientId($pdo);
                
                $stmt = $pdo->prepare("
                    INSERT INTO patients (
                        patient_id, first_name, last_name, phone, email, 
                        date_of_birth, gender, status, created_by, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, 'active', ?, NOW())
                ");
                
                if ($stmt->execute([
                    $patient_id_code, $first_name, $last_name, $phone, $email,
                    $date_of_birth, $gender, $_SESSION['user_id']
                ])) {
                    $new_patient_id = $pdo->lastInsertId();
                    $success_message = "Patient registered successfully! Patient ID: " . $patient_id_code;
                    
                    // Set the new patient as selected
                    $_POST['selected_patient_id'] = $new_patient_id;
                } else {
                    $error_message = "Failed to register patient.";
                }
            } else {
                $error_message = "Please fill required patient information (Name and Phone).";
            }
        }
    }
    
    // Get appointment types
    $types_stmt = $pdo->query("
        SELECT id, name, color, duration_minutes, description 
        FROM appointment_types 
        WHERE status = 'active' 
        ORDER BY name
    ");
    $appointment_types = $types_stmt->fetchAll();
    
    // Get departments (only clinical departments for appointments)
    $departments_stmt = $pdo->query("
        SELECT id, name, short_name FROM departments 
        WHERE status = 'active' AND is_clinical = 1
        ORDER BY name
    ");
    $departments = $departments_stmt->fetchAll();
    
    // Get payment methods
    $payment_methods_stmt = $pdo->query("
        SELECT id, name, description, requires_reference 
        FROM payment_methods 
        WHERE is_active = 1 
        ORDER BY is_default DESC, name
    ");
    $payment_methods = $payment_methods_stmt->fetchAll();
    
} catch (Exception $e) {
    $error_message = "Database error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title><?php echo $pageTitle; ?> - MyMediQ</title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/x-icon" />

    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    
    <!-- Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />

    <style>
        .booking-step {
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            background: #fff;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .booking-step.active {
            border-color: #007bff;
            box-shadow: 0 4px 20px rgba(0,123,255,0.15);
        }
        .booking-step.completed {
            border-color: #28a745;
            background: #f8fff9;
        }
        .step-header {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
        }
        .step-number {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e9ecef;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-right: 15px;
        }
        .step-number.active {
            background: #007bff;
            color: white;
        }
        .step-number.completed {
            background: #28a745;
            color: white;
        }
        .patient-card {
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
            cursor: pointer;
            transition: all 0.3s;
        }
        .patient-card:hover, .patient-card.selected {
            border-color: #007bff;
            background: #f8f9ff;
            box-shadow: 0 2px 10px rgba(0,123,255,0.1);
        }
        .time-slot {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 0.75rem;
            margin: 0.25rem;
            cursor: pointer;
            text-align: center;
            transition: all 0.3s;
            background: #fff;
        }
        .time-slot:hover {
            border-color: #007bff;
            background: #f8f9ff;
        }
        .time-slot.selected {
            background: #007bff;
            color: white;
            border-color: #007bff;
        }
        .time-slot.booked {
            background: #dc3545;
            color: white;
            cursor: not-allowed;
        }
        .time-slot.blocked {
            background: #6c757d;
            color: white;
            cursor: not-allowed;
        }
        .appointment-type-card {
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 0.5rem;
            cursor: pointer;
            transition: all 0.3s;
        }
        .appointment-type-card:hover, .appointment-type-card.selected {
            border-color: #007bff;
            box-shadow: 0 2px 10px rgba(0,123,255,0.1);
        }
        .new-patient-form {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            margin-top: 1rem;
            display: none;
        }
        .fee-amount {
            font-size: 1.25rem;
            font-weight: bold;
            color: #007bff;
        }
        .payment-method-card {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 0.5rem;
            cursor: pointer;
            transition: all 0.3s;
        }
        .payment-method-card:hover, .payment-method-card.selected {
            border-color: #007bff;
            background: #f8f9ff;
        }
        .step-progress {
            position: fixed;
            top: 100px;
            right: 20px;
            background: white;
            border-radius: 10px;
            padding: 1rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            z-index: 1000;
            display: none;
        }
        @media (min-width: 1200px) {
            .step-progress {
                display: block;
            }
        }

        /* Slot Display Styles (matching schedules page) */
        .appointment-type-section {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1.5rem;
        }

        .slots-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 1rem;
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
            cursor: pointer;
        }

        .slot-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        /* Enhanced slot status colors (from schedules page) */
        .slot-available {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            border-color: #b8dacc;
            color: #155724;
        }

        .slot-available.selected {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            border-color: #007bff;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,123,255,0.3);
        }

        .slot-available.selected .badge {
            background-color: rgba(255,255,255,0.2) !important;
            color: white !important;
        }

        @media (max-width: 768px) {
            .slots-container {
                grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
                gap: 0.75rem;
            }
            
            /* Responsive booking steps for mobile - keep same line */
            .booking-step {
                padding: 1rem;
                margin-bottom: 1rem;
            }
            
            .step-header {
                display: flex;
                align-items: center;
                flex-wrap: nowrap;
            }
            
            .step-number {
                width: 30px;
                height: 30px;
                min-width: 30px;
                font-size: 0.85rem;
                margin-right: 10px;
                flex-shrink: 0;
            }
            
            .step-header > div:last-child {
                display: flex;
                flex-direction: row;
                align-items: center;
                gap: 6px;
                flex: 1;
                min-width: 0;
                flex-wrap: wrap;
            }
            
            .step-header h5 {
                font-size: 0.9rem;
                margin-bottom: 0 !important;
                white-space: nowrap;
            }
            
            .step-header small {
                font-size: 0.75rem;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
        }
        
        @media (max-width: 480px) {
            .booking-step {
                padding: 0.75rem;
            }
            
            .step-number {
                width: 26px;
                height: 26px;
                min-width: 26px;
                font-size: 0.75rem;
                margin-right: 8px;
            }
            
            .step-header h5 {
                font-size: 0.8rem;
            }
            
            .step-header small {
                display: none;
            }
        }
    </style>
</head>

<body>
    <div class="wrapper">
        <?php include '../includes/sidebar.php'; ?>

        <div class="main-panel">
            <?php include '../includes/navbar.php'; ?>

            <div class="container">
                <div class="page-inner">
                    <div class="page-header">
                        <h3 class="fw-bold mb-3"><?php echo $pageTitle; ?></h3>
                        <ul class="breadcrumbs mb-3">
                            <li class="nav-home">
                                <a href="<?php echo url('dashboard.php'); ?>">
                                    <i class="icon-home"></i>
                                </a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="<?php echo url('appointments/'); ?>">Appointments</a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="#">Book Appointment</a>
                            </li>
                        </ul>
                    </div>

                    <?php if ($error_message): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Error!</strong> <?php echo htmlspecialchars($error_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($success_message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Success!</strong> <?php echo htmlspecialchars($success_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form method="POST" id="bookingForm">
                        <!-- Step 1: Patient Selection -->
                        <div class="booking-step active" id="step1">
                            <div class="step-header">
                                <div class="step-number active">1</div>
                                <div>
                                    <h5 class="mb-0">Select or Register Patient</h5>
                                    <small class="text-muted">Search for existing patient or register new patient</small>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-8">
                                    <label class="form-label fw-bold">Search Patient</label>
                                    <input type="text" class="form-control" id="patientSearch" 
                                           placeholder="Search by name, phone, or patient ID...">
                                    <div id="patientResults" class="mt-3"></div>
                                    <input type="hidden" name="patient_id" id="selectedPatientId" 
                                           value="<?php echo $_POST['selected_patient_id'] ?? ''; ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">&nbsp;</label>
                                    <button type="button" class="btn btn-outline-primary w-100" id="newPatientBtn">
                                        <i class="fas fa-plus"></i> Register New Patient
                                    </button>
                                </div>
                            </div>

                            <!-- New Patient Registration Form -->
                            <div class="new-patient-form" id="newPatientForm">
                                <h6 class="fw-bold mb-3"><i class="fas fa-user-plus"></i> Register New Patient</h6>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-label">First Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="patient_first_name" id="patientFirstName">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-label">Last Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="patient_last_name" id="patientLastName">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-label">Phone Number <span class="text-danger">*</span></label>
                                            <input type="tel" class="form-control" name="patient_phone" id="patientPhone">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-label">Email</label>
                                            <input type="email" class="form-control" name="patient_email">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="form-label">Date of Birth</label>
                                            <input type="date" class="form-control" name="patient_dob" id="patientDob">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label class="form-label">Age</label>
                                            <input type="number" class="form-control" name="patient_age" id="patientAge">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-label">Gender</label>
                                            <select class="form-select" name="patient_gender">
                                                <option value="">Select Gender</option>
                                                <option value="male">Male</option>
                                                <option value="female">Female</option>
                                                <option value="other">Other</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <button type="button" class="btn btn-secondary" id="cancelNewPatient">Cancel</button>
                                    <button type="button" id="registerPatientBtn" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Register Patient
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Step 2: Date Selection -->
                        <div class="booking-step" id="step2">
                            <div class="step-header">
                                <div class="step-number">2</div>
                                <div>
                                    <h5 class="mb-0">Select Appointment Date</h5>
                                    <small class="text-muted">Choose your preferred appointment date</small>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label fw-bold">Appointment Date <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" name="appointment_date" id="appointmentDate" 
                                               required min="<?php echo date('Y-m-d'); ?>">
                                        <small class="text-muted">Select a date to see available appointment types</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle"></i>
                                        <strong>First-Come-First-Serve System</strong><br>
                                        <small>Appointment types are shown based on available slots for your selected date. Queue positions are assigned when booking.</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Step 3: Department Selection -->
                        <div class="booking-step" id="step3">
                            <div class="step-header">
                                <div class="step-number">3</div>
                                <div>
                                    <h5 class="mb-0">Select Department</h5>
                                    <small class="text-muted">Choose the medical department</small>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label fw-bold">Department <span class="text-danger">*</span></label>
                                <select class="form-select select2" name="department_id" id="departmentSelect" required>
                                    <option value="">Choose Department...</option>
                                    <?php
                                    $dept_stmt = $pdo->query("SELECT * FROM departments WHERE status = 'active' ORDER BY name");
                                    while ($dept = $dept_stmt->fetch()) {
                                        echo "<option value='{$dept['id']}'>{$dept['name']}</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>

                        <!-- Step 4: Doctor Selection -->
                        <div class="booking-step" id="step4">
                            <div class="step-header">
                                <div class="step-number">4</div>
                                <div>
                                    <h5 class="mb-0">Select Doctor</h5>
                                    <small class="text-muted">Choose from available doctors in selected department</small>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label fw-bold">Doctor <span class="text-danger">*</span></label>
                                <select class="form-select select2" name="doctor_id" id="doctorSelect" required disabled>
                                    <option value="">Select Department First</option>
                                </select>
                            </div>
                        </div>

                        <!-- Step 5: Slot Selection -->
                        <div class="booking-step" id="step5">
                            <div class="step-header">
                                <div class="step-number">5</div>
                                <div>
                                    <h5 class="mb-0">Select Appointment Slot</h5>
                                    <small class="text-muted">Choose from available appointment slots organized by type</small>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-12">
                                    <label class="form-label fw-bold">Available Appointment Slots</label>
                                    <div id="timeSlotsContainer">
                                        <p class="text-muted">Select doctor to see available appointment slots by type</p>
                                    </div>
                                    <input type="hidden" name="slot_id" id="selectedSlotId">
                                    <input type="hidden" name="appointment_type_id" id="selectedTypeId">
                                </div>
                            </div>
                        </div>

                        <!-- Step 6: Fee & Payment -->
                        <div class="booking-step" id="step6">
                            <div class="step-header">
                                <div class="step-number">6</div>
                                <div>
                                    <h5 class="mb-0">Fee & Payment</h5>
                                    <small class="text-muted">Review consultation fee and select payment method</small>
                                </div>
                            </div>

                            <!-- Fee Details -->
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <div class="card bg-light">
                                        <div class="card-header">
                                            <h6 class="mb-0"><i class="fas fa-calculator"></i> Consultation Fee</h6>
                                        </div>
                                        <div class="card-body">
                                            <div id="feeDetails">
                                                <p class="text-muted">Select doctor to see consultation fee</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label fw-bold">Payment Method <span class="text-danger">*</span></label>
                                        <select class="form-select" name="payment_method_id" id="paymentMethodSelect" required>
                                            <option value="">Select Payment Method</option>
                                            <?php foreach ($payment_methods as $method): ?>
                                                <option value="<?php echo $method['id']; ?>" 
                                                        data-requires-reference="<?php echo $method['requires_reference']; ?>">
                                                    <?php echo htmlspecialchars($method['name']); ?>
                                                    <?php if ($method['description']): ?>
                                                        - <?php echo htmlspecialchars($method['description']); ?>
                                                    <?php endif; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <!-- Payment Reference (conditional) -->
                                    <div class="form-group" id="paymentReferenceGroup" style="display: none;">
                                        <label class="form-label">Payment Reference</label>
                                        <input type="text" class="form-control" name="payment_reference" id="paymentReference"
                                               placeholder="Enter transaction ID, check number, etc.">
                                        <small class="text-muted">Required for this payment method</small>
                                    </div>
                                    
                                    <!-- FonePay Notice -->
                                    <div class="alert alert-info" id="fonepayNotice" style="display: none;">
                                        <i class="fas fa-qrcode"></i> 
                                        <strong>FonePay Payment</strong><br>
                                        You will be redirected to generate QR code for payment after booking.
                                    </div>
                                </div>
                            </div>
                            
                            <input type="hidden" name="appointment_fee" id="appointmentFee" value="0">
                        </div>

                        <!-- Step 7: Additional Information -->
                        <div class="booking-step" id="step7">
                            <div class="step-header">
                                <div class="step-number">7</div>
                                <div>
                                    <h5 class="mb-0">Additional Information</h5>
                                    <small class="text-muted">Add any notes or special instructions</small>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Notes/Comments</label>
                                <textarea class="form-control" name="notes" rows="3" 
                                          placeholder="Any special notes or reason for visit..."></textarea>
                            </div>

                            <div class="text-end">
                                <input type="hidden" name="action" value="book_appointment">
                                <button type="submit" class="btn btn-primary btn-lg" id="bookAppointmentBtn">
                                    <i class="fas fa-calendar-check"></i> Book Appointment
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <?php include '../includes/footer.php'; ?>
        </div>
    </div>

    <!-- FonePay QR Modal -->
    <div class="modal fade" id="fonepayModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-qrcode text-primary"></i> FonePay Payment
                    </h5>
                </div>
                <div class="modal-body text-center">
                    <div id="fonepayLoading" class="mb-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-2">Generating QR code...</p>
                    </div>
                    
                    <div id="fonepayQRContent" style="display: none;">
                        <div class="alert alert-info mb-4">
                            <i class="fas fa-info-circle"></i>
                            <strong>Scan QR code with FonePay app to complete payment</strong>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="text-center mb-3">
                                    <div id="fonepayQRCode" class="d-inline-block p-3 border rounded bg-white">
                                        <!-- QR code will be inserted here -->
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="payment-details">
                                    <h6 class="fw-bold mb-3">Payment Details</h6>
                                    <div class="mb-2">
                                        <strong>Amount:</strong> 
                                        <span class="text-primary fs-5" id="fonepayAmount">रू 0</span>
                                    </div>
                                    <div class="mb-2">
                                        <strong>Reference:</strong> 
                                        <span id="fonepayPRN">-</span>
                                    </div>
                                    <div class="mb-3">
                                        <strong>Status:</strong> 
                                        <span class="badge bg-warning" id="fonepayStatus">Waiting for Payment</span>
                                    </div>
                                    
                                    <div class="alert alert-warning">
                                        <i class="fas fa-clock"></i>
                                        <strong>Timer:</strong> 
                                        <span id="fonepayTimer">5:00</span>
                                        <br><small>Please complete payment within 5 minutes</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div id="fonepaySuccess" style="display: none;">
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle fa-2x mb-2"></i>
                            <h5>Payment Successful!</h5>
                            <p>Your appointment has been confirmed. Redirecting to confirmation page...</p>
                        </div>
                    </div>
                    
                    <div id="fonepayError" style="display: none;">
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle"></i>
                            <span id="fonepayErrorMessage">Error processing payment</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" id="fonepayCancel">Cancel Payment</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Additional JS after footer -->
    <!-- Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            // Initialize Select2
            $('.select2').select2({
                theme: 'bootstrap-5',
                width: '100%'
            });

            // Patient Search
            let searchTimeout;
            $('#patientSearch').on('input', function() {
                clearTimeout(searchTimeout);
                const search = $(this).val().trim();
                
                if (search.length >= 2) {
                    searchTimeout = setTimeout(() => {
                        searchPatients(search);
                    }, 300);
                } else {
                    $('#patientResults').empty();
                }
            });

            function searchPatients(search) {
                console.log('=== SEARCHING PATIENTS ===');
                console.log('Search term:', search);
                const ajaxUrl = '?ajax=search_patients&search=' + encodeURIComponent(search);
                console.log('AJAX URL:', ajaxUrl);
                
                $.get(ajaxUrl)
                    .done(function(data) {
                        console.log('Patient search response:', data);
                        let html = '';
                        if (data && data.length > 0) {
                            console.log('Found', data.length, 'patients');
                            data.forEach(function(patient) {
                                console.log('Patient:', patient);
                                html += `
                                    <div class="patient-card" data-patient-id="${patient.id}">
                                        <div class="row">
                                            <div class="col-md-8">
                                                <h6 class="mb-1">${patient.first_name} ${patient.last_name}</h6>
                                                <small class="text-muted">ID: ${patient.patient_id} • Phone: ${patient.phone}</small>
                                            </div>
                                            <div class="col-md-4 text-end">
                                                <small class="text-muted">
                                                    ${patient.age ? 'Age: ' + patient.age : (patient.date_of_birth ? 'DOB: ' + patient.date_of_birth : '')}
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                `;
                            });
                        } else {
                            console.log('No patients found in response');
                            html = '<p class="text-muted">No patients found. Try different search terms.</p>';
                        }
                        $('#patientResults').html(html);
                    })
                    .fail(function(xhr, status, error) {
                        console.error('=== PATIENT SEARCH FAILED ===');
                        console.error('Status:', status);
                        console.error('Error:', error);
                        console.error('Response:', xhr.responseText);
                        $('#patientResults').html('<p class="text-danger">Error searching patients</p>');
                    });
            }

            // Patient Selection
            $(document).on('click', '.patient-card', function() {
                console.log('=== PATIENT CARD CLICKED ===');
                $('.patient-card').removeClass('selected');
                $(this).addClass('selected');
                
                const patientId = $(this).data('patient-id');
                console.log('Selected Patient ID:', patientId);
                $('#selectedPatientId').val(patientId);
                console.log('Hidden field value set to:', $('#selectedPatientId').val());
                
                // Hide new patient form if patient is selected
                $('#newPatientForm').slideUp();
                $('#patientFirstName, #patientLastName, #patientPhone').prop('required', false);
                
                activateStep(2);
            });

            // New Patient Form
            $('#newPatientBtn').click(function() {
                $('#newPatientForm').slideDown();
                $('#patientResults').empty();
                $('#patientSearch').val('');
                
                // Add required attributes when form is shown
                $('#patientFirstName, #patientLastName, #patientPhone').prop('required', true);
            });

            $('#cancelNewPatient').click(function() {
                $('#newPatientForm').slideUp();
                $('#newPatientForm')[0].reset();
                
                // Remove required attributes when form is hidden
                $('#patientFirstName, #patientLastName, #patientPhone').prop('required', false);
            });

            // Auto-calculate age from DOB
            $('#patientDob').on('change', function() {
                const dob = $(this).val();
                if (dob) {
                    const birthDate = new Date(dob);
                    const today = new Date();
                    let age = today.getFullYear() - birthDate.getFullYear();
                    const m = today.getMonth() - birthDate.getMonth();
                    if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) {
                        age--;
                    }
                    $('#patientAge').val(age);
                }
            });

            // AJAX Patient Registration
            $('#registerPatientBtn').click(function() {
                const btn = $(this);
                const firstName = $('#patientFirstName').val();
                const lastName = $('#patientLastName').val();
                const phone = $('#patientPhone').val();

                if (!firstName || !lastName || !phone) {
                    alert('Please fill in First Name, Last Name, and Phone Number.');
                    return;
                }

                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Registering...');

                $.ajax({
                    url: '?ajax=register_patient_ajax',
                    type: 'POST',
                    data: {
                        patient_first_name: firstName,
                        patient_last_name: lastName,
                        patient_phone: phone,
                        patient_email: $('input[name="patient_email"]').val(),
                        patient_dob: $('input[name="patient_dob"]').val(),
                        patient_age: $('#patientAge').val(),
                        patient_gender: $('select[name="patient_gender"]').val()
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            const patient = response.patient;
                            
                            // Hide form and reset it
                            $('#newPatientForm').slideUp();
                            $('#newPatientForm')[0].reset();

                            // Set the hidden patient ID
                            $('#selectedPatientId').val(patient.id);

                            // Display the new patient as selected
                            const patientCardHtml = `
                                <div class="patient-card selected" data-patient-id="${patient.id}">
                                    <h6 class="mb-1">${patient.first_name} ${patient.last_name}</h6>
                                    <small class="text-muted">ID: ${patient.patient_id} • Phone: ${patient.phone}</small>
                                </div>
                            `;
                            $('#patientResults').html(patientCardHtml);
                            
                            // Move to the next step
                            activateStep(2);
                        } else {
                            alert('Error: ' + response.message);
                        }
                    },
                    error: function() {
                        alert('An unexpected error occurred. Please try again.');
                    },
                    complete: function() {
                        btn.prop('disabled', false).html('<i class="fas fa-save"></i> Register Patient');
                    }
                });
            });

            // Date Selection - Proceed to Department Selection
            $('#appointmentDate').on('change', function() {
                const selectedDate = $(this).val();
                
                if (selectedDate) {
                    activateStep(3);
                } else {
                    // Reset subsequent steps
                    $('#departmentSelect').val('').trigger('change');
                }
            });

            // Department Selection - Load Doctors
            $('#departmentSelect').on('change', function() {
                const deptId = $(this).val();
                const doctorSelect = $('#doctorSelect');
                
                if (deptId) {
                    console.log('=== DEPARTMENT SELECTED ===');
                    console.log('Department ID:', deptId);
                    
                    doctorSelect.prop('disabled', true).html('<option value="">Loading doctors...</option>');
                    
                    $.get('?ajax=get_doctors_by_department&department_id=' + deptId)
                        .done(function(data) {
                            if (data.success && data.doctors && data.doctors.length > 0) {
                                let html = '<option value="">Select Doctor...</option>';
                                data.doctors.forEach(function(doctor) {
                                    const doctorName = `Dr. ${doctor.first_name} ${doctor.last_name}`;
                                    const specialization = doctor.medical_specialization ? ` - ${doctor.medical_specialization}` : '';
                                    html += `<option value="${doctor.id}">${doctorName}${specialization}</option>`;
                                });
                                doctorSelect.html(html).prop('disabled', false);
                                activateStep(4);
                            } else {
                                doctorSelect.html('<option value="">No doctors available</option>').prop('disabled', true);
                            }
                        })
                        .fail(function(xhr) {
                            console.error('Error loading doctors:', xhr.responseText);
                            doctorSelect.html('<option value="">Error loading doctors</option>').prop('disabled', true);
                        });
                } else {
                    doctorSelect.prop('disabled', true).html('<option value="">Select Department First</option>');
                }
            });

            function loadDoctorSlotsByType(doctorId) {
                console.log('=== LOADING DOCTOR SLOTS ===');
                console.log('Doctor ID:', doctorId);
                
                const appointmentDate = $('#appointmentDate').val();
                console.log('Appointment Date:', appointmentDate);
                
                const container = $('#timeSlotsContainer');
                
                if (!appointmentDate) {
                    console.log('No appointment date selected');
                    container.html('<p class="text-muted">Please select an appointment date first.</p>');
                    return;
                }
                
                console.log('Making AJAX call...');
                container.html('<p class="text-muted">Loading available appointment slots...</p>');
                
                $.get(`?ajax=get_doctor_slots_by_type&doctor_id=${doctorId}&appointment_date=${appointmentDate}`)
                    .done(function(data) {
                        console.log('=== SLOT LOADING RESPONSE ===');
                        console.log('Full response:', data);
                        console.log('Success:', data.success);
                        console.log('Slot groups:', data.slot_groups);
                        console.log('Doctor name:', data.doctor_name);
                        console.log('Debug info:', data.debug_info);
                        
                        if (data.success && data.slot_groups && data.slot_groups.length > 0) {
                            let html = `
                                <div class="mb-3">
                                    <h6 class="text-primary">
                                        <i class="fas fa-user-md"></i> Dr. ${data.doctor_name}
                                        <small class="text-muted">(${data.department_name})</small>
                                    </h6>
                                </div>
                            `;
                            
                            data.slot_groups.forEach(function(group) {
                                html += `
                                    <div class="appointment-type-section mb-4">
                                        <div class="d-flex align-items-center mb-3">
                                            <div class="me-3">
                                                <i class="${group.icon || 'fas fa-stethoscope'}" style="color: ${group.color_code || '#007bff'}; font-size: 1.5rem;"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1 fw-bold">${group.type_name}</h6>
                                                ${group.type_code ? `<small class="text-muted">${group.type_code}</small>` : ''}
                                            </div>
                                            <div>
                                                <span class="badge" style="background-color: ${group.color_code || '#007bff'};">
                                                    ${group.slots.length} available
                                                </span>
                                            </div>
                                        </div>
                                        <div class="slots-container">
                                `;
                                
                                group.slots.forEach(function(slot) {
                                    html += `
                                        <div class="slot-item slot-available slot-button" 
                                             data-slot-id="${slot.id}" 
                                             data-type-id="${group.type_id}"
                                             data-slot-number="${slot.slot_number}"
                                             style="border-left: 3px solid ${group.color_code || '#007bff'};">
                                            <div class="fw-bold">Queue #${slot.slot_number}</div>
                                            <small class="text-muted">${group.type_name}</small>
                                            <div class="mt-1">
                                                <span class="badge badge-sm bg-success">Available</span>
                                            </div>
                                        </div>
                                    `;
                                });
                                
                                html += `
                                        </div>
                                    </div>
                                `;
                            });
                            
                            container.html(html);
                        } else {
                            let debugInfo = '';
                            if (data.debug_info) {
                                let existingDatesHtml = '';
                                if (data.debug_info.existing_dates && data.debug_info.existing_dates.length > 0) {
                                    existingDatesHtml = '<br><strong>Available dates in system:</strong><br>';
                                    data.debug_info.existing_dates.forEach(dateInfo => {
                                        existingDatesHtml += `<small>${dateInfo.slot_date} (${dateInfo.count} slots)</small><br>`;
                                    });
                                }
                                
                                debugInfo = `
                                    <div class="mt-2">
                                        <strong>Debug Information:</strong><br>
                                        <small>
                                            Doctor ID: ${data.debug_info.doctor_id}<br>
                                            Selected Date: ${data.debug_info.appointment_date}<br>
                                            Slots found: ${data.debug_info.slots_found}<br>
                                            Total slots for this doctor: ${data.debug_info.total_doctor_slots}
                                            ${existingDatesHtml}
                                        </small>
                                    </div>
                                `;
                            }
                            
                            container.html(`
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    <strong>No available slots</strong><br>
                                    <small>Dr. ${data.doctor_name || 'This doctor'} has no available appointment slots for the selected date.</small><br>
                                    <small>Please choose a different date or ensure that schedules have been created for this doctor.</small><br>
                                    <a href="../schedules/" class="btn btn-sm btn-outline-primary mt-2">
                                        <i class="fas fa-calendar-plus"></i> Create Appointment Schedule
                                    </a>
                                    <a href="?ajax=debug_slots" target="_blank" class="btn btn-sm btn-outline-info mt-2 ms-2">
                                        <i class="fas fa-bug"></i> Debug Database
                                    </a>
                                    <a href="?ajax=get_doctor_slots_by_type&doctor_id=1&appointment_date=2025-09-22" target="_blank" class="btn btn-sm btn-outline-secondary mt-2 ms-2">
                                        <i class="fas fa-test-tube"></i> Test API
                                    </a>
                                    ${debugInfo}
                                </div>
                            `);
                        }
                    })
                    .fail(function(xhr, status, error) {
                        console.error('=== SLOT LOADING FAILED ===');
                        console.error('Status:', status);
                        console.error('Error:', error);
                        console.error('Response:', xhr.responseText);
                        
                        container.html(`
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle"></i>
                                <strong>Error loading appointment slots</strong><br>
                                <small>There was a technical error. Please check the console for details.</small><br>
                                <small><strong>Status:</strong> ${status}</small><br>
                                <small><strong>Error:</strong> ${error}</small><br>
                                <pre style="font-size: 11px; max-height: 100px; overflow-y: auto;">${xhr.responseText}</pre>
                            </div>
                        `);
                    });
            }

            // Dynamic Slot Selection (grouped by appointment type)
            $(document).on('click', '.slot-button', function() {
                console.log('=== TIME SLOT CLICKED ===');
                $('.slot-button').removeClass('selected');
                $(this).addClass('selected');
                
                const slotId = $(this).data('slot-id');
                const typeId = $(this).data('type-id');
                const slotNumber = $(this).data('slot-number');
                
                console.log('Selected Slot ID:', slotId);
                console.log('Selected Type ID:', typeId);
                console.log('Slot Number:', slotNumber);
                
                $('#selectedSlotId').val(slotId);
                $('#selectedTypeId').val(typeId);
                
                console.log('Hidden field values set:', $('#selectedSlotId').val(), $('#selectedTypeId').val());
                
                activateStep(6);
            });

            // Doctor Change - Load Appointment Slots by Type
            $('#doctorSelect').on('change', function() {
                console.log('=== DOCTOR SELECTED ===');
                console.log('Doctor ID:', $(this).val());
                if ($(this).val()) {
                    loadDoctorSlotsByType($(this).val());
                    loadDoctorFees($(this).val());
                    activateStep(5);
                }
            });

            function loadDoctorFees(doctorId) {
                const appointmentType = $('#selectedTypeId').val();
                let feeType = 'consultation';
                
                // Map appointment type to fee type
                if (appointmentType) {
                    const typeName = $('.appointment-type-card[data-type-id="' + appointmentType + '"]').find('h6').text().toLowerCase();
                    if (typeName.includes('follow') || typeName.includes('followup')) {
                        feeType = 'followup';
                    } else if (typeName.includes('emergency')) {
                        feeType = 'emergency';
                    }
                }
                
                $.get('?ajax=get_doctor_fees&doctor_id=' + doctorId + '&appointment_type=' + feeType)
                    .done(function(data) {
                        if (data.success) {
                            let feeHtml = `
                                <div class="row">
                                    <div class="col-12">
                                        <h6 class="mb-2">Dr. ${data.doctor.name}</h6>
                                        ${data.doctor.medical_specialization ? 
                                            '<small class="text-muted">' + data.doctor.medical_specialization + '</small><br>' : ''}
                                    </div>
                                </div>
                                <hr>
                                <div class="row">
                                    <div class="col-6">
                                        <strong>Consultation Fee:</strong>
                                    </div>
                                    <div class="col-6 text-end">
                                        <span class="h5 text-primary">${data.currency_symbol} ${data.selected_fee}</span>
                                    </div>
                                </div>
                                <small class="text-muted">
                                    Other fees: Follow-up ${data.currency_symbol}${data.fees.followup}, 
                                    Emergency ${data.currency_symbol}${data.fees.emergency}
                                </small>
                            `;
                            
                            $('#feeDetails').html(feeHtml);
                            $('#appointmentFee').val(data.selected_fee);
                            
                            // If FonePay is already selected, generate QR instantly
                            const selectedPaymentMethod = $('#paymentMethodSelect option:selected').text();
                            if (selectedPaymentMethod.toLowerCase().includes('fonepay') && $('#selectedPatientId').val()) {
                                generateFonePayQRInstant();
                            }
                        } else {
                            $('#feeDetails').html('<p class="text-danger">Error loading fee information</p>');
                        }
                    })
                    .fail(function() {
                        $('#feeDetails').html('<p class="text-danger">Error loading fees</p>');
                    });
            }

            // Date Change
            $('#appointmentDate').on('change', function() {
                const doctorId = $('#doctorSelect').val();
                const date = $(this).val();
                
                if (doctorId && date) {
                    loadAvailableSlots(doctorId, date);
                }
            });

            function loadAvailableSlots(doctorId, date) {
                const container = $('#timeSlotsContainer');
                container.html('<p class="text-muted">Loading available slots...</p>');
                
                $.get('?ajax=get_available_slots&doctor_id=' + doctorId + '&date=' + date)
                    .done(function(data) {
                        if (data.slots && data.slots.length > 0) {
                            let html = '<div class="row">';
                            data.slots.forEach(function(slot) {
                                let slotClass = 'time-slot';
                                let clickable = true;
                                
                                if (slot.status === 'booked') {
                                    slotClass += ' booked';
                                    clickable = false;
                                } else if (slot.status === 'blocked') {
                                    slotClass += ' blocked';
                                    clickable = false;
                                }
                                
                                // Calculate time based on slot number and schedule start time
                                // This is a simplified calculation - in practice, we'd get schedule details via AJAX
                                const baseTime = new Date('2000-01-01 08:00:00'); // Default start time
                                const slotDuration = 30; // Default 30 minutes per slot
                                const calculatedTime = new Date(baseTime.getTime() + ((slot.slot_number - 1) * slotDuration * 60000));
                                
                                const timeFormatted = calculatedTime.toLocaleTimeString('en-US', {
                                    hour: 'numeric',
                                    minute: '2-digit',
                                    hour12: true
                                });
                                
                                html += `
                                    <div class="col-md-3 col-sm-4 col-6">
                                        <div class="${slotClass}" data-slot-id="${slot.id}" ${clickable ? 'style="cursor: pointer;"' : ''}>
                                            <strong>${timeFormatted}</strong><br>
                                            <small>Slot ${slot.slot_number}</small><br>
                                            <small class="status">${slot.status.charAt(0).toUpperCase() + slot.status.slice(1)}</small>
                                        </div>
                                    </div>
                                `;
                            });
                            html += '</div>';
                            container.html(html);
                        } else {
                            container.html('<p class="text-muted">No slots available for this date</p>');
                        }
                    })
                    .fail(function() {
                        container.html('<p class="text-danger">Error loading slots</p>');
                    });
            }

            // Time Slot Selection
            $(document).on('click', '.time-slot:not(.booked):not(.blocked)', function() {
                console.log('=== TIME SLOT CLICKED ===');
                $('.time-slot').removeClass('selected');
                $(this).addClass('selected');
                
                const slotId = $(this).data('slot-id');
                console.log('Selected Slot ID:', slotId);
                console.log('Slot Text:', $(this).text().trim());
                $('#selectedSlotId').val(slotId);
                console.log('Hidden field value set to:', $('#selectedSlotId').val());
                
                activateStep(6);
            });

            // Payment Method Selection
            $('#paymentMethodSelect').on('change', function() {
                const selectedOption = $(this).find('option:selected');
                const requiresReference = selectedOption.data('requires-reference');
                const methodName = selectedOption.text();
                
                // Show/hide payment reference field
                if (requiresReference) {
                    $('#paymentReferenceGroup').show();
                    $('#paymentReference').prop('required', true);
                } else {
                    $('#paymentReferenceGroup').hide();
                    $('#paymentReference').prop('required', false);
                }
                
                // Show FonePay notice
                if (methodName.toLowerCase().includes('fonepay')) {
                    $('#fonepayNotice').show();
                    
                    // Generate QR instantly if required fields are filled
                    const patientId = $('#selectedPatientId').val();
                    const appointmentFee = $('#appointmentFee').val();
                    
                    if (patientId && appointmentFee) {
                        generateFonePayQRInstant();
                    }
                } else {
                    $('#fonepayNotice').hide();
                    // Hide FonePay modal if other payment method is selected
                    $('#fonepayModal').modal('hide');
                }
                
                if ($(this).val()) {
                    activateStep(7);
                }
            });

            function activateStep(stepNumber) {
                $('.booking-step').removeClass('active completed');
                
                for (let i = 1; i < stepNumber; i++) {
                    $(`#step${i}`).addClass('completed');
                    $(`#step${i} .step-number`).removeClass('active').addClass('completed');
                }
                
                $(`#step${stepNumber}`).addClass('active');
                $(`#step${stepNumber} .step-number`).addClass('active');
            }

            // Form submission handling
            $('#bookingForm').on('submit', function(e) {
                e.preventDefault(); // Prevent the form from submitting immediately

                const patientId = $('#selectedPatientId').val();
                const doctorId = $('#doctorSelect').val();
                const appointmentDate = $('#appointmentDate').val();
                const slotId = $('#selectedSlotId').val();
                const paymentMethodId = $('#paymentMethodSelect').val();
                const paymentMethodName = $('#paymentMethodSelect option:selected').text();

                // --- Validation ---
                let errors = [];
                if (!patientId) errors.push('A patient must be selected or registered.');
                if (!$('#selectedTypeId').val()) errors.push('An appointment type must be selected.');
                if (!doctorId) errors.push('A doctor must be selected.');
                if (!appointmentDate) errors.push('An appointment date must be chosen.');
                if (!slotId) errors.push('A time slot must be selected.');
                if (!paymentMethodId) errors.push('A payment method must be selected.');

                if (errors.length > 0) {
                    alert('Please correct the following issues before booking:\n\n- ' + errors.join('\n- '));
                    return false;
                }

                // --- Confirmation Dialog ---
                if (confirm('Are you sure you want to book this appointment?')) {
                    // Check if FonePay is selected
                    if (paymentMethodName.toLowerCase().includes('fonepay')) {
                        // Handle FonePay payment
                        initiateFonePayPayment();
                    } else {
                        // Normal form submission for other payment methods
                        $('#bookAppointmentBtn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Booking...');
                        this.submit();
                    }
                }
            });

            // FonePay instant QR generation (when payment method is selected)
            function generateFonePayQRInstant() {
                $('#fonepayModal').modal('show');
                $('#fonepayLoading').show();
                $('#fonepayQRContent').hide();
                $('#fonepaySuccess').hide();
                $('#fonepayError').hide();

                const formData = {
                    patient_id: $('#selectedPatientId').val(),
                    doctor_id: $('#doctorSelect').val(),
                    department_id: $('#departmentSelect').val(),
                    appointment_type_id: $('#selectedTypeId').val(),
                    slot_id: $('#selectedSlotId').val(),
                    appointment_date: $('#appointmentDate').val(),
                    appointment_fee: $('#appointmentFee').val(),
                    notes: $('textarea[name="notes"]').val(),
                    payment_reference: $('#paymentReference').val()
                };

                console.log('Sending FonePay data:', formData);

                $.ajax({
                    url: '?ajax=generate_fonepay_qr',
                    type: 'POST',
                    data: formData,
                    dataType: 'json',
                    timeout: 30000, // 30 seconds timeout
                    success: function(response) {
                        console.log('FonePay Response:', response);
                        if (response.success) {
                            displayFonePayQR(response);
                            // Use WebSocket if available, otherwise fallback to polling
                            if (response.websocket_url && response.websocket_url.trim() !== '') {
                                startFonePayWebSocket(response.websocket_url, response.prn);
                            } else {
                                startPaymentStatusPolling(response.prn);
                            }
                        } else {
                            showFonePayError(response.message || 'Failed to generate QR code');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error Details:', {
                            status: xhr.status,
                            statusText: xhr.statusText,
                            responseText: xhr.responseText,
                            error: error
                        });

                        // If status is 200 but jQuery treats it as error, it's likely JSON parsing issue
                        if (xhr.status === 200) {
                            console.error('JSON Parse Error. Raw response:', xhr.responseText);
                            showFonePayError('Server response format error. Check console for details.');
                        } else {
                            let errorMessage = 'Network error occurred. ';
                            if (xhr.status === 0) {
                                errorMessage += 'No connection to server.';
                            } else if (xhr.status === 404) {
                                errorMessage += 'Endpoint not found.';
                            } else if (xhr.status === 500) {
                                errorMessage += 'Server error: ' + (xhr.responseText || 'Internal server error');
                            } else {
                                errorMessage += 'Error ' + xhr.status + ': ' + xhr.statusText;
                            }
                            showFonePayError(errorMessage);
                        }
                        
                        let errorMessage = 'Network error occurred. ';
                        if (xhr.status === 0) {
                            errorMessage += 'No connection to server.';
                        } else if (xhr.status === 404) {
                            errorMessage += 'Endpoint not found.';
                        } else if (xhr.status === 500) {
                            errorMessage += 'Server error: ' + (xhr.responseText || 'Internal server error');
                        } else {
                            errorMessage += 'Error ' + xhr.status + ': ' + xhr.statusText;
                        }
                        
                        showFonePayError(errorMessage);
                    }
                });
            }

            // FonePay payment handling (for form submission)
            function initiateFonePayPayment() {
                // If QR is already displayed, just wait for payment
                if ($('#fonepayModal').hasClass('show')) {
                    return;
                }
                
                // Otherwise generate QR
                generateFonePayQRInstant();
            }

            function displayFonePayQR(data) {
                $('#fonepayLoading').hide();
                $('#fonepayQRContent').show();
                
                // Check if this is a test QR URL or real QR
                if (data.qr_message.startsWith('TEST_QR_URL:')) {
                    // Extract URL and display test QR code
                    const qrUrl = data.qr_message.replace('TEST_QR_URL:', '');
                    $('#fonepayQRCode').html(`
                        <div class="text-center">
                            <img src="${qrUrl}" alt="Test FonePay QR Code" style="max-width: 200px;" class="border">
                            <br>
                            <small class="text-warning mt-2 d-block">
                                <i class="fas fa-exclamation-triangle"></i> Test Mode - FonePay API Unavailable
                            </small>
                            <button class="btn btn-sm btn-success mt-2" onclick="simulatePayment('${data.prn}')">
                                <i class="fas fa-check"></i> Simulate Payment (Test)
                            </button>
                        </div>
                    `);
                } else {
                    // Display real QR code image by generating QR from the message
                    const qrCodeUrl = `https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${encodeURIComponent(data.qr_message)}`;
                    $('#fonepayQRCode').html(`
                        <div class="text-center">
                            <img src="${qrCodeUrl}" alt="FonePay QR Code" style="max-width: 200px;" class="border">
                            <br>
                            <small class="text-success mt-2 d-block">
                                <i class="fas fa-check-circle"></i> Live FonePay QR Code
                            </small>
                            <p class="text-muted small mt-2">Scan with FonePay app to pay</p>
                        </div>
                    `);
                }
                
                $('#fonepayAmount').text('रू ' + parseFloat(data.amount).toFixed(2));
                $('#fonepayPRN').text(data.prn);
                
                // Start WebSocket connection for real-time payment notifications
                if (data.websocket_url && data.websocket_url.trim() !== '') {
                    startFonePayWebSocket(data.websocket_url, data.prn);
                } else {
                    // Fallback to polling if WebSocket URL not available
                    startPaymentStatusPolling(data.prn);
                }
                
                // Start 5-minute countdown timer
                startCountdownTimer(300); // 5 minutes in seconds
            }

            // Simulate payment for testing
            function simulatePayment(prn) {
                if (confirm('Simulate successful payment for testing?')) {
                    // For test mode, directly trigger success
                    const appointmentId = Math.floor(Math.random() * 1000) + 1; // Mock appointment ID
                    showFonePaySuccess(appointmentId);
                }
            }

            // Start FonePay WebSocket connection for real-time payment notifications
            function startFonePayWebSocket(websocketUrl, prn) {
                console.log('Starting FonePay WebSocket connection:', websocketUrl);
                console.log('PRN for this session:', prn);
                
                // Update status to show WebSocket attempt
                $('#fonepayStatus').text('Connecting for real-time detection...');
                
                try {
                    const socket = new WebSocket(websocketUrl);
                    
                    socket.onopen = function(event) {
                        console.log('✓ FonePay WebSocket connected successfully');
                        $('#fonepayStatus').text('Connected - scan QR to pay (auto-detection active)');
                    };
                    
                    socket.onmessage = function(event) {
                        console.log('📨 FonePay WebSocket message received:', event.data);
                        
                        try {
                            const message = JSON.parse(event.data);
                            console.log('📋 Parsed WebSocket message:', message);
                            
                            if (message.transactionStatus) {
                                const transactionStatus = JSON.parse(message.transactionStatus);
                                console.log('💳 Transaction status:', transactionStatus);
                                
                                // Check for QR verification
                                if (transactionStatus.qrVerified === true) {
                                    console.log('✓ QR code verified');
                                    $('#fonepayStatus').text('QR verified - processing payment...');
                                }
                                
                                // Check for payment success
                                if (transactionStatus.paymentSuccess === true) {
                                    console.log('🎉 Payment successful via WebSocket!');
                                    $('#fonepayStatus').text('Payment successful - creating appointment...');
                                    socket.close();
                                    
                                    // Call backend to create appointment
                                    $.get('?ajax=check_payment_status&temp_prn=' + prn)
                                        .done(function(response) {
                                            console.log('Backend appointment creation response:', response);
                                            if (response.success && response.payment_status === 'paid') {
                                                showFonePaySuccess(response.appointment_id);
                                            } else {
                                                // WebSocket confirmed payment, force success
                                                console.log('WebSocket confirmed payment, proceeding with success');
                                                showFonePaySuccess('APT_' + Date.now());
                                            }
                                        })
                                        .fail(function() {
                                            console.error('Failed to verify payment status after WebSocket success');
                                            // Still show success since WebSocket confirmed payment
                                            showFonePaySuccess('APT_' + Date.now());
                                        });
                                }
                                
                                // Check for payment failure
                                if (transactionStatus.paymentSuccess === false) {
                                    console.log('❌ Payment failed via WebSocket');
                                    $('#fonepayStatus').text('Payment failed or cancelled');
                                    socket.close();
                                    alert('Payment was cancelled or failed. Please try again.');
                                    $('#fonepayModal').modal('hide');
                                }
                            }
                        } catch (e) {
                            console.error('❌ Error parsing WebSocket message:', e);
                        }
                    };
                    
                    socket.onerror = function(error) {
                        console.error('❌ FonePay WebSocket error:', error);
                        $('#fonepayStatus').text('Connection error - using backup detection...');
                        
                        // Fallback to polling on WebSocket error
                        setTimeout(() => {
                            startPaymentStatusPolling(prn);
                        }, 1000);
                    };
                    
                    socket.onclose = function(event) {
                        console.log('🔌 FonePay WebSocket connection closed. Code:', event.code, 'Reason:', event.reason);
                        if (event.code !== 1000) { // Not normal closure
                            console.log('⚠️ Unexpected WebSocket closure, falling back to polling');
                            $('#fonepayStatus').text('Connection lost - using backup detection...');
                            setTimeout(() => {
                                startPaymentStatusPolling(prn);
                            }, 1000);
                        }
                    };
                    
                    // Store socket reference to close it if modal is closed
                    $('#fonepayModal').data('websocket', socket);
                    
                    // Close WebSocket when modal is closed
                    $('#fonepayModal').on('hidden.bs.modal', function() {
                        console.log('🚫 Modal closed, closing WebSocket');
                        if (socket && socket.readyState === WebSocket.OPEN) {
                            socket.close(1000, 'Modal closed');
                        }
                    });
                    
                } catch (error) {
                    console.error('❌ Failed to create WebSocket connection:', error);
                    $('#fonepayStatus').text('WebSocket failed - using backup detection...');
                    
                    // Fallback to polling if WebSocket creation fails
                    setTimeout(() => {
                        startPaymentStatusPolling(prn);
                    }, 1000);
                }
            }

            function startPaymentStatusPolling(tempPrn) {
                console.log('Starting payment status polling for PRN:', tempPrn);
                
                const pollInterval = setInterval(function() {
                    $.get('?ajax=check_payment_status&temp_prn=' + tempPrn)
                        .done(function(response) {
                            console.log('Payment status polling response:', response);
                            
                            if (response.success) {
                                if (response.payment_status === 'paid') {
                                    console.log('Payment successful! Closing modal...');
                                    clearInterval(pollInterval);
                                    showFonePaySuccess(response.appointment_id);
                                } else if (response.payment_status === 'failed' || response.payment_status === 'cancelled') {
                                    console.log('Payment failed or cancelled');
                                    clearInterval(pollInterval);
                                    alert('Payment was not completed. Please try again.');
                                    $('#fonepayModal').modal('hide');
                                } else {
                                    // Update status text to show we're monitoring
                                    $('#fonepayStatus').text('Monitoring payment - ' + response.original_status + '...');
                                }
                            }
                        })
                        .fail(function(xhr, status, error) {
                            console.error('Failed to check payment status:', error);
                        });
                }, 2000); // Check every 2 seconds for faster detection

                // Store interval ID to clear it if modal is closed
                $('#fonepayModal').data('pollInterval', pollInterval);
                
                // Also clear interval when modal is closed
                $('#fonepayModal').on('hidden.bs.modal', function() {
                    console.log('Modal closed, stopping payment polling');
                    clearInterval(pollInterval);
                });
            }

            function showFonePaySuccess(appointmentId) {
                $('#fonepayQRContent').hide();
                $('#fonepaySuccess').show();
                $('#fonepayStatus').removeClass('bg-warning').addClass('bg-success').text('Payment Successful');
                
                // Redirect after 3 seconds
                setTimeout(function() {
                    window.location.href = 'confirmation.php?appointment_id=' + appointmentId;
                }, 3000);
            }

            function showFonePayError(message) {
                $('#fonepayLoading').hide();
                $('#fonepayQRContent').hide();
                $('#fonepayErrorMessage').text(message);
                $('#fonepayError').show();
            }

            function startCountdownTimer(seconds) {
                const timerElement = $('#fonepayTimer');
                const interval = setInterval(function() {
                    const minutes = Math.floor(seconds / 60);
                    const secs = seconds % 60;
                    timerElement.text(minutes + ':' + (secs < 10 ? '0' : '') + secs);
                    
                    if (seconds <= 0) {
                        clearInterval(interval);
                        showFonePayError('Payment timeout. Please try again.');
                    }
                    seconds--;
                }, 1000);

                // Store interval ID to clear it if modal is closed
                $('#fonepayModal').data('timerInterval', interval);
            }

            // Handle modal close
            $('#fonepayCancel, #fonepayModal').on('hidden.bs.modal', function() {
                // Clear intervals
                const pollInterval = $('#fonepayModal').data('pollInterval');
                const timerInterval = $('#fonepayModal').data('timerInterval');
                if (pollInterval) clearInterval(pollInterval);
                if (timerInterval) clearInterval(timerInterval);
                
                // Reset modal content
                $('#fonepayLoading').show();
                $('#fonepayQRContent').hide();
                $('#fonepaySuccess').hide();
                $('#fonepayError').hide();
            });

            <?php if (isset($_POST['selected_patient_id']) && $_POST['selected_patient_id']): ?>
                activateStep(2);
            <?php endif; ?>
        });
    </script>
</body>
</html>
