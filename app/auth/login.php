<?php
/**
 * Patient App - Login Page
 * Modern mobile-first login with API integration
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/settings_helper.php';

require_once __DIR__ . "/../includes/session-init.php";

// If already logged in, redirect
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

// Handle login POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($identifier) || empty($password)) {
        $error = 'Please enter phone number/email and password';
    } else {
        try {
            // Normalize phone number - strip country codes and non-numeric chars if it's a phone
            $normalizedPhone = $identifier;
            if (preg_match('/^[0-9+\s()-]+$/', $identifier)) {
                // Remove all non-numeric characters
                $normalizedPhone = preg_replace('/[^0-9]/', '', $identifier);
                // If it's longer than 10 digits, assume country code and take last 10
                if (strlen($normalizedPhone) > 10) {
                    $normalizedPhone = substr($normalizedPhone, -10);
                }
            }
            
            // Check users table with role-based authentication (supports phone, email, or username)
            // For phone, check both original and normalized versions, and with/without country code
            $stmt = $pdo->prepare("
                SELECT u.*, r.name as role_name, p.id as patient_db_id, p.patient_id as patient_code,
                       p.full_name as patient_name, p.first_name, p.last_name, p.phone as patient_phone
                FROM users u
                LEFT JOIN roles r ON u.role_id = r.id
                LEFT JOIN patients p ON u.patient_id = p.id
                WHERE (u.username = ? OR u.email = ? 
                       OR u.phone = ? OR u.phone = ? 
                       OR u.phone LIKE ? OR u.phone LIKE ?) 
                AND u.is_active = 1
                LIMIT 1
            ");
            $stmt->execute([
                $identifier, 
                $identifier, 
                $identifier, 
                $normalizedPhone, 
                '%' . $normalizedPhone, 
                '+977' . $normalizedPhone
            ]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($password, $user['password'])) {
                // Check if user has both patient record AND staff role
                $hasPatientRecord = !empty($user['patient_db_id']);
                $hasStaffRole = ($user['role_name'] !== 'patient' && !empty($user['role_name']));
                
                // If user has both roles, redirect to portal selection
                if ($hasPatientRecord && $hasStaffRole) {
                    $_SESSION['dual_role_user'] = $user;
                    header('Location: select-portal.php');
                    exit;
                }
                
                // Check if this is a patient role OR if user has patient record
                if ($user['role_name'] === 'patient' || $hasPatientRecord) {
                    // Patient login success
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['patient_id'] = $user['patient_db_id'];
                    $_SESSION['patient_code'] = $user['patient_code'];
                    
                    // Get patient name (full_name, or first_name + last_name)
                    $patientName = $user['patient_name'];
                    if (empty($patientName) && !empty($user['first_name'])) {
                        $patientName = trim($user['first_name'] . ' ' . ($user['last_name'] ?? ''));
                    }
                    $_SESSION['patient_name'] = $patientName ?: $user['full_name'] ?: 'Patient';
                    $_SESSION['patient_phone'] = $user['patient_phone'] ?? $user['phone'];
                    $_SESSION['user_role'] = 'patient';
                    $_SESSION['role_id'] = $user['role_id'];
                    
                    // Update last login
                    $updateStmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                    $updateStmt->execute([$user['id']]);
                    
                    // Redirect to dashboard
                    header('Location: ../patient/dashboard.php');
                    exit;
                } else {
                    // Non-patient role without patient record - redirect to web admin
                    $error = 'Please use the admin portal for staff login.';
                }
            } else {
                $error = 'Invalid phone number/email or password.';
            }
        } catch (PDOException $e) {
            $error = 'Login failed. Please try again.';
            error_log('Patient login error: ' . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<?php $pageTitle = "Sign In - " . $hospitalDisplayName; include __DIR__ . '/../includes/auth-header.php'; ?>
<body>
    <div class="auth-page">
        <!-- Top Section -->
        <div class="auth-top">
            <a href="welcome.php" class="back-btn">
                <i class="bi bi-arrow-left"></i>
            </a>
            
            <div class="auth-illustration compact">
                <div class="hospital-logo small">
                    <?php if ($hospitalLogo && file_exists(__DIR__ . '/../../' . $hospitalLogo)): ?>
                        <img src="../../<?= htmlspecialchars($hospitalLogo) ?>" alt="<?= htmlspecialchars($hospitalDisplayName) ?>">
                    <?php else: ?>
                        <i class="bi bi-hospital"></i>
                    <?php endif; ?>
                </div>
                <h1>Welcome Back!</h1>
                <p>Sign in to <?= htmlspecialchars($hospitalDisplayName) ?></p>
            </div>
        </div>
        
        <!-- Form Section -->
        <div class="auth-form-section">
            <?php if ($error): ?>
                <div class="auth-alert error">
                    <i class="bi bi-exclamation-circle"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>
            
            <div id="clientError" class="auth-alert error" style="display: none;">
                <i class="bi bi-exclamation-circle"></i>
                <span id="errorMessage"></span>
            </div>
            
            <form method="POST" id="loginForm">
                <div class="form-group">
                    <label class="form-label">Phone Number / Email</label>
                    <div class="input-group">
                        <input type="text" name="identifier" id="identifier" class="form-input" 
                               placeholder="Enter phone number or email" required autocomplete="username">
                        <i class="bi bi-person icon"></i>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <div class="input-group">
                        <input type="password" name="password" id="password" class="form-input" 
                               placeholder="Enter your password" required autocomplete="current-password">
                        <i class="bi bi-lock icon"></i>
                        <button type="button" class="toggle-btn" onclick="togglePassword()">
                            <i class="bi bi-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                </div>
                
                <div class="forgot-row">
                    <a href="forgot-password.php">Forgot Password?</a>
                </div>
                
                <button type="submit" class="btn-primary" id="submitBtn">
                    <span>Sign In</span>
                    <i class="bi bi-arrow-right"></i>
                </button>
            </form>
            
            <div class="divider" id="biometricSection">or continue with</div>
            
            <div class="biometric-options" id="biometricOptions">
                <button type="button" class="biometric-btn" id="fingerprintBtn" title="Fingerprint Login">
                    <i class="bi bi-fingerprint"></i>
                    <span>Fingerprint</span>
                </button>
                
                <button type="button" class="biometric-btn" id="faceIdBtn" title="Face ID Login">
                    <i class="bi bi-person-bounding-box"></i>
                    <span>Face ID</span>
                </button>
            </div>
            
            <div class="auth-footer">
                <p>Don't have an account? <a href="signup.php">Sign Up</a></p>
            </div>
            
            <div class="powered-by">
                Powered by <strong>MyMediQ HMIS</strong>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            const icon = document.getElementById('toggleIcon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('bi-eye', 'bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('bi-eye-slash', 'bi-eye');
            }
        }

        function showError(message) {
            const errorDiv = document.getElementById('clientError');
            document.getElementById('errorMessage').textContent = message;
            errorDiv.style.display = 'flex';
        }
        
        function showSuccess(message) {
            const errorDiv = document.getElementById('clientError');
            errorDiv.classList.remove('error');
            errorDiv.classList.add('success');
            document.getElementById('errorMessage').textContent = message;
            errorDiv.style.display = 'flex';
        }

        document.getElementById('loginForm').addEventListener('submit', function() {
            const btn = document.getElementById('submitBtn');
            btn.disabled = true;
            btn.innerHTML = '<span>Signing In...</span><i class="bi bi-hourglass-split"></i>';
        });

        // Biometric Setup - Now with Native Capacitor support
        async function setupBiometric() {
            const section = document.getElementById('biometricSection');
            const options = document.getElementById('biometricOptions');
            const fingerprintBtn = document.getElementById('fingerprintBtn');
            const faceIdBtn = document.getElementById('faceIdBtn');
            
            // Check for Native Capacitor biometric support first
            if (typeof MyMediqNative !== 'undefined' && MyMediqNative.isNative) {
                const biometricCheck = await MyMediqNative.biometric.isAvailable();
                console.log('[Biometric] Native check:', biometricCheck);
                
                if (biometricCheck.available) {
                    // Check if we have stored credentials
                    const savedUser = await MyMediqNative.preferences.get('biometric_user');
                    
                    // Show biometric based on type
                    const type = biometricCheck.biometryType.toLowerCase();
                    
                    if (type.includes('face')) {
                        faceIdBtn.style.display = 'flex';
                        fingerprintBtn.style.display = 'none';
                        faceIdBtn.querySelector('span').textContent = type.includes('ios') ? 'Face ID' : 'Face Unlock';
                        
                        // Update button title based on credential status
                        if (!savedUser) {
                            faceIdBtn.title = 'Sign in with password first to enable Face ID';
                            faceIdBtn.style.opacity = '0.6';
                        }
                    } else if (type.includes('fingerprint') || type.includes('touch')) {
                        fingerprintBtn.style.display = 'flex';
                        faceIdBtn.style.display = 'none';
                        fingerprintBtn.querySelector('span').textContent = 'Fingerprint';
                        
                        if (!savedUser) {
                            fingerprintBtn.title = 'Sign in with password first to enable Fingerprint';
                            fingerprintBtn.style.opacity = '0.6';
                        }
                    } else {
                        // Show both if type unknown
                        faceIdBtn.style.display = 'flex';
                        fingerprintBtn.style.display = 'flex';
                        
                        if (!savedUser) {
                            faceIdBtn.style.opacity = '0.6';
                            fingerprintBtn.style.opacity = '0.6';
                        }
                    }
                    return;
                } else {
                    // Biometric not available - hide section
                    section.style.display = 'none';
                    options.style.display = 'none';
                    return;
                }
            }
            
            // Web fallback - Check for WebAuthn/Credential API support
            if (!('credentials' in navigator) || !('PublicKeyCredential' in window)) {
                section.style.display = 'none';
                options.style.display = 'none';
                return;
            }

            try {
                const available = await PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable();
                if (!available) {
                    section.style.display = 'none';
                    options.style.display = 'none';
                    return;
                }
                
                // Detect device type for optimal UX
                const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent);
                const isMac = /Macintosh/.test(navigator.userAgent);
                const isAndroid = /Android/.test(navigator.userAgent);
                
                if (isIOS || isMac) {
                    faceIdBtn.querySelector('span').textContent = 'Face ID';
                    fingerprintBtn.querySelector('span').textContent = 'Touch ID';
                } else if (isAndroid) {
                    faceIdBtn.querySelector('span').textContent = 'Face Unlock';
                    fingerprintBtn.querySelector('span').textContent = 'Fingerprint';
                }
                
            } catch (e) {
                section.style.display = 'none';
                options.style.display = 'none';
            }
        }

        async function biometricLogin(type) {
            const btn = type === 'face' ? document.getElementById('faceIdBtn') : document.getElementById('fingerprintBtn');
            const originalContent = btn.innerHTML;
            
            try {
                // Check if credentials are saved
                const savedUser = await MyMediqNative.preferences.get('biometric_user');
                if (!savedUser) {
                    showError('Please sign in with password first to enable biometric login.');
                    return;
                }
                
                // Show loading state
                btn.innerHTML = `<i class="bi bi-hourglass-split"></i><span>Verifying...</span>`;
                btn.disabled = true;
                
                // Native Capacitor biometric authentication
                if (typeof MyMediqNative !== 'undefined' && MyMediqNative.isNative) {
                    const authResult = await MyMediqNative.biometric.authenticate('Login to <?= htmlspecialchars($hospitalDisplayName) ?>');
                    
                    if (authResult.success) {
                        // Get stored credentials
                        const savedUser = await MyMediqNative.preferences.get('biometric_user');
                        const savedPass = await MyMediqNative.preferences.get('biometric_pass');
                        
                        if (savedUser && savedPass) {
                            document.getElementById('identifier').value = savedUser;
                            document.getElementById('password').value = savedPass;
                            document.getElementById('loginForm').submit();
                            return;
                        } else {
                            showError('No saved credentials found. Please login with password to enable biometric.');
                        }
                    } else {
                        showError(authResult.error || 'Biometric authentication failed.');
                    }
                    btn.innerHTML = originalContent;
                    btn.disabled = false;
                    return;
                }
                
                // Web fallback - credential API
                const cred = await navigator.credentials.get({ 
                    password: true, 
                    mediation: 'required' 
                });
                
                if (cred) {
                    document.getElementById('identifier').value = cred.id;
                    document.getElementById('password').value = cred.password;
                    document.getElementById('loginForm').submit();
                } else {
                    showError('No saved credentials found. Please login with password first.');
                    btn.innerHTML = originalContent;
                    btn.disabled = false;
                }
            } catch (e) {
                if (e.name === 'NotAllowedError') {
                    showError('Biometric authentication was cancelled.');
                } else {
                    showError('Biometric login unavailable. Please use password.');
                }
                btn.innerHTML = originalContent;
                btn.disabled = false;
            }
        }
        
        // Save credentials after successful login for biometric
        async function saveCredentialsForBiometric() {
            if (typeof MyMediqNative === 'undefined') return;
            
            const identifier = document.getElementById('identifier').value;
            const password = document.getElementById('password').value;
            
            if (!identifier || !password) return;
            
            // Check if biometric is available
            const biometricCheck = await MyMediqNative.biometric.isAvailable();
            if (!biometricCheck.available) return;
            
            // Ask user if they want to enable biometric login
            const existingUser = await MyMediqNative.preferences.get('biometric_user');
            if (existingUser === identifier) return; // Already saved
            
            const confirm = await MyMediqNative.dialog.confirm({
                title: 'Enable Biometric Login?',
                message: 'Would you like to use fingerprint or face recognition to login next time?',
                okButtonTitle: 'Enable',
                cancelButtonTitle: 'Not Now'
            });
            
            if (confirm.value) {
                await MyMediqNative.preferences.set('biometric_user', identifier);
                await MyMediqNative.preferences.set('biometric_pass', password);
                
                // Show notification
                await MyMediqNative.notifications.show({
                    title: 'Biometric Enabled',
                    body: 'You can now use biometric authentication to login.'
                });
            }
        }
        
        // Intercept form submit to save credentials
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            // This runs before the form submits - save credentials in case login succeeds
            // The credentials will only be useful if login is successful
            setTimeout(() => saveCredentialsForBiometric(), 100);
        });

        document.addEventListener('DOMContentLoaded', function() {
            setupBiometric();
            
            document.getElementById('fingerprintBtn').addEventListener('click', () => biometricLogin('fingerprint'));
            document.getElementById('faceIdBtn').addEventListener('click', () => biometricLogin('face'));
            
            // Validate phone number input - only allow 10 digits
            const identifierInput = document.getElementById('identifier');
            identifierInput.addEventListener('input', function(e) {
                let value = e.target.value;
                // If value starts with digits and is being typed as phone number
                if (/^[0-9]/.test(value)) {
                    // Remove all non-numeric characters
                    value = value.replace(/[^0-9]/g, '');
                    // Limit to 10 digits
                    if (value.length > 10) {
                        value = value.substring(0, 10);
                    }
                    e.target.value = value;
                }
            });
        });
    </script>
    
    <?php $showPoweredBy = false; include __DIR__ . '/../includes/auth-footer.php'; ?>
</body>
</html>