<?php
/**
 * AJAX endpoint to check for order count changes
 * Returns current counts for smart refresh
 */
header('Content-Type: application/json');

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../includes/core/auth.php';
require_once __DIR__ . '/../../../includes/permissions.php';

// Check permission
if (!hasPermission('kitchen.access') && !hasPermission('dietary.manage') && !hasPermission('admin.access')) {
    echo json_encode(['error' => 'Access denied']);
    exit;
}

$filter_date = $_GET['date'] ?? date('Y-m-d');

try {
    $pdo = getDatabaseConnection();
    
    // Get status counts
    $stmt = $pdo->prepare("
        SELECT preparation_status, COUNT(*) as count 
        FROM diet_orders 
        WHERE order_date = ? 
        GROUP BY preparation_status
    ");
    $stmt->execute([$filter_date]);
    
    $counts = [
        'Pending' => 0,
        'Prepared' => 0,
        'Delivered' => 0,
        'Cancelled' => 0,
        'total' => 0
    ];
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $counts[$row['preparation_status']] = (int)$row['count'];
        $counts['total'] += (int)$row['count'];
    }
    
    echo json_encode([
        'success' => true,
        'counts' => $counts,
        'timestamp' => time()
    ]);
    
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
