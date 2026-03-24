<?php
/**
 * Final cleanup of Resource Management menu
 */
require_once __DIR__ . '/../config/database.php';
$pdo = getDatabaseConnection();

echo "Final Resource Management menu cleanup...\n";

// Get resource management ID
$rm = $pdo->query("SELECT id FROM menu_items WHERE name = 'resource_management'")->fetch();
$rm_id = $rm['id'];

// Delete all existing submenus
$pdo->exec("DELETE FROM menu_items WHERE parent_id = $rm_id");
echo "Cleared old menu items.\n";

// Insert fresh menu items
$menus = [
    ['rm_dashboard', 'Dashboard', 'resource-management/dashboard/', 'fas fa-tachometer-alt', 1],
    ['rm_categories', 'Categories', 'resource-management/categories/', 'fas fa-folder-tree', 2],
    ['rm_brands', 'Brands', 'resource-management/brands/', 'fas fa-copyright', 3],
    ['rm_products', 'Products', 'resource-management/products/', 'fas fa-box', 4],
    ['rm_items', 'Assets/Items', 'resource-management/items/', 'fas fa-barcode', 5],
    ['rm_calibrations', 'Calibrations', 'resource-management/calibrations/', 'fas fa-microscope', 6],
    ['rm_maintenance', 'Maintenance', 'resource-management/maintenance/', 'fas fa-wrench', 7],
    ['rm_loans', 'Loans', 'resource-management/loans/', 'fas fa-handshake', 8],
    ['rm_transfers', 'Transfers', 'resource-management/transfers/', 'fas fa-exchange-alt', 9],
    ['rm_breakdowns', 'Breakdowns', 'resource-management/breakdowns/', 'fas fa-exclamation-triangle', 10]
];

$stmt = $pdo->prepare("INSERT INTO menu_items (name, display_name, url, icon, parent_id, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");

foreach ($menus as $m) {
    $stmt->execute([$m[0], $m[1], $m[2], $m[3], $rm_id, $m[4]]);
    echo "✓ Added: {$m[1]}\n";
}

echo "\nFinal menu structure:\n";
$stmt = $pdo->prepare("SELECT * FROM menu_items WHERE parent_id = ? ORDER BY sort_order");
$stmt->execute([$rm_id]);
foreach ($stmt->fetchAll() as $m) {
    echo "  [{$m['sort_order']}] {$m['display_name']} -> {$m['url']}\n";
}

echo "\n✓ Menu setup complete!\n";
