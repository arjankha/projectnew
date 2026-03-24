<?php
/**
 * Update Resource Management menu with all pages
 */
require_once __DIR__ . '/../config/database.php';
$pdo = getDatabaseConnection();

echo "Updating Resource Management menu...\n";
echo str_repeat('=', 60) . "\n\n";

// Get Resource Management parent menu
$stmt = $pdo->query("SELECT id FROM menu_items WHERE name = 'resource_management'");
$parent = $stmt->fetch();

if (!$parent) {
    // Create parent menu
    $admin = $pdo->query("SELECT id FROM menu_items WHERE name = 'admin' AND parent_id IS NULL")->fetch();
    $pdo->prepare("INSERT INTO menu_items (name, display_name, url, icon, parent_id, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)")
        ->execute(['resource_management', 'Resource Management', 'resource-management/', 'fas fa-boxes', $admin['id'] ?? null, 80]);
    $resource_mgmt_id = $pdo->lastInsertId();
    echo "✓ Created Resource Management parent menu\n";
} else {
    $resource_mgmt_id = $parent['id'];
    echo "- Resource Management parent exists (ID: $resource_mgmt_id)\n";
}

// Define all submenus
$submenus = [
    ['dashboard', 'Dashboard', 'resource-management/dashboard/', 'fas fa-tachometer-alt', 1],
    ['categories', 'Categories', 'resource-management/categories/', 'fas fa-folder-tree', 2],
    ['brands', 'Brands', 'resource-management/brands/', 'fas fa-copyright', 3],
    ['products', 'Products', 'resource-management/products/', 'fas fa-box', 4],
    ['items', 'Assets/Items', 'resource-management/items/', 'fas fa-barcode', 5],
    ['calibrations', 'Calibrations', 'resource-management/calibrations/', 'fas fa-microscope', 6],
    ['maintenance', 'Maintenance', 'resource-management/maintenance/', 'fas fa-wrench', 7],
    ['loans', 'Loans', 'resource-management/loans/', 'fas fa-handshake', 8],
    ['transfers', 'Transfers', 'resource-management/transfers/', 'fas fa-exchange-alt', 9],
    ['breakdowns', 'Breakdowns', 'resource-management/breakdowns/', 'fas fa-exclamation-triangle', 10]
];

foreach ($submenus as $menu) {
    try {
        // Check if exists
        $check = $pdo->prepare("SELECT id FROM menu_items WHERE name = ? AND parent_id = ?");
        $check->execute([$menu[0], $resource_mgmt_id]);
        
        if ($check->fetch()) {
            // Update sort order
            $pdo->prepare("UPDATE menu_items SET display_name = ?, url = ?, icon = ?, sort_order = ? WHERE name = ? AND parent_id = ?")
                ->execute([$menu[1], $menu[2], $menu[3], $menu[4], $menu[0], $resource_mgmt_id]);
            echo "  - Updated: {$menu[1]}\n";
        } else {
            // Insert new
            $pdo->prepare("INSERT INTO menu_items (name, display_name, url, icon, parent_id, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)")
                ->execute([$menu[0], $menu[1], $menu[2], $menu[3], $resource_mgmt_id, $menu[4]]);
            echo "  ✓ Added: {$menu[1]}\n";
        }
    } catch (PDOException $e) {
        echo "  ✗ Error with {$menu[1]}: " . $e->getMessage() . "\n";
    }
}

echo "\n" . str_repeat('=', 60) . "\n";
echo "✓ Menu update complete!\n";
echo str_repeat('=', 60) . "\n";

// Show final menu structure
echo "\nFinal menu structure:\n";
$stmt = $pdo->prepare("SELECT * FROM menu_items WHERE parent_id = ? ORDER BY sort_order");
$stmt->execute([$resource_mgmt_id]);
$menus = $stmt->fetchAll();
foreach ($menus as $m) {
    echo "  [{$m['sort_order']}] {$m['display_name']} -> {$m['url']}\n";
}
