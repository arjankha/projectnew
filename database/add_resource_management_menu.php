<?php
require_once __DIR__ . '/../config/database.php';
$pdo = getDatabaseConnection();

echo "Adding Resource Management menu items...\n";
echo str_repeat('=', 60) . "\n";

// Get Admin menu ID
$stmt = $pdo->query("SELECT id FROM menu_items WHERE name = 'Admin' AND parent_id IS NULL LIMIT 1");
$admin_menu = $stmt->fetch();
$admin_parent_id = $admin_menu ? $admin_menu['id'] : null;

// Insert Resource Management parent menu
try {
    $stmt = $pdo->prepare("INSERT INTO menu_items (name, display_name, url, icon, parent_id, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
    $stmt->execute(['resource_management', 'Resource Management', 'resource-management/', 'fas fa-boxes', $admin_parent_id, 80]);
    $resource_mgmt_id = $pdo->lastInsertId();
    echo "✓ Added: Resource Management menu\n";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate') !== false) {
        $stmt = $pdo->query("SELECT id FROM menu_items WHERE name = 'resource_management'");
        $resource_mgmt_id = $stmt->fetchColumn();
        echo "- Resource Management menu already exists\n";
    } else {
        die("Error: " . $e->getMessage() . "\n");
    }
}

// Insert submenus
$submenus = [
    ['categories', 'Categories', 'resource-management/categories/', 'fas fa-folder-tree', 1],
    ['brands', 'Brands', 'resource-management/brands/', 'fas fa-copyright', 2],
    ['products', 'Products', 'resource-management/products/', 'fas fa-box', 3],
    ['assets', 'Assets/Items', 'resource-management/items/', 'fas fa-barcode', 4]
];

foreach ($submenus as $menu) {
    try {
        $stmt = $pdo->prepare("INSERT INTO menu_items (name, display_name, url, icon, parent_id, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
        $stmt->execute([$menu[0], $menu[1], $menu[2], $menu[3], $resource_mgmt_id, $menu[4]]);
        echo "  ✓ Added: {$menu[1]}\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate') !== false) {
            echo "  - {$menu[1]} already exists\n";
        } else {
            echo "  ✗ Error adding {$menu[1]}: " . $e->getMessage() . "\n";
        }
    }
}

echo "\n" . str_repeat('=', 60) . "\n";
echo "✓ Menu setup complete!\n";
echo "✓ Module is now accessible from sidebar\n";
echo str_repeat('=', 60) . "\n";
