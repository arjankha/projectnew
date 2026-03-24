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
$page_title = "FonePay Documentation";

include_once '../../includes/header.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <!-- Header -->
        <div class="row">
            <div class="col-12">
                <div class="page-title-box d-flex align-items-center justify-content-between">
                    <h4 class="mb-0">FonePay Integration Documentation</h4>
                    <div class="page-title-right">
                        <ol class="breadcrumb m-0">
                            <li class="breadcrumb-item"><a href="../index.php">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="index.php">FonePay Management</a></li>
                            <li class="breadcrumb-item active">Documentation</li>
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
                            <a href="tax-refund.php" class="btn btn-outline-warning">
                                <i class="fas fa-receipt me-1"></i> Tax Refund
                            </a>
                            <a href="documentation.php" class="btn btn-secondary">
                                <i class="fas fa-book me-1"></i> Documentation
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Documentation Content -->
        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="fas fa-book me-2"></i>FonePay Integration Overview</h5>
                    </div>
                    <div class="card-body">
                        <h6 class="text-primary">What is FonePay?</h6>
                        <p>FonePay is Nepal's leading digital payment platform, similar to PayPal internationally. It enables secure online payments through QR codes, mobile apps, and web interfaces.</p>

                        <h6 class="text-primary mt-4">Integration Features</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <ul class="list-unstyled">
                                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>QR Code Generation</li>
                                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Real-time WebSocket Notifications</li>
                                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Payment Status Verification</li>
                                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Tax Refund Submission</li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <ul class="list-unstyled">
                                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Transaction Management</li>
                                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Sandbox & Live Environment</li>
                                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Patient & Invoice Integration</li>
                                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Comprehensive Reporting</li>
                                </ul>
                            </div>
                        </div>

                        <h6 class="text-primary mt-4">API Endpoints Implemented</h6>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead class="table-light">
                                    <tr>
                                        <th>Endpoint</th>
                                        <th>Purpose</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><code>/thirdPartyDynamicQrDownload</code></td>
                                        <td>Generate QR codes for payments</td>
                                        <td><span class="badge bg-success">✓ Implemented</span></td>
                                    </tr>
                                    <tr>
                                        <td><code>/thirdPartyDynamicQrGetStatus</code></td>
                                        <td>Check payment status</td>
                                        <td><span class="badge bg-success">✓ Implemented</span></td>
                                    </tr>
                                    <tr>
                                        <td><code>/thirdPartyPostTaxRefund</code></td>
                                        <td>Submit tax refund to IRD</td>
                                        <td><span class="badge bg-success">✓ Implemented</span></td>
                                    </tr>
                                    <tr>
                                        <td>WebSocket Connection</td>
                                        <td>Real-time payment notifications</td>
                                        <td><span class="badge bg-success">✓ Implemented</span></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <h6 class="text-primary mt-4">Payment Flow</h6>
                        <ol>
                            <li><strong>QR Generation:</strong> Merchant generates QR code with payment details</li>
                            <li><strong>Customer Payment:</strong> Customer scans QR code using FonePay app</li>
                            <li><strong>Real-time Updates:</strong> WebSocket provides instant payment notifications</li>
                            <li><strong>Verification:</strong> System verifies payment status with FonePay</li>
                            <li><strong>Tax Compliance:</strong> Submit tax information to IRD next day</li>
                        </ol>

                        <h6 class="text-primary mt-4">Security Features</h6>
                        <ul>
                            <li><strong>HMAC SHA512:</strong> All requests signed with secret key</li>
                            <li><strong>Encrypted Configuration:</strong> API credentials stored securely</li>
                            <li><strong>Permission-based Access:</strong> Role-based access control</li>
                            <li><strong>Audit Logging:</strong> Complete transaction history</li>
                        </ul>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="fas fa-code me-2"></i>Technical Implementation</h5>
                    </div>
                    <div class="card-body">
                        <h6 class="text-primary">Database Schema</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="h6 text-secondary">fonepay_config</h6>
                                <ul class="list-unstyled small">
                                    <li>• merchant_code</li>
                                    <li>• merchant_name</li>
                                    <li>• api_key (username)</li>
                                    <li>• secret_key</li>
                                    <li>• base_url</li>
                                    <li>• is_sandbox</li>
                                    <li>• is_active</li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h6 class="h6 text-secondary">fonepay_transactions</h6>
                                <ul class="list-unstyled small">
                                    <li>• transaction_id (PRN)</li>
                                    <li>• patient_id (FK)</li>
                                    <li>• bill_id (FK)</li>
                                    <li>• amount</li>
                                    <li>• currency</li>
                                    <li>• status</li>
                                    <li>• fonepay_response</li>
                                </ul>
                            </div>
                        </div>

                        <h6 class="text-primary mt-4">File Structure</h6>
                        <pre class="bg-light p-3 rounded"><code>admin/fonepay/
