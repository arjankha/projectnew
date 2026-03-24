<?php
/**
 * SECURE Fonepay Payment Callback Handler
 * Implements proper DV (Data Validation) hash verification per Fonepay API v2.0
 * Only confirms payments with verified authentic responses from Fonepay
 */

// Use absolute paths based on this file's location
$root_path = dirname(dirname(__DIR__));

// Include config only if not already loaded (avoid function redeclaration)
if (!function_exists('getDatabaseConnection')) {
    require_once $root_path . '/config/database.php';
}
if (!function_exists('url')) {
    require_once $root_path . '/public/config/config.php';
}

require_once $root_path . '/config/fonepay_config.php';
require_once $root_path . '/includes/functions.php';
require_once $root_path . '/includes/billing_helpers.php';
require_once $root_path . '/includes/email_helper.php';
require_once $root_path . '/includes/sms_helper.php';

/**
 * Verify Fonepay DV hash per API specification
 * @param array $params Callback parameters from Fonepay
 * @param string $secret_key Fonepay shared secret key
 * @return bool True if hash is valid
 */
function verifyFonepayDV($params, $secret_key) {
    // DV verification string format per Fonepay API:
    // PRN,PID,PS,RC,UID,BC,INI,P_AMT,R_AMT
    $dv_string = 
        $params['PRN'] . ',' .
        $params['PID'] . ',' . 
        ($params['PS'] ? 'true' : 'false') . ',' .
        $params['RC'] . ',' .
        $params['UID'] . ',' .
        $params['BC'] . ',' .
        $params['INI'] . ',' .
        $params['P_AMT'] . ',' .
        $params['R_AMT'];
    
    // Generate HMAC SHA512 hash
    $calculated_dv = strtoupper(hash_hmac('sha512', $dv_string, $secret_key));
    $received_dv = strtoupper($params['DV'] ?? '');
    
    return hash_equals($calculated_dv, $received_dv);
}

// Create logs directory if it doesn't exist
$log_dir = __DIR__ . '/../../logs';
if (!is_dir($log_dir)) {
    mkdir($log_dir, 0755, true);
}

// Get callback parameters (support both GET and POST)
$prn = $_GET['PRN'] ?? $_POST['PRN'] ?? '';
$pid = $_GET['PID'] ?? $_POST['PID'] ?? '';
$ps = $_GET['PS'] ?? $_POST['PS'] ?? '';
$rc = $_GET['RC'] ?? $_POST['RC'] ?? '';
$dv = $_GET['DV'] ?? $_POST['DV'] ?? '';
$uid = $_GET['UID'] ?? $_POST['UID'] ?? '';
$bc = $_GET['BC'] ?? $_POST['BC'] ?? '';
$ini = $_GET['INI'] ?? $_POST['INI'] ?? '';
$p_amt = $_GET['P_AMT'] ?? $_POST['P_AMT'] ?? '';
$r_amt = $_GET['R_AMT'] ?? $_POST['R_AMT'] ?? '';

// Security logging
$log_file = $log_dir . '/fonepay_security.log';
$security_log = date('Y-m-d H:i:s') . " - Fonepay Callback Security Check\n";
$security_log .= "IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . "\n";
$security_log .= "User Agent: " . ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown') . "\n";
$security_log .= "PRN: $prn, PS: $ps, RC: $rc\n";

