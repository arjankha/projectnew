<?php
// assets-management/categories/delete-category.php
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

$category_id = $_POST['category_id'] ?? '';

if (empty($category_id)) {
    $_SESSION['error_message'] = 'Category ID is required';
    header('Location: index.php');
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Check if category exists
    $check_stmt = $pdo->prepare("SELECT name FROM asset_categories WHERE id = ? AND deleted_at IS NULL");
    $check_stmt->execute([$category_id]);
    $category = $check_stmt->fetch();
    
    if (!$category) {
        $_SESSION['error_message'] = 'Category not found';
        header('Location: index.php');
        exit;
    }
    
    // Check if category has assets (if assets table exists)
    try {
        $asset_check = $pdo->prepare("SELECT COUNT(*) FROM assets WHERE category_id = ? AND deleted_at IS NULL");
        $asset_check->execute([$category_id]);
        $asset_count = $asset_check->fetchColumn();
        
        if ($asset_count > 0) {
            $_SESSION['error_message'] = "Cannot delete category '{$category['name']}' because it has {$asset_count} assets. Please move or delete the assets first.";
            header('Location: index.php');
            exit;
        }
    } catch (Exception $e) {
        // Assets table might not exist yet, continue with deletion
    }
    
    // Start transaction
    $pdo->beginTransaction();
    
    try {
        // Soft delete all types in this category
        $delete_types_stmt = $pdo->prepare("
            UPDATE asset_types 
            SET deleted_at = NOW() 
            WHERE category_id = ? AND deleted_at IS NULL
        ");
        $delete_types_stmt->execute([$category_id]);
        
        // Soft delete the category
        $delete_category_stmt = $pdo->prepare("
            UPDATE asset_categories 
            SET deleted_at = NOW() 
            WHERE id = ? AND deleted_at IS NULL
        ");
        $delete_category_stmt->execute([$category_id]);
        
        if ($delete_category_stmt->rowCount() > 0) {
            $pdo->commit();
            $_SESSION['success_message'] = "Category '{$category['name']}' and its types have been deleted successfully";
        } else {
            $pdo->rollback();
            $_SESSION['error_message'] = 'Failed to delete category';
        }
        
    } catch (Exception $e) {
        $pdo->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    $_SESSION['error_message'] = 'Error deleting category: ' . $e->getMessage();
}

header('Location: index.php');
exit;
?>