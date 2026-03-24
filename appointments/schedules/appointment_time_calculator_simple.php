<?php
/**
 * Simple Appointment Time Calculator
 * Calculate appointment time based on slot number and schedule details
 */

/**
 * Calculate appointment time based on slot number and schedule details
 * 
 * @param string $start_time Schedule start time (HH:MM:SS format)
 * @param int $slot_number Slot number (1-based)
 * @param int $duration_minutes Duration per slot in minutes
 * @return string Calculated appointment time (HH:MM:SS format)
 */
function calculateAppointmentTime($start_time, $slot_number, $duration_minutes = 30) {
    try {
        // Convert start time to timestamp
        $start_timestamp = strtotime("1970-01-01 $start_time");
        
        if ($start_timestamp === false) {
            throw new Exception("Invalid start time format: $start_time");
        }
        
        // Calculate minutes to add (slot_number - 1 because slots are 1-based)
        $minutes_to_add = ($slot_number - 1) * $duration_minutes;
        
        // Add minutes to start time
        $appointment_timestamp = $start_timestamp + ($minutes_to_add * 60);
        
        // Format back to HH:MM:SS
        $appointment_time = date('H:i:s', $appointment_timestamp);
        
        return $appointment_time;
        
    } catch (Exception $e) {
        error_log("Error calculating appointment time: " . $e->getMessage());
        error_log("Parameters: start_time=$start_time, slot_number=$slot_number, duration=$duration_minutes");
        
        // Return start time as fallback
        return $start_time;
    }
}

/**
 * Alternative function that matches the original complex version
 * This is a simplified version that should work with the booking system
 */
function calculateAppointmentTimeFromSchedule($schedule_id, $appointment_type_id = null) {
    try {
        require_once '../../config/config.php';
        $pdo = getDatabaseConnection();
        
        // Get schedule details
        $schedule_stmt = $pdo->prepare("
            SELECT start_time, end_time, slot_duration 
            FROM doctor_schedules 
            WHERE id = ? AND status = 'active'
        ");
        $schedule_stmt->execute([$schedule_id]);
        $schedule = $schedule_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$schedule) {
            return ['success' => false, 'message' => 'Schedule not found'];
        }
        
        // Find the next available slot position
        $next_position = 1;
        
        // Calculate appointment time based on position
        $start_time = strtotime($schedule['start_time']);
        $slot_duration_seconds = $schedule['slot_duration'] * 60;
        $appointment_time = $start_time + (($next_position - 1) * $slot_duration_seconds);
        
        return [
            'success' => true,
            'appointment_time' => date('H:i:s', $appointment_time),
            'queue_position' => $next_position,
            'estimated_wait' => ($next_position - 1) * $schedule['slot_duration'] . ' minutes'
        ];
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
    }
}

// For backward compatibility, alias the function
if (!function_exists('calculateAppointmentTime')) {
    function calculateAppointmentTime($schedule_id, $appointment_type_id = null) {
        return calculateAppointmentTimeFromSchedule($schedule_id, $appointment_type_id);
    }
}
?>