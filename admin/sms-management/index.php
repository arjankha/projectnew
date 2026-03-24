<?php
/**
 * SMS Management Dashboard
 * Central hub for SMS settings and monitoring
 */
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

// Provider names
$providerNames = [
    'custom' => 'Custom API',
    'sociair' => 'Sociair SMS',
    'sparrow' => 'Sparrow SMS',
    'aakash' => 'Aakash SMS',
    'twilio' => 'Twilio',
    'nexmo' => 'Nexmo/Vonage'
];

// Stats
$stats = [
    'enabled' => ($smsSettings['enabled'] ?? '0') == '1',
    'queue_enabled' => ($smsSettings['queue_enabled'] ?? '0') == '1',
    'provider' => $smsSettings['provider'] ?? 'custom',
    'templates' => 0,
    'total' => 0,
    'sent' => 0,
    'failed' => 0,
    'pending' => 0,
    'today' => 0,
    'balance' => null,
    'queue_pending' => 0,
    'queue_processing' => 0
];

// Get counts
try {
    $stats['templates'] = $pdo->query("SELECT COUNT(*) FROM sms_templates WHERE is_active = 1")->fetchColumn() ?: 0;
} catch (Exception $e) {}

try {
    $row = $pdo->query("SELECT COUNT(*) as total, SUM(status='sent') as sent, SUM(status='failed') as failed, SUM(status='pending') as pending, SUM(DATE(created_at)=CURDATE()) as today FROM sms_logs")->fetch(PDO::FETCH_ASSOC);
    $stats['total'] = $row['total'] ?: 0;
    $stats['sent'] = $row['sent'] ?: 0;
    $stats['failed'] = $row['failed'] ?: 0;
    $stats['pending'] = $row['pending'] ?: 0;
    $stats['today'] = $row['today'] ?: 0;
} catch (Exception $e) {}

// Queue stats
try {
    $queueRow = $pdo->query("SELECT SUM(status='pending') as pending, SUM(status='processing') as processing FROM sms_queue")->fetch(PDO::FETCH_ASSOC);
    $stats['queue_pending'] = $queueRow['pending'] ?: 0;
    $stats['queue_processing'] = $queueRow['processing'] ?: 0;
} catch (Exception $e) {}

$stats['success_rate'] = $stats['total'] > 0 ? round(($stats['sent'] / $stats['total']) * 100, 1) : 0;

// Balance check for supported providers
if ($stats['enabled'] && in_array($stats['provider'], ['sociair', 'sparrow', 'aakash'])) {
    try {
        $result = checkSMSBalance();
        if ($result['success']) {
            $stats['balance'] = $result['balance'];
            $stats['rates'] = $result['rates'] ?? [];
        }
    } catch (Exception $e) {}
}

