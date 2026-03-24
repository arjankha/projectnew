<?php
/**
 * SMS Logs - Redirect to SMS Management
 * This file redirects to the new SMS Management section
 */
header('Location: sms-management/logs.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
exit;
$pdo->exec("
    CREATE TABLE IF NOT EXISTS sms_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        phone VARCHAR(20) NOT NULL,
        message TEXT,
        type VARCHAR(50) DEFAULT 'notification',
        status ENUM('sent', 'failed', 'pending') DEFAULT 'pending',
        response TEXT,
        error_message TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_phone (phone),
        INDEX idx_type (type),
        INDEX idx_status (status),
        INDEX idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

// Handle filters
$filter_status = $_GET['status'] ?? '';
$filter_type = $_GET['type'] ?? '';
$filter_phone = $_GET['phone'] ?? '';
$filter_date_from = $_GET['date_from'] ?? date('Y-m-d', strtotime('-30 days'));
$filter_date_to = $_GET['date_to'] ?? date('Y-m-d');

// Build query
$where = ["created_at BETWEEN ? AND DATE_ADD(?, INTERVAL 1 DAY)"];
$params = [$filter_date_from, $filter_date_to];

if ($filter_status) {
    $where[] = "status = ?";
    $params[] = $filter_status;
}

if ($filter_type) {
    $where[] = "type = ?";
    $params[] = $filter_type;
}

if ($filter_phone) {
    $where[] = "phone LIKE ?";
    $params[] = "%$filter_phone%";
}

$whereClause = implode(' AND ', $where);

// Pagination
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 50;
$offset = ($page - 1) * $perPage;

// Get total count
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM sms_logs WHERE $whereClause");
$countStmt->execute($params);
$totalRecords = $countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $perPage);

// Get logs
$stmt = $pdo->prepare("
    SELECT * FROM sms_logs 
    WHERE $whereClause
    ORDER BY created_at DESC 
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$statsStmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
        SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed,
        COUNT(DISTINCT type) as types
    FROM sms_logs 
    WHERE created_at BETWEEN ? AND DATE_ADD(?, INTERVAL 1 DAY)
");
$statsStmt->execute([$filter_date_from, $filter_date_to]);
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

// Get types for filter
$typesStmt = $pdo->query("SELECT DISTINCT type FROM sms_logs ORDER BY type");
$types = $typesStmt->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = "SMS Logs";
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'index.php'],
    ['title' => 'SMS Settings', 'url' => 'sms-settings.php'],
    ['title' => 'SMS Logs', 'url' => '']
];
?>

<div class="content-header">
    <div class="content-header-left">
        <h1 class="page-title"><?= $pageTitle ?></h1>
        <?php include '../includes/breadcrumb.php'; ?>
    </div>
    <div class="content-header-right">
        <a href="sms-settings.php" class="btn btn-outline-primary">
            <i class="bi bi-gear"></i> SMS Settings
        </a>
    </div>
</div>

