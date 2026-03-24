<?php
// Start session first
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include config first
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

// Check permission
if (!checkUserPermission('accommodation.view')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

// Check if booking ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Booking ID is required']);
    exit;
}

try {
    $pdo = getDatabaseConnection();
    $booking_id = $_GET['id'];
    
    $details_sql = "SELECT DISTINCT hb.*, h.hall_name, h.location, h.capacity, h.amenities 
                  FROM accommodation_hall_bookings hb 
                  LEFT JOIN accommodation_halls h ON hb.hall_id = h.id 
                  WHERE hb.id = ? LIMIT 1";
    $details_stmt = $pdo->prepare($details_sql);
    $details_stmt->execute([$booking_id]);
    $booking_details = $details_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($booking_details) {
        echo json_encode(['success' => true, 'data' => $booking_details]);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Booking not found']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>