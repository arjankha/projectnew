<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/permission_check.php';

// Check authentication and permission
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in'] || !checkUserPermission('accommodation.view_billing')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

if (!isset($_GET['bill_id'])) {
    echo json_encode(['success' => false, 'message' => 'Bill ID is required']);
    exit;
}

try {
    $pdo = getDatabaseConnection();
    $bill_id = $_GET['bill_id'];
    
    // Get bill details
    $bill_query = "
        SELECT ab.*, 
               CASE 
                   WHEN ab.employee_id IS NOT NULL THEN CONCAT(e.first_name, ' ', e.last_name)
                   WHEN ab.student_id IS NOT NULL THEN CONCAT(s.first_name, ' ', s.last_name)
               END as person_name,
               CASE 
                   WHEN ab.employee_id IS NOT NULL THEN 'Employee'
                   WHEN ab.student_id IS NOT NULL THEN 'Student'
               END as person_type
        FROM accommodation_bills ab
        LEFT JOIN employees e ON ab.employee_id = e.id
        LEFT JOIN academic_students s ON ab.student_id = s.student_id
        WHERE ab.id = ?
    ";
    
    $bill_stmt = $pdo->prepare($bill_query);
    $bill_stmt->execute([$bill_id]);
    $bill = $bill_stmt->fetch();
    
    if (!$bill) {
        echo json_encode(['success' => false, 'message' => 'Bill not found']);
        exit;
    }
    
    // Get bill items
    $items_query = "
        SELECT abi.*
        FROM accommodation_bill_items abi
        WHERE abi.bill_id = ?
        ORDER BY abi.id
    ";
    
    $items_stmt = $pdo->prepare($items_query);
    $items_stmt->execute([$bill_id]);
    $items = $items_stmt->fetchAll();
    
    // Format the response
    $response = [
        'success' => true,
        'bill' => [
            'bill_number' => $bill['bill_number'],
            'person_name' => $bill['person_name'],
            'person_type' => $bill['person_type'],
            'period' => date('F Y', mktime(0, 0, 0, $bill['billing_month'], 1, $bill['billing_year'])),
            'status' => ucfirst($bill['status']),
            'subtotal' => $bill['subtotal'],
            'service_charges' => $bill['service_charges'],
            'total_amount' => $bill['total_amount'],
            'due_date' => date('M d, Y', strtotime($bill['due_date'])),
            'payment_date' => $bill['payment_date'] ? date('M d, Y', strtotime($bill['payment_date'])) : null,
            'payment_method' => $bill['payment_method'],
            'payment_reference' => $bill['payment_reference']
        ],
        'items' => $items
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>