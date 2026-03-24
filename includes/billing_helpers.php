<?php
/**
 * Billing Helper Functions
 * All payments go through bills + bill_details tables
 * 
 * UNIFIED FLOW:
 * =============
 * 
 * ALL PAYMENTS → bills → bill_details → services
 *                  ↓
 *            payment_methods (Cash, Card, FonePay)
 * 
 * bill_type identifies source:
 *   - 'appointment' = OPD consultations
 *   - 'other' = Electricity, misc
 *   - 'pharmacy', 'lab', etc. (future)
 */

/**
 * Generate a unique receipt number
 */
function generateReceiptNumber($pdo, $prefix = 'RCP-') {
    $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING(receipt_number, LENGTH('$prefix') + 1) AS UNSIGNED)) as max_num FROM payment_receipts WHERE receipt_number LIKE '{$prefix}%'");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $next_num = ($result['max_num'] ?? 0) + 1;
    return $prefix . str_pad($next_num, 6, '0', STR_PAD_LEFT);
}

/**
 * Generate bill number
 */
function generateBillNumber($pdo) {
    $settings_stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('invoice_prefix', 'invoice_number_length')");
    $settings = $settings_stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    $prefix = $settings['invoice_prefix'] ?? 'INV-';
    $length = (int)($settings['invoice_number_length'] ?? 5);
    
    $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING(bill_number, LENGTH('$prefix') + 1) AS UNSIGNED)) as max_num FROM bills WHERE bill_number LIKE '{$prefix}%'");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $next_num = ($result['max_num'] ?? 0) + 1;
    
    return $prefix . str_pad($next_num, $length, '0', STR_PAD_LEFT);
}

/**
 * Get payment method ID by name
 */
function getPaymentMethodId($pdo, $name) {
    $stmt = $pdo->prepare("SELECT id FROM payment_methods WHERE LOWER(name) = LOWER(?)");
    $stmt->execute([$name]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result ? $result['id'] : null;
}

/**
 * Get FonePay payment method ID
 */
function getFonePayMethodId($pdo) {
    return getPaymentMethodId($pdo, 'FonePay');
}

/**
 * Get OPD consultation service
 */
function getOPDConsultationService($pdo) {
    $stmt = $pdo->prepare("SELECT id, name, fee_amount FROM services WHERE code = 'OPD-CONS' LIMIT 1");
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: ['id' => 8, 'name' => 'OPD Consultation', 'fee_amount' => 500.00];
}

/**
 * Create payment receipt (for tracking payments)
 */
function createPaymentReceipt($pdo, $data) {
    try {
        $receipt_number = generateReceiptNumber($pdo);
        $stmt = $pdo->prepare("
            INSERT INTO payment_receipts (
                receipt_number, bill_id, bill_number, patient_id, 
                payment_method_id, amount, payment_date, payment_time,
                payment_reference, transaction_id, remarks, received_by, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, CURDATE(), CURTIME(), ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $receipt_number, $data['bill_id'], $data['bill_number'], $data['patient_id'],
            $data['payment_method_id'] ?? null, $data['amount'],
            $data['payment_reference'] ?? null, $data['transaction_id'] ?? null,
            $data['remarks'] ?? null, $data['received_by'] ?? null
        ]);
        return $pdo->lastInsertId();
    } catch (Exception $e) {
        error_log("Error creating payment receipt: " . $e->getMessage());
        return false;
    }
}

// ============================================
// CASH REPORTS - All from bills table
// ============================================

/**
 * Get daily cash collection (from bills table only)
 */
function getDailyCashReport($pdo, $date = null) {
    $date = $date ?? date('Y-m-d');
    
    // All payments from bills table
    $stmt = $pdo->prepare("
        SELECT 
            COALESCE(pm.name, 'Cash') as payment_method,
            b.bill_type,
            COUNT(*) as count,
            SUM(b.paid_amount) as amount
        FROM bills b
        LEFT JOIN payment_methods pm ON b.payment_method_id = pm.id
        WHERE DATE(b.bill_date) = ? AND b.paid_amount > 0
        GROUP BY pm.id, pm.name, b.bill_type
        ORDER BY b.bill_type, pm.name
    ");
    $stmt->execute([$date]);
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Group by type
    $by_type = [];
    $total = 0;
    foreach ($payments as $row) {
        $type = $row['bill_type'] ?: 'other';
        if (!isset($by_type[$type])) {
            $by_type[$type] = [];
        }
        $by_type[$type][] = [
            'payment_method' => $row['payment_method'],
            'count' => $row['count'],
            'amount' => $row['amount']
        ];
        $total += $row['amount'];
    }
    
    return [
        'date' => $date,
        'by_type' => $by_type,
        'grand_total' => $total
    ];
}

/**
 * Get collection by payment method (from bills table only)
 */
function getCollectionByPaymentMethod($pdo, $start_date, $end_date) {
    $stmt = $pdo->prepare("
        SELECT 
            COALESCE(pm.name, 'Cash') as payment_method,
            SUM(b.paid_amount) as amount,
            COUNT(*) as count
        FROM bills b
        LEFT JOIN payment_methods pm ON b.payment_method_id = pm.id
        WHERE DATE(b.bill_date) BETWEEN ? AND ? AND b.paid_amount > 0
        GROUP BY pm.id, pm.name
        ORDER BY amount DESC
    ");
    $stmt->execute([$start_date, $end_date]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $result = [
        'cash' => 0,
        'card' => 0,
        'fonepay' => 0,
        'other' => 0,
        'total' => 0
    ];
    
    foreach ($rows as $row) {
        $method = strtolower($row['payment_method']);
        if (strpos($method, 'cash') !== false) {
            $result['cash'] += $row['amount'];
        } elseif (strpos($method, 'card') !== false) {
            $result['card'] += $row['amount'];
        } elseif (strpos($method, 'fonepay') !== false) {
            $result['fonepay'] += $row['amount'];
        } else {
            $result['other'] += $row['amount'];
        }
        $result['total'] += $row['amount'];
    }
    
    return $result;
}

/**
 * Get collection by bill type (appointments, electricity, etc.)
 */
function getCollectionByBillType($pdo, $start_date, $end_date) {
    $stmt = $pdo->prepare("
        SELECT 
            COALESCE(b.bill_type, 'other') as bill_type,
            SUM(b.paid_amount) as amount,
            COUNT(*) as count
        FROM bills b
        WHERE DATE(b.bill_date) BETWEEN ? AND ? AND b.paid_amount > 0
        GROUP BY b.bill_type
        ORDER BY amount DESC
    ");
    $stmt->execute([$start_date, $end_date]);
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
