<?php
/**
 * SMS Queue Management
 * View and manage queued SMS messages
 */

// ===== AJAX HANDLERS (must be before any HTML output) =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    ob_start(); // Buffer any warnings
    
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    require_once '../../config/config.php';
    require_once '../../includes/sms_helper.php';
    
    ob_end_clean(); // Clear any warnings
    header('Content-Type: application/json');
    
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'error' => 'Not logged in']);
        exit;
    }
    
    $pdo = getDatabaseConnection();
    
    try {
        $action = $_POST['ajax_action'];
        
        if ($action === 'cancel_sms') {
            $id = intval($_POST['id'] ?? 0);
            $success = cancelQueuedSMS($id);
            echo json_encode(['success' => $success, 'message' => $success ? 'SMS cancelled' : 'Could not cancel SMS']);
            exit;
        }
        
        if ($action === 'retry_sms') {
            $id = intval($_POST['id'] ?? 0);
            $success = retryFailedSMS($id);
            echo json_encode(['success' => $success, 'message' => $success ? 'SMS queued for retry' : 'Could not retry SMS']);
            exit;
        }
        
        if ($action === 'process_queue') {
            $result = processSMSQueue(10); // Process 10 at a time for manual trigger
            echo json_encode($result);
            exit;
        }
        
        if ($action === 'bulk_action') {
            $ids = $_POST['ids'] ?? [];
            $bulkAction = $_POST['bulk_action'] ?? '';
            
            if (empty($ids) || empty($bulkAction)) {
                echo json_encode(['success' => false, 'error' => 'No items selected']);
                exit;
            }
            
            $count = 0;
            foreach ($ids as $id) {
                $id = intval($id);
                if ($bulkAction === 'cancel') {
                    if (cancelQueuedSMS($id)) $count++;
                } elseif ($bulkAction === 'retry') {
                    if (retryFailedSMS($id)) $count++;
                } elseif ($bulkAction === 'delete') {
                    $stmt = $pdo->prepare("DELETE FROM sms_queue WHERE id = ? AND status IN ('sent', 'failed', 'cancelled')");
                    $stmt->execute([$id]);
                    if ($stmt->rowCount() > 0) $count++;
                }
            }
            
            echo json_encode(['success' => true, 'count' => $count, 'message' => "$count items processed"]);
            exit;
        }
        
        if ($action === 'save_queue_settings') {
            $queueEnabled = isset($_POST['queue_enabled']) ? '1' : '0';
            $directTypes = trim($_POST['direct_types'] ?? 'otp,verification,emergency');
            
            $stmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            $stmt->execute(['sms_queue_enabled', $queueEnabled]);
            $stmt->execute(['sms_direct_types', $directTypes]);
            
            echo json_encode(['success' => true, 'message' => 'Queue settings saved']);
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

// Get filters
$status = $_GET['status'] ?? '';
$type = $_GET['type'] ?? '';
$search = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;

// Build query
$where = "1=1";
$params = [];

if ($status) {
    $where .= " AND status = ?";
    $params[] = $status;
}
if ($type) {
    $where .= " AND type = ?";
    $params[] = $type;
}
if ($search) {
    $where .= " AND (phone LIKE ? OR message LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Get total count
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM sms_queue WHERE $where");
$countStmt->execute($params);
$totalRecords = $countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $perPage);

// Get records
$stmt = $pdo->prepare("SELECT * FROM sms_queue WHERE $where ORDER BY priority ASC, created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$queue = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get stats
$queueStats = getSMSQueueStats();

// Get queue settings
$smsSettings = getSMSSettings();
$queueEnabled = ($smsSettings['queue_enabled'] ?? '0') == '1';
$directTypes = $smsSettings['direct_types'] ?? 'otp,verification,emergency';

$statusColors = [
    'pending' => 'warning',
    'processing' => 'info',
    'sent' => 'success',
    'failed' => 'danger',
    'cancelled' => 'secondary'
];

$statusIcons = [
    'pending' => 'clock',
    'processing' => 'spinner fa-spin',
    'sent' => 'check-circle',
    'failed' => 'times-circle',
    'cancelled' => 'ban'
];
?>

<div class="content-wrapper">
    <div class="page-header d-flex justify-content-between align-items-center">
        <h3 class="page-title">
            <span class="page-title-icon bg-gradient-info text-white me-2">
                <i class="fas fa-list-alt"></i>
            </span>
            SMS Queue
        </h3>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="/mymediq/admin/sms-management/">SMS Management</a></li>
                <li class="breadcrumb-item active">Queue</li>
            </ol>
        </nav>
    </div>

    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-md-2">
            <div class="card card-stats bg-gradient-warning text-white">
                <div class="card-body py-3">
                    <div class="d-flex align-items-center">
                        <div class="icon-circle bg-white bg-opacity-25 me-3">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div>
                            <h4 class="mb-0"><?php echo number_format($queueStats['queue']['pending'] ?? 0); ?></h4>
                            <small>Pending</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card card-stats bg-gradient-info text-white">
                <div class="card-body py-3">
                    <div class="d-flex align-items-center">
                        <div class="icon-circle bg-white bg-opacity-25 me-3">
                            <i class="fas fa-cog fa-spin"></i>
                        </div>
                        <div>
                            <h4 class="mb-0"><?php echo number_format($queueStats['queue']['processing'] ?? 0); ?></h4>
                            <small>Processing</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card card-stats bg-gradient-success text-white">
                <div class="card-body py-3">
                    <div class="d-flex align-items-center">
                        <div class="icon-circle bg-white bg-opacity-25 me-3">
                            <i class="fas fa-check"></i>
                        </div>
                        <div>
                            <h4 class="mb-0"><?php echo number_format($queueStats['queue']['sent'] ?? 0); ?></h4>
                            <small>Sent</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card card-stats bg-gradient-danger text-white">
                <div class="card-body py-3">
                    <div class="d-flex align-items-center">
                        <div class="icon-circle bg-white bg-opacity-25 me-3">
                            <i class="fas fa-times"></i>
                        </div>
                        <div>
                            <h4 class="mb-0"><?php echo number_format($queueStats['queue']['failed'] ?? 0); ?></h4>
                            <small>Failed</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card card-stats bg-gradient-secondary text-white">
                <div class="card-body py-3">
                    <div class="d-flex align-items-center">
                        <div class="icon-circle bg-white bg-opacity-25 me-3">
                            <i class="fas fa-ban"></i>
                        </div>
                        <div>
                            <h4 class="mb-0"><?php echo number_format($queueStats['queue']['cancelled'] ?? 0); ?></h4>
                            <small>Cancelled</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card card-stats bg-gradient-primary text-white">
                <div class="card-body py-3">
                    <div class="d-flex align-items-center">
                        <div class="icon-circle bg-white bg-opacity-25 me-3">
                            <i class="fas fa-paper-plane"></i>
                        </div>
                        <div>
                            <h4 class="mb-0"><?php echo number_format($queueStats['today']['sent'] ?? 0); ?></h4>
                            <small>Sent Today</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Action Bar -->
    <div class="card mb-3">
        <div class="card-body py-2">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex gap-2 align-items-center">
                    <button type="button" class="btn btn-success btn-sm" id="processQueueBtn">
                        <i class="fas fa-play me-1"></i>Process Queue Now
                    </button>
                    <div class="btn-group">
                        <button type="button" class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown" id="bulkActionBtn" disabled>
                            <i class="fas fa-tasks me-1"></i>Bulk Action
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="#" onclick="bulkAction('retry')"><i class="fas fa-redo me-2"></i>Retry Selected</a></li>
                            <li><a class="dropdown-item" href="#" onclick="bulkAction('cancel')"><i class="fas fa-ban me-2"></i>Cancel Selected</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="#" onclick="bulkAction('delete')"><i class="fas fa-trash me-2"></i>Delete Selected</a></li>
                        </ul>
                    </div>
                </div>
                <form class="d-flex gap-2" method="get">
                    <select name="status" class="form-select form-select-sm" style="width: auto;">
                        <option value="">All Status</option>
                        <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="processing" <?php echo $status === 'processing' ? 'selected' : ''; ?>>Processing</option>
                        <option value="sent" <?php echo $status === 'sent' ? 'selected' : ''; ?>>Sent</option>
                        <option value="failed" <?php echo $status === 'failed' ? 'selected' : ''; ?>>Failed</option>
                        <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                    <select name="type" class="form-select form-select-sm" style="width: auto;">
                        <option value="">All Types</option>
                        <option value="otp" <?php echo $type === 'otp' ? 'selected' : ''; ?>>OTP</option>
                        <option value="appointment" <?php echo $type === 'appointment' ? 'selected' : ''; ?>>Appointment</option>
                        <option value="billing" <?php echo $type === 'billing' ? 'selected' : ''; ?>>Billing</option>
                        <option value="notification" <?php echo $type === 'notification' ? 'selected' : ''; ?>>Notification</option>
                        <option value="hr" <?php echo $type === 'hr' ? 'selected' : ''; ?>>HR</option>
                    </select>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search phone/message..." value="<?php echo htmlspecialchars($search); ?>" style="width: 200px;">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i></button>
                    <?php if ($status || $type || $search): ?>
                    <a href="queue.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-times"></i></a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <!-- Queue Table -->
    <div class="card">
        <div class="card-body">
            <?php if (empty($queue)): ?>
            <div class="text-center py-5 text-muted">
                <i class="fas fa-inbox fa-4x mb-3 opacity-25"></i>
                <p class="mb-0">No messages in queue</p>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th width="30">
                                <input type="checkbox" class="form-check-input" id="selectAll">
                            </th>
                            <th width="60">Priority</th>
                            <th width="120">Phone</th>
                            <th>Message</th>
                            <th width="100">Type</th>
                            <th width="100">Status</th>
                            <th width="80">Attempts</th>
                            <th width="140">Created</th>
                            <th width="120" class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($queue as $item): 
                            $statusColor = $statusColors[$item['status']] ?? 'secondary';
                            $statusIcon = $statusIcons[$item['status']] ?? 'question';
                        ?>
                        <tr id="row_<?php echo $item['id']; ?>">
                            <td>
                                <input type="checkbox" class="form-check-input row-checkbox" value="<?php echo $item['id']; ?>">
                            </td>
                            <td>
                                <span class="badge bg-<?php echo $item['priority'] <= 2 ? 'danger' : ($item['priority'] <= 4 ? 'warning' : 'secondary'); ?>">
                                    P<?php echo $item['priority']; ?>
                                </span>
                            </td>
                            <td>
                                <code><?php echo htmlspecialchars($item['phone']); ?></code>
                            </td>
                            <td>
                                <span class="text-muted small" title="<?php echo htmlspecialchars($item['message']); ?>">
                                    <?php echo htmlspecialchars(substr($item['message'], 0, 50)) . (strlen($item['message']) > 50 ? '...' : ''); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark"><?php echo ucfirst($item['type']); ?></span>
                            </td>
                            <td>
                                <span class="badge bg-<?php echo $statusColor; ?>">
                                    <i class="fas fa-<?php echo $statusIcon; ?> me-1"></i><?php echo ucfirst($item['status']); ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <?php echo $item['attempts']; ?>/<?php echo $item['max_attempts']; ?>
                            </td>
                            <td>
                                <small class="text-muted"><?php echo date('M d, H:i', strtotime($item['created_at'])); ?></small>
                                <?php if ($item['scheduled_at']): ?>
                                <br><small class="text-info"><i class="fas fa-clock me-1"></i><?php echo date('M d, H:i', strtotime($item['scheduled_at'])); ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <?php if ($item['status'] === 'pending'): ?>
                                <button class="btn btn-sm btn-link text-danger" onclick="cancelSMS(<?php echo $item['id']; ?>)" title="Cancel">
                                    <i class="fas fa-ban"></i>
                                </button>
                                <?php endif; ?>
                                <?php if ($item['status'] === 'failed'): ?>
                                <button class="btn btn-sm btn-link text-success" onclick="retrySMS(<?php echo $item['id']; ?>)" title="Retry">
                                    <i class="fas fa-redo"></i>
                                </button>
                                <?php endif; ?>
                                <button class="btn btn-sm btn-link text-info" onclick="viewDetails(<?php echo $item['id']; ?>)" title="View">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <nav class="mt-3">
                <ul class="pagination justify-content-center mb-0">
                    <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $page - 1; ?>&status=<?php echo $status; ?>&type=<?php echo $type; ?>&search=<?php echo urlencode($search); ?>">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo $status; ?>&type=<?php echo $type; ?>&search=<?php echo urlencode($search); ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $page + 1; ?>&status=<?php echo $status; ?>&type=<?php echo $type; ?>&search=<?php echo urlencode($search); ?>">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- View Details Modal -->
<div class="modal fade" id="detailsModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-sms me-2"></i>SMS Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailsContent">
                <!-- Content loaded dynamically -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<style>
.icon-circle {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}
.card-stats {
    border: none;
    border-radius: 8px;
}
</style>

<script>
// Store queue data for view details
const queueData = <?php echo json_encode($queue); ?>;

// Select all checkbox
document.getElementById('selectAll').addEventListener('change', function() {
    document.querySelectorAll('.row-checkbox').forEach(cb => {
        cb.checked = this.checked;
    });
    updateBulkButton();
});

// Individual checkboxes
document.querySelectorAll('.row-checkbox').forEach(cb => {
    cb.addEventListener('change', updateBulkButton);
});

function updateBulkButton() {
    const checked = document.querySelectorAll('.row-checkbox:checked').length;
    document.getElementById('bulkActionBtn').disabled = checked === 0;
}

// Process queue
document.getElementById('processQueueBtn').addEventListener('click', async function() {
    this.disabled = true;
    this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Processing...';
    
    const formData = new FormData();
    formData.append('ajax_action', 'process_queue');
    
    try {
        const response = await fetch('queue.php', { method: 'POST', body: formData });
        const result = await response.json();
        
        showNotification(result.success ? 'success' : 'error', result.message);
        if (result.success && result.processed > 0) {
            setTimeout(() => location.reload(), 1000);
        }
    } catch (err) {
        showNotification('error', 'Error: ' + err.message);
    }
    
    this.disabled = false;
    this.innerHTML = '<i class="fas fa-play me-1"></i>Process Queue Now';
});

// Cancel SMS
async function cancelSMS(id) {
    if (!confirm('Cancel this SMS?')) return;
    
    const formData = new FormData();
    formData.append('ajax_action', 'cancel_sms');
    formData.append('id', id);
    
    try {
        const response = await fetch('queue.php', { method: 'POST', body: formData });
        const result = await response.json();
        
        if (result.success) {
            showNotification('success', result.message);
            location.reload();
        } else {
            showNotification('error', result.error || 'Failed to cancel');
        }
    } catch (err) {
        showNotification('error', 'Error: ' + err.message);
    }
}

// Retry SMS
async function retrySMS(id) {
    const formData = new FormData();
    formData.append('ajax_action', 'retry_sms');
    formData.append('id', id);
    
    try {
        const response = await fetch('queue.php', { method: 'POST', body: formData });
        const result = await response.json();
        
        if (result.success) {
            showNotification('success', result.message);
            location.reload();
        } else {
            showNotification('error', result.error || 'Failed to retry');
        }
    } catch (err) {
        showNotification('error', 'Error: ' + err.message);
    }
}

// View details
function viewDetails(id) {
    const item = queueData.find(q => q.id == id);
    if (!item) return;
    
    const statusColors = {
        'pending': 'warning',
        'processing': 'info',
        'sent': 'success',
        'failed': 'danger',
        'cancelled': 'secondary'
    };
    
    let html = `
        <div class="mb-3">
            <label class="text-muted small">Phone Number</label>
            <div class="fw-bold">${item.phone || ''}</div>
        </div>
        <div class="mb-3">
            <label class="text-muted small">Message</label>
            <div class="bg-light p-2 rounded" style="white-space: pre-wrap;">${item.message || ''}</div>
            <small class="text-muted">${(item.message || '').length} characters</small>
        </div>
        <div class="row mb-3">
            <div class="col-6">
                <label class="text-muted small">Type</label>
                <div><span class="badge bg-light text-dark">${item.type || 'notification'}</span></div>
            </div>
            <div class="col-6">
                <label class="text-muted small">Status</label>
                <div><span class="badge bg-${statusColors[item.status] || 'secondary'}">${item.status || 'unknown'}</span></div>
            </div>
        </div>
        <div class="row mb-3">
            <div class="col-6">
                <label class="text-muted small">Priority</label>
                <div>P${item.priority}</div>
            </div>
            <div class="col-6">
                <label class="text-muted small">Attempts</label>
                <div>${item.attempts}/${item.max_attempts}</div>
            </div>
        </div>
        <div class="row">
            <div class="col-6">
                <label class="text-muted small">Created</label>
                <div class="small">${new Date(item.created_at).toLocaleString()}</div>
            </div>
            <div class="col-6">
                <label class="text-muted small">Sent At</label>
                <div class="small">${item.sent_at ? new Date(item.sent_at).toLocaleString() : '-'}</div>
            </div>
        </div>
    `;
    
    if (item.error_message) {
        html += `
            <div class="mt-3">
                <label class="text-muted small">Error</label>
                <div class="alert alert-danger py-2 mb-0">${item.error_message}</div>
            </div>
        `;
    }
    
    document.getElementById('detailsContent').innerHTML = html;
    new bootstrap.Modal(document.getElementById('detailsModal')).show();
}

// Bulk action
async function bulkAction(action) {
    const checked = document.querySelectorAll('.row-checkbox:checked');
    if (checked.length === 0) return;
    
    const actionNames = { retry: 'retry', cancel: 'cancel', delete: 'delete' };
    if (!confirm(`Are you sure you want to ${actionNames[action]} ${checked.length} items?`)) return;
    
    const ids = Array.from(checked).map(cb => cb.value);
    
    const formData = new FormData();
    formData.append('ajax_action', 'bulk_action');
    formData.append('bulk_action', action);
    ids.forEach(id => formData.append('ids[]', id));
    
    try {
        const response = await fetch('queue.php', { method: 'POST', body: formData });
        const result = await response.json();
        
        showNotification(result.success ? 'success' : 'error', result.message);
        if (result.success) {
            setTimeout(() => location.reload(), 500);
        }
    } catch (err) {
        showNotification('error', 'Error: ' + err.message);
    }
}

// Show notification toast
function showNotification(type, message) {
    if (typeof toastr !== 'undefined') {
        toastr[type](message);
    } else {
        // Fallback to alert if toastr not available
        const alertClass = type === 'success' ? 'alert-success' : (type === 'error' ? 'alert-danger' : 'alert-info');
        const alertHtml = `
            <div class="alert ${alertClass} alert-dismissible fade show position-fixed" 
                 style="top: 20px; right: 20px; z-index: 9999; min-width: 300px;">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        const alertEl = document.createElement('div');
        alertEl.innerHTML = alertHtml;
        document.body.appendChild(alertEl.firstElementChild);
        setTimeout(() => {
            const alert = document.querySelector('.alert.position-fixed');
            if (alert) alert.remove();
        }, 3000);
    }
}
</script>
