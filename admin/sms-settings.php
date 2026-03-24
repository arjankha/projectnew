<?php
/**
 * SMS Settings - Redirect to SMS Management
 * This file redirects to the new SMS Management section
 */
header('Location: sms-management/settings.php' . (isset($_GET['action']) ? '?action=' . $_GET['action'] : ''));
exit;

$pdo = getDatabaseConnection();

// Handle AJAX test SMS request
if (isset($_GET['action']) && $_GET['action'] === 'test_sms' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        $test_phone = $input['test_phone'] ?? '';
        
        if (empty($test_phone)) {
            echo json_encode(['success' => false, 'message' => 'Please enter a test phone number']);
            exit;
        }
        
        // Clean phone number
        $test_phone = preg_replace('/[^0-9]/', '', $test_phone);
        
        if (strlen($test_phone) < 10) {
            echo json_encode(['success' => false, 'message' => 'Please enter a valid phone number (at least 10 digits)']);
            exit;
        }
        
        // Get current SMS settings
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key LIKE 'sms_%'");
        $sms_settings = [];
        while ($row = $stmt->fetch()) {
            $sms_settings[$row['setting_key']] = $row['setting_value'];
        }
        
        if (empty($sms_settings['sms_api_url'])) {
            echo json_encode(['success' => false, 'message' => 'SMS API URL not configured. Please save your settings first.']);
            exit;
        }
        
        // Include SMS helper and send test
        require_once '../includes/sms_helper.php';
        $result = sendTestSMS($test_phone, $sms_settings);
        
        echo json_encode($result);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}

// Handle balance check AJAX request
if (isset($_GET['action']) && $_GET['action'] === 'check_balance') {
    header('Content-Type: application/json');
    
    try {
        $result = checkSMSBalance();
        echo json_encode($result);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_GET['action'])) {
    try {
        // Save SMS settings
        $settings = [
            'sms_enabled' => isset($_POST['sms_enabled']) ? '1' : '0',
            'sms_provider' => $_POST['sms_provider'] ?? 'custom',
            'sms_api_url' => trim($_POST['sms_api_url'] ?? ''),
            'sms_api_key' => trim($_POST['sms_api_key'] ?? ''),
            'sms_api_secret' => trim($_POST['sms_api_secret'] ?? ''),
            'sms_sender_id' => trim($_POST['sms_sender_id'] ?? ''),
            'sms_country_code' => trim($_POST['sms_country_code'] ?? '+977'),
            'sms_request_method' => $_POST['sms_request_method'] ?? 'POST',
            'sms_content_type' => $_POST['sms_content_type'] ?? 'application/json',
            'sms_request_body_template' => trim($_POST['sms_request_body_template'] ?? ''),
            'sms_phone_param' => trim($_POST['sms_phone_param'] ?? 'phone'),
            'sms_message_param' => trim($_POST['sms_message_param'] ?? 'message'),
            'sms_success_key' => trim($_POST['sms_success_key'] ?? 'success'),
            'sms_success_value' => trim($_POST['sms_success_value'] ?? 'true'),
            'sms_otp_template' => trim($_POST['sms_otp_template'] ?? 'Your OTP code is: {{otp}}. Valid for {{minutes}} minutes.'),
            'sms_appointment_template' => trim($_POST['sms_appointment_template'] ?? 'Dear {{patient_name}}, your appointment is scheduled for {{date}} at {{time}} with Dr. {{doctor_name}}.'),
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
        
        $_SESSION['success_message'] = "SMS settings saved successfully!";
        
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Error saving SMS settings: " . $e->getMessage();
    }
    
    header('Location: sms-settings.php');
    exit;
}

// Get current settings
$stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key LIKE 'sms_%'");
$settings = [];
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Default values
$defaults = [
    'sms_enabled' => '0',
    'sms_provider' => 'custom',
    'sms_api_url' => '',
    'sms_api_key' => '',
    'sms_api_secret' => '',
    'sms_sender_id' => '',
    'sms_country_code' => '+977',
    'sms_request_method' => 'POST',
    'sms_content_type' => 'application/json',
    'sms_request_body_template' => '',
    'sms_phone_param' => 'phone',
    'sms_message_param' => 'message',
    'sms_success_key' => 'success',
    'sms_success_value' => 'true',
    'sms_otp_template' => 'Your OTP code is: {{otp}}. Valid for {{minutes}} minutes. - ' . getSetting('hospital_name', 'Hospital'),
    'sms_appointment_template' => 'Dear {{patient_name}}, your appointment is scheduled for {{date}} at {{time}} with Dr. {{doctor_name}}. - ' . getSetting('hospital_name', 'Hospital'),
];

foreach ($defaults as $key => $value) {
    if (!isset($settings[$key])) {
        $settings[$key] = $value;
    }
}

$pageTitle = "SMS Settings";
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'SMS Settings', 'url' => '']
];
?>

