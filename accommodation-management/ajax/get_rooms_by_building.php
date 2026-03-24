<?php
/**
 * Get rooms by building ID for filter dropdown
 */

// Start session first
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include config first to get all constants and functions
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/permission_check.php';

// Set JSON response header
header('Content-Type: application/json');

// Simple authentication check
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Check permission to view occupancy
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
    
    // Get rooms for the building
    $query = "
        SELECT 
            r.id,
            r.room_number,
            f.floor_name
        FROM accommodation_rooms r
        LEFT JOIN floors f ON r.floor_id = f.id
        WHERE r.building_id = ?
        AND r.is_active = 1
        ORDER BY f.floor_number, r.room_number
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$building_id]);
    $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'rooms' => $rooms
    ]);
    
} catch (Exception $e) {
    error_log('Error fetching rooms by building: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>
