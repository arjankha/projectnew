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
if (!checkUserPermission('accommodation.approve_bookings')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

// Check if required data is provided
if (!isset($_POST['booking_id']) || !isset($_POST['new_status'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Booking ID and status are required']);
    exit;
}

try {
    $pdo = getDatabaseConnection();
    $booking_id = $_POST['booking_id'];
    $new_status = $_POST['new_status'];
    $approval_notes = $_POST['approval_notes'] ?? '';
    
    // Validate status
    $valid_statuses = ['pending', 'confirmed', 'cancelled', 'completed'];
    if (!in_array($new_status, $valid_statuses)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid status']);
        exit;
    }
    
    // Update booking status
    $update_sql = "UPDATE accommodation_hall_bookings SET status = ?, updated_by = ?, updated_at = NOW() WHERE id = ?";
    $update_stmt = $pdo->prepare($update_sql);
    $result = $update_stmt->execute([$new_status, $_SESSION['user_id'], $booking_id]);
    
    if ($result) {
        echo json_encode([
            'success' => true, 
            'message' => 'Booking status updated to ' . ucfirst($new_status),
            'status' => $new_status
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to update booking status']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>