<div class="content-header">
    <div class="content-header-left">
        <h1 class="page-title"><?= $pageTitle ?></h1>
        <?php include '../includes/breadcrumb.php'; ?>
    </div>
    <div class="content-header-right d-flex gap-2 align-items-center">
        <a href="sms-logs.php" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-list-ul me-1"></i> View SMS Logs
        </a>
        <span class="badge <?= $settings['sms_enabled'] == '1' ? 'badge-success' : 'badge-secondary' ?>">
            <i class="bi bi-<?= $settings['sms_enabled'] == '1' ? 'check-circle' : 'x-circle' ?>"></i>
            SMS <?= $settings['sms_enabled'] == '1' ? 'Enabled' : 'Disabled' ?>
        </span>
    </div>
</div>

<?php if ($success_message): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($success_message) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($error_message): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($error_message) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<form method="POST" id="smsSettingsForm">
    <div class="row">
        <!-- Left Column: API Configuration -->
        <div class="col-lg-8">
            <div class="card card-round">
                <div class="card-head-row">
                    <div class="card-title">
                        <i class="bi bi-gear text-primary me-2"></i>API Configuration
                    </div>
                    <div class="card-tools">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="sms_enabled" name="sms_enabled" 
                                   <?= $settings['sms_enabled'] == '1' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="sms_enabled">Enable SMS</label>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Balance Check (for Sociair SMS) -->
                    <div class="alert alert-info mb-4" id="balanceSection" style="display: <?= $settings['sms_provider'] == 'sociair' ? 'block' : 'none' ?>;">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <strong><i class="bi bi-wallet2 me-2"></i>Account Balance</strong>
                                <span id="balanceDisplay" class="ms-2">-</span>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="checkBalance()">
                                <i class="bi bi-arrow-repeat me-1"></i>Check Balance
                            </button>
                        </div>
                        <div id="ratesDisplay" class="mt-2 small" style="display: none;"></div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">SMS Provider</label>
                                <select class="form-select" name="sms_provider" id="sms_provider">
                                    <option value="custom" <?= $settings['sms_provider'] == 'custom' ? 'selected' : '' ?>>Custom API</option>
                                    <option value="sociair" <?= $settings['sms_provider'] == 'sociair' ? 'selected' : '' ?>>Sociair SMS (Nepal - Cheapest)</option>
                                    <option value="sparrow" <?= $settings['sms_provider'] == 'sparrow' ? 'selected' : '' ?>>Sparrow SMS (Nepal)</option>
                                    <option value="aakash" <?= $settings['sms_provider'] == 'aakash' ? 'selected' : '' ?>>Aakash SMS (Nepal)</option>
                                    <option value="twilio" <?= $settings['sms_provider'] == 'twilio' ? 'selected' : '' ?>>Twilio</option>
                                    <option value="nexmo" <?= $settings['sms_provider'] == 'nexmo' ? 'selected' : '' ?>>Nexmo/Vonage</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Sender ID</label>
                                <input type="text" class="form-control" name="sms_sender_id" 
                                       value="<?= htmlspecialchars($settings['sms_sender_id']) ?>"
                                       placeholder="e.g., HOSPITAL, BMCTH">
                                <small class="text-muted">Displayed as sender name (if supported)</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">API URL <span class="text-danger">*</span></label>
                        <input type="url" class="form-control" name="sms_api_url" id="sms_api_url"
                               value="<?= htmlspecialchars($settings['sms_api_url']) ?>"
                               placeholder="https://api.example.com/sms/send">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">API Key / Token <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" name="sms_api_key" id="sms_api_key"
                                           value="<?= htmlspecialchars($settings['sms_api_key']) ?>"
                                           placeholder="Your API key or token">
                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('sms_api_key')">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">API Secret (Optional)</label>
                                <div class="input-group">
                                    <input type="password" class="form-control" name="sms_api_secret" id="sms_api_secret"
                                           value="<?= htmlspecialchars($settings['sms_api_secret']) ?>"
                                           placeholder="API secret (if required)">
                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('sms_api_secret')">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Country Code</label>
                                <input type="text" class="form-control" name="sms_country_code"
                                       value="<?= htmlspecialchars($settings['sms_country_code']) ?>"
                                       placeholder="+977">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Request Method</label>
                                <select class="form-select" name="sms_request_method">
                                    <option value="POST" <?= $settings['sms_request_method'] == 'POST' ? 'selected' : '' ?>>POST</option>
                                    <option value="GET" <?= $settings['sms_request_method'] == 'GET' ? 'selected' : '' ?>>GET</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Content Type</label>
                                <select class="form-select" name="sms_content_type">
                                    <option value="application/json" <?= $settings['sms_content_type'] == 'application/json' ? 'selected' : '' ?>>JSON</option>
                                    <option value="application/x-www-form-urlencoded" <?= $settings['sms_content_type'] == 'application/x-www-form-urlencoded' ? 'selected' : '' ?>>Form URL Encoded</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Advanced API Configuration -->
            <div class="card card-round">
                <div class="card-head-row">
                    <div class="card-title">
                        <i class="bi bi-code-slash text-info me-2"></i>Advanced API Configuration
                    </div>
                    <div class="card-tools">
                        <button class="btn btn-sm btn-link" type="button" data-bs-toggle="collapse" data-bs-target="#advancedConfig">
                            <i class="bi bi-chevron-down"></i> Expand
                        </button>
                    </div>
                </div>
                <div class="card-body collapse" id="advancedConfig">
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        Use these settings to customize API request format. Use placeholders: <code>{{phone}}</code>, <code>{{message}}</code>, <code>{{api_key}}</code>, <code>{{sender_id}}</code>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Custom Request Body Template (JSON)</label>
                        <textarea class="form-control font-monospace" name="sms_request_body_template" rows="5"
                                  placeholder='{"token": "{{api_key}}", "from": "{{sender_id}}", "to": "{{phone}}", "text": "{{message}}"}'><?= htmlspecialchars($settings['sms_request_body_template']) ?></textarea>
                        <small class="text-muted">Leave empty to use default format based on selected provider</small>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Phone Parameter Name</label>
                                <input type="text" class="form-control" name="sms_phone_param"
                                       value="<?= htmlspecialchars($settings['sms_phone_param']) ?>"
                                       placeholder="phone">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Message Parameter Name</label>
                                <input type="text" class="form-control" name="sms_message_param"
                                       value="<?= htmlspecialchars($settings['sms_message_param']) ?>"
                                       placeholder="message">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Success Response Key</label>
                                <input type="text" class="form-control" name="sms_success_key"
                                       value="<?= htmlspecialchars($settings['sms_success_key']) ?>"
                                       placeholder="success">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Success Response Value</label>
                                <input type="text" class="form-control" name="sms_success_value"
                                       value="<?= htmlspecialchars($settings['sms_success_value']) ?>"
                                       placeholder="true">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Message Templates -->
            <div class="card card-round">
                <div class="card-head-row">
                    <div class="card-title">
                        <i class="bi bi-chat-text text-success me-2"></i>Message Templates
                    </div>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">OTP Message Template</label>
                        <textarea class="form-control" name="sms_otp_template" rows="2"><?= htmlspecialchars($settings['sms_otp_template']) ?></textarea>
                        <small class="text-muted">Variables: <code>{{otp}}</code>, <code>{{minutes}}</code>, <code>{{hospital_name}}</code></small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Appointment Reminder Template</label>
                        <textarea class="form-control" name="sms_appointment_template" rows="2"><?= htmlspecialchars($settings['sms_appointment_template']) ?></textarea>
                        <small class="text-muted">Variables: <code>{{patient_name}}</code>, <code>{{date}}</code>, <code>{{time}}</code>, <code>{{doctor_name}}</code>, <code>{{department}}</code></small>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Right Column: Test & Info -->
        <div class="col-lg-4">
            <!-- Test SMS -->
            <div class="card card-round">
                <div class="card-head-row">
                    <div class="card-title">
                        <i class="bi bi-send text-primary me-2"></i>Test SMS
                    </div>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Test Phone Number</label>
                        <input type="tel" class="form-control" id="test_phone" placeholder="9841XXXXXX">
                    </div>
                    <button type="button" class="btn btn-primary w-100" id="testSmsBtn" onclick="sendTestSMS()">
                        <i class="bi bi-send me-2"></i>Send Test SMS
                    </button>
                    <div id="testResult" class="mt-3" style="display: none;"></div>
                </div>
            </div>
            
            <!-- Provider Presets -->
            <div class="card card-round">
                <div class="card-head-row">
                    <div class="card-title">
                        <i class="bi bi-lightning text-warning me-2"></i>Quick Setup
                    </div>
                </div>
                <div class="card-body">
                    <p class="text-muted small">Click to auto-fill settings for popular providers:</p>
                    <div class="d-grid gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="loadPreset('sparrow')">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Sparrow SMS (Nepal)
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="loadPreset('aakash')">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Aakash SMS (Nepal)
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="loadPreset('twilio')">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Twilio
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Help Card -->
            <div class="card card-round bg-light">
                <div class="card-body">
                    <h6><i class="bi bi-question-circle text-info me-2"></i>Need Help?</h6>
                    <p class="small text-muted mb-2">SMS settings allow you to send:</p>
                    <ul class="small text-muted mb-0">
                        <li>OTP verification codes</li>
                        <li>Appointment reminders</li>
                        <li>Emergency SOS notifications</li>
                        <li>Lab report alerts</li>
                        <li>Payment confirmations</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Save Button -->
    <div class="card card-round">
        <div class="card-body d-flex justify-content-between align-items-center">
            <span class="text-muted">
                <i class="bi bi-info-circle me-1"></i>
                Changes will take effect immediately after saving
            </span>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save me-2"></i>Save Settings
            </button>
        </div>
    </div>
