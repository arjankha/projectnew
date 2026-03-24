<?php
/**
 * Fonepay Payment Verification Handler
 * Alternative verification endpoint that handles both redirect and server-to-server callbacks
 */

session_start();
require_once '../../config/config.php';
require_once '../../config/fonepay_config.php';
require_once '../../includes/functions.php';

// Create logs directory if it doesn't exist
$log_dir = __DIR__ . '/../../logs';
if (!is_dir($log_dir)) {
    mkdir($log_dir, 0755, true);
}

// Enable error logging for debugging
error_reporting(E_ALL);
ini_set('log_errors', 1);
$log_file = $log_dir . '/fonepay_debug.log';

// Log all incoming parameters for debugging
$debug_log = date('Y-m-d H:i:s') . " - Fonepay Verify Callback Received\n";
$debug_log .= "GET Parameters: " . json_encode($_GET) . "\n";
$debug_log .= "POST Parameters: " . json_encode($_POST) . "\n";
$debug_log .= "Request URI: " . ($_SERVER['REQUEST_URI'] ?? 'N/A') . "\n";
$debug_log .= "User Agent: " . ($_SERVER['HTTP_USER_AGENT'] ?? 'N/A') . "\n";
$debug_log .= "Remote IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'N/A') . "\n";
file_put_contents($log_file, $debug_log . "\n", FILE_APPEND | LOCK_EX);

$pdo = getDatabaseConnection();

// Get response parameters from Fonepay (handle both GET and POST)
$prn = $_POST['PRN'] ?? $_GET['PRN'] ?? '';
$pid = $_POST['PID'] ?? $_GET['PID'] ?? '';
$ps = $_POST['PS'] ?? $_GET['PS'] ?? '';
$rc = $_POST['RC'] ?? $_GET['RC'] ?? '';
$dv = $_POST['DV'] ?? $_GET['DV'] ?? '';
$uid = $_POST['UID'] ?? $_GET['UID'] ?? '';
$bc = $_POST['BC'] ?? $_GET['BC'] ?? '';
$ini = $_POST['INI'] ?? $_GET['INI'] ?? '';
$p_amt = $_POST['P_AMT'] ?? $_GET['P_AMT'] ?? '';
$r_amt = $_POST['R_AMT'] ?? $_GET['R_AMT'] ?? '';

$payment_success = false;
$message = '';
$appointment_id = null;

