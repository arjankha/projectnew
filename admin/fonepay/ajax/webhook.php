<?php
require_once '../../../config/config.php';
require_once '../../../includes/fonepay/FonePayAPI.php';

header('Content-Type: application/json');

// Log webhook for debugging
$webhook_data = file_get_contents('php://input');
error_log("FonePay Webhook Received: " . $webhook_data);

try {
    // Parse webhook data
    $data = json_decode($webhook_data, true);
    
    if (!$data) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid JSON data']);
        exit();
    }
    
    // Initialize FonePay API
    $fonepay = new FonePayAPI();
    
    // Process webhook
    $result = $fonepay->handleWebhook($data);
    
    if ($result['success']) {
        http_response_code(200);
        echo json_encode($result);
    } else {
        http_response_code(400);
        echo json_encode($result);
    }

} catch (Exception $e) {
    error_log("FonePay Webhook Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Webhook processing failed'
    ]);
}
?>
