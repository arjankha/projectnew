<?php
/**
 * Release Slot Reservation AJAX Endpoint
 * Releases a reserved slot when user abandons the booking form
 */

session_start();
header('Content-Type: application/json');
require_once dirname(__DIR__, 2) . '/config/config.php';
require_once dirname(__DIR__, 2) . '/includes/core/security.php';

try {
    $pdo = getDatabaseConnection();
    
    // Get request data (may come from sendBeacon as plain text)
    $input = json_decode(file_get_contents('php://input'), true);
    
    $slot_id = isset($input['slot_id']) ? (int)$input['slot_id'] : 0;
    
    if (!$slot_id) {
        echo json_encode(['success' => false, 'message' => 'No slot ID provided']);
        exit;
    }
    
    // Get session reservation token
    $reservation_token = $_SESSION['slot_reservation_token'] ?? '';
    
    if (empty($reservation_token)) {
        echo json_encode(['success' => false, 'message' => 'No reservation token']);
        exit;
    }
    
    // Only release if slot is reserved by this session's token
    $release_stmt = $pdo->prepare("
        UPDATE appointment_slots 
        SET status = 'available', 
            notes = NULL,
            updated_at = NOW()
        WHERE id = ? 
        AND status = 'reserved' 
        AND notes = ?
    ");
    $release_stmt->execute([$slot_id, 'token:' . $reservation_token]);
    
    $released = $release_stmt->rowCount() > 0;
    
    // Clear session reservation data
    unset($_SESSION['reserved_slot_id']);
    unset($_SESSION['reserved_slot_time']);
    unset($_SESSION['slot_reservation_token']);
    
    echo json_encode([
        'success' => true,
        'released' => $released,
        'message' => $released ? 'Slot reservation released' : 'No reservation to release'
    ]);
    
} catch (Exception $e) {
    error_log("Release slot reservation error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error releasing reservation']);
}