</form>

<script>
function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    const icon = field.nextElementSibling.querySelector('i');
    if (field.type === 'password') {
        field.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        field.type = 'password';
        icon.className = 'bi bi-eye';
    }
}

function sendTestSMS() {
    const phone = document.getElementById('test_phone').value;
    const btn = document.getElementById('testSmsBtn');
    const resultDiv = document.getElementById('testResult');
    
    if (!phone) {
        resultDiv.innerHTML = '<div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-2"></i>Please enter a phone number</div>';
        resultDiv.style.display = 'block';
        return;
    }
    
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Sending...';
    resultDiv.style.display = 'none';
    
    fetch('sms-settings.php?action=test_sms', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ test_phone: phone })
    })
    .then(r => r.json())
    .then(data => {
        resultDiv.innerHTML = `<div class="alert alert-${data.success ? 'success' : 'danger'}">
            <i class="bi bi-${data.success ? 'check-circle' : 'x-circle'} me-2"></i>${data.message}
        </div>`;
        resultDiv.style.display = 'block';
    })
    .catch(err => {
        resultDiv.innerHTML = `<div class="alert alert-danger"><i class="bi bi-x-circle me-2"></i>Error: ${err.message}</div>`;
        resultDiv.style.display = 'block';
    })
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-send me-2"></i>Send Test SMS';
    });
}