// Recent logs
$recentLogs = [];
try {
    $recentLogs = $pdo->query("SELECT phone, message, type, status, created_at FROM sms_logs ORDER BY created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}
?>

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">SMS Management</h3>
        <h6 class="op-7 mb-2">Configure SMS gateway, manage templates, and monitor delivery</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="<?php echo url('admin/sms-management/templates.php'); ?>" class="btn btn-label-info btn-round me-2">
            <i class="fa fa-file-alt me-2"></i>Templates
            <span class="badge bg-info ms-1"><?php echo $stats['templates']; ?></span>
        </a>
        <a href="<?php echo url('admin/sms-management/logs.php'); ?>" class="btn btn-label-secondary btn-round me-2">
            <i class="fa fa-history me-2"></i>Logs
        </a>
        <a href="<?php echo url('admin/sms-management/settings.php'); ?>" class="btn btn-primary btn-round">
            <i class="fa fa-cog me-2"></i>Settings
        </a>
    </div>
</div>

<!-- Status Alert -->
<?php if (!$stats['enabled']): ?>
<div class="alert alert-warning d-flex align-items-center mb-4">
    <i class="fas fa-exclamation-triangle fa-2x me-3"></i>
    <div class="flex-grow-1">
        <h5 class="alert-heading mb-1">SMS Service Disabled</h5>
        <p class="mb-0">SMS notifications are currently disabled. <a href="<?php echo url('admin/sms-management/settings.php'); ?>" class="alert-link">Enable SMS in settings</a> to start sending messages.</p>
    </div>
</div>
<?php else: ?>
<div class="alert alert-success d-flex align-items-center mb-4">
    <i class="fas fa-check-circle fa-2x me-3"></i>
    <div class="flex-grow-1">
        <h5 class="alert-heading mb-1">SMS Service Active</h5>
        <p class="mb-0">Provider: <strong><?php echo $providerNames[$stats['provider']] ?? ucfirst($stats['provider']); ?></strong>
        <?php if ($stats['balance'] !== null): ?>
         | Balance: <strong class="text-success">Rs. <?php echo number_format($stats['balance'], 2); ?></strong>
        <?php endif; ?>
        </p>
    </div>
</div>
<?php endif; ?>

<!-- Row 1: SMS Stats -->
<div class="row">
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-primary bubble-shadow-small">
                            <i class="fas fa-paper-plane"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Total Sent</p>
                            <h4 class="card-title"><?php echo number_format($stats['sent']); ?></h4>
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
                            <p class="card-category">Success Rate</p>
                            <h4 class="card-title"><?php echo $stats['success_rate']; ?>%</h4>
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
                        <div class="icon-big text-center icon-info bubble-shadow-small">
                            <i class="fas fa-calendar-day"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Sent Today</p>
                            <h4 class="card-title"><?php echo number_format($stats['today']); ?></h4>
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
                            <i class="fas fa-wallet"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Balance</p>
                            <h4 class="card-title"><?php echo $stats['balance'] !== null ? 'Rs. ' . number_format($stats['balance'], 0) : 'N/A'; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Row 2: Delivery Stats -->
<div class="row">
    <div class="col-sm-6 col-md-3">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-secondary bubble-shadow-small">
                            <i class="fas fa-sms"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Total Messages</p>
                            <h4 class="card-title"><?php echo number_format($stats['total']); ?></h4>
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
                        <div class="icon-big text-center icon-danger bubble-shadow-small">
                            <i class="fas fa-times-circle"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Failed</p>
                            <h4 class="card-title"><?php echo number_format($stats['failed']); ?></h4>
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
                            <h4 class="card-title"><?php echo number_format($stats['pending']); ?></h4>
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
                        <div class="icon-big text-center icon-info bubble-shadow-small">
                            <i class="fas fa-file-alt"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Templates</p>
                            <h4 class="card-title"><?php echo number_format($stats['templates']); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Quick Actions -->
    <div class="col-md-4">
        <div class="card card-round">
            <div class="card-header">
                <div class="card-head-row">
                    <div class="card-title">Quick Actions</div>
                </div>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="<?php echo url('admin/sms-management/settings.php'); ?>" class="btn btn-primary">
                        <i class="fas fa-cog me-2"></i>Gateway Settings
                    </a>
                    <a href="<?php echo url('admin/sms-management/templates.php'); ?>" class="btn btn-info">
                        <i class="fas fa-file-alt me-2"></i>Manage Templates
                    </a>
                    <a href="<?php echo url('admin/sms-management/queue.php'); ?>" class="btn btn-warning">
                        <i class="fas fa-list-alt me-2"></i>SMS Queue
                        <?php if ($stats['queue_pending'] > 0): ?>
                        <span class="badge bg-danger ms-1"><?php echo $stats['queue_pending']; ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="<?php echo url('admin/sms-management/logs.php'); ?>" class="btn btn-secondary">
                        <i class="fas fa-history me-2"></i>View All Logs
                    </a>
                    <a href="<?php echo url('admin/sms-management/settings.php#test-sms'); ?>" class="btn btn-success">
                        <i class="fas fa-vial me-2"></i>Send Test SMS
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Queue Status -->
        <?php if ($stats['queue_enabled']): ?>
        <div class="card card-round mt-3">
            <div class="card-header">
                <div class="card-head-row">
                    <div class="card-title"><i class="fas fa-list-alt me-2 text-info"></i>Queue Status</div>
                    <div class="card-tools">
                        <span class="badge bg-success">Enabled</span>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-6">
                        <h3 class="text-warning mb-0"><?php echo number_format($stats['queue_pending']); ?></h3>
                        <small class="text-muted">Pending</small>
                    </div>
                    <div class="col-6">
                        <h3 class="text-info mb-0"><?php echo number_format($stats['queue_processing']); ?></h3>
                        <small class="text-muted">Processing</small>
                    </div>
                </div>
                <hr>
                <p class="small text-muted mb-2"><i class="fas fa-info-circle me-1"></i>Queue Mode:</p>
                <ul class="small text-muted mb-0">
                    <li><strong>Direct:</strong> OTP, Verification, Emergency</li>
                    <li><strong>Queued:</strong> Appointments, Billing, HR, Bulk</li>
                </ul>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Provider Info -->
        <div class="card card-round mt-3">
            <div class="card-header">
                <div class="card-head-row">
                    <div class="card-title">Provider Status</div>
                </div>
            </div>
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="avatar avatar-sm bg-<?php echo $stats['enabled'] ? 'success' : 'secondary'; ?> rounded-circle me-2">
                        <i class="fas fa-<?php echo $stats['enabled'] ? 'check' : 'pause'; ?> text-white" style="font-size: 12px;"></i>
                    </div>
                    <div>
                        <span class="fw-bold"><?php echo $stats['enabled'] ? 'Active' : 'Disabled'; ?></span>
                    </div>
                </div>
                <table class="table table-sm table-borderless mb-0">
                    <tr>
                        <td class="text-muted ps-0">Provider</td>
                        <td class="text-end pe-0 fw-bold"><?php echo $providerNames[$stats['provider']] ?? ucfirst($stats['provider']); ?></td>
                    </tr>
                    <?php if ($stats['balance'] !== null): ?>
                    <tr>
                        <td class="text-muted ps-0">Balance</td>
                        <td class="text-end pe-0 text-success fw-bold">Rs. <?php echo number_format($stats['balance'], 2); ?></td>
                    </tr>
                    <?php if (!empty($stats['rates']['NTC'])): ?>
                    <tr>
                        <td class="text-muted ps-0">Rate/SMS</td>
                        <td class="text-end pe-0">Rs. <?php echo $stats['rates']['NTC']; ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Recent Activity -->
    <div class="col-md-8">
        <div class="card card-round">
            <div class="card-header">
                <div class="card-head-row card-tools-still-right">
                    <div class="card-title">Recent SMS Activity</div>
                    <div class="card-tools">
                        <a href="<?php echo url('admin/sms-management/logs.php'); ?>" class="btn btn-label-primary btn-round btn-sm">
                            View All <i class="fas fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recentLogs)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-inbox fa-3x mb-3 op-5"></i>
                    <p class="mb-0">No SMS activity yet</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Phone</th>
                                <th>Message</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentLogs as $log): ?>
                            <tr>
                                <td>
                                    <i class="fas fa-phone-alt text-muted me-1"></i>
                                    <?php echo htmlspecialchars($log['phone']); ?>
                                </td>
                                <td>
                                    <span class="text-muted" title="<?php echo htmlspecialchars($log['message'] ?? ''); ?>">
                                        <?php echo htmlspecialchars(substr($log['message'] ?? '', 0, 30)) . (strlen($log['message'] ?? '') > 30 ? '...' : ''); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-info"><?php echo ucfirst($log['type'] ?? 'General'); ?></span>
                                </td>
                                <td>
                                    <?php 
                                    $statusClass = match($log['status']) {
                                        'sent' => 'success',
                                        'failed' => 'danger',
                                        'pending' => 'warning',
                                        default => 'secondary'
                                    };
                                    ?>
                                    <span class="badge badge-<?php echo $statusClass; ?>"><?php echo ucfirst($log['status']); ?></span>
                                </td>
                                <td class="text-muted small"><?php echo date('M d, H:i', strtotime($log['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if ($stats['total'] > 0): ?>
        <!-- Delivery Progress -->
        <div class="card card-round mt-3">
            <div class="card-header">
                <div class="card-head-row">
                    <div class="card-title">Delivery Statistics</div>
                </div>
            </div>
            <div class="card-body">
                <div class="row text-center mb-3">
                    <div class="col-4">
                        <h4 class="fw-bold text-success mb-0"><?php echo number_format($stats['sent']); ?></h4>
                        <small class="text-muted">Delivered</small>
                    </div>
                    <div class="col-4">
                        <h4 class="fw-bold text-danger mb-0"><?php echo number_format($stats['failed']); ?></h4>
                        <small class="text-muted">Failed</small>
                    </div>
                    <div class="col-4">
                        <h4 class="fw-bold text-primary mb-0"><?php echo number_format($stats['total']); ?></h4>
                        <small class="text-muted">Total</small>
                    </div>
                </div>
                <div class="progress" style="height: 10px;">
                    <div class="progress-bar bg-success" style="width: <?php echo $stats['success_rate']; ?>%" title="Sent: <?php echo $stats['success_rate']; ?>%"></div>
                    <div class="progress-bar bg-danger" style="width: <?php echo $stats['total'] > 0 ? round(($stats['failed'] / $stats['total']) * 100, 1) : 0; ?>%"></div>
                    <div class="progress-bar bg-warning" style="width: <?php echo $stats['total'] > 0 ? round(($stats['pending'] / $stats['total']) * 100, 1) : 0; ?>%"></div>
                </div>
                <div class="d-flex justify-content-between mt-2 small text-muted">
                    <span><i class="fas fa-circle text-success me-1"></i>Sent</span>
                    <span><i class="fas fa-circle text-danger me-1"></i>Failed</span>
                    <span><i class="fas fa-circle text-warning me-1"></i>Pending</span>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
