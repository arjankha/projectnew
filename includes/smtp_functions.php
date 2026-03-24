<?php
require_once 'vendor/autoload.php'; // For PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

function getSMTPSettings() {
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key LIKE 'smtp_%'");
        $settings = [];
        while ($row = $stmt->fetch()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        return $settings;
    } catch (Exception $e) {
        return [];
    }
}

function testSMTPConnection($settings, $test_email) {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host = $settings['smtp_host'];
        $mail->SMTPAuth = true;
        $mail->Username = $settings['smtp_username'];
        $mail->Password = $settings['smtp_password'];
        
        if ($settings['smtp_security'] === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($settings['smtp_security'] === 'tls') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        }
        
        $mail->Port = $settings['smtp_port'];
        
        // Recipients
        $mail->setFrom($settings['smtp_from_email'], $settings['smtp_from_name']);
        $mail->addAddress($test_email);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = 'SMTP Test Email - ' . APP_NAME;
        $mail->Body = '
            <h3>SMTP Configuration Test</h3>
            <p>This is a test email to verify your SMTP configuration is working correctly.</p>
            <p><strong>Hospital:</strong> ' . APP_NAME . '</p>
            <p><strong>Sent at:</strong> ' . date('Y-m-d H:i:s') . '</p>
            <p><strong>From:</strong> ' . $settings['smtp_from_email'] . '</p>
            <hr>
            <small>If you received this email, your SMTP configuration is working properly.</small>
        ';
        
        $mail->send();
        return ['success' => true, 'message' => 'Test email sent successfully'];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => $mail->ErrorInfo];
    }
}

function sendEmail($to, $subject, $body, $template_name = null, $variables = []) {
    $settings = getSMTPSettings();
    
    if (!($settings['smtp_enabled'] ?? false)) {
        return ['success' => false, 'error' => 'SMTP is not enabled'];
    }
    
    // If template is specified, load and process it
    if ($template_name) {
        $template_content = getEmailTemplate($template_name, $variables);
        if ($template_content) {
            $subject = $template_content['subject'];
            $body = $template_content['body'];
        }
    }
    
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host = $settings['smtp_host'];
        $mail->SMTPAuth = true;
        $mail->Username = $settings['smtp_username'];
        $mail->Password = $settings['smtp_password'];
        
        if ($settings['smtp_security'] === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($settings['smtp_security'] === 'tls') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        }
        
        $mail->Port = $settings['smtp_port'];
        
        // Recipients
        $mail->setFrom($settings['smtp_from_email'], $settings['smtp_from_name']);
        
        if (is_array($to)) {
            foreach ($to as $email) {
                $mail->addAddress($email);
            }
        } else {
            $mail->addAddress($to);
        }
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;
        
        $mail->send();
        return ['success' => true, 'message' => 'Email sent successfully'];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => $mail->ErrorInfo];
    }
}

function sendBreakdownNotification($breakdown_id, $severity) {
    try {
        $pdo = getDatabaseConnection();
        
        // Get breakdown details
        $stmt = $pdo->prepare("
            SELECT br.*, e.name as equipment_name, e.unique_id, 
                   d.name as department_name, d.email as department_email
            FROM breakdown_reports br
            LEFT JOIN equipments e ON br.equipment_id = e.id
            LEFT JOIN departments d ON e.department = d.id
            WHERE br.id = ?
        ");
        $stmt->execute([$breakdown_id]);
        $breakdown = $stmt->fetch();
        
        if (!$breakdown) return;
        
        // Get notification recipients based on severity
        $recipients = [];
        
        if ($severity === 'critical') {
            // Get management emails for critical issues
            $stmt = $pdo->query("
                SELECT email FROM users 
                WHERE role IN ('admin', 'manager') 
                AND email IS NOT NULL 
                AND email != ''
            ");
            while ($row = $stmt->fetch()) {
                $recipients[] = $row['email'];
            }
        }
        
        // Always notify maintenance team
        $stmt = $pdo->query("
            SELECT email FROM users 
            WHERE role = 'maintenance' 
            AND email IS NOT NULL 
            AND email != ''
        ");
        while ($row = $stmt->fetch()) {
            $recipients[] = $row['email'];
        }
        
        // Add department email if available
        if ($breakdown['department_email']) {
            $recipients[] = $breakdown['department_email'];
        }
        
        if (empty($recipients)) return;
        
        // Get base URL for logo
        $baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
        $hospitalLogo = '';
        try {
            $logoStmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'hospital_logo_white' OR setting_key = 'hospital_logo' ORDER BY setting_key DESC LIMIT 1");
            $logoRow = $logoStmt->fetch();
            if ($logoRow && !empty($logoRow['setting_value'])) {
                $hospitalLogo = $baseUrl . '/' . ltrim($logoRow['setting_value'], '/');
            }
        } catch (Exception $e) {}
        
        // Prepare email variables (matching template placeholders)
        $variables = [
            // Template placeholders (exact names)
            'equipment_name' => $breakdown['equipment_name'],
            'equipment_id' => $breakdown['unique_id'],
            'location' => $breakdown['location'],
            'issue_description' => $breakdown['issue_description'],
            'reported_date' => date('F j, Y \a\t g:i A', strtotime($breakdown['reported_date'])),
            'generated_date' => date('F j, Y \a\t g:i A'),
            'hospital_logo_white' => $hospitalLogo,
            // Additional variables
            'breakdown_id' => str_pad($breakdown_id, 6, '0', STR_PAD_LEFT),
            'department' => $breakdown['department_name'],
            'severity' => ucfirst($severity),
            'reported_by' => $breakdown['reported_by'],
            'hospital_name' => APP_NAME,
            'view_url' => url('assets-management/medical-equipment/breakdown_details.php?id=' . $breakdown_id)
        ];
        
        // Send notification
        $template_name = $severity === 'critical' ? 'breakdown_critical' : 'breakdown_normal';
        
        foreach ($recipients as $email) {
            sendEmail($email, null, null, $template_name, $variables);
        }
        
    } catch (Exception $e) {
        error_log("Error sending breakdown notification: " . $e->getMessage());
    }
}
?>