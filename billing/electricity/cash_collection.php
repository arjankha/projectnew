<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../auth/login.php');
    exit;
}

// Check permission for billing access
require_once '../../admin/classes/PermissionManager.php';
require_once '../../includes/core/CacheManager.php';
require_once '../../includes/core/QueryCacheManager.php';
// require_once '../../includes/core/PageCacheManager.php'; // Temporarily disabled

$pdo = getDatabaseConnection();
$permissionManager = new PermissionManager($pdo);
$cache = new CacheManager();
$queryCache = new QueryCacheManager();

// Temporarily disable page caching
// $cacheKey = 'cash_collection_' . md5(serialize($_GET)) . '_user_' . $_SESSION['user_id'];
// if (startPageCache($cacheKey, 300)) {
//     exit; // Page served from cache
// }

// Check if user has cash collection permission
if (!$permissionManager->hasPermission($_SESSION['user_id'], 'electricity.cash_collection')) {
    http_response_code(403);
    include '../../403.php';
    exit;
}

// Get filter parameters
$date_from = $_GET['date_from'] ?? date('Y-m-d'); // Default to today
$date_to = $_GET['date_to'] ?? date('Y-m-d'); // Default to today
$payment_method = $_GET['payment_method'] ?? '';
$company_filter = $_GET['company_id'] ?? '';
$user_filter = $_GET['user_id'] ?? '';
$view_type = $_GET['view_type'] ?? 'summary'; // summary or details

$error_message = '';
$success_message = '';

