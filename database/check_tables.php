<?php
require_once __DIR__ . '/../config/database.php';
$pdo = getDatabaseConnection();

$patterns = ['%equipment%', '%calibr%', '%maintenance%', '%loan%', '%breakdown%', '%transfer%', '%product%', '%asset%'];

foreach ($patterns as $pattern) {
    $stmt = $pdo->query("SHOW TABLES LIKE '$pattern'");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (!empty($tables)) {
        echo "$pattern:\n";
        foreach ($tables as $t) {
            echo "  - $t\n";
        }
        echo "\n";
    }
}

// Show product_items structure
echo "product_items structure:\n";
$stmt = $pdo->query("DESCRIBE product_items");
while ($row = $stmt->fetch()) {
    echo "  {$row['Field']} ({$row['Type']})\n";
}
