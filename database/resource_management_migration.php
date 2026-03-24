<?php
/**
 * Resource Management Module - Database Migration
 * Creates unified tables for calibrations, maintenance, transfers, loans, breakdowns
 */
require_once __DIR__ . '/../config/database.php';
$pdo = getDatabaseConnection();

echo "Resource Management - Database Migration\n";
echo str_repeat('=', 60) . "\n\n";

$tables = [
    // Item Calibrations - linked to product_items
    'item_calibrations' => "
        CREATE TABLE IF NOT EXISTS item_calibrations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            item_id INT NOT NULL COMMENT 'FK to product_items.id',
            calibration_date DATE NOT NULL,
            due_date DATE NOT NULL,
            calibrated_by VARCHAR(100),
            company_id INT COMMENT 'FK to companies.id if external',
            certificate_number VARCHAR(100),
            certificate_file VARCHAR(255),
            result ENUM('pass', 'fail', 'conditional') DEFAULT 'pass',
            cost DECIMAL(15,2) DEFAULT 0,
            notes TEXT,
            created_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_item_id (item_id),
            INDEX idx_due_date (due_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    // Item Maintenance - AMC/CMC/Preventive
    'item_maintenance' => "
        CREATE TABLE IF NOT EXISTS item_maintenance (
            id INT AUTO_INCREMENT PRIMARY KEY,
            item_id INT NOT NULL COMMENT 'FK to product_items.id',
            maintenance_type ENUM('preventive', 'corrective', 'amc', 'cmc') NOT NULL,
            scheduled_date DATE,
            completed_date DATE,
            performed_by VARCHAR(100),
            company_id INT COMMENT 'FK to companies.id if external',
            cost DECIMAL(15,2) DEFAULT 0,
            status ENUM('scheduled', 'in_progress', 'completed', 'cancelled') DEFAULT 'scheduled',
            work_done TEXT,
            parts_replaced TEXT,
            next_due_date DATE,
            notes TEXT,
            created_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_item_id (item_id),
            INDEX idx_status (status),
            INDEX idx_scheduled_date (scheduled_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    // Maintenance Contracts - AMC/CMC agreements
    'maintenance_contracts' => "
        CREATE TABLE IF NOT EXISTS maintenance_contracts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            contract_number VARCHAR(50),
            contract_type ENUM('amc', 'cmc') NOT NULL,
            company_id INT NOT NULL COMMENT 'FK to companies.id',
            start_date DATE NOT NULL,
            end_date DATE NOT NULL,
            total_cost DECIMAL(15,2) NOT NULL,
            coverage_details TEXT,
            status ENUM('active', 'expired', 'cancelled') DEFAULT 'active',
            document_file VARCHAR(255),
            notes TEXT,
            created_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_company_id (company_id),
            INDEX idx_status (status),
            INDEX idx_end_date (end_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    // Contract Items - items covered under a contract
    'maintenance_contract_items' => "
        CREATE TABLE IF NOT EXISTS maintenance_contract_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            contract_id INT NOT NULL,
            item_id INT NOT NULL,
            UNIQUE KEY unique_contract_item (contract_id, item_id),
            INDEX idx_contract_id (contract_id),
            INDEX idx_item_id (item_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    // Item Transfers
    'item_transfers' => "
        CREATE TABLE IF NOT EXISTS item_transfers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            item_id INT NOT NULL COMMENT 'FK to product_items.id',
            from_department_id INT,
            from_location VARCHAR(255),
            to_department_id INT,
            to_location VARCHAR(255),
            from_assigned_to INT,
            to_assigned_to INT,
            transfer_date DATE NOT NULL,
            reason TEXT,
            approved_by INT,
            status ENUM('pending', 'approved', 'completed', 'rejected') DEFAULT 'completed',
            notes TEXT,
            created_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_item_id (item_id),
            INDEX idx_transfer_date (transfer_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    // Item Loans
    'item_loans' => "
        CREATE TABLE IF NOT EXISTS item_loans (
            id INT AUTO_INCREMENT PRIMARY KEY,
            item_id INT NOT NULL COMMENT 'FK to product_items.id',
            loan_number VARCHAR(50),
            borrower_name VARCHAR(100) NOT NULL,
            borrower_department_id INT,
            borrower_contact VARCHAR(50),
            request_date DATETIME DEFAULT CURRENT_TIMESTAMP,
            loan_start_date DATE,
            expected_return_date DATE,
            actual_return_date DATE,
            purpose TEXT,
            status ENUM('requested', 'approved', 'active', 'returned', 'rejected', 'overdue') DEFAULT 'requested',
            approved_by INT,
            approved_date DATETIME,
            condition_at_loan ENUM('excellent', 'good', 'fair', 'poor') DEFAULT 'good',
            condition_at_return ENUM('excellent', 'good', 'fair', 'poor', 'damaged'),
            notes TEXT,
            created_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_item_id (item_id),
            INDEX idx_status (status),
            INDEX idx_expected_return (expected_return_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ",
    
    // Item Breakdowns
    'item_breakdowns' => "
        CREATE TABLE IF NOT EXISTS item_breakdowns (
            id INT AUTO_INCREMENT PRIMARY KEY,
            item_id INT NOT NULL COMMENT 'FK to product_items.id',
            ticket_number VARCHAR(50),
            reported_by INT,
            reported_by_name VARCHAR(100),
            reported_date DATETIME DEFAULT CURRENT_TIMESTAMP,
            priority ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
            problem_description TEXT NOT NULL,
            problem_category ENUM('hardware', 'software', 'electrical', 'mechanical', 'other') DEFAULT 'other',
            status ENUM('reported', 'assigned', 'in_progress', 'resolved', 'closed', 'escalated') DEFAULT 'reported',
            assigned_to INT,
            assigned_date DATETIME,
            resolution TEXT,
            resolved_date DATETIME,
            resolution_cost DECIMAL(15,2) DEFAULT 0,
            parts_used TEXT,
            downtime_hours DECIMAL(8,2),
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_item_id (item_id),
            INDEX idx_status (status),
            INDEX idx_priority (priority),
            INDEX idx_reported_date (reported_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    "
];

// Create tables
foreach ($tables as $table => $sql) {
    try {
        $pdo->exec($sql);
        echo "✓ Created/verified table: $table\n";
    } catch (PDOException $e) {
        echo "✗ Error creating $table: " . $e->getMessage() . "\n";
    }
}

// Add columns to product_items if missing
echo "\nUpdating product_items table...\n";
$columns_to_add = [
    'amc_status' => "ALTER TABLE product_items ADD COLUMN amc_status ENUM('active', 'expired', 'none') DEFAULT 'none' AFTER is_critical",
    'amc_end_date' => "ALTER TABLE product_items ADD COLUMN amc_end_date DATE AFTER amc_status",
    'depreciation_rate' => "ALTER TABLE product_items ADD COLUMN depreciation_rate DECIMAL(5,2) DEFAULT 10.00 AFTER amc_end_date",
    'book_value' => "ALTER TABLE product_items ADD COLUMN book_value DECIMAL(15,2) AFTER depreciation_rate",
    'useful_life_years' => "ALTER TABLE product_items ADD COLUMN useful_life_years INT DEFAULT 5 AFTER book_value"
];

foreach ($columns_to_add as $col => $sql) {
    try {
        $check = $pdo->query("SHOW COLUMNS FROM product_items LIKE '$col'")->fetch();
        if (!$check) {
            $pdo->exec($sql);
            echo "✓ Added column: $col\n";
        } else {
            echo "- Column exists: $col\n";
        }
    } catch (PDOException $e) {
        echo "✗ Error adding $col: " . $e->getMessage() . "\n";
    }
}

// Generate ticket/loan numbers function (stored procedure alternative)
echo "\nCreating helper views...\n";

// View for items with alerts
$alertView = "
CREATE OR REPLACE VIEW v_items_with_alerts AS
SELECT 
    pi.*,
    p.name as product_name,
    p.product_code,
    pc.name as category_name,
    pb.name as brand_name,
    d.name as department_name,
    CASE 
        WHEN pi.calibration_due_date < CURDATE() THEN 'overdue'
        WHEN pi.calibration_due_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'due_soon'
        ELSE 'current'
    END as calibration_status,
    CASE 
        WHEN pi.warranty_end_date < CURDATE() THEN 'expired'
        WHEN pi.warranty_end_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'expiring'
        ELSE 'valid'
    END as warranty_status,
    CASE 
        WHEN pi.amc_end_date < CURDATE() THEN 'expired'
        WHEN pi.amc_end_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'expiring'
        ELSE 'active'
    END as amc_alert_status
FROM product_items pi
LEFT JOIN products p ON pi.product_id = p.id
LEFT JOIN product_categories pc ON p.category_id = pc.id
LEFT JOIN product_brands pb ON p.brand_id = pb.id
LEFT JOIN departments d ON pi.department_id = d.id
WHERE pi.deleted_at IS NULL
";

try {
    $pdo->exec($alertView);
    echo "✓ Created view: v_items_with_alerts\n";
} catch (PDOException $e) {
    echo "✗ Error creating view: " . $e->getMessage() . "\n";
}

echo "\n" . str_repeat('=', 60) . "\n";
echo "✓ Migration completed successfully!\n";
echo str_repeat('=', 60) . "\n";
