<?php
/**
 * Add App Management Menu Item
 * Run this script once to add App Management to the sidebar menu
 */
require_once __DIR__ . '/../config/database.php';

try {
    $pdo = getDatabaseConnection();
    
    // First, find an appropriate parent menu (Settings, System, etc.)
    $stmt = $pdo->query("
        SELECT id, name FROM menu_items 
        WHERE name IN ('system_settings', 'administration', 'settings', 'system', 'admin_settings') 
        AND parent_id IS NULL 
        LIMIT 1
    ");
    $parent = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $parentId = $parent ? $parent['id'] : null;
    
    // If no suitable parent exists, create one
    if (!$parentId) {
        // Get the highest sort order
        $stmt = $pdo->query("SELECT MAX(sort_order) as max_sort FROM menu_items WHERE parent_id IS NULL");
        $maxSort = $stmt->fetchColumn() ?? 0;
        
        $stmt = $pdo->prepare("
            INSERT INTO menu_items (name, display_name, url, icon, parent_id, sort_order, permission_required, is_active, module) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 1, 'system')
        ");
        $stmt->execute(['system_settings', 'System Settings', '#', 'fas fa-cogs', null, $maxSort + 1, 'manage_settings']);
        $parentId = $pdo->lastInsertId();
        echo "Created parent menu 'System Settings' with ID: $parentId\n";
    } else {
        echo "Using existing parent menu '{$parent['name']}' with ID: $parentId\n";
    }
    
    // Check if App Management already exists
    $stmt = $pdo->prepare("SELECT id FROM menu_items WHERE name = 'app_management'");
    $stmt->execute();
    $existing = $stmt->fetch();
    
    if ($existing) {
        // Update existing entry
        $stmt = $pdo->prepare("
            UPDATE menu_items 
            SET display_name = ?, url = ?, icon = ?, parent_id = ?, is_active = 1, module = 'system'
            WHERE name = 'app_management'
        ");
        $stmt->execute(['App Management', 'admin/app-management/', 'fas fa-mobile-alt', $parentId]);
        echo "Updated existing App Management menu item\n";
    } else {
        // Get sort order for new item
        $stmt = $pdo->prepare("SELECT MAX(sort_order) as max_sort FROM menu_items WHERE parent_id = ?");
        $stmt->execute([$parentId]);
        $maxSort = $stmt->fetchColumn() ?? 0;
        
        // Insert new menu item
        $stmt = $pdo->prepare("
            INSERT INTO menu_items (name, display_name, url, icon, parent_id, sort_order, permission_required, is_active, module) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 1, 'system')
        ");
        $stmt->execute([
            'app_management',
            'App Management', 
            'admin/app-management/', 
            'fas fa-mobile-alt', 
            $parentId,
            $maxSort + 1,
            'manage_settings'
        ]);
        echo "Created new App Management menu item\n";
    }
    
    // Ensure manage_settings permission exists
    $stmt = $pdo->query("SELECT id FROM permissions WHERE name = 'manage_settings'");
    $permission = $stmt->fetch();
    
    if (!$permission) {
        $stmt = $pdo->prepare("INSERT INTO permissions (name, display_name, description, module) VALUES (?, ?, ?, 'system')");
        $stmt->execute(['manage_settings', 'Manage Settings', 'Access to system settings and app management']);
        echo "Created 'manage_settings' permission\n";
    }
    
    echo "\n✅ App Management menu has been added successfully!\n";
    echo "You may need to clear your browser cache or log out and log back in to see the changes.\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
