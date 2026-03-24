
<?php
session_start();
require_once '../../../config/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    $asset_id = $_POST['asset_id'] ?? '';
    $ip_address = trim($_POST['ip_address'] ?? '');
    $mac_address = trim($_POST['mac_address'] ?? '');
    $network_segment = trim($_POST['network_segment'] ?? '');
    $rack_location = trim($_POST['rack_location'] ?? '');
    $port_number = trim($_POST['port_number'] ?? '');
    $rack_id = $_POST['rack_id'] ?? null;
    $ping_enabled = isset($_POST['ping_enabled']) ? 1 : 0;
    $is_core_switch = isset($_POST['is_core_switch']) ? 1 : 0;
    
    if (empty($asset_id) || empty($ip_address)) {
        throw new Exception('Asset and IP address are required');
    }
    
    // Validate IP address format
    if (!filter_var($ip_address, FILTER_VALIDATE_IP)) {
        throw new Exception('Invalid IP address format');
    }
    
    // Check if asset already has network details
    $check_stmt = $pdo->prepare("SELECT id FROM network_assets WHERE asset_id = ?");
    $check_stmt->execute([$asset_id]);
    if ($check_stmt->fetch()) {
        throw new Exception('This asset already has network details configured');
    }
    
    // Check if IP address is already in use
    $ip_check_stmt = $pdo->prepare("SELECT asset_id FROM network_assets WHERE ip_address = ?");
    $ip_check_stmt->execute([$ip_address]);
    if ($ip_check_stmt->fetch()) {
        throw new Exception('This IP address is already in use');
    }
    
    // Insert network details
    $stmt = $pdo->prepare("
        INSERT INTO network_assets 
        (asset_id, ip_address, mac_address, rack_location, port_number, 
         network_segment, ping_enabled, rack_id, is_core_switch, 
         last_ping_status, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Unknown', NOW(), NOW())
    ");
    
    $stmt->execute([
        $asset_id, $ip_address, $mac_address, $rack_location, $port_number,
        $network_segment, $ping_enabled, $rack_id, $is_core_switch
    ]);
    
    echo json_encode([
        'success' => true, 
        'message' => 'Network details added successfully!'
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
