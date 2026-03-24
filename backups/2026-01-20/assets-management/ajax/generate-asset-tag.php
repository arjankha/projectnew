<?php
// assets-management/ajax/generate-asset-tag.php
session_start();
require_once '../../config/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $category_id = $_GET['category_id'] ?? '';
    $department_id = $_GET['department_id'] ?? '';
    
    if (empty($category_id) || empty($department_id)) {
        echo json_encode(['success' => false, 'message' => 'Category ID and Department ID are required']);
        exit;
    }
    
    $pdo = getDatabaseConnection();
    
    // Get asset prefix from system_settings (already includes dash)
    $prefix_stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'asset_prefix'");
    $prefix_stmt->execute();
    $asset_prefix = $prefix_stmt->fetchColumn() ?: 'AS-';
    
    // Get department short_name
    $dept_stmt = $pdo->prepare("SELECT short_name FROM departments WHERE id = ?");
    $dept_stmt->execute([$department_id]);
    $dept_short = $dept_stmt->fetchColumn() ?: 'DEPT';
    
    // Get category name for category code
    $cat_stmt = $pdo->prepare("SELECT name FROM asset_categories WHERE id = ?");
    $cat_stmt->execute([$category_id]);
    $category_name = $cat_stmt->fetchColumn() ?: 'CAT';
    $category_code = strtoupper(substr($category_name, 0, 3));
    
    // Get the next asset number
    $count_stmt = $pdo->prepare("
        SELECT COUNT(*) + 1 as next_number 
        FROM assets 
        WHERE category_id = ? AND department_id = ? AND deleted_at IS NULL
    ");
    $count_stmt->execute([$category_id, $department_id]);
    $next_number = $count_stmt->fetchColumn();
    
    // Generate asset tag: PREFIX + DEPT_SHORT + - + CATEGORY_CODE + - + NUMBER
    $asset_tag = $asset_prefix . strtoupper($dept_short) . '-' . $category_code . '-' . sprintf('%03d', $next_number);
    
    // Check if this asset tag already exists
    $check_stmt = $pdo->prepare("SELECT id FROM assets WHERE asset_tag = ? AND deleted_at IS NULL");
    $check_stmt->execute([$asset_tag]);
    
    // If exists, increment the number until we find a unique one
    while ($check_stmt->fetch()) {
        $next_number++;
        $asset_tag = $asset_prefix . strtoupper($dept_short) . '-' . $category_code . '-' . sprintf('%03d', $next_number);
        $check_stmt = $pdo->prepare("SELECT id FROM assets WHERE asset_tag = ? AND deleted_at IS NULL");
        $check_stmt->execute([$asset_tag]);
    }
    
    echo json_encode([
        'success' => true,
        'asset_tag' => $asset_tag
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>