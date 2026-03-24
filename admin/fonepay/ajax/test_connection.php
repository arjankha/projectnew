<?php
/**
 * FonePay Connection Test AJAX Endpoint
 * Tests the FonePay API connection using stored credentials
 */

session_start();
header('Content-Type: application/json');

require_once '../../../config/config.php';
require_once '../../../includes/fonepay/FonePayAPI.php';

try {
    // Get FonePay API instance
    $fonepay = getFonePayAPI();
    
    if (!$fonepay->isConfigured()) {
        echo json_encode([
            'success' => false,
            'message' => 'FonePay is not configured. Please save your API credentials first.'
        ]);
        exit;
    }
    
    // Get current config to determine environment
    $pdo = getDatabaseConnection();
    $stmt = $pdo->query("SELECT is_sandbox, merchant_code FROM fonepay_config WHERE is_active = 1 LIMIT 1");
    $config = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $environment = $config['is_sandbox'] ? 'Sandbox (Development)' : 'Live (Production)';
    
    // Test the connection by making a simple API call
    // We'll try to verify the merchant credentials
    $test_result = $fonepay->testConnection();
    
    if ($test_result['success']) {
        echo json_encode([
            'success' => true,
            'environment' => $environment,
            'merchant_code' => $config['merchant_code'],
            'message' => $test_result['message'] ?? 'Connection successful! FonePay API is reachable.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'environment' => $environment,
            'message' => $test_result['message'] ?? 'Connection failed. Please check your credentials.'
        ]);
    }
    
} catch (Exception $e) {
    error_log("FonePay Connection Test Error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
