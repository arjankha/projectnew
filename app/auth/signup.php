<?php
/**
 * Patient App - Signup Page
 * Mobile-first PWA registration for new patients
 * With SMS OTP phone verification
 */
require_once __DIR__ . "/../includes/session-init.php";
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/settings_helper.php';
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
$patientPrefix = getSetting('patient_prefix', 'PAT');

$error = '';
$success = '';
$step = isset($_POST['step']) ? (int)$_POST['step'] : 1;
$phoneVerified = isset($_SESSION['signup_phone_verified']) && $_SESSION['signup_phone_verified'] === true;

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';
    
    // Send OTP for phone verification
    if ($action === 'send_otp') {
        $phone = trim($_POST['phone'] ?? '');
        
        if (empty($phone)) {
            echo json_encode(['success' => false, 'message' => 'Please enter your phone number.']);
            exit;
        }
        
        // Normalize phone number
        $phone = preg_replace('/\s+/', '', $phone);
        if (!str_starts_with($phone, '+977') && !str_starts_with($phone, '977')) {
            $phone = '+977' . ltrim($phone, '0');
        } elseif (str_starts_with($phone, '977')) {
            $phone = '+' . $phone;
        }
        
        // Rate limiting
        $lastSent = $_SESSION['signup_otp_sent_at'] ?? 0;
        if (time() - $lastSent < 60) {
            $remaining = 60 - (time() - $lastSent);
            echo json_encode(['success' => false, 'message' => "Please wait {$remaining} seconds before resending."]);
            exit;
        }
        
        // Check if phone already registered
        $phoneVariants = [$phone, ltrim($phone, '+'), substr($phone, 4), substr($phone, 1)];
        $stmt = $pdo->prepare("SELECT id FROM users WHERE phone = ? OR phone = ? OR phone = ? OR phone = ? OR username = ? OR username = ? OR username = ? OR username = ?");
        $stmt->execute(array_merge($phoneVariants, $phoneVariants));
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Phone number already registered. Please login instead.']);
            exit;
        }
        
        // Generate OTP
        $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        
        // Store OTP in session
        $_SESSION['signup_phone'] = $phone;
        $_SESSION['signup_otp'] = $otp;
        $_SESSION['signup_otp_expires'] = time() + 600; // 10 minutes
        $_SESSION['signup_otp_sent_at'] = time();
        
        // Send OTP via SMS
        $result = sendSMSFromTemplate($phone, 'registration_otp', [
            'otp' => $otp,
            'minutes' => '10',
            'hospital' => $hospitalName
        ], 'otp', ['force_direct' => true]);
        
        if ($result['success']) {
            $maskedPhone = substr($phone, 0, 7) . '****' . substr($phone, -2);
            echo json_encode(['success' => true, 'message' => "OTP sent to $maskedPhone"]);
        } else {
            // Clear session on failure
            unset($_SESSION['signup_phone'], $_SESSION['signup_otp'], $_SESSION['signup_otp_expires']);
            echo json_encode(['success' => false, 'message' => $result['message'] ?? 'Failed to send OTP. Please try again.']);
        }
        exit;
    }
    
    // Verify OTP
    if ($action === 'verify_otp') {
        $otp = trim($_POST['otp'] ?? '');
        
        if (empty($otp) || strlen($otp) !== 6) {
            echo json_encode(['success' => false, 'message' => 'Please enter the 6-digit OTP.']);
            exit;
        }
        
        if (empty($_SESSION['signup_otp']) || empty($_SESSION['signup_phone'])) {
            echo json_encode(['success' => false, 'message' => 'Session expired. Please request a new OTP.']);
            exit;
        }
        
        if (time() > $_SESSION['signup_otp_expires']) {
            echo json_encode(['success' => false, 'message' => 'OTP has expired. Please request a new one.']);
            exit;
        }
        
        if ($otp !== $_SESSION['signup_otp']) {
            echo json_encode(['success' => false, 'message' => 'Invalid OTP. Please try again.']);
            exit;
        }
        
        // OTP verified
        $_SESSION['signup_phone_verified'] = true;
        unset($_SESSION['signup_otp'], $_SESSION['signup_otp_expires'], $_SESSION['signup_otp_sent_at']);
        
        echo json_encode(['success' => true, 'message' => 'Phone verified successfully!']);
        exit;
    }
    
    // Resend OTP
    if ($action === 'resend_otp') {
        $phone = $_SESSION['signup_phone'] ?? '';
        
        if (empty($phone)) {
            echo json_encode(['success' => false, 'message' => 'Session expired. Please start over.']);
            exit;
        }
        
        $lastSent = $_SESSION['signup_otp_sent_at'] ?? 0;
        if (time() - $lastSent < 60) {
            $remaining = 60 - (time() - $lastSent);
            echo json_encode(['success' => false, 'message' => "Please wait {$remaining} seconds before resending."]);
            exit;
        }
        
        $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $_SESSION['signup_otp'] = $otp;
        $_SESSION['signup_otp_expires'] = time() + 600;
        $_SESSION['signup_otp_sent_at'] = time();
        
        $result = sendSMSFromTemplate($phone, 'registration_otp', [
            'otp' => $otp,
            'minutes' => '10',
            'hospital' => $hospitalName
        ], 'otp', ['force_direct' => true]);
        
        if ($result['success']) {
            echo json_encode(['success' => true, 'message' => 'OTP resent successfully!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to resend OTP. Please try again.']);
        }
        exit;
    }
    
    exit;
}

