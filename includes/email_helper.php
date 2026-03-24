<?php
/**
 * Email Helper Functions
 * Provides PHPMailer-based email sending using system SMTP settings
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

// Require PHPMailer autoload
require_once __DIR__ . '/../vendor/autoload.php';

// Include settings_helper for adjustColorBrightness function
require_once __DIR__ . '/settings_helper.php';

/**
 * Send appointment notification email to department
 * @param string $departmentEmail
 * @param string $departmentName
 * @param array $appointmentData
 * @return array
 */
function sendDepartmentAppointmentNotificationEmail($departmentEmail, $departmentName, $appointmentData) {
    // Use the same template logic as patient, but with department template
    $hospitalName = getEmailSystemSetting('hospital_name', 'hospital', 'MediQ BNH Hospital');
    $hospitalLogo = getEmailSystemSetting('hospital_logo_white', 'hospital', getEmailSystemSetting('hospital_logo', 'hospital', ''));
    
    // Get base URL - Use BASE_URL constant from config/config.php
    $baseUrl = defined('BASE_URL') ? BASE_URL : 'http://localhost';
    // In CLI mode, BASE_URL is just 'http://localhost' - add project folder
    if ($baseUrl === 'http://localhost' || $baseUrl === 'https://localhost') {
        $projectFolder = defined('ROOT_PATH') ? basename(ROOT_PATH) : basename(dirname(dirname(__DIR__)));
        $baseUrl .= '/' . $projectFolder;
    }
    $baseUrl = rtrim($baseUrl, '/');
    
    $logoUrl = !empty($hospitalLogo) && !empty($baseUrl) ? $baseUrl . '/' . ltrim($hospitalLogo, '/') : '';

    $primaryColor = getEmailSystemSetting('primary_color', null, '#0f477c');
    $secondaryColor = getEmailSystemSetting('secondary_color', null, '#ca2027');
    $accentColor = getEmailSystemSetting('accent_color', null, '#28a745');

    // Prepare variables for template
    $vars = $appointmentData;
    $vars['hospital_name'] = $hospitalName;
    $vars['hospital_logo'] = $logoUrl;
    $vars['hospital_logo_white'] = $logoUrl;
    $vars['primary_color'] = $primaryColor;
    $vars['secondary_color'] = $secondaryColor;
    $vars['accent_color'] = $accentColor;
    $vars['department_name'] = $departmentName;
    $vars['current_date'] = date('M j, Y h:i A');
    $vars['generated_date'] = date('M j, Y h:i A');
    
    // Build patient_details (Age and Gender)
    $patientDetails = '';
    if (!empty($appointmentData['patient_age'])) {
        $patientDetails .= 'Age: ' . $appointmentData['patient_age'];
    }
    if (!empty($appointmentData['patient_gender'])) {
        $patientDetails .= ($patientDetails ? ' | ' : '') . ucfirst($appointmentData['patient_gender']);
    }
    $vars['patient_details'] = $patientDetails;
    
    // Build notes_section HTML (only if notes exist)
    $vars['notes_section'] = '';
    if (!empty($appointmentData['notes']) || !empty($appointmentData['chief_complaint'])) {
        $notesContent = '';
        if (!empty($appointmentData['chief_complaint'])) {
            $notesContent .= '<strong>Chief Complaint:</strong> ' . htmlspecialchars($appointmentData['chief_complaint']) . '<br>';
        }
        if (!empty($appointmentData['notes'])) {
            $notesContent .= '<strong>Notes:</strong> ' . nl2br(htmlspecialchars($appointmentData['notes']));
        }
        $vars['notes_section'] = '<table cellpadding="0" cellspacing="0" border="0" width="100%" style="background: #f8f9fa; border-radius: 8px; margin-top: 15px;">
            <tr>
                <td style="padding: 15px;">
                    <div style="font-size: 10px; color: ' . $primaryColor . '; font-weight: 600; text-transform: uppercase; margin-bottom: 6px;">
                        📝 Notes
                    </div>
                    <div style="font-size: 12px; color: #555; line-height: 1.6;">
                        ' . $notesContent . '
                    </div>
                </td>
            </tr>
        </table>';
    }

    // Send using department notification template
    $result = sendTemplatedEmail(
        'appointment_department_notification',
        $departmentEmail,
        $departmentName . ' Department',
        $vars
    );
    if (!$result['success']) {
        error_log("Department appointment email error: " . $result['message'] . " for appointment: " . ($appointmentData['appointment_number'] ?? ''));
    }
    return $result;
}

/**
 * Send all payment confirmation emails (patient + department)
 * Consolidated function to avoid duplication across payment flows
 * 
 * @param int $appointmentId The appointment ID
 * @param string|null $transactionId Optional transaction ID override
 * @return array Results with patient and department email status
 */
function sendPaymentConfirmationEmails($appointmentId, $transactionId = null) {
    $results = [
        'patient' => ['success' => false, 'message' => 'Not sent'],
        'department' => ['success' => false, 'message' => 'Not sent']
    ];
    
    try {
        $pdo = getDatabaseConnection();
        
        // Fetch complete appointment details
        $stmt = $pdo->prepare("
            SELECT 
                a.id, a.appointment_number, a.appointment_date, a.appointment_time,
                a.notes, a.chief_complaint,
                aslt.slot_number,
                ds.display_slot_times as show_time,
                p.patient_id as patient_uid,
                CONCAT(p.first_name, ' ', p.last_name) as patient_name,
                p.email as patient_email,
                p.phone as patient_phone,
                p.age as patient_age,
                p.gender as patient_gender,
                COALESCE(e.full_name, CONCAT(e.first_name, ' ', e.last_name)) as doctor_name,
                e.salutation as doctor_salutation,
                d.name as department_name,
                d.email as department_email,
                d.appointment_notes as department_notes,
                ms.name as specialization_name,
                b.total_amount as payment_amount,
                ft.transaction_id, ft.fonepay_trace_id
            FROM appointments a
            LEFT JOIN appointment_slots aslt ON aslt.id = a.slot_id
            LEFT JOIN doctor_schedules ds ON ds.id = aslt.schedule_id
            LEFT JOIN patients p ON p.id = a.patient_id
            LEFT JOIN employees e ON e.id = a.doctor_id
            LEFT JOIN departments d ON d.id = a.department_id
            LEFT JOIN medical_specializations ms ON ms.id = e.medical_specialization
            LEFT JOIN bills b ON b.appointment_id = a.id
            LEFT JOIN fonepay_transactions ft ON ft.appointment_id = a.id AND ft.status = 'success'
            WHERE a.id = ?
        ");
        $stmt->execute([$appointmentId]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$data) {
            return [
                'patient' => ['success' => false, 'message' => 'Appointment not found'],
                'department' => ['success' => false, 'message' => 'Appointment not found']
            ];
        }
        
        // Build transaction reference
        $txnReference = $transactionId ?? $data['transaction_id'] ?? '';
        if (!empty($data['fonepay_trace_id'])) {
            $txnReference .= ' | Trace: ' . $data['fonepay_trace_id'];
        }
        
        // 1. Send patient confirmation email
        if (!empty($data['patient_email'])) {
            $results['patient'] = sendAppointmentConfirmationEmail([
                'patient_name' => $data['patient_name'],
                'patient_email' => $data['patient_email'],
                'patient_phone' => $data['patient_phone'],
                'patient_id' => $data['patient_uid'],
                'doctor_name' => $data['doctor_name'],
                'doctor_salutation' => $data['doctor_salutation'] ?? 'Dr.',
                'department_name' => $data['department_name'],
                'specialization_name' => $data['specialization_name'],
                'appointment_number' => $data['appointment_number'],
                'appointment_date' => $data['appointment_date'],
                'appointment_time' => $data['appointment_time'],
                'slot_number' => $data['slot_number'],
                'show_time' => $data['show_time'] ?? true,
                'payment_status' => 'paid',
                'payment_amount' => $data['payment_amount'],
                'transaction_id' => $txnReference,
                'department_notes' => $data['department_notes']
            ]);
        } else {
            $results['patient'] = ['success' => false, 'message' => 'No patient email'];
        }
        
        // 2. Send department notification email
        if (!empty($data['department_email'])) {
            $results['department'] = sendDepartmentAppointmentNotificationEmail(
                $data['department_email'],
                $data['department_name'],
                [
                    'patient_name' => $data['patient_name'],
                    'patient_email' => $data['patient_email'],
                    'patient_phone' => $data['patient_phone'],
                    'patient_id' => $data['patient_uid'],
                    'patient_age' => $data['patient_age'],
                    'patient_gender' => $data['patient_gender'],
                    'doctor_name' => $data['doctor_name'],
                    'doctor_salutation' => $data['doctor_salutation'] ?? 'Dr.',
                    'department_name' => $data['department_name'],
                    'specialization_name' => $data['specialization_name'],
                    'appointment_number' => $data['appointment_number'],
                    'appointment_date' => $data['appointment_date'],
                    'appointment_date_formatted' => date('l, F j, Y', strtotime($data['appointment_date'])),
                    'appointment_time' => date('h:i A', strtotime($data['appointment_time'])),
                    'slot_number' => $data['slot_number'] ?? '',
                    'slot_info' => !empty($data['slot_number']) ? ' (Slot #' . $data['slot_number'] . ')' : '',
                    'duration_minutes' => 30,
                    'payment_status' => 'paid',
                    'payment_amount' => $data['payment_amount'],
                    'payment_method' => 'Online Payment (FonePay)',
                    'payment_time' => date('Y-m-d H:i:s'),
                    'transaction_id' => $txnReference,
                    'notes' => $data['notes'],
                    'chief_complaint' => $data['chief_complaint']
                ]
            );
        } else {
            $results['department'] = ['success' => false, 'message' => 'No department email'];
        }
        
    } catch (Exception $e) {
        error_log("sendPaymentConfirmationEmails error: " . $e->getMessage());
        $results['patient'] = ['success' => false, 'message' => $e->getMessage()];
        $results['department'] = ['success' => false, 'message' => $e->getMessage()];
    }
    
    return $results;
}

/**
 * Get system setting value (wrapper function)
 * 
 * @param string $key Setting key
 * @param string $group Setting group
 * @param mixed $default Default value if not found
 * @return mixed Setting value
 */
function getEmailSystemSetting($key, $group = null, $default = '') {
    // Use the main getSystemSetting if available
    if (function_exists('getSystemSetting')) {
        return getSystemSetting($key, $group, $default);
    }
    
    // Fallback: fetch from database directly
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetchColumn();
        return $result !== false ? $result : $default;
    } catch (Exception $e) {
        return $default;
    }
}

