<?php
/**
 * SMS Logs
 * View and filter SMS delivery history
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

// Filters
$filters = [
    'status' => $_GET['status'] ?? '',
    'type' => $_GET['type'] ?? '',
    'phone' => $_GET['phone'] ?? '',
    'date_from' => $_GET['date_from'] ?? '',
    'date_to' => $_GET['date_to'] ?? '',
];

$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;

// Build query
$where = [];
$params = [];

if (!empty($filters['status'])) {
    $where[] = "status = ?";
    $params[] = $filters['status'];
}
if (!empty($filters['type'])) {
    $where[] = "type = ?";
    $params[] = $filters['type'];
}
if (!empty($filters['phone'])) {
    $where[] = "phone LIKE ?";
    $params[] = '%' . $filters['phone'] . '%';
}
if (!empty($filters['date_from'])) {
    $where[] = "DATE(created_at) >= ?";
    $params[] = $filters['date_from'];
}
if (!empty($filters['date_to'])) {
    $where[] = "DATE(created_at) <= ?";
    $params[] = $filters['date_to'];
}

$whereClause = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);

// Get total count
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM sms_logs $whereClause");
$countStmt->execute($params);
$totalRecords = $countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $perPage);

// Fetch logs
$sql = "SELECT * FROM sms_logs $whereClause ORDER BY created_at DESC LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stats
$stats = $pdo->query("SELECT status, COUNT(*) as cnt FROM sms_logs GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);

// SMS Types
$types = [];
try {
    $types = $pdo->query("SELECT DISTINCT type FROM sms_logs WHERE type IS NOT NULL AND type != '' ORDER BY type")->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {}
?>

<!-- Page Header -->
<div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-3">SMS Logs</h3>
        <h6 class="op-7 mb-2">View and filter SMS delivery history</h6>
    </div>
    <div class="ms-md-auto py-2 py-md-0">
        <a href="<?php echo url('admin/sms-management/index.php'); ?>" class="btn btn-label-secondary btn-round">
            <i class="fa fa-arrow-left me-2"></i>Back to Dashboard
        </a>
    </div>
</div>

<!-- Stats Row -->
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
                            <p class="card-category">Total</p>
                            <h4 class="card-title"><?php echo number_format($totalRecords); ?></h4>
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
                            <p class="card-category">Sent</p>
                            <h4 class="card-title"><?php echo number_format($stats['sent'] ?? 0); ?></h4>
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
                            <h4 class="card-title"><?php echo number_format($stats['failed'] ?? 0); ?></h4>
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
                            <h4 class="card-title"><?php echo number_format($stats['pending'] ?? 0); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card card-round mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-2">
                <label class="form-label small">Status</label>
                <select class="form-select form-select-sm" name="status">
                    <option value="">All Status</option>
                    <option value="sent" <?php echo $filters['status'] === 'sent' ? 'selected' : ''; ?>>Sent</option>
                    <option value="failed" <?php echo $filters['status'] === 'failed' ? 'selected' : ''; ?>>Failed</option>
                    <option value="pending" <?php echo $filters['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Type</label>
                <select class="form-select form-select-sm" name="type">
                    <option value="">All Types</option>
                    <?php foreach ($types as $t): ?>
                    <option value="<?php echo htmlspecialchars($t); ?>" <?php echo $filters['type'] === $t ? 'selected' : ''; ?>>
                        <?php echo ucfirst($t); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Phone</label>
                <input type="text" class="form-control form-control-sm" name="phone" 
                       value="<?php echo htmlspecialchars($filters['phone']); ?>" placeholder="Search phone...">
            </div>
            <div class="col-md-2">
                <label class="form-label small">From Date</label>
                <input type="date" class="form-control form-control-sm" name="date_from" value="<?php echo $filters['date_from']; ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small">To Date</label>
                <input type="date" class="form-control form-control-sm" name="date_to" value="<?php echo $filters['date_to']; ?>">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">
                    <i class="fas fa-filter me-1"></i>Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Logs Table -->
<div class="card card-round">
    <div class="card-header">
        <div class="card-head-row">
            <div class="card-title">SMS History</div>
            <?php if (!empty($filters['status']) || !empty($filters['type']) || !empty($filters['phone']) || !empty($filters['date_from']) || !empty($filters['date_to'])): ?>
            <div class="card-tools">
                <a href="logs.php" class="btn btn-label-secondary btn-round btn-sm">
                    <i class="fas fa-times me-1"></i>Clear Filters
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($logs)): ?>
        <div class="text-center py-5 text-muted">
            <i class="fas fa-inbox fa-3x mb-3 op-5"></i>
            <p class="mb-0">No SMS logs found</p>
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
                        <th class="text-end">Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                    <tr>
                        <td>
                            <i class="fas fa-phone-alt text-muted me-1"></i>
                            <?php echo htmlspecialchars($log['phone']); ?>
                        </td>
                        <td>
                            <span class="text-muted" title="<?php echo htmlspecialchars($log['message'] ?? ''); ?>">
                                <?php echo htmlspecialchars(substr($log['message'] ?? '', 0, 40)) . (strlen($log['message'] ?? '') > 40 ? '...' : ''); ?>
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
                        <td class="text-muted small">
                            <?php echo date('M d, Y H:i', strtotime($log['created_at'])); ?>
                        </td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-link text-secondary" onclick='showDetails(<?php echo json_encode($log); ?>)'>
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
        <div class="card-footer">
            <nav>
                <ul class="pagination pagination-sm mb-0 justify-content-center">
                    <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?<?php echo http_build_query(array_merge($filters, ['page' => $page - 1])); ?>">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php 
                    $start = max(1, $page - 2);
                    $end = min($totalPages, $page + 2);
                    for ($i = $start; $i <= $end; $i++): 
                    ?>
                    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                        <a class="page-link" href="?<?php echo http_build_query(array_merge($filters, ['page' => $i])); ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?<?php echo http_build_query(array_merge($filters, ['page' => $page + 1])); ?>">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>
            <p class="text-center text-muted small mt-2 mb-0">
                Showing <?php echo $offset + 1; ?> - <?php echo min($offset + $perPage, $totalRecords); ?> of <?php echo number_format($totalRecords); ?>
            </p>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Details Modal -->
<div class="modal fade" id="detailsModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-sms me-2"></i>SMS Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailsContent"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
function showDetails(log) {
    const statusClass = log.status === 'sent' ? 'success' : (log.status === 'failed' ? 'danger' : 'warning');
    
    let html = `
        <table class="table table-borderless">
            <tr><td class="text-muted" style="width:100px">Phone</td><td><strong>${escapeHtml(log.phone)}</strong></td></tr>
            <tr><td class="text-muted">Status</td><td><span class="badge badge-${statusClass}">${log.status}</span></td></tr>
            <tr><td class="text-muted">Type</td><td>${log.type || 'General'}</td></tr>
            <tr><td class="text-muted">Time</td><td>${log.created_at}</td></tr>
        </table>
        <hr>
        <label class="form-label fw-bold small">Message</label>
        <div class="bg-light p-3 rounded">
            <p class="mb-0" style="white-space:pre-wrap">${escapeHtml(log.message || 'No message')}</p>
        </div>
    `;
    
    if (log.error_message) {
        html += `
            <hr>
            <label class="form-label fw-bold small text-danger">Error</label>
            <div class="bg-danger-light p-3 rounded">
                <p class="mb-0 text-danger">${escapeHtml(log.error_message)}</p>
            </div>
        `;
    }
    
    if (log.response) {
        html += `
            <hr>
            <label class="form-label fw-bold small">API Response</label>
            <pre class="bg-light p-2 rounded small" style="max-height:150px;overflow:auto">${escapeHtml(log.response)}</pre>
        `;
    }
    
    document.getElementById('detailsContent').innerHTML = html;
    new bootstrap.Modal(document.getElementById('detailsModal')).show();
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>
