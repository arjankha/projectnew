<?php
session_start();
require_once '../../config/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    echo json_encode(['success' => false, 'message' => 'Not authorized']);
    exit;
}

// Function to get system setting
function getSystemSetting($key, $default = '') {
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetchColumn();
        return $result !== false ? $result : $default;
    } catch (Exception $e) {
        return $default;
    }
}

// Function to get department shortcode
function getDepartmentShortCode($departmentId) {
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("SELECT short_name FROM departments WHERE id = ? AND deleted_at IS NULL");
        $stmt->execute([$departmentId]);
        $result = $stmt->fetchColumn();
        return $result ? $result : 'DEPT';
    } catch (Exception $e) {
        return 'DEPT';
    }
}

// Function to generate next equipment ID with department shortcode
function generateEquipmentID($departmentId) {
    try {
        $pdo = getDatabaseConnection();
        
        // Get settings - all from system_settings table
        $prefix = getSystemSetting('equipment_prefix', 'EQ');
        $numberLength = (int)getSystemSetting('equipment_number_length', '4');
        
        $year = date('Y');
        $deptShort = getDepartmentShortCode($departmentId);
        
        // Format: PREFIX/YEAR/DEPT_SHORT/NUMBER
        $searchPattern = $prefix . '/' . $year . '/' . $deptShort . '%';
        
        // Get the last equipment ID for this year and department, increment by +1
        $stmt = $pdo->prepare("
            SELECT unique_id FROM equipments 
            WHERE unique_id LIKE ? 
            AND deleted_at IS NULL 
            ORDER BY CAST(SUBSTRING_INDEX(unique_id, '/', -1) AS UNSIGNED) DESC
            LIMIT 1
        ");
        $stmt->execute([$searchPattern]);
        $lastId = $stmt->fetchColumn();
        
        if ($lastId) {
            // Extract the number part and increment by +1
            $parts = explode('/', $lastId);
            if (count($parts) >= 4) {
                $lastNumber = (int)end($parts);
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }
        } else {
            // Start from 1 for the first equipment of this year/department
            $nextNumber = 1;
        }
        
        $paddedNumber = str_pad($nextNumber, $numberLength, '0', STR_PAD_LEFT);
        return $prefix . '/' . $year . '/' . $deptShort . '/' . $paddedNumber;
        
    } catch (Exception $e) {
        // Fallback using settings only
        $prefix = getSystemSetting('equipment_prefix', 'EQ');
        $numberLength = (int)getSystemSetting('equipment_number_length', '4');
        $deptShort = getDepartmentShortCode($departmentId);
        return $prefix . '/' . date('Y') . '/' . $deptShort . '/' . str_pad(1, $numberLength, '0', STR_PAD_LEFT);
    }
}

try {
    $departmentId = $_POST['department_id'] ?? null;
    
    if (!$departmentId) {
        echo json_encode(['success' => false, 'message' => 'Department ID is required']);
        exit;
    }
    
    $newId = generateEquipmentID($departmentId);
    $deptShortCode = getDepartmentShortCode($departmentId);
    
    echo json_encode([
        'success' => true, 
        'equipment_id' => $newId,
        'department_short_code' => $deptShortCode,
        'format' => getSystemSetting('equipment_prefix', 'EQ') . '/YEAR/' . $deptShortCode . '/NUMBER'
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>