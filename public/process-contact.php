<?php
// Contact form processing
session_start();

// Include database connection and configuration
require_once 'config/config.php';
require_once '../config/database.php';

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: pages/contact.php');
    exit;
}

// Sanitize and validate input data
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');

// Basic validation
$errors = [];

if (empty($name)) {
    $errors[] = 'Full name is required';
}

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Valid email address is required';
}

if (empty($subject)) {
    $errors[] = 'Subject is required';
}

if (empty($message)) {
    $errors[] = 'Message is required';
}

// If there are validation errors, return to form with errors
if (!empty($errors)) {
    $_SESSION['contact_errors'] = $errors;
    $_SESSION['contact_data'] = $_POST;
    header('Location: pages/contact.php');
    exit;
}

try {
    $pdo = getDatabaseConnection();
    
    // Check if contact_messages table exists, create if not
    $check_table = $pdo->query("SHOW TABLES LIKE 'contact_messages'");
    
    if ($check_table->rowCount() == 0) {
        $create_table = "
        CREATE TABLE contact_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            email VARCHAR(255) NOT NULL,
            phone VARCHAR(20),
            subject VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            status ENUM('unread', 'read', 'replied') DEFAULT 'unread',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";
        $pdo->exec($create_table);
    }
    
    // Insert contact message
    $stmt = $pdo->prepare("
        INSERT INTO contact_messages (name, email, phone, subject, message) 
        VALUES (?, ?, ?, ?, ?)
    ");
    
    $result = $stmt->execute([$name, $email, $phone, $subject, $message]);
    
    if ($result) {
        $messageId = $pdo->lastInsertId();
        
        // Send auto-reply email (if email system is configured)
        sendAutoReply($email, $name, $subject, $messageId);
        
        // Send notification email to admin
        sendAdminNotification($name, $email, $subject, $message, $messageId);
        
        // Log the contact submission
        error_log("New contact message: ID $messageId, Name: $name, Subject: $subject");
        
        $_SESSION['contact_success'] = "Thank you for your message! We have received your inquiry and will respond within 24 hours.";
    } else {
        throw new Exception('Failed to save contact message');
    }
    
} catch (Exception $e) {
    error_log("Contact form error: " . $e->getMessage());
    $_SESSION['contact_error'] = "Sorry, there was an error sending your message. Please try again or call us directly.";
}

header('Location: pages/contact.php');
exit;

/**
 * Send auto-reply email to the user
 */
function sendAutoReply($email, $name, $subject, $messageId) {
    global $site_config;
    
    $email_subject = "Thank you for contacting MediQ BNH Hospital";
    
    $message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .header { background: #2c5aa0; color: white; padding: 20px; text-align: center; }
            .content { padding: 20px; }
            .footer { background: #f8f9fa; padding: 20px; text-align: center; font-size: 0.9em; color: #666; }
            .message-details { background: #e8f4f8; padding: 15px; border-radius: 5px; margin: 20px 0; }
        </style>
    </head>
    <body>
        <div class='header'>
            <h1>MediQ BNH Hospital</h1>
            <p>Thank You for Contacting Us</p>
        </div>
        
        <div class='content'>
            <h2>Dear " . htmlspecialchars($name) . ",</h2>
            
            <p>Thank you for reaching out to MediQ BNH Hospital. We have successfully received your message and will respond within 24 hours.</p>
            
            <div class='message-details'>
                <h3>Your Message Details:</h3>
                <p><strong>Reference ID:</strong> #" . str_pad($messageId, 6, '0', STR_PAD_LEFT) . "</p>
                <p><strong>Subject:</strong> " . htmlspecialchars($subject) . "</p>
                <p><strong>Date Submitted:</strong> " . date('F j, Y g:i A') . "</p>
            </div>
            
            <p><strong>What happens next?</strong></p>
            <ul>
                <li>Our customer service team will review your message</li>
                <li>You will receive a detailed response within 24 hours</li>
                <li>For urgent matters, please call us directly</li>
            </ul>
            
            <p>For immediate assistance or emergencies, please contact:</p>
            <ul>
                <li><strong>Emergency:</strong> " . $site_config['emergency_number'] . " (24/7)</li>
                <li><strong>General Inquiries:</strong> " . $site_config['phone'] . "</li>
            </ul>
            
            <p>Thank you for choosing MediQ BNH Hospital for your healthcare needs.</p>
        </div>
        
        <div class='footer'>
            <p>MediQ BNH Hospital<br>
            " . $site_config['address'] . "<br>
            Phone: " . $site_config['phone'] . " | Emergency: " . $site_config['emergency_number'] . "<br>
            Email: " . $site_config['email'] . "</p>
        </div>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: " . $site_config['email'] . "\r\n";
    
    // Only attempt to send email if mail function is available
    if (function_exists('mail') && !empty($site_config['email'])) {
        return mail($email, $email_subject, $message, $headers);
    }
    
    return false;
}

/**
 * Send notification email to admin
 */
function sendAdminNotification($name, $email, $subject, $message, $messageId) {
    global $site_config;
    
    $admin_subject = "New Contact Form Submission - MediQ BNH Hospital";
    
    $admin_message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .header { background: #2c5aa0; color: white; padding: 20px; text-align: center; }
            .content { padding: 20px; }
            .message-details { background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #2c5aa0; }
        </style>
    </head>
    <body>
        <div class='header'>
            <h1>New Contact Form Submission</h1>
        </div>
        
        <div class='content'>
            <p>A new contact form submission has been received on the MediQ BNH Hospital website.</p>
            
            <div class='message-details'>
                <h3>Contact Details:</h3>
                <p><strong>Message ID:</strong> #" . str_pad($messageId, 6, '0', STR_PAD_LEFT) . "</p>
                <p><strong>Name:</strong> " . htmlspecialchars($name) . "</p>
                <p><strong>Email:</strong> " . htmlspecialchars($email) . "</p>
                <p><strong>Subject:</strong> " . htmlspecialchars($subject) . "</p>
                <p><strong>Date:</strong> " . date('F j, Y g:i A') . "</p>
                
                <h4>Message:</h4>
                <div style='background: white; padding: 15px; border-radius: 5px; border: 1px solid #ddd;'>
                    " . nl2br(htmlspecialchars($message)) . "
                </div>
            </div>
            
            <p>Please respond to this inquiry within 24 hours to maintain our service standards.</p>
        </div>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: " . $site_config['email'] . "\r\n";
    $headers .= "Reply-To: " . $email . "\r\n";
    
    // Send to admin email if configured
    $admin_email = $site_config['email'];
    if (function_exists('mail') && !empty($admin_email)) {
        return mail($admin_email, $admin_subject, $admin_message, $headers);
    }
    
    return false;
}
?>