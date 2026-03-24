<?php
/**
 * Add Occupancy Status Menu Item to Accommodation Management
 * Run this script once to add Occupancy Status to the sidebar menu
 */
require_once __DIR__ . '/../config/database.php';

try {
    $pdo = getDatabaseConnection();
    
    // First, find the Accommodation Management parent menu
    $stmt = $pdo->query("
        SELECT id, name, display_name FROM menu_items 
        WHERE name LIKE '%accommodation%' 
        AND parent_id IS NULL 
        ORDER BY id
    ");
    $parents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Found parent menus:\n";
    print_r($parents);
    
    if (empty($parents)) {
        echo "\nNo accommodation parent menu found. Creating one...\n";
        
        // Get the highest sort order
        $stmt = $pdo->query("SELECT MAX(sort_order) as max_sort FROM menu_items WHERE parent_id IS NULL");
        $maxSort = $stmt->fetchColumn() ?? 0;
        
        $stmt = $pdo->prepare("
            INSERT INTO menu_items (name, display_name, url, icon, parent_id, sort_order, permission_required, is_active, module) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 1, 'accommodation')
        ");
        $stmt->execute(['accommodation_management', 'Accommodation', '#', 'fas fa-hotel', null, $maxSort + 1, 'accommodation.view']);
        $parentId = $pdo->lastInsertId();
        echo "Created parent menu 'Accommodation' with ID: $parentId\n";
    } else {
        $parentId = $parents[0]['id'];
        echo "\nUsing existing parent menu '{$parents[0]['display_name']}' with ID: $parentId\n";
    }
    
    // List existing sub-menu items under accommodation
    $stmt = $pdo->prepare("SELECT id, name, display_name, url, sort_order FROM menu_items WHERE parent_id = ? ORDER BY sort_order");
    $stmt->execute([$parentId]);
    $existingItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "\nExisting sub-menu items:\n";
    print_r($existingItems);
    
    // Check if Occupancy Status already exists
    $stmt = $pdo->prepare("SELECT id FROM menu_items WHERE name = 'occupancy_status'");
    $stmt->execute();
    $existing = $stmt->fetch();
    
    if ($existing) {
        echo "\nOccupancy Status menu item already exists with ID: {$existing['id']}\n";
        
        // Update to ensure it's correct
        $stmt = $pdo->prepare("
            UPDATE menu_items 
            SET display_name = ?, url = ?, icon = ?, parent_id = ?, is_active = 1, module = 'accommodation'
            WHERE name = 'occupancy_status'
        ");
        $stmt->execute(['Occupancy Status', 'accommodation-management/occupancy-status.php', 'fas fa-chart-bar', $parentId]);
        echo "Updated Occupancy Status menu item.\n";
    } else {
        // Get the highest sort order for sub-items
        $stmt = $pdo->prepare("SELECT MAX(sort_order) as max_sort FROM menu_items WHERE parent_id = ?");
        $stmt->execute([$parentId]);
        $maxSort = $stmt->fetchColumn() ?? 0;
        
        $stmt = $pdo->prepare("
            INSERT INTO menu_items (name, display_name, url, icon, parent_id, sort_order, permission_required, is_active, module) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 1, 'accommodation')
        ");
        $stmt->execute([
            'occupancy_status', 
            'Occupancy Status', 
            'accommodation-management/occupancy-status.php', 
            'fas fa-chart-bar', 
            $parentId, 
            $maxSort + 1, 
            'accommodation.view_occupancy'
        ]);
        $newId = $pdo->lastInsertId();
        echo "\nCreated Occupancy Status menu item with ID: $newId\n";
    }
    
    // Clear menu cache for all users
    echo "\nClearing menu cache...\n";
    $stmt = $pdo->query("UPDATE users SET updated_at = NOW()");
    
    echo "\nDone! Please log out and log back in to see the new menu item.\n";
    echo "Or clear your session to refresh the menu.\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}
