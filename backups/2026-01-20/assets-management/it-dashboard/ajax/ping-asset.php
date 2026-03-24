<?php
session_start();
require_once '../../../config/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

try {
    $asset_id = $_POST['asset_id'] ?? '';

    if (empty($asset_id)) {
        echo json_encode(['success' => false, 'message' => 'Asset ID is required']);
        exit;
    }

    $pdo = getDatabaseConnection();

    // Get asset details including IP address
    $stmt = $pdo->prepare("
        SELECT 
            a.id, a.name, a.asset_tag,
            na.ip_address, na.mac_address
        FROM assets a
        LEFT JOIN network_assets na ON a.id = na.asset_id
        WHERE a.id = ? AND a.deleted_at IS NULL
    ");
    $stmt->execute([$asset_id]);
    $asset = $stmt->fetch();

    if (!$asset) {
        echo json_encode(['success' => false, 'message' => 'Asset not found']);
        exit;
    }

    if (!$asset['ip_address']) {
        echo json_encode(['success' => false, 'message' => 'No IP address assigned to this asset']);
        exit;
    }

    // Validate IP address
    if (!filter_var($asset['ip_address'], FILTER_VALIDATE_IP)) {
        echo json_encode(['success' => false, 'message' => 'Invalid IP address format']);
        exit;
    }

    // Perform ping
    $ip = $asset['ip_address'];
    $start_time = microtime(true);

    // Use ping command (cross-platform)
    $output = [];
    $return_code = 0;

    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        exec("ping -n 1 -w 3000 " . escapeshellarg($ip) . " 2>&1", $output, $return_code);
    } else {
        exec("ping -c 1 -W 3 " . escapeshellarg($ip) . " 2>&1", $output, $return_code);
    }

    $end_time = microtime(true);
    $response_time = ($end_time - $start_time) * 1000; // Convert to milliseconds

    $ping_status = ($return_code === 0) ? 'Online' : 'Offline';
    $ping_time = date('Y-m-d H:i:s');

    // Check if network_assets record exists, if not create it
    $check_stmt = $pdo->prepare("SELECT id FROM network_assets WHERE asset_id = ?");
    $check_stmt->execute([$asset_id]);
    $na_exists = $check_stmt->fetch();

    if ($na_exists) {
        // Update existing record
        $update_stmt = $pdo->prepare("
            UPDATE network_assets 
            SET last_ping_status = ?, 
                last_ping_time = ?, 
                last_response_time = ?,
                updated_at = NOW()
            WHERE asset_id = ?
        ");
        $update_stmt->execute([$ping_status, $ping_time, $response_time, $asset_id]);
    } else {
        // Create new record with just ping data
        $insert_stmt = $pdo->prepare("
            INSERT INTO network_assets (asset_id, last_ping_status, last_ping_time, last_response_time, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $insert_stmt->execute([$asset_id, $ping_status, $ping_time, $response_time]);
    }

    // Calculate uptime percentage (simple implementation - you can enhance this)
    $uptime_percentage = ($ping_status === 'Online') ? 100 : 0;

    echo json_encode([
        'success' => true,
        'message' => "Asset {$asset['name']} ({$ip}) is {$ping_status}" . 
                    ($ping_status === 'Online' ? " (Response: " . round($response_time, 2) . "ms)" : ""),
        'status' => $ping_status,
        'response_time' => round($response_time, 2),
        'ip_address' => $ip,
        'uptime_percentage' => $uptime_percentage,
        'output' => implode("\n", $output) // For debugging purposes
    ]);

} catch (Exception $e) {
    error_log("Ping asset error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error occurred while pinging asset']);
}
?>