function loadPreset(provider) {
    const presets = {
        sociair: {
            api_url: 'https://sms.sociair.com/api/sms',
            request_method: 'POST',
            content_type: 'application/json',
            request_body: '{"mobile": "{{phone}}", "message": "{{message}}"}',
            note: 'Sociair SMS uses Bearer token authentication. Enter your token in API Key field.'
        },
        sparrow: {
            api_url: 'http://api.sparrowsms.com/v2/sms/',
            request_method: 'POST',
            content_type: 'application/json',
            request_body: '{"token": "{{api_key}}", "from": "{{sender_id}}", "to": "{{phone}}", "text": "{{message}}"}'
        },
        aakash: {
            api_url: 'https://aakashsms.com/admin/public/sms/v3/send',
            request_method: 'POST',
            content_type: 'application/json',
            request_body: '{"auth_token": "{{api_key}}", "to": "{{phone}}", "text": "{{message}}"}'
        },
        twilio: {
            api_url: 'https://api.twilio.com/2010-04-01/Accounts/{{api_key}}/Messages.json',
            request_method: 'POST',
            content_type: 'application/x-www-form-urlencoded',
            request_body: 'From={{sender_id}}&To={{phone}}&Body={{message}}'
        }
    };
    
    const preset = presets[provider];
    if (preset) {
        document.getElementById('sms_provider').value = provider;
        document.getElementById('sms_api_url').value = preset.api_url;
        document.querySelector('[name="sms_request_method"]').value = preset.request_method;
        document.querySelector('[name="sms_content_type"]').value = preset.content_type;
        document.querySelector('[name="sms_request_body_template"]').value = preset.request_body;
        
        // Expand advanced config
        document.getElementById('advancedConfig').classList.add('show');
        
        // Show/hide balance section for Sociair
        const balanceSection = document.getElementById('balanceSection');
        balanceSection.style.display = (provider === 'sociair') ? 'block' : 'none';
        
        alert('Preset loaded! Please enter your API key and other credentials.' + (preset.note ? '\n\nNote: ' + preset.note : ''));
    }
}