/**
 * Get SMTP settings from database
 * 
 * @return array SMTP configuration settings
 */
function getSmtpSettings() {
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key LIKE 'smtp_%'");
        $smtp_settings = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $smtp_settings[$row['setting_key']] = $row['setting_value'];
        }
        return $smtp_settings;
    } catch (Exception $e) {
        error_log("Error fetching SMTP settings: " . $e->getMessage());
        return [];
    }
}

/**
 * Get an email template by name
 * 
 * @param string $templateName Template identifier name
 * @return array|null Template data or null if not found
 */
function getEmailTemplate($templateName) {
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("SELECT * FROM email_templates WHERE name = ? LIMIT 1");
        $stmt->execute([$templateName]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error fetching email template: " . $e->getMessage());
        return null;
    }
}

/**
 * Replace template variables with actual values
 * 
 * @param string $content Template content
 * @param array $variables Key-value pairs of variables to replace
 * @param array $htmlVariables Keys that should NOT be escaped (contain raw HTML)
 * @return string Content with variables replaced
 */
function replaceTemplateVariables($content, $variables, $htmlVariables = []) {
    // Default HTML variables that should not be escaped
    $defaultHtmlVars = ['notes_section', 'next_steps_section', 'logo_html', 'custom_html', 'body_html'];
    $htmlVariables = array_merge($defaultHtmlVars, $htmlVariables);
    
    foreach ($variables as $key => $value) {
        // Don't escape variables that contain HTML
        if (in_array($key, $htmlVariables)) {
            $content = str_replace('{{' . $key . '}}', $value ?? '', $content);
            $content = str_replace('{' . $key . '}', $value ?? '', $content);
        } else {
            $content = str_replace('{{' . $key . '}}', htmlspecialchars($value ?? ''), $content);
            $content = str_replace('{' . $key . '}', htmlspecialchars($value ?? ''), $content);
        }
    }
    return $content;
}

/**
 * Trigger the email queue processor in background (non-blocking)
 * This allows immediate email sending without waiting for cron
 */
function triggerQueueProcessor() {
    $scriptPath = __DIR__ . '/../cron/process_email_queue.php';
    $logPath = __DIR__ . '/../logs/email_queue.log';
    $lockFile = __DIR__ . '/../cache/email_queue.lock';
    
    // If processor is already running (lock exists and fresh), skip triggering
    // The running processor will pick up the new email
    if (file_exists($lockFile)) {
        $lockAge = time() - filemtime($lockFile);
        if ($lockAge < 300) { // Lock is fresh (< 5 min), processor is running
            return true; // Already running, will process new emails
        }
        // Stale lock, remove it
        @unlink($lockFile);
    }
    
    // Ensure log directory exists
    $logDir = dirname($logPath);
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    
    // Find PHP CLI executable - try multiple locations
    // Note: PHP_BINARY returns httpd when running under Apache, so check CLI paths first
    $phpPaths = [
        '/Applications/XAMPP/xamppfiles/bin/php-8.2.4',  // XAMPP Mac (current)
        '/Applications/XAMPP/xamppfiles/bin/php-8.0.28', // XAMPP Mac older
        '/opt/homebrew/bin/php',                    // Mac M1/M2 Homebrew
        '/usr/local/bin/php',                       // Mac Intel Homebrew / Linux
        '/usr/bin/php',                             // Linux default
        'C:/xampp/php/php.exe',                     // Windows XAMPP
    ];
    
    // Only use PHP_BINARY if running from CLI (not Apache/mod_php)
    if (php_sapi_name() === 'cli' && file_exists(PHP_BINARY) && is_executable(PHP_BINARY)) {
        array_unshift($phpPaths, PHP_BINARY);
    }
    
    $phpPath = null;
    foreach ($phpPaths as $path) {
        if (file_exists($path) && is_executable($path)) {
            $phpPath = $path;
            break;
        }
    }
    
    if (!$phpPath) {
        error_log("Could not find PHP executable for queue processor. Tried: " . implode(', ', $phpPaths));
        return false;
    }
    
    // Run in background (non-blocking)
    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        // Windows
        pclose(popen("start /B \"\" \"$phpPath\" \"$scriptPath\" >> \"$logPath\" 2>&1", 'r'));
    } else {
        // Linux/Mac - run in background with nohup
        $cmd = "nohup \"$phpPath\" \"$scriptPath\" >> \"$logPath\" 2>&1 &";
        exec($cmd);
    }
    
    return true;
}

/**
 * Add email to queue for background processing
 * 
 * @param string $toEmail Recipient email address
 * @param string $toName Recipient name
 * @param string $subject Email subject
 * @param string $htmlBody HTML email body
 * @param string $textBody Plain text alternative
 * @param array $attachments Array of file paths
 * @param int $priority Priority (1=highest, 10=lowest)
 * @param string|null $scheduledAt DateTime string for delayed sending
 * @return array Result with success status
 */