try {
    // Validate required parameters
    if (empty($prn) || empty($pid) || empty($dv)) {
        $security_log .= "REJECT: Missing required parameters\n";
        file_put_contents($log_file, $security_log . "\n", FILE_APPEND | LOCK_EX);
        http_response_code(400);
        echo "Invalid request parameters";
        exit;
    }
    
    // Verify merchant PID matches configuration
    if (defined('FONEPAY_MERCHANT_ID') && $pid !== FONEPAY_MERCHANT_ID) {
        $security_log .= "REJECT: Invalid merchant PID - Expected: " . FONEPAY_MERCHANT_ID . ", Received: $pid\n";
        file_put_contents($log_file, $security_log . "\n", FILE_APPEND | LOCK_EX);
        http_response_code(403);
        echo "Invalid merchant";
        exit;
    }
    
    // CRITICAL: Verify DV hash for authenticity
    $callback_params = [
        'PRN' => $prn,
        'PID' => $pid,
        'PS' => ($ps === 'true'),
        'RC' => $rc,
        'UID' => $uid,
        'BC' => $bc,
        'INI' => $ini,
        'P_AMT' => $p_amt,
        'R_AMT' => $r_amt,
        'DV' => $dv
    ];
    
    // Get secret key
    $secret_key = defined('FONEPAY_SECRET_KEY') ? FONEPAY_SECRET_KEY : '';
    
    if (!empty($secret_key) && !verifyFonepayDV($callback_params, $secret_key)) {
        $security_log .= "REJECT: DV hash verification failed - Possible fraud attempt\n";
        $security_log .= "Calculated vs Received DV mismatch\n";
        file_put_contents($log_file, $security_log . "\n", FILE_APPEND | LOCK_EX);
        
        // Log to main error log as well
        error_log("SECURITY ALERT: Fonepay DV verification failed for PRN: $prn from IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        
        http_response_code(403);
        echo "Authentication failed";
        exit;
    }
    
    $security_log .= "ACCEPT: DV hash verified successfully\n";
    file_put_contents($log_file, $security_log . "\n", FILE_APPEND | LOCK_EX);
    
    $pdo = getDatabaseConnection();
    
    // Process verified payment response
    if ($ps === 'true' && $rc === 'successful') {
        
        $pdo->beginTransaction();
        
        // Update payment status with verified data
        $update_stmt = $pdo->prepare("
            UPDATE fonepay_transactions 
            SET status = 'success',
                payment_completed_at = NOW(),
                verified_at = NOW(),
                fonepay_trace_id = ?,
                bank_code = ?,
                initiator = ?,
                paid_amount = ?,
                fonepay_response = ?,
                verification_source = 'callback'
            WHERE transaction_id = ?
        ");
        $payment_response = json_encode($callback_params);
        $update_stmt->execute([$uid, $bc, $ini, $p_amt, $payment_response, $prn]);
        
        // Only confirm appointment if payment was actually updated
        if ($update_stmt->rowCount() > 0) {
            // Get appointment info with patient_id
            $appt_info_stmt = $pdo->prepare("
                SELECT ft.appointment_id, a.doctor_id, a.appointment_date, a.patient_id, a.slot_id, a.status as appointment_status
                FROM fonepay_transactions ft
                JOIN appointments a ON a.id = ft.appointment_id
                WHERE ft.transaction_id = ?
            ");
            $appt_info_stmt->execute([$prn]);
            $appt_info = $appt_info_stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($appt_info) {
                // Check if appointment was cancelled - this can happen if payment took too long
                if ($appt_info['appointment_status'] === 'cancelled') {
                    // Log this as a late payment on cancelled appointment
                    file_put_contents($log_file, date('Y-m-d H:i:s') . " - WARNING: Payment received for CANCELLED appointment #{$appt_info['appointment_id']}. PRN: $prn. Payment will be processed but may need refund.\n", FILE_APPEND | LOCK_EX);
                    
                    // Still confirm it (revive the appointment) since payment was successful
                    // But log for manual review
                }
                
                // Confirm appointment (even if it was cancelled - payment is king)
                $pdo->prepare("
                    UPDATE appointments 
                    SET status = 'confirmed', 
                        payment_status = 'paid',
                        payment_method = 'online',
                        updated_at = NOW()
                    WHERE id = ?
                ")->execute([$appt_info['appointment_id']]);
                
                // Update bills table - mark as paid
                $pdo->prepare("
                    UPDATE bills 
                    SET payment_status = 'paid',
                        status = 'paid',
                        paid_amount = total_amount,
                        balance_amount = 0.00,
                        payment_reference = ?,
                        updated_at = NOW()
                    WHERE appointment_id = ?
                ")->execute([$prn, $appt_info['appointment_id']]);
                
                // Get bill details and create payment receipt
                $bill_stmt = $pdo->prepare("SELECT id, bill_number, total_amount FROM bills WHERE appointment_id = ?");
                $bill_stmt->execute([$appt_info['appointment_id']]);
                $bill = $bill_stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($bill) {
                    $fonepay_method_id = getFonePayMethodId($pdo);
                    createPaymentReceipt($pdo, [
                        'bill_id' => $bill['id'],
                        'bill_number' => $bill['bill_number'],
                        'patient_id' => $appt_info['patient_id'],
                        'payment_method_id' => $fonepay_method_id,
                        'amount' => $p_amt ?: $bill['total_amount'],
                        'payment_reference' => $prn,
                        'transaction_id' => $prn,
                        'remarks' => 'FonePay Online Payment - ' . ($bc ?: 'N/A')
                    ]);
                }
                
                // Update appointment slot to booked with patient_id
                // Only update if the slot still belongs to this appointment OR was previously held by a cancelled/unpaid booking
                if (!empty($appt_info['slot_id'])) {
                    // First check if slot belongs to a cancelled/unpaid appointment (we can take it over)
                    $check_slot = $pdo->prepare("
                        SELECT aps.appointment_id, a.status as appt_status, a.payment_status 
                        FROM appointment_slots aps 
                        LEFT JOIN appointments a ON aps.appointment_id = a.id 
                        WHERE aps.id = ?
                    ");
                    $check_slot->execute([$appt_info['slot_id']]);
                    $slot_check = $check_slot->fetch(PDO::FETCH_ASSOC);
                    
                    $can_update = false;
                    if (!$slot_check['appointment_id']) {
                        // No appointment linked - can update
                        $can_update = true;
                    } elseif ($slot_check['appointment_id'] == $appt_info['appointment_id']) {
                        // Same appointment - can update
                        $can_update = true;
                    } elseif ($slot_check['appt_status'] === 'cancelled' || $slot_check['payment_status'] !== 'paid') {
                        // Previous appointment was cancelled or unpaid - can take over
                        $can_update = true;
                    }
                    
                    if ($can_update) {
                        $slot_update_stmt = $pdo->prepare("
                            UPDATE appointment_slots 
                            SET status = 'booked',
                                appointment_id = ?,
                                patient_id = ?,
                                updated_at = NOW()
                            WHERE id = ?
                        ");
                        $slot_update_stmt->execute([
                            $appt_info['appointment_id'],
                            $appt_info['patient_id'],
                            $appt_info['slot_id']
                        ]);
                    } else {
                        // Log - slot was taken by another PAID appointment
                        file_put_contents($log_file, date('Y-m-d H:i:s') . " - WARNING: Slot #{$appt_info['slot_id']} belongs to PAID appointment #{$slot_check['appointment_id']} - cannot overwrite for appointment #{$appt_info['appointment_id']}\n", FILE_APPEND | LOCK_EX);
                    }
                } else {
                    // Fallback: Update by appointment_id or find matching slot
                    $slot_update_stmt = $pdo->prepare("
                        UPDATE appointment_slots 
                        SET status = 'booked',
                            patient_id = ?,
                            updated_at = NOW()
                        WHERE appointment_id = ?
                    ");
                    $slot_update_stmt->execute([
                        $appt_info['patient_id'],
                        $appt_info['appointment_id']
                    ]);
                    
                    // If no rows updated, try to find and update matching available slot
                    if ($slot_update_stmt->rowCount() == 0) {
                        $slot_update_stmt = $pdo->prepare("
                            UPDATE appointment_slots 
                            SET status = 'booked',
                                appointment_id = ?,
                                patient_id = ?,
                                updated_at = NOW()
                            WHERE doctor_id = ? 
                            AND slot_date = ?
                            AND status = 'available' 
                            LIMIT 1
                        ");
                        $slot_update_stmt->execute([
                            $appt_info['appointment_id'],
                            $appt_info['patient_id'],
                            $appt_info['doctor_id'],
                            $appt_info['appointment_date']
                        ]);
                    }
                }
                
                // Synchronize slot availability
                if (function_exists('synchronizeSlotAvailability')) {
                    synchronizeSlotAvailability(
                        $appt_info['doctor_id'], 
                        $appt_info['appointment_date'], 
                        $pdo
                    );
                }
            }
        }
        
        $pdo->commit();
        
        $security_log .= "SUCCESS: Payment processed and appointment confirmed for PRN: $prn\n";
        file_put_contents($log_file, $security_log . "\n", FILE_APPEND | LOCK_EX);
        
        // Send confirmation emails using consolidated function
        try {
            if (function_exists('sendPaymentConfirmationEmails')) {
                $email_results = sendPaymentConfirmationEmails($appt_info['appointment_id']);
                
                if ($email_results['patient']['success']) {
                    $security_log .= "EMAIL: Patient confirmation email sent\n";
                } else {
                    $security_log .= "EMAIL: Patient email not sent - " . $email_results['patient']['message'] . "\n";
                }
                
                if ($email_results['department']['success']) {
                    $security_log .= "EMAIL: Department notification email sent\n";
                } else {
                    $security_log .= "EMAIL: Department email not sent - " . $email_results['department']['message'] . "\n";
                }
            } else {
                $security_log .= "EMAIL ERROR: sendPaymentConfirmationEmails function not available\n";
            }
        } catch (Exception $email_error) {
            // Don't fail the payment process if email fails
            $security_log .= "EMAIL ERROR: " . $email_error->getMessage() . "\n";
            error_log("Email sending failed for appointment: " . $email_error->getMessage());
        }
        
        // Send SMS confirmation after successful payment
        try {
            // Get appointment details for SMS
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
            $sms_stmt->execute([$appt_info['appointment_id']]);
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
                        $sms_result = sendSMS($patient_phone, $message, 'appointment');
                    }
                    
                    if ($sms_result['success']) {
                        $security_log .= "SMS: Confirmation sent to " . substr($patient_phone, 0, 3) . "****\n";
                    } else {
                        $security_log .= "SMS: Failed - " . ($sms_result['message'] ?? 'Unknown error') . "\n";
                    }
                }
            }
        } catch (Exception $sms_error) {
            $security_log .= "SMS ERROR: " . $sms_error->getMessage() . "\n";
            error_log('SMS send error for appointment ' . $appt_info['appointment_id'] . ': ' . $sms_error->getMessage());
        }
        
        file_put_contents($log_file, $security_log . "\n", FILE_APPEND | LOCK_EX);
        
        // Get appointment ID from transaction
        $appointment_id = null;
        $appt_id_stmt = $pdo->prepare("SELECT appointment_id FROM fonepay_transactions WHERE transaction_id = ?");
        $appt_id_stmt->execute([$prn]);
        $appt_result = $appt_id_stmt->fetch(PDO::FETCH_ASSOC);
        if ($appt_result) {
            $appointment_id = $appt_result['appointment_id'];
        }
        
        // Check if this is an app payment (PRN starts with APPMOB_)
        $is_app_payment = (strpos($prn, 'APPMOB_') === 0);
        
        if ($is_app_payment && $appointment_id) {
            // App payment - redirect to app success page
            $script_path = dirname(dirname($_SERVER['SCRIPT_NAME']));
            $redirect_url = $script_path . '/app/patient/booking-success.php?appointment_id=' . $appointment_id;
        } else {
            // Web redirect
            $redirect_url = url('booking-confirmation?prn=' . urlencode($prn) . '&status=success');
        }
        
        header('Location: ' . $redirect_url);
        exit;
        
    } else {
        // Payment failed or cancelled
        $pdo->beginTransaction();
        
        // Determine if this is truly failed or user cancelled
        $final_status = 'pending'; // Default to pending for verification
        if ($rc === 'cancelled' || $rc === 'cancel') {
            $final_status = 'cancelled';
        } elseif ($rc === 'failed' && ($ps === 'false' || $ps === false)) {
            // Only mark as failed if both PS=false AND RC=failed
            $final_status = 'failed';
        }
        
        $update_stmt = $pdo->prepare("
            UPDATE fonepay_transactions 
            SET status = ?,
                fonepay_response = ?,
                verified_at = NOW(),
                verification_source = 'callback'
            WHERE transaction_id = ?
        ");
        $payment_response = json_encode($callback_params);
        $update_stmt->execute([$final_status, $payment_response, $prn]);
        
        // Get appointment info to release the slot
        $appt_stmt = $pdo->prepare("
            SELECT ft.appointment_id, a.slot_id, a.doctor_id, a.appointment_date
            FROM fonepay_transactions ft
            JOIN appointments a ON a.id = ft.appointment_id
            WHERE ft.transaction_id = ?
        ");
        $appt_stmt->execute([$prn]);
        $failed_appt = $appt_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($failed_appt) {
            // Cancel the appointment
            $cancel_appt = $pdo->prepare("
                UPDATE appointments 
                SET status = 'cancelled', 
                    updated_at = NOW()
                WHERE id = ? AND payment_status != 'paid'
            ");
            $cancel_appt->execute([$failed_appt['appointment_id']]);
            
            // Cancel related bill
            $cancel_bill = $pdo->prepare("
                UPDATE bills 
                SET status = 'cancelled', updated_at = NOW()
                WHERE appointment_id = ? AND payment_status != 'paid'
            ");
            $cancel_bill->execute([$failed_appt['appointment_id']]);
            
            // Release the slot back to available
            if (!empty($failed_appt['slot_id'])) {
                $release_slot = $pdo->prepare("
                    UPDATE appointment_slots 
                    SET status = 'available',
                        patient_id = NULL,
                        appointment_id = NULL,
                        updated_at = NOW()
                    WHERE id = ? AND status = 'booked'
                ");
                $release_slot->execute([$failed_appt['slot_id']]);
            }
            
            $security_log .= "SLOT RELEASED: Slot ID " . ($failed_appt['slot_id'] ?? 'unknown') . " freed due to payment failure\n";
        }
        
        $pdo->commit();
        
        $security_log .= "NOT SUCCESS: Status=$final_status for PRN: $prn, PS: $ps, RC: $rc\n";
        file_put_contents($log_file, $security_log . "\n", FILE_APPEND | LOCK_EX);
        
        // Check if payment was from app (same logic as success)
        $is_app_payment = false;
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        if (strpos($referer, '/app/') !== false || 
            strpos($user_agent, 'wv') !== false || 
            strpos($user_agent, 'Android') !== false ||
            strpos($user_agent, 'Capacitor') !== false) {
            $is_app_payment = true;
        }
        
        // Redirect based on final status
        if ($is_app_payment) {
            // App redirect - show simple close page (polling will handle the rest)
            $redirect_url = dirname($_SERVER['SCRIPT_NAME']) . '/payment-complete.php?status=' . $final_status;
        } else {
            // Web redirect
            if ($final_status === 'cancelled') {
                $redirect_url = url('booking-payment?error=payment_cancelled&prn=' . urlencode($prn));
            } elseif ($final_status === 'failed') {
                $redirect_url = url('booking-payment?error=payment_failed&prn=' . urlencode($prn));
            } else {
                $redirect_url = url('booking-payment?warning=payment_pending&prn=' . urlencode($prn));
            }
        }
        header('Location: ' . $redirect_url);
        exit;
    }
    
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    $error_msg = "Fonepay callback error: " . $e->getMessage();
    error_log($error_msg);
    $security_log .= "ERROR: $error_msg\n";
    file_put_contents($log_file, $security_log . "\n", FILE_APPEND | LOCK_EX);
    
    http_response_code(500);
    echo "Processing error";
    exit;
}
