<?php
/**
 * Email Queue Management
 * View and manage queued emails
 */

include '../includes/initial.php';

$pdo = getDatabaseConnection();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'retry') {
        $id = (int)$_POST['id'];
        $pdo->prepare("UPDATE email_queue SET status = 'pending', attempts = 0, error_message = NULL WHERE id = ?")->execute([$id]);
        $_SESSION['success_message'] = 'Email queued for retry.';
    }
    
    if ($action === 'delete') {
        $id = (int)$_POST['id'];
        $pdo->prepare("DELETE FROM email_queue WHERE id = ?")->execute([$id]);
        $_SESSION['success_message'] = 'Email deleted from queue.';
    }
    
    if ($action === 'clear_sent') {
        $pdo->exec("DELETE FROM email_queue WHERE status = 'sent'");
        $_SESSION['success_message'] = 'Sent emails cleared from queue.';
    }
    
    if ($action === 'clear_failed') {
        $pdo->exec("DELETE FROM email_queue WHERE status = 'failed'");
        $_SESSION['success_message'] = 'Failed emails cleared from queue.';
    }
    
    if ($action === 'process_now') {
        // Run queue processor
        $output = [];
        $return = 0;
        exec('php ' . __DIR__ . '/../cron/process_email_queue.php 2>&1', $output, $return);
        $_SESSION['success_message'] = 'Queue processed. ' . implode(' ', $output);
    }
    
    header('Location: email-queue.php');
    exit;
}

// Get filter
$status_filter = $_GET['status'] ?? '';

// Get stats
$stats = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing,
        SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
        SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed
    FROM email_queue
")->fetch(PDO::FETCH_ASSOC);

// Get emails
$where = $status_filter ? "WHERE status = ?" : "";
$params = $status_filter ? [$status_filter] : [];

$stmt = $pdo->prepare("SELECT * FROM email_queue $where ORDER BY created_at DESC LIMIT 100");
$stmt->execute($params);
$emails = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">Email Queue</h3>
        <h6 class="op-7 mb-2">Manage background email processing</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <span class="badge bg-success me-3 p-2">
            <i class="fas fa-check-circle me-1"></i>Queue Active
        </span>
        <form method="POST" style="display: inline;">
            <input type="hidden" name="action" value="process_now">
            <button type="submit" class="btn btn-primary btn-round">
                <i class="fas fa-play me-2"></i>Process Now
            </button>
        </form>
    </div>
</div>

<?php if (isset($_SESSION['success_message'])): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="fas fa-check-circle me-2"></i><?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Stats Cards -->
<div class="row">
    <div class="col-sm-6 col-md-3">
        <a href="email-queue.php?status=pending" class="card card-stats card-round <?php echo $status_filter === 'pending' ? 'border border-warning' : ''; ?>">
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
                            <h4 class="card-title"><?php echo $stats['pending']; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-sm-6 col-md-3">
        <a href="email-queue.php?status=processing" class="card card-stats card-round <?php echo $status_filter === 'processing' ? 'border border-info' : ''; ?>">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-info bubble-shadow-small">
                            <i class="fas fa-spinner fa-spin"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Processing</p>
                            <h4 class="card-title"><?php echo $stats['processing']; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-sm-6 col-md-3">
        <a href="email-queue.php?status=sent" class="card card-stats card-round <?php echo $status_filter === 'sent' ? 'border border-success' : ''; ?>">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-success bubble-shadow-small">
                            <i class="fas fa-check"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Sent</p>
                            <h4 class="card-title"><?php echo $stats['sent']; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-sm-6 col-md-3">
        <a href="email-queue.php?status=failed" class="card card-stats card-round <?php echo $status_filter === 'failed' ? 'border border-danger' : ''; ?>">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-danger bubble-shadow-small">
                            <i class="fas fa-times"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Failed</p>
                            <h4 class="card-title"><?php echo $stats['failed']; ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- Queue Table -->
