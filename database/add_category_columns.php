<?php
require_once __DIR__ . '/../config/database.php';

$pdo = getDatabaseConnection();

// Add new columns
$columns = [
    'requires_amc' => 'TINYINT(1) NOT NULL DEFAULT 0 COMMENT "Requires AMC"',
    'is_inventory' => 'TINYINT(1) NOT NULL DEFAULT 1 COMMENT "Is Inventory Item"',
    'is_consumable' => 'TINYINT(1) NOT NULL DEFAULT 0 COMMENT "Is Consumable"',
    'requires_calibration' => 'TINYINT(1) NOT NULL DEFAULT 0 COMMENT "Requires Calibration"',
    'requires_warranty' => 'TINYINT(1) NOT NULL DEFAULT 0 COMMENT "Requires Warranty"',
    'depreciable' => 'TINYINT(1) NOT NULL DEFAULT 1 COMMENT "Is Depreciable"'
];

echo "Adding columns to product_categories...\n";
foreach ($columns as $col => $def) {
    try {
        $pdo->exec("ALTER TABLE product_categories ADD COLUMN $col $def");
        echo "✓ Added: $col\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column') !== false) {
            echo "- Already exists: $col\n";
        } else {
            echo "✗ Error adding $col: " . $e->getMessage() . "\n";
        }
    }
}

echo "\n" . str_repeat("=", 60) . "\n";
echo "Inserting sample categories...\n";
echo str_repeat("=", 60) . "\n\n";

// Sample categories with different configurations
$categories = [
    // Medical Equipment - Top Level
    [
        'parent_id' => null,
        'name' => 'Medical Equipment',
        'description' => 'Medical diagnostic and treatment equipment',
        'icon' => 'fas fa-heartbeat',
        'color' => '#dc3545',
        'is_medical' => 1,
        'is_it' => 0,
        'is_fixed_asset' => 1,
        'requires_amc' => 1,
        'is_inventory' => 1,
        'is_consumable' => 0,
        'requires_calibration' => 1,
        'requires_warranty' => 1,
        'depreciable' => 1
    ],
    // IT Equipment - Top Level
    [
        'parent_id' => null,
        'name' => 'IT Equipment',
        'description' => 'Information technology hardware and devices',
        'icon' => 'fas fa-laptop',
        'color' => '#0dcaf0',
        'is_medical' => 0,
        'is_it' => 1,
        'is_fixed_asset' => 1,
        'requires_amc' => 1,
        'is_inventory' => 1,
        'is_consumable' => 0,
        'requires_calibration' => 0,
        'requires_warranty' => 1,
        'depreciable' => 1
    ],
    // Medical Consumables - Top Level
    [
        'parent_id' => null,
        'name' => 'Medical Consumables',
        'description' => 'Single-use medical supplies and consumables',
        'icon' => 'fas fa-syringe',
        'color' => '#20c997',
        'is_medical' => 1,
        'is_it' => 0,
        'is_fixed_asset' => 0,
        'requires_amc' => 0,
        'is_inventory' => 1,
        'is_consumable' => 1,
        'requires_calibration' => 0,
        'requires_warranty' => 0,
        'depreciable' => 0
    ],
    // Furniture & Fixtures - Top Level
    [
        'parent_id' => null,
        'name' => 'Furniture & Fixtures',
        'description' => 'Office and medical furniture',
        'icon' => 'fas fa-couch',
        'color' => '#6c757d',
        'is_medical' => 0,
        'is_it' => 0,
        'is_fixed_asset' => 1,
        'requires_amc' => 0,
        'is_inventory' => 1,
        'is_consumable' => 0,
        'requires_calibration' => 0,
        'requires_warranty' => 0,
        'depreciable' => 1
    ]
];

// Insert top-level categories first
$category_ids = [];
foreach ($categories as $cat) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO product_categories 
            (parent_id, name, description, icon, color, is_medical, is_it, is_fixed_asset, 
             requires_amc, is_inventory, is_consumable, requires_calibration, requires_warranty, depreciable, created_by) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
        ");
        $stmt->execute([
            $cat['parent_id'],
            $cat['name'],
            $cat['description'],
            $cat['icon'],
            $cat['color'],
            $cat['is_medical'],
            $cat['is_it'],
            $cat['is_fixed_asset'],
            $cat['requires_amc'],
            $cat['is_inventory'],
            $cat['is_consumable'],
            $cat['requires_calibration'],
            $cat['requires_warranty'],
            $cat['depreciable']
        ]);
        $category_ids[$cat['name']] = $pdo->lastInsertId();
        echo "✓ Added: {$cat['name']}\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
            // Get existing ID
            $stmt = $pdo->prepare("SELECT id FROM product_categories WHERE name = ? AND deleted_at IS NULL");
            $stmt->execute([$cat['name']]);
            $category_ids[$cat['name']] = $stmt->fetchColumn();
            echo "- Already exists: {$cat['name']}\n";
        } else {
            echo "✗ Error adding {$cat['name']}: " . $e->getMessage() . "\n";
        }
    }
}

