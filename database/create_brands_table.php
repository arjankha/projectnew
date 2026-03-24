<?php
require_once __DIR__ . '/../config/database.php';

$pdo = getDatabaseConnection();

echo "Creating product_brands table...\n";
echo str_repeat("=", 60) . "\n";

try {
    // Create brands table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS product_brands (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL UNIQUE,
            manufacturer_id INT NULL COMMENT 'FK to companies table',
            logo VARCHAR(500) NULL,
            website VARCHAR(255) NULL,
            description TEXT NULL,
            country VARCHAR(100) NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
            deleted_at TIMESTAMP NULL,
            FOREIGN KEY (manufacturer_id) REFERENCES companies(id) ON DELETE SET NULL,
            INDEX idx_name (name),
            INDEX idx_active (is_active, deleted_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        COMMENT='Product brands with manufacturer relationship'
    ");
    echo "✓ Table product_brands created successfully\n";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'already exists') !== false) {
        echo "- Table product_brands already exists\n";
    } else {
        echo "✗ Error creating table: " . $e->getMessage() . "\n";
        exit(1);
    }
}

echo "\nAdding brand_id column to products table...\n";
try {
    $pdo->exec("ALTER TABLE products ADD COLUMN brand_id INT NULL AFTER category_id");
    $pdo->exec("ALTER TABLE products ADD FOREIGN KEY (brand_id) REFERENCES product_brands(id) ON DELETE SET NULL");
    $pdo->exec("ALTER TABLE products ADD INDEX idx_brand (brand_id)");
    echo "✓ Added brand_id column to products\n";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column') !== false) {
        echo "- Column brand_id already exists\n";
    } else {
        echo "✗ Error: " . $e->getMessage() . "\n";
    }
}

echo "\n" . str_repeat("=", 60) . "\n";
echo "Inserting sample brands...\n";
echo str_repeat("=", 60) . "\n\n";

// Sample brands
$brands = [
    // Medical Equipment Brands
    ['name' => 'Philips Healthcare', 'country' => 'Netherlands', 'website' => 'https://www.philips.com/healthcare'],
    ['name' => 'GE Healthcare', 'country' => 'USA', 'website' => 'https://www.gehealthcare.com'],
    ['name' => 'Siemens Healthineers', 'country' => 'Germany', 'website' => 'https://www.siemens-healthineers.com'],
    ['name' => 'Medtronic', 'country' => 'Ireland', 'website' => 'https://www.medtronic.com'],
    ['name' => 'Olympus Medical', 'country' => 'Japan', 'website' => 'https://www.olympus-global.com'],
    
    // IT Equipment Brands
    ['name' => 'Dell', 'country' => 'USA', 'website' => 'https://www.dell.com'],
    ['name' => 'HP', 'country' => 'USA', 'website' => 'https://www.hp.com'],
    ['name' => 'Lenovo', 'country' => 'China', 'website' => 'https://www.lenovo.com'],
    ['name' => 'Cisco', 'country' => 'USA', 'website' => 'https://www.cisco.com'],
    ['name' => 'Apple', 'country' => 'USA', 'website' => 'https://www.apple.com'],
    
    // Medical Consumables Brands
    ['name' => 'BD (Becton Dickinson)', 'country' => 'USA', 'website' => 'https://www.bd.com'],
    ['name' => '3M Healthcare', 'country' => 'USA', 'website' => 'https://www.3m.com/healthcare'],
    ['name' => 'Johnson & Johnson', 'country' => 'USA', 'website' => 'https://www.jnj.com'],
    ['name' => 'Terumo', 'country' => 'Japan', 'website' => 'https://www.terumo.com'],
    ['name' => 'B. Braun', 'country' => 'Germany', 'website' => 'https://www.bbraun.com'],
    
    // General Brands
    ['name' => 'Steelcase', 'country' => 'USA', 'website' => 'https://www.steelcase.com'],
    ['name' => 'Herman Miller', 'country' => 'USA', 'website' => 'https://www.hermanmiller.com'],
];

foreach ($brands as $brand) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO product_brands (name, country, website, created_by) 
            VALUES (?, ?, ?, 1)
        ");
        $stmt->execute([$brand['name'], $brand['country'], $brand['website']]);
        echo "✓ Added: {$brand['name']}\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
            echo "- Already exists: {$brand['name']}\n";
        } else {
            echo "✗ Error adding {$brand['name']}: " . $e->getMessage() . "\n";
        }
    }
}

echo "\n" . str_repeat("=", 60) . "\n";
echo "✓ Brands setup complete!\n";
echo str_repeat("=", 60) . "\n";
