<?php
/**
 * AJAX: Get item data for edit modal
 */
require_once '../../../config/database.php';
header('Content-Type: application/json');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    echo json_encode(['success' => false, 'error' => 'Invalid ID']);
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    $stmt = $pdo->prepare("
        SELECT pi.*, p.name as product_name
        FROM product_items pi
        LEFT JOIN products p ON pi.product_id = p.id
        WHERE pi.id = ? AND pi.deleted_at IS NULL
    ");
    $stmt->execute([$id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$item) {
        echo json_encode(['success' => false, 'error' => 'Item not found']);
        exit;
    }
    
    echo json_encode(['success' => true, 'data' => $item]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
