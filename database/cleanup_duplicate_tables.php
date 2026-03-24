<?php
/**
 * Cleanup - Remove duplicate tables and add item_id to existing tables
 */
require_once __DIR__ . '/../config/database.php';
$pdo = getDatabaseConnection();

echo "Cleaning up duplicate tables...\n";
echo str_repeat('=', 60) . "\n\n";

// Drop the duplicate tables we created
$tablesToDrop = ['item_calibrations', 'item_maintenance', 'item_transfers', 'item_loans', 'item_breakdowns', 'maintenance_contracts', 'maintenance_contract_items'];

foreach ($tablesToDrop as $table) {
    try {
        $pdo->exec("DROP TABLE IF EXISTS $table");
        echo "✓ Dropped: $table\n";
    } catch (PDOException $e) {
        echo "✗ Error dropping $table: " . $e->getMessage() . "\n";
    }
}

echo "\nEnsuring item_id column exists in existing tables...\n";

// Add item_id to calibrations if not exists
$tables_to_update = [
    'calibrations' => 'item_id',
    'preventive_maintenance' => 'item_id', 
    'product_loans' => 'item_id',
    'product_breakdowns' => 'item_id',
    'transfer_history' => 'item_id'
];

foreach ($tables_to_update as $table => $col) {
    try {
        $check = $pdo->query("SHOW COLUMNS FROM $table LIKE '$col'")->fetch();
        if (!$check) {
            $pdo->exec("ALTER TABLE $table ADD COLUMN $col INT AFTER id");
            echo "✓ Added $col to $table\n";
        } else {
            echo "- $col already exists in $table\n";
        }
    } catch (PDOException $e) {
        echo "✗ Error with $table: " . $e->getMessage() . "\n";
    }
}

// Drop the view we created
try {
    $pdo->exec("DROP VIEW IF EXISTS v_items_with_alerts");
    echo "\n✓ Dropped view: v_items_with_alerts\n";
} catch (PDOException $e) {
    echo "✗ Error dropping view: " . $e->getMessage() . "\n";
}

echo "\n" . str_repeat('=', 60) . "\n";
echo "✓ Cleanup complete! Using existing tables.\n";
echo str_repeat('=', 60) . "\n";

echo "\nExisting tables to use:\n";
echo "  - calibrations (for calibration tracking)\n";
echo "  - maintenance_costs (for AMC/CMC)\n";
echo "  - preventive_maintenance (for PM schedules)\n";
echo "  - product_loans (for loan management)\n";
echo "  - product_breakdowns (for breakdown reports)\n";
echo "  - transfer_history (for transfers)\n";
echo "  - product_items (unified items table)\n";
