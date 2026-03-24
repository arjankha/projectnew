<?php
session_start();
require_once '../../config/config.php';
require_once '../../includes/core/helpers.php';

$receipt_number = $_GET['receipt'] ?? '';
$print_mode = isset($_GET['print']);

if(!$receipt_number){
    die('Receipt number required');
}

try {
    $pdo = getDatabaseConnection();
    
    // Get payment details
    $stmt = $pdo->prepare("
        SELECT p.*, c.name as company_name, c.address as company_address, c.phone as company_phone,
               eb.bill_year, eb.bill_month, eb.invoice_number,
               u.full_name as created_by_name
        FROM electricity_payments p
        JOIN companies c ON p.company_id = c.id
        LEFT JOIN electricity_bill eb ON p.invoice_number = eb.invoice_number
        LEFT JOIN users u ON p.created_by = u.id
        WHERE p.receipt_number = ?
        LIMIT 1
    ");
    $stmt->execute([$receipt_number]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if(!$payment){
        die('Receipt not found');
    }
    
    // Fetch hospital information from system settings
    $settings_stmt = $pdo->query("
        SELECT setting_key, setting_value 
        FROM system_settings 
        WHERE setting_key IN ('hospital_name','hospital_address','hospital_phone','hospital_email','hospital_website','hospital_license')
    ");
    $hospital_settings = [];
    while ($row = $settings_stmt->fetch()) {
        $hospital_settings[$row['setting_key']] = $row['setting_value'];
    }
    
} catch (Exception $e) {
    die('Database error: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Receipt - <?php echo htmlspecialchars($receipt_number); ?></title>
    <link rel="stylesheet" href="<?php echo asset('css/bootstrap.min.css'); ?>" />
    <style>
        @page {
            size: A4;
        }
        @media print {
            .no-print { display: none !important; }
            body { margin: 0; font-size: 12px; }
            .receipt-container { max-width: none; margin: 0; padding: 10px; border: none; }
        }
        .receipt-container {
            max-width: 600px;
            margin: 20px auto;
            padding: 20px;
            border: 2px solid #ddd;
            border-radius: 8px;
            background: white;
        }
        .receipt-header {
            text-align: center;
            border-bottom: 2px solid #333;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .receipt-details {
            margin: 15px 0;
        }
        .receipt-details table {
            width: 100%;
        }
        .receipt-details th {
            text-align: left;
            padding: 5px 10px 5px 0;
            font-weight: 600;
        }
        .receipt-details td {
            padding: 5px 0;
        }
        .amount-section {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
        .receipt-footer {
            border-top: 1px solid #ddd;
            padding-top: 15px;
            margin-top: 20px;
            text-align: center;
            font-size: 0.9em;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="receipt-container">
        <div class="receipt-header">
            <h2 class="mb-1"><?php echo htmlspecialchars($hospital_settings['hospital_name'] ?? APP_NAME); ?></h2>
            <?php if (!empty($hospital_settings['hospital_address'])): ?>
                <p class="mb-1"><?php echo nl2br(htmlspecialchars($hospital_settings['hospital_address'])); ?></p>
            <?php endif; ?>
            
            <div class="row mt-2">
                <?php if (!empty($hospital_settings['hospital_phone'])): ?>
                    <div class="col-md-4">
                        <small><strong>Phone:</strong> <?php echo htmlspecialchars($hospital_settings['hospital_phone']); ?></small>
                    </div>
                <?php endif; ?>
                <?php if (!empty($hospital_settings['hospital_email'])): ?>
                    <div class="col-md-4">
                        <small><strong>Email:</strong> <?php echo htmlspecialchars($hospital_settings['hospital_email']); ?></small>
                    </div>
                <?php endif; ?>
                <?php if (!empty($hospital_settings['hospital_website'])): ?>
                    <div class="col-md-4">
                        <small><strong>Website:</strong> <?php echo htmlspecialchars($hospital_settings['hospital_website']); ?></small>
                    </div>
                <?php endif; ?>
            </div>
            
            <?php if (!empty($hospital_settings['hospital_license'])): ?>
                <p class="mb-2"><small><strong>Pan:</strong> <?php echo htmlspecialchars($hospital_settings['hospital_license']); ?></small></p>
            <?php endif; ?>
            
            <hr>
            <h4 class="text-primary mb-2">PAYMENT RECEIPT</h4>
            <p class="mb-0"><strong>Receipt #: <?php echo htmlspecialchars($receipt_number); ?></strong></p>
        </div>
        
        <div class="receipt-details">
            <div class="row">
                <div class="col-md-6">
                    <table>
                        <tr>
                            <th>Date:</th>
                            <td><?php echo date('F j, Y g:i A', strtotime($payment['payment_date'])); ?></td>
                        </tr>
                        <tr>
                            <th>Invoice #:</th>
                            <td><?php echo htmlspecialchars($payment['invoice_number']); ?></td>
                        </tr>
                        <tr>
                            <th>Payment Method:</th>
                            <td><?php echo ucwords(str_replace('_', ' ', $payment['payment_method'])); ?></td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table>
                        <tr>
                            <th>Bill Period:</th>
                            <td><?php echo htmlspecialchars($payment['bill_month'] . ' ' . $payment['bill_year']); ?></td>
                        </tr>
                        <tr>
                            <th>Processed By:</th>
                            <td><?php echo htmlspecialchars($payment['created_by_name'] ?? 'System'); ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="customer-details">
            <h5>Paid By:</h5>
            <div style="border: 1px solid #ddd; padding: 10px; border-radius: 4px;">
                <strong><?php echo htmlspecialchars($payment['company_name']); ?></strong><br>
                <?php if($payment['company_address']): ?>
                    <?php echo htmlspecialchars($payment['company_address']); ?><br>
                <?php endif; ?>
                <?php if($payment['company_phone']): ?>
                    Phone: <?php echo htmlspecialchars($payment['company_phone']); ?>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="amount-section">
            <div class="row">
                <div class="col-8">
                    <h5>Amount Paid:</h5>
                    <p class="mb-0">For Electricity Bill - <?php echo htmlspecialchars($payment['bill_month'] . ' ' . $payment['bill_year']); ?></p>
                </div>
                <div class="col-4 text-end">
                    <h4 class="text-success">Rs. <?php echo number_format($payment['payment_amount'], 2); ?></h4>
                </div>
            </div>
        </div>
        
        <?php if($payment['notes']): ?>
        <div class="notes-section">
            <h6>Notes:</h6>
            <p style="border: 1px solid #ddd; padding: 8px; border-radius: 4px; background: #f9f9f9;">
                <?php echo htmlspecialchars($payment['notes']); ?>
            </p>
        </div>
        <?php endif; ?>
        
        <div class="receipt-footer">
            <p class="mb-2"><strong>Thank you for your payment!</strong></p>
            <p class="mb-0">This is a computer-generated receipt. No signature required.</p>
            <p class="mb-0"><small>Generated on <?php echo date('F j, Y g:i A'); ?></small></p>
        </div>
        
        <div class="no-print text-center mt-4">
            <button onclick="window.print()" class="btn btn-primary me-2">
                <i class="fas fa-print"></i> Print Receipt
            </button>
            <a href="history.php?customer_id=<?php echo $payment['company_id']; ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to History
            </a>
        </div>
    </div>
    
    <script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script>
        <?php if($print_mode): ?>
        window.onload = function() {
            window.print();
        };
        <?php endif; ?>
    </script>
</body>
</html>
