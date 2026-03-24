<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../config/config.php';

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Ensure user_id is set
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1; // Default admin user
}

header('Content-Type: application/json');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Method not allowed');
    }

    $appointment_id = isset($_POST['appointment_id']) ? intval($_POST['appointment_id']) : 0;
    $action = isset($_POST['action']) ? trim($_POST['action']) : '';

    if ($appointment_id <= 0) {
        throw new Exception('Invalid appointment ID');
    }

    if (empty($action)) {
        throw new Exception('Action not specified');
    }

    $pdo = getDatabaseConnection();
    
    // Get current appointment details
    $stmt = $pdo->prepare('SELECT * FROM appointments WHERE id = ?');
    $stmt->execute([$appointment_id]);
    $appointment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$appointment) {
        throw new Exception('Appointment not found');
    }

    $new_status = null;
    $allowed_current_status = null;
    $success_message = '';

    switch ($action) {
        case 'checkin':
            // Check in: scheduled -> confirmed
            $allowed_current_status = 'scheduled';
            $new_status = 'confirmed';
            $success_message = 'Appointment checked in successfully';
            break;
            
        case 'no_arrived':
            // No arrived: scheduled -> no_show  
            $allowed_current_status = 'scheduled';
            $new_status = 'no_show';
            $success_message = 'Appointment marked as no arrived';
            break;
            
        case 'mark_completed':
            // Mark completed: confirmed -> completed
            $allowed_current_status = 'confirmed';
            $new_status = 'completed';
            $success_message = 'Appointment marked as completed';
            break;
            
        case 'mark_no_show':
            // Mark no show: confirmed -> no_show
            $allowed_current_status = 'confirmed';
            $new_status = 'no_show';
            $success_message = 'Appointment marked as no show';
            break;
            
        default:
            throw new Exception('Invalid action specified');
    }

    // Verify current status allows this action
    if ($appointment['status'] !== $allowed_current_status) {
        throw new Exception("Cannot perform '{$action}' on appointment with status '{$appointment['status']}'. Expected status: '{$allowed_current_status}'");
    }

    // Update appointment status
    $stmt = $pdo->prepare('
        UPDATE appointments 
        SET status = ?, updated_at = CURRENT_TIMESTAMP, updated_by = ? 
        WHERE id = ?
    ');
    $result = $stmt->execute([$new_status, $_SESSION['user_id'], $appointment_id]);
    
    if (!$result) {
        throw new Exception('Failed to update appointment status');
    }

    // Log the status change for audit trail
    $log_stmt = $pdo->prepare('
        INSERT INTO appointment_logs (appointment_id, user_id, action, old_status, new_status, created_at) 
        VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
    ');
    $log_stmt->execute([
        $appointment_id, 
        $_SESSION['user_id'], 
        $action, 
        $appointment['status'], 
        $new_status
    ]);

    echo json_encode([
        'success' => true,
        'message' => $success_message,
        'appointment_id' => $appointment_id,
        'old_status' => $appointment['status'],
        'new_status' => $new_status
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>