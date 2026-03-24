<?php
/**
 * FonePay Management - Configuration Dashboard
 */

include '../../includes/initial.php';

checkPagePermission('fonepay.view');

$pdo = getDatabaseConnection();

// Handle messages
$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_api_config') {
    try {
        $config_data = [
            'merchant_code' => $_POST['merchant_code'],
            'merchant_name' => $_POST['merchant_name'],
            'api_key' => $_POST['api_key'],
            'secret_key' => $_POST['secret_key'],
            'base_url' => $_POST['base_url'],
            'is_sandbox' => isset($_POST['is_sandbox']) ? 1 : 0,
            'webhook_url' => $_POST['webhook_url'],
            'success_url' => $_POST['success_url'],
            'failure_url' => $_POST['failure_url'],
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        ];
        
        $check_stmt = $pdo->prepare("SELECT id FROM fonepay_config LIMIT 1");
        $check_stmt->execute();
        
        if ($check_stmt->rowCount() > 0) {
            $stmt = $pdo->prepare("
                UPDATE fonepay_config SET 
                merchant_code = ?, merchant_name = ?, api_key = ?, secret_key = ?,
                base_url = ?, is_sandbox = ?, webhook_url = ?, success_url = ?,
                failure_url = ?, is_active = ?, updated_at = NOW()
                WHERE id = (SELECT id FROM (SELECT id FROM fonepay_config LIMIT 1) as temp)
            ");
            $stmt->execute(array_values($config_data));
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO fonepay_config 
                (merchant_code, merchant_name, api_key, secret_key, base_url, is_sandbox, 
                 webhook_url, success_url, failure_url, is_active, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute(array_values($config_data));
        }
        
        $_SESSION['success_message'] = "FonePay configuration saved successfully!";
        header('Location: index.php');
        exit;
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Error: " . $e->getMessage();
        header('Location: index.php');
        exit;
    }
}

// Ensure tables exist
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS fonepay_config (
            id INT AUTO_INCREMENT PRIMARY KEY,
            merchant_code VARCHAR(50) NOT NULL,
            merchant_name VARCHAR(100) NOT NULL,
            api_key VARCHAR(255) NOT NULL,
            secret_key VARCHAR(255) NOT NULL,
            base_url VARCHAR(255) NOT NULL,
            is_sandbox BOOLEAN DEFAULT TRUE,
            webhook_url VARCHAR(255),
            success_url VARCHAR(255),
            failure_url VARCHAR(255),
            is_active BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS fonepay_transactions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            transaction_id VARCHAR(100) UNIQUE NOT NULL,
            patient_id INT,
            bill_id INT,
            amount DECIMAL(10,2) NOT NULL,
            currency VARCHAR(3) DEFAULT 'NPR',
            status ENUM('pending', 'success', 'failed', 'cancelled') DEFAULT 'pending',
            fonepay_response TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");
    
    // Get configuration
    $stmt = $pdo->query("SELECT * FROM fonepay_config LIMIT 1");
    $config = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get statistics
    $stats_stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_transactions,
            SUM(CASE WHEN status = 'success' THEN amount ELSE 0 END) as total_amount,
            COUNT(CASE WHEN status = 'success' THEN 1 END) as successful_count,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count,
            COUNT(CASE WHEN status = 'failed' THEN 1 END) as failed_count
        FROM fonepay_transactions
    ");
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get recent transactions
    $stmt = $pdo->query("
        SELECT ft.*, 
               COALESCE(CONCAT(p.first_name, ' ', COALESCE(p.last_name, '')), 'N/A') as patient_name,
               COALESCE(b.bill_number, 'N/A') as bill_number
        FROM fonepay_transactions ft 
        LEFT JOIN patients p ON ft.patient_id = p.id
        LEFT JOIN bills b ON ft.bill_id = b.id
        ORDER BY ft.created_at DESC 
        LIMIT 10
    ");
    $recent_transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $error_message = "Database error: " . $e->getMessage();
    $config = null;
    $recent_transactions = [];
    $stats = ['total_transactions' => 0, 'total_amount' => 0, 'successful_count' => 0, 'pending_count' => 0, 'failed_count' => 0];
}
?>

<div class="page-header">
    <h3 class="fw-bold mb-3">FonePay Configuration</h3>
    <ul class="breadcrumbs mb-3">
        <li class="nav-home">
            <a href="<?php echo url('admin/dashboard.php'); ?>"><i class="icon-home"></i></a>
        </li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item"><a href="#">Payment Gateway</a></li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item"><a href="#">FonePay</a></li>
    </ul>
</div>

<?php if ($success_message): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error_message): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Navigation Tabs -->
<div class="card mb-3">
    <div class="card-body py-2">
        <div class="btn-group" role="group">
            <a href="index.php" class="btn btn-primary">
                <i class="fas fa-cog me-1"></i> Configuration
            </a>
            <a href="transactions.php" class="btn btn-outline-secondary">
                <i class="fas fa-list me-1"></i> Transactions
            </a>
            <a href="qr-generator.php" class="btn btn-outline-secondary">
                <i class="fas fa-qrcode me-1"></i> QR Generator
            </a>
            <a href="tax-refund.php" class="btn btn-outline-secondary">
                <i class="fas fa-receipt me-1"></i> Tax Refund
            </a>
            <a href="documentation.php" class="btn btn-outline-secondary">
                <i class="fas fa-book me-1"></i> Docs
            </a>
        </div>
        <div class="float-end">
            <span class="badge bg-<?php echo ($config && $config['is_active']) ? 'success' : 'secondary'; ?> me-1">
                <?php echo ($config && $config['is_active']) ? 'Active' : 'Inactive'; ?>
            </span>
            <?php if ($config): ?>
                <span class="badge bg-<?php echo $config['is_sandbox'] ? 'warning' : 'info'; ?>">
                    <?php echo $config['is_sandbox'] ? 'Sandbox' : 'Production'; ?>
                </span>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row">
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-primary bubble-shadow-small">
                            <i class="fas fa-exchange-alt"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Total Transactions</p>
                            <h4 class="card-title"><?php echo number_format($stats['total_transactions'] ?? 0); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-success bubble-shadow-small">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Successful</p>
                            <h4 class="card-title"><?php echo number_format($stats['successful_count'] ?? 0); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-warning bubble-shadow-small">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Pending</p>
                            <h4 class="card-title"><?php echo number_format($stats['pending_count'] ?? 0); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-secondary bubble-shadow-small">
                            <i class="fas fa-rupee-sign"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Total Revenue</p>
                            <h4 class="card-title">₨<?php echo number_format($stats['total_amount'] ?? 0); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Configuration Form -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">API Configuration</h4>
                    <button type="button" class="btn btn-primary btn-sm ms-auto" onclick="testConnection()">
                        <i class="fas fa-wifi me-1"></i> Test Connection
                    </button>
                </div>
            </div>
            <div class="card-body">
                <form method="POST" id="fonepayConfigForm">
                    <input type="hidden" name="action" value="save_api_config">
                    
                    <h6 class="text-muted mb-3">Merchant Details</h6>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Merchant Code <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="merchant_code" 
                                       value="<?php echo htmlspecialchars($config['merchant_code'] ?? ''); ?>" 
                                       placeholder="e.g., BMCTH001" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Merchant Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="merchant_name" 
                                       value="<?php echo htmlspecialchars($config['merchant_name'] ?? ''); ?>" 
                                       placeholder="e.g., Birat Medical College" required>
                            </div>
                        </div>
                    </div>
                    
                    <h6 class="text-muted mb-3 mt-4">API Credentials</h6>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>API Key <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" name="api_key" id="apiKey"
                                           value="<?php echo htmlspecialchars($config['api_key'] ?? ''); ?>" required>
                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('apiKey')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Secret Key <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" name="secret_key" id="secretKey"
                                           value="<?php echo htmlspecialchars($config['secret_key'] ?? ''); ?>" required>
                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('secretKey')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <h6 class="text-muted mb-3 mt-4">API Endpoint</h6>
                    <div class="form-group">
                        <label>Base URL <span class="text-danger">*</span></label>
                        <input type="url" class="form-control" name="base_url" 
                               value="<?php echo htmlspecialchars($config['base_url'] ?? 'https://api.fonepay.com'); ?>" required>
                        <small class="form-text text-muted">Production: https://api.fonepay.com | Sandbox: https://sandbox.fonepay.com</small>
                    </div>
                    
                    <h6 class="text-muted mb-3 mt-4">Callback URLs</h6>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Webhook URL</label>
                                <input type="url" class="form-control" name="webhook_url" 
                                       value="<?php echo htmlspecialchars($config['webhook_url'] ?? url('api/fonepay/webhook.php')); ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Success URL</label>
                                <input type="url" class="form-control" name="success_url" 
                                       value="<?php echo htmlspecialchars($config['success_url'] ?? url('billing/payment-success.php')); ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Failure URL</label>
                                <input type="url" class="form-control" name="failure_url" 
                                       value="<?php echo htmlspecialchars($config['failure_url'] ?? url('billing/payment-failed.php')); ?>">
                            </div>
                        </div>
                    </div>
                    
                    <h6 class="text-muted mb-3 mt-4">Settings</h6>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_sandbox" 
                                       id="is_sandbox" value="1" <?php echo ($config && $config['is_sandbox']) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="is_sandbox">
                                    Sandbox Mode (Testing)
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" 
                                       id="is_active" value="1" <?php echo ($config && $config['is_active']) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="is_active">
                                    Enable FonePay
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Save Configuration
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Webhook Info -->
        <div class="card mt-3">
            <div class="card-header">
                <h4 class="card-title">Webhook Information</h4>
            </div>
            <div class="card-body">
                <p class="mb-2"><strong>Your Webhook URL:</strong></p>
                <div class="input-group">
                    <input type="text" class="form-control" id="webhookUrl" value="<?php echo url('api/fonepay/webhook.php'); ?>" readonly>
                    <button class="btn btn-outline-primary" type="button" onclick="copyWebhook()">
                        <i class="fas fa-copy me-1"></i> Copy
                    </button>
                </div>
                <small class="form-text text-muted">
                    <i class="fas fa-info-circle me-1"></i>
                    Configure this URL in your FonePay merchant dashboard to receive payment notifications.
                </small>
            </div>
        </div>
    </div>
    
    <!-- Recent Transactions -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <h4 class="card-title">Recent Transactions</h4>
                    <a href="transactions.php" class="btn btn-primary btn-sm ms-auto">View All</a>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recent_transactions)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No transactions yet</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <tbody>
                                <?php foreach ($recent_transactions as $txn): ?>
                                <tr>
                                    <td>
                                        <small class="text-muted"><?php echo htmlspecialchars(substr($txn['transaction_id'], 0, 12)); ?>...</small><br>
                                        <small><?php echo date('M j, g:i A', strtotime($txn['created_at'])); ?></small>
                                    </td>
                                    <td class="text-end">
                                        <strong>₨<?php echo number_format($txn['amount']); ?></strong><br>
                                        <span class="badge bg-<?php 
                                            echo match($txn['status']) {
                                                'success' => 'success',
                                                'pending' => 'warning',
                                                'failed' => 'danger',
                                                default => 'secondary'
                                            };
                                        ?>"><?php echo ucfirst($txn['status']); ?></span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Quick Help -->
        <div class="card mt-3">
            <div class="card-header">
                <h4 class="card-title">Quick Help</h4>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="documentation.php" class="btn btn-outline-secondary btn-sm text-start">
                        <i class="fas fa-book me-2"></i>API Documentation
                    </a>
                    <a href="https://fonepay.com/merchantportal" target="_blank" class="btn btn-outline-secondary btn-sm text-start">
                        <i class="fas fa-external-link-alt me-2"></i>FonePay Merchant Portal
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    input.type = input.type === 'password' ? 'text' : 'password';
}

function copyWebhook() {
    const input = document.getElementById('webhookUrl');
    input.select();
    document.execCommand('copy');
    $.notify({ message: 'Webhook URL copied to clipboard!' }, { type: 'success' });
}

function testConnection() {
    const btn = event.target;
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Testing...';
    btn.disabled = true;
    
    $.ajax({
        url: 'ajax/test_connection.php',
        method: 'POST',
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                $.notify({ message: 'Connection successful! Environment: ' + response.environment }, { type: 'success' });
            } else {
                $.notify({ message: 'Connection failed: ' + response.message }, { type: 'danger' });
            }
        },
        error: function() {
            $.notify({ message: 'Unable to test connection. Please check your configuration.' }, { type: 'danger' });
        },
        complete: function() {
            btn.innerHTML = originalText;
            btn.disabled = false;
        }
    });
}
</script>
