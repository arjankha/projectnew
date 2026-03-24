<?php
/**
 * Check Payment Status AJAX Endpoint
 * Actively verifies payment with FonePay API
 */

header('Content-Type: application/json');

require_once '../../config/config.php';
require_once '../../includes/functions.php';
require_once '../../includes/fonepay/FonePayAPI.php';

try {
    $pdo = getDatabaseConnection();
    
    $appointment_id = isset($_GET['appointment_id']) ? (int)$_GET['appointment_id'] : null;
    $transaction_id = isset($_GET['transaction_id']) ? $_GET['transaction_id'] : null;
    
    if (!$appointment_id) {
        echo json_encode(['success' => false, 'message' => 'Invalid request']);
        exit;
    }
    
    // Check appointment payment status first
    $stmt = $pdo->prepare("SELECT payment_status, status, patient_id FROM appointments WHERE id = ?");
    $stmt->execute([$appointment_id]);
    $appointment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$appointment) {
        echo json_encode(['success' => false, 'message' => 'Appointment not found']);
        exit;
    }
    
    // Already paid - return immediately
    if ($appointment['payment_status'] === 'paid') {
        echo json_encode([
            'success' => true,
            'status' => 'paid',
            'message' => 'Payment completed'
        ]);
        exit;
    }
    
    // Check local transaction status first
    $trans_stmt = $pdo->prepare("
        SELECT id, transaction_id, status FROM fonepay_transactions 
        WHERE appointment_id = ? 
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    $trans_stmt->execute([$appointment_id]);
    $transaction = $trans_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($transaction && ($transaction['status'] === 'success' || $transaction['status'] === 'completed')) {
        // Already marked as paid in our DB - update appointment
        confirmPayment($pdo, $appointment_id, $appointment['patient_id']);
        echo json_encode(['success' => true, 'status' => 'paid', 'message' => 'Payment completed']);
        exit;
    }
    
    // ACTIVE VERIFICATION: Check with FonePay API directly
    $prn = $transaction_id ?: ($transaction['transaction_id'] ?? null);
    
    if ($prn) {
        $fonepay = getFonePayAPI();
        
        if ($fonepay->isConfigured()) {
            $status_result = $fonepay->checkQRStatus($prn);
            
            error_log("FonePay Status Check for PRN $prn: " . json_encode($status_result));
            
            if ($status_result['success'] && $status_result['payment_status'] === 'paid') {
                // Payment confirmed by FonePay! Update our database
                $pdo->beginTransaction();
                
                try {
                    // Update transaction
                    $update_trans = $pdo->prepare("
                        UPDATE fonepay_transactions 
                        SET status = 'success',
                            fonepay_trace_id = ?,
                            payment_completed_at = NOW(),
                            updated_at = NOW()
                        WHERE transaction_id = ?
                    ");
                    $update_trans->execute([
                        $status_result['fonepay_trace_id'] ?? '',
                        $prn
                    ]);
                    
                    // Confirm payment
                    confirmPayment($pdo, $appointment_id, $appointment['patient_id']);
                    
                    $pdo->commit();
                    
                    echo json_encode([
                        'success' => true,
                        'status' => 'paid',
                        'message' => 'Payment verified with FonePay'
                    ]);
                    exit;
                } catch (Exception $e) {
                    $pdo->rollBack();
                    throw $e;
                }
            }
        }
    }
    
    // Payment still pending
    echo json_encode([
        'success' => true,
        'status' => 'pending',
        'message' => 'Waiting for payment'
    ]);
    
} catch (Exception $e) {
    error_log("Payment status check error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error checking payment status'
    ]);
}

/**
 * Confirm payment - update all related tables
 */
function confirmPayment($pdo, $appointment_id, $patient_id) {
    // Update appointments
    $update_appt = $pdo->prepare("
        UPDATE appointments 
        SET payment_status = 'paid', 
            payment_method = 'online',
            status = 'confirmed',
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
            updated_at = NOW()
        WHERE appointment_id = ?
    ");
    $update_bills->execute([$appointment_id]);
    
    // Update appointment_slots
    $update_slots = $pdo->prepare("
        UPDATE appointment_slots 
        SET status = 'booked',
            patient_id = ?,
            updated_at = NOW()
        WHERE appointment_id = ?
    ");
    $update_slots->execute([$patient_id, $appointment_id]);
}