├── index.php           # Configuration & Dashboard
├── transactions.php    # Transaction Management
├── qr-generator.php    # QR Code Generation
├── tax-refund.php      # Tax Refund Submission
├── documentation.php   # This page
└── ajax/
    ├── get_patients.php
    ├── get_bills.php
    ├── check_qr_status.php
    ├── test_connection.php
    └── webhook.php

includes/fonepay/
└── FonePayAPI.php      # Main API Class</code></pre>

                        <h6 class="text-primary mt-4">Key Classes & Methods</h6>
                        <ul>
                            <li><code>FonePayAPI::generateQR()</code> - Create payment QR codes</li>
                            <li><code>FonePayAPI::checkQRStatus()</code> - Verify payment status</li>
                            <li><code>FonePayAPI::submitTaxRefund()</code> - Submit tax information</li>
                            <li><code>FonePayAPI::handleWebhook()</code> - Process WebSocket notifications</li>
                            <li><code>FonePayAPI::testConnection()</code> - Test API connectivity</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="fas fa-rocket me-2"></i>Quick Start</h5>
                    </div>
                    <div class="card-body">
                        <div class="step-indicator">
                            <div class="step">
                                <div class="step-number">1</div>
                                <div class="step-content">
                                    <h6>Configure FonePay</h6>
                                    <p class="small text-muted">Set up merchant credentials in Configuration</p>
                                    <a href="index.php" class="btn btn-sm btn-primary">Configure</a>
                                </div>
                            </div>
                            <div class="step">
                                <div class="step-number">2</div>
                                <div class="step-content">
                                    <h6>Generate QR Code</h6>
                                    <p class="small text-muted">Create payment QR for customers</p>
                                    <a href="qr-generator.php" class="btn btn-sm btn-success">Generate QR</a>
                                </div>
                            </div>
                            <div class="step">
                                <div class="step-number">3</div>
                                <div class="step-content">
                                    <h6>Monitor Transactions</h6>
                                    <p class="small text-muted">Track payment status and history</p>
                                    <a href="transactions.php" class="btn btn-sm btn-info">View Transactions</a>
                                </div>
                            </div>
                            <div class="step">
                                <div class="step-number">4</div>
                                <div class="step-content">
                                    <h6>Submit Tax Refund</h6>
                                    <p class="small text-muted">Comply with IRD requirements</p>
                                    <a href="tax-refund.php" class="btn btn-sm btn-warning">Tax Refund</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="fas fa-info-circle me-2"></i>System Requirements</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled">
                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>PHP 7.4+</li>
                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>MySQL 5.7+</li>
                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>cURL Extension</li>
                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>JSON Extension</li>
                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>OpenSSL for HTTPS</li>
                        </ul>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="fas fa-shield-alt me-2"></i>Security Notes</h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-warning">
                            <small>
                                <strong>Important:</strong> Never share your FonePay secret key. 
                                Store credentials securely and use HTTPS in production.
                            </small>
                        </div>
                        <ul class="small">
                            <li>All API requests are signed with HMAC SHA512</li>
                            <li>Webhook URLs should be secured with HTTPS</li>
                            <li>Use sandbox mode for testing</li>
                            <li>Regularly monitor transaction logs</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.step-indicator .step {
    display: flex;
    align-items: flex-start;
    margin-bottom: 1.5rem;
}

.step-number {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: #007bff;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    margin-right: 1rem;
    flex-shrink: 0;
}

.step-content h6 {
    margin-bottom: 0.5rem;
    font-weight: 600;
}

.step:not(:last-child) .step-number::after {
    content: '';
    position: absolute;
    top: 30px;
    left: 15px;
    width: 2px;
    height: 20px;
    background: #dee2e6;
}

.step {
    position: relative;
}
</style>

<?php include_once '../../includes/footer.php'; ?>
