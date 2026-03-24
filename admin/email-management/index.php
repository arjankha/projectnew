<?php
/**
 * Email Management Dashboard
 * Central hub for all email-related settings and features
 */
include '../../includes/initial.php';

// Check permission - allow if user has any admin-level access
if (!hasPermission('settings.email') && !hasPermission('admin.access') && !hasPermission('settings.view') && !isset($_SESSION['user_id'])) {
    header('HTTP/1.1 403 Forbidden');
    include '../../403.php';
    exit;
}

$pdo = getDatabaseConnection();;

// Get comprehensive email statistics
$stats = [
    'smtp_enabled' => getSetting('smtp_enabled') == '1',
    'smtp_host' => getSetting('smtp_host'),
    'smtp_port' => getSetting('smtp_port'),
    'smtp_from_email' => getSetting('smtp_from_email'),
    'smtp_from_name' => getSetting('smtp_from_name'),
    'templates_count' => 0,
    'logs_total' => 0,
    'logs_sent' => 0,
    'logs_failed' => 0,
    'logs_today' => 0,
    'recent_logs' => []
];

// Count email templates
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM email_templates");
    $stats['templates_count'] = $stmt->fetchColumn();
} catch (Exception $e) {}

// Get email queue statistics
try {
    // Total emails in queue
    $stmt = $pdo->query("SELECT COUNT(*) FROM email_queue");
    $stats['logs_total'] = $stmt->fetchColumn();
    
    // Sent emails
    $stmt = $pdo->query("SELECT COUNT(*) FROM email_queue WHERE status = 'sent'");
    $stats['logs_sent'] = $stmt->fetchColumn();
    
    // Failed emails
    $stmt = $pdo->query("SELECT COUNT(*) FROM email_queue WHERE status = 'failed'");
    $stats['logs_failed'] = $stmt->fetchColumn();
    
    // Pending emails
    $stmt = $pdo->query("SELECT COUNT(*) FROM email_queue WHERE status = 'pending'");
    $stats['logs_pending'] = $stmt->fetchColumn();
    
    // Today's emails
    $stmt = $pdo->query("SELECT COUNT(*) FROM email_queue WHERE DATE(created_at) = CURDATE()");
    $stats['logs_today'] = $stmt->fetchColumn();
    
    // Recent queue items
    $stmt = $pdo->query("SELECT * FROM email_queue ORDER BY created_at DESC LIMIT 5");
    $stats['recent_logs'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Calculate success rate
$stats['success_rate'] = $stats['logs_total'] > 0 
    ? round(($stats['logs_sent'] / $stats['logs_total']) * 100, 1) 
    : 0;
?>

<div class="email-dashboard">
    <!-- Page Header -->
    <div class="page-header">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h3 class="fw-bold mb-1">
                    <i class="fas fa-envelope me-2 text-primary"></i>Email Management
                </h3>
                <p class="text-muted mb-0">Configure email settings, manage templates, and monitor delivery</p>
            </div>
            <div>
                <a href="<?php echo url('admin/email-management/smtp-settings.php'); ?>" class="btn btn-primary">
                    <i class="fas fa-cog me-1"></i> SMTP Settings
                </a>
            </div>
        </div>
        <ul class="breadcrumbs mt-3 mb-0">
            <li class="nav-home"><a href="<?php echo url('admin/dashboard.php'); ?>"><i class="fas fa-home"></i></a></li>
            <li class="separator"><i class="fas fa-chevron-right"></i></li>
            <li class="nav-item"><a href="#">Email Management</a></li>
        </ul>
    </div>

    <!-- SMTP Status Banner -->
    <div class="alert <?php echo $stats['smtp_enabled'] ? 'alert-success' : 'alert-warning'; ?> d-flex align-items-center mb-4" role="alert">
        <i class="fas <?php echo $stats['smtp_enabled'] ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?> fa-2x me-3"></i>
        <div class="flex-grow-1">
            <h5 class="alert-heading mb-1">
                <?php echo $stats['smtp_enabled'] ? 'SMTP is Active' : 'SMTP is Disabled'; ?>
            </h5>
            <p class="mb-0">
                <?php if ($stats['smtp_enabled']): ?>
                    Email sending is enabled via <strong><?php echo htmlspecialchars($stats['smtp_host']); ?></strong>
                <?php else: ?>
                    Enable SMTP to send emails from the system. <a href="<?php echo url('admin/email-management/smtp-settings.php'); ?>" class="alert-link">Configure now</a>
                <?php endif; ?>
            </p>
        </div>
        <span class="status-badge <?php echo $stats['smtp_enabled'] ? 'bg-success text-white' : 'bg-warning'; ?>">
            <?php echo $stats['smtp_enabled'] ? 'ONLINE' : 'OFFLINE'; ?>
        </span>
    </div>

    <!-- Statistics Cards using system standard stat-card-split -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-split">
                <div class="split-icon bg-primary">
                    <i class="fas fa-paper-plane"></i>
                </div>
                <div class="split-content">
                    <span class="stat-label">Total Emails</span>
                    <span class="stat-value"><?php echo number_format($stats['logs_total']); ?></span>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-split">
                <div class="split-icon bg-success">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="split-content">
                    <span class="stat-label">Delivered</span>
                    <span class="stat-value"><?php echo number_format($stats['logs_sent']); ?></span>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-split">
                <div class="split-icon bg-danger">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="split-content">
                    <span class="stat-label">Failed</span>
                    <span class="stat-value"><?php echo number_format($stats['logs_failed']); ?></span>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-split">
                <div class="split-icon bg-info">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="split-content">
                    <span class="stat-label">Today</span>
                    <span class="stat-value"><?php echo number_format($stats['logs_today']); ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Main Features -->
        <div class="col-lg-8 mb-4">
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0"><i class="fas fa-th-large me-2 text-primary"></i>Email Features</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <!-- SMTP Settings Card -->
                        <div class="col-md-4 mb-3">
                            <div class="feature-card h-100 p-4 text-center">
                                <div class="feature-icon bg-primary bg-opacity-10 text-primary">
                                    <i class="fas fa-server"></i>
                                </div>
                                <h5 class="fw-bold">SMTP Settings</h5>
                                <p class="text-muted small mb-3">Configure mail server, authentication, and test email delivery</p>
                                <span class="badge <?php echo $stats['smtp_enabled'] ? 'bg-success' : 'bg-secondary'; ?> mb-3">
                                    <?php echo $stats['smtp_enabled'] ? 'Configured' : 'Not Set'; ?>
                                </span>
                                <div>
                                    <a href="<?php echo url('admin/email-management/smtp-settings.php'); ?>" class="btn btn-sm btn-primary">
                                        <i class="fas fa-cog me-1"></i> Configure
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Email Templates Card -->
                        <div class="col-md-4 mb-3">
                            <div class="feature-card h-100 p-4 text-center">
                                <div class="feature-icon bg-success bg-opacity-10 text-success">
                                    <i class="fas fa-file-code"></i>
                                </div>
                                <h5 class="fw-bold">Email Templates</h5>
                                <p class="text-muted small mb-3">Create and manage reusable email templates with variables</p>
                                <span class="badge bg-info mb-3">
                                    <?php echo $stats['templates_count']; ?> Templates
                                </span>
                                <div>
                                    <a href="<?php echo url('admin/email-management/templates.php'); ?>" class="btn btn-sm btn-success">
                                        <i class="fas fa-edit me-1"></i> Manage
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Email Logs Card -->
                        <div class="col-md-4 mb-3">
                            <div class="feature-card h-100 p-4 text-center">
                                <div class="feature-icon bg-info bg-opacity-10 text-info">
                                    <i class="fas fa-history"></i>
                                </div>
                                <h5 class="fw-bold">Email Logs</h5>
                                <p class="text-muted small mb-3">Track sent emails, view delivery status, debug failures</p>
                                <span class="badge bg-secondary mb-3">
                                    <?php echo number_format($stats['logs_total']); ?> Records
                                </span>
                                <div>
                                    <a href="<?php echo url('admin/email-management/logs.php'); ?>" class="btn btn-sm btn-info">
                                        <i class="fas fa-list me-1"></i> View Logs
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="card mt-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0"><i class="fas fa-clock me-2 text-primary"></i>Recent Email Activity</h5>
                    <a href="<?php echo url('admin/email-management/logs.php'); ?>" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body">
                    <?php if (empty($stats['recent_logs'])): ?>
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-inbox fa-3x mb-3 opacity-50"></i>
                            <p class="mb-0">No email activity yet</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($stats['recent_logs'] as $log): ?>
                        <div class="recent-log-item <?php echo $log['status']; ?>">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="mb-1">
                                        <i class="fas <?php echo $log['status'] === 'sent' ? 'fa-check text-success' : 'fa-times text-danger'; ?> me-2"></i>
                                        <?php echo htmlspecialchars($log['to_email']); ?>
                                    </h6>
                                    <p class="text-muted small mb-0"><?php echo htmlspecialchars($log['subject'] ?? 'No subject'); ?></p>
                                </div>
                                <small class="text-muted">
                                    <?php echo date('M d, H:i', strtotime($log['created_at'])); ?>
                                </small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Current Configuration -->
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0"><i class="fas fa-info-circle me-2 text-primary"></i>Current Configuration</h5>
                </div>
                <div class="card-body">
                    <div class="config-item">
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">SMTP Host</span>
                            <strong><?php echo $stats['smtp_host'] ? htmlspecialchars($stats['smtp_host']) : '<span class="text-danger">Not set</span>'; ?></strong>
                        </div>
                    </div>
                    <div class="config-item">
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Port</span>
                            <strong><?php echo $stats['smtp_port'] ?: '<span class="text-danger">Not set</span>'; ?></strong>
                        </div>
                    </div>
                    <div class="config-item">
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">From Email</span>
                            <strong class="text-truncate" style="max-width: 150px;"><?php echo $stats['smtp_from_email'] ? htmlspecialchars($stats['smtp_from_email']) : '<span class="text-danger">Not set</span>'; ?></strong>
                        </div>
                    </div>
                    <div class="config-item">
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">From Name</span>
                            <strong><?php echo $stats['smtp_from_name'] ? htmlspecialchars($stats['smtp_from_name']) : '<span class="text-muted">Default</span>'; ?></strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Success Rate -->
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0"><i class="fas fa-chart-pie me-2 text-primary"></i>Delivery Rate</h5>
                </div>
                <div class="card-body text-center">
                    <div class="position-relative d-inline-block mb-3">
                        <svg class="progress-ring" viewBox="0 0 120 120">
                            <circle cx="60" cy="60" r="54" fill="none" stroke="#e9ecef" stroke-width="8"/>
                            <circle cx="60" cy="60" r="54" fill="none" stroke="<?php echo $stats['success_rate'] >= 90 ? '#28a745' : ($stats['success_rate'] >= 70 ? '#ffc107' : '#dc3545'); ?>" 
                                stroke-width="8" stroke-linecap="round"
                                stroke-dasharray="<?php echo ($stats['success_rate'] / 100) * 339.292; ?> 339.292"
                                transform="rotate(-90 60 60)"/>
                        </svg>
                        <div class="position-absolute top-50 start-50 translate-middle">
                            <h3 class="mb-0 fw-bold"><?php echo $stats['success_rate']; ?>%</h3>
                            <small class="text-muted">Success</small>
                        </div>
                    </div>
                    <div class="row text-center">
                        <div class="col-6">
                            <h5 class="text-success mb-0"><?php echo number_format($stats['logs_sent']); ?></h5>
                            <small class="text-muted">Delivered</small>
                        </div>
                        <div class="col-6">
                            <h5 class="text-danger mb-0"><?php echo number_format($stats['logs_failed']); ?></h5>
                            <small class="text-muted">Failed</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0"><i class="fas fa-bolt me-2 text-warning"></i>Quick Actions</h5>
                </div>
                <div class="card-body">
                    <a href="<?php echo url('admin/email-management/smtp-settings.php'); ?>" class="btn btn-outline-primary w-100 mb-2">
                        <i class="fas fa-paper-plane me-2"></i> Send Test Email
                    </a>
                    <a href="<?php echo url('admin/email-management/templates.php?action=new'); ?>" class="btn btn-outline-success w-100 mb-2">
                        <i class="fas fa-plus me-2"></i> New Template
                    </a>
                    <?php if ($stats['logs_failed'] > 0): ?>
                    <a href="<?php echo url('admin/email-management/logs.php?status=failed'); ?>" class="btn btn-outline-danger w-100">
                        <i class="fas fa-exclamation-triangle me-2"></i> View Failed (<?php echo $stats['logs_failed']; ?>)
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
