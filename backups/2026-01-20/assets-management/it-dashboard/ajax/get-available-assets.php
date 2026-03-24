
<?php
session_start();
require_once '../../../config/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    $rack_id = $_GET['rack_id'] ?? '';
    
    // Get network assets that are not assigned to any rack (or assigned to the current rack)
    $stmt = $pdo->prepare("
        SELECT 
            a.id, a.asset_tag, a.name, a.brand, a.model,
            na.ip_address, na.last_ping_status, na.rack_id,
            at.name as asset_type
        FROM assets a
        JOIN network_assets na ON a.id = na.asset_id
        LEFT JOIN asset_types at ON a.type_id = at.id
        WHERE a.is_it_assets = 1 
        AND a.deleted_at IS NULL
        AND a.status = 'Active'
        AND (na.rack_id IS NULL OR na.rack_id = ?)
        AND na.is_core_switch = 0
        ORDER BY a.name
    ");
    $stmt->execute([$rack_id]);
    $assets = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($assets);
    
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
<?php
// assets-management/it-dashboard/ajax/get-available-assets.php
session_start();
require_once '../../../config/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

try {
    $rack_id = $_GET['rack_id'] ?? '';
    
    if (empty($rack_id)) {
        echo json_encode(['error' => 'Rack ID is required']);
        exit;
    }

    $pdo = getDatabaseConnection();

    // Get available IT assets that can be assigned to racks
    $stmt = $pdo->prepare("
        SELECT 
            a.id,
            a.name,
            a.asset_tag,
            a.brand,
            a.model,
            na.ip_address,
            na.mac_address,
            na.last_ping_status,
            na.rack_id,
            at.name as asset_type
        FROM assets a
        LEFT JOIN asset_types at ON a.type_id = at.id
        LEFT JOIN network_assets na ON a.id = na.asset_id
        WHERE a.is_it_assets = 1
        AND a.status = 'Active'
        AND a.deleted_at IS NULL
        AND (na.is_core_switch = 0 OR na.is_core_switch IS NULL)
        ORDER BY a.name ASC
    ");
    
    $stmt->execute();
    $assets = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($assets);

} catch (Exception $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
