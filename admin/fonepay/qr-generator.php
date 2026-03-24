<?php
require_once '../../config/config.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/permissions.php';

// Check if user has permission to view FonePay
if (!hasPermission($_SESSION['user_id'], 'fonepay.view')) {
    header("Location: ../index.php?error=" . urlencode("You don't have permission to access this page"));
    exit();
}

require_once '../../includes/fonepay/FonePayAPI.php';

$fonepay = new FonePayAPI();
$page_title = "FonePay QR Generator";

// Handle QR generation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_qr'])) {
    $payment_data = [
        'amount' => $_POST['amount'],
        'remarks1' => $_POST['remarks1'],
        'remarks2' => $_POST['remarks2'],
        'patient_id' => !empty($_POST['patient_id']) ? $_POST['patient_id'] : null,
        'bill_id' => !empty($_POST['bill_id']) ? $_POST['bill_id'] : null,
        'tax_amount' => !empty($_POST['tax_amount']) ? $_POST['tax_amount'] : null,
        'tax_refund' => !empty($_POST['tax_refund']) ? $_POST['tax_refund'] : null
    ];
    
    $qr_result = $fonepay->generateQR($payment_data);
}

include_once '../../includes/header.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <!-- Header -->
        <div class="row">
            <div class="col-12">
                <div class="page-title-box d-flex align-items-center justify-content-between">
                    <h4 class="mb-0">FonePay QR Generator</h4>
                    <div class="page-title-right">
                        <ol class="breadcrumb m-0">
                            <li class="breadcrumb-item"><a href="../index.php">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="index.php">FonePay Management</a></li>
                            <li class="breadcrumb-item active">QR Generator</li>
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
                            <a href="qr-generator.php" class="btn btn-primary">
                                <i class="fas fa-qrcode me-1"></i> QR Generator
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- QR Generation Result -->
        <?php if (isset($qr_result)): ?>
        <div class="row">
            <div class="col-12">
                <div class="alert <?php echo $qr_result['success'] ? 'alert-success' : 'alert-danger'; ?> alert-dismissible fade show">
                    <i class="fas <?php echo $qr_result['success'] ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?> me-2"></i>
                    <?php echo htmlspecialchars($qr_result['message']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        </div>

        <?php if ($qr_result['success']): ?>
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="fas fa-qrcode me-2"></i>Generated QR Code</h5>
                    </div>
                    <div class="card-body text-center">
                        <div id="qrcode" class="mb-3"></div>
                        <div class="alert alert-info">
                            <small><strong>PRN:</strong> <?php echo htmlspecialchars($qr_result['prn']); ?></small>
                        </div>
                        <button type="button" class="btn btn-success" onclick="downloadQR()">
                            <i class="fas fa-download me-1"></i> Download QR
                        </button>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="fas fa-wifi me-2"></i>WebSocket Connection</h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-warning" id="websocket-status">
                            <i class="fas fa-spinner fa-spin me-2"></i>Connecting to WebSocket...
                        </div>
                        <div id="payment-status" class="alert alert-secondary" style="display: none;">
                            <strong>Payment Status:</strong> <span id="status-text">Waiting for payment...</span>
                        </div>
                        <div id="payment-details" style="display: none;"></div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        <?php endif; ?>

        <!-- QR Generation Form -->
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="fas fa-plus-circle me-2"></i>Generate New QR Code</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!$fonepay->isConfigured()): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            FonePay is not configured. Please configure it first in the 
                            <a href="index.php" class="alert-link">Configuration</a> section.
                        </div>
                        <?php else: ?>
                        <form method="POST" id="qrForm">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="amount" class="form-label">Amount <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text">Rs.</span>
                                            <input type="number" class="form-control" name="amount" id="amount" 
                                                   step="0.01" min="1" max="100000" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="patient_id" class="form-label">Patient (Optional)</label>
                                        <select class="form-select" name="patient_id" id="patient_id">
                                            <option value="">Select Patient</option>
                                            <!-- Will be populated via AJAX -->
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="remarks1" class="form-label">Primary Remarks <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="remarks1" id="remarks1" 
                                               maxlength="25" required placeholder="Transaction description">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="remarks2" class="form-label">Secondary Remarks <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="remarks2" id="remarks2" 
                                               maxlength="25" required placeholder="Additional information">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="bill_id" class="form-label">Bill (Optional)</label>
                                        <select class="form-select" name="bill_id" id="bill_id">
                                            <option value="">Select Bill</option>
                                            <!-- Will be populated via AJAX -->
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="tax_amount" class="form-label">Tax Amount (Optional)</label>
                                        <div class="input-group">
                                            <span class="input-group-text">Rs.</span>
                                            <input type="number" class="form-control" name="tax_amount" id="tax_amount" 
                                                   step="0.01" min="0">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="tax_refund" class="form-label">Tax Refund (Optional)</label>
                                        <div class="input-group">
                                            <span class="input-group-text">Rs.</span>
                                            <input type="number" class="form-control" name="tax_refund" id="tax_refund" 
                                                   step="0.01" min="0">
                                        </div>
                                        <small class="form-text text-muted">Should not exceed tax amount</small>
                                    </div>
                                </div>
                            </div>

                            <div class="text-end">
                                <button type="submit" name="generate_qr" class="btn btn-primary">
                                    <i class="fas fa-qrcode me-1"></i> Generate QR Code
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
                        <h5 class="card-title mb-0"><i class="fas fa-info-circle me-2"></i>Instructions</h5>
                    </div>
                    <div class="card-body">
                        <div class="list-group list-group-flush">
                            <div class="list-group-item border-0 px-0">
                                <strong>1. Enter Payment Details</strong>
                                <p class="mb-0 text-muted">Fill in the amount and transaction remarks</p>
                            </div>
                            <div class="list-group-item border-0 px-0">
                                <strong>2. Generate QR Code</strong>
                                <p class="mb-0 text-muted">Click generate to create payment QR</p>
                            </div>
                            <div class="list-group-item border-0 px-0">
                                <strong>3. Customer Scans QR</strong>
                                <p class="mb-0 text-muted">Customer uses FonePay app to scan and pay</p>
                            </div>
                            <div class="list-group-item border-0 px-0">
                                <strong>4. Receive Notification</strong>
                                <p class="mb-0 text-muted">Get real-time payment confirmation</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="fas fa-chart-bar me-2"></i>Quick Stats</h5>
                    </div>
                    <div class="card-body">
                        <?php 
                        $today_stats = $fonepay->getStatistics(date('Y-m-d'), date('Y-m-d'));
                        ?>
                        <div class="row text-center">
                            <div class="col-6">
                                <h4 class="text-primary"><?php echo $today_stats['total_transactions'] ?? 0; ?></h4>
                                <small class="text-muted">Today's Transactions</small>
                            </div>
                            <div class="col-6">
                                <h4 class="text-success">Rs. <?php echo number_format($today_stats['total_amount'] ?? 0, 2); ?></h4>
                                <small class="text-muted">Today's Amount</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Include QR Code library -->
