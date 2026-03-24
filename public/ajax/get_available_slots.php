<?php
/**
 * Get Available Slots AJAX Endpoint
 * Returns available appointment slots for a doctor on a specific date
 */

require_once dirname(__DIR__, 2) . '/config/config.php';

header('Content-Type: application/json');

// Debug - log query parameters
error_log("get_available_slots called: doctor_id=" . ($_GET['doctor_id'] ?? 'null') . ", date=" . ($_GET['appointment_date'] ?? 'null'));

try {
    $doctor_id = $_GET['doctor_id'] ?? 0;
    $appointment_date = $_GET['appointment_date'] ?? '';
    
    if (!$doctor_id || !$appointment_date) {
        echo json_encode([
            'success' => false,
            'error' => 'Doctor ID and appointment date are required'
        ]);
        exit;
    }
    
    $pdo = getDatabaseConnection();
    
    // Get available slots grouped by appointment type with actual times from doctor_schedules
    // Show slots that are:
    // 1. Available with no patient/appointment
    // 2. Reserved but reservation expired (> 10 minutes)
    // 3. Booked but unpaid for more than 10 minutes (expired reservation)
    // 4. Booked but appointment is cancelled (slot not properly released)
    // Also filter out schedules where booking has closed
    $stmt = $pdo->prepare("
        SELECT 
            aps.id,
            aps.slot_number,
            aps.appointment_type_id,
            aps.status,
            aps.slot_date,
            aps.duration_minutes,
            ds.start_time,
            ds.end_time,
            ds.display_slot_times,
            ds.slot_duration,
            at.name as type_name,
            at.code as type_code,
            at.color as color_code,
            CONCAT(e.first_name, COALESCE(CONCAT(' ', e.middle_name), ''), ' ', e.last_name) as doctor_name,
            dept.name as department_name
        FROM appointment_slots aps
        LEFT JOIN doctor_schedules ds ON aps.schedule_id = ds.id
        LEFT JOIN appointment_types at ON aps.appointment_type_id = at.id
        LEFT JOIN employees e ON aps.doctor_id = e.id
        LEFT JOIN departments dept ON e.department_id = dept.id
        LEFT JOIN appointments a ON a.slot_id = aps.id AND a.status NOT IN ('cancelled', 'no_show')
        WHERE aps.doctor_id = ? 
        AND aps.slot_date = ?
        AND ds.status = 'active'
        AND (
            ds.booking_close_date IS NULL 
            OR ds.booking_close_time IS NULL 
            OR TIMESTAMP(ds.booking_close_date, ds.booking_close_time) > NOW()
        )
        AND (
            -- Slot is available (no reservation, no appointment)
            (aps.status = 'available' AND a.id IS NULL)
            OR 
            -- Slot is reserved but reservation expired (> 10 minutes)
            (aps.status = 'reserved' AND aps.updated_at < DATE_SUB(NOW(), INTERVAL 10 MINUTE) AND a.id IS NULL)
            OR 
            -- Appointment exists but unpaid and expired (> 10 minutes)
            (a.id IS NOT NULL AND a.payment_status != 'paid' AND a.created_at < DATE_SUB(NOW(), INTERVAL 10 MINUTE))
        )
        ORDER BY at.name, aps.slot_number
    ");
    $stmt->execute([$doctor_id, $appointment_date]);
    $slots = $stmt->fetchAll();
    
    // Debug - log query results
    error_log("get_available_slots: Found " . count($slots) . " slots for doctor $doctor_id on $appointment_date");
    if (count($slots) == 0) {
        // Debug: check if any slots exist at all
        $debug_stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM appointment_slots WHERE doctor_id = ? AND slot_date = ?");
        $debug_stmt->execute([$doctor_id, $appointment_date]);
        $debug_row = $debug_stmt->fetch();
        error_log("Debug: Total slots in table for this date: " . $debug_row['cnt']);
        
        // Check unpaid bookings using correct join pattern
        $debug_stmt2 = $pdo->prepare("SELECT COUNT(*) as cnt FROM appointment_slots s LEFT JOIN appointments a ON a.slot_id = s.id WHERE s.doctor_id = ? AND s.slot_date = ? AND a.payment_status != 'paid' AND a.status NOT IN ('cancelled', 'no_show')");
        $debug_stmt2->execute([$doctor_id, $appointment_date]);
        $debug_row2 = $debug_stmt2->fetch();
        error_log("Debug: Unpaid booked slots: " . $debug_row2['cnt']);
    }
    
    // Get doctor info even if no slots exist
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
                'icon' => 'fas fa-stethoscope',
                'doctor_name' => $doctor_name,
                'department_name' => $department_name,
                'slots' => []
            ];
        }
        
        // Calculate slot display based on display_slot_times setting
        $display_slot_times = $slot['display_slot_times'] ?? 1;
        $slot_time = '';
        
        if ($display_slot_times && !empty($slot['start_time'])) {
            // Calculate actual time based on slot number
            $start_time_parts = explode(':', $slot['start_time']);
            $start_hour = (int)$start_time_parts[0];
            $start_minute = (int)$start_time_parts[1];
            $slot_duration = $slot['slot_duration'] ?? $slot['duration_minutes'] ?? 30;
            
            $total_minutes = ($start_hour * 60) + $start_minute + (($slot['slot_number'] - 1) * $slot_duration);
            $hours = floor($total_minutes / 60);
            $minutes = $total_minutes % 60;
            
            // Format time (12-hour format)
            $period = $hours >= 12 ? 'PM' : 'AM';
            $display_hour = $hours % 12;
            if ($display_hour == 0) $display_hour = 12;
            $slot_time = sprintf('%d:%02d %s', $display_hour, $minutes, $period);
        } else {
            // Just show slot number
            $slot_time = 'Slot ' . $slot['slot_number'];
        }
        
        $grouped_slots[$type_id]['slots'][] = [
            'id' => $slot['id'],
            'slot_number' => $slot['slot_number'],
            'slot_time' => $slot_time,
            'duration_minutes' => $slot['duration_minutes'] ?? 30,
            'status' => $slot['status']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'slot_groups' => array_values($grouped_slots),
        'doctor_name' => $doctor_name,
        'department_name' => $department_name,
        'appointment_date' => $appointment_date,
        'total_slots' => count($slots)
    ]);
    
} catch (Exception $e) {
    error_log("Get available slots error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'An error occurred while loading slots'
    ]);
}
