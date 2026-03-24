<?php
/**
 * Email Queue Logs - View email queue history
 */
include '../../includes/initial.php';

// Check permission - allow if user has any admin-level access
if (!hasPermission('settings.email') && !hasPermission('admin.access') && !hasPermission('settings.view') && !isset($_SESSION['user_id'])) {
    header('HTTP/1.1 403 Forbidden');
    include '../../403.php';
    exit;
}

$pdo = getDatabaseConnection();

// Handle delete action
if (isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = (int)$_POST['id'];
    $pdo->prepare("DELETE FROM email_queue WHERE id = ?")->execute([$id]);
    header("Location: logs.php?success=Email deleted from queue");
    exit;
}

// Handle clear all sent/failed
if (isset($_POST['action']) && $_POST['action'] === 'clear_completed') {
    $pdo->exec("DELETE FROM email_queue WHERE status IN ('sent', 'failed')");
    header("Location: logs.php?success=Completed emails cleared");
    exit;
}

// Handle retry failed
if (isset($_POST['action']) && $_POST['action'] === 'retry') {
    $id = (int)$_POST['id'];
    $pdo->prepare("UPDATE email_queue SET status = 'pending', attempts = 0, error_message = NULL WHERE id = ?")->execute([$id]);
    header("Location: logs.php?success=Email queued for retry");
    exit;
}

// Handle retry all failed
if (isset($_POST['action']) && $_POST['action'] === 'retry_all_failed') {
    $pdo->exec("UPDATE email_queue SET status = 'pending', attempts = 0, error_message = NULL WHERE status = 'failed'");
    header("Location: logs.php?success=All failed emails queued for retry");
    exit;
}

// Filters
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

$where = ["1=1"];
$params = [];

if ($status_filter) {
    $where[] = "status = ?";
    $params[] = $status_filter;
}

if ($search) {
    $where[] = "(to_email LIKE ? OR to_name LIKE ? OR subject LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($date_from) {
    $where[] = "DATE(created_at) >= ?";
    $params[] = $date_from;
}

if ($date_to) {
    $where[] = "DATE(created_at) <= ?";
    $params[] = $date_to;
}

$where_clause = implode(' AND ', $where);

// Get logs with pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 25;
$offset = ($page - 1) * $per_page;

$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM email_queue WHERE $where_clause");
$count_stmt->execute($params);
$total = $count_stmt->fetchColumn();
$total_pages = ceil($total / $per_page);

$stmt = $pdo->prepare("SELECT * FROM email_queue WHERE $where_clause ORDER BY created_at DESC LIMIT $per_page OFFSET $offset");
$stmt->execute($params);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get stats
$stats = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
        SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing
    FROM email_queue
")->fetch(PDO::FETCH_ASSOC);

// Calculate success rate
$success_rate = ($stats['total'] ?? 0) > 0 
    ? round((($stats['sent'] ?? 0) / $stats['total']) * 100, 1) 
    : 0;
?>