function queueEmail($toEmail, $toName, $subject, $htmlBody, $textBody = '', $attachments = [], $priority = 5, $scheduledAt = null) {
    try {
        $pdo = getDatabaseConnection();
        
        $stmt = $pdo->prepare("
            INSERT INTO email_queue (to_email, to_name, subject, body, text_body, attachments, priority, scheduled_at, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $toEmail,
            $toName,
            $subject,
            $htmlBody,
            $textBody ?: strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $htmlBody)),
            !empty($attachments) ? json_encode($attachments) : null,
            $priority,
            $scheduledAt
        ]);
        
        $queueId = $pdo->lastInsertId();
        
        // Trigger queue processor immediately (non-blocking)
        triggerQueueProcessor();
        
        return [
            'success' => true,
            'message' => 'Email queued for delivery',
            'queue_id' => $queueId
        ];
        
    } catch (Exception $e) {
        error_log("Failed to queue email: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Failed to queue email: ' . $e->getMessage()
        ];
    }
}

/**
 * Send email - always queues for background processing
 * 
 * @param string $toEmail Recipient email address
 * @param string $toName Recipient name (optional)
 * @param string $subject Email subject
 * @param string $htmlBody HTML email body
 * @param string $textBody Plain text alternative (optional)
 * @param array $attachments Array of file paths to attach (optional)
 * @return array Result with success status and message
 */
function sendEmail($toEmail, $toName, $subject, $htmlBody, $textBody = '', $attachments = []) {
    // Always queue emails for background processing
    return queueEmail($toEmail, $toName, $subject, $htmlBody, $textBody, $attachments);
}

/**
 * Send email directly using PHPMailer (bypasses queue)
 * Used by queue processor and when queue is disabled
 * 
 * @param string $toEmail Recipient email address
 * @param string $toName Recipient name (optional)
 * @param string $subject Email subject
 * @param string $htmlBody HTML email body
 * @param string $textBody Plain text alternative (optional)
 * @param array $attachments Array of file paths to attach (optional)
 * @return array Result with success status and message
 */
function sendEmailDirect($toEmail, $toName, $subject, $htmlBody, $textBody = '', $attachments = []) {
    $smtp_settings = getSmtpSettings();
    
    // Check if SMTP is enabled
    if (empty($smtp_settings['smtp_enabled']) || $smtp_settings['smtp_enabled'] != '1') {
        return [
            'success' => false,
            'message' => 'Email sending is disabled. Please enable SMTP in settings.'
        ];
    }
    
    // Check if SMTP is configured
    if (empty($smtp_settings['smtp_host'])) {
        return [
            'success' => false,
            'message' => 'SMTP is not configured. Please configure SMTP settings first.'
        ];
    }
    
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = $smtp_settings['smtp_host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtp_settings['smtp_username'];
        $mail->Password   = $smtp_settings['smtp_password'];
        $mail->Port       = (int)($smtp_settings['smtp_port'] ?? 465);
        
        // Set encryption
        $security = $smtp_settings['smtp_security'] ?? 'ssl';
        if ($security === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($security === 'tls') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        }
        
        // Set charset
        $mail->CharSet = 'UTF-8';
        
        // Recipients
        $fromEmail = $smtp_settings['smtp_from_email'] ?? $smtp_settings['smtp_username'];
        $fromName = $smtp_settings['smtp_from_name'] ?? 'MyMediQ HMIS';
        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($toEmail, $toName ?: '');
        
        // Add attachments if provided
        foreach ($attachments as $attachment) {
            if (file_exists($attachment)) {
                $mail->addAttachment($attachment);
            }
        }
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;
        $mail->AltBody = $textBody ?: strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $htmlBody));
        
        $mail->send();
        
        return [
            'success' => true,
            'message' => 'Email sent successfully!'
        ];
        
    } catch (PHPMailerException $e) {
        return [
            'success' => false,
            'message' => 'Email failed: ' . $mail->ErrorInfo
        ];
    }
}

/**
 * Send email using a template
 * 
 * @param string $templateName Template name/identifier
 * @param string $toEmail Recipient email address
 * @param string $toName Recipient name
 * @param array $variables Variables to replace in template
 * @param array $attachments Optional attachments
 * @param array $htmlVariables Variables that contain HTML and should not be escaped
 * @return array Result with success status and message
 */
function sendTemplatedEmail($templateName, $toEmail, $toName, $variables = [], $attachments = [], $htmlVariables = []) {
    // Get template
    $template = getEmailTemplate($templateName);
    
    if (!$template) {
        return [
            'success' => false,
            'message' => "Email template '$templateName' not found."
        ];
    }
    
    // Replace variables in subject and body
    $subject = replaceTemplateVariables($template['subject'], $variables, $htmlVariables);
    $body = replaceTemplateVariables($template['body'], $variables, $htmlVariables);
    
    // Send email
    return sendEmail($toEmail, $toName, $subject, $body, '', $attachments);
}

/**
 * Log email to database
 * 
 * @param string $toEmail Recipient email
 * @param string $subject Email subject
 * @param string $body Email body
 * @param string $status 'sent' or 'failed'
 * @param string|null $errorMessage Error message if failed
 */
function logEmail($toEmail, $subject, $body, $status, $errorMessage = null) {
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("
            INSERT INTO email_logs (to_email, subject, body, status, error_message, method_used, sent_at)
            VALUES (?, ?, ?, ?, ?, 'PHPMailer SMTP', NOW())
        ");
        $stmt->execute([$toEmail, $subject, $body, $status, $errorMessage]);
    } catch (Exception $e) {
        error_log("Failed to log email: " . $e->getMessage());
    }
}

/**
 * Create the default job application confirmation email body
 * 
 * @param array $data Application data
 * @return string HTML email body
 */
function createJobApplicationEmailBody($data) {
    $hospitalName = getEmailSystemSetting('hospital_name', 'hospital', 'MediQ BNH Hospital');
    $hospitalLogo = getEmailSystemSetting('hospital_logo', 'hospital', '');
    $appName = defined('APP_NAME') ? APP_NAME : 'MyMediQ HMIS';
    
    // Build logo HTML if logo exists
    $logoHtml = '';
    if (!empty($hospitalLogo)) {
        $logoUrl = rtrim(getEmailSystemSetting('base_url', null, ''), '/') . '/' . ltrim($hospitalLogo, '/');
        $logoHtml = '<img src="' . htmlspecialchars($logoUrl) . '" alt="' . htmlspecialchars($hospitalName) . '" style="max-height: 60px; margin-bottom: 15px;">';
    }
    
    return '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Application Received</title>
    </head>
    <body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; background-color: #f4f4f4;">
        <div style="max-width: 600px; margin: 0 auto; background: white;">
            <!-- Header -->
            <div style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%); color: white; padding: 30px; text-align: center;">
                ' . $logoHtml . '
                <h1 style="margin: 0; font-size: 24px;">' . htmlspecialchars($hospitalName) . '</h1>
                <p style="margin: 10px 0 0 0; opacity: 0.9;">Application Confirmation</p>
            </div>
            
            <!-- Content -->
            <div style="padding: 30px;">
                <h2 style="color: #1e3c72; margin-top: 0;">
                    Thank You for Your Application!
                </h2>
                
                <p>Dear <strong>' . htmlspecialchars($data['full_name']) . '</strong>,</p>
                
                <p>We have received your application for the position of <strong>' . htmlspecialchars($data['position']) . '</strong>. Thank you for your interest in joining our team.</p>
                
                <!-- Application Details Card -->
                <div style="background: #f8f9fa; border-radius: 8px; padding: 20px; margin: 20px 0;">
                    <h3 style="margin-top: 0; color: #333; font-size: 16px; border-bottom: 1px solid #e0e0e0; padding-bottom: 10px;">
                        📋 Application Details
                    </h3>
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="padding: 8px 0; color: #666;">Position:</td>
                            <td style="padding: 8px 0; font-weight: bold;">' . htmlspecialchars($data['position']) . '</td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; color: #666;">Department:</td>
                            <td style="padding: 8px 0; font-weight: bold;">' . htmlspecialchars($data['department'] ?? 'N/A') . '</td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; color: #666;">Application Date:</td>
                            <td style="padding: 8px 0; font-weight: bold;">' . date('F j, Y') . '</td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; color: #666;">Reference ID:</td>
                            <td style="padding: 8px 0; font-weight: bold;">#APP-' . htmlspecialchars($data['application_id']) . '</td>
                        </tr>
                    </table>
                </div>
                
                <!-- Next Steps -->
                <div style="background: #e8f4f8; border-left: 4px solid #2196F3; padding: 15px; margin: 20px 0;">
                    <h4 style="margin-top: 0; color: #1976D2;">What happens next?</h4>
                    <ul style="margin-bottom: 0; padding-left: 20px;">
                        <li>Our HR team will review your application</li>
                        <li>If shortlisted, we will contact you for an interview</li>
                        <li>You may be asked to provide additional documents</li>
                    </ul>
                </div>
                
                <p>If you have any questions about your application, please feel free to contact our HR department.</p>
                
                <p style="margin-bottom: 0;">
                    Best regards,<br>
                    <strong>Human Resources Department</strong><br>
                    ' . htmlspecialchars($hospitalName) . '
                </p>
            </div>
            
            <!-- Footer -->
            <div style="background: #343a40; color: white; padding: 20px; text-align: center;">
                <p style="margin: 0; font-size: 14px;">
                    <strong>' . htmlspecialchars($hospitalName) . '</strong>
                </p>
                <p style="margin: 5px 0 0 0; font-size: 12px; color: #adb5bd;">
                    This is an automated message. Please do not reply directly to this email.
                </p>
                <p style="margin: 10px 0 0 0; font-size: 11px; color: #6c757d;">
                    Powered by <strong>' . htmlspecialchars($appName) . '</strong>
                </p>
            </div>
        </div>
    </body>
    </html>';
}

