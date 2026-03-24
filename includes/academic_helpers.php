<?php
/**
 * Academic Module Helper Functions
 */

/**
 * Generate next student ID based on settings
 * @param PDO $pdo Database connection
 * @return string Generated student ID
 */
function generateStudentId($pdo) {
    try {
        // Get settings
        $prefix = getSetting('student_prefix', 'STU');
        $length = getSetting('student_number_length', '6');
        $auto_increment = getSetting('auto_increment_student', '1');
        
        if (!$auto_increment) {
            return ''; // Manual entry required
        }
        
        // Get last student ID
        $stmt = $pdo->query("SELECT student_id FROM academic_students ORDER BY id DESC LIMIT 1");
        $last = $stmt->fetch();
        
        if ($last && preg_match('/' . preg_quote($prefix, '/') . '(\d+)/', $last['student_id'], $matches)) {
            $next_number = intval($matches[1]) + 1;
        } else {
            $next_number = 1;
        }
        
        // Ensure minimum 2 digits, but respect the length setting if larger
        $padding = max(2, intval($length));
        return $prefix . str_pad($next_number, $padding, '0', STR_PAD_LEFT);
        
    } catch (Exception $e) {
        error_log("Error generating student ID: " . $e->getMessage());
        return '';
    }
}

/**
 * Generate next program code based on settings
 * @param PDO $pdo Database connection
 * @return string Generated program code
 */
function generateProgramCode($pdo) {
    try {
        $prefix = getSetting('program_prefix', 'PRG');
        
        // Get last program code
        $stmt = $pdo->query("SELECT program_code FROM academic_programs ORDER BY id DESC LIMIT 1");
        $last = $stmt->fetch();
        
        if ($last && preg_match('/' . preg_quote($prefix, '/') . '-(\d+)/', $last['program_code'], $matches)) {
            $next_number = intval($matches[1]) + 1;
        } else {
            $next_number = 1;
        }
        
        return $prefix . '-' . str_pad($next_number, 3, '0', STR_PAD_LEFT);
        
    } catch (Exception $e) {
        error_log("Error generating program code: " . $e->getMessage());
        return '';
    }
}

/**
 * Generate batch name based on settings and program
 * @param PDO $pdo Database connection
 * @param int $program_id Program ID
 * @param string $academic_year Academic year
 * @return string Generated batch name
 */
function generateBatchName($pdo, $program_id, $academic_year) {
    try {
        $prefix = getSetting('batch_prefix', 'BATCH');
        
        // Get program code
        $stmt = $pdo->prepare("SELECT program_code, program_name FROM academic_programs WHERE id = ?");
        $stmt->execute([$program_id]);
        $program = $stmt->fetch();
        
        if (!$program) {
            return $prefix . '-' . $academic_year;
        }
        
        // Count existing batches for this program and year
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM academic_batches WHERE program_id = ? AND academic_year = ?");
        $stmt->execute([$program_id, $academic_year]);
        $count = $stmt->fetch()['count'] + 1;
        
        return $prefix . '-' . $program['program_code'] . '-' . $academic_year . '-' . str_pad($count, 2, '0', STR_PAD_LEFT);
        
    } catch (Exception $e) {
        error_log("Error generating batch name: " . $e->getMessage());
        return '';
    }
}

/**
 * Get current academic year from settings
 * @return string Current academic year
 */
function getCurrentAcademicYear() {
    return getSetting('current_academic_year', date('Y') . '-' . substr(date('Y') + 1, 2, 2));
}

/**
 * Get academic year format
 * @return string Academic year format
 */
function getAcademicYearFormat() {
    return getSetting('academic_year_format', 'YYYY-YY');
}

/**
 * Format academic year based on settings
 * @param int $start_year Starting year
 * @return string Formatted academic year
 */
function formatAcademicYear($start_year) {
    $format = getAcademicYearFormat();
    
    switch ($format) {
        case 'YYYY-YYYY':
            return $start_year . '-' . ($start_year + 1);
        case 'YYYY':
            return (string)$start_year;
        case 'YYYY-YY':
        default:
            return $start_year . '-' . substr($start_year + 1, 2, 2);
    }
}

/**
 * Get student status badge HTML
 * @param string $status Student status
 * @return string HTML badge
 */
function getStudentStatusBadge($status) {
    $badges = [
        'active' => '<span class="badge bg-success">Active</span>',
        'graduated' => '<span class="badge bg-primary">Graduated</span>',
        'dropped' => '<span class="badge bg-danger">Dropped</span>',
        'suspended' => '<span class="badge bg-warning">Suspended</span>'
    ];
    
    return $badges[$status] ?? '<span class="badge bg-secondary">' . ucfirst($status) . '</span>';
}

/**
 * Get batch status badge HTML
 * @param string $status Batch status
 * @return string HTML badge
 */
function getBatchStatusBadge($status) {
    $badges = [
        'active' => '<span class="badge bg-success">Active</span>',
        'completed' => '<span class="badge bg-primary">Completed</span>',
        'upcoming' => '<span class="badge bg-info">Upcoming</span>'
    ];
    
    return $badges[$status] ?? '<span class="badge bg-secondary">' . ucfirst($status) . '</span>';
}

/**
 * Get program type badge HTML
 * @param string $type Program type
 * @return string HTML badge
 */
function getProgramTypeBadge($type) {
    $badges = [
        'undergraduate' => '<span class="badge bg-primary">Undergraduate</span>',
        'postgraduate' => '<span class="badge bg-success">Postgraduate</span>',
        'diploma' => '<span class="badge bg-info">Diploma</span>',
        'certificate' => '<span class="badge bg-warning">Certificate</span>'
    ];
    
    return $badges[$type] ?? '<span class="badge bg-secondary">' . ucfirst($type) . '</span>';
}

/**
 * Get setting value from system_settings table
 * Note: This requires $settings global variable to be set
 * @param string $key Setting key
 * @param mixed $default Default value if not found
 * @return mixed Setting value
 */
function getSetting($key, $default = '') {
    global $settings;
    
    // If settings not loaded, try to load from database
    if (!isset($settings) || empty($settings)) {
        try {
            $pdo = getDatabaseConnection();
            $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings");
            $settings = [];
            while ($row = $stmt->fetch()) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Exception $e) {
            error_log("Error loading settings: " . $e->getMessage());
            return $default;
        }
    }
    
    return $settings[$key] ?? $default;
}
