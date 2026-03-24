<?php
/**
 * FonePay Webhook Handler
 * 
 * This endpoint receives webhook notifications from FonePay
 * when payment status changes occur
 */

header('Content-Type: application/json');

require_once '../../config/config.php';
require_once '../../includes/fonepay/FonePayAPI.php';

// Log incoming webhook for debugging
$webhook_payload = file_get_contents('php://input');
$webhook_data = json_decode($webhook_payload, true);

// Enhanced logging
$log_dir = __DIR__ . '/../../logs';
if (!is_dir($log_dir)) {
    mkdir($log_dir, 0755, true);
}
$webhook_log_file = $log_dir . '/fonepay_webhook.log';
$log_entry = date('Y-m-d H:i:s') . " - Webhook Received\n";
$log_entry .= "IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . "\n";
$log_entry .= "Payload: " . $webhook_payload . "\n";
file_put_contents($webhook_log_file, $log_entry, FILE_APPEND | LOCK_EX);

error_log("FonePay Webhook Received: " . $webhook_payload);

try {
    // Validate webhook data
    if (!$webhook_data) {
        throw new Exception('Invalid webhook payload');
    }
    
    // Initialize FonePay API
    $fonepay = getFonePayAPI();
    
    // Process webhook
    $result = $fonepay->handleWebhook($webhook_data);
    
    if ($result['success']) {
        // Send success response to FonePay
        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'message' => 'Webhook processed successfully'
        ]);
    } else {
        // Send error response
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => $result['message']
        ]);
    }
    
} catch (Exception $e) {
    // Log error and send failure response
    error_log("FonePay Webhook Error: " . $e->getMessage());
    
    // Enhanced error logging
    $error_log = date('Y-m-d H:i:s') . " - Webhook Error\n";
    $error_log .= "Error: " . $e->getMessage() . "\n";
    $error_log .= "Trace: " . $e->getTraceAsString() . "\n";
    file_put_contents($webhook_log_file, $error_log . "\n", FILE_APPEND | LOCK_EX);
    
    // Don't mark transaction as failed - keep for cron verification
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Internal server error'
    ]);
}
?>
