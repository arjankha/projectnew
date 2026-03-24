<?php
/**
 * FonePay Transactions
 */

include '../../includes/initial.php';

checkPagePermission('fonepay.transactions');

$pdo = getDatabaseConnection();

// Get filter parameters
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

// Build query conditions
$where_conditions = [];
$params = [];

if (!empty($date_from)) {
    $where_conditions[] = "DATE(ft.created_at) >= ?";
    $params[] = $date_from;
}

if (!empty($date_to)) {
    $where_conditions[] = "DATE(ft.created_at) <= ?";
    $params[] = $date_to;
}

if (!empty($status)) {
    $where_conditions[] = "ft.status = ?";
    $params[] = $status;
}

if (!empty($search)) {
    $where_conditions[] = "(ft.transaction_id LIKE ? OR p.first_name LIKE ? OR p.last_name LIKE ? OR b.bill_number LIKE ?)";
    $search_param = "%{$search}%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

try {
    // Get transactions
    $stmt = $pdo->prepare("
        SELECT ft.*, 
               COALESCE(CONCAT(p.first_name, ' ', COALESCE(p.last_name, '')), 'N/A') as patient_name,
               COALESCE(p.phone, 'N/A') as patient_phone,
               COALESCE(b.bill_number, 'N/A') as bill_number
        FROM fonepay_transactions ft 
        LEFT JOIN patients p ON ft.patient_id = p.id
        LEFT JOIN bills b ON ft.bill_id = b.id
        {$where_clause}
        ORDER BY ft.created_at DESC
    ");
    $stmt->execute($params);
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get statistics
    $stats_stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_transactions,
            SUM(CASE WHEN status = 'success' THEN amount ELSE 0 END) as total_amount,
            COUNT(CASE WHEN status = 'success' THEN 1 END) as successful_transactions,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_transactions,
            COUNT(CASE WHEN status = 'failed' THEN 1 END) as failed_transactions
        FROM fonepay_transactions
    ");
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Today's stats
    $today_stmt = $pdo->query("
        SELECT 
            COUNT(*) as today_count,
            SUM(CASE WHEN status = 'success' THEN amount ELSE 0 END) as today_amount
        FROM fonepay_transactions
        WHERE DATE(created_at) = CURDATE()
    ");
    $today_stats = $today_stmt->fetch(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $transactions = [];
    $stats = [
        'total_transactions' => 0,
        'total_amount' => 0,
        'successful_transactions' => 0,
        'pending_transactions' => 0,
        'failed_transactions' => 0
    ];
    $today_stats = ['today_count' => 0, 'today_amount' => 0];
}
?>

<div class="page-header">
    <h3 class="fw-bold mb-3">FonePay Transactions</h3>
    <ul class="breadcrumbs mb-3">
        <li class="nav-home">
            <a href="<?php echo url('admin/dashboard.php'); ?>"><i class="icon-home"></i></a>
        </li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item"><a href="#">Payment Gateway</a></li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item"><a href="index.php">FonePay</a></li>
        <li class="separator"><i class="icon-arrow-right"></i></li>
        <li class="nav-item"><a href="#">Transactions</a></li>
    </ul>
</div>

<!-- Navigation Tabs -->
<div class="card mb-3">
    <div class="card-body py-2">
        <div class="btn-group" role="group">
            <a href="index.php" class="btn btn-outline-secondary">
                <i class="fas fa-cog me-1"></i> Configuration
            </a>
            <a href="transactions.php" class="btn btn-primary">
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
            <button class="btn btn-outline-primary btn-sm me-1" onclick="exportTransactions('csv')">
                <i class="fas fa-file-csv me-1"></i> Export CSV
            </button>
            <button class="btn btn-outline-danger btn-sm" onclick="exportTransactions('pdf')">
                <i class="fas fa-file-pdf me-1"></i> Export PDF
            </button>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row">
    <div class="col-sm-6 col-md-2">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-primary bubble-shadow-small">
                            <i class="fas fa-list"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Total</p>
                            <h4 class="card-title"><?php echo number_format($stats['total_transactions']); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-2">
        <div class="card card-stats card-round">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-icon">
                        <div class="icon-big text-center icon-success bubble-shadow-small">
                            <i class="fas fa-check"></i>
                        </div>
                    </div>
                    <div class="col col-stats ms-3 ms-sm-0">
                        <div class="numbers">
                            <p class="card-category">Success</p>
                            <h4 class="card-title"><?php echo number_format($stats['successful_transactions']); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-2">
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
                            <h4 class="card-title"><?php echo number_format($stats['pending_transactions']); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-2">
        <div class="card card-stats card-round">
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
                            <h4 class="card-title"><?php echo number_format($stats['failed_transactions']); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-2">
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
                            <p class="card-category">Today</p>
                            <h4 class="card-title"><?php echo number_format($today_stats['today_count']); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-md-2">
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
                            <p class="card-category">Revenue</p>
                            <h4 class="card-title">₨<?php echo number_format($stats['total_amount']); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-3">
    <div class="card-header">
        <h4 class="card-title">Filter Transactions</h4>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Search</label>
                <input type="text" class="form-control" name="search" placeholder="Transaction ID, Patient..."
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Date From</label>
                <input type="date" class="form-control" name="date_from" 
                       value="<?php echo htmlspecialchars($date_from); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Date To</label>
                <input type="date" class="form-control" name="date_to" 
                       value="<?php echo htmlspecialchars($date_to); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Status</label>
                <select class="form-control" name="status">
                    <option value="">All Status</option>
                    <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="success" <?php echo $status === 'success' ? 'selected' : ''; ?>>Success</option>
                    <option value="failed" <?php echo $status === 'failed' ? 'selected' : ''; ?>>Failed</option>
                    <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter me-1"></i> Filter
                </button>
                <a href="transactions.php" class="btn btn-outline-secondary">
                    <i class="fas fa-times me-1"></i> Clear
                </a>
                <button type="button" class="btn btn-outline-info" onclick="location.reload()">
                    <i class="fas fa-sync-alt"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Transactions Table -->
<div class="card">
    <div class="card-header">
        <div class="d-flex align-items-center">
            <h4 class="card-title">Transaction History</h4>
            <span class="badge bg-primary ms-auto"><?php echo count($transactions); ?> records</span>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($transactions)): ?>
            <div class="text-center py-5">
                <i class="fas fa-receipt fa-4x text-muted mb-3"></i>
                <h5 class="text-muted">No transactions found</h5>
                <p class="text-muted">Try adjusting your filters or check back later</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover" id="transactionsTable">
                    <thead>
                        <tr>
                            <th>Transaction ID</th>
                            <th>Patient</th>
                            <th>Bill #</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $txn): ?>
                        <tr>
                            <td>
                                <code><?php echo htmlspecialchars($txn['transaction_id']); ?></code>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($txn['patient_name']); ?></strong>
                                <?php if ($txn['patient_phone'] !== 'N/A'): ?>
                                    <br><small class="text-muted"><?php echo htmlspecialchars($txn['patient_phone']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($txn['bill_number'] !== 'N/A'): ?>
                                    <span class="badge bg-light text-dark"><?php echo htmlspecialchars($txn['bill_number']); ?></span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong>₨<?php echo number_format($txn['amount'], 2); ?></strong>
                            </td>
                            <td>
                                <span class="badge bg-<?php 
                                    echo match($txn['status']) {
                                        'success' => 'success',
                                        'pending' => 'warning',
                                        'failed' => 'danger',
                                        'cancelled' => 'secondary',
                                        default => 'secondary'
                                    };
                                ?>"><?php echo ucfirst($txn['status']); ?></span>
                            </td>
                            <td>
                                <?php echo date('M j, Y', strtotime($txn['created_at'])); ?>
                                <br><small class="text-muted"><?php echo date('g:i A', strtotime($txn['created_at'])); ?></small>
                            </td>
                            <td>
                                <button class="btn btn-info btn-sm" onclick="viewTransaction(<?php echo htmlspecialchars(json_encode($txn)); ?>)" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Transaction Details Modal -->
<div class="modal fade" id="transactionModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-receipt me-2"></i>Transaction Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="transactionDetails">
                <!-- Details loaded via JavaScript -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" onclick="printTransaction()">
                    <i class="fas fa-print me-1"></i> Print
                </button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof jQuery === 'undefined') {
        console.error('jQuery not loaded');
        return;
    }
    
    $('#transactionsTable').DataTable({
        "pageLength": <?php echo (int)getSetting('records_per_page', 25); ?>,
        "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
        "order": [[5, "desc"]],
        "columnDefs": [
            { "orderable": false, "targets": [6] }
        ],
        "responsive": true,
        "language": {
            "search": "Search:",
            "lengthMenu": "Show _MENU_ entries",
            "info": "Showing _START_ to _END_ of _TOTAL_ transactions",
            "infoEmpty": "No transactions found",
            "infoFiltered": "(filtered from _MAX_ total)",
            "paginate": {
                "first": "First",
                "last": "Last",
                "next": "Next",
                "previous": "Previous"
            }
        }
    });
});

function viewTransaction(txn) {
    let responseHtml = '';
    if (txn.fonepay_response) {
        try {
            const responseData = JSON.parse(txn.fonepay_response);
            responseHtml = `
                <hr>
                <h6>FonePay Response</h6>
                <pre class="bg-light p-3 rounded"><code>${JSON.stringify(responseData, null, 2)}</code></pre>
            `;
        } catch (e) {
            responseHtml = `<hr><p class="text-muted">Raw response: ${txn.fonepay_response}</p>`;
        }
    }
    
    const statusClass = {
        'success': 'success',
        'pending': 'warning',
        'failed': 'danger',
        'cancelled': 'secondary'
    }[txn.status] || 'secondary';
    
    const detailsHtml = `
        <div class="row">
            <div class="col-md-6">
                <h6>Transaction Info</h6>
                <table class="table table-sm">
                    <tr><td><strong>Transaction ID</strong></td><td><code>${txn.transaction_id}</code></td></tr>
                    <tr><td><strong>Amount</strong></td><td><strong>₨${parseFloat(txn.amount).toLocaleString('en-IN', {minimumFractionDigits: 2})}</strong></td></tr>
                    <tr><td><strong>Currency</strong></td><td>${txn.currency || 'NPR'}</td></tr>
                    <tr><td><strong>Status</strong></td><td><span class="badge bg-${statusClass}">${txn.status.charAt(0).toUpperCase() + txn.status.slice(1)}</span></td></tr>
                </table>
            </div>
            <div class="col-md-6">
                <h6>Patient Info</h6>
                <table class="table table-sm">
                    <tr><td><strong>Name</strong></td><td>${txn.patient_name}</td></tr>
                    <tr><td><strong>Phone</strong></td><td>${txn.patient_phone || 'N/A'}</td></tr>
                    <tr><td><strong>Bill Number</strong></td><td>${txn.bill_number !== 'N/A' ? txn.bill_number : 'N/A'}</td></tr>
                </table>
            </div>
        </div>
        <hr>
        <h6>Timeline</h6>
        <table class="table table-sm">
            <tr><td><strong>Created</strong></td><td>${new Date(txn.created_at).toLocaleString()}</td></tr>
            <tr><td><strong>Updated</strong></td><td>${new Date(txn.updated_at).toLocaleString()}</td></tr>
        </table>
        ${responseHtml}
    `;
    
    $('#transactionDetails').html(detailsHtml);
    new bootstrap.Modal(document.getElementById('transactionModal')).show();
}

function exportTransactions(format) {
    const params = new URLSearchParams(window.location.search);
    params.set('export', format);
    window.location.href = 'ajax/export_transactions.php?' + params.toString();
}

function printTransaction() {
    const content = document.getElementById('transactionDetails').innerHTML;
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <html>
        <head>
            <title>Transaction Details</title>
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
        </head>
        <body class="p-4">
            <h4 class="mb-4">FonePay Transaction Details</h4>
            ${content}
            <script>window.print(); window.close();<\/script>
        </body>
        </html>
    `);
}
</script>
