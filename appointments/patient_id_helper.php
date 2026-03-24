<?php
/**
 * Patient ID Generation Helper Functions
 * 
 * This file contains utility functions for generating patient IDs
 * according to system settings across the MyMediQ application.
 */

/**
 * Generate next patient ID using system settings prefix
 * 
 * @param PDO $pdo Database connection
 * @return string Generated patient ID (e.g., "BA-1")
 */
function generatePatientId($pdo) {
    try {
        // Get patient prefix from system settings
        $prefix_stmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'patient_prefix'");
        $patient_prefix = $prefix_stmt->fetchColumn();
        
        // Use default if not found
        if (!$patient_prefix) {
            $patient_prefix = 'PAT-';
        }
        
        // Get next patient number by checking existing patient IDs
        $next_number = getNextPatientNumber($pdo);
        
        // Generate patient ID without padding (simple format)
        $patient_id = $patient_prefix . $next_number;
        
        return $patient_id;
        
    } catch (Exception $e) {
        // Fallback to default pattern
        $stmt = $pdo->query("SELECT MAX(id) FROM patients");
        $max_id = $stmt->fetchColumn() ?: 0;
        return 'PAT-' . ($max_id + 1);
    }
}

/**
 * Get current patient prefix from system settings
 * 
 * @param PDO $pdo Database connection
 * @return string Current patient prefix
 */
function getPatientPrefix($pdo) {
    try {
        $stmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'patient_prefix'");
        $prefix = $stmt->fetchColumn();
        return $prefix ?: 'PAT-';
    } catch (Exception $e) {
        return 'PAT-';
    }
}

/**
 * Validate patient ID format
 * 
 * @param string $patient_id Patient ID to validate
 * @param PDO $pdo Database connection (optional, for getting current prefix)
 * @return bool True if valid format
 */
function validatePatientIdFormat($patient_id, $pdo = null) {
    // Basic pattern: PREFIX + digits (no padding required)
    if (preg_match('/^[A-Z-]+\d+$/', $patient_id)) {
        return true;
    }
    
    // If PDO provided, check against current system prefix
    if ($pdo) {
        $current_prefix = getPatientPrefix($pdo);
        $expected_pattern = '/^' . preg_quote($current_prefix, '/') . '\d+$/';
        return preg_match($expected_pattern, $patient_id);
    }
    
    return false;
}

/**
 * Get next patient number (just the numeric part)
 * 
 * @param PDO $pdo Database connection
 * @return int Next patient number
 */
function getNextPatientNumber($pdo) {
    try {
        // Get the highest patient number efficiently using SQL
        $prefix = getPatientPrefix($pdo);
        
        // Use SQL to extract and find max number directly
        $stmt = $pdo->prepare("
            SELECT MAX(CAST(REPLACE(patient_id, ?, '') AS UNSIGNED)) as max_num 
            FROM patients 
            WHERE patient_id LIKE CONCAT(?, '%')
        ");
        $stmt->execute([$prefix, $prefix]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $highest_number = $result['max_num'] ?? 0;
        
        return $highest_number + 1;
        
    } catch (Exception $e) {
        // Fallback: use table ID
        $stmt = $pdo->query("SELECT MAX(id) FROM patients");
        $max_id = $stmt->fetchColumn() ?: 0;
        return $max_id + 1;
    }
}

/**
 * Format patient number with current system prefix
 * 
 * @param int $number Patient number
 * @param PDO $pdo Database connection
 * @return string Formatted patient ID
 */
function formatPatientId($number, $pdo) {
    $prefix = getPatientPrefix($pdo);
    return $prefix . $number; // Simple format without padding
}

// Example usage:
/*
require_once 'config/config.php';
require_once 'patient_id_helper.php';

$pdo = getDatabaseConnection();

// Generate new patient ID
$new_patient_id = generatePatientId($pdo);
echo "New Patient ID: " . $new_patient_id; // e.g., "BA-1"

// Get current prefix
$prefix = getPatientPrefix($pdo);
echo "Current Prefix: " . $prefix; // e.g., "BA-"

// Validate ID format
$is_valid = validatePatientIdFormat("BA-1", $pdo);
echo "Valid: " . ($is_valid ? "Yes" : "No");
*/
