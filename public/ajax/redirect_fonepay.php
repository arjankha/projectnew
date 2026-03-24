<?php
/**
 * FonePay Web Redirect Payment
 * Redirects user to FonePay web portal for browser-based payment
 * Supports both GET and POST requests for in-app browser compatibility
 */

session_start();
require_once '../../config/config.php';
require_once '../../config/fonepay_config.php';
require_once '../../includes/helpers/booking_fee_helper.php';

header('Content-Type: text/html; charset=UTF-8');

$pdo = getDatabaseConnection();

// Support both GET and POST requests
$appointment_id = isset($_REQUEST['appointment_id']) ? (int)$_REQUEST['appointment_id'] : null;
$prn = isset($_REQUEST['prn']) ? $_REQUEST['prn'] : null;

if (!$appointment_id || !$prn) {
    die('Invalid request - Missing appointment ID or PRN');
}

// Get appointment and payment details
$stmt = $pdo->prepare("
    SELECT a.*, ft.amount
    FROM appointments a
    LEFT JOIN fonepay_transactions ft ON a.id = ft.appointment_id
    WHERE a.id = ?
    ORDER BY ft.created_at DESC
    LIMIT 1
");
$stmt->execute([$appointment_id]);
$appointment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$appointment) {
    die('Appointment not found');
}

// Use booking_fee if transaction amount not found, otherwise get dynamic fee
$amount = 0;
if (!empty($appointment['amount']) && $appointment['amount'] > 0) {
    $amount = $appointment['amount'];
} elseif (!empty($appointment['booking_fee']) && $appointment['booking_fee'] > 0) {
    $amount = $appointment['booking_fee'];
} else {
    $amount = getBookingFee($pdo, $appointment['doctor_id'], 500.00);
}

if ($amount <= 0) {
    die('Invalid appointment amount');
}

// Build Fonepay payment request
$params = [
    'PID' => FONEPAY_MERCHANT_ID,
    'MD' => FONEPAY_MODE,
    'PRN' => $prn,
    'AMT' => number_format($amount, 2, '.', ''), // Format: 200.00
    'CRN' => FONEPAY_CURRENCY,
    'DT' => date('m/d/Y'),
    'R1' => 'Appointment Booking',
    'R2' => $appointment['appointment_number'] ?? 'N/A',
    'RU' => FONEPAY_RETURN_URL
];

// Generate hash
$params['DV'] = generateFonepayHash($params);

// Debug logging
error_log("=== FONEPAY PAYMENT DEBUG ===");
error_log("PID: " . $params['PID']);
error_log("PRN: " . $params['PRN']);
error_log("AMT: " . $params['AMT']);
error_log("DT: " . $params['DT']);
error_log("RU: " . $params['RU']);
error_log("Secret Key (first 10): " . substr(FONEPAY_SECRET_KEY, 0, 10) . "...");
error_log("DV Hash (first 30): " . substr($params['DV'], 0, 30) . "...");

// Calculate hash string for verification
$hash_string = implode(',', [
    $params['PID'], 
    $params['MD'], 
    $params['PRN'], 
    $params['AMT'],
    $params['CRN'], 
    $params['DT'], 
    $params['R1'], 
    $params['R2'], 
    $params['RU']
]);
error_log("Hash String: " . $hash_string);
error_log("=== END DEBUG ===");

// Log payment request for debugging
error_log("Fonepay Web Payment - PID: " . FONEPAY_MERCHANT_ID . ", PRN: " . $prn . ", AMT: " . $params['AMT']);

// Store in session for verification
$_SESSION['fonepay_payment'] = [
    'appointment_id' => $appointment_id,
    'prn' => $prn,
    'amount' => $amount,
    'params' => $params
];

// Get theme colors
try {
    $theme_stmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'primary_color' LIMIT 1");
    $primary_color = $theme_stmt->fetchColumn() ?: '#23458b';
} catch (Exception $e) {
    $primary_color = '#23458b';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redirecting to FonePay...</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: linear-gradient(135deg, #FF6B00 0%, #FF9500 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        .redirect-card {
            background: white;
            padding: 40px;
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.2);
            text-align: center;
            max-width: 400px;
            width: 100%;
        }
        .spinner {
            width: 60px;
            height: 60px;
            border: 4px solid #f0f0f0;
            border-top-color: #FF6B00;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 24px;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        .fonepay-logo {
            width: 140px;
            margin-bottom: 20px;
        }
        h2 {
            color: #333;
            font-size: 22px;
            margin-bottom: 8px;
        }
        p {
            color: #666;
            font-size: 14px;
            margin-bottom: 24px;
        }
        .amount-box {
            background: linear-gradient(135deg, #FF6B00, #FF9500);
            color: white;
            padding: 16px 24px;
            border-radius: 12px;
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 24px;
        }
        .secure-note {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            color: #28a745;
            font-size: 13px;
        }
        .secure-note i {
            font-size: 16px;
        }
    </style>
</head>
<body>
    <div class="redirect-card">
        <img src="https://fonepay.com/images/logo.png" alt="FonePay" class="fonepay-logo" onerror="this.style.display='none'">
        <div class="spinner" id="spinner"></div>
        <h2>Redirecting to FonePay</h2>
        <p>Please wait while we connect you to the secure payment gateway</p>
        <div class="amount-box">
            Rs. <?php echo number_format($amount, 2); ?>
        </div>
        
        <div class="secure-note">
            <i class="fas fa-shield-alt"></i>
            <span>256-bit SSL Encrypted Payment</span>
        </div>
    </div>
    
    <form id="fonepayForm" method="POST" action="<?php echo FONEPAY_PAYMENT_URL; ?>" style="display: none;">
        <?php foreach ($params as $key => $value): ?>
            <input type="hidden" name="<?php echo htmlspecialchars($key); ?>" value="<?php echo htmlspecialchars($value); ?>">
        <?php endforeach; ?>
    </form>
    
    <script>
        // Auto-submit form after 2 seconds
        setTimeout(function() {
            document.getElementById('fonepayForm').submit();
        }, 2000);
    </script>
</body>
</html>
