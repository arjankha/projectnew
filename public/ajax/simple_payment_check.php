<?php
/**
 * Simple Payment Check
 * Quick check if payment is completed for polling
 */

header('Content-Type: application/json');

require_once '../../config/config.php';
require_once '../../includes/email_helper.php';
require_once '../../includes/sms_helper.php';

$appointment_id = (int)($_POST['appointment_id'] ?? $_GET['appointment_id'] ?? 0);

if (!$appointment_id) {
    echo json_encode(['success' => false, 'error' => 'Missing appointment ID']);
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Check fonepay_transactions status first
    $stmt = $pdo->prepare("
        SELECT ft.status, ft.transaction_id, ft.amount, a.payment_status as appt_payment_status
        FROM fonepay_transactions ft
        JOIN appointments a ON a.id = ft.appointment_id
        WHERE ft.appointment_id = ? 
        ORDER BY ft.created_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$appointment_id]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($payment && ($payment['status'] === 'success' || $payment['appt_payment_status'] === 'paid')) {
        // Check if we already processed this (to avoid duplicate emails)
        $check_stmt = $pdo->prepare("SELECT payment_status FROM appointments WHERE id = ?");
        $check_stmt->execute([$appointment_id]);
        $current_status = $check_stmt->fetchColumn();
        $already_paid = ($current_status === 'paid');
        
        // Payment successful - ensure appointment is confirmed
        $update_stmt = $pdo->prepare("
            UPDATE appointments 
            SET status = 'confirmed',
                payment_status = 'paid',
                payment_method = 'online',
                updated_at = NOW()
            WHERE id = ? AND payment_status != 'paid'
        ");
        $update_stmt->execute([$appointment_id]);
        
        // Update bills table - mark as paid
        $update_bills = $pdo->prepare("
            UPDATE bills 
            SET payment_status = 'paid',
                status = 'paid',
                paid_amount = total_amount,
                balance_amount = 0.00,
                payment_reference = ?,
                updated_at = NOW()
            WHERE appointment_id = ? AND payment_status != 'paid'
        ");
        $update_bills->execute([$payment['transaction_id'], $appointment_id]);
        
        // Send emails only if this is the first time we're marking as paid
        if (!$already_paid) {
            try {
                // Use consolidated function to send both emails
                if (function_exists('sendPaymentConfirmationEmails')) {
                    sendPaymentConfirmationEmails($appointment_id);
                }
            } catch (Exception $email_error) {
                error_log("Email sending error in payment check: " . $email_error->getMessage());
            }
            
            // Send SMS confirmation
            try {
                $sms_stmt = $pdo->prepare("
                    SELECT a.id, a.appointment_number, a.appointment_date, a.appointment_time, a.slot_id,
                           p.phone, p.full_name, p.first_name, p.last_name,
                           e.salutation, e.full_name as doc_full_name, e.first_name as doc_first_name, e.last_name as doc_last_name,
                           d.name as department_name,
                           ds.display_slot_times, aps.slot_number
                    FROM appointments a
                    INNER JOIN patients p ON a.patient_id = p.id
                    INNER JOIN employees e ON a.doctor_id = e.id
                    LEFT JOIN departments d ON a.department_id = d.id
                    LEFT JOIN appointment_slots aps ON a.slot_id = aps.id
                    LEFT JOIN doctor_schedules ds ON aps.schedule_id = ds.id
                    WHERE a.id = ?
                ");
                $sms_stmt->execute([$appointment_id]);
                $sms_data = $sms_stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($sms_data) {
                    $patient_phone = $sms_data['phone'];
                    $patient_name = $sms_data['full_name'] ?: trim($sms_data['first_name'] . ' ' . ($sms_data['last_name'] ?? ''));
                    
                    if ($patient_phone) {
                        // Format time/slot based on display_slot_times setting
                        $time_display = '';
                        if ($sms_data['display_slot_times']) {
                            $time_obj = new DateTime($sms_data['appointment_time']);
                            $time_display = $time_obj->format('g:i A');
                        } else {
                            $time_display = 'Slot ' . ($sms_data['slot_number'] ?? '1');
                        }
                        
                        $formatted_date = date('M j, Y', strtotime($sms_data['appointment_date']));
                        $doctor_name = ($sms_data['salutation'] ? $sms_data['salutation'] . ' ' : '') . 
                                       ($sms_data['doc_full_name'] ?: trim($sms_data['doc_first_name'] . ' ' . ($sms_data['doc_last_name'] ?? '')));
                        
                        // Try to use SMS template
                        $template_data = [
                            'patient_name' => $patient_name,
                            'token_no' => $sms_data['slot_number'] ?? '1',
                            'appointment_number' => $sms_data['appointment_number'],
                            'doctor_name' => $doctor_name,
                            'department' => $sms_data['department_name'] ?? 'OPD',
                            'date' => $formatted_date,
                            'time' => $time_display
                        ];
                        
                        $sms_result = sendSMSFromTemplate($patient_phone, 'appointment_confirmed', $template_data, 'appointment');
                        
                        // If template doesn't exist, use default message
                        if (!$sms_result['success'] && strpos($sms_result['message'], 'Template not found') !== false) {
                            $message = "Dear {$patient_name}, Your appointment (#{$sms_data['appointment_number']}) with {$doctor_name} is CONFIRMED for {$formatted_date} at {$time_display}. Thank you!";
                            sendSMS($patient_phone, $message, 'appointment');
                        }
                    }
                }
            } catch (Exception $sms_error) {
                error_log('SMS send error for appointment ' . $appointment_id . ': ' . $sms_error->getMessage());
            }
        }
        
        echo json_encode([
            'success' => true,
            'payment_status' => 'completed',
            'appointment_confirmed' => true,
            'transaction_id' => $payment['transaction_id']
        ]);
    } else {
        // Payment still pending
        echo json_encode([
            'success' => true,
            'payment_status' => 'pending',
            'appointment_confirmed' => false
        ]);
    }
    
} catch (Exception $e) {
    error_log("Payment check error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Server error']);
}
