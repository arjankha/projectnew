<?php
/**
 * Common Functions for MyMediQ HMIS - Role-Based System
 */

/**
 * Database Connection - MUST BE FIRST
 */
if (!function_exists('getDatabaseConnection')) {
    function getDatabaseConnection() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $pdo = new PDO($dsn, DB_USER, DB_PASS);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            return $pdo;
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            return false;
        }
    }
}

/**
 * Generate sequential appointment number based on system settings
 * Format: A-1, A-2, A-3, etc.
 * This function should be called just before inserting the appointment to ensure uniqueness
 */
function generateAppointmentNumber($pdo = null) {
    if (!$pdo) {
        $pdo = getDatabaseConnection();
    }
    
    try {
        // Get appointment prefix from settings
        $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'appointment_prefix'");
        $stmt->execute();
        $prefix = $stmt->fetchColumn() ?: 'APT';
        
        // Only start transaction if not already in one
        $needTransaction = !$pdo->inTransaction();
        if ($needTransaction) {
            $pdo->beginTransaction();
        }
        
        // Get the highest sequential number from all appointments with row lock
        // Uses SUBSTRING_INDEX which is more reliable across MySQL versions
        $stmt = $pdo->prepare("
            SELECT appointment_number 
            FROM appointments 
            WHERE appointment_number LIKE ? 
            ORDER BY CAST(SUBSTRING_INDEX(appointment_number, '-', -1) AS UNSIGNED) DESC 
            LIMIT 1 
            FOR UPDATE
        ");
        $stmt->execute([$prefix . '-%']);
        $last_number = $stmt->fetchColumn();
        
        if ($last_number) {
            // Extract the sequential number from the last appointment
            // Format: PREFIX-XXXXXX (e.g., APT-000001)
            $parts = explode('-', $last_number);
            $number_part = end($parts);
            if (is_numeric($number_part)) {
                $next_sequence = (int)$number_part + 1;
            } else {
                $next_sequence = 1;
            }
        } else {
            // First appointment ever
            $next_sequence = 1;
        }
        
        // Only commit if we started the transaction
        if ($needTransaction) {
            $pdo->commit();
        }
        
        // Format: PREFIX-PADDED_SEQUENCE (e.g., APT-000001)
        return $prefix . '-' . str_pad($next_sequence, 6, '0', STR_PAD_LEFT);
        
    } catch (Exception $e) {
        // Only rollback if we started the transaction
        if (isset($needTransaction) && $needTransaction && $pdo->inTransaction()) {
            $pdo->rollback();
        }
        error_log("Error generating appointment number: " . $e->getMessage());
        // Fallback to format with timestamp to ensure uniqueness
        return $prefix . '-' . time();
    }
}

/**
 * Synchronize appointment slot availability
 * Updates the available_slots count and marks slots as booked for confirmed appointments
 */
function synchronizeSlotAvailability($doctor_id, $schedule_date, $pdo = null) {
    $needConnection = !$pdo;
    if ($needConnection) {
        $pdo = getDatabaseConnection();
        if (!$pdo) return false;
    }
    
    try {
        $needTransaction = !$pdo->inTransaction();
        if ($needTransaction) {
            $pdo->beginTransaction();
        }
        
        // Count confirmed appointments for this date
        $confirmed_stmt = $pdo->prepare('
            SELECT COUNT(*) as confirmed_count 
            FROM appointments a
            LEFT JOIN fonepay_transactions ft ON ft.appointment_id = a.id
            WHERE a.doctor_id = ? 
            AND a.appointment_date = ? 
            AND (a.status = "confirmed" OR ft.status = "success")
        ');
        $confirmed_stmt->execute([$doctor_id, $schedule_date]);
        $confirmed_count = $confirmed_stmt->fetchColumn();
        
        // Get the schedule
        $schedule_stmt = $pdo->prepare('
            SELECT id, total_slots, available_slots 
            FROM doctor_schedules 
            WHERE doctor_id = ? AND schedule_date = ?
        ');
        $schedule_stmt->execute([$doctor_id, $schedule_date]);
        $schedule = $schedule_stmt->fetch();
        
        if ($schedule) {
            $new_available = max(0, $schedule['total_slots'] - $confirmed_count);
            
            // Note: Removed redundant available_slots update from doctor_schedules 
            // as we now calculate slot counts dynamically from appointment_slots table
            // This prevents data inconsistencies between the two tables
            
            // Mark slots as booked for confirmed appointments
            $update_slots = $pdo->prepare('
                UPDATE appointment_slots aps
                JOIN appointments a ON a.id = aps.appointment_id
                LEFT JOIN fonepay_transactions ft ON ft.appointment_id = a.id
                SET aps.status = "booked", aps.updated_at = NOW()
                WHERE aps.schedule_id = ? 
                AND (a.status = "confirmed" OR ft.status = "success")
                AND aps.status = "available"
            ');
            $update_slots->execute([$schedule['id']]);
            
            if ($needTransaction) {
                $pdo->commit();
            }
            
            return [
                'success' => true,
                'total_slots' => $schedule['total_slots'],
                'confirmed_appointments' => $confirmed_count,
                'available_slots' => $new_available
            ];
        } else {
            if ($needTransaction) {
                $pdo->rollback();
            }
            return ['success' => false, 'error' => 'Schedule not found'];
        }
        
    } catch (Exception $e) {
        if ($needTransaction && $pdo->inTransaction()) {
            $pdo->rollback();
        }
        error_log("Error synchronizing slot availability: " . $e->getMessage());
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

// Your existing authentication and other functions continue here...
// (Keep all your existing functions from the attached file)

/**
 * Get formatted full name for an employee/doctor
 * Uses the database full_name field if available, otherwise constructs from parts
 * @param array $person - Array with first_name, middle_name, last_name, and/or full_name
 * @return string - Formatted full name
 */
function getEmployeeFullName($person) {
    // If full_name exists and is not empty, use it
    if (!empty($person['full_name'])) {
        return trim($person['full_name']);
    }
    
    // Otherwise construct from parts
    $parts = [];
    if (!empty($person['first_name'])) {
        $parts[] = $person['first_name'];
    }
    if (!empty($person['middle_name'])) {
        $parts[] = $person['middle_name'];
    }
    if (!empty($person['last_name'])) {
        $parts[] = $person['last_name'];
    }
    
    return trim(implode(' ', $parts));
}