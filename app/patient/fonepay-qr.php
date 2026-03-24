<?php
/**
 * Patient App - FonePay QR Payment Page
 * App-native FonePay payment with QR code
 */
require_once __DIR__ . "/../includes/session-init.php";
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/settings_helper.php';
require_once __DIR__ . '/../../includes/helpers/booking_fee_helper.php';

if (!isset($_SESSION['patient_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$appointment_id = isset($_GET['appointment_id']) ? (int)$_GET['appointment_id'] : 0;
$transaction_id = isset($_GET['transaction_id']) ? $_GET['transaction_id'] : null;

if (!$appointment_id || !$transaction_id) {
    header('Location: appointments.php');
    exit;
}

$pdo = getDatabaseConnection();
$primaryColor = getSetting('primary_color', '#0f477c');

$appointment = null;
$qr_data = null;
$error_message = '';
$booking_fee = 0;

try {
    // Get appointment
    $stmt = $pdo->prepare("
        SELECT a.*, 
               TIMESTAMPDIFF(SECOND, a.created_at, NOW()) as seconds_since_booking,
               e.first_name as doctor_first_name, e.last_name as doctor_last_name,
               e.full_name as doctor_name, e.profile_picture as doctor_photo,
               e.salutation,
               d.name as department_name,
               p.first_name as patient_first_name, p.last_name as patient_last_name,
               aps.slot_number
        FROM appointments a
        LEFT JOIN employees e ON a.doctor_id = e.id
        LEFT JOIN departments d ON a.department_id = d.id
        LEFT JOIN patients p ON a.patient_id = p.id
        LEFT JOIN appointment_slots aps ON a.slot_id = aps.id
        WHERE a.id = ? AND a.patient_id = ?
    ");
    $stmt->execute([$appointment_id, $_SESSION['patient_id']]);
    $appointment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$appointment) {
        header('Location: appointments.php');
        exit;
    }
    
    // Already paid?
    if ($appointment['payment_status'] === 'paid') {
        header('Location: booking-success.php?appointment_id=' . $appointment_id);
        exit;
    }
    
    // Get booking fee
    if (!empty($appointment['booking_fee']) && floatval($appointment['booking_fee']) > 0) {
        $booking_fee = floatval($appointment['booking_fee']);
    } else {
        $booking_fee = getBookingFee($pdo, $appointment['doctor_id'], 500.00);
    }
    
    // Timer
    $reservation_time = 900;
    $seconds_elapsed = (int)($appointment['seconds_since_booking'] ?? 0);
    $seconds_remaining = max(0, $reservation_time - $seconds_elapsed);
    
    if ($seconds_remaining <= 0) {
        $_SESSION['booking_message'] = 'Payment time expired. Please try again.';
        header('Location: doctors.php');
        exit;
    }
    
    // Generate FonePay QR
    require_once __DIR__ . '/../../includes/fonepay/FonePayAPI.php';
    $fonepay = getFonePayAPI();
    
    if ($fonepay->isConfigured()) {
        $payment_data = [
            'amount' => $booking_fee,
            'appointment_id' => $appointment_id,
            'transaction_id' => $transaction_id,
            'remarks1' => 'Appointment Booking',
            'remarks2' => 'APT#' . ($appointment['appointment_number'] ?? $appointment_id)
        ];
        
        $qr_response = $fonepay->generateQR($payment_data);
        
        if ($qr_response['success']) {
            $qr_data = $qr_response;
            
            // Generate QR code image
            if (!empty($qr_data['qr_message'])) {
                require_once __DIR__ . '/../../vendor/phpqrcode/qrlib.php';
                ob_start();
                QRcode::png($qr_data['qr_message'], null, QR_ECLEVEL_M, 8, 2);
                $qr_image_data = ob_get_clean();
                $qr_data['qr_image'] = base64_encode($qr_image_data);
            }
        } else {
            $error_message = $qr_response['message'] ?? 'Failed to generate QR code.';
        }
    } else {
        $error_message = 'Payment system is not configured.';
    }
    
    // Get FonePay payment method logo from database
    $fonepay_logo = null;
    $fonepay_stmt = $pdo->prepare("SELECT logo FROM payment_methods WHERE LOWER(name) LIKE '%fonepay%' AND is_active = 1 LIMIT 1");
    $fonepay_stmt->execute();
    $fonepay_method = $fonepay_stmt->fetch(PDO::FETCH_ASSOC);
    if ($fonepay_method && !empty($fonepay_method['logo'])) {
        $fonepay_logo = '../../uploads/payment-methods/' . $fonepay_method['logo'];
    }
    
    // Get supported payment methods/banking apps with logos
    $supported_apps = [];
    $apps_stmt = $pdo->prepare("
        SELECT name, logo 
        FROM payment_methods 
        WHERE is_active = 1 
        AND logo IS NOT NULL 
        AND logo != ''
        ORDER BY name ASC
        LIMIT 8
    ");
    $apps_stmt->execute();
    $supported_apps = $apps_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Default supported banks/wallets for FonePay (fallback if not in DB)
    $default_banks = [
        ['name' => 'eSewa', 'logo' => 'eswa.png', 'color' => '#60BB46'],
        ['name' => 'Khalti', 'logo' => 'khalti.png', 'color' => '#5C2D91'],
        ['name' => 'ConnectIPS', 'logo' => 'connectips.png', 'color' => '#1E3A8A'],
        ['name' => 'IME Pay', 'logo' => null, 'color' => '#DC2626'],
        ['name' => 'NIC Asia', 'logo' => null, 'color' => '#0D9488'],
        ['name' => 'Global IME', 'logo' => null, 'color' => '#1D4ED8'],
        ['name' => 'Nabil Bank', 'logo' => null, 'color' => '#7C3AED'],
        ['name' => 'Prabhu Pay', 'logo' => null, 'color' => '#EA580C'],
    ];
    
    // Check which default banks have logos that exist
    foreach ($default_banks as &$bank) {
        if ($bank['logo'] && file_exists(__DIR__ . '/../../uploads/payment-methods/' . $bank['logo'])) {
            $bank['logo_exists'] = true;
        } else {
            $bank['logo_exists'] = false;
        }
    }
    unset($bank);
    
} catch (Exception $e) {
    error_log("FonePay QR Error: " . $e->getMessage());
    $error_message = "Unable to generate payment QR.";
}

$salutation = $appointment['salutation'] ?? 'Dr.';
$doctor_name = $appointment['doctor_name'] ?: ($appointment['doctor_first_name'] . ' ' . $appointment['doctor_last_name']);

$pageTitle = "Pay with FonePay";
$activePage = "";
?>
<?php include __DIR__ . '/../includes/app-header.php'; ?>
<body>
    <header class="page-header">
        <div class="header-top">
            <a href="booking-payment.php?appointment_id=<?= $appointment_id ?>" class="header-back"><i class="bi bi-arrow-left"></i></a>
            <h1 class="header-title">FonePay Payment</h1>
            <div class="header-action" style="visibility: hidden;"><i class="bi bi-plus"></i></div>
        </div>
    </header>
    
    <div class="content-container">
        <?php if ($error_message): ?>
        <div class="error-card">
            <i class="bi bi-exclamation-circle"></i>
            <h3>Payment Error</h3>
            <p><?= htmlspecialchars($error_message) ?></p>
            <a href="booking-payment.php?appointment_id=<?= $appointment_id ?>" class="btn-retry">Try Again</a>
        </div>
        <?php else: ?>
        
        <!-- Timer -->
        <div class="timer-card">
            <div class="timer-content">
                <i class="bi bi-clock"></i>
                <div>
                    <span>Complete payment in</span>
                    <strong id="countdown"><?= sprintf('%d:%02d', floor($seconds_remaining / 60), $seconds_remaining % 60) ?></strong>
                </div>
            </div>
            <div class="timer-bar">
                <div class="timer-progress" id="timerProgress" style="width: <?= ($seconds_remaining / $reservation_time) * 100 ?>%"></div>
            </div>
        </div>
        
        <!-- Amount Card -->
        <div class="amount-card">
            <span>Amount to Pay</span>
            <strong>Rs. <?= number_format($booking_fee, 2) ?></strong>
        </div>
        
        <!-- Payment Mode Selector -->
        <div class="payment-mode-selector">
            <div class="mode-label">Choose Payment Method</div>
            <div class="mode-tabs">
                <button class="mode-tab active" data-mode="qr" onclick="switchPaymentMode('qr')">
                    <i class="bi bi-qr-code-scan"></i>
                    <span>Scan QR</span>
                </button>
                <button class="mode-tab" data-mode="bank" onclick="switchPaymentMode('bank')">
                    <i class="bi bi-bank"></i>
                    <span>Bank Login</span>
                </button>
            </div>
        </div>
        
        <!-- QR Pay Mode -->
        <div class="payment-mode-content active" id="qrPayMode">
            <!-- QR Code Card with Instructions -->
            <div class="qr-card">
                <div class="qr-header">
                    <i class="bi bi-qr-code-scan"></i>
                    <span>Scan & Pay with FonePay</span>
                </div>
                
                <div class="qr-frame">
                    <?php if (!empty($qr_data['qr_image'])): ?>
                        <img src="data:image/png;base64,<?= $qr_data['qr_image'] ?>" alt="FonePay QR Code">
                    <?php else: ?>
                        <div class="qr-placeholder">
                            <i class="bi bi-qr-code"></i>
                            <p>QR Code</p>
                        </div>
                    <?php endif; ?>
                </div>
            
                <!-- Instructions right after QR -->
                <div class="mobile-banking-guide">
                    <div class="guide-title">
                        <i class="bi bi-phone"></i>
                        How to Pay
                    </div>
                    <div class="guide-steps">
                        <div class="guide-step">
                            <span class="step-num">1</span>
                            <span>Open your bank app</span>
                        </div>
                        <div class="guide-step">
                            <span class="step-num">2</span>
                            <span>Go to <strong>Scan QR</strong></span>
                        </div>
                        <div class="guide-step">
                            <span class="step-num">3</span>
                            <span>Scan this code & pay</span>
                        </div>
                    </div>
                </div>
            
                <!-- Supported Banking Apps (simplified) -->
                <div class="supported-apps">
                    <div class="apps-label">Works with:</div>
                    <div class="apps-grid">
                        <?php foreach (array_slice($default_banks, 0, 6) as $bank): ?>
                        <div class="app-item" title="<?= htmlspecialchars($bank['name']) ?>">
                            <?php if ($bank['logo_exists']): ?>
                            <div class="app-icon has-logo">
                                <img src="../../uploads/payment-methods/<?= htmlspecialchars($bank['logo']) ?>" alt="<?= htmlspecialchars($bank['name']) ?>">
                            </div>
                            <?php else: ?>
                            <div class="app-icon" style="background: <?= htmlspecialchars($bank['color']) ?>;">
                                <?= strtoupper(substr($bank['name'], 0, 2)) ?>
                            </div>
                            <?php endif; ?>
                            <span><?= htmlspecialchars(strlen($bank['name']) > 8 ? substr($bank['name'], 0, 7) . '…' : $bank['name']) ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <!-- End QR Pay Mode -->
        
        <!-- Bank Login Mode - Simplified -->
        <div class="payment-mode-content" id="bankLoginMode">
            <div class="bank-login-card">
                <?php 
                // Build FonePay web URL for bank login
                $fonepay_web_url = '';
                if (!empty($qr_data['qr_message'])) {
                    $fonepay_web_url = 'https://fonepay.com/merchantPayment?prn=' . urlencode($transaction_id);
                }
                
                $fonepay_redirect_data = [
                    'appointment_id' => $appointment_id,
                    'prn' => $transaction_id
                ];
                $fonepay_redirect_url = '../../public/ajax/redirect_fonepay.php?' . http_build_query($fonepay_redirect_data);
                ?>
                
                <!-- Pay via Bank - Clickable Text -->
                <a href="javascript:void(0)" class="pay-via-bank-link" onclick="openBankLogin()">
                    <i class="bi bi-bank"></i>
                    <span>Pay via Bank</span>
                    <i class="bi bi-chevron-right"></i>
                </a>
                
                <!-- How it works -->
                <div class="bank-login-guide">
                    <div class="guide-title">
                        <i class="bi bi-info-circle"></i>
                        How it works
                    </div>
                    <div class="guide-steps">
                        <div class="guide-step">
                            <span class="step-num">1</span>
                            <span>Tap "Pay via Bank" above</span>
                        </div>
                        <div class="guide-step">
                            <span class="step-num">2</span>
                            <span>Select your bank</span>
                        </div>
                        <div class="guide-step">
                            <span class="step-num">3</span>
                            <span>Login & confirm payment</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- End Bank Login Mode -->
        
        <!-- Status Card -->
        <div class="status-card" id="statusCard">
            <div class="status-icon waiting">
                <i class="bi bi-hourglass-split"></i>
            </div>
            <div class="status-text">
                <strong>Waiting for payment...</strong>
                <span>We'll confirm once paid</span>
            </div>
        </div>
        
        <!-- Appointment Summary (Compact) -->
        <div class="summary-card">
            <div class="summary-header">
                <i class="bi bi-receipt"></i>
                <span>Booking Info</span>
            </div>
            <div class="summary-row">
                <span>Doctor</span>
                <strong><?= htmlspecialchars($salutation . ' ' . $doctor_name) ?></strong>
            </div>
            <div class="summary-row">
                <span>Date</span>
                <strong><?= date('M d, Y', strtotime($appointment['appointment_date'])) ?></strong>
            </div>
            <?php if (!empty($appointment['slot_number'])): ?>
            <div class="summary-row">
                <span>Slot</span>
                <strong>#<?= $appointment['slot_number'] ?></strong>
            </div>
            <?php endif; ?>
        </div>
        
        <?php endif; ?>
    </div>
    
    <script>
    const appointmentId = <?= $appointment_id ?>;
    const transactionId = '<?= htmlspecialchars($transaction_id) ?>';
    const secondsRemaining = <?= $seconds_remaining ?>;
    const reservationTime = <?= $reservation_time ?>;
    const fonepayRedirectUrl = '<?= $fonepay_redirect_url ?>';
    
    // Open Bank Login in in-app browser (stays within the app)
    async function openBankLogin() {
        // Build absolute URL for the redirect page
        // From: /mymediq/app/patient/fonepay-qr.php
        // To: /mymediq/public/ajax/redirect_fonepay.php
        const currentPath = window.location.pathname;
        const basePath = currentPath.substring(0, currentPath.indexOf('/app/'));
        const redirectPath = basePath + '/public/ajax/redirect_fonepay.php?appointment_id=<?= $appointment_id ?>&prn=<?= urlencode($transaction_id) ?>';
        const fullUrl = window.location.origin + redirectPath;
        
        console.log('Opening FonePay redirect URL:', fullUrl);
        
        // Use Capacitor's in-app browser if available
        if (typeof MyMediqNative !== 'undefined' && MyMediqNative.isNative) {
            try {
                // Open in in-app browser
                await MyMediqNative.browser.open(fullUrl);
            } catch (e) {
                console.error('In-app browser failed:', e);
                // Fallback to same window
                window.location.href = fullUrl;
            }
        } else {
            // Web fallback - open in same window
            window.location.href = fullUrl;
        }
    }
    
    // Payment mode switching
    function switchPaymentMode(mode) {
        // Update tabs
        document.querySelectorAll('.mode-tab').forEach(tab => {
            tab.classList.toggle('active', tab.dataset.mode === mode);
        });
        
        // Update content
        document.querySelectorAll('.payment-mode-content').forEach(content => {
            content.classList.remove('active');
        });
        
        if (mode === 'qr') {
            document.getElementById('qrPayMode').classList.add('active');
        } else {
            document.getElementById('bankLoginMode').classList.add('active');
        }
    }
    
    // Bank option selection (visual only for now)
    document.querySelectorAll('.bank-option').forEach(option => {
        option.addEventListener('click', function() {
            document.querySelectorAll('.bank-option').forEach(o => o.classList.remove('selected'));
            this.classList.add('selected');
        });
    });
    
    // Countdown timer
    let remaining = secondsRemaining;
    const countdown = document.getElementById('countdown');
    const progress = document.getElementById('timerProgress');
    
    const timer = setInterval(() => {
        remaining--;
        if (remaining <= 0) {
            clearInterval(timer);
            clearInterval(pollTimer);
            window.location.href = 'doctors.php';
            return;
        }
        
        const mins = Math.floor(remaining / 60);
        const secs = remaining % 60;
        if (countdown) countdown.textContent = `${mins}:${secs.toString().padStart(2, '0')}`;
        if (progress) progress.style.width = `${(remaining / reservationTime) * 100}%`;
    }, 1000);
    
    // Poll for payment status every 5 seconds
    const pollTimer = setInterval(checkPaymentStatus, 5000);
    
    function checkPaymentStatus() {
        fetch(`ajax/check-payment.php?appointment_id=${appointmentId}&transaction_id=${encodeURIComponent(transactionId)}`)
        .then(r => r.json())
        .then(data => {
            if (data.paid) {
                clearInterval(timer);
                clearInterval(pollTimer);
                
                // Update UI
                const statusCard = document.getElementById('statusCard');
                if (statusCard) {
                    statusCard.className = 'status-card success';
                    statusCard.innerHTML = `
                        <div class="status-icon success">
                            <i class="bi bi-check-lg"></i>
                        </div>
                        <div class="status-text">
                            <strong>Payment Successful!</strong>
                            <span>Redirecting to confirmation...</span>
                        </div>
                    `;
                }
                
                setTimeout(() => {
                    window.location.href = `booking-success.php?appointment_id=${appointmentId}`;
                }, 1500);
            }
        })
        .catch(err => console.error('Poll error:', err));
    }
    
    // Check immediately on load
    checkPaymentStatus();
    </script>
    
    <?php include __DIR__ . '/../includes/bottom-nav.php'; ?>
</body>
</html>
