<?php
/**
 * Patient App - Reset Password
 * Modern mobile-first password reset page
 */
require_once __DIR__ . "/../includes/session-init.php";
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/settings_helper.php';

// If already logged in, redirect to dashboard
if (isset($_SESSION['patient_id'])) {
    header('Location: ../patient/dashboard.php');
    exit;
}

$pdo = getDatabaseConnection();

// Get hospital settings
$hospitalName = getSetting('hospital_name', 'Hospital');
$hospitalDisplayName = getSetting('hospital_display_name', $hospitalName);
$hospitalLogo = getSetting('hospital_logo', '');
$hospitalFavicon = getSetting('hospital_favicon', '');
$primaryColor = getSetting('primary_color', '#0f477c');

$error = '';
$success = '';
$validToken = false;
$token = $_GET['token'] ?? '';

// Verify token
if (!empty($token)) {
    $stmt = $pdo->prepare("
        SELECT pr.*, u.username, u.full_name, u.patient_id, r.name as role_name
        FROM password_resets pr 
        JOIN users u ON pr.user_id = u.id 
        LEFT JOIN roles r ON u.role_id = r.id
        WHERE pr.token = ? AND pr.used_at IS NULL AND pr.expires_at > NOW()
    ");
    $stmt->execute([$token]);
    $resetRequest = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($resetRequest) {
        if ($resetRequest['role_name'] === 'patient' || !empty($resetRequest['patient_id'])) {
            $validToken = true;
        } else {
            $error = 'This password reset link is not valid for patient accounts.';
        }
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
    
    if ($submittedToken !== $token) {
        $error = 'Invalid request.';
        $validToken = false;
    } elseif (empty($password)) {
        $error = 'Please enter a new password.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        try {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $updateStmt = $pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
            $updateStmt->execute([$hashedPassword, $resetRequest['user_id']]);
            
            $markUsedStmt = $pdo->prepare("UPDATE password_resets SET used_at = NOW() WHERE id = ?");
            $markUsedStmt->execute([$resetRequest['id']]);
            
            $success = 'Your password has been reset successfully!';
            $validToken = false;
        } catch (Exception $e) {
            $error = 'An error occurred. Please try again.';
            error_log("Patient password reset error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<?php $pageTitle = "Reset Password - " . $hospitalDisplayName; include __DIR__ . '/../includes/auth-header.php'; ?>
<body>
    <div class="auth-page">
        <div class="auth-top">
            <a href="login.php" class="back-btn">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div class="auth-illustration compact">
                <div class="hospital-logo small">
                    <?php if ($hospitalLogo && file_exists(__DIR__ . '/../../' . $hospitalLogo)): ?>
                        <img src="../../<?= htmlspecialchars($hospitalLogo) ?>" alt="<?= htmlspecialchars($hospitalDisplayName) ?>">
                    <?php else: ?>
                        <i class="bi bi-shield-lock"></i>
                    <?php endif; ?>
                </div>
                <h1>Reset Password</h1>
                <p>Create a new secure password</p>
            </div>
        </div>
        
        <div class="auth-form-section">
            <?php if ($success): ?>
                <div class="success-content text-center">
                    <div class="success-icon"><i class="bi bi-check-lg"></i></div>
                    <h2 class="success-title">Password Reset Complete!</h2>
                    <p class="success-text">Your password has been successfully reset.</p>
                    <a href="login.php" class="btn-primary"><i class="bi bi-box-arrow-in-right"></i> Login Now</a>
                </div>
            <?php elseif (!$validToken && $error): ?>
                <div class="error-content text-center">
                    <div class="error-icon"><i class="bi bi-x-lg"></i></div>
                    <h2 class="error-title">Link Expired</h2>
                    <p class="error-text"><?php echo htmlspecialchars($error); ?></p>
                    <a href="forgot-password.php" class="btn-primary"><i class="bi bi-envelope"></i> Request New Link</a>
                </div>
            <?php else: ?>
                <?php if ($error): ?>
                    <div class="auth-alert error">
                        <i class="bi bi-exclamation-circle"></i>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>
                
                <p class="text-center mb-3" style="color: var(--text-secondary); font-size: 14px;">
                    Hello <strong><?php echo htmlspecialchars($resetRequest['full_name'] ?: $resetRequest['username']); ?></strong>, enter your new password below.
                </p>
                
                <form method="POST" id="resetForm">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                    
                    <div class="form-group">
                        <label class="form-label">New Password</label>
                        <div class="input-group">
                            <input type="password" name="password" id="password" class="form-input" placeholder="Enter new password" required minlength="6" oninput="checkPasswordStrength(this.value)">
                            <i class="bi bi-lock icon"></i>
                            <button type="button" class="toggle-btn" onclick="togglePassword('password')"><i class="bi bi-eye"></i></button>
                        </div>
                        <div class="password-strength">
                            <div class="strength-bar" id="str1"></div>
                            <div class="strength-bar" id="str2"></div>
                            <div class="strength-bar" id="str3"></div>
                            <div class="strength-bar" id="str4"></div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Confirm Password</label>
                        <div class="input-group">
                            <input type="password" name="confirm_password" id="confirm_password" class="form-input" placeholder="Confirm new password" required minlength="6">
                            <i class="bi bi-lock-fill icon"></i>
                            <button type="button" class="toggle-btn" onclick="togglePassword('confirm_password')"><i class="bi bi-eye"></i></button>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn-primary" id="submitBtn">
                        <span>Reset Password</span>
                        <i class="bi bi-check-circle"></i>
                    </button>
                </form>
            <?php endif; ?>
            
            <div class="powered-by">
                Powered by <strong><?php echo defined('APP_NAME') ? APP_NAME : 'MyMediQ HMIS'; ?></strong>
            </div>
        </div>
    </div>
    
    <script>
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const icon = field.parentElement.querySelector('.toggle-btn i');
            field.type = field.type === 'password' ? 'text' : 'password';
            icon.className = field.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
        }
        
        function checkPasswordStrength(password) {
            const bars = ['str1', 'str2', 'str3', 'str4'];
            let strength = 0;
            if (password.length >= 6) strength++;
            if (password.length >= 8) strength++;
            if (/[A-Z]/.test(password) && /[a-z]/.test(password)) strength++;
            if (/[0-9]/.test(password) || /[^A-Za-z0-9]/.test(password)) strength++;
            
            bars.forEach((bar, i) => {
                const el = document.getElementById(bar);
                el.className = 'strength-bar';
                if (i < strength) {
                    if (strength <= 1) el.classList.add('weak');
                    else if (strength <= 2) el.classList.add('medium');
                    else el.classList.add('strong');
                }
            });
        }
        
        document.getElementById('resetForm')?.addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match');
                return;
            }
            const btn = document.getElementById('submitBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="bi bi-hourglass-split"></i> <span>Resetting...</span>';
        });
    </script>
</body>
</html>
