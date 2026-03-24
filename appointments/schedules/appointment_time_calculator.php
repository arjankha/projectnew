<?php
/**
 * Appointment Time Calculator for First-Come-First-Serve System
 * This function calculates the appointment time when a booking is made
 */

require_once '../../config/config.php';

function calculateAppointmentTime($schedule_id, $appointment_type_id = null) {
    try {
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
        
        // Check if appointment type categorization is enabled
        $type_column_check = $pdo->query("SHOW COLUMNS FROM appointment_slots LIKE 'appointment_type_id'");
        $has_appointment_type_column = $type_column_check->rowCount() > 0;
        
        if ($has_appointment_type_column && $appointment_type_id) {
            // Get booked slots for this appointment type, in order
            $slots_stmt = $pdo->prepare("
                SELECT slot_number, status 
                FROM appointment_slots 
                WHERE schedule_id = ? AND appointment_type_id = ? 
                ORDER BY slot_number
            ");
            $slots_stmt->execute([$schedule_id, $appointment_type_id]);
        } else {
            // Get all booked slots, in order
            $slots_stmt = $pdo->prepare("
                SELECT slot_number, status 
                FROM appointment_slots 
                WHERE schedule_id = ? 
                ORDER BY slot_number
            ");
            $slots_stmt->execute([$schedule_id]);
        }
        
        $slots = $slots_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Find the next available slot position
        $next_position = 1;
        foreach ($slots as $slot) {
            if ($slot['status'] === 'available') {
                $next_position = $slot['slot_number'];
                break;
            }
        }
        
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

// Test the function if accessed directly
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    echo "<h2>Appointment Time Calculator Test</h2>";
    
    if (isset($_GET['schedule_id'])) {
        $schedule_id = $_GET['schedule_id'];
        $appointment_type_id = $_GET['appointment_type_id'] ?? null;
        
        $result = calculateAppointmentTime($schedule_id, $appointment_type_id);
        
        echo "<h3>Result for Schedule ID: $schedule_id</h3>";
        if ($appointment_type_id) {
            echo "<p>Appointment Type ID: $appointment_type_id</p>";
        }
        
        echo "<pre>";
        print_r($result);
        echo "</pre>";
        
        if ($result['success']) {
            echo "<div style='background: #d4edda; padding: 15px; border: 1px solid #c3e6cb; border-radius: 5px;'>";
            echo "<h4>✅ Appointment Time Calculated</h4>";
            echo "<p><strong>Time:</strong> {$result['appointment_time']}</p>";
            echo "<p><strong>Queue Position:</strong> {$result['queue_position']}</p>";
            echo "<p><strong>Estimated Wait:</strong> {$result['estimated_wait']}</p>";
            echo "</div>";
        }
        
    } else {
        echo "<p>Usage: appointment_time_calculator.php?schedule_id=123&appointment_type_id=1</p>";
        
        // Show available schedules for testing
        try {
            $pdo = getDatabaseConnection();
            $schedules_stmt = $pdo->query("
                SELECT id, schedule_date, start_time, end_time, 
                       (SELECT CONCAT(first_name, ' ', last_name) FROM employees WHERE id = doctor_id) as doctor_name
                FROM doctor_schedules 
                WHERE status = 'active' 
                ORDER BY schedule_date DESC 
                LIMIT 5
            ");
            $schedules = $schedules_stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (!empty($schedules)) {
                echo "<h3>Available Schedules for Testing:</h3>";
                echo "<ul>";
                foreach ($schedules as $schedule) {
                    echo "<li>";
                    echo "<a href='?schedule_id={$schedule['id']}'>Schedule {$schedule['id']}</a> - ";
                    echo "{$schedule['doctor_name']} on {$schedule['schedule_date']} ({$schedule['start_time']} - {$schedule['end_time']})";
                    echo "</li>";
                }
                echo "</ul>";
            }
            
        } catch (Exception $e) {
            echo "<p>Error loading schedules: " . $e->getMessage() . "</p>";
        }
    }
}
?>

<style>
    ul { margin: 10px 0; }
    li { margin: 5px 0; }
    a { color: #007bff; text-decoration: none; }
    a:hover { text-decoration: underline; }
</style>