<?php
require_once __DIR__ . '/../config/database.php';
$pdo = getDatabaseConnection();

$tables = ['calibrations', 'maintenance_costs', 'preventive_maintenance', 'product_loans', 'product_breakdowns', 'breakdown_reports', 'transfer_history', 'equipments', 'assets'];

foreach ($tables as $table) {
    echo "\n=== $table ===\n";
    try {
        $stmt = $pdo->query("DESCRIBE $table");
        while ($row = $stmt->fetch()) {
            echo "  {$row['Field']} ({$row['Type']})\n";
        }
    } catch (Exception $e) {
        echo "  Error: " . $e->getMessage() . "\n";
    }
}