<script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js"></script>

<script>
$(document).ready(function() {
    // Load patients for dropdown
    loadPatients();
    
    // Load bills for dropdown
    loadBills();
    
    // Validate tax refund against tax amount
    $('#tax_refund').on('input', function() {
        const taxAmount = parseFloat($('#tax_amount').val()) || 0;
        const taxRefund = parseFloat($(this).val()) || 0;
        
        if (taxRefund > taxAmount) {
            $(this).addClass('is-invalid');
            $(this).next('.invalid-feedback').remove();
            $(this).after('<div class="invalid-feedback">Tax refund cannot exceed tax amount</div>');
        } else {
            $(this).removeClass('is-invalid');
            $(this).next('.invalid-feedback').remove();
        }
    });

    <?php if (isset($qr_result) && $qr_result['success']): ?>
    // Generate QR Code
    generateQRCode('<?php echo addslashes($qr_result['qr_message']); ?>');
    
    // Connect to WebSocket
    connectWebSocket('<?php echo addslashes($qr_result['websocket_url']); ?>');
    <?php endif; ?>
});

function loadPatients() {
    $.ajax({
        url: 'ajax/get_patients.php',
        method: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                const select = $('#patient_id');
                response.data.forEach(patient => {
                    select.append(`<option value="${patient.id}">${patient.full_name} - ${patient.phone}</option>`);
                });
            }
        },
        error: function() {
            console.error('Failed to load patients');
        }
    });
}

