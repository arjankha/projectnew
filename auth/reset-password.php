<?php
session_start();
require_once '../config/config.php';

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
$validToken = false;
$token = $_GET['token'] ?? '';

$pdo = getDatabaseConnection();

// Verify token
if (!empty($token)) {
    $stmt = $pdo->prepare("
        SELECT pr.*, u.username, u.full_name 
        FROM password_resets pr 
        JOIN users u ON pr.user_id = u.id 
        WHERE pr.token = ? AND pr.used_at IS NULL AND pr.expires_at > NOW()
    ");
    $stmt->execute([$token]);
    $resetRequest = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($resetRequest) {
        $validToken = true;
    } else {
        $error = 'This password reset link has expired or is invalid. Please request a new one.';
    }
} else {
    $error = 'Invalid password reset link.';
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $validToken) {
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $submittedToken = $_POST['token'] ?? '';
    
    // Re-verify token
    if ($submittedToken !== $token) {
        $error = 'Invalid request.';
        $validToken = false;
    } elseif (empty($password)) {
        $error = 'Please enter a new password.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        try {
            // Update password
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $updateStmt = $pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
            $updateStmt->execute([$hashedPassword, $resetRequest['user_id']]);
            
            // Mark token as used
            $markUsedStmt = $pdo->prepare("UPDATE password_resets SET used_at = NOW() WHERE id = ?");
            $markUsedStmt->execute([$resetRequest['id']]);
            
            $success = 'Your password has been reset successfully. You can now login with your new password.';
            $validToken = false; // Hide the form
            
        } catch (Exception $e) {
            $error = 'An error occurred. Please try again.';
            error_log("Password reset error: " . $e->getMessage());
        }
    }
}

// Get system settings for branding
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
    <title>Reset Password - <?php echo APP_NAME; ?></title>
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
        
        .user-info {
            text-align: center;
            margin-bottom: 25px;
            padding: 15px;
            background: #f8fafc;
            border-radius: 10px;
        }
        
        .user-info .name {
            font-weight: 600;
            color: #333;
            font-size: 16px;
        }
        
        .user-info .username {
            font-size: 13px;
            color: #666;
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
        
        .input-wrapper i.field-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #adb5bd;
            font-size: 16px;
            transition: color 0.3s;
        }
        
        .input-wrapper:focus-within i.field-icon {
            color: var(--accent-color);
        }
        
        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #adb5bd;
            cursor: pointer;
            background: none;
            border: none;
            padding: 0;
            font-size: 16px;
        }
        
        .toggle-password:hover {
            color: var(--accent-color);
        }
        
        .form-control {
            width: 100%;
            padding: 14px 45px 14px 48px;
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
        
        .password-strength {
            margin-top: 10px;
            height: 4px;
            background: #e9ecef;
            border-radius: 2px;
            overflow: hidden;
        }
        
        .password-strength .strength-bar {
            height: 100%;
            width: 0;
            transition: all 0.3s ease;
            border-radius: 2px;
        }
        
        .password-strength .strength-bar.weak { width: 25%; background: #dc2626; }
        .password-strength .strength-bar.fair { width: 50%; background: #f59e0b; }
        .password-strength .strength-bar.good { width: 75%; background: #10b981; }
        .password-strength .strength-bar.strong { width: 100%; background: #059669; }
        
        .strength-text {
            font-size: 12px;
            margin-top: 5px;
            color: #666;
        }
        
        .password-requirements {
            font-size: 12px;
            color: #888;
            margin-top: 8px;
            padding-left: 5px;
        }
        
        .password-requirements li {
            margin-bottom: 3px;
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
            align-items: flex-start;
            gap: 10px;
            font-size: 14px;
        }
        
        .alert i {
            margin-top: 2px;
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
                <i class="fas fa-lock"></i>
            </div>
            <h2>Reset Password</h2>
            <p>Create a new secure password</p>
        </div>
        
        <div class="reset-body">
            <div class="hospital-brand">
                <img src="<?php echo $logo_url; ?>" alt="<?php echo htmlspecialchars($hospital_name); ?>">
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <div><?php echo htmlspecialchars($error); ?></div>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <div><?php echo htmlspecialchars($success); ?></div>
                </div>
            <?php endif; ?>
            
            <?php if ($validToken && isset($resetRequest)): ?>
                <div class="user-info">
                    <div class="name"><?php echo htmlspecialchars($resetRequest['full_name'] ?: $resetRequest['username']); ?></div>
                    <div class="username">@<?php echo htmlspecialchars($resetRequest['username']); ?></div>
                </div>
                
                <form method="POST">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                    
                    <div class="form-group">
                        <label>New Password</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock field-icon"></i>
                            <input type="password" name="password" id="password" class="form-control" placeholder="Enter new password" required minlength="8">
                            <button type="button" class="toggle-password" onclick="togglePassword('password', this)">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="password-strength">
                            <div class="strength-bar" id="strength-bar"></div>
                        </div>
                        <div class="strength-text" id="strength-text"></div>
                    </div>
                    
                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock field-icon"></i>
                            <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Confirm new password" required minlength="8">
                            <button type="button" class="toggle-password" onclick="togglePassword('confirm_password', this)">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <ul class="password-requirements">
                        <li>At least 8 characters long</li>
                        <li>Include uppercase and lowercase letters</li>
                        <li>Include at least one number</li>
                    </ul>
                    
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-check"></i>
                        Reset Password
                    </button>
                </form>
            <?php endif; ?>
            
            <div class="back-link">
                <?php if ($success): ?>
                    <a href="login.php">
                        <i class="fas fa-sign-in-alt"></i>
                        Go to Login
                    </a>
                <?php else: ?>
                    <span>Need a new link?</span>
                    <a href="forgot-password.php">
                        <i class="fas fa-redo"></i>
                        Request Reset
                    </a>
                <?php endif; ?>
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
    
    <script>
        function togglePassword(inputId, btn) {
            const input = document.getElementById(inputId);
            const icon = btn.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
        
        // Password strength checker
        document.getElementById('password')?.addEventListener('input', function() {
            const password = this.value;
            const strengthBar = document.getElementById('strength-bar');
            const strengthText = document.getElementById('strength-text');
            
            let strength = 0;
            let text = '';
            
            if (password.length >= 8) strength++;
            if (password.match(/[a-z]/)) strength++;
            if (password.match(/[A-Z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            if (password.match(/[^a-zA-Z0-9]/)) strength++;
            
            strengthBar.className = 'strength-bar';
            
            if (password.length === 0) {
                text = '';
            } else if (strength <= 2) {
                strengthBar.classList.add('weak');
                text = 'Weak password';
            } else if (strength === 3) {
                strengthBar.classList.add('fair');
                text = 'Fair password';
            } else if (strength === 4) {
                strengthBar.classList.add('good');
                text = 'Good password';
            } else {
                strengthBar.classList.add('strong');
                text = 'Strong password';
            }
            
            strengthText.textContent = text;
        });
    </script>
</body>
</html>
