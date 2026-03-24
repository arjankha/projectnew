<?php
require_once __DIR__ . '/../config/config.php';

try {
    $pdo = getDatabaseConnection();
    
    echo "<h3>🔍 Checking Table Structures</h3>";
    
    // Check role_permissions table structure
    echo "<h4>role_permissions table:</h4>";
    $stmt = $pdo->query("DESCRIBE role_permissions");
    $columns = $stmt->fetchAll();
    
    echo "<table border='1'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td>{$col['Field']}</td>";
        echo "<td>{$col['Type']}</td>";
        echo "<td>{$col['Null']}</td>";
        echo "<td>{$col['Key']}</td>";
        echo "<td>{$col['Default']}</td>";
        echo "<td>{$col['Extra']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check if there are any role_permissions entries
    echo "<h4>Sample role_permissions entries:</h4>";
    $stmt = $pdo->query("SELECT * FROM role_permissions LIMIT 5");
    $samples = $stmt->fetchAll();
    
    if ($samples) {
        echo "<table border='1'>";
        $first = true;
        foreach ($samples as $row) {
            if ($first) {
                echo "<tr>";
                foreach (array_keys($row) as $key) {
                    if (!is_numeric($key)) {
                        echo "<th>$key</th>";
                    }
                }
                echo "</tr>";
                $first = false;
            }
            echo "<tr>";
            foreach ($row as $key => $value) {
                if (!is_numeric($key)) {
                    echo "<td>$value</td>";
                }
            }
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No entries found in role_permissions table.</p>";
    }
    
    echo "<h4>Let's manually add outpatient permissions to admin role:</h4>";
    
    // Get admin role
    $admin_stmt = $pdo->query("SELECT id FROM roles WHERE name = 'admin' OR name = 'Administrator' OR id = 1 LIMIT 1");
    $admin_role = $admin_stmt->fetch();
    
    if ($admin_role) {
        $admin_role_id = $admin_role['id'];
        echo "<p>✅ Found admin role: ID {$admin_role_id}</p>";
        
        // Get outpatient permissions
        $perm_stmt = $pdo->query("SELECT id, name FROM permissions WHERE module = 'outpatient'");
        $outpatient_permissions = $perm_stmt->fetchAll();
        
        echo "<p>Found " . count($outpatient_permissions) . " outpatient permissions:</p>";
        echo "<ul>";
        foreach ($outpatient_permissions as $perm) {
            echo "<li>{$perm['name']} (ID: {$perm['id']})</li>";
        }
        echo "</ul>";
        
        // Add permissions to admin role (simple insert without timestamps)
        $success_count = 0;
        foreach ($outpatient_permissions as $perm) {
            try {
                $stmt = $pdo->prepare("INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)");
                $stmt->execute([$admin_role_id, $perm['id']]);
                $success_count++;
                echo "<p>✅ Added permission: {$perm['name']}</p>";
            } catch (Exception $e) {
                echo "<p>❌ Failed to add {$perm['name']}: " . $e->getMessage() . "</p>";
            }
        }
        
        echo "<div style='background: #d4edda; padding: 15px; margin: 15px 0; border-radius: 5px; color: #155724;'>";
        echo "<h3>🎉 Success!</h3>";
        echo "<p>Successfully added {$success_count} outpatient permissions to admin role.</p>";
        echo "</div>";
        
    } else {
        echo "<p>❌ Admin role not found</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.6; }
table { border-collapse: collapse; width: 100%; margin: 10px 0; }
th, td { padding: 8px; text-align: left; border: 1px solid #ddd; }
th { background-color: #f8f9fa; }
</style>
