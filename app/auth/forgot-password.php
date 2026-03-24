<?php
/**
 * Patient App - Forgot Password
 * Modern mobile-first password reset page with Email and SMS OTP options
 */
require_once __DIR__ . "/../includes/session-init.php";
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/settings_helper.php';
require_once __DIR__ . '/../../includes/email_helper.php';
require_once __DIR__ . '/../../includes/sms_helper.php';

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
$step = $_POST['step'] ?? 'choose';
$method = $_POST['method'] ?? '';
$emailSent = false;
$otpSent = false;

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';
    
    if ($action === 'resend_otp') {
        $phone = $_SESSION['reset_phone'] ?? '';
        $userId = $_SESSION['reset_user_id'] ?? '';
        
        if (empty($phone) || empty($userId)) {
            echo json_encode(['success' => false, 'message' => 'Session expired. Please start over.']);
            exit;
        }
        
        $lastSent = $_SESSION['otp_sent_at'] ?? 0;
        if (time() - $lastSent < 60) {
            $remaining = 60 - (time() - $lastSent);
            echo json_encode(['success' => false, 'message' => "Please wait {$remaining} seconds before resending."]);
            exit;
        }
        
        $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes'));
        
        $stmt = $pdo->prepare("UPDATE password_resets SET token = ?, expires_at = ? WHERE user_id = ? AND used_at IS NULL ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$otp, $expiresAt, $userId]);
        
        $result = sendSMSFromTemplate($phone, 'forgot_password', [
            'otp' => $otp,
            'minutes' => '10'
        ], 'otp', ['force_direct' => true]);
        
        if ($result['success']) {
            $_SESSION['otp_sent_at'] = time();
            echo json_encode(['success' => true, 'message' => 'OTP resent successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to resend OTP. Please try again.']);
        }
        exit;
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'send_reset') {
        $method = $_POST['method'] ?? '';
        $identifier = trim($_POST['identifier'] ?? '');
        
        if (empty($identifier)) {
            $error = $method === 'email' ? 'Please enter your email address.' : 'Please enter your phone number.';
        } elseif ($method === 'email' && !filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif ($method === 'sms' && !preg_match('/^(\+?977)?[0-9]{10}$/', preg_replace('/\s+/', '', $identifier))) {
            $error = 'Please enter a valid phone number.';
        } else {
            try {
                if ($method === 'email') {
                    $stmt = $pdo->prepare("
                        SELECT u.id, u.username, u.full_name, u.email, u.patient_id, r.name as role_name
                        FROM users u
                        LEFT JOIN roles r ON u.role_id = r.id
                        WHERE u.email = ? AND u.is_active = 1 AND (r.name = 'patient' OR u.patient_id IS NOT NULL)
                    ");
                    $stmt->execute([$identifier]);
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($user) {
                        $token = bin2hex(random_bytes(32));
                        $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));
                        
                        $pdo->prepare("UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL")->execute([$user['id']]);
                        
                        $stmt = $pdo->prepare("INSERT INTO password_resets (user_id, email, token, expires_at) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$user['id'], $identifier, $token, $expiresAt]);
                        
                        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                        $scriptPath = dirname($_SERVER['SCRIPT_NAME']);
                        $resetLink = $protocol . '://' . $_SERVER['HTTP_HOST'] . $scriptPath . '/reset-password.php?token=' . $token;
                        
                        $subject = "Password Reset - " . $hospitalDisplayName;
                        
                        $htmlBody = '<!DOCTYPE html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
                        <body style="margin: 0; padding: 0; font-family: Segoe UI, Arial, sans-serif; background-color: #f4f7fa;">
                            <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f4f7fa; padding: 40px 20px;">
                                <tr><td align="center">
                                    <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.08);">
                                        <tr><td style="background: linear-gradient(135deg, ' . $primaryColor . ' 0%, #1a3a5c 100%); padding: 40px; text-align: center;">
                                            <h1 style="margin: 0; color: #ffffff; font-size: 24px; font-weight: 700;">🔐 Password Reset</h1>
                                            <p style="margin: 10px 0 0; color: rgba(255,255,255,0.9); font-size: 14px;">' . htmlspecialchars($hospitalDisplayName) . '</p>
                                        </td></tr>
                                        <tr><td style="padding: 40px;">
                                            <p style="margin: 0 0 20px; color: #333; font-size: 16px;">Hello <strong>' . htmlspecialchars($user['full_name'] ?: $user['username']) . '</strong>,</p>
                                            <p style="margin: 0 0 25px; color: #555; font-size: 15px;">We received a request to reset your password. Click the button below to create a new password:</p>
                                            <table width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding: 15px 0 30px;">
                                                <a href="' . $resetLink . '" style="display: inline-block; background: linear-gradient(135deg, ' . $primaryColor . ' 0%, #1a3a5c 100%); color: #ffffff; text-decoration: none; padding: 16px 45px; border-radius: 12px; font-size: 16px; font-weight: 600;">Reset My Password</a>
                                            </td></tr></table>
                                            <p style="margin: 0 0 15px; color: #777; font-size: 14px;">⏰ This link will expire in <strong>1 hour</strong>.</p>
                                            <hr style="border: none; border-top: 1px solid #eee; margin: 30px 0;">
                                            <p style="margin: 0; color: #999; font-size: 12px;">If the button does not work: <a href="' . $resetLink . '" style="color: ' . $primaryColor . ';">' . $resetLink . '</a></p>
                                        </td></tr>
                                        <tr><td style="background-color: #f8fafc; padding: 25px 40px; text-align: center; border-top: 1px solid #eee;">
                                            <p style="margin: 0; color: #999; font-size: 13px;">© ' . date('Y') . ' ' . htmlspecialchars($hospitalDisplayName) . '</p>
                                        </td></tr>
                                    </table>
                                </td></tr>
                            </table>
                        </body></html>';
                        
                        $textBody = "Password Reset Request\n\nHello " . ($user['full_name'] ?: $user['username']) . ",\n\nClick: $resetLink\n\nExpires in 1 hour.\n\n© " . date('Y') . " " . $hospitalDisplayName;
                        
                        $result = sendEmailDirect($identifier, $user['full_name'] ?: $user['username'], $subject, $htmlBody, $textBody);
                        
                        if ($result['success']) {
                            $success = 'Password reset instructions have been sent to your email.';
                            $emailSent = true;
                        } else {
                            $error = $result['message'] ?? 'Failed to send reset email. Please try again later.';
                        }
                    } else {
                        $stmt = $pdo->prepare("SELECT id FROM patients WHERE email = ?");
                        $stmt->execute([$identifier]);
                        if ($stmt->fetch()) {
                            $error = 'Your patient record exists, but you have not created a login account yet. Please <a href="signup.php" style="color: ' . $primaryColor . '; font-weight: 600;">Sign Up</a> to create your account.';
                        } else {
                            $success = 'If an account with that email exists, password reset instructions have been sent.';
                            $emailSent = true;
                        }
                    }
                    
                } else {
                    // SMS OTP reset
                    $phone = preg_replace('/\s+/', '', $identifier);
                    if (!str_starts_with($phone, '+977') && !str_starts_with($phone, '977')) {
                        $phone = '+977' . ltrim($phone, '0');
                    } elseif (str_starts_with($phone, '977')) {
                        $phone = '+' . $phone;
                    }
                    
                    $phoneVariants = [$phone, ltrim($phone, '+'), substr($phone, 4)];
                    $stmt = $pdo->prepare("
                        SELECT u.id, u.username, u.full_name, u.email, u.phone, u.patient_id
                        FROM users u
                        LEFT JOIN roles r ON u.role_id = r.id
                        WHERE (u.phone = ? OR u.phone = ? OR u.phone = ?) AND u.is_active = 1 AND (r.name = 'patient' OR u.patient_id IS NOT NULL)
                    ");
                    $stmt->execute($phoneVariants);
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($user) {
                        $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                        $expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes'));
                        
                        $pdo->prepare("UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL")->execute([$user['id']]);
                        
                        $stmt = $pdo->prepare("INSERT INTO password_resets (user_id, email, token, expires_at) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$user['id'], $user['email'] ?? $phone, $otp, $expiresAt]);
                        
                        $result = sendSMSFromTemplate($user['phone'] ?? $phone, 'forgot_password', [
                            'otp' => $otp,
                            'minutes' => '10'
                        ], 'otp', ['force_direct' => true]);
                        
                        if ($result['success']) {
                            $_SESSION['reset_user_id'] = $user['id'];
                            $_SESSION['reset_phone'] = $user['phone'] ?? $phone;
                            $_SESSION['otp_sent_at'] = time();
                            
                            $step = 'verify_otp';
                            $otpSent = true;
                            $success = 'OTP sent to ' . substr($phone, 0, 7) . '****' . substr($phone, -2);
                        } else {
                            $error = 'Failed to send OTP. Please try again.';
                        }
                    } else {
                        $stmt = $pdo->prepare("SELECT id FROM patients WHERE phone = ? OR phone = ? OR phone = ?");
                        $stmt->execute($phoneVariants);
                        if ($stmt->fetch()) {
                            $error = 'Your patient record exists, but you have not created a login account yet. Please <a href="signup.php" style="color: ' . $primaryColor . '; font-weight: 600;">Sign Up</a> to create your account.';
                        } else {
                            $error = 'No account found with this phone number.';
                        }
                    }
                }
            } catch (Exception $e) {
                $error = 'An error occurred. Please try again later.';
                error_log("Patient password reset error: " . $e->getMessage());
            }
        }
    }
    
    if ($action === 'verify_otp') {
        $otp = trim($_POST['otp'] ?? '');
        $userId = $_SESSION['reset_user_id'] ?? '';
        
        if (empty($otp) || strlen($otp) !== 6) {
            $error = 'Please enter the 6-digit OTP.';
            $step = 'verify_otp';
            $otpSent = true;
        } elseif (empty($userId)) {
            $error = 'Session expired. Please start over.';
        } else {
            $stmt = $pdo->prepare("SELECT id, user_id FROM password_resets WHERE user_id = ? AND token = ? AND used_at IS NULL AND expires_at > NOW() ORDER BY created_at DESC LIMIT 1");
            $stmt->execute([$userId, $otp]);
            $reset = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($reset) {
                $token = bin2hex(random_bytes(32));
                $stmt = $pdo->prepare("UPDATE password_resets SET token = ? WHERE id = ?");
                $stmt->execute([$token, $reset['id']]);
                
                unset($_SESSION['reset_user_id'], $_SESSION['reset_phone'], $_SESSION['otp_sent_at']);
                
                header('Location: reset-password.php?token=' . $token);
                exit;
            } else {
                $error = 'Invalid or expired OTP. Please try again.';
                $step = 'verify_otp';
                $otpSent = true;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<?php $pageTitle = "Forgot Password - " . $hospitalDisplayName; include __DIR__ . '/../includes/auth-header.php'; ?>
<body>
    <div class="auth-page">
        <div class="auth-top">
            <a href="<?php echo $step === 'verify_otp' ? 'forgot-password.php' : 'login.php'; ?>" class="back-btn">
                <i class="bi bi-arrow-left"></i>
            </a>
            
            <div class="auth-illustration compact">
                <div class="hospital-logo small">
                    <?php if ($hospitalLogo && file_exists(__DIR__ . '/../../' . $hospitalLogo)): ?>
                        <img src="../../<?php echo htmlspecialchars($hospitalLogo); ?>" alt="<?php echo htmlspecialchars($hospitalDisplayName); ?>">
                    <?php else: ?>
                        <i class="bi bi-key"></i>
                    <?php endif; ?>
                </div>
                <h1><?php echo $step === 'verify_otp' ? 'Enter OTP' : 'Forgot Password?'; ?></h1>
                <p><?php echo $step === 'verify_otp' ? 'Enter the 6-digit code sent to your phone' : 'Choose how to reset your password'; ?></p>
            </div>
        </div>
        
        <div class="auth-form-section">
            <?php if ($error): ?>
                <div class="auth-alert error">
                    <i class="bi bi-exclamation-circle"></i>
                    <span><?php echo $error; ?></span>
                </div>
            <?php endif; ?>
            
            <?php if ($success && !$otpSent): ?>
                <div class="auth-alert success">
                    <i class="bi bi-check-circle"></i>
                    <span><?php echo htmlspecialchars($success); ?></span>
                </div>
            <?php endif; ?>
            
            <?php if ($emailSent): ?>
                <div class="success-content">
                    <div class="success-icon"><i class="bi bi-envelope-check"></i></div>
                    <h2 class="success-title">Check Your Email</h2>
                    <p class="success-text"><?php echo htmlspecialchars($success); ?><br><br>Please check your inbox and spam folder. The link will expire in 1 hour.</p>
                    <a href="login.php" class="btn-secondary"><i class="bi bi-arrow-left"></i> Back to Login</a>
                </div>
                
            <?php elseif ($step === 'verify_otp'): ?>
                <form method="POST" id="otpForm">
                    <input type="hidden" name="action" value="verify_otp">
                    <input type="hidden" name="step" value="verify_otp">
                    
                    <?php if ($success): ?>
                        <div class="auth-alert success mb-3">
                            <i class="bi bi-check-circle"></i>
                            <span><?php echo htmlspecialchars($success); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label class="form-label">Enter OTP</label>
                        <div class="otp-inputs" id="otpInputs">
                            <input type="text" maxlength="1" class="otp-input" data-index="0" inputmode="numeric" autofocus>
                            <input type="text" maxlength="1" class="otp-input" data-index="1" inputmode="numeric">
                            <input type="text" maxlength="1" class="otp-input" data-index="2" inputmode="numeric">
                            <input type="text" maxlength="1" class="otp-input" data-index="3" inputmode="numeric">
                            <input type="text" maxlength="1" class="otp-input" data-index="4" inputmode="numeric">
                            <input type="text" maxlength="1" class="otp-input" data-index="5" inputmode="numeric">
                        </div>
                        <input type="hidden" name="otp" id="otpHidden">
                    </div>
                    
                    <div class="otp-timer text-center mb-3">
                        <span id="timerText">Resend OTP in <strong id="countdown">60</strong>s</span>
                        <button type="button" id="resendBtn" class="btn-link" style="display: none;" onclick="resendOTP()">
                            <i class="bi bi-arrow-repeat"></i> Resend OTP
                        </button>
                    </div>
                    
                    <button type="submit" class="btn-primary" id="verifyBtn">
                        <i class="bi bi-shield-check"></i>
                        <span class="btn-text">Verify OTP</span>
                        <span class="spinner"></span>
                    </button>
                </form>
                
                <div class="auth-footer">
                    <p>Didn't receive the code? <a href="forgot-password.php">Try again</a></p>
                </div>
                
            <?php else: ?>
                <div class="reset-methods" id="methodSelection">
                    <button type="button" class="method-card" onclick="selectMethod('email')">
                        <div class="method-icon"><i class="bi bi-envelope"></i></div>
                        <div class="method-info">
                            <h3>Email</h3>
                            <p>Receive a reset link via email</p>
                        </div>
                        <i class="bi bi-chevron-right"></i>
                    </button>
                    
                    <button type="button" class="method-card" onclick="selectMethod('sms')">
                        <div class="method-icon"><i class="bi bi-phone"></i></div>
                        <div class="method-info">
                            <h3>SMS OTP</h3>
                            <p>Receive a one-time code via SMS</p>
                        </div>
                        <i class="bi bi-chevron-right"></i>
                    </button>
                </div>
                
                <form method="POST" id="emailForm" style="display: none;">
                    <input type="hidden" name="action" value="send_reset">
                    <input type="hidden" name="method" value="email">
                    
                    <div class="form-group">
                        <label class="form-label">Email Address</label>
                        <div class="input-group">
                            <input type="email" name="identifier" class="form-input" placeholder="Enter your registered email" required>
                            <i class="bi bi-envelope input-icon"></i>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn-primary" id="emailSubmitBtn">
                        <i class="bi bi-send"></i>
                        <span class="btn-text">Send Reset Link</span>
                        <span class="spinner"></span>
                    </button>
                    
                    <button type="button" class="btn-secondary-gray mt-3" onclick="showMethodSelection()">
                        <i class="bi bi-arrow-left"></i> Choose Different Method
                    </button>
                </form>
                
                <form method="POST" id="smsForm" style="display: none;">
                    <input type="hidden" name="action" value="send_reset">
                    <input type="hidden" name="method" value="sms">
                    
                    <div class="form-group">
                        <label class="form-label">Phone Number</label>
                        <div class="input-group">
                            <input type="tel" name="identifier" class="form-input" placeholder="98XXXXXXXX" required pattern="[0-9]{10}" maxlength="10" title="Please enter a valid 10-digit mobile number">
                            <i class="bi bi-phone input-icon"></i>
                        </div>
                        <small class="form-hint">Enter the phone number linked to your account</small>
                    </div>
                    
                    <button type="submit" class="btn-primary" id="smsSubmitBtn">
                        <i class="bi bi-send"></i>
                        <span class="btn-text">Send OTP</span>
                        <span class="spinner"></span>
                    </button>
                    
                    <button type="button" class="btn-secondary-gray mt-3" onclick="showMethodSelection()">
                        <i class="bi bi-arrow-left"></i> Choose Different Method
                    </button>
                </form>
                
                <div class="auth-footer">
                    <p>Remember your password? <a href="login.php">Sign In</a></p>
                </div>
            <?php endif; ?>
            
            <div class="powered-by">Powered by <strong>MyMediQ HMIS</strong></div>
        </div>
    </div>

    <script>
        function selectMethod(method) {
            document.getElementById('methodSelection').style.display = 'none';
            if (method === 'email') {
                document.getElementById('emailForm').style.display = 'block';
                document.querySelector('#emailForm input[name="identifier"]').focus();
            } else {
                document.getElementById('smsForm').style.display = 'block';
                document.querySelector('#smsForm input[name="identifier"]').focus();
            }
        }
        
        function showMethodSelection() {
            document.getElementById('methodSelection').style.display = 'flex';
            document.getElementById('emailForm').style.display = 'none';
            document.getElementById('smsForm').style.display = 'none';
        }
        
        ['emailForm', 'smsForm', 'otpForm'].forEach(formId => {
            document.getElementById(formId)?.addEventListener('submit', function() {
                const btn = this.querySelector('button[type="submit"]');
                btn.classList.add('loading');
                btn.disabled = true;
            });
        });
        
        const otpInputs = document.querySelectorAll('.otp-input');
        const otpHidden = document.getElementById('otpHidden');
        
        otpInputs.forEach((input, index) => {
            input.addEventListener('input', function(e) {
                const value = e.target.value.replace(/\D/g, '');
                e.target.value = value;
                if (value) {
                    e.target.classList.add('filled');
                    if (index < otpInputs.length - 1) otpInputs[index + 1].focus();
                } else {
                    e.target.classList.remove('filled');
                }
                let otp = '';
                otpInputs.forEach(inp => otp += inp.value);
                otpHidden.value = otp;
            });
            
            input.addEventListener('keydown', function(e) {
                if (e.key === 'Backspace' && !e.target.value && index > 0) otpInputs[index - 1].focus();
            });
            
            input.addEventListener('paste', function(e) {
                e.preventDefault();
                const pastedData = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
                pastedData.split('').forEach((char, i) => {
                    if (otpInputs[i]) { otpInputs[i].value = char; otpInputs[i].classList.add('filled'); }
                });
                if (pastedData.length > 0) otpInputs[Math.min(pastedData.length, otpInputs.length - 1)].focus();
                otpHidden.value = pastedData;
            });
        });
        
        let countdown = 60;
        const timerText = document.getElementById('timerText');
        const countdownEl = document.getElementById('countdown');
        const resendBtn = document.getElementById('resendBtn');
        
        if (timerText && countdownEl) {
            const timer = setInterval(() => {
                countdown--;
                countdownEl.textContent = countdown;
                if (countdown <= 0) { clearInterval(timer); timerText.style.display = 'none'; resendBtn.style.display = 'inline-flex'; }
            }, 1000);
        }
        
        async function resendOTP() {
            resendBtn.disabled = true;
            resendBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Sending...';
            
            try {
                const formData = new FormData();
                formData.append('ajax', '1');
                formData.append('action', 'resend_otp');
                
                const response = await fetch('forgot-password.php', { method: 'POST', body: formData });
                const result = await response.json();
                
                if (result.success) {
                    countdown = 60;
                    timerText.style.display = 'inline';
                    resendBtn.style.display = 'none';
                    countdownEl.textContent = countdown;
                    
                    const timer = setInterval(() => {
                        countdown--;
                        countdownEl.textContent = countdown;
                        if (countdown <= 0) { clearInterval(timer); timerText.style.display = 'none'; resendBtn.style.display = 'inline-flex'; }
                    }, 1000);
                    
                    alert('OTP resent successfully!');
                } else {
                    alert(result.message || 'Failed to resend OTP');
                    resendBtn.disabled = false;
                    resendBtn.innerHTML = '<i class="bi bi-arrow-repeat"></i> Resend OTP';
                }
            } catch (err) {
                alert('Error resending OTP. Please try again.');
                resendBtn.disabled = false;
                resendBtn.innerHTML = '<i class="bi bi-arrow-repeat"></i> Resend OTP';
            }
        }
    </script>
</body>
</html>
