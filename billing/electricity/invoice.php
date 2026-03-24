<?php
// Invoice page - standalone print layout, no admin wrapper
require_once '../../config/config.php';
require_once '../../config/database.php';
require_once '../../includes/core/helpers.php';

// Primary identifier: invoice_number
$invoice_param = isset($_GET['invoice_number']) ? trim($_GET['invoice_number']) : '';

// Legacy params fallback
$company_id = isset($_GET['company_id']) ? intval($_GET['company_id']) : 0;
$bill_year  = isset($_GET['bill_year'])  ? intval($_GET['bill_year'])  : 0;
$bill_month = isset($_GET['bill_month']) ? trim($_GET['bill_month'])   : '';

if (!$invoice_param && (!$company_id || !$bill_year || !$bill_month)) {
    die('Invalid invoice parameters.');
}

try {
    $pdo = getDatabaseConnection();
    if ($invoice_param) {
        // Fetch lines by invoice number
        $bills_stmt = $pdo->prepare("SELECT b.*, m.meter_number FROM electricity_bill b JOIN customer_meters m ON b.meter_id = m.id WHERE b.invoice_number = ? ORDER BY m.meter_number");
        $bills_stmt->execute([$invoice_param]);
        $bill_lines = $bills_stmt->fetchAll();
        if ($bill_lines) {
            $company_id = $bill_lines[0]['company_id'];
            $bill_year  = $bill_lines[0]['bill_year'];
            $bill_month = $bill_lines[0]['bill_month'];
            // fetch company details
            $company_stmt = $pdo->prepare("SELECT * FROM companies WHERE id = ?");
            $company_stmt->execute([$company_id]);
            $company = $company_stmt->fetch();
        }
    } else {
        // Fetch company
        $company_stmt = $pdo->prepare("SELECT * FROM companies WHERE id = ?");
        $company_stmt->execute([$company_id]);
        $company = $company_stmt->fetch();

        $bills_stmt = $pdo->prepare("SELECT b.*, m.meter_number FROM electricity_bill b JOIN customer_meters m ON b.meter_id = m.id WHERE b.company_id = ? AND b.bill_year = ? AND b.bill_month = ? ORDER BY m.meter_number");
        $bills_stmt->execute([$company_id, $bill_year, $bill_month]);
        $bill_lines = $bills_stmt->fetchAll();
    }

    if (!$bill_lines) {
        die('Invoice not found.');
    }

    // Calculate totals
    $subtotal = 0;
    foreach ($bill_lines as $line) {
        $subtotal += $line['total_amount'];
    }
    $discount = (float)$bill_lines[0]['discount'];
    $grand_total = $subtotal - $discount;
    $due_date   = $bill_lines[0]['due_date'];
    $bill_date  = $bill_lines[0]['bill_date'];
    $remarks    = $bill_lines[0]['remarks'];

    // Fetch system settings for hospital info
    $settings_stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('hospital_name','hospital_address','hospital_phone','hospital_website','hospital_license','invoice_prefix')");
    $settings_arr = [];
    while ($row = $settings_stmt->fetch()) {
        $settings_arr[$row['setting_key']] = $row['setting_value'];
    }

    // Determine invoice number
    $invoice_number = isset($_GET['invoice_number']) ? trim($_GET['invoice_number']) : ($bill_lines[0]['invoice_number'] ?? '');
    if (!$invoice_number) {
        $invoice_prefix = $settings_arr['invoice_prefix'] ?? 'INV';
        $invoice_number = $invoice_prefix . '-' . $bill_year . $bill_month . '-' . $bill_lines[0]['id'];
    }

    // Determine bill user
    $bill_user_name = '';
    try {
        $createdBy = $bill_lines[0]['created_by'] ?? null;
        if ($createdBy) {
            $uStmt = $pdo->prepare("SELECT CONCAT(first_name,' ',last_name) AS full_name FROM users WHERE id = ?");
            $uStmt->execute([$createdBy]);
            $bill_user_name = $uStmt->fetchColumn();
        }
    } catch(Exception $ex) {}

    // Amount in words helper
    function numberToWords($number) {
        $hyphen      = '-';
        $conjunction = ' and ';
        $separator   = ', ';
        $negative    = 'negative ';
        $decimal     = ' point ';
        $dictionary  = [
            0 => 'zero',
            1 => 'one',
            2 => 'two',
            3 => 'three',
            4 => 'four',
            5 => 'five',
            6 => 'six',
            7 => 'seven',
            8 => 'eight',
            9 => 'nine',
            10 => 'ten',
            11 => 'eleven',
            12 => 'twelve',
            13 => 'thirteen',
            14 => 'fourteen',
            15 => 'fifteen',
            16 => 'sixteen',
            17 => 'seventeen',
            18 => 'eighteen',
            19 => 'nineteen',
            20 => 'twenty',
            30 => 'thirty',
            40 => 'forty',
            50 => 'fifty',
            60 => 'sixty',
            70 => 'seventy',
            80 => 'eighty',
            90 => 'ninety',
            100 => 'hundred',
            1000 => 'thousand',
            1000000 => 'million',
        ];
        if (!is_numeric($number)) return false;
        if ($number < 0) return $negative . numberToWords(abs($number));
        $string = '';
        if ($number < 21) {
            $string = $dictionary[$number];
        } elseif ($number < 100) {
            $tens   = ((int) ($number / 10)) * 10;
            $units  = $number % 10;
            $string = $dictionary[$tens];
            if ($units) {
                $string .= $hyphen . $dictionary[$units];
            }
        } elseif ($number < 1000) {
            $hundreds  = (int) ($number / 100);
            $remainder = $number % 100;
            $string = $dictionary[$hundreds] . ' ' . $dictionary[100];
            if ($remainder) {
                $string .= $conjunction . numberToWords($remainder);
            }
        } else {
            foreach ([1000000,1000] as $divisor) {
                if ($number >= $divisor) {
                    $baseUnits = (int) ($number / $divisor);
                    $remainder = $number % $divisor;
                    $string = numberToWords($baseUnits) . ' ' . $dictionary[$divisor];
                    if ($remainder) {
                        $string .= $separator . numberToWords($remainder);
                    }
                    break;
                }
            }
        }
        return $string;
    }

    $amount_words = ucfirst(numberToWords(round($grand_total))) . ' only';
} catch (Exception $e) {
    die('Database error: ' . $e->getMessage());
}