<div class="card card-round">
    <div class="card-header">
        <div class="card-head-row">
            <div class="card-title">
                <i class="fas fa-envelope me-2"></i>Email Queue
                <?php if ($status_filter): ?>
                    <span class="badge bg-secondary ms-2"><?php echo ucfirst($status_filter); ?></span>
                <?php endif; ?>
            </div>
            <div class="card-tools">
                <?php if ($status_filter): ?>
                    <a href="email-queue.php" class="btn btn-sm btn-outline-secondary btn-round me-2">
                        <i class="fas fa-times me-1"></i>Clear Filter
                    </a>
                <?php endif; ?>
                <?php if ($stats['sent'] > 0): ?>
                <form method="POST" style="display: inline;" onsubmit="return confirm('Clear all sent emails?');">
                    <input type="hidden" name="action" value="clear_sent">
                    <button type="submit" class="btn btn-sm btn-outline-success btn-round me-2">
                        <i class="fas fa-broom me-1"></i>Clear Sent
                    </button>
                </form>
                <?php endif; ?>
                <?php if ($stats['failed'] > 0): ?>
                <form method="POST" style="display: inline;" onsubmit="return confirm('Clear all failed emails?');">
                    <input type="hidden" name="action" value="clear_failed">
                    <button type="submit" class="btn btn-sm btn-outline-danger btn-round">
                        <i class="fas fa-trash me-1"></i>Clear Failed
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($emails)): ?>
            <div class="text-center py-5">
                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                <h5>No emails in queue</h5>
                <p class="text-muted">Emails will appear here when they are queued for sending.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>To</th>
                            <th>Subject</th>
                            <th>Status</th>
                            <th>Attempts</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($emails as $email): ?>
                        <tr>
                            <td>#<?php echo $email['id']; ?></td>
                            <td>
                                <small><?php echo htmlspecialchars($email['to_email']); ?></small>
                            </td>
                            <td>
                                <span title="<?php echo htmlspecialchars($email['subject']); ?>">
                                    <?php echo htmlspecialchars(substr($email['subject'], 0, 40)); ?>
                                    <?php if (strlen($email['subject']) > 40) echo '...'; ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                $statusBadge = [
                                    'pending' => 'warning',
                                    'processing' => 'info',
                                    'sent' => 'success',
                                    'failed' => 'danger'
                                ];
                                ?>
                                <span class="badge bg-<?php echo $statusBadge[$email['status']]; ?>">
                                    <?php echo ucfirst($email['status']); ?>
                                </span>
                                <?php if ($email['error_message']): ?>
                                    <i class="fas fa-exclamation-circle text-danger ms-1" 
                                       title="<?php echo htmlspecialchars($email['error_message']); ?>"
                                       data-bs-toggle="tooltip"></i>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $email['attempts']; ?>/<?php echo $email['max_attempts']; ?></td>
                            <td>
                                <small><?php echo date('M j, g:i A', strtotime($email['created_at'])); ?></small>
                            </td>
                            <td>
                                <?php if ($email['status'] === 'failed'): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="retry">
                                    <input type="hidden" name="id" value="<?php echo $email['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-warning" title="Retry">
                                        <i class="fas fa-redo"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this email from queue?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $email['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Cron Info -->
<div class="card card-round mt-4">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-info-circle me-2"></i>Cron Setup</div>
    </div>
    <div class="card-body">
        <p>To automatically process the email queue, add this cron job:</p>
        <pre class="bg-dark text-light p-3 rounded"><code>* * * * * php <?php echo realpath(__DIR__ . '/../cron/process_email_queue.php'); ?></code></pre>
        <p class="text-muted mb-0">
            <small>This will process pending emails every minute. You can also click "Process Now" to manually trigger processing.</small>
        </p>
    </div>
</div>

<script>
// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function(el) {
        return new bootstrap.Tooltip(el);
    });
});
</script>
