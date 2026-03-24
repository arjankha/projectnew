<?php
/**
 * Add family relationship columns to patients table
 * Run once to set up family member feature
 */
require_once __DIR__ . '/../config/database.php';

$pdo = getDatabaseConnection();

try {
    // Check if columns already exist
    $stmt = $pdo->query("SHOW COLUMNS FROM patients LIKE 'primary_patient_id'");
    if (!$stmt->fetch()) {
        // Add primary_patient_id column - points to head of family
        $pdo->exec("ALTER TABLE patients ADD COLUMN primary_patient_id INT NULL COMMENT 'Head of family patient ID' AFTER id");
        echo "✅ Added primary_patient_id column\n";
    } else {
        echo "⚠️ primary_patient_id column already exists\n";
    }
    
    $stmt = $pdo->query("SHOW COLUMNS FROM patients LIKE 'relationship'");
    if (!$stmt->fetch()) {
        // Add relationship column
        $pdo->exec("ALTER TABLE patients ADD COLUMN relationship ENUM('self', 'spouse', 'child', 'parent', 'sibling', 'grandparent', 'grandchild', 'other') DEFAULT 'self' COMMENT 'Relationship to primary patient' AFTER primary_patient_id");
        echo "✅ Added relationship column\n";
    } else {
        echo "⚠️ relationship column already exists\n";
    }
    
    $stmt = $pdo->query("SHOW COLUMNS FROM patients LIKE 'relationship_note'");
    if (!$stmt->fetch()) {
        // Add relationship_note column for custom descriptions (Son, Daughter, etc.)
        $pdo->exec("ALTER TABLE patients ADD COLUMN relationship_note VARCHAR(50) NULL COMMENT 'Custom relationship note' AFTER relationship");
        echo "✅ Added relationship_note column\n";
    } else {
        echo "⚠️ relationship_note column already exists\n";
    }
    
    // Add foreign key if not exists
    $stmt = $pdo->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE 
                         WHERE TABLE_NAME = 'patients' AND COLUMN_NAME = 'primary_patient_id' AND REFERENCED_TABLE_NAME = 'patients'");
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE patients ADD CONSTRAINT fk_primary_patient FOREIGN KEY (primary_patient_id) REFERENCES patients(id) ON DELETE SET NULL");
        echo "✅ Added foreign key constraint\n";
    } else {
        echo "⚠️ Foreign key already exists\n";
    }
    
    echo "\n✅ Family relationship columns ready!\n\n";
    
    // Show updated structure
    $stmt = $pdo->query("SHOW COLUMNS FROM patients WHERE Field IN ('primary_patient_id', 'relationship', 'relationship_note')");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "New Columns:\n";
    echo str_repeat("-", 60) . "\n";
    foreach ($columns as $col) {
        echo sprintf("%-20s %-30s\n", $col['Field'], $col['Type']);
    }
    
    echo "\n\nHow it works:\n";
    echo "- Head of family: primary_patient_id = NULL, relationship = 'self'\n";
    echo "- Family member: primary_patient_id = [head's id], relationship = 'child'/'spouse'/etc.\n";
    echo "- Query: SELECT * FROM patients WHERE id = ? OR primary_patient_id = ?\n";
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
