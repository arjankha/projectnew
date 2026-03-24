<?php
session_start();
require_once '../../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../auth/login.php');
    exit;
}

// Check permission for billing access
require_once '../../admin/classes/PermissionManager.php';
$pdo = getDatabaseConnection();
$permissionManager = new PermissionManager($pdo);

// Check if user has electricity view permission
if (!$permissionManager->hasPermission($_SESSION['user_id'], 'electricity.view')) {
    http_response_code(403);
    include '../../403.php';
    exit;
}

$customer_id = isset($_GET['customer_id']) ? intval($_GET['customer_id']) : 0;
$year_filter = isset($_GET['year']) ? intval($_GET['year']) : '';
$month_filter = isset($_GET['month']) ? trim($_GET['month']) : '';
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';
$success_message = '';
$error_message = '';

try {
    $pdo = getDatabaseConnection();
    $company_stmt = $pdo->prepare("SELECT id, name FROM companies WHERE id = ?");
    $company_stmt->execute([$customer_id]);
    $company = $company_stmt->fetch();
    $filters_sql = " WHERE eb.company_id = ?";
    $params = [$customer_id];
    if($year_filter){ $filters_sql .= " AND eb.bill_year = ?"; $params[]=$year_filter; }
    if($month_filter){ $filters_sql .= " AND eb.bill_month = ?"; $params[]=$month_filter; }
    if($status_filter){ $filters_sql .= " AND eb.status = ?"; $params[]=$status_filter; }
    // Check if receipt_number column exists
    $column_check = $pdo->query("SHOW COLUMNS FROM electricity_bill LIKE 'receipt_number'");
    $has_receipt_column = $column_check->rowCount() > 0;
    
    // Check if electricity_payments table exists
    $payment_table_check = $pdo->query("SHOW TABLES LIKE 'electricity_payments'");
    $has_payment_table = $payment_table_check->rowCount() > 0;
    
    if ($has_receipt_column && $has_payment_table) {
        $invoice_stmt = $pdo->prepare("
            SELECT eb.invoice_number, eb.bill_year, eb.bill_month, eb.status, eb.receipt_number, 
                   SUM(eb.total_amount) AS total_amount,
                   COUNT(ep.id) as payment_count,
                   GROUP_CONCAT(ep.payment_method) as payment_methods
            FROM electricity_bill eb
            LEFT JOIN electricity_payments ep ON eb.invoice_number = ep.invoice_number
            $filters_sql 
            GROUP BY eb.invoice_number, eb.bill_year, eb.bill_month, eb.status, eb.receipt_number 
            ORDER BY eb.bill_year DESC, eb.bill_month DESC, eb.invoice_number DESC
        ");
    } else if ($has_receipt_column) {
        $invoice_stmt = $pdo->prepare("SELECT invoice_number, bill_year, bill_month, status, receipt_number, SUM(total_amount) AS total_amount FROM electricity_bill $filters_sql GROUP BY invoice_number, bill_year, bill_month, status, receipt_number ORDER BY bill_year DESC, bill_month DESC, invoice_number DESC");
    } else {
        $invoice_stmt = $pdo->prepare("SELECT invoice_number, bill_year, bill_month, status, SUM(total_amount) AS total_amount FROM electricity_bill $filters_sql GROUP BY invoice_number, bill_year, bill_month, status ORDER BY bill_year DESC, bill_month DESC, invoice_number DESC");
    }
    $invoice_stmt->execute($params);
    $invoices = $invoice_stmt->fetchAll();
    
    // Get payment methods from database (only active ones)
    $payment_methods_stmt = $pdo->query("SELECT id, name FROM payment_methods WHERE is_active = 1 ORDER BY is_default DESC, name ASC");
    $payment_methods = $payment_methods_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error_message = 'Database error: ' . $e->getMessage();
    $company = null;
    $invoices = [];
    $payment_methods = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>Electricity Bill History - <?php echo APP_NAME; ?></title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <?php include '../../includes/favicon.php'; ?>
    <!-- Fonts and icons -->
    <script src="../../assets/js/plugin/webfont/webfont.min.js"></script>
    <script>
        WebFont.load({
            google: { families: ["Public Sans:300,400,500,600,700"] },
            custom: {
                families: ["Font Awesome 5 Solid", "Font Awesome 5 Regular", "Font Awesome 5 Brands", "simple-line-icons"],
                urls: ["../../assets/css/fonts.min.css"],
            },
            active: function () {
                sessionStorage.fonts = true;
            },
        });
    </script>
    <!-- CSS Files -->
    <link rel="stylesheet" href="../../assets/css/bootstrap.min.css" />
    <link rel="stylesheet" href="../../assets/css/fonts.min.css" />
    <link rel="stylesheet" href="../../assets/css/plugins.min.css" />
    <link rel="stylesheet" href="../../assets/css/kaiadmin.min.css" />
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
                        <h3 class="fw-bold mb-3">Billing History for <?php echo htmlspecialchars($company['name'] ?? ''); ?></h3>
                        <div class="btn-group">
                            <a href="index.php" class="btn btn-secondary btn-round"><i class="fas fa-arrow-left me-2"></i>Back to List</a>
                            <a href="cash_collection.php?company_id=<?php echo $customer_id; ?>" class="btn btn-success btn-round"><i class="fas fa-cash-register me-2"></i>Cash Collection</a>
                        </div>
                    </div>
                    <?php if ($error_message): ?>
                        <div class="alert alert-danger"> <?php echo $error_message; ?> </div>
                    <?php endif; ?>
                    <div class="card">
                        <div class="card-header d-flex align-items-center justify-content-between">
                            <h4 class="card-title mb-0"><i class="fas fa-file-invoice me-2"></i>Electricity Invoices</h4>
                            <button class="btn btn-secondary btn-sm print-summary-btn"><i class="fas fa-print me-1"></i>Print Summary</button>
                        </div>
                        <div class="card-body">
                            <form class="row g-2 mb-3" id="filterForm" method="GET">
                                <input type="hidden" name="customer_id" value="<?php echo $customer_id; ?>">
                                <div class="col-md-3">
                                    <select class="form-select" name="year">
                                        <option value="">All Years</option>
                                        <?php for($y=date('Y')+57; $y>=2080; $y--): ?>
                                            <option value="<?php echo $y; ?>" <?php if($year_filter==$y) echo 'selected'; ?>><?php echo $y; ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <?php $months=['Baisakh','Jestha','Ashadh','Shrawan','Bhadra','Ashwin','Kartik','Mangsir','Poush','Magh','Falgun','Chaitra']; ?>
                                    <select class="form-select" name="month">
                                        <option value="">All Months</option>
                                        <?php foreach($months as $m): ?>
                                            <option value="<?php echo $m; ?>" <?php if($month_filter==$m) echo 'selected'; ?>><?php echo $m; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <select class="form-select" name="status">
                                        <option value="">All Status</option>
                                        <?php foreach(['unpaid','paid','partial'] as $st): ?>
                                            <option value="<?php echo $st; ?>" <?php if($status_filter==$st) echo 'selected'; ?>><?php echo ucfirst($st); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3 d-grid">
                                    <button class="btn btn-primary" type="submit"><i class="fas fa-filter me-1"></i>Filter</button>
                                </div>
                            </form>
                            <div class="table-responsive">
                                <table id="billsTable" class="table table-bordered align-middle table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Year</th>
                                            <th>Month</th>
                                            <th>Invoice #</th>
                                            <th>Total Amount</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                            <th>Print</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($invoices as $inv): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($inv['bill_year']); ?></td>
                                            <td><?php echo htmlspecialchars($inv['bill_month']); ?></td>
                                            <td><?php echo htmlspecialchars($inv['invoice_number']); ?></td>
                                            <td><?php echo number_format($inv['total_amount'],2); ?></td>
                                            <td class="status-cell">
                                                <span class="badge badge-<?php echo ($inv['status'] == 'paid') ? 'success' : (($inv['status'] == 'partial') ? 'warning' : 'danger'); ?>">
                                                    <?php echo ucfirst(htmlspecialchars($inv['status'])); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if($inv['status']!='paid'): ?>
                                                    <button class="btn btn-success btn-sm mark-paid-btn" 
                                                            data-invoice="<?php echo $inv['invoice_number']; ?>" 
                                                            data-amount="<?php echo $inv['total_amount']; ?>"
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#paymentModal">
                                                        <i class="fas fa-check-circle me-1"></i>Mark Paid
                                                    </button>
                                                <?php else: ?>
                                                    <?php 
                                                    $has_payments = isset($inv['payment_count']) && $inv['payment_count'] > 0;
                                                    ?>
                                                    <?php if($has_payments): ?>
                                                        <button class="btn btn-secondary btn-sm" disabled 
                                                                title="Cannot mark as unpaid - Payment records exist" 
                                                                data-bs-toggle="tooltip">
                                                            <i class="fas fa-lock me-1"></i>Paid (Locked)
                                                        </button>
                                                    <?php else: ?>
                                                        <button class="btn btn-warning btn-sm toggle-status-btn" 
                                                                data-invoice="<?php echo $inv['invoice_number']; ?>" 
                                                                data-new="unpaid">
                                                            <i class="fas fa-undo me-1"></i>Mark Unpaid
                                                        </button>
                                                    <?php endif; ?>
                                                    <a href="receipt.php?receipt=<?php echo urlencode($inv['receipt_number'] ?? ''); ?>" 
                                                       class="btn btn-info btn-sm" target="_blank" 
                                                       <?php echo (!isset($inv['receipt_number']) || !$inv['receipt_number']) ? 'style="display:none;"' : ''; ?>>
                                                        <i class="fas fa-receipt me-1"></i>Receipt
                                                    </a>
                                                <?php endif; ?>
                                            </td>
                                            <td><a href="invoice.php?invoice_number=<?php echo urlencode($inv['invoice_number']); ?>" class="btn btn-sm btn-outline-primary" target="_blank"><i class="fas fa-print"></i></a></td>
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
    
    <!-- Payment Modal -->
    <div class="modal fade" id="paymentModal" tabindex="-1" aria-labelledby="paymentModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="paymentModalLabel">
                        <i class="fas fa-money-bill-wave me-2"></i>Record Payment
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="paymentForm">
                    <div class="modal-body">
                        <input type="hidden" id="modalInvoiceNumber" name="invoice_number">
                        
                        <div class="mb-3">
                            <label for="paymentAmount" class="form-label">Payment Amount <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">Rs.</span>
                                <input type="number" class="form-control" id="paymentAmount" name="payment_amount" 
                                       step="0.01" min="0" required>
                            </div>
                            <div class="form-text">Leave empty to use full invoice amount</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="paymentMethod" class="form-label">Payment Method</label>
                            <select class="form-select" id="paymentMethod" name="payment_method_id">
                                <?php foreach ($payment_methods as $pm): ?>
                                <option value="<?php echo $pm['id']; ?>"><?php echo htmlspecialchars($pm['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="paymentNotes" class="form-label">Notes (Optional)</label>
                            <textarea class="form-control" id="paymentNotes" name="payment_notes" 
                                      rows="3" placeholder="Any additional notes about this payment..."></textarea>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            A receipt will be automatically generated and can be printed after payment is recorded.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save me-1"></i>Record Payment
                        </button>
                    </div>
                </form>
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
    <script>
    $(document).ready(function() {
        // Initialize tooltips for disabled buttons
        $('[data-bs-toggle="tooltip"]').tooltip();
        
        $('#billsTable').DataTable({
            "order": [[0, "desc"], [1, "desc"]],
            "pageLength": 25
        });
        
        // Print Summary button (invoice-wise)
        $('.print-summary-btn').on('click', function() {
            var invoices = <?php echo json_encode($invoices); ?>;
            var printWindow = window.open('', '', 'width=900,height=700');
            var html = '<h3>Electricity Invoice Summary for <?php echo htmlspecialchars($company['name'] ?? ''); ?></h3>';
            html += '<table border="1" cellpadding="6" cellspacing="0" style="width:100%;border-collapse:collapse;"><thead><tr><th>Year</th><th>Month</th><th>Invoice #</th><th>Total</th><th>Status</th></tr></thead><tbody>';
            invoices.forEach(function(inv) {
                html += '<tr>' +
                    '<td>' + inv.bill_year + '</td>' +
                    '<td>' + inv.bill_month + '</td>' +
                    '<td>' + inv.invoice_number + '</td>' +
                    '<td>' + parseFloat(inv.total_amount).toFixed(2) + '</td>' +
                    '<td>' + inv.status + '</td>' +
                '</tr>';
            });
            html += '</tbody></table>';
            printWindow.document.write(html);
            printWindow.document.close();
            printWindow.print();
        });
        
        // Handle mark paid button click
        $(document).on('click', '.mark-paid-btn', function(){
            var btn = $(this);
            var invoice = btn.data('invoice');
            var amount = btn.data('amount');
            
            $('#modalInvoiceNumber').val(invoice);
            $('#paymentAmount').val(amount);
            $('#paymentModalLabel').html('<i class="fas fa-money-bill-wave me-2"></i>Record Payment for Invoice: ' + invoice);
        });
        
        // Handle payment form submission
        $('#paymentForm').on('submit', function(e){
            e.preventDefault();
            
            var formData = new FormData(this);
            formData.append('status', 'paid');
            
            $.ajax({
                url: 'ajax/update_invoice_status.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function(response){
                    if(response.success){
                        $('#paymentModal').modal('hide');
                        
                        // Update the row
                        var invoice = $('#modalInvoiceNumber').val();
                        var row = $('button[data-invoice="' + invoice + '"]').closest('tr');
                        
                        // Update status cell
                        row.find('.status-cell').html('<span class="badge badge-success">Paid</span>');
                        
                        // Update action buttons - Once paid with payment record, disable unpaid option
                        var actionCell = row.find('td:nth-last-child(2)');
                        actionCell.html(
                            '<button class="btn btn-secondary btn-sm" disabled title="Cannot mark as unpaid - Payment records exist" data-bs-toggle="tooltip">' +
                            '<i class="fas fa-lock me-1"></i>Paid (Locked)</button> ' +
                            '<a href="receipt.php?receipt=' + response.receipt_number + '" class="btn btn-info btn-sm" target="_blank">' +
                            '<i class="fas fa-receipt me-1"></i>Receipt</a>'
                        );
                        
                        // Initialize tooltip for the new button
                        $('[data-bs-toggle="tooltip"]').tooltip();
                        
                        // Show success message
                        showAlert('success', 'Payment recorded successfully! Receipt: ' + response.receipt_number);
                        
                        // Reset form
                        $('#paymentForm')[0].reset();
                        
                        // Option to print receipt immediately
                        if(confirm('Payment recorded successfully! Would you like to view the receipt?')){
                            window.open('receipt.php?receipt=' + response.receipt_number, '_blank');
                        }
                    } else {
                        showAlert('danger', response.error || 'Error recording payment');
                    }
                },
                error: function(){
                    showAlert('danger', 'An error occurred while recording payment');
                }
            });
        });
        
        // Handle simple status toggle (for unpaid)
        $(document).on('click', '.toggle-status-btn', function(){
            var btn = $(this);
            var invoice = btn.data('invoice');
            var newStatus = btn.data('new');
            
            if(confirm('Are you sure you want to mark this invoice as ' + newStatus + '?')){
                $.post('ajax/update_invoice_status.php', {
                    invoice_number: invoice,
                    status: newStatus
                }, function(resp){
                    if(resp.success){
                        var row = btn.closest('tr');
                        var statusCell = row.find('.status-cell');
                        
                        if(newStatus == 'unpaid'){
                            statusCell.html('<span class="badge badge-danger">Unpaid</span>');
                            btn.closest('td').html(
                                '<button class="btn btn-success btn-sm mark-paid-btn" data-invoice="' + invoice + '" data-amount="' + row.find('td:nth-child(4)').text().replace(/[^0-9.]/g, '') + '" data-bs-toggle="modal" data-bs-target="#paymentModal">' +
                                '<i class="fas fa-check-circle me-1"></i>Mark Paid</button>'
                            );
                        }
                        
                        showAlert('success', 'Invoice status updated successfully');
                    } else {
                        showAlert('danger', resp.error || 'Error updating status');
                    }
                }, 'json');
            }
        });
    });
    
    function showAlert(type, message) {
        var alertHtml = '<div class="alert alert-' + type + ' alert-dismissible fade show" role="alert">' +
                       '<i class="fas fa-' + (type === 'success' ? 'check-circle' : 'exclamation-triangle') + ' me-2"></i>' +
                       message +
                       '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
        
        $('.page-header').after(alertHtml);
        
        // Auto-hide after 5 seconds
        setTimeout(function(){
            $('.alert').fadeOut();
        }, 5000);
    }
    </script>
</body>
</html> 