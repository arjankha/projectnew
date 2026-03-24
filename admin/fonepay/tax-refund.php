<?php
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/permissions.php';

// Check if user has permission to manage FonePay
if (!hasPermission($_SESSION['user_id'], 'fonepay.manage')) {
    header("Location: ../index.php?error=" . urlencode("You don't have permission to access this page"));
    exit();
}

require_once '../../includes/fonepay/FonePayAPI.php';

$fonepay = new FonePayAPI();
$page_title = "FonePay Tax Refund";

// Handle tax refund submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_tax_refund'])) {
    $refund_data = [
        'fonepay_trace_id' => $_POST['fonepay_trace_id'],
        'merchant_prn' => $_POST['merchant_prn'],
        'invoice_number' => $_POST['invoice_number'],
        'invoice_date' => $_POST['invoice_date'],
        'transaction_amount' => $_POST['transaction_amount']
    ];
    
    $refund_result = $fonepay->submitTaxRefund($refund_data);
}

// Get successful transactions for tax refund
try {
    $pdo = getDatabaseConnection();
    $stmt = $pdo->prepare("
        SELECT ft.*, p.full_name as patient_name, b.bill_number as linked_bill
        FROM fonepay_transactions ft
        LEFT JOIN patients p ON ft.patient_id = p.id
        LEFT JOIN bills b ON ft.bill_id = b.id
        WHERE ft.status = 'success' 
        AND JSON_EXTRACT(ft.fonepay_response, '$.fonepayTraceId') IS NOT NULL
        ORDER BY ft.created_at DESC
        LIMIT 50
    ");
    $stmt->execute();
    $successful_transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $successful_transactions = [];
    error_log("Failed to load transactions: " . $e->getMessage());
}

include_once '../../includes/header.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <!-- Header -->
        <div class="row">
            <div class="col-12">
                <div class="page-title-box d-flex align-items-center justify-content-between">
                    <h4 class="mb-0">FonePay Tax Refund</h4>
                    <div class="page-title-right">
                        <ol class="breadcrumb m-0">
                            <li class="breadcrumb-item"><a href="../index.php">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="index.php">FonePay Management</a></li>
                            <li class="breadcrumb-item active">Tax Refund</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Navigation -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="btn-group" role="group">
                            <a href="index.php" class="btn btn-outline-primary">
                                <i class="fas fa-cog me-1"></i> Configuration
                            </a>
                            <a href="transactions.php" class="btn btn-outline-info">
                                <i class="fas fa-list me-1"></i> Transactions
                            </a>
                            <a href="qr-generator.php" class="btn btn-outline-success">
                                <i class="fas fa-qrcode me-1"></i> QR Generator
                            </a>
                            <a href="tax-refund.php" class="btn btn-warning">
                                <i class="fas fa-receipt me-1"></i> Tax Refund
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tax Refund Result -->
        <?php if (isset($refund_result)): ?>
        <div class="row">
            <div class="col-12">
                <div class="alert <?php echo $refund_result['success'] ? 'alert-success' : 'alert-danger'; ?> alert-dismissible fade show">
                    <i class="fas <?php echo $refund_result['success'] ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?> me-2"></i>
                    <?php echo htmlspecialchars($refund_result['message']); ?>
                    <?php if ($refund_result['success'] && isset($refund_result['fonepay_trace_id'])): ?>
                    <br><small><strong>FonePay Trace ID:</strong> <?php echo htmlspecialchars($refund_result['fonepay_trace_id']); ?></small>
                    <?php endif; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Tax Refund Form -->
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="fas fa-receipt me-2"></i>Submit Tax Refund to IRD</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!$fonepay->isConfigured()): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            FonePay is not configured. Please configure it first in the 
                            <a href="index.php" class="alert-link">Configuration</a> section.
                        </div>
                        <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Important:</strong> Tax refund information must be submitted to IRD the next day after successful payment.
                        </div>

                        <form method="POST" id="taxRefundForm">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="transaction_select" class="form-label">Select Transaction</label>
                                        <select class="form-select" id="transaction_select" onchange="populateTransactionData()">
                                            <option value="">Choose from successful transactions</option>
                                            <?php foreach ($successful_transactions as $transaction): ?>
                                            <?php 
                                            $response_data = json_decode($transaction['fonepay_response'], true);
                                            $trace_id = $response_data['fonepayTraceId'] ?? 'N/A';
                                            ?>
                                            <option value="<?php echo htmlspecialchars(json_encode($transaction)); ?>">
                                                <?php echo htmlspecialchars($transaction['transaction_id']); ?> - 
                                                Rs. <?php echo number_format($transaction['amount'], 2); ?> - 
                                                <?php echo date('Y-m-d', strtotime($transaction['created_at'])); ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="fonepay_trace_id" class="form-label">FonePay Trace ID <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="fonepay_trace_id" id="fonepay_trace_id" required readonly>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="merchant_prn" class="form-label">Merchant PRN <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="merchant_prn" id="merchant_prn" required readonly>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="transaction_amount" class="form-label">Transaction Amount <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text">Rs.</span>
                                            <input type="number" class="form-control" name="transaction_amount" id="transaction_amount" 
                                                   step="0.01" required readonly>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="invoice_number" class="form-label">Invoice Number <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="invoice_number" id="invoice_number" 
                                               maxlength="50" required placeholder="Unique invoice number">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="invoice_date" class="form-label">Invoice Date (Nepali) <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="invoice_date" id="invoice_date" 
                                               pattern="\d{4}\.\d{2}\.\d{2}" placeholder="YYYY.MM.DD" required>
                                        <small class="form-text text-muted">Format: YYYY.MM.DD (e.g., 2080.05.15)</small>
                                    </div>
                                </div>
                            </div>

                            <div class="text-end">
                                <button type="submit" name="submit_tax_refund" class="btn btn-warning">
                                    <i class="fas fa-paper-plane me-1"></i> Submit Tax Refund
                                </button>
                            </div>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="fas fa-info-circle me-2"></i>Tax Refund Process</h5>
                    </div>
                    <div class="card-body">
                        <div class="list-group list-group-flush">
                            <div class="list-group-item border-0 px-0">
                                <strong>1. Payment Completion</strong>
                                <p class="mb-0 text-muted">Customer completes payment via FonePay</p>
                            </div>
                            <div class="list-group-item border-0 px-0">
                                <strong>2. Wait for Next Day</strong>
                                <p class="mb-0 text-muted">IRD submission must be done the next day</p>
                            </div>
                            <div class="list-group-item border-0 px-0">
                                <strong>3. Submit to IRD</strong>
                                <p class="mb-0 text-muted">Use this form to submit tax information</p>
                            </div>
                            <div class="list-group-item border-0 px-0">
                                <strong>4. Receive Confirmation</strong>
                                <p class="mb-0 text-muted">Get confirmation from FonePay system</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="fas fa-exclamation-triangle me-2"></i>Important Notes</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled mb-0">
                            <li class="mb-2">
                                <i class="fas fa-dot-circle text-warning me-2"></i>
                                Invoice number must be unique
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-dot-circle text-warning me-2"></i>
                                Use Nepali date format (YYYY.MM.DD)
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-dot-circle text-warning me-2"></i>
                                Submit within the deadline
                            </li>
                            <li class="mb-0">
                                <i class="fas fa-dot-circle text-warning me-2"></i>
                                Keep record of trace ID
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function populateTransactionData() {
    const select = document.getElementById('transaction_select');
    const selectedValue = select.value;
    
    if (!selectedValue) {
        // Clear all fields
        document.getElementById('fonepay_trace_id').value = '';
        document.getElementById('merchant_prn').value = '';
        document.getElementById('transaction_amount').value = '';
        return;
    }
    
    try {
        const transactionData = JSON.parse(selectedValue);
        const responseData = JSON.parse(transactionData.fonepay_response || '{}');
        
        // Populate fields
        document.getElementById('fonepay_trace_id').value = responseData.fonepayTraceId || '';
        document.getElementById('merchant_prn').value = transactionData.transaction_id || '';
        document.getElementById('transaction_amount').value = transactionData.amount || '';
        
        // Auto-generate invoice number if not set
        if (!document.getElementById('invoice_number').value) {
            const invoiceNumber = 'INV_' + transactionData.transaction_id + '_' + Date.now();
            document.getElementById('invoice_number').value = invoiceNumber;
        }
        
    } catch (e) {
        console.error('Failed to parse transaction data:', e);
    }
}

// Form validation
document.getElementById('taxRefundForm').addEventListener('submit', function(e) {
    const invoiceDate = document.getElementById('invoice_date').value;
    const pattern = /^\d{4}\.\d{2}\.\d{2}$/;
    
    if (!pattern.test(invoiceDate)) {
        e.preventDefault();
        alert('Please enter invoice date in correct format (YYYY.MM.DD)');
        return false;
    }
});
</script>

<?php include_once '../../includes/footer.php'; ?>
