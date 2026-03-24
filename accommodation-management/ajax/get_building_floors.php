<?php
// Start session first
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include config first to get all constants and functions
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/permission_check.php';

// Simple authentication check
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Check permission to view occupancy status
if (!checkUserPermission('accommodation.view_occupancy')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

// Check if building_id is provided
if (!isset($_GET['building_id']) || !is_numeric($_GET['building_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Building ID is required']);
    exit;
}

$building_id = (int)$_GET['building_id'];

try {
    $pdo = getDatabaseConnection();
    
    // Get floors for the building with room statistics
    $query = "
        SELECT 
            f.id,
            f.floor_name,
            f.floor_number,
            COUNT(r.id) as total_rooms,
            SUM(CASE WHEN r.status = 'available' THEN 1 ELSE 0 END) as available,
            SUM(CASE WHEN r.status = 'occupied' THEN 1 ELSE 0 END) as occupied,
            SUM(CASE WHEN r.status = 'maintenance' THEN 1 ELSE 0 END) as maintenance,
            SUM(CASE WHEN r.status = 'reserved' THEN 1 ELSE 0 END) as reserved
        FROM floors f
        LEFT JOIN accommodation_rooms r ON f.id = r.floor_id AND r.is_active = 1
        WHERE f.building_id = ? AND f.is_active = 1
        GROUP BY f.id, f.floor_name, f.floor_number
        HAVING total_rooms > 0
        ORDER BY f.floor_number ASC
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$building_id]);
    $floors = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'floors' => $floors
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error loading floors: ' . $e->getMessage()
    ]);
}