/**
 * Send job application confirmation email
 * 
 * @param array $applicationData Application details
 * @return array Result with success status and message
 */
function sendJobApplicationConfirmation($applicationData) {
    // Get hospital settings for the template
    $hospitalName = getEmailSystemSetting('hospital_name', 'hospital', 'MediQ BNH Hospital');
    $hospitalLogo = getEmailSystemSetting('hospital_logo', 'hospital', '');
    
    // Get theme colors
    $primaryColor = getEmailSystemSetting('primary_color', null, '#007bff');
    $secondaryColor = getEmailSystemSetting('secondary_color', null, '#6c757d');
    $accentColor = getEmailSystemSetting('accent_color', null, '#28a745');
    $accentColorLight = adjustColorBrightness($accentColor, 0.9); // Lighter version for backgrounds
    
    // Get base URL - try system setting first, then constant
    $baseUrl = getEmailSystemSetting('base_url', null, '');
    if (empty($baseUrl) && defined('BASE_URL')) {
        $baseUrl = BASE_URL;
    }
    $baseUrl = rtrim($baseUrl, '/');
    
    // Build full logo URL
    $logoUrl = '';
    $logoDisplay = 'none';
    if (!empty($hospitalLogo) && !empty($baseUrl)) {
        $logoUrl = $baseUrl . '/' . ltrim($hospitalLogo, '/');
        $logoDisplay = 'block';
    }
    
    // First try to use template from database
    $result = sendTemplatedEmail(
        'job_application_confirmation',
        $applicationData['email'],
        $applicationData['full_name'],
        [
            // Template placeholders (exact names from database template)
            'applicant_name' => $applicationData['full_name'],
            'position' => $applicationData['position'],
            'department' => $applicationData['department'] ?? 'N/A',
            'application_id' => $applicationData['application_id'],
            'submitted_date' => date('F j, Y'),
            'generated_date' => date('F j, Y \a\t g:i A'),
            'hospital_name' => $hospitalName,
            'hospital_logo_white' => $logoUrl,
            // Legacy names for backward compatibility
            'full_name' => $applicationData['full_name'],
            'application_date' => date('F j, Y'),
            'hospital_logo' => $logoUrl,
            'logo_display' => $logoDisplay,
            'primary_color' => $primaryColor,
            'secondary_color' => $secondaryColor,
            'accent_color' => $accentColor,
            'accent_color_light' => $accentColorLight
        ]
    );
    
    // Log any errors for debugging
    if (!$result['success']) {
        error_log("Job application email error: " . $result['message'] . " for application: " . $applicationData['application_id']);
    }
    
    return $result;
}

/**
 * Send resume submission confirmation email
 * For general resume submissions (not specific job applications)
 * 
 * @param array $submissionData Submission details
 * @return array Result with success status and message
 */
function sendResumeSubmissionConfirmation($submissionData) {
    // Get hospital settings for the template
    $hospitalName = getEmailSystemSetting('hospital_name', 'hospital', 'MediQ BNH Hospital');
    $hospitalLogo = getEmailSystemSetting('hospital_logo', 'hospital', '');
    $hospitalPhone = getEmailSystemSetting('hospital_phone', 'hospital', '');
    
    // Get theme colors
    $primaryColor = getEmailSystemSetting('primary_color', null, '#007bff');
    $secondaryColor = getEmailSystemSetting('secondary_color', null, '#6c757d');
    $accentColor = getEmailSystemSetting('accent_color', null, '#28a745');
    $accentColorLight = adjustColorBrightness($accentColor, 0.9); // Lighter version for backgrounds
    
    // Get base URL - try system setting first, then constant
    $baseUrl = getEmailSystemSetting('base_url', null, '');
    if (empty($baseUrl) && defined('BASE_URL')) {
        $baseUrl = BASE_URL;
    }
    $baseUrl = rtrim($baseUrl, '/');
    
    // Build full logo URL
    $logoUrl = '';
    $logoDisplay = 'none';
    if (!empty($hospitalLogo) && !empty($baseUrl)) {
        $logoUrl = $baseUrl . '/' . ltrim($hospitalLogo, '/');
        $logoDisplay = 'block';
    }
    
    // Try to use template from database
    $result = sendTemplatedEmail(
        'resume_submission_confirmation',
        $submissionData['email'],
        $submissionData['full_name'],
        [
            // Template placeholders mapping
            'applicant_name' => $submissionData['full_name'],
            'applicant_email' => $submissionData['email'],
            'reference_id' => $submissionData['application_id'],
            'submitted_date' => date('F j, Y'),
            'generated_date' => date('F j, Y \a\t g:i A'),
            'hospital_name' => $hospitalName,
            'hospital_phone' => $hospitalPhone,
            'hospital_logo' => $logoUrl,
            'hospital_logo_white' => $logoUrl,
            'logo_display' => $logoDisplay,
            'primary_color' => $primaryColor,
            'secondary_color' => $secondaryColor,
            'accent_color' => $accentColor,
            'accent_color_light' => $accentColorLight,
            // Legacy variable names for backward compatibility
            'full_name' => $submissionData['full_name'],
            'department' => $submissionData['department'] ?? 'General',
            'application_id' => $submissionData['application_id'],
            'submission_date' => date('F j, Y')
        ]
    );
    
    // Log any errors for debugging
    if (!$result['success']) {
        error_log("Resume submission email error: " . $result['message'] . " for application: " . $submissionData['application_id']);
    }
    
    return $result;
}

/**
 * Send application status update email to applicant
 * 
 * @param array $applicationData Application data including status information
 * @return array Result with success status and message
 */
