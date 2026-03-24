<?php
/**
 * Confirm Payment Handler
 * Verifies payment with FonePay API before confirming
 */

header('Content-Type: application/json');

require_once '../../config/config.php';
require_once '../../config/fonepay_config.php';
require_once '../../includes/billing_helpers.php';
require_once '../../includes/fonepay/FonePayAPI.php';

$appointment_id = (int)($_POST['appointment_id'] ?? 0);
$prn = $_POST['prn'] ?? '';

if (!$appointment_id) {
    echo json_encode(['success' => false, 'error' => 'Missing appointment ID']);
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Get transaction details first
    $stmt = $pdo->prepare("
        SELECT ft.*, a.patient_id, a.payment_status as appt_payment_status
        FROM fonepay_transactions ft
        JOIN appointments a ON a.id = ft.appointment_id
        WHERE ft.appointment_id = ? 
        ORDER BY ft.created_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$appointment_id]);
    $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$transaction) {
        throw new Exception('Transaction not found');
    }
    
    // Already paid - just return success
    if ($transaction['status'] === 'success' && $transaction['appt_payment_status'] === 'paid') {
        echo json_encode(['success' => true, 'message' => 'Already confirmed']);
        exit;
    }
    
    // IMPORTANT: Verify payment with FonePay API first
    $fonepay = getFonePayAPI();
    $verification_passed = false;
    $fonepay_trace_id = null;
    $bank_code = null;
    $paid_amount = null;
    
    if ($fonepay->isConfigured()) {
        $prn_to_check = $prn ?: $transaction['transaction_id'];
        $status_result = $fonepay->checkQRStatus($prn_to_check);
        
        error_log("Payment Verification for PRN $prn_to_check: " . json_encode($status_result));
        
        if ($status_result['success']) {
            $payment_status = strtolower($status_result['payment_status'] ?? '');
            
            if (in_array($payment_status, ['paid', 'success', 'completed', 'successful'])) {
                $verification_passed = true;
                $fonepay_trace_id = $status_result['fonepay_trace_id'] ?? null;
                // bank_code and paid_amount come from the FonePay response
            }
        }
    }
    
    // Only proceed if FonePay verification passed
    if (!$verification_passed) {
        echo json_encode([
            'success' => false, 
            'error' => 'Payment not verified by FonePay',
            'status' => 'pending'
        ]);
        exit;
    }
    
    // Now proceed with database updates
    $pdo->beginTransaction();
    
    // Update fonepay_transactions with verified data
    $update_trans = $pdo->prepare("
        UPDATE fonepay_transactions 
        SET status = 'success',
            fonepay_trace_id = COALESCE(?, fonepay_trace_id),
            payment_completed_at = NOW(),
            updated_at = NOW(),
            verification_source = 'api_verified'
        WHERE id = ?
    ");
    $update_trans->execute([$fonepay_trace_id, $transaction['id']]);
    
    // Update appointments table
    $update_appt = $pdo->prepare("
        UPDATE appointments 
        SET status = 'confirmed',
            payment_status = 'paid',
            payment_method = 'online',
            updated_at = NOW()
        WHERE id = ?
    ");
    $update_appt->execute([$appointment_id]);
    
    // Update bills table - mark as paid
    $update_bills = $pdo->prepare("
        UPDATE bills 
        SET payment_status = 'paid',
            status = 'paid',
            paid_amount = total_amount,
            balance_amount = 0.00,
            payment_reference = ?,
            updated_at = NOW()
        WHERE appointment_id = ?
    ");
    $update_bills->execute([$transaction['transaction_id'], $appointment_id]);
    
    // Get bill details for receipt
    $bill_stmt = $pdo->prepare("SELECT id, bill_number, total_amount, payment_method_id FROM bills WHERE appointment_id = ?");
    $bill_stmt->execute([$appointment_id]);
    $bill = $bill_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Create bill details now that payment is confirmed
    if ($bill) {
        // Get OPD Consultation service for bill_details
        $service_stmt = $pdo->prepare("SELECT id, name FROM services WHERE code = 'OPD-CONS' LIMIT 1");
        $service_stmt->execute();
        $opd_service = $service_stmt->fetch(PDO::FETCH_ASSOC);
        
        // Only create bill_details if service exists
        if ($opd_service) {
            $detail_stmt = $pdo->prepare("
                INSERT INTO bill_details (
                    bill_id, bill_number, service_id, service_name, 
                    description, quantity, unit_price, line_total, created_at
                ) VALUES (?, ?, ?, ?, ?, 1, ?, ?, NOW())
            ");
            
            $detail_stmt->execute([
                $bill['id'], 
                $bill['bill_number'], 
                $opd_service['id'], 
                $opd_service['name'],
                'Online Appointment Booking Fee', 
                $bill['total_amount'], 
                $bill['total_amount']
            ]);
        }
        
        // Create payment receipt
        $fonepay_method_id = getFonePayMethodId($pdo);
        createPaymentReceipt($pdo, [
            'bill_id' => $bill['id'],
            'bill_number' => $bill['bill_number'],
            'patient_id' => $transaction['patient_id'],
            'payment_method_id' => $fonepay_method_id,
            'amount' => $bill['total_amount'],
            'payment_reference' => $transaction['transaction_id'],
            'transaction_id' => $transaction['transaction_id'],
            'remarks' => 'FonePay Online Payment'
        ]);
    }
    
    // Update appointment_slots table
    $update_slots = $pdo->prepare("
        UPDATE appointment_slots 
        SET status = 'booked',
            patient_id = ?,
            updated_at = NOW()
        WHERE appointment_id = ?
    ");
    $update_slots->execute([$transaction['patient_id'], $appointment_id]);
    
    $pdo->commit();
    
    // Log the confirmation
    error_log("Payment confirmed for appointment ID: {$appointment_id}, PRN: {$prn}");
    
    echo json_encode([
        'success' => true,
        'message' => 'Payment confirmed successfully',
        'appointment_id' => $appointment_id
    ]);
    
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Payment confirmation error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
