<?php
/**
 * Get billing details for a specific booking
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

// Check permission to view billing
if (!checkUserPermission('accommodation.view_billing')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

// Check if booking ID is provided
if (!isset($_GET['booking_id']) || !is_numeric($_GET['booking_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Booking ID is required']);
    exit;
}

$booking_id = (int)$_GET['booking_id'];

try {
    $pdo = getDatabaseConnection();
    
    // Get billing details for this booking
    $query = "
        SELECT 
            ab.id as bill_id,
            ab.bill_number,
            ab.total_amount,
            ab.status as bill_status,
            ab.billing_month,
            ab.billing_year,
            ab.due_date,
            ab.created_at,
            abi.id as item_id,
            abi.room_name,
            abi.monthly_rate,
            abi.billing_period,
            abi.amount as item_amount,
            abi.description
        FROM accommodation_bills ab
        JOIN accommodation_bill_items abi ON ab.id = abi.bill_id
        WHERE abi.booking_id = ?
        ORDER BY ab.billing_year DESC, ab.billing_month DESC
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$booking_id]);
    $bills = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format dates for display
    foreach ($bills as &$bill) {
        if ($bill['due_date']) {
            $bill['due_date'] = date('M d, Y', strtotime($bill['due_date']));
        }
        if ($bill['created_at']) {
            $bill['created_at'] = date('M d, Y H:i', strtotime($bill['created_at']));
        }
        $bill['billing_period'] = date('F Y', mktime(0, 0, 0, $bill['billing_month'], 1, $bill['billing_year']));
    }
    unset($bill);
    
    echo json_encode([
        'success' => true,
        'bills' => $bills
    ]);
    
} catch (Exception $e) {
    error_log('Error fetching booking bills: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>