function sendApplicationStatusUpdateEmail($applicationData) {
    // Get system settings
    $hospitalName = getEmailSystemSetting('hospital_name', 'hospital', 'MediQ BNH Hospital');
    $hospitalLogo = getEmailSystemSetting('hospital_logo', 'hospital', '');
    $baseUrl = getEmailSystemSetting('base_url', null, '');
    $primaryColor = getEmailSystemSetting('primary_color', 'theme', '#0d6efd');
    $secondaryColor = getEmailSystemSetting('secondary_color', 'theme', '#6610f2');
    $accentColor = getEmailSystemSetting('accent_color', 'theme', '#17a2b8');
    
    // Build logo URL
    $logoUrl = '';
    $logoDisplay = 'none';
    if (!empty($hospitalLogo)) {
        $logoUrl = rtrim($baseUrl, '/') . '/' . ltrim($hospitalLogo, '/');
        $logoDisplay = 'block';
    }
    
    // Status configurations
    $statusConfig = [
        'reviewed' => [
            'icon' => '👁️',
            'color' => '#e3f2fd',
            'message' => 'Your Application is Under Review',
            'next_steps' => '<div style="background: #e8f4fd; border-left: 4px solid #2196f3; padding: 15px; margin: 20px 0;">
                <h4 style="margin-top: 0; color: #1976d2;">What happens next?</h4>
                <ul style="margin-bottom: 0; padding-left: 20px;">
                    <li style="color: #333333; margin-bottom: 5px;">Our team is currently reviewing your qualifications</li>
                    <li style="color: #333333; margin-bottom: 5px;">You will be notified of any further updates</li>
                    <li style="color: #333333; margin-bottom: 0;">This process typically takes 5-7 business days</li>
                </ul>
            </div>'
        ],
        'shortlisted' => [
            'icon' => '⭐',
            'color' => '#e8f5e9',
            'message' => 'Congratulations! You\'ve Been Shortlisted',
            'next_steps' => '<div style="background: #e8f5e9; border-left: 4px solid #4caf50; padding: 15px; margin: 20px 0;">
                <h4 style="margin-top: 0; color: #2e7d32;">🎉 Great News!</h4>
                <ul style="margin-bottom: 0; padding-left: 20px;">
                    <li style="color: #333333; margin-bottom: 5px;">You have been shortlisted for the next stage</li>
                    <li style="color: #333333; margin-bottom: 5px;">Our HR team will contact you soon to schedule an interview</li>
                    <li style="color: #333333; margin-bottom: 0;">Please ensure your contact information is up to date</li>
                </ul>
            </div>'
        ],
        'rejected' => [
            'icon' => '📋',
            'color' => '#ffebee',
            'message' => 'Application Update',
            'next_steps' => '<div style="background: #fff3e0; border-left: 4px solid #ff9800; padding: 15px; margin: 20px 0;">
                <h4 style="margin-top: 0; color: #e65100;">Thank you for your interest</h4>
                <p style="color: #333333; margin-bottom: 10px;">After careful consideration, we have decided to move forward with other candidates whose qualifications more closely match our current needs.</p>
                <ul style="margin-bottom: 0; padding-left: 20px;">
                    <li style="color: #333333; margin-bottom: 5px;">We encourage you to apply for future openings</li>
                    <li style="color: #333333; margin-bottom: 0;">Your profile will remain in our database for future opportunities</li>
                </ul>
            </div>'
        ],
        'hired' => [
            'icon' => '🎊',
            'color' => '#e8f5e9',
            'message' => 'Congratulations! You\'re Hired!',
            'next_steps' => '<div style="background: #e8f5e9; border-left: 4px solid #4caf50; padding: 15px; margin: 20px 0;">
                <h4 style="margin-top: 0; color: #2e7d32;">🎉 Welcome to the Team!</h4>
                <ul style="margin-bottom: 0; padding-left: 20px;">
                    <li style="color: #333333; margin-bottom: 5px;">We are delighted to offer you this position</li>
                    <li style="color: #333333; margin-bottom: 5px;">Our HR team will contact you with onboarding details</li>
                    <li style="color: #333333; margin-bottom: 0;">Please prepare required documents for verification</li>
                </ul>
            </div>'
        ]
    ];
    
    $newStatus = $applicationData['new_status'];
    $config = $statusConfig[$newStatus] ?? [
        'icon' => '📬',
        'color' => '#f5f5f5',
        'message' => 'Application Status Updated',
        'next_steps' => ''
    ];
    
    // Build notes section if notes provided
    $notesSection = '';
    if (!empty($applicationData['notes'])) {
        $notesSection = '<div style="background: #f8f9fa; border-left: 4px solid ' . $accentColor . '; padding: 15px; margin: 20px 0;">
            <h4 style="margin-top: 0; color: #333333;">📝 Notes from HR</h4>
            <p style="color: #333333; margin: 0;">' . htmlspecialchars($applicationData['notes']) . '</p>
        </div>';
    }
    
    // Get template and send
    $template = getEmailTemplate('application_status_update');
    
    if (!$template) {
        error_log("Application status update email template not found for application: " . $applicationData['application_id']);
        return ['success' => false, 'message' => 'Email template "application_status_update" not found'];
    }
    
    // Status color mapping
    $statusColors = [
        'reviewed' => ['color' => '#2196f3', 'bg' => '#e3f2fd'],
        'shortlisted' => ['color' => '#4caf50', 'bg' => '#e8f5e9'],
        'rejected' => ['color' => '#f44336', 'bg' => '#ffebee'],
        'hired' => ['color' => '#4caf50', 'bg' => '#e8f5e9'],
        'pending' => ['color' => '#ff9800', 'bg' => '#fff3e0']
    ];
    $statusColorConfig = $statusColors[$newStatus] ?? ['color' => '#666666', 'bg' => '#f5f5f5'];
    
    // Replace template variables - use exact placeholder names from template
    $variables = [
        // Template placeholders (exact names)
        'applicant_name' => $applicationData['full_name'],
        'status' => ucfirst($newStatus),
        'status_color' => $statusColorConfig['color'],
        'status_bg_color' => $statusColorConfig['bg'],
        'additional_message' => $notesSection,
        'application_id' => $applicationData['application_id'],
        'position' => $applicationData['position'] ?? 'General Application',
        'hospital_name' => $hospitalName,
        'hospital_logo_white' => $logoUrl,
        'generated_date' => date('F j, Y \a\t g:i A'),
        // Legacy names for backward compatibility
        'full_name' => $applicationData['full_name'],
        'department' => $applicationData['department'] ?? 'N/A',
        'old_status' => ucfirst($applicationData['old_status'] ?? 'pending'),
        'new_status' => ucfirst($newStatus),
        'status_message' => $config['message'],
        'status_icon' => $config['icon'],
        'notes_section' => $notesSection,
        'next_steps_section' => $config['next_steps'],
        'hospital_logo' => $logoUrl,
        'logo_display' => $logoDisplay,
        'primary_color' => $primaryColor,
        'secondary_color' => $secondaryColor,
        'accent_color' => $accentColor
    ];
    
    $subject = replaceTemplateVariables($template['subject'], $variables);
    $body = replaceTemplateVariables($template['body'], $variables);
    
    return sendEmail(
        $applicationData['email'],
        $applicationData['full_name'],
        $subject,
        $body
    );
}

/**
 * Fallback function to send status update email without template
 */