function loadBills() {
    $.ajax({
        url: 'ajax/get_bills.php',
        method: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                const select = $('#bill_id');
                response.data.forEach(bill => {
                    select.append(`<option value="${bill.id}">${bill.bill_number} - Rs. ${bill.total_amount} (Balance: Rs. ${bill.balance_amount})</option>`);
                });
            }
        },
        error: function() {
            console.error('Failed to load bills');
        }
    });
}

function generateQRCode(qrData) {
    QRCode.toCanvas(document.getElementById('qrcode'), qrData, {
        width: 250,
        height: 250,
        margin: 2,
        color: {
            dark: '#000000',
            light: '#FFFFFF'
        }
    }, function (error) {
        if (error) {
            console.error('QR Code generation failed:', error);
            $('#qrcode').html('<div class="alert alert-danger">QR Code generation failed</div>');
        }
    });
}

function downloadQR() {
    const canvas = document.querySelector('#qrcode canvas');
    if (canvas) {
        const link = document.createElement('a');
        link.download = 'fonepay-qr-' + Date.now() + '.png';
        link.href = canvas.toDataURL();
        link.click();
    }
}

function connectWebSocket(wsUrl) {
    try {
        const ws = new WebSocket(wsUrl);
        
        ws.onopen = function() {
            $('#websocket-status').removeClass('alert-warning').addClass('alert-success')
                .html('<i class="fas fa-check-circle me-2"></i>Connected to FonePay WebSocket');
            $('#payment-status').show();
        };
        
        ws.onmessage = function(event) {
            try {
                const data = JSON.parse(event.data);
                handleWebSocketMessage(data);
            } catch (e) {
                console.error('Failed to parse WebSocket message:', e);
            }
        };
        
        ws.onerror = function(error) {
            $('#websocket-status').removeClass('alert-success').addClass('alert-danger')
                .html('<i class="fas fa-exclamation-triangle me-2"></i>WebSocket connection error');
            console.error('WebSocket error:', error);
        };
        
        ws.onclose = function() {
            $('#websocket-status').removeClass('alert-success').addClass('alert-warning')
                .html('<i class="fas fa-wifi me-2"></i>WebSocket connection closed');
        };
    } catch (error) {
        $('#websocket-status').removeClass('alert-warning').addClass('alert-danger')
            .html('<i class="fas fa-exclamation-triangle me-2"></i>Failed to connect to WebSocket');
        console.error('WebSocket connection failed:', error);
    }
}

function handleWebSocketMessage(data) {
    console.log('WebSocket message received:', data);
    
    if (data.transactionStatus) {
        try {
            const transactionStatus = JSON.parse(data.transactionStatus);
            
            if (transactionStatus.qrVerified) {
                $('#status-text').text('QR Code verified! Waiting for payment...');
                $('#payment-status').removeClass('alert-secondary').addClass('alert-info');
            }
            
            if (transactionStatus.paymentSuccess !== undefined) {
                if (transactionStatus.paymentSuccess) {
                    $('#status-text').text('Payment successful!');
                    $('#payment-status').removeClass('alert-info alert-secondary').addClass('alert-success');
                    
                    // Show payment details
                    const details = `
                        <div class="alert alert-success">
                            <h6><i class="fas fa-check-circle me-2"></i>Payment Completed</h6>
                            <p><strong>Amount:</strong> Rs. ${transactionStatus.amount}</p>
                            <p><strong>Date:</strong> ${transactionStatus.transactionDate}</p>
                            <p><strong>PRN:</strong> ${transactionStatus.productNumber}</p>
                            <p class="mb-0"><strong>Message:</strong> ${transactionStatus.message}</p>
                        </div>
                    `;
                    $('#payment-details').html(details).show();
                } else {
                    $('#status-text').text('Payment failed or cancelled');
                    $('#payment-status').removeClass('alert-info alert-secondary').addClass('alert-danger');
                }
            }
        } catch (e) {
            console.error('Failed to parse transaction status:', e);
        }
    }
}
</script>

<?php include_once '../../includes/footer.php'; ?>
