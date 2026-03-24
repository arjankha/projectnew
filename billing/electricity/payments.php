<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/core/helpers.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../auth/login.php');
    exit;
}

// Check permission for billing access
require_once '../../admin/classes/PermissionManager.php';
$pdo = getDatabaseConnection();
$permissionManager = new PermissionManager($pdo);

// Check if user has payments permission
if (!$permissionManager->hasPermission($_SESSION['user_id'], 'electricity.payments')) {
    http_response_code(403);
    include '../../403.php';
    exit;
}

$company_id = isset($_GET['company_id']) ? intval($_GET['company_id']) : 0;
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$payment_method = $_GET['payment_method'] ?? '';

try {
    $pdo = getDatabaseConnection();
    
    // Get company info if specified
    $company = null;
    if($company_id > 0){
        $stmt = $pdo->prepare("SELECT name FROM companies WHERE id = ?");
        $stmt->execute([$company_id]);
        $company = $stmt->fetch();
    }
    
    // Build query
    $where_conditions = [];
    $params = [];
    
    if($company_id > 0){
        $where_conditions[] = "p.company_id = ?";
        $params[] = $company_id;
    }
    
    if($date_from){
        $where_conditions[] = "DATE(p.payment_date) >= ?";
        $params[] = $date_from;
    }
    
    if($date_to){
        $where_conditions[] = "DATE(p.payment_date) <= ?";
        $params[] = $date_to;
    }
    
    if($payment_method){
        $where_conditions[] = "p.payment_method = ?";
        $params[] = $payment_method;
    }
    
    $where_sql = $where_conditions ? "WHERE " . implode(" AND ", $where_conditions) : "";
    
    // Get payments
    $stmt = $pdo->prepare("
        SELECT p.*, c.name as company_name, u.full_name as created_by_name
        FROM electricity_payments p
        JOIN companies c ON p.company_id = c.id
        LEFT JOIN users u ON p.created_by = u.id
        $where_sql
        ORDER BY p.payment_date DESC
    ");
    $stmt->execute($params);
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get totals
    $total_stmt = $pdo->prepare("
        SELECT COUNT(*) as count, SUM(payment_amount) as total
        FROM electricity_payments p
        $where_sql
    ");
    $total_stmt->execute($params);
    $totals = $total_stmt->fetch();
    
} catch (Exception $e) {
    $error_message = 'Database error: ' . $e->getMessage();
    $payments = [];
    $totals = ['count' => 0, 'total' => 0];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Payment Records - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <?php include '../../includes/favicon.php'; ?>
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/plugins.min.css'); ?>" />
    <link rel="stylesheet" href="<?php echo asset('css/kaiadmin.min.css'); ?>" />
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
</head>
<body>
    <div class="wrapper">
        <?php include '../../includes/sidebar.php'; ?>
        <div class="main-panel">
            <?php include '../../includes/navbar.php'; ?>
            <div class="container">
                <div class="page-inner">
                    <div class="page-header d-flex align-items-center justify-content-between">
                        <h3 class="fw-bold mb-3">
                            Payment Records
                            <?php if($company): ?>
                                - <?php echo htmlspecialchars($company['name']); ?>
                            <?php endif; ?>
                        </h3>
                        <a href="index.php" class="btn btn-secondary btn-round">
                            <i class="fas fa-arrow-left me-2"></i>Back to Billing
                        </a>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title mb-0">
                                <i class="fas fa-money-bill-wave me-2"></i>Payment Records
                            </h4>
                        </div>
                        <div class="card-body">
                            <!-- Filters -->
                            <form class="row g-3 mb-4" method="GET">
                                <input type="hidden" name="company_id" value="<?php echo $company_id; ?>">
                                <div class="col-md-3">
                                    <label class="form-label">Date From</label>
                                    <input type="date" class="form-control" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Date To</label>
                                    <input type="date" class="form-control" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Payment Method</label>
                                    <select class="form-select" name="payment_method">
                                        <option value="">All Methods</option>
                                        <option value="cash" <?php echo $payment_method == 'cash' ? 'selected' : ''; ?>>Cash</option>
                                        <option value="cheque" <?php echo $payment_method == 'cheque' ? 'selected' : ''; ?>>Cheque</option>
                                        <option value="bank_transfer" <?php echo $payment_method == 'bank_transfer' ? 'selected' : ''; ?>>Bank Transfer</option>
                                        <option value="card" <?php echo $payment_method == 'card' ? 'selected' : ''; ?>>Card</option>
                                    </select>
                                </div>
                                <div class="col-md-3 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-filter me-1"></i>Filter
                                    </button>
                                </div>
                            </form>
                            
                            <!-- Summary -->
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <div class="card bg-primary text-white">
                                        <div class="card-body">
                                            <h5>Total Payments</h5>
                                            <h3><?php echo number_format($totals['count']); ?></h3>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card bg-success text-white">
                                        <div class="card-body">
                                            <h5>Total Amount</h5>
                                            <h3>Rs. <?php echo number_format($totals['total'] ?? 0, 2); ?></h3>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Payments Table -->
                            <div class="table-responsive">
                                <table id="paymentsTable" class="table table-bordered align-middle table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Date</th>
                                            <th>Receipt #</th>
                                            <th>Invoice #</th>
                                            <th>Company</th>
                                            <th>Amount</th>
                                            <th>Method</th>
                                            <th>Processed By</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($payments as $payment): ?>
                                        <tr>
                                            <td><?php echo date('M j, Y g:i A', strtotime($payment['payment_date'])); ?></td>
                                            <td><code><?php echo htmlspecialchars($payment['receipt_number']); ?></code></td>
                                            <td><?php echo htmlspecialchars($payment['invoice_number']); ?></td>
                                            <td><?php echo htmlspecialchars($payment['company_name']); ?></td>
                                            <td>Rs. <?php echo number_format($payment['payment_amount'], 2); ?></td>
                                            <td>
                                                <span class="badge badge-info">
                                                    <?php echo ucwords(str_replace('_', ' ', $payment['payment_method'])); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($payment['created_by_name'] ?? 'System'); ?></td>
                                            <td>
                                                <a href="receipt.php?receipt=<?php echo urlencode($payment['receipt_number']); ?>" 
                                                   class="btn btn-sm btn-outline-primary" target="_blank">
                                                    <i class="fas fa-receipt"></i> View Receipt
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Core JS Files -->
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
    <script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/plugin/jquery-scrollbar/jquery.scrollbar.min.js'); ?>"></script>
    <script src="<?php echo asset('js/kaiadmin.min.js'); ?>"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script>
    $(document).ready(function() {
        $('#paymentsTable').DataTable({
            "order": [[0, "desc"]],
            "pageLength": 25
        });
    });
    </script>
</body>
</html>
