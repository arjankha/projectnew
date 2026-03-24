<?php
// ajax/get_user_payments.php

session_start();
require_once '../../../config/config.php';
require_once '../../../config/database.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if (!isset($_GET['user_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'User ID is required']);
    exit;
}

try {
    $pdo = getDatabaseConnection();
    $user_id = (int)$_GET['user_id'];
    
    // Get filter parameters
    $date_from = $_GET['date_from'] ?? null;
    $date_to = $_GET['date_to'] ?? null;
    $payment_method = $_GET['payment_method'] ?? '';
    $company_id = $_GET['company_id'] ?? '';
    
    // Get user details
    $stmt = $pdo->prepare("SELECT username, full_name FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        http_response_code(404);
        echo json_encode(['error' => 'User not found']);
        exit;
    }
    
    // Build the query for payment records
    $sql = "
        SELECT 
            ep.id,
            ep.payment_amount,
            ep.payment_date,
            ep.payment_method,
            ep.receipt_number,
            ep.notes,
            ep.invoice_number,
            c.name as company_name,
            ep.created_at
        FROM electricity_payments ep
        LEFT JOIN companies c ON ep.company_id = c.id
        WHERE ep.created_by = ?
    ";
    
    $params = [$user_id];
    
    // Add date filters
    if ($date_from) {
        $sql .= " AND DATE(ep.payment_date) >= ?";
        $params[] = $date_from;
    }
    
    if ($date_to) {
        $sql .= " AND DATE(ep.payment_date) <= ?";
        $params[] = $date_to;
    }
    
    // Add payment method filter
    if ($payment_method && $payment_method !== 'all') {
        $sql .= " AND ep.payment_method = ?";
        $params[] = $payment_method;
    }
    
    // Add company filter
    if ($company_id && $company_id !== 'all') {
        $sql .= " AND ep.company_id = ?";
        $params[] = $company_id;
    }
    
    $sql .= " ORDER BY ep.payment_date DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $payments = $stmt->fetchAll();
    
    // Calculate totals
    $total_paid = array_sum(array_column($payments, 'payment_amount'));
    $total_records = count($payments);
    
    echo json_encode([
        'success' => true,
        'user' => $user,
        'payments' => $payments,
        'totals' => [
            'total_paid' => $total_paid,
            'total_records' => $total_records
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
?>