$invoice_title = "Electricity Invoice - {$bill_month} {$bill_year}";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice - <?= htmlspecialchars($invoice_number); ?></title>
    <?php include '../../includes/favicon.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @page {
            size: A4;
        }
        @media print {
            .no-print { display: none !important; }
            body { margin: 0; }
        }
        .invoice-box {
            background: #ffffff;
            padding: 20px 25px;
            border: 1px solid #e1e1e1;
            border-radius: 8px;
            max-width: 800px;
            margin: 20px auto;
        }
        .table th, .table td { vertical-align: middle; }
        .bill-parties{display:flex;justify-content:space-between;flex-wrap:wrap;}
        .bill-parties>div{width:48%;}
        @media print{
            .invoice-box{border:none;padding:0;margin:0;}
        }
    </style>
</head>
<body>
    <div class="container invoice-box">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-0">Electricity Charge Memo</h2>
                <small class="text-muted">Invoice #: <?= htmlspecialchars($invoice_number) ?></small><br>
                <small class="text-muted">Invoice Date: <?= htmlspecialchars($bill_date) ?></small><br>
                <small class="text-muted">Due Date: <?= htmlspecialchars($due_date) ?></small>
            </div>
        </div>
        <div class="row mb-2">
            <div class="col-md-6">
                <?php if($bill_user_name): ?>
                    <small><strong>Billed By:</strong> <?= htmlspecialchars($bill_user_name); ?></small><br>
                <?php endif; ?>
                <small><strong>Billed Time:</strong> <?= htmlspecialchars($bill_date); ?></small>
            </div>
            <div class="col-md-6 text-md-end">
                <small><strong>Printed:</strong> <?= date('Y-m-d H:i:s'); ?></small>
            </div>
        </div>
        <div class="bill-parties mb-3">
            <div>
                <h5>Billing From:</h5>
                <strong><?= htmlspecialchars($settings_arr['hospital_name'] ?? '') ?></strong><br>
                <?php if (!empty($settings_arr['hospital_address'])): ?>
                    <span><?= nl2br(htmlspecialchars($settings_arr['hospital_address'])); ?></span><br>
                <?php endif; ?>
                <?php if (!empty($settings_arr['hospital_phone'])): ?>
                    <span>Phone: <?= htmlspecialchars($settings_arr['hospital_phone']); ?></span><br>
                <?php endif; ?>
                <?php if (!empty($settings_arr['hospital_website'])): ?>
                    <span>Website: <?= htmlspecialchars($settings_arr['hospital_website']); ?></span><br>
                <?php endif; ?>
                <?php if (!empty($settings_arr['hospital_license'])): ?>
                    <span>License: <?= htmlspecialchars($settings_arr['hospital_license']); ?></span><br>
                <?php endif; ?>
            </div>
            <div class="text-md-end">
                <h5>Billing To:</h5>
                <strong><?= htmlspecialchars($company['name']); ?></strong><br>
                <?php if (!empty($company['address'])): ?>
                    <span><?= nl2br(htmlspecialchars($company['address'])); ?></span><br>
                <?php endif; ?>
                <?php if (!empty($company['contact_person'])): ?>
                    <span>Attn: <?= htmlspecialchars($company['contact_person']); ?></span><br>
                <?php endif; ?>
                <br>
                <span><strong>Year:</strong> <?= htmlspecialchars($bill_year); ?></span><br>
                <span><strong>Month:</strong> <?= htmlspecialchars($bill_month); ?></span><br>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead class="table-light">
                    <tr>
                        <th>Meter Number</th>
                        <th class="text-end">Previous</th>
                        <th class="text-end">Current</th>
                        <th class="text-end">Units</th>
                        <th class="text-end">Price/Unit</th>
                        <th class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($bill_lines as $line): ?>
                    <tr>
                        <td><?= htmlspecialchars($line['meter_number']); ?></td>
                        <td class="text-end"><?= htmlspecialchars($line['previous_reading']); ?></td>
                        <td class="text-end"><?= htmlspecialchars($line['current_reading']); ?></td>
                        <td class="text-end"><?= htmlspecialchars($line['units_consumed']); ?></td>
                        <td class="text-end"><?= number_format($line['price_per_unit'], 2); ?></td>
                        <td class="text-end"><?= number_format($line['total_amount'], 2); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="5" class="text-end">Subtotal</th>
                        <th class="text-end"><?= number_format($subtotal, 2); ?></th>
                    </tr>
                    <tr>
                        <th colspan="5" class="text-end">Discount</th>
                        <th class="text-end"><?= number_format($discount, 2); ?></th>
                    </tr>
                    <tr>
                        <th colspan="5" class="text-end">Grand Total</th>
                        <th class="text-end"><?= number_format($grand_total, 2); ?></th>
                    </tr>
                    <tr>
                        <th colspan="6" class="text-start">Amount in words: <em><?= htmlspecialchars($amount_words); ?></em></th>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php if ($remarks): ?>
            <p><strong>Remarks:</strong> <?= htmlspecialchars($remarks); ?></p>
        <?php endif; ?>
        <div class="text-center mt-4 no-print">
            <button class="btn btn-primary" onclick="window.print();"><i class="fas fa-print me-2"></i>Print Invoice</button>
            <a href="history.php?customer_id=<?= $company_id ?>" class="btn btn-secondary ms-2"><i class="fas fa-arrow-left me-2"></i>Back to History</a>
        </div>
    </div>

    <!-- JS (only needed for printing button, no heavy dependencies) -->
    <script src="<?= asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
    <script src="<?= asset('js/core/bootstrap.min.js'); ?>"></script>
</body>
</html> 