<?php
/**
 * Resource Management - Loans
 * Uses existing 'product_loans' table
 */
include '../../includes/initial.php';

$pdo = getDatabaseConnection();

// Check permission
if (!hasPermission('resource_management.access') && !hasPermission('admin.access')) {
    http_response_code(403);
    include '../../403.php';
    exit;
}

$message = '';
$messageType = '';

// Get logged-in user
$logged_in_user = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'System';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action === 'request_loan') {
            $loan_number = 'LN-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
            
            // Get item details
            $item = $pdo->prepare("SELECT item_code, name FROM product_items WHERE id = ?")->execute([$_POST['item_id']]);
            $item = $pdo->query("SELECT item_code, name FROM product_items WHERE id = " . intval($_POST['item_id']))->fetch();
            
            $stmt = $pdo->prepare("
                INSERT INTO product_loans (loan_number, timestamp, item_id, equipment_name, department, 
                    loan_by, loan_to_department, loan_to_person, purpose_of_loan, requested_by,
                    expected_return_date, loan_status, created_at)
                VALUES (?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, 'requested', NOW())
            ");
            $stmt->execute([
                $loan_number,
                $_POST['item_id'],
                $item['name'] ?? $_POST['equipment_name'] ?? '',
                $_POST['department'] ?? '',
                $logged_in_user,
                $_POST['loan_to_department'],
                $_POST['loan_to_person'],
                $_POST['purpose_of_loan'],
                $logged_in_user,
                $_POST['expected_return_date']
            ]);
            
            $message = "Loan request submitted! Loan Number: $loan_number";
            $messageType = 'success';
        }
        
        if ($action === 'approve' && isset($_POST['loan_id'])) {
            $pdo->prepare("UPDATE product_loans SET loan_status = 'approved', approved_by = ?, approved_date = NOW(), notes = ? WHERE id = ?")
                ->execute([$logged_in_user, $_POST['notes'] ?? '', $_POST['loan_id']]);
            $message = 'Loan approved!';
            $messageType = 'success';
        }
        
        if ($action === 'reject' && isset($_POST['loan_id'])) {
            $pdo->prepare("UPDATE product_loans SET loan_status = 'rejected', approved_by = ?, approved_date = NOW(), notes = ? WHERE id = ?")
                ->execute([$logged_in_user, $_POST['notes'] ?? '', $_POST['loan_id']]);
            $message = 'Loan rejected!';
            $messageType = 'warning';
        }
        
        if ($action === 'return' && isset($_POST['loan_id'])) {
            $pdo->prepare("UPDATE product_loans SET loan_status = 'returned', actual_return_date = NOW(), notes = CONCAT(IFNULL(notes, ''), '\nReturned: ', ?) WHERE id = ?")
                ->execute([$_POST['notes'] ?? '', $_POST['loan_id']]);
            $message = 'Item marked as returned!';
            $messageType = 'success';
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Get filter
$filter_status = $_GET['status'] ?? '';

// Build query
$where = "1=1";
$params = [];
if ($filter_status) {
    $where .= " AND pl.loan_status = ?";
    $params[] = $filter_status;
}

// Get loans
$stmt = $pdo->prepare("
    SELECT pl.*, pi.item_code, p.name as item_name
    FROM product_loans pl
    LEFT JOIN product_items pi ON pl.item_id = pi.id
    LEFT JOIN products p ON pi.product_id = p.id
    WHERE $where
    ORDER BY 
        FIELD(pl.loan_status, 'requested', 'approved', 'returned', 'rejected'),
        pl.timestamp DESC
");
$stmt->execute($params);
$loans = $stmt->fetchAll();

// Statistics
$stats = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN loan_status = 'requested' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN loan_status = 'approved' THEN 1 ELSE 0 END) as active,
        SUM(CASE WHEN loan_status = 'approved' AND expected_return_date < CURDATE() THEN 1 ELSE 0 END) as overdue,
        SUM(CASE WHEN loan_status = 'returned' THEN 1 ELSE 0 END) as returned
    FROM product_loans
")->fetch();

// Get items and departments for dropdowns
$items = $pdo->query("SELECT pi.id, pi.item_code, p.name FROM product_items pi LEFT JOIN products p ON pi.product_id = p.id WHERE pi.deleted_at IS NULL AND pi.status = 'deployed' ORDER BY p.name")->fetchAll();
$departments = $pdo->query("SELECT id, name FROM departments WHERE deleted_at IS NULL AND type = 'department' ORDER BY name")->fetchAll();
?>

<style>
    .stat-card { border-radius: 12px; padding: 1.5rem; color: white; margin-bottom: 1rem; }
    .stat-card.primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
    .stat-card.warning { background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%); }
    .stat-card.success { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); }
    .stat-card.danger { background: linear-gradient(135deg, #dc3545 0%, #e83e8c 100%); }
    .stat-number { font-size: 2rem; font-weight: bold; }
    .status-badge { padding: 0.35rem 0.75rem; border-radius: 20px; font-size: 0.8rem; font-weight: 500; }
    .status-requested { background: #ffc107; color: #000; }
    .status-approved { background: #28a745; color: white; }
    .status-returned { background: #17a2b8; color: white; }
    .status-rejected { background: #dc3545; color: white; }
</style>

<!-- Page Header -->
<div class="d-flex align-items-center justify-content-between flex-wrap pt-2 pb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fas fa-handshake me-2 text-info"></i>Loan Management</h3>
        <p class="text-muted mb-0">Request, approve, and track equipment loans</p>
    </div>
    <div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#requestLoanModal">
            <i class="fas fa-plus me-1"></i>Request Loan
        </button>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
    <?php echo $message; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Stats -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="stat-card primary">
            <div class="stat-number"><?php echo $stats['total'] ?? 0; ?></div>
            <div>Total Loans</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card warning">
            <div class="stat-number"><?php echo $stats['pending'] ?? 0; ?></div>
            <div>Pending Approval</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card success">
            <div class="stat-number"><?php echo $stats['active'] ?? 0; ?></div>
            <div>Active Loans</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card danger">
            <div class="stat-number"><?php echo $stats['overdue'] ?? 0; ?></div>
            <div>Overdue Returns</div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <div class="btn-group">
            <a href="?" class="btn btn-outline-primary <?php echo !$filter_status ? 'active' : ''; ?>">All</a>
            <a href="?status=requested" class="btn btn-outline-warning <?php echo $filter_status === 'requested' ? 'active' : ''; ?>">Pending</a>
            <a href="?status=approved" class="btn btn-outline-success <?php echo $filter_status === 'approved' ? 'active' : ''; ?>">Active</a>
            <a href="?status=returned" class="btn btn-outline-info <?php echo $filter_status === 'returned' ? 'active' : ''; ?>">Returned</a>
            <a href="?status=rejected" class="btn btn-outline-danger <?php echo $filter_status === 'rejected' ? 'active' : ''; ?>">Rejected</a>
        </div>
    </div>
</div>

<!-- Loans Table -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="loansTable">
                <thead>
                    <tr>
                        <th>Loan #</th>
                        <th>Item</th>
                        <th>Loan To</th>
                        <th>Purpose</th>
                        <th>Expected Return</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($loans as $loan): ?>
                    <?php 
                        $isOverdue = $loan['loan_status'] === 'approved' && 
                                     $loan['expected_return_date'] && 
                                     strtotime($loan['expected_return_date']) < time();
                    ?>
                    <tr class="<?php echo $isOverdue ? 'table-danger' : ''; ?>">
                        <td><code><?php echo htmlspecialchars($loan['loan_number']); ?></code></td>
                        <td>
                            <strong><?php echo htmlspecialchars($loan['item_code'] ?? $loan['equipment_id'] ?? ''); ?></strong>
                            <br><small class="text-muted"><?php echo htmlspecialchars($loan['item_name'] ?? $loan['equipment_name']); ?></small>
                        </td>
                        <td>
                            <?php echo htmlspecialchars($loan['loan_to_person']); ?>
                            <br><small class="text-muted"><?php echo htmlspecialchars($loan['loan_to_department']); ?></small>
                        </td>
                        <td><small><?php echo htmlspecialchars(substr($loan['purpose_of_loan'], 0, 50)); ?>...</small></td>
                        <td>
                            <?php echo $loan['expected_return_date'] ? date('d M Y', strtotime($loan['expected_return_date'])) : '-'; ?>
                            <?php if ($isOverdue): ?><br><span class="badge bg-danger">Overdue</span><?php endif; ?>
                        </td>
                        <td>
                            <span class="status-badge status-<?php echo $loan['loan_status']; ?>">
                                <?php echo ucfirst($loan['loan_status']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($loan['loan_status'] === 'requested'): ?>
                                <button class="btn btn-sm btn-success" onclick="approveLoan(<?php echo $loan['id']; ?>)" title="Approve">
                                    <i class="fas fa-check"></i>
                                </button>
                                <button class="btn btn-sm btn-danger" onclick="rejectLoan(<?php echo $loan['id']; ?>)" title="Reject">
                                    <i class="fas fa-times"></i>
                                </button>
                            <?php elseif ($loan['loan_status'] === 'approved'): ?>
                                <button class="btn btn-sm btn-info" onclick="returnLoan(<?php echo $loan['id']; ?>)" title="Mark Returned">
                                    <i class="fas fa-undo"></i> Return
                                </button>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Request Loan Modal -->
<div class="modal fade" id="requestLoanModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="request_loan">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-handshake me-2"></i>Request Equipment Loan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Select Item <span class="text-danger">*</span></label>
                            <select name="item_id" class="form-select modal-select2" required>
                                <option value="">-- Select Item --</option>
                                <?php foreach ($items as $item): ?>
                                    <option value="<?php echo $item['id']; ?>">
                                        <?php echo htmlspecialchars($item['item_code'] . ' - ' . $item['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Current Department</label>
                            <input type="text" name="department" class="form-control" placeholder="Auto-filled">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Loan To Department <span class="text-danger">*</span></label>
                            <select name="loan_to_department" class="form-select" required>
                                <option value="">-- Select Department --</option>
                                <?php foreach ($departments as $d): ?>
                                    <option value="<?php echo htmlspecialchars($d['name']); ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Loan To Person <span class="text-danger">*</span></label>
                            <input type="text" name="loan_to_person" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Expected Return Date <span class="text-danger">*</span></label>
                            <input type="date" name="expected_return_date" class="form-control" required 
                                   min="<?php echo date('Y-m-d'); ?>" value="<?php echo date('Y-m-d', strtotime('+7 days')); ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Purpose of Loan <span class="text-danger">*</span></label>
                            <textarea name="purpose_of_loan" class="form-control" rows="3" required></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane me-1"></i>Submit Request</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Action Form (hidden) -->
<form id="actionForm" method="POST" style="display:none;">
    <input type="hidden" name="action" id="actionType">
    <input type="hidden" name="loan_id" id="actionLoanId">
    <input type="hidden" name="notes" id="actionNotes">
</form>

<!-- Select2 -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    $('#loansTable').DataTable({ order: [[0, 'desc']], pageLength: 25 });
    
    var $modal = $('#requestLoanModal');
    $modal.on('shown.bs.modal', function() {
        $modal.find('.modal-select2').select2({
            theme: 'bootstrap-5',
            dropdownParent: $modal.find('.modal-body'),
            allowClear: true,
            placeholder: 'Search items...',
            width: '100%'
        });
    });
});

function approveLoan(id) {
    if (confirm('Approve this loan request?')) {
        $('#actionType').val('approve');
        $('#actionLoanId').val(id);
        $('#actionForm').submit();
    }
}

function rejectLoan(id) {
    var notes = prompt('Reason for rejection (optional):');
    if (notes !== null) {
        $('#actionType').val('reject');
        $('#actionLoanId').val(id);
        $('#actionNotes').val(notes);
        $('#actionForm').submit();
    }
}

function returnLoan(id) {
    if (confirm('Mark this item as returned?')) {
        var notes = prompt('Return notes (optional):');
        $('#actionType').val('return');
        $('#actionLoanId').val(id);
        $('#actionNotes').val(notes || '');
        $('#actionForm').submit();
    }
}
</script>
