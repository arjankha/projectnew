<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/core/helpers.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../auth/login.php');
    exit;
}

// Check permission for menu management
require_once '../classes/PermissionManager.php';
$pdo = getDatabaseConnection();
$permissionManager = new PermissionManager($pdo);

// Check if user has menu delete permission
if (!$permissionManager->hasPermission($_SESSION['user_id'], 'admin_menu.delete')) {
    http_response_code(403);
    include '../../403.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $id = intval($_POST['id']);
        
        if (empty($id)) {
            throw new Exception('Menu item ID is required.');
        }
        
        // Check if menu item exists
        $stmt = $pdo->prepare("SELECT name, display_name FROM menu_items WHERE id = ?");
        $stmt->execute([$id]);
        $menuItem = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$menuItem) {
            throw new Exception('Menu item not found.');
        }
        
        // Check if menu item has children
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM menu_items WHERE parent_id = ?");
        $stmt->execute([$id]);
        $childCount = $stmt->fetchColumn();
        
        if ($childCount > 0) {
            throw new Exception('Cannot delete menu item that has child items. Please delete child items first.');
        }
        
        // Delete the menu item
        $stmt = $pdo->prepare("DELETE FROM menu_items WHERE id = ?");
        $stmt->execute([$id]);
        
        $_SESSION['success_message'] = 'Menu item "' . $menuItem['display_name'] . '" deleted successfully.';
        
    } catch (Exception $e) {
        $_SESSION['error_message'] = 'Error deleting menu item: ' . $e->getMessage();
    }
} else {
    $_SESSION['error_message'] = 'Invalid request method.';
}

header('Location: index.php');
exit;
?>
