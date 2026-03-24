<?php
/**
 * Add confirmation_email_sent column to appointments table
 * This tracks whether confirmation emails have been sent to prevent duplicates
 */

require_once __DIR__ . '/../config/database.php';

try {
    $pdo = getDatabaseConnection();
    
    // Check if column exists
    $checkStmt = $pdo->query("SHOW COLUMNS FROM appointments LIKE 'confirmation_email_sent'");
    $columnExists = $checkStmt->fetch();
    
    if (!$columnExists) {
        $pdo->exec("
            ALTER TABLE appointments 
            ADD COLUMN confirmation_email_sent TINYINT(1) DEFAULT 0 
            COMMENT 'Tracks if confirmation email has been sent (0=no, 1=yes)'
        ");
        echo "✓ Added 'confirmation_email_sent' column to appointments table\n";
    } else {
        echo "Column 'confirmation_email_sent' already exists\n";
    }
    
    echo "Migration completed successfully!\n";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