try {
    $pdo = getDatabaseConnection();
    
    // Build query conditions
    $where_conditions = ["1=1"]; // Always true condition to start with
    $params = [];
    
    // Date filters
    if($date_from) {
        $where_conditions[] = "DATE(p.payment_date) >= ?";
        $params[] = $date_from;
    }
    
    if($date_to) {
        $where_conditions[] = "DATE(p.payment_date) <= ?";
        $params[] = $date_to;
    }
    
    // Payment method filter
    if($payment_method) {
        $where_conditions[] = "p.payment_method = ?";
        $params[] = $payment_method;
    }
    
    // Company filter
    if($company_filter) {
        $where_conditions[] = "p.company_id = ?";
        $params[] = $company_filter;
    }
    
    // User filter
    if($user_filter) {
        $where_conditions[] = "p.created_by = ?";
        $params[] = $user_filter;
    }
    
    $where_sql = "WHERE " . implode(" AND ", $where_conditions);
    
    // Get payment collections with proper grouping to avoid duplicates
    $stmt = $pdo->prepare("
        SELECT p.id, p.invoice_number, p.company_id, p.payment_amount, p.payment_method, 
               p.payment_date, p.receipt_number, p.notes, p.created_by, p.created_at,
               c.name as company_name, 
               c.address as company_address,
               c.phone as company_phone,
               u.full_name as collected_by
        FROM electricity_payments p
        LEFT JOIN companies c ON p.company_id = c.id
        LEFT JOIN users u ON p.created_by = u.id
        $where_sql
        ORDER BY p.payment_date DESC, p.id DESC
    ");
    $stmt->execute($params);
    $collections = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get user-wise summary
    $user_summary_stmt = $pdo->prepare("
        SELECT 
            p.created_by,
            u.full_name as user_name,
            COUNT(p.id) as total_transactions,
            SUM(p.payment_amount) as total_amount,
            SUM(CASE WHEN p.payment_method = 'cash' THEN p.payment_amount ELSE 0 END) as cash_amount,
            SUM(CASE WHEN p.payment_method = 'cheque' THEN p.payment_amount ELSE 0 END) as cheque_amount,
            SUM(CASE WHEN p.payment_method = 'bank_transfer' THEN p.payment_amount ELSE 0 END) as transfer_amount,
            SUM(CASE WHEN p.payment_method = 'card' THEN p.payment_amount ELSE 0 END) as card_amount,
            COUNT(CASE WHEN p.payment_method = 'cash' THEN 1 END) as cash_count,
            COUNT(CASE WHEN p.payment_method = 'cheque' THEN 1 END) as cheque_count,
            COUNT(CASE WHEN p.payment_method = 'bank_transfer' THEN 1 END) as transfer_count,
            COUNT(CASE WHEN p.payment_method = 'card' THEN 1 END) as card_count
        FROM electricity_payments p
        LEFT JOIN users u ON p.created_by = u.id
        $where_sql
        GROUP BY p.created_by, u.full_name
        ORDER BY total_amount DESC
    ");
    $user_summary_stmt->execute($params);
    $user_summary = $user_summary_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get summary statistics
    $summary_stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_transactions,
            SUM(p.payment_amount) as total_amount,
            SUM(CASE WHEN p.payment_method = 'cash' THEN p.payment_amount ELSE 0 END) as cash_total,
            SUM(CASE WHEN p.payment_method = 'cheque' THEN p.payment_amount ELSE 0 END) as cheque_total,
            SUM(CASE WHEN p.payment_method = 'bank_transfer' THEN p.payment_amount ELSE 0 END) as transfer_total,
            SUM(CASE WHEN p.payment_method = 'card' THEN p.payment_amount ELSE 0 END) as card_total,
            COUNT(CASE WHEN p.payment_method = 'cash' THEN 1 END) as cash_count,
            COUNT(CASE WHEN p.payment_method = 'cheque' THEN 1 END) as cheque_count,
            COUNT(CASE WHEN p.payment_method = 'bank_transfer' THEN 1 END) as transfer_count,
            COUNT(CASE WHEN p.payment_method = 'card' THEN 1 END) as card_count
        FROM electricity_payments p
        $where_sql
    ");
    $summary_stmt->execute($params);
    $summary = $summary_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get companies for filter dropdown (cached for 30 minutes)
    $companies = $queryCache->cachedQuery(
        $pdo,
        "SELECT c.id, c.name FROM companies c WHERE c.deleted_at IS NULL AND c.is_electricity_bill = 1 ORDER BY c.name",
        [],
        1800,
        ['companies']
    );
    
    // Get users for filter dropdown (cached for 30 minutes)
    $users = $queryCache->cachedQuery(
        $pdo,
        "SELECT u.id, u.full_name FROM users u WHERE u.full_name IS NOT NULL AND u.full_name != '' AND u.is_active = 1 ORDER BY u.full_name",
        [],
        1800,
        ['users']
    );
    
} catch (Exception $e) {
    $error_message = 'Database error: ' . $e->getMessage();
    $collections = [];
    $summary = [
        'total_transactions' => 0, 'total_amount' => 0,
        'cash_total' => 0, 'cheque_total' => 0, 'transfer_total' => 0, 'card_total' => 0,
        'cash_count' => 0, 'cheque_count' => 0, 'transfer_count' => 0, 'card_count' => 0
    ];
    $companies = [];
    $users = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Cash Collection Report - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <?php include '../../includes/favicon.php'; ?>
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="../../assets/css/bootstrap.min.css" />
    <link rel="stylesheet" href="../../assets/css/fonts.min.css" />
    <link rel="stylesheet" href="../../assets/css/plugins.min.css" />
    <link rel="stylesheet" href="../../assets/css/kaiadmin.min.css" />
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
    
    <style>
        .summary-card {
            border-left: 4px solid;
            transition: transform 0.2s;
        }
        .summary-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .method-cash { border-left-color: #28a745; }
        .method-cheque { border-left-color: #17a2b8; }
        .method-transfer { border-left-color: #6610f2; }
        .method-card { border-left-color: #fd7e14; }
        .method-total { border-left-color: #6c757d; }
        .receipt-badge {
            font-size: 0.75rem;
        }
        .select2-container--bootstrap-5 .select2-selection {
            min-height: 38px;
        }
        .user-summary-table th {
            background-color: #f8f9fa;
            font-weight: 600;
        }
        .method-breakdown {
            font-size: 0.85rem;
        }
        .method-item {
            display: inline-block;
            margin-right: 10px;
            padding: 2px 6px;
            border-radius: 3px;
            background-color: #e9ecef;
        }
        .cash-method { background-color: #d4edda; color: #155724; }
        .cheque-method { background-color: #d1ecf1; color: #0c5460; }
        .transfer-method { background-color: #e2e3f0; color: #383d41; }
        .card-method { background-color: #fff3cd; color: #856404; }
        
        @media print {
            .no-print { display: none !important; }
            .card { border: 1px solid #ddd !important; box-shadow: none !important; }
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include '../../includes/sidebar.php'; ?>
        <div class="main-panel">
            <?php include '../../includes/navbar.php'; ?>
            <div class="container">
                <div class="page-inner">
                    <div class="page-header d-flex align-items-center justify-content-between">
                        <div>
                            <h3 class="fw-bold mb-3">
                                <i class="fas fa-cash-register me-2"></i>Cash Collection Report
                            </h3>
                            <p class="text-muted mb-0">
                                Period: <?php echo date('M j, Y', strtotime($date_from)); ?> - <?php echo date('M j, Y', strtotime($date_to)); ?>
                            </p>
                        </div>
                        <div class="no-print">
                            <a href="index.php" class="btn btn-secondary btn-round me-2">
                                <i class="fas fa-arrow-left me-1"></i>Back to Billing
                            </a>
                            <button onclick="window.print()" class="btn btn-primary btn-round">
                                <i class="fas fa-print me-1"></i>Print Report
                            </button>
                        </div>
                    </div>
                    
                    <?php if ($error_message): ?>
                        <div class="alert alert-danger no-print">
                            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error_message; ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Filters -->
                    <div class="card no-print mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-filter me-2"></i>Filters & Search
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label">Date From</label>
                                    <input type="date" class="form-control" name="date_from" 
                                           value="<?php echo htmlspecialchars($date_from); ?>" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Date To</label>
                                    <input type="date" class="form-control" name="date_to" 
                                           value="<?php echo htmlspecialchars($date_to); ?>" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Payment Method</label>
                                    <select class="form-select" name="payment_method">
                                        <option value="">All Methods</option>
                                        <option value="cash" <?php echo $payment_method == 'cash' ? 'selected' : ''; ?>>Cash</option>
                                        <option value="cheque" <?php echo $payment_method == 'cheque' ? 'selected' : ''; ?>>Cheque</option>
                                        <option value="bank_transfer" <?php echo $payment_method == 'bank_transfer' ? 'selected' : ''; ?>>Bank Transfer</option>
                                        <option value="card" <?php echo $payment_method == 'card' ? 'selected' : ''; ?>>Card</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Company</label>
                                    <select class="form-select select2-company" name="company_id" data-placeholder="Search companies...">
                                        <option value="">All Companies</option>
                                        <?php foreach($companies as $company): ?>
                                            <option value="<?php echo $company['id']; ?>" 
                                                    <?php echo $company_filter == $company['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($company['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Collected By</label>
                                    <select class="form-select select2-user" name="user_id" data-placeholder="Search users...">
                                        <option value="">All Users</option>
                                        <?php foreach($users as $user): ?>
                                            <option value="<?php echo $user['id']; ?>" 
                                                    <?php echo $user_filter == $user['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($user['full_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search me-1"></i>Apply Filters
                                    </button>
                                    <a href="cash_collection.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-undo me-1"></i>Reset
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Summary Cards -->
                    <div class="row mb-4">
                        <div class="col-md-6 col-lg-2 mb-3">
                            <div class="card summary-card method-total">
                                <div class="card-body text-center">
                                    <h6 class="card-title text-muted">Total Collections</h6>
                                    <h4 class="text-dark"><?php echo number_format($summary['total_transactions'] ?? 0); ?></h4>
                                    <h5 class="text-success">Rs. <?php echo number_format($summary['total_amount'] ?? 0, 2); ?></h5>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-2 mb-3">
                            <div class="card summary-card method-cash">
                                <div class="card-body text-center">
                                    <h6 class="card-title text-muted">Cash</h6>
                                    <h5 class="text-dark"><?php echo number_format($summary['cash_count'] ?? 0); ?> payments</h5>
                                    <h6 class="text-success">Rs. <?php echo number_format($summary['cash_total'] ?? 0, 2); ?></h6>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-2 mb-3">
                            <div class="card summary-card method-cheque">
                                <div class="card-body text-center">
                                    <h6 class="card-title text-muted">Cheque</h6>
                                    <h5 class="text-dark"><?php echo number_format($summary['cheque_count'] ?? 0); ?> payments</h5>
                                    <h6 class="text-info">Rs. <?php echo number_format($summary['cheque_total'] ?? 0, 2); ?></h6>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-2 mb-3">
                            <div class="card summary-card method-transfer">
                                <div class="card-body text-center">
                                    <h6 class="card-title text-muted">Bank Transfer</h6>
                                    <h5 class="text-dark"><?php echo number_format($summary['transfer_count'] ?? 0); ?> payments</h5>
                                    <h6 class="text-primary">Rs. <?php echo number_format($summary['transfer_total'] ?? 0, 2); ?></h6>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-2 mb-3">
                            <div class="card summary-card method-card">
                                <div class="card-body text-center">
                                    <h6 class="card-title text-muted">Card</h6>
                                    <h5 class="text-dark"><?php echo number_format($summary['card_count'] ?? 0); ?> payments</h5>
                                    <h6 class="text-warning">Rs. <?php echo number_format($summary['card_total'] ?? 0, 2); ?></h6>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- User-wise Collection Summary -->
                    <?php if (!empty($user_summary)): ?>
                    <div class="card mt-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-users me-2"></i>User-wise Collection Summary
                                <span class="badge bg-info ms-2"><?php echo count($user_summary); ?> collectors</span>
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table id="userSummaryTable" class="table table-striped table-hover align-middle user-summary-table">
                                    <thead>
                                        <tr>
                                            <th>Collector</th>
                                            <th>Total Amount</th>
                                            <th>Transactions</th>
                                            <th>Payment Methods</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($user_summary as $user): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($user['user_name'] ?: 'System'); ?></strong>
                                            </td>
                                            <td>
                                                <strong class="text-success">Rs. <?php echo number_format($user['total_amount'] ?? 0, 2); ?></strong>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary"><?php echo $user['total_transactions'] ?? 0; ?> payments</span>
                                            </td>
                                            <td>
                                                <div class="method-breakdown">
                                                    <?php if(($user['cash_count'] ?? 0) > 0): ?>
                                                        <span class="method-item cash-method">
                                                            Cash: <?php echo $user['cash_count']; ?> (Rs. <?php echo number_format($user['cash_amount'] ?? 0, 0); ?>)
                                                        </span>
                                                    <?php endif; ?>
                                                    <?php if(($user['cheque_count'] ?? 0) > 0): ?>
                                                        <span class="method-item cheque-method">
                                                            Cheque: <?php echo $user['cheque_count']; ?> (Rs. <?php echo number_format($user['cheque_amount'] ?? 0, 0); ?>)
                                                        </span>
                                                    <?php endif; ?>
                                                    <?php if(($user['transfer_count'] ?? 0) > 0): ?>
                                                        <span class="method-item transfer-method">
                                                            Transfer: <?php echo $user['transfer_count']; ?> (Rs. <?php echo number_format($user['transfer_amount'] ?? 0, 0); ?>)
                                                        </span>
                                                    <?php endif; ?>
                                                    <?php if(($user['card_count'] ?? 0) > 0): ?>
                                                        <span class="method-item card-method">
                                                            Card: <?php echo $user['card_count']; ?> (Rs. <?php echo number_format($user['card_amount'] ?? 0, 0); ?>)
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary view-user-payments" 
                                                        data-user-id="<?php echo $user['created_by']; ?>"
                                                        data-user-name="<?php echo htmlspecialchars($user['user_name'] ?: 'System'); ?>"
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#userPaymentsModal"
                                                        title="View User's Payment Records">
                                                    <i class="fas fa-eye"></i> View Records
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- User Payments Modal -->
    <div class="modal fade" id="userPaymentsModal" tabindex="-1" aria-labelledby="userPaymentsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="userPaymentsModalLabel">
                        <i class="fas fa-user me-2"></i>Payment Records for: <span id="modalUserName"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="userPaymentsLoading" class="text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-2">Loading payment records...</p>
                    </div>
                    <div id="userPaymentsContent" style="display: none;">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover align-middle" id="userPaymentsTable">
                                <thead class="table-light">
                                    <tr>
                                        <th>Date</th>
                                        <th>Receipt #</th>
                                        <th>Invoice #</th>
                                        <th>Company</th>
                                        <th>Amount</th>
                                        <th>Method</th>
                                        <th>Notes</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody id="userPaymentsTableBody">
                                    <!-- Payment records will be loaded here -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div id="userPaymentsError" style="display: none;" class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <span id="errorMessage">Error loading payment records.</span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Core JS Files -->
    <script src="../../assets/js/core/jquery-3.7.1.min.js"></script>
    <script src="../../assets/js/core/popper.min.js"></script>
    <script src="../../assets/js/core/bootstrap.min.js"></script>
    <script src="../../assets/js/plugin/jquery-scrollbar/jquery.scrollbar.min.js"></script>
    <script src="../../assets/js/kaiadmin.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    
    <script>
    $(document).ready(function() {
        // Initialize Select2 dropdowns
        // MyMediQ Standard Select2 - Company Dropdown (Always Searchable)
        $('.select2-company').select2({
            theme: 'bootstrap-5',
            placeholder: 'Search companies...',
            allowClear: true,
            width: '100%',
            minimumResultsForSearch: 0 // Always enable search
        });
        
        // MyMediQ Standard Select2 - User Dropdown (Always Searchable)
        $('.select2-user').select2({
            theme: 'bootstrap-5',
            placeholder: 'Search users...',
            allowClear: true,
            width: '100%',
            minimumResultsForSearch: 0 // Always enable search
        });
        
        // Initialize DataTables
        $('#userSummaryTable').DataTable({
            "order": [[1, "desc"]], // Sort by total amount descending
            "pageLength": 10,
            "responsive": true,
            "columnDefs": [
                { "orderable": false, "targets": -1 } // Disable sorting on action column
            ],
            "language": {
                "search": "Search collectors:",
                "lengthMenu": "Show _MENU_ collectors per page",
                "info": "Showing _START_ to _END_ of _TOTAL_ collectors",
                "infoEmpty": "No collectors found",
                "infoFiltered": "(filtered from _MAX_ total collectors)"
            }
        });
        
        // Handle view user payments button click
        $('.view-user-payments').on('click', function() {
            var userId = $(this).data('user-id');
            var userName = $(this).data('user-name');
            
            $('#modalUserName').text(userName);
            $('#userPaymentsLoading').show();
            $('#userPaymentsContent').hide();
            $('#userPaymentsError').hide();
            
            // Load user payment records via AJAX
            $.ajax({
                url: 'ajax/get_user_payments.php',
                type: 'GET',
                data: {
                    user_id: userId,
                    date_from: '<?php echo $date_from; ?>',
                    date_to: '<?php echo $date_to; ?>',
                    payment_method: '<?php echo $payment_method; ?>',
                    company_id: '<?php echo $company_filter; ?>'
                },
                dataType: 'json',
                success: function(response) {
                    $('#userPaymentsLoading').hide();
                    
                    if (response.success) {
                        var tableBody = $('#userPaymentsTableBody');
                        tableBody.empty();
                        
                        if (response.payments.length > 0) {
                            response.payments.forEach(function(payment) {
                                var methodColors = {
                                    'cash': 'success',
                                    'cheque': 'info',
                                    'bank_transfer': 'primary',
                                    'card': 'warning'
                                };
                                var color = methodColors[payment.payment_method] || 'secondary';
                                var methodText = payment.payment_method.replace('_', ' ').replace(/\w\S*/g, function(txt) {
                                    return txt.charAt(0).toUpperCase() + txt.substr(1).toLowerCase();
                                });
                                
                                var row = '<tr>' +
                                    '<td>' + new Date(payment.payment_date).toLocaleDateString() + '</td>' +
                                    '<td><code>' + payment.receipt_number + '</code></td>' +
                                    '<td>' + payment.invoice_number + '</td>' +
                                    '<td><strong>' + payment.company_name + '</strong></td>' +
                                    '<td><strong class="text-success">Rs. ' + parseFloat(payment.payment_amount).toLocaleString() + '</strong></td>' +
                                    '<td><span class="badge bg-' + color + '">' + methodText + '</span></td>' +
                                    '<td>' + (payment.notes || '-') + '</td>' +
                                    '<td><a href="receipt.php?receipt=' + encodeURIComponent(payment.receipt_number) + '" class="btn btn-sm btn-outline-primary" target="_blank" title="View Receipt"><i class="fas fa-receipt"></i></a></td>' +
                                    '</tr>';
                                tableBody.append(row);
                            });
                            
                            $('#userPaymentsContent').show();
                        } else {
                            tableBody.html('<tr><td colspan="8" class="text-center text-muted py-4">No payment records found for this user.</td></tr>');
                            $('#userPaymentsContent').show();
                        }
                    } else {
                        $('#errorMessage').text(response.message || 'Error loading payment records.');
                        $('#userPaymentsError').show();
                    }
                },
                error: function() {
                    $('#userPaymentsLoading').hide();
                    $('#errorMessage').text('Failed to load payment records. Please try again.');
                    $('#userPaymentsError').show();
                }
            });
        });
        
        // Quick filter buttons
        $('.method-filter').on('click', function(e) {
            e.preventDefault();
            var method = $(this).data('method');
            var currentUrl = new URL(window.location.href);
            currentUrl.searchParams.set('payment_method', method);
            window.location.href = currentUrl.toString();
        });
    });
    </script>
</body>
</html>
<?php
// End page caching - temporarily disabled
// endPageCache();
?>
