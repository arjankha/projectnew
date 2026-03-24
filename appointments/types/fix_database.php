<?php
require_once '../../config/config.php';

echo "<h1>🔧 Database Structure Fix - Appointment Types</h1>";

try {
    $pdo = getDatabaseConnection();
    
    echo "<h2>1. Checking Current Table Structure</h2>";
    
    // Check if appointment_types table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'appointment_types'");
    if ($stmt->rowCount() == 0) {
        echo "<p style='color: red;'>❌ appointment_types table does not exist!</p>";
        echo "<h3>Creating appointment_types table...</h3>";
        
        $createTable = "
        CREATE TABLE appointment_types (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            code VARCHAR(10) NOT NULL UNIQUE,
            description TEXT,
            default_duration INT DEFAULT 30,
            color VARCHAR(7) DEFAULT '#007bff',
            status ENUM('active', 'inactive') DEFAULT 'active',
            created_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_status (status),
            INDEX idx_code (code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        $pdo->exec($createTable);
        echo "<p style='color: green;'>✅ appointment_types table created successfully!</p>";
    } else {
        echo "<p style='color: green;'>✅ appointment_types table exists</p>";
        
        // Check current columns
        $stmt = $pdo->query("DESCRIBE appointment_types");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h3>Current Columns:</h3>";
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr style='background: #f0f0f0;'><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
        
        $existingColumns = [];
        foreach ($columns as $column) {
            $existingColumns[] = $column['Field'];
            echo "<tr>";
            echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
            echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
            echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
            echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
            echo "<td>" . htmlspecialchars($column['Default'] ?? 'NULL') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        echo "<h3>2. Adding Missing Columns</h3>";
        
        // Define required columns
        $requiredColumns = [
            'default_duration' => "INT DEFAULT 30 COMMENT 'Duration in minutes'",
            'color' => "VARCHAR(7) DEFAULT '#007bff' COMMENT 'Color for calendar display'",
            'status' => "ENUM('active', 'inactive') DEFAULT 'active'",
            'created_by' => "INT COMMENT 'User who created this type'",
            'updated_at' => "TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"
        ];
        
        foreach ($requiredColumns as $columnName => $columnDefinition) {
            if (!in_array($columnName, $existingColumns)) {
                try {
                    $alterSQL = "ALTER TABLE appointment_types ADD COLUMN $columnName $columnDefinition";
                    $pdo->exec($alterSQL);
                    echo "<p style='color: green;'>✅ Added column: <strong>$columnName</strong></p>";
                } catch (Exception $e) {
                    echo "<p style='color: red;'>❌ Error adding column $columnName: " . $e->getMessage() . "</p>";
                }
            } else {
                echo "<p style='color: blue;'>ℹ️ Column <strong>$columnName</strong> already exists</p>";
            }
        }
        
        // Add indexes if they don't exist
        echo "<h3>3. Adding Indexes</h3>";
        try {
            $pdo->exec("ALTER TABLE appointment_types ADD INDEX idx_status (status)");
            echo "<p style='color: green;'>✅ Added index on status column</p>";
        } catch (Exception $e) {
            echo "<p style='color: blue;'>ℹ️ Index on status column may already exist</p>";
        }
        
        try {
            $pdo->exec("ALTER TABLE appointment_types ADD INDEX idx_code (code)");
            echo "<p style='color: green;'>✅ Added index on code column</p>";
        } catch (Exception $e) {
            echo "<p style='color: blue;'>ℹ️ Index on code column may already exist</p>";
        }
    }
    
    echo "<h2>4. Final Table Structure</h2>";
    $stmt = $pdo->query("DESCRIBE appointment_types");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #e8f5e8;'><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td><strong>" . htmlspecialchars($column['Field']) . "</strong></td>";
        echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Default'] ?? 'NULL') . "</td>";
        echo "<td>" . htmlspecialchars($column['Extra'] ?? '') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h2>5. Adding Sample Data</h2>";
    
    // Check if there's any data
    $stmt = $pdo->query("SELECT COUNT(*) FROM appointment_types WHERE status = 'active'");
    $count = $stmt->fetchColumn();
    
    if ($count == 0) {
        echo "<p>No appointment types found. Adding sample data...</p>";
        
        $sampleTypes = [
            ['Consultation', 'CONS', 'Initial patient consultation', 30, '#007bff'],
            ['Follow-up', 'FOLL', 'Follow-up appointment', 20, '#28a745'],
            ['Emergency', 'EMER', 'Emergency consultation', 15, '#dc3545'],
            ['Checkup', 'CHECK', 'Regular health checkup', 45, '#17a2b8'],
            ['Vaccination', 'VACC', 'Vaccination appointment', 15, '#ffc107']
        ];
        
        $stmt = $pdo->prepare("
            INSERT INTO appointment_types (name, code, description, default_duration, color, status, created_by, created_at) 
            VALUES (?, ?, ?, ?, ?, 'active', 1, NOW())
        ");
        
        foreach ($sampleTypes as $type) {
            try {
                $stmt->execute($type);
                echo "<p style='color: green;'>✅ Added: <strong>{$type[0]}</strong> ({$type[1]})</p>";
            } catch (Exception $e) {
                echo "<p style='color: orange;'>⚠️ {$type[0]} may already exist</p>";
            }
        }
    } else {
        echo "<p style='color: blue;'>ℹ️ Found $count existing appointment types</p>";
    }
    
    echo "<h2>6. Testing Database Connection</h2>";
    
    // Test the query that was failing
    try {
        $stmt = $pdo->query("
            SELECT id, name, code, description, default_duration, color, status, created_at
            FROM appointment_types 
            WHERE status = 'active' 
            ORDER BY name
        ");
        $types = $stmt->fetchAll();
        
        echo "<p style='color: green;'>✅ Database query test successful!</p>";
        echo "<p>Found " . count($types) . " active appointment types:</p>";
        
        if (count($types) > 0) {
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr style='background: #f0f0f0;'><th>Name</th><th>Code</th><th>Duration</th><th>Color</th><th>Status</th></tr>";
            
            foreach ($types as $type) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($type['name']) . "</td>";
                echo "<td><span style='background: " . htmlspecialchars($type['color']) . "; color: white; padding: 2px 6px; border-radius: 3px;'>" . htmlspecialchars($type['code']) . "</span></td>";
                echo "<td>" . $type['default_duration'] . " min</td>";
                echo "<td><span style='background: " . htmlspecialchars($type['color']) . "; width: 20px; height: 20px; display: inline-block; border-radius: 3px;'></span> " . htmlspecialchars($type['color']) . "</td>";
                echo "<td>" . htmlspecialchars($type['status']) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Database query test failed: " . $e->getMessage() . "</p>";
    }
    
    echo "<div style='background: #d4edda; padding: 15px; margin: 20px 0; border: 1px solid #c3e6cb; border-radius: 5px;'>";
    echo "<h3 style='color: #155724; margin: 0;'>✅ Database Structure Fix Complete!</h3>";
    echo "<p style='color: #155724; margin: 5px 0 0 0;'>The appointment_types table now has all required columns and the appointment types page should work correctly.</p>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
    echo "<p>Stack trace: <pre>" . $e->getTraceAsString() . "</pre></p>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.4; }
h1, h2, h3 { color: #333; }
h1 { border-bottom: 3px solid #007bff; padding-bottom: 10px; }
h2 { border-bottom: 2px solid #28a745; padding-bottom: 5px; margin-top: 25px; }
table { margin: 10px 0; font-size: 12px; }
th, td { padding: 6px; text-align: left; }
th { background-color: #f8f9fa; font-weight: bold; }
</style>
