<?php
require_once '../../config/config.php';
require_once '../../includes/fonepay/FonePayAPI.php';

$page_title = "Payment Successful";

// Get transaction details from URL parameters
$transaction_id = $_GET['prn'] ?? '';
$amount = $_GET['amount'] ?? '';
$status = $_GET['status'] ?? '';

if ($transaction_id) {
    $fonepay = new FonePayAPI();
    $verification = $fonepay->checkQRStatus($transaction_id);
}

include_once '../../includes/header.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body text-center">
                        <div class="success-icon mb-4">
                            <i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i>
                        </div>
                        <h3 class="text-success mb-3">Payment Successful!</h3>
                        <p class="text-muted mb-4">Your payment has been processed successfully.</p>
                        
                        <?php if ($transaction_id): ?>
                        <div class="payment-details bg-light p-3 rounded mb-4">
                            <div class="row">
                                <div class="col-6 text-start">
                                    <strong>Transaction ID:</strong>
                                </div>
                                <div class="col-6 text-end">
                                    <?php echo htmlspecialchars($transaction_id); ?>
                                </div>
                            </div>
                            <?php if ($amount): ?>
                            <div class="row">
                                <div class="col-6 text-start">
                                    <strong>Amount:</strong>
                                </div>
                                <div class="col-6 text-end">
                                    Rs. <?php echo number_format($amount, 2); ?>
                                </div>
                            </div>
                            <?php endif; ?>
                            <div class="row">
                                <div class="col-6 text-start">
                                    <strong>Status:</strong>
                                </div>
                                <div class="col-6 text-end">
                                    <span class="badge bg-success">Successful</span>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-6 text-start">
                                    <strong>Date:</strong>
                                </div>
                                <div class="col-6 text-end">
                                    <?php echo date('M j, Y g:i A'); ?>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="d-grid gap-2">
                            <a href="transactions.php" class="btn btn-primary">
                                <i class="fas fa-list me-2"></i>View All Transactions
                            </a>
                            <a href="qr-generator.php" class="btn btn-outline-success">
                                <i class="fas fa-qrcode me-2"></i>Generate New QR
                            </a>
                            <a href="../index.php" class="btn btn-outline-secondary">
                                <i class="fas fa-home me-2"></i>Back to Dashboard
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.success-icon {
    animation: bounceIn 0.6s ease-in-out;
}

@keyframes bounceIn {
    0% {
        transform: scale(0.3);
        opacity: 0;
    }
    50% {
        transform: scale(1.05);
    }
    70% {
        transform: scale(0.9);
    }
    100% {
        transform: scale(1);
        opacity: 1;
    }
}

.payment-details .row {
    margin-bottom: 0.5rem;
    padding: 0.25rem 0;
    border-bottom: 1px solid #dee2e6;
}

.payment-details .row:last-child {
    border-bottom: none;
}
</style>

<?php include_once '../../includes/footer.php'; ?>
