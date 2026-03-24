<?php
/**
 * SMS Settings
 * Configure SMS gateway provider, API credentials, and test functionality
 */

// ===== AJAX HANDLERS (must be before any HTML output) =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    // Load required files for AJAX
    session_start();
    require_once '../../config/config.php';
    require_once '../../includes/settings_helper.php';
    require_once '../../includes/sms_helper.php';
    
    header('Content-Type: application/json');
    
    // Check if logged in (user_id 1 is admin with all permissions)
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'error' => 'Not logged in']);
        exit;
    }
    
    $pdo = getDatabaseConnection();
    
    try {
        $action = $_POST['ajax_action'];
        
        if ($action === 'check_balance') {
            $result = checkSMSBalance();
            echo json_encode($result);
            exit;
        }
        
        if ($action === 'test_sms') {
            $phone = trim($_POST['phone'] ?? '');
            if (empty($phone)) {
                echo json_encode(['success' => false, 'error' => 'Phone number required']);
                exit;
            }
            try {
                $result = sendTestSMS($phone);
                if ($result === null) {
                    echo json_encode(['success' => false, 'error' => 'No response from sendTestSMS']);
                } else {
                    echo json_encode($result);
                }
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'error' => 'Exception: ' . $e->getMessage()]);
            } catch (Error $e) {
                echo json_encode(['success' => false, 'error' => 'Error: ' . $e->getMessage()]);
            }
            exit;
        }
        
        if ($action === 'save_settings') {
            $settings = [
                'sms_enabled' => isset($_POST['enabled']) ? '1' : '0',
                'sms_provider' => $_POST['provider'] ?? 'custom',
                'sms_api_url' => trim($_POST['api_url'] ?? ''),
                'sms_sender_id' => trim($_POST['sender_id'] ?? ''),
                'sms_balance_url' => trim($_POST['balance_url'] ?? ''),
                'sms_queue_enabled' => isset($_POST['queue_enabled']) ? '1' : '0',
                'sms_direct_types' => trim($_POST['direct_types'] ?? 'otp,verification,emergency'),
            ];
            
            // Handle API key - clean whitespace
            if (!empty($_POST['api_key'])) {
                $apiKey = preg_replace('/[\x00-\x1F\x7F\xA0\s]+/', '', $_POST['api_key']);
                $settings['sms_api_key'] = $apiKey;
            }
            
            $stmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            foreach ($settings as $key => $value) {
                $stmt->execute([$key, $value]);
            }
            
            echo json_encode(['success' => true, 'message' => 'Settings saved successfully']);
            exit;
        }
        
        echo json_encode(['success' => false, 'error' => 'Unknown action']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// Load initial.php for full page
include '../../includes/initial.php';
require_once '../../includes/sms_helper.php';

// Check permission
if (!hasPermission('sms.settings') && !hasPermission('admin.access') && !isset($_SESSION['user_id'])) {
    header('HTTP/1.1 403 Forbidden');
    include '../../403.php';
    exit;
}

$pdo = getDatabaseConnection();
$smsSettings = getSMSSettings();

$providers = [
    'sociair' => [
        'name' => 'Sociair SMS',
        'country' => 'Nepal',
        'api_url' => 'https://sms.sociair.com/api/sms',
        'balance_url' => 'https://sms.sociair.com/api/balance',
        'supports_balance' => true
    ],
    'sparrow' => [
        'name' => 'Sparrow SMS',
        'country' => 'Nepal',
        'api_url' => 'https://api.sparrowsms.com/v2/sms/',
        'balance_url' => 'https://api.sparrowsms.com/v2/credit/',
        'supports_balance' => true
    ],
    'aakash' => [
        'name' => 'Aakash SMS',
        'country' => 'Nepal',
        'api_url' => 'https://aakashsms.com/api/v3/sms/send',
        'balance_url' => 'https://aakashsms.com/api/v3/account/balance',
        'supports_balance' => true
    ],
    'twilio' => [
        'name' => 'Twilio',
        'country' => 'International',
        'api_url' => '',
        'supports_balance' => false
    ],
    'custom' => [
        'name' => 'Custom API',
        'country' => 'Any',
        'api_url' => '',
        'supports_balance' => false
    ]
];

$currentProvider = $smsSettings['provider'] ?? 'custom';
$isEnabled = ($smsSettings['enabled'] ?? '0') == '1';
?>

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">SMS Settings</h3>
        <h6 class="op-7 mb-2">Configure SMS gateway and API credentials</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="<?php echo url('admin/sms-management/index.php'); ?>" class="btn btn-label-secondary btn-round me-2">
            <i class="fa fa-arrow-left me-2"></i>Back to Dashboard
        </a>
        <button type="button" id="checkBalanceBtn" class="btn btn-label-info btn-round me-2">
            <i class="fa fa-sync me-2"></i>Check Balance
        </button>
        <button type="submit" form="settingsForm" class="btn btn-primary btn-round">
            <i class="fa fa-save me-2"></i>Save Settings
        </button>
    </div>
</div>

<!-- Status Banner -->
<div class="alert alert-<?php echo $isEnabled ? 'success' : 'warning'; ?> d-flex align-items-center mb-4" id="statusBanner">
    <i class="fas fa-<?php echo $isEnabled ? 'check-circle' : 'exclamation-triangle'; ?> fa-2x me-3"></i>
    <div class="flex-grow-1">
        <h5 class="alert-heading mb-1" id="statusText"><?php echo $isEnabled ? 'SMS Service Active' : 'SMS Service Disabled'; ?></h5>
        <p class="mb-0" id="statusDetails">
            Provider: <strong><?php echo $providers[$currentProvider]['name'] ?? 'Custom'; ?></strong>
            <span id="balanceDisplay" style="display:none;"> | Balance: <strong id="balanceAmount">--</strong></span>
        </p>
    </div>
</div>

<div class="row">
    <!-- Settings Form -->
    <div class="col-lg-8">
        <form id="settingsForm">
            <div class="card card-round">
                <div class="card-header">
                    <div class="card-head-row">
                        <div class="card-title">Gateway Configuration</div>
                        <div class="card-tools">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="smsEnabled" name="enabled" <?php echo $isEnabled ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-bold" for="smsEnabled">Enable SMS</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Provider Selection -->
                    <div class="mb-4">
                        <label class="form-label fw-bold">SMS Provider</label>
                        <div class="row g-2">
                            <?php foreach ($providers as $key => $provider): ?>
                            <div class="col-md-4 col-6">
                                <div class="form-check p-3 border rounded provider-option <?php echo $currentProvider === $key ? 'border-primary bg-primary-light' : ''; ?>" style="cursor:pointer;">
                                    <input class="form-check-input" type="radio" name="provider" 
                                           id="provider_<?php echo $key; ?>" value="<?php echo $key; ?>"
                                           data-url="<?php echo $provider['api_url'] ?? ''; ?>"
                                           data-balance="<?php echo $provider['balance_url'] ?? ''; ?>"
                                           <?php echo $currentProvider === $key ? 'checked' : ''; ?>>
                                    <label class="form-check-label w-100" for="provider_<?php echo $key; ?>" style="cursor:pointer;">
                                        <strong><?php echo $provider['name']; ?></strong>
                                        <small class="text-muted d-block"><?php echo $provider['country']; ?></small>
                                    </label>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <hr class="my-4">
                    
                    <!-- API Configuration -->
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">API URL</label>
                            <input type="url" class="form-control" name="api_url" id="apiUrl"
                                   value="<?php echo htmlspecialchars($smsSettings['api_url'] ?? ''); ?>" 
                                   placeholder="https://api.provider.com/sms">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Balance Check URL</label>
                            <input type="url" class="form-control" name="balance_url" id="balanceUrl"
                                   value="<?php echo htmlspecialchars($smsSettings['balance_url'] ?? ''); ?>" 
                                   placeholder="https://api.provider.com/balance">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">API Key / Token</label>
                            <div class="input-group">
                                <input type="password" class="form-control" name="api_key" id="apiKey"
                                       value="<?php echo htmlspecialchars($smsSettings['api_key'] ?? ''); ?>" 
                                       placeholder="Your API key">
                                <button class="btn btn-default" type="button" onclick="togglePassword('apiKey', this)">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <small class="text-muted">Whitespace will be automatically removed</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Sender ID</label>
                            <input type="text" class="form-control" name="sender_id" id="senderId"
                                   value="<?php echo htmlspecialchars($smsSettings['sender_id'] ?? ''); ?>" 
                                   placeholder="MYMEDIQ">
                        </div>
                    </div>
                </div>
            </div>
        </form>
        
        <!-- Test SMS Section -->
        <div class="card card-round mt-4" id="test-sms">
            <div class="card-header">
                <div class="card-head-row">
                    <div class="card-title"><i class="fas fa-vial me-2"></i>Send Test SMS</div>
                </div>
            </div>
            <div class="card-body">
                <form id="testSmsForm">
                    <div class="row align-items-end">
                        <div class="col-md-8 mb-3 mb-md-0">
                            <label class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" id="testPhone" placeholder="98XXXXXXXX" required>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-success w-100" id="testBtn">
                                <i class="fas fa-paper-plane me-2"></i>Send Test
                            </button>
                        </div>
                    </div>
                </form>
                <div id="testResult" class="mt-3" style="display:none;"></div>
            </div>
        </div>
    </div>
    
    <!-- Sidebar -->
    <div class="col-lg-4">
        <!-- Provider Info -->
        <div class="card card-round">
            <div class="card-header">
                <div class="card-head-row">
                    <div class="card-title">Provider Info</div>
                </div>
            </div>
            <div class="card-body" id="providerInfo">
                <?php $p = $providers[$currentProvider] ?? $providers['custom']; ?>
                <h5 class="mb-2"><?php echo $p['name']; ?></h5>
                <p class="text-muted mb-3"><?php echo $p['country']; ?></p>
                <?php if (!empty($p['api_url'])): ?>
                <p class="small mb-2"><span class="text-muted">API:</span><br><code class="small"><?php echo $p['api_url']; ?></code></p>
                <?php endif; ?>
                <?php if ($p['supports_balance']): ?>
                <span class="badge badge-success"><i class="fas fa-check me-1"></i>Balance Check</span>
                <?php else: ?>
                <span class="badge badge-secondary"><i class="fas fa-times me-1"></i>No Balance Check</span>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Queue Settings -->
        <div class="card card-round mt-3">
            <div class="card-header">
                <div class="card-head-row">
                    <div class="card-title"><i class="fas fa-list-alt me-2 text-info"></i>Queue Settings</div>
                </div>
            </div>
            <div class="card-body">
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" id="queueEnabled" name="queue_enabled" 
                           form="settingsForm" <?php echo ($smsSettings['queue_enabled'] ?? '0') == '1' ? 'checked' : ''; ?>>
                    <label class="form-check-label fw-bold" for="queueEnabled">Enable Queue</label>
                </div>
                <p class="small text-muted mb-3">When enabled, non-urgent SMS are queued for background processing.</p>
                
                <label class="form-label small fw-bold">Direct Send Types</label>
                <input type="text" class="form-control form-control-sm" name="direct_types" form="settingsForm"
                       value="<?php echo htmlspecialchars($smsSettings['direct_types'] ?? 'otp,verification,emergency'); ?>"
                       placeholder="otp,verification,emergency">
                <small class="text-muted">Comma-separated. These types are sent immediately.</small>
                
                <hr class="my-3">
                
                <a href="<?php echo url('admin/sms-management/queue.php'); ?>" class="btn btn-sm btn-info w-100">
                    <i class="fas fa-list-alt me-2"></i>Manage Queue
                </a>
            </div>
        </div>
        
        <!-- Quick Links -->
        <div class="card card-round mt-3">
            <div class="card-header">
                <div class="card-head-row">
                    <div class="card-title">Quick Links</div>
                </div>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="<?php echo url('admin/sms-management/templates.php'); ?>" class="btn btn-info">
                        <i class="fas fa-file-alt me-2"></i>Manage Templates
                    </a>
                    <a href="<?php echo url('admin/sms-management/logs.php'); ?>" class="btn btn-secondary">
                        <i class="fas fa-history me-2"></i>View SMS Logs
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Tips -->
        <div class="card card-round mt-3 bg-light">
            <div class="card-body">
                <h6 class="fw-bold"><i class="fas fa-lightbulb text-warning me-2"></i>Setup Tips</h6>
                <ul class="small text-muted mb-0 ps-3">
                    <li>Select provider for auto-fill URLs</li>
                    <li>API keys are cleaned of whitespace</li>
                    <li>Check balance to verify credentials</li>
                    <li>Send a test SMS before going live</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
const providers = <?php echo json_encode($providers); ?>;

// Provider change - auto-fill URLs
document.querySelectorAll('input[name="provider"]').forEach(radio => {
    radio.addEventListener('change', function() {
        const p = providers[this.value];
        if (p) {
            if (p.api_url) document.getElementById('apiUrl').value = p.api_url;
            if (p.balance_url) document.getElementById('balanceUrl').value = p.balance_url;
        }
        // Update visual selection
        document.querySelectorAll('.provider-option').forEach(el => el.classList.remove('border-primary', 'bg-primary-light'));
        this.closest('.provider-option').classList.add('border-primary', 'bg-primary-light');
    });
});

// Toggle password
function togglePassword(id, btn) {
    const input = document.getElementById(id);
    const icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}

// Save settings
document.getElementById('settingsForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.querySelector('button[form="settingsForm"]');
    const origHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Saving...';
    
    const formData = new FormData(this);
    formData.append('ajax_action', 'save_settings');
    
    try {
        const response = await fetch('settings.php', { method: 'POST', body: formData });
        const result = await response.json();
        
        if (result.success) {
            showNotification('success', result.message || 'Settings saved!');
            // Update status banner
            const enabled = document.getElementById('smsEnabled').checked;
            const banner = document.getElementById('statusBanner');
            banner.className = 'alert alert-' + (enabled ? 'success' : 'warning') + ' d-flex align-items-center mb-4';
            banner.querySelector('i').className = 'fas fa-' + (enabled ? 'check-circle' : 'exclamation-triangle') + ' fa-2x me-3';
            document.getElementById('statusText').textContent = enabled ? 'SMS Service Active' : 'SMS Service Disabled';
        } else {
            showNotification('error', result.error || 'Save failed');
        }
    } catch (err) {
        showNotification('error', 'Network error: ' + err.message);
    }
    
    btn.disabled = false;
    btn.innerHTML = origHtml;
});

