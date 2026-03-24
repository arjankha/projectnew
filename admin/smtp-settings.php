<?php
session_start();
require_once '../config/config.php';

// Handle AJAX test email request
if (isset($_GET['action']) && $_GET['action'] === 'test_email' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        $test_email = $input['test_email'] ?? '';
        
        if (empty($test_email)) {
            echo json_encode(['success' => false, 'message' => 'Please enter a test email address']);
            exit;
        }
        
        if (!filter_var($test_email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Please enter a valid email address']);
            exit;
        }
        
        // Get current SMTP settings from system_settings table
        $pdo = getDatabaseConnection();
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key LIKE 'smtp_%'");
        $smtp_settings = [];
        while ($row = $stmt->fetch()) {
            $smtp_settings[$row['setting_key']] = $row['setting_value'];
        }
        
        if (empty($smtp_settings['smtp_host'])) {
            echo json_encode(['success' => false, 'message' => 'SMTP settings not configured. Please save your settings first.']);
            exit;
        }
        
        // Use system's email notification function if available
        if (function_exists('sendEmailNotification')) {
            $result = sendSystemTestEmail($test_email, $smtp_settings);
        } else {
            $result = sendBasicTestEmail($test_email, $smtp_settings);
        }
        
        echo json_encode($result);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_GET['action'])) {
    try {
        $pdo = getDatabaseConnection();
        
        // Update or insert SMTP settings
        $settings = [
            'smtp_host' => $_POST['smtp_host'],
            'smtp_port' => $_POST['smtp_port'],
            'smtp_security' => $_POST['smtp_security'],
            'smtp_username' => $_POST['smtp_username'],
            'smtp_password' => $_POST['smtp_password'],
            'smtp_from_email' => $_POST['smtp_from_email'],
            'smtp_from_name' => $_POST['smtp_from_name'],
            'smtp_enabled' => isset($_POST['smtp_enabled']) ? 1 : 0
        ];
        
        foreach ($settings as $key => $value) {
            $stmt = $pdo->prepare("
                INSERT INTO system_settings (setting_key, setting_value, updated_at) 
                VALUES (?, ?, NOW()) 
                ON DUPLICATE KEY UPDATE 
                setting_value = VALUES(setting_value), 
                updated_at = NOW()
            ");
            $stmt->execute([$key, $value]);
        }
        
        $_SESSION['success_message'] = "SMTP settings saved successfully!";
        
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Error saving SMTP settings: " . $e->getMessage();
    }
    
    header('Location: smtp-settings.php');
    exit;
}

// Function to use existing system email notification
function sendSystemTestEmail($test_email, $smtp_settings) {
    try {
        // Check if the system's email notification function exists
        if (file_exists('../includes/email_notifications.php')) {
            require_once '../includes/email_notifications.php';
            
            if (function_exists('sendEmailNotification')) {
                $subject = "✅ MyMediQ HMIS - SMTP Test";
                $message = createSystemTestEmailBody($smtp_settings);
                
                $result = sendEmailNotification($test_email, $subject, $message);
                
                if ($result) {
                    return ['success' => true, 'message' => '✅ Test email sent using system email function! Please check your inbox.'];
                } else {
                    return ['success' => false, 'message' => '❌ System email function failed to send email.'];
                }
            }
        }
        
        // Fallback to basic method
        return sendBasicTestEmail($test_email, $smtp_settings);
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => '❌ Error: ' . $e->getMessage()];
    }
}

