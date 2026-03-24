<?php
session_start();
require_once '../config/config.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

// Default response
$doctors = [];

try {
    $pdo = getDatabaseConnection();
    
    $query = "
        SELECT e.id, e.first_name, e.last_name, d.name as department_name
        FROM employees e
        JOIN departments d ON e.department_id = d.id
        WHERE e.status = 'active'
        AND e.medical_license_number IS NOT NULL 
        AND e.medical_license_type = 'doctor'
    ";
    
    // Filter by department if provided
    if (isset($_GET['department_id']) && intval($_GET['department_id']) > 0) {
        $department_id = intval($_GET['department_id']);
        $query .= " AND e.department_id = :department_id";
        $params = ['department_id' => $department_id];
    } else {
        $params = [];
    }
    
    $query .= " ORDER BY e.last_name, e.first_name";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    error_log("Error fetching doctors: " . $e->getMessage());
    $doctors = [];
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode($doctors);
exit;
