<?php
require_once '../../config/config.php';

echo "<h1>🔧 Appointment Slots Enhancement - Add Appointment Type Support</h1>";

try {
    $pdo = getDatabaseConnection();
    
    // Check if appointment_type_id column already exists
    echo "<h2>1. Checking Current appointment_slots Structure</h2>";
    
    $stmt = $pdo->query("SHOW COLUMNS FROM appointment_slots LIKE 'appointment_type_id'");
    $hasAppointmentTypeColumn = $stmt->rowCount() > 0;
    
    if ($hasAppointmentTypeColumn) {
        echo "<p style='color: blue;'>ℹ️ appointment_type_id column already exists in appointment_slots table</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ appointment_type_id column missing - will be added</p>";
        
        // Add appointment_type_id column to appointment_slots table
        echo "<h2>2. Adding appointment_type_id Column</h2>";
        
        $alterSQL = "
        ALTER TABLE appointment_slots 
        ADD COLUMN appointment_type_id INT NULL AFTER duration_minutes,
        ADD INDEX idx_appointment_type (appointment_type_id)
        ";
        
        $pdo->exec($alterSQL);
        echo "<p style='color: green;'>✅ appointment_type_id column added successfully</p>";
    }
    
    // Check if doctor_schedules table needs appointment_type_id for multi-type schedules
    echo "<h2>3. Checking doctor_schedules Structure</h2>";
    
    $stmt = $pdo->query("SHOW COLUMNS FROM doctor_schedules LIKE 'supports_multiple_types'");
    $hasMultiTypeColumn = $stmt->rowCount() > 0;
    
    if (!$hasMultiTypeColumn) {
        echo "<p style='color: orange;'>⚠️ Adding support for multiple appointment types per schedule</p>";
        
        $alterScheduleSQL = "
        ALTER TABLE doctor_schedules 
        ADD COLUMN supports_multiple_types BOOLEAN DEFAULT TRUE AFTER available_slots,
        ADD COLUMN default_appointment_type_id INT NULL AFTER supports_multiple_types,
        ADD INDEX idx_default_type (default_appointment_type_id)
        ";
        
        $pdo->exec($alterScheduleSQL);
        echo "<p style='color: green;'>✅ Multi-type support columns added to doctor_schedules</p>";
    } else {
        echo "<p style='color: blue;'>ℹ️ doctor_schedules already supports multiple appointment types</p>";
    }
    
    // Create appointment_schedule_types junction table for complex scheduling
    echo "<h2>4. Creating appointment_schedule_types Junction Table</h2>";
    
    $stmt = $pdo->query("SHOW TABLES LIKE 'appointment_schedule_types'");
    $hasJunctionTable = $stmt->rowCount() > 0;
    
    if (!$hasJunctionTable) {
        $junctionSQL = "
        CREATE TABLE appointment_schedule_types (
            id INT PRIMARY KEY AUTO_INCREMENT,
            schedule_id INT NOT NULL,
            appointment_type_id INT NOT NULL,
            slots_allocated INT DEFAULT 0,
            slots_available INT DEFAULT 0,
            priority INT DEFAULT 1,
            is_active BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            INDEX idx_schedule (schedule_id),
            INDEX idx_appointment_type (appointment_type_id),
            INDEX idx_priority (priority),
            
            FOREIGN KEY (schedule_id) REFERENCES doctor_schedules(id) ON DELETE CASCADE,
            FOREIGN KEY (appointment_type_id) REFERENCES appointment_types(id) ON DELETE CASCADE,
            UNIQUE KEY unique_schedule_type (schedule_id, appointment_type_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        $pdo->exec($junctionSQL);
        echo "<p style='color: green;'>✅ appointment_schedule_types junction table created</p>";
    } else {
        echo "<p style='color: blue;'>ℹ️ appointment_schedule_types junction table already exists</p>";
    }
    
    // Show current table structures
    echo "<h2>5. Verifying Enhanced Table Structures</h2>";
    
    echo "<h3>appointment_slots table:</h3>";
    $stmt = $pdo->query("DESCRIBE appointment_slots");
    $columns = $stmt->fetchAll();
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr style='background: #f0f0f0;'><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($columns as $column) {
        $highlightClass = ($column['Field'] == 'appointment_type_id') ? "style='background: #e8f5e8;'" : "";
        echo "<tr $highlightClass>";
        echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>doctor_schedules table:</h3>";
    $stmt = $pdo->query("DESCRIBE doctor_schedules");
    $columns = $stmt->fetchAll();
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr style='background: #f0f0f0;'><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($columns as $column) {
        $highlightClass = (in_array($column['Field'], ['supports_multiple_types', 'default_appointment_type_id'])) ? "style='background: #e8f5e8;'" : "";
        echo "<tr $highlightClass>";
        echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>appointment_schedule_types table:</h3>";
    $stmt = $pdo->query("DESCRIBE appointment_schedule_types");
    $columns = $stmt->fetchAll();
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr style='background: #f0f0f0;'><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Get current appointment types for reference
    echo "<h2>6. Current Appointment Types</h2>";
    
    $stmt = $pdo->query("SELECT id, name, code, color FROM appointment_types WHERE status = 'active' ORDER BY name");
    $appointmentTypes = $stmt->fetchAll();
    
    if (count($appointmentTypes) > 0) {
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr style='background: #f0f0f0;'><th>ID</th><th>Name</th><th>Code</th><th>Color</th></tr>";
        foreach ($appointmentTypes as $type) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($type['id']) . "</td>";
            echo "<td>" . htmlspecialchars($type['name']) . "</td>";
            echo "<td><span style='background: " . htmlspecialchars($type['color']) . "; color: white; padding: 2px 8px; border-radius: 4px;'>" . htmlspecialchars($type['code']) . "</span></td>";
            echo "<td>" . htmlspecialchars($type['color']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠️ No appointment types found. Please create appointment types first.</p>";
        echo "<p><a href='../types/index.php' target='_blank'>📝 Manage Appointment Types</a></p>";
    }
    
    // Show statistics
    echo "<h2>7. Database Statistics</h2>";
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM doctor_schedules");
    $scheduleCount = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM appointment_slots");
    $slotCount = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM appointment_types WHERE status = 'active'");
    $typeCount = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM appointment_schedule_types");
    $junctionCount = $stmt->fetchColumn();
    
    echo "<div style='display: flex; gap: 20px; flex-wrap: wrap;'>";
    echo "<div style='background: #e3f2fd; padding: 15px; border-radius: 10px; text-align: center; min-width: 150px;'>";
    echo "<div style='font-size: 24px; font-weight: bold; color: #1976d2;'>$scheduleCount</div>";
    echo "<div style='color: #1976d2;'>Doctor Schedules</div>";
    echo "</div>";
    
    echo "<div style='background: #e8f5e8; padding: 15px; border-radius: 10px; text-align: center; min-width: 150px;'>";
    echo "<div style='font-size: 24px; font-weight: bold; color: #2e7d32;'>$slotCount</div>";
    echo "<div style='color: #2e7d32;'>Appointment Slots</div>";
    echo "</div>";
    
    echo "<div style='background: #fff3e0; padding: 15px; border-radius: 10px; text-align: center; min-width: 150px;'>";
    echo "<div style='font-size: 24px; font-weight: bold; color: #f57c00;'>$typeCount</div>";
    echo "<div style='color: #f57c00;'>Appointment Types</div>";
    echo "</div>";
    
    echo "<div style='background: #fce4ec; padding: 15px; border-radius: 10px; text-align: center; min-width: 150px;'>";
    echo "<div style='font-size: 24px; font-weight: bold; color: #c2185b;'>$junctionCount</div>";
    echo "<div style='color: #c2185b;'>Type Allocations</div>";
    echo "</div>";
    echo "</div>";
    
    echo "<div style='background: #d4edda; padding: 20px; margin: 20px 0; border: 1px solid #c3e6cb; border-radius: 10px;'>";
    echo "<h3 style='color: #155724; margin: 0;'>✅ Appointment Type Enhancement Complete!</h3>";
    echo "<p style='color: #155724; margin: 10px 0 0 0;'>The appointment scheduling system now supports:</p>";
    echo "<ul style='color: #155724; margin: 10px 0;'>";
    echo "<li>Categorized appointment slots by type</li>";
    echo "<li>Multiple appointment types per schedule</li>";
    echo "<li>Flexible slot allocation per type</li>";
    echo "<li>Type-specific slot management</li>";
    echo "<li>Enhanced scheduling interface</li>";
    echo "</ul>";
    echo "</div>";
    
    echo "<h3>🔗 Next Steps</h3>";
    echo "<ul>";
    echo "<li><a href='index.php' target='_blank'>📅 Create Type-Based Schedules</a></li>";
    echo "<li><a href='../types/index.php' target='_blank'>🏷️ Manage Appointment Types</a></li>";
    echo "<li><a href='../index.php' target='_blank'>🏠 Appointments Dashboard</a></li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
    echo "<p style='color: red;'>Stack trace: <pre>" . $e->getTraceAsString() . "</pre></p>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.6; }
h1, h2, h3 { color: #333; }
h1 { border-bottom: 3px solid #007bff; padding-bottom: 10px; }
h2 { border-bottom: 2px solid #28a745; padding-bottom: 5px; margin-top: 25px; }
table { border-collapse: collapse; width: 100%; margin: 10px 0; }
th, td { padding: 8px; text-align: left; border: 1px solid #ddd; }
th { background-color: #f8f9fa; font-weight: bold; }
a { color: #007bff; text-decoration: none; }
a:hover { text-decoration: underline; }
</style>