// Basic email sending function
function sendBasicTestEmail($test_email, $smtp_settings) {
    try {
        $subject = "✅ MyMediQ HMIS - SMTP Configuration Test";
        $from_name = $smtp_settings['smtp_from_name'] ?? 'MyMediQ HMIS';
        $from_email = $smtp_settings['smtp_from_email'] ?? 'mymediqsupport@biratnursinghome.com';
        
        $message = createSystemTestEmailBody($smtp_settings);
        
        // Use PHP's mail function with proper headers
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "From: $from_name <$from_email>\r\n";
        $headers .= "Reply-To: $from_email\r\n";
        $headers .= "X-Mailer: MyMediQ-HMIS\r\n";
        
        // Set mail parameters
        ini_set('SMTP', $smtp_settings['smtp_host']);
        ini_set('smtp_port', $smtp_settings['smtp_port']);
        ini_set('sendmail_from', $from_email);
        
        // Attempt to send email
        $result = mail($test_email, $subject, $message, $headers);
        
        // Log the attempt
        logEmailAttempt($test_email, $subject, $result ? 'sent' : 'failed', 
                      $result ? null : 'PHP mail function returned false');
        
        if ($result) {
            return [
                'success' => true, 
                'message' => '✅ Test email sent successfully! Please check your inbox and spam folder. If you don\'t receive it within 5 minutes, there may be a mail server configuration issue.'
            ];
        } else {
            return [
                'success' => false, 
                'message' => '❌ Email sending failed. The mail server may not be properly configured or there might be network restrictions.'
            ];
        }
        
    } catch (Exception $e) {
        logEmailAttempt($test_email, $subject ?? 'Test Email', 'failed', $e->getMessage());
        return ['success' => false, 'message' => '❌ Error: ' . $e->getMessage()];
    }
}

// Create system test email body
function createSystemTestEmailBody($smtp_settings) {
    $timestamp = date('Y-m-d H:i:s');
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <title>MyMediQ HMIS Email Test</title>
    </head>
    <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
        <div style='max-width: 600px; margin: 0 auto; border: 1px solid #ddd; border-radius: 8px; overflow: hidden;'>
            <!-- Header -->
            <div style='background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 20px; text-align: center;'>
                <h1 style='margin: 0; font-size: 24px;'>✅ MyMediQ HMIS</h1>
                <p style='margin: 10px 0 0 0; font-size: 16px;'>Email Configuration Test Successful</p>
            </div>
            
            <!-- Content -->
            <div style='padding: 30px; background: #f8f9fa;'>
                <h2 style='color: #28a745; margin-top: 0;'>Email System Working!</h2>
                
                <div style='background: white; padding: 20px; border-radius: 5px; margin-bottom: 20px;'>
                    <h3 style='margin-top: 0; color: #333;'>Test Details:</h3>
                    <table style='width: 100%; border-collapse: collapse;'>
                        <tr>
                            <td style='padding: 8px; border-bottom: 1px solid #eee; font-weight: bold;'>Test Time:</td>
                            <td style='padding: 8px; border-bottom: 1px solid #eee;'>$timestamp</td>
                        </tr>
                        <tr>
                            <td style='padding: 8px; border-bottom: 1px solid #eee; font-weight: bold;'>SMTP Server:</td>
                            <td style='padding: 8px; border-bottom: 1px solid #eee;'>" . htmlspecialchars($smtp_settings['smtp_host'] ?? 'Not configured') . "</td>
                        </tr>
                        <tr>
                            <td style='padding: 8px; border-bottom: 1px solid #eee; font-weight: bold;'>Port:</td>
                            <td style='padding: 8px; border-bottom: 1px solid #eee;'>" . htmlspecialchars($smtp_settings['smtp_port'] ?? 'Not configured') . "</td>
                        </tr>
                        <tr>
                            <td style='padding: 8px; border-bottom: 1px solid #eee; font-weight: bold;'>From Email:</td>
                            <td style='padding: 8px; border-bottom: 1px solid #eee;'>" . htmlspecialchars($smtp_settings['smtp_from_email'] ?? 'Not configured') . "</td>
                        </tr>
                        <tr>
                            <td style='padding: 8px; font-weight: bold;'>System:</td>
                            <td style='padding: 8px;'>MyMediQ Hospital Management Information System</td>
                        </tr>
                    </table>
                </div>
                
                <div style='background: #d4edda; border: 1px solid #c3e6cb; padding: 20px; border-radius: 5px; margin-bottom: 20px;'>
                    <h4 style='color: #155724; margin-top: 0;'>✅ Configuration Successful</h4>
                    <p style='color: #155724; margin-bottom: 0;'>
                        Your MyMediQ HMIS email system is now properly configured! 
                        The system can now send automatic notifications for equipment breakdowns, 
                        maintenance alerts, and other important hospital management updates.
                    </p>
                </div>
                
                <div style='background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px;'>
                    <h4 style='color: #856404; margin-top: 0;'>📧 Next Steps:</h4>
                    <ul style='color: #856404; margin-bottom: 0;'>
                        <li>Equipment breakdown notifications are now active</li>
                        <li>Email templates can be customized from the admin panel</li>
                        <li>Check email logs for delivery status</li>
                        <li>Configure user roles to receive specific notifications</li>
                    </ul>
                </div>
            </div>
            
            <!-- Footer -->
            <div style='background: #343a40; color: white; padding: 20px; text-align: center;'>
                <p style='margin: 0; font-size: 16px;'><strong>MyMediQ HMIS</strong></p>
                <p style='margin: 5px 0 0 0; font-size: 14px;'>Birat Nursing Home - Hospital Management System</p>
                <p style='margin: 10px 0 0 0; font-size: 12px; opacity: 0.8;'>
                    This is an automated email from your hospital management system.
                </p>
            </div>
        </div>
    </body>
    </html>";
}

