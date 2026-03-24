<?php
/**
 * Patient App - AJAX API
 * Handles AJAX requests for the patient app
 */
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['patient_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/../../config/database.php';

$pdo = getDatabaseConnection();
$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        
        /**
         * Get available appointment slots for a doctor on a specific date
         * Mirrors the web version logic from appointments/book.php
         */
        case 'get_available_slots':
            $doctorId = (int)($_GET['doctor_id'] ?? 0);
            $date = $_GET['date'] ?? '';
            
            if (!$doctorId || !$date) {
                echo json_encode(['success' => false, 'error' => 'Doctor ID and date required']);
                exit;
            }
            
            // First check doctor_schedules table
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
            $stmt->execute([$doctorId, $date]);
            $schedule = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $slots = [];
            
            if ($schedule && $schedule['schedule_id']) {
                // Get individual slots from appointment_slots
                $slotStmt = $pdo->prepare("
                    SELECT id, slot_number, status, 
                           TIME_FORMAT(
                               ADDTIME(?, SEC_TO_TIME((slot_number - 1) * ? * 60)), 
                               '%H:%i'
                           ) as slot_time
                    FROM appointment_slots 
                    WHERE schedule_id = ? 
                    AND status = 'available'
                    ORDER BY slot_number
                ");
                $slotStmt->execute([
                    $schedule['start_time'], 
                    $schedule['slot_duration'] ?? 30,
                    $schedule['schedule_id']
                ]);
                $slots = $slotStmt->fetchAll(PDO::FETCH_ASSOC);
            }
            
            // If no slots from appointment_slots, generate from schedule
            if (empty($slots) && $schedule) {
                $startTime = strtotime($schedule['start_time']);
                $endTime = strtotime($schedule['end_time']);
                $duration = ($schedule['slot_duration'] ?? 30) * 60;
                
                $slotNum = 1;
                while ($startTime < $endTime) {
                    $slots[] = [
                        'id' => null,
                        'slot_number' => $slotNum,
                        'status' => 'available',
                        'slot_time' => date('H:i', $startTime)
                    ];
                    $startTime += $duration;
                    $slotNum++;
                }
            }
            
            // If still no slots, generate default slots (fallback)
            if (empty($slots)) {
                $defaultTimes = [
                    '09:00', '09:30', '10:00', '10:30', '11:00', '11:30',
                    '14:00', '14:30', '15:00', '15:30', '16:00', '16:30'
                ];
                $slotNum = 1;
                foreach ($defaultTimes as $time) {
                    $slots[] = [
                        'id' => null,
                        'slot_number' => $slotNum++,
                        'status' => 'available',
                        'slot_time' => $time
                    ];
                }
            }
            
            // Filter out past time slots if date is today
            if ($date === date('Y-m-d')) {
                $currentTime = date('H:i');
                $slots = array_filter($slots, function($slot) use ($currentTime) {
                    return $slot['slot_time'] > $currentTime;
                });
                $slots = array_values($slots);
            }
            
            // Check for existing appointments that would block slots
            $bookedStmt = $pdo->prepare("
                SELECT appointment_time 
                FROM appointments 
                WHERE doctor_id = ? 
                AND appointment_date = ? 
                AND status NOT IN ('cancelled', 'no_show')
            ");
            $bookedStmt->execute([$doctorId, $date]);
            $bookedTimes = $bookedStmt->fetchAll(PDO::FETCH_COLUMN);
            
            // Format booked times for comparison
            $bookedTimes = array_map(function($t) {
                return substr($t, 0, 5);
            }, $bookedTimes);
            
            // Mark booked slots as unavailable
            foreach ($slots as &$slot) {
                if (in_array($slot['slot_time'], $bookedTimes)) {
                    $slot['status'] = 'booked';
                }
            }
            
            echo json_encode([
                'success' => true,
                'schedule' => $schedule,
                'slots' => $slots,
                'date' => $date
            ]);
            break;
            
        /**
         * Get doctors by department
         */
        case 'get_doctors':
            $departmentId = (int)($_GET['department_id'] ?? 0);
            
            $sql = "
                SELECT e.id, e.first_name, e.last_name, e.salutation, e.position,
                       e.medical_specialization, e.profile_picture,
                       d.name as department_name
                FROM employees e
                LEFT JOIN departments d ON e.department_id = d.id
                WHERE e.is_doctor = 1 AND e.status = 'active'
            ";
            
            if ($departmentId) {
                $sql .= " AND e.department_id = ?";
                $stmt = $pdo->prepare($sql . " ORDER BY e.first_name");
                $stmt->execute([$departmentId]);
            } else {
                $stmt = $pdo->query($sql . " ORDER BY e.first_name");
            }
            
            $doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'doctors' => $doctors
            ]);
            break;
            
        /**
         * Get doctor fees
         */
        case 'get_doctor_fees':
            $doctorId = (int)($_GET['doctor_id'] ?? 0);
            
            if (!$doctorId) {
                echo json_encode(['success' => false, 'error' => 'Doctor ID required']);
                exit;
            }
            
            // Get doctor fees
            $stmt = $pdo->prepare("
                SELECT fee_type, amount, currency 
                FROM doctor_fees 
                WHERE doctor_id = ? AND status = 'active'
                AND (effective_until IS NULL OR effective_until >= CURDATE())
            ");
            $stmt->execute([$doctorId]);
            $fees = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $feeData = [];
            foreach ($fees as $fee) {
                $feeData[$fee['fee_type']] = $fee['amount'];
            }
            
            // Get currency settings
            $currencyStmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'default_currency'");
            $currency = $currencyStmt->fetchColumn() ?: 'NPR';
            
            $currencySymbols = [
                'NPR' => 'Rs.',
                'USD' => '$',
                'EUR' => '€',
                'GBP' => '£',
                'INR' => '₹'
            ];
            
            echo json_encode([
                'success' => true,
                'fees' => $feeData,
                'currency' => $currency,
                'currency_symbol' => $currencySymbols[$currency] ?? $currency
            ]);
            break;
            
        /**
         * Get appointment types
         */
        case 'get_appointment_types':
            $stmt = $pdo->query("
                SELECT id, name, code, duration_minutes, fee 
                FROM appointment_types 
                WHERE status = 'active' 
                ORDER BY sort_order, name
            ");
            $types = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'types' => $types
            ]);
            break;
            
        default:
            echo json_encode(['success' => false, 'error' => 'Unknown action']);
    }
    
} catch (Exception $e) {
    error_log('Patient App AJAX Error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Server error']);
}
