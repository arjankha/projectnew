<?php
require_once '../../../config/config.php';
require_once '../../../includes/auth_check.php';
require_once '../../../includes/permissions.php';

// Check if user has permission to view FonePay
if (!hasPermission($_SESSION['user_id'], 'fonepay.view')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Permission denied']);
    exit();
}

header('Content-Type: application/json');

try {
    $pdo = getDatabaseConnection();
    
    // Get unpaid or partially paid bills
    $stmt = $pdo->prepare("
        SELECT id, bill_number, total_amount, paid_amount, 
               (total_amount - COALESCE(paid_amount, 0)) as balance_amount,
               DATE(bill_date) as bill_date,
               status
        FROM bills 
        WHERE status IN ('pending', 'partial') 
        AND (total_amount - COALESCE(paid_amount, 0)) > 0
        ORDER BY bill_date DESC 
        LIMIT 50
    ");
    
    $stmt->execute();
    $bills = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $bills
    ]);

} catch (Exception $e) {
    error_log("Get Bills Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load bills'
    ]);
}
?>