<div class="content-body">
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="card-body text-center">
                    <div class="stats-icon bg-primary-light">
                        <i class="bi bi-chat-dots text-primary"></i>
                    </div>
                    <h3 class="stats-number"><?= number_format($stats['total'] ?? 0) ?></h3>
                    <p class="stats-label">Total Messages</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="card-body text-center">
                    <div class="stats-icon bg-success-light">
                        <i class="bi bi-check-circle text-success"></i>
                    </div>
                    <h3 class="stats-number text-success"><?= number_format($stats['sent'] ?? 0) ?></h3>
                    <p class="stats-label">Sent Successfully</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="card-body text-center">
                    <div class="stats-icon bg-danger-light">
                        <i class="bi bi-x-circle text-danger"></i>
                    </div>
                    <h3 class="stats-number text-danger"><?= number_format($stats['failed'] ?? 0) ?></h3>
                    <p class="stats-label">Failed</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="card-body text-center">
                    <div class="stats-icon bg-info-light">
                        <i class="bi bi-percent text-info"></i>
                    </div>
                    <h3 class="stats-number text-info">
                        <?= $stats['total'] > 0 ? round(($stats['sent'] / $stats['total']) * 100) : 0 ?>%
                    </h3>
                    <p class="stats-label">Success Rate</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-2">
                    <label class="form-label">Date From</label>
                    <input type="date" name="date_from" class="form-control" value="<?= htmlspecialchars($filter_date_from) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Date To</label>
                    <input type="date" name="date_to" class="form-control" value="<?= htmlspecialchars($filter_date_to) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="sent" <?= $filter_status === 'sent' ? 'selected' : '' ?>>Sent</option>
                        <option value="failed" <?= $filter_status === 'failed' ? 'selected' : '' ?>>Failed</option>
                        <option value="pending" <?= $filter_status === 'pending' ? 'selected' : '' ?>>Pending</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Type</label>
                    <select name="type" class="form-select">
                        <option value="">All Types</option>
                        <?php foreach ($types as $type): ?>
                        <option value="<?= htmlspecialchars($type) ?>" <?= $filter_type === $type ? 'selected' : '' ?>>
                            <?= ucfirst($type) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" class="form-control" placeholder="Search phone..." 
                           value="<?= htmlspecialchars($filter_phone) ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Logs Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">SMS History</h5>
            <span class="text-muted">Showing <?= count($logs) ?> of <?= number_format($totalRecords) ?> records</span>
        </div>
        <div class="card-body p-0">
            <?php if (empty($logs)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-inbox display-4 text-muted"></i>
                    <p class="mt-3 text-muted">No SMS logs found</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th width="150">Date/Time</th>
                                <th width="130">Phone</th>
                                <th width="100">Type</th>
                                <th>Message</th>
                                <th width="100">Status</th>
                                <th width="80">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                            <tr>
                                <td>
                                    <small class="text-muted">
                                        <?= date('M d, Y', strtotime($log['created_at'])) ?><br>
                                        <?= date('h:i A', strtotime($log['created_at'])) ?>
                                    </small>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($log['phone']) ?></strong>
                                </td>
                                <td>
                                    <?php
                                    $typeColors = [
                                        'otp' => 'warning',
                                        'appointment' => 'info',
                                        'sos' => 'danger',
                                        'test' => 'secondary',
                                        'notification' => 'primary'
                                    ];
                                    $color = $typeColors[$log['type']] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?= $color ?>"><?= ucfirst($log['type']) ?></span>
                                </td>
                                <td>
                                    <div class="text-truncate" style="max-width: 300px;" title="<?= htmlspecialchars($log['message']) ?>">
                                        <?= htmlspecialchars($log['message']) ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($log['status'] === 'sent'): ?>
                                        <span class="badge bg-success"><i class="bi bi-check"></i> Sent</span>
                                    <?php elseif ($log['status'] === 'failed'): ?>
                                        <span class="badge bg-danger"><i class="bi bi-x"></i> Failed</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning"><i class="bi bi-clock"></i> Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-secondary" onclick="viewDetails(<?= $log['id'] ?>)" 
                                            title="View Details">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        
        <?php if ($totalPages > 1): ?>
        <div class="card-footer">
            <nav aria-label="SMS logs pagination">
                <ul class="pagination justify-content-center mb-0">
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $page - 1 ?>&<?= http_build_query(array_filter($_GET, fn($k) => $k !== 'page', ARRAY_FILTER_USE_KEY)) ?>">
                            Previous
                        </a>
                    </li>
                    
                    <?php 
                    $start = max(1, $page - 2);
                    $end = min($totalPages, $page + 2);
                    
                    if ($start > 1): ?>
                        <li class="page-item"><a class="page-link" href="?page=1&<?= http_build_query(array_filter($_GET, fn($k) => $k !== 'page', ARRAY_FILTER_USE_KEY)) ?>">1</a></li>
                        <?php if ($start > 2): ?><li class="page-item disabled"><span class="page-link">...</span></li><?php endif; ?>
                    <?php endif; ?>
                    
                    <?php for ($i = $start; $i <= $end; $i++): ?>
                        <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $i ?>&<?= http_build_query(array_filter($_GET, fn($k) => $k !== 'page', ARRAY_FILTER_USE_KEY)) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($end < $totalPages): ?>
                        <?php if ($end < $totalPages - 1): ?><li class="page-item disabled"><span class="page-link">...</span></li><?php endif; ?>
                        <li class="page-item"><a class="page-link" href="?page=<?= $totalPages ?>&<?= http_build_query(array_filter($_GET, fn($k) => $k !== 'page', ARRAY_FILTER_USE_KEY)) ?>"><?= $totalPages ?></a></li>
                    <?php endif; ?>
                    
                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $page + 1 ?>&<?= http_build_query(array_filter($_GET, fn($k) => $k !== 'page', ARRAY_FILTER_USE_KEY)) ?>">
                            Next
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Details Modal -->
<div class="modal fade" id="detailsModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">SMS Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailsContent">
                Loading...
            </div>
        </div>
    </div>
</div>

<style>
.stats-card {
    border: none;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
    transition: transform 0.2s;
}
.stats-card:hover {
    transform: translateY(-2px);
}
.stats-icon {
    width: 50px;
    height: 50px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 15px;
    font-size: 1.5rem;
}
.stats-number {
    font-size: 1.8rem;
    font-weight: 700;
    margin-bottom: 5px;
}
.stats-label {
    color: #6c757d;
    margin: 0;
    font-size: 0.9rem;
}
.bg-primary-light { background: rgba(13, 110, 253, 0.1); }
.bg-success-light { background: rgba(25, 135, 84, 0.1); }
.bg-danger-light { background: rgba(220, 53, 69, 0.1); }
.bg-info-light { background: rgba(13, 202, 240, 0.1); }
</style>

<script>
// Store logs data for modal
const logsData = <?= json_encode($logs) ?>;

function viewDetails(id) {
    const log = logsData.find(l => l.id == id);
    if (!log) return;
    
    const content = `
        <div class="mb-3">
            <label class="form-label text-muted small">Phone Number</label>
            <div class="fw-bold">${log.phone}</div>
        </div>
        <div class="mb-3">
            <label class="form-label text-muted small">Type</label>
            <div><span class="badge bg-${getTypeColor(log.type)}">${log.type}</span></div>
        </div>
        <div class="mb-3">
            <label class="form-label text-muted small">Status</label>
            <div><span class="badge bg-${log.status === 'sent' ? 'success' : log.status === 'failed' ? 'danger' : 'warning'}">${log.status}</span></div>
        </div>
        <div class="mb-3">
            <label class="form-label text-muted small">Message</label>
            <div class="p-3 bg-light rounded">${escapeHtml(log.message)}</div>
        </div>
        ${log.error_message ? `
        <div class="mb-3">
            <label class="form-label text-muted small">Error</label>
            <div class="p-3 bg-danger bg-opacity-10 text-danger rounded">${escapeHtml(log.error_message)}</div>
        </div>
        ` : ''}
        ${log.response ? `
        <div class="mb-3">
            <label class="form-label text-muted small">API Response</label>
            <pre class="p-3 bg-light rounded small" style="max-height: 200px; overflow: auto;">${escapeHtml(log.response)}</pre>
        </div>
        ` : ''}
        <div class="text-muted small">
            <i class="bi bi-clock"></i> ${new Date(log.created_at).toLocaleString()}
        </div>
    `;
    
    document.getElementById('detailsContent').innerHTML = content;
    new bootstrap.Modal(document.getElementById('detailsModal')).show();
}

function getTypeColor(type) {
    const colors = { otp: 'warning', appointment: 'info', sos: 'danger', test: 'secondary', notification: 'primary' };
    return colors[type] || 'secondary';
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text || '';
    return div.innerHTML;
}
</script>

<?php include '../includes/footer.php'; ?>
