<?php
/**
 * FonePay Payment Initiation API
 * 
 * This endpoint initiates payments with FonePay
 */

header('Content-Type: application/json');

require_once '../../config/config.php';
require_once '../../includes/fonepay/FonePayAPI.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

try {
    // Get POST data
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Validate required fields
    $required_fields = ['amount', 'customer_name'];
    foreach ($required_fields as $field) {
        if (empty($input[$field])) {
            throw new Exception("Missing required field: {$field}");
        }
    }
    
    // Initialize FonePay API
    $fonepay = getFonePayAPI();
    
    if (!$fonepay->isConfigured()) {
        throw new Exception('FonePay is not configured');
    }
    
    // Prepare payment data
    $payment_data = [
        'amount' => floatval($input['amount']),
        'currency' => $input['currency'] ?? 'NPR',
        'customer_name' => $input['customer_name'],
        'customer_email' => $input['customer_email'] ?? '',
        'customer_phone' => $input['customer_phone'] ?? '',
        'patient_id' => $input['patient_id'] ?? null,
        'invoice_id' => $input['invoice_id'] ?? null
    ];
    
    // Initiate payment
    $result = $fonepay->initiatePayment($payment_data);
    
    if ($result['success']) {
        echo json_encode([
            'status' => 'success',
            'data' => $result
        ]);
    } else {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => $result['message']
        ]);
    }
    
} catch (Exception $e) {
    error_log("FonePay Payment API Error: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
?>
