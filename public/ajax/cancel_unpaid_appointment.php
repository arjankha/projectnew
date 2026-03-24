<?php
/**
 * Cancel Unpaid Appointment and Release Slot
 * Called when user cancels payment or closes browser window
 * 
 * IMPORTANT: This now verifies with Fonepay API before cancelling
 * to prevent race condition where payment completes after timeout
 */

session_start();
header('Content-Type: application/json');
require_once dirname(__DIR__, 2) . '/config/config.php';
require_once dirname(__DIR__, 2) . '/includes/fonepay/FonePayAPI.php';

try {
    $pdo = getDatabaseConnection();
    
    // Get request data (support both POST and beacon API)
    $input = json_decode(file_get_contents('php://input'), true);
    $appointment_id = $input['appointment_id'] ?? $_POST['appointment_id'] ?? null;
    
    if (!$appointment_id) {
        echo json_encode(['success' => false, 'message' => 'Missing appointment ID']);
        exit;
    }
    
    $appointment_id = (int)$appointment_id;
    
    // FIRST: Check if there's a Fonepay transaction and verify its actual status
    $fonepay_check = $pdo->prepare("
        SELECT transaction_id, status, amount 
        FROM fonepay_transactions 
        WHERE appointment_id = ? 
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    $fonepay_check->execute([$appointment_id]);
    $fonepay_txn = $fonepay_check->fetch(PDO::FETCH_ASSOC);
    
    if ($fonepay_txn && $fonepay_txn['transaction_id']) {
        // Verify with Fonepay API before cancelling
        try {
            $fonepay = getFonePayAPI();
            $status_result = $fonepay->checkPaymentStatus($fonepay_txn['transaction_id']);
            
            error_log("Fonepay verification before cancel - PRN: {$fonepay_txn['transaction_id']}, Result: " . json_encode($status_result));
            
            // If payment was actually successful on Fonepay, don't cancel!
            if ($status_result['success'] && in_array(strtolower($status_result['payment_status'] ?? ''), ['paid', 'success', 'completed'])) {
                error_log("PREVENTED CANCELLATION - Payment actually succeeded on Fonepay for appointment #{$appointment_id}");
                
                // Update our records to reflect the successful payment
                $pdo->beginTransaction();
                
                $update_txn = $pdo->prepare("
                    UPDATE fonepay_transactions 
                    SET status = 'success', 
                        fonepay_trace_id = ?,
                        paid_amount = amount,
                        payment_completed_at = NOW(),
                        verification_source = 'cancel_verification',
                        updated_at = NOW()
                    WHERE transaction_id = ?
                ");
                $update_txn->execute([
                    $status_result['fonepay_trace_id'] ?? null,
                    $fonepay_txn['transaction_id']
                ]);
                
                $update_appt = $pdo->prepare("
                    UPDATE appointments 
                    SET payment_status = 'paid', 
                        status = 'confirmed',
                        updated_at = NOW()
                    WHERE id = ?
                ");
                $update_appt->execute([$appointment_id]);
                
                $update_bill = $pdo->prepare("
                    UPDATE bills 
                    SET payment_status = 'paid',
                        status = 'paid',
                        paid_amount = total_amount,
                        balance_amount = 0,
                        payment_reference = ?,
                        updated_at = NOW()
                    WHERE appointment_id = ?
                ");
                $update_bill->execute([$fonepay_txn['transaction_id'], $appointment_id]);
                
                $pdo->commit();
                
                echo json_encode([
                    'success' => false, 
                    'message' => 'Payment was actually successful - appointment confirmed',
                    'payment_status' => 'paid',
                    'redirect' => '/booking-confirmation?prn=' . urlencode($fonepay_txn['transaction_id']) . '&status=success'
                ]);
                exit;
            }
        } catch (Exception $e) {
            // If verification fails, log but continue with cancellation
            error_log("Fonepay verification failed during cancel: " . $e->getMessage());
        }
    }
    
    // Proceed with cancellation only if payment was NOT successful
    $pdo->beginTransaction();
    
    // Verify appointment exists and is still unpaid
    $check_stmt = $pdo->prepare("
        SELECT a.id, a.slot_id, a.doctor_id, a.appointment_date, a.payment_status, a.status
        FROM appointments a
        WHERE a.id = ? 
        AND a.payment_status != 'paid'
        AND a.status NOT IN ('completed', 'cancelled')
        FOR UPDATE
    ");
    $check_stmt->execute([$appointment_id]);
    $appointment = $check_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$appointment) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Appointment not found or already paid/cancelled']);
        exit;
    }
    
    // Cancel the appointment
    $cancel_appt = $pdo->prepare("
        UPDATE appointments 
        SET status = 'cancelled', 
            updated_at = NOW()
        WHERE id = ?
    ");
    $cancel_appt->execute([$appointment_id]);
    
    // Cancel related bill
    $cancel_bill = $pdo->prepare("
        UPDATE bills 
        SET status = 'cancelled', updated_at = NOW()
        WHERE appointment_id = ? AND payment_status != 'paid'
    ");
    $cancel_bill->execute([$appointment_id]);
    
    // Cancel any pending fonepay transactions
    $cancel_fonepay = $pdo->prepare("
        UPDATE fonepay_transactions 
        SET status = 'cancelled', verified_at = NOW()
        WHERE appointment_id = ? AND status = 'pending'
    ");
    $cancel_fonepay->execute([$appointment_id]);
    
    // Release the slot back to available
    if (!empty($appointment['slot_id'])) {
        $release_slot = $pdo->prepare("
            UPDATE appointment_slots 
            SET status = 'available',
                patient_id = NULL,
                appointment_id = NULL,
                updated_at = NOW()
            WHERE id = ?
        ");
        $release_slot->execute([$appointment['slot_id']]);
    }
    
    $pdo->commit();
    
    // Log the cancellation
    error_log("Appointment #{$appointment_id} cancelled and slot released by user action");
    
    echo json_encode([
        'success' => true, 
        'message' => 'Appointment cancelled and slot released',
        'slot_id' => $appointment['slot_id']
    ]);
    
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Error cancelling appointment: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error cancelling appointment']);
}
