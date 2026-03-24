<?php
/**
 * Delete Asset (Soft Delete)
 * /resource-management/fixed-assets/delete.php
 */
include '../../includes/initial.php';

try {
    $pdo = getDatabaseConnection();
} catch (PDOException $e) {
    $_SESSION['error_message'] = "Database connection failed";
    header("Location: " . url('resource-management/fixed-assets/'));
    exit;
}

$id = $_POST['id'] ?? $_GET['id'] ?? null;

if (!$id) {
    header("Location: " . url('resource-management/fixed-assets/'));
    exit;
}

try {
    // Get item code before deleting
    $stmt = $pdo->prepare("SELECT item_code FROM product_items WHERE id = ?");
    $stmt->execute([$id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$item) {
        $_SESSION['error_message'] = "Asset not found";
        header("Location: " . url('resource-management/fixed-assets/'));
        exit;
    }
    
    // Soft delete
    $stmt = $pdo->prepare("UPDATE product_items SET deleted_at = NOW() WHERE id = ?");
    $stmt->execute([$id]);
    
    $_SESSION['success_message'] = "Asset <strong>{$item['item_code']}</strong> deleted successfully!";
} catch (PDOException $e) {
    $_SESSION['error_message'] = "Error deleting asset: " . $e->getMessage();
}

header("Location: " . url('resource-management/fixed-assets/'));
exit;
