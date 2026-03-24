<?php
// assets-management/categories/delete-type.php
session_start();
require_once '../../config/config.php';

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error_message'] = 'Invalid request method';
    header('Location: index.php');
    exit;
}

$type_id = $_POST['type_id'] ?? '';

if (empty($type_id)) {
    $_SESSION['error_message'] = 'Type ID is required';
    header('Location: index.php');
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Get type and category info
    $check_stmt = $pdo->prepare("
        SELECT at.name, at.category_id, ac.name as category_name 
        FROM asset_types at
        JOIN asset_categories ac ON at.category_id = ac.id
        WHERE at.id = ? AND at.deleted_at IS NULL
    ");
    $check_stmt->execute([$type_id]);
    $type = $check_stmt->fetch();
    
    if (!$type) {
        $_SESSION['error_message'] = 'Asset type not found';
        header('Location: index.php');
        exit;
    }
    
    // Check if type has assets (if assets table exists)
    try {
        $asset_check = $pdo->prepare("SELECT COUNT(*) FROM assets WHERE type_id = ? AND deleted_at IS NULL");
        $asset_check->execute([$type_id]);
        $asset_count = $asset_check->fetchColumn();
        
        if ($asset_count > 0) {
            $_SESSION['error_message'] = "Cannot delete type '{$type['name']}' because it has {$asset_count} assets. Please move or delete the assets first.";
            header('Location: types.php?category_id=' . $type['category_id']);
            exit;
        }
    } catch (Exception $e) {
        // Assets table might not exist yet, continue with deletion
    }
    
    // Soft delete the type
    $delete_stmt = $pdo->prepare("
        UPDATE asset_types 
        SET deleted_at = NOW() 
        WHERE id = ? AND deleted_at IS NULL
    ");
    $delete_stmt->execute([$type_id]);
    
    if ($delete_stmt->rowCount() > 0) {
        $_SESSION['success_message'] = "Asset type '{$type['name']}' has been deleted successfully";
    } else {
        $_SESSION['error_message'] = 'Failed to delete asset type';
    }
    
    // Redirect back to types page
    header('Location: types.php?category_id=' . $type['category_id']);
    exit;
    
} catch (Exception $e) {
    $_SESSION['error_message'] = 'Error deleting asset type: ' . $e->getMessage();
    header('Location: index.php');
    exit;
}
?>