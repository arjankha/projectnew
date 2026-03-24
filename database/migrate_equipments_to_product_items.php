<?php
/**
 * Migration Script: Equipments to Product Items
 * Migrates existing medical equipment data from `equipments` table to `product_items` table
 */

require_once __DIR__ . '/../config/database.php';

$pdo = getDatabaseConnection();

echo "=== Equipment Migration Script ===\n\n";

try {
    $pdo->beginTransaction();
    
    // First, create a default "Medical Equipment" category and product if not exists
    echo "Step 1: Creating default Medical Equipment category and product...\n";
    
    // Check/Create Medical Equipment Category
    $stmt = $pdo->query("SELECT id FROM product_categories WHERE name = 'Medical Equipment' AND deleted_at IS NULL LIMIT 1");
    $categoryId = $stmt->fetchColumn();
    
    if (!$categoryId) {
        $pdo->exec("INSERT INTO product_categories (name, description, icon, color, is_medical, is_active, created_at) 
                    VALUES ('Medical Equipment', 'Medical equipment migrated from legacy system', 'fas fa-heartbeat', '#dc3545', 1, 1, NOW())");
        $categoryId = $pdo->lastInsertId();
        echo "  Created Medical Equipment category (ID: $categoryId)\n";
    } else {
        echo "  Medical Equipment category exists (ID: $categoryId)\n";
    }
    
    // Check/Create a generic product for migration
    $stmt = $pdo->query("SELECT id FROM products WHERE name = 'Migrated Medical Equipment' AND deleted_at IS NULL LIMIT 1");
    $productId = $stmt->fetchColumn();
    
    if (!$productId) {
        $pdo->exec("INSERT INTO products (product_code, category_id, name, description, is_active, created_at) 
                    VALUES ('P-MIG-0001', $categoryId, 'Migrated Medical Equipment', 'Equipment migrated from legacy system', 1, NOW())");
        $productId = $pdo->lastInsertId();
        echo "  Created generic product for migration (ID: $productId)\n";
    } else {
        echo "  Generic migration product exists (ID: $productId)\n";
    }
    
    // Fetch all equipment to migrate
    echo "\nStep 2: Fetching equipment to migrate...\n";
    $equipments = $pdo->query("
        SELECT e.*, d.id as dept_id 
        FROM equipments e
        LEFT JOIN departments d ON e.department = d.id OR e.department = d.name
        WHERE e.deleted_at IS NULL
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    echo "  Found " . count($equipments) . " equipment items to migrate.\n";
    
    // Check for already migrated items
    $existingStmt = $pdo->prepare("SELECT id FROM product_items WHERE legacy_table = 'equipments' AND legacy_id = ?");
    
    // Prepare insert statement
    $insertStmt = $pdo->prepare("
        INSERT INTO product_items (
            item_code, product_id, name, serial_number, unique_id, qr_code, barcode,
            brand, model, supplier, purchase_date, purchase_price, invoice_number,
            warranty_end_date, department_id, room_no, location_details,
            installation_date, working_status, is_critical, is_medical,
            service_engineer_contact, document_name, document_file, notes,
            legacy_table, legacy_id, status, condition_status, created_at
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?,
            ?, ?, ?, 1,
            ?, ?, ?, ?,
            'equipments', ?, ?, 'good', NOW()
        )
    ");
    
    $migrated = 0;
    $skipped = 0;
    
    echo "\nStep 3: Migrating equipment...\n";
    
    foreach ($equipments as $eq) {
        // Check if already migrated
        $existingStmt->execute([$eq['id']]);
        if ($existingStmt->fetchColumn()) {
            $skipped++;
            continue;
        }
        
        // Map working status
        $workingStatus = 'working';
        if (!empty($eq['working_status'])) {
            $ws = strtolower($eq['working_status']);
            if (strpos($ws, 'not') !== false) {
                $workingStatus = 'not_working';
            } elseif (strpos($ws, 'partial') !== false || strpos($ws, 'maintenance') !== false || strpos($ws, 'repair') !== false) {
                $workingStatus = 'partial';
            }
        }
        
        // Map status
        $status = 'deployed';
        if (!empty($eq['working_status'])) {
            $ws = strtolower($eq['working_status']);
            if (strpos($ws, 'maintenance') !== false) {
                $status = 'maintenance';
            } elseif (strpos($ws, 'repair') !== false) {
                $status = 'repair';
            } elseif (strpos($ws, 'not working') !== false) {
                $status = 'repair';
            }
        }
        
        // Generate item code from unique_id or create new one
        $itemCode = $eq['unique_id'] ?: 'MED-' . date('Y') . '-' . str_pad($eq['id'], 4, '0', STR_PAD_LEFT);
        
        $insertStmt->execute([
            $itemCode,                              // item_code
            $productId,                             // product_id
            $eq['name'],                            // name
            $eq['sr_no'],                           // serial_number
            $eq['unique_id'],                       // unique_id
            $eq['qr_id'],                           // qr_code
            $eq['qr_id'],                           // barcode
            $eq['company'],                         // brand (manufacturer)
            $eq['model'],                           // model
            $eq['supplier'],                        // supplier
            $eq['date_of_purchase'] ?: null,        // purchase_date
            $eq['purchase_price'] ?: null,          // purchase_price
            $eq['invoice_number'] ?: null,          // invoice_number
            $eq['warranty_due_date'] ?: null,       // warranty_end_date
            $eq['dept_id'] ?: null,                 // department_id
            $eq['Room_No'] ?: null,                 // room_no
            $eq['Room_No'] ?: null,                 // location_details
            $eq['date_of_installation'] ?: null,    // installation_date
            $workingStatus,                         // working_status
            $eq['is_critical'] ?? 0,                // is_critical
            $eq['service_engineer_no'] ?: null,     // service_engineer_contact
            $eq['document_name'] ?: null,           // document_name
            $eq['document_file'] ?: null,           // document_file
            $eq['notes'] ?: null,                   // notes
            $eq['id'],                              // legacy_id
            $status                                 // status
        ]);
        
        $migrated++;
        echo "  Migrated: {$eq['unique_id']} - {$eq['name']}\n";
    }
    
    $pdo->commit();
    
    echo "\n=== Migration Complete ===\n";
    echo "Migrated: $migrated items\n";
    echo "Skipped (already migrated): $skipped items\n";
    
    // Verify migration
    echo "\n=== Verification ===\n";
    $count = $pdo->query("SELECT COUNT(*) FROM product_items WHERE legacy_table = 'equipments'")->fetchColumn();
    echo "Total equipment items in product_items: $count\n";
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
