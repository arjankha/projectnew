<?php
/**
 * Generate Item Code for Assets
 * Uses unified product_items table
 */
session_start();
require_once '../../config/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $is_medical = isset($_GET['is_medical']) ? (int)$_GET['is_medical'] : 0;
    $is_it = isset($_GET['is_it']) ? (int)$_GET['is_it'] : 0;
    
    $pdo = getDatabaseConnection();
    
    // Determine prefix based on asset type
    if ($is_medical) {
        $prefix = 'MED-';
        $count_stmt = $pdo->prepare("SELECT MAX(CAST(SUBSTRING(item_code, 5) AS UNSIGNED)) as max_num FROM product_items WHERE item_code LIKE 'MED-%' AND deleted_at IS NULL");
    } elseif ($is_it) {
        $prefix = 'IT-';
        $count_stmt = $pdo->prepare("SELECT MAX(CAST(SUBSTRING(item_code, 4) AS UNSIGNED)) as max_num FROM product_items WHERE item_code LIKE 'IT-%' AND deleted_at IS NULL");
    } else {
        $prefix = 'AST-';
        $count_stmt = $pdo->prepare("SELECT MAX(CAST(SUBSTRING(item_code, 5) AS UNSIGNED)) as max_num FROM product_items WHERE item_code LIKE 'AST-%' AND deleted_at IS NULL");
    }
    
    $count_stmt->execute();
    $max_num = $count_stmt->fetchColumn() ?: 0;
    $next_number = $max_num + 1;
    
    // Generate item code
    $item_code = $prefix . sprintf('%04d', $next_number);
    
    // Check if this item code already exists and increment if needed
    $check_stmt = $pdo->prepare("SELECT id FROM product_items WHERE item_code = ? AND deleted_at IS NULL");
    $check_stmt->execute([$item_code]);
    
    while ($check_stmt->fetch()) {
        $next_number++;
        $item_code = $prefix . sprintf('%04d', $next_number);
        $check_stmt = $pdo->prepare("SELECT id FROM product_items WHERE item_code = ? AND deleted_at IS NULL");
        $check_stmt->execute([$item_code]);
    }
    
    echo json_encode([
        'success' => true, 
        'item_code' => $item_code,
        'prefix' => $prefix,
        'number' => $next_number
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Error generating item code: ' . $e->getMessage()
    ]);
}
