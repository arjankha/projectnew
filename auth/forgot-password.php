<?php
session_start();
require_once '../config/config.php';
require_once '../includes/email_helper.php';

// Add asset() function for this standalone page
if (!function_exists('asset')) {
    function asset($path = '') {
        return assets($path);
    }
}

// If already logged in, redirect
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']) {
    header('Location: ' . url('admin/dashboard.php'));
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email)) {
        $error = 'Please enter your email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            $pdo = getDatabaseConnection();
            
            // Check if user exists with this email
            $stmt = $pdo->prepare("SELECT id, username, full_name, email FROM users WHERE email = ? AND is_active = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                // Generate secure token
                $token = bin2hex(random_bytes(32));
                $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // Invalidate any existing tokens for this user
                $pdo->prepare("UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL")->execute([$user['id']]);
                
                // Store the reset token
                $stmt = $pdo->prepare("INSERT INTO password_resets (user_id, email, token, expires_at) VALUES (?, ?, ?, ?)");
                $stmt->execute([$user['id'], $email, $token, $expiresAt]);
                
                // Build reset link
                $resetLink = rtrim(BASE_URL, '/') . '/auth/reset-password.php?token=' . $token;
                
                // Get hospital name for email
                $hospitalStmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'hospital_name'");
                $hospitalName = $hospitalStmt->fetchColumn() ?: 'Hospital';
                
                // Build email content
                $subject = "Password Reset Request - " . APP_NAME;
                
                $htmlBody = '
                <!DOCTYPE html>
                <html>
                <head>
                    <meta charset="UTF-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                </head>
                <body style="margin: 0; padding: 0; font-family: \'Segoe UI\', Arial, sans-serif; background-color: #f4f7fa;">
                    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f4f7fa; padding: 40px 20px;">
                        <tr>
                            <td align="center">
                                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.08);">
                                    <!-- Header -->
                                    <tr>
                                        <td style="background: linear-gradient(135deg, #1572E8 0%, #0d47a1 100%); padding: 35px 40px; text-align: center;">
                                            <h1 style="margin: 0; color: #ffffff; font-size: 24px; font-weight: 600;">Password Reset</h1>
                                            <p style="margin: 8px 0 0; color: rgba(255,255,255,0.85); font-size: 14px;">' . htmlspecialchars(APP_NAME) . '</p>
                                        </td>
                                    </tr>
                                    
                                    <!-- Content -->
                                    <tr>
                                        <td style="padding: 40px;">
                                            <p style="margin: 0 0 20px; color: #333; font-size: 16px; line-height: 1.6;">
                                                Hello <strong>' . htmlspecialchars($user['full_name'] ?: $user['username']) . '</strong>,
                                            </p>
                                            <p style="margin: 0 0 25px; color: #555; font-size: 15px; line-height: 1.6;">
                                                We received a request to reset your password. Click the button below to create a new password:
                                            </p>
                                            
                                            <table width="100%" cellpadding="0" cellspacing="0">
                                                <tr>
                                                    <td align="center" style="padding: 10px 0 30px;">
                                                        <a href="' . $resetLink . '" style="display: inline-block; background: linear-gradient(135deg, #1572E8 0%, #0d47a1 100%); color: #ffffff; text-decoration: none; padding: 14px 40px; border-radius: 8px; font-size: 16px; font-weight: 600; box-shadow: 0 4px 15px rgba(21, 114, 232, 0.3);">
                                                            Reset Password
                                                        </a>
                                                    </td>
                                                </tr>
                                            </table>
                                            
                                            <p style="margin: 0 0 15px; color: #777; font-size: 14px; line-height: 1.6;">
                                                This link will expire in <strong>1 hour</strong> for security reasons.
                                            </p>
                                            
                                            <p style="margin: 0 0 15px; color: #777; font-size: 14px; line-height: 1.6;">
                                                If you didn\'t request a password reset, please ignore this email or contact support if you have concerns.
                                            </p>
                                            
                                            <hr style="border: none; border-top: 1px solid #eee; margin: 30px 0;">
                                            
                                            <p style="margin: 0; color: #999; font-size: 12px; line-height: 1.6;">
                                                If the button doesn\'t work, copy and paste this link into your browser:<br>
                                                <a href="' . $resetLink . '" style="color: #1572E8; word-break: break-all;">' . $resetLink . '</a>
                                            </p>
                                        </td>
                                    </tr>
                                    
                                    <!-- Footer -->
                                    <tr>
                                        <td style="background-color: #f8fafc; padding: 25px 40px; text-align: center; border-top: 1px solid #eee;">
                                            <p style="margin: 0; color: #999; font-size: 13px;">
                                                &copy; ' . date('Y') . ' ' . htmlspecialchars($hospitalName) . '. All rights reserved.
                                            </p>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>
                </body>
                </html>';
                
                $textBody = "Password Reset Request\n\n" .
                    "Hello " . ($user['full_name'] ?: $user['username']) . ",\n\n" .
                    "We received a request to reset your password. Click the link below to create a new password:\n\n" .
                    $resetLink . "\n\n" .
                    "This link will expire in 1 hour.\n\n" .
                    "If you didn't request a password reset, please ignore this email.\n\n" .
                    "© " . date('Y') . " " . $hospitalName;
                
                // Queue the email
                $result = queueEmail($email, $user['full_name'] ?: $user['username'], $subject, $htmlBody, $textBody, [], 1);
                
                if ($result['success']) {
                    $success = 'Password reset instructions have been sent to your email address.';
                } else {
                    $error = 'Failed to send reset email. Please try again later.';
                }
            } else {
                // Don't reveal if email exists or not (security)
                $success = 'If an account with that email exists, password reset instructions have been sent.';
            }
            
        } catch (Exception $e) {
            $error = 'An error occurred. Please try again later.';
            error_log("Password reset error: " . $e->getMessage());
        }
    }
}

