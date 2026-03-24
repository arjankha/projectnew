<?php
session_start();
require_once '../../../config/config.php';
require_once '../../../includes/billing_helpers.php';
header('Content-Type: application/json');

$invoice_number = $_POST['invoice_number'] ?? '';
$new_status = $_POST['status'] ?? '';
$payment_amount = floatval($_POST['payment_amount'] ?? 0);
$payment_method_id = intval($_POST['payment_method_id'] ?? 0); // Now using payment_method_id from database
$payment_notes = $_POST['payment_notes'] ?? '';

$allowed_status = ['paid','unpaid','partial'];

if(!$invoice_number || !in_array($new_status, $allowed_status)){
    http_response_code(400);
    echo json_encode(['error'=>'Invalid parameters']);
    exit;
}

// Default to Cash (id=14) if no payment method provided
if($payment_method_id <= 0){
    $payment_method_id = 14; // Cash
}

try{
    $pdo = getDatabaseConnection();
    $pdo->beginTransaction();
    
    // Get invoice details
    $stmt = $pdo->prepare("SELECT company_id, SUM(total_amount) as total_amount FROM electricity_bill WHERE invoice_number = ? GROUP BY company_id");
    $stmt->execute([$invoice_number]);
    $invoice_data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if(!$invoice_data){
        throw new Exception('Invoice not found');
    }
    
    // Check if payment records exist (prevent marking as unpaid if payments exist)
    if($new_status === 'unpaid'){
        $payment_check = $pdo->prepare("SELECT COUNT(*) as payment_count FROM electricity_payments WHERE invoice_number = ?");
        $payment_check->execute([$invoice_number]);
        $payment_data = $payment_check->fetch(PDO::FETCH_ASSOC);
        
        if($payment_data['payment_count'] > 0){
            throw new Exception('Cannot mark as unpaid - Payment records exist for this invoice');
        }
    }
    
    $receipt_number = null;
    $payment_date = null;
    
    // If marking as paid, create payment record and receipt
    if($new_status === 'paid'){
        // Use provided amount or full invoice amount
        if($payment_amount <= 0){
            $payment_amount = $invoice_data['total_amount'];
        }
        
        // Generate simple sequential receipt number starting from RCP-1
        $receipt_stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING(receipt_number, 5) AS UNSIGNED)) as max_num FROM electricity_payments WHERE receipt_number LIKE 'RCP-%'");
        $max_receipt = $receipt_stmt->fetchColumn();
        $next_number = ($max_receipt ? $max_receipt + 1 : 1);
        $receipt_number = 'RCP-' . $next_number;
        
        // Get payment method name for legacy column
        $pm_stmt = $pdo->prepare("SELECT name FROM payment_methods WHERE id = ?");
        $pm_stmt->execute([$payment_method_id]);
        $payment_method_name = $pm_stmt->fetchColumn() ?: 'Cash';
        
        // Map to legacy enum value for backward compatibility
        $legacy_method_map = [
            'Cash' => 'cash',
            'Cheque' => 'cheque',
            'Bank Transfer' => 'bank_transfer',
            'Card' => 'card'
        ];
        $legacy_payment_method = $legacy_method_map[$payment_method_name] ?? 'cash';
        
        // Insert payment record using MySQL NOW() for accurate server time
        $stmt = $pdo->prepare("
            INSERT INTO electricity_payments 
            (invoice_number, company_id, payment_amount, payment_method, payment_method_id, payment_date, receipt_number, notes, created_by, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW(), ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $invoice_number,
            $invoice_data['company_id'],
            $payment_amount,
            $legacy_payment_method,
            $payment_method_id,
            $receipt_number,
            $payment_notes,
            $_SESSION['user_id'] ?? 1
        ]);
        
        // Get the actual payment date that was inserted
        $payment_date_stmt = $pdo->prepare("SELECT payment_date FROM electricity_payments WHERE receipt_number = ?");
        $payment_date_stmt->execute([$receipt_number]);
        $payment_date = $payment_date_stmt->fetchColumn();
        
        // ============================================
        // CREATE BILL ENTRY FOR UNIFIED REPORTING
        // ============================================
        $bill_number = generateBillNumber($pdo);
        
        // payment_method_id is already passed from the form
        
        // Get or create electricity service
        $service_stmt = $pdo->prepare("SELECT id, name FROM services WHERE code = 'ELEC-BILL' LIMIT 1");
        $service_stmt->execute();
        $elec_service = $service_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$elec_service) {
            // Create electricity service if not exists
            $pdo->prepare("INSERT INTO services (name, code, description, service_type, fee_amount, status, created_at) VALUES ('Electricity Billing', 'ELEC-BILL', 'Electricity bill collection', 'other', 0, 'active', NOW())")->execute();
            $elec_service = ['id' => $pdo->lastInsertId(), 'name' => 'Electricity Billing'];
        }
        
        // Insert into bills table
        $bill_stmt = $pdo->prepare("
            INSERT INTO bills (
                bill_number, patient_id, appointment_id, bill_type,
                bill_date, subtotal, total_amount, paid_amount, balance_amount,
                payment_method_id, payment_reference, status, payment_status,
                notes, created_by, created_at
            ) VALUES (?, NULL, NULL, 'other', CURDATE(), ?, ?, ?, 0, ?, ?, 'paid', 'paid', ?, ?, NOW())
        ");
        $bill_stmt->execute([
            $bill_number,
            $payment_amount,
            $payment_amount,
            $payment_amount,
            $payment_method_id,
            $invoice_number,
            'Electricity Invoice: ' . $invoice_number . ' | Company ID: ' . $invoice_data['company_id'],
            $_SESSION['user_id'] ?? 1
        ]);
        $bill_id = $pdo->lastInsertId();
        
        // Insert into bill_details table
        $detail_stmt = $pdo->prepare("
            INSERT INTO bill_details (
                bill_id, bill_number, service_id, service_name, description,
                quantity, unit_price, line_total, created_at
            ) VALUES (?, ?, ?, ?, ?, 1, ?, ?, NOW())
        ");
        $detail_stmt->execute([
            $bill_id,
            $bill_number,
            $elec_service['id'],
            $elec_service['name'],
            'Electricity Invoice: ' . $invoice_number,
            $payment_amount,
            $payment_amount
        ]);
        // ============================================
        
        // Update electricity_bill with receipt info using MySQL NOW()
        $stmt = $pdo->prepare("UPDATE electricity_bill SET status=?, receipt_number=?, payment_date=NOW() WHERE invoice_number=?");
        $stmt->execute([$new_status, $receipt_number, $invoice_number]);
    } else {
        // Just update status for unpaid/partial using NULL for dates
        $stmt = $pdo->prepare("UPDATE electricity_bill SET status=?, receipt_number=NULL, payment_date=NULL WHERE invoice_number=?");
        $stmt->execute([$new_status, $invoice_number]);
        
        // Remove payment records if marking as unpaid
        if($new_status === 'unpaid'){
            $stmt = $pdo->prepare("DELETE FROM electricity_payments WHERE invoice_number=?");
            $stmt->execute([$invoice_number]);
        }
        
        // Set payment_date to NULL for response
        $payment_date = null;
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'receipt_number' => $receipt_number,
        'payment_date' => $payment_date,
        'payment_amount' => $payment_amount
    ]);
    
} catch(Exception $e){
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
} 