<?php
// assets-management/ajax/get-racks.php
session_start();
require_once '../../config/config.php';

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

try {
    $floor_id = $_GET['floor_id'] ?? '';
    
    if (empty($floor_id)) {
        echo json_encode(['error' => 'Floor ID is required']);
        exit;
    }
    
    $pdo = getDatabaseConnection();
    
    // Get racks for the selected floor with core switch information
    $stmt = $pdo->prepare("
        SELECT 
            nr.id, 
            nr.rack_name, 
            nr.rack_location,
            nr.core_switch_id,
            a.name as core_switch_name,
            a.ip_address as core_switch_ip
        FROM network_racks nr
        LEFT JOIN assets a ON nr.core_switch_id = a.id
        WHERE nr.floor_id = ? AND nr.is_active = 1 
        ORDER BY nr.rack_name
    ");
    $stmt->execute([$floor_id]);
    $racks = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $response = [
        'success' => true,
        'racks' => $racks
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>