// Get system settings for branding
$pdo = getDatabaseConnection();
$stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('hospital_name', 'hospital_logo', 'accent_color')");
$settings = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
$hospital_name = $settings['hospital_name'] ?? 'Hospital';
$hospital_logo = $settings['hospital_logo'] ?? '';
$accent_color = $settings['accent_color'] ?? '#1572E8';
$logo_url = $hospital_logo ? '../' . $hospital_logo : asset('img/logo.png');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - <?php echo APP_NAME; ?></title>
    <link rel="icon" href="<?php echo asset('img/mymediq/favicon.jpeg'); ?>" type="image/jpeg" />
    
    <!-- System CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --accent-color: <?php echo $accent_color; ?>;
            --accent-dark: <?php echo $accent_color; ?>dd;
            --mymediq-blue: #1572E8;
            --mymediq-dark: #0d47a1;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: "Public Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: linear-gradient(135deg, #e8f0fe 0%, #f0f4f8 50%, #e3edf7 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }
        
        /* Page Background Elements */
        .page-bg {
            position: fixed;
            inset: 0;
            pointer-events: none;
            overflow: hidden;
            z-index: 0;
        }
        
        .bg-mesh {
            position: absolute;
            inset: 0;
            background: 
                radial-gradient(ellipse at 0% 0%, rgba(21, 114, 232, 0.12) 0%, transparent 50%),
                radial-gradient(ellipse at 100% 0%, rgba(99, 102, 241, 0.08) 0%, transparent 50%),
                radial-gradient(ellipse at 100% 100%, rgba(21, 114, 232, 0.1) 0%, transparent 50%),
                radial-gradient(ellipse at 0% 100%, rgba(14, 165, 233, 0.08) 0%, transparent 50%);
        }
        
        .bg-grid {
            position: absolute;
            inset: 0;
            background-image: 
                linear-gradient(rgba(21, 114, 232, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(21, 114, 232, 0.03) 1px, transparent 1px);
            background-size: 50px 50px;
        }
        
        .bg-blob {
            position: absolute;
            filter: blur(60px);
            opacity: 0.6;
        }
        
        .bg-blob-1 {
            width: 500px;
            height: 500px;
            background: linear-gradient(135deg, rgba(21, 114, 232, 0.15) 0%, rgba(99, 102, 241, 0.1) 100%);
            border-radius: 30% 70% 70% 30% / 30% 30% 70% 70%;
            top: -150px;
            left: -150px;
            animation: blobMorph 20s ease-in-out infinite, bgDrift 25s ease-in-out infinite;
        }
        
        .bg-blob-2 {
            width: 400px;
            height: 400px;
            background: linear-gradient(135deg, rgba(14, 165, 233, 0.12) 0%, rgba(21, 114, 232, 0.08) 100%);
            border-radius: 70% 30% 30% 70% / 70% 70% 30% 30%;
            bottom: -100px;
            right: -100px;
            animation: blobMorph 18s ease-in-out infinite reverse, bgDrift 22s ease-in-out infinite reverse;
        }
        
        .bg-hexagon {
            width: 80px;
            height: 46px;
            background: var(--mymediq-blue);
            position: absolute;
            clip-path: polygon(25% 0%, 75% 0%, 100% 50%, 75% 100%, 25% 100%, 0% 50%);
            opacity: 0.15;
        }
        
        .bg-hexagon-1 { top: 10%; left: 5%; animation: bgFloat 12s ease-in-out infinite, bgRotate 30s linear infinite; }
        .bg-hexagon-2 { bottom: 20%; right: 5%; animation: bgFloat 14s ease-in-out infinite 0.5s, bgRotate 28s linear infinite reverse; }
        
        .bg-ring {
            position: absolute;
            border: 3px solid rgba(21, 114, 232, 0.1);
            border-radius: 50%;
        }
        
        .bg-ring-1 { width: 150px; height: 150px; top: 20%; right: 15%; animation: bgPulse 8s ease-in-out infinite, bgFloat 20s ease-in-out infinite; }
        .bg-ring-2 { width: 100px; height: 100px; bottom: 30%; left: 20%; animation: bgPulse 6s ease-in-out infinite 1s, bgFloat 18s ease-in-out infinite 1s; }
        
        .bg-cross {
            position: absolute;
            width: 40px;
            height: 40px;
            opacity: 0.12;
        }
        
        .bg-cross::before,
        .bg-cross::after {
            content: '';
            position: absolute;
            background: var(--mymediq-blue);
            border-radius: 3px;
        }
        
        .bg-cross::before {
            width: 100%;
            height: 10px;
            top: 50%;
            transform: translateY(-50%);
        }
        
        .bg-cross::after {
            width: 10px;
            height: 100%;
            left: 50%;
            transform: translateX(-50%);
        }
        
        .bg-cross-1 { top: 15%; right: 25%; animation: bgFloat 10s ease-in-out infinite, bgRotate 40s linear infinite; }
        .bg-cross-2 { bottom: 20%; left: 30%; animation: bgFloat 12s ease-in-out infinite 2s, bgRotate 45s linear infinite; }
        
        @keyframes bgFloat {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-25px); }
        }
        
        @keyframes bgDrift {
            0%, 100% { transform: translate(0, 0); }
            25% { transform: translate(30px, -20px); }
            50% { transform: translate(-20px, 30px); }
            75% { transform: translate(-30px, -10px); }
        }
        
        @keyframes bgRotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        @keyframes bgPulse {
            0%, 100% { transform: scale(1); opacity: 0.1; }
            50% { transform: scale(1.1); opacity: 0.2; }
        }
        
        @keyframes blobMorph {
            0%, 100% { border-radius: 30% 70% 70% 30% / 30% 30% 70% 70%; }
            25% { border-radius: 58% 42% 75% 25% / 76% 46% 54% 24%; }
            50% { border-radius: 50% 50% 33% 67% / 55% 27% 73% 45%; }
            75% { border-radius: 33% 67% 58% 42% / 63% 68% 32% 37%; }
        }
        
        .reset-container {
            width: 100%;
            max-width: 480px;
            background: white;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 25px 80px rgba(0,0,0,0.12);
            position: relative;
            z-index: 1;
        }
        
        /* Header */
        .reset-header {
            background: linear-gradient(135deg, var(--mymediq-blue) 0%, var(--mymediq-dark) 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .reset-header::before {
            content: '';
            position: absolute;
            width: 200px;
            height: 200px;
            background: rgba(255,255,255,0.08);
            border-radius: 50%;
            top: -80px;
            right: -60px;
        }
        
        .reset-header::after {
            content: '';
            position: absolute;
            width: 150px;
            height: 150px;
            background: rgba(255,255,255,0.05);
            border-radius: 50%;
            bottom: -60px;
            left: -40px;
        }
        
        .reset-header .icon-circle {
            width: 70px;
            height: 70px;
            background: rgba(255,255,255,0.15);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            position: relative;
            z-index: 1;
        }
        
        .reset-header .icon-circle i {
            font-size: 28px;
        }
        
        .reset-header h2 {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 8px;
            position: relative;
            z-index: 1;
        }
        
        .reset-header p {
            font-size: 14px;
            opacity: 0.85;
            margin: 0;
            position: relative;
            z-index: 1;
        }
        
        /* Form Body */
        .reset-body {
            padding: 40px 35px;
        }
        
        .hospital-brand {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .hospital-brand img {
            max-height: 60px;
            margin-bottom: 10px;
            border-radius: 8px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: #444;
            margin-bottom: 8px;
        }
        
        .input-wrapper {
            position: relative;
        }
        
        .input-wrapper i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #adb5bd;
            font-size: 16px;
            transition: color 0.3s;
        }
        
        .input-wrapper:focus-within i {
            color: var(--accent-color);
        }
        
        .form-control {
            width: 100%;
            padding: 14px 15px 14px 48px;
            border: 2px solid #e9ecef;
            border-radius: 12px;
            font-size: 15px;
            transition: all 0.3s ease;
            outline: none;
            background: white;
        }
        
        .form-control:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 4px rgba(21, 114, 232, 0.1);
        }
        
        .form-control::placeholder {
            color: #adb5bd;
        }
        
        .btn-submit {
            width: 100%;
            padding: 15px;
            background: var(--accent-color);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 25px;
        }
        
        .btn-submit:hover {
            background: var(--accent-dark);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(21, 114, 232, 0.35);
        }
        
        .alert {
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
        }
        
        .alert-danger {
            background: #fee2e2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #059669;
            border: 1px solid #a7f3d0;
        }
        
        .back-link {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            font-size: 14px;
            color: #666;
        }
        
        .back-link a {
            color: var(--accent-color);
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .back-link a:hover {
            text-decoration: underline;
        }
        
        .form-footer {
            margin-top: 25px;
            text-align: center;
            font-size: 12px;
            color: #aaa;
        }
        
        /* Responsive */
        @media (max-width: 500px) {
            body {
                padding: 15px;
            }
            
            .reset-container {
                border-radius: 20px;
            }
            
            .reset-header {
                padding: 30px 20px;
            }
            
            .reset-body {
                padding: 30px 25px;
            }
        }
    </style>
</head>
<body>
    <!-- Page Background Elements -->
    <div class="page-bg">
        <div class="bg-mesh"></div>
        <div class="bg-grid"></div>
        <div class="bg-blob bg-blob-1"></div>
        <div class="bg-blob bg-blob-2"></div>
        <div class="bg-hexagon bg-hexagon-1"></div>
        <div class="bg-hexagon bg-hexagon-2"></div>
        <div class="bg-ring bg-ring-1"></div>
        <div class="bg-ring bg-ring-2"></div>
        <div class="bg-cross bg-cross-1"></div>
        <div class="bg-cross bg-cross-2"></div>
    </div>

    <div class="reset-container">
        <div class="reset-header">
            <div class="icon-circle">
                <i class="fas fa-key"></i>
            </div>
            <h2>Forgot Password?</h2>
            <p>Enter your email to receive reset instructions</p>
        </div>
        
        <div class="reset-body">
            <div class="hospital-brand">
                <img src="<?php echo $logo_url; ?>" alt="<?php echo htmlspecialchars($hospital_name); ?>">
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php else: ?>
                <form method="POST">
                    <div class="form-group">
                        <label>Email Address</label>
                        <div class="input-wrapper">
                            <i class="fas fa-envelope"></i>
                            <input type="email" name="email" class="form-control" placeholder="Enter your registered email" required autofocus>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-paper-plane"></i>
                        Send Reset Link
                    </button>
                </form>
            <?php endif; ?>
            
            <div class="back-link">
                <span>Remember your password?</span>
                <a href="login.php">
                    <i class="fas fa-arrow-left"></i>
                    Back to Login
                </a>
            </div>
            
            <div class="form-footer">
                © <?php echo date('Y'); ?> <?php echo htmlspecialchars($hospital_name); ?>. All rights reserved.
            </div>
        </div>
    </div>

    <!-- System JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
</body>
</html>