<div class="email-queue">
    <div class="page-header">
        <h3 class="fw-bold mb-3"><i class="fas fa-envelope me-2 text-info"></i>Email Queue</h3>
        <ul class="breadcrumbs mb-3">
            <li class="nav-home"><a href="<?php echo url('admin/dashboard.php'); ?>"><i class="fas fa-home"></i></a></li>
            <li class="separator"><i class="fas fa-chevron-right"></i></li>
            <li class="nav-item"><a href="<?php echo url('admin/email-management/'); ?>">Email Management</a></li>
            <li class="separator"><i class="fas fa-chevron-right"></i></li>
            <li class="nav-item"><a href="#">Email Queue</a></li>
        </ul>
    </div>

    <?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($_GET['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Stats using system standard stat-card-split -->
    <div class="row mb-4">
        <div class="col-6 col-md-4 col-lg-2 mb-3">
            <div class="stat-card-split compact">
                <div class="split-icon bg-secondary">
                    <i class="fas fa-envelope"></i>
                </div>
                <div class="split-content">
                    <span class="stat-label">Total</span>
                    <span class="stat-value"><?php echo number_format($stats['total'] ?? 0); ?></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2 mb-3">
            <div class="stat-card-split compact">
                <div class="split-icon bg-warning">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="split-content">
                    <span class="stat-label">Pending</span>
                    <span class="stat-value"><?php echo number_format($stats['pending'] ?? 0); ?></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2 mb-3">
            <div class="stat-card-split compact">
                <div class="split-icon bg-info">
                    <i class="fas fa-spinner"></i>
                </div>
                <div class="split-content">
                    <span class="stat-label">Processing</span>
                    <span class="stat-value"><?php echo number_format($stats['processing'] ?? 0); ?></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2 mb-3">
            <div class="stat-card-split compact">
                <div class="split-icon bg-success">
                    <i class="fas fa-check"></i>
                </div>
                <div class="split-content">
                    <span class="stat-label">Sent</span>
                    <span class="stat-value"><?php echo number_format($stats['sent'] ?? 0); ?></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2 mb-3">
            <div class="stat-card-split compact">
                <div class="split-icon bg-danger">
                    <i class="fas fa-times"></i>
                </div>
                <div class="split-content">
                    <span class="stat-label">Failed</span>
                    <span class="stat-value"><?php echo number_format($stats['failed'] ?? 0); ?></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2 mb-3">
            <div class="stat-card-split compact">
                <div class="split-icon bg-primary">
                    <i class="fas fa-percentage"></i>
                </div>
                <div class="split-content">
                    <span class="stat-label">Success Rate</span>
                    <span class="stat-value"><?php echo $success_rate; ?>%</span>
                </div>
            </div>
        </div>
    </div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label small text-muted">Search</label>
                <input type="text" name="search" class="form-control" placeholder="Email, name or subject..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted">Status</label>
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="processing" <?php echo $status_filter === 'processing' ? 'selected' : ''; ?>>Processing</option>
                    <option value="sent" <?php echo $status_filter === 'sent' ? 'selected' : ''; ?>>Sent</option>
                    <option value="failed" <?php echo $status_filter === 'failed' ? 'selected' : ''; ?>>Failed</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted">From Date</label>
                <input type="date" name="date_from" class="form-control" value="<?php echo $date_from; ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted">To Date</label>
                <input type="date" name="date_to" class="form-control" value="<?php echo $date_to; ?>">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i>Filter</button>
                <a href="logs.php" class="btn btn-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Action Buttons -->
<?php if ($total > 0): ?>
<div class="mb-3 d-flex gap-2 justify-content-end">
    <?php if (($stats['failed'] ?? 0) > 0): ?>
    <form method="POST" class="d-inline" onsubmit="return confirm('Retry all failed emails?');">
        <input type="hidden" name="action" value="retry_all_failed">
        <button type="submit" class="btn btn-warning btn-sm"><i class="fas fa-redo me-1"></i>Retry All Failed</button>
    </form>
    <?php endif; ?>
    <form method="POST" class="d-inline" onsubmit="return confirm('Clear all sent and failed emails from the queue?');">
        <input type="hidden" name="action" value="clear_completed">
        <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash me-1"></i>Clear Completed</button>
    </form>
</div>
<?php endif; ?>

<!-- Logs Table -->
<div class="card">
    <div class="card-body">
        <?php if (empty($logs)): ?>
        <div class="text-center py-5">
            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
            <p class="text-muted">No emails in queue</p>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Created</th>
                        <th>Recipient</th>
                        <th>Subject</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Attempts</th>
                        <th>Sent At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                    <tr>
                        <td>
                            <small><?php echo date('M j, Y', strtotime($log['created_at'])); ?></small><br>
                            <small class="text-muted"><?php echo date('h:i A', strtotime($log['created_at'])); ?></small>
                        </td>
                        <td>
                            <?php if ($log['to_name']): ?>
                                <span><?php echo htmlspecialchars($log['to_name']); ?></span><br>
                            <?php endif; ?>
                            <small class="text-muted"><?php echo htmlspecialchars($log['to_email']); ?></small>
                        </td>
                        <td>
                            <span title="<?php echo htmlspecialchars($log['subject']); ?>">
                                <?php echo htmlspecialchars(substr($log['subject'], 0, 40)); ?><?php echo strlen($log['subject']) > 40 ? '...' : ''; ?>
                            </span>
                        </td>
                        <td>
                            <?php
                            $priority = $log['priority'] ?? 5;
                            $priority_badge = match(true) {
                                $priority <= 2 => 'bg-danger',
                                $priority <= 4 => 'bg-warning',
                                default => 'bg-secondary'
                            };
                            $priority_label = match(true) {
                                $priority <= 2 => 'High',
                                $priority <= 4 => 'Medium',
                                default => 'Normal'
                            };
                            ?>
                            <span class="badge <?php echo $priority_badge; ?>"><?php echo $priority_label; ?></span>
                        </td>
                        <td>
                            <?php
                            $badge_class = match($log['status']) {
                                'sent' => 'bg-success',
                                'failed' => 'bg-danger',
                                'pending' => 'bg-warning',
                                'processing' => 'bg-info',
                                default => 'bg-light'
                            };
                            ?>
                            <span class="badge <?php echo $badge_class; ?>"><?php echo ucfirst($log['status']); ?></span>
                            <?php if ($log['error_message']): ?>
                            <i class="fas fa-exclamation-circle text-danger ms-1" title="<?php echo htmlspecialchars($log['error_message']); ?>" data-bs-toggle="tooltip"></i>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="<?php echo $log['attempts'] >= $log['max_attempts'] ? 'text-danger fw-bold' : ''; ?>">
                                <?php echo $log['attempts']; ?>/<?php echo $log['max_attempts']; ?>
                            </span>
                            <?php if ($log['last_attempt_at']): ?>
                            <br><small class="text-muted"><?php echo date('M j, h:i A', strtotime($log['last_attempt_at'])); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($log['sent_at']): ?>
                            <small><?php echo date('M j, Y', strtotime($log['sent_at'])); ?></small><br>
                            <small class="text-muted"><?php echo date('h:i A', strtotime($log['sent_at'])); ?></small>
                            <?php else: ?>
                            <small class="text-muted">-</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <!-- View body modal trigger -->
                                <button type="button" class="btn btn-outline-info" data-bs-toggle="modal" data-bs-target="#viewModal<?php echo $log['id']; ?>" title="View Email">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <?php if ($log['status'] === 'failed'): ?>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="action" value="retry">
                                    <input type="hidden" name="id" value="<?php echo $log['id']; ?>">
                                    <button type="submit" class="btn btn-outline-warning" title="Retry"><i class="fas fa-redo"></i></button>
                                </form>
                                <?php endif; ?>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Delete this email?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $log['id']; ?>">
                                    <button type="submit" class="btn btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                                </form>
                            </div>
                            
                            <!-- View Modal -->
                            <div class="modal fade" id="viewModal<?php echo $log['id']; ?>" tabindex="-1">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Email Details</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <strong>To:</strong> <?php echo htmlspecialchars($log['to_name'] ? $log['to_name'] . ' <' . $log['to_email'] . '>' : $log['to_email']); ?>
                                            </div>
                                            <div class="mb-3">
                                                <strong>Subject:</strong> <?php echo htmlspecialchars($log['subject']); ?>
                                            </div>
                                            <div class="mb-3">
                                                <strong>Status:</strong> <span class="badge <?php echo $badge_class; ?>"><?php echo ucfirst($log['status']); ?></span>
                                            </div>
                                            <?php if ($log['error_message']): ?>
                                            <div class="mb-3">
                                                <strong>Error:</strong> <span class="text-danger"><?php echo htmlspecialchars($log['error_message']); ?></span>
                                            </div>
                                            <?php endif; ?>
                                            <hr>
                                            <div class="border rounded p-3 bg-light overflow-auto" style="max-height: 400px;">
                                                <?php echo $log['body']; ?>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <nav class="mt-4">
            <ul class="pagination justify-content-center">
                <?php if ($page > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                </li>
                <?php endif; ?>
                
                <?php 
                $start_page = max(1, $page - 2);
                $end_page = min($total_pages, $page + 2);
                for ($i = $start_page; $i <= $end_page; $i++): 
                ?>
                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>"><?php echo $i; ?></a>
                </li>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                </li>
                <?php endif; ?>
            </ul>
            <p class="text-center text-muted small">Showing <?php echo count($logs); ?> of <?php echo number_format($total); ?> emails</p>
        </nav>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

</div><!-- /.email-queue -->

<script>
// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>
