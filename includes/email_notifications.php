<?php
// Enhanced function to send breakdown notifications via email
function sendBreakdownNotification($call_number) {
    try {
        $pdo = getDatabaseConnection();
        
        // Get the breakdown details we just inserted
        $stmt = $pdo->prepare("
            SELECT * FROM breakdown_calls 
            WHERE call_number = ? 
            ORDER BY id DESC LIMIT 1
        ");
        $stmt->execute([$call_number]);
        $breakdown = $stmt->fetch();
        
        if (!$breakdown) {
            error_log("Breakdown call not found: $call_number");
            return;
        }
        
        // Get users with roles that receive emails
        $stmt = $pdo->prepare("
            SELECT DISTINCT u.email, u.full_name, r.display_name as role_name
            FROM users u
            INNER JOIN user_roles ur ON u.id = ur.user_id
            INNER JOIN roles r ON ur.role_id = r.id
            WHERE r.receive_mail = 1 
            AND u.is_active = 1 
            AND u.email IS NOT NULL 
            AND u.email != ''
        ");
        $stmt->execute();
        $recipients = $stmt->fetchAll();
        
        if (empty($recipients)) {
            error_log("No recipients found for breakdown notification");
            return;
        }
        
        // Get email template for breakdown notification
        $stmt = $pdo->prepare("
            SELECT subject, body_html, body_text 
            FROM email_templates 
            WHERE template_name = 'breakdown_notification' 
            AND is_active = 1
        ");
        $stmt->execute();
        $template = $stmt->fetch();
        
        if (!$template) {
            // Create default template if it doesn't exist
            $template = createDefaultBreakdownTemplate($pdo);
        }
        
        // Get SMTP settings
        $smtp_config = getSMTPConfig($pdo);
        if (!$smtp_config) {
            error_log("SMTP configuration not found");
            return;
        }
        
        // Send email to each recipient
        foreach ($recipients as $recipient) {
            try {
                // Replace template variables
                $subject = replacePlaceholders($template['subject'], $breakdown, $recipient);
                $body_html = replacePlaceholders($template['body_html'], $breakdown, $recipient);
                $body_text = replacePlaceholders($template['body_text'], $breakdown, $recipient);
                
                // Send email
                if (sendSMTPEmail($smtp_config, $recipient['email'], $subject, $body_html, $body_text)) {
                    logEmailSent($pdo, $breakdown['id'], $recipient['email'], 'breakdown_notification', 'sent');
                } else {
                    logEmailSent($pdo, $breakdown['id'], $recipient['email'], 'breakdown_notification', 'failed');
                }
            } catch (Exception $e) {
                error_log("Error sending email to " . $recipient['email'] . ": " . $e->getMessage());
                logEmailSent($pdo, $breakdown['id'], $recipient['email'], 'breakdown_notification', 'error');
            }
        }
        
    } catch (Exception $e) {
        error_log("Breakdown notification error: " . $e->getMessage());
    }
}

// Helper function to get SMTP configuration
function getSMTPConfig($pdo) {
    try {
        $stmt = $pdo->prepare("
            SELECT setting_key, setting_value 
            FROM system_settings 
            WHERE setting_key IN ('smtp_host', 'smtp_port', 'smtp_username', 'smtp_password', 'smtp_encryption', 'smtp_from_email', 'smtp_from_name')
        ");
        $stmt->execute();
        $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        if (empty($settings['smtp_host'])) {
            return null;
        }
        
        return [
            'host' => $settings['smtp_host'] ?? '',
            'port' => $settings['smtp_port'] ?? 587,
            'username' => $settings['smtp_username'] ?? '',
            'password' => $settings['smtp_password'] ?? '',
            'encryption' => $settings['smtp_encryption'] ?? 'tls',
            'from_email' => $settings['smtp_from_email'] ?? '',
            'from_name' => $settings['smtp_from_name'] ?? 'Hospital Management System'
        ];
    } catch (Exception $e) {
        error_log("Error getting SMTP config: " . $e->getMessage());
        return null;
    }
}

// Helper function to create default template
function createDefaultBreakdownTemplate($pdo) {
    $subject = "🚨 Equipment Breakdown Alert - Call #{call_number}";
    
    $body_html = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; border: 1px solid #ddd;'>
        <div style='background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white; padding: 20px; text-align: center;'>
            <h2 style='margin: 0;'>🚨 Equipment Breakdown Alert</h2>
            <p style='margin: 10px 0 0 0;'>Call Number: <strong>#{call_number}</strong></p>
        </div>
        
        <div style='padding: 20px; background: #f8f9fa;'>
            <h3 style='color: #333; margin-top: 0;'>Breakdown Details</h3>
            <table style='width: 100%; border-collapse: collapse; margin-bottom: 20px;'>
                <tr><td style='padding: 8px; border: 1px solid #ddd; font-weight: bold;'>Equipment:</td><td style='padding: 8px; border: 1px solid #ddd;'>{equipment_name}</td></tr>
                <tr><td style='padding: 8px; border: 1px solid #ddd; font-weight: bold;'>Location:</td><td style='padding: 8px; border: 1px solid #ddd;'>{equipment_location}</td></tr>
                <tr><td style='padding: 8px; border: 1px solid #ddd; font-weight: bold;'>Reporter:</td><td style='padding: 8px; border: 1px solid #ddd;'>{reporter_name}</td></tr>
                <tr><td style='padding: 8px; border: 1px solid #ddd; font-weight: bold;'>Department:</td><td style='padding: 8px; border: 1px solid #ddd;'>{department}</td></tr>
                <tr><td style='padding: 8px; border: 1px solid #ddd; font-weight: bold;'>Priority:</td><td style='padding: 8px; border: 1px solid #ddd;'><span style='background: #dc3545; color: white; padding: 4px 8px; border-radius: 4px;'>{priority}</span></td></tr>
            </table>
            
            <div style='background: #fff; border: 1px solid #ddd; padding: 15px; border-radius: 5px; margin-bottom: 20px;'>
                <h4 style='margin-top: 0;'>Problem Description:</h4>
                <p style='margin: 0;'>{problem_description}</p>
            </div>
            
            <div style='background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px;'>
                <strong>⚠️ Action Required:</strong> Please respond to this breakdown call as soon as possible.
            </div>
        </div>
        
        <div style='padding: 20px; text-align: center; background: #e9ecef;'>
            <p style='margin: 0;'>This is an automated notification from the Hospital Management System.</p>
        </div>
    </div>";
    
    $body_text = "
EQUIPMENT BREAKDOWN ALERT
Call Number: #{call_number}

Equipment: {equipment_name}
Location: {equipment_location}
Reporter: {reporter_name}
Department: {department}
Priority: {priority}
Problem: {problem_description}

Please respond to this breakdown call as soon as possible.
    ";
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO email_templates (template_name, subject, body_html, body_text, is_active, created_at) 
            VALUES ('breakdown_notification', ?, ?, ?, 1, NOW())
        ");
        $stmt->execute([$subject, $body_html, $body_text]);
    } catch (Exception $e) {
        error_log("Error creating default template: " . $e->getMessage());
    }
    
    return [
        'subject' => $subject,
        'body_html' => $body_html,
        'body_text' => $body_text
    ];
}

// Helper function to replace placeholders
function replacePlaceholders($content, $breakdown, $recipient) {
    $placeholders = [
        '{call_number}' => $breakdown['call_number'],
        '{reporter_name}' => $breakdown['reporter_name'],
        '{department}' => $breakdown['department'],
        '{reporter_email}' => $breakdown['reporter_email'],
        '{priority}' => $breakdown['priority'],
        '{problem_description}' => $breakdown['problem_description'],
        '{equipment_name}' => $breakdown['equipment_name'],
        '{equipment_location}' => $breakdown['equipment_location'],
        '{equipment_unique_id}' => $breakdown['equipment_unique_id'],
        '{recipient_name}' => $recipient['full_name'],
        '{recipient_role}' => $recipient['role_name'],
        '{date}' => date('Y-m-d H:i:s')
    ];
    
    return str_replace(array_keys($placeholders), array_values($placeholders), $content);
}

// Helper function to send email via SMTP
function sendSMTPEmail($smtp_config, $to_email, $subject, $body_html, $body_text = '') {
    // Basic PHP mail function (replace with PHPMailer for production)
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: " . $smtp_config['from_email'] . "\r\n";
    
    return mail($to_email, $subject, $body_html, $headers);
}

// Helper function to log email attempts
function logEmailSent($pdo, $breakdown_id, $recipient_email, $template_name, $status) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO email_logs (breakdown_id, recipient_email, template_name, status, sent_at) 
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$breakdown_id, $recipient_email, $template_name, $status]);
    } catch (Exception $e) {
        error_log("Error logging email: " . $e->getMessage());
    }
}