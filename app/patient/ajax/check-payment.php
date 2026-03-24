<?php
/**
 * Patient App - Check Payment Status AJAX
 * Actively verifies payment with FonePay API (same logic as website)
 */
require_once __DIR__ . "/../../includes/session-init.php";
header('Content-Type: application/json');

if (!isset($_SESSION['patient_id'])) {
    echo json_encode(['paid' => false, 'error' => 'Not authenticated']);
    exit;
}

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../includes/fonepay/FonePayAPI.php';

try {
    $appointment_id = isset($_GET['appointment_id']) ? (int)$_GET['appointment_id'] : 0;
    $transaction_id = isset($_GET['transaction_id']) ? $_GET['transaction_id'] : '';
    
    if (!$appointment_id) {
        echo json_encode(['paid' => false, 'error' => 'Invalid appointment']);
        exit;
    }
    
    $pdo = getDatabaseConnection();
    
    // Check appointment payment status first
    $stmt = $pdo->prepare("
        SELECT a.payment_status, a.status, a.patient_id, ft.status as transaction_status, ft.transaction_id
        FROM appointments a
        LEFT JOIN fonepay_transactions ft ON ft.appointment_id = a.id
        WHERE a.id = ? AND a.patient_id = ?
        ORDER BY ft.created_at DESC
        LIMIT 1
    ");
    $stmt->execute([$appointment_id, $_SESSION['patient_id']]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$result) {
        echo json_encode(['paid' => false, 'error' => 'Appointment not found']);
        exit;
    }
    
    // Already paid - return immediately
    if ($result['payment_status'] === 'paid') {
        echo json_encode([
            'paid' => true,
            'payment_status' => 'paid',
            'message' => 'Payment completed'
        ]);
        exit;
    }
    
    // If transaction already marked as success in our DB, confirm payment
    if ($result['transaction_status'] === 'success' || $result['transaction_status'] === 'completed') {
        confirmPayment($pdo, $appointment_id, $result['patient_id']);
        echo json_encode(['paid' => true, 'payment_status' => 'paid', 'message' => 'Payment confirmed']);
        exit;
    }
    
    // ACTIVE VERIFICATION: Check with FonePay API directly
    $prn = $transaction_id ?: ($result['transaction_id'] ?? null);
    
    if ($prn) {
        $fonepay = getFonePayAPI();
        
        if ($fonepay->isConfigured()) {
            $status_result = $fonepay->checkQRStatus($prn);
            
            error_log("App FonePay Check for PRN $prn: " . json_encode($status_result));
            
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
                    confirmPayment($pdo, $appointment_id, $result['patient_id']);
                    
                    $pdo->commit();
                    
                    echo json_encode([
                        'paid' => true,
                        'payment_status' => 'paid',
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
        'paid' => false,
        'payment_status' => $result['payment_status'],
        'transaction_status' => $result['transaction_status'],
        'message' => 'Waiting for payment'
    ]);
    
} catch (Exception $e) {
    error_log("Check payment error: " . $e->getMessage());
    echo json_encode(['paid' => false, 'error' => 'Server error']);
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
