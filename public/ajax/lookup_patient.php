<?php
/**
 * Lookup Patient AJAX Endpoint
 * Searches for existing patients by phone number
 */

session_start();
header('Content-Type: application/json');
require_once dirname(__DIR__, 2) . '/config/config.php';
require_once dirname(__DIR__, 2) . '/includes/core/security.php';

try {
    $pdo = getDatabaseConnection();
    
    // Get phone number from request
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Verify CSRF token
    $csrf_token = $input['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!validateCSRFToken($csrf_token)) {
        echo json_encode(['success' => false, 'message' => 'Invalid security token. Please refresh the page and try again.']);
        exit;
    }
    
    $phone = isset($input['phone']) ? trim($input['phone']) : '';
    
    if (empty($phone)) {
        echo json_encode(['success' => false, 'message' => 'Phone number is required']);
        exit;
    }
    
    // Look up patients with this phone number
    $stmt = $pdo->prepare("
        SELECT id, patient_id, first_name, last_name, email, phone, 
               date_of_birth, gender, address, blood_group
        FROM patients 
        WHERE phone = ? OR secondary_phone = ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$phone, $phone]);
    $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'patients' => $patients,
        'count' => count($patients)
    ]);
    
} catch (Exception $e) {
    error_log("Patient lookup error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while looking up patient']);
}