// Log email attempts (simplified)
function logEmailAttempt($to_email, $subject, $status, $error_message = null) {
    try {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare("
            INSERT INTO email_logs (to_email, subject, status, error_message, method_used, created_at)
            VALUES (?, ?, ?, ?, 'System Test', NOW())
        ");
        $stmt->execute([$to_email, $subject, $status, $error_message]);
    } catch (Exception $e) {
        // Ignore logging errors
    }
}

// Fetch current settings
$current_settings = [];
try {
    $pdo = getDatabaseConnection();
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key LIKE 'smtp_%'");
    while ($row = $stmt->fetch()) {
        $current_settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (Exception $e) {
    $error_message = "Error loading settings: " . $e->getMessage();
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
if ($success_message) unset($_SESSION['success_message']);
if ($error_message) unset($_SESSION['error_message']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>SMTP Settings - MyMediQ HMIS</title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <?php include '../includes/favicon.php'; ?>
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    
    <style>
    .test-email-section {
        background: linear-gradient(135deg, #e3f2fd 0%, #f3e5f5 100%);
        border: 2px dashed #2196f3;
        border-radius: 10px;
        padding: 20px;
        margin-top: 20px;
    }
    .test-result {
        margin-top: 15px;
        padding: 15px;
        border-radius: 8px;
        display: none;
        animation: fadeIn 0.3s ease-in;
    }
    .test-result.success {
        background: #d4edda;
        border: 1px solid #c3e6cb;
        color: #155724;
    }
    .test-result.error {
        background: #f8d7da;
        border: 1px solid #f5c6cb;
        color: #721c24;
    }
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .server-info {
        background: #e8f4fd;
        border: 1px solid #bee5eb;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 20px;
    }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include '../includes/sidebar.php'; ?>
        <div class="main-panel">
            <?php include '../includes/navbar.php'; ?>
            
            <div class="container">
                <div class="page-inner">
                    <div class="page-header">
                        <h3 class="fw-bold mb-3">
                            <i class="fas fa-envelope-open-text me-2 text-primary"></i>SMTP Configuration
                        </h3>
                        <ul class="breadcrumbs mb-3">
                            <li class="nav-home">
                                <a href="<?php echo url('dashboard.php'); ?>">
                                    <i class="icon-home"></i>
                                </a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="#">Administration</a>
                            </li>
                            <li class="separator">
                                <i class="icon-arrow-right"></i>
                            </li>
                            <li class="nav-item">
                                <a href="#">SMTP Settings</a>
                            </li>
                        </ul>
                    </div>

                    <!-- Messages -->
                    <?php if ($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <strong><i class="fas fa-check-circle me-2"></i>Success!</strong> <?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong><i class="fas fa-exclamation-triangle me-2"></i>Error!</strong> <?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <!-- Server Configuration Info -->
                    <div class="server-info">
                        <h5><i class="fas fa-server me-2"></i>MyMediQ HMIS Email Configuration</h5>
                        <div class="row">
                            <div class="col-md-8">
                                <p>Configure your SMTP settings to enable email notifications for equipment breakdowns and system alerts.</p>
                                <p><strong>Current Configuration:</strong> <?php echo htmlspecialchars($current_settings['smtp_host'] ?? 'Not configured'); ?></p>
                            </div>
                            <div class="col-md-4">
                                <div class="text-end">
                                    <span class="badge <?php echo ($current_settings['smtp_enabled'] ?? 0) ? 'bg-success' : 'bg-warning'; ?> fs-6">
                                        <?php echo ($current_settings['smtp_enabled'] ?? 0) ? 'SMTP Enabled' : 'SMTP Disabled'; ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">
                                        <i class="fas fa-cog me-2"></i>SMTP Server Settings
                                    </h4>
                                </div>
                                <div class="card-body">
                                    <form method="POST" id="smtpForm">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <!-- SMTP Enable/Disable -->
                                                <div class="form-group">
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input" type="checkbox" 
                                                               id="smtp_enabled" name="smtp_enabled" value="1"
                                                               <?php echo ($current_settings['smtp_enabled'] ?? 0) ? 'checked' : ''; ?>>
                                                        <label class="form-check-label" for="smtp_enabled">
                                                            <strong>Enable SMTP Email Notifications</strong>
                                                        </label>
                                                    </div>
                                                    <small class="form-text text-muted">Turn this on to enable email notifications</small>
                                                </div>

                                                <!-- SMTP Host -->
                                                <div class="form-group">
                                                    <label for="smtp_host">SMTP Host <span class="text-danger">*</span></label>
                                                    <input type="text" class="form-control" id="smtp_host" name="smtp_host" 
                                                           value="<?php echo htmlspecialchars($current_settings['smtp_host'] ?? 'smtp.biratnursinghome.com'); ?>"
                                                           placeholder="smtp.biratnursinghome.com" required>
                                                    <small class="form-text text-muted">Your SMTP server hostname</small>
                                                </div>

                                                <!-- SMTP Port -->
                                                <div class="form-group">
                                                    <label for="smtp_port">SMTP Port <span class="text-danger">*</span></label>
                                                    <input type="number" class="form-control" id="smtp_port" name="smtp_port" 
                                                           value="<?php echo htmlspecialchars($current_settings['smtp_port'] ?? '465'); ?>"
                                                           placeholder="465" required>
                                                    <small class="form-text text-muted">Usually 465 for SSL or 587 for TLS</small>
                                                </div>

                                                <!-- Security -->
                                                <div class="form-group">
                                                    <label for="smtp_security">Security Protocol</label>
                                                    <select class="form-select" id="smtp_security" name="smtp_security">
                                                        <option value="none" <?php echo ($current_settings['smtp_security'] ?? '') === 'none' ? 'selected' : ''; ?>>None</option>
                                                        <option value="tls" <?php echo ($current_settings['smtp_security'] ?? '') === 'tls' ? 'selected' : ''; ?>>TLS</option>
                                                        <option value="ssl" <?php echo ($current_settings['smtp_security'] ?? 'ssl') === 'ssl' ? 'selected' : ''; ?>>SSL</option>
                                                    </select>
                                                    <small class="form-text text-muted">SSL for port 465, TLS for port 587</small>
                                                </div>
                                            </div>

                                            <div class="col-md-6">
                                                <!-- SMTP Username -->
                                                <div class="form-group">
                                                    <label for="smtp_username">SMTP Username <span class="text-danger">*</span></label>
                                                    <input type="email" class="form-control" id="smtp_username" name="smtp_username" 
                                                           value="<?php echo htmlspecialchars($current_settings['smtp_username'] ?? 'mymediqsupport@biratnursinghome.com'); ?>"
                                                           placeholder="mymediqsupport@biratnursinghome.com" required>
                                                    <small class="form-text text-muted">Your email username for authentication</small>
                                                </div>

                                                <!-- SMTP Password -->
                                                <div class="form-group">
                                                    <label for="smtp_password">SMTP Password <span class="text-danger">*</span></label>
                                                    <div class="input-group">
                                                        <input type="password" class="form-control" id="smtp_password" name="smtp_password" 
                                                               value="<?php echo htmlspecialchars($current_settings['smtp_password'] ?? 'Birat@123'); ?>"
                                                               placeholder="Your email password" required>
                                                        <button class="btn btn-outline-secondary" type="button" onclick="togglePassword()">
                                                            <i class="fas fa-eye" id="passwordToggleIcon"></i>
                                                        </button>
                                                    </div>
                                                    <small class="form-text text-muted">Your email account password</small>
                                                </div>

                                                <!-- From Email -->
                                                <div class="form-group">
                                                    <label for="smtp_from_email">From Email <span class="text-danger">*</span></label>
                                                    <input type="email" class="form-control" id="smtp_from_email" name="smtp_from_email" 
                                                           value="<?php echo htmlspecialchars($current_settings['smtp_from_email'] ?? 'mymediqsupport@biratnursinghome.com'); ?>"
                                                           placeholder="mymediqsupport@biratnursinghome.com" required>
                                                    <small class="form-text text-muted">Email address shown as sender</small>
                                                </div>

                                                <!-- From Name -->
                                                <div class="form-group">
                                                    <label for="smtp_from_name">From Name</label>
                                                    <input type="text" class="form-control" id="smtp_from_name" name="smtp_from_name" 
                                                           value="<?php echo htmlspecialchars($current_settings['smtp_from_name'] ?? 'MyMediQ HMIS'); ?>"
                                                           placeholder="MyMediQ HMIS">
                                                    <small class="form-text text-muted">Display name for the sender</small>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Test Email Section -->
                                        <div class="test-email-section">
                                            <h5 class="mb-3">
                                                <i class="fas fa-paper-plane me-2 text-primary"></i>Test Email Configuration
                                            </h5>
                                            <p class="text-muted mb-3">Send a test email to verify your SMTP settings work correctly.</p>
                                            
                                            <div class="row">
                                                <div class="col-md-8">
                                                    <div class="input-group">
                                                        <input type="email" class="form-control" id="test_email_input" 
                                                               placeholder="Enter email address for testing" 
                                                               value="ashimbasnet2000@gmail.com">
                                                        <button type="button" class="btn btn-primary" onclick="sendTestEmail()" id="testEmailBtn">
                                                            <i class="fas fa-paper-plane me-1"></i>Send Test Email
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div id="testResult" class="test-result"></div>
                                        </div>

                                        <!-- Action Buttons -->
                                        <div class="row mt-4">
                                            <div class="col-md-12">
                                                <button type="submit" class="btn btn-success">
                                                    <i class="fas fa-save me-1"></i>Save SMTP Settings
                                                </button>
                                                <a href="<?php echo url('admin/dashboard.php'); ?>" class="btn btn-secondary ms-2">
                                                    <i class="fas fa-arrow-left me-1"></i>Back to Dashboard
                                                </a>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>

    <script>
    function togglePassword() {
        const passwordInput = document.getElementById('smtp_password');
        const passwordIcon = document.getElementById('passwordToggleIcon');
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            passwordIcon.className = 'fas fa-eye-slash';
        } else {
            passwordInput.type = 'password';
            passwordIcon.className = 'fas fa-eye';
        }
    }

    function sendTestEmail() {
        const testEmail = document.getElementById('test_email_input').value;
        const testBtn = document.getElementById('testEmailBtn');
        const testResult = document.getElementById('testResult');
        
        if (!testEmail) {
            alert('Please enter an email address to test');
            return;
        }
        
        // Disable button and show loading
        testBtn.disabled = true;
        testBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Sending...';
        
        // Hide previous results
        testResult.style.display = 'none';
        
        // Send AJAX request
        fetch('smtp-settings.php?action=test_email', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                test_email: testEmail
            })
        })
        .then(response => response.json())
        .then(data => {
            // Show result
            testResult.className = 'test-result ' + (data.success ? 'success' : 'error');
            testResult.innerHTML = data.message;
            testResult.style.display = 'block';
            
            // Re-enable button
            testBtn.disabled = false;
            testBtn.innerHTML = '<i class="fas fa-paper-plane me-1"></i>Send Test Email';
        })
        .catch(error => {
            console.error('Error:', error);
            testResult.className = 'test-result error';
            testResult.innerHTML = '❌ An error occurred while sending the test email.';
            testResult.style.display = 'block';
            
            // Re-enable button
            testBtn.disabled = false;
            testBtn.innerHTML = '<i class="fas fa-paper-plane me-1"></i>Send Test Email';
        });
    }

    // Auto-dismiss alerts after 5 seconds
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);
    </script>
</body>
</html>