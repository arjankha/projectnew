<?php
require_once __DIR__ . '/../config/database.php';
$pdo = getDatabaseConnection();

echo "Adding Resource Management permissions...\n";
echo str_repeat('=', 60) . "\n";

// Add permissions
$permissions = [
    ['resource_management.access', 'Access Resource Management Module'],
    ['resource_management.categories', 'Manage Categories'],
    ['resource_management.brands', 'Manage Brands'],
    ['resource_management.products', 'Manage Products'],
    ['resource_management.items', 'Manage Assets/Items']
];

$added = 0;
$existing = 0;

foreach ($permissions as $perm) {
    try {
        $stmt = $pdo->prepare("INSERT INTO permissions (name, display_name) VALUES (?, ?)");
        $stmt->execute([$perm[0], $perm[1]]);
        echo "✓ Added: {$perm[1]}\n";
        $added++;
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate') !== false) {
            echo "- {$perm[1]} already exists\n";
            $existing++;
        } else {
            echo "✗ Error: " . $e->getMessage() . "\n";
        }
    }
}

// Assign all permissions to Admin role
echo "\nAssigning permissions to Admin role...\n";
$adminRole = $pdo->query("SELECT id FROM roles WHERE name = 'Admin' LIMIT 1")->fetch();
if ($adminRole) {
    $stmt = $pdo->query("SELECT id, name FROM permissions WHERE name LIKE 'resource_management.%'");
    $perms = $stmt->fetchAll();
    
    $assigned = 0;
    foreach ($perms as $p) {
        try {
            $stmt = $pdo->prepare("INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)");
            $stmt->execute([$adminRole['id'], $p['id']]);
            $assigned++;
        } catch (PDOException $e) {
            // Already exists, skip
        }
    }
    echo "✓ Assigned $assigned permissions to Admin role\n";
}

echo "\n" . str_repeat('=', 60) . "\n";
echo "Summary:\n";
echo "  Added: $added permissions\n";
echo "  Existing: $existing permissions\n";
echo "✓ Resource Management permissions configured!\n";
echo str_repeat('=', 60) . "\n";