function sendApplicationStatusUpdateEmailDirect($data, $config, $hospitalName, $logoUrl, $logoDisplay, $primaryColor, $secondaryColor, $notesSection) {
    $subject = "Application Status Update - $hospitalName";
    
    $body = '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333333; margin: 0; padding: 0; background-color: #f4f4f4;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff;">
        <div style="background: linear-gradient(135deg, ' . $primaryColor . ' 0%, ' . $secondaryColor . ' 100%); color: #ffffff; padding: 30px; text-align: center;">
            <img src="' . $logoUrl . '" alt="' . $hospitalName . '" style="max-height: 60px; margin-bottom: 15px; display: ' . $logoDisplay . ';">
            <h1 style="margin: 0; font-size: 24px; color: #ffffff;">' . $hospitalName . '</h1>
        </div>
        <div style="padding: 30px;">
            <p style="color: #333333;">Dear <strong>' . htmlspecialchars($data['full_name']) . '</strong>,</p>
            <div style="background: ' . $config['color'] . '; border-radius: 12px; padding: 25px; margin: 20px 0; text-align: center;">
                <div style="font-size: 48px;">' . $config['icon'] . '</div>
                <h2 style="margin: 10px 0; color: #333333;">' . $config['message'] . '</h2>
                <p style="color: #555555;">Application #APP-' . $data['application_id'] . '</p>
            </div>
            ' . $notesSection . '
            ' . $config['next_steps'] . '
            <p style="color: #333333;">Best regards,<br><strong>Human Resources</strong><br>' . $hospitalName . '</p>
        </div>
        <div style="background: #343a40; color: #ffffff; padding: 20px; text-align: center;">
            <p style="margin: 0; font-size: 11px; color: #adb5bd;">Powered by <strong style="color: #17a2b8;">MyMediQ</strong></p>
        </div>
    </div>
</body>
</html>';
    
    return sendEmail($data['email'], $data['full_name'], $subject, $body);
}

/**
 * Send appointment confirmation email to patient
 * Matches the booking confirmation slip design
 * 
 * @param array $appointmentData Appointment details
 * @return array Result with success status and message
 */
function sendAppointmentConfirmationEmail($appointmentData) {
    // Get hospital settings
    $hospitalName = getEmailSystemSetting('hospital_name', 'hospital', 'MediQ BNH Hospital');
    $hospitalLogo = getEmailSystemSetting('hospital_logo', 'hospital', '');
    $hospitalPhone = getEmailSystemSetting('hospital_phone', 'hospital', '');
    $hospitalEmail = getEmailSystemSetting('hospital_email', 'hospital', '');
    $hospitalAddress = getEmailSystemSetting('hospital_address', 'hospital', '');
    
    // Get theme colors
    $primaryColor = getEmailSystemSetting('primary_color', null, '#0f477c');
    $secondaryColor = getEmailSystemSetting('secondary_color', null, '#ca2027');
    $accentColor = getEmailSystemSetting('accent_color', null, '#28a745');
    
    // Get base URL - Use BASE_URL constant from config/config.php
    $baseUrl = defined('BASE_URL') ? BASE_URL : 'http://localhost';
    // In CLI mode, BASE_URL is just 'http://localhost' - add project folder
    if ($baseUrl === 'http://localhost' || $baseUrl === 'https://localhost') {
        $projectFolder = defined('ROOT_PATH') ? basename(ROOT_PATH) : basename(dirname(dirname(__DIR__)));
        $baseUrl .= '/' . $projectFolder;
    }
    $baseUrl = rtrim($baseUrl, '/');
    
    // Build logo URL - use white logo for emails (header has dark background)
    $hospitalLogoWhite = getEmailSystemSetting('hospital_logo_white', 'hospital', '');
    $logoToUse = !empty($hospitalLogoWhite) ? $hospitalLogoWhite : $hospitalLogo;
    $logoUrl = '';
    if (!empty($logoToUse) && !empty($baseUrl)) {
        $logoUrl = $baseUrl . '/' . ltrim($logoToUse, '/');
    }
    
    // Extract appointment data with defaults
    $patientName = $appointmentData['patient_name'] ?? 'Patient';
    $patientEmail = $appointmentData['patient_email'] ?? '';
    $patientPhone = $appointmentData['patient_phone'] ?? '';
    $patientId = $appointmentData['patient_id'] ?? '';
    
    $doctorName = $appointmentData['doctor_name'] ?? '';
    $doctorSalutation = $appointmentData['doctor_salutation'] ?? 'Dr.';
    $departmentName = $appointmentData['department_name'] ?? '';
    $specializationName = $appointmentData['specialization_name'] ?? '';
    
    $appointmentNumber = $appointmentData['appointment_number'] ?? '';
    $appointmentDate = $appointmentData['appointment_date'] ?? '';
    $appointmentTime = $appointmentData['appointment_time'] ?? '';
    $slotNumber = $appointmentData['slot_number'] ?? '';
    $showTime = $appointmentData['show_time'] ?? true;
    
    $paymentStatus = $appointmentData['payment_status'] ?? 'pending';
    $paymentAmount = $appointmentData['payment_amount'] ?? 0;
    $transactionId = $appointmentData['transaction_id'] ?? '';
    
    $departmentNotes = $appointmentData['department_notes'] ?? '';
    
    // If no email, can't send
    if (empty($patientEmail)) {
        return [
            'success' => false,
            'message' => 'Patient email not provided'
        ];
    }
    
    // Determine payment status
    $isPaid = strtolower($paymentStatus) === 'paid';
    
    // Build conditional HTML blocks for template
    
    // Logo HTML - only show if logo exists
    $logoHtml = '';
    if (!empty($logoUrl)) {
        $logoHtml = '<img src="' . htmlspecialchars($logoUrl) . '" alt="' . htmlspecialchars($hospitalName) . '" style="height: 40px; width: auto;">';
    }
    
    // Time HTML - only show if show_time is true and time is valid
    $formattedTime = '';
    $timeHtml = '';
    if ($showTime && !empty($appointmentTime) && $appointmentTime !== '00:00:00') {
        $formattedTime = date('g:i A', strtotime($appointmentTime));
        $timeHtml = '<div style="font-size: 16px; color: #666; margin-top: 5px;">🕐 ' . htmlspecialchars($formattedTime) . '</div>';
    }
    
    // Slot HTML - only show if slot_number exists
    $slotHtml = '';
    if (!empty($slotNumber)) {
        $slotHtml = '<td align="right" style="vertical-align: middle;">
            <div style="background: ' . $primaryColor . '; color: #fff; padding: 10px 20px; border-radius: 10px; text-align: center;">
                <div style="font-size: 10px; text-transform: uppercase; opacity: 0.85;">SLOT</div>
                <div style="font-size: 20px; font-weight: 700;">#' . htmlspecialchars($slotNumber) . '</div>
            </div>
        </td>';
    }
    
    // Specialization HTML - only show if exists
    $specializationHtml = '';
    if (!empty($specializationName)) {
        $specializationHtml = '<br><span style="font-size: 12px; color: #666;">' . htmlspecialchars($specializationName) . '</span>';
    }
    
    // Payment HTML - different for paid vs pending
    $hasPayment = $paymentAmount > 0 || !empty($transactionId);
    $paymentHtml = '';
    $paymentStatusBg = $isPaid ? '#d4edda' : '#fff3cd';
    $paymentStatusColor = $isPaid ? '#155724' : '#856404';
    
    if ($hasPayment) {
        $paymentHtml = '<div style="font-size: 22px; font-weight: 700; color: #28a745;">NPR ' . number_format($paymentAmount, 2) . '</div>
            <div style="font-size: 11px; color: #666; margin-top: 5px;">TXN: ' . htmlspecialchars($transactionId) . '</div>
            <span style="display: inline-block; background: ' . $paymentStatusBg . '; color: ' . $paymentStatusColor . '; padding: 3px 10px; border-radius: 15px; font-size: 10px; font-weight: 700; margin-top: 8px;">
                ' . ($isPaid ? '✓ Paid' : 'Pending') . '
            </span>';
    } else {
        $paymentHtml = '<div style="font-size: 13px; color: #666;">Pay at hospital counter</div>
            <span style="display: inline-block; background: ' . $paymentStatusBg . '; color: ' . $paymentStatusColor . '; padding: 3px 10px; border-radius: 15px; font-size: 10px; font-weight: 700; margin-top: 8px;">
                Pay at Counter
            </span>';
    }
    
    // Department notes HTML - only show if exists
    $departmentNotesHtml = '';
    if (!empty($departmentNotes)) {
        $departmentNotesHtml = '<table cellpadding="0" cellspacing="0" border="0" width="100%" style="background: #fffbeb; border-left: 3px solid #f59e0b; border-radius: 8px; margin-top: 20px;">
            <tr>
                <td style="padding: 10px 12px;">
                    <div style="font-size: 11px; font-weight: 600; color: #d97706; margin-bottom: 5px;">
                        ⚠️ ' . htmlspecialchars($departmentName) . ' Instructions
                    </div>
                    <div style="font-size: 12px; color: #92400e; line-height: 1.5;">
                        ' . nl2br(htmlspecialchars($departmentNotes)) . '
                    </div>
                </td>
            </tr>
        </table>';
    }
    
    // Format date
    $formattedDate = !empty($appointmentDate) ? date('l, M j, Y', strtotime($appointmentDate)) : '';
    
    // Status badge
    $statusBadgeBg = $isPaid ? '#28a745' : '#ffc107';
    $statusBadgeColor = $isPaid ? '#fff' : '#333';
    $statusBadgeText = $isPaid ? '✓ PAID' : '⏱ PENDING';
    
    // Try to use template from database first
    $result = sendTemplatedEmail(
        'appointment_confirmation',
        $patientEmail,
        $patientName,
        [
            'patient_name' => $patientName,
            'patient_phone' => $patientPhone,
            'patient_id' => $patientId,
            'doctor_name' => $doctorName,
            'doctor_salutation' => $doctorSalutation,
            'department_name' => $departmentName,
            'specialization_name' => $specializationName,
            'appointment_number' => $appointmentNumber,
            'appointment_date' => $formattedDate,
            'appointment_time' => $formattedTime,
            'slot_number' => $slotNumber,
            'payment_status' => $paymentStatus,
            'payment_amount' => number_format($paymentAmount, 2),
            'transaction_id' => $transactionId,
            'department_notes' => $departmentNotes,
            'hospital_name' => $hospitalName,
            'hospital_logo' => $logoUrl,
            'hospital_phone' => $hospitalPhone,
            'hospital_email' => $hospitalEmail,
            'hospital_address' => $hospitalAddress,
            'primary_color' => $primaryColor,
            'secondary_color' => $secondaryColor,
            'accent_color' => $accentColor,
            'qr_code_url' => 'https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=' . urlencode($appointmentNumber),
            // Pre-built HTML blocks for conditionals
            'logo_html' => $logoHtml,
            'time_html' => $timeHtml,
            'slot_html' => $slotHtml,
            'specialization_html' => $specializationHtml,
            'payment_html' => $paymentHtml,
            'department_notes_html' => $departmentNotesHtml,
            // Status badge
            'status_badge_bg' => $statusBadgeBg,
            'status_badge_color' => $statusBadgeColor,
            'status_badge_text' => $statusBadgeText,
            'current_date' => date('M j, Y h:i A'),
            'generated_date' => date('M j, Y h:i A'),
            'hospital_logo_white' => $logoUrl
        ],
        [],
        ['logo_html', 'time_html', 'slot_html', 'specialization_html', 'payment_html', 'department_notes_html']
    );
    
    // Log any errors for debugging
    if (!$result['success']) {
        error_log("Appointment email error: " . $result['message'] . " for appointment: " . $appointmentNumber);
    }
    
    return $result;
}