// Handle signup
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'signup') {
        $firstName = trim($_POST['first_name'] ?? '');
        $middleName = trim($_POST['middle_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $phone = $_SESSION['signup_phone'] ?? trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? ''); // Email is now optional
        $dob = $_POST['dob'] ?? '';
        $gender = $_POST['gender'] ?? '';
        $address = trim($_POST['address'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        // Check if phone was verified
        if (!isset($_SESSION['signup_phone_verified']) || $_SESSION['signup_phone_verified'] !== true) {
            $error = 'Please verify your phone number first.';
            $step = 1;
        } elseif (empty($firstName) || empty($lastName) || empty($phone) || empty($password)) {
            $error = 'Please fill in all required fields';
            $step = 2;
        } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address';
            $step = 2;
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters';
            $step = 2;
        } elseif ($password !== $confirmPassword) {
            $error = 'Passwords do not match';
            $step = 2;
        } else {
            try {
                // Check if phone already exists in users table
                $phoneVariants = [$phone, ltrim($phone, '+'), substr($phone, 4), substr($phone, 1)];
                $placeholders = implode(',', array_fill(0, count($phoneVariants) * 2, '?'));
                $stmt = $pdo->prepare("SELECT id FROM users WHERE phone IN (" . implode(',', array_fill(0, count($phoneVariants), '?')) . ") OR username IN (" . implode(',', array_fill(0, count($phoneVariants), '?')) . ")");
                $stmt->execute(array_merge($phoneVariants, $phoneVariants));
                if ($stmt->fetch()) {
                    $error = 'Phone number already registered. Please login instead.';
                    $step = 1;
                }
                
                // Check if email already exists in users table (only if email provided)
                if (!$error && !empty($email)) {
                    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                    $stmt->execute([$email]);
                    if ($stmt->fetch()) {
                        $error = 'Email address already registered. Please login or use a different email.';
                        $step = 2;
                    }
                }
                
                // Check if patient record already exists (registered via web/reception but no user account)
                $existingPatient = null;
                if (!$error) {
                    // Check for patient by phone
                    $patientByPhone = null;
                    if (!empty($phone)) {
                        $stmt = $pdo->prepare("
                            SELECT p.id, p.patient_id, p.first_name, p.middle_name, p.last_name, p.full_name, 
                                   p.phone, p.email, p.date_of_birth, p.gender, p.address
                            FROM patients p
                            LEFT JOIN users u ON u.patient_id = p.id
                            WHERE p.phone = ? AND u.id IS NULL
                            LIMIT 1
                        ");
                        $stmt->execute([$phone]);
                        $patientByPhone = $stmt->fetch(PDO::FETCH_ASSOC);
                    }
                    
                    // Check for patient by email
                    $patientByEmail = null;
                    if (!empty($email)) {
                        $stmt = $pdo->prepare("
                            SELECT p.id, p.patient_id, p.first_name, p.middle_name, p.last_name, p.full_name, 
                                   p.phone, p.email, p.date_of_birth, p.gender, p.address
                            FROM patients p
                            LEFT JOIN users u ON u.patient_id = p.id
                            WHERE p.email = ? AND u.id IS NULL
                            LIMIT 1
                        ");
                        $stmt->execute([$email]);
                        $patientByEmail = $stmt->fetch(PDO::FETCH_ASSOC);
                    }
                    
                    // Determine result based on matches
                    if ($patientByPhone && $patientByEmail) {
                        if ($patientByPhone['id'] === $patientByEmail['id']) {
                            $existingPatient = $patientByPhone;
                        } else {
                            $error = 'This email belongs to a different patient record. Please use the email registered with your phone number.';
                            $step = 1;
                        }
                    } elseif ($patientByPhone && !$patientByEmail) {
                        // Check if email belongs to another patient
                        $stmt = $pdo->prepare("SELECT id FROM patients WHERE email = ? AND id != ?");
                        $stmt->execute([$email, $patientByPhone['id']]);
                        if ($stmt->fetch()) {
                            $error = 'This email is already registered with another patient. Please use a different email.';
                            $step = 1;
                        } else {
                            $existingPatient = $patientByPhone;
                        }
                    } elseif (!$patientByPhone && $patientByEmail) {
                        // Check if phone belongs to another patient
                        $stmt = $pdo->prepare("SELECT id FROM patients WHERE phone = ? AND id != ?");
                        $stmt->execute([$phone, $patientByEmail['id']]);
                        if ($stmt->fetch()) {
                            $error = 'This phone number is already registered with another patient. Please use a different phone.';
                            $step = 1;
                        } else {
                            $existingPatient = $patientByEmail;
                        }
                    }
                }
                
                if (!$error) {
                    // Start transaction
                    $pdo->beginTransaction();
                    
                    // Hash password
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    
                    if ($existingPatient) {
                        // Use existing patient record - just create user account
                        $patientDbId = $existingPatient['id'];
                        $patientCode = $existingPatient['patient_id'];
                        $fullName = $existingPatient['full_name'];
                        
                        // Update patient email/phone if provided differently
                        $updateEmail = $email ?: $existingPatient['email'];
                        $updatePhone = $phone ?: $existingPatient['phone'];
                        $stmt = $pdo->prepare("UPDATE patients SET email = ?, phone = ? WHERE id = ?");
                        $stmt->execute([$updateEmail, $updatePhone, $patientDbId]);
                    } else {
                        // Create new patient record
                        // Generate patient ID using same logic as main system
                        $prefix_stmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'patient_prefix'");
                        $patient_prefix = $prefix_stmt->fetchColumn() ?: $patientPrefix;
                        
                        $length_stmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'patient_number_length'");
                        $number_length = (int)$length_stmt->fetchColumn() ?: 6;
                        
                        // Get the last patient ID with this prefix
                        $stmt = $pdo->prepare("SELECT patient_id FROM patients WHERE patient_id LIKE ? ORDER BY id DESC LIMIT 1");
                        $stmt->execute([$patient_prefix . '%']);
                        $last_id = $stmt->fetchColumn();
                        
                        if ($last_id) {
                            $num_part = preg_replace('/[^0-9]/', '', substr($last_id, strlen($patient_prefix)));
                            $num = (int)$num_part + 1;
                        } else {
                            $num = 1;
                        }
                        
                        $patientCode = $patient_prefix . str_pad($num, $number_length, '0', STR_PAD_LEFT);
                        $fullName = trim($firstName . ' ' . $middleName . ' ' . $lastName);
                        
                        // Insert into patients table
                        $stmt = $pdo->prepare("
                            INSERT INTO patients (patient_id, first_name, middle_name, last_name, full_name, 
                                                phone, email, date_of_birth, gender, address, status, created_at)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())
                        ");
                        $stmt->execute([$patientCode, $firstName, $middleName, $lastName, $fullName,
                                       $phone, $email, $dob ?: null, $gender, $address]);
                        $patientDbId = $pdo->lastInsertId();
                    }
                    
                    // Get patient role ID
                    $roleStmt = $pdo->query("SELECT id FROM roles WHERE name = 'patient' LIMIT 1");
                    $patientRoleId = $roleStmt->fetchColumn();
                    
                    // If patient role doesn't exist, create it
                    if (!$patientRoleId) {
                        $pdo->exec("INSERT INTO roles (name, display_name, description) VALUES ('patient', 'Patient', 'Patient portal users')");
                        $patientRoleId = $pdo->lastInsertId();
                    }
                    
                    // Create user account with patient role
                    $stmt = $pdo->prepare("
                        INSERT INTO users (username, email, password, full_name, phone, role_id, patient_id, is_active, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, 1, NOW())
                    ");
                    $stmt->execute([$phone, $email, $hashedPassword, $fullName, $phone, $patientRoleId, $patientDbId]);
                    $userId = $pdo->lastInsertId();
                    
                    $pdo->commit();
                    
                    // Send SMS welcome notification
                    require_once __DIR__ . '/../../includes/sms_helper.php';
                    if (isSMSEnabled() && !empty($phone)) {
                        $welcomeMsg = "Welcome to " . getSetting('hospital_name', 'Hospital') . "! Your patient account has been created successfully. Patient ID: $patientCode. Download our app for easy access to your health records.";
                        sendSMS($phone, $welcomeMsg, 'registration');
                    }
                    
                    // Auto login with role-based session
                    $_SESSION['user_id'] = $userId;
                    $_SESSION['patient_id'] = $patientDbId;
                    $_SESSION['patient_code'] = $patientCode;
                    $_SESSION['patient_name'] = $fullName;
                    $_SESSION['patient_phone'] = $phone;
                    $_SESSION['user_role'] = 'patient';
                    $_SESSION['role_id'] = $patientRoleId;
                    
                    // Clear signup session data
                    unset($_SESSION['signup_phone'], $_SESSION['signup_phone_verified']);
                    
                    header('Location: ../patient/dashboard.php?welcome=1');
                    exit;
                } // end if (!$error)
            } catch (Exception $e) {
                // Rollback transaction on error
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = 'Registration failed. Please try again.';
                error_log("Patient registration error: " . $e->getMessage());
            }
        }
    }
}

// Calculate initial step based on phone verification
$initialStep = ($phoneVerified) ? 2 : 1;
if (isset($step) && $step > 0) {
    $initialStep = $step;
}
?>
<!DOCTYPE html>
<html lang="en">
<?php $pageTitle = "Sign Up - " . $hospitalDisplayName; include __DIR__ . '/../includes/auth-header.php'; ?>
<body>
    <div class="auth-page">
        <!-- Top Section -->
        <div class="auth-top">
            <a href="login.php" class="back-btn">
                <i class="bi bi-arrow-left"></i>
            </a>
            
            <div class="auth-illustration compact">
                <div class="hospital-logo small">
                    <?php if ($hospitalLogo && file_exists(__DIR__ . '/../../' . $hospitalLogo)): ?>
                        <img src="../../<?php echo htmlspecialchars($hospitalLogo); ?>" alt="<?php echo htmlspecialchars($hospitalDisplayName); ?>">
                    <?php else: ?>
                        <i class="bi bi-hospital"></i>
                    <?php endif; ?>
                </div>
                <h1>Create Account</h1>
                <p>Join <?php echo htmlspecialchars($hospitalDisplayName); ?></p>
            </div>
            
            <div class="progress-steps">
                <div class="step-dot <?php echo $initialStep >= 1 ? 'active' : ''; ?> <?php echo $initialStep > 1 ? 'completed' : ''; ?>"></div>
                <div class="step-dot <?php echo $initialStep >= 2 ? 'active' : ''; ?> <?php echo $initialStep > 2 ? 'completed' : ''; ?>"></div>
                <div class="step-dot <?php echo $initialStep >= 3 ? 'active' : ''; ?> <?php echo $initialStep > 3 ? 'completed' : ''; ?>"></div>
                <div class="step-dot <?php echo $initialStep >= 4 ? 'active' : ''; ?>"></div>
            </div>
        </div>
        
        <!-- Form Section -->
        <div class="auth-form-section">
            <?php if ($error): ?>
                <div class="auth-alert error">
                    <i class="bi bi-exclamation-circle"></i>
                    <span><?php echo $error; ?></span>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="auth-alert success">
                    <i class="bi bi-check-circle"></i>
                    <span><?php echo htmlspecialchars($success); ?></span>
                </div>
            <?php endif; ?>
            
            <form method="POST" id="signupForm">
                <input type="hidden" name="action" value="signup">
                <input type="hidden" name="step" id="stepInput" value="<?php echo $initialStep; ?>">
                
                <!-- Step 1: Phone Verification -->
                <div class="step-content <?php echo $initialStep == 1 ? 'active' : ''; ?>" id="step1">
                    <div class="step-title">
                        <i class="bi bi-phone"></i>
                        <span>Verify Phone Number</span>
                    </div>
                    
                    <div id="phoneEntry">
                        <div class="form-group">
                            <label class="form-label">Phone Number <span class="required">*</span></label>
                            <input type="tel" class="form-input" name="phone" id="phoneInput" placeholder="Enter phone number" inputmode="tel"
                                   value="<?php echo isset($_SESSION['signup_phone']) ? htmlspecialchars($_SESSION['signup_phone']) : ''; ?>"
                                   pattern="[0-9]{10}" maxlength="10" title="Please enter a valid 10-digit mobile number"
                                   <?php echo $phoneVerified ? 'readonly' : ''; ?>>
                            <p class="form-hint">We'll send you a 6-digit OTP to verify</p>
                        </div>
                        
                        <?php if (!$phoneVerified): ?>
                        <button type="button" class="btn btn-primary" id="sendOtpBtn" onclick="sendOTP()" style="width: 100%;">
                            <i class="bi bi-send"></i> Send OTP
                        </button>
                        <?php endif; ?>
                    </div>
                    
                    <!-- OTP Verification Section -->
                    <div id="otpSection" style="display: <?php echo ($phoneVerified || isset($_SESSION['signup_otp'])) ? 'block' : 'none'; ?>;">
                        <?php if ($phoneVerified): ?>
                            <div class="auth-alert success" style="margin-bottom: 16px;">
                                <i class="bi bi-check-circle"></i>
                                <span>Phone number verified!</span>
                            </div>
                            <button type="button" class="btn btn-next" onclick="nextStep(2)" style="width: 100%;">
                                Continue <i class="bi bi-arrow-right"></i>
                            </button>
                        <?php else: ?>
                            <div class="otp-sent-message" id="otpSentMessage" style="margin: 16px 0; padding: 12px; background: #f0f9ff; border-radius: 8px; text-align: center;">
                                <i class="bi bi-envelope-check" style="color: #0f477c; font-size: 24px;"></i>
                                <p style="margin: 8px 0 0; font-size: 14px; color: #333;">OTP sent to your phone</p>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Enter OTP <span class="required">*</span></label>
                                <div class="otp-input-container" style="display: flex; gap: 8px; justify-content: center;">
                                    <input type="text" class="form-input otp-digit" maxlength="1" inputmode="numeric" pattern="[0-9]" style="width: 48px; height: 48px; text-align: center; font-size: 20px; font-weight: 600;">
                                    <input type="text" class="form-input otp-digit" maxlength="1" inputmode="numeric" pattern="[0-9]" style="width: 48px; height: 48px; text-align: center; font-size: 20px; font-weight: 600;">
                                    <input type="text" class="form-input otp-digit" maxlength="1" inputmode="numeric" pattern="[0-9]" style="width: 48px; height: 48px; text-align: center; font-size: 20px; font-weight: 600;">
                                    <input type="text" class="form-input otp-digit" maxlength="1" inputmode="numeric" pattern="[0-9]" style="width: 48px; height: 48px; text-align: center; font-size: 20px; font-weight: 600;">
                                    <input type="text" class="form-input otp-digit" maxlength="1" inputmode="numeric" pattern="[0-9]" style="width: 48px; height: 48px; text-align: center; font-size: 20px; font-weight: 600;">
                                    <input type="text" class="form-input otp-digit" maxlength="1" inputmode="numeric" pattern="[0-9]" style="width: 48px; height: 48px; text-align: center; font-size: 20px; font-weight: 600;">
                                </div>
                                <input type="hidden" name="otp" id="otpHidden">
                            </div>
                            
                            <button type="button" class="btn btn-primary" id="verifyOtpBtn" onclick="verifyOTP()" style="width: 100%; margin-bottom: 12px;">
                                <i class="bi bi-shield-check"></i> Verify OTP
                            </button>
                            
                            <div class="resend-section" style="text-align: center;">
                                <p style="font-size: 13px; color: var(--text-muted);">
                                    Didn't receive the code? 
                                    <button type="button" class="btn-link" id="resendBtn" onclick="resendOTP()" style="background: none; border: none; color: var(--primary); cursor: pointer; font-weight: 600; padding: 0;">
                                        Resend OTP
                                    </button>
                                    <span id="resendTimer" style="display: none;"></span>
                                </p>
                                <button type="button" class="btn-link" onclick="changePhone()" style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: 13px; margin-top: 8px;">
                                    <i class="bi bi-pencil"></i> Change phone number
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Step 2: Password & Email -->
                <div class="step-content <?php echo $initialStep == 2 ? 'active' : ''; ?>" id="step2">
                    <div class="step-title">
                        <i class="bi bi-shield-lock"></i>
                        <span>Account Security</span>
                    </div>
                    
                    <div class="verified-phone-badge" style="display: flex; align-items: center; gap: 8px; padding: 12px; background: #ecfdf5; border-radius: 8px; margin-bottom: 16px;">
                        <i class="bi bi-check-circle-fill" style="color: #10b981;"></i>
                        <span style="font-size: 14px; color: #065f46;">Phone: <strong id="verifiedPhoneDisplay"><?php echo isset($_SESSION['signup_phone']) ? htmlspecialchars($_SESSION['signup_phone']) : ''; ?></strong></span>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Email Address <span style="color: var(--text-muted); font-weight: normal;">(Optional)</span></label>
                        <input type="email" class="form-input" name="email" placeholder="Enter email address" inputmode="email">
                        <p class="form-hint">For password recovery & notifications</p>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Password <span class="required">*</span></label>
                        <input type="password" class="form-input" name="password" id="password" required 
                               placeholder="Create a password" minlength="6" oninput="checkPasswordStrength(this.value)">
                        <div class="password-strength">
                            <div class="strength-bar" id="str1"></div>
                            <div class="strength-bar" id="str2"></div>
                            <div class="strength-bar" id="str3"></div>
                            <div class="strength-bar" id="str4"></div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Confirm Password <span class="required">*</span></label>
                        <input type="password" class="form-input" name="confirm_password" required placeholder="Confirm your password">
                    </div>
                    
                    <button type="button" class="btn btn-next" onclick="nextStep(3)" style="width: 100%;">
                        Continue <i class="bi bi-arrow-right"></i>
                    </button>
                </div>
                
                <!-- Step 3: Personal Info -->
                <div class="step-content <?php echo $initialStep == 3 ? 'active' : ''; ?>" id="step3">
                    <div class="step-title">
                        <i class="bi bi-person"></i>
                        <span>Personal Information</span>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">First Name <span class="required">*</span></label>
                        <input type="text" class="form-input" name="first_name" required placeholder="Enter first name">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Middle Name</label>
                        <input type="text" class="form-input" name="middle_name" placeholder="Enter middle name (optional)">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Last Name <span class="required">*</span></label>
                        <input type="text" class="form-input" name="last_name" required placeholder="Enter last name">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Gender</label>
                        <div class="gender-options">
                            <label class="gender-option">
                                <input type="radio" name="gender" value="male">
                                <i class="bi bi-gender-male" style="color: #3b82f6;"></i>
                                <span>Male</span>
                            </label>
                            <label class="gender-option">
                                <input type="radio" name="gender" value="female">
                                <i class="bi bi-gender-female" style="color: #ec4899;"></i>
                                <span>Female</span>
                            </label>
                            <label class="gender-option">
                                <input type="radio" name="gender" value="other">
                                <i class="bi bi-gender-ambiguous" style="color: #64748b;"></i>
                                <span>Other</span>
                            </label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <div class="dob-age-header">
                            <label class="form-label" style="margin-bottom: 0;">Age / Date of Birth</label>
                            <div class="switch-toggle">
                                <span class="switch-label active" id="ageLabel">Age</span>
                                <label class="switch">
                                    <input type="checkbox" id="dobAgeSwitch" onchange="toggleDobAge()">
                                    <span class="slider"></span>
                                </label>
                                <span class="switch-label" id="dobLabel">DOB</span>
                            </div>
                        </div>
                        <div id="ageField">
                            <div class="age-input-group">
                                <input type="number" class="form-input" name="age" id="ageInput" min="0" max="150" placeholder="Enter age">
                                <span class="age-suffix">years</span>
                            </div>
                        </div>
                        <div id="dobField" style="display: none;">
                            <input type="date" class="form-input" name="dob" id="dobInput" max="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Address</label>
                        <input type="text" class="form-input" name="address" placeholder="Enter your address">
                    </div>
                    
                    <div class="btn-row">
                        <button type="button" class="btn btn-back" onclick="prevStep(2)">
                            <i class="bi bi-arrow-left"></i> Back
                        </button>
                        <button type="button" class="btn btn-next" onclick="nextStep(4)">
                            Continue <i class="bi bi-arrow-right"></i>
                        </button>
                    </div>
                </div>
                
                <!-- Step 4: Review & Submit -->
                <div class="step-content <?php echo $initialStep == 4 ? 'active' : ''; ?>" id="step4">
                    <div class="step-title">
                        <i class="bi bi-check-circle"></i>
                        <span>Review & Submit</span>
                    </div>
                    
                    <div class="review-box">
                        <div id="reviewData"></div>
                    </div>
                    
                    <div class="terms-check">
                        <input type="checkbox" id="termsCheck" name="terms" required>
                        <label for="termsCheck">
                            I agree to the <a href="#" onclick="event.preventDefault(); alert('Terms of Service');">Terms of Service</a> and <a href="#" onclick="event.preventDefault(); alert('Privacy Policy');">Privacy Policy</a>
                        </label>
                    </div>
                    
                    <button type="submit" class="btn-primary" id="createAccountBtn">
                        <i class="bi bi-person-plus"></i>
                        <span>Create Account</span>
                    </button>
                    
                    <button type="button" class="btn-secondary-gray" onclick="prevStep(3)">
                        <i class="bi bi-arrow-left"></i>
                        <span>Back</span>
                    </button>
                </div>
            </form>
            
            <div class="auth-footer">
                <p>Already have an account? <a href="login.php">Sign In</a></p>
            </div>
            
            <div class="powered-by">
                Powered by <strong><?php echo defined('APP_NAME') ? APP_NAME : 'MyMediQ HMIS'; ?></strong>
            </div>
        </div>
    </div>

    <script>
        let currentStep = <?php echo $initialStep; ?>;
        let phoneVerified = <?php echo $phoneVerified ? 'true' : 'false'; ?>;
        let isValidating = false;
        let resendCountdown = 0;
        
        // OTP digit inputs handling
        document.querySelectorAll('.otp-digit').forEach((input, index, inputs) => {
            input.addEventListener('input', function(e) {
                this.value = this.value.replace(/[^0-9]/g, '');
                if (this.value.length === 1 && index < inputs.length - 1) {
                    inputs[index + 1].focus();
                }
                updateOtpHidden();
            });
            input.addEventListener('keydown', function(e) {
                if (e.key === 'Backspace' && this.value === '' && index > 0) {
                    inputs[index - 1].focus();
                }
            });
            input.addEventListener('paste', function(e) {
                e.preventDefault();
                const pastedData = (e.clipboardData || window.clipboardData).getData('text').replace(/[^0-9]/g, '');
                if (pastedData.length === 6) {
                    inputs.forEach((inp, i) => {
                        inp.value = pastedData[i] || '';
                    });
                    inputs[5].focus();
                    updateOtpHidden();
                }
            });
        });
        
        function updateOtpHidden() {
            const digits = document.querySelectorAll('.otp-digit');
            let otp = '';
            digits.forEach(d => otp += d.value);
            document.getElementById('otpHidden').value = otp;
        }
        
        function showAlert(message, type = 'error') {
            const alertDiv = document.createElement('div');
            alertDiv.className = 'auth-alert ' + type;
            alertDiv.innerHTML = `<i class="bi bi-${type === 'error' ? 'exclamation-circle' : 'check-circle'}"></i><span>${message}</span>`;
            alertDiv.style.cssText = 'margin-bottom: 16px; animation: fadeIn 0.3s ease;';
            
            const formSection = document.querySelector('.auth-form-section');
            const existingAlert = formSection.querySelector('.auth-alert');
            if (existingAlert) existingAlert.remove();
            formSection.insertBefore(alertDiv, formSection.firstChild);
            
            setTimeout(() => alertDiv.remove(), 5000);
        }
        
        async function sendOTP() {
            const phone = document.getElementById('phoneInput').value.trim();
            if (!phone) {
                showAlert('Please enter your phone number.');
                return;
            }
            
            // Validate 10-digit phone number
            if (!/^[0-9]{10}$/.test(phone)) {
                showAlert('Please enter a valid 10-digit mobile number.');
                return;
            }
            
            const btn = document.getElementById('sendOtpBtn');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Sending...';
            btn.disabled = true;
            
            try {
                const formData = new FormData();
                formData.append('ajax', '1');
                formData.append('action', 'send_otp');
                formData.append('phone', phone);
                
                const response = await fetch('', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                
                if (result.success) {
                    document.getElementById('otpSection').style.display = 'block';
                    document.getElementById('phoneEntry').querySelector('.btn').style.display = 'none';
                    document.getElementById('phoneInput').readOnly = true;
                    showAlert(result.message, 'success');
                    startResendCountdown(60);
                    // Focus first OTP input
                    document.querySelector('.otp-digit').focus();
                } else {
                    showAlert(result.message);
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                }
            } catch (e) {
                showAlert('Failed to send OTP. Please try again.');
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        }
        
        async function verifyOTP() {
            updateOtpHidden();
            const otp = document.getElementById('otpHidden').value;
            
            if (!otp || otp.length !== 6) {
                showAlert('Please enter the 6-digit OTP.');
                return;
            }
            
            const btn = document.getElementById('verifyOtpBtn');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Verifying...';
            btn.disabled = true;
            
            try {
                const formData = new FormData();
                formData.append('ajax', '1');
                formData.append('action', 'verify_otp');
                formData.append('otp', otp);
                
                const response = await fetch('', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                
                if (result.success) {
                    phoneVerified = true;
                    showAlert(result.message, 'success');
                    // Update verified phone display
                    document.getElementById('verifiedPhoneDisplay').textContent = document.getElementById('phoneInput').value;
                    // Move to next step after short delay
                    setTimeout(() => nextStep(2), 1000);
                } else {
                    showAlert(result.message);
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                    // Clear OTP inputs
                    document.querySelectorAll('.otp-digit').forEach(d => d.value = '');
                    document.querySelector('.otp-digit').focus();
                }
            } catch (e) {
                showAlert('Failed to verify OTP. Please try again.');
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        }
        
        async function resendOTP() {
            if (resendCountdown > 0) return;
            
            const btn = document.getElementById('resendBtn');
            btn.textContent = 'Sending...';
            btn.disabled = true;
            
            try {
                const formData = new FormData();
                formData.append('ajax', '1');
                formData.append('action', 'resend_otp');
                
                const response = await fetch('', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                
                if (result.success) {
                    showAlert(result.message, 'success');
                    startResendCountdown(60);
                    // Clear OTP inputs
                    document.querySelectorAll('.otp-digit').forEach(d => d.value = '');
                    document.querySelector('.otp-digit').focus();
                } else {
                    showAlert(result.message);
                }
            } catch (e) {
                showAlert('Failed to resend OTP. Please try again.');
            }
            
            btn.textContent = 'Resend OTP';
            btn.disabled = false;
        }
        
        function startResendCountdown(seconds) {
            resendCountdown = seconds;
            const btn = document.getElementById('resendBtn');
            const timer = document.getElementById('resendTimer');
            btn.style.display = 'none';
            timer.style.display = 'inline';
            
            const interval = setInterval(() => {
                resendCountdown--;
                timer.textContent = `(${resendCountdown}s)`;
                
                if (resendCountdown <= 0) {
                    clearInterval(interval);
                    btn.style.display = 'inline';
                    timer.style.display = 'none';
                }
            }, 1000);
        }
        
        function changePhone() {
            document.getElementById('phoneInput').readOnly = false;
            document.getElementById('phoneInput').value = '';
            document.getElementById('phoneInput').focus();
            document.getElementById('otpSection').style.display = 'none';
            const sendBtn = document.getElementById('phoneEntry').querySelector('.btn');
            if (sendBtn) sendBtn.style.display = 'block';
            document.querySelectorAll('.otp-digit').forEach(d => d.value = '');
        }
        
        function showFieldError(fieldName, message) {
            const field = document.querySelector('[name="' + fieldName + '"]');
            if (field) {
                field.style.borderColor = 'var(--danger)';
                const existingError = field.parentNode.querySelector('.field-error');
                if (existingError) existingError.remove();
                const errorDiv = document.createElement('p');
                errorDiv.className = 'field-error';
                errorDiv.style.cssText = 'color: var(--danger); font-size: 12px; margin-top: 4px;';
                errorDiv.textContent = message;
                field.parentNode.appendChild(errorDiv);
            }
        }
        
        function clearFieldErrors() {
            document.querySelectorAll('.field-error').forEach(e => e.remove());
            document.querySelectorAll('.form-input').forEach(f => f.style.borderColor = 'var(--border)');
        }
        
        async function nextStep(step) {
            if (isValidating) return;
            clearFieldErrors();
            
            // Step 1: Phone verification must be complete
            if (currentStep === 1 && step > 1) {
                if (!phoneVerified) {
                    showAlert('Please verify your phone number first.');
                    return;
                }
            }
            
            // Step 2: Password validation
            if (currentStep === 2 && step > 2) {
                const email = document.querySelector('[name="email"]').value.trim();
                const password = document.querySelector('[name="password"]').value;
                const confirmPassword = document.querySelector('[name="confirm_password"]').value;
                
                // Email validation only if provided
                if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                    showFieldError('email', 'Please enter a valid email address');
                    return;
                }
                
                if (password.length < 6) {
                    showFieldError('password', 'Password must be at least 6 characters');
                    return;
                }
                if (password !== confirmPassword) {
                    showFieldError('confirm_password', 'Passwords do not match');
                    return;
                }
            }
            
            // Step 3: Personal info validation
            if (currentStep === 3 && step > 3) {
                const firstName = document.querySelector('[name="first_name"]').value.trim();
                const lastName = document.querySelector('[name="last_name"]').value.trim();
                
                if (!firstName) {
                    showFieldError('first_name', 'First name is required');
                    return;
                }
                if (!lastName) {
                    showFieldError('last_name', 'Last name is required');
                    return;
                }
            }
            
            if (step === 4) updateReview();
            
            document.querySelectorAll('.step-content').forEach(s => s.classList.remove('active'));
            document.getElementById('step' + step).classList.add('active');
            
            document.querySelectorAll('.step-dot').forEach((dot, i) => {
                dot.classList.remove('active', 'completed');
                if (i + 1 < step) dot.classList.add('completed');
                if (i + 1 === step) dot.classList.add('active');
            });
            
            document.getElementById('stepInput').value = step;
            currentStep = step;
        }
        
        function prevStep(step) {
            // Don't go back to step 1 if phone is already verified
            if (step === 1 && phoneVerified) {
                step = 1; // Still allow viewing but it will show verified state
            }
            
            document.querySelectorAll('.step-content').forEach(s => s.classList.remove('active'));
            document.getElementById('step' + step).classList.add('active');
            
            document.querySelectorAll('.step-dot').forEach((dot, i) => {
                dot.classList.remove('active', 'completed');
                if (i + 1 < step) dot.classList.add('completed');
                if (i + 1 === step) dot.classList.add('active');
            });
            
            document.getElementById('stepInput').value = step;
            currentStep = step;
        }
        
        function updateReview() {
            const phone = document.getElementById('phoneInput').value || document.getElementById('verifiedPhoneDisplay').textContent;
            const email = document.querySelector('[name="email"]').value || 'Not provided';
            const firstName = document.querySelector('[name="first_name"]').value;
            const middleName = document.querySelector('[name="middle_name"]').value;
            const lastName = document.querySelector('[name="last_name"]').value;
            const fullName = [firstName, middleName, lastName].filter(n => n).join(' ');
            
            document.getElementById('reviewData').innerHTML = `
                <p><i class="bi bi-telephone-fill" style="color: var(--primary);"></i> <strong>${phone}</strong> <i class="bi bi-check-circle-fill" style="color: #10b981; font-size: 14px;"></i></p>
                <p><i class="bi bi-envelope-fill" style="color: var(--primary);"></i> ${email}</p>
                <p><i class="bi bi-person-fill" style="color: var(--primary);"></i> ${fullName}</p>
            `;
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
                if (!el) return;
                el.className = 'strength-bar';
                if (i < strength) {
                    if (strength <= 1) el.classList.add('weak');
                    else if (strength <= 2) el.classList.add('medium');
                    else el.classList.add('strong');
                }
            });
        }
        
        document.querySelectorAll('.gender-option').forEach(option => {
            option.addEventListener('click', function() {
                document.querySelectorAll('.gender-option').forEach(o => o.classList.remove('selected'));
                this.classList.add('selected');
            });
        });
        
        function toggleDobAge() {
            const isDob = document.getElementById('dobAgeSwitch').checked;
            document.getElementById('ageField').style.display = isDob ? 'none' : 'block';
            document.getElementById('dobField').style.display = isDob ? 'block' : 'none';
            document.getElementById('ageLabel').classList.toggle('active', !isDob);
            document.getElementById('dobLabel').classList.toggle('active', isDob);
            if (isDob) document.getElementById('ageInput').value = '';
            else document.getElementById('dobInput').value = '';
        }
        
        document.getElementById('signupForm').addEventListener('submit', function() {
            const ageInput = document.getElementById('ageInput');
            const dobInput = document.getElementById('dobInput');
            
            if (ageInput && ageInput.value && dobInput && !dobInput.value) {
                const age = parseInt(ageInput.value);
                const today = new Date();
                const birthYear = today.getFullYear() - age;
                dobInput.value = new Date(birthYear, today.getMonth(), today.getDate()).toISOString().split('T')[0];
            }
        });
        
        // Enforce 10-digit phone number validation
        document.addEventListener('DOMContentLoaded', function() {
            const phoneInput = document.getElementById('phoneInput');
            if (phoneInput && !phoneInput.readOnly) {
                phoneInput.addEventListener('input', function(e) {
                    // Remove all non-numeric characters
                    let value = e.target.value.replace(/[^0-9]/g, '');
                    // Limit to 10 digits
                    if (value.length > 10) {
                        value = value.substring(0, 10);
                    }
                    e.target.value = value;
                });
                
                phoneInput.addEventListener('keypress', function(e) {
                    // Only allow numeric keys
                    if (!/[0-9]/.test(e.key) && e.key !== 'Backspace' && e.key !== 'Delete' && e.key !== 'Tab' && e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') {
                        e.preventDefault();
                    }
                });
            }
        });
    </script>
    
    <?php $showPoweredBy = false; include __DIR__ . '/../includes/auth-footer.php'; ?>
</body>
</html>