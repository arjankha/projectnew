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
    
    // Get active patients with basic info
    $stmt = $pdo->prepare("
        SELECT id, full_name, phone, email 
        FROM patients 
        WHERE status = 'active' 
        ORDER BY full_name ASC 
        LIMIT 100
    ");
    
    $stmt->execute();
    $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $patients
    ]);

} catch (Exception $e) {
    error_log("Get Patients Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load patients'
    ]);
}
?>