/**
 * Create appointment confirmation email HTML body (fallback if no template in DB)
 * 
 * @param array $data Appointment data
 * @return string HTML email body
 */
function createAppointmentConfirmationEmailBody($data) {
    $hospitalName = $data['hospital_name'] ?? 'Hospital';
    $hospitalLogo = $data['hospital_logo'] ?? '';
    $hospitalPhone = $data['hospital_phone'] ?? '';
    $hospitalEmail = $data['hospital_email'] ?? '';
    $hospitalAddress = $data['hospital_address'] ?? '';
    
    $primaryColor = $data['primary_color'] ?? '#0f477c';
    $primaryDark = adjustColorBrightness($primaryColor, -20);
    
    $isPaid = strtolower($data['payment_status'] ?? 'pending') === 'paid';
    $statusBadgeBg = $isPaid ? '#28a745' : '#ffc107';
    $statusBadgeColor = $isPaid ? '#fff' : '#333';
    $statusBadgeText = $isPaid ? '✓ PAID' : '⏱ PENDING';
    
    // Payment status colors (different from badge)
    $paymentStatusBg = $isPaid ? '#d4edda' : '#fff3cd';
    $paymentStatusColor = $isPaid ? '#155724' : '#856404';
    
    // Date format matching the confirmation page
    $formattedDate = !empty($data['appointment_date']) ? date('l, M j, Y', strtotime($data['appointment_date'])) : '';
    $showTime = $data['show_time'] ?? true;
    $formattedTime = '';
    if ($showTime && !empty($data['appointment_time']) && $data['appointment_time'] !== '00:00:00') {
        $formattedTime = date('g:i A', strtotime($data['appointment_time']));
    }
    
    $qrCodeUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=' . urlencode($data['appointment_number'] ?? '');
    
    $logoHtml = '';
    if (!empty($hospitalLogo)) {
        $logoHtml = '<img src="' . htmlspecialchars($hospitalLogo) . '" alt="' . htmlspecialchars($hospitalName) . '" style="height: 40px; width: auto;">';
    }
    
    // Slot pill - only show if slot_number exists
    $slotHtml = '';
    if (!empty($data['slot_number'])) {
        $slotHtml = '
        <td align="right" style="vertical-align: middle;">
            <div style="background: ' . $primaryColor . '; color: #fff; padding: 10px 20px; border-radius: 10px; text-align: center;">
                <div style="font-size: 10px; text-transform: uppercase; opacity: 0.85;">SLOT</div>
                <div style="font-size: 20px; font-weight: 700;">#' . htmlspecialchars($data['slot_number']) . '</div>
            </div>
        </td>';
    }
    
    // Time - only show if show_time is true and time is valid
    $timeHtml = $formattedTime ? '<div style="font-size: 16px; color: #666; margin-top: 5px;">🕐 ' . htmlspecialchars($formattedTime) . '</div>' : '';
    
    // Specialization - only show if exists
    $specializationHtml = !empty($data['specialization_name']) 
        ? '<br><span style="font-size: 12px; color: #666;">' . htmlspecialchars($data['specialization_name']) . '</span>' : '';
    
    // Payment section - different display for paid vs pending
    $paymentAmount = $data['payment_amount'] ?? 0;
    $hasPayment = $paymentAmount > 0 || !empty($data['transaction_id']);
    
    $paymentHtml = '';
    if ($hasPayment) {
        // Online payment made
        $paymentHtml = '
            <div style="font-size: 22px; font-weight: 700; color: #28a745;">NPR ' . number_format($paymentAmount, 2) . '</div>
            <div style="font-size: 11px; color: #666; margin-top: 5px;">
                TXN: ' . htmlspecialchars($data['transaction_id'] ?? '') . '
            </div>
            <span style="display: inline-block; background: ' . $paymentStatusBg . '; color: ' . $paymentStatusColor . '; padding: 3px 10px; border-radius: 15px; font-size: 10px; font-weight: 700; margin-top: 8px;">
                ' . ($isPaid ? '✓ Paid' : 'Pending') . '
            </span>';
    } else {
        // No payment - pay at counter
        $paymentHtml = '
            <div style="font-size: 13px; color: #666;">Pay at hospital counter</div>
            <span style="display: inline-block; background: ' . $paymentStatusBg . '; color: ' . $paymentStatusColor . '; padding: 3px 10px; border-radius: 15px; font-size: 10px; font-weight: 700; margin-top: 8px;">
                Pay at Counter
            </span>';
    }
    
    // Department notes - only show if exists
    $departmentNotesHtml = '';
    if (!empty($data['department_notes'])) {
        $departmentNotesHtml = '
        <table cellpadding="0" cellspacing="0" border="0" width="100%" style="background: #fffbeb; border-left: 3px solid #f59e0b; border-radius: 8px; margin-top: 20px;">
            <tr>
                <td style="padding: 10px 12px;">
                    <div style="font-size: 11px; font-weight: 600; color: #d97706; margin-bottom: 5px;">
                        ⚠️ ' . htmlspecialchars($data['department_name'] ?? 'Department') . ' Instructions
                    </div>
                    <div style="font-size: 12px; color: #92400e; line-height: 1.5;">
                        ' . nl2br(htmlspecialchars($data['department_notes'])) . '
                    </div>
                </td>
            </tr>
        </table>';
    }
    
    return '
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointment Confirmation - ' . htmlspecialchars($hospitalName) . '</title>
</head>
<body style="margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif; background-color: #f5f7fa; line-height: 1.6;">
    <table cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color: #f5f7fa; padding: 20px 0;">
        <tr>
            <td align="center">
                <table cellpadding="0" cellspacing="0" border="0" width="650" style="max-width: 650px; background-color: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
                    
                    <!-- Header Bar -->
                    <tr>
                        <td style="background: ' . $primaryColor . '; padding: 15px 20px;">
                            <table cellpadding="0" cellspacing="0" border="0" width="100%">
                                <tr>
                                    <td style="vertical-align: middle;">
                                        <table cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td style="vertical-align: middle; padding-right: 10px;">
                                                    ' . $logoHtml . '
                                                </td>
                                                <td style="vertical-align: middle;">
                                                    <span style="color: #ffffff; font-size: 16px; font-weight: 600;">' . htmlspecialchars($hospitalName) . '</span>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                    <td align="right" style="vertical-align: middle;">
                                        <span style="display: inline-block; background: ' . $statusBadgeBg . '; color: ' . $statusBadgeColor . '; padding: 5px 12px; border-radius: 20px; font-size: 11px; font-weight: 700;">
                                            ' . $statusBadgeText . '
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    
                    <!-- Reference Bar -->
                    <tr>
                        <td style="background: #f8f9fa; padding: 10px 20px; border-bottom: 1px solid #eee;">
                            <table cellpadding="0" cellspacing="0" border="0" width="100%">
                                <tr>
                                    <td style="font-size: 12px; color: #666;">
                                        Appt: <strong style="color: ' . $primaryColor . ';">' . htmlspecialchars($data['appointment_number'] ?? 'N/A') . '</strong>
                                    </td>
                                    <td align="right" style="font-size: 12px; color: #888;">
                                        ' . date('M j, Y h:i A') . '
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    
                    <!-- Body -->
                    <tr>
                        <td style="padding: 20px;">
                            
                            <!-- Schedule Row -->
                            <table cellpadding="0" cellspacing="0" border="0" width="100%" style="background: linear-gradient(135deg, rgba(15,71,124,0.08), rgba(15,71,124,0.03)); border-radius: 12px; margin-bottom: 15px;">
                                <tr>
                                    <td style="padding: 15px 20px;">
                                        <table cellpadding="0" cellspacing="0" border="0" width="100%">
                                            <tr>
                                                <td style="vertical-align: middle;">
                                                    <div style="font-size: 15px; font-weight: 600; color: ' . $primaryColor . ';">
                                                        📅 ' . htmlspecialchars($formattedDate) . '
                                                    </div>
                                                    ' . $timeHtml . '
                                                </td>
                                                ' . $slotHtml . '
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- Patient & Doctor Info Grid -->
                            <table cellpadding="0" cellspacing="0" border="0" width="100%" style="margin-bottom: 15px;">
                                <tr>
                                    <td width="48%" style="vertical-align: top;">
                                        <table cellpadding="0" cellspacing="0" border="0" width="100%" style="background: #f8f9fa; border-radius: 10px;">
                                            <tr>
                                                <td style="padding: 12px 15px;">
                                                    <div style="font-size: 12px; color: ' . $primaryColor . '; font-weight: 700; margin-bottom: 8px;">👤 Patient</div>
                                                    <div style="font-size: 12px; color: #555; line-height: 1.6;">
                                                        <strong style="color: #333;">' . htmlspecialchars($data['patient_name']) . '</strong><br>
                                                        ID: ' . htmlspecialchars($data['patient_id'] ?? 'N/A') . '<br>
                                                        ' . htmlspecialchars($data['patient_phone'] ?? '') . '
                                                    </div>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                    <td width="4%"></td>
                                    <td width="48%" style="vertical-align: top;">
                                        <table cellpadding="0" cellspacing="0" border="0" width="100%" style="background: #f8f9fa; border-radius: 10px;">
                                            <tr>
                                                <td style="padding: 12px 15px;">
                                                    <div style="font-size: 12px; color: ' . $primaryColor . '; font-weight: 700; margin-bottom: 8px;">👨‍⚕️ Doctor</div>
                                                    <div style="font-size: 12px; color: #555; line-height: 1.6;">
                                                        <strong style="color: #333;">' . htmlspecialchars($data['doctor_salutation'] ?? 'Dr.') . ' ' . htmlspecialchars($data['doctor_name']) . '</strong><br>
                                                        ' . htmlspecialchars($data['department_name'] ?? '') . $specializationHtml . '
                                                    </div>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- Payment & QR Row -->
                            <table cellpadding="0" cellspacing="0" border="0" width="100%">
                                <tr>
                                    <td style="vertical-align: top;">
                                        <table cellpadding="0" cellspacing="0" border="0" width="100%" style="background: #f8f9fa; border-radius: 10px;">
                                            <tr>
                                                <td style="padding: 12px 15px;">
                                                    ' . $paymentHtml . '
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                    <td width="15"></td>
                                    <td width="90" style="vertical-align: top;">
                                        <table cellpadding="0" cellspacing="0" border="0" style="background: #fff; border: 1px dashed #ddd; border-radius: 10px;">
                                            <tr>
                                                <td style="padding: 8px; text-align: center;">
                                                    <img src="' . $qrCodeUrl . '" alt="QR" style="width: 70px; height: 70px;">
                                                    <div style="font-size: 9px; color: #888; margin-top: 4px;">Scan at reception</div>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                            
                            ' . $departmentNotesHtml . '
                            
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td style="background: #f8f9fa; padding: 12px 20px; text-align: center; border-top: 1px solid #eee;">
                            <p style="margin: 0; font-size: 11px; color: #666;">
                                <strong style="color: ' . $primaryColor . ';">Thank you for choosing ' . htmlspecialchars($hospitalName) . '!</strong>
                                ' . ($hospitalPhone ? ' | 📞 ' . htmlspecialchars($hospitalPhone) : '') . '
                            </p>
                            <p style="margin: 5px 0 0; font-size: 10px; color: #888;">
                                Generated: ' . date('M j, Y h:i A') . '
                            </p>
                            <p style="margin: 5px 0 0; font-size: 10px; color: #adb5bd;">
                                Powered by <strong style="color: #17a2b8;">' . (defined('APP_NAME') ? APP_NAME : 'MyMediQ') . '</strong>
                            </p>
                        </td>
                    </tr>
                </table>
                
                <!-- Disclaimer -->
                <table cellpadding="0" cellspacing="0" border="0" width="650" style="max-width: 650px; margin-top: 15px;">
                    <tr>
                        <td style="text-align: center; font-size: 10px; color: #888; padding: 0 20px;">
                            <p style="margin: 0;">
                                This is an automated email. Please do not reply directly.<br>
                                To reschedule or cancel, please contact us at least 24 hours in advance.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>';
}

// Note: adjustColorBrightness() function is defined in settings_helper.php
