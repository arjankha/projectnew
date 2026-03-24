<?php
/**
 * AJAX endpoint to get sub-departments by parent department ID
 */

header('Content-Type: application/json');

// Include database connection
require_once '../../../config/database.php';

try {
    $pdo = getDatabaseConnection();
    
    $parent_id = isset($_GET['parent_id']) ? (int)$_GET['parent_id'] : 0;
    
    if ($parent_id <= 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid parent department ID',
            'data' => []
        ]);
        exit;
    }
    
    // Fetch sub-departments (rooms/units) for the given parent department
    $stmt = $pdo->prepare("
        SELECT id, name, short_name, type 
        FROM departments 
        WHERE parent_id = ? 
        AND status = 'active'
        AND deleted_at IS NULL
        ORDER BY name
    ");
    $stmt->execute([$parent_id]);
    $sub_departments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $sub_departments
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching sub-departments: ' . $e->getMessage(),
        'data' => []
    ]);
}