try {
    // Response data for verification
    $response_data = [
        'PRN' => $prn,
        'PID' => $pid,
        'PS' => $ps,
        'RC' => $rc,
        'UID' => $uid,
        'BC' => $bc,
        'INI' => $ini,
        'P_AMT' => $p_amt,
        'R_AMT' => $r_amt,
        'DV' => $dv
    ];
    
    // Verify DV hash if function exists
    if (function_exists('verifyFonepayResponse')) {
        $calculated_dv = verifyFonepayResponse($response_data);
        
        // Check if DV matches
        if (strtoupper($dv) !== $calculated_dv) {
            throw new Exception('Payment verification failed: Invalid signature');
        }
    }
    
    // Get appointment ID from transaction
    $trans_stmt = $pdo->prepare("SELECT appointment_id FROM fonepay_transactions WHERE transaction_id = ?");
    $trans_stmt->execute([$prn]);
    $trans = $trans_stmt->fetch(PDO::FETCH_ASSOC);
    $appointment_id = $trans['appointment_id'] ?? null;
    
    // Check payment status
    if ($ps === 'true' && $rc === 'successful') {
        $payment_success = true;
        
        // Update payment and confirm appointment
        $pdo->beginTransaction();
        
        // Update fonepay_transactions status
        $update_stmt = $pdo->prepare("
            UPDATE fonepay_transactions 
            SET status = 'success',
                payment_completed_at = NOW(),
                verified_at = NOW(),
                fonepay_trace_id = ?,
                bank_code = ?,
                initiator = ?,
                paid_amount = ?,
                fonepay_response = ?
            WHERE transaction_id = ?
        ");
        
        $payment_response = json_encode($response_data);
        $update_stmt->execute([$uid, $bc, $ini, $p_amt, $payment_response, $prn]);
        
        // Mark appointment as confirmed
        if ($appointment_id) {
            // Check if appointment was cancelled (payment took too long)
            $check_appt = $pdo->prepare("SELECT status FROM appointments WHERE id = ?");
            $check_appt->execute([$appointment_id]);
            $appt_status = $check_appt->fetchColumn();
            
            if ($appt_status === 'cancelled') {
                file_put_contents($log_file, date('Y-m-d H:i:s') . " - WARNING: Payment received for CANCELLED appointment #$appointment_id. PRN: $prn. Reviving appointment.\n", FILE_APPEND | LOCK_EX);
            }
            
            // Confirm appointment (revive if cancelled - payment was successful)
            $appt_stmt = $pdo->prepare("
                UPDATE appointments 
                SET status = 'confirmed',
                    payment_status = 'paid',
                    payment_method = 'online',
                    updated_at = NOW()
                WHERE id = ?
            ");
            $appt_stmt->execute([$appointment_id]);
            
            // Update bills table - mark as paid
            $bill_stmt = $pdo->prepare("
                UPDATE bills 
                SET payment_status = 'paid',
                    status = 'paid',
                    paid_amount = total_amount,
                    balance_amount = 0.00,
                    payment_reference = ?,
                    updated_at = NOW()
                WHERE appointment_id = ?
            ");
            $bill_stmt->execute([$prn, $appointment_id]);
            
            // Get appointment details for slot update
            $appt_details = $pdo->prepare("SELECT doctor_id, appointment_date, slot_id, patient_id FROM appointments WHERE id = ?");
            $appt_details->execute([$appointment_id]);
            $appt = $appt_details->fetch(PDO::FETCH_ASSOC);
            
            if ($appt && $appt['slot_id']) {
                // Check if slot can be updated (belongs to this appointment OR was held by cancelled/unpaid booking)
                $check_slot = $pdo->prepare("
                    SELECT aps.appointment_id, a.status as appt_status, a.payment_status 
                    FROM appointment_slots aps 
                    LEFT JOIN appointments a ON aps.appointment_id = a.id 
                    WHERE aps.id = ?
                ");
                $check_slot->execute([$appt['slot_id']]);
                $slot_check = $check_slot->fetch(PDO::FETCH_ASSOC);
                
                $can_update = false;
                if (!$slot_check['appointment_id']) {
                    $can_update = true;
                } elseif ($slot_check['appointment_id'] == $appointment_id) {
                    $can_update = true;
                } elseif ($slot_check['appt_status'] === 'cancelled' || $slot_check['payment_status'] !== 'paid') {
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
                    $slot_update_stmt->execute([$appointment_id, $appt['patient_id'], $appt['slot_id']]);
                } else {
                    file_put_contents($log_file, date('Y-m-d H:i:s') . " - WARNING: Slot #{$appt['slot_id']} belongs to PAID appointment #{$slot_check['appointment_id']} - cannot overwrite for appointment $appointment_id\n", FILE_APPEND | LOCK_EX);
                }
                
                // Synchronize slot availability
                if (function_exists('synchronizeSlotAvailability')) {
                    synchronizeSlotAvailability($appt['doctor_id'], $appt['appointment_date'], $pdo);
                }
            } elseif ($appt) {
                // Log warning if no slot_id - should not happen with current system
                file_put_contents($log_file, date('Y-m-d H:i:s') . " - WARNING: Appointment $appointment_id has no slot_id\n", FILE_APPEND | LOCK_EX);
            }
        }
        
        $pdo->commit();
        $message = 'Payment verified and appointment confirmed successfully';
        
        file_put_contents($log_file, date('Y-m-d H:i:s') . " - SUCCESS: $message for PRN: $prn\n", FILE_APPEND | LOCK_EX);
        
        // Send confirmation emails after successful payment
        if ($appointment_id) {
            try {
                // Load email helper if not already loaded
                if (!function_exists('queueEmail')) {
                    require_once dirname(__DIR__, 2) . '/includes/email_helper.php';
                }
                
                // Fetch complete appointment details for emails
                $email_stmt = $pdo->prepare("
                    SELECT a.*, 
                           a.appointment_number,
                           a.appointment_date,
                           a.appointment_time,
                           a.duration_minutes,
                           a.notes,
                           a.chief_complaint,
                           a.symptoms,
                           a.priority,
                           a.booking_source,
                           a.booking_fee,
                           p.first_name as patient_first_name,
                           p.last_name as patient_last_name,
                           p.phone as patient_phone,
                           p.email as patient_email,
                           p.patient_id as patient_code,
                           p.age as patient_age,
                           p.gender as patient_gender,
                           e.first_name as doctor_first_name,
                           e.last_name as doctor_last_name,
                           e.full_name as doctor_name,
                           e.position as doctor_position,
                           d.name as department_name,
                           d.email as department_email,
                           ms.name as specialization_name,
                           aps.slot_number
                    FROM appointments a
                    LEFT JOIN patients p ON a.patient_id = p.id
                    LEFT JOIN employees e ON a.doctor_id = e.id
                    LEFT JOIN departments d ON a.department_id = d.id
                    LEFT JOIN medical_specializations ms ON e.medical_specialization = ms.id
                    LEFT JOIN appointment_slots aps ON a.slot_id = aps.id
                    WHERE a.id = ?
                ");
                $email_stmt->execute([$appointment_id]);
                $appt_data = $email_stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($appt_data) {
                    // Prepare email variables
                    $patient_name = trim($appt_data['patient_first_name'] . ' ' . $appt_data['patient_last_name']);
                    $doctor_name = $appt_data['doctor_name'] ?? trim($appt_data['doctor_first_name'] . ' ' . $appt_data['doctor_last_name']);
                    $appointment_date_formatted = date('l, F j, Y', strtotime($appt_data['appointment_date']));

                        // Debug: Log department email value
                        file_put_contents($log_file, date('Y-m-d H:i:s') . " - DEBUG: department_email value: " . ($appt_data['department_email'] ?? 'NULL') . "\n", FILE_APPEND | LOCK_EX);
                    
                    // Build logo URL dynamically from current request
                    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || 
                                (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https" : "http";
                    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
                    $script_name = $_SERVER['SCRIPT_NAME'] ?? '';
                    
                    // Extract project base path dynamically
                    $path_parts = explode('/', trim($script_name, '/'));
                    $project_base = '';
                    if (!empty($path_parts[0]) && !in_array($path_parts[0], ['public', 'admin', 'api', 'auth', 'appointments', 'config'])) {
                        $project_base = '/' . $path_parts[0];
                    }
                    $baseUrl = $protocol . '://' . $host . $project_base;
                    
                    $hospitalLogoWhite = getEmailSystemSetting('hospital_logo_white', 'hospital', '');
                    $hospitalLogo = getEmailSystemSetting('hospital_logo', 'hospital', '');
                    $logoToUse = !empty($hospitalLogoWhite) ? $hospitalLogoWhite : $hospitalLogo;
                    $logoUrl = !empty($logoToUse) ? $baseUrl . '/' . ltrim($logoToUse, '/') : '';
                    
                    $email_vars = [
                        'patient_name' => $patient_name,
                        'patient_phone' => $appt_data['patient_phone'] ?? '',
                        'patient_email' => $appt_data['patient_email'] ?? '',
                        'patient_id' => $appt_data['patient_code'] ?? '',
                        'patient_age' => $appt_data['patient_age'] ?? '',
                        'patient_gender' => $appt_data['patient_gender'] ?? '',
                        'patient_details' => ($appt_data['patient_age'] ? 'Age: ' . $appt_data['patient_age'] : '') . 
                                           ($appt_data['patient_gender'] ? ' | ' . ucfirst($appt_data['patient_gender']) : ''),
                        'doctor_name' => $doctor_name,
                        'department_name' => $appt_data['department_name'] ?? '',
                        'specialization_name' => $appt_data['specialization_name'] ?? '',
                        'specialization_info' => $appt_data['specialization_name'] ? '<div>Specialization: ' . $appt_data['specialization_name'] . '</div>' : '',
                        'appointment_number' => $appt_data['appointment_number'] ?? '',
                        'appointment_date' => $appt_data['appointment_date'] ?? '',
                        'appointment_date_formatted' => $appointment_date_formatted,
                        'appointment_time' => date('h:i A', strtotime($appt_data['appointment_time'])),
                        'slot_number' => $appt_data['slot_number'] ?? '',
                        'slot_info' => $appt_data['slot_number'] ? ' (Slot #' . $appt_data['slot_number'] . ')' : '',
                        'duration_minutes' => $appt_data['duration_minutes'] ?? 30,
                        'payment_amount' => number_format($appt_data['booking_fee'], 2),
                        'payment_method' => 'Online Payment (FonePay)',
                        'transaction_id' => $prn,
                        'payment_time' => date('Y-m-d H:i:s'),
                        'notes_section' => $appt_data['notes'] ? '<div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 15px;"><strong>Notes:</strong><br>' . nl2br(htmlspecialchars($appt_data['notes'])) . '</div>' : '',
                        'hospital_name' => getEmailSystemSetting('hospital_name', 'hospital', 'MyMediQ BNH Hospital'),
                        'hospital_logo' => $logoUrl,
                        'hospital_logo_white' => $logoUrl,
                        'hospital_phone' => getEmailSystemSetting('hospital_phone', 'hospital', ''),
                        'hospital_email' => getEmailSystemSetting('hospital_email', 'hospital', ''),
                        'hospital_address' => getEmailSystemSetting('hospital_address', 'hospital', ''),
                        'primary_color' => getEmailSystemSetting('primary_color', 'design', '#0f477c'),
                        'current_datetime' => date('Y-m-d H:i:s'),
                        'generated_date' => date('M j, Y h:i A'),
                        'qr_code_url' => 'https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=' . urlencode($appt_data['appointment_number'] ?? ''),
                        // Status badge variables
                        'status_badge_bg' => '#28a745',
                        'status_badge_color' => '#fff',
                        'status_badge_text' => '✓ PAID',
                        // Time and slot HTML
                        'time_html' => '<div style="font-size: 16px; color: #666; margin-top: 5px;">🕐 ' . date('h:i A', strtotime($appt_data['appointment_time'])) . '</div>',
                        'slot_html' => $appt_data['slot_number'] ? '<td align="right" style="vertical-align: middle;"><div style="background: #0f477c; color: #fff; padding: 10px 20px; border-radius: 10px; text-align: center;"><div style="font-size: 10px; text-transform: uppercase; opacity: 0.85;">SLOT</div><div style="font-size: 20px; font-weight: 700;">#' . $appt_data['slot_number'] . '</div></div></td>' : '',
                        'specialization_html' => $appt_data['specialization_name'] ? '<br><span style="font-size: 12px; color: #666;">' . htmlspecialchars($appt_data['specialization_name']) . '</span>' : '',
                        'payment_html' => '<div style="font-size: 22px; font-weight: 700; color: #28a745;">NPR ' . number_format($appt_data['booking_fee'], 2) . '</div><div style="font-size: 11px; color: #666; margin-top: 5px;">TXN: ' . htmlspecialchars($prn) . '</div><span style="display: inline-block; background: #d4edda; color: #155724; padding: 3px 10px; border-radius: 15px; font-size: 10px; font-weight: 700; margin-top: 8px;">✓ Paid</span>',
                        'department_notes_html' => ''
                    ];
                    
                    // 1. Send email to patient
                    if (!empty($appt_data['patient_email'])) {
                        $patient_template = getEmailTemplate('appointment_confirmation');
                        if ($patient_template) {
                            $patient_subject = replaceTemplateVariables($patient_template['subject'], $email_vars);
                            $patient_body = replaceTemplateVariables($patient_template['body'], $email_vars);
                            
                            queueEmail(
                                $appt_data['patient_email'],
                                $patient_name,
                                $patient_subject,
                                $patient_body,
                                '',
                                [],
                                5,
                                null
                            );
                            file_put_contents($log_file, date('Y-m-d H:i:s') . " - Patient email queued: " . $appt_data['patient_email'] . "\n", FILE_APPEND | LOCK_EX);
                        } else {
                            file_put_contents($log_file, date('Y-m-d H:i:s') . " - ERROR: Patient template 'appointment_confirmation' not found\n", FILE_APPEND | LOCK_EX);
                        }
                    }
                    
                    // 2. Send email to department if department email exists
                    file_put_contents($log_file, date('Y-m-d H:i:s') . " - DEBUG: Entering department email block. Value: " . ($appt_data['department_email'] ?? 'NULL') . "\n", FILE_APPEND | LOCK_EX);
                    if (!empty($appt_data['department_email'])) {
                        $dept_template = getEmailTemplate('appointment_department_notification');
                        if ($dept_template) {
                            $dept_subject = replaceTemplateVariables($dept_template['subject'], $email_vars);
                            $dept_body = replaceTemplateVariables($dept_template['body'], $email_vars);
                            file_put_contents($log_file, date('Y-m-d H:i:s') . " - DEBUG: Queuing department email to: " . $appt_data['department_email'] . "\n", FILE_APPEND | LOCK_EX);
                            queueEmail(
                                $appt_data['department_email'],
                                $appt_data['department_name'] . ' Department',
                                $dept_subject,
                                $dept_body,
                                '',
                                [],
                                7, // Higher priority for department notifications
                                null
                            );
                            file_put_contents($log_file, date('Y-m-d H:i:s') . " - Department email queued: " . $appt_data['department_email'] . "\n", FILE_APPEND | LOCK_EX);
                        } else {
                            file_put_contents($log_file, date('Y-m-d H:i:s') . " - ERROR: Department template 'appointment_department_notification' not found\n", FILE_APPEND | LOCK_EX);
                        }
                    } else {
                        file_put_contents($log_file, date('Y-m-d H:i:s') . " - DEBUG: department_email is empty, skipping department email send.\n", FILE_APPEND | LOCK_EX);
                    }
                }
            } catch (Exception $email_error) {
                // Log email error but don't fail the payment verification
                file_put_contents($log_file, date('Y-m-d H:i:s') . " - Email error: " . $email_error->getMessage() . "\n", FILE_APPEND | LOCK_EX);
            }
        }
    } else {
        $payment_success = false;
        $message = 'Payment failed or was cancelled. Reason: ' . $rc;
        
        // Determine actual status - don't immediately mark as failed
        $final_status = 'pending';
        if ($rc === 'cancelled' || $rc === 'cancel') {
            $final_status = 'cancelled';
        } elseif ($rc === 'failed' && ($ps === 'false' || $ps === false)) {
            $final_status = 'failed';
        }
        
        // Update payment status
        $update_stmt = $pdo->prepare("
            UPDATE fonepay_transactions 
            SET status = ?,
                fonepay_response = ?,
                verified_at = NOW(),
                verification_source = 'verify_page'
            WHERE transaction_id = ?
        ");
        
        $payment_response = json_encode($response_data);
        $update_stmt->execute([$final_status, $payment_response, $prn]);
        
        file_put_contents($log_file, date('Y-m-d H:i:s') . " - NOT SUCCESS: Status=$final_status, $message for PRN: $prn\n", FILE_APPEND | LOCK_EX);
    }
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    $error_msg = "Fonepay verification error: " . $e->getMessage();
    error_log($error_msg);
    
    // Log detailed error for debugging
    $debug_log = date('Y-m-d H:i:s') . " - ERROR: $error_msg\n";
    $debug_log .= "Stack trace: " . $e->getTraceAsString() . "\n";
    file_put_contents($log_file, $debug_log . "\n", FILE_APPEND | LOCK_EX);
    
    $payment_success = false;
    $message = 'Payment verification error: ' . $e->getMessage();
}

// Redirect based on result
if ($payment_success && $appointment_id) {
    header('Location: ' . url('booking-confirmation?appointment_id=' . $appointment_id . '&payment=fonepay&status=success'));
} elseif ($appointment_id) {
    header('Location: ' . url('booking-payment?appointment_id=' . $appointment_id . '&error=payment_failed'));
} else {
    // Show error page if no appointment ID
    include_once '../includes/header.php';
    ?>
    <link rel="stylesheet" href="<?php echo asset('css/booking.php'); ?>?v=<?php echo time(); ?>">
    <section class="confirmation-page-content">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <!-- Instruction -->
                    <div class="booking-instructions mb-4">
                        <div class="instruction-icon"><i class="fas fa-<?php echo $payment_success ? 'check-circle' : 'exclamation-triangle'; ?>"></i></div>
                        <div class="instruction-text">
                            <?php if ($payment_success): ?>
                            <strong>Payment Successful!</strong> However, we couldn't link it to your appointment. Please contact the hospital with your reference number.
                            <?php else: ?>
                            <strong>Payment Issue!</strong> There was a problem verifying your payment. Please try again or contact the hospital for assistance.
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="booking-card text-center p-4">
                        <div class="mb-4">
                            <i class="fas fa-<?php echo $payment_success ? 'check-circle text-success' : 'times-circle text-danger'; ?>" style="font-size: 4rem;"></i>
                        </div>
                        <h4 class="mb-3">Payment <?php echo $payment_success ? 'Successful' : 'Failed'; ?></h4>
                        <p class="text-muted"><?php echo htmlspecialchars($message); ?></p>
                        <?php if (!empty($prn)): ?>
                        <p class="mb-4"><strong>Reference:</strong> <?php echo htmlspecialchars($prn); ?></p>
                        <?php endif; ?>
                        <a href="<?php echo url('find-doctors'); ?>" class="btn btn-primary-custom">
                            <i class="fas fa-home me-2"></i>Go to Home
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php
    include_once '../includes/footer.php';
}
