<?php
/**
 * Booking Fee Helper
 * Centralized function to get booking/consultation fee for a doctor
 * Priority: doctor_service_fees → doctor_fees → system_settings → default
 */

/**
 * Get the booking/consultation fee for a doctor
 * @param PDO $pdo Database connection
 * @param int $doctor_id Doctor ID
 * @param float $default Default fee if none found
 * @return float The booking fee amount
 */
function getBookingFee($pdo, $doctor_id, $default = 500.00) {
    $fee = null;
    
    // Priority 1: Check doctor_service_fees table (consultation_fee)
    try {
        $stmt = $pdo->prepare("
            SELECT consultation_fee 
            FROM doctor_service_fees 
            WHERE doctor_id = ? AND status = 'active'
            LIMIT 1
        ");
        $stmt->execute([$doctor_id]);
        $result = $stmt->fetchColumn();
        if ($result && $result > 0) {
            return (float)$result;
        }
    } catch (PDOException $e) {
        // Table might not exist, continue to next option
    }
    
    // Priority 2: Check doctor_fees table (booking fee type)
    try {
        $stmt = $pdo->prepare("
            SELECT amount 
            FROM doctor_fees 
            WHERE doctor_id = ? AND fee_type = 'booking' AND status = 'active'
            AND (effective_from IS NULL OR effective_from <= CURDATE())
            AND (effective_until IS NULL OR effective_until >= CURDATE())
            ORDER BY effective_from DESC
            LIMIT 1
        ");
        $stmt->execute([$doctor_id]);
        $result = $stmt->fetchColumn();
        if ($result && $result > 0) {
            return (float)$result;
        }
    } catch (PDOException $e) {
        // Table might not exist, continue to next option
    }
    
    // Priority 3: Check doctor_fees table (consultation fee type)
    try {
        $stmt = $pdo->prepare("
            SELECT amount 
            FROM doctor_fees 
            WHERE doctor_id = ? AND fee_type = 'consultation' AND status = 'active'
            AND (effective_from IS NULL OR effective_from <= CURDATE())
            AND (effective_until IS NULL OR effective_until >= CURDATE())
            ORDER BY effective_from DESC
            LIMIT 1
        ");
        $stmt->execute([$doctor_id]);
        $result = $stmt->fetchColumn();
        if ($result && $result > 0) {
            return (float)$result;
        }
    } catch (PDOException $e) {
        // Table might not exist, continue to next option
    }
    
    // Priority 4: Check system_settings for default_booking_fee
    try {
        $stmt = $pdo->prepare("
            SELECT setting_value 
            FROM system_settings 
            WHERE setting_key = 'default_booking_fee'
        ");
        $stmt->execute();
        $result = $stmt->fetchColumn();
        if ($result && $result > 0) {
            return (float)$result;
        }
    } catch (PDOException $e) {
        // Table might not exist
    }
    
    // Priority 5: Return default
    return $default;
}

/**
 * Format currency amount with Rs. prefix
 * @param float $amount Amount to format
 * @param int $decimals Number of decimal places
 * @return string Formatted currency string
 */
function formatCurrency($amount, $decimals = 2) {
    return 'Rs. ' . number_format((float)$amount, $decimals);
}