// Add subcategories
$subcategories = [
    // Medical Equipment Subcategories
    [
        'parent' => 'Medical Equipment',
        'name' => 'Diagnostic Equipment',
        'description' => 'X-Ray, CT, MRI, Ultrasound machines',
        'icon' => 'fas fa-x-ray',
        'color' => '#e83e8c',
        'is_medical' => 1,
        'requires_amc' => 1,
        'requires_calibration' => 1,
        'requires_warranty' => 1,
        'depreciable' => 1
    ],
    [
        'parent' => 'Medical Equipment',
        'name' => 'Patient Monitors',
        'description' => 'Vital signs monitoring equipment',
        'icon' => 'fas fa-heartbeat',
        'color' => '#fd7e14',
        'is_medical' => 1,
        'requires_amc' => 1,
        'requires_calibration' => 1,
        'requires_warranty' => 1,
        'depreciable' => 1
    ],
    [
        'parent' => 'Medical Equipment',
        'name' => 'Surgical Equipment',
        'description' => 'Operating room and surgical instruments',
        'icon' => 'fas fa-user-md',
        'color' => '#dc3545',
        'is_medical' => 1,
        'requires_amc' => 1,
        'requires_calibration' => 0,
        'requires_warranty' => 1,
        'depreciable' => 1
    ],
    // IT Equipment Subcategories
    [
        'parent' => 'IT Equipment',
        'name' => 'Computers & Laptops',
        'description' => 'Desktop computers, laptops, workstations',
        'icon' => 'fas fa-desktop',
        'color' => '#0d6efd',
        'is_it' => 1,
        'requires_amc' => 1,
        'requires_warranty' => 1,
        'depreciable' => 1
    ],
    [
        'parent' => 'IT Equipment',
        'name' => 'Network Equipment',
        'description' => 'Routers, switches, access points',
        'icon' => 'fas fa-network-wired',
        'color' => '#6610f2',
        'is_it' => 1,
        'requires_amc' => 1,
        'requires_warranty' => 1,
        'depreciable' => 1
    ],
    [
        'parent' => 'IT Equipment',
        'name' => 'Printers & Scanners',
        'description' => 'Printing and scanning devices',
        'icon' => 'fas fa-print',
        'color' => '#20c997',
        'is_it' => 1,
        'requires_amc' => 1,
        'requires_warranty' => 1,
        'depreciable' => 1
    ],
    // Medical Consumables Subcategories
    [
        'parent' => 'Medical Consumables',
        'name' => 'Syringes & Needles',
        'description' => 'Disposable syringes, needles, IV sets',
        'icon' => 'fas fa-syringe',
        'color' => '#198754',
        'is_medical' => 1,
        'is_consumable' => 1,
        'is_inventory' => 1,
        'depreciable' => 0
    ],
    [
        'parent' => 'Medical Consumables',
        'name' => 'Gloves & PPE',
        'description' => 'Personal protective equipment',
        'icon' => 'fas fa-hand-sparkles',
        'color' => '#ffc107',
        'is_medical' => 1,
        'is_consumable' => 1,
        'is_inventory' => 1,
        'depreciable' => 0
    ],
    [
        'parent' => 'Medical Consumables',
        'name' => 'Bandages & Dressings',
        'description' => 'Wound care supplies',
        'icon' => 'fas fa-band-aid',
        'color' => '#d63384',
        'is_medical' => 1,
        'is_consumable' => 1,
        'is_inventory' => 1,
        'depreciable' => 0
    ],
    // Furniture Subcategories
    [
        'parent' => 'Furniture & Fixtures',
        'name' => 'Patient Beds',
        'description' => 'Hospital beds and stretchers',
        'icon' => 'fas fa-bed',
        'color' => '#495057',
        'is_medical' => 1,
        'is_fixed_asset' => 1,
        'depreciable' => 1
    ],
    [
        'parent' => 'Furniture & Fixtures',
        'name' => 'Office Furniture',
        'description' => 'Desks, chairs, cabinets',
        'icon' => 'fas fa-chair',
        'color' => '#6c757d',
        'is_fixed_asset' => 1,
        'depreciable' => 1
    ]
];

echo "\nAdding subcategories...\n";
foreach ($subcategories as $subcat) {
    if (!isset($category_ids[$subcat['parent']])) {
        echo "✗ Parent not found: {$subcat['parent']}\n";
        continue;
    }
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO product_categories 
            (parent_id, name, description, icon, color, is_medical, is_it, is_fixed_asset, 
             requires_amc, is_inventory, is_consumable, requires_calibration, requires_warranty, depreciable, created_by) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
        ");
        $stmt->execute([
            $category_ids[$subcat['parent']],
            $subcat['name'],
            $subcat['description'],
            $subcat['icon'],
            $subcat['color'],
            $subcat['is_medical'] ?? 0,
            $subcat['is_it'] ?? 0,
            $subcat['is_fixed_asset'] ?? 1,
            $subcat['requires_amc'] ?? 0,
            $subcat['is_inventory'] ?? 1,
            $subcat['is_consumable'] ?? 0,
            $subcat['requires_calibration'] ?? 0,
            $subcat['requires_warranty'] ?? 0,
            $subcat['depreciable'] ?? 1
        ]);
        echo "  ✓ Added: {$subcat['name']} (under {$subcat['parent']})\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
            echo "  - Already exists: {$subcat['name']}\n";
        } else {
            echo "  ✗ Error adding {$subcat['name']}: " . $e->getMessage() . "\n";
        }
    }
}

echo "\n" . str_repeat("=", 60) . "\n";
echo "✓ Setup complete!\n";
echo str_repeat("=", 60) . "\n";
