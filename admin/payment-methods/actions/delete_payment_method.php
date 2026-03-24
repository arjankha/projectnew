<?php
session_start();
require_once '../../../config/config.php';
require_once '../../../includes/permission_check.php';

// Check permission
checkPagePermission('payment_methods.delete');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Validate required fields
    if (empty($_POST['method_id'])) {
        echo json_encode(['success' => false, 'message' => 'Payment method ID is required']);
        exit;
    }
    
    // Check if payment method is in use
    $usage_queries = [
        "SELECT COUNT(*) as count FROM payments WHERE payment_method_id = ?",
        "SELECT COUNT(*) as count FROM invoices WHERE payment_method_id = ?",
        "SELECT COUNT(*) as count FROM billing_transactions WHERE payment_method_id = ?"
    ];
    
    $total_usage = 0;
    foreach ($usage_queries as $query) {
        try {
            $check_stmt = $pdo->prepare($query);
            $check_stmt->execute([$_POST['method_id']]);
            $result = $check_stmt->fetch();
            if ($result) {
                $total_usage += (int)$result['count'];
            }
        } catch (Exception $e) {
            // Table might not exist, continue checking other tables
            continue;
        }
    }
    
    if ($total_usage > 0) {
        echo json_encode([
            'success' => false, 
            'message' => "Cannot delete payment method as it is being used in {$total_usage} transaction(s)"
        ]);
        exit;
    }
    
    // Get logo filename before deleting
    $logo_stmt = $pdo->prepare("SELECT logo FROM payment_methods WHERE id = ?");
    $logo_stmt->execute([$_POST['method_id']]);
    $method = $logo_stmt->fetch(PDO::FETCH_ASSOC);
    $logo_file = $method ? $method['logo'] : null;
    
    // Delete payment method
    $stmt = $pdo->prepare("DELETE FROM payment_methods WHERE id = ?");
    $result = $stmt->execute([$_POST['method_id']]);
    
    if ($result) {
        // Delete logo file if exists
        if ($logo_file) {
            $logo_path = ROOT_PATH . '/uploads/payment-methods/' . $logo_file;
            if (file_exists($logo_path)) {
                unlink($logo_path);
            }
        }
        
        echo json_encode([
            'success' => true, 
            'message' => 'Payment method deleted successfully'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to delete payment method']);
    }
    
} catch (Exception $e) {
    error_log("Payment Method Delete Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>