// Check balance
document.getElementById('checkBalanceBtn').addEventListener('click', async function() {
    const origHtml = this.innerHTML;
    this.disabled = true;
    this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Checking...';
    
    try {
        const formData = new FormData();
        formData.append('ajax_action', 'check_balance');
        
        const response = await fetch('settings.php', { method: 'POST', body: formData });
        const result = await response.json();
        
        if (result.success) {
            document.getElementById('balanceDisplay').style.display = 'inline';
            document.getElementById('balanceAmount').textContent = 'Rs. ' + parseFloat(result.balance).toFixed(2);
            showNotification('success', 'Balance: Rs. ' + parseFloat(result.balance).toFixed(2));
        } else {
            showNotification('error', result.error || result.message || 'Failed to get balance');
        }
    } catch (err) {
        showNotification('error', 'Error: ' + err.message);
    }
    
    this.disabled = false;
    this.innerHTML = origHtml;
});

// Test SMS
document.getElementById('testSmsForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('testBtn');
    const resultDiv = document.getElementById('testResult');
    const origHtml = btn.innerHTML;
    
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Sending...';
    resultDiv.style.display = 'none';
    
    try {
        const formData = new FormData();
        formData.append('ajax_action', 'test_sms');
        formData.append('phone', document.getElementById('testPhone').value);
        
        const response = await fetch('settings.php', { method: 'POST', body: formData });
        const result = await response.json();
        
        resultDiv.style.display = 'block';
        if (result.success) {
            resultDiv.className = 'mt-3 alert alert-success';
            resultDiv.innerHTML = '<i class="fas fa-check-circle me-2"></i>Test SMS sent successfully!';
            showNotification('success', 'Test SMS sent!');
        } else {
            resultDiv.className = 'mt-3 alert alert-danger';
            resultDiv.innerHTML = '<i class="fas fa-times-circle me-2"></i>' + (result.error || 'Failed to send');
            showNotification('error', result.error || 'Failed to send test SMS');
        }
    } catch (err) {
        resultDiv.style.display = 'block';
        resultDiv.className = 'mt-3 alert alert-danger';
        resultDiv.innerHTML = '<i class="fas fa-exclamation-circle me-2"></i>Error: ' + err.message;
    }
    
    btn.disabled = false;
    btn.innerHTML = origHtml;
});

// Notification helper
function showNotification(type, message) {
    if (typeof toastr !== 'undefined') {
        toastr[type](message);
    } else if (typeof $.notify !== 'undefined') {
        $.notify({ message: message }, { type: type === 'error' ? 'danger' : type });
    } else {
        alert(message);
    }
}

// Auto-check balance on load if enabled
<?php if ($isEnabled && in_array($currentProvider, ['sociair', 'sparrow', 'aakash'])): ?>
document.addEventListener('DOMContentLoaded', () => {
    setTimeout(() => document.getElementById('checkBalanceBtn').click(), 500);
});
<?php endif; ?>
</script>
