<?php
/**
 * Patient App - Cancel Appointment AJAX
 */
require_once __DIR__ . "/../../includes/session-init.php";
header('Content-Type: application/json');

if (!isset($_SESSION['patient_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

require_once __DIR__ . '/../../../config/database.php';

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $appointment_id = isset($input['appointment_id']) ? (int)$input['appointment_id'] : 0;
    
    if (!$appointment_id) {
        echo json_encode(['success' => false, 'message' => 'Invalid appointment ID']);
        exit;
    }
    
    $pdo = getDatabaseConnection();
    
    // Verify appointment belongs to this patient and is cancellable
    $stmt = $pdo->prepare("
        SELECT a.id, a.status, a.payment_status, a.slot_id, a.appointment_date
        FROM appointments a
        WHERE a.id = ? AND a.patient_id = ?
    ");
    $stmt->execute([$appointment_id, $_SESSION['patient_id']]);
    $appointment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$appointment) {
        echo json_encode(['success' => false, 'message' => 'Appointment not found']);
        exit;
    }
    
    // Check if cancellable (only pending/scheduled, not already cancelled)
    $status = strtolower($appointment['status'] ?? '');
    if (!in_array($status, ['pending', 'scheduled', 'confirmed'])) {
        echo json_encode(['success' => false, 'message' => 'This appointment cannot be cancelled']);
        exit;
    }
    
    // Check if appointment date is in the past
    if (strtotime($appointment['appointment_date']) < strtotime('today')) {
        echo json_encode(['success' => false, 'message' => 'Cannot cancel past appointments']);
        exit;
    }
    
    $pdo->beginTransaction();
    
    // Cancel the appointment
    $cancel_stmt = $pdo->prepare("
        UPDATE appointments 
        SET status = 'cancelled', 
            cancellation_reason = 'Cancelled by patient via app',
            cancelled_at = NOW(),
            updated_at = NOW()
        WHERE id = ?
    ");
    $cancel_stmt->execute([$appointment_id]);
    
    // Release the slot if exists
    if (!empty($appointment['slot_id'])) {
        $release_stmt = $pdo->prepare("
            UPDATE appointment_slots 
            SET status = 'available', 
                appointment_id = NULL, 
                patient_id = NULL,
                notes = NULL,
                updated_at = NOW()
            WHERE id = ?
        ");
        $release_stmt->execute([$appointment['slot_id']]);
    }
    
    // Cancel any unpaid bills
    $cancel_bill = $pdo->prepare("
        UPDATE bills 
        SET status = 'cancelled', updated_at = NOW()
        WHERE appointment_id = ? AND payment_status != 'paid'
    ");
    $cancel_bill->execute([$appointment_id]);
    
    $pdo->commit();
    
    echo json_encode(['success' => true, 'message' => 'Appointment cancelled successfully']);
    
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Cancel appointment error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to cancel appointment']);
}
