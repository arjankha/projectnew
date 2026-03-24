<?php
require_once __DIR__ . '/../config/database.php';
$pdo = getDatabaseConnection();

echo "Moving vendor/supplier fields to product_items table...\n";
echo str_repeat("=", 60) . "\n";

// Remove from products table
echo "\nRemoving from products table:\n";
try {
    $pdo->exec('ALTER TABLE products DROP FOREIGN KEY products_ibfk_3');
    echo "✓ Dropped vendor FK from products\n";
} catch (Exception $e) {
    echo "- FK already removed or doesn't exist\n";
}

try {
    $pdo->exec('ALTER TABLE products DROP FOREIGN KEY products_ibfk_4');
    echo "✓ Dropped supplier FK from products\n";
} catch (Exception $e) {
    echo "- FK already removed or doesn't exist\n";
}

try {
    $pdo->exec('ALTER TABLE products DROP COLUMN vendor_id');
    echo "✓ Removed vendor_id from products\n";
} catch (Exception $e) {
    echo "- vendor_id already removed\n";
}

try {
    $pdo->exec('ALTER TABLE products DROP COLUMN supplier_id');
    echo "✓ Removed supplier_id from products\n";
} catch (Exception $e) {
    echo "- supplier_id already removed\n";
}

// Add to product_items table
echo "\nAdding to product_items table:\n";
try {
    $pdo->exec('ALTER TABLE product_items ADD COLUMN vendor_id INT NULL AFTER product_id');
    $pdo->exec('ALTER TABLE product_items ADD FOREIGN KEY (vendor_id) REFERENCES companies(id) ON DELETE SET NULL');
    echo "✓ Added vendor_id to product_items\n";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate') !== false) {
        echo "- vendor_id already exists in product_items\n";
    } else {
        echo "Error: " . $e->getMessage() . "\n";
    }
}

try {
    $pdo->exec('ALTER TABLE product_items ADD COLUMN supplier_id INT NULL AFTER vendor_id');
    $pdo->exec('ALTER TABLE product_items ADD FOREIGN KEY (supplier_id) REFERENCES companies(id) ON DELETE SET NULL');
    echo "✓ Added supplier_id to product_items\n";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate') !== false) {
        echo "- supplier_id already exists in product_items\n";
    } else {
        echo "Error: " . $e->getMessage() . "\n";
    }
}

echo "\n" . str_repeat("=", 60) . "\n";
echo "✓ Done! Vendor/Supplier are now in product_items (individual purchases)\n";
echo str_repeat("=", 60) . "\n";
