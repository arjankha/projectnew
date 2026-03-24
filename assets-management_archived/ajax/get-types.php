<?php
// assets-management/ajax/get-types.php
session_start();
require_once '../../config/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $category_id = $_GET['category_id'] ?? '';
    
    if (empty($category_id)) {
        echo json_encode(['success' => false, 'message' => 'Category ID is required']);
        exit;
    }
    
    $pdo = getDatabaseConnection();
    
    // Get asset types for the selected category
    $stmt = $pdo->prepare("
        SELECT id, name, description 
        FROM asset_types 
        WHERE category_id = ? AND is_active = 1 AND deleted_at IS NULL 
        ORDER BY sort_order ASC, name ASC
    ");
    $stmt->execute([$category_id]);
    $types = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $types
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>