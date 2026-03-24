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

// Check if user has menu create permission
if (!$permissionManager->hasPermission($_SESSION['user_id'], 'admin_menu.create')) {
    http_response_code(403);
    include '../../403.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $name = trim($_POST['name']);
        $display_name = trim($_POST['display_name']);
        $url = trim($_POST['url']) ?: '#';
        $icon = trim($_POST['icon']) ?: null;
        $parent_id = $_POST['parent_id'] ?: null;
        $sort_order = intval($_POST['sort_order']);
        $permission_required = trim($_POST['permission_required']) ?: null;
        $module = trim($_POST['module']) ?: null;
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        // Validate required fields
        if (empty($name) || empty($display_name)) {
            throw new Exception('Name and Display Name are required.');
        }
        
        // Check if name already exists
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM menu_items WHERE name = ?");
        $stmt->execute([$name]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception('Menu item name already exists.');
        }
        
        // Insert new menu item
        $stmt = $pdo->prepare("
            INSERT INTO menu_items 
            (name, display_name, url, icon, parent_id, sort_order, permission_required, is_active, module, created_at, updated_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
        ");
        
        $stmt->execute([
            $name,
            $display_name,
            $url,
            $icon,
            $parent_id,
            $sort_order,
            $permission_required,
            $is_active,
            $module
        ]);
        
        $_SESSION['success_message'] = 'Menu item added successfully.';
        header('Location: index.php');
        exit;
        
    } catch (Exception $e) {
        $_SESSION['error_message'] = 'Error adding menu item: ' . $e->getMessage();
        header('Location: index.php');
        exit;
    }
} else {
    // Redirect if not POST request
    header('Location: index.php');
    exit;
}
?>