// Check SMS balance (for Sociair)
function checkBalance() {
    const balanceDisplay = document.getElementById('balanceDisplay');
    const ratesDisplay = document.getElementById('ratesDisplay');
    
    balanceDisplay.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Checking...';
    ratesDisplay.style.display = 'none';
    
    fetch('sms-settings.php?action=check_balance')
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                balanceDisplay.innerHTML = `<span class="badge bg-success fs-6">Rs. ${data.balance}</span>`;
                
                if (data.rates) {
                    let rateHtml = '<strong>Rates:</strong> ';
                    const rates = [];
                    if (data.rates.NTC) rates.push(`NTC: Rs.${data.rates.NTC}`);
                    if (data.rates.Ncell) rates.push(`Ncell: Rs.${data.rates.Ncell}`);
                    if (data.rates.SmartCell) rates.push(`SmartCell: Rs.${data.rates.SmartCell}`);
                    ratesDisplay.innerHTML = rateHtml + rates.join(' | ');
                    ratesDisplay.style.display = 'block';
                }
            } else {
                balanceDisplay.innerHTML = `<span class="text-danger"><i class="bi bi-x-circle me-1"></i>${data.message}</span>`;
            }
        })
        .catch(err => {
            balanceDisplay.innerHTML = `<span class="text-danger">Error: ${err.message}</span>`;
        });
}

// Change provider handler
document.getElementById('sms_provider').addEventListener('change', function() {
    const balanceSection = document.getElementById('balanceSection');
    balanceSection.style.display = (this.value === 'sociair') ? 'block' : 'none';
    
    if (this.value !== 'custom') {
        loadPreset(this.value);
    }
});

// Auto-check balance on page load if Sociair is selected
document.addEventListener('DOMContentLoaded', function() {
    const provider = document.getElementById('sms_provider').value;
    if (provider === 'sociair') {
        checkBalance();
    }
